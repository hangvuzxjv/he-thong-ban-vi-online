<?php
class CouponModel extends Database {
    public function getAll() {
        return $this->queryAll("SELECT * FROM coupons ORDER BY id DESC");
    }

    public function create($code, $type, $value, $minOrder, $expiryDate) {
        $sql = "INSERT INTO coupons (code, discount_type, discount_value, min_order, expiry_date) VALUES (?, ?, ?, ?, ?)";
        return $this->execute($sql, [strtoupper($code), $type, $value, $minOrder, $expiryDate]);
    }

    public function delete($id) {
        return $this->execute("DELETE FROM coupons WHERE id = ?", [$id]);
    }
}