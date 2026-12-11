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
if ($availability !== 'all') {
    $activeFilters[] = $availability === 'in_stock' ? 'Còn hàng' : 'Hết hàng';
}
require_once APP_ROOT . '/views/client/layouts/header.php';
?>

<div class="container py-4 py-lg-5">
    <div class="row g-4">
        <aside class="col-lg-3 d-none d-lg-block">
            <div class="card filter-card">
                <div class="card-header py-3 fw-bold"><i class="bi bi-sliders me-2"></i>Bộ lọc sản phẩm</div>
                <div class="card-body">
                    <?php $filterIdPrefix = 'desktop-filter'; ?>
                    <?php require APP_ROOT . '/views/client/products/_filters.php'; ?>
                </div>
            </div>
        </aside>

        <div class="offcanvas offcanvas-start" tabindex="-1" id="productFilters" aria-labelledby="productFiltersTitle">
            <div class="offcanvas-header">
                <h2 class="offcanvas-title h5 fw-bold" id="productFiltersTitle"><i class="bi bi-sliders me-2"></i>Bộ lọc sản phẩm</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng"></button>
            </div>
            <div class="offcanvas-body">
                <?php $filterIdPrefix = 'mobile-filter'; ?>
                <?php require APP_ROOT . '/views/client/products/_filters.php'; ?>
            </div>
        </div>

        <main class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
                <div>
                    <p class="section-eyebrow mb-1">Tìm món đồ phù hợp</p>
                    <h1 class="section-title h2"><?= e($title) ?></h1>
                    <p class="text-muted small mb-0"><?= number_format($totalResults) ?> sản phẩm</p>
                </div>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <button class="btn btn-outline-dark d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#productFilters" aria-controls="productFilters">
                        <i class="bi bi-sliders me-1"></i>Bộ lọc
                    </button>
                    <form method="GET" action="<?= BASE_URL ?>/product" class="d-flex align-items-center gap-2">
                        <input type="hidden" name="q" value="<?= e($keyword) ?>">
                        <input type="hidden" name="cat" value="<?= e($categoryId) ?>">
                        <input type="hidden" name="min_price" value="<?= e($minPrice ?? '') ?>">
                        <input type="hidden" name="max_price" value="<?= e($maxPrice ?? '') ?>">
                        <input type="hidden" name="stock" value="<?= e($availability) ?>">
                        <label for="product-sort" class="small text-muted d-none d-sm-inline">Sắp xếp</label>
                        <select id="product-sort" name="sort" class="form-select form-select-sm" aria-label="Sắp xếp sản phẩm" onchange="this.form.submit()">
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá tăng dần</option>
                            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá giảm dần</option>
                            <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Tên A-Z</option>
                        </select>
                    </form>
                </div>
            </div>

            <?php if (!empty($activeFilters)): ?>
                <div class="filter-chips mb-4" aria-label="Bộ lọc đang áp dụng">
                    <?php foreach ($activeFilters as $activeFilter): ?>
                        <span class="filter-chip"><i class="bi bi-check2"></i><?= e($activeFilter) ?></span>
                    <?php endforeach; ?>
                    <a href="<?= BASE_URL ?>/product" class="filter-chip text-decoration-none"><i class="bi bi-x-lg"></i>Xóa lọc</a>
                </div>
            <?php endif; ?>

            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon mb-3"><i class="bi bi-search"></i></div>
                    <h2 class="h5 fw-bold">Chưa tìm thấy sản phẩm phù hợp</h2>
                    <p class="text-muted mb-3">Hãy thử đổi từ khóa hoặc bộ lọc để xem thêm mẫu ví.</p>
                    <a href="<?= BASE_URL ?>/product" class="btn btn-dark">Xóa lọc</a>
                </div>
            <?php else: ?>
                <div class="row g-3 product-grid">
                    <?php foreach ($products as $productCard): ?>
                        <div class="col-md-4 col-6">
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
                        'stock' => $availability,
                        'sort' => $sort
                    ];
                    ?>
                    <nav class="mt-4" aria-label="Phân trang sản phẩm">
                        <ul class="pagination justify-content-center">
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
