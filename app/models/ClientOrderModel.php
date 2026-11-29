<?php
class ClientOrderModel extends Database {
    public function getVariantInfo($variantId) {
        $sql = "SELECT pv.*, p.name AS product_name, p.price, p.sale_price, p.thumbnail 
                FROM product_variants pv 
                JOIN products p ON pv.product_id = p.id 
                WHERE pv.id = ?";
        return $this->queryOne($sql, [$variantId]);
    }

    public function getValidCoupon($code, $subtotal) {
        $sql = "SELECT * FROM coupons WHERE code = ? AND expiry_date >= CURDATE() AND min_order <= ?";
        return $this->queryOne($sql, [strtoupper($code), $subtotal]);
    }

    public function createOrder($data, $cartItems) {
        $sql = "INSERT INTO orders (user_id, coupon_id, customer_name, phone, shipping_address, total_money, payment_method, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
        $this->execute($sql, [
            $data['user_id'],
            $data['coupon_id'],
            $data['customer_name'],
            $data['phone'],
            $data['shipping_address'],
            $data['total_money'],
            $data['payment_method']
        ]);

        $orderId = $this->lastInsertId();

        foreach ($cartItems as $item) {
            $detailSql = "INSERT INTO order_details (order_id, variant_id, quantity, price, custom_note) 
                          VALUES (?, ?, ?, ?, ?)";
            $this->execute($detailSql, [
                $orderId,
                $item['variant_id'],
                $item['quantity'],
                $item['price'],
                $item['custom_note']
            ]);
        }

        return $orderId;
    }
}