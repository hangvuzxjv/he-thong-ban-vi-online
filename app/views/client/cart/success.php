<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-5">
    <?php if (($paymentMethod ?? '') === 'QR_PAY'): ?>
        <div class="card border-0 shadow-sm mx-auto qr-success-card">
            <div class="card-body p-4 p-lg-5">
                <div class="text-center mb-4">
                    <i class="bi bi-check-circle-fill text-success fs-1" aria-hidden="true"></i>
                    <h1 class="h3 fw-bold mt-2">Đặt hàng thành công</h1>
                    <p class="text-muted mb-0">Mã đơn hàng <strong>#<?= e($orderId) ?></strong></p>
                </div>
                <?php
                $qrPaymentOrderId = $orderId;
                $qrPaymentTotal = $total;
                require APP_ROOT . '/views/client/partials/qr-payment-details.php';
                ?>
                <div class="d-flex flex-column flex-sm-row justify-content-center gap-2 mt-4">
                    <a href="<?= BASE_URL ?>/account/orders/detail/<?= e($orderId) ?>" class="btn btn-dark btn-lg">Xem đơn hàng</a>
                    <a href="<?= BASE_URL ?>" class="btn btn-outline-secondary btn-lg">Về trang chủ</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm mx-auto p-5 auth-card text-center" style="max-width: 550px;">
            <i class="bi bi-check-circle-fill text-success display-1 mb-3" aria-hidden="true"></i>
            <h1 class="h3 fw-bold">Đặt hàng thành công!</h1>
            <p class="text-muted">Mã đơn hàng của bạn là <strong>#<?= e($orderId) ?></strong>. Cửa hàng sẽ liên hệ xác nhận và tiến hành đóng gói giao cho bạn sớm nhất.</p>
            <div class="mt-3 d-flex flex-column flex-sm-row justify-content-center gap-2">
                <a href="<?= BASE_URL ?>/account/orders/detail/<?= e($orderId) ?>" class="btn btn-dark">Xem đơn hàng</a>
                <a href="<?= BASE_URL ?>" class="btn btn-outline-secondary">Về trang chủ</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>