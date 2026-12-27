USE `shop_ban_vi`;

CREATE TABLE `flash_sales` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `starts_at` DATETIME NOT NULL,
  `ends_at` DATETIME NOT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 0,
  `per_user_limit` INT UNSIGNED NOT NULL DEFAULT 2,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_flash_sales_status_window` (`status`, `starts_at`, `ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `flash_sale_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `flash_sale_id` INT UNSIGNED NOT NULL,
  `product_id` INT NOT NULL,
  `sale_price` DECIMAL(12,0) NOT NULL,
  `quota` INT UNSIGNED NOT NULL,
  `sold` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_flash_sale_product` (`flash_sale_id`, `product_id`),
  KEY `idx_flash_sale_items_product` (`product_id`),
  CONSTRAINT `fk_flash_sale_items_sale`
    FOREIGN KEY (`flash_sale_id`) REFERENCES `flash_sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_flash_sale_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `order_details`
  ADD COLUMN `flash_sale_item_id` INT UNSIGNED DEFAULT NULL,
  ADD KEY `idx_order_details_flash_sale_item` (`flash_sale_item_id`),
  ADD CONSTRAINT `fk_order_details_flash_sale_item`
    FOREIGN KEY (`flash_sale_item_id`) REFERENCES `flash_sale_items` (`id`) ON DELETE RESTRICT;
