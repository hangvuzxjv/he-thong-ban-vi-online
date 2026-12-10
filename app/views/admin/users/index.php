<?php require_once APP_ROOT . '/views/admin/layouts/header.php'; ?>

<h4 class="mb-4"><?= $title ?></h4>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/admin/user" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="user-search" class="form-label">Tìm theo tên hoặc email</label>
                <input id="user-search" type="search" name="search" class="form-control" value="<?= e($filters['search']) ?>" placeholder="Tên, email">
            </div>
            <div class="col-md-3">
                <label for="user-role" class="form-label">Vai trò</label>
                <select id="user-role" name="role" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="admin" <?= $filters['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="customer" <?= $filters['role'] === 'customer' ? 'selected' : '' ?>>Khách hàng</option>
                    <option value="client" <?= $filters['role'] === 'client' ? 'selected' : '' ?>>Client</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="user-locked" class="form-label">Trạng thái</label>
                <select id="user-locked" name="locked" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="0" <?= $filters['locked'] === '0' ? 'selected' : '' ?>>Hoạt động</option>
                    <option value="1" <?= $filters['locked'] === '1' ? 'selected' : '' ?>>Bị khóa</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Lọc</button>
                <a href="<?= BASE_URL ?>/admin/user" class="btn btn-outline-secondary">Xóa lọc</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Số điện thoại</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Không có người dùng phù hợp.</td></tr>
                <?php else: ?>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['fullname']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= htmlspecialchars($u['phone'] ?? '-') ?></td>
                    <td>
                        <span class="badge <?= $u['role'] === 'admin' ? 'bg-danger' : 'bg-info' ?>">
                            <?= e(strtoupper($u['role'])) ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge <?= $u['status'] == 1 ? 'bg-success' : 'bg-secondary' ?>">
                            <?= $u['status'] == 1 ? 'Hoạt động' : 'Bị khóa' ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($u['role'] !== 'admin'): ?>
                            <form method="POST" action="<?= BASE_URL ?>/admin/user/toggle/<?= $u['id'] ?>" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn btn-sm <?= $u['status'] == 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                    <?= $u['status'] == 1 ? 'Khóa tài khoản' : 'Mở khóa' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <?php require APP_ROOT . '/views/admin/partials/pagination.php'; ?>
    </div>
</div>

<?php require_once APP_ROOT . '/views/admin/layouts/footer.php'; ?>