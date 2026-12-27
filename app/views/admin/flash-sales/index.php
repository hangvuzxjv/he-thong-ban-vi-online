<?php
require_once APP_ROOT . '/views/admin/layouts/header.php';
$statusClasses = [
    'Sắp diễn ra' => 'text-bg-info',
    'Đang diễn ra' => 'text-bg-success',
    'Đã kết thúc' => 'text-bg-secondary',
    'Tắt' => 'text-bg-dark'
];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <h4 class="mb-0"><?= e($title) ?></h4>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/flashSale/create">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Tạo đợt flash sale
    </a>
</div>

<?php if ($notice !== ''): ?>
    <div class="alert alert-info" role="status"><?= e($notice) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Tên đợt</th>
                        <th>Thời gian</th>
                        <th>Trạng thái</th>
                        <th>Sản phẩm</th>
                        <th>Đã bán</th>
                        <th>Doanh thu</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$sales): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Chưa có đợt flash sale.</td></tr>
                <?php else: ?>
                    <?php foreach ($sales as $sale): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($sale['name']) ?></td>
                            <td class="text-nowrap">
                                <?= e(date('d/m/Y H:i', strtotime($sale['starts_at']))) ?>
                                <span class="text-muted">đến</span>
                                <?= e(date('d/m/Y H:i', strtotime($sale['ends_at']))) ?>
                            </td>
                            <td><span class="badge <?= e($statusClasses[$sale['status_label']] ?? 'text-bg-secondary') ?>"><?= e($sale['status_label']) ?></span></td>
                            <td><?= number_format((int)$sale['product_count']) ?></td>
                            <td><?= number_format((int)$sale['sold']) ?></td>
                            <td><?= number_format((int)$sale['revenue']) ?> đ</td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/admin/flashSale/edit/<?= e($sale['id']) ?>">Sửa</a>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/flashSale/toggle/<?= e($sale['id']) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-warning">
                                            <?= (int)$sale['status'] === 1 ? 'Tắt' : 'Bật' ?>
                                        </button>
                                    </form>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/flashSale/delete/<?= e($sale['id']) ?>"
                                          onsubmit="return confirm('Xóa đợt flash sale này?')">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php require APP_ROOT . '/views/admin/partials/pagination.php'; ?>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
