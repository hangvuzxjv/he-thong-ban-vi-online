USE `shop_ban_vi`;

CREATE TABLE `inventory_settings` (
  `id` TINYINT UNSIGNED NOT NULL,
  `low_stock_threshold` INT UNSIGNED NOT NULL DEFAULT 5,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `inventory_settings` (`id`, `low_stock_threshold`) VALUES (1, 5);

CREATE TABLE `stock_receipts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `supplier_note` VARCHAR(255) NOT NULL DEFAULT '',
  `created_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_stock_receipts_created_at` (`created_at`),
  CONSTRAINT `fk_stock_receipts_user`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_movements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `variant_id` INT DEFAULT NULL,
  `variant_id_snapshot` INT NOT NULL,
  `product_id_snapshot` INT NOT NULL,
  `product_name` VARCHAR(200) NOT NULL,
  `color_name` VARCHAR(50) NOT NULL,
  `color_code` VARCHAR(20) DEFAULT NULL,
  `product_image` VARCHAR(255) DEFAULT NULL,
  `movement_type` ENUM('opening', 'import', 'adjustment', 'sale', 'cancellation') NOT NULL,
  `quantity_change` INT NOT NULL,
  `stock_after` INT NOT NULL,
  `note` VARCHAR(1000) DEFAULT NULL,
  `receipt_id` BIGINT UNSIGNED DEFAULT NULL,
  `reference_type` VARCHAR(32) DEFAULT NULL,
  `reference_id` BIGINT UNSIGNED DEFAULT NULL,
  `performed_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_stock_movements_variant_created` (`variant_id_snapshot`, `created_at`, `id`),
  KEY `idx_stock_movements_product_created` (`product_id_snapshot`, `created_at`, `id`),
  KEY `idx_stock_movements_type_created` (`movement_type`, `created_at`, `id`),
  KEY `idx_stock_movements_receipt` (`receipt_id`),
  CONSTRAINT `fk_stock_movements_variant`
    FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_stock_movements_receipt`
    FOREIGN KEY (`receipt_id`) REFERENCES `stock_receipts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_stock_movements_user`
    FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `stock_movements`
  (`variant_id`, `variant_id_snapshot`, `product_id_snapshot`, `product_name`, `color_name`,
   `color_code`, `product_image`, `movement_type`, `quantity_change`, `stock_after`, `note`)
SELECT pv.`id`, pv.`id`, pv.`product_id`, p.`name`, pv.`color_name`, pv.`color_code`,
       p.`thumbnail`, 'opening', COALESCE(pv.`stock_quantity`, 0),
       COALESCE(pv.`stock_quantity`, 0), 'Tồn đầu kỳ'
FROM `product_variants` pv
JOIN `products` p ON p.`id` = pv.`product_id`;
