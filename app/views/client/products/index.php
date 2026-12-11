<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4">
    <?php if (!empty($notice)): ?>
        <?php $flashMessage = $notice; $flashType = 'info'; require APP_ROOT . '/views/client/partials/flash_toast.php'; ?>
    <?php endif; ?>
    <div class="row">
        <div class="col-md-3 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">Bộ lọc tìm kiếm</div>
                <div class="card-body">
                    <form method="GET" action="<?= BASE_URL ?>/product">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Từ khóa</label>
                            <input type="text" name="q" class="form-control form-control-sm" value="<?= e($keyword) ?>" placeholder="Nhập tên ví...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Danh mục ví</label>
                            <select name="cat" class="form-select form-select-sm">
                                <option value="0">-- Tất cả danh mục --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= e($cat['id']) ?>" <?= $categoryId == $cat['id'] ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Giá từ (VNĐ)</label>
                            <input type="number" name="min_price" class="form-control form-control-sm" min="0" value="<?= e($minPrice ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Đến giá (VNĐ)</label>
                            <input type="number" name="max_price" class="form-control form-control-sm" min="0" value="<?= e($maxPrice ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Tình trạng hàng</label>
                            <select name="stock" class="form-select form-select-sm">
                                <option value="all" <?= $availability === 'all' ? 'selected' : '' ?>>Tất cả</option>
                                <option value="in_stock" <?= $availability === 'in_stock' ? 'selected' : '' ?>>Còn hàng</option>
                                <option value="out_of_stock" <?= $availability === 'out_of_stock' ? 'selected' : '' ?>>Hết hàng</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Sắp xếp</label>
                            <select name="sort" class="form-select form-select-sm">
                                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá tăng dần</option>
                                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá giảm dần</option>
                                <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Tên A-Z</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-warning btn-sm w-100 fw-bold">Áp dụng lọc</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <h4 class="fw-bold mb-3"><?= e($title) ?> (<?= number_format($totalResults) ?> sản phẩm)</h4>
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon mb-3"><i class="bi bi-search"></i></div>
                    <h5 class="fw-bold">Chưa tìm thấy sản phẩm phù hợp</h5>
                    <p class="text-muted mb-3">Hãy thử đổi từ khóa hoặc bộ lọc để xem thêm mẫu ví.</p>
                    <a href="<?= BASE_URL ?>/product" class="btn btn-dark">Xóa bộ lọc</a>
                </div>
            <?php else: ?>
                <div class="row g-3 product-grid">
                    <?php foreach ($products as $p): ?>
                    <div class="col-md-4 col-6">
                        <?php $isFavorite = in_array((int)$p['id'], $wishlistIds, true); ?>
                        <div class="card h-100 border-0 shadow-sm product-card position-relative">
                            <a href="<?= BASE_URL ?>/product/detail/<?= e($p['id']) ?>">
                                <img src="<?= BASE_URL ?>/uploads/products/<?= e($p['thumbnail']) ?>" class="card-img-top product-card-image" alt="<?= e($p['name']) ?>" onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/client/placeholder.svg'">
                            </a>
                            <form method="POST" action="<?= BASE_URL ?>/wishlist/toggle/<?= e($p['id']) ?>" class="position-absolute top-0 end-0 m-2">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? BASE_URL) ?>">
                                <button type="submit" class="btn btn-light rounded-circle shadow-sm" aria-label="<?= $isFavorite ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' ?>">
                                    <i class="bi <?= $isFavorite ? 'bi-heart-fill text-danger' : 'bi-heart' ?>"></i>
                                </button>
                            </form>
                            <div class="card-body d-flex flex-column">
                                <small class="text-muted"><?= e($p['category_name']) ?></small>
                                <h6 class="fw-bold mt-1">
                                    <a href="<?= BASE_URL ?>/product/detail/<?= e($p['id']) ?>" class="text-dark text-decoration-none"><?= e($p['name']) ?></a>
                                </h6>
                                <small class="text-secondary"><?= e($p['material']) ?></small>
                                <div class="mt-auto pt-2">
                                    <?php if ($p['sale_price']): ?>
                                        <span class="text-danger fw-bold"><?= number_format($p['sale_price']) ?> đ</span>
                                        <small class="text-decoration-line-through text-muted ms-1"><?= number_format($p['price']) ?> đ</small>
                                    <?php else: ?>
                                        <span class="fw-bold"><?= number_format($p['price']) ?> đ</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-footer bg-white border-0 pt-0">
                                <a href="<?= BASE_URL ?>/product/detail/<?= e($p['id']) ?>" class="btn btn-dark btn-sm w-100">Xem chi tiết</a>
                            </div>
                        </div>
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
                                <a class="page-link" href="<?= BASE_URL ?>/product?<?= e(http_build_query($paginationParams + ['page' => max(1, $currentPage - 1)])) ?>">Trước</a>
                            </li>
                            <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                                <li class="page-item <?= $pageNumber === $currentPage ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= BASE_URL ?>/product?<?= e(http_build_query($paginationParams + ['page' => $pageNumber])) ?>"><?= e($pageNumber) ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= BASE_URL ?>/product?<?= e(http_build_query($paginationParams + ['page' => min($totalPages, $currentPage + 1)])) ?>">Sau</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>