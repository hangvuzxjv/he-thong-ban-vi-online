<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<h4 class="mb-4"><?= $title ?></h4>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/admin/order" class="row g-2 align-items-end">
            <div class="col-lg-3 col-md-6">
                <label for="order-search" class="form-label">Tìm kiếm</label>
                <input id="order-search" type="search" name="search" class="form-control" value="<?= e($filters['search']) ?>" placeholder="Mã đơn, tên, email, điện thoại">
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="order-status" class="form-label">Trạng thái đơn</label>
                <select id="order-status" name="status" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="pending" <?= $filters['status'] === 'pending' ? 'selected' : '' ?>>Chờ xác nhận</option>
                    <option value="confirmed" <?= $filters['status'] === 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                    <option value="completed" <?= $filters['status'] === 'completed' ? 'selected' : '' ?>>Hoàn tất</option>
                    <option value="cancelled" <?= $filters['status'] === 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="payment-status" class="form-label">Thanh toán</label>
                <select id="payment-status" name="payment_status" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="unpaid" <?= $filters['payment_status'] === 'unpaid' ? 'selected' : '' ?>>Chưa thanh toán</option>
                    <option value="paid" <?= $filters['payment_status'] === 'paid' ? 'selected' : '' ?>>Đã thanh toán</option>
                    <option value="refunded" <?= $filters['payment_status'] === 'refunded' ? 'selected' : '' ?>>Đã hoàn tiền</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="date-from" class="form-label">Từ ngày</label>
                <input id="date-from" type="date" name="date_from" class="form-control" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="date-to" class="form-label">Đến ngày</label>
                <input id="date-to" type="date" name="date_to" class="form-control" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="col-lg-1 col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Lọc</button>
                <a href="<?= BASE_URL ?>/admin/order" class="btn btn-outline-secondary">Xóa lọc</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Mã ĐH</th>
                    <th>Khách hàng</th>
                    <th>Số điện thoại</th>
                    <th>Tổng tiền</th>
                    <th>Phương thức / thanh toán</th>
                    <th>Trạng thái</th>
                    <th>Ngày đặt</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Không có đơn hàng phù hợp.</td></tr>
                <?php else: ?>
                <?php
                $statusLabels = [
                    'pending' => ['Chờ xác nhận', 'bg-warning text-dark'],
                    'confirmed' => ['Đã xác nhận', 'bg-info text-dark'],
                    'completed' => ['Hoàn tất', 'bg-success'],
                    'cancelled' => ['Đã hủy', 'bg-danger']
                ];
                $paymentStatusLabels = [
                    'unpaid' => ['Chưa thanh toán', 'bg-warning text-dark'],
                    'paid' => ['Đã thanh toán', 'bg-success'],
                    'refunded' => ['Đã hoàn tiền', 'bg-secondary']
                ];
                foreach ($orders as $o):
                    $st = $statusLabels[$o['status']] ?? ['Không rõ', 'bg-secondary'];
                    $paymentStatus = $paymentStatusLabels[$o['payment_status']] ?? ['Không rõ', 'bg-secondary'];
                ?>
                <tr>
                    <td class="fw-bold">#<?= $o['id'] ?></td>
                    <td>
                        <?= e($o['customer_name']) ?>
                        <?php if (!empty($o['customer_email'])): ?>
                            <div class="small text-muted"><?= e($o['customer_email']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= e($o['phone']) ?></td>
                    <td class="text-danger fw-bold"><?= number_format($o['total_money']) ?> đ</td>
                    <td>
                        <div>
                            <?php
                            $methodLabels = [
                                'COD' => 'COD',
                                'BANKING' => 'Chuyển khoản (cũ)',
                                'QR_PAY' => 'QR Pay',
                                'VNPAY' => 'VNPay'
                            ];
                            ?>
                            <?= e($methodLabels[$o['payment_method']] ?? $o['payment_method']) ?>
                        </div>
                        <span class="badge <?= e($paymentStatus[1]) ?>"><?= e($paymentStatus[0]) ?></span>
                    </td>
                    <td><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></td>
                    <td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
                    <td>
                        <a href="<?= BASE_URL ?>/admin/order/detail/<?= $o['id'] ?>" class="btn btn-sm btn-primary">Chi tiết</a>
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