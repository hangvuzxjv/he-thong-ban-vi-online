<?php
class AuthController extends Controller {
    private $userModel;
    private const LOGIN_ATTEMPT_LIMIT = 5;
    private const LOGIN_ATTEMPT_WINDOW = 900;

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

            $attemptKey = hash('sha256', strtolower($email) . "\0" . ($_SERVER['REMOTE_ADDR'] ?? ''));
            $now = time();
            if (!isset($_SESSION['login_attempts']) || !is_array($_SESSION['login_attempts'])) {
                $_SESSION['login_attempts'] = [];
            }

            $attempts = $_SESSION['login_attempts'][$attemptKey] ?? [];
            $attempts = is_array($attempts)
                ? array_values(array_filter($attempts, static function ($attempt) use ($now) {
                    return is_int($attempt) && $attempt > $now - self::LOGIN_ATTEMPT_WINDOW;
                }))
                : [];

            if (count($attempts) >= self::LOGIN_ATTEMPT_LIMIT) {
                $remainingMinutes = (int)ceil((self::LOGIN_ATTEMPT_WINDOW - ($now - $attempts[0])) / 60);
                $error = 'Đăng nhập tạm thời bị khóa do nhập sai quá nhiều lần. Vui lòng thử lại sau '
                    . max(1, $remainingMinutes) . ' phút.';
            } else {
                $user = $this->userModel->findByEmail($email);
                if ($user && password_verify($password, $user['password'])) {
                    unset($_SESSION['login_attempts'][$attemptKey]);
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
                    $attempts[] = $now;
                    $_SESSION['login_attempts'][$attemptKey] = $attempts;
                    if (count($attempts) >= self::LOGIN_ATTEMPT_LIMIT) {
                        $error = 'Đăng nhập tạm thời bị khóa do nhập sai quá nhiều lần. Vui lòng thử lại sau '
                            . max(1, (int)ceil(self::LOGIN_ATTEMPT_WINDOW / 60)) . ' phút.';
                    } else {
                        $remainingAttempts = self::LOGIN_ATTEMPT_LIMIT - count($attempts);
                        $error = 'Email hoặc mật khẩu không chính xác. Bạn còn '
                            . $remainingAttempts . ' lần thử trước khi bị khóa tạm thời.';
                    }
                }
            }
        }

        $this->view('client/auth/login', [
            'title' => 'Đăng nhập tài khoản',
            'error' => $error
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
                    $userId = $this->userModel->register($fullname, $email, $password, $phone);
                    $this->logActivity('user.registered', 'user', $userId, null, [
                        'fullname' => $fullname,
                        'email' => $email,
                        'phone' => $phone,
                        'role' => 'customer',
                        'status' => 1
                    ], ['id' => $userId, 'role' => 'customer']);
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
            'error' => $error,
            'oldInput' => $oldInput
        ]);
    }

    public function forgot() {
        $error = '';
        $message = '';
        $resetLink = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $emailInput = $_POST['email'] ?? '';
            $email = is_string($emailInput) ? trim($emailInput) : '';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Vui lòng nhập email hợp lệ.';
            } else {
                $message = 'Nếu email đã đăng ký, bạn có thể đặt lại mật khẩu bằng liên kết bên dưới.';
                $user = $this->userModel->findByEmail($email);
                if ($user && in_array($user['role'], ['client', 'customer'], true)) {
                    $token = bin2hex(random_bytes(32));
                    $this->userModel->createPasswordResetToken(
                        $user['id'],
                        hash('sha256', $token)
                    );
                    $this->logActivity('auth.password_reset_requested', 'user', $user['id']);
                    $resetLink = BASE_URL . '/auth/reset?token=' . rawurlencode($token);
                }
            }
        }

        $this->view('client/auth/forgot', [
            'title' => 'Quên mật khẩu',
            'error' => $error,
            'message' => $message,
            'resetLink' => $resetLink
        ]);
    }

    public function reset() {
        $tokenInput = $_SERVER['REQUEST_METHOD'] === 'POST'
            ? ($_POST['token'] ?? '')
            : ($_GET['token'] ?? '');
        $token = is_string($tokenInput) ? $tokenInput : '';
        $tokenIsValidFormat = preg_match('/\A[a-f0-9]{64}\z/', $token) === 1;
        $tokenHash = $tokenIsValidFormat ? hash('sha256', $token) : '';
        $resetUser = $tokenHash !== '' ? $this->userModel->findValidPasswordReset($tokenHash) : false;
        $resetAvailable = (bool)$resetUser;
        $error = '';
        $success = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $newPasswordInput = $_POST['new_password'] ?? '';
            $confirmPasswordInput = $_POST['confirm_password'] ?? '';
            $newPassword = is_string($newPasswordInput) ? $newPasswordInput : '';
            $confirmPassword = is_string($confirmPasswordInput) ? $confirmPasswordInput : '';

            if (!$resetAvailable) {
                $error = 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.';
            } elseif (strlen($newPassword) < 6) {
                $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'Mật khẩu nhập lại không khớp.';
            } elseif ($this->userModel->resetPassword($tokenHash, $newPassword)) {
                $this->logActivity('user.password_reset', 'user', $resetUser['user_id']);
                $success = 'Đặt lại mật khẩu thành công. Bạn có thể đăng nhập bằng mật khẩu mới.';
                $resetAvailable = false;
            } else {
                $error = 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.';
                $resetAvailable = false;
            }
        }

        $this->view('client/auth/reset', [
            'title' => 'Đặt lại mật khẩu',
            'token' => $token,
            'resetAvailable' => $resetAvailable,
            'error' => $error,
            'success' => $success
        ]);
    }

    public function logout() {
        $this->requirePost();

        unset($_SESSION['user']);
        session_regenerate_id(true);
        $this->redirect('');
    }
}