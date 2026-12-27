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
                            <input type="text" name="phone" inputmode="tel" autocomplete="tel" pattern="(?:0|\+84)(?:3[2-9]|5[25689]|7[06789]|8[1-9]|9[0-46-9])[0-9]{7}" title="Số di động Việt Nam bắt đầu bằng 0 hoặc +84, viết liền" class="form-control" required value="">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Địa chỉ nhận hàng chi tiết <span class="text-danger">*</span></label>
                            <textarea name="shipping_address" class="form-control" rows="3" required placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh/thành phố..."></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Phương thức thanh toán</label>
                            <?php if (!array_filter($paymentOptions)): ?>
                                <?php if(empty($error)): ?><div class="alert alert-warning">Hiện chưa có phương thức thanh toán phù hợp. Vui lòng liên hệ cửa hàng.</div><?php endif; ?>
                            <?php else: ?>
                                <?php if (!empty($codEligibility) && $codEligibility['kind'] === 'personalized'): ?>
                                    <div class="alert alert-info" role="status"><?= e($codEligibility['reason']) ?></div>
                                <?php elseif (!$paymentOptions['COD'] && !empty($codEligibility['reason'])): ?>
                                    <div class="alert alert-warning" role="status"><?= e($codEligibility['reason']) ?></div>
                                <?php elseif (!empty($codEligibility['requires_review'])): ?>
                                    <div class="alert alert-warning" role="status"><?= e($codEligibility['reason']) ?></div>
                                <?php endif; ?>
                                <div class="payment-choice-grid">
                                    <?php if ($paymentOptions['COD']): ?>
                                        <div class="payment-choice<?= $selectedPaymentMethod === 'COD' ? ' is-selected' : '' ?>">
                                            <input class="payment-choice-input" type="radio" name="payment_method" id="cod" value="COD" <?= $selectedPaymentMethod === 'COD' ? 'checked' : '' ?>>
                                            <label class="payment-choice-card" for="cod">
                                                <span class="payment-choice-icon"><i class="bi bi-cash-coin" aria-hidden="true"></i></span>
                                                <span class="payment-choice-title">COD</span>
                                                <span class="payment-choice-description">Trả tiền khi nhận</span>
                                            </label>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($paymentOptions['QR_PAY']): ?>
                                        <div class="payment-choice<?= $selectedPaymentMethod === 'QR_PAY' ? ' is-selected' : '' ?>">
                                            <input class="payment-choice-input" type="radio" name="payment_method" id="qr-pay" value="QR_PAY" <?= $selectedPaymentMethod === 'QR_PAY' ? 'checked' : '' ?>>
                                            <label class="payment-choice-card" for="qr-pay">
                                                <span class="payment-choice-icon"><i class="bi bi-qr-code-scan" aria-hidden="true"></i></span>
                                                <span class="payment-choice-title">QR Pay</span>
                                                <span class="payment-choice-description">Chuyển khoản</span>
                                                <span class="payment-choice-details" data-payment-details="QR_PAY" <?= $selectedPaymentMethod === 'QR_PAY' ? '' : 'hidden' ?>>
                                                    <?= e($paymentSettings['bank_name']) ?> · <?= e($paymentSettings['account_name']) ?>
                                                </span>
                                            </label>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($paymentOptions['VNPAY']): ?>
                                        <div class="payment-choice<?= $selectedPaymentMethod === 'VNPAY' ? ' is-selected' : '' ?>">
                                            <input class="payment-choice-input" type="radio" name="payment_method" id="vnpay" value="VNPAY" <?= $selectedPaymentMethod === 'VNPAY' ? 'checked' : '' ?>>
                                            <label class="payment-choice-card" for="vnpay">
                                                <span class="payment-choice-icon"><i class="bi bi-credit-card-2-front" aria-hidden="true"></i></span>
                                                <span class="payment-choice-title">VNPay</span>
                                                <span class="payment-choice-description">Trực tuyến</span>
                                            </label>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php if (array_filter($paymentOptions)): ?>
                            <input type="hidden" name="idempotency_key" value="<?= e($idempotencyKey) ?>">
                            <button type="submit" class="btn btn-dark btn-lg w-100 fw-bold" data-order-submit>Xác nhận đặt hàng (<?= number_format($total) ?> đ)</button>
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
                                <?php if (!empty($item['flash_sale_quantity'])): ?>
                                    <span class="d-block text-danger"><?= e($item['flash_sale_quantity']) ?> giá flash sale<?= !empty($item['regular_quantity']) ? ', ' . e($item['regular_quantity']) . ' giá thường' : '' ?></span>
                                <?php endif; ?>
                            </div>
                            <span><?= number_format((int)($item['total_price'] ?? 0)) ?> đ</span>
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
