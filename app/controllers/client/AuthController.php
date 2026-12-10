<?php
class AuthController extends Controller {
    private $userModel;

    public function __construct() {
        $this->userModel = $this->model('ClientUserModel');
    }

    public function login() {
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $emailInput = $_POST['email'] ?? '';
            $passwordInput = $_POST['password'] ?? '';
            $email = is_string($emailInput) ? trim($emailInput) : '';
            $password = is_string($passwordInput) ? $passwordInput : '';

            $user = $this->userModel->findByEmail($email);
            if ($user && password_verify($password, $user['password'])) {
                if ((int)$user['status'] === 0) {
                    $error = 'Tài khoản của bạn đã bị khóa bởi quản trị viên.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id' => $user['id'],
                        'name' => $user['fullname'],
                        'email' => $user['email'],
                        'role' => $user['role']
                    ];
                    $this->redirect($user['role'] === 'admin' ? 'admin' : '');
                }
            } else {
                $error = 'Email hoặc mật khẩu không chính xác.';
            }
        }

        $this->view('client/auth/login', [
            'title' => 'Đăng nhập tài khoản',
            'error' => htmlspecialchars($error, ENT_QUOTES, 'UTF-8')
        ]);
    }

    public function register() {
        $error = '';
        $oldInput = [
            'fullname' => '',
            'email' => '',
            'phone' => ''
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nameInput = $_POST['name'] ?? $_POST['fullname'] ?? '';
            $emailInput = $_POST['email'] ?? '';
            $passwordInput = $_POST['password'] ?? '';
            $confirmInput = $_POST['confirm_password'] ?? $_POST['password_confirmation'] ?? '';
            $phoneInput = $_POST['phone'] ?? '';
            $fullname = is_string($nameInput) ? trim($nameInput) : '';
            $email = is_string($emailInput) ? trim($emailInput) : '';
            $password = is_string($passwordInput) ? $passwordInput : '';
            $confirmPassword = is_string($confirmInput) ? $confirmInput : '';
            $phone = is_string($phoneInput) ? trim($phoneInput) : '';
            $oldInput = [
                'fullname' => $fullname,
                'email' => $email,
                'phone' => $phone
            ];

            if ($fullname === '') {
                $error = 'Vui lòng nhập họ và tên.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Email không hợp lệ.';
            } elseif (strlen($password) < 6) {
                $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
            } elseif ($password !== $confirmPassword) {
                $error = 'Mật khẩu nhập lại không khớp.';
            } elseif ($this->userModel->findByEmail($email)) {
                $error = 'Email này đã được sử dụng.';
            } else {
                try {
                    $this->userModel->register($fullname, $email, $password, $phone);
                    $this->redirect('login');
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000' || (int)($e->errorInfo[1] ?? 0) !== 1062) {
                        throw $e;
                    }
                    $error = 'Email này đã được sử dụng.';
                }
            }
        }

        $this->view('client/auth/register', [
            'title' => 'Đăng ký thành viên',
            'error' => htmlspecialchars($error, ENT_QUOTES, 'UTF-8'),
            'oldInput' => $oldInput
        ]);
    }

    public function logout() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            exit();
        }

        unset($_SESSION['user']);
        session_regenerate_id(true);
        $this->redirect('');
    }
}