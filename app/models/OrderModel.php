<?php
class OrderModel extends Database {
    public function getAll() {
        return $this->queryAll("SELECT * FROM orders ORDER BY id DESC");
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

            if ($newStatus === 'cancelled') {
                $this->cancelLockedOrder($orderId, $order);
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
        $revenue = $this->queryOne("SELECT COALESCE(SUM(total_money), 0) AS total FROM orders WHERE status = 'completed'");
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