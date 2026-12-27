<?php
$accountSection = $accountSection ?? '';
$accountNavigationItems = [
    'profile' => ['Hồ sơ', BASE_URL . '/account/profile'],
    'wishlist' => ['Yêu thích', BASE_URL . '/account/wishlist'],
    'orders' => ['Đơn hàng', BASE_URL . '/account/orders']
];
?>
<nav class="account-section-nav" aria-label="Điều hướng tài khoản">
    <?php foreach ($accountNavigationItems as $section => [$label, $url]): ?>
        <a href="<?= e($url) ?>"
           <?= $accountSection === $section ? 'aria-current="page"' : '' ?>
           class="<?= $accountSection === $section ? 'is-active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
