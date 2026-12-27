USE `shop_ban_vi`;

SET @gender_column_exists = (
  SELECT COUNT(*)
  FROM `information_schema`.`COLUMNS`
  WHERE `TABLE_SCHEMA` = DATABASE()
    AND `TABLE_NAME` = 'products'
    AND `COLUMN_NAME` = 'gender'
);
SET @gender_column_sql = IF(
  @gender_column_exists = 0,
  'ALTER TABLE `products` ADD COLUMN `gender` ENUM(''nam'', ''nu'', ''unisex'') NOT NULL DEFAULT ''unisex''',
  'SELECT ''Column products.gender already exists'' AS migration_note'
);
PREPARE product_gender_migration_stmt FROM @gender_column_sql;
EXECUTE product_gender_migration_stmt;
DEALLOCATE PREPARE product_gender_migration_stmt;

SET @gender_index_exists = (
  SELECT COUNT(*)
  FROM `information_schema`.`STATISTICS`
  WHERE `TABLE_SCHEMA` = DATABASE()
    AND `TABLE_NAME` = 'products'
    AND `INDEX_NAME` = 'idx_products_gender'
);
SET @gender_index_sql = IF(
  @gender_index_exists = 0,
  'ALTER TABLE `products` ADD INDEX `idx_products_gender` (`gender`)',
  'SELECT ''Index idx_products_gender already exists'' AS migration_note'
);
PREPARE product_gender_migration_stmt FROM @gender_index_sql;
EXECUTE product_gender_migration_stmt;
DEALLOCATE PREPARE product_gender_migration_stmt;
