<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-5 auth-page">
    <div class="card border-0 shadow-sm mx-auto auth-card" style="max-width: 450px;">
        <div class="card-body p-4">
            <h4 class="fw-bold text-center mb-4">Đăng ký thành viên</h4>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger small"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="redirect" value="<?= e($redirect ?? '') ?>">
                <div class="mb-3">
                    <label class="form-label">Họ và tên</label>
                    <input type="text" name="fullname" class="form-control" required value="<?= e($oldInput['fullname'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required value="<?= e($oldInput['email'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Số điện thoại</label>
                    <input type="text" name="phone" inputmode="tel" autocomplete="tel" pattern="(?:0|\+84)(?:3[2-9]|5[25689]|7[06789]|8[1-9]|9[0-46-9])[0-9]{7}" title="Số di động Việt Nam bắt đầu bằng 0 hoặc +84, viết liền" class="form-control" required value="<?= e($oldInput['phone'] ?? '') ?>">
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
                Đã có tài khoản? <a href="<?= BASE_URL ?>/auth/login<?= !empty($redirect) ? '?redirect=' . rawurlencode($redirect) : '' ?>">Đăng nhập</a>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
