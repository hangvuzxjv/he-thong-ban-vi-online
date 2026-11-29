<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4">
    <div class="row">
        <div class="col-md-3 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">Bộ lọc tìm kiếm</div>
                <div class="card-body">
                    <form method="GET" action="<?= BASE_URL ?>/product">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Từ khóa</label>
                            <input type="text" name="q" class="form-control form-control-sm" value="<?= htmlspecialchars($keyword) ?>" placeholder="Nhập tên ví...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Danh mục ví</label>
                            <select name="cat" class="form-select form-select-sm">
                                <option value="0">-- Tất cả danh mục --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $categoryId == $cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Sắp xếp giá</label>
                            <select name="sort" class="form-select form-select-sm">
                                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá tăng dần</option>
                                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá giảm dần</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-warning btn-sm w-100 fw-bold">Áp dụng lọc</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <h4 class="fw-bold mb-3"><?= $title ?> (<?= count($products) ?> sản phẩm)</h4>
            <?php if (empty($products)): ?>
                <div class="alert alert-warning">Không tìm thấy mẫu ví nào phù hợp với điều kiện lọc.</div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($products as $p): ?>
                    <div class="col-md-4 col-6">
                        <div class="card h-100 border-0 shadow-sm product-card">
                            <a href="<?= BASE_URL ?>/product/detail/<?= $p['id'] ?>">
                                <img src="<?= BASE_URL ?>/public/uploads/products/<?= htmlspecialchars($p['thumbnail']) ?>" class="card-img-top object-fit-cover" style="height: 200px;" onerror="this.src='https://placehold.co/400x300?text=Leather+Wallet'">
                            </a>
                            <div class="card-body d-flex flex-column">
                                <small class="text-muted"><?= htmlspecialchars($p['category_name']) ?></small>
                                <h6 class="fw-bold mt-1">
                                    <a href="<?= BASE_URL ?>/product/detail/<?= $p['id'] ?>" class="text-dark text-decoration-none"><?= htmlspecialchars($p['name']) ?></a>
                                </h6>
                                <small class="text-secondary"><?= htmlspecialchars($p['material']) ?></small>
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
                                <a href="<?= BASE_URL ?>/product/detail/<?= $p['id'] ?>" class="btn btn-dark btn-sm w-100">Xem chi tiết</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>