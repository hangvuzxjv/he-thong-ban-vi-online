<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4">
    <div class="card border-0 shadow-sm mx-auto account-form-card" style="max-width: 650px;">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-4"><?= e($title) ?></h4>
            <?php if (!empty($success)): ?>
                <?php $flashMessage = $success; $flashType = 'success'; require APP_ROOT . '/views/client/partials/flash_toast.php'; ?>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="mb-3">
                    <label class="form-label">Họ và tên</label>
                    <input type="text" name="fullname" class="form-control" required maxlength="100" value="<?= e($profile['fullname'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" readonly value="<?= e($profile['email'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Số điện thoại</label>
                    <input type="tel" name="phone" class="form-control" maxlength="20" value="<?= e($profile['phone'] ?? '') ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label">Địa chỉ</label>
                    <textarea name="address" class="form-control" rows="3"><?= e($profile['address'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-dark fw-bold">Lưu hồ sơ</button>
            </form>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
