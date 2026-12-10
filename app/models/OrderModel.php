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
        $order = $this->getById($orderId);
        if (!$order) return false;

        if ($newStatus === 'completed' && $order['status'] !== 'completed') {
            $details = $this->getOrderDetails($orderId);
            foreach ($details as $item) {
                $this->execute(
                    "UPDATE product_variants SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ?",
                    [$item['quantity'], $item['variant_id']]
                );
            }
        }

        return $this->execute("UPDATE orders SET status = ? WHERE id = ?", [$newStatus, $orderId]);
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