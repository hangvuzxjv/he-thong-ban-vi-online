<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4 account-page">
    <?php $accountSection = 'wishlist'; require APP_ROOT . '/views/client/partials/account-nav.php'; ?>
    <nav aria-label="Breadcrumb" class="wishlist-breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>">Trang chủ</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/account/profile">Tài khoản</a></li>
            <li class="breadcrumb-item active" aria-current="page">Yêu thích</li>
        </ol>
    </nav>

    <div class="wishlist-heading">
        <h1 class="store-section-title">
            Danh sách yêu thích
            <span class="wishlist-count">(<span data-wishlist-count><?= e(count($products)) ?></span> sản phẩm)</span>
        </h1>
    </div>

    <?php if (!empty($notice)): ?>
        <?php $flashMessage = $notice; $flashType = 'info'; require APP_ROOT . '/views/client/partials/flash_toast.php'; ?>
    <?php endif; ?>
    <p class="wishlist-feedback" data-wishlist-feedback role="status" aria-live="polite"></p>

    <div class="row product-grid wishlist-grid"
         data-wishlist-grid
         <?= empty($products) ? 'hidden' : '' ?>>
        <?php foreach ($products as $product): ?>
            <div class="col-lg-3 col-md-4 col-6" data-wishlist-card>
                <div class="wishlist-card-item">
                    <?php
                    $productCard = $product;
                    require APP_ROOT . '/views/client/partials/product-card.php';
                    ?>
                    <form class="wishlist-remove-form"
                          method="POST"
                          action="<?= BASE_URL ?>/wishlist/remove/<?= e($product['id']) ?>"
                          data-wishlist-remove>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <button type="submit"
                                class="wishlist-remove-button"
                                aria-label="Bỏ yêu thích <?= e($product['name']) ?>"
                                title="Bỏ yêu thích">
                            <i class="bi bi-heart-fill" aria-hidden="true"></i>
                        </button>
                    </form>
                    <a class="wishlist-view-product" href="<?= BASE_URL ?>/product/detail/<?= e($product['id']) ?>">
                        XEM SẢN PHẨM
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="empty-state wishlist-empty-state" data-wishlist-empty <?= !empty($products) ? 'hidden' : '' ?>>
        <div class="empty-state-icon mb-3"><i class="bi bi-heart-fill" aria-hidden="true"></i></div>
        <h2 class="fw-bold">Bạn chưa có sản phẩm yêu thích</h2>
        <a href="<?= BASE_URL ?>/product" class="btn btn-dark">Khám phá sản phẩm</a>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
