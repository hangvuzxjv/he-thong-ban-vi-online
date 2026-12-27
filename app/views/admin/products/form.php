<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><?= $title ?></h4>
    <a href="<?= BASE_URL ?>/admin/product" class="btn btn-secondary">Quay lại</a>
</div>

<?php if (!empty($notice)): ?>
    <div class="alert alert-<?= e($noticeType ?? 'success') ?>" role="status"><?= e($notice) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <form id="product-edit-form" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label class="form-label">Tên mẫu ví <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($product['name'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label for="product-gender" class="form-label">Dành cho <span class="text-danger">*</span></label>
                        <select id="product-gender" name="gender" class="form-select" required>
                            <option value="nam" <?= ($product['gender'] ?? 'unisex') === 'nam' ? 'selected' : '' ?>>Nam</option>
                            <option value="nu" <?= ($product['gender'] ?? 'unisex') === 'nu' ? 'selected' : '' ?>>Nữ</option>
                            <option value="unisex" <?= ($product['gender'] ?? 'unisex') === 'unisex' ? 'selected' : '' ?>>Unisex</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Chất liệu</label>
                        <input type="text" name="material" class="form-control" value="<?= htmlspecialchars($product['material'] ?? 'Da bò thật 100%') ?>">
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
                    <div class="form-check form-switch mb-3">
                        <input type="checkbox" class="form-check-input" id="is-featured" name="is_featured" value="1"
                               <?= !empty($product['is_featured']) ? 'checked' : '' ?>
                               <?= empty($product['is_featured']) && empty($canFeatureAnotherProduct) ? 'disabled' : '' ?>>
                        <label class="form-check-label" for="is-featured">Sản phẩm nổi bật</label>
                        <?php if (empty($product['is_featured']) && empty($canFeatureAnotherProduct)): ?>
                            <div class="form-text">Đã đạt giới hạn 8 sản phẩm nổi bật.</div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Ảnh đại diện</label>
                        <input type="file" name="thumbnail" class="form-control" accept="image/*">
                        <?php if (!empty($product['thumbnail'])): ?>
                            <img src="<?= e(BASE_URL . '/uploads/products/' . rawurlencode($product['thumbnail'])) ?>" class="img-thumbnail mt-2" width="150">
                            <button type="submit" form="delete-thumbnail-form" class="btn btn-sm btn-outline-danger d-block mt-2">
                                <i class="bi bi-trash" aria-hidden="true"></i> Xóa ảnh đại diện
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ảnh sản phẩm (có thể chọn nhiều)</label>
                        <input type="file" name="product_images[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple>
                    </div>
                    <?php if (!empty($product)): ?>
                        <div class="mb-3">
                            <h6 class="mb-3">Ảnh sản phẩm hiện có</h6>
                            <?php if (empty($productImages)): ?>
                                <p class="small text-muted">Chưa có ảnh sản phẩm.</p>
                            <?php else: ?>
                                <div class="row g-3">
                                    <?php foreach ($productImages as $productImage): ?>
                                        <?php
                                        $primaryFormId = 'set-primary-image-' . (int)$productImage['id'];
                                        $orderFormId = 'update-image-order-' . (int)$productImage['id'];
                                        $deleteFormId = 'delete-image-' . (int)$productImage['id'];
                                        ?>
                                        <div class="col-6 col-md-4">
                                            <div class="border p-2 h-100">
                                                <img src="<?= BASE_URL ?>/uploads/products/<?= e(rawurlencode($productImage['image'])) ?>"
                                                     class="img-thumbnail w-100 mb-2" alt="" loading="lazy" width="400" height="400">
                                                <?php if ((int)$productImage['is_primary'] === 1): ?>
                                                    <span class="badge bg-primary mb-2">Đại diện</span>
                                                <?php else: ?>
                                                    <button type="submit" form="<?= e($primaryFormId) ?>" class="btn btn-sm btn-outline-primary w-100 mb-2">
                                                        Đặt làm ảnh đại diện
                                                    </button>
                                                <?php endif; ?>
                                                <div class="d-flex gap-2 mb-2">
                                                    <input type="number" name="sort_order" min="0" value="<?= e($productImage['sort_order']) ?>"
                                                           form="<?= e($orderFormId) ?>" class="form-control form-control-sm" aria-label="Thứ tự ảnh">
                                                    <button type="submit" form="<?= e($orderFormId) ?>" class="btn btn-sm btn-secondary">Lưu</button>
                                                </div>
                                                <button type="submit" form="<?= e($deleteFormId) ?>" class="btn btn-sm btn-danger w-100">
                                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                                    <?= (int)$productImage['is_primary'] === 1 ? 'Xóa ảnh đại diện' : 'Xóa' ?>
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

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
                            <input type="number" name="stock_quantity" class="form-control form-control-sm" value="10" min="0" max="2147483647" required>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Lưu sản phẩm</button>
        </form>
        <?php if (!empty($product)): ?>
            <form id="delete-thumbnail-form" method="POST" action="<?= BASE_URL ?>/admin/product/deleteThumbnail/<?= e($product['id']) ?>"
                  class="d-none" onsubmit="return confirm('Bạn có chắc muốn xóa ảnh đại diện?')">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            </form>
            <?php foreach ($productImages as $productImage): ?>
                <?php
                $primaryFormId = 'set-primary-image-' . (int)$productImage['id'];
                $orderFormId = 'update-image-order-' . (int)$productImage['id'];
                $deleteFormId = 'delete-image-' . (int)$productImage['id'];
                ?>
                <form id="<?= e($primaryFormId) ?>" method="POST"
                      action="<?= BASE_URL ?>/admin/product/setPrimaryImage/<?= e($productImage['id']) ?>/<?= e($product['id']) ?>" class="d-none">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                </form>
                <form id="<?= e($orderFormId) ?>" method="POST"
                      action="<?= BASE_URL ?>/admin/product/updateImageOrder/<?= e($productImage['id']) ?>/<?= e($product['id']) ?>" class="d-none">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                </form>
                <form id="<?= e($deleteFormId) ?>" method="POST"
                      action="<?= BASE_URL ?>/admin/product/deleteImage/<?= e($productImage['id']) ?>/<?= e($product['id']) ?>"
                      class="d-none" onsubmit="return confirm('Bạn có chắc muốn xóa ảnh này?')">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                </form>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>