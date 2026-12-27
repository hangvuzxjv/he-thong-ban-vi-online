<?php
$activeFilters = [];
if ($keyword !== '') {
    $activeFilters[] = 'Từ khóa: ' . $keyword;
}
if ($minPrice !== null) {
    $activeFilters[] = 'Từ ' . number_format($minPrice) . ' đ';
}
if ($maxPrice !== null) {
    $activeFilters[] = 'Đến ' . number_format($maxPrice) . ' đ';
}
if (!empty($colorCode)) {
    foreach ($colors as $color) {
        if (strtoupper($color['color_code']) === $colorCode) {
            $activeFilters[] = 'Màu: ' . $color['color_name'];
            break;
        }
    }
}
if (!empty($featuredOnly)) {
    $activeFilters[] = 'Sản phẩm nổi bật';
}
if (!empty($flashSaleOnly)) {
    $activeFilters[] = 'Đang flash sale';
}
$genderLabels = ['nam' => 'Ví nam', 'nu' => 'Ví nữ'];
if (!empty($gender)) {
    $activeFilters[] = 'Dành cho: ' . $genderLabels[$gender];
}
$hasActiveFilters = $keyword !== ''
    || $minPrice !== null
    || $maxPrice !== null
    || $colorCode !== ''
    || !empty($featuredOnly)
    || !empty($flashSaleOnly)
    || !empty($gender);
require_once APP_ROOT . '/views/client/layouts/header.php';
$clearSearchParams = array_filter([
    'min_price' => $minPrice,
    'max_price' => $maxPrice,
    'color' => $colorCode,
    'sort' => $sort !== 'newest' ? $sort : null,
    'featured' => !empty($featuredOnly) ? '1' : null,
    'flash_sale' => !empty($flashSaleOnly) ? '1' : null,
    'gender' => $gender
], static function ($value) {
    return $value !== null && $value !== '';
});
$clearSearchUrl = BASE_URL . '/product';
if ($clearSearchParams) {
    $clearSearchUrl .= '?' . http_build_query($clearSearchParams);
}
?>

<div class="container store-products-page">
    <div class="row">
        <div class="offcanvas offcanvas-start store-filter-drawer" tabindex="-1" id="productFilterDrawer" aria-labelledby="productFilterDrawerTitle">
            <div class="offcanvas-header">
                <h2 class="offcanvas-title" id="productFilterDrawerTitle"><i class="bi bi-sliders me-2" aria-hidden="true"></i>Bộ lọc sản phẩm</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng"></button>
            </div>
            <div class="offcanvas-body">
                <?php $filterIdPrefix = 'mobile-filter'; ?>
                <?php require APP_ROOT . '/views/client/products/_filters.php'; ?>
            </div>
        </div>

        <main class="col-12">
            <header class="store-listing-heading">
                <nav class="store-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= BASE_URL ?>">Trang chủ</a>
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    <span aria-current="page"><?= e($genderLabel ?: ($flashSaleOnly ? 'Đang flash sale' : ($featuredOnly ? 'Sản phẩm nổi bật' : 'Sản phẩm'))) ?></span>
                </nav>
                <h1 class="store-section-title"><?= e($title ?? 'Tất cả sản phẩm') ?></h1>
                <?php if ($keyword !== ''): ?>
                    <p class="store-results-count">
                        Kết quả cho '<?= e($keyword) ?>' (<?= number_format($totalResults) ?> sản phẩm)
                        <a class="store-clear-search" href="<?= e($clearSearchUrl) ?>">Xóa tìm kiếm</a>
                    </p>
                <?php else: ?>
                    <p class="store-results-count"><?= number_format($totalResults) ?> sản phẩm</p>
                <?php endif; ?>
            </header>

            <form method="GET" action="<?= BASE_URL ?>/product" class="store-listing-search product-search-form"
                  role="search" data-product-search data-base-url="<?= e(BASE_URL) ?>" data-suggestions-url="<?= e(BASE_URL . '/product/suggestions') ?>">
                <label class="visually-hidden" for="listing-product-search">Tìm kiếm sản phẩm</label>
                <input id="listing-product-search" class="form-control" type="search" name="q"
                       value="<?= e($keyword) ?>" placeholder="Tìm kiếm sản phẩm..." autocomplete="off"
                       aria-controls="listing-search-suggestions">
                <input type="hidden" name="min_price" value="<?= e($minPrice ?? '') ?>">
                <input type="hidden" name="max_price" value="<?= e($maxPrice ?? '') ?>">
                <input type="hidden" name="color" value="<?= e($colorCode) ?>">
                <input type="hidden" name="sort" value="<?= e($sort) ?>">
                <input type="hidden" name="gender" value="<?= e($gender) ?>">
                <?php if (!empty($featuredOnly)): ?>
                    <input type="hidden" name="featured" value="1">
                <?php endif; ?>
                <?php if (!empty($flashSaleOnly)): ?>
                    <input type="hidden" name="flash_sale" value="1">
                <?php endif; ?>
                <button class="btn search-button" type="submit" aria-label="Tìm kiếm"><i class="bi bi-search" aria-hidden="true"></i></button>
                <div id="listing-search-suggestions" class="search-suggestions" data-search-suggestions role="listbox" hidden></div>
            </form>

            <div class="store-catalog-controls">
                <button class="btn btn-outline-secondary store-mobile-filter-button d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#productFilterDrawer" aria-controls="productFilterDrawer">
                    <i class="bi bi-sliders me-1" aria-hidden="true"></i>Bộ lọc
                </button>

                <div class="store-filterbar d-none d-lg-flex">
                    <details class="store-filter-dropdown">
                        <summary>DÀNH CHO <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                        <form method="GET" action="<?= BASE_URL ?>/product" class="store-filter-dropdown-panel">
                            <input type="hidden" name="q" value="<?= e($keyword) ?>">
                            <input type="hidden" name="min_price" value="<?= e($minPrice ?? '') ?>">
                            <input type="hidden" name="max_price" value="<?= e($maxPrice ?? '') ?>">
                            <input type="hidden" name="color" value="<?= e($colorCode) ?>">
                            <input type="hidden" name="sort" value="<?= e($sort) ?>">
                            <?php if (!empty($featuredOnly)): ?><input type="hidden" name="featured" value="1"><?php endif; ?>
                            <?php if (!empty($flashSaleOnly)): ?><input type="hidden" name="flash_sale" value="1"><?php endif; ?>
                            <fieldset>
                                <legend class="visually-hidden">Lọc theo đối tượng</legend>
                                <?php foreach (['' => 'Tất cả', 'nam' => 'Ví nam', 'nu' => 'Ví nữ'] as $genderValue => $genderOption): ?>
                                    <label>
                                        <input type="radio" name="gender" value="<?= e($genderValue) ?>" <?= $gender === $genderValue ? 'checked' : '' ?>>
                                        <?= e($genderOption) ?>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                            <button type="submit" class="btn btn-primary btn-sm">Áp dụng</button>
                        </form>
                    </details>
                    <details class="store-filter-dropdown">
                        <summary>Giá sản phẩm <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                        <form method="GET" action="<?= BASE_URL ?>/product" class="store-filter-dropdown-panel">
                            <input type="hidden" name="q" value="<?= e($keyword) ?>">
                            <input type="hidden" name="gender" value="<?= e($gender) ?>">
                            <input type="hidden" name="color" value="<?= e($colorCode) ?>">
                            <input type="hidden" name="sort" value="<?= e($sort) ?>">
                            <?php if (!empty($featuredOnly)): ?><input type="hidden" name="featured" value="1"><?php endif; ?>
                            <?php if (!empty($flashSaleOnly)): ?><input type="hidden" name="flash_sale" value="1"><?php endif; ?>
                            <label for="desktop-min-price">Giá từ</label>
                            <input id="desktop-min-price" type="number" name="min_price" min="0" class="form-control form-control-sm" value="<?= e($minPrice ?? '') ?>" placeholder="Từ">
                            <label for="desktop-max-price">Đến giá</label>
                            <input id="desktop-max-price" type="number" name="max_price" min="0" class="form-control form-control-sm" value="<?= e($maxPrice ?? '') ?>" placeholder="Đến">
                            <button type="submit" class="btn btn-primary btn-sm">Áp dụng</button>
                        </form>
                    </details>

                    <details class="store-filter-dropdown">
                        <summary>Màu sắc <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                        <form method="GET" action="<?= BASE_URL ?>/product" class="store-filter-dropdown-panel store-filter-color-panel">
                            <input type="hidden" name="q" value="<?= e($keyword) ?>">
                            <input type="hidden" name="min_price" value="<?= e($minPrice ?? '') ?>">
                            <input type="hidden" name="max_price" value="<?= e($maxPrice ?? '') ?>">
                            <input type="hidden" name="gender" value="<?= e($gender) ?>">
                            <input type="hidden" name="sort" value="<?= e($sort) ?>">
                            <?php if (!empty($featuredOnly)): ?><input type="hidden" name="featured" value="1"><?php endif; ?>
                            <?php if (!empty($flashSaleOnly)): ?><input type="hidden" name="flash_sale" value="1"><?php endif; ?>
                            <fieldset>
                                <legend class="visually-hidden">Lọc theo màu sắc</legend>
                                <label><input type="radio" name="color" value="" <?= $colorCode === '' ? 'checked' : '' ?>> Tất cả màu</label>
                                <?php foreach ($colors as $filterColor): ?>
                                    <?php if (preg_match('/^#[0-9a-fA-F]{6}$/', (string)$filterColor['color_code'])): ?>
                                        <label><input type="radio" name="color" value="<?= e(strtoupper($filterColor['color_code'])) ?>" <?= $colorCode === strtoupper($filterColor['color_code']) ? 'checked' : '' ?>> <span class="filter-color-swatch" style="background-color: <?= e($filterColor['color_code']) ?>" aria-hidden="true"></span> <?= e($filterColor['color_name']) ?></label>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </fieldset>
                            <button type="submit" class="btn btn-primary btn-sm">Áp dụng</button>
                        </form>
                    </details>
                    <?php if ($hasActiveFilters): ?>
                        <a class="store-clear-all" href="<?= BASE_URL ?>/product">
                            <i class="bi bi-x-lg" aria-hidden="true"></i> Xóa tất cả
                        </a>
                    <?php endif; ?>
                    <form method="GET" action="<?= BASE_URL ?>/product" class="d-flex align-items-center gap-2">
                        <input type="hidden" name="q" value="<?= e($keyword) ?>">
                        <input type="hidden" name="min_price" value="<?= e($minPrice ?? '') ?>">
                        <input type="hidden" name="max_price" value="<?= e($maxPrice ?? '') ?>">
                        <input type="hidden" name="color" value="<?= e($colorCode) ?>">
                        <input type="hidden" name="sort" value="<?= e($sort) ?>">
                        <input type="hidden" name="gender" value="<?= e($gender) ?>">
                        <?php if (!empty($featuredOnly)): ?><input type="hidden" name="featured" value="1"><?php endif; ?>
                        <label class="small text-nowrap">
                            <input type="checkbox" name="flash_sale" value="1" <?= !empty($flashSaleOnly) ? 'checked' : '' ?> onchange="this.form.submit()">
                            Đang flash sale
                        </label>
                    </form>
                </div>

                <form method="GET" action="<?= BASE_URL ?>/product" class="store-sort-form">
                    <input type="hidden" name="q" value="<?= e($keyword) ?>">
                    <input type="hidden" name="min_price" value="<?= e($minPrice ?? '') ?>">
                    <input type="hidden" name="max_price" value="<?= e($maxPrice ?? '') ?>">
                    <input type="hidden" name="color" value="<?= e($colorCode) ?>">
                    <input type="hidden" name="gender" value="<?= e($gender) ?>">
                    <?php if (!empty($featuredOnly)): ?>
                        <input type="hidden" name="featured" value="1">
                    <?php endif; ?>
                    <?php if (!empty($flashSaleOnly)): ?>
                        <input type="hidden" name="flash_sale" value="1">
                    <?php endif; ?>
                    <label for="product-sort">Sắp xếp</label>
                    <select id="product-sort" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá tăng dần</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá giảm dần</option>
                        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Tên A-Z</option>
                        <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Tên Z-A</option>
                    </select>
                </form>
            </div>

            <?php if (!empty($activeFilters)): ?>
                <div class="store-filter-chips" aria-label="Bộ lọc đang áp dụng">
                    <?php foreach ($activeFilters as $activeFilter): ?>
                        <span class="store-filter-chip"><i class="bi bi-check2" aria-hidden="true"></i><?= e($activeFilter) ?></span>
                    <?php endforeach; ?>
                    <a href="<?= BASE_URL ?>/product" class="store-filter-chip store-filter-chip-clear"><i class="bi bi-x-lg" aria-hidden="true"></i>Xóa lọc</a>
                </div>
            <?php endif; ?>

            <?php if (empty($products)): ?>
                <div class="empty-state store-empty-state">
                    <div class="empty-state-icon mb-3"><i class="bi bi-search" aria-hidden="true"></i></div>
                    <h2 class="h5 fw-bold">Chưa tìm thấy sản phẩm phù hợp</h2>
                    <p class="text-muted mb-3">Hãy thử đổi từ khóa hoặc bộ lọc để xem thêm mẫu ví.</p>
                    <a href="<?= BASE_URL ?>/product" class="btn btn-primary">Xem tất cả sản phẩm</a>
                </div>
            <?php else: ?>
                <div class="row g-3 product-grid">
                    <?php foreach ($products as $productCard): ?>
                        <div class="col-6 col-md-4 col-lg-3">
                            <?php require APP_ROOT . '/views/client/partials/product-card.php'; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <?php
                    $paginationParams = [
                        'q' => $keyword,
                        'min_price' => $minPrice,
                        'max_price' => $maxPrice,
                        'color' => $colorCode,
                        'sort' => $sort,
                        'gender' => $gender,
                        'featured' => !empty($featuredOnly) ? '1' : null,
                        'flash_sale' => !empty($flashSaleOnly) ? '1' : null
                    ];
                    ?>
                    <nav class="mt-4" aria-label="Phân trang sản phẩm">
                        <ul class="pagination store-pagination justify-content-center">
                            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= BASE_URL ?>/product?<?= e(http_build_query($paginationParams + ['page' => max(1, $currentPage - 1)])) ?>" aria-label="Trang trước">Trước</a>
                            </li>
                            <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                                <li class="page-item <?= $pageNumber === $currentPage ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= BASE_URL ?>/product?<?= e(http_build_query($paginationParams + ['page' => $pageNumber])) ?>" <?= $pageNumber === $currentPage ? 'aria-current="page"' : '' ?>><?= e($pageNumber) ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= BASE_URL ?>/product?<?= e(http_build_query($paginationParams + ['page' => min($totalPages, $currentPage + 1)])) ?>" aria-label="Trang sau">Sau</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
