<?php

class AntiFraudModel extends Database {
    public function correctPoints($id,$old,$target,$reason,$actor) {
        if (!$id || $target===false || $target<0 || $target>100 || $old===false || $old===$target || !$reason || strlen($reason)>500)
            throw new DomainException('Kiểm tra lại số điểm và lý do.');
        if (!$this->queryOne("SELECT id FROM users WHERE id=? AND role='customer'",[$id])) throw new DomainException('Không tìm thấy khách.');
        $this->ensureReputation($id);
        $this->conn->beginTransaction();
        try {
            $current=$this->queryOne('SELECT points FROM customer_reputation WHERE user_id=? FOR UPDATE',[$id]);
            if (!$current || (int)$current['points']!==$old) throw new DomainException('Điểm đã thay đổi. Vui lòng tải lại.');
            $this->execute('UPDATE customer_reputation SET points=? WHERE user_id=?',[$target,$id]);
            $this->execute("INSERT INTO reputation_logs(user_id,order_id,event_type,points_before,points_after,points_delta,reason,performed_by)
                VALUES (?,NULL,'manual_correction',?,?,?,?,?)",[$id,$old,$target,$target-$old,$reason,$actor]);
            $this->conn->commit();
        } catch(Throwable $e) { if($this->conn->inTransaction())$this->conn->rollBack();throw $e; }
    }

    public function normalizePhone($phone) {
        $digits = preg_replace('/\D+/', '', (string)$phone);
        if ($digits === null) {
            return '';
        }
        if (substr($digits, 0, 2) === '84') {
            $digits = '0' . substr($digits, 2);
        } elseif (substr($digits, 0, 1) === '1' && strlen($digits) === 11) {
            $digits = substr($digits, 1);
        }
        return substr($digits, 0, 20);
    }

    public function ensureReputation($userId) {
        $userId = (int)$userId;
        if ($userId <= 0) {
            return null;
        }
        $settings = $this->getSettings();
        $default = max(0, min(100, (int)($settings['default_points'] ?? 100)));
        $this->execute(
            'INSERT IGNORE INTO customer_reputation
             (user_id, points, successful_orders, rejected_orders, fake_orders)
             VALUES (?, ?, 0, 0, 0)',
            [$userId, $default]
        );
        return $this->queryOne(
            'SELECT * FROM customer_reputation WHERE user_id = ?',
            [$userId]
        );
    }

    public function getSettings() {
        $rows = $this->queryAll('SELECT setting_key, setting_value FROM anti_fraud_settings');
        $settings = [];
        foreach ($rows as $row) {
            $settings[(string)$row['setting_key']] = (string)$row['setting_value'];
        }
        return $settings;
    }

    public function classify($points) {
        $points = max(0, min(100, (int)$points));
        $settings = $this->getSettings();
        $warningThreshold = max(40, min(100, (int)($settings['cod_warn_threshold'] ?? 60)));
        $highThreshold = max(0, min($warningThreshold, (int)($settings['cod_high_risk_threshold'] ?? 40)));
        if ($points >= 80) {
            return ['key' => 'trusted', 'label' => 'Uy tín', 'color' => 'success'];
        }
        if ($points >= $warningThreshold) {
            return ['key' => 'warning', 'label' => 'Cần lưu ý', 'color' => 'warning'];
        }
        if ($points >= $highThreshold) {
            return ['key' => 'high', 'label' => 'Rủi ro cao', 'color' => 'orange'];
        }
        return ['key' => 'restricted', 'label' => 'Hạn chế COD', 'color' => 'danger'];
    }

    public function getCustomerSummary($userId) {
        $reputation = $this->ensureReputation($userId);
        $points = (int)($reputation['points'] ?? 100);
        $level = $this->classify($points);
        $activeRestriction = $this->queryOne(
            "SELECT * FROM cod_restrictions
             WHERE user_id = ? AND status = 1
               AND (expires_at IS NULL OR expires_at > NOW())
             ORDER BY created_at DESC LIMIT 1",
            [(int)$userId]
        );
        $codUnfinished = (int)$this->queryOne(
            "SELECT COUNT(*) AS total FROM orders
             WHERE user_id = ? AND payment_method = 'COD'
               AND status NOT IN ('cancelled','completed','returned')",
            [(int)$userId]
        )['total'];
        return [
            'reputation' => $reputation,
            'points' => $points,
            'level' => $level,
            'active_restriction' => $activeRestriction,
            'cod_unfinished' => $codUnfinished
        ];
    }

    public function getCodEligibility($userId, $phone = '', $cartItems = []) {
        $settings = $this->getSettings();
        $this->execute(
            "UPDATE cod_restrictions
             SET status = 0,
                 restored_at = COALESCE(restored_at, NOW())
             WHERE status = 1
               AND expires_at IS NOT NULL
               AND expires_at <= NOW()"
        );
        $ruleEnabled = (int)($settings['rule_cod_limits_enabled'] ?? 1) === 1;
        $personalized = false;
        foreach (is_array($cartItems) ? $cartItems : [] as $item) {
            if (is_array($item) && trim((string)($item['custom_note'] ?? '')) !== '') {
                $personalized = true;
                break;
            }
        }
        if ($personalized) {
            return [
                'allowed' => false,
                'requires_review' => false,
                'reason' => 'Sản phẩm được cá nhân hóa theo yêu cầu cần thanh toán trước để chúng tôi tiến hành khắc tên.',
                'kind' => 'personalized'
            ];
        }

        $userId = (int)$userId;
        if ($userId <= 0) {
            $normalizedPhone = $this->normalizePhone($phone);
            $restriction = $normalizedPhone !== '' ? $this->queryOne(
                "SELECT id FROM cod_restrictions
                 WHERE normalized_phone = ? AND status = 1
                   AND (expires_at IS NULL OR expires_at > NOW())
                 LIMIT 1",
                [$normalizedPhone]
            ) : null;
            if ($restriction) {
                return [
                    'allowed' => false,
                    'requires_review' => false,
                    'reason' => 'Phương thức thanh toán khi nhận hàng hiện không khả dụng. Vui lòng thanh toán qua VNPay.',
                    'kind' => 'restriction'
                ];
            }
            return ['allowed' => true, 'requires_review' => false, 'reason' => '', 'kind' => 'guest'];
        }

        $summary = $this->getCustomerSummary($userId);
        if ($summary['active_restriction']) {
            return [
                'allowed' => false,
                'requires_review' => false,
                'reason' => 'Phương thức thanh toán khi nhận hàng hiện không khả dụng đối với tài khoản của bạn. Vui lòng thanh toán qua VNPay.',
                'kind' => 'restriction'
            ];
        }

        if (!$ruleEnabled) {
            return ['allowed' => true, 'requires_review' => false, 'reason' => '', 'kind' => $summary['level']['key']];
        }

        $points = $summary['points'];
        $settingsPhoneRisk = (int)($settings['rule_phone_risk_enabled'] ?? 1) === 1;
        $normalizedPhone = $this->normalizePhone($phone);
        if ($normalizedPhone !== '' && $settingsPhoneRisk) {
            $phoneRestriction = $this->queryOne(
                "SELECT id FROM cod_restrictions
                 WHERE normalized_phone = ? AND status = 1
                   AND (expires_at IS NULL OR expires_at > NOW())
                 LIMIT 1",
                [$normalizedPhone]
            );
            if ($phoneRestriction) {
                return [
                    'allowed' => false,
                    'requires_review' => false,
                    'reason' => 'Phương thức thanh toán khi nhận hàng hiện không khả dụng. Vui lòng thanh toán qua VNPay.',
                    'kind' => 'phone_restriction'
                ];
            }
        }

        if ($summary['level']['key']==='restricted') {
            return [
                'allowed' => false,
                'requires_review' => false,
                'reason' => 'Phương thức thanh toán khi nhận hàng hiện không khả dụng đối với tài khoản của bạn. Vui lòng thanh toán qua VNPay.',
                'kind' => 'points'
            ];
        }

        $max = $points >= 80
            ? (int)($settings['cod_max_trusted'] ?? 3)
            : ($summary['level']['key']==='warning'
                ? (int)($settings['cod_max_warning'] ?? 1)
                : (int)($settings['cod_max_high_risk'] ?? 1));
        $codUnfinished = $summary['cod_unfinished'];
        if ($codUnfinished >= max(0, $max)) {
            return [
                'allowed' => false,
                'requires_review' => false,
                'reason' => 'Bạn đã đạt giới hạn đơn hàng COD đang xử lý. Vui lòng hoàn tất các đơn hàng hiện tại hoặc thanh toán qua VNPay.',
                'kind' => 'limit'
            ];
        }

        return [
            'allowed' => true,
            'requires_review' => $summary['level']['key']==='high',
            'reason' => $summary['level']['key']==='high'
                ? 'Đơn hàng COD của bạn cần được cửa hàng xác nhận trước khi giao.'
                : '',
            'kind' => $summary['level']['key']
        ];
    }

    public function validateCreateOrder(PDO $pdo, $data, $cartItems) {
        $settings = $this->getSettings();
        $userId = (int)($data['user_id'] ?? 0);
        $phone = (string)($data['phone'] ?? '');
        $address = trim((string)($data['shipping_address'] ?? ''));
        $paymentMethod = (string)($data['payment_method'] ?? '');
        $idempotencyKey = (string)($data['idempotency_key'] ?? '');
        $duplicateSignature = (string)($data['duplicate_signature'] ?? '');

        if ($idempotencyKey !== '') {
            $stmt = $pdo->prepare('SELECT id FROM orders WHERE idempotency_key = ? LIMIT 1');
            $stmt->execute([$idempotencyKey]);
            if ($stmt->fetch()) {
                throw new DomainException('Đơn hàng này đã được gửi trước đó.');
            }
        }

        if ($userId > 0) {
            $seconds = max(1, (int)($settings['duplicate_order_seconds'] ?? 60));
            $stmt = $pdo->prepare(
                "SELECT id FROM orders
                 WHERE user_id = ? AND duplicate_signature = ?
                   AND created_at >= DATE_SUB(NOW(), INTERVAL ? SECOND)
                 LIMIT 1"
            );
            $stmt->execute([$userId, $duplicateSignature, $seconds]);
            if ((int)($settings['rule_duplicate_order_enabled']??1)===1 && $duplicateSignature !== '' && $stmt->fetch()) {
                throw new DomainException('Bạn đã đạt giới hạn đặt hàng trong thời gian ngắn. Vui lòng thử lại sau.');
            }

            if ((int)($settings['rule_rate_limit_enabled'] ?? 1) === 1) {
                $count = max(1, (int)($settings['order_rate_limit_count'] ?? 3));
                $minutes = max(1, (int)($settings['order_rate_limit_minutes'] ?? 5));
                $stmt = $pdo->prepare(
                    "SELECT COUNT(*) AS total FROM orders
                     WHERE user_id = ?
                       AND created_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)"
                );
                $stmt->execute([$userId, $minutes]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ((int)($row['total'] ?? 0) >= $count) {
                    throw new DomainException('Bạn đã đạt giới hạn đặt hàng trong thời gian ngắn. Vui lòng thử lại sau.');
                }
            }
        }

        $eligibility = $this->getCodEligibility($userId, $phone, $cartItems);
        if ($paymentMethod === 'COD' && !$eligibility['allowed']) {
            throw new DomainException($eligibility['reason']);
        }

        $personalized = false;
        foreach (is_array($cartItems) ? $cartItems : [] as $item) {
            if (is_array($item) && trim((string)($item['custom_note'] ?? '')) !== '') {
                $personalized = true;
                break;
            }
        }
        if ($personalized && $paymentMethod !== 'VNPAY') {
            throw new DomainException('Sản phẩm được cá nhân hóa theo yêu cầu cần thanh toán trước để chúng tôi tiến hành khắc tên.');
        }

        return $eligibility;
    }

    public function buildDuplicateSignature($userId, $phone, $address, $cartItems) {
        $lines = [];
        foreach (is_array($cartItems) ? $cartItems : [] as $item) {
            $lines[] = implode(':', [
                (int)($item['variant_id'] ?? 0),
                (int)($item['quantity'] ?? 0),
                mb_strtolower(trim((string)($item['custom_note'] ?? '')), 'UTF-8')
            ]);
        }
        sort($lines, SORT_STRING);
        $raw = implode('|', [
            (int)$userId,
            $this->normalizePhone($phone),
            mb_strtolower(preg_replace('/\s+/', ' ', trim((string)$address)), 'UTF-8'),
            implode(',', $lines)
        ]);
        return hash('sha256', $raw);
    }

    public function applyEvent(PDO $pdo, $userId, $orderId, $eventType, $delta, $reason, $performedBy = null) {
        $userId = (int)$userId;
        if ($userId <= 0) {
            return null;
        }
        try {
            $existing = $pdo->prepare(
                'SELECT id FROM reputation_logs WHERE order_id = ? AND event_type = ? AND is_undone = 0 LIMIT 1'
            );
            $existing->execute([(int)$orderId, (string)$eventType]);
            if ($existing->fetch()) {
                return null;
            }

            $stmt = $pdo->prepare('SELECT points FROM customer_reputation WHERE user_id = ? FOR UPDATE');
            $stmt->execute([$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $settings = $this->getSettings();
                $pointsBefore = max(0, min(100, (int)($settings['default_points'] ?? 100)));
                $insert = $pdo->prepare(
                    'INSERT INTO customer_reputation
                     (user_id, points, successful_orders, rejected_orders, fake_orders)
                     VALUES (?, ?, 0, 0, 0)'
                );
                $insert->execute([$userId, $pointsBefore]);
            } else {
                $pointsBefore = (int)$row['points'];
            }
            $pointsAfter = max(0, min(100, $pointsBefore + (int)$delta));
            $actualDelta = $pointsAfter - $pointsBefore;

            $update = $pdo->prepare('UPDATE customer_reputation SET points = ? WHERE user_id = ?');
            $update->execute([$pointsAfter, $userId]);

            $log = $pdo->prepare(
                'INSERT INTO reputation_logs
                 (user_id, order_id, event_type, points_before, points_after, points_delta, reason, performed_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $log->execute([
                $userId,
                (int)$orderId,
                (string)$eventType,
                $pointsBefore,
                $pointsAfter,
                $actualDelta,
                (string)$reason,
                $performedBy !== null ? (int)$performedBy : null
            ]);

            if ($eventType === 'order_completed') {
                $pdo->prepare(
                    'UPDATE customer_reputation SET successful_orders = successful_orders + 1 WHERE user_id = ?'
                )->execute([$userId]);
            } elseif ($eventType === 'reject_no_reason') {
                $pdo->prepare(
                    'UPDATE customer_reputation SET rejected_orders = rejected_orders + 1 WHERE user_id = ?'
                )->execute([$userId]);
            } elseif ($eventType === 'intentional_fake') {
                $pdo->prepare(
                    'UPDATE customer_reputation SET fake_orders = fake_orders + 1 WHERE user_id = ?'
                )->execute([$userId]);
            }

            return [
                'before' => $pointsBefore,
                'after' => $pointsAfter,
                'delta' => $actualDelta
            ];
        } catch (Throwable $e) {
            throw $e;
        }
    }
}
