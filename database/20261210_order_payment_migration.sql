USE `shop_ban_vi`;

ALTER TABLE `orders`
  ADD COLUMN `payment_status` ENUM('unpaid', 'paid', 'refunded') NOT NULL DEFAULT 'unpaid' AFTER `payment_method`,
  ADD COLUMN `paid_at` DATETIME DEFAULT NULL AFTER `payment_status`,
  ADD COLUMN `payment_note` TEXT DEFAULT NULL AFTER `paid_at`;

UPDATE `orders`
SET `payment_status` = 'paid',
    `paid_at` = COALESCE(`paid_at`, `created_at`)
WHERE `payment_method` = 'COD'
  AND `status` = 'completed';
