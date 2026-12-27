<?php
require_once APP_ROOT . '/models/StockMovementModel.php';
require_once APP_ROOT . '/models/AntiFraudModel.php';

class OrderModel extends Database {
    public function getAll($filters = [], $page = 1, $perPage = 15) {
        $where = ['1 = 1'];
        $params = [];

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            if (preg_match('/^#\d+$/', $search)) {
                $search = substr($search, 1);
            } elseif (preg_match('/^TVS([1-9]\d*)$/i', $search, $match)) {
                $search = $match[1];
            }
            $where[] = "(CAST(o.id AS CHAR) LIKE ? OR o.customer_name LIKE ? OR u.email LIKE ? OR o.phone LIKE ?)";
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term, $term);
        }

        $status = $filters['status'] ?? '';
        if (in_array($status, array_keys(OrderFlow::STATES), true)) {
            $where[] = 'o.status = ?';
            $params[] = $status;
        }

        $paymentStatus = $filters['payment_status'] ?? '';
        if (in_array($paymentStatus, ['unpaid','paid','refunded','refund_pending','failed','awaiting'], true)) {
            $where[] = 'o.payment_status = ?';
            $params[] = $paymentStatus;
        }
        if (in_array($filters['method']??'',['COD','VNPAY','QR_PAY','BANKING'],true)) {
            $where[]='o.payment_method=?';$params[]=$filters['method'];
        }
        if (($filters['special']??'')==='cancel') $where[]='EXISTS(SELECT 1 FROM order_workflow f WHERE f.order_id=o.id AND f.cancellation IS NOT NULL)';
        if (($filters['special']??'')==='custom') $where[]="EXISTS(SELECT 1 FROM order_details d WHERE d.order_id=o.id AND TRIM(d.custom_note)<>'')";
        $risk = $filters['risk'] ?? '';
        if ($risk === 'review') {
            $where[] = 'o.requires_cod_review = 1';
        } elseif ($risk === 'fraud') {
            $where[] = "EXISTS (SELECT 1 FROM order_risk_reviews rr WHERE rr.order_id = o.id AND rr.status = 'confirmed')";
        } elseif ($risk === 'restricted') {
            $where[] = "EXISTS (SELECT 1 FROM cod_restrictions cr WHERE cr.user_id = o.user_id AND cr.status = 1 AND (cr.expires_at IS NULL OR cr.expires_at > NOW()))";
        }

        $dateFrom = $filters['date_from'] ?? '';
        if ($dateFrom !== '') {
            $where[] = 'o.created_at >= ?';
            $params[] = $dateFrom . ' 00:00:00';
        }

        $dateTo = $filters['date_to'] ?? '';
        if ($dateTo !== '') {
            $where[] = 'o.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $dateTo;
        }

        $from = ' FROM orders o
                  LEFT JOIN users u ON u.id = o.user_id
                  LEFT JOIN customer_reputation cr ON cr.user_id = o.user_id
                  WHERE ' . implode(' AND ', $where);
        return $this->paginate(
            'SELECT o.*, u.email AS customer_email, COALESCE(cr.points, 100) AS reputation_points' . $from . ' ORDER BY o.created_at DESC, o.id DESC',
            'SELECT COUNT(*) AS total' . $from,
            $params,
            $page,
            $perPage
        );
    }

    public function getById($id) {
        return $this->queryOne("SELECT * FROM orders WHERE id = ?", [$id]);
    }

    public function getOrderDetails($orderId) {
        $sql = "SELECT od.*, pv.color_name, p.name AS product_name, p.thumbnail
                FROM order_details od
                JOIN product_variants pv ON od.variant_id = pv.id
                JOIN products p ON pv.product_id = p.id
                WHERE od.order_id = ?
                ORDER BY od.variant_id ASC, od.id ASC";
        return $this->queryAll($sql, [$orderId]);
    }

    public function flow($id) {
        return $this->queryOne('SELECT * FROM order_workflow WHERE order_id=?',[$id])
            ?: ['revision'=>0,'attempts'=>0,'engraving'=>'','cancellation'=>null,'failure'=>null];
    }

    public function timeline($id) {
        return $this->queryAll('SELECT * FROM order_workflow_events WHERE order_id=? ORDER BY id DESC',[$id]);
    }

    private function event($id,$actor,$from,$to,$label,$data=[]) {
        $this->execute('INSERT INTO order_workflow_events(order_id,actor,previous_state,next_state,label,internal_data) VALUES (?,?,?,?,?,?)',
            [$id,$actor?:null,$from,$to,$label,json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
    }

    public function updateStatus($orderId,$newStatus,$performedBy=null,$input=[],$customer=false) {
        $this->conn->beginTransaction();
        try {
            $order=$this->queryOne('SELECT * FROM orders WHERE id=? FOR UPDATE',[$orderId]);
            if (!$order || !$performedBy || ($customer && ((int)$order['user_id']!==(int)$performedBy || $newStatus!=='request_cancel'))) {
                throw new DomainException('Không thể xử lý đơn này.');
            }
            $this->execute('INSERT INTO order_workflow(order_id) VALUES (?) ON DUPLICATE KEY UPDATE order_id=order_id',[$orderId]);
            $f=$this->flow($orderId);
            if ((string)($input['revision']??'')!==(string)$f['revision']) throw new DomainException('Đơn vừa thay đổi. Vui lòng kiểm tra lại.');
            $from=$order['status'];
            $pay=$order['payment_status'];
            $to=$newStatus;
            $note=trim((string)($input['note']??''));
            if (strlen($note)>500) throw new DomainException('Ghi chú quá dài.');
            $data=['note'=>$note];
            $oldValues=$this->auditValues($order);
            $inventoryChanges=[];
            $details=$this->getOrderDetails($orderId);
            $custom=array_filter($details,fn($i)=>trim((string)$i['custom_note'])!=='');
            $violation=$this->queryOne("SELECT id FROM order_risk_reviews WHERE order_id=? AND status='confirmed'",[$orderId]);
            $early=in_array($from,['confirmed','packing'],true);
            $special=['request_cancel','deny_cancel','engrave','engraved','collect'];
            if (in_array($to,$special,true)) {
                $to=$from;
                if ($newStatus==='collect') {
                    if ($from!=='delivered'||$order['payment_method']!=='COD'||$pay!=='unpaid') throw new DomainException('Không thể thu COD.');
                    $this->execute("UPDATE orders SET payment_status='paid',paid_at=NOW() WHERE id=?",[$orderId]);
                    $label='Đã thu tiền COD';
                } elseif ($newStatus==='request_cancel' && $customer && $early && !$f['cancellation'] && !$f['engraving'] && $note!=='') {
                    $this->execute('UPDATE order_workflow SET cancellation=? WHERE order_id=?',[$note,$orderId]);
                    $label='Khách yêu cầu hủy';
                } elseif ($newStatus==='deny_cancel' && $early && $f['cancellation'] && $note!=='') {
                    $this->execute('UPDATE order_workflow SET cancellation=NULL WHERE order_id=?',[$orderId]);
                    $label='Từ chối yêu cầu hủy';
                    $data['public']=$note;
                } elseif (in_array($newStatus,['engrave','engraved'],true) && $custom && $early && !$violation && !$f['cancellation']
                    && $order['payment_method']==='VNPAY' && $pay==='paid' && $f['engraving']===($newStatus==='engrave'?'':'engrave')) {
                    $this->execute('UPDATE order_workflow SET engraving=? WHERE order_id=?',[$newStatus,$orderId]);
                    $label=$newStatus==='engrave'?'Đang khắc tên':'Đã khắc tên';
                } else throw new DomainException('Không thể xử lý yêu cầu này. Kiểm tra trạng thái và lý do.');
            } else {
                if (!in_array($to,OrderFlow::NEXT[$from]??[],true)) throw new DomainException('Không được chuyển trạng thái này.');
                if (($f['cancellation']||$violation) && !in_array($to,['cancelled','returning','returned'],true)) throw new DomainException('Xử lý yêu cầu hủy hoặc vi phạm trước.');
                if (!in_array($to,['cancelled','returning','returned','delivery_failed'],true)) {
                    if ($order['requires_cod_review']) throw new DomainException('Phải duyệt COD trước.');
                    if (($custom && $order['payment_method']!=='VNPAY') || ($pay!=='paid' && ($order['payment_method']!=='COD'||$pay!=='unpaid'||$to==='completed'))) throw new DomainException('Đơn chưa đủ điều kiện thanh toán.');
                }
                $label=OrderFlow::STATES[$to];
                if ($to==='shipping') {
                    if ($custom && $f['engraving']!=='engraved') throw new DomainException('Chưa khắc tên xong.');
                    $carrier=trim((string)($input['carrier']??''));
                    $tracking=trim((string)($input['tracking']??''));
                    $eta=(string)($input['eta']??'');
                    if ($carrier===''||$tracking===''||strlen($carrier)>100||strlen($tracking)>100||!preg_match('/^\d{4}-\d\d-\d\d$/D',$eta)||date('Y-m-d',strtotime($eta))!==$eta||$eta<date('Y-m-d')) throw new DomainException('Kiểm tra vận đơn và ngày giao dự kiến.');
                    $this->execute('UPDATE order_workflow SET attempts=attempts+1,carrier=?,tracking=?,eta=?,failure=NULL WHERE order_id=?',[$carrier,$tracking,$eta,$orderId]);
                    $this->execute('UPDATE orders SET delivery_failure_reason=NULL WHERE id=?',[$orderId]);
                    $label='Giao lần '.($f['attempts']+1);
                    $data+=compact('carrier','tracking','eta');
                }
                $reason=(string)($input['reason']??'');
                if ($to==='delivery_failed') {
                    if (!isset(OrderFlow::FAIL[$reason]) || ($reason==='other' && !$note)) throw new DomainException('Thiếu nguyên nhân.');
                    $this->execute('UPDATE order_workflow SET failure=? WHERE order_id=?',[$reason,$orderId]);
                    $this->execute('UPDATE orders SET delivery_failure_reason=? WHERE id=?',[OrderFlow::FAIL[$reason],$orderId]);
                    $label.=' · '.OrderFlow::FAIL[$reason];
                }
                if (in_array($to,['cancelled','returned'],true)) {
                    if ($order['stock_restocked'] || !$details) throw new DomainException('Đơn đã hoàn kho hoặc thiếu chi tiết.');
                    if ($to==='cancelled') {
                        if (!isset(OrderFlow::CANCEL[$reason])||(!$note && (in_array($reason,['other','changed'],true)||$f['engraving']))) throw new DomainException('Cần chọn nguyên nhân và ghi rõ căn cứ khi hủy.');
                        $label.=' · '.OrderFlow::CANCEL[$reason];
                        $data['responsible']=match($reason){
                            'changed','mistake'=>'Khách hàng','store','stock','damage'=>'Cửa hàng',
                            'system','payment'=>'Hệ thống',default=>'Chưa xác định'};
                        $this->execute('UPDATE order_workflow SET cancellation=NULL WHERE order_id=?',[$orderId]);
                    }
                    $conditions=[];
                    foreach ($details as $item) {
                        $k=$item['id'];
                        $cond=$to==='returned'?($input['condition'][$k]??''):'ok';
                        if ($f['engraving'] && trim((string)$item['custom_note'])!=='' && $cond==='ok') $cond='custom';
                        if (!isset(OrderFlow::ITEM[$cond])) throw new DomainException('Chọn tình trạng từng dòng sản phẩm.');
                        $conditions[$k]=$cond;
                        $data['items'][$k]=OrderFlow::ITEM[$cond].' × '.$item['quantity'];
                    }
                    $inventoryChanges=$this->cancelLockedOrder($orderId,$order,$performedBy,$conditions,$to);
                    if ($pay==='paid') $this->execute("UPDATE orders SET payment_status='refund_pending' WHERE id=?",[$orderId]);
                } else $this->execute('UPDATE orders SET status=? WHERE id=?',[$to,$orderId]);
                if ($order['user_id'] && ($to==='completed'||($to==='cancelled'&&$early&&$reason==='changed'&&!$violation))) {
                    $anti=new AntiFraudModel();
                    $settings=$anti->getSettings();
                    $ok=$to==='completed';
                    if ((int)($settings[$ok?'rule_received_success_enabled':'rule_cancel_after_confirm_enabled']??1)) {
                        $data['score']=$anti->applyEvent($this->conn,$order['user_id'],$orderId,$ok?'order_completed':'cancel_after_confirm',
                            $ok?(int)($settings['receive_success_add']??5):-(int)($settings['cancel_after_confirm_deduct']??5),$label,$performedBy);
                    }
                }
            }
            $this->execute('UPDATE order_workflow SET revision=revision+1 WHERE order_id=?',[$orderId]);
            $this->event($orderId,$performedBy,$from,$to,$label,$data);
            $newValues=$this->auditValues($this->getById($orderId));
            $this->appendInventoryAuditValues($oldValues,$newValues,$inventoryChanges);
            $this->conn->commit();
            return ['old'=>$oldValues,'new'=>$newValues+['reason'=>$label]];
        } catch(Throwable $e) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            throw $e;
        }
    }

    public function updatePaymentStatus($orderId, $action, $note = '') {
        if (!in_array($action, ['confirm_payment', 'refund_payment'], true)) {
            throw new DomainException('Thao tác thanh toán không hợp lệ.');
        }

        $this->conn->beginTransaction();
        try {
            $order = $this->queryOne("SELECT * FROM orders WHERE id = ? FOR UPDATE", [$orderId]);
            if (!$order) {
                throw new DomainException('Không tìm thấy đơn hàng.');
            }
            $oldValues = $this->auditValues($order);

            if ($action === 'confirm_payment') {
                if (!in_array($order['status'], ['pending', 'confirmed'], true)
                    || !in_array($order['payment_method'], ['QR_PAY', 'BANKING'], true)) {
                    throw new DomainException('Chỉ xác nhận thủ công khoản chuyển khoản của đơn chưa hoàn tất.');
                }
                if ($order['payment_status'] !== 'unpaid') {
                    throw new DomainException('Chỉ có thể xác nhận thanh toán cho đơn chưa thanh toán.');
                }
                $this->execute(
                    "UPDATE orders
                     SET payment_status = 'paid', paid_at = NOW(),
                         payment_note = CASE WHEN ? = '' THEN payment_note ELSE ? END
                     WHERE id = ?",
                    [$note, $note, $orderId]
                );
            } else {
                if ($order['payment_status'] !== 'refund_pending' || trim($note)==='' || !in_array($order['status'],['returned','cancelled'],true)) {
                    throw new DomainException('Chỉ xác nhận khoản chờ hoàn khi có mã đối soát.');
                }
                $this->execute(
                    "UPDATE orders
                     SET payment_status = 'refunded',
                         payment_note = CASE WHEN ? = '' THEN payment_note ELSE ? END
                     WHERE id = ?",
                    [$note, $note, $orderId]
                );
            }

            $this->event($orderId,$_SESSION['user']['id']??null,$order['status'],$order['status'],$action==='refund_payment'?'Đã hoàn tiền':'Đã nhận chuyển khoản',['note'=>$note]);
            $updatedOrder = $this->queryOne(
                'SELECT status, payment_status, payment_method, total_money, stock_restocked FROM orders WHERE id = ?',
                [$orderId]
            );
            $newValues = $this->auditValues($updatedOrder);
            $this->conn->commit();
            return ['old' => $oldValues, 'new' => $newValues];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function markVnpayPaid($orderId, $amount, $paymentReference) {
        $this->conn->beginTransaction();
        try {
            $order = $this->queryOne('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
            if (!$order || $order['payment_method'] !== 'VNPAY'
                || (int)$order['total_money'] !== (int)$amount) {
                $this->conn->rollBack();
                return ['status' => 'invalid'];
            }
            if ($order['payment_status'] === 'paid') {
                $this->conn->commit();
                return ['status' => 'already_paid'];
            }
            if ($order['payment_status'] !== 'unpaid' && !($order['payment_status']==='failed' && $order['status']==='cancelled')) {
                $this->conn->rollBack();
                return ['status' => 'invalid'];
            }
            $wasCancelled = $order['status'] === 'cancelled';
            if (!$wasCancelled && !in_array($order['status'], ['pending', 'confirmed'], true)) {
                $this->conn->rollBack();
                return ['status' => 'invalid'];
            }

            $oldValues = $this->auditValues($order);
            $this->execute(
                "UPDATE orders
                 SET payment_status = 'paid', paid_at = NOW(), payment_reference = ?,
                     personalization_paid = CASE WHEN EXISTS (
                         SELECT 1 FROM order_details od
                         WHERE od.order_id = ? AND od.custom_note IS NOT NULL AND TRIM(od.custom_note) <> ''
                     ) THEN 1 ELSE personalization_paid END
                 WHERE id = ? AND payment_status IN ('unpaid','failed')",
                [$paymentReference, $orderId, $orderId]
            );
            if ($wasCancelled) $this->execute("UPDATE orders SET payment_status='refund_pending' WHERE id=?",[$orderId]);
            $this->event($orderId,null,$order['status'],$order['status'],$wasCancelled?'VNPay về muộn · Chờ hoàn tiền':'Đã nhận VNPay');
            $newValues=$this->auditValues($this->getById($orderId));
            $this->conn->commit();
            return [
                'status'  => $wasCancelled ? 'paid_cancelled' : 'paid',
                'old' => $oldValues,
                'new' => $newValues
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function getVnpayOrderForRetry($orderId) {
        return $this->queryOne(
            "SELECT id, user_id, total_money, status, payment_status, payment_method
             FROM orders
             WHERE id = ? AND payment_method = 'VNPAY'
               AND payment_status = 'unpaid'
               AND status IN ('pending', 'confirmed')",
            [$orderId]
        );
    }

    public function cancelPendingOrderForUser($orderId, $userId) {
        $this->conn->beginTransaction();
        try {
            $order = $this->queryOne(
                "SELECT * FROM orders WHERE id = ? AND user_id = ? FOR UPDATE",
                [$orderId, $userId]
            );
            if (!$order || $order['status'] !== 'pending' || !in_array($order['payment_status'],['unpaid','paid'],true)) {
                $this->conn->rollBack();
                return false;
            }

            $oldValues = $this->auditValues($order);
            $inventoryChanges = $this->cancelLockedOrder($orderId, $order, $userId);
            if ($order['payment_status']==='paid') $this->execute("UPDATE orders SET payment_status='refund_pending' WHERE id=?",[$orderId]);
            $this->event($orderId,$userId,'pending','cancelled','Khách hủy trước xác nhận');
            $updatedOrder = $this->queryOne(
                'SELECT status, payment_status, payment_method, total_money, stock_restocked FROM orders WHERE id = ?',
                [$orderId]
            );
            $newValues = $this->auditValues($updatedOrder);
            $this->appendInventoryAuditValues($oldValues, $newValues, $inventoryChanges);
            $this->conn->commit();
            return ['old' => $oldValues, 'new' => $newValues];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function cancelFailedVnpayOrder($orderId) {
        $this->conn->beginTransaction();
        try {
            $order = $this->queryOne('SELECT * FROM orders WHERE id = ? FOR UPDATE', [(int)$orderId]);
            if (!$order || $order['payment_method'] !== 'VNPAY') {
                $this->conn->rollBack();
                return ['status' => 'not_applicable'];
            }
            if ($order['status'] === 'cancelled') {
                $this->conn->commit();
                return ['status' => 'already_cancelled'];
            }
            if ($order['payment_status'] !== 'unpaid'
                || !in_array($order['status'], ['pending', 'confirmed'], true)) {
                $this->conn->rollBack();
                return ['status' => 'not_applicable'];
            }

            $oldValues = $this->auditValues($order);
            $inventoryChanges = $this->cancelLockedOrder((int)$orderId, $order);
            $this->execute("UPDATE orders SET payment_status='failed' WHERE id=?",[$orderId]);
            $this->event($orderId,null,$order['status'],'cancelled','Thanh toán VNPay thất bại');
            $updatedOrder = $this->queryOne(
                'SELECT status, payment_status, payment_method, total_money, stock_restocked
                 FROM orders WHERE id = ?',
                [(int)$orderId]
            );
            $newValues = $this->auditValues($updatedOrder);
            $this->appendInventoryAuditValues($oldValues, $newValues, $inventoryChanges);
            $this->conn->commit();
            return ['status' => 'cancelled', 'old' => $oldValues, 'new' => $newValues];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    private function cancelLockedOrder($orderId, $order, $performedBy = null, $conditions=[], $end='cancelled') {
        if ($order['status'] !== 'cancelled' && (int)$order['stock_restocked'] === 0) {
            $details = $this->getOrderDetails($orderId);
            $inventoryChanges = [];
            foreach ($details as $item) {
                $variant = $this->queryOne(
                    'SELECT COALESCE(stock_quantity, 0) AS stock_quantity FROM product_variants WHERE id = ? FOR UPDATE',
                    [$item['variant_id']]
                );
                if (!$variant) {
                    throw new RuntimeException('Không tìm thấy màu sản phẩm để hoàn tồn kho.');
                }
                $stockBefore = (int)$variant['stock_quantity'];
                $stockAfter=$stockBefore;
                if (($conditions[$item['id']]??'ok')==='ok') {
                    $stockAfter = $stockBefore + (int)$item['quantity'];
                    $this->execute(
                        "UPDATE product_variants SET stock_quantity = COALESCE(stock_quantity, 0) + ? WHERE id = ?",
                        [$item['quantity'], $item['variant_id']]
                    );
                    StockMovementModel::record(
                        $this->conn,
                        $item['variant_id'],
                        'cancellation',
                        (int)$item['quantity'],
                        $stockAfter,
                        ($end==='returned'?'Nhận hàng hoàn #':'Hoàn kho khi hủy đơn #') . (int)$orderId,
                        $performedBy,
                        'order',
                        (int)$orderId
                    );
                }
                if (!empty($item['flash_sale_item_id'])) {
                    $flashSaleItem = $this->queryOne(
                        'SELECT sold FROM flash_sale_items WHERE id = ? FOR UPDATE',
                        [(int)$item['flash_sale_item_id']]
                    );
                    $saleQuantity = (int)$item['quantity'];
                    if (!$flashSaleItem || (int)$flashSaleItem['sold'] < $saleQuantity) {
                        throw new RuntimeException('Số suất flash sale không khớp khi hoàn đơn.');
                    }
                    $releaseStatement = $this->conn->prepare(
                        'UPDATE flash_sale_items SET sold = sold - ? WHERE id = ? AND sold >= ?'
                    );
                    $releaseStatement->execute([
                        $saleQuantity,
                        (int)$item['flash_sale_item_id'],
                        $saleQuantity
                    ]);
                    if ($releaseStatement->rowCount() !== 1) {
                        throw new RuntimeException('Không thể hoàn số suất flash sale của đơn hàng.');
                    }
                }
                $inventoryChanges[] = [
                    'variant_id' => (int)$item['variant_id'],
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter
                ];
            }
            $this->execute("UPDATE orders SET status=?, cancelled_at=IF(?='cancelled',COALESCE(cancelled_at,NOW()),cancelled_at),
                stock_restocked=1,requires_cod_review=0 WHERE id=?",[$end,$end,$orderId]);
            return $inventoryChanges;
        }

        $this->execute(
            "UPDATE orders
             SET status = 'cancelled', cancelled_at = COALESCE(cancelled_at, CURRENT_TIMESTAMP)
             WHERE id = ?",
            [$orderId]
        );
        return [];
    }

    private function auditValues($order) {
        return [
            'status' => $order['status'] ?? null,
            'payment_status' => $order['payment_status'] ?? null,
            'payment_method' => $order['payment_method'] ?? null,
            'total_money' => $order['total_money'] ?? null,
            'stock_restocked' => isset($order['stock_restocked']) ? (int)$order['stock_restocked'] : null
        ];
    }

    private function appendInventoryAuditValues(&$oldValues, &$newValues, $inventoryChanges) {
        if (!$inventoryChanges) {
            return;
        }

        $oldValues['inventory'] = [];
        $newValues['inventory'] = [];
        foreach ($inventoryChanges as $change) {
            $oldValues['inventory'][] = [
                'variant_id' => $change['variant_id'],
                'stock_quantity' => $change['stock_before']
            ];
            $newValues['inventory'][] = [
                'variant_id' => $change['variant_id'],
                'stock_quantity' => $change['stock_after']
            ];
        }
    }

    public function confirmViolation($orderId, $violationType, $reason, $note, $performedBy) {
        $allowed = [
            'reject_no_reason',
            'intentional_fake'
        ];
        if (!in_array($violationType, $allowed, true)) {
            throw new DomainException('Loại vi phạm không hợp lệ.');
        }
        $this->conn->beginTransaction();
        try {
            $order = $this->queryOne('SELECT * FROM orders WHERE id = ? FOR UPDATE', [(int)$orderId]);
            if (!$order || (int)($order['user_id'] ?? 0) <= 0) {
                throw new DomainException('Chỉ có thể xác minh vi phạm đối với đơn của tài khoản khách hàng.');
            }
            if (!isset(OrderFlow::violations($order,$this->flow($orderId))[$violationType]) || trim($reason)==='' || strlen($reason)>500 || strlen($note)>2000)
                throw new DomainException('Đơn hoặc lý do không đủ điều kiện xác minh.');
            $existing = $this->queryOne(
                'SELECT id, status FROM order_risk_reviews WHERE order_id = ? AND (violation_type = ? OR status = \'confirmed\') ORDER BY id DESC LIMIT 1',
                [(int)$orderId, $violationType]
            );
            if ($existing) {
                if ($existing['status'] === 'confirmed') {
                    $this->conn->rollBack();
                    return ['status' => 'already_confirmed'];
                }
                throw new DomainException('Vi phạm này đã được hoàn tác; không thể ghi nhận lại trên cùng đơn.');
            }

            $antiFraud = new AntiFraudModel();
            $settings = $antiFraud->getSettings();
            $ruleKey = $violationType === 'intentional_fake'
                ? 'rule_fake_order_enabled'
                : 'rule_reject_no_reason_enabled';
            if ((int)($settings[$ruleKey] ?? 1) !== 1) {
                throw new DomainException('Quy tắc ghi nhận vi phạm này đang được tắt.');
            }
            $deduct = $violationType === 'intentional_fake'
                ? (int)($settings['intentional_fake_deduct'] ?? 50)
                : (int)($settings['reject_no_reason_deduct'] ?? 30);

            $reputation=$this->queryOne('SELECT points FROM customer_reputation WHERE user_id=? FOR UPDATE',[$order['user_id']]);
            if (!$reputation) $reputation=['points'=>(int)($settings['default_points']??100)];
            $before = (int)$reputation['points'];
            $event = $antiFraud->applyEvent(
                $this->conn,
                (int)$order['user_id'],
                (int)$orderId,
                $violationType,
                -$deduct,
                trim($reason),
                (int)$performedBy
            );
            $after = $event ? (int)$event['after'] : $before;
            $actualDelta = $event ? (int)$event['delta'] : 0;

            $this->execute(
                'INSERT INTO order_risk_reviews
                 (order_id, user_id, violation_type, reason, admin_note, points_before,
                  points_delta, points_after, status, reviewed_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'confirmed\', ?)',
                [
                    (int)$orderId,
                    (int)$order['user_id'],
                    $violationType,
                    trim($reason),
                    trim($note),
                    $before,
                    $actualDelta,
                    $after,
                    (int)$performedBy
                ]
            );
            $this->event($orderId,$performedBy,$order['status'],$order['status'],'Đã cập nhật điểm uy tín',['delta'=>$actualDelta,'reason'=>$reason]);
            $this->conn->commit();
            return [
                'status' => 'confirmed',
                'before' => $before,
                'after' => $after,
                'delta' => $actualDelta
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function approveCodReview($orderId, $performedBy) {
        $this->conn->beginTransaction();
        try {
            $order = $this->queryOne(
                "SELECT id, requires_cod_review FROM orders WHERE id = ? AND payment_method = 'COD' AND status='pending' AND requires_cod_review=1 FOR UPDATE",
                [(int)$orderId]
            );
            if (!$order) {
                throw new DomainException('Chỉ duyệt đơn COD cần xác minh.');
            }
            $this->execute(
                'UPDATE orders SET requires_cod_review = 0 WHERE id = ?',
                [(int)$orderId]
            );
            $this->event($orderId,$performedBy,'pending','pending','Đã duyệt COD');
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function undoViolation($reviewId, $performedBy) {
        $this->conn->beginTransaction();
        try {
            $review = $this->queryOne(
                'SELECT * FROM order_risk_reviews WHERE id = ? FOR UPDATE',
                [(int)$reviewId]
            );
            if (!$review) {
                throw new DomainException('Không tìm thấy bản ghi vi phạm.');
            }
            if ($review['status'] === 'reversed') {
                $this->conn->rollBack();
                return false;
            }

            $reputation = $this->queryOne(
                'SELECT points FROM customer_reputation WHERE user_id = ? FOR UPDATE',
                [(int)$review['user_id']]
            );
            $current = (int)($reputation['points'] ?? 100);
            $restoreTo = max(0,min(100,$current-(int)$review['points_delta']));
            $this->execute(
                'UPDATE customer_reputation SET points = ? WHERE user_id = ?',
                [$restoreTo, (int)$review['user_id']]
            );
            $this->execute(
                "UPDATE order_risk_reviews
                 SET status = 'reversed', reversed_at = NOW(), reversed_by = ?
                 WHERE id = ?",
                [(int)$performedBy, (int)$reviewId]
            );
            $this->execute(
                'UPDATE reputation_logs
                 SET is_undone = 1
                 WHERE order_id = ? AND event_type = ? AND is_undone = 0',
                [(int)$review['order_id'], (string)$review['violation_type']]
            );
            $this->execute(
                'INSERT INTO reputation_logs
                 (user_id, order_id, event_type, points_before, points_after, points_delta, reason, performed_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    (int)$review['user_id'],
                    (int)$review['order_id'],
                    (string)$review['violation_type'] . '_undo',
                    $current,
                    $restoreTo,
                    $restoreTo - $current,
                    'Hoàn tác xác minh vi phạm',
                    (int)$performedBy
                ]
            );
            if ($review['violation_type'] === 'reject_no_reason') {
                $this->execute(
                    'UPDATE customer_reputation SET rejected_orders = GREATEST(0, rejected_orders - 1) WHERE user_id = ?',
                    [(int)$review['user_id']]
                );
            } elseif ($review['violation_type'] === 'intentional_fake') {
                $this->execute(
                    'UPDATE customer_reputation SET fake_orders = GREATEST(0, fake_orders - 1) WHERE user_id = ?',
                    [(int)$review['user_id']]
                );
            }
            $state=$this->getById($review['order_id'])['status'];
            $this->event($review['order_id'],$performedBy,$state,$state,'Hoàn tác vi phạm',['delta'=>$restoreTo-$current]);
            $this->conn->commit();
            return [
                'before' => $current,
                'after' => $restoreTo
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function getStats() {
        $totals=$this->queryOne("SELECT SUM(total_money) gross,
            SUM(IF(payment_status IN ('paid','refunded','refund_pending'),total_money,0)) collected,
            SUM(IF(payment_status='unpaid' AND status NOT IN ('cancelled','returned'),total_money,0)) outstanding,
            SUM(IF(payment_status='refunded',total_money,0)) refunded,
            SUM(IF(payment_status='refund_pending',total_money,0)) awaiting_refund,
            SUM(IF(status='cancelled',total_money,0)) cancelled,
            SUM(IF(status='returned',total_money,0)) returned,
            SUM(IF(EXISTS(SELECT 1 FROM order_risk_reviews rr WHERE rr.order_id=orders.id AND rr.status='confirmed'),total_money,0)) fraud
            FROM orders");
        $totals['net']=(int)$totals['collected']-(int)$totals['refunded'];
        $revenue = $this->queryOne(
            "SELECT COALESCE(SUM(total_money), 0) AS total
             FROM orders
             WHERE payment_status = 'paid' AND status <> 'cancelled'"
        );
        $pendingOrders = $this->queryOne("SELECT COUNT(*) AS total FROM orders WHERE status = 'pending'");
        $totalProducts = $this->queryOne("SELECT COUNT(*) AS total FROM products");
        $totalUsers = $this->queryOne("SELECT COUNT(*) AS total FROM users WHERE role = 'customer'");

        $inventorySettings = $this->queryOne(
            'SELECT low_stock_threshold FROM inventory_settings WHERE id = 1'
        );
        if (!$inventorySettings) {
            throw new RuntimeException('Không tìm thấy cài đặt tồn kho. Vui lòng chạy migration kho.');
        }
        $inventoryThreshold = (int)$inventorySettings['low_stock_threshold'];
        $lowStock = $this->queryAll("
            SELECT p.id AS product_id, pv.id AS variant_id, p.name, pv.color_name, pv.stock_quantity
            FROM product_variants pv
            JOIN products p ON pv.product_id = p.id
            WHERE pv.stock_quantity > 0 AND pv.stock_quantity <= ?
            ORDER BY pv.stock_quantity ASC, p.name ASC
            LIMIT 10
        ", [$inventoryThreshold]);

        $databaseDate = $this->queryOne('SELECT CURDATE() AS today');
        $today = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $databaseDate['today'],
            new DateTimeZone('UTC')
        );
        if ($today === false) {
            throw new RuntimeException('Không thể xác định ngày của máy chủ cơ sở dữ liệu.');
        }
        $sevenDays = $this->queryAll(
            "SELECT DATE(COALESCE(paid_at,created_at)) AS period, SUM(total_money) AS revenue
             FROM orders
             WHERE payment_status = 'paid' AND status <> 'cancelled'
               AND COALESCE(paid_at,created_at) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
               AND COALESCE(paid_at,created_at) < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
             GROUP BY DATE(COALESCE(paid_at,created_at))"
        );
        $thirtyDays = $this->queryAll(
            "SELECT DATE(COALESCE(paid_at,created_at)) AS period, SUM(total_money) AS revenue
             FROM orders
             WHERE payment_status = 'paid' AND status <> 'cancelled'
               AND COALESCE(paid_at,created_at) >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
               AND COALESCE(paid_at,created_at) < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
             GROUP BY DATE(COALESCE(paid_at,created_at))"
        );
        $twelveMonths = $this->queryAll(
            "SELECT DATE_FORMAT(COALESCE(paid_at,created_at), '%Y-%m') AS period, SUM(total_money) AS revenue
             FROM orders
             WHERE payment_status = 'paid' AND status <> 'cancelled'
               AND COALESCE(paid_at,created_at) >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 11 MONTH), '%Y-%m-01')
               AND COALESCE(paid_at,created_at) < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
             GROUP BY DATE_FORMAT(COALESCE(paid_at,created_at), '%Y-%m')"
        );
        $statusCounts = $this->queryAll(
            'SELECT status, COUNT(*) AS total FROM orders GROUP BY status'
        );
        $paymentRevenue = $this->queryAll(
            "SELECT payment_method, SUM(total_money) AS revenue, COUNT(*) AS total
             FROM orders
             WHERE payment_status = 'paid' AND status <> 'cancelled'
             GROUP BY payment_method
             ORDER BY revenue DESC"
        );
        $bestSellers = $this->queryAll(
            "SELECT p.id AS product_id, p.name, SUM(od.quantity) AS quantity_sold,
                    SUM(od.quantity * od.price) AS revenue
             FROM order_details od
             JOIN orders o ON o.id = od.order_id
             JOIN product_variants pv ON pv.id = od.variant_id
             JOIN products p ON p.id = pv.product_id
             WHERE o.payment_status = 'paid' AND o.status <> 'cancelled'
             GROUP BY p.id, p.name
             ORDER BY quantity_sold DESC, revenue DESC, p.id ASC
             LIMIT 10"
        );
        $latestOrders = $this->queryAll(
            "SELECT id, customer_name, total_money, payment_method, payment_status, status, created_at
             FROM orders
             ORDER BY created_at DESC, id DESC
             LIMIT 10"
        );

        return [
            'revenue' => (int)$revenue['total'],
            'pending_orders' => (int)$pendingOrders['total'],
            'total_products' => (int)$totalProducts['total'],
            'total_users' => (int)$totalUsers['total'],
            'low_stock' => $lowStock,
            'inventory_threshold' => $inventoryThreshold,
            'revenue_charts' => [
                'seven_days' => $this->buildDailySeries($sevenDays, $today, 7),
                'thirty_days' => $this->buildDailySeries($thirtyDays, $today, 30),
                'twelve_months' => $this->buildMonthlySeries($twelveMonths, $today, 12)
            ],
            'totals'=>$totals,
            'status_counts' => $statusCounts,
            'payment_revenue' => $paymentRevenue,
            'best_sellers' => $bestSellers,
            'latest_orders' => $latestOrders
        ];
    }

    private function buildDailySeries($rows, DateTimeImmutable $today, $days) {
        $revenues = [];
        foreach ($rows as $row) {
            $revenues[$row['period']] = (int)$row['revenue'];
        }

        $labels = [];
        $values = [];
        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $date = $today->modify('-' . $offset . ' days');
            $key = $date->format('Y-m-d');
            $labels[] = $date->format('d/m');
            $values[] = $revenues[$key] ?? 0;
        }
        return ['labels' => $labels, 'values' => $values];
    }

    private function buildMonthlySeries($rows, DateTimeImmutable $today, $months) {
        $revenues = [];
        foreach ($rows as $row) {
            $revenues[$row['period']] = (int)$row['revenue'];
        }

        $labels = [];
        $values = [];
        $firstMonth = $today->modify('first day of this month')->modify('-' . ($months - 1) . ' months');
        for ($offset = 0; $offset < $months; $offset++) {
            $month = $firstMonth->modify('+' . $offset . ' months');
            $key = $month->format('Y-m');
            $labels[] = $month->format('m/Y');
            $values[] = $revenues[$key] ?? 0;
        }
        return ['labels' => $labels, 'values' => $values];
    }
}
