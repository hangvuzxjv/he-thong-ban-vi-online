<?php
class AccountController extends Controller {
    private $userModel;

    public function __construct() {
        $this->userModel = $this->model('ClientUserModel');
    }

    public function orders() {
        $status = $this->queryString('status');
        if (!in_array($status, array_keys(OrderFlow::STATES), true)) {
            $status = '';
        }
        $result = $this->userModel->getOrdersByUser(
            $_SESSION['user']['id'],
            $status,
            $this->currentPage(),
            10
        );
        $orders = $result['items'];
        $previews = $this->userModel->getOrderPreviews(array_column($orders, 'id'));
        $previewsByOrder = [];
        foreach ($previews as $preview) {
            if (count($previewsByOrder[$preview['order_id']] ?? []) < 3) {
                $previewsByOrder[$preview['order_id']][] = $preview['thumbnail'];
            }
        }
        foreach ($orders as &$order) {
            $order['preview_images'] = $previewsByOrder[$order['id']] ?? [];
        }
        unset($order);

        $notice = $_SESSION['order_notice'] ?? '';
        unset($_SESSION['order_notice']);
        $this->view('client/account/orders', [
            'title' => 'Lịch sử đơn hàng của tôi',
            'orders' => $orders,
            'notice' => $notice,
            'pagination' => $result['pagination'],
            'selectedStatus' => $status,
            'accountSection' => 'orders'
        ]);
    }

    public function orderDetail($id) {
        $orderId = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);
        if ($orderId === false) {
            http_response_code(404);
            $this->view('client/errors/404', ['title' => 'Không tìm thấy đơn hàng']);
            return;
        }

        $isGuestOrder = !empty($_SESSION['guest_orders'][$orderId]);
        $order = isset($_SESSION['user']['id'])
            ? $this->userModel->getOrderByIdForUser($orderId, $_SESSION['user']['id'])
            : null;
        if (!$order && $isGuestOrder) {
            $order = $this->userModel->getGuestOrderById($orderId);
        }
        if (!$order) {
            http_response_code(404);
            $this->view('client/errors/404', ['title' => 'Không tìm thấy đơn hàng']);
            return;
        }

        $workflow=$this->model('OrderModel');
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            $this->requirePost();
            try {
                $workflow->updateStatus($orderId,'request_cancel',(int)($_SESSION['user']['id']??0),$_POST,true);
                $_SESSION['order_notice']='Đã gửi yêu cầu hủy.';
            } catch (DomainException $e) { $_SESSION['order_notice']=$e->getMessage(); }
            $this->redirect('account/orders');
            return;
        }
        $details = $this->userModel->getOrderDetails($orderId);
        $subtotal = 0;
        foreach ($details as $item) {
            $subtotal += (int)$item['price'] * (int)$item['quantity'];
        }
        $paymentSettings = null;
        if ($order['payment_method'] === 'QR_PAY'
            && $order['payment_status'] === 'unpaid'
            && in_array($order['status'], ['pending', 'confirmed'], true)) {
            $paymentSettings = $this->model('PaymentSettingsModel')->getPublicQrSettings();
        }

        $this->view('client/account/order-detail', [
            'title' => 'Chi tiết đơn hàng #' . $orderId,
            'order' => $order,
            'details' => $details,
            'subtotal' => $subtotal,
            'paymentSettings' => $paymentSettings,
            'canCancel' => !$isGuestOrder && $order['status'] === 'pending' && in_array($order['payment_status'],['unpaid','paid'],true),
            'canRetryVnpay' => $order['payment_method'] === 'VNPAY'
                && $order['payment_status'] === 'unpaid'
                && in_array($order['status'], ['pending', 'confirmed'], true),
            'isGuestOrder' => $isGuestOrder,'flow'=>$workflow->flow($orderId),'events'=>$workflow->timeline($orderId),
            'accountSection' => 'orders'
        ]);
    }

    public function reorder($id) {
        $this->requirePost();
        $orderId = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);
        if ($orderId === false) {
            http_response_code(404);
            $this->view('client/errors/404', ['title' => 'Không tìm thấy đơn hàng']);
            return;
        }

        $userId = $_SESSION['user']['id'];
        if (!$this->userModel->getOrderByIdForUser($orderId, $userId)) {
            http_response_code(404);
            $this->view('client/errors/404', ['title' => 'Không tìm thấy đơn hàng']);
            return;
        }

        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $addedQuantity = 0;
        $skippedItems = 0;
        foreach ($this->userModel->getReorderItemsForUser($orderId, $userId) as $item) {
            $variantId = (int)$item['variant_id'];
            $inCart = 0;
            foreach ($_SESSION['cart'] as $cartItem) {
                if (is_array($cartItem) && (int)($cartItem['variant_id'] ?? 0) === $variantId) {
                    $inCart += max(0, (int)($cartItem['quantity'] ?? 0));
                }
            }

            $available = max(0, (int)$item['stock_quantity'] - $inCart);
            $quantity = min(max(0, (int)$item['quantity']), $available);
            if ($quantity === 0) {
                $skippedItems++;
                continue;
            }

            $customNote = is_string($item['custom_note']) ? $item['custom_note'] : '';
            $key = $variantId . '_' . md5($customNote);
            $price = $item['sale_price'] ?: $item['price'];
            if (isset($_SESSION['cart'][$key])) {
                $_SESSION['cart'][$key]['quantity'] += $quantity;
            } else {
                $_SESSION['cart'][$key] = [
                    'key' => $key,
                    'variant_id' => $variantId,
                    'product_name' => $item['product_name'],
                    'color_name' => $item['color_name'],
                    'thumbnail' => $item['thumbnail'],
                    'price' => $price,
                    'quantity' => $quantity,
                    'custom_note' => $customNote
                ];
            }
            $addedQuantity += $quantity;
        }

        $_SESSION['order_notice'] = $addedQuantity > 0
            ? 'Đã thêm ' . $addedQuantity . ' sản phẩm còn hàng vào giỏ.'
                . ($skippedItems > 0 ? ' Một số sản phẩm không còn đủ tồn kho nên đã bỏ qua.' : '')
            : 'Các sản phẩm trong đơn này hiện không còn hàng để mua lại.';
        $this->redirect('account/orders');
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
            'notice' => $notice,
            'accountSection' => 'wishlist'
        ]);
    }

    public function profile() {
        $profile = $this->userModel->getProfile($_SESSION['user']['id']);
        if (!$profile) {
            unset($_SESSION['user']);
            $this->redirect('login');
        }
        $originalProfile = $profile;
        $antiFraud = $this->model('AntiFraudModel');
        $reputationSummary = $antiFraud->getCustomerSummary($_SESSION['user']['id']);
        $reputationHistory = $antiFraud->queryAll(
            'SELECT event_type, points_before, points_after, points_delta, reason, is_undone, created_at
             FROM reputation_logs
             WHERE user_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT 20',
            [$_SESSION['user']['id']]
        );

        $error = '';
        $success = $_SESSION['profile_success'] ?? '';
        $passwordError = $_SESSION['password_error'] ?? '';
        $passwordSuccess = $_SESSION['password_success'] ?? '';
        unset($_SESSION['profile_success']);
        unset($_SESSION['password_error'], $_SESSION['password_success']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (array_key_exists('new_password', $_POST)
                || array_key_exists('current_password', $_POST)
                || array_key_exists('confirm_password', $_POST)) {
                $this->changePassword();
            }

            $fullnameInput = $_POST['fullname'] ?? '';
            $phoneInput = $_POST['phone'] ?? '';
            $addressInput = $_POST['address'] ?? '';
            $fullname = is_string($fullnameInput) ? trim($fullnameInput) : '';
            $phone = is_string($phoneInput) ? OrderFlow::phone($phoneInput) : '';
            $address = is_string($addressInput) ? trim($addressInput) : '';
            $profile['fullname'] = $fullname;
            $profile['phone'] = $phone;
            $profile['address'] = $address;
            $fullnameLength = preg_match_all('/./us', $fullname);
            $phoneLength = preg_match_all('/./us', $phone);

            if (!$phone) { $error='Vui lòng nhập số di động Việt Nam hợp lệ.'; } elseif ($fullname === '') {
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
                $this->redirect('account/profile#personal-information');
            }
        }

        $this->view('client/account/profile', [
            'title' => 'Hồ sơ cá nhân',
            'profile' => $profile,
            'error' => $error,
            'success' => $success,
            'passwordError' => $passwordError,
            'passwordSuccess' => $passwordSuccess,
            'reputationSummary' => $reputationSummary,
            'reputationHistory' => $reputationHistory,
            'accountSection' => 'profile'
        ]);
    }

    public function password() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->changePassword();
        }

        $this->redirect('account/profile#password');
    }

    private function changePassword() {
        $currentPasswordInput = $_POST['current_password'] ?? '';
        $newPasswordInput = $_POST['new_password'] ?? '';
        $confirmPasswordInput = $_POST['confirm_password'] ?? '';
        $currentPassword = is_string($currentPasswordInput) ? $currentPasswordInput : '';
        $newPassword = is_string($newPasswordInput) ? $newPasswordInput : '';
        $confirmPassword = is_string($confirmPasswordInput) ? $confirmPasswordInput : '';
        $error = '';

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
                unset($_SESSION['password_error']);
                $this->redirect('account/profile#password');
            }
        }

        unset($_SESSION['password_success']);
        $_SESSION['password_error'] = $error;
        $this->redirect('account/profile#password');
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
