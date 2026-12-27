<?php
class Controller {
    private $activityLoggerModel;

    public function model($model) {
        $modelPath = APP_ROOT . '/models/' . $model . '.php';
        if (file_exists($modelPath)) {
            require_once $modelPath;
            return new $model();
        }
        die("Không tìm thấy Model: " . $model);
    }

    public function view($view, $data = []) {
        $data['csrfToken'] = $this->csrfToken();
        if (strpos($view, 'client/') === 0) {
            $checkoutPath = $this->internalRoutePath('cart/checkout');
            $checkoutRedirect = rawurlencode($checkoutPath);
            $data['checkoutAuthUrls'] = [
                'login' => BASE_URL . '/auth/login?redirect=' . $checkoutRedirect,
                'register' => BASE_URL . '/auth/register?redirect=' . $checkoutRedirect
            ];
            $paymentSettingsModel = $this->model('PaymentSettingsModel');
            $configuredChat = $paymentSettingsModel->getCustomerChatSettings();
            $data['tawkChat'] = [
                'configured' => $configuredChat['enabled'],
                'enabled' => false,
                'property_id' => '',
                'widget_id' => '',
                'customer' => null,
                'secure_hash' => '',
                'login_url' => ''
            ];

            if ($configuredChat['enabled']) {
                if (!isset($_SESSION['user'])) {
                    $data['tawkChat']['login_url'] = BASE_URL . '/auth/login?redirect='
                        . rawurlencode($this->currentInternalRequestUri());
                } elseif (is_array($_SESSION['user'])
                    && in_array($_SESSION['user']['role'] ?? '', ['client', 'customer'], true)) {
                    $userId = filter_var(
                        $_SESSION['user']['id'] ?? null,
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );
                    if ($userId !== false) {
                        $identity = $this->model('ClientUserModel')->getActiveChatIdentity($userId);
                        if ($identity) {
                            $data['tawkChat']['enabled'] = true;
                            $data['tawkChat']['property_id'] = $configuredChat['property_id'];
                            $data['tawkChat']['widget_id'] = $configuredChat['widget_id'];
                            $data['tawkChat']['customer'] = [
                                'name' => $identity['name'],
                                'email' => $identity['email']
                            ];
                            $data['tawkChat']['secure_hash'] =
                                $paymentSettingsModel->getCustomerChatSecureHash($identity['email']);
                        }
                    }
                }
            }
        }
        if (strpos($view, 'client/') === 0 && isset($_SESSION['user'])) {
            $wishlistModel = $this->model('WishlistModel');
            $_SESSION['user']['wishlist_count'] = $wishlistModel->countByUser($_SESSION['user']['id']);
        }
        extract($data);
        $viewPath = APP_ROOT . '/views/' . $view . '.php';
        if (file_exists($viewPath)) {
            require_once $viewPath;
        } else {
            die("Không tìm thấy View: " . $view);
        }
    }

    protected function internalRoutePath($route) {
        $basePath = parse_url(BASE_URL, PHP_URL_PATH);
        $basePath = is_string($basePath) ? $basePath : '';
        return '/' . trim(rtrim($basePath, '/') . '/' . ltrim((string)$route, '/'), '/');
    }

    public function redirect($url) {
        header("Location: " . BASE_URL . '/' . ltrim($url, '/'));
        exit();
    }

    private function currentInternalRequestUri() {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (!is_string($uri)
            || $uri === ''
            || $uri[0] !== '/'
            || strncmp($uri, '//', 2) === 0
            || strpos($uri, '\\') !== false
            || preg_match('/[\x00-\x20\x7f]/', $uri)) {
            return '/';
        }

        $parts = parse_url($uri);
        $path = is_array($parts) ? rawurldecode($parts['path'] ?? '') : '';
        if (!is_array($parts)
            || isset($parts['scheme'])
            || isset($parts['host'])
            || $path === ''
            || $path[0] !== '/'
            || strncmp($path, '//', 2) === 0
            || strpos($path, '\\') !== false
            || preg_match('/[\x00-\x20\x7f]/', $path)) {
            return '/';
        }
        return $uri;
    }

    public function requireLogin() {
        if (!isset($_SESSION['user'])) {
            $this->redirect('login');
        }
    }

    public function requireAdmin() {
        $this->requireLogin();
        if ($_SESSION['user']['role'] !== 'admin') {
            $this->redirect('');
        }
    }

    public function csrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public function verifyCsrfToken($cartAddRequest = false) {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            $this->handleCsrfFailure((bool)$cartAddRequest);
        }
    }

    protected function handleCsrfFailure($cartAddRequest) {
        exit('CSRF token không hợp lệ.');
    }

    protected function expectsJsonResponse() {
        $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        if (is_string($requestedWith) && strcasecmp($requestedWith, 'XMLHttpRequest') === 0) {
            return true;
        }

        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        return is_string($accept) && stripos($accept, 'application/json') !== false;
    }

    public function requirePost() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Phương thức không được hỗ trợ.');
        }
    }

    protected function logActivity($action, $objectType, $objectId, $oldValues = null, $newValues = null, $actorOverride = null) {
        $actor = is_array($actorOverride)
            ? $actorOverride
            : ($_SESSION['user'] ?? []);
        $actorId = filter_var($actor['id'] ?? null, FILTER_VALIDATE_INT);
        $actorId = $actorId !== false && $actorId > 0 ? $actorId : null;
        $actorRole = $actor['role'] ?? 'guest';
        if (!is_string($actorRole) || !in_array($actorRole, ['admin', 'customer', 'client'], true)) {
            $actorRole = 'guest';
        }

        $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $ipAddress = is_string($remoteAddress) && filter_var($remoteAddress, FILTER_VALIDATE_IP)
            ? $remoteAddress
            : null;

        if ($this->activityLoggerModel === null) {
            $this->activityLoggerModel = $this->model('ActivityLogModel');
        }

        return $this->activityLoggerModel->record(
            $actorId,
            $actorRole,
            $action,
            $objectType,
            is_scalar($objectId) ? (string)$objectId : null,
            $oldValues,
            $newValues,
            $ipAddress
        );
    }

    protected function queryString($key) {
        $value = $_GET[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    protected function currentPage() {
        $page = filter_var($this->queryString('page'), FILTER_VALIDATE_INT);
        return $page !== false && $page > 0 ? $page : 1;
    }
}