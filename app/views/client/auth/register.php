<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-5">
    <div class="card border-0 shadow-sm mx-auto" style="max-width: 450px;">
        <div class="card-body p-4">
            <h4 class="fw-bold text-center mb-4">Đăng ký thành viên</h4>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger small"><?= $error ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label class="form-label">Họ và tên</label>
                    <input type="text" name="fullname" class="form-control" required value="<?= htmlspecialchars($oldInput['fullname'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($oldInput['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Số điện thoại</label>
                    <input type="text" name="phone" class="form-control" required value="<?= htmlspecialchars($oldInput['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nhập lại mật khẩu</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-warning w-100 fw-bold">Tạo tài khoản</button>
            </form>
            <div class="text-center mt-3 small">
                Đã có tài khoản? <a href="<?= BASE_URL ?>/auth/login">Đăng nhập</a>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>