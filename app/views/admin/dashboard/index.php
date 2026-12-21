<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<?php
$statusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'completed' => 'Hoàn tất',
    'cancelled' => 'Đã hủy'
];
$paymentStatusLabels = [
    'unpaid' => 'Chưa thanh toán',
    'paid' => 'Đã thanh toán',
    'refunded' => 'Đã hoàn tiền'
];
$statusCounts = array_fill_keys(array_keys($statusLabels), 0);
foreach ($stats['status_counts'] as $statusCount) {
    if (isset($statusCounts[$statusCount['status']])) {
        $statusCounts[$statusCount['status']] = (int)$statusCount['total'];
    }
}
$paymentLabels = [
    'COD' => 'COD',
    'QR_PAY' => 'QR Pay',
    'VNPAY' => 'VNPay',
    'BANKING' => 'Chuyển khoản (cũ)'
];
$chartData = json_encode(
    [
        'revenue' => $stats['revenue_charts'],
        'statusLabels' => array_values($statusLabels),
        'statusValues' => array_values($statusCounts),
        'paymentLabels' => array_map(
            static function ($item) use ($paymentLabels) {
                return $paymentLabels[$item['payment_method']] ?? $item['payment_method'];
            },
            $stats['payment_revenue']
        ),
        'paymentValues' => array_map('intval', array_column($stats['payment_revenue'], 'revenue'))
    ],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
);
?>

<h4 class="mb-4"><?= e($title) ?></h4>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">Doanh thu đã thanh toán</div>
            <div class="fs-4 fw-bold text-danger"><?= number_format($stats['revenue']) ?> đ</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">Đơn chờ xác nhận</div>
            <div class="fs-4 fw-bold"><?= e($stats['pending_orders']) ?> đơn</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">Sản phẩm</div>
            <div class="fs-4 fw-bold"><?= e($stats['total_products']) ?> mẫu</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">Khách hàng</div>
            <div class="fs-4 fw-bold"><?= e($stats['total_users']) ?> tài khoản</div>
        </div></div>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ([
        'seven_days' => 'Doanh thu 7 ngày',
        'thirty_days' => 'Doanh thu 30 ngày',
        'twelve_months' => 'Doanh thu 12 tháng'
    ] as $key => $label): ?>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header"><?= e($label) ?></div>
                <div class="card-body"><canvas id="revenue-<?= e($key) ?>" height="220" aria-label="<?= e($label) ?>"></canvas></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Đơn hàng theo trạng thái</div>
            <div class="card-body"><canvas id="orders-by-status" height="250" aria-label="Đơn hàng theo trạng thái"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Doanh thu theo phương thức thanh toán</div>
            <div class="card-body"><canvas id="revenue-by-payment" height="250" aria-label="Doanh thu theo phương thức thanh toán"></canvas></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header">Sản phẩm bán chạy</div>
            <div class="card-body">
                <table class="table table-bordered table-hover align-middle">
                    <thead><tr><th>Sản phẩm</th><th>Đã bán</th><th>Doanh thu</th></tr></thead>
                    <tbody>
                    <?php if (!$stats['best_sellers']): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">Chưa có đơn đã thanh toán.</td></tr>
                    <?php else: ?>
                        <?php foreach ($stats['best_sellers'] as $item): ?>
                            <tr>
                                <td><?= e($item['name']) ?></td>
                                <td><?= e($item['quantity_sold']) ?></td>
                                <td><?= number_format($item['revenue']) ?> đ</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
                <span>Sắp hết hàng (tồn kho ≤ 5)</span>
                <a class="btn btn-sm btn-light" href="<?= BASE_URL ?>/admin/product?low_stock=1">Xem tất cả</a>
            </div>
            <div class="card-body">
                <table class="table table-bordered table-hover align-middle">
                    <thead><tr><th>Sản phẩm</th><th>Màu</th><th>Tồn kho</th><th></th></tr></thead>
                    <tbody>
                    <?php if (!$stats['low_stock']): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Không có sản phẩm sắp hết hàng.</td></tr>
                    <?php else: ?>
                        <?php foreach ($stats['low_stock'] as $item): ?>
                            <tr>
                                <td><?= e($item['name']) ?></td>
                                <td><?= e($item['color_name']) ?></td>
                                <td class="text-danger fw-bold"><?= e($item['stock_quantity']) ?></td>
                                <td>
                                    <a class="btn btn-sm btn-success text-nowrap"
                                       href="<?= BASE_URL ?>/admin/product/variants/<?= e($item['product_id']) ?>">
                                        <i class="bi bi-box-seam" aria-hidden="true"></i> Nhập thêm
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Đơn hàng mới nhất</div>
    <div class="card-body">
        <table class="table table-bordered table-hover align-middle">
            <thead>
                <tr><th>Mã đơn</th><th>Khách hàng</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th><th>Ngày đặt</th><th></th></tr>
            </thead>
            <tbody>
            <?php if (!$stats['latest_orders']): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Chưa có đơn hàng.</td></tr>
            <?php else: ?>
                <?php foreach ($stats['latest_orders'] as $order): ?>
                    <tr>
                        <td>#<?= e($order['id']) ?></td>
                        <td><?= e($order['customer_name']) ?></td>
                        <td><?= number_format($order['total_money']) ?> đ</td>
                        <td><?= e($paymentStatusLabels[$order['payment_status']] ?? $order['payment_status']) ?></td>
                        <td><?= e($statusLabels[$order['status']] ?? $order['status']) ?></td>
                        <td><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/admin/order/detail/<?= e($order['id']) ?>">Chi tiết</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    const dashboardData = <?= $chartData ?>;
    const revenueChartTitles = {
        seven_days: '7 ngày',
        thirty_days: '30 ngày',
        twelve_months: '12 tháng'
    };
    Object.entries(dashboardData.revenue).forEach(([period, series]) => {
        new Chart(document.getElementById(`revenue-${period}`), {
            type: 'line',
            data: {
                labels: series.labels,
                datasets: [{
                    label: `Doanh thu ${revenueChartTitles[period]}`,
                    data: series.values,
                    borderColor: '#d9412e',
                    backgroundColor: 'rgba(217, 65, 46, 0.12)',
                    fill: true,
                    tension: 0.25
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    });
    new Chart(document.getElementById('orders-by-status'), {
        type: 'bar',
        data: {
            labels: dashboardData.statusLabels,
            datasets: [{ label: 'Số đơn', data: dashboardData.statusValues, backgroundColor: '#23282b' }]
        },
        options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
    new Chart(document.getElementById('revenue-by-payment'), {
        type: 'bar',
        data: {
            labels: dashboardData.paymentLabels,
            datasets: [{ label: 'Doanh thu (đ)', data: dashboardData.paymentValues, backgroundColor: '#d9412e' }]
        },
        options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });
</script>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
