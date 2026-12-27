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
        $redirect = $this->safeInternalRedirect(
            $_POST['redirect'] ?? $_GET['redirect'] ?? ''
        );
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
                    if ((int)$user['status'] !== 1) {
                        $error = 'Tài khoản của bạn chưa được kích hoạt hoặc đã bị khóa.';
                    } else {
                        $preservedCart = is_array($_SESSION['cart'] ?? null)
                            ? $_SESSION['cart']
                            : null;

                        if (!session_regenerate_id(true)) {
                            throw new RuntimeException('Không thể thay mới phiên đăng nhập.');
                        }
                        $_SESSION = [];
                        if ($preservedCart !== null) {
                            $_SESSION['cart'] = $preservedCart;
                        }
                        $_SESSION['user'] = [
                            'id' => $user['id'],
                            'name' => $user['fullname'],
                            'email' => $user['email'],
                            'role' => $user['role']
                        ];
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                        if ($user['role'] === 'admin') {
                            $this->redirect('admin');
                        }
                        if ($redirect !== '') {
                            header('Location: ' . $redirect);
                            exit();
                        }
                        $this->redirect('');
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
            'error' => $error,
            'redirect' => $redirect
        ]);
    }

    private function safeInternalRedirect($value) {
        if (!is_string($value)) {
            return '';
        }
        $value = trim($value);
        if ($value === ''
            || $value[0] !== '/'
            || strncmp($value, '//', 2) === 0
            || strpos($value, '\\') !== false
            || preg_match('/[\x00-\x20\x7f]/', $value)) {
            return '';
        }

        $parts = parse_url($value);
        $path = is_array($parts) ? rawurldecode($parts['path'] ?? '') : '';
        if (!is_array($parts)
            || isset($parts['scheme'])
            || isset($parts['host'])
            || $path === ''
            || $path[0] !== '/'
            || strncmp($path, '//', 2) === 0
            || strpos($path, '\\') !== false
            || preg_match('/[\x00-\x20\x7f]/', $path)) {
            return '';
        }
        return $value;
    }

    public function register() {
        $error = '';
        $redirect = $this->safeInternalRedirect(
            $_POST['redirect'] ?? $_GET['redirect'] ?? ''
        );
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
            $phone = is_string($phoneInput) ? OrderFlow::phone($phoneInput) : '';
            $oldInput = [
                'fullname' => $fullname,
                'email' => $email,
                'phone' => $phone
            ];

            if (!$phone) { $error='Vui lòng nhập số di động Việt Nam hợp lệ.'; } elseif ($fullname === '') {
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
                    if ($redirect !== '') {
                        header('Location: ' . BASE_URL . '/auth/login?redirect=' . rawurlencode($redirect));
                        exit();
                    }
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
            'oldInput' => $oldInput,
            'redirect' => $redirect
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

        $user = $_SESSION['user'] ?? null;
        if (is_array($user) && isset($user['id'])) {
            $this->logActivity('auth.logout', 'user', (int)$user['id']);
        }

        $_SESSION = [];
        $cookieName = session_name();
        $cookieParams = session_get_cookie_params();
        $cookieOptions = [
            'expires' => time() - 42000,
            'path' => $cookieParams['path'],
            'secure' => $cookieParams['secure'],
            'httponly' => $cookieParams['httponly']
        ];
        if ($cookieParams['domain'] !== '') {
            $cookieOptions['domain'] = $cookieParams['domain'];
        }
        if (!empty($cookieParams['samesite'])) {
            $cookieOptions['samesite'] = $cookieParams['samesite'];
        }
        if (!setcookie($cookieName, '', $cookieOptions)) {
            throw new RuntimeException('Không thể xóa cookie phiên đăng nhập.');
        }
        if (!session_destroy()) {
            throw new RuntimeException('Không thể hủy phiên đăng nhập hiện tại.');
        }

        unset($_COOKIE[$cookieName]);
        session_id('');
        if (!session_start()) {
            throw new RuntimeException('Không thể tạo phiên đăng nhập mới.');
        }
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Không thể thay mới mã phiên đăng nhập.');
        }
        $this->csrfToken();
        $this->redirect('');
    }
}
