<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="bg-dark text-white py-5 mb-5" style="background: linear-gradient(135deg, #1e1e1e 0%, #3d2b1f 100%);">
    <div class="container py-4">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <span class="badge bg-warning text-dark mb-2">BỘ SƯU TẬP MỚI 2026</span>
                <h1 class="display-5 fw-bold mb-3">Tinh Hoa Ví Da Thủ Công Đẳng Cấp</h1>
                <p class="lead text-light opacity-75 mb-4">Chất liệu da bò thật nguyên tấm, thiết kế tối giản sang trọng. Miễn phí khắc tên laser cá nhân hóa và hộp quà cao cấp.</p>
                <a href="<?= BASE_URL ?>/product" class="btn btn-warning btn-lg px-4 fw-bold">Khám phá ngay</a>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <h4 class="fw-bold mb-3">Danh mục nổi bật</h4>
    <div class="row g-3 mb-5">
        <?php foreach ($categories as $cat): ?>
        <div class="col-md-3 col-6">
            <a href="<?= BASE_URL ?>/product?cat=<?= e($cat['id']) ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm text-center p-3 h-100 product-card">
                    <h6 class="fw-bold text-dark mb-1"><?= e($cat['name']) ?></h6>
                    <small class="text-muted"><?= e($cat['description']) ?></small>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">Mẫu ví mới nhất</h4>
        <a href="<?= BASE_URL ?>/product" class="btn btn-outline-dark btn-sm">Xem tất cả &rarr;</a>
    </div>

    <?php if (empty($products)): ?>
        <div class="empty-state">
            <div class="empty-state-icon mb-3"><i class="bi bi-wallet2"></i></div>
            <h5 class="fw-bold">Sản phẩm đang được cập nhật</h5>
            <p class="text-muted mb-0">Vui lòng quay lại sau để khám phá các mẫu ví mới.</p>
        </div>
    <?php else: ?>
        <div class="row g-4 product-grid">
            <?php foreach ($products as $p): ?>
            <div class="col-lg-3 col-md-4 col-6">
                <?php $isFavorite = in_array((int)$p['id'], $wishlistIds, true); ?>
                <div class="card h-100 border-0 shadow-sm product-card position-relative">
                    <a href="<?= BASE_URL ?>/product/detail/<?= e($p['id']) ?>">
                        <img src="<?= BASE_URL ?>/uploads/products/<?= e($p['thumbnail']) ?>" class="card-img-top product-card-image" alt="<?= e($p['name']) ?>" onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/client/placeholder.svg'">
                    </a>
                    <form method="POST" action="<?= BASE_URL ?>/wishlist/toggle/<?= e($p['id']) ?>" class="position-absolute top-0 end-0 m-2">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? BASE_URL) ?>">
                        <button type="submit" class="btn btn-light rounded-circle shadow-sm" aria-label="<?= $isFavorite ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' ?>">
                            <i class="bi <?= $isFavorite ? 'bi-heart-fill text-danger' : 'bi-heart' ?>"></i>
                        </button>
                    </form>
                    <div class="card-body d-flex flex-column">
                        <small class="text-muted"><?= e($p['category_name']) ?></small>
                        <h6 class="card-title fw-bold mt-1">
                            <a href="<?= BASE_URL ?>/product/detail/<?= e($p['id']) ?>" class="text-dark text-decoration-none">
                                <?= e($p['name']) ?>
                            </a>
                        </h6>
                        <div class="mt-auto pt-2">
                            <?php if ($p['sale_price']): ?>
                                <span class="text-danger fw-bold fs-6"><?= number_format($p['sale_price']) ?> đ</span>
                                <small class="text-decoration-line-through text-muted ms-1"><?= number_format($p['price']) ?> đ</small>
                            <?php else: ?>
                                <span class="text-dark fw-bold fs-6"><?= number_format($p['price']) ?> đ</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-footer bg-white border-0 pt-0">
                        <a href="<?= BASE_URL ?>/product/detail/<?= e($p['id']) ?>" class="btn btn-dark btn-sm w-100">Chọn màu & Mua</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>