<?php
$activeFilters = [];
if ($keyword !== '') {
    $activeFilters[] = 'Từ khóa: ' . $keyword;
}
if ($categoryId > 0) {
    foreach ($categories as $category) {
        if ((int)$category['id'] === (int)$categoryId) {
            $activeFilters[] = 'Danh mục: ' . $category['name'];
            break;
        }
    }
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
if ($availability !== 'all') {
    $activeFilters[] = $availability === 'in_stock' ? 'Còn hàng' : 'Hết hàng';
}
require_once APP_ROOT . '/views/client/layouts/header.php';
$listingTitle = $title;
if ($categoryId > 0) {
    foreach ($categories as $titleCategory) {
        if ((int)$titleCategory['id'] === $categoryId) {
            $listingTitle = $titleCategory['name'];
            break;
        }
    }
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
                    <?php if ($categoryId > 0): ?>
                        <a href="<?= BASE_URL ?>/product">Tất cả sản phẩm</a>
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        <span aria-current="page"><?= e($listingTitle) ?></span>
                    <?php else: ?>
                        <span aria-current="page"><?= e($listingTitle) ?></span>
                    <?php endif; ?>
                </nav>
                <h1 class="store-section-title"><?= e($listingTitle) ?></h1>
                <p class="store-results-count"><?= number_format($totalResults) ?> sản phẩm</p>
            </header>

            <div class="store-catalog-controls">
                <button class="btn btn-outline-secondary store-mobile-filter-button d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#productFilterDrawer" aria-controls="productFilterDrawer">
                    <i class="bi bi-sliders me-1" aria-hidden="true"></i>Bộ lọc
                </button>

                <div class="store-filterbar d-none d-lg-flex">
                    <details class="store-filter-dropdown">
                        <summary>Danh mục <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                        <form method="GET" action="<?= BASE_URL ?>/product" class="store-filter-dropdown-panel">
                            <input type="hidden" name="q" value="<?= e($keyword) ?>">
                            <input type="hidden" name="min_price" value="<?= e($minPrice ?? '') ?>">
                            <input type="hidden" name="max_price" value="<?= e($maxPrice ?? '') ?>">
                            <input type="hidden" name="color" value="<?= e($colorCode) ?>">
                            <input type="hidden" name="stock" value="<?= e($availability) ?>">
                            <input type="hidden" name="sort" value="<?= e($sort) ?>">
                            <fieldset>
                                <legend class="visually-hidden">Lọc theo danh mục</legend>
                                <label><input type="radio" name="cat" value="0" <?= $categoryId === 0 ? 'checked' : '' ?>> Tất cả danh mục</label>
                                <?php foreach ($categories as $filterCategory): ?>
                                    <label><input type="radio" name="cat" value="<?= e($filterCategory['id']) ?>" <?= $categoryId === (int)$filterCategory['id'] ? 'checked' : '' ?>> <?= e($filterCategory['name']) ?></label>
                                <?php endforeach; ?>
                            </fieldset>
                            <button type="submit" class="btn btn-primary btn-sm">Áp dụng</button>
                        </form>
                    </details>

                    <details class="store-filter-dropdown">
                        <summary>Giá <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                        <form method="GET" action="<?= BASE_URL ?>/product" class="store-filter-dropdown-panel">
                            <input type="hidden" name="q" value="<?= e($keyword) ?>">
                            <input type="hidden" name="cat" value="<?= e($categoryId) ?>">
                            <input type="hidden" name="color" value="<?= e($colorCode) ?>">
                            <input type="hidden" name="stock" value="<?= e($availability) ?>">
                            <input type="hidden" name="sort" value="<?= e($sort) ?>">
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
                            <input type="hidden" name="cat" value="<?= e($categoryId) ?>">
                            <input type="hidden" name="min_price" value="<?= e($minPrice ?? '') ?>">
                            <input type="hidden" name="max_price" value="<?= e($maxPrice ?? '') ?>">
                            <input type="hidden" name="stock" value="<?= e($availability) ?>">
                            <input type="hidden" name="sort" value="<?= e($sort) ?>">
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
                    <a class="store-clear-all" href="<?= BASE_URL ?>/product">Xóa tất cả</a>
                </div>

                <form method="GET" action="<?= BASE_URL ?>/product" class="store-sort-form">
                    <input type="hidden" name="q" value="<?= e($keyword) ?>">
                    <input type="hidden" name="cat" value="<?= e($categoryId) ?>">
                    <input type="hidden" name="min_price" value="<?= e($minPrice ?? '') ?>">
                    <input type="hidden" name="max_price" value="<?= e($maxPrice ?? '') ?>">
                    <input type="hidden" name="color" value="<?= e($colorCode) ?>">
                    <input type="hidden" name="stock" value="<?= e($availability) ?>">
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
                    <a href="<?= BASE_URL ?>/product" class="btn btn-primary">Xóa lọc</a>
                </div>
            <?php else: ?>
                <div class="row g-3 product-grid">
                    <?php foreach ($products as $productCard): ?>
                        <div class="col-6 col-lg-3">
                            <?php require APP_ROOT . '/views/client/partials/product-card.php'; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <?php
                    $paginationParams = [
                        'q' => $keyword,
                        'cat' => $categoryId,
                        'min_price' => $minPrice,
                        'max_price' => $maxPrice,
                        'color' => $colorCode,
                        'stock' => $availability,
                        'sort' => $sort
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

<div class="store-contact-floats" aria-label="Liên hệ nhanh">
    <a href="#zalo-placeholder" aria-label="Liên hệ qua Zalo (cập nhật liên kết sau)">
        <i class="bi bi-chat-dots-fill" aria-hidden="true"></i><span>Zalo</span>
    </a>
    <a href="#messenger-placeholder" aria-label="Liên hệ qua Messenger (cập nhật liên kết sau)">
        <i class="bi bi-messenger" aria-hidden="true"></i><span>Messenger</span>
    </a>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
