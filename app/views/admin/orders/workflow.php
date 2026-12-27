<?php
$state=$order['status'];
$hasCustom=(bool)array_filter($details,fn($i)=>trim((string)$i['custom_note'])!=='');
$activeReview=(bool)array_filter($riskReviews,fn($v)=>$v['status']==='confirmed');
$next=OrderFlow::NEXT[$state]??[];
if ($flow['cancellation']||$activeReview) $next=array_intersect($next,['cancelled','returning','returned']);
$commands=['confirmed'=>'Xác nhận đơn','packing'=>'Bắt đầu đóng gói','shipping'=>$flow['attempts']?'Giao lại':'Bàn giao vận chuyển','delivered'=>'Đã giao thành công','delivery_failed'=>'Ghi nhận giao thất bại','returning'=>'Chuyển hoàn','returned'=>'Kiểm hàng và nhận lại','completed'=>'Hoàn tất đơn','cancelled'=>$flow['cancellation']?'Chấp nhận hủy':'Hủy đơn hàng','collect'=>'Xác nhận đã thu COD','deny_cancel'=>'Từ chối yêu cầu hủy','engrave'=>'Bắt đầu khắc tên','engraved'=>'Xác nhận đã khắc'];
if ($state==='delivered' && $order['payment_status']==='unpaid' && $order['payment_method']==='COD') $next=['collect'];
if (($state==='pending' && $order['requires_cod_review']) || (in_array($state,['pending','confirmed','packing']) && $order['payment_method']!=='COD' && $order['payment_status']!=='paid')) $next=['cancelled'];
if ($flow['cancellation']) $next[]='deny_cancel';
if ($hasCustom && in_array($state,['packing','confirmed']) && $flow['engraving']!=='engraved'){
    $next=array_diff($next,['shipping']);
    if (!$flow['cancellation']&&!$activeReview&&$order['payment_status']==='paid') $next[]=$flow['engraving']?'engraved':'engrave';
}
$hidden=function($action)use($csrfToken,$flow){ ?>
<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
<input type="hidden" name="action" value="<?= e($action) ?>">
<input type="hidden" name="revision" value="<?= (int)$flow['revision'] ?>">
<?php }; ?>
<section class="card shadow-sm mb-3">
<div class="card-header fw-bold">Xử lý đơn #<?= (int)$order['id'] ?></div>
<div class="card-body d-grid gap-2">
<?php if ($flow['cancellation']): ?><div class="alert alert-warning">Khách yêu cầu hủy · <?= e($flow['cancellation']) ?></div><?php endif ?>
<?php if ($flow['attempts']): ?><p>Lần giao <?= (int)$flow['attempts'] ?> · <?= e($flow['carrier']) ?> · <?= e($flow['tracking']) ?> · Dự kiến <?= e($flow['eta']) ?></p><?php endif ?>
<?php if ($state==='pending' && $order['requires_cod_review'] && !$activeReview): ?>
<form method="post"><?php $hidden('approve_cod_review') ?><button class="btn btn-warning">Duyệt COD</button></form>
<?php endif ?>
<?php foreach ($next as $step):
$danger=in_array($step,['cancelled','delivery_failed','deny_cancel'],true);
$items=0;$sale=0;
foreach($details as $it){if(!$flow['engraving']||!trim((string)$it['custom_note']))$items+=$it['quantity'];if($it['flash_sale_item_id'])$sale+=$it['quantity'];}
?>
<button class="btn <?= $danger?'btn-outline-danger':'btn-primary' ?>" type="button" onclick="document.getElementById('wf-<?= $step ?>').showModal()"><?= e($commands[$step]) ?></button>
<dialog id="wf-<?= $step ?>" class="border-0 rounded-3 shadow p-4" style="width:min(94vw,490px)">
<form method="post" class="d-grid gap-2">
<?php $hidden('update_status') ?><input type="hidden" name="status" value="<?= $step ?>">
<h5><?= e($commands[$step]) ?> · #<?= (int)$order['id'] ?></h5>
<p><?= e($order['customer_name']) ?> · <?= e(OrderFlow::STATES[$state]) ?><br><?= e($order['payment_method']) ?> · <?= number_format($order['total_money']) ?> đ</p>
<?php if ($step==='shipping'): ?>
<label>Đơn vị vận chuyển<input class="form-control" name="carrier" maxlength="100" required></label>
<label>Mã vận đơn<input class="form-control" name="tracking" maxlength="100" required></label>
<label>Ngày dự kiến giao<input class="form-control" type="date" min="<?= date('Y-m-d') ?>" name="eta" required></label>
<?php elseif ($danger && $step!=='deny_cancel'): ?>
<label>Nguyên nhân<select name="reason" required class="form-select" onchange="this.form.elements.note.required=['other','changed'].includes(this.value)||this.dataset.custom==='1';if(this.form.querySelector('output'))this.form.querySelector('output').textContent=this.value==='changed'?this.dataset.penalty:'Không trừ điểm'" data-custom="<?= (int)($step==='cancelled' && !empty($flow['engraving'])) ?>" data-penalty="Trừ <?= ($state!=='pending'&&!$activeReview&&($rules['rule_cancel_after_confirm_enabled']??1))?(int)($rules['cancel_after_confirm_deduct']??5):0 ?> điểm">
<option value="">Chọn lý do</option>
<?php foreach(($step==='cancelled'?OrderFlow::CANCEL:OrderFlow::FAIL) as $key=>$name): ?><option value="<?= $key ?>"><?= e($name) ?></option><?php endforeach ?>
</select></label>
<?php if($step==='cancelled'): ?><div>Hoàn kho <?= (int)$items ?> sản phẩm · Trả <?= (int)$sale ?> suất sale<br><output>Không trừ điểm</output></div><?php endif ?>
<?php elseif($step==='returned'): foreach($details as $it): ?>
<label><?= e($it['product_name'].' · '.$it['color_name'].' × '.$it['quantity']) ?>
<select required class="form-select" name="condition[<?= (int)$it['id'] ?>]"><option value="">Kiểm tra tình trạng</option>
<?php foreach(OrderFlow::ITEM as $key=>$name): if($key==='ok'&&$flow['engraving']&&trim((string)$it['custom_note']))continue; ?><option value="<?= $key ?>"><?= e($name) ?></option><?php endforeach ?>
</select></label><?php endforeach; endif ?>
<?php if(in_array($step,['returned','cancelled']) && $order['payment_status']==='paid'): ?><strong>Chuyển sang chờ hoàn tiền, chưa thực hiện chuyển khoản.</strong><?php endif ?>
<label><?= $step==='deny_cancel'?'Lý do gửi cho khách':'Ghi chú nội bộ' ?><textarea name="note" maxlength="160" class="form-control" <?= $step==='deny_cancel'?'required':'' ?>></textarea></label>
<button class="btn btn-dark">Xác nhận</button><button class="btn btn-light" type="button" onclick="this.closest('dialog').close()">Quay lại</button>
</form></dialog>
<?php endforeach ?>
<?php if ($order['payment_status']==='refund_pending'): ?>
<form method="post"><?php $hidden('refund_payment') ?><label>Mã đối soát hoàn tiền<input name="payment_note" class="form-control" required></label>
<label><input type="checkbox" required> Đã hoàn thực tế <?= number_format($order['total_money']) ?> đ</label><button class="btn btn-outline-danger">Lưu xác nhận hoàn tiền</button></form>
<?php endif ?>
<?php foreach(OrderFlow::violations($order,$flow) as $kind=>$desc):
if($activeReview||in_array($kind,array_column($riskReviews,'violation_type'),true))continue;
$before=(int)$reputationSummary['points'];$after=max(0,$before-(int)($rules[$kind==='intentional_fake'?'intentional_fake_deduct':'reject_no_reason_deduct']??($kind==='intentional_fake'?50:30))); ?>
<button type="button" class="btn btn-outline-danger" onclick="document.getElementById('violation-v3').showModal()">Xác minh vi phạm</button>
<dialog id="violation-v3" class="border-0 rounded-3 shadow p-4" style="width:min(94vw,460px)">
<form method="post" class="d-grid gap-2"><?php $hidden('confirm_violation') ?>
<h5><?= e($desc) ?></h5><p>#<?= (int)$order['id'] ?> · <?= e($order['customer_name']) ?></p>
<strong>Điểm uy tín <?= $before ?> → <?= $after ?> (−<?= $before-$after ?>)</strong>
<input type="hidden" name="violation_type" value="<?= $kind ?>">
<label>Lý do đã xác minh<textarea required class="form-control" name="violation_reason" maxlength="160"></textarea></label>
<label>Ghi chú nội bộ<textarea class="form-control" name="admin_note" maxlength="500"></textarea></label>
<button class="btn btn-danger">Xác nhận xử lý</button><button type="button" class="btn btn-light" onclick="this.closest('dialog').close()">Hủy</button></form></dialog>
<?php endforeach ?>
<?php if(!$next): ?><small>Không còn bước vận chuyển tiếp theo.</small><?php endif ?>
</div></section>
