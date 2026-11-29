<?php
class UserModel extends Database {
    public function getAll() {
        return $this->queryAll("SELECT * FROM users ORDER BY id DESC");
    }

    public function toggleStatus($id) {
        $sql = "UPDATE users SET status = IF(status = 1, 0, 1) WHERE id = ? AND role != 'admin'";
        return $this->execute($sql, [$id]);
    }
}