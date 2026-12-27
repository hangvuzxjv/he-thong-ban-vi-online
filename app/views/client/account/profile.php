<?php require_once APP_ROOT . '/views/client/layouts/header.php'; ?>

<div class="container py-4 account-page">
    <?php $accountSection = 'profile'; require APP_ROOT . '/views/client/partials/account-nav.php'; ?>

    <div class="account-profile-tabs" aria-label="Các phần hồ sơ">
        <a href="#personal-information">Thông tin cá nhân</a>
        <a href="#reputation">Uy tín mua hàng</a>
        <a href="#password">Đổi mật khẩu</a>
    </div>

    <?php
    $points = (int)($reputationSummary['points'] ?? 100);
    $level = $reputationSummary['level'] ?? ['label' => 'Uy tín', 'color' => 'success'];
    $badgeClass = [
        'success' => 'bg-success',
        'warning' => 'bg-warning text-dark',
        'orange' => 'bg-warning text-dark',
        'danger' => 'bg-danger'
    ][$level['color']] ?? 'bg-secondary';
    ?>
    <section class="card account-profile-section" id="reputation">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h4 fw-bold mb-0">Uy tín mua hàng</h2>
                <span class="badge <?= e($badgeClass) ?>"><?= e($level['label']) ?></span>
            </div>
            <div class="d-flex justify-content-between small mb-2">
                <span>Điểm uy tín</span>
                <strong><?= e($points) ?>/100</strong>
            </div>
            <div class="progress mb-4" role="progressbar" aria-label="Điểm uy tín mua hàng">
                <div class="progress-bar <?= $level['color'] === 'danger' ? 'bg-danger' : ($level['color'] === 'success' ? 'bg-success' : 'bg-warning') ?>" style="width: <?= e($points) ?>%"></div>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-4"><div class="border rounded p-3"><div class="text-muted small">Đơn nhận thành công</div><strong><?= e((int)($reputationSummary['reputation']['successful_orders'] ?? 0)) ?></strong></div></div>
                <div class="col-md-4"><div class="border rounded p-3"><div class="text-muted small">Đơn COD đang xử lý</div><strong><?= e((int)$reputationSummary['cod_unfinished']) ?></strong></div></div>
                <div class="col-md-4"><div class="border rounded p-3"><div class="text-muted small">Quyền sử dụng COD</div><strong><?= !empty($reputationSummary['active_restriction']) || $points < 40 ? 'Không khả dụng' : 'Được sử dụng' ?></strong></div></div>
            </div>
            <h3 class="h6 fw-bold">Lịch sử thay đổi điểm</h3>
            <?php if (empty($reputationHistory)): ?>
                <p class="text-muted mb-4">Chưa có thay đổi điểm uy tín.</p>
            <?php else: ?>
                <div class="table-responsive mb-4">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Thời gian</th><th>Lý do</th><th>Điểm</th></tr></thead>
                        <tbody>
                        <?php foreach ($reputationHistory as $history): ?>
                            <tr>
                                <td><?= e(date('d/m/Y H:i', strtotime($history['created_at']))) ?></td>
                                <td><?= e($history['reason']) ?><?= $history['is_undone'] ? ' (đã hoàn tác)' : '' ?></td>
                                <td><?= e((int)$history['points_before']) ?> → <?= e((int)$history['points_after']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <div class="alert alert-light border mb-0">
                <strong>Hướng dẫn cải thiện điểm uy tín:</strong> hãy nhận đúng đơn hàng, cung cấp thông tin nhận hàng chính xác và liên hệ cửa hàng sớm khi cần thay đổi đơn.
                Nếu phát hiện sai sót, vui lòng liên hệ cửa hàng để được hỗ trợ.
            </div>
        </div>
    </section>

    <section class="card account-profile-section" id="personal-information">
        <div class="card-body">
            <h1 class="h4 fw-bold mb-4">Thông tin cá nhân</h1>
            <?php if (!empty($success)): ?>
                <?php $flashMessage = $success; $flashType = 'success'; require APP_ROOT . '/views/client/partials/flash_toast.php'; ?>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="mb-3">
                    <label class="form-label">Họ và tên</label>
                    <input type="text" name="fullname" class="form-control" required maxlength="100" value="<?= e($profile['fullname'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" readonly value="<?= e($profile['email'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Số điện thoại</label>
                    <input type="tel" name="phone" inputmode="tel" autocomplete="tel" pattern="(?:0|\+84)(?:3[2-9]|5[25689]|7[06789]|8[1-9]|9[0-46-9])[0-9]{7}" title="Số di động Việt Nam bắt đầu bằng 0 hoặc +84, viết liền" class="form-control" maxlength="20" value="<?= e($profile['phone'] ?? '') ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label">Địa chỉ</label>
                    <textarea name="address" class="form-control" rows="3"><?= e($profile['address'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-dark fw-bold">Lưu hồ sơ</button>
            </form>
        </div>
    </section>

    <section class="card account-profile-section" id="password">
        <div class="card-body">
            <h2 class="h4 fw-bold mb-4">Đổi mật khẩu</h2>
            <?php if (!empty($passwordSuccess)): ?>
                <?php $flashMessage = $passwordSuccess; $flashType = 'success'; require APP_ROOT . '/views/client/partials/flash_toast.php'; ?>
            <?php endif; ?>
            <?php if (!empty($passwordError)): ?>
                <div class="alert alert-danger" role="alert"><?= e($passwordError) ?></div>
            <?php endif; ?>
            <form method="POST" action="<?= BASE_URL ?>/account/profile">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="mb-3">
                    <label class="form-label" for="current-password">Mật khẩu hiện tại</label>
                    <div class="password-input-wrap">
                        <input id="current-password" type="password" name="current_password" class="form-control" required autocomplete="current-password">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Hiện mật khẩu" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="new-password">Mật khẩu mới</label>
                    <div class="password-input-wrap">
                        <input id="new-password" type="password" name="new_password" class="form-control" required minlength="6" autocomplete="new-password" aria-describedby="password-strength">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Hiện mật khẩu" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="password-strength" id="password-strength" data-password-strength>
                        <div class="password-strength-track" aria-hidden="true"><span></span></div>
                        <small data-password-strength-label>Gợi ý: kết hợp chữ hoa, chữ thường, số và ký tự đặc biệt.</small>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="confirm-password">Nhập lại mật khẩu mới</label>
                    <div class="password-input-wrap">
                        <input id="confirm-password" type="password" name="confirm_password" class="form-control" required minlength="6" autocomplete="new-password">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Hiện mật khẩu" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-dark fw-bold">Cập nhật mật khẩu</button>
            </form>
        </div>
    </section>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
