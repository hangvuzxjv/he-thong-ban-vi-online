USE `shop_ban_vi`;

ALTER TABLE `users`
  MODIFY `role` ENUM('admin', 'client', 'customer') NOT NULL DEFAULT 'customer';

UPDATE `users`
SET `role` = 'customer'
WHERE `role` = 'client';

ALTER TABLE `users`
  MODIFY `role` ENUM('admin', 'customer') NOT NULL DEFAULT 'customer';

UPDATE `users`
SET `password` = '$2y$10$w4WuP2IUe8JZi/v8iB.jiuS/GPtkOrR9Va0AesEGYosaV5Vf8oiGi'
WHERE `password` = 'e10adc3949ba59abbe56e057f20f883e';

INSERT INTO `users` (`fullname`, `email`, `password`, `phone`, `address`, `role`, `status`)
VALUES (
  'Quản Trị Viên',
  'admin@shopvi.com',
  '$2y$10$fFc.j76Jx5zyYHpPFebGz.3Al/vbDc97P7Gfco4yXKlmuLUEmQhzK',
  '0901234567',
  'Vĩnh Long, Việt Nam',
  'admin',
  1
)
ON DUPLICATE KEY UPDATE
  `fullname` = VALUES(`fullname`),
  `password` = VALUES(`password`),
  `role` = 'admin',
  `status` = 1;
