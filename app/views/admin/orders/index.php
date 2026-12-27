<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<h4 class="mb-4"><?= $title ?></h4>

<nav class="d-flex flex-wrap gap-2 mb-3">
<?php foreach([''=>'Tất cả']+OrderFlow::STATES as $k=>$name): ?>
<a class="btn btn-sm <?= $filters['status']===$k?'btn-dark':'btn-outline-secondary' ?>" href="?<?= e(http_build_query(array_replace($filters,['status'=>$k]))) ?>"><?= e($name) ?> · <?= $k===''?array_sum($counts):(int)($counts[$k]??0) ?></a><?php endforeach ?>
</nav>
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
                    <?php foreach(OrderFlow::STATES as $key=>$label): ?><option value="<?= $key ?>" <?= $filters['status']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="payment-status" class="form-label">Thanh toán</label>
                <select id="payment-status" name="payment_status" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="unpaid" <?= $filters['payment_status'] === 'unpaid' ? 'selected' : '' ?>>Chưa thanh toán</option>
                    <option value="paid" <?= $filters['payment_status'] === 'paid' ? 'selected' : '' ?>>Đã thanh toán</option>
                    <option value="failed" <?= $filters['payment_status']==='failed'?'selected':'' ?>>Thất bại</option>
                    <option value="refund_pending"  <?= $filters['payment_status']==='refund_pending'?'selected':'' ?>>Chờ hoàn tiền</option>
                    <option value="refunded"  <?= $filters['payment_status'] === 'refunded' ? 'selected' : '' ?>>Đã hoàn tiền</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <label class="form-label">Phương thức</label><select name="method" class="form-select"><option value="">Tất cả</option><?php foreach(['COD','VNPAY','QR_PAY','BANKING'] as $m): ?><option <?= $filters['method']===$m?'selected':'' ?>><?= $m ?></option><?php endforeach ?></select></div>
            <div class="col-lg-2 col-md-6"><label class="form-label">Xử lý</label><select name="special" class="form-select"><option value="">Tất cả</option><option value="cancel" <?= $filters['special']==='cancel'?'selected':'' ?>>Yêu cầu hủy</option><option value="custom" <?= $filters['special']==='custom'?'selected':'' ?>>Khắc tên</option></select></div><div class="col-lg-2 col-md-6">
                <label for="date-from"  class="form-label">Từ ngày</label>
                <input id="date-from" type="date" name="date_from" class="form-control" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="date-to" class="form-label">Đến ngày</label>
                <input id="date-to" type="date" name="date_to" class="form-control" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="order-risk" class="form-label">Rủi ro</label>
                <select id="order-risk" name="risk" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="review" <?= $filters['risk'] === 'review' ? 'selected' : '' ?>>Cần xác minh</option>
                    <option value="fraud" <?= $filters['risk'] === 'fraud' ? 'selected' : '' ?>>Đơn bom</option>
                    <option value="restricted" <?= $filters['risk'] === 'restricted' ? 'selected' : '' ?>>Khách bị hạn chế COD</option>
                </select>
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
                    'packing'=>['Đang đóng gói','bg-dark'],
        'shipping'=>['Đang giao hàng','bg-primary'],
        'delivered'=>['Giao thành công','bg-success'],
        'delivery_failed'=>['Giao thất bại','bg-warning text-dark'],
        'returning'=>['Đang hoàn hàng','bg-secondary'],
        'returned'=>['Đã hoàn hàng','bg-secondary'],
        'confirmed' => ['Đã xác nhận', 'bg-info text-dark'],
                    'completed' => ['Hoàn tất', 'bg-success'],
                    'cancelled' => ['Đã hủy', 'bg-danger']
                ];
                $paymentStatusLabels = [
                    'unpaid' => ['Chưa thanh toán', 'bg-warning text-dark'],
                    'paid' => ['Đã thanh toán', 'bg-success'],
                    'refund_pending'=>['Chờ hoàn tiền','bg-secondary'],
                    'failed'=>['Thất bại','bg-secondary'],
                    'awaiting'=>['Chờ thanh toán','bg-secondary'],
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
                        <?php
                        $points = (int)$o['reputation_points'];
                        if ($points >= 80) { $riskLabel='Uy tín'; $riskClass='bg-success'; }
                        elseif ($points >= 60) { $riskLabel='Cần lưu ý'; $riskClass='bg-warning text-dark'; }
                        elseif ($points >= 40) { $riskLabel='Rủi ro cao'; $riskClass='bg-warning text-dark'; }
                        else { $riskLabel='Hạn chế COD'; $riskClass='bg-danger'; }
                        ?>
                        <div><span class="badge <?= e($riskClass) ?>"><?= e($riskLabel) ?> · <?= e($points) ?> điểm</span></div>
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
