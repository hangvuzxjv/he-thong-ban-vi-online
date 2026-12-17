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
        if (in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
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
        if (!in_array($newStatus, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
            throw new DomainException('Trạng thái đơn hàng không hợp lệ.');
        }

        $this->conn->beginTransaction();
        try {
            $order = $this->queryOne("SELECT * FROM orders WHERE id = ? FOR UPDATE", [$orderId]);
            if (!$order) {
                $this->conn->rollBack();
                return false;
            }
            $oldValues = $this->auditValues($order);
            $inventoryChanges = [];

            $allowedTransitions = [
                'pending' => ['confirmed', 'cancelled'],
                'confirmed' => ['completed', 'cancelled']
            ];
            if (!in_array($newStatus, $allowedTransitions[$order['status']] ?? [], true)) {
                throw new DomainException('Trạng thái đơn hàng hiện tại không cho phép thao tác này.');
            }

            if ($newStatus === 'confirmed' && $order['payment_status'] === 'refunded') {
                throw new DomainException('Không thể xác nhận đơn đã hoàn tiền.');
            }
            if ($newStatus === 'cancelled' && $order['payment_status'] === 'paid') {
                throw new DomainException('Vui lòng hoàn tiền trước khi hủy đơn đã thanh toán.');
            }

            if ($newStatus === 'completed' && $order['payment_status'] === 'refunded') {
                throw new DomainException('Không thể hoàn tất đơn đã được hoàn tiền.');
            }
            if ($newStatus === 'completed' && $order['payment_method'] !== 'COD'
                && $order['payment_status'] !== 'paid') {
                throw new DomainException('Chỉ hoàn tất đơn chuyển khoản sau khi đã xác nhận thanh toán.');
            }

            if ($newStatus === 'cancelled') {
                $inventoryChanges = $this->cancelLockedOrder($orderId, $order);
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
            if ($order['payment_status'] !== 'unpaid') {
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
                 SET payment_status = 'paid', paid_at = NOW(), payment_reference = ?
                 WHERE id = ? AND payment_status = 'unpaid'",
                [$paymentReference, $orderId]
            );
            $updatedOrder = $this->queryOne(
                'SELECT status, payment_status, payment_method, total_money, stock_restocked FROM orders WHERE id = ?',
                [$orderId]
            );
            $newValues = $this->auditValues($updatedOrder);
            $this->conn->commit();
            return [
                'status' => $wasCancelled ? 'paid_cancelled' : 'paid',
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
            if (!$order || $order['status'] !== 'pending' || $order['payment_status'] === 'paid') {
                $this->conn->rollBack();
                return false;
            }

            $oldValues = $this->auditValues($order);
            $inventoryChanges = $this->cancelLockedOrder($orderId, $order);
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

    private function cancelLockedOrder($orderId, $order) {
        if ($order['status'] !== 'cancelled' && (int)$order['stock_restocked'] === 0) {
            $details = $this->getOrderDetails($orderId);
            $inventoryChanges = [];
            foreach ($details as $item) {
                $variant = $this->queryOne(
                    'SELECT COALESCE(stock_quantity, 0) AS stock_quantity FROM product_variants WHERE id = ? FOR UPDATE',
                    [$item['variant_id']]
                );
                if (!$variant) {
                    throw new RuntimeException('Không tìm thấy biến thể để hoàn tồn kho.');
                }
                $stockBefore = (int)$variant['stock_quantity'];
                $stockAfter = $stockBefore + (int)$item['quantity'];
                $this->execute(
                    "UPDATE product_variants SET stock_quantity = COALESCE(stock_quantity, 0) + ? WHERE id = ?",
                    [$item['quantity'], $item['variant_id']]
                );
                $inventoryChanges[] = [
                    'variant_id' => (int)$item['variant_id'],
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter
                ];
            }
            $this->execute(
                "UPDATE orders SET status = 'cancelled', stock_restocked = 1 WHERE id = ?",
                [$orderId]
            );
            return $inventoryChanges;
        }

        $this->execute("UPDATE orders SET status = 'cancelled' WHERE id = ?", [$orderId]);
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

    public function getStats() {
        $revenue = $this->queryOne(
            "SELECT COALESCE(SUM(total_money), 0) AS total
             FROM orders
             WHERE payment_status = 'paid' AND status <> 'cancelled'"
        );
        $pendingOrders = $this->queryOne("SELECT COUNT(*) AS total FROM orders WHERE status = 'pending'");
        $totalProducts = $this->queryOne("SELECT COUNT(*) AS total FROM products");
        $totalUsers = $this->queryOne("SELECT COUNT(*) AS total FROM users WHERE role = 'customer'");

        $lowStock = $this->queryAll("
            SELECT p.id AS product_id, pv.id AS variant_id, p.name, pv.color_name, pv.stock_quantity
            FROM product_variants pv 
            JOIN products p ON pv.product_id = p.id 
            JOIN categories c ON p.category_id = c.id
            WHERE pv.stock_quantity <= 5 AND p.status = 1 AND c.status = 1
            ORDER BY pv.stock_quantity ASC, p.name ASC
            LIMIT 10
        ");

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
            "SELECT DATE(created_at) AS period, SUM(total_money) AS revenue
             FROM orders
             WHERE payment_status = 'paid' AND status <> 'cancelled'
               AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
               AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
             GROUP BY DATE(created_at)"
        );
        $thirtyDays = $this->queryAll(
            "SELECT DATE(created_at) AS period, SUM(total_money) AS revenue
             FROM orders
             WHERE payment_status = 'paid' AND status <> 'cancelled'
               AND created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
               AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
             GROUP BY DATE(created_at)"
        );
        $twelveMonths = $this->queryAll(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS period, SUM(total_money) AS revenue
             FROM orders
             WHERE payment_status = 'paid' AND status <> 'cancelled'
               AND created_at >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 11 MONTH), '%Y-%m-01')
               AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')"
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
            'revenue_charts' => [
                'seven_days' => $this->buildDailySeries($sevenDays, $today, 7),
                'thirty_days' => $this->buildDailySeries($thirtyDays, $today, 30),
                'twelve_months' => $this->buildMonthlySeries($twelveMonths, $today, 12)
            ],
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