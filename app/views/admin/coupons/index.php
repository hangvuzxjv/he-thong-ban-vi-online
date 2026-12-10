<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<h4 class="mb-4"><?= $title ?></h4>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">Tạo mã giảm giá mới</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label class="form-label">Mã Voucher (VD: SALE50K)</label>
                        <input type="text" name="code" class="form-control text-uppercase" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Loại giảm giá</label>
                        <select name="discount_type" class="form-select">
                            <option value="fixed">Giảm tiền trực tiếp (VNĐ)</option>
                            <option value="percent">Giảm theo phần trăm (%)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Giá trị giảm</label>
                        <input type="number" name="discount_value" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Đơn hàng tối thiểu (VNĐ)</label>
                        <input type="number" name="min_order" class="form-control" value="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ngày hết hạn</label>
                        <input type="date" name="expiry_date" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Tạo mã giảm giá</button>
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
                            <th>Mã Code</th>
                            <th>Mức giảm</th>
                            <th>Đơn tối thiểu</th>
                            <th>Hết hạn</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($coupons as $c): ?>
                        <tr>
                            <td><span class="badge bg-success fs-6"><?= htmlspecialchars($c['code']) ?></span></td>
                            <td class="fw-bold text-danger">
                                <?= $c['discount_type'] === 'percent' ? $c['discount_value'] . '%' : number_format($c['discount_value']) . ' đ' ?>
                            </td>
                            <td><?= number_format($c['min_order']) ?> đ</td>
                            <td><?= date('d/m/Y', strtotime($c['expiry_date'])) ?></td>
                            <td>
                                <form method="POST" action="<?= BASE_URL ?>/admin/coupon/delete/<?= $c['id'] ?>" class="d-inline" onsubmit="return confirm('Xóa mã giảm giá này?')">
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