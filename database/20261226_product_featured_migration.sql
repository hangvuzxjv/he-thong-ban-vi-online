USE `shop_ban_vi`;

SET @featured_column_exists = (
  SELECT COUNT(*)
  FROM `information_schema`.`COLUMNS`
  WHERE `TABLE_SCHEMA` = DATABASE()
    AND `TABLE_NAME` = 'products'
    AND `COLUMN_NAME` = 'is_featured'
);
SET @featured_column_sql = IF(
  @featured_column_exists = 0,
  'ALTER TABLE `products` ADD COLUMN `is_featured` TINYINT(1) NOT NULL DEFAULT 0',
  'SELECT ''Column products.is_featured already exists'' AS migration_note'
);
PREPARE product_featured_migration_stmt FROM @featured_column_sql;
EXECUTE product_featured_migration_stmt;
DEALLOCATE PREPARE product_featured_migration_stmt;
