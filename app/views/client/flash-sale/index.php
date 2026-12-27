<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container store-products-page">
    <nav class="store-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>">Trang chủ</a>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
        <span aria-current="page">Flash sale</span>
    </nav>
    <?php if (!$sale): ?>
        <div class="empty-state text-center my-5">
            <h1 class="h4 fw-bold">Hiện chưa có đợt flash sale</h1>
            <p class="text-muted">Vui lòng quay lại sau để xem ưu đãi mới.</p>
            <a href="<?= BASE_URL ?>/product" class="btn btn-primary">Xem sản phẩm</a>
        </div>
    <?php else: ?>
        <header class="store-flash-sale-page-heading">
            <span class="store-flash-sale-kicker"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> FLASH SALE</span>
            <h1><?= e($sale['sale']['name']) ?></h1>
            <p data-flash-countdown="<?= e($sale['sale']['seconds_remaining']) ?>"
               data-countdown-prefix="<?= $sale['sale']['is_active'] ? 'Kết thúc sau ' : 'Bắt đầu sau ' ?>"></p>
        </header>
        <?php if (!$products): ?>
            <div class="alert alert-info">Đợt sale hiện chưa có sản phẩm để hiển thị.</div>
        <?php else: ?>
            <div class="row g-3 product-grid">
                <?php foreach ($products as $productCard): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <?php require APP_ROOT . '/views/client/partials/product-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
