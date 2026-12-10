<?php
$paginationTotal = (int)$pagination['total_results'];
$paginationStart = $paginationTotal === 0
    ? 0
    : (($pagination['current_page'] - 1) * $pagination['per_page']) + 1;
$paginationEnd = min($paginationTotal, $pagination['current_page'] * $pagination['per_page']);
$paginationPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$paginationQuery = $_GET;
unset($paginationQuery['page']);
$paginationUrl = static function ($page) use ($paginationPath, $paginationQuery) {
    $query = http_build_query(array_merge($paginationQuery, ['page' => $page]));
    return e(($paginationPath ?: '') . '?' . $query);
};
$paginationFirst = max(1, $pagination['current_page'] - 2);
$paginationLast = min($pagination['total_pages'], $pagination['current_page'] + 2);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <small class="text-muted">
        Hiển thị <?= $paginationStart ?>–<?= $paginationEnd ?> trên <?= $paginationTotal ?> kết quả
    </small>
    <?php if ($pagination['total_pages'] > 1): ?>
        <nav aria-label="Phân trang danh sách">
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $pagination['current_page'] <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= $paginationUrl(max(1, $pagination['current_page'] - 1)) ?>" aria-label="Trang trước">&laquo;</a>
                </li>
                <?php for ($pageNumber = $paginationFirst; $pageNumber <= $paginationLast; $pageNumber++): ?>
                    <li class="page-item <?= $pageNumber === $pagination['current_page'] ? 'active' : '' ?>">
                        <a class="page-link" href="<?= $paginationUrl($pageNumber) ?>" <?= $pageNumber === $pagination['current_page'] ? 'aria-current="page"' : '' ?>>
                            <?= $pageNumber ?>
                        </a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $pagination['current_page'] >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= $paginationUrl(min($pagination['total_pages'], $pagination['current_page'] + 1)) ?>" aria-label="Trang sau">&raquo;</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>
