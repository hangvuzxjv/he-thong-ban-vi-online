<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><?= $title ?></h4>
    <a href="<?= BASE_URL ?>/admin/product" class="btn btn-secondary">Quay lại</a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label class="form-label">Tên mẫu ví <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($product['name'] ?? '') ?>">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Danh mục <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (isset($product) && $product['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Chất liệu</label>
                            <input type="text" name="material" class="form-control" value="<?= htmlspecialchars($product['material'] ?? 'Da bò thật 100%') ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Giá gốc (VNĐ) <span class="text-danger">*</span></label>
                            <input type="number" name="price" class="form-control" required value="<?= $product['price'] ?? '' ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Giá khuyến mãi (VNĐ)</label>
                            <input type="number" name="sale_price" class="form-control" value="<?= $product['sale_price'] ?? '' ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Kích thước</label>
                            <input type="text" name="dimensions" class="form-control" value="<?= htmlspecialchars($product['dimensions'] ?? '11.5 x 9.5 cm') ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mô tả chi tiết</label>
                        <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Ảnh đại diện</label>
                        <input type="file" name="thumbnail" class="form-control" accept="image/*">
                        <?php if (!empty($product['thumbnail'])): ?>
                            <img src="<?= BASE_URL ?>/public/uploads/products/<?= htmlspecialchars($product['thumbnail']) ?>" class="img-thumbnail mt-2" width="150">
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ảnh sản phẩm (có thể chọn nhiều)</label>
                        <input type="file" name="product_images[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple>
                    </div>

                    <?php if (!$product): ?>
                    <div class="border rounded p-3 bg-light">
                        <h6>Màu sắc mặc định ban đầu</h6>
                        <div class="mb-2">
                            <label class="form-label small">Tên màu</label>
                            <input type="text" name="color_name" class="form-control form-control-sm" value="Đen Tuyền" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Mã màu</label>
                            <input type="color" name="color_code" class="form-control form-control-color" value="#000000">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Số lượng nhập kho</label>
                            <input type="number" name="stock_quantity" class="form-control form-control-sm" value="10" required>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Lưu sản phẩm</button>
        </form>
        <?php if (!empty($product) && !empty($productImages)): ?>
            <hr>
            <h6 class="mb-3">Ảnh hiện có</h6>
            <div class="row g-3">
                <?php foreach ($productImages as $productImage): ?>
                    <div class="col-md-3">
                        <div class="border p-2">
                            <img src="<?= BASE_URL ?>/uploads/products/<?= e(rawurlencode($productImage['image'])) ?>" class="img-thumbnail w-100 mb-2" alt="">
                            <?php if ((int)$productImage['is_primary'] === 1): ?>
                                <span class="badge bg-primary mb-2">Ảnh chính</span>
                            <?php endif; ?>
                            <form method="POST" action="<?= BASE_URL ?>/admin/product/setPrimaryImage/<?= e($productImage['id']) ?>/<?= e($product['id']) ?>" class="mb-2">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-primary w-100">Chọn ảnh chính</button>
                            </form>
                            <form method="POST" action="<?= BASE_URL ?>/admin/product/updateImageOrder/<?= e($productImage['id']) ?>/<?= e($product['id']) ?>" class="d-flex gap-2 mb-2">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="number" name="sort_order" min="0" value="<?= e($productImage['sort_order']) ?>" class="form-control form-control-sm" aria-label="Thứ tự ảnh">
                                <button type="submit" class="btn btn-sm btn-secondary">Lưu</button>
                            </form>
                            <form method="POST" action="<?= BASE_URL ?>/admin/product/deleteImage/<?= e($productImage['id']) ?>/<?= e($product['id']) ?>" onsubmit="return confirm('Xóa ảnh này?')">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <button type="submit" class="btn btn-sm btn-danger w-100">Xóa</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>