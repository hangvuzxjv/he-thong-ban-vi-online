<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Shop Ví Da Thủ Công') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f8f9fa; display: flex; flex-direction: column; min-height: 100vh; }
        .main-content { flex: 1; }
        .product-card { transition: transform 0.2s, box-shadow 0.2s; }
        .product-card:hover { transform: translateY(-4px); box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>">
            <i class="bi bi-wallet2 text-warning me-2"></i>LEATHER WALLET
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>">Trang chủ</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/product">Bộ sưu tập ví</a></li>
            </ul>

            <form class="d-flex me-3" action="<?= BASE_URL ?>/product" method="GET">
                <input class="form-control form-control-sm me-2" type="search" name="q" placeholder="Tìm mẫu ví, chất liệu..." value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>">
                <button class="btn btn-outline-warning btn-sm" type="submit"><i class="bi bi-search"></i></button>
            </form>

            <ul class="navbar-nav align-items-center">
                <?php $cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0; ?>
                <li class="nav-item me-3">
                    <a class="nav-link position-relative" href="<?= BASE_URL ?>/cart">
                        <i class="bi bi-bag fs-5"></i> Giỏ hàng
                        <span class="badge rounded-pill bg-danger"><?= e($cartCount) ?></span>
                    </a>
                </li>
                <?php if (isset($_SESSION['user'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-warning" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i><?= e($_SESSION['user']['name'] ?? '') ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                                <li><a class="dropdown-item fw-bold text-danger" href="<?= BASE_URL ?>/admin/dashboard">Trang Quản Trị</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>/account/profile">Hồ sơ</a></li>
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>/account/password">Đổi mật khẩu</a></li>
                            <li>
                                <a class="dropdown-item d-flex justify-content-between align-items-center" href="<?= BASE_URL ?>/account/wishlist">
                                    <span><i class="bi bi-heart me-1"></i>Yêu thích</span>
                                    <span class="badge rounded-pill bg-danger"><?= e($_SESSION['user']['wishlist_count'] ?? 0) ?></span>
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
                    <li class="nav-item"><a class="btn btn-warning btn-sm ms-2" href="<?= BASE_URL ?>/auth/register">Đăng ký</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<div class="main-content">
    <?php if (!empty($_SESSION['wishlist_notice'])): ?>
        <div class="container pt-3">
            <div class="alert alert-info mb-0"><?= e($_SESSION['wishlist_notice']) ?></div>
        </div>
        <?php unset($_SESSION['wishlist_notice']); ?>
    <?php endif; ?>