<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><?= e($title) ?></h4>
    <a href="<?= BASE_URL ?>/admin/banner/create" class="btn btn-primary">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm banner
    </a>
</div>

<?php if (!empty($notice)): ?>
    <div class="alert alert-info" role="status"><?= e($notice) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Thứ tự</th>
                    <th>Ảnh</th>
                    <th>Tiêu đề</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($banners)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Chưa có banner.</td></tr>
                <?php else: ?>
                    <?php foreach ($banners as $banner): ?>
                        <tr>
                            <td>
                                <div class="d-flex gap-1">
                                    <form method="POST" action="<?= BASE_URL ?>/admin/banner/move/<?= e($banner['id']) ?>/up">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <button class="btn btn-sm btn-outline-secondary" type="submit" aria-label="Di chuyển banner lên" title="Lên">
                                            <i class="bi bi-arrow-up" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/banner/move/<?= e($banner['id']) ?>/down">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <button class="btn btn-sm btn-outline-secondary" type="submit" aria-label="Di chuyển banner xuống" title="Xuống">
                                            <i class="bi bi-arrow-down" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td>
                                <img
                                    src="<?= e(BASE_URL . '/uploads/banners/' . rawurlencode($banner['image_filename'])) ?>"
                                    alt="<?= e($banner['title']) ?>"
                                    width="150"
                                    height="74"
                                    class="admin-banner-thumb"
                                    loading="lazy">
                            </td>
                            <td class="fw-semibold"><?= e($banner['title']) ?></td>
                            <td>
                                <span class="badge <?= (int)$banner['is_active'] === 1 ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= (int)$banner['is_active'] === 1 ? 'Đang bật' : 'Đang tắt' ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="<?= BASE_URL ?>/admin/banner/edit/<?= e($banner['id']) ?>" class="btn btn-sm btn-outline-secondary">Sửa</a>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/banner/toggle/<?= e($banner['id']) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">
                                            <?= (int)$banner['is_active'] === 1 ? 'Tắt' : 'Bật' ?>
                                        </button>
                                    </form>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/banner/delete/<?= e($banner['id']) ?>" onsubmit="return confirm('Xóa banner này?')">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <button class="btn btn-sm btn-danger" type="submit">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <?php require APP_ROOT . '/views/admin/partials/pagination.php'; ?>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
