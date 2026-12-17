USE `shop_ban_vi`;

CREATE TABLE `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_user_id` INT UNSIGNED NULL,
  `actor_role` VARCHAR(24) NOT NULL,
  `action` VARCHAR(100) NOT NULL,
  `object_type` VARCHAR(64) NOT NULL,
  `object_id` VARCHAR(191) NULL,
  `old_values` JSON NULL,
  `new_values` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_logs_created_id` (`created_at`, `id`),
  KEY `idx_activity_logs_actor_created` (`actor_user_id`, `created_at`),
  KEY `idx_activity_logs_object` (`object_type`, `object_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
