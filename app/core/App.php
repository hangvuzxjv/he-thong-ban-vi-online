<?php
class App {
    protected $folder = 'client';
    protected $controller = 'HomeController';
    protected $method = 'index';
    protected $params = [];

    public function __construct() {
        $url = $this->parseUrl();
        $requiresAdmin = isset($url[0]) && strtolower($url[0]) === 'admin';
        $requiresLogin = isset($url[0]) && strtolower($url[0]) === 'account';

        if (isset($url[0]) && in_array(strtolower($url[0]), ['login', 'register', 'logout'], true)) {
            $url = ['auth', strtolower($url[0])];
        }

        if ($requiresAdmin) {
            (new Controller())->requireAdmin();
        } elseif ($requiresLogin) {
            (new Controller())->requireLogin();
        }

        // Kiểm tra nếu URL bắt đầu bằng 'admin'
        if (isset($url[0]) && strtolower($url[0]) === 'admin') {
            $this->folder = 'admin';
            $this->controller = 'DashboardController';
            unset($url[0]);
            $url = array_values($url);
        }

        // Xác định tên Controller
        if (isset($url[0])) {
            $controllerName = ucfirst($url[0]) . 'Controller';
            $controllerPath = APP_ROOT . '/controllers/' . $this->folder . '/' . $controllerName . '.php';
            if (file_exists($controllerPath)) {
                $this->controller = $controllerName;
                unset($url[0]);
                $url = array_values($url);
            }
        }

        $targetControllerFile = APP_ROOT . '/controllers/' . $this->folder . '/' . $this->controller . '.php';
        if (!file_exists($targetControllerFile)) {
            die("Không tìm thấy Controller: " . $this->folder . "/" . $this->controller);
        }

        require_once $targetControllerFile;
        $this->controller = new $this->controller;

        // Xác định Method (Action)
        if (isset($url[0])) {
            if (method_exists($this->controller, $url[0])) {
                $this->method = $url[0];
                unset($url[0]);
                $url = array_values($url);
            }
        }

        // Lấy các tham số còn lại
        $this->params = $url ? array_values($url) : [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->controller->verifyCsrfToken();
        }

        call_user_func_array([$this->controller, $this->method], $this->params);
    }

    public function parseUrl() {
        if (isset($_GET['url'])) {
            return explode('/', filter_var(rtrim($_GET['url'], '/'), FILTER_SANITIZE_URL));
        }
        return [];
    }
}