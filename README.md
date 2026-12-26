# Hệ thống bán ví online

Website bán ví da xây dựng theo mô hình PHP MVC, có khu vực mua sắm cho khách hàng và trang quản trị. Dự án phù hợp để chạy thử, trình diễn và phát triển tiếp trên XAMPP.

## Công nghệ

- PHP 7.4 trở lên, mô hình MVC tự xây dựng.
- MySQL/MariaDB, PDO và prepared statements.
- Apache `mod_rewrite` cho routing.
- Bootstrap 5 và Bootstrap Icons.

## Tính năng

### Khách hàng

- Xem, tìm kiếm và lọc sản phẩm theo danh mục, giá, tình trạng tồn kho; sắp xếp danh sách.
- Xem chi tiết sản phẩm, biến thể màu và đánh giá.
- Thêm sản phẩm vào giỏ, áp dụng mã giảm giá, đặt hàng và thanh toán COD, QR Pay hoặc VNPay Sandbox.
- Đăng ký, đăng nhập, cập nhật hồ sơ/mật khẩu và yêu cầu đặt lại mật khẩu.
- Xem, hủy đơn đang chờ; quản lý danh sách yêu thích.

### Quản trị viên

- Dashboard doanh thu đã thanh toán theo 7 ngày/30 ngày/12 tháng, trạng thái đơn,
  doanh thu theo phương thức, sản phẩm bán chạy, tồn kho thấp và đơn mới nhất.
- Quản lý danh mục, sản phẩm và biến thể/tồn kho.
- Tìm kiếm, lọc và phân trang đơn hàng; xác nhận, hoàn tất, hủy/hoàn tồn kho,
  xác nhận thanh toán và hoàn tiền.
- Cấu hình COD, QR Pay và VNPay Sandbox; nhật ký thao tác chỉ đọc.
- Quản lý, tìm kiếm và lọc người dùng; khóa/mở khóa tài khoản.
- Tạo và quản lý mã giảm giá.

## Cấu trúc thư mục

```text
app/
  config/       Cấu hình ứng dụng và kết nối cơ sở dữ liệu
  controllers/  Điều phối request theo MVC
  core/         Router, controller cơ sở, PDO database
  models/       Truy vấn và nghiệp vụ dữ liệu
  views/        Giao diện client và admin
database/       SQL schema, migration và dữ liệu demo
public/         Entry point, assets và uploads
```

## Cài đặt trên XAMPP

1. Cài XAMPP có PHP, Apache, MySQL/MariaDB; bật Apache và MySQL trong XAMPP Control Panel.
2. Clone dự án vào thư mục `htdocs`:

   ```bat
   cd C:\xampp\htdocs
   git clone https://github.com/hangvuzxjv/he-thong-ban-vi-online.git
   ```

3. Import schema rỗng rồi import dữ liệu demo theo đúng thứ tự. Có thể dùng phpMyAdmin (`http://localhost/phpmyadmin`, tab **Import**) hoặc Command Prompt:

   ```bat
   C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\he-thong-ban-vi-online\database\shop_ban_vi_full.sql
   C:\xampp\mysql\bin\mysql.exe -u root shop_ban_vi < C:\xampp\htdocs\he-thong-ban-vi-online\database\seed_demo.sql
   C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\he-thong-ban-vi-online\database\20261217_banner_migration.sql
   C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\he-thong-ban-vi-online\database\20261217_activity_logs_migration.sql
   C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\he-thong-ban-vi-online\database\20261217_payment_settings_order_flow.sql
   ```

   Nếu tài khoản MySQL có mật khẩu, thêm `-p` sau `-u root` và nhập mật khẩu khi được hỏi. `shop_ban_vi_full.sql` tạo database `shop_ban_vi`; `seed_demo.sql` chỉ chạy sau schema này và nên dùng trên database demo mới. Các file migration cần được chạy sau schema nền.

4. Sao chép file cấu hình mẫu theo từng máy và cập nhật thông tin kết nối:

   ```bat
   copy app\config\config.local.example.php app\config\config.local.php
   ```

   Chỉnh `BASE_URL`, `DB_HOST`, `DB_USER`, `DB_PASS` và `DB_NAME` trong
   `app/config/config.local.php`. File này được Git bỏ qua; không commit mật khẩu
   hay cấu hình riêng của máy. Bật `mod_rewrite` trong Apache nếu routing không hoạt động.

5. Đăng nhập admin, mở **Đơn hàng → Cài đặt thanh toán** để bật phương thức cần
   dùng. Với VNPay, cấu hình TmnCode, HashSecret và URL gốc cho cả Localhost lẫn
   Hosting; HashSecret được che khi hiển thị. Tích hợp hiện dùng VNPay Sandbox.

6. Mở `http://localhost/he-thong-ban-vi-online`. Ảnh demo tham chiếu các tên
   trong `public/uploads/products/`; nếu chưa có ảnh, giao diện sử dụng ảnh dự phòng.

## Tài khoản demo

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Admin | `admin@shopvi.com` | `Admin@123` |
| Khách hàng | `khach@shopvi.com` | `Khach@123` |

Mật khẩu trong `seed_demo.sql` được lưu dưới dạng hash `password_hash()` tương thích với `password_verify()`.

## Nhánh và phân công

- `main`: bản tích hợp ổn định để demo; không phát triển trực tiếp trên nhánh này.
- `tv1`: phụ trách trải nghiệm khách hàng (sản phẩm, giỏ hàng/checkout, tài khoản, wishlist).
- `tv2`: phụ trách admin và dữ liệu (dashboard, danh mục/sản phẩm, đơn hàng, người dùng, coupon, SQL).
- Làm việc trên nhánh riêng, thường xuyên đồng bộ `main`, tạo pull request để review và tích hợp. Thay đổi schema cần được thống nhất và ghi bằng migration trong `database/`.

## Hướng phát triển

- Bổ sung kiểm thử tự động cho nghiệp vụ đơn hàng, tồn kho và coupon.
- Hoàn thiện phân quyền, nhật ký thao tác admin và báo cáo doanh thu theo thời gian.
- Bổ sung ảnh sản phẩm thật, tối ưu ảnh và tìm kiếm.
