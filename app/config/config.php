<?php
$localConfig = [];
$serverTimeZone = new DateTimeZone('Asia/Ho_Chi_Minh');
date_default_timezone_set($serverTimeZone->getName());
$localConfigPath = __DIR__ . '/config.local.php';
if (is_file($localConfigPath)) {
    $loadedLocalConfig = require $localConfigPath;
    if (!is_array($loadedLocalConfig)) {
        throw new RuntimeException('app/config/config.local.php phải trả về một mảng cấu hình.');
    }
    $localConfig = $loadedLocalConfig;
}

$isHttpsRequest = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strpos((string)$_SERVER['HTTP_X_FORWARDED_PROTO'], 'https') !== false);
$requestHost = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
$trustedHost = preg_match('/\A(?:[A-Za-z0-9-]+\.)*[A-Za-z0-9-]+\.[A-Za-z]{2,}\z/', $requestHost) === 1
    ? $requestHost
    : 'tvstore.site.je';
$inferredBaseUrl = ($isHttpsRequest ? 'https://' : 'http://') . $trustedHost;

if (!defined('BASE_URL')) {
    define('BASE_URL', rtrim((string)($localConfig['BASE_URL'] ?? $inferredBaseUrl), '/'));
}
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}
if (!defined('PUBLIC_ROOT')) {
    $publicSubdirectory = dirname(APP_ROOT) . '/public';
    define('PUBLIC_ROOT', is_dir($publicSubdirectory) ? $publicSubdirectory : dirname(APP_ROOT));
}

if (!defined('DB_HOST')) define('DB_HOST', (string)($localConfig['DB_HOST'] ?? getenv('DB_HOST') ?: ''));
if (!defined('DB_USER')) define('DB_USER', (string)($localConfig['DB_USER'] ?? getenv('DB_USER') ?: ''));
if (!defined('DB_PASS')) define('DB_PASS', (string)($localConfig['DB_PASS'] ?? getenv('DB_PASS') ?: ''));
if (!defined('DB_NAME')) define('DB_NAME', (string)($localConfig['DB_NAME'] ?? getenv('DB_NAME') ?: ''));
if (!defined('DB_PORT')) define('DB_PORT', (string)($localConfig['DB_PORT'] ?? getenv('DB_PORT') ?: '3306'));
if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', filter_var($localConfig['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN));
}
if (APP_DEBUG) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
}
if (!defined('BRAND_NAME')) define('BRAND_NAME', 'TV Store');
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