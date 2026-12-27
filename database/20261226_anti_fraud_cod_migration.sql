-- TV Store: Anti-Fraud COD va diem uy tin khach hang

CREATE TABLE IF NOT EXISTS `customer_reputation` (
  `user_id` INT NOT NULL PRIMARY KEY,
  `points` INT NOT NULL DEFAULT 100,
  `successful_orders` INT NOT NULL DEFAULT 0,
  `rejected_orders` INT NOT NULL DEFAULT 0,
  `fake_orders` INT NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_reputation_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_reputation_points` CHECK (`points` BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `customer_reputation`
  (`user_id`, `points`, `successful_orders`, `rejected_orders`, `fake_orders`)
SELECT `id`, 100, 0, 0, 0
FROM `users`
WHERE `role` = 'customer';

CREATE TABLE IF NOT EXISTS `reputation_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `order_id` INT DEFAULT NULL,
  `event_type` VARCHAR(50) NOT NULL,
  `points_before` INT NOT NULL,
  `points_after` INT NOT NULL,
  `points_delta` INT NOT NULL,
  `reason` VARCHAR(500) NOT NULL,
  `performed_by` INT DEFAULT NULL,
  `is_undone` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_reputation_event` (`order_id`, `event_type`, `is_undone`),
  KEY `idx_reputation_user` (`user_id`, `created_at`),
  CONSTRAINT `fk_reputation_log_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reputation_log_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_reputation_log_actor` FOREIGN KEY (`performed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cod_restrictions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `normalized_phone` VARCHAR(20) DEFAULT NULL,
  `reason` VARCHAR(500) NOT NULL,
  `starts_at` DATETIME NOT NULL,
  `expires_at` DATETIME DEFAULT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `performed_by` INT DEFAULT NULL,
  `restored_at` DATETIME DEFAULT NULL,
  `restored_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_cod_restriction_user_status` (`user_id`, `status`, `expires_at`),
  KEY `idx_cod_restriction_phone_status` (`normalized_phone`, `status`, `expires_at`),
  CONSTRAINT `fk_cod_restriction_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cod_restriction_actor` FOREIGN KEY (`performed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cod_restriction_restored_by` FOREIGN KEY (`restored_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_risk_reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `user_id` INT DEFAULT NULL,
  `violation_type` VARCHAR(50) NOT NULL,
  `reason` VARCHAR(500) NOT NULL,
  `admin_note` TEXT,
  `points_before` INT NOT NULL,
  `points_delta` INT NOT NULL,
  `points_after` INT NOT NULL,
  `status` ENUM('confirmed','reversed') NOT NULL DEFAULT 'confirmed',
  `reviewed_by` INT NOT NULL,
  `reviewed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reversed_at` DATETIME DEFAULT NULL,
  `reversed_by` INT DEFAULT NULL,
  UNIQUE KEY `uq_order_risk_review` (`order_id`, `violation_type`),
  KEY `idx_risk_review_user` (`user_id`, `status`),
  CONSTRAINT `fk_risk_review_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_risk_review_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_risk_review_actor` FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_risk_review_reversed` FOREIGN KEY (`reversed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `anti_fraud_settings` (
  `setting_key` VARCHAR(100) PRIMARY KEY,
  `setting_value` VARCHAR(255) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `anti_fraud_settings` (`setting_key`, `setting_value`) VALUES
('default_points','100'),
('receive_success_add','5'),
('cancel_after_confirm_deduct','5'),
('reject_no_reason_deduct','30'),
('intentional_fake_deduct','50'),
('cod_warn_threshold','60'),
('cod_high_risk_threshold','40'),
('cod_max_trusted','3'),
('cod_max_warning','1'),
('cod_max_high_risk','1'),
('order_rate_limit_count','3'),
('order_rate_limit_minutes','5'),
('duplicate_order_seconds','60'),
('rule_received_success_enabled','1'),
('rule_cancel_after_confirm_enabled','1'),
('rule_reject_no_reason_enabled','1'),
('rule_fake_order_enabled','1'),
('rule_cod_limits_enabled','1'),
('rule_rate_limit_enabled','1'),
('rule_duplicate_order_enabled','1'),
('rule_phone_risk_enabled','1');

ALTER TABLE `orders`
  ADD COLUMN `idempotency_key` VARCHAR(64) DEFAULT NULL,
  ADD COLUMN `duplicate_signature` VARCHAR(64) DEFAULT NULL,
  ADD COLUMN `requires_cod_review` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN `personalization_paid` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN `delivery_failure_reason` VARCHAR(100) DEFAULT NULL;

CREATE UNIQUE INDEX `uq_orders_idempotency_key` ON `orders` (`idempotency_key`);
