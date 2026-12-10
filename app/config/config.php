<?php
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/he-thong-ban-vi-online');
}
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}
if (!defined('PUBLIC_ROOT')) {
    define('PUBLIC_ROOT', dirname(APP_ROOT) . '/public');
}

// Cấu hình kết nối MySQL (Laragon)
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_NAME')) define('DB_NAME', 'shop_ban_vi');
if (!defined('BRAND_NAME')) define('BRAND_NAME', 'Thư Vũ Store');
if (!defined('BRAND_TAGLINE')) define('BRAND_TAGLINE', 'Da thật. Dấu riêng.');
if (!defined('BANK_TRANSFER_DETAILS')) {
    define('BANK_TRANSFER_DETAILS', [
        'bank_name' => '',
        'account_name' => '',
        'account_number' => ''
    ]);
}

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}