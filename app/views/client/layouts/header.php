<?php
$brandParts = preg_split('/\s+/u', trim(BRAND_NAME));
$brandStoreLabel = array_pop($brandParts);
$brandShortName = implode(' ', $brandParts);
$pageTitle = isset($title) && is_string($title) && trim($title) !== ''
    ? trim($title)
    : BRAND_TAGLINE;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle . ' | ' . BRAND_NAME . ' — ' . BRAND_TAGLINE) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&subset=vietnamese&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/client/client.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/theme.css">
</head>
<body>
<header class="site-header">
    <div class="store-announcement">
        <i class="bi bi-stars me-1" aria-hidden="true"></i>
        Miễn phí khắc tên laser · Freeship đơn từ 500.000đ
    </div>
    <nav class="navbar navbar-expand-lg navbar-light site-navbar">
        <div class="container">
            <a class="navbar-brand" href="<?= BASE_URL ?>" aria-label="<?= e(BRAND_NAME) ?> - Trang chủ">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M24 4.5 42 14.8v18.4L24 43.5 6 33.2V14.8L24 4.5Z" stroke="currentColor" stroke-width="1.6"/>
                        <path d="M16 31V17h8.2c3.2 0 5.2 1.6 5.2 4.1 0 1.8-1 3-2.7 3.6 2.2.5 3.4 1.9 3.4 4 0 2.8-2.2 4.3-5.8 4.3H16Zm3.2-8.5h4.5c1.7 0 2.6-.7 2.6-2s-.9-2-2.6-2h-4.5v4Zm0 7h4.9c1.9 0 2.9-.7 2.9-2.1s-1-2.2-2.9-2.2h-4.9v4.3Z" fill="currentColor"/>
                        <circle cx="36.5" cy="11.5" r="2" fill="#C9A24B"/>
                    </svg>
                </span>
                <span class="brand-copy">
                    <span class="brand-wordmark"><?= e($brandShortName) ?></span>
                    <span class="brand-store"><?= e(strtoupper((string)$brandStoreLabel)) ?></span>
                    <span class="brand-tagline-header"><?= e(BRAND_TAGLINE) ?></span>
                </span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNavbar" aria-controls="siteNavbar" aria-expanded="false" aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="siteNavbar">
                <ul class="navbar-nav me-lg-3">
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>">Trang chủ</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/product">Bộ sưu tập</a></li>
                </ul>

                <form class="d-flex site-search" action="<?= BASE_URL ?>/product" method="GET" role="search">
                    <input class="form-control" type="search" name="q" placeholder="Tìm mẫu ví, chất liệu..." aria-label="Tìm kiếm sản phẩm" value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>">
                    <button class="btn btn-outline-secondary ms-2" type="submit" aria-label="Tìm kiếm">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </button>
                </form>

                <ul class="navbar-nav site-account-links ms-lg-auto">
                    <?php $cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0; ?>
                    <li class="nav-item me-lg-3">
                        <a class="nav-link site-cart-link" href="<?= BASE_URL ?>/cart" aria-label="Giỏ hàng, <?= e($cartCount) ?> sản phẩm">
                            <i class="bi bi-bag fs-5" aria-hidden="true"></i>
                            <span class="d-lg-none">Giỏ hàng</span>
                            <span class="site-cart-count"><?= e($cartCount) ?></span>
                        </a>
                    </li>
                    <?php if (isset($_SESSION['user'])): ?>
                        <li class="nav-item dropdown account-menu">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle me-1" aria-hidden="true"></i><?= e($_SESSION['user']['name'] ?? 'Tài khoản') ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                                    <li><a class="dropdown-item fw-semibold" href="<?= BASE_URL ?>/admin/dashboard">Trang quản trị</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/account/profile">Hồ sơ</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/account/password">Đổi mật khẩu</a></li>
                                <li>
                                    <a class="dropdown-item d-flex justify-content-between align-items-center" href="<?= BASE_URL ?>/account/wishlist">
                                        <span><i class="bi bi-heart me-1" aria-hidden="true"></i>Yêu thích</span>
                                        <span class="badge rounded-pill bg-warning"><?= e($_SESSION['user']['wishlist_count'] ?? 0) ?></span>
                                    </a>
                                </li>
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
                        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/auth/login">Đăng nhập</a></li>
                        <li class="nav-item"><a class="btn btn-primary btn-sm ms-lg-2" href="<?= BASE_URL ?>/auth/register">Đăng ký</a></li>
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
