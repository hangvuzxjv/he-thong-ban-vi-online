<?php
class UserModel extends Database {
    public function getById($id) {
        return $this->queryOne(
            'SELECT id, fullname, role, status FROM users WHERE id = ?',
            [$id]
        );
    }

    public function getAll($filters = [], $page = 1, $perPage = 15) {
        $where = ['1 = 1'];
        $params = [];

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(fullname LIKE ? OR email LIKE ?)';
            $term = '%' . $search . '%';
            array_push($params, $term, $term);
        }

        $role = $filters['role'] ?? '';
        if (in_array($role, ['admin', 'customer', 'client'], true)) {
            $where[] = 'role = ?';
            $params[] = $role;
        }

        $locked = $filters['locked'] ?? '';
        if (in_array($locked, ['0', '1'], true)) {
            $where[] = 'status = ?';
            $params[] = $locked === '1' ? 0 : 1;
        }

        $from = ' FROM users WHERE ' . implode(' AND ', $where);
        return $this->paginate(
            'SELECT id, fullname, email, phone, role, status, created_at' . $from . ' ORDER BY id DESC',
            'SELECT COUNT(*) AS total' . $from,
            $params,
            $page,
            $perPage
        );
    }

    public function toggleStatus($id) {
        $sql = "UPDATE users SET status = IF(status = 1, 0, 1) WHERE id = ? AND role != 'admin'";
        return $this->execute($sql, [$id]);
    }
}