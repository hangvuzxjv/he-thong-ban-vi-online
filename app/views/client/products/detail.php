<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4">
    <div class="card border-0 shadow-sm p-4 mb-4">
        <div class="row g-4">
            <div class="col-md-5">
                <img src="<?= BASE_URL ?>/uploads/products/<?= e($product['thumbnail']) ?>" class="img-fluid rounded border product-detail-image" alt="<?= e($product['name']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/client/placeholder.svg'">
            </div>
            <div class="col-md-7">
                <span class="badge bg-secondary mb-2"><?= e($product['category_name']) ?></span>
                <?php $isFavorite = in_array((int)$product['id'], $wishlistIds, true); ?>
                <div class="d-flex justify-content-between align-items-start gap-3">
                    <h3 class="fw-bold product-detail-title"><?= e($product['name']) ?></h3>
                    <form method="POST" action="<?= BASE_URL ?>/wishlist/toggle/<?= e($product['id']) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? BASE_URL) ?>">
                        <button type="submit" class="btn btn-outline-danger" aria-label="<?= $isFavorite ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' ?>">
                            <i class="bi <?= $isFavorite ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                        </button>
                    </form>
                </div>
                <div class="my-3">
                    <?php if ($product['sale_price']): ?>
                        <span class="text-danger fw-bold fs-3"><?= number_format($product['sale_price']) ?> đ</span>
                        <span class="text-decoration-line-through text-muted fs-5 ms-2"><?= number_format($product['price']) ?> đ</span>
                    <?php else: ?>
                        <span class="text-dark fw-bold fs-3"><?= number_format($product['price']) ?> đ</span>
                    <?php endif; ?>
                </div>

                <ul class="list-unstyled text-muted mb-4">
                    <li><strong>Chất liệu:</strong> <?= e($product['material']) ?></li>
                    <li><strong>Kích thước:</strong> <?= e($product['dimensions']) ?></li>
                </ul>

                <form action="<?= BASE_URL ?>/cart/add" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">

                    <div class="mb-3">
                        <label class="form-label fw-bold">Chọn màu sắc <span class="text-danger">*</span></label>
                        <?php if (empty($variants)): ?>
                            <div class="alert alert-warning py-2">Sản phẩm hiện chưa có màu hàng sẵn.</div>
                        <?php endif; ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($variants as $idx => $v): ?>
                                <div>
                                    <input type="radio" class="btn-check" name="variant_id" id="var_<?= e($v['id']) ?>" value="<?= e($v['id']) ?>" <?= $idx === 0 ? 'checked' : '' ?> <?= $v['stock_quantity'] <= 0 ? 'disabled' : '' ?>>
                                    <label class="btn btn-outline-dark btn-sm" for="var_<?= e($v['id']) ?>">
                                        <span class="d-inline-block rounded-circle me-1" style="width: 12px; height: 12px; background: <?= e($v['color_code']) ?>;"></span>
                                        <?= e($v['color_name']) ?> (Còn <?= e($v['stock_quantity']) ?>)
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Dịch vụ khắc tên / Ghi chú hộp quà (Tùy chọn)</label>
                        <input type="text" name="custom_note" class="form-control" placeholder="VD: Khắc tên 'Minh Tuấn' góc dưới bên phải...">
                    </div>

                    <div class="row g-2 align-items-center mb-4" style="max-width: 320px;">
                        <div class="col-4">
                            <input type="number" name="quantity" class="form-control" value="1" min="1" max="10">
                        </div>
                        <div class="col-8">
                            <button type="submit" class="btn btn-warning fw-bold w-100" <?= empty($variants) ? 'disabled' : '' ?>>
                                <i class="bi bi-cart-plus me-1"></i> Thêm vào giỏ hàng
                            </button>
                        </div>
                    </div>
                </form>

                <hr>
                <h6>Mô tả sản phẩm</h6>
                <p class="text-muted"><?= nl2br(e($product['description'])) ?></p>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm p-4">
        <h5 class="fw-bold mb-3">Đánh giá từ khách hàng (<?= count($reviews) ?>)</h5>
        <?php if (isset($_SESSION['user'])): ?>
            <form method="POST" class="mb-4 bg-light p-3 rounded">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="row g-2 mb-2">
                    <div class="col-md-3">
                        <select name="rating" class="form-select form-select-sm">
                            <option value="5">5 Sao - Tuyệt vời</option>
                            <option value="4">4 Sao - Rất tốt</option>
                            <option value="3">3 Sao - Bình thường</option>
                            <option value="2">2 Sao - Tạm được</option>
                            <option value="1">1 Sao - Kém</option>
                        </select>
                    </div>
                    <div class="col-md-9">
                        <input type="text" name="comment" class="form-control form-control-sm" placeholder="Chia sẻ cảm nhận về chất da, đường may..." required>
                    </div>
                </div>
                <button type="submit" class="btn btn-dark btn-sm">Gửi đánh giá</button>
            </form>
        <?php else: ?>
            <p class="small text-muted">Vui lòng <a href="<?= BASE_URL ?>/auth/login">đăng nhập</a> để gửi đánh giá sản phẩm.</p>
        <?php endif; ?>

        <?php if (empty($reviews)): ?>
            <p class="text-muted mb-0">Chưa có đánh giá nào. Hãy là người đầu tiên chia sẻ cảm nhận.</p>
        <?php endif; ?>
        <?php foreach ($reviews as $r): ?>
            <div class="border-bottom py-2">
                <div class="d-flex justify-content-between">
                    <strong><?= e($r['fullname']) ?></strong>
                    <span class="text-warning"><?= e(str_repeat('★', (int)$r['rating'])) ?></span>
                </div>
                <p class="mb-1 small"><?= e($r['comment']) ?></p>
                <small class="text-muted"><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></small>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>