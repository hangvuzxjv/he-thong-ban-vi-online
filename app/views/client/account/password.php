<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4">
    <div class="card border-0 shadow-sm mx-auto account-form-card" style="max-width: 550px;">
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
                    <label class="form-label">Mật khẩu hiện tại</label>
                    <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
                </div>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu mới</label>
                    <input type="password" name="new_password" class="form-control" required minlength="6" autocomplete="new-password">
                </div>
                <div class="mb-4">
                    <label class="form-label">Nhập lại mật khẩu mới</label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="6" autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-dark fw-bold">Cập nhật mật khẩu</button>
            </form>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
