CREATE DATABASE IF NOT EXISTS `shop_ban_vi` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `shop_ban_vi`;

-- 1. Bảng người dùng (Admin & Khách hàng)
-- Mật khẩu mẫu bên dưới đều là: 123456 (đã mã hóa MD5 để dễ test đồ án)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `fullname` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `role` ENUM('admin', 'client') DEFAULT 'client',
  `status` TINYINT(1) DEFAULT 1 COMMENT '1: Hoạt động, 0: Khóa',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `users` (`fullname`, `email`, `password`, `phone`, `address`, `role`) VALUES
('Quản Trị Viên', 'admin@shopvi.com', 'e10adc3949ba59abbe56e057f20f883e', '0901234567', 'Vĩnh Long, Việt Nam', 'admin'),
('Nguyễn Văn Khách', 'khachhang@gmail.com', 'e10adc3949ba59abbe56e057f20f883e', '0912345678', '123 Đường 3/2, TP. Cần Thơ', 'client');

-- 2. Bảng danh mục loại ví
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `status` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

INSERT INTO `categories` (`name`, `slug`, `description`) VALUES
('Ví Da Nam Ngang', 'vi-da-nam-ngang', 'Các mẫu ví gập đôi dáng ngang truyền thống đựng vừa tiền và thẻ'),
('Ví Da Nam Đứng', 'vi-da-nam-dung', 'Thiết kế dáng đứng trẻ trung, nhiều ngăn đựng thẻ ATM'),
('Ví Cầm Tay (Clutch)', 'vi-cam-tay-clutch', 'Ví cầm tay sang trọng dành cho doanh nhân và dự tiệc'),
('Ví Đựng Thẻ (Cardholder)', 'vi-dung-the', 'Ví mini siêu mỏng gọn nhẹ bỏ túi trước');

-- 3. Bảng sản phẩm (Ví)
CREATE TABLE `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT NOT NULL,
  `name` VARCHAR(200) NOT NULL,
  `price` DECIMAL(12,0) NOT NULL,
  `sale_price` DECIMAL(12,0) DEFAULT NULL,
  `material` VARCHAR(100) DEFAULT 'Da bò thật 100%',
  `dimensions` VARCHAR(50) DEFAULT '11.5 x 9.5 cm',
  `description` TEXT DEFAULT NULL,
  `thumbnail` VARCHAR(255) DEFAULT 'default-wallet.jpg',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO `products` (`category_id`, `name`, `price`, `sale_price`, `material`, `dimensions`, `description`, `thumbnail`) VALUES
(1, 'Ví Da Bò Saffiano Dáng Ngang Cao Cấp', 450000, 380000, 'Da bò Saffiano chống xước', '11.5 x 9.5 cm', 'Chất liệu da bò vân Saffiano chống trầy xước, chống thấm nhẹ, gồm 2 ngăn chính đựng tiền và 6 ngăn thẻ.', 'vi-ngang-1.jpg'),
(2, 'Ví Da Nappa Dáng Đứng Minimalist', 420000, NULL, 'Da bò Nappa nguyên tấm', '9.5 x 11.5 cm', 'Da Nappa mềm mịn tự nhiên, thiết kế dáng đứng hiện đại, đựng vừa giấy tờ xe loại cũ.', 'vi-dung-1.jpg'),
(3, 'Ví Cầm Tay Clutch Da Cá Sấu Khóa Số', 1250000, 990000, 'Da vân cá sấu cao cấp', '22 x 13 x 4.5 cm', 'Tích hợp khóa số bảo mật, dây đeo cổ tay tiện lợi, ngăn chứa rộng rãi để vừa điện thoại và sổ tay.', 'clutch-1.jpg'),
(4, 'Ví Đựng Thẻ Mini Slim Cardholder', 250000, 199000, 'Da bò Epsom', '10 x 8 cm', 'Thiết kế siêu mỏng chỉ 0.5cm, phù hợp người dùng thanh toán thẻ và tiền mặt gọn nhẹ.', 'cardholder-1.jpg');

-- 4. Bảng biến thể màu sắc & tồn kho từng màu
CREATE TABLE `product_variants` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `color_name` VARCHAR(50) NOT NULL,
  `color_code` VARCHAR(20) DEFAULT '#000000',
  `stock_quantity` INT DEFAULT 10,
  `image` VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO `product_variants` (`product_id`, `color_name`, `color_code`, `stock_quantity`) VALUES
(1, 'Đen Tuyền', '#1a1a1a', 15),
(1, 'Nâu Bò', '#8b4513', 12),
(2, 'Nâu Cà Phê', '#4a2c2a', 20),
(2, 'Xanh Navy', '#1b365d', 8),
(3, 'Đen Khóa Bạc', '#000000', 5),
(4, 'Nâu Vàng', '#c19a6b', 30);

-- 5. Bảng mã giảm giá (Voucher)
CREATE TABLE `coupons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `discount_type` ENUM('percent', 'fixed') DEFAULT 'fixed',
  `discount_value` DECIMAL(12,0) NOT NULL,
  `min_order` DECIMAL(12,0) DEFAULT 0,
  `expiry_date` DATE NOT NULL,
  `status` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

INSERT INTO `coupons` (`code`, `discount_type`, `discount_value`, `min_order`, `expiry_date`) VALUES
('TANTHU30K', 'fixed', 30000, 200000, '2026-12-31'),
('GIAM10PT', 'percent', 10, 500000, '2026-12-31');

-- 6. Bảng đơn hàng
CREATE TABLE `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `shipping_address` TEXT NOT NULL,
  `total_money` DECIMAL(12,0) NOT NULL,
  `payment_method` ENUM('COD', 'BANKING') DEFAULT 'COD',
  `status` ENUM('pending', 'confirmed', 'shipping', 'completed', 'cancelled') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 7. Bảng chi tiết đơn hàng (có lưu dịch vụ khắc tên / gói quà)
CREATE TABLE `order_details` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `variant_id` INT NOT NULL,
  `quantity` INT NOT NULL,
  `price` DECIMAL(12,0) NOT NULL,
  `custom_note` VARCHAR(255) DEFAULT NULL COMMENT 'Lưu nội dung khắc tên laser hoặc gói quà',
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`variant_id`) REFERENCES `product_variants`(`id`)
) ENGINE=InnoDB;

-- 8. Bảng đánh giá sản phẩm
CREATE TABLE `reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `rating` TINYINT(1) NOT NULL DEFAULT 5,
  `comment` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;