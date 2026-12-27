<?php
$adminUrl = is_string($_GET['url'] ?? null) ? trim($_GET['url'], '/') : '';
$adminSegments = explode('/', $adminUrl);
$activeAdminSection = ($adminSegments[0] ?? '') === 'admin'
    ? ($adminSegments[1] ?? 'dashboard')
    : 'dashboard';
$isPaymentSettings = $activeAdminSection === 'order'
    && in_array($adminSegments[2] ?? '', ['paymentSettings', 'savePaymentSettings'], true);
$isInventoryImport = $activeAdminSection === 'inventory'
    && ($adminSegments[2] ?? '') === 'import';
$isInventoryHistory = $activeAdminSection === 'inventory'
    && ($adminSegments[2] ?? '') === 'history';
$adminNavItems = [
    ['type' => 'link', 'section' => 'dashboard', 'icon' => 'speedometer2', 'label' => 'Tổng quan'],
    ['type' => 'link', 'section' => 'product', 'icon' => 'bag', 'label' => 'Sản phẩm'],
    [
        'type' => 'group',
        'key' => 'inventory',
        'section' => 'inventory',
        'icon' => 'boxes',
        'label' => 'Kho hàng',
        'active' => $activeAdminSection === 'inventory',
        'children' => [
            [
                'href' => BASE_URL . '/admin/inventory',
                'icon' => 'box-seam',
                'label' => 'Tồn kho',
                'active' => $activeAdminSection === 'inventory' && !$isInventoryImport && !$isInventoryHistory
            ],
            [
                'href' => BASE_URL . '/admin/inventory/import',
                'icon' => 'box-arrow-in-down',
                'label' => 'Nhập kho',
                'active' => $isInventoryImport
            ],
            [
                'href' => BASE_URL . '/admin/inventory/history',
                'icon' => 'clock-history',
                'label' => 'Lịch sử kho',
                'active' => $isInventoryHistory
            ]
        ]
    ],
    ['type' => 'link', 'section' => 'banner', 'icon' => 'images', 'label' => 'Banner'],
    ['type' => 'link', 'section' => 'activity', 'icon' => 'clock-history', 'label' => 'Nhật ký hệ thống'],
    [
        'type' => 'group',
        'key' => 'orders',
        'section' => 'order',
        'icon' => 'receipt',
        'label' => 'Đơn hàng',
        'active' => $activeAdminSection === 'order',
        'children' => [
            [
                'href' => BASE_URL . '/admin/order',
                'icon' => 'receipt',
                'label' => 'Danh sách đơn hàng',
                'active' => $activeAdminSection === 'order' && !$isPaymentSettings
            ],
            [
                'href' => BASE_URL . '/admin/order/paymentSettings',
                'icon' => 'credit-card',
                'label' => 'Cài đặt thanh toán',
                'active' => $isPaymentSettings
            ]
        ]
    ],
    [
        'type' => 'group',
        'key' => 'flash-sales',
        'section' => 'flashSale',
        'icon' => 'lightning-charge',
        'label' => 'Flash sale',
        'active' => $activeAdminSection === 'flashSale',
        'children' => [
            [
                'href' => BASE_URL . '/admin/flashSale',
                'icon' => 'lightning-charge',
                'label' => 'Danh sách đợt sale',
                'active' => $activeAdminSection === 'flashSale'
            ]
        ]
    ],
    [
        'type' => 'group',
        'key' => 'risk',
        'section' => 'risk',
        'icon' => 'shield-exclamation',
        'label' => 'Quản lý rủi ro',
        'active' => $activeAdminSection === 'risk',
        'children' => [
            [
                'href' => BASE_URL . '/admin/risk',
                'icon' => 'speedometer2',
                'label' => 'Tổng quan rủi ro',
                'active' => $activeAdminSection === 'risk' && !in_array($adminSegments[2] ?? '', ['customers','restrictions','violations','settings'], true)
            ],
            [
                'href' => BASE_URL . '/admin/risk/customers',
                'icon' => 'people',
                'label' => 'Điểm uy tín khách hàng',
                'active' => ($adminSegments[2] ?? '') === 'customers'
            ],
            [
                'href' => BASE_URL . '/admin/risk/restrictions',
                'icon' => 'slash-circle',
                'label' => 'Hạn chế COD',
                'active' => ($adminSegments[2] ?? '') === 'restrictions'
            ],
            [
                'href' => BASE_URL . '/admin/risk/violations',
                'icon' => 'exclamation-diamond',
                'label' => 'Lịch sử vi phạm',
                'active' => ($adminSegments[2] ?? '') === 'violations'
            ],
            [
                'href' => BASE_URL . '/admin/risk/settings',
                'icon' => 'sliders',
                'label' => 'Cấu hình chống bom',
                'active' => ($adminSegments[2] ?? '') === 'settings'
            ]
        ]
    ],
    ['type' => 'link', 'section' => 'customerCare', 'icon' => 'chat-dots', 'label' => 'Chăm sóc khách hàng'],
    ['type' => 'link', 'section' => 'user', 'icon' => 'people', 'label' => 'Người dùng'],
];
$adminPageTitle = is_string($title ?? null) ? $title : 'Quản trị';
require_once APP_ROOT . '/views/partials/inline-brand-logo.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($adminPageTitle . ' | TV Store Admin', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/admin.css?v=<?= filemtime(PUBLIC_ROOT . '/css/admin.css') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/admin-nav.css?v=<?= filemtime(PUBLIC_ROOT . '/css/admin-nav.css') ?>">
    <?php if ($activeAdminSection === 'inventory'): ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>/css/admin-inventory.css?v=<?= filemtime(PUBLIC_ROOT . '/css/admin-inventory.css') ?>">
    <?php endif; ?>
</head>
<body class="admin-body">
<div class="admin-shell">
    <header class="admin-mobile-header">
        <a class="admin-brand" href="<?= BASE_URL ?>/admin/dashboard" aria-label="TV Store">
            <span class="admin-brand-logo"><?= $inlineBrandLogoSvg ?></span>
        </a>
        <button class="admin-menu-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-expanded="false" aria-label="Mở menu quản trị">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
    </header>

    <div class="admin-layout">
        <nav class="admin-sidebar collapse d-lg-block" id="adminSidebar" aria-label="Điều hướng quản trị">
            <a class="admin-brand admin-sidebar-brand" href="<?= BASE_URL ?>/admin/dashboard" aria-label="TV Store">
                <span class="admin-brand-logo"><?= $inlineBrandLogoSvg ?></span>
            </a>

            <div class="admin-nav-label">Quản lý cửa hàng</div>
            <div class="admin-nav">
                <?php foreach ($adminNavItems as $navItem): ?>
                    <?php if ($navItem['type'] === 'group'): ?>
                        <?php $panelId = 'admin-nav-group-' . $navItem['key']; ?>
                        <div class="admin-nav-group"
                             data-admin-nav-group
                             data-admin-nav-group-key="<?= htmlspecialchars($navItem['key'], ENT_QUOTES, 'UTF-8') ?>"
                             data-admin-nav-group-active="<?= $navItem['active'] ? 'true' : 'false' ?>">
                            <button class="admin-nav-link admin-nav-group-toggle" type="button"
                                    aria-expanded="<?= $navItem['active'] ? 'true' : 'false' ?>"
                                    aria-controls="<?= htmlspecialchars($panelId, ENT_QUOTES, 'UTF-8') ?>"
                                    data-admin-nav-group-toggle>
                                <i class="bi bi-<?= htmlspecialchars($navItem['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                                <span><?= htmlspecialchars($navItem['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="admin-nav-group-chevron" aria-hidden="true" data-admin-nav-chevron><?= $navItem['active'] ? '▴' : '▾' ?></span>
                            </button>
                            <div class="admin-nav-group-panel" id="<?= htmlspecialchars($panelId, ENT_QUOTES, 'UTF-8') ?>"
                                 aria-hidden="<?= $navItem['active'] ? 'false' : 'true' ?>"
                                 <?= $navItem['active'] ? '' : 'inert' ?>
                                 data-admin-nav-group-panel>
                                <div class="admin-nav-group-panel-inner">
                                    <?php foreach ($navItem['children'] as $child): ?>
                                        <a class="admin-nav-link admin-nav-sub-link<?= $child['active'] ? ' active' : '' ?>"
                                           href="<?= htmlspecialchars($child['href'], ENT_QUOTES, 'UTF-8') ?>"
                                           <?= $child['active'] ? 'aria-current="page"' : '' ?>>
                                            <i class="bi bi-<?= htmlspecialchars($child['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                                            <span><?= htmlspecialchars($child['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php $isActive = $activeAdminSection === $navItem['section']; ?>
                        <a class="admin-nav-link<?= $isActive ? ' active' : '' ?>"
                           href="<?= BASE_URL ?>/admin/<?= htmlspecialchars($navItem['section'], ENT_QUOTES, 'UTF-8') ?>"
                           <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <i class="bi bi-<?= htmlspecialchars($navItem['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                            <span><?= htmlspecialchars($navItem['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
                <a class="admin-nav-link" href="<?= BASE_URL ?>" target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                    <span>Xem trang khách</span>
                </a>
            </div>

        </nav>

        <main class="admin-content">
            <div class="admin-content-inner">
