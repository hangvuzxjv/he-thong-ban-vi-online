USE `shop_ban_vi`;

ALTER TABLE `orders`
  MODIFY COLUMN `discount_amount` DECIMAL(12,0) NOT NULL DEFAULT 0;
