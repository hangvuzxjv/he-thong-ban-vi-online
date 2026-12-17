<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><?= e($title) ?></h4>
    <a href="<?= BASE_URL ?>/admin/banner" class="btn btn-secondary">Quay lại</a>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<div class="card" style="max-width: 760px;">
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="mb-3">
                <label for="banner-title" class="form-label">Tiêu đề <span class="text-danger">*</span></label>
                <input id="banner-title" type="text" name="title" class="form-control" maxlength="255" required value="<?= e($banner['title'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label for="banner-image" class="form-label">Ảnh banner <span class="text-danger">*</span></label>
                <input
                    id="banner-image"
                    type="file"
                    name="image"
                    class="form-control"
                    accept="image/jpeg,image/png,image/webp"
                    <?= empty($banner['image_filename']) ? 'required' : '' ?>
                    data-banner-image-input>
                <div class="form-text">JPG, PNG hoặc WebP; tối đa 2 MB.</div>
                <div class="small text-danger mt-2" data-banner-image-error role="alert"></div>
                <img
                    src="<?= !empty($banner['image_filename']) ? e(BASE_URL . '/uploads/banners/' . rawurlencode($banner['image_filename'])) : '' ?>"
                    alt="Xem trước ảnh banner"
                    class="admin-banner-preview mt-3"
                    data-banner-image-preview
                    data-initial-src="<?= !empty($banner['image_filename']) ? e(BASE_URL . '/uploads/banners/' . rawurlencode($banner['image_filename'])) : '' ?>"
                    <?= empty($banner['image_filename']) ? 'hidden' : '' ?>>
            </div>

            <div class="form-check mb-3">
                <input id="banner-active" type="checkbox" name="is_active" value="1" class="form-check-input" <?= (int)($banner['is_active'] ?? 0) === 1 ? 'checked' : '' ?>>
                <label for="banner-active" class="form-check-label">Hiển thị banner trên trang chủ</label>
            </div>

            <button type="submit" class="btn btn-primary">Lưu banner</button>
        </form>
    </div>
</div>

<script src="<?= BASE_URL ?>/js/admin-banner.js" defer></script>
<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
