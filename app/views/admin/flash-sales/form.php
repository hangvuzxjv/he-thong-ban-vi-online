<?php
require_once APP_ROOT . '/views/admin/layouts/header.php';
$sale = is_array($sale ?? null) ? $sale : [];
$items = is_array($sale['items'] ?? null) ? $sale['items'] : [];
$formatDate = static function ($value) {
    if (!is_string($value) || $value === '') {
        return '';
    }
    return str_replace(' ', 'T', substr($value, 0, 16));
};
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <h4 class="mb-0"><?= e($title) ?></h4>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/admin/flashSale">Quay lại danh sách</a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="POST" action="<?= BASE_URL ?>/admin/flashSale/save"
      data-flash-sale-form data-search-url="<?= BASE_URL ?>/admin/flashSale/searchProducts">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="sale_id" value="<?= e($sale['id'] ?? '') ?>">
    <div class="card mb-4">
        <div class="card-header fw-bold">Thông tin đợt sale</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-lg-6">
                    <label class="form-label" for="flash-sale-name">Tên đợt sale</label>
                    <input id="flash-sale-name" class="form-control" name="name" maxlength="150" required
                           value="<?= e($sale['name'] ?? '') ?>">
                </div>
                <div class="col-md-6 col-lg-3">
                    <label class="form-label" for="flash-sale-start">Bắt đầu</label>
                    <input id="flash-sale-start" type="datetime-local" class="form-control" name="starts_at" required
                           value="<?= e($formatDate($sale['starts_at'] ?? '')) ?>">
                </div>
                <div class="col-md-6 col-lg-3">
                    <label class="form-label" for="flash-sale-end">Kết thúc</label>
                    <input id="flash-sale-end" type="datetime-local" class="form-control" name="ends_at" required
                           value="<?= e($formatDate($sale['ends_at'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="flash-sale-status">Trạng thái</label>
                    <select id="flash-sale-status" class="form-select" name="status">
                        <option value="0" <?= (string)($sale['status'] ?? '0') === '0' ? 'selected' : '' ?>>Tắt</option>
                        <option value="1" <?= (string)($sale['status'] ?? '0') === '1' ? 'selected' : '' ?>>Bật</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="flash-sale-limit">Giới hạn mỗi tài khoản</label>
                    <input id="flash-sale-limit" type="number" class="form-control" name="per_user_limit"
                           min="1" max="2147483647" value="<?= e($sale['per_user_limit'] ?? 2) ?>" required>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <strong>Sản phẩm tham gia</strong>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-flash-item>
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm sản phẩm
            </button>
        </div>
        <div class="card-body d-grid gap-3" data-flash-items>
            <?php foreach ($items as $item): ?>
                <?php
                $currentProductPrice = (int)($item['regular_sale_price'] ?? 0);
                if ($currentProductPrice <= 0) {
                    $currentProductPrice = (int)($item['price'] ?? 0);
                }
                $initialSalePrice = (int)($item['sale_price'] ?? 0);
                $initialDiscount = $currentProductPrice > 0 && $initialSalePrice > 0
                    ? max(0, (int)round((1 - $initialSalePrice / $currentProductPrice) * 100))
                    : 0;
                $maxQuota = (int)($item['total_stock'] ?? 0) + (int)($item['sold'] ?? 0);
                ?>
                <div class="border rounded p-3" data-flash-item data-current-price="<?= e($currentProductPrice) ?>">
                    <div class="row g-3 align-items-end">
                        <div class="col-lg-6 position-relative">
                            <label class="form-label">Tìm sản phẩm</label>
                            <input type="search" class="form-control" data-flash-product-search autocomplete="off"
                                   placeholder="Nhập ít nhất 2 ký tự" value="<?= e(!empty($item['name']) ? $item['name'] : ('Mã sản phẩm #' . ($item['product_id'] ?? ''))) ?>">
                            <input type="hidden" name="product_id[]" data-flash-product-id value="<?= e($item['product_id'] ?? '') ?>">
                            <div class="list-group position-absolute w-100" data-flash-suggestions style="z-index: 5"></div>
                        </div>
                        <div class="col-md-4 col-lg-2">
                            <label class="form-label">Giá flash sale</label>
                            <input type="number" name="sale_price[]" class="form-control" min="1" step="1"
                                   data-flash-sale-price value="<?= e($item['sale_price'] ?? '') ?>" required>
                            <small class="text-muted" data-flash-discount><?= $initialDiscount > 0 ? 'Giảm ' . e($initialDiscount) . '%' : '' ?></small>
                        </div>
                        <div class="col-md-4 col-lg-2">
                            <label class="form-label">Hạn mức</label>
                            <input type="number" name="quota[]" class="form-control" min="1" max="<?= e(max(1, $maxQuota)) ?>"
                                   data-flash-quota value="<?= e($item['quota'] ?? '') ?>" required>
                            <small class="text-muted" data-flash-stock><?= isset($item['total_stock']) ? 'Tồn kho: ' . e($item['total_stock']) : '' ?></small>
                        </div>
                        <div class="col-md-4 col-lg-2">
                            <button type="button" class="btn btn-outline-danger w-100" data-remove-flash-item>Xóa dòng</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <button type="submit" class="btn btn-primary btn-lg">Lưu đợt flash sale</button>
</form>

<template data-flash-item-template>
    <div class="border rounded p-3" data-flash-item>
        <div class="row g-3 align-items-end">
            <div class="col-lg-6 position-relative">
                <label class="form-label">Tìm sản phẩm</label>
                <input type="search" class="form-control" data-flash-product-search autocomplete="off" placeholder="Nhập ít nhất 2 ký tự">
                <input type="hidden" name="product_id[]" data-flash-product-id>
                <div class="list-group position-absolute w-100" data-flash-suggestions style="z-index: 5"></div>
            </div>
            <div class="col-md-4 col-lg-2">
                <label class="form-label">Giá flash sale</label>
                <input type="number" name="sale_price[]" class="form-control" min="1" step="1" data-flash-sale-price required>
                <small class="text-muted" data-flash-discount></small>
            </div>
            <div class="col-md-4 col-lg-2">
                <label class="form-label">Hạn mức</label>
                <input type="number" name="quota[]" class="form-control" min="1" max="2147483647" data-flash-quota required>
                <small class="text-muted" data-flash-stock></small>
            </div>
            <div class="col-md-4 col-lg-2">
                <button type="button" class="btn btn-outline-danger w-100" data-remove-flash-item>Xóa dòng</button>
            </div>
        </div>
    </div>
</template>
<script src="<?= BASE_URL ?>/js/admin-flash-sale.js?v=<?= filemtime(PUBLIC_ROOT . '/js/admin-flash-sale.js') ?>"></script>
<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
