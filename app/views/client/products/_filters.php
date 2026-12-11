<form method="GET" action="<?= BASE_URL ?>/product">
    <div class="filter-field">
        <label for="<?= e($filterIdPrefix) ?>-keyword">Từ khóa</label>
        <input id="<?= e($filterIdPrefix) ?>-keyword" type="text" name="q" class="form-control form-control-sm" value="<?= e($keyword) ?>" placeholder="Nhập tên ví...">
    </div>
    <div class="filter-field">
        <label for="<?= e($filterIdPrefix) ?>-category">Danh mục ví</label>
        <select id="<?= e($filterIdPrefix) ?>-category" name="cat" class="form-select form-select-sm">
            <option value="0">Tất cả danh mục</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat['id']) ?>" <?= $categoryId == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-field">
        <span class="filter-field-label">Khoảng giá (VNĐ)</span>
        <div class="row g-2">
            <div class="col-6">
                <label class="visually-hidden" for="<?= e($filterIdPrefix) ?>-min-price">Giá từ</label>
                <input id="<?= e($filterIdPrefix) ?>-min-price" type="number" name="min_price" class="form-control form-control-sm" min="0" value="<?= e($minPrice ?? '') ?>" placeholder="Từ">
            </div>
            <div class="col-6">
                <label class="visually-hidden" for="<?= e($filterIdPrefix) ?>-max-price">Đến giá</label>
                <input id="<?= e($filterIdPrefix) ?>-max-price" type="number" name="max_price" class="form-control form-control-sm" min="0" value="<?= e($maxPrice ?? '') ?>" placeholder="Đến">
            </div>
        </div>
    </div>
    <div class="filter-field">
        <label for="<?= e($filterIdPrefix) ?>-stock">Tình trạng hàng</label>
        <select id="<?= e($filterIdPrefix) ?>-stock" name="stock" class="form-select form-select-sm">
            <option value="all" <?= $availability === 'all' ? 'selected' : '' ?>>Tất cả</option>
            <option value="in_stock" <?= $availability === 'in_stock' ? 'selected' : '' ?>>Còn hàng</option>
            <option value="out_of_stock" <?= $availability === 'out_of_stock' ? 'selected' : '' ?>>Hết hàng</option>
        </select>
    </div>
    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Áp dụng lọc</button>
        <a href="<?= BASE_URL ?>/product" class="btn btn-outline-secondary btn-sm">Xóa lọc</a>
    </div>
</form>
