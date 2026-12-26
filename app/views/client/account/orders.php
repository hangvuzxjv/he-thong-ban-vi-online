<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4">
    <h4 class="fw-bold mb-4"><?= e($title) ?></h4>
    <?php if (!empty($notice)): ?>
        <?php $flashMessage = $notice; $flashType = 'info'; require APP_ROOT . '/views/client/partials/flash_toast.php'; ?>
    <?php endif; ?>
    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <div class="empty-state-icon mb-3"><i class="bi bi-receipt"></i></div>
            <h5 class="fw-bold">Bạn chưa có đơn hàng nào</h5>
            <p class="text-muted mb-3">Đơn hàng sau khi đặt sẽ xuất hiện tại đây.</p>
            <a href="<?= BASE_URL ?>/product" class="btn btn-warning">Mua sắm ngay</a>
        </div>
    <?php else: ?>
        <?php
        $statusMap = [
            'pending' => ['Chờ xác nhận', 'bg-warning text-dark'],
            'confirmed' => ['Đã xác nhận', 'bg-info text-dark'],
            'completed' => ['Hoàn tất', 'bg-success'],
            'cancelled' => ['Đã hủy', 'bg-danger']
        ];
        $paymentStatusMap = [
            'unpaid' => ['Chưa thanh toán', 'bg-warning text-dark'],
            'paid' => ['Đã thanh toán', 'bg-success'],
            'refunded' => ['Đã hoàn tiền', 'bg-secondary']
        ];
        foreach ($orders as $o):
            $st = $statusMap[$o['status']] ?? ['Không rõ', 'bg-secondary'];
            $paymentStatus = $paymentStatusMap[$o['payment_status']] ?? ['Không rõ', 'bg-secondary'];
        ?>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white d-flex justify-content-between align-items-center account-order-header">
                <span class="account-order-meta"><strong>Đơn hàng #<?= e($o['id']) ?></strong> - Ngày đặt: <?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?></span>
                <div class="d-flex align-items-center gap-2 account-order-meta">
                    <span class="badge <?= e($st[1]) ?>"><?= e($st[0]) ?></span>
                    <?php if ($o['status'] === 'pending'): ?>
                        <form method="POST" action="<?= BASE_URL ?>/account/cancel/<?= e($o['id']) ?>" onsubmit="return confirm('Bạn có chắc muốn hủy đơn hàng này?')">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Hủy đơn</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <div class="mb-3 small">
                    <?php
                    $paymentMethodLabels = [
                        'COD' => 'COD',
                        'BANKING' => 'Chuyển khoản (đơn cũ)',
                        'QR_PAY' => 'QR Pay',
                        'VNPAY' => 'VNPay'
                    ];
                    ?>
                    <div>Phương thức: <strong><?= e($paymentMethodLabels[$o['payment_method']] ?? $o['payment_method']) ?></strong></div>
                    <div>Thanh toán: <span class="badge <?= e($paymentStatus[1]) ?>"><?= e($paymentStatus[0]) ?></span></div>
                </div>
                <?php if ($o['status'] === 'cancelled' && $o['payment_status'] === 'paid'): ?>
                    <div class="alert alert-warning small" role="status">Đơn hàng đã hủy nhưng thanh toán đã được ghi nhận. Vui lòng liên hệ cửa hàng để được hỗ trợ hoàn tiền.</div>
                <?php endif; ?>
                <?php if (in_array($o['payment_method'], ['QR_PAY', 'BANKING'], true) && $o['payment_status'] === 'unpaid'): ?>
                    <?php if (!empty($paymentSettings['account_number']) || !empty($bankTransferDetails['account_number'])): ?>
                        <div class="alert alert-info small" role="status">
                            <strong>Hướng dẫn chuyển khoản<?= $o['payment_method'] === 'QR_PAY' ? ' QR Pay' : '' ?></strong>
                            <?php if ($o['payment_method'] === 'QR_PAY' && !empty($paymentSettings['image_filename'])): ?>
                                <div class="my-2"><img src="<?= BASE_URL ?>/uploads/payment/qr/<?= e($paymentSettings['image_filename']) ?>" alt="Mã QR thanh toán TV Store" class="img-thumbnail" style="max-width: 220px; max-height: 220px;"></div>
                            <?php endif; ?>
                            <?php if (!empty($paymentSettings['bank_name']) || !empty($bankTransferDetails['bank_name'])): ?>
                                <div>Ngân hàng: <?= e($paymentSettings['bank_name'] ?: $bankTransferDetails['bank_name']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($paymentSettings['account_name']) || !empty($bankTransferDetails['account_name'])): ?>
                                <div>Chủ tài khoản: <?= e($paymentSettings['account_name'] ?: $bankTransferDetails['account_name']) ?></div>
                            <?php endif; ?>
                            <div>Số tài khoản: <?= e($paymentSettings['account_number'] ?: $bankTransferDetails['account_number']) ?></div>
                            <div>Số tiền: <?= number_format($o['total_money']) ?> đ</div>
                            <div>Nội dung chuyển khoản: <strong><?= e($o['id']) ?></strong></div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning small" role="status">
                            Thông tin tài khoản nhận chuyển khoản chưa được cấu hình. Vui lòng liên hệ cửa hàng.
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($o['payment_method'] === 'VNPAY' && $o['payment_status'] === 'unpaid'
                    && in_array($o['status'], ['pending', 'confirmed'], true)): ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 my-2">
                        <span class="small text-muted">Thanh toán VNPay chưa hoàn tất.</span>
                        <form method="POST" action="<?= BASE_URL ?>/payment/retry/<?= e($o['id']) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-primary">Thanh toán lại</button>
                        </form>
                    </div>
                <?php endif; ?>
                <?php foreach ($o['items'] as $item): ?>
                    <div class="d-flex justify-content-between border-bottom py-2 small">
                        <div>
                            <strong><?= e($item['product_name']) ?></strong> (Màu: <?= e($item['color_name']) ?>) x <?= e($item['quantity']) ?>
                            <?php if (!empty($item['custom_note'])): ?>
                                <div class="text-primary">Ghi chú khắc tên: <?= e($item['custom_note']) ?></div>
                            <?php endif; ?>
                        </div>
                        <span class="fw-bold"><?= number_format($item['price'] * $item['quantity']) ?> đ</span>
                    </div>
                <?php endforeach; ?>
                <div class="text-end mt-2">
                    Tổng thanh toán: <strong class="text-danger fs-5"><?= number_format($o['total_money']) ?> đ</strong>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>