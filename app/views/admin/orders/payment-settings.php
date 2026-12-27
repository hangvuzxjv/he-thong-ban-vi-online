<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="mb-1"><?= e($title) ?></h4>
        <p class="text-muted mb-0">Cấu hình các phương thức thanh toán tại bước đặt hàng.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/admin/order">Quản lý đơn hàng</a>
</div>

<?php if (!empty($notice)): ?>
    <div class="alert alert-success" role="status"><?= e($notice) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="POST" action="<?= BASE_URL ?>/admin/order/savePaymentSettings" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

    <div class="card mb-4">
        <div class="card-header">Thanh toán khi nhận hàng (COD)</div>
        <div class="card-body">
            <input type="hidden" name="cod_enabled" value="0">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="cod-enabled" name="cod_enabled" value="1" <?= !empty($settings['cod_enabled']) ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="cod-enabled">Cho phép khách hàng thanh toán COD</label>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">QR Pay (chuyển khoản thủ công)</div>
        <div class="card-body">
            <input type="hidden" name="qr_enabled" value="0">
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" id="qr-enabled" name="qr_enabled" value="1" <?= !empty($settings['qr_enabled']) ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="qr-enabled">Cho phép thanh toán bằng QR Pay</label>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="bank-name">Ngân hàng</label>
                    <input class="form-control" id="bank-name" name="bank_name" maxlength="100" value="<?= e($settings['bank_name']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="account-name">Chủ tài khoản</label>
                    <input class="form-control" id="account-name" name="account_name" maxlength="120" value="<?= e($settings['account_name']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="account-number">Số tài khoản</label>
                    <input class="form-control" id="account-number" name="account_number" maxlength="64" value="<?= e($settings['account_number']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="qr-image">Ảnh QR (JPG, PNG, WebP; tối đa 2 MB)</label>
                    <input class="form-control" type="file" id="qr-image" name="qr_image" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="col-12">
                    <?php if (!empty($settings['qr_image_filename'])): ?>
                        <div class="mb-2 text-muted small">Ảnh QR hiện tại</div>
                    <?php endif; ?>
                    <img
                        id="qr-image-preview"
                        src="<?= !empty($settings['qr_image_filename']) ? e(BASE_URL . '/uploads/payment/qr/' . $settings['qr_image_filename']) : '' ?>"
                        alt="Xem trước ảnh QR Pay"
                        class="img-thumbnail<?= !empty($settings['qr_image_filename']) ? '' : ' d-none' ?>"
                        style="width: 240px; height: 240px; object-fit: contain; background: #fff;">
                </div>
                <div class="col-12 small text-muted">Nên tải ảnh chỉ chứa mã QR, đã cắt gọn. Trang đơn hàng hiển thị mã QR, số tiền và nội dung chuyển khoản dạng TVS+mã đơn. Admin xác nhận tiền đã nhận trong chi tiết đơn.</div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">VNPay Sandbox</div>
        <div class="card-body">
            <input type="hidden" name="vnpay_enabled" value="0">
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" id="vnpay-enabled" name="vnpay_enabled" value="1" <?= !empty($settings['vnpay_enabled']) ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="vnpay-enabled">Cho phép thanh toán qua VNPay sandbox</label>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="vnpay-tmn-code">TmnCode</label>
                    <input class="form-control" id="vnpay-tmn-code" name="vnpay_tmn_code" maxlength="64" value="<?= e($settings['vnpay_tmn_code']) ?>" autocomplete="off">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="vnpay-hash-secret">HashSecret</label>
                    <input class="form-control" type="password" id="vnpay-hash-secret" name="vnpay_hash_secret" maxlength="255" value="" autocomplete="new-password" placeholder="<?= !empty($settings['vnpay_hash_secret_configured']) ? 'Đã lưu; để trống nếu không đổi' : 'Chưa cấu hình' ?>">
                    <div class="form-text">Giá trị đã lưu không được hiển thị lại; không nhập thì giữ nguyên.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="vnpay-environment">Môi trường tạo Return URL</label>
                    <select class="form-select" id="vnpay-environment" name="vnpay_environment">
                        <option value="localhost" <?= $settings['vnpay_environment'] === 'localhost' ? 'selected' : '' ?>>Localhost</option>
                        <option value="hosting" <?= $settings['vnpay_environment'] === 'hosting' ? 'selected' : '' ?>>Hosting</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="vnpay-localhost-url">URL gốc Localhost</label>
                    <input class="form-control" type="url" id="vnpay-localhost-url" name="vnpay_localhost_url" maxlength="255" value="<?= e($settings['vnpay_localhost_url']) ?>" placeholder="http://localhost/he-thong-ban-vi-online">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="vnpay-hosting-url">URL gốc Hosting</label>
                    <input class="form-control" type="url" id="vnpay-hosting-url" name="vnpay_hosting_url" maxlength="255" value="<?= e($settings['vnpay_hosting_url']) ?>" placeholder="https://shop.example.vn">
                </div>
                <div class="col-12 small text-muted">VNPay dùng cổng sandbox. Khi bật, cần cấu hình TmnCode, HashSecret và URL gốc cho cả hai môi trường.</div>
            </div>
        </div>
    </div>

    <button class="btn btn-primary" type="submit">Lưu cài đặt</button>
</form>

<script>
    document.getElementById('qr-image').addEventListener('change', function (event) {
        const file = event.target.files && event.target.files[0];
        const preview = document.getElementById('qr-image-preview');
        if (!file) return;
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');
    });
</script>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
