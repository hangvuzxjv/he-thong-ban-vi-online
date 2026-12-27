<?php
require_once APP_ROOT . '/views/admin/layouts/header.php';
$inventoryStatusLabels = [
    'available' => 'Còn hàng',
    'low' => 'Sắp hết',
    'out' => 'Hết hàng'
];
$inventoryQuery = http_build_query(array_filter($filters, static function ($value) {
    return $value !== '';
}));
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <h4 class="mb-0"><?= e($title) ?></h4>
    <a href="<?= BASE_URL ?>/admin/inventory/import" class="btn btn-primary">
        <i class="bi bi-box-arrow-in-down" aria-hidden="true"></i> Nhập kho
    </a>
</div>

<?php if ($notice !== ''): ?>
    <div class="alert alert-<?= e($noticeType) ?>" role="status"><?= e($notice) ?></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body">
        <div class="small text-muted">Tổng số mẫu</div>
        <div class="fs-4 fw-bold"><?= number_format((int)$summary['total_products']) ?></div>
    </div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body">
        <div class="small text-muted">Tổng số lượng</div>
        <div class="fs-4 fw-bold"><?= number_format((int)$summary['total_quantity']) ?></div>
    </div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body">
        <div class="small text-muted">Mẫu sắp hết (theo màu)</div>
        <div class="fs-4 fw-bold text-warning"><?= number_format((int)$summary['low_variants']) ?></div>
    </div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body">
        <div class="small text-muted">Hết hàng (theo màu)</div>
        <div class="fs-4 fw-bold text-danger"><?= number_format((int)$summary['out_variants']) ?></div>
    </div></div></div>
</div>

<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-end gap-3">
        <form method="POST" action="<?= BASE_URL ?>/admin/inventory/saveSettings" class="d-flex flex-wrap align-items-end gap-2">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div>
                <label for="low-stock-threshold" class="form-label mb-1">Ngưỡng cảnh báo sắp hết</label>
                <input id="low-stock-threshold" type="number" class="form-control" name="low_stock_threshold"
                       min="1" max="2147483647" value="<?= e($threshold) ?>" required>
            </div>
            <button type="submit" class="btn btn-outline-primary">Lưu cài đặt</button>
        </form>
        <a class="btn btn-outline-success" href="<?= BASE_URL ?>/admin/inventory/exportCsv<?= $inventoryQuery !== '' ? '?' . e($inventoryQuery) : '' ?>">
            <i class="bi bi-filetype-csv" aria-hidden="true"></i> Xuất CSV
        </a>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/admin/inventory" class="row g-2 align-items-end">
            <div class="col-lg-5 col-md-6">
                <label for="inventory-search" class="form-label">Tìm theo tên sản phẩm</label>
                <input id="inventory-search" type="search" name="search" class="form-control"
                       value="<?= e($filters['search']) ?>" placeholder="Tên sản phẩm">
            </div>
            <div class="col-lg-3 col-md-6">
                <label for="inventory-status" class="form-label">Trạng thái</label>
                <select id="inventory-status" name="status" class="form-select">
                    <option value="">Tất cả trạng thái</option>
                    <option value="available" <?= $filters['status'] === 'available' ? 'selected' : '' ?>>Còn hàng</option>
                    <option value="low" <?= $filters['status'] === 'low' ? 'selected' : '' ?>>Sắp hết</option>
                    <option value="out" <?= $filters['status'] === 'out' ? 'selected' : '' ?>>Hết hàng</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="inventory-sort" class="form-label">Sắp xếp tồn kho</label>
                <select id="inventory-sort" name="sort" class="form-select">
                    <option value="asc" <?= $filters['sort'] === 'asc' ? 'selected' : '' ?>>Tăng dần</option>
                    <option value="desc" <?= $filters['sort'] === 'desc' ? 'selected' : '' ?>>Giảm dần</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Lọc</button>
                <a href="<?= BASE_URL ?>/admin/inventory" class="btn btn-outline-secondary">Xóa lọc</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle inventory-table">
                <thead>
                    <tr>
                        <th>Ảnh</th>
                        <th>Sản phẩm</th>
                        <th>Màu sắc</th>
                        <th>Tồn kho</th>
                        <th>Trạng thái</th>
                        <th>Nhập nhanh</th>
                        <th>Kiểm kê</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$variants): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Không có sản phẩm hoặc màu phù hợp.</td></tr>
                <?php else: ?>
                    <?php foreach ($variants as $variant): ?>
                        <?php
                        $stock = (int)$variant['stock_quantity'];
                        $inventoryStatus = $stock <= 0 ? 'out' : ($stock <= $threshold ? 'low' : 'available');
                        $badgeClass = $inventoryStatus === 'out' ? 'bg-danger'
                            : ($inventoryStatus === 'low' ? 'bg-warning text-dark' : 'bg-success');
                        $colorCode = is_string($variant['color_code'])
                            && preg_match('/^#[0-9a-fA-F]{6}$/', $variant['color_code'])
                            ? $variant['color_code']
                            : '#000000';
                        ?>
                        <tr>
                            <td>
                                <?php if (!empty($variant['thumbnail'])): ?>
                                    <img class="inventory-product-image"
                                         src="<?= BASE_URL ?>/uploads/products/<?= e(rawurlencode($variant['thumbnail'])) ?>"
                                         alt="" loading="lazy" width="56" height="56">
                                <?php else: ?>
                                    <span class="inventory-product-placeholder" aria-hidden="true"><i class="bi bi-image"></i></span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold"><?= e($variant['name']) ?></td>
                            <td>
                                <span class="inventory-color-swatch" style="background-color: <?= e($colorCode) ?>"></span>
                                <?= e($variant['color_name']) ?>
                            </td>
                            <td class="fw-bold"><?= number_format($stock) ?></td>
                            <td><span class="badge <?= e($badgeClass) ?>"><?= e($inventoryStatusLabels[$inventoryStatus]) ?></span></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ([10, 50] as $quickQuantity): ?>
                                        <form method="POST" action="<?= BASE_URL ?>/admin/inventory/quickImport/<?= e($variant['variant_id']) ?>/<?= $quickQuantity ?>">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-success">+<?= $quickQuantity ?></button>
                                        </form>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td>
                                <details class="inventory-adjustment">
                                    <summary class="btn btn-sm btn-outline-secondary">Kiểm kê</summary>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/inventory/adjust/<?= e($variant['variant_id']) ?>" class="inventory-adjustment-form">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <label class="form-label small" for="actual-stock-<?= e($variant['variant_id']) ?>">Tồn thực tế</label>
                                        <input id="actual-stock-<?= e($variant['variant_id']) ?>" type="number" name="actual_stock"
                                               class="form-control form-control-sm mb-2" min="0" max="2147483647" value="<?= e($stock) ?>" required>
                                        <label class="form-label small" for="adjust-reason-<?= e($variant['variant_id']) ?>">Lý do</label>
                                        <input id="adjust-reason-<?= e($variant['variant_id']) ?>" type="text" name="reason"
                                               class="form-control form-control-sm mb-2" maxlength="1000" required>
                                        <button type="submit" class="btn btn-sm btn-primary">Lưu kiểm kê</button>
                                    </form>
                                </details>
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
