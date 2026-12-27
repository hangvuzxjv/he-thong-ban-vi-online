<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>
<h4 class="mb-4"><?= e($title) ?></h4>
<form method="GET" class="card shadow-sm mb-3">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label" for="risk-from">Từ ngày</label><input id="risk-from" type="date" name="date_from" class="form-control" value="<?= e($dateFrom) ?>"></div>
        <div class="col-md-3"><label class="form-label" for="risk-to">Đến ngày</label><input id="risk-to" type="date" name="date_to" class="form-control" value="<?= e($dateTo) ?>"></div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary">Lọc</button></div>
    </div>
</form>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card h-100"><div class="card-body"><div class="text-muted">Đơn bom đã xác nhận</div><div class="fs-3 fw-bold text-danger"><?= e($fraudOrders) ?></div></div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body"><div class="text-muted">Khách bị hạn chế COD</div><div class="fs-3 fw-bold"><?= e($restrictedCount) ?></div></div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body"><div class="text-muted">Đơn chờ xác minh</div><div class="fs-3 fw-bold"><?= e($pendingReviews) ?></div></div></div></div>
    <div class="col-md-6"><div class="card h-100"><div class="card-body"><div class="text-muted">Tỷ lệ bom hàng COD</div><div class="fs-3 fw-bold"><?= e($fraudRate) ?>%</div><small class="text-muted">Tỷ lệ trên các đơn COD đã có kết quả giao hàng trong kỳ.</small></div></div></div>
    <div class="col-md-6"><div class="card h-100"><div class="card-body"><div class="text-muted">Giá trị đơn hàng bị bom</div><div class="fs-3 fw-bold"><?= number_format($fraudValue) ?> đ</div><small class="text-muted">Đây là giá trị đơn hàng, không phải thiệt hại tài chính thực tế.</small></div></div></div>
</div>
<div class="card shadow-sm">
    <div class="card-header fw-bold">Thống kê theo ngày</div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Ngày</th><th>Đơn bom</th><th>Đơn COD có kết quả</th></tr></thead><tbody>
    <?php if (empty($chartRows)): ?><tr><td colspan="3" class="text-center text-muted py-4">Chưa có dữ liệu.</td></tr>
    <?php else: foreach ($chartRows as $row): ?><tr><td><?= e(date('d/m/Y', strtotime($row['day']))) ?></td><td><?= e((int)$row['fraud']) ?></td><td><?= e((int)$row['cod_result']) ?></td></tr><?php endforeach; endif; ?>
    </tbody></table></div>
</div>
<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
