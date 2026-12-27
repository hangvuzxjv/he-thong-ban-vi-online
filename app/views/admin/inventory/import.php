<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <h4 class="mb-0"><?= e($title) ?></h4>
    <a href="<?= BASE_URL ?>/admin/inventory" class="btn btn-outline-secondary">Quay lại tồn kho</a>
</div>

<?php if ($notice !== ''): ?>
    <div class="alert alert-<?= e($noticeType) ?>" role="status"><?= e($notice) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/admin/inventory/import" id="inventory-import-form"
              data-search-url="<?= BASE_URL ?>/admin/inventory/searchProducts"
              data-variants-url="<?= BASE_URL ?>/admin/inventory/productVariants/{id}">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="mb-4">
                <label for="supplier-note" class="form-label">Ghi chú / nhà cung cấp</label>
                <input id="supplier-note" type="text" name="supplier_note" class="form-control" maxlength="255"
                       placeholder="Ví dụ: Nhà cung cấp ABC, hóa đơn 0123">
            </div>

            <div id="inventory-import-lines" class="d-grid gap-3">
                <div class="inventory-import-line" data-import-line>
                    <div class="row g-3 align-items-end">
                        <div class="col-lg-5">
                            <label class="form-label">Tìm sản phẩm</label>
                            <input type="search" class="form-control" data-product-search autocomplete="off"
                                   placeholder="Nhập ít nhất 2 ký tự" value="<?= e($prefillProduct['name'] ?? '') ?>"
                                   aria-autocomplete="list">
                            <input type="hidden" name="product_id[]" data-product-id value="<?= e($prefillProduct['id'] ?? '') ?>">
                            <div class="inventory-product-suggestions" data-product-suggestions role="listbox"></div>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label">Màu sắc</label>
                            <select name="variant_id[]" class="form-select" data-variant-select required
                                    <?= $prefillProduct ? '' : 'disabled' ?>>
                                <option value="">Chọn màu</option>
                                <?php foreach ($prefillVariants as $variant): ?>
                                    <option value="<?= e($variant['id']) ?>">
                                        <?= e($variant['color_name']) ?> (hiện có <?= e($variant['stock_quantity']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-2 col-8">
                            <label class="form-label">Số lượng nhập</label>
                            <input type="number" name="quantity[]" class="form-control" min="1" max="100000" required>
                        </div>
                        <div class="col-lg-1 col-4">
                            <button type="button" class="btn btn-outline-danger w-100" data-remove-line aria-label="Xóa dòng">
                                <i class="bi bi-trash" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="button" class="btn btn-outline-primary" id="add-inventory-line">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm dòng
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg" aria-hidden="true"></i> Lưu phiếu nhập
                </button>
            </div>
        </form>
    </div>
</div>

<template id="inventory-import-line-template">
    <div class="inventory-import-line" data-import-line>
        <div class="row g-3 align-items-end">
            <div class="col-lg-5">
                <label class="form-label">Tìm sản phẩm</label>
                <input type="search" class="form-control" data-product-search autocomplete="off"
                       placeholder="Nhập ít nhất 2 ký tự" aria-autocomplete="list">
                <input type="hidden" name="product_id[]" data-product-id>
                <div class="inventory-product-suggestions" data-product-suggestions role="listbox"></div>
            </div>
            <div class="col-lg-4">
                <label class="form-label">Màu sắc</label>
                <select name="variant_id[]" class="form-select" data-variant-select required disabled>
                    <option value="">Chọn màu</option>
                </select>
            </div>
            <div class="col-lg-2 col-8">
                <label class="form-label">Số lượng nhập</label>
                <input type="number" name="quantity[]" class="form-control" min="1" max="100000" required>
            </div>
            <div class="col-lg-1 col-4">
                <button type="button" class="btn btn-outline-danger w-100" data-remove-line aria-label="Xóa dòng">
                    <i class="bi bi-trash" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
</template>

<script src="<?= BASE_URL ?>/js/admin-inventory-import.js?v=<?= filemtime(PUBLIC_ROOT . '/js/admin-inventory-import.js') ?>"></script>
<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
