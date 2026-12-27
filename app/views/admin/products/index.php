<?php
$genderLabels = ['nam' => 'Nam', 'nu' => 'Nữ', 'unisex' => 'Unisex'];
require_once APP_ROOT . '/views/admin/layouts/header.php';
?>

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
            <div class="col-lg-3 col-md-6">
                <label for="product-search" class="form-label">Tìm theo tên</label>
                <input id="product-search" type="search" name="search" class="form-control" value="<?= e($filters['search']) ?>" placeholder="Tên sản phẩm">
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="product-status" class="form-label">Trạng thái</label>
                <select id="product-status" name="status" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="1" <?= $filters['status'] === '1' ? 'selected' : '' ?>>Đang bán</option>
                    <option value="0" <?= $filters['status'] === '0' ? 'selected' : '' ?>>Đã ẩn</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="product-gender-filter" class="form-label">Dành cho</label>
                <select id="product-gender-filter" name="gender" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="nam" <?= $filters['gender'] === 'nam' ? 'selected' : '' ?>>Nam</option>
                    <option value="nu" <?= $filters['gender'] === 'nu' ? 'selected' : '' ?>>Nữ</option>
                    <option value="unisex" <?= $filters['gender'] === 'unisex' ? 'selected' : '' ?>>Unisex</option>
                </select>
            </div>
            <div class="col-lg-5 col-md-12 d-flex flex-wrap gap-2 align-items-center">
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
        <form id="bulk-gender-form" method="POST" action="<?= BASE_URL ?>/admin/product/bulkSetGender"
              class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <span class="fw-semibold me-1">Gán giới tính cho sản phẩm đã chọn:</span>
            <button type="submit" name="gender" value="nam" class="btn btn-sm btn-outline-primary">Gán Nam</button>
            <button type="submit" name="gender" value="nu" class="btn btn-sm btn-outline-primary">Gán Nữ</button>
            <button type="submit" name="gender" value="unisex" class="btn btn-sm btn-outline-secondary">Gán Unisex</button>
        </form>
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th><span class="visually-hidden">Chọn</span></th>
                    <th>ID</th>
                    <th>Hình ảnh</th>
                    <th>Tên ví</th>
                    <th>Dành cho</th>
                    <th>Nổi bật</th>
                    <th>Giá bán</th>
                    <th>Tồn kho</th>
                    <th>Trạng thái</th>
                    <th width="230">Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">Không có sản phẩm phù hợp.</td></tr>
                <?php else: ?>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <input type="checkbox" name="product_ids[]" value="<?= e($p['id']) ?>"
                               form="bulk-gender-form" aria-label="Chọn <?= e($p['name']) ?>">
                    </td>
                    <td><?= $p['id'] ?></td>
                    <td>
                        <img src="<?= e(BASE_URL . '/uploads/products/' . rawurlencode($p['thumbnail'])) ?>" width="60" height="60" class="object-fit-cover rounded border" onerror="this.src='https://placehold.co/60x60?text=Wallet'">
                    </td>
                    <td>
                        <div class="fw-bold"><?= htmlspecialchars($p['name']) ?></div>
                        <small class="text-muted"><?= htmlspecialchars($p['material']) ?> | <?= htmlspecialchars($p['dimensions']) ?></small>
                    </td>
                    <td><?= e($genderLabels[$p['gender']] ?? 'Unisex') ?></td>
                    <td>
                        <form method="POST" action="<?= BASE_URL ?>/admin/product/toggleFeatured/<?= e($p['id']) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <button type="submit" class="btn btn-sm <?= (int)$p['is_featured'] === 1 ? 'btn-warning' : 'btn-outline-secondary' ?>"
                                    aria-label="<?= (int)$p['is_featured'] === 1 ? 'Bỏ nổi bật' : 'Đánh dấu nổi bật' ?>: <?= e($p['name']) ?>">
                                <?= (int)$p['is_featured'] === 1 ? 'Đang bật' : 'Bật' ?>
                            </button>
                        </form>
                    </td>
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