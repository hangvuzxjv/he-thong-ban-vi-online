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
        if (strpos($view, 'client/') === 0
            && isset($_SESSION['user'])
            && !isset($_SESSION['user']['wishlist_count'])) {
            $wishlistModel = $this->model('WishlistModel');
            $_SESSION['user']['wishlist_count'] = $wishlistModel->countActiveByUser($_SESSION['user']['id']);
        }
        extract($data);
        $viewPath = APP_ROOT . '/views/' . $view . '.php';
        if (file_exists($viewPath)) {
            require_once $viewPath;
        } else {
            die("Không tìm thấy View: " . $view);
        }
    }

    public function redirect($url) {
        header("Location: " . BASE_URL . '/' . ltrim($url, '/'));
        exit();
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

    public function verifyCsrfToken() {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            exit('CSRF token không hợp lệ.');
        }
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