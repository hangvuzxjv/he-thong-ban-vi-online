<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-5 auth-page">
    <div class="card border-0 shadow-sm mx-auto auth-card" style="max-width: 480px;">
        <div class="card-body p-4">
            <h4 class="fw-bold text-center mb-4"><?= e($title) ?></h4>
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
                <a href="<?= BASE_URL ?>/auth/login" class="btn btn-dark w-100">Đăng nhập</a>
            <?php else: ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
                <?php if ($resetAvailable): ?>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="token" value="<?= e($token) ?>">
                        <div class="mb-3">
                            <label class="form-label">Mật khẩu mới</label>
                            <input type="password" name="new_password" class="form-control" required minlength="6" autocomplete="new-password">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Nhập lại mật khẩu mới</label>
                            <input type="password" name="confirm_password" class="form-control" required minlength="6" autocomplete="new-password">
                        </div>
                        <button type="submit" class="btn btn-dark w-100 fw-bold">Đặt lại mật khẩu</button>
                    </form>
                <?php else: ?>
                    <p class="text-muted">Liên kết không hợp lệ hoặc đã hết hạn. Hãy tạo liên kết mới.</p>
                    <a href="<?= BASE_URL ?>/auth/forgot" class="btn btn-outline-dark w-100">Quên mật khẩu</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
