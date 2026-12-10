USE `shop_ban_vi`;

ALTER TABLE `products`
  ADD COLUMN `status` TINYINT(1) NOT NULL DEFAULT 1 AFTER `thumbnail`;
