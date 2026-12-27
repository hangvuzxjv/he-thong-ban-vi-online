<?php if ($events): ?>
<section class="card shadow-sm p-3 my-3">
<h5>Lịch sử xử lý</h5>
<?php foreach ($events as $ev): $meta=json_decode($ev['internal_data'],true)?:[]; ?>
<div class="ps-3 border-start border-3 mb-3">
<small class="text-muted"><?= e(date('d/m/Y H:i',strtotime($ev['created_at']))) ?></small>
<div class="fw-semibold"><?= e($ev['label']) ?></div>
<?php if (!empty($meta['public'])): ?><div><?= e($meta['public']) ?></div><?php endif ?>
<?php if (!empty($adminTimeline)): ?>
<small><?= e(OrderFlow::STATES[$ev['previous_state']]??'') ?> → <?= e(OrderFlow::STATES[$ev['next_state']]??'') ?> · <?= $ev['actor']?'ID '.(int)$ev['actor']:'Hệ thống' ?></small>
<?php foreach(['carrier','tracking','eta','responsible','note','reason'] as $field): if(!empty($meta[$field])): ?><div><?= e($meta[$field]) ?></div><?php endif; endforeach ?>
<?php foreach($meta['items']??[] as $num=>$desc): ?><div>Dòng #<?= (int)$num ?> · <?= e($desc) ?></div><?php endforeach ?>
<?php if(isset($meta['score']['delta'])||isset($meta['delta'])): ?><div>Thay đổi điểm <?= (int)($meta['score']['delta']??$meta['delta']) ?></div><?php endif ?>
<?php endif ?>
</div><?php endforeach ?></section>
<?php endif ?>
