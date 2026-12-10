<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><?= $title ?></h4>
    <a href="<?= BASE_URL ?>/admin/order" class="btn btn-secondary">Quay lại</a>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-bold">Thông tin giao hàng</div>
            <div class="card-body">
                <p><strong>Người nhận:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                <p><strong>Điện thoại:</strong> <?= htmlspecialchars($order['phone']) ?></p>
                <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($order['shipping_address']) ?></p>
                <?php
                $paymentStatusLabels = [
                    'unpaid' => ['Chưa thanh toán', 'bg-warning text-dark'],
                    'paid' => ['Đã thanh toán', 'bg-success'],
                    'refunded' => ['Đã hoàn tiền', 'bg-secondary']
                ];
                $paymentStatus = $paymentStatusLabels[$order['payment_status']] ?? ['Không rõ', 'bg-secondary'];
                ?>
                <p><strong>Phương thức:</strong> <?= $order['payment_method'] === 'BANKING' ? 'Chuyển khoản' : 'COD' ?></p>
                <p><strong>Thanh toán:</strong> <span class="badge <?= e($paymentStatus[1]) ?>"><?= e($paymentStatus[0]) ?></span></p>
                <?php if (!empty($order['paid_at'])): ?>
                    <p><strong>Thời điểm thanh toán:</strong> <?= e(date('d/m/Y H:i', strtotime($order['paid_at']))) ?></p>
                <?php endif; ?>
                <?php if (!empty($order['payment_note'])): ?>
                    <p><strong>Ghi chú thanh toán:</strong> <?= nl2br(e($order['payment_note'])) ?></p>
                <?php endif; ?>
                <p class="mb-0"><strong>Tổng tiền:</strong> <span class="text-danger fw-bold fs-5"><?= number_format($order['total_money']) ?> đ</span></p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="card shadow-sm mb-3">
            <div class="card-header fw-bold">Cập nhật thanh toán</div>
            <div class="card-body">
                <?php if ($order['payment_status'] === 'unpaid'): ?>
                    <form method="POST" class="mb-3">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="confirm_payment">
                        <label class="form-label" for="confirm-payment-note">Ghi chú (không bắt buộc)</label>
                        <textarea id="confirm-payment-note" name="payment_note" class="form-control mb-2" rows="2" maxlength="2000"></textarea>
                        <button type="submit" class="btn btn-success w-100">Xác nhận đã nhận tiền</button>
                    </form>
                <?php elseif ($order['payment_status'] === 'paid'): ?>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="refund_payment">
                        <label class="form-label" for="refund-payment-note">Ghi chú hoàn tiền (không bắt buộc)</label>
                        <textarea id="refund-payment-note" name="payment_note" class="form-control mb-2" rows="2" maxlength="2000"></textarea>
                        <button type="submit" class="btn btn-outline-danger w-100">Hoàn tiền</button>
                    </form>
                <?php else: ?>
                    <p class="text-muted mb-0">Đơn hàng đã hoàn tiền.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header fw-bold">Cập nhật trạng thái</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="update_status">
                    <select name="status" class="form-select mb-3">
                        <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Chờ xác nhận</option>
                        <option value="confirmed" <?= $order['status'] === 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                        <option value="shipping" <?= $order['status'] === 'shipping' ? 'selected' : '' ?>>Đang giao hàng</option>
                        <option value="completed" <?= $order['status'] === 'completed' ? 'selected' : '' ?>>Đã giao</option>
                        <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Hủy đơn</option>
                    </select>
                    <button type="submit" class="btn btn-success w-100">Lưu trạng thái</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header fw-bold">Danh sách sản phẩm trong đơn</div>
            <div class="card-body">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Sản phẩm</th>
                            <th>Màu sắc</th>
                            <th>Yêu cầu khắc tên / Gói quà</th>
                            <th>SL</th>
                            <th>Đơn giá</th>
                            <th>Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($details as $d): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($d['product_name']) ?></td>
                            <td><?= htmlspecialchars($d['color_name']) ?></td>
                            <td class="text-primary"><?= htmlspecialchars($d['custom_note'] ?: 'Không có') ?></td>
                            <td><?= $d['quantity'] ?></td>
                            <td><?= number_format($d['price']) ?> đ</td>
                            <td class="fw-bold"><?= number_format($d['price'] * $d['quantity']) ?> đ</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>