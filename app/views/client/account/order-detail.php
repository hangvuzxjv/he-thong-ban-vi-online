<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<?php
$orderStatusMap = [
    'pending' => ['Chờ xác nhận', 'order-status-pending'],
    'packing'=>['Đang đóng gói','order-status-confirmed'],
        'shipping'=>['Đang giao hàng','order-status-confirmed'],
        'delivered'=>['Giao thành công','order-status-confirmed'],
        'delivery_failed'=>['Giao thất bại','order-status-confirmed'],
        'returning'=>['Đang hoàn hàng','order-status-confirmed'],
        'returned'=>['Đã hoàn hàng','order-status-confirmed'],
        'confirmed' => ['Đã xác nhận', 'order-status-confirmed'],
    'completed' => ['Hoàn tất', 'order-status-completed'],
    'cancelled' => ['Đã hủy', 'order-status-cancelled']
];
$paymentStatusMap = [
    'unpaid' => ['Chưa thanh toán', 'order-payment-unpaid'],
    'paid' => ['Đã thanh toán', 'order-payment-paid'],
    'refund_pending'=>['Chờ hoàn tiền','order-payment-unpaid'],
                    'failed'=>['Thất bại','order-payment-unpaid'],
                    'awaiting'=>['Chờ thanh toán','order-payment-unpaid'],
                    'refunded' => ['Đã hoàn tiền', 'order-payment-refunded']
];
$paymentMethodLabels = [
    'COD' => 'Thanh toán khi nhận hàng (COD)',
    'BANKING' => 'Chuyển khoản',
    'QR_PAY' => 'QR Pay',
    'VNPAY' => 'VNPay'
];
$orderStatus = $orderStatusMap[$order['status']] ?? ['Không rõ', 'order-status-unknown'];
$paymentStatus = $paymentStatusMap[$order['payment_status']] ?? ['Không rõ', 'order-payment-unknown'];
$progressStages = ['pending', 'confirmed', 'completed'];
$progressIndex = array_search($order['status'], $progressStages, true);
?>

<div class="container py-4">
    <?php $accountSection = 'orders'; require APP_ROOT . '/views/client/partials/account-nav.php'; ?>
    <nav aria-label="Breadcrumb" class="small mb-3">
        <a href="<?= BASE_URL ?>/account/orders">Đơn hàng của tôi</a>
        <span class="text-muted mx-2">/</span>
        <span aria-current="page">Đơn hàng #<?= e($order['id']) ?></span>
    </nav>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Đơn hàng #<?= e($order['id']) ?></h1>
            <p class="text-muted mb-0">Đặt ngày <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></p>
        </div>
        <span class="order-status-badge <?= e($orderStatus[1]) ?>"><?= e($orderStatus[0]) ?></span>
    </div>

    <?php if ($order['status'] === 'cancelled'): ?>
        <div class="order-cancelled-banner" role="status">
            <strong><i class="bi bi-x-circle me-1" aria-hidden="true"></i>Đơn hàng đã hủy</strong>
            <?php if (!empty($order['cancelled_at'])): ?>
                <span>Thời gian hủy: <?= e(date('d/m/Y H:i', strtotime($order['cancelled_at']))) ?></span>
            <?php else: ?>
                <span>Thời gian hủy chưa được ghi nhận.</span>
            <?php endif; ?>
        </div>
    <?php endif ?>
    <?php if(!in_array($order['status'],['cancelled','returned','returning','delivery_failed'])):
      $steps=['pending','confirmed','packing','shipping','delivered','completed']; $pos=array_search($order['status'],$steps,true); ?>
      <ol class="d-flex flex-wrap list-unstyled gap-2 mb-4" aria-label="Tiến trình đơn hàng">
      <?php foreach($steps as $j=>$item): ?><li class="badge rounded-pill <?= $j<=$pos?'bg-dark':'bg-light text-secondary border' ?>" <?= $j===$pos?'aria-current="step"':'' ?>><?= ($j+1).' · '.e(OrderFlow::STATES[$item]) ?></li><?php endforeach ?>
      </ol><?php endif ?>
    <?php if($flow['attempts']): ?><p class="alert alert-light border">Giao lần <?= (int)$flow['attempts'] ?> · <?= e($flow['carrier']) ?> · Mã <?= e($flow['tracking']) ?> · Dự kiến <?= e($flow['eta']) ?></p><?php endif ?>
    <?php if($flow['cancellation']): ?><div class="alert alert-warning">Đang chờ duyệt hủy đơn</div>
    <?php elseif(!$isGuestOrder && in_array($order['status'],['confirmed','packing'],true) && !$flow['engraving']): ?>
    <details class="mb-3 border rounded p-3"><summary>Yêu cầu hủy đơn</summary>
    <form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="revision" value="<?= (int)$flow['revision'] ?>">
    <label class="d-block my-2">Lý do<textarea name="note" required maxlength="160" class="form-control"></textarea></label>
    <button class="btn btn-outline-danger">Gửi yêu cầu hủy</button></form></details>
    <?php endif ?>
    <?php $adminTimeline=false;require APP_ROOT.'/views/partials/order-history.php'; ?>
    <div class="row g-4">
        <div class="col-lg-5 order-lg-2">
            <section class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">Thông tin giao hàng</div>
                <div class="card-body order-detail-facts">
                    <div><span>Người nhận</span><strong><?= e($order['customer_name']) ?></strong></div>
                    <div><span>Số điện thoại</span><strong><?= e($order['phone']) ?></strong></div>
                    <div><span>Địa chỉ giao</span><strong><?= nl2br(e($order['shipping_address'])) ?></strong></div>
                </div>
            </section>
            <section class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">Thanh toán</div>
                <div class="card-body order-detail-facts">
                    <div>
                        <span>Phương thức</span>
                        <strong><?= e($paymentMethodLabels[$order['payment_method']] ?? $order['payment_method']) ?></strong>
                    </div>
                    <div>
                        <span>Trạng thái</span>
                        <strong class="order-status-badge <?= e($paymentStatus[1]) ?>"><?= e($paymentStatus[0]) ?></strong>
                    </div>
                    <?php if ($order['payment_method'] === 'VNPAY' && !empty($order['payment_reference'])): ?>
                        <div><span>Mã giao dịch VNPay</span><strong><?= e($order['payment_reference']) ?></strong></div>
                    <?php endif; ?>
                </div>
            </section>
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold">Tổng kết</div>
                <div class="card-body order-total-lines">
                    <div><span>Tạm tính</span><span><?= number_format($subtotal) ?> đ</span></div>
                    <?php if ((int)($order['discount_amount'] ?? 0) > 0): ?>
                        <div><span>Giảm giá</span><span>-<?= number_format((int)$order['discount_amount']) ?> đ</span></div>
                    <?php endif; ?>
                    <div class="order-total-final"><strong>Tổng thanh toán</strong><strong><?= number_format((int)$order['total_money']) ?> đ</strong></div>
                </div>
            </section>
        </div>

        <div class="col-lg-7 order-lg-1">
            <section class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">Sản phẩm trong đơn (<?= count($details) ?>)</div>
                <div class="card-body p-0">
                    <div class="order-detail-items">
                        <?php foreach ($details as $item): ?>
                            <?php
                            $productImage = !empty($item['thumbnail'])
                                ? BASE_URL . '/uploads/products/' . rawurlencode($item['thumbnail'])
                                : BASE_URL . '/assets/client/placeholder.svg';
                            ?>
                            <article class="order-detail-item">
                                <a class="order-detail-item-image" href="<?= BASE_URL ?>/product/detail/<?= e($item['product_id']) ?>">
                                    <img src="<?= e($productImage) ?>" alt="<?= e($item['product_name']) ?>" loading="lazy">
                                </a>
                                <div class="order-detail-item-copy">
                                    <a class="order-detail-product-name" href="<?= BASE_URL ?>/product/detail/<?= e($item['product_id']) ?>"><?= e($item['product_name']) ?></a>
                                    <span>Màu: <?= e($item['color_name']) ?></span>
                                    <?php if (!empty($item['custom_note'])): ?>
                                        <span class="order-custom-note">Nội dung khắc tên: <?= e($item['custom_note']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="order-detail-item-numbers">
                                    <span><?= e($item['quantity']) ?> × <?= number_format((int)$item['price']) ?> đ</span>
                                    <strong><?= number_format((int)$item['price'] * (int)$item['quantity']) ?> đ</strong>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <?php if ($order['payment_method'] === 'QR_PAY' && $paymentSettings !== null): ?>
                <section class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-3 p-lg-4">
                        <?php
                        $qrPaymentOrderId = $order['id'];
                        $qrPaymentTotal = $order['total_money'];
                        require APP_ROOT . '/views/client/partials/qr-payment-details.php';
                        ?>
                    </div>
                </section>
            <?php endif; ?>

            <div class="order-detail-actions">
                <?php if ($canCancel): ?>
                    <form method="POST" action="<?= BASE_URL ?>/account/cancel/<?= e($order['id']) ?>"
                          onsubmit="return confirm('Bạn có chắc muốn hủy đơn hàng này?')">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <button type="submit" class="btn btn-outline-danger">Hủy đơn</button>
                    </form>
                <?php elseif ($order['status'] === 'pending' && $order['payment_status'] === 'paid'): ?>
                    <p class="small text-muted mb-0">Đơn đã thanh toán, vui lòng liên hệ cửa hàng nếu cần hủy.</p>
                <?php endif; ?>
                <?php if ($canRetryVnpay): ?>
                    <form method="POST" action="<?= BASE_URL ?>/payment/retry/<?= e($order['id']) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <button type="submit" class="btn btn-primary">Thanh toán lại</button>
                    </form>
                <?php endif; ?>
                <?php if (!$isGuestOrder): ?>
                    <form method="POST" action="<?= BASE_URL ?>/account/reorder/<?= e($order['id']) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <button type="submit" class="btn btn-dark">Mua lại</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
