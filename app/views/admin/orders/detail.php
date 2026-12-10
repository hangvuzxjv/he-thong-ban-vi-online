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
                <p><strong>Thanh toán:</strong> <?= $order['payment_method'] ?></p>
                <p class="mb-0"><strong>Tổng tiền:</strong> <span class="text-danger fw-bold fs-5"><?= number_format($order['total_money']) ?> đ</span></p>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header fw-bold">Cập nhật trạng thái</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <select name="status" class="form-select mb-3">
                        <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Chờ xác nhận</option>
                        <option value="confirmed" <?= $order['status'] === 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                        <option value="shipping" <?= $order['status'] === 'shipping' ? 'selected' : '' ?>>Đang giao hàng</option>
                        <option value="completed" <?= $order['status'] === 'completed' ? 'selected' : '' ?>>Hoàn thành (Tự trừ tồn kho)</option>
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