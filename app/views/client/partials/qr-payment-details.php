<?php
$qrTransferMemo = 'TVS' . $qrPaymentOrderId;
$qrImageFilename = is_array($paymentSettings ?? null)
    ? ($paymentSettings['image_filename'] ?? '')
    : '';
$qrImageUrl = is_string($qrImageFilename) && $qrImageFilename !== ''
    ? BASE_URL . '/uploads/payment/qr/' . rawurlencode($qrImageFilename)
    : '';
$qrBankName = is_array($paymentSettings ?? null) ? (string)($paymentSettings['bank_name'] ?? '') : '';
$qrAccountName = is_array($paymentSettings ?? null) ? (string)($paymentSettings['account_name'] ?? '') : '';
$qrAccountNumber = is_array($paymentSettings ?? null) ? (string)($paymentSettings['account_number'] ?? '') : '';
?>
<section class="qr-payment-layout" aria-label="Thông tin thanh toán QR Pay">
    <div class="qr-payment-visual">
        <?php if ($qrImageUrl !== ''): ?>
            <button class="qr-payment-image-button" type="button" data-qr-zoom aria-label="Phóng to mã QR">
                <img src="<?= e($qrImageUrl) ?>" alt="Mã QR thanh toán đơn hàng <?= e($qrPaymentOrderId) ?>" class="qr-payment-image">
            </button>
            <span class="small text-muted d-block text-center mt-2">Chạm vào mã QR để phóng to</span>
        <?php else: ?>
            <div class="qr-payment-missing" role="status">Cửa hàng chưa cấu hình ảnh QR. Vui lòng liên hệ để nhận thông tin chuyển khoản.</div>
        <?php endif; ?>
    </div>

    <div class="qr-payment-information">
        <div class="qr-payment-pending" role="status">
            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
            <strong>Đang chờ cửa hàng xác nhận thanh toán</strong>
        </div>
        <h2 class="h5 fw-bold mb-3">Thông tin chuyển khoản</h2>
        <div class="qr-payment-copy-list">
            <div class="qr-payment-copy-row">
                <span>Ngân hàng</span>
                <strong><?= e($qrBankName) ?></strong>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-copy-value="<?= e($qrBankName) ?>" aria-live="polite">Sao chép</button>
            </div>
            <div class="qr-payment-copy-row">
                <span>Chủ tài khoản</span>
                <strong><?= e($qrAccountName) ?></strong>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-copy-value="<?= e($qrAccountName) ?>" aria-live="polite">Sao chép</button>
            </div>
            <div class="qr-payment-copy-row">
                <span>Số tài khoản</span>
                <strong><?= e($qrAccountNumber) ?></strong>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-copy-value="<?= e($qrAccountNumber) ?>" aria-live="polite">Sao chép</button>
            </div>
            <div class="qr-payment-copy-row">
                <span>Số tiền</span>
                <strong><?= number_format((int)$qrPaymentTotal) ?> đ</strong>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-copy-value="<?= e((string)(int)$qrPaymentTotal) ?>" aria-live="polite">Sao chép</button>
            </div>
            <div class="qr-payment-copy-row qr-payment-memo">
                <span>Nội dung chuyển khoản</span>
                <strong><?= e($qrTransferMemo) ?></strong>
                <button type="button" class="btn btn-sm btn-outline-primary" data-copy-value="<?= e($qrTransferMemo) ?>" aria-live="polite">Sao chép</button>
            </div>
        </div>
        <ol class="qr-payment-steps mb-0">
            <li>Mở app ngân hàng và quét mã.</li>
            <li>Nhập đúng số tiền và nội dung.</li>
            <li>Chờ cửa hàng xác nhận.</li>
        </ol>
    </div>
</section>

<?php if ($qrImageUrl !== ''): ?>
    <dialog class="qr-payment-lightbox" data-qr-lightbox aria-label="Mã QR phóng to">
        <button type="button" class="qr-payment-lightbox-close" data-qr-close aria-label="Đóng">&times;</button>
        <img src="<?= e($qrImageUrl) ?>" alt="Mã QR thanh toán đơn hàng <?= e($qrPaymentOrderId) ?>">
    </dialog>
<?php endif; ?>
