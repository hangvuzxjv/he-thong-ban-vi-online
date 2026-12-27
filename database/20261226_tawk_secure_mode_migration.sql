USE `shop_ban_vi`;

ALTER TABLE `payment_settings`
  ADD COLUMN `tawk_js_api_key` VARCHAR(255) NOT NULL DEFAULT '';
