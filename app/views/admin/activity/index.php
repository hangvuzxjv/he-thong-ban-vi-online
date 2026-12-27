<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<?php
$actionLabels = [
    'risk.corrected'=>'Điều chỉnh điểm uy tín',
    'order.delivery_failure_recorded'=>'Ghi nhận giao thất bại','auth.logout'=>'Đăng xuất','order.violation_confirmed'=>'Xác minh vi phạm','order.violation_undone'=>'Hoàn tác vi phạm','order.cod_review_approved'=>'Duyệt COD',
    'dashboard.viewed' => 'Xem bảng điều khiển',
    'category.created' => 'Tạo danh mục',
    'category.updated' => 'Cập nhật danh mục',
    'category.deleted' => 'Xóa danh mục',
    'product.created' => 'Tạo sản phẩm',
    'product.updated' => 'Cập nhật sản phẩm',
    'product.featured_toggled' => 'Cập nhật sản phẩm nổi bật',
    'product.gender_bulk_assigned' => 'Gán giới tính hàng loạt cho sản phẩm',
    'product.hidden' => 'Ẩn sản phẩm',
    'product.deleted' => 'Xóa sản phẩm',
    'product.variant_added' => 'Thêm màu sản phẩm',
    'product.variant_restocked' => 'Nhập thêm hàng cho màu sản phẩm',
    'product.variant_deleted' => 'Xóa màu sản phẩm',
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
    'customer_care.settings_updated' => 'Cập nhật chat chăm sóc khách hàng',
    'cart.coupon_applied' => 'Áp dụng mã giảm giá',
    'cart.coupon_removed' => 'Gỡ mã giảm giá',
    'cart.item_added' => 'Thêm sản phẩm vào giỏ',
    'cart.item_removed' => 'Xóa sản phẩm khỏi giỏ',
    'review.created' => 'Gửi đánh giá',
    'wishlist.item_added' => 'Thêm vào yêu thích',
    'wishlist.item_removed' => 'Xóa khỏi yêu thích'
];
$objectLabels = [
    'admin' => 'Quản trị',
    'category' => 'Danh mục',
    'product' => 'Sản phẩm',
    'product_variant' => 'Màu sản phẩm',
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
$fieldLabels = [
    'stock_restocked'=>'Đã xử lý hoàn kho','item_count'=>'Số sản phẩm','reason'=>'Lý do','delta'=>'Thay đổi điểm',
    'category_id' => 'Mã danh mục',
    'name' => 'Tên',
    'title' => 'Tiêu đề',
    'slug' => 'Đường dẫn',
    'description' => 'Mô tả',
    'price' => 'Giá bán',
    'sale_price' => 'Giá khuyến mãi',
    'discount_value' => 'Mức giảm',
    'discount_type' => 'Kiểu giảm giá',
    'min_order' => 'Giá trị đơn tối thiểu',
    'total_money' => 'Tổng tiền',
    'material' => 'Chất liệu',
    'dimensions' => 'Kích thước',
    'thumbnail' => 'Ảnh đại diện',
    'image' => 'Ảnh sản phẩm',
    'image_filename' => 'Ảnh banner',
    'is_primary' => 'Ảnh chính',
    'sort_order' => 'Thứ tự hiển thị',
    'status' => 'Trạng thái',
    'is_active' => 'Trạng thái',
    'product_id' => 'Mã sản phẩm',
    'color_name' => 'Tên màu',
    'color_code' => 'Mã màu',
    'stock_quantity' => 'Tồn kho',
    'quantity' => 'Số lượng',
    'fullname' => 'Họ tên',
    'email' => 'Email',
    'phone' => 'Số điện thoại',
    'address' => 'Địa chỉ',
    'code' => 'Mã',
    'coupon_id' => 'Mã giảm giá',
    'payment_method' => 'Phương thức thanh toán',
    'payment_status' => 'Trạng thái thanh toán',
    'order_status' => 'Trạng thái đơn hàng',
    'bank_name' => 'Ngân hàng',
    'account_name' => 'Chủ tài khoản',
    'account_number' => 'Số tài khoản',
    'cod_enabled' => 'Thanh toán COD',
    'qr_enabled' => 'Thanh toán QR',
    'vnpay_enabled' => 'Thanh toán VNPay',
    'tawk_enabled' => 'Bật chat Tawk.to',
    'tawk_property_id' => 'Property ID Tawk.to',
    'tawk_widget_id' => 'Widget ID Tawk.to',
    'tawk_js_api_key_configured' => 'Secure Mode đã cấu hình',
    'tawk_secure_mode_key_updated' => 'Đã cập nhật khóa Secure Mode',
    'environment' => 'Môi trường VNPay',
    'tmn_code' => 'Mã cửa hàng VNPay',
    'variant_id' => 'Mã mẫu màu',
    'user_id' => 'Mã người dùng',
    'custom_note' => 'Nội dung khắc/ghi chú',
    'rating' => 'Điểm đánh giá',
    'active' => 'Trạng thái',
    'is_new' => 'Sản phẩm mới',
    'description' => 'Mô tả'
];
$actionDescriptions = [
    'dashboard.viewed' => 'Truy cập bảng điều khiển',
    'user.password_changed' => 'Người dùng đã đổi mật khẩu.',
    'user.password_reset' => 'Mật khẩu tài khoản đã được đặt lại.',
    'auth.password_reset_requested' => 'Gửi yêu cầu đặt lại mật khẩu.'
];
$decodeValues = static function ($json) {
    if ($json === null || $json === '') {
        return [];
    }
    $values = json_decode($json, true);
    if (!is_array($values)) {
        return [];
    }

    $flatten = static function (array $items, $prefix = '') use (&$flatten) {
        $result = [];
        foreach ($items as $key => $value) {
            $key = (string)$key;
            if (preg_match('/password|passwd|token|secret|(?:api|private)?[_-]?key|csrf|authorization|cookie|credential/i', $key)) {
                continue;
            }
            $path = $prefix === '' ? $key : $prefix . '.' . $key;
            if (is_array($value)) {
                $result += $flatten($value, $path);
            } elseif (is_scalar($value) || $value === null) {
                $result[$path] = $value;
            }
        }
        return $result;
    };

    return $flatten($values);
};
$formatFieldLabel = static function ($path) use ($fieldLabels) {
    $parts = explode('.', (string)$path);
    foreach ($parts as &$part) {
        if (ctype_digit($part)) {
            $part = 'Mục ' . ((int)$part + 1);
        } else {
            $part = $fieldLabels[$part] ?? ucfirst(str_replace('_', ' ', $part));
        }
    }
    unset($part);
    return implode(' · ', $parts);
};
$formatActivityValue = static function ($value, $path) {
    if ($value === null || $value === '') {
        return 'Chưa có thông tin';
    }
    $pathParts = explode('.', (string)$path);
    $field = strtolower((string)end($pathParts));
    if (in_array($field, ['is_primary', 'is_active', 'active', 'cod_enabled', 'qr_enabled', 'vnpay_enabled'], true)) {
        if ($field === 'is_primary') {
            return (int)$value === 1 ? 'Ảnh chính' : 'Ảnh phụ';
        }
        return (int)$value === 1 ? 'Đang bật' : 'Đang tắt';
    }
    if ($field === 'status' && is_numeric($value)) {
        return (int)$value === 1 ? 'Đang hoạt động' : 'Đang ẩn';
    }

    $knownValues = [
        'pending' => 'Chờ xác nhận',
        'refund_pending'=>'Chờ hoàn tiền','awaiting'=>'Chờ thanh toán','pending_payment' => 'Chờ thanh toán',
        'confirmed' => 'Đã xác nhận','packing'=>'Đang đóng gói','shipping'=>'Đang giao hàng','delivered'=>'Giao thành công','delivery_failed'=>'Giao thất bại','returning'=>'Đang hoàn hàng','returned'=>'Đã hoàn hàng',
        'completed' => 'Hoàn tất',
        'cancelled' => 'Đã hủy',
        'paid' => 'Đã thanh toán',
        'unpaid' => 'Chưa thanh toán',
        'refunded' => 'Đã hoàn tiền',
        'failed' => 'Thất bại',
        'cod' => 'Thanh toán khi nhận hàng (COD)',
        'qr_pay' => 'Chuyển khoản QR',
        'banking' => 'Chuyển khoản ngân hàng',
        'vnpay' => 'VNPay',
        'percent' => 'Phần trăm',
        'fixed' => 'Số tiền cố định'
    ];
    if (is_string($value) && isset($knownValues[strtolower($value)])) {
        return $knownValues[strtolower($value)];
    }
    if (in_array($field, ['price', 'sale_price', 'discount_value', 'min_order', 'total_money', 'amount'], true)
        && is_numeric($value)) {
        return number_format((float)$value, 0, ',', '.') . ' đ';
    }
    if (in_array($field, ['quantity', 'stock_quantity'], true) && is_numeric($value)) {
        return number_format((int)$value, 0, ',', '.') . ' sản phẩm';
    }
    if (in_array($field, ['image', 'image_filename', 'thumbnail'], true)) {
        return basename(str_replace('\\', '/', (string)$value));
    }
    return (string)$value;
};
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
        <p class="activity-log-count">Tổng <?= e(number_format((int)$pagination['total_results'], 0, ',', '.')) ?> dòng</p>
        <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle activity-log-table">
            <thead class="table-dark">
                <tr>
                    <th>Thời gian</th>
                    <th>Người thực hiện</th>
                    <th>Hành động</th>
                    <th>Đối tượng</th>
                    <th>Mô tả</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($activities)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Chưa có hoạt động được ghi nhận.</td></tr>
                <?php else: ?>
                    <?php foreach ($activities as $activity): ?>
                        <?php
                        $actorName = $activity['actor_name']
                            ?: ($activity['actor_user_id'] ? 'Người dùng #' . $activity['actor_user_id'] : 'Khách');
                        $oldValues = $decodeValues($activity['old_values']);
                        $newValues = $decodeValues($activity['new_values']);
                        $changedFields = array_unique(array_merge(array_keys($oldValues), array_keys($newValues)));
                        $objectLabel = $objectLabels[$activity['object_type']] ?? ucfirst(str_replace('_', ' ', $activity['object_type']));
                        $actionLabel = $actionLabels[$activity['action']] ?? ucfirst(str_replace(['.', '_'], ' ', $activity['action']));
                        $description = $actionDescriptions[$activity['action']] ?? '';
                        ?>
                        <tr>
                            <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($activity['created_at']))) ?></td>
                            <td>
                                <span><?= e($actorName) ?></span>
                                <div class="small text-muted"><?= e($roleLabels[$activity['actor_role']] ?? $activity['actor_role']) ?></div>
                            </td>
                            <td>
                                <span><?= e($actionLabel) ?></span>
                            </td>
                            <td>
                                <span><?= e($objectLabel) ?></span>
                                <?php if ($activity['object_id'] !== null): ?>
                                    <div class="small text-muted">#<?= e($activity['object_id']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($description !== ''): ?>
                                    <?= e($description) ?>
                                <?php elseif (empty($changedFields)): ?>
                                    <span class="text-muted">Thao tác đã được ghi nhận.</span>
                                <?php else: ?>
                                    <ul class="activity-description-list">
                                        <?php foreach ($changedFields as $field): ?>
                                            <?php
                                            $before = array_key_exists($field, $oldValues)
                                                ? $formatActivityValue($oldValues[$field], $field)
                                                : null;
                                            $after = array_key_exists($field, $newValues)
                                                ? $formatActivityValue($newValues[$field], $field)
                                                : null;
                                            ?>
                                            <li>
                                                <strong><?= e($formatFieldLabel($field)) ?>:</strong>
                                                <?= $before === null ? 'Thêm ' . e($after) : '' ?>
                                                <?= $before !== null && $after === null ? 'Xóa ' . e($before) : '' ?>
                                                <?= $before !== null && $after !== null ? e($before) . ' → ' . e($after) : '' ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
        <?php require APP_ROOT . '/views/admin/partials/pagination.php'; ?>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
