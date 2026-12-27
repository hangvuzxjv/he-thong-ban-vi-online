<?php
require_once APP_ROOT . '/views/admin/layouts/header.php';
$movementLabels = [
    'opening' => 'Tồn đầu kỳ',
    'import' => 'Nhập kho',
    'adjustment' => 'Kiểm kê',
    'sale' => 'Bán',
    'cancellation' => 'Hủy đơn hoàn kho'
];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <h4 class="mb-0"><?= e($title) ?></h4>
    <a href="<?= BASE_URL ?>/admin/inventory" class="btn btn-outline-secondary">Quay lại tồn kho</a>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/admin/inventory/history" class="row g-2 align-items-end">
            <div class="col-lg-4 col-md-6">
                <label for="history-product" class="form-label">Sản phẩm</label>
                <select id="history-product" name="product_id" class="form-select">
                    <option value="">Tất cả sản phẩm</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?= e($product['id']) ?>" <?= (int)$filters['product_id'] === (int)$product['id'] ? 'selected' : '' ?>>
                            <?= e($product['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="history-type" class="form-label">Loại biến động</label>
                <select id="history-type" name="type" class="form-select">
                    <option value="">Tất cả</option>
                    <?php foreach ($movementLabels as $type => $label): ?>
                        <option value="<?= e($type) ?>" <?= $filters['type'] === $type ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="history-date-from" class="form-label">Từ ngày</label>
                <input id="history-date-from" type="date" name="date_from" class="form-control" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="history-date-to" class="form-label">Đến ngày</label>
                <input id="history-date-to" type="date" name="date_to" class="form-control" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Lọc</button>
                <a href="<?= BASE_URL ?>/admin/inventory/history" class="btn btn-outline-secondary">Xóa lọc</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle inventory-history-table">
                <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Sản phẩm / màu</th>
                        <th>Loại</th>
                        <th>Thay đổi</th>
                        <th>Tồn sau</th>
                        <th>Ghi chú / phiếu</th>
                        <th>Người thực hiện</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$movements): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Chưa có biến động kho phù hợp.</td></tr>
                    <?php else: ?>
                        <?php foreach ($movements as $movement): ?>
                            <?php $change = (int)$movement['quantity_change']; ?>
                            <tr>
                                <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($movement['created_at']))) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($movement['display_product_name']) ?></div>
                                    <small class="text-muted">#<?= e($movement['variant_id_snapshot']) ?> · <?= e($movement['display_color_name']) ?></small>
                                </td>
                                <td><?= e($movementLabels[$movement['movement_type']] ?? $movement['movement_type']) ?></td>
                                <td class="<?= $change > 0 ? 'text-success' : ($change < 0 ? 'text-danger' : 'text-muted') ?> fw-bold">
                                    <?= $change > 0 ? '+' : '' ?><?= number_format($change) ?>
                                </td>
                                <td><?= number_format((int)$movement['stock_after']) ?></td>
                                <td>
                                    <?= e($movement['note'] ?? '') ?>
                                    <?php if (!empty($movement['receipt_id'])): ?>
                                        <small class="d-block text-muted">Phiếu #<?= e($movement['receipt_id']) ?></small>
                                    <?php elseif ($movement['reference_type'] === 'order' && !empty($movement['reference_id'])): ?>
                                        <small class="d-block text-muted">Đơn #<?= e($movement['reference_id']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($movement['performer_name'] ?: 'Hệ thống/khách') ?></td>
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
