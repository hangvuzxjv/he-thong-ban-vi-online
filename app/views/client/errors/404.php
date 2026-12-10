<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-5 text-center">
    <div class="card border-0 shadow-sm mx-auto p-5 auth-card" style="max-width: 550px;">
        <h1 class="display-4 fw-bold">404</h1>
        <h2 class="h4 fw-bold">Không tìm thấy trang</h2>
        <p class="text-muted">Địa chỉ bạn truy cập không tồn tại hoặc đã được thay đổi.</p>
        <a href="<?= BASE_URL ?>" class="btn btn-dark">Về trang chủ</a>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
