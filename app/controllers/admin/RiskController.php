<?php
class RiskController extends Controller {
    private $antiFraud;

    public function __construct() {
        $this->antiFraud = $this->model('AntiFraudModel');
    }

    public function index() {
        $dateFrom = $this->validDate($this->queryString('date_from'));
        $dateTo = $this->validDate($this->queryString('date_to'));
        $where = "o.created_at >= COALESCE(NULLIF(?, ''), DATE_SUB(NOW(), INTERVAL 30 DAY))
                  AND o.created_at < COALESCE(DATE_ADD(NULLIF(?, ''), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 1 DAY))";
        $params = [$dateFrom, $dateTo];

        $fraudOrders = (int)$this->antiFraud->queryOne(
            "SELECT COUNT(*) AS total
             FROM order_risk_reviews rr
             JOIN orders o ON o.id = rr.order_id
             WHERE rr.status = 'confirmed' AND o.payment_method='COD' AND o.status IN ('completed','returned','delivered','delivery_failed','returning') AND $where",
            $params
        )['total'];
        $restricted = (int)$this->antiFraud->queryOne(
            "SELECT COUNT(*) AS total FROM cod_restrictions
             WHERE status = 1 AND (expires_at IS NULL OR expires_at > NOW())"
        )['total'];
        $pendingReviews = (int)$this->antiFraud->queryOne(
            "SELECT COUNT(*) AS total FROM orders o
             WHERE o.requires_cod_review = 1 AND o.status IN ('pending','confirmed')"
        )['total'];
        $codResults = (int)$this->antiFraud->queryOne(
            "SELECT COUNT(*) AS total FROM orders o
             WHERE o.payment_method = 'COD'
               AND o.status IN ('completed','returned','delivered','delivery_failed','returning')
               AND $where",
            $params
        )['total'];
        $fraudValue = (int)$this->antiFraud->queryOne(
            "SELECT COALESCE(SUM(o.total_money), 0) AS total
             FROM order_risk_reviews rr
             JOIN orders o ON o.id = rr.order_id
             WHERE rr.status = 'confirmed' AND o.payment_method='COD' AND o.status IN ('completed','returned','delivered','delivery_failed','returning') AND $where",
            $params
        )['total'];
        $chartRows = $this->antiFraud->queryAll(
            "SELECT DATE(o.created_at) AS day,
                    COUNT(DISTINCT CASE WHEN rr.status = 'confirmed' THEN rr.id END) AS fraud,
                    COUNT(DISTINCT o.id) AS cod_result
             FROM orders o
             LEFT JOIN order_risk_reviews rr ON rr.order_id = o.id
             WHERE o.payment_method = 'COD' AND o.status IN ('completed','returned','delivered','delivery_failed','returning')
               AND $where
             GROUP BY DATE(o.created_at)
             ORDER BY day ASC",
            $params
        );

        $this->view('admin/risk/index', [
            'title' => 'Tổng quan rủi ro',
            'fraudOrders' => $fraudOrders,
            'restrictedCount' => $restricted,
            'pendingReviews' => $pendingReviews,
            'fraudRate' => $codResults > 0 ? round($fraudOrders * 100 / $codResults, 2) : 0,
            'fraudValue' => $fraudValue,
            'chartRows' => $chartRows,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'activeRiskSection' => 'overview'
        ]);
    }

    public function customers() {
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            $this->requireAdmin();
            $id=(int)($_POST['user_id']??0);
            $old=filter_var($_POST['previous']??null,FILTER_VALIDATE_INT);
            $target=filter_var($_POST['target']??null,FILTER_VALIDATE_INT);
            $reason=trim((string)($_POST['reason']??''));
            try {
                $this->antiFraud->correctPoints($id,$old,$target,$reason,(int)$_SESSION['user']['id']);
                $this->logActivity('risk.corrected','user',$id,['points'=>$old],['points'=>$target,'reason'=>$reason]);
                $_SESSION['correction_notice']='Đã điều chỉnh điểm.';
            } catch (DomainException $e) { $_SESSION['correction_notice']=$e->getMessage(); }
            $this->redirect('admin/risk/customers');return;
        }
        $search = $this->queryString('search');
        $level = $this->queryString('level');
        $where = ["u.role = 'customer'"];
        $params = [];
        if ($search !== '') {
            $where[] = '(u.fullname LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR CAST(u.id AS CHAR) LIKE ?)';
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term, $term);
        }
        $from = ' FROM users u LEFT JOIN customer_reputation cr ON cr.user_id = u.id
                  WHERE ' . implode(' AND ', $where);
        $items = $this->antiFraud->paginate(
            'SELECT u.*, COALESCE(cr.points,100) AS points,
                    COALESCE(cr.successful_orders,0) AS successful_orders,
                    COALESCE(cr.rejected_orders,0) AS rejected_orders,
                    COALESCE(cr.fake_orders,0) AS fake_orders' . $from,
            'SELECT COUNT(*) AS total' . $from,
            $params,
            $this->currentPage(),
            15
        );
        $filtered = [];
        foreach ($items['items'] as $customer) {
            $classified = $this->antiFraud->classify((int)$customer['points']);
            if ($level !== '' && $classified['key'] !== $level) {
                continue;
            }
            $customer['level'] = $classified;
            $customer['cod_unfinished'] = (int)$this->antiFraud->queryOne(
                "SELECT COUNT(*) AS total FROM orders
                 WHERE user_id = ? AND payment_method = 'COD'
                   AND status NOT IN ('cancelled','completed','returned')",
                [(int)$customer['id']]
            )['total'];
            $customer['cod_restricted'] = (bool)$this->antiFraud->queryOne(
                "SELECT id FROM cod_restrictions
                 WHERE user_id = ? AND status = 1
                   AND (expires_at IS NULL OR expires_at > NOW())
                 LIMIT 1",
                [(int)$customer['id']]
            );
            $filtered[] = $customer;
        }
        $items['items'] = $filtered;

        $this->view('admin/risk/customers', [
            'title' => 'Điểm uy tín khách hàng',
            'customers' => $items['items'],
            'pagination' => $items['pagination'],
            'search' => $search,
            'level' => $level,
            'activeRiskSection' => 'customers'
        ]);
    }

    public function restrictions() {
        $notice = '';
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            try {
                if ($action === 'add') {
                    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
                    $phone = trim((string)($_POST['phone'] ?? ''));
                    $reason = trim((string)($_POST['reason'] ?? ''));
                    $expiresAt = trim((string)($_POST['expires_at'] ?? ''));
                    if ($reason === '') {
                        throw new DomainException('Vui lòng nhập lý do bắt buộc.');
                    }
                    if ($userId === false) {
                        $userId = null;
                    }
                    if ($userId === null && $phone === '') {
                        throw new DomainException('Vui lòng chọn tài khoản hoặc nhập số điện thoại.');
                    }
                    $normalizedPhone = $phone !== '' ? $this->antiFraud->normalizePhone($phone) : null;
                    if ($expiresAt !== '' && strtotime($expiresAt) === false) {
                        throw new DomainException('Ngày hết hạn không hợp lệ.');
                    }
                    $this->antiFraud->execute(
                        'INSERT INTO cod_restrictions
                         (user_id, normalized_phone, reason, starts_at, expires_at, status, performed_by)
                         VALUES (?, ?, ?, NOW(), ?, 1, ?)',
                        [
                            $userId,
                            $normalizedPhone,
                            $reason,
                            $expiresAt !== '' ? date('Y-m-d H:i:s', strtotime($expiresAt)) : null,
                            (int)$_SESSION['user']['id']
                        ]
                    );
                    $this->logActivity('cod_restriction.added', 'cod_restriction', $this->antiFraud->lastInsertId());
                    $notice = 'Đã thêm hạn chế COD.';
                } elseif ($action === 'restore') {
                    $restrictionId = filter_var($_POST['restriction_id'] ?? null, FILTER_VALIDATE_INT);
                    if ($restrictionId === false) {
                        throw new DomainException('Không tìm thấy hạn chế COD.');
                    }
                    $this->antiFraud->execute(
                        'UPDATE cod_restrictions
                         SET status = 0, restored_at = NOW(), restored_by = ?
                         WHERE id = ?',
                        [(int)$_SESSION['user']['id'], (int)$restrictionId]
                    );
                    $this->logActivity('cod_restriction.restored', 'cod_restriction', (int)$restrictionId);
                    $notice = 'Đã khôi phục quyền COD.';
                } else {
                    throw new DomainException('Thao tác không hợp lệ.');
                }
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }
        }

        $search = $this->queryString('search');
        $params = [];
        $where = '1 = 1';
        if ($search !== '') {
            $where = '(u.fullname LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR cr.normalized_phone LIKE ?)';
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term, $term);
        }
        $rows = $this->antiFraud->paginate(
            'SELECT cr.*, u.fullname, u.email, u.phone, actor.fullname AS actor_name
             FROM cod_restrictions cr
             LEFT JOIN users u ON u.id = cr.user_id
             LEFT JOIN users actor ON actor.id = cr.performed_by
             WHERE ' . $where . ' ORDER BY cr.created_at DESC',
            'SELECT COUNT(*) AS total FROM cod_restrictions cr
             LEFT JOIN users u ON u.id = cr.user_id
             WHERE ' . $where,
            $params,
            $this->currentPage(),
            15
        );
        $customers = $this->antiFraud->queryAll(
            "SELECT id, fullname, email, phone FROM users
             WHERE role = 'customer' ORDER BY fullname ASC"
        );
        $this->view('admin/risk/restrictions', [
            'title' => 'Danh sách hạn chế COD',
            'restrictions' => $rows['items'],
            'pagination' => $rows['pagination'],
            'customers' => $customers,
            'search' => $search,
            'notice' => $notice,
            'error' => $error,
            'activeRiskSection' => 'restrictions'
        ]);
    }

    public function violations() {
        $rows = $this->antiFraud->paginate(
            'SELECT rr.*, u.fullname, u.email, u.phone, actor.fullname AS reviewer_name
             FROM order_risk_reviews rr
             LEFT JOIN users u ON u.id = rr.user_id
             LEFT JOIN users actor ON actor.id = rr.reviewed_by
             ORDER BY rr.reviewed_at DESC',
            'SELECT COUNT(*) AS total FROM order_risk_reviews',
            [],
            $this->currentPage(),
            15
        );
        $this->view('admin/risk/violations', [
            'title' => 'Lịch sử vi phạm',
            'violations' => $rows['items'],
            'pagination' => $rows['pagination'],
            'activeRiskSection' => 'violations'
        ]);
    }

    public function settings() {
        $notice = '';
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $integerKeys = [
                    'default_points','receive_success_add','cancel_after_confirm_deduct',
                    'reject_no_reason_deduct','intentional_fake_deduct','cod_warn_threshold',
                    'cod_high_risk_threshold','cod_max_trusted','cod_max_warning',
                    'cod_max_high_risk','order_rate_limit_count','order_rate_limit_minutes',
                    'duplicate_order_seconds'
                ];
                foreach ($integerKeys as $key) {
                    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
                    if ($value === false) {
                        throw new DomainException('Cấu hình số phải là số nguyên hợp lệ.');
                    }
                    if ($key === 'default_points' && ($value < 0 || $value > 100)) {
                        throw new DomainException('Điểm uy tín mặc định phải từ 0 đến 100.');
                    }
                    if (in_array($key, [
                        'receive_success_add','cancel_after_confirm_deduct',
                        'reject_no_reason_deduct','intentional_fake_deduct',
                        'cod_warn_threshold','cod_high_risk_threshold'
                    ], true) && ($value < 0 || $value > 100)) {
                        throw new DomainException('Cấu hình điểm và ngưỡng phải nằm trong khoảng 0 đến 100.');
                    }
                    if (in_array($key, ['cod_max_trusted','cod_max_warning','cod_max_high_risk','order_rate_limit_count','order_rate_limit_minutes','duplicate_order_seconds'], true) && $value < 1) {
                        throw new DomainException('Số lượng và thời gian cấu hình phải lớn hơn 0.');
                    }
                    $this->antiFraud->execute(
                        'UPDATE anti_fraud_settings SET setting_value = ? WHERE setting_key = ?',
                        [(string)$value, $key]
                    );
                }
                $toggleKeys = [
                    'rule_received_success_enabled','rule_cancel_after_confirm_enabled',
                    'rule_reject_no_reason_enabled','rule_fake_order_enabled','rule_cod_limits_enabled',
                    'rule_rate_limit_enabled','rule_duplicate_order_enabled','rule_phone_risk_enabled'
                ];
                foreach ($toggleKeys as $key) {
                    $enabled = isset($_POST[$key]) ? '1' : '0';
                    $this->antiFraud->execute(
                        'UPDATE anti_fraud_settings SET setting_value = ? WHERE setting_key = ?',
                        [$enabled, $key]
                    );
                }
                $this->logActivity('anti_fraud.settings_updated', 'anti_fraud_settings', null);
                $notice = 'Đã lưu cấu hình chống bom hàng.';
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }
        }
        $this->view('admin/risk/settings', [
            'title' => 'Cấu hình chống bom hàng',
            'settings' => $this->antiFraud->getSettings(),
            'notice' => $notice,
            'error' => $error,
            'activeRiskSection' => 'settings'
        ]);
    }

    private function validDate($value) {
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : '';
    }
}
