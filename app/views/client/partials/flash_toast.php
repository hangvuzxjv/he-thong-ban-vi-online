<?php
$flashMessage = isset($flashMessage) && is_string($flashMessage) ? trim($flashMessage) : '';
$flashType = isset($flashType) && in_array($flashType, ['success', 'info', 'warning', 'danger'], true)
    ? $flashType
    : 'info';
?>
<?php if ($flashMessage !== ''): ?>
    <div class="toast-container position-fixed top-0 end-0 p-3 client-toast-container">
        <div class="toast client-flash-toast toast-<?= e($flashType) ?> js-flash-toast"
             role="status" aria-live="polite" aria-atomic="true" data-bs-delay="5000">
            <div class="d-flex">
                <div class="toast-body"><?= e($flashMessage) ?></div>
                <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Đóng"></button>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php unset($flashMessage, $flashType); ?>
