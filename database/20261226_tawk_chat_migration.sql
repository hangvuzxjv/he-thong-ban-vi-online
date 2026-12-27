USE `shop_ban_vi`;

ALTER TABLE `payment_settings`
  ADD COLUMN `tawk_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN `tawk_property_id` VARCHAR(40) NOT NULL DEFAULT '',
  ADD COLUMN `tawk_widget_id` VARCHAR(40) NOT NULL DEFAULT '';
