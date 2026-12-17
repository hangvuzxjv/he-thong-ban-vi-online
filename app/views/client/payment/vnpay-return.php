<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-5 text-center">
    <div class="card border-0 shadow-sm mx-auto p-5 auth-card" style="max-width: 600px;">
        <?php
        $statusIcon = [
            'success' => 'bi-check-circle-fill text-success',
            'warning' => 'bi-exclamation-triangle-fill text-warning'
        ];
        ?>
        <i class="bi <?= e($statusIcon[$status] ?? 'bi-exclamation-circle-fill text-danger') ?> display-1 mb-3" aria-hidden="true"></i>
        <h3 class="fw-bold"><?= e($title) ?></h3>
        <p class="text-muted"><?= e($message) ?></p>
        <?php if ($orderId !== null): ?>
            <p>Mã đơn hàng: <strong>#<?= e($orderId) ?></strong></p>
        <?php endif; ?>
        <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
            <?php if (!empty($canRetry)): ?>
                <form method="POST" action="<?= BASE_URL ?>/payment/retry/<?= e($orderId) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button class="btn btn-primary" type="submit">Thử thanh toán lại</button>
                </form>
            <?php endif; ?>
            <?php if (isset($_SESSION['user'])): ?>
                <a class="btn btn-dark" href="<?= BASE_URL ?>/account/orders">Đơn hàng của tôi</a>
            <?php endif; ?>
            <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>">Về trang chủ</a>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
