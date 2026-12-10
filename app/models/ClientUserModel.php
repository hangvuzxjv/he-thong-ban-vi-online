<?php
class ClientUserModel extends Database {
    public function findByEmail($email) {
        return $this->queryOne("SELECT * FROM users WHERE email = ?", [$email]);
    }

    public function register($fullname, $email, $password, $phone = '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (fullname, email, password, phone, role, status) VALUES (?, ?, ?, ?, 'customer', 1)";
        return $this->execute($sql, [$fullname, $email, $hash, $phone !== '' ? $phone : null]);
    }

    public function getOrdersByUser($userId) {
        return $this->queryAll("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC", [$userId]);
    }

    public function getOrderDetails($orderId) {
        $sql = "SELECT od.*, pv.color_name, p.name AS product_name 
                FROM order_details od
                JOIN product_variants pv ON od.variant_id = pv.id
                JOIN products p ON pv.product_id = p.id
                WHERE od.order_id = ?";
        return $this->queryAll($sql, [$orderId]);
    }
}