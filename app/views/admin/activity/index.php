<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<?php
$actionLabels = [
    'category.created' => 'Tạo danh mục',
    'category.updated' => 'Cập nhật danh mục',
    'category.deleted' => 'Xóa danh mục',
    'product.created' => 'Tạo sản phẩm',
    'product.updated' => 'Cập nhật sản phẩm',
    'product.hidden' => 'Ẩn sản phẩm',
    'product.deleted' => 'Xóa sản phẩm',
    'product.variant_added' => 'Thêm biến thể sản phẩm',
    'product.variant_restocked' => 'Nhập thêm tồn kho biến thể',
    'product.variant_deleted' => 'Xóa biến thể sản phẩm',
    'product.image_added' => 'Thêm ảnh sản phẩm',
    'product.image_deleted' => 'Xóa ảnh sản phẩm',
    'product.image_primary' => 'Chọn ảnh chính',
    'product.image_order' => 'Đổi thứ tự ảnh sản phẩm',
    'coupon.created' => 'Tạo mã giảm giá',
    'coupon.deleted' => 'Xóa mã giảm giá',
    'user.status_toggled' => 'Đổi trạng thái người dùng',
    'user.profile_updated' => 'Cập nhật hồ sơ',
    'user.password_changed' => 'Đổi mật khẩu',
    'user.password_reset' => 'Đặt lại mật khẩu',
    'user.registered' => 'Đăng ký tài khoản',
    'auth.password_reset_requested' => 'Yêu cầu đặt lại mật khẩu',
    'banner.created' => 'Tạo banner',
    'banner.updated' => 'Cập nhật banner',
    'banner.status_toggled' => 'Đổi trạng thái banner',
    'banner.order_changed' => 'Đổi thứ tự banner',
    'banner.deleted' => 'Xóa banner',
    'order.status_updated' => 'Cập nhật trạng thái đơn',
    'order.payment_updated' => 'Cập nhật thanh toán',
    'order.cancelled_by_customer' => 'Khách hủy đơn',
    'order.created' => 'Tạo đơn hàng',
    'payment.settings_updated' => 'Cập nhật cài đặt thanh toán',
    'cart.coupon_applied' => 'Áp dụng mã giảm giá',
    'cart.coupon_removed' => 'Gỡ mã giảm giá',
    'cart.item_added' => 'Thêm sản phẩm vào giỏ',
    'cart.item_removed' => 'Xóa sản phẩm khỏi giỏ',
    'review.created' => 'Gửi đánh giá',
    'wishlist.item_added' => 'Thêm vào yêu thích',
    'wishlist.item_removed' => 'Xóa khỏi yêu thích'
];
$objectLabels = [
    'category' => 'Danh mục',
    'product' => 'Sản phẩm',
    'product_variant' => 'Biến thể',
    'product_image' => 'Ảnh sản phẩm',
    'coupon' => 'Mã giảm giá',
    'user' => 'Người dùng',
    'banner' => 'Banner',
    'order' => 'Đơn hàng',
    'cart_coupon' => 'Mã giảm giá trong giỏ',
    'cart_item' => 'Sản phẩm trong giỏ',
    'review' => 'Đánh giá',
    'wishlist_item' => 'Sản phẩm yêu thích',
    'payment_settings' => 'Cài đặt thanh toán'
];
$roleLabels = [
    'admin' => 'Quản trị viên',
    'customer' => 'Khách hàng',
    'client' => 'Khách hàng',
    'guest' => 'Khách'
];
?>

<h4 class="mb-4"><?= e($title) ?></h4>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/admin/activity" class="row g-2 align-items-end">
            <div class="col-lg-5 col-md-6">
                <label for="activity-search" class="form-label">Tìm kiếm</label>
                <input id="activity-search" type="search" name="search" class="form-control" maxlength="120" value="<?= e($filters['search']) ?>" placeholder="Người thực hiện, thao tác, đối tượng, IP">
            </div>
            <div class="col-lg-3 col-md-6">
                <label for="activity-date-from" class="form-label">Từ ngày</label>
                <input id="activity-date-from" type="date" name="date_from" class="form-control" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="col-lg-3 col-md-6">
                <label for="activity-date-to" class="form-label">Đến ngày</label>
                <input id="activity-date-to" type="date" name="date_to" class="form-control" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="col-lg-1 col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Lọc</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Thời gian</th>
                    <th>Người thực hiện</th>
                    <th>Thao tác</th>
                    <th>Đối tượng</th>
                    <th>Giá trị cũ</th>
                    <th>Giá trị mới</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($activities)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Chưa có hoạt động được ghi nhận.</td></tr>
                <?php else: ?>
                    <?php foreach ($activities as $activity): ?>
                        <?php
                        $actorName = $activity['actor_name']
                            ?: ($activity['actor_user_id'] ? 'Người dùng #' . $activity['actor_user_id'] : 'Khách');
                        $formatValues = static function ($json) {
                            if ($json === null) {
                                return '—';
                            }
                            $values = json_decode($json, true);
                            return is_array($values)
                                ? json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                                : 'Không thể đọc dữ liệu.';
                        };
                        ?>
                        <tr>
                            <td class="text-nowrap"><?= e(date('d/m/Y H:i:s', strtotime($activity['created_at']))) ?></td>
                            <td>
                                <span><?= e($actorName) ?></span>
                                <div class="small text-muted"><?= e($roleLabels[$activity['actor_role']] ?? $activity['actor_role']) ?><?= !empty($activity['actor_email']) ? ' · ' . e($activity['actor_email']) : '' ?></div>
                            </td>
                            <td><?= e($actionLabels[$activity['action']] ?? $activity['action']) ?></td>
                            <td>
                                <span><?= e($objectLabels[$activity['object_type']] ?? $activity['object_type']) ?></span>
                                <?php if ($activity['object_id'] !== null): ?>
                                    <div class="small text-muted">#<?= e($activity['object_id']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><pre class="small mb-0"><?= e($formatValues($activity['old_values'])) ?></pre></td>
                            <td><pre class="small mb-0"><?= e($formatValues($activity['new_values'])) ?></pre></td>
                            <td><?= e($activity['ip_address'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <?php require APP_ROOT . '/views/admin/partials/pagination.php'; ?>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
