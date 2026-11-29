<?php
class AuthController extends Controller {
    private $userModel;

    public function __construct() {
        $this->userModel = $this->model('ClientUserModel');
    }

    public function login() {
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email']);
            $password = $_POST['password'];

            $user = $this->userModel->findByEmail($email);
            if ($user && (password_verify($password, $user['password']) || md5($password) === $user['password'] || $password === $user['password'])) {
                if ($user['status'] == 0) {
                    $error = 'Tài khoản của bạn đã bị khóa bởi quản trị viên.';
                } else {
                    $_SESSION['user'] = [
                        'id' => $user['id'],
                        'fullname' => $user['fullname'],
                        'email' => $user['email'],
                        'phone' => $user['phone'],
                        'role' => $user['role']
                    ];
                    if ($user['role'] === 'admin') {
                        $this->redirect('admin/dashboard');
                    } else {
                        $this->redirect('');
                    }
                }
            } else {
                $error = 'Email hoặc mật khẩu không chính xác.';
            }
        }

        $this->view('client/auth/login', [
            'title' => 'Đăng nhập tài khoản',
            'error' => $error
        ]);
    }

    public function register() {
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $fullname = trim($_POST['fullname']);
            $email = trim($_POST['email']);
            $phone = trim($_POST['phone']);
            $password = $_POST['password'];

            if ($this->userModel->findByEmail($email)) {
                $error = 'Email này đã được sử dụng.';
            } else {
                $this->userModel->register($fullname, $email, $password, $phone);
                $this->redirect('auth/login');
            }
        }

        $this->view('client/auth/register', [
            'title' => 'Đăng ký thành viên',
            'error' => $error
        ]);
    }

    public function logout() {
        unset($_SESSION['user']);
        $this->redirect('');
    }
}