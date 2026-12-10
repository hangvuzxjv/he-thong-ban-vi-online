<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4">
    <h4 class="fw-bold mb-4"><?= e($title) ?></h4>
    <?php if (!empty($cartError)): ?>
        <div class="alert alert-danger"><?= e($cartError) ?></div>
    <?php endif; ?>
    <?php if (empty($cart)): ?>
        <div class="alert alert-warning">Giỏ hàng trống. <a href="<?= BASE_URL ?>/product">Chọn mua ví ngay</a></div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-md-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <table class="table align-middle mb-0">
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
                                        <img src="<?= BASE_URL ?>/uploads/products/<?= e($item['thumbnail']) ?>" alt="<?= e($item['product_name']) ?>" class="rounded border me-2" style="width: 64px; height: 64px; object-fit: cover;" onerror="this.src='https://placehold.co/64x64?text=Wallet'">
                                        <div class="fw-bold"><?= e($item['product_name']) ?></div>
                                        <small class="text-muted">Màu: <?= e($item['color_name']) ?></small>
                                        <?php if (!empty($item['custom_note'])): ?>
                                            <div class="small text-primary">Khắc tên: <?= e($item['custom_note']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= number_format($item['price']) ?> đ</td>
                                    <td><?= e($item['quantity']) ?></td>
                                    <td class="fw-bold"><?= number_format($item['price'] * $item['quantity']) ?> đ</td>
                                    <td>
                                        <form method="POST" action="<?= BASE_URL ?>/cart/remove/<?= e(rawurlencode($item['key'])) ?>" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <label class="form-label fw-bold small">Mã giảm giá (VD: TANTHU30K, GIAM10PT)</label>
                            <div class="input-group">
                                <input type="text" name="coupon_code" class="form-control text-uppercase" placeholder="Nhập mã...">
                                <button type="submit" name="apply_coupon" class="btn btn-dark">Áp dụng</button>
                            </div>
                            <?php if (!empty($couponMsg)): ?>
                                <div class="small text-info mt-1"><?= e($couponMsg) ?></div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tạm tính:</span>
                            <strong><?= number_format($subtotal) ?> đ</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 text-success">
                            <span>Giảm giá:</span>
                            <strong>- <?= number_format($discount) ?> đ</strong>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="fw-bold">Tổng thanh toán:</span>
                            <strong class="text-danger fs-5"><?= number_format($total) ?> đ</strong>
                        </div>
                        <a href="<?= BASE_URL ?>/cart/checkout" class="btn btn-warning w-100 fw-bold">Tiến hành đặt hàng</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>