# XÂY DỰNG HỆ THỐNG BÁN VÍ TRỰC TUYẾN

**TV STORE – Hệ thống thương mại điện tử kinh doanh ví và phụ kiện da**

[Website demo](https://tvstore.site.je) | [Repository GitHub](https://github.com/hangvuzxjv/he-thong-ban-vi-online.git)

## Mục lục

- [Thông tin đồ án](#thông-tin-đồ-án)
- [Giới thiệu đề tài](#giới-thiệu-đề-tài)
- [Công nghệ sử dụng](#công-nghệ-sử-dụng)
- [Các chức năng chính](#các-chức-năng-chính)
- [Quy trình nghiệp vụ](#quy-trình-nghiệp-vụ)
- [Kiến trúc hệ thống](#kiến-trúc-hệ-thống)
- [Cấu trúc thư mục](#cấu-trúc-thư-mục)
- [Cơ sở dữ liệu](#cơ-sở-dữ-liệu)
- [Hướng dẫn cài đặt localhost](#hướng-dẫn-cài-đặt-localhost)
- [Hướng dẫn cấu hình thanh toán](#hướng-dẫn-cấu-hình-thanh-toán)
- [Bảo mật hệ thống](#bảo-mật-hệ-thống)
- [Hướng phát triển](#hướng-phát-triển)
- [Lời cảm ơn](#lời-cảm-ơn)

## Thông tin đồ án

- Môn học: Phát triển ứng dụng web với mã nguồn mở
- Giảng viên hướng dẫn: Phạm Thị Trúc Mai

| STT | Họ và tên | MSSV |
|---:|---|---|
| 1 | Tạ Hằng Vũ | 110123203 |
| 2 | Huỳnh Ngọc Minh Thư | 110123184 |

## Giới thiệu đề tài

TV STORE là hệ thống thương mại điện tử dành cho kinh doanh ví và phụ kiện da. Hệ thống giúp người mua xem sản phẩm, tìm kiếm và lọc theo danh mục, chọn màu hoặc biến thể, thêm vào giỏ hàng và đặt đơn.

Đối tượng sử dụng gồm khách chưa đăng nhập, khách hàng đã đăng nhập và quản trị viên. Hệ thống hỗ trợ quy trình mua hàng, theo dõi đơn, thanh toán COD/QR Pay/VNPay Sandbox, quản lý kho và chống rủi ro COD.

## Công nghệ sử dụng

| Công nghệ | Vai trò trong dự án |
|---|---|
| PHP | Xử lý nghiệp vụ và router MVC |
| MySQL/MariaDB | Lưu trữ và truy vấn dữ liệu |
| PDO | Kết nối cơ sở dữ liệu bằng Prepared Statements |
| Mô hình MVC | Tách Model, View, Controller |
| HTML5 | Cấu trúc giao diện |
| CSS3 | Bố cục và giao diện responsive |
| JavaScript | Tương tác giỏ hàng, Flash Sale và thanh toán |
| Bootstrap | Thành phần giao diện |
| Apache | Phục vụ website và rewrite URL |
| XAMPP | Môi trường phát triển localhost |
| Git và GitHub | Quản lý mã nguồn |
| VNPay Sandbox | Cổng thanh toán thử nghiệm |
| QR Pay | Chuyển khoản thủ công và đối soát |
| Tawk.to | Chăm sóc khách hàng qua chat |
| InfinityFree | Hosting demo |

## Các chức năng chính

### A. Khách chưa đăng nhập

- Xem trang chủ và banner.
- Xem danh sách sản phẩm, tìm kiếm và lọc.
- Xem chi tiết sản phẩm và biến thể.
- Xem Flash Sale.
- Thêm sản phẩm vào giỏ hàng.
- Đăng ký và đăng nhập.

### B. Khách hàng đã đăng nhập

- Quản lý hồ sơ và mật khẩu.
- Quản lý giỏ hàng, màu sắc và biến thể.
- Quản lý danh sách yêu thích.
- Khắc tên cá nhân hóa.
- Đặt hàng và thanh toán COD.
- Thanh toán QR Pay.
- Thanh toán VNPay Sandbox.
- Xem lịch sử đơn và theo dõi quy trình xử lý.
- Yêu cầu hủy đơn hàng.
- Đánh giá sản phẩm.
- Chăm sóc khách hàng qua chat khi được bật.

### C. Quản trị viên

- Dashboard và thống kê doanh thu.
- Quản lý danh mục, sản phẩm, biến thể và hình ảnh.
- Quản lý kho, nhập kho và lịch sử biến động.
- Quản lý banner và Flash Sale.
- Quản lý đơn hàng và quy trình giao hàng.
- Quản lý thanh toán COD, QR Pay và VNPay.
- Quản lý người dùng.
- Quản lý điểm uy tín, rủi ro và hạn chế COD.
- Chống trùng đơn và bom hàng.
- Nhật ký hoạt động.
- Cấu hình chăm sóc khách hàng.

Chức năng mã giảm giá đã được loại khỏi mã nguồn đang hoạt động. Router chuyển các route `admin/coupon` và `admin/coupons` về dashboard.

## Quy trình nghiệp vụ

### Quy trình mua hàng

```mermaid
flowchart TD
    A[Xem sản phẩm] --> B[Chọn màu hoặc biến thể]
    B --> C[Thêm vào giỏ hàng]
    C --> D[Nhập địa chỉ nhận hàng]
    D --> E{Chọn thanh toán}
    E -->|COD| F[Tạo đơn COD]
    E -->|QR Pay| G[Hiển thị mã QR]
    E -->|VNPay Sandbox| H[Chuyển sang VNPay Sandbox]
    G --> F
    H --> I[Xác nhận kết quả]
    I --> F
    F --> J[Quản trị xử lý đơn]
```

### Quy trình xử lý đơn hàng

```mermaid
stateDiagram-v2
    [*] --> pending: Tạo đơn
    pending --> confirmed: Xác nhận
    pending --> cancelled: Hủy
    confirmed --> packing: Đóng gói
    confirmed --> cancelled: Hủy
    packing --> shipping: Giao hàng
    packing --> cancelled: Hủy
    shipping --> delivered: Giao thành công
    shipping --> delivery_failed: Giao thất bại
    delivered --> completed: Hoàn tất
    delivery_failed --> shipping: Giao lại
    delivery_failed --> returning: Hoàn hàng
    returning --> returned: Đã hoàn hàng
```

Các trạng thái chính được khai báo trong `app/core/OrderFlow.php`.

### Giao hàng thất bại và hoàn hàng

```mermaid
flowchart TD
    A[Đang giao hàng] --> B{Kết quả giao}
    B -->|Thành công| C[Giao thành công]
    C --> D[Hoàn tất]
    B -->|Thất bại| E[Giao hàng thất bại]
    E --> F{Phương án tiếp theo}
    F -->|Giao lại| G[Đang giao hàng]
    F -->|Hoàn hàng| H[Đang hoàn hàng]
    H --> I[Đã hoàn hàng]
    I --> J[Xử lý tồn kho và biến động kho]
```

Đơn bị hủy và đơn hoàn hàng phải cập nhật tồn kho đúng trạng thái và không hoàn trả trùng. Hàng khắc tên được đánh dấu riêng trong quy trình.

### Quy trình thanh toán

```mermaid
flowchart TD
    A[Tạo đơn] --> B{Phương thức}
    B -->|COD| C[Chưa thu tiền]
    C --> D[Ghi nhận đã thu tiền khi thực hiện bước giao nhận tương ứng]
    B -->|QR Pay| E[Hiển thị mã chuyển khoản]
    E --> F[Quản trị đối soát thủ công]
    B -->|VNPay Sandbox| G[Xử lý callback]
    G --> H[Xác thực chữ ký và kết quả]
    H --> I[Cập nhật trạng thái thanh toán]
```

Trạng thái đơn hàng và trạng thái thanh toán là hai trường độc lập:

- COD chỉ ghi `paid` sau bước thu tiền hợp lệ.
- QR Pay cần quản trị viên xác nhận thủ công.
- VNPay sử dụng môi trường Sandbox.
- Đơn hàng khắc tên chỉ cho phép phương thức thanh toán phù hợp với quy tắc hiện hành.
- Cơ chế điểm uy tín không sử dụng OTP.

### Quy trình chống bom hàng

```mermaid
flowchart TD
    A[Yêu cầu đặt hàng] --> B[Kiểm tra idempotency key]
    B --> C[Kiểm tra duplicate signature]
    C -->|Trùng| D[Từ chối hoặc gộp đơn trùng]
    C -->|Hợp lệ| E[Đánh giá điểm uy tín]
    E --> F{Cần xem xét COD?}
    F -->|Có| G[Yêu cầu kiểm tra hoặc hạn chế]
    F -->|Không| H[Cho phép tạo đơn]
```

## Kiến trúc hệ thống

```mermaid
flowchart LR
    A[Request HTTP] --> B[public/index.php]
    B --> C[App Router]
    C --> D[Controller]
    D --> E[Model]
    E --> F[(MySQL)]
    D --> G[View]
    G --> H[HTML/CSS/JavaScript]
```

- **Model:** truy vấn dữ liệu và xử lý nghiệp vụ.
- **View:** render giao diện PHP cho khách và quản trị.
- **Controller:** nhận request, xử lý session, CSRF, gọi Model và View.
- **Router:** phân tích URL và gọi Controller/Action.
- **Database:** kết nối PDO và truy vấn tham số hóa.
- **Session:** lưu tài khoản, giỏ hàng và thông báo.
- **Dịch vụ thanh toán:** VNPay gateway, QR Pay và COD.

## Cấu trúc thư mục

```text
he-thong-ban-vi-online/
|-- app/
|   |-- config/
|   |-- controllers/
|   |   |-- admin/
|   |   `-- client/
|   |-- core/
|   |-- models/
|   `-- views/
|       |-- admin/
|       |-- client/
|       `-- partials/
|-- database/
|-- public/
|   |-- assets/
|   |-- css/
|   |-- js/
|   |-- uploads/
|   `-- index.php
|-- .htaccess
|-- .gitignore
`-- README.md
```

## Cơ sở dữ liệu

Tên database mặc định: `shop_ban_vi`.

| Nhóm | Bảng chính | Vai trò |
|---|---|---|
| Tài khoản | users, password_reset_tokens | Tài khoản, vai trò và đặt lại mật khẩu |
| Sản phẩm | categories, products, product_variants, product_images | Danh mục, sản phẩm, biến thể và hình ảnh |
| Đơn hàng | orders, order_details, order_workflow, order_workflow_events | Đơn hàng và lịch sử quy trình |
| Kho | inventory_settings, stock_receipts, stock_movements | Cấu hình, nhập kho và biến động |
| Thanh toán | payment_settings | Cấu hình COD, QR Pay, VNPay |
| Tương tác | wishlist, reviews | Yêu thích và đánh giá |
| Chống rủi ro | customer_reputation, reputation_logs, cod_restrictions, order_risk_reviews, anti_fraud_settings | Uy tín, hạn chế COD và rủi ro |
| Hệ thống | banners, flash_sales, flash_sale_items, activity_logs | Banner, Flash Sale và nhật ký |
| Chăm sóc | payment_settings | Cấu hình Tawk.to |

- `shop_ban_vi.sql` là schema nền ban đầu.
- `shop_ban_vi_full.sql` chỉ hợp nhất một phần các nhóm migration cũ; không xác định là bản đầy đủ cho chức năng hiện tại.
- `seed_demo.sql` chứa dữ liệu demo, chạy sau schema và migration.
- Các file migration phải theo thứ tự ngày và tên trong thư mục `database`.

## Hướng dẫn cài đặt localhost

### Yêu cầu môi trường

- XAMPP hoặc Apache/PHP tương thích.
- PHP hỗ trợ PDO MySQL.
- MySQL/MariaDB.
- Apache bật `mod_rewrite`.
- Node.js nếu chạy kiểm tra JavaScript.

### Cài đặt

```bat
git clone https://github.com/hangvuzxjv/he-thong-ban-vi-online.git
cd he-thong-ban-vi-online
```

Đặt dự án trong thư mục `htdocs`, giữ nguyên `public/index.php` trong thư mục `public`.

Khởi động Apache và MySQL, sau đó tạo database `shop_ban_vi` bằng charset `utf8mb4` và collation `utf8mb4_unicode_ci`.

Import theo thứ tự:

1. `database/shop_ban_vi.sql`
2. `database/20261210_auth_migration.sql`
3. `database/20261210_order_inventory_coupon_migration.sql`
4. `database/20261210_order_payment_migration.sql`
5. `database/20261210_password_reset_tokens_migration.sql`
6. `database/20261210_product_status_migration.sql`
7. `database/20261210_wishlist_migration.sql`
8. `database/20261217_activity_logs_migration.sql`
9. `database/20261217_banner_migration.sql`
10. `database/20261217_payment_settings_order_flow.sql`
11. `database/20261221_product_images_migration.sql`
12. `database/20261226_anti_fraud_cod_migration.sql`
13. `database/20261226_flash_sale_migration.sql`
14. `database/20261226_inventory_management_migration.sql`
15. `database/20261226_order_cancellation_timestamp_migration.sql`
16. `database/20261226_order_compatibility_migration.sql`
17. `database/20261226_product_featured_migration.sql`
18. `database/20261226_product_gender_migration.sql`
19. `database/20261226_tawk_chat_migration.sql`
20. `database/20261226_tawk_secure_mode_migration.sql`
21. `database/20261227_order_workflow_migration.sql`
22. `database/seed_demo.sql`

Sao chép `app/config/config.local.example.php` thành `app/config/config.local.php`, rồi cấu hình:

```php
<?php
return [
    'BASE_URL' => 'http://localhost/he-thong-ban-vi-online',
    'DB_HOST' => 'localhost',
    'DB_USER' => 'root',
    'DB_PASS' => '',
    'DB_NAME' => 'shop_ban_vi',
    'DB_PORT' => '3306',
    'APP_DEBUG' => false
];
```

Truy cập:

- Trang khách: `http://localhost/he-thong-ban-vi-online/`
- Trang quản trị: `http://localhost/he-thong-ban-vi-online/admin/dashboard`

Không sử dụng tài khoản hoặc mật khẩu thật trong tài liệu. Tài khoản quản trị cần tạo riêng trên môi trường cài đặt an toàn.

## Hướng dẫn cấu hình thanh toán

### COD

COD có thể bật/tắt trong trang quản lý thanh toán của quản trị. Chỉ ghi nhận đã thu tiền khi thực hiện đúng bước của quy trình giao hàng.

### QR Pay

Tải ảnh QR, nhập tên ngân hàng, chủ tài khoản và số tài khoản. Khách hàng xem thông tin trên trang thanh toán. Quản trị viên đối soát thủ công.

### VNPay Sandbox

Sử dụng placeholder:

```text
VNPAY_TMN_CODE=<SANDBOX_TMN_CODE>
VNPAY_HASH_SECRET=<SANDBOX_HASH_SECRET>
VNPAY_RETURN_URL=<LOCAL_OR_HOSTING_RETURN_URL>
```

Return URL localhost:

```text
http://localhost/he-thong-ban-vi-online/payment/vnpayReturn
```

Return URL hosting:

```text
https://<domain>/payment/vnpayReturn
```

Không đưa TmnCode, HashSecret hoặc thông tin tài khoản thật vào mã nguồn.

## Bảo mật hệ thống

- Mật khẩu được mã hóa một chiều bằng `password_hash` và xác thực bằng `password_verify`.
- Đăng nhập và phân quyền người dùng/quản trị viên.
- Session kiểm soát truy cập tài khoản.
- PDO Prepared Statements phòng tránh SQL injection.
- CSRF Token được kiểm tra cho request POST.
- VNPay xác thực chữ ký dữ liệu.
- Chống tạo đơn trùng lặp và đánh giá rủi ro COD.
- Cấu hình local nằm trong file được `.gitignore`.
- Upload QR được giới hạn kích thước và định dạng.
- `.htaccess` bảo vệ thư mục upload khỏi thực thi PHP.

## Hướng phát triển

- Bổ sung thông báo trạng thái đơn qua email.
- Mở rộng báo cáo doanh thu theo thời gian.
- Tích hợp API đơn vị vận chuyển.
- Tăng lịch sử audit cho thanh toán và kho.
- Viết test tự động cho giỏ hàng, thanh toán và đơn hàng.
- Tối ưu cache tài nguyên giao diện.

## Lời cảm ơn

Xin trân trọng cảm ơn cô Phạm Thị Trúc Mai đã hướng dẫn và tạo điều kiện cho nhóm hoàn thành đề tài “Phát triển ứng dụng web với mã nguồn mở”.
