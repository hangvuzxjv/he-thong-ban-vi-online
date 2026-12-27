<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>
<h4 class="mb-4"><?= e($title) ?></h4>
<?php if ($notice): ?><div class="alert alert-success"><?= e($notice) ?></div><?php endif; ?><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="POST" class="card shadow-sm"><div class="card-body">
<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
<div class="row g-3">
<?php
$fields=[
'default_points'=>'Điểm uy tín mặc định',
'receive_success_add'=>'Điểm cộng khi nhận hàng',
'cancel_after_confirm_deduct'=>'Điểm trừ khi hủy sau xác nhận',
'reject_no_reason_deduct'=>'Điểm trừ khi từ chối nhận hàng',
'intentional_fake_deduct'=>'Điểm trừ khi đặt hàng giả',
'cod_warn_threshold'=>'Ngưỡng cần lưu ý',
'cod_high_risk_threshold'=>'Ngưỡng rủi ro cao',
'cod_max_trusted'=>'Tối đa đơn COD - Uy tín',
'cod_max_warning'=>'Tối đa đơn COD - Cần lưu ý',
'cod_max_high_risk'=>'Tối đa đơn COD - Rủi ro cao',
'order_rate_limit_count'=>'Số lần đặt tối đa',
'order_rate_limit_minutes'=>'Khoảng phút giới hạn đặt hàng',
'duplicate_order_seconds'=>'Thời gian phát hiện đơn trùng (giây)'
];
foreach($fields as$key=>$label): ?>
<div class="col-md-4"><label class="form-label" for="<?= e($key) ?>"><?= e($label) ?></label><input id="<?= e($key) ?>" type="number" name="<?= e($key) ?>" class="form-control" value="<?= e($settings[$key] ?? '') ?>"></div>
<?php endforeach; ?>
</div>
<hr><div class="row g-2">
<?php $toggles=['rule_received_success_enabled'=>'Cộng điểm khi nhận hàng','rule_cancel_after_confirm_enabled'=>'Trừ điểm khi hủy sau xác nhận','rule_reject_no_reason_enabled'=>'Trừ điểm khi từ chối nhận hàng','rule_fake_order_enabled'=>'Trừ điểm khi đặt hàng giả','rule_cod_limits_enabled'=>'Giới hạn COD theo uy tín','rule_rate_limit_enabled'=>'Giới hạn đặt hàng liên tục','rule_duplicate_order_enabled'=>'Chặn đơn trùng','rule_phone_risk_enabled'=>'Kiểm tra hạn chế theo số điện thoại']; foreach($toggles as$key=>$label): ?>
<div class="col-md-6"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="<?= e($key) ?>" name="<?= e($key) ?>" <?= (int)($settings[$key] ?? 0)===1?'checked':'' ?>><label class="form-check-label" for="<?= e($key) ?>"><?= e($label) ?></label></div></div>
<?php endforeach; ?>
</div>
<button type="submit" class="btn btn-dark mt-4">Lưu cấu hình</button>
</div></form>
<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
