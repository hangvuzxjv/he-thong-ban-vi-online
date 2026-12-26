<?php
class CouponModel extends Database {
    public function getAll($filters = [], $page = 1, $perPage = 15) {
        $where = ['1 = 1'];
        $params = [];

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = 'code LIKE ?';
            $params[] = '%' . strtoupper($search) . '%';
        }

        $status = $filters['status'] ?? '';
        if ($status === 'active') {
            $where[] = 'status = 1 AND expiry_date >= CURDATE()';
        } elseif ($status === 'disabled') {
            $where[] = 'status = 0 AND expiry_date >= CURDATE()';
        } elseif ($status === 'expired') {
            $where[] = 'expiry_date < CURDATE()';
        }

        $from = ' FROM coupons WHERE ' . implode(' AND ', $where);
        return $this->paginate(
            "SELECT *, CASE
                WHEN expiry_date < CURDATE() THEN 'expired'
                WHEN status = 1 THEN 'active'
                ELSE 'disabled'
             END AS effective_status" . $from . ' ORDER BY id DESC',
            'SELECT COUNT(*) AS total' . $from,
            $params,
            $page,
            $perPage
        );
    }

    public function create($code, $type, $value, $minOrder, $expiryDate) {
        $sql = "INSERT INTO coupons (code, discount_type, discount_value, min_order, expiry_date) VALUES (?, ?, ?, ?, ?)";
        $this->execute($sql, [strtoupper($code), $type, $value, $minOrder, $expiryDate]);
        return $this->lastInsertId();
    }

    public function getById($id) {
        return $this->queryOne('SELECT * FROM coupons WHERE id = ?', [$id]);
    }

    public function delete($id) {
        return $this->execute("DELETE FROM coupons WHERE id = ?", [$id]);
    }
}