<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4">
    <h4 class="fw-bold mb-4"><?= $title ?></h4>
    <div class="row g-4">
        <div class="col-md-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Thông tin người nhận hàng</h5>
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-3">
                            <label class="form-label">Họ và tên <span class="text-danger">*</span></label>
                            <input type="text" name="customer_name" class="form-control" required value="<?= htmlspecialchars($_SESSION['user']['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Số điện thoại <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control" required value="">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Địa chỉ nhận hàng chi tiết <span class="text-danger">*</span></label>
                            <textarea name="shipping_address" class="form-control" rows="3" required placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh/thành phố..."></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Phương thức thanh toán</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="cod" value="COD" checked>
                                <label class="form-check-label" for="cod">Thanh toán khi nhận hàng (COD)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="bank" value="BANKING">
                                <label class="form-check-label" for="bank">Chuyển khoản ngân hàng</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-dark btn-lg w-100 fw-bold">Xác nhận đặt hàng (<?= number_format($total) ?> đ)</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">Tóm tắt đơn hàng</div>
                <div class="card-body">
                    <?php foreach ($cart as $item): ?>
                        <div class="d-flex justify-content-between border-bottom py-2 small">
                            <div>
                                <strong><?= htmlspecialchars($item['product_name']) ?></strong> (<?= htmlspecialchars($item['color_name']) ?>) x <?= $item['quantity'] ?>
                            </div>
                            <span><?= number_format($item['price'] * $item['quantity']) ?> đ</span>
                        </div>
                    <?php endforeach; ?>
                    <div class="d-flex justify-content-between mt-3">
                        <span class="fw-bold">Tổng cộng:</span>
                        <strong class="text-danger fs-5"><?= number_format($total) ?> đ</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>