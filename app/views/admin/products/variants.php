<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><?= $title ?></h4>
    <a href="<?= BASE_URL ?>/admin/product" class="btn btn-secondary">Quay lại danh sách ví</a>
</div>

<?php if (!empty($notice)): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">Thêm màu sắc mới</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label class="form-label">Tên màu (VD: Nâu Bò, Xanh Navy)</label>
                        <input type="text" name="color_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Chọn mã màu hiển thị</label>
                        <input type="color" name="color_code" class="form-control form-control-color" value="#5c3a21">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Số lượng tồn kho</label>
                        <input type="number" name="stock_quantity" class="form-control" value="10" min="0" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Thêm biến thể</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Màu sắc</th>
                            <th>Mã màu</th>
                            <th>Tồn kho</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($variants as $v): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($v['color_name']) ?></td>
                            <td>
                                <span class="d-inline-block rounded-circle border" style="width: 24px; height: 24px; background: <?= htmlspecialchars($v['color_code']) ?>;"></span>
                                <code class="ms-1"><?= htmlspecialchars($v['color_code']) ?></code>
                            </td>
                            <td><?= $v['stock_quantity'] ?> chiếc</td>
                            <td>
                                <form method="POST" action="<?= BASE_URL ?>/admin/product/restockVariant/<?= $v['id'] ?>/<?= $product['id'] ?>" class="d-flex align-items-center gap-2 mb-2">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="number" name="quantity" class="form-control form-control-sm" min="1" max="100000" value="1" aria-label="Số lượng nhập thêm cho <?= htmlspecialchars($v['color_name']) ?>" required>
                                    <button type="submit" class="btn btn-sm btn-success text-nowrap">Nhập thêm</button>
                                </form>
                                <form method="POST" action="<?= BASE_URL ?>/admin/product/deleteVariant/<?= $v['id'] ?>/<?= $product['id'] ?>" class="d-inline" onsubmit="return confirm('Xóa màu này?')">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>