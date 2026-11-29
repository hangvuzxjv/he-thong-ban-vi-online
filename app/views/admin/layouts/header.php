<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Admin - Shop Ví Da' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { min-height: 100vh; display: flex; flex-direction: column; }
        .wrapper { display: flex; flex: 1; }
        .sidebar { width: 250px; background: #212529; color: #fff; min-height: 100vh; }
        .sidebar a { color: #adb5bd; text-decoration: none; padding: 12px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: #343a40; color: #fff; }
        .content { flex: 1; background: #f8f9fa; padding: 24px; }
    </style>
</head>
<body>
<div class="wrapper">
    <nav class="sidebar">
        <div class="p-3 border-bottom border-secondary">
            <h5 class="mb-0 text-white"><i class="bi bi-wallet2 me-2"></i>ADMIN SHOP VÍ</h5>
        </div>
        <div class="mt-2">
            <a href="<?= BASE_URL ?>/admin/dashboard"><i class="bi bi-speedometer2 me-2"></i>Thống kê</a>
            <a href="<?= BASE_URL ?>/admin/category"><i class="bi bi-tags me-2"></i>Danh mục ví</a>
            <a href="<?= BASE_URL ?>/admin/product"><i class="bi bi-bag me-2"></i>Sản phẩm ví</a>
            <a href="<?= BASE_URL ?>/admin/order"><i class="bi bi-receipt me-2"></i>Đơn hàng</a>
            <a href="<?= BASE_URL ?>/admin/coupon"><i class="bi bi-ticket-perforated me-2"></i>Mã giảm giá</a>
            <a href="<?= BASE_URL ?>/admin/user"><i class="bi bi-people me-2"></i>Người dùng</a>
            <hr class="border-secondary">
            <a href="<?= BASE_URL ?>" target="_blank"><i class="bi bi-box-arrow-up-right me-2"></i>Xem trang khách</a>
        </div>
    </nav>
    <div class="content">