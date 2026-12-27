<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4">
    <h4 class="fw-bold mb-4"><?= e($title) ?></h4>
    <?php if (!empty($cartError)): ?>
        <div class="alert <?= strpos($cartError, 'Giá đã thay đổi') === 0 ? 'alert-warning' : 'alert-danger' ?>"><?= e($cartError) ?></div>
    <?php endif; ?>
    <?php if (empty($cart)): ?>
        <div class="empty-state">
            <div class="empty-state-icon mb-3"><i class="bi bi-bag"></i></div>
            <h5 class="fw-bold">Giỏ hàng của bạn đang trống</h5>
            <p class="text-muted mb-3">Khám phá bộ sưu tập và chọn mẫu ví phù hợp với bạn.</p>
            <a href="<?= BASE_URL ?>/product" class="btn btn-warning">Tiếp tục mua sắm</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-md-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="table-responsive">
                        <table class="table align-middle mb-0 cart-table-min-width">
                            <thead>
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th>Đơn giá</th>
                                    <th>Số lượng</th>
                                    <th>Thành tiền</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= BASE_URL ?>/uploads/products/<?= e($item['thumbnail']) ?>" alt="<?= e($item['product_name']) ?>" class="rounded border cart-product-image" onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/client/placeholder.svg'">
                                            <div class="cart-product-copy">
                                                <div class="fw-bold"><?= e($item['product_name']) ?></div>
                                                <small class="text-muted">Màu: <?= e($item['color_name']) ?></small>
                                                <?php if (!empty($item['custom_note'])): ?>
                                                    <div class="small text-primary">Khắc tên: <?= e($item['custom_note']) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($item['flash_sale_quantity'])): ?>
                                            <strong class="text-danger"><?= number_format((int)$item['flash_sale_price']) ?> đ</strong>
                                            <small class="d-block text-muted"><?= e($item['flash_sale_quantity']) ?> giá flash sale</small>
                                            <?php if (!empty($item['regular_quantity'])): ?>
                                                <small class="d-block text-muted"><?= e($item['regular_quantity']) ?> giá thường: <?= number_format((int)$item['regular_price']) ?> đ</small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?= number_format((int)$item['regular_price']) ?> đ
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($item['quantity']) ?></td>
                                    <td class="fw-bold"><?= number_format((int)($item['total_price'] ?? 0)) ?> đ</td>
                                    <td>
                                        <form method="POST" action="<?= BASE_URL ?>/cart/remove/<?= e(rawurlencode($item['key'])) ?>" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <button type="submit" aria-label="Xóa <?= e($item['product_name']) ?> khỏi giỏ hàng" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tạm tính:</span>
                            <strong><?= number_format($subtotal) ?> đ</strong>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="fw-bold">Tổng thanh toán:</span>
                            <strong class="text-danger fs-5"><?= number_format($total) ?> đ</strong>
                        </div>
                        <a href="<?= BASE_URL ?>/cart/checkout"
                           class="btn btn-warning w-100 fw-bold"
                           <?= empty($_SESSION['user']) ? 'data-checkout-auth-trigger' : '' ?>>Tiến hành đặt hàng</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>