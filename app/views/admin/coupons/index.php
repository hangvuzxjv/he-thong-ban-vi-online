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
                <form method="GET" action="<?= BASE_URL ?>/admin/coupon" class="row g-2 align-items-end mb-3">
                    <div class="col-md-5">
                        <label for="coupon-search" class="form-label">Tìm theo mã</label>
                        <input id="coupon-search" type="search" name="search" class="form-control" value="<?= e($filters['search']) ?>" placeholder="Mã giảm giá">
                    </div>
                    <div class="col-md-4">
                        <label for="coupon-status" class="form-label">Trạng thái</label>
                        <select id="coupon-status" name="status" class="form-select">
                            <option value="">Tất cả</option>
                            <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Đang bật</option>
                            <option value="disabled" <?= $filters['status'] === 'disabled' ? 'selected' : '' ?>>Đang tắt</option>
                            <option value="expired" <?= $filters['status'] === 'expired' ? 'selected' : '' ?>>Hết hạn</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Lọc</button>
                        <a href="<?= BASE_URL ?>/admin/coupon" class="btn btn-outline-secondary">Xóa lọc</a>
                    </div>
                </form>
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Mã Code</th>
                            <th>Mức giảm</th>
                            <th>Đơn tối thiểu</th>
                            <th>Hết hạn</th>
                            <th>Trạng thái</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($coupons)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">Không có mã giảm giá phù hợp.</td></tr>
                        <?php else: ?>
                        <?php foreach ($coupons as $c): ?>
                        <?php
                        $couponStatusLabels = [
                            'active' => ['Đang bật', 'bg-success'],
                            'disabled' => ['Đang tắt', 'bg-secondary'],
                            'expired' => ['Hết hạn', 'bg-danger']
                        ];
                        $couponStatus = $couponStatusLabels[$c['effective_status']] ?? ['Không rõ', 'bg-secondary'];
                        ?>
                        <tr>
                            <td><span class="badge bg-success fs-6"><?= htmlspecialchars($c['code']) ?></span></td>
                            <td class="fw-bold text-danger">
                                <?= $c['discount_type'] === 'percent' ? $c['discount_value'] . '%' : number_format($c['discount_value']) . ' đ' ?>
                            </td>
                            <td><?= number_format($c['min_order']) ?> đ</td>
                            <td><?= date('d/m/Y', strtotime($c['expiry_date'])) ?></td>
                            <td><span class="badge <?= e($couponStatus[1]) ?>"><?= e($couponStatus[0]) ?></span></td>
                            <td>
                                <form method="POST" action="<?= BASE_URL ?>/admin/coupon/delete/<?= $c['id'] ?>" class="d-inline" onsubmit="return confirm('Xóa mã giảm giá này?')">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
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
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>