USE `shop_ban_vi`;

UPDATE `orders`
SET `payment_method` = 'COD'
WHERE `payment_method` IS NULL;

UPDATE `orders`
SET `status` = 'pending'
WHERE `status` IS NULL;

UPDATE `orders`
SET `status` = 'confirmed'
WHERE `status` = 'shipping';

ALTER TABLE `orders`
  MODIFY COLUMN `payment_method` ENUM('COD', 'BANKING', 'QR_PAY', 'VNPAY') NOT NULL DEFAULT 'COD',
  MODIFY COLUMN `status` ENUM('pending', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  ADD COLUMN `payment_reference` VARCHAR(100) DEFAULT NULL AFTER `payment_note`;

CREATE TABLE `payment_settings` (
  `id` TINYINT UNSIGNED NOT NULL,
  `cod_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `qr_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `qr_image_filename` VARCHAR(255) DEFAULT NULL,
  `bank_name` VARCHAR(100) NOT NULL DEFAULT '',
  `account_name` VARCHAR(120) NOT NULL DEFAULT '',
  `account_number` VARCHAR(64) NOT NULL DEFAULT '',
  `vnpay_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `vnpay_tmn_code` VARCHAR(64) NOT NULL DEFAULT '',
  `vnpay_hash_secret` VARCHAR(255) DEFAULT NULL,
  `vnpay_environment` ENUM('localhost', 'hosting') NOT NULL DEFAULT 'localhost',
  `vnpay_localhost_url` VARCHAR(255) NOT NULL DEFAULT '',
  `vnpay_hosting_url` VARCHAR(255) NOT NULL DEFAULT '',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `payment_settings` (`id`) VALUES (1);
