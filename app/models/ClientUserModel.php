<?php
class ClientUserModel extends Database {
    public function findByEmail($email) {
        return $this->queryOne("SELECT * FROM users WHERE email = ?", [$email]);
    }

    public function getActiveChatIdentity($userId) {
        return $this->queryOne(
            "SELECT fullname AS name, email
             FROM users
             WHERE id = ? AND status = 1 AND role IN ('client', 'customer')",
            [$userId]
        );
    }

    public function getActiveCustomerForCheckout($userId) {
        return $this->queryOne(
            "SELECT id, fullname, email, role
             FROM users
             WHERE id = ? AND status = 1 AND role IN ('client', 'customer')",
            [(int)$userId]
        );
    }

    public function register($fullname, $email, $password, $phone = '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (fullname, email, password, phone, role, status) VALUES (?, ?, ?, ?, 'customer', 1)";
        $this->execute($sql, [$fullname, $email, $hash, $phone !== '' ? $phone : null]);
        return $this->lastInsertId();
    }

    public function getProfile($userId) {
        return $this->queryOne(
            "SELECT id, fullname, email, phone, address FROM users WHERE id = ?",
            [$userId]
        );
    }

    public function updateProfile($userId, $fullname, $phone, $address) {
        return $this->execute(
            "UPDATE users SET fullname = ?, phone = ?, address = ? WHERE id = ?",
            [$fullname, $phone !== '' ? $phone : null, $address !== '' ? $address : null, $userId]
        );
    }

    public function changePassword($userId, $currentPassword, $newPassword) {
        $this->conn->beginTransaction();
        try {
            $user = $this->queryOne("SELECT password FROM users WHERE id = ? FOR UPDATE", [$userId]);
            if (!$user || !password_verify($currentPassword, $user['password'])) {
                $this->conn->rollBack();
                return false;
            }
            if (password_verify($newPassword, $user['password'])) {
                $this->conn->rollBack();
                return 'same_password';
            }

            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $this->execute("UPDATE users SET password = ? WHERE id = ?", [$passwordHash, $userId]);
            $this->execute("DELETE FROM password_reset_tokens WHERE user_id = ?", [$userId]);
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function createPasswordResetToken($userId, $tokenHash) {
        $this->execute("DELETE FROM password_reset_tokens WHERE expires_at <= NOW()");
        $this->execute(
            "INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))
             ON DUPLICATE KEY UPDATE
                token_hash = VALUES(token_hash),
                expires_at = VALUES(expires_at),
                created_at = CURRENT_TIMESTAMP",
            [$userId, $tokenHash]
        );
    }

    public function findValidPasswordReset($tokenHash) {
        return $this->queryOne(
            "SELECT user_id FROM password_reset_tokens WHERE token_hash = ? AND expires_at > NOW()",
            [$tokenHash]
        );
    }

    public function resetPassword($tokenHash, $newPassword) {
        $this->conn->beginTransaction();
        try {
            $reset = $this->queryOne(
                "SELECT user_id FROM password_reset_tokens WHERE token_hash = ? AND expires_at > NOW() FOR UPDATE",
                [$tokenHash]
            );
            if (!$reset) {
                $this->conn->rollBack();
                return false;
            }

            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $this->execute("UPDATE users SET password = ? WHERE id = ?", [$passwordHash, $reset['user_id']]);
            $this->execute("DELETE FROM password_reset_tokens WHERE user_id = ?", [$reset['user_id']]);
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function getOrdersByUser($userId, $status = '', $page = 1, $perPage = 10) {
        $where = 'o.user_id = ?';
        $params = [$userId];
        if (in_array($status, array_keys(OrderFlow::STATES), true)) {
            $where .= ' AND o.status = ?';
            $params[] = $status;
        }

        $from = ' FROM orders o WHERE ' . $where;
        return $this->paginate(
            'SELECT o.*,
                    COALESCE((SELECT SUM(od.quantity) FROM order_details od WHERE od.order_id = o.id), 0) AS item_count'
                . $from . ' ORDER BY o.created_at DESC, o.id DESC',
            'SELECT COUNT(*) AS total' . $from,
            $params,
            $page,
            $perPage
        );
    }

    public function getOrderPreviews($orderIds) {
        $orderIds = array_values(array_filter(array_map('intval', $orderIds), function ($id) {
            return $id > 0;
        }));
        if (!$orderIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        return $this->queryAll(
            "SELECT od.order_id, p.thumbnail
             FROM order_details od
             JOIN product_variants pv ON pv.id = od.variant_id
             JOIN products p ON p.id = pv.product_id
             WHERE od.order_id IN ($placeholders)
             ORDER BY od.order_id DESC, od.id ASC",
            $orderIds
        );
    }

    public function getOrderByIdForUser($orderId, $userId) {
        return $this->queryOne(
            'SELECT * FROM orders WHERE id = ? AND user_id = ?',
            [$orderId, $userId]
        );
    }

    public function getGuestOrderById($orderId) {
        return $this->queryOne(
            'SELECT * FROM orders WHERE id = ? AND user_id IS NULL',
            [$orderId]
        );
    }

    public function getOrderDetails($orderId) {
        $sql = "SELECT od.*, pv.color_name, p.id AS product_id, p.name AS product_name, p.thumbnail
                FROM order_details od
                JOIN product_variants pv ON od.variant_id = pv.id
                JOIN products p ON pv.product_id = p.id
                WHERE od.order_id = ?";
        return $this->queryAll($sql, [$orderId]);
    }

    public function getReorderItemsForUser($orderId, $userId) {
        return $this->queryAll(
            "SELECT od.variant_id, od.quantity, od.custom_note,
                    pv.color_name, pv.stock_quantity,
                    p.name AS product_name, p.thumbnail, p.price, p.sale_price
             FROM orders o
             JOIN order_details od ON od.order_id = o.id
             JOIN product_variants pv ON pv.id = od.variant_id
             JOIN products p ON p.id = pv.product_id
             WHERE o.id = ? AND o.user_id = ? AND p.status = 1
             ORDER BY od.id ASC",
            [$orderId, $userId]
        );
    }
}
