<?php
$pageTitle = isset($title) && is_string($title) && trim($title) !== ''
    ? trim($title)
    : BRAND_TAGLINE;
$headerCategories = is_array($categories ?? null) ? $categories : [];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle . ' | ' . BRAND_NAME . ' — ' . BRAND_TAGLINE) ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='12' fill='%235a3421'/%3E%3Ctext x='32' y='39' text-anchor='middle' font-family='Georgia,serif' font-size='30' font-weight='700' fill='%23fffdf8'%3ETV%3C/text%3E%3Ccircle cx='48' cy='16' r='5' fill='%23b98a3e'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&subset=vietnamese&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/client/client.css?v=<?= filemtime(PUBLIC_ROOT . '/assets/client/client.css') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/theme.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/client/banner.css">
</head>
<body>
<header class="site-header">
    <div class="store-announcement">
        <div class="container announcement-inner">
            <span><i class="bi bi-truck me-1" aria-hidden="true"></i>Miễn phí vận chuyển đơn hàng từ 500.000đ</span>
            <a href="tel:0901234567"><i class="bi bi-telephone me-1" aria-hidden="true"></i>Hotline: 0901 234 567</a>
        </div>
    </div>
    <nav class="navbar navbar-expand-lg navbar-light site-navbar">
        <div class="container">
            <a class="navbar-brand" href="<?= BASE_URL ?>" aria-label="<?= e(BRAND_NAME) ?> - Trang chủ">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 68 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M8 9h13M14.5 9v27M30 9h25M42.5 9v27M30 9l12.5 27L55 9" stroke="currentColor" stroke-width="4.5" stroke-linecap="square" stroke-linejoin="miter"/>
                        <path d="M9 41h49" stroke="#b98a3e" stroke-width="2"/>
                        <circle cx="59" cy="8" r="3.5" fill="#b98a3e"/>
                    </svg>
                </span>
                <span class="brand-copy">
                    <span class="brand-store">STORE</span>
                    <span class="brand-tagline-header">Ví da &amp; phụ kiện da</span>
                </span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNavbar" aria-controls="siteNavbar" aria-expanded="false" aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="siteNavbar">
                <ul class="navbar-nav me-lg-2 site-main-menu">
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>">Trang chủ</a></li>
                    <li class="nav-item dropdown category-menu">
                        <a class="nav-link dropdown-toggle" href="<?= BASE_URL ?>/product" data-bs-toggle="dropdown" aria-expanded="false">Danh mục</a>
                        <ul class="dropdown-menu">
                            <?php foreach ($headerCategories as $category): ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/product?cat=<?= e($category['id']) ?>"><?= e($category['name']) ?></a></li>
                            <?php endforeach; ?>
                            <?php if (!$headerCategories): ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/product">Tất cả ví</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                </ul>

                <form class="d-flex site-search" action="<?= BASE_URL ?>/product" method="GET" role="search">
                    <input class="form-control" type="search" name="q" placeholder="Tìm ví da mong muốn..." aria-label="Tìm kiếm sản phẩm" value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>">
                    <button class="btn search-button" type="submit" aria-label="Tìm kiếm">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </button>
                </form>

                <ul class="navbar-nav site-account-links ms-lg-auto">
                    <?php $cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0; ?>
                    <li class="nav-item">
                        <a class="nav-link site-cart-link" href="<?= BASE_URL ?>/cart" aria-label="Giỏ hàng, <?= e($cartCount) ?> sản phẩm">
                            <i class="bi bi-bag" aria-hidden="true"></i><span>Giỏ hàng</span>
                            <span class="site-cart-count"><?= e($cartCount) ?></span>
                        </a>
                    </li>
                    <?php if (isset($_SESSION['user'])): ?>
                        <li class="nav-item dropdown account-menu">
                            <a class="nav-link dropdown-toggle account-name" href="#" data-bs-toggle="dropdown" aria-expanded="false"><?= e($_SESSION['user']['name'] ?? 'Tài khoản') ?></a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                                    <li><a class="dropdown-item fw-semibold" href="<?= BASE_URL ?>/admin/dashboard">Trang quản trị</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/account/profile">Hồ sơ</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/account/password">Đổi mật khẩu</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/account/wishlist">Yêu thích</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/account/orders">Đơn hàng của tôi</a></li>
                                <li>
                                    <form method="POST" action="<?= BASE_URL ?>/logout">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <button type="submit" class="dropdown-item">Đăng xuất</button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link site-account-link" href="<?= BASE_URL ?>/login" aria-label="Đăng nhập">
                                <i class="bi bi-person" aria-hidden="true"></i>
                                <span>Đăng nhập</span>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>
<?php
$flashMessage = $_SESSION['wishlist_notice'] ?? '';
unset($_SESSION['wishlist_notice']);
$flashType = 'info';
require APP_ROOT . '/views/client/partials/flash_toast.php';
?>
<main class="main-content">
