<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-5 auth-page">
    <div class="card border-0 shadow-sm mx-auto auth-card" style="max-width: 480px;">
        <div class="card-body p-4">
            <h4 class="fw-bold text-center mb-4"><?= e($title) ?></h4>
            <?php if (!empty($message)): ?>
                <div class="alert alert-info"><?= e($message) ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="mb-3">
                    <label class="form-label">Email tài khoản</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-dark w-100 fw-bold">Tạo liên kết đặt lại</button>
            </form>
            <?php if (!empty($resetLink)): ?>
                <div class="alert alert-warning mt-3 mb-0">
                    Liên kết đặt lại (có hiệu lực 30 phút):
                    <a href="<?= e($resetLink) ?>" class="d-block text-break"><?= e($resetLink) ?></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
