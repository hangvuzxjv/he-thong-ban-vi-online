<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4">
    <h4 class="fw-bold mb-4"><?= e($title) ?></h4>
    <div class="row g-4">
        <div class="col-md-7">
            <div class="card border-0 shadow-sm checkout-card">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Thông tin người nhận hàng</h5>
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <div class="mb-3">
                            <label class="form-label">Họ và tên <span class="text-danger">*</span></label>
                            <input type="text" name="customer_name" class="form-control" required value="<?= e($_SESSION['user']['name'] ?? '') ?>">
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
                            <?php if (!array_filter($paymentOptions)): ?>
                                <div class="alert alert-warning">Hiện chưa có phương thức thanh toán nào được bật. Vui lòng liên hệ cửa hàng.</div>
                            <?php else: ?>
                                <?php if ($paymentOptions['COD']): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="payment_method" id="cod" value="COD" <?= $selectedPaymentMethod === 'COD' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="cod">Thanh toán khi nhận hàng (COD)</label>
                                    </div>
                                <?php endif; ?>
                                <?php if ($paymentOptions['QR_PAY']): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="payment_method" id="qr-pay" value="QR_PAY" <?= $selectedPaymentMethod === 'QR_PAY' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="qr-pay">QR Pay — chuyển khoản thủ công</label>
                                    </div>
                                    <div class="small text-muted ms-4 mb-2">
                                        <?= e($paymentSettings['bank_name']) ?> · <?= e($paymentSettings['account_name']) ?>
                                        · Tài khoản <?= e($paymentSettings['account_number']) ?>
                                    </div>
                                    <img
                                        src="<?= BASE_URL ?>/uploads/payment/qr/<?= e($paymentSettings['image_filename']) ?>"
                                        alt="Mã QR thanh toán TV Store"
                                        class="img-thumbnail ms-4 mb-2"
                                        style="max-width: 180px; max-height: 180px;">
                                <?php endif; ?>
                                <?php if ($paymentOptions['VNPAY']): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="payment_method" id="vnpay" value="VNPAY" <?= $selectedPaymentMethod === 'VNPAY' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="vnpay">VNPay Sandbox</label>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <?php if (array_filter($paymentOptions)): ?>
                            <button type="submit" class="btn btn-dark btn-lg w-100 fw-bold">Xác nhận đặt hàng (<?= number_format($total) ?> đ)</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card border-0 shadow-sm checkout-card">
                <div class="card-header bg-dark text-white fw-bold">Tóm tắt đơn hàng</div>
                <div class="card-body">
                    <?php foreach ($cart as $item): ?>
                        <div class="d-flex justify-content-between align-items-start gap-3 border-bottom py-2 small">
                            <div class="checkout-item-name">
                                <strong><?= e($item['product_name']) ?></strong> (<?= e($item['color_name']) ?>) x <?= e($item['quantity']) ?>
                            </div>
                            <span><?= number_format($item['price'] * $item['quantity']) ?> đ</span>
                        </div>
                    <?php endforeach; ?>
                    <div class="d-flex justify-content-between align-items-center gap-3 mt-3">
                        <span class="fw-bold">Tổng cộng:</span>
                        <strong class="text-danger fs-5"><?= number_format($total) ?> đ</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>