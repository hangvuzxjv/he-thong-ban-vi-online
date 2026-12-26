<form method="GET" action="<?= BASE_URL ?>/product" class="store-filter-form">
    <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <div class="filter-field">
        <label for="<?= e($filterIdPrefix) ?>-keyword">Tìm sản phẩm</label>
        <input id="<?= e($filterIdPrefix) ?>-keyword" type="search" name="q" class="form-control form-control-sm" value="<?= e($keyword) ?>" placeholder="Tên sản phẩm...">
    </div>

    <fieldset class="filter-field">
        <legend class="filter-field-label">Danh mục</legend>
        <div class="filter-category-list">
            <label class="filter-category-option">
                <input type="radio" name="cat" value="0" <?= $categoryId === 0 ? 'checked' : '' ?>>
                <span>Tất cả danh mục</span>
            </label>
            <?php foreach ($categories as $cat): ?>
                <label class="filter-category-option">
                    <input type="radio" name="cat" value="<?= e($cat['id']) ?>" <?= $categoryId === (int)$cat['id'] ? 'checked' : '' ?>>
                    <span><?= e($cat['name']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>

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

    <?php if (!empty($colors)): ?>
        <fieldset class="filter-field">
            <legend class="filter-field-label">Màu sắc</legend>
            <div class="filter-color-list">
                <label class="filter-color-option">
                    <input type="radio" name="color" value="" <?= $colorCode === '' ? 'checked' : '' ?>>
                    <span class="filter-color-swatch filter-color-all" aria-hidden="true"><i class="bi bi-x" aria-hidden="true"></i></span>
                    <span>Tất cả màu</span>
                </label>
                <?php foreach ($colors as $color): ?>
                    <?php if (preg_match('/^#[0-9a-fA-F]{6}$/', (string)$color['color_code'])): ?>
                        <label class="filter-color-option">
                            <input type="radio" name="color" value="<?= e(strtoupper($color['color_code'])) ?>" <?= $colorCode === strtoupper($color['color_code']) ? 'checked' : '' ?>>
                            <span class="filter-color-swatch" style="background-color: <?= e($color['color_code']) ?>" aria-hidden="true"></span>
                            <span><?= e($color['color_name']) ?></span>
                        </label>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </fieldset>
    <?php endif; ?>

    <div class="filter-field">
        <label for="<?= e($filterIdPrefix) ?>-stock">Tình trạng hàng</label>
        <select id="<?= e($filterIdPrefix) ?>-stock" name="stock" class="form-select form-select-sm">
            <option value="all" <?= $availability === 'all' ? 'selected' : '' ?>>Tất cả</option>
            <option value="in_stock" <?= $availability === 'in_stock' ? 'selected' : '' ?>>Còn hàng</option>
            <option value="out_of_stock" <?= $availability === 'out_of_stock' ? 'selected' : '' ?>>Hết hàng</option>
        </select>
    </div>
    <div class="d-grid gap-2 mt-4">
        <button type="submit" class="btn btn-primary btn-sm">Áp dụng bộ lọc</button>
        <a href="<?= BASE_URL ?>/product" class="btn btn-outline-secondary btn-sm">Xóa tất cả</a>
    </div>
</form>
