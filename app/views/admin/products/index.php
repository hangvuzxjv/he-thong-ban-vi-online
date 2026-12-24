<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><?= $title ?></h4>
    <a href="<?= BASE_URL ?>/admin/product/create" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Thêm ví mới
    </a>
</div>

<?php if (!empty($notice)): ?>
    <div class="alert alert-info"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/admin/product" class="row g-2 align-items-end">
            <div class="col-lg-4 col-md-6">
                <label for="product-search" class="form-label">Tìm theo tên</label>
                <input id="product-search" type="search" name="search" class="form-control" value="<?= e($filters['search']) ?>" placeholder="Tên sản phẩm">
            </div>
            <div class="col-lg-3 col-md-6">
                <label for="product-category" class="form-label">Danh mục</label>
                <select id="product-category" name="category_id" class="form-select">
                    <option value="">Tất cả danh mục</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e($category['id']) ?>" <?= $filters['category_id'] === (string)$category['id'] ? 'selected' : '' ?>>
                            <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="product-status" class="form-label">Trạng thái</label>
                <select id="product-status" name="status" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="1" <?= $filters['status'] === '1' ? 'selected' : '' ?>>Đang bán</option>
                    <option value="0" <?= $filters['status'] === '0' ? 'selected' : '' ?>>Đã ẩn</option>
                </select>
            </div>
            <div class="col-lg-3 col-md-6 d-flex flex-wrap gap-2 align-items-center">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="out-of-stock" name="out_of_stock" value="1" <?= $filters['out_of_stock'] === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="out-of-stock">Hết hàng</label>
                </div>
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="low-stock" name="low_stock" value="1" <?= $filters['low_stock'] === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="low-stock">Sắp hết (≤ 5)</label>
                </div>
                <button type="submit" class="btn btn-primary">Lọc</button>
                <a href="<?= BASE_URL ?>/admin/product" class="btn btn-outline-secondary">Xóa lọc</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Hình ảnh</th>
                    <th>Tên ví</th>
                    <th>Danh mục</th>
                    <th>Giá bán</th>
                    <th>Tồn kho</th>
                    <th>Trạng thái</th>
                    <th width="230">Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Không có sản phẩm phù hợp.</td></tr>
                <?php else: ?>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= $p['id'] ?></td>
                    <td>
                        <img src="<?= BASE_URL ?>/public/uploads/products/<?= htmlspecialchars($p['thumbnail']) ?>" width="60" height="60" class="object-fit-cover rounded border" onerror="this.src='https://placehold.co/60x60?text=Wallet'">
                    </td>
                    <td>
                        <div class="fw-bold"><?= htmlspecialchars($p['name']) ?></div>
                        <small class="text-muted"><?= htmlspecialchars($p['material']) ?> | <?= htmlspecialchars($p['dimensions']) ?></small>
                    </td>
                    <td><?= htmlspecialchars($p['category_name']) ?></td>
                    <td>
                        <?php if ($p['sale_price']): ?>
                            <div class="text-danger fw-bold"><?= number_format($p['sale_price']) ?> đ</div>
                            <small class="text-decoration-line-through text-muted"><?= number_format($p['price']) ?> đ</small>
                        <?php else: ?>
                            <div class="fw-bold"><?= number_format($p['price']) ?> đ</div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?= ($p['total_stock'] ?? 0) > 5 ? 'bg-success' : 'bg-danger' ?>">
                            <?= $p['total_stock'] ?? 0 ?> chiếc
                        </span>
                    </td>
                    <td>
                        <span class="badge <?= (int)$p['status'] === 1 ? 'bg-success' : 'bg-secondary' ?>">
                            <?= (int)$p['status'] === 1 ? 'Hiển thị' : 'Đã ẩn' ?>
                        </span>
                    </td>
                    <td>
                        <a href="<?= BASE_URL ?>/admin/product/variants/<?= $p['id'] ?>" class="btn btn-sm btn-info text-white">Màu sắc</a>
                        <a href="<?= BASE_URL ?>/admin/product/edit/<?= $p['id'] ?>" class="btn btn-sm btn-warning">Sửa</a>
                        <form method="POST" action="<?= BASE_URL ?>/admin/product/delete/<?= $p['id'] ?>" class="d-inline" onsubmit="return confirm('Xóa hoặc ẩn sản phẩm này?')">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Xóa/Ẩn</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <?php require APP_ROOT . '/views/admin/partials/pagination.php'; ?>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>