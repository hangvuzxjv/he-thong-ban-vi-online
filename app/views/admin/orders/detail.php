<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><?= e($title) ?></h4>
    <a href="<?= BASE_URL ?>/admin/order?<?= e($_SESSION['order_list_filters']??'') ?>"  class="btn btn-secondary">Quay lại</a>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-bold">Thông tin giao hàng</div>
            <div class="card-body">
                <p><strong>Người nhận:</strong> <?= e($order['customer_name']) ?></p>
                <p><strong>Điện thoại:</strong> <?= e($order['phone']) ?></p>
                <p><strong>Địa chỉ:</strong> <?= e($order['shipping_address']) ?></p>
                <?php
                $paymentStatusLabels = [
                    'unpaid' => ['Chưa thanh toán', 'bg-warning text-dark'],
                    'paid' => ['Đã thanh toán', 'bg-success'],
                    'refund_pending'=>['Chờ hoàn tiền','bg-secondary'],
                    'failed'=>['Thất bại','bg-secondary'],
                    'awaiting'=>['Chờ thanh toán','bg-secondary'],
                    'refunded' => ['Đã hoàn tiền', 'bg-secondary']
                ];
                $paymentStatus = $paymentStatusLabels[$order['payment_status']] ?? ['Không rõ', 'bg-secondary'];
                $paymentMethodLabels = [
                    'COD' => 'COD',
                    'BANKING' => 'Chuyển khoản (đơn cũ)',
                    'QR_PAY' => 'QR Pay',
                    'VNPAY' => 'VNPay'
                ];
                $orderStatusLabels = OrderFlow::STATES + [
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
                <p class="mb-0"><strong>Tổng tiền:</strong> <span class="text-danger fw-bold fs-5"><?= number_format($order['total_money']) ?> đ</span></p>
            </div>
        </div>

        <?php if (!empty($reputationSummary)): ?>
            <?php
            $reputation = $reputationSummary['reputation'];
            $level = $reputationSummary['level'];
            $badgeClass = 'bg-secondary';
            if ($level['color'] === 'success') {
                $badgeClass = 'bg-success';
            } elseif ($level['color'] === 'warning') {
                $badgeClass = 'bg-warning text-dark';
            } elseif ($level['color'] === 'danger') {
                $badgeClass = 'bg-danger';
            }
            ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header fw-bold d-flex justify-content-between align-items-center">
                    <span>Uy tín khách hàng</span>
                    <span class="badge <?= e($badgeClass) ?>"><?= e($level['label']) ?></span>
                </div>
                <div class="card-body">
                    <p><strong>Điểm uy tín:</strong> <?= e($reputationSummary['points']) ?>/100</p>
                    <div class="progress mb-3"><div class="progress-bar" style="width: <?= e($reputationSummary['points']) ?>%"></div></div>
                    <p class="mb-1"><strong>Đơn nhận thành công:</strong> <?= e((int)$reputation['successful_orders']) ?></p>
                    <p class="mb-1"><strong>Từ chối nhận hàng:</strong> <?= e((int)$reputation['rejected_orders']) ?></p>
                    <p class="mb-0"><strong>Đơn COD đang xử lý:</strong> <?= e((int)$reputationSummary['cod_unfinished']) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="card shadow-sm mb-3">
            <div class="card-header fw-bold">Cập nhật thanh toán</div>
            <div class="card-body">
                <?php if ($order['payment_status'] === 'unpaid'
                    && in_array($order['payment_method'], ['QR_PAY', 'BANKING'], true)
                    && in_array($order['status'], ['pending', 'confirmed'], true)): ?>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="confirm_payment">
                        <textarea name="payment_note" class="form-control mb-2" rows="2" maxlength="2000"></textarea>
                        <button type="submit" class="btn btn-success w-100">Xác nhận đã nhận tiền</button>
                    </form>
                <?php elseif ($order['payment_status'] === 'unpaid' && $order['payment_method'] === 'VNPAY'): ?>
                    <p class="text-muted mb-0">VNPay cập nhật trạng thái thanh toán tự động.</p>
                <?php elseif ($order['payment_status'] === 'unpaid' && $order['payment_method'] === 'COD' && !in_array($order['status'],['cancelled','returned'])): ?>
                    <p class="text-muted mb-0">Chỉ xác nhận thu COD sau khi giao thành công.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php require __DIR__.'/workflow.php'; ?>
        <?php if ($riskReviews): ?>
          <div class="card p-3"><strong>Lịch sử xác minh</strong><div>
                    <?php if (!empty($riskReviews)): ?>
                        <hr>
                        <?php foreach ($riskReviews as $review): ?>
                            <div class="border rounded p-2 mb-2">
                                <div><?= e($review['reason']) ?></div>
                                <?php if ($review['status'] === 'confirmed'): ?>
                                    <form method="POST" class="mt-2">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="action" value="undo_violation">
                                        <input type="hidden" name="review_id" value="<?= e($review['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Hoàn tác</button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Đã hoàn tác</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-md-8">
        <?php $adminTimeline=true; require APP_ROOT.'/views/partials/order-history.php'; ?>
        <div class="card shadow-sm">
            <div class="card-header fw-bold">Danh sách sản phẩm trong đơn</div>
            <div class="card-body table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light"><tr><th>Sản phẩm</th><th>Màu sắc</th><th>Yêu cầu khắc tên</th><th>SL</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead>
                    <tbody>
                    <?php foreach ($details as $detail): ?>
                        <tr>
                            <td class="fw-bold"><img width="42" height="42" loading="lazy" class="object-fit-cover" alt="" src="<?= BASE_URL ?>/uploads/products/<?= rawurlencode(basename((string)$detail['thumbnail'])) ?>"> <?= e($detail['product_name']) ?> <?= $detail['flash_sale_item_id']?' · Flash Sale':'' ?></td>
                            <td><?= e($detail['color_name']) ?></td>
                            <td class="text-primary"><?= e($detail['custom_note'] ?: 'Không có') ?></td>
                            <td><?= e($detail['quantity']) ?></td>
                            <td><?= number_format($detail['price']) ?> đ</td>
                            <td class="fw-bold"><?= number_format($detail['price'] * $detail['quantity']) ?> đ</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
