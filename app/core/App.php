<?php
class App {
    protected $folder = 'client';
    protected $controller = 'HomeController';
    protected $method = 'index';
    protected $params = [];

    public function __construct() {
        $url = $this->parseUrl();

        if (isset($url[0]) && strtolower($url[0]) === 'admin') {
            $this->folder = 'admin';
            $this->controller = 'DashboardController';
            unset($url[0]);
            $url = array_values($url);
        }

        if (isset($url[0])) {
            $controllerName = ucfirst($url[0]) . 'Controller';
            if (file_exists(APP_ROOT . "/controllers/{$this->folder}/{$controllerName}.php")) {
                $this->controller = $controllerName;
                unset($url[0]);
            }
        }

        $controllerFile = APP_ROOT . "/controllers/{$this->folder}/{$this->controller}.php";
        if (!file_exists($controllerFile)) {
            die("Trang không tồn tại (Controller {$this->folder}/{$this->controller} chưa được tạo).");
        }

        require_once $controllerFile;
        $this->controller = new $this->controller;

        if (isset($url[1])) {
            if (method_exists($this->controller, $url[1])) {
                $this->method = $url[1];
                unset($url[1]);
            }
        }

        $this->params = $url ? array_values($url) : [];
        call_user_func_array([$this->controller, $this->method], $this->params);
    }

    private function parseUrl() {
        if (isset($_GET['url'])) {
            return explode('/', filter_var(rtrim($_GET['url'], '/'), FILTER_SANITIZE_URL));
        }
        return [];
    }
}
