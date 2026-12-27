<?php
$pageTitle = isset($title) && is_string($title) && trim($title) !== ''
    ? trim($title)
    : BRAND_TAGLINE;
require_once APP_ROOT . '/views/partials/inline-brand-logo.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle . ' | ' . BRAND_NAME . ' — ' . BRAND_TAGLINE) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Montserrat:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&subset=vietnamese&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/client/client.css?v=<?= filemtime(PUBLIC_ROOT . '/assets/client/client.css') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/theme.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/client/banner.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/client/mobile-store.css?v=32">
</head>
<body>
<header class="site-header">
    <nav class="navbar navbar-expand-lg navbar-light site-navbar">
        <div class="container">
            <a class="navbar-brand" href="<?= BASE_URL ?>" aria-label="TV Store">
                <span class="brand-logo"><?= $inlineBrandLogoSvg ?></span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNavbar" aria-controls="siteNavbar" aria-expanded="false" aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="siteNavbar">
                <ul class="navbar-nav me-lg-2 site-main-menu">
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>">TRANG CHỦ</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/product">SẢN PHẨM</a></li>
                </ul>

                <form class="d-flex site-search product-search-form" action="<?= BASE_URL ?>/product" method="GET" role="search"
                      data-product-search data-base-url="<?= e(BASE_URL) ?>" data-suggestions-url="<?= e(BASE_URL . '/product/suggestions') ?>">
                    <input class="form-control" type="search" name="q" placeholder="Tìm ví da mong muốn..." aria-label="Tìm kiếm sản phẩm" aria-controls="header-search-suggestions" autocomplete="off" value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>">
                    <button class="btn search-button" type="submit" aria-label="Tìm kiếm">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </button>
                    <div id="header-search-suggestions" class="search-suggestions" data-search-suggestions role="listbox" hidden></div>
                </form>

                <ul class="navbar-nav site-account-links ms-lg-auto">
                    <?php $cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0; ?>
                    <li class="nav-item">
                        <a class="nav-link site-cart-link" href="<?= BASE_URL ?>/cart" aria-label="Giỏ hàng, <?= e($cartCount) ?> sản phẩm" data-cart-link>
                            <i class="bi bi-bag" aria-hidden="true"></i><span>Giỏ hàng</span>
                            <span class="site-cart-count" data-cart-count><?= e($cartCount) ?></span>
                        </a>
                    </li>
                    <?php if (isset($_SESSION['user'])): ?>
                        <li class="nav-item dropdown account-menu">
                            <a class="nav-link dropdown-toggle account-name" href="#" data-bs-toggle="dropdown" aria-expanded="false"><?= e($_SESSION['user']['name'] ?? 'Tài khoản') ?></a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                                    <li><a class="dropdown-item fw-semibold" href="<?= BASE_URL ?>/admin/dashboard">Trang quản trị</a></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/account/profile">Hồ sơ</a></li>
                                <li>
                                    <a class="dropdown-item account-wishlist-link" href="<?= BASE_URL ?>/account/wishlist">
                                        <span>Yêu thích</span>
                                        <span class="account-menu-count" data-wishlist-count><?= e($_SESSION['user']['wishlist_count'] ?? 0) ?></span>
                                    </a>
                                </li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/account/orders">Đơn hàng của tôi</a></li>
                                <li>
                                    <form method="POST" action="<?= BASE_URL ?>/logout" data-logout-form>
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
<script>
(() => {
    const cart = document.querySelector('.site-navbar [data-cart-link]');
    const toggle = document.querySelector('.site-navbar .navbar-toggler');
    if (!cart || !toggle) return;
    const item = cart.parentElement;
    const mobile = window.matchMedia('(max-width: 991.98px)');
    function positionCart() {
        if (mobile.matches) toggle.before(cart);
        else item.append(cart);
        item.hidden = mobile.matches;
    }
    positionCart();
    mobile.addEventListener('change', positionCart);
})();
</script>
<?php
$flashMessage = $_SESSION['wishlist_notice'] ?? '';
unset($_SESSION['wishlist_notice']);
$flashType = 'info';
require APP_ROOT . '/views/client/partials/flash_toast.php';
?>
<main class="main-content">
