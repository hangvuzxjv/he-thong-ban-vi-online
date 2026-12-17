<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-5 text-center">
    <div class="card border-0 shadow-sm mx-auto p-5 auth-card" style="max-width: 550px;">
        <i class="bi bi-check-circle-fill text-success display-1 mb-3"></i>
        <h3 class="fw-bold">Đặt hàng thành công!</h3>
        <p class="text-muted">Mã đơn hàng của bạn là <strong>#<?= e($orderId) ?></strong>. Cửa hàng sẽ liên hệ xác nhận và tiến hành đóng gói giao cho bạn sớm nhất.</p>
        <?php if (($paymentMethod ?? '') === 'QR_PAY' && !empty($paymentSettings['image_filename'])): ?>
            <div class="border-top pt-4 mt-2">
                <h5 class="fw-bold">Thanh toán QR Pay</h5>
                <img
                    src="<?= BASE_URL ?>/uploads/payment/qr/<?= e($paymentSettings['image_filename']) ?>"
                    alt="Mã QR thanh toán TV Store"
                    class="img-thumbnail mb-3"
                    style="max-width: 260px; max-height: 260px;">
                <div><?= e($paymentSettings['bank_name']) ?> · <?= e($paymentSettings['account_name']) ?></div>
                <div>Số tài khoản: <strong><?= e($paymentSettings['account_number']) ?></strong></div>
                <div>Số tiền: <strong><?= number_format($total) ?> đ</strong></div>
                <div>Nội dung chuyển khoản: <strong><?= e($orderId) ?></strong></div>
                <p class="small text-muted mt-2 mb-0">Đơn hàng được xử lý sau khi cửa hàng xác nhận đã nhận tiền.</p>
            </div>
        <?php endif; ?>
        <div class="mt-3 d-flex flex-column flex-sm-row justify-content-center gap-2">
            <a href="<?= BASE_URL ?>" class="btn btn-dark">Về trang chủ</a>
            <?php if (isset($_SESSION['user'])): ?>
                <a href="<?= BASE_URL ?>/account/orders" class="btn btn-outline-primary">Xem đơn hàng</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>