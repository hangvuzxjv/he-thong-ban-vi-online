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
                $paymentMethodLabels = [
                    'COD' => 'COD',
                    'BANKING' => 'Chuyển khoản (đơn cũ)',
                    'QR_PAY' => 'QR Pay',
                    'VNPAY' => 'VNPay'
                ];
                $orderStatusLabels = [
                    'pending' => 'Chờ xác nhận',
                    'confirmed' => 'Đã xác nhận',
                    'completed' => 'Hoàn tất',
                    'cancelled' => 'Đã hủy'
                ];
                ?>
                <p><strong>Phương thức:</strong> <?= e($paymentMethodLabels[$order['payment_method']] ?? $order['payment_method']) ?></p>
                <p><strong>Thanh toán:</strong> <span class="badge <?= e($paymentStatus[1]) ?>"><?= e($paymentStatus[0]) ?></span></p>
                <p><strong>Trạng thái đơn:</strong> <?= e($orderStatusLabels[$order['status']] ?? $order['status']) ?></p>
                <?php if (!empty($order['paid_at'])): ?>
                    <p><strong>Thời điểm thanh toán:</strong> <?= e(date('d/m/Y H:i', strtotime($order['paid_at']))) ?></p>
                <?php endif; ?>
                <?php if (!empty($order['payment_reference'])): ?>
                    <p><strong>Mã giao dịch:</strong> <?= e($order['payment_reference']) ?></p>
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
                <?php if ($order['payment_status'] === 'unpaid'
                    && in_array($order['payment_method'], ['QR_PAY', 'BANKING'], true)
                    && in_array($order['status'], ['pending', 'confirmed'], true)): ?>
                    <form method="POST" class="mb-3">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="confirm_payment">
                        <label class="form-label" for="confirm-payment-note">Ghi chú (không bắt buộc)</label>
                        <textarea id="confirm-payment-note" name="payment_note" class="form-control mb-2" rows="2" maxlength="2000"></textarea>
                        <button type="submit" class="btn btn-success w-100">Xác nhận đã nhận tiền</button>
                    </form>
                <?php elseif ($order['payment_status'] === 'unpaid' && $order['payment_method'] === 'VNPAY'): ?>
                    <p class="text-muted mb-0">VNPay cập nhật trạng thái thanh toán tự động sau khi xác thực kết quả giao dịch.</p>
                <?php elseif ($order['payment_status'] === 'unpaid' && $order['payment_method'] === 'COD'): ?>
                    <p class="text-muted mb-0">Thanh toán COD được ghi nhận khi đơn hàng hoàn tất.</p>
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
                <?php if ($order['status'] === 'pending'): ?>
                    <?php if ($order['payment_status'] === 'refunded'): ?>
                        <p class="small text-muted">Đơn đã hoàn tiền; hãy hủy đơn thay vì xác nhận.</p>
                    <?php else: ?>
                        <form method="POST" class="mb-2">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="status" value="confirmed">
                            <button type="submit" class="btn btn-primary w-100">Xác nhận đơn hàng</button>
                        </form>
                    <?php endif; ?>
                <?php elseif ($order['status'] === 'confirmed'): ?>
                    <?php if ($order['payment_status'] !== 'refunded'
                        && ($order['payment_status'] === 'paid' || $order['payment_method'] === 'COD')): ?>
                        <form method="POST" class="mb-2">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="status" value="completed">
                            <button type="submit" class="btn btn-primary w-100">Đánh dấu hoàn tất</button>
                        </form>
                    <?php elseif ($order['payment_status'] === 'refunded'): ?>
                        <p class="small text-muted">Đơn đã hoàn tiền nên không thể hoàn tất; hãy hủy đơn nếu cần.</p>
                    <?php else: ?>
                        <p class="small text-muted">Xác nhận thanh toán trước khi hoàn tất đơn.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted">Trạng thái giao hàng hiện tại: <strong><?= e($orderStatusLabels[$order['status']] ?? $order['status']) ?></strong></p>
                <?php endif; ?>

                <?php if (in_array($order['status'], ['pending', 'confirmed'], true)): ?>
                    <?php if ($order['payment_status'] === 'paid'): ?>
                        <p class="small text-muted mb-0">Cần hoàn tiền trước khi hủy đơn đã thanh toán.</p>
                    <?php else: ?>
                        <form method="POST" onsubmit="return confirm('Xác nhận hủy đơn và hoàn tồn kho?')">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="status" value="cancelled">
                            <button type="submit" class="btn btn-outline-danger w-100">Hủy đơn hàng</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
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