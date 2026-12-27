<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>
<h4 class="mb-4"><?= e($title) ?></h4>
<?php if(isset($_SESSION['correction_notice'])): ?><div class="alert alert-info"><?= e($_SESSION['correction_notice']) ?></div><?php unset($_SESSION['correction_notice']);endif ?>
<form method="GET"  class="card shadow-sm mb-3"><div class="card-body row g-2">
    <div class="col-md-5"><input type="search" name="search" class="form-control" value="<?= e($search) ?>" placeholder="Tên, email, số điện thoại hoặc mã khách"></div>
    <div class="col-md-3"><select name="level" class="form-select"><option value="">Tất cả mức độ</option><?php foreach (['trusted'=>'Uy tín','warning'=>'Cần lưu ý','high'=>'Rủi ro cao','restricted'=>'Hạn chế COD'] as $key=>$label): ?><option value="<?= e($key) ?>" <?= $level === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><button class="btn btn-primary" type="submit">Lọc</button></div>
</div></form>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-dark"><tr><th>Mã KH</th><th>Khách hàng</th><th>Điểm</th><th>Nhận thành công</th><th>Bom hàng</th><th>Mức rủi ro</th><th>COD</th></tr></thead><tbody>
<?php if (empty($customers)): ?><tr><td colspan="7" class="text-center text-muted py-4">Không có dữ liệu.</td></tr><?php else: foreach ($customers as $customer):
$badge=['success'=>'bg-success','warning'=>'bg-warning text-dark','orange'=>'bg-warning text-dark','danger'=>'bg-danger'][$customer['level']['color']] ?? 'bg-secondary'; ?>
<tr><td>#<?= e($customer['id']) ?></td><td><?= e($customer['fullname']) ?><div class="small text-muted"><?= e($customer['email']) ?></div></td><td><strong><?= e((int)$customer['points']) ?></strong>
<button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('correct-<?= (int)$customer['id'] ?>').showModal()">Điều chỉnh</button>
<dialog class="rounded border-0 shadow p-4" id="correct-<?= (int)$customer['id'] ?>">
<form method="post" class="d-grid gap-2">
<strong><?= e($customer['fullname']) ?> · <?= (int)$customer['points'] ?>/100</strong>
<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="user_id" value="<?= (int)$customer['id'] ?>"><input type="hidden" name="previous" value="<?= (int)$customer['points'] ?>">
<label>Điểm mới<input type="number" class="form-control" name="target" min="0" max="100" required></label>
<label>Lý do hiển thị cho khách<input name="reason" required maxlength="160" class="form-control"></label>
<button class="btn btn-primary">Xác nhận điều chỉnh</button><button class="btn btn-light" type="button" onclick="this.closest('dialog').close()">Hủy</button>
</form></dialog></td><td><?= e((int)$customer['successful_orders']) ?></td><td><?= e((int)$customer['fake_orders'] + (int)$customer['rejected_orders']) ?></td><td><span class="badge <?= e($badge) ?>"><?= e($customer['level']['label']) ?></span></td><td><?= $customer['cod_restricted'] || (int)$customer['points'] < 40 ? 'Hạn chế' : 'Cho phép (' . e((int)$customer['cod_unfinished']) . ' đang xử lý)' ?></td></tr>
<?php endforeach; endif; ?></tbody></table></div><?php require APP_ROOT . '/views/admin/partials/pagination.php'; ?></div>
<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>
