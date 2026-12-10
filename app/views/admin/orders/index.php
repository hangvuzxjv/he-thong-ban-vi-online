<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<h4 class="mb-4"><?= $title ?></h4>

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
                <?php
                $statusLabels = [
                    'pending' => ['Chờ xác nhận', 'bg-warning text-dark'],
                    'confirmed' => ['Đã xác nhận', 'bg-info text-dark'],
                    'shipping' => ['Đang giao', 'bg-primary'],
                    'completed' => ['Đã giao', 'bg-success'],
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
                    <td><?= htmlspecialchars($o['customer_name']) ?></td>
                    <td><?= htmlspecialchars($o['phone']) ?></td>
                    <td class="text-danger fw-bold"><?= number_format($o['total_money']) ?> đ</td>
                    <td>
                        <div><?= $o['payment_method'] === 'BANKING' ? 'Chuyển khoản' : 'COD' ?></div>
                        <span class="badge <?= e($paymentStatus[1]) ?>"><?= e($paymentStatus[0]) ?></span>
                    </td>
                    <td><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></td>
                    <td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
                    <td>
                        <a href="<?= BASE_URL ?>/admin/order/detail/<?= $o['id'] ?>" class="btn btn-sm btn-primary">Chi tiết</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>