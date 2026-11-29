<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4">
    <h4 class="fw-bold mb-4"><?= $title ?></h4>
    <?php if (empty($orders)): ?>
        <div class="alert alert-info">Bạn chưa có đơn hàng nào. <a href="<?= BASE_URL ?>/product">Mua sắm ngay</a></div>
    <?php else: ?>
        <?php
        $statusMap = [
            'pending' => ['Chờ xác nhận', 'bg-warning text-dark'],
            'confirmed' => ['Đã xác nhận', 'bg-info text-dark'],
            'shipping' => ['Đang giao hàng', 'bg-primary'],
            'completed' => ['Hoàn thành', 'bg-success'],
            'cancelled' => ['Đã hủy', 'bg-danger']
        ];
        foreach ($orders as $o):
            $st = $statusMap[$o['status']] ?? ['Không rõ', 'bg-secondary'];
        ?>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span><strong>Đơn hàng #<?= $o['id'] ?></strong> - Ngày đặt: <?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></span>
                <span class="badge <?= $st[1] ?>"><?= $st[0] ?></span>
            </div>
            <div class="card-body">
                <?php foreach ($o['items'] as $item): ?>
                    <div class="d-flex justify-content-between border-bottom py-2 small">
                        <div>
                            <strong><?= htmlspecialchars($item['product_name']) ?></strong> (Màu: <?= htmlspecialchars($item['color_name']) ?>) x <?= $item['quantity'] ?>
                            <?php if (!empty($item['custom_note'])): ?>
                                <div class="text-primary">Ghi chú khắc tên: <?= htmlspecialchars($item['custom_note']) ?></div>
                            <?php endif; ?>
                        </div>
                        <span class="fw-bold"><?= number_format($item['price'] * $item['quantity']) ?> đ</span>
                    </div>
                <?php endforeach; ?>
                <div class="text-end mt-2">
                    Tổng thanh toán: <strong class="text-danger fs-5"><?= number_format($o['total_money']) ?> đ</strong>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>