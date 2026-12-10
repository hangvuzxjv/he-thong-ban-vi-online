<?php
class Controller {
    public function model($model) {
        $modelPath = APP_ROOT . '/models/' . $model . '.php';
        if (file_exists($modelPath)) {
            require_once $modelPath;
            return new $model();
        }
        die("Không tìm thấy Model: " . $model);
    }

    public function view($view, $data = []) {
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
}