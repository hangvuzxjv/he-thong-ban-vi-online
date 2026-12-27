<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h4 class="mb-1"><?= e($title) ?></h4>
        <p class="text-muted mb-0">Kết nối trò chuyện trực tiếp với khách hàng qua Tawk.to.</p>
    </div>
    <a class="btn btn-outline-secondary" href="https://dashboard.tawk.to/" target="_blank" rel="noopener noreferrer">
        Mở bảng điều khiển Tawk.to
    </a>
</div>

<?php if ($notice !== ''): ?>
    <div class="alert alert-success" role="status"><?= e($notice) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/admin/customerCare/save">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="tawk_enabled" value="0">
            <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" role="switch" id="tawk-enabled"
                       name="tawk_enabled" value="1" <?= !empty($settings['tawk_enabled']) ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="tawk-enabled">Bật chat chăm sóc khách hàng</label>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="tawk-property-id">Property ID</label>
                    <input class="form-control" type="text" id="tawk-property-id" name="tawk_property_id"
                           maxlength="40" pattern="[A-Za-z0-9]{10,40}" autocomplete="off"
                           value="<?= e($settings['tawk_property_id']) ?>" aria-describedby="tawk-property-help">
                    <div class="form-text" id="tawk-property-help">10–40 ký tự chữ và số, lấy trong bảng điều khiển Tawk.to.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="tawk-widget-id">Widget ID</label>
                    <input class="form-control" type="text" id="tawk-widget-id" name="tawk_widget_id"
                           maxlength="40" pattern="[A-Za-z0-9]{1,40}" autocomplete="off"
                           value="<?= e($settings['tawk_widget_id']) ?>" aria-describedby="tawk-widget-help">
                    <div class="form-text" id="tawk-widget-help">1–40 ký tự chữ và số, không nhập URL hoặc mã script.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="tawk-js-api-key">JavaScript API Key</label>
                    <input class="form-control" type="password" id="tawk-js-api-key" name="tawk_js_api_key"
                           maxlength="255" autocomplete="new-password" aria-describedby="tawk-js-api-key-help">
                    <div class="form-text" id="tawk-js-api-key-help">
                        <?= !empty($settings['tawk_js_api_key_configured'])
                            ? 'Đã lưu. Để trống để giữ nguyên; nhập key mới để thay thế.'
                            : 'Không bắt buộc. Khi nhập, key không được hiển thị hoặc ghi vào nhật ký.' ?>
                    </div>
                </div>
            </div>

            <button class="btn btn-primary mt-4" type="submit">Lưu</button>
        </form>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
