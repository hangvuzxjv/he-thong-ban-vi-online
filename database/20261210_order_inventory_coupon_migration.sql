USE `shop_ban_vi`;

ALTER TABLE `orders`
  ADD COLUMN `coupon_id` INT DEFAULT NULL AFTER `user_id`,
  ADD COLUMN `discount_amount` DECIMAL(12,0) NOT NULL DEFAULT 0 AFTER `total_money`,
  ADD COLUMN `stock_restocked` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`,
  ADD CONSTRAINT `fk_orders_coupon`
    FOREIGN KEY (`coupon_id`) REFERENCES `coupons`(`id`) ON DELETE SET NULL;

ALTER TABLE `coupons`
  ADD COLUMN `usage_count` INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN `usage_limit` INT UNSIGNED DEFAULT NULL;

UPDATE `orders`
SET `stock_restocked` = 1
WHERE `status` <> 'completed';
