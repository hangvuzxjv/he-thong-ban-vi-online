<?php
class OrderModel extends Database {
    public function getAll($filters = [], $page = 1, $perPage = 15) {
        $where = ['1 = 1'];
        $params = [];

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            if (preg_match('/^#\d+$/', $search)) {
                $search = substr($search, 1);
            }
            $where[] = "(CAST(o.id AS CHAR) LIKE ? OR o.customer_name LIKE ? OR u.email LIKE ? OR o.phone LIKE ?)";
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term, $term);
        }

        $status = $filters['status'] ?? '';
        if (in_array($status, ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'], true)) {
            $where[] = 'o.status = ?';
            $params[] = $status;
        }

        $paymentStatus = $filters['payment_status'] ?? '';
        if (in_array($paymentStatus, ['unpaid', 'paid', 'refunded'], true)) {
            $where[] = 'o.payment_status = ?';
            $params[] = $paymentStatus;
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

        $from = ' FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE ' . implode(' AND ', $where);
        return $this->paginate(
            'SELECT o.*, u.email AS customer_email' . $from . ' ORDER BY o.created_at DESC, o.id DESC',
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
                WHERE od.order_id = ?";
        return $this->queryAll($sql, [$orderId]);
    }

    public function updateStatus($orderId, $newStatus) {
        if (!in_array($newStatus, ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'], true)) {
            return false;
        }

        $this->conn->beginTransaction();
        try {
            $order = $this->queryOne("SELECT * FROM orders WHERE id = ? FOR UPDATE", [$orderId]);
            if (!$order) {
                $this->conn->rollBack();
                return false;
            }

            if (in_array($newStatus, ['shipping', 'completed'], true)
                && $order['payment_method'] === 'BANKING'
                && $order['payment_status'] !== 'paid') {
                throw new DomainException(
                    'Không thể chuyển đơn chuyển khoản sang đang giao hoặc đã giao khi chưa xác nhận thanh toán.'
                );
            }

            if ($newStatus === 'cancelled') {
                $this->cancelLockedOrder($orderId, $order);
            } elseif ($newStatus === 'completed' && $order['payment_method'] === 'COD'
                && $order['payment_status'] === 'unpaid') {
                $this->execute(
                    "UPDATE orders
                     SET status = ?, payment_status = 'paid', paid_at = COALESCE(paid_at, NOW())
                     WHERE id = ?",
                    [$newStatus, $orderId]
                );
            } else {
                $this->execute("UPDATE orders SET status = ? WHERE id = ?", [$newStatus, $orderId]);
            }

            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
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

            if ($action === 'confirm_payment') {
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
                if ($order['payment_status'] !== 'paid') {
                    throw new DomainException('Chỉ có thể hoàn tiền cho đơn đã thanh toán.');
                }
                $this->execute(
                    "UPDATE orders
                     SET payment_status = 'refunded',
                         payment_note = CASE WHEN ? = '' THEN payment_note ELSE ? END
                     WHERE id = ?",
                    [$note, $note, $orderId]
                );
            }

            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function cancelPendingOrderForUser($orderId, $userId) {
        $this->conn->beginTransaction();
        try {
            $order = $this->queryOne(
                "SELECT * FROM orders WHERE id = ? AND user_id = ? FOR UPDATE",
                [$orderId, $userId]
            );
            if (!$order || $order['status'] !== 'pending') {
                $this->conn->rollBack();
                return false;
            }

            $this->cancelLockedOrder($orderId, $order);
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    private function cancelLockedOrder($orderId, $order) {
        if ($order['status'] !== 'cancelled' && (int)$order['stock_restocked'] === 0) {
            $details = $this->getOrderDetails($orderId);
            foreach ($details as $item) {
                $this->execute(
                    "UPDATE product_variants SET stock_quantity = stock_quantity + ? WHERE id = ?",
                    [$item['quantity'], $item['variant_id']]
                );
            }
            $this->execute(
                "UPDATE orders SET status = 'cancelled', stock_restocked = 1 WHERE id = ?",
                [$orderId]
            );
            return;
        }

        $this->execute("UPDATE orders SET status = 'cancelled' WHERE id = ?", [$orderId]);
    }

    public function getStats() {
        $revenue = $this->queryOne("SELECT COALESCE(SUM(total_money), 0) AS total FROM orders WHERE payment_status = 'paid'");
        $pendingOrders = $this->queryOne("SELECT COUNT(*) AS total FROM orders WHERE status = 'pending'");
        $totalProducts = $this->queryOne("SELECT COUNT(*) AS total FROM products");
        $totalUsers = $this->queryOne("SELECT COUNT(*) AS total FROM users WHERE role = 'customer'");

        $lowStock = $this->queryAll("
            SELECT p.name, pv.color_name, pv.stock_quantity 
            FROM product_variants pv 
            JOIN products p ON pv.product_id = p.id 
            WHERE pv.stock_quantity <= 5 
            ORDER BY pv.stock_quantity ASC
        ");

        return [
            'revenue' => $revenue['total'],
            'pending_orders' => $pendingOrders['total'],
            'total_products' => $totalProducts['total'],
            'total_users' => $totalUsers['total'],
            'low_stock' => $lowStock
        ];
    }
}