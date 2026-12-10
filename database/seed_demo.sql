USE `shop_ban_vi`;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
START TRANSACTION;

INSERT INTO `users`
  (`id`, `fullname`, `email`, `password`, `phone`, `address`, `role`, `status`)
VALUES
  (1, 'Quản Trị Viên Demo', 'admin@shopvi.com', '$2y$10$RMjrPfvRueVnjtasEchFJO58LB0lPxWa6neDJx/xtcaVJij2IcgPK', '0901234567', 'Vĩnh Long, Việt Nam', 'admin', 1),
  (2, 'Nguyễn Minh Anh', 'khach@shopvi.com', '$2y$10$yZTePFV9u47Y9rFBl7aLdOoBgYQDSPHf55yXKqmGP0prekbeHLr/m', '0912345678', 'Ninh Kiều, Cần Thơ', 'customer', 1);

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `status`) VALUES
  (1, 'Ví da nam ngang', 'vi-da-nam-ngang', 'Ví gập ngang gọn gàng, phù hợp sử dụng hằng ngày.', 1),
  (2, 'Ví da nam đứng', 'vi-da-nam-dung', 'Thiết kế dáng đứng hiện đại với nhiều ngăn thẻ.', 1),
  (3, 'Ví cầm tay', 'vi-cam-tay', 'Ví clutch rộng rãi, lịch sự cho công việc và dịp đặc biệt.', 1),
  (4, 'Ví đựng thẻ', 'vi-dung-the', 'Ví nhỏ gọn dành cho thẻ và giấy tờ cần thiết.', 1);

INSERT INTO `products`
  (`id`, `category_id`, `name`, `price`, `sale_price`, `material`, `dimensions`, `description`, `thumbnail`, `status`)
VALUES
  (1, 1, 'Ví da bò Classic ngang', 520000, 449000, 'Da bò Saffiano', '11.5 x 9.5 cm', 'Ví gập đôi may viền chắc chắn, bề mặt vân Saffiano hạn chế trầy xước. Có hai ngăn tiền và sáu ngăn thẻ, phù hợp dùng mỗi ngày.', 'vi-da-classic-ngang.jpg', 1),
  (2, 1, 'Ví ngang Minimal nâu', 590000, 499000, 'Da bò Nappa', '11 x 9 cm', 'Thiết kế tối giản từ da Nappa mềm, ngăn tiền rộng và các khe thẻ bố trí dễ lấy. Tông nâu cổ điển phù hợp nhiều phong cách.', 'vi-ngang-minimal-nau.jpg', 1),
  (3, 1, 'Ví ngang Urban khóa kéo', 650000, 559000, 'Da bò sáp', '12 x 9.5 cm', 'Mẫu ví ngang có ngăn khóa kéo riêng cho tiền xu, đường chỉ tương phản và lớp lót bền. Bố cục ngăn tiện dụng khi đi làm hoặc du lịch.', 'vi-ngang-urban.jpg', 1),
  (4, 2, 'Ví đứng Heritage', 620000, 529000, 'Da bò hạt', '9.5 x 12 cm', 'Dáng đứng thanh lịch với nhiều ngăn thẻ và ngăn giấy tờ. Da bò hạt có bề mặt tự nhiên, mềm vừa tay và dễ phối cùng trang phục công sở.', 'vi-dung-heritage.jpg', 1),
  (5, 2, 'Ví đứng Slim công sở', 710000, 619000, 'Da bò Epsom', '9 x 11.5 cm', 'Kiểu dáng mỏng nhẹ giảm cộm túi, có ngăn tiền dài và tám khe thẻ. Chất liệu Epsom giữ phom tốt cho nhu cầu sử dụng thường xuyên.', 'vi-dung-slim-cong-so.jpg', 1),
  (6, 2, 'Ví đứng Traveler', 780000, 689000, 'Da bò sáp dầu', '10 x 12 cm', 'Ví đứng dành cho người hay di chuyển, tích hợp ngăn ảnh và ngăn giấy tờ. Da sáp dầu lên màu đẹp theo thời gian và có độ bền cao.', 'vi-dung-traveler.jpg', 1),
  (7, 3, 'Clutch da bò Executive', 1350000, 1190000, 'Da bò vân hạt', '22 x 13 x 4 cm', 'Ví cầm tay rộng rãi với khóa kéo chắc chắn, nhiều ngăn tài liệu và khe thẻ. Bề mặt vân hạt tạo vẻ sang trọng cho các buổi gặp gỡ.', 'clutch-executive.jpg', 1),
  (8, 3, 'Clutch cầm tay Signature', 1580000, 1390000, 'Da bò thật', '23 x 14 x 4.5 cm', 'Thiết kế clutch gọn, có dây đeo cổ tay tháo rời và ngăn chứa điện thoại. Lớp lót mềm bảo vệ vật dụng cá nhân khi mang theo.', 'clutch-signature.jpg', 1),
  (9, 3, 'Clutch da sáp Explorer', 1490000, 1290000, 'Da bò sáp', '22 x 13.5 x 4 cm', 'Mẫu clutch phong cách bụi bặm với ngăn khóa kéo phụ và đường may gia cố. Không gian bên trong phù hợp cho ví nhỏ, điện thoại và giấy tờ.', 'clutch-explorer.jpg', 1),
  (10, 4, 'Cardholder Slim 6 ngăn', 320000, 269000, 'Da bò Epsom', '10 x 7.5 cm', 'Ví đựng thẻ siêu mỏng gồm sáu khe thẻ và ngăn giữa đa năng. Kích thước nhỏ gọn để vừa túi áo hoặc túi quần trước.', 'cardholder-slim-6.jpg', 1),
  (11, 4, 'Cardholder Pop màu', 350000, 299000, 'Da bò Nappa', '10 x 7 cm', 'Ví thẻ phối màu trẻ trung, hoàn thiện cạnh gọn và có ngăn giữa để tiền gấp. Da Nappa mềm mại, phù hợp dùng riêng hoặc kết hợp ví lớn.', 'cardholder-pop.jpg', 1),
  (12, 4, 'Cardholder Zip Pocket', 430000, 369000, 'Da bò Saffiano', '11 x 8 cm', 'Ví thẻ có khóa kéo nhỏ để giữ tiền xu và vật dụng nhỏ, kèm bốn khe thẻ bên ngoài. Kết cấu bền và dễ sắp xếp khi đi làm.', 'cardholder-zip-pocket.jpg', 1);

INSERT INTO `product_variants` (`id`, `product_id`, `color_name`, `color_code`, `stock_quantity`) VALUES
  (1, 1, 'Đen', '#202020', 18), (2, 1, 'Nâu bò', '#805333', 12),
  (3, 2, 'Nâu', '#70452F', 14), (4, 2, 'Đen', '#202020', 11),
  (5, 3, 'Nâu sáp', '#64432F', 9), (6, 3, 'Đen', '#202020', 16),
  (7, 4, 'Đen', '#202020', 20), (8, 4, 'Nâu', '#805333', 13),
  (9, 5, 'Nâu cà phê', '#513A32', 10), (10, 5, 'Xanh navy', '#23354D', 15),
  (11, 6, 'Đen', '#202020', 12), (12, 6, 'Nâu vàng', '#9A7047', 8),
  (13, 7, 'Đen', '#202020', 7), (14, 7, 'Nâu', '#805333', 6),
  (15, 8, 'Đen', '#202020', 5), (16, 8, 'Xanh navy', '#23354D', 8),
  (17, 9, 'Nâu sáp', '#64432F', 9), (18, 9, 'Đen', '#202020', 6),
  (19, 10, 'Đen', '#202020', 25), (20, 10, 'Xanh rêu', '#455044', 17),
  (21, 11, 'Nâu', '#805333', 21), (22, 11, 'Đen', '#202020', 18),
  (23, 12, 'Đen', '#202020', 13), (24, 12, 'Xanh navy', '#23354D', 10);

INSERT INTO `coupons`
  (`id`, `code`, `discount_type`, `discount_value`, `min_order`, `expiry_date`, `status`, `usage_count`, `usage_limit`)
VALUES
  (1, 'DEMO30K', 'fixed', 30000, 200000, '2027-12-31', 1, 1, 50),
  (2, 'HETHAN20', 'percent', 20, 300000, '2025-12-31', 1, 0, 100),
  (3, 'TAT10K', 'fixed', 10000, 100000, '2027-06-30', 0, 0, 20);

INSERT INTO `orders`
  (`id`, `user_id`, `coupon_id`, `customer_name`, `phone`, `shipping_address`, `total_money`, `discount_amount`, `payment_method`, `payment_status`, `paid_at`, `payment_note`, `status`, `stock_restocked`, `created_at`)
VALUES
  (1, 2, NULL, 'Nguyễn Minh Anh', '0912345678', 'Ninh Kiều, Cần Thơ', 449000, 0, 'COD', 'unpaid', NULL, NULL, 'pending', 0, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
  (2, 2, 1, 'Nguyễn Minh Anh', '0912345678', 'Ninh Kiều, Cần Thơ', 469000, 30000, 'BANKING', 'unpaid', NULL, 'Đang chờ xác nhận chuyển khoản.', 'confirmed', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (3, 2, NULL, 'Nguyễn Minh Anh', '0912345678', 'Ninh Kiều, Cần Thơ', 559000, 0, 'BANKING', 'paid', DATE_SUB(NOW(), INTERVAL 20 HOUR), 'Đã nhận chuyển khoản.', 'shipping', 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (4, 2, NULL, 'Nguyễn Minh Anh', '0912345678', 'Ninh Kiều, Cần Thơ', 269000, 0, 'COD', 'paid', DATE_SUB(NOW(), INTERVAL 1 DAY), 'Thu tiền khi giao hàng.', 'completed', 0, DATE_SUB(NOW(), INTERVAL 4 DAY)),
  (5, 2, NULL, 'Nguyễn Minh Anh', '0912345678', 'Ninh Kiều, Cần Thơ', 619000, 0, 'COD', 'unpaid', NULL, 'Khách hủy trước khi giao.', 'cancelled', 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
  (6, 2, NULL, 'Nguyễn Minh Anh', '0912345678', 'Ninh Kiều, Cần Thơ', 1378000, 0, 'BANKING', 'refunded', DATE_SUB(NOW(), INTERVAL 8 DAY), 'Đã hoàn tiền theo yêu cầu khách hàng.', 'completed', 0, DATE_SUB(NOW(), INTERVAL 10 DAY));

INSERT INTO `order_details` (`id`, `order_id`, `variant_id`, `quantity`, `price`, `custom_note`) VALUES
  (1, 1, 1, 1, 449000, NULL),
  (2, 2, 3, 1, 499000, 'Khắc tên M.A.'),
  (3, 3, 5, 1, 559000, NULL),
  (4, 4, 19, 1, 269000, NULL),
  (5, 5, 9, 1, 619000, NULL),
  (6, 6, 11, 2, 689000, 'Gói quà');

COMMIT;
