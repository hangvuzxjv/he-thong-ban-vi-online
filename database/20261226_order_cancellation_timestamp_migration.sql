USE `shop_ban_vi`;

ALTER TABLE `orders`
  ADD COLUMN `cancelled_at` DATETIME DEFAULT NULL AFTER `status`;
