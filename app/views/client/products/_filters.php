<form method="GET" action="<?= BASE_URL ?>/product" class="store-filter-form">
    <input type="hidden" name="q" value="<?= e($keyword) ?>">
    <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <?php if (!empty($featuredOnly)): ?>
        <input type="hidden" name="featured" value="1">
    <?php endif; ?>
    <div class="filter-field">
        <label class="filter-color-option">
            <input type="checkbox" name="flash_sale" value="1" <?= !empty($flashSaleOnly) ? 'checked' : '' ?>>
            <span>Đang flash sale</span>
        </label>
    </div>
    <div class="filter-field">
        <label class="filter-field-label" for="<?= e($filterIdPrefix) ?>-gender">DÀNH CHO</label>
        <select id="<?= e($filterIdPrefix) ?>-gender" name="gender" class="form-select form-select-sm">
            <option value="" <?= $gender === '' ? 'selected' : '' ?>>Tất cả</option>
            <option value="nam" <?= $gender === 'nam' ? 'selected' : '' ?>>Ví nam</option>
            <option value="nu" <?= $gender === 'nu' ? 'selected' : '' ?>>Ví nữ</option>
        </select>
    </div>
    <div class="filter-field">
        <span class="filter-field-label">GIÁ SẢN PHẨM (VNĐ)</span>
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
            <legend class="filter-field-label">MÀU SẮC</legend>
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

    <div class="d-grid gap-2 mt-4">
        <button type="submit" class="btn btn-primary btn-sm">Áp dụng bộ lọc</button>
        <?php if (!empty($hasActiveFilters)): ?>
            <a href="<?= BASE_URL ?>/product" class="store-clear-all">
                <i class="bi bi-x-lg" aria-hidden="true"></i> Xóa tất cả
            </a>
        <?php endif; ?>
    </div>
</form>
