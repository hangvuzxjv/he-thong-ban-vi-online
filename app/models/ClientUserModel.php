<?php
class ClientUserModel extends Database {
    public function findByEmail($email) {
        return $this->queryOne("SELECT * FROM users WHERE email = ?", [$email]);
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