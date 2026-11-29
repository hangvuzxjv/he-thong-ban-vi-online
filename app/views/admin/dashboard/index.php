<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<h4 class="mb-4"><?= $title ?></h4>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-success shadow-sm">
            <div class="card-body">
                <h6 class="card-title">Doanh thu hoàn tất</h6>
                <h4 class="mb-0"><?= number_format($stats['revenue']) ?> đ</h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning shadow-sm">
            <div class="card-body">
                <h6 class="card-title">Đơn chờ xác nhận</h6>
                <h4 class="mb-0"><?= $stats['pending_orders'] ?> đơn</h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-primary shadow-sm">
            <div class="card-body">
                <h6 class="card-title">Tổng mẫu ví</h6>
                <h4 class="mb-0"><?= $stats['total_products'] ?> mẫu</h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info shadow-sm">
            <div class="card-body">
                <h6 class="card-title">Khách hàng</h6>
                <h4 class="mb-0"><?= $stats['total_users'] ?> tài khoản</h4>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-danger text-white fw-bold">
        Cảnh báo sản phẩm sắp hết hàng (Tồn kho &le; 5)
    </div>
    <div class="card-body">
        <?php if (empty($stats['low_stock'])): ?>
            <p class="text-muted mb-0">Tất cả mẫu ví đều còn đủ hàng trong kho.</p>
        <?php else: ?>
            <table class="table table-bordered mb-0">
                <thead>
                    <tr>
                        <th>Tên mẫu ví</th>
                        <th>Màu sắc</th>
                        <th>Số lượng còn lại</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats['low_stock'] as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['name']) ?></td>
                        <td><?= htmlspecialchars($item['color_name']) ?></td>
                        <td class="text-danger fw-bold"><?= $item['stock_quantity'] ?> chiếc</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>