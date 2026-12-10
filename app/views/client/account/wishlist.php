<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4">
    <h4 class="fw-bold mb-4"><?= e($title) ?></h4>
    <?php if (!empty($notice)): ?>
        <div class="alert alert-info"><?= e($notice) ?></div>
    <?php endif; ?>
    <?php if (empty($products)): ?>
        <div class="alert alert-warning">Danh sách yêu thích của bạn đang trống.</div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($products as $product): ?>
                <div class="col-lg-3 col-md-4 col-6">
                    <div class="card h-100 border-0 shadow-sm product-card">
                        <a href="<?= BASE_URL ?>/product/detail/<?= e($product['id']) ?>">
                            <img src="<?= BASE_URL ?>/uploads/products/<?= e($product['thumbnail']) ?>" class="card-img-top object-fit-cover" style="height: 220px;" alt="<?= e($product['name']) ?>" onerror="this.src='https://placehold.co/400x300?text=Leather+Wallet'">
                        </a>
                        <div class="card-body d-flex flex-column">
                            <small class="text-muted"><?= e($product['category_name']) ?></small>
                            <h6 class="card-title fw-bold mt-1">
                                <a href="<?= BASE_URL ?>/product/detail/<?= e($product['id']) ?>" class="text-dark text-decoration-none"><?= e($product['name']) ?></a>
                            </h6>
                            <div class="mt-auto pt-2">
                                <?php if ($product['sale_price']): ?>
                                    <span class="text-danger fw-bold"><?= number_format($product['sale_price']) ?> đ</span>
                                    <small class="text-decoration-line-through text-muted ms-1"><?= number_format($product['price']) ?> đ</small>
                                <?php else: ?>
                                    <span class="fw-bold"><?= number_format($product['price']) ?> đ</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-0 pt-0 d-flex gap-2">
                            <a href="<?= BASE_URL ?>/product/detail/<?= e($product['id']) ?>" class="btn btn-dark btn-sm flex-grow-1">Chọn màu &amp; Mua</a>
                            <form method="POST" action="<?= BASE_URL ?>/wishlist/remove/<?= e($product['id']) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Xóa khỏi danh sách yêu thích">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
