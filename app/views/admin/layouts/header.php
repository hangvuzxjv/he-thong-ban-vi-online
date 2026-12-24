<?php
$adminUrl = is_string($_GET['url'] ?? null) ? trim($_GET['url'], '/') : '';
$adminSegments = explode('/', $adminUrl);
$activeAdminSection = ($adminSegments[0] ?? '') === 'admin'
    ? ($adminSegments[1] ?? 'dashboard')
    : 'dashboard';
$adminNavItems = [
    ['dashboard', 'speedometer2', 'Tổng quan'],
    ['category', 'grid', 'Danh mục'],
    ['product', 'bag', 'Sản phẩm'],
    ['banner', 'images', 'Banner'],
    ['activity', 'clock-history', 'Nhật ký hệ thống'],
    ['order', 'receipt', 'Đơn hàng'],
    ['coupon', 'ticket-perforated', 'Mã giảm giá'],
    ['user', 'people', 'Người dùng'],
];
$adminPageTitle = is_string($title ?? null) ? $title : 'Quản trị';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($adminPageTitle . ' | TV Store Admin', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/admin.css?v=<?= filemtime(PUBLIC_ROOT . '/css/admin.css') ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <header class="admin-mobile-header">
        <a class="admin-brand" href="<?= BASE_URL ?>/admin/dashboard" aria-label="TV Store - Trang quản trị">
            <span class="admin-brand-mark" aria-hidden="true">
                <svg viewBox="0 0 68 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M8 9h13M14.5 9v27M30 9h25M42.5 9v27M30 9l12.5 27L55 9" stroke="currentColor" stroke-width="4.5" stroke-linecap="square" stroke-linejoin="miter"/>
                    <path d="M9 41h49" stroke="currentColor" stroke-width="2"/>
                    <circle cx="59" cy="8" r="3.5" fill="currentColor"/>
                </svg>
            </span>
            <span class="admin-brand-copy">
                <span class="admin-brand-store">STORE</span>
                <span class="admin-brand-tagline">QUẢN TRỊ</span>
            </span>
        </a>
        <button class="admin-menu-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-expanded="false" aria-label="Mở menu quản trị">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
    </header>

    <div class="admin-layout">
        <nav class="admin-sidebar collapse d-lg-block" id="adminSidebar" aria-label="Điều hướng quản trị">
            <a class="admin-brand admin-sidebar-brand" href="<?= BASE_URL ?>/admin/dashboard" aria-label="TV Store - Trang quản trị">
                <span class="admin-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 68 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M8 9h13M14.5 9v27M30 9h25M42.5 9v27M30 9l12.5 27L55 9" stroke="currentColor" stroke-width="4.5" stroke-linecap="square" stroke-linejoin="miter"/>
                        <path d="M9 41h49" stroke="currentColor" stroke-width="2"/>
                        <circle cx="59" cy="8" r="3.5" fill="currentColor"/>
                    </svg>
                </span>
                <span class="admin-brand-copy">
                    <span class="admin-brand-store">STORE</span>
                    <span class="admin-brand-tagline">QUẢN TRỊ</span>
                </span>
            </a>

            <div class="admin-nav-label">Quản lý cửa hàng</div>
            <div class="admin-nav">
                <?php foreach ($adminNavItems as [$section, $icon, $label]): ?>
                    <?php $isActive = $activeAdminSection === $section; ?>
                    <a class="admin-nav-link<?= $isActive ? ' active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/<?= $section ?>"
                       <?= $isActive ? 'aria-current="page"' : '' ?>>
                        <i class="bi bi-<?= $icon ?>" aria-hidden="true"></i>
                        <span><?= $label ?></span>
                    </a>
                    <?php if ($section === 'order'): ?>
                        <?php $isPaymentSettings = $isActive && in_array($adminSegments[2] ?? '', ['paymentSettings', 'savePaymentSettings'], true); ?>
                        <a class="admin-nav-link admin-nav-sub-link<?= $isPaymentSettings ? ' active' : '' ?>"
                           href="<?= BASE_URL ?>/admin/order/paymentSettings"
                           <?= $isPaymentSettings ? 'aria-current="page"' : '' ?>>
                            <i class="bi bi-credit-card" aria-hidden="true"></i>
                            <span>Cài đặt thanh toán</span>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <div class="admin-sidebar-bottom">
                <a class="admin-nav-link" href="<?= BASE_URL ?>" target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                    <span>Xem trang khách</span>
                </a>
            </div>
        </nav>

        <main class="admin-content">
            <div class="admin-content-inner">
