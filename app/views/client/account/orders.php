<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4">
    <?php $accountSection = 'orders'; require APP_ROOT . '/views/client/partials/account-nav.php'; ?>
    <h1 class="h4 fw-bold mb-4"><?= e($title) ?></h1>
    <?php if (!empty($notice)): ?>
        <?php $flashMessage = $notice; $flashType = 'info'; require APP_ROOT . '/views/client/partials/flash_toast.php'; ?>
    <?php endif; ?>

    <?php
    $statusTabs = [
        '' => 'Tất cả',
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận','packing'=>'Đang đóng gói','shipping'=>'Đang giao hàng','delivered'=>'Giao thành công','delivery_failed'=>'Giao thất bại','returning'=>'Đang hoàn hàng','returned'=>'Đã hoàn hàng',
        'completed' => 'Hoàn tất',
        'cancelled' => 'Đã hủy'
    ];
    $statusMap = [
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
    ?>
    <nav class="order-status-tabs mb-4 flex-wrap" aria-label="Lọc đơn hàng">
        <?php foreach ($statusTabs as $value => $label): ?>
            <a class="order-status-tab<?= $selectedStatus === $value ? ' is-active' : '' ?>"
               href="<?= BASE_URL ?>/account/orders<?= $value !== '' ? '?status=' . rawurlencode($value) : '' ?>"
               <?= $selectedStatus === $value ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <div class="empty-state-icon mb-3"><i class="bi bi-receipt" aria-hidden="true"></i></div>
            <h2 class="h5 fw-bold">Không có đơn hàng trong mục này</h2>
            <p class="text-muted mb-3">Đơn hàng mới sẽ xuất hiện tại đây.</p>
            <a href="<?= BASE_URL ?>/product" class="btn btn-warning">Mua sắm ngay</a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <?php
            $orderStatus = $statusMap[$order['status']] ?? ['Không rõ', 'order-status-unknown'];
            $paymentStatus = $paymentStatusMap[$order['payment_status']] ?? ['Không rõ', 'order-payment-unknown'];
            $paymentMethodLabels = [
                'COD' => 'COD',
                'BANKING' => 'Chuyển khoản',
                'QR_PAY' => 'QR Pay',
                'VNPAY' => 'VNPay'
            ];
            ?>
            <article class="order-list-card">
                <div class="order-list-heading">
                    <div>
                        <strong>Đơn hàng #<?= e($order['id']) ?></strong>
                        <span class="text-muted"> · <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></span>
                    </div>
                    <div class="order-list-badges">
                        <span class="order-status-badge <?= e($orderStatus[1]) ?>"><?= e($orderStatus[0]) ?></span>
                        <span class="order-status-badge <?= e($paymentStatus[1]) ?>"><?= e($paymentStatus[0]) ?></span>
                    </div>
                </div>
                <div class="order-list-content">
                    <div class="order-preview-images" aria-label="Ảnh sản phẩm trong đơn">
                        <?php foreach ($order['preview_images'] as $thumbnail): ?>
                            <img src="<?= !empty($thumbnail)
                                ? e(BASE_URL . '/uploads/products/' . rawurlencode($thumbnail))
                                : e(BASE_URL . '/assets/client/placeholder.svg') ?>"
                                 alt="" loading="lazy">
                        <?php endforeach; ?>
                        <?php if (empty($order['preview_images'])): ?>
                            <span class="order-preview-empty"><i class="bi bi-bag" aria-hidden="true"></i></span>
                        <?php endif; ?>
                    </div>
                    <div class="order-list-summary">
                        <span><?= e($order['item_count']) ?> sản phẩm</span>
                        <span>Thanh toán: <?= e($paymentMethodLabels[$order['payment_method']] ?? $order['payment_method']) ?></span>
                        <strong><?= number_format((int)$order['total_money']) ?> đ</strong>
                    </div>
                    <div class="order-list-actions">
                        <a class="btn btn-sm btn-dark" href="<?= BASE_URL ?>/account/orders/detail/<?= e($order['id']) ?>">Xem chi tiết</a>
                        <?php if ($order['status'] === 'pending' && in_array($order['payment_status'],['unpaid','paid'],true)): ?>
                            <form method="POST" action="<?= BASE_URL ?>/account/cancel/<?= e($order['id']) ?>"
                                  onsubmit="return confirm('Bạn có chắc muốn hủy đơn hàng này?')">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hủy đơn</button>
                            </form>
                        <?php elseif ($order['status'] === 'pending' && $order['payment_status'] === 'paid'): ?>
                            <span class="small text-muted">Đơn đã thanh toán, vui lòng liên hệ cửa hàng nếu cần hủy</span>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>

        <?php if ($pagination['total_pages'] > 1): ?>
            <nav class="mt-4" aria-label="Phân trang đơn hàng">
                <ul class="pagination justify-content-center">
                    <?php for ($page = 1; $page <= $pagination['total_pages']; $page++): ?>
                        <li class="page-item<?= $page === $pagination['current_page'] ? ' active' : '' ?>">
                            <a class="page-link"
                               href="<?= BASE_URL ?>/account/orders?<?= $selectedStatus !== '' ? 'status=' . rawurlencode($selectedStatus) . '&amp;' : '' ?>page=<?= $page ?>"
                               <?= $page === $pagination['current_page'] ? 'aria-current="page"' : '' ?>><?= $page ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
