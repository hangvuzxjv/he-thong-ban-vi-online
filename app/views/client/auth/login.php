<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-5 auth-page">
    <div class="card border-0 shadow-sm mx-auto auth-card" style="max-width: 420px;">
        <div class="card-body p-4">
            <h4 class="fw-bold text-center mb-4">Đăng nhập</h4>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger small"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="redirect" value="<?= e($redirect ?? '') ?>">
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="text-end mb-3">
                    <a href="<?= BASE_URL ?>/auth/forgot" class="small">Quên mật khẩu?</a>
                </div>
                <button type="submit" class="btn btn-dark w-100 fw-bold">Đăng nhập</button>
            </form>
            <div class="text-center mt-3 small">
                Chưa có tài khoản? <a href="<?= BASE_URL ?>/auth/register<?= !empty($redirect) ? '?redirect=' . rawurlencode($redirect) : '' ?>">Đăng ký ngay</a>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>