<?php
class AccountController extends Controller {
    private $userModel;

    public function __construct() {
        $this->userModel = $this->model('ClientUserModel');
    }

    public function orders() {
        $orders = $this->userModel->getOrdersByUser($_SESSION['user']['id']);
        foreach ($orders as &$o) {
            $o['items'] = $this->userModel->getOrderDetails($o['id']);
        }
        unset($o);

        $notice = $_SESSION['order_notice'] ?? '';
        unset($_SESSION['order_notice']);
        $paymentSettings = $this->model('PaymentSettingsModel')->getPublicQrSettings();
        $this->view('client/account/orders', [
            'title' => 'Lịch sử đơn hàng của tôi',
            'orders' => $orders,
            'notice' => $notice,
            'paymentSettings' => $paymentSettings,
            'bankTransferDetails' => BANK_TRANSFER_DETAILS
        ]);
    }

    public function wishlist() {
        $wishlistModel = $this->model('WishlistModel');
        $userId = $_SESSION['user']['id'];
        $products = $wishlistModel->getProductsByUser($userId);
        $_SESSION['user']['wishlist_count'] = count($products);
        $notice = $_SESSION['wishlist_notice'] ?? '';
        unset($_SESSION['wishlist_notice']);

        $this->view('client/account/wishlist', [
            'title' => 'Danh sách yêu thích',
            'products' => $products,
            'notice' => $notice
        ]);
    }

    public function profile() {
        $profile = $this->userModel->getProfile($_SESSION['user']['id']);
        if (!$profile) {
            unset($_SESSION['user']);
            $this->redirect('login');
        }
        $originalProfile = $profile;

        $error = '';
        $success = $_SESSION['profile_success'] ?? '';
        unset($_SESSION['profile_success']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $fullnameInput = $_POST['fullname'] ?? '';
            $phoneInput = $_POST['phone'] ?? '';
            $addressInput = $_POST['address'] ?? '';
            $fullname = is_string($fullnameInput) ? trim($fullnameInput) : '';
            $phone = is_string($phoneInput) ? trim($phoneInput) : '';
            $address = is_string($addressInput) ? trim($addressInput) : '';
            $profile['fullname'] = $fullname;
            $profile['phone'] = $phone;
            $profile['address'] = $address;
            $fullnameLength = preg_match_all('/./us', $fullname);
            $phoneLength = preg_match_all('/./us', $phone);

            if ($fullname === '') {
                $error = 'Vui lòng nhập họ và tên.';
            } elseif ($fullnameLength === false || $fullnameLength > 100
                || $phoneLength === false || $phoneLength > 20) {
                $error = 'Họ tên hoặc số điện thoại quá dài.';
            } else {
                $this->userModel->updateProfile($_SESSION['user']['id'], $fullname, $phone, $address);
                $this->logActivity('user.profile_updated', 'user', $_SESSION['user']['id'], [
                    'fullname' => $originalProfile['fullname'] ?? null,
                    'phone' => $originalProfile['phone'] ?? null,
                    'address' => $originalProfile['address'] ?? null
                ], [
                    'fullname' => $fullname,
                    'phone' => $phone,
                    'address' => $address
                ]);
                $_SESSION['user']['name'] = $fullname;
                $_SESSION['profile_success'] = 'Cập nhật hồ sơ thành công.';
                $this->redirect('account/profile');
            }
        }

        $this->view('client/account/profile', [
            'title' => 'Hồ sơ cá nhân',
            'profile' => $profile,
            'error' => $error,
            'success' => $success
        ]);
    }

    public function password() {
        $error = '';
        $success = $_SESSION['password_success'] ?? '';
        unset($_SESSION['password_success']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $currentPasswordInput = $_POST['current_password'] ?? '';
            $newPasswordInput = $_POST['new_password'] ?? '';
            $confirmPasswordInput = $_POST['confirm_password'] ?? '';
            $currentPassword = is_string($currentPasswordInput) ? $currentPasswordInput : '';
            $newPassword = is_string($newPasswordInput) ? $newPasswordInput : '';
            $confirmPassword = is_string($confirmPasswordInput) ? $confirmPasswordInput : '';

            if ($newPassword === '' || strlen($newPassword) < 6) {
                $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'Mật khẩu nhập lại không khớp.';
            } else {
                $passwordChangeResult = $this->userModel->changePassword(
                    $_SESSION['user']['id'],
                    $currentPassword,
                    $newPassword
                );
                if ($passwordChangeResult === 'same_password') {
                    $error = 'Mật khẩu mới không được trùng với mật khẩu hiện tại.';
                } elseif (!$passwordChangeResult) {
                    $error = 'Mật khẩu hiện tại không chính xác.';
                } else {
                    $this->logActivity('user.password_changed', 'user', $_SESSION['user']['id']);
                    $_SESSION['password_success'] = 'Đổi mật khẩu thành công.';
                    $this->redirect('account/password');
                }
            }
        }

        $this->view('client/account/password', [
            'title' => 'Đổi mật khẩu',
            'error' => $error,
            'success' => $success
        ]);
    }

    public function cancel($id) {
        $this->requirePost();
        $orderModel = $this->model('OrderModel');
        $transition = $orderModel->cancelPendingOrderForUser((int)$id, $_SESSION['user']['id']);
        $cancelled = (bool)$transition;
        if ($transition) {
            $this->logActivity('order.cancelled_by_customer', 'order', (int)$id, $transition['old'], $transition['new']);
        }
        $_SESSION['order_notice'] = $cancelled
            ? 'Đã hủy đơn hàng.'
            : 'Không thể hủy đơn hàng này vì đơn không còn ở trạng thái chờ xác nhận.';
        $this->redirect('account/orders');
    }
}