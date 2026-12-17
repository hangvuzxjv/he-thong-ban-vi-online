<?php
class CartController extends Controller {
    private $orderModel;

    public function __construct() {
        $this->orderModel = $this->model('ClientOrderModel');
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }

    public function index() {
        $discount = 0;
        $couponCode = '';
        $couponMsg = '';
        $cartError = $_SESSION['cart_error'] ?? '';
        unset($_SESSION['cart_error']);
        $subtotal = 0;

        foreach ($_SESSION['cart'] as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_coupon'])) {
            $previousCoupon = is_array($_SESSION['applied_coupon'] ?? null)
                ? $_SESSION['applied_coupon']
                : null;
            $couponCode = trim($_POST['coupon_code'] ?? '');
            $coupon = $this->orderModel->getValidCoupon($couponCode, $subtotal);
            if ($coupon) {
                $_SESSION['applied_coupon'] = $coupon;
                if ((int)($previousCoupon['id'] ?? 0) !== (int)$coupon['id']) {
                    $this->logActivity('cart.coupon_applied', 'cart_coupon', $coupon['id'],
                        !empty($previousCoupon['id']) ? ['coupon_id' => (int)$previousCoupon['id']] : null,
                        ['coupon_id' => (int)$coupon['id']]
                    );
                }
                $couponMsg = "Áp dụng thành công mã " . $coupon['code'];
            } else {
                unset($_SESSION['applied_coupon']);
                if (!empty($previousCoupon['id'])) {
                    $this->logActivity('cart.coupon_removed', 'cart_coupon', $previousCoupon['id'], [
                        'coupon_id' => (int)$previousCoupon['id']
                    ], null);
                }
                $couponMsg = "Mã giảm giá không hợp lệ hoặc chưa đạt đơn tối thiểu.";
            }
        }

        if (isset($_SESSION['applied_coupon'])) {
            $coupon = $this->orderModel->getValidCoupon($_SESSION['applied_coupon']['code'], $subtotal);
            if ($coupon) {
                $_SESSION['applied_coupon'] = $coupon;
                $discount = $coupon['discount_type'] === 'percent'
                    ? (int)round($subtotal * (float)$coupon['discount_value'] / 100)
                    : (int)$coupon['discount_value'];
                $discount = min($subtotal, max(0, $discount));
            } else {
                $expiredCoupon = $_SESSION['applied_coupon'];
                unset($_SESSION['applied_coupon']);
                $this->logActivity('cart.coupon_removed', 'cart_coupon', $expiredCoupon['id'] ?? null, [
                    'coupon_id' => (int)($expiredCoupon['id'] ?? 0)
                ], null);
                $couponMsg = 'Mã giảm giá không còn hợp lệ hoặc chưa đạt đơn tối thiểu.';
            }
        }

        $total = max(0, $subtotal - $discount);

        $this->view('client/cart/index', [
            'title' => 'Giỏ hàng của bạn',
            'cart' => $_SESSION['cart'],
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'couponMsg' => $couponMsg,
            'cartError' => $cartError
        ]);
    }

    public function add() {
        $addedToCart = false;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $variantId = (int)($_POST['variant_id'] ?? 0);
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));
            $customNote = trim($_POST['custom_note'] ?? '');

            $variant = $this->orderModel->getVariantInfo($variantId);
            $cartQuantity = 0;
            foreach ($_SESSION['cart'] as $item) {
                if ((int)$item['variant_id'] === $variantId) {
                    $cartQuantity += (int)$item['quantity'];
                }
            }

            if ($variant && $cartQuantity + $quantity <= (int)$variant['stock_quantity']) {
                $finalPrice = $variant['sale_price'] ?: $variant['price'];
                $key = $variantId . '_' . md5($customNote);

                if (isset($_SESSION['cart'][$key])) {
                    $oldQuantity = (int)$_SESSION['cart'][$key]['quantity'];
                    $_SESSION['cart'][$key]['quantity'] += $quantity;
                } else {
                    $oldQuantity = 0;
                    $_SESSION['cart'][$key] = [
                        'key' => $key,
                        'variant_id' => $variantId,
                        'product_name' => $variant['product_name'],
                        'color_name' => $variant['color_name'],
                        'thumbnail' => $variant['thumbnail'],
                        'price' => $finalPrice,
                        'quantity' => $quantity,
                        'custom_note' => $customNote
                    ];
                }
                $this->logActivity('cart.item_added', 'cart_item', $variantId, [
                    'quantity' => $oldQuantity
                ], [
                    'quantity' => (int)$_SESSION['cart'][$key]['quantity']
                ]);
                $addedToCart = true;
            } else {
                $_SESSION['cart_error'] = 'Số lượng yêu cầu vượt quá tồn kho hiện có.';
            }
        }
        if ($addedToCart && isset($_POST['buy_now'])) {
            $this->redirect('cart/checkout');
        }
        $this->redirect('cart');
    }

    public function remove($key) {
        $this->requirePost();
        $item = $_SESSION['cart'][$key] ?? null;
        unset($_SESSION['cart'][$key]);
        if (is_array($item)) {
            $this->logActivity('cart.item_removed', 'cart_item', (int)$item['variant_id'], [
                'quantity' => (int)$item['quantity']
            ], [
                'quantity' => 0
            ]);
        }
        $this->redirect('cart');
    }

    public function checkout() {
        if (empty($_SESSION['cart'])) {
            $this->redirect('cart');
        }

        $paymentSettingsModel = $this->model('PaymentSettingsModel');
        $checkoutOptions = $paymentSettingsModel->getCheckoutOptions();
        $paymentOptions = $checkoutOptions['methods'];
        $publicQrSettings = $checkoutOptions['qr'];
        $error = '';
        $enabledMethods = array_keys(array_filter($paymentOptions));
        $selectedPaymentMethod = $enabledMethods[0] ?? '';
        $subtotal = 0;
        foreach ($_SESSION['cart'] as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }

        $discount = 0;
        $couponId = null;
        if (isset($_SESSION['applied_coupon'])) {
            $c = $_SESSION['applied_coupon'];
            $couponId = $c['id'];
            $discount = $c['discount_type'] === 'percent'
                ? (int)round($subtotal * (float)$c['discount_value'] / 100)
                : (int)$c['discount_value'];
            $discount = min($subtotal, max(0, $discount));
        }
        $total = max(0, $subtotal - $discount);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $paymentMethodInput = $_POST['payment_method'] ?? '';
                if (!is_string($paymentMethodInput) || !$paymentSettingsModel->isMethodEnabled($paymentMethodInput)) {
                    throw new DomainException('Phương thức thanh toán đã tắt hoặc không hợp lệ.');
                }
                $selectedPaymentMethod = $paymentMethodInput;
                $customerName = $this->postText('customer_name', 100);
                $phone = $this->postText('phone', 20);
                $shippingAddress = $this->postText('shipping_address', 5000);
                if ($customerName === '' || $phone === '' || $shippingAddress === '') {
                    throw new DomainException('Vui lòng nhập đầy đủ thông tin người nhận.');
                }

                $vnpayConfig = null;
                $clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
                if ($paymentMethodInput === 'VNPAY') {
                    if (!is_string($clientIp) || !filter_var($clientIp, FILTER_VALIDATE_IP)) {
                        throw new DomainException('Không xác định được địa chỉ IP để tạo yêu cầu thanh toán.');
                    }
                    $vnpayConfig = $paymentSettingsModel->getVnpayConfig();
                }

                $orderId = $this->orderModel->createOrder([
                    'user_id' => $_SESSION['user']['id'] ?? null,
                    'coupon_id' => $couponId,
                    'customer_name' => $customerName,
                    'phone' => $phone,
                    'shipping_address' => $shippingAddress,
                    'payment_method' => $paymentMethodInput
                ], $_SESSION['cart']);
                $createdOrder = $this->orderModel->getOrderPaymentInfo($orderId);
                if (!$createdOrder) {
                    throw new RuntimeException('Không tìm thấy đơn hàng vừa tạo.');
                }
                $total = (int)$createdOrder['total_money'];

                $this->logActivity('order.created', 'order', $orderId, null, [
                    'total_money' => $total,
                    'coupon_id' => $couponId,
                    'payment_method' => $paymentMethodInput,
                    'payment_status' => 'unpaid',
                    'status' => 'pending',
                    'item_count' => count($_SESSION['cart'])
                ]);

                if ($paymentMethodInput === 'VNPAY') {
                    require_once APP_ROOT . '/core/VnpayGateway.php';
                    $gateway = new VnpayGateway();
                    $paymentUrl = $gateway->createPaymentUrl($vnpayConfig, $orderId, $total, $clientIp);
                    $_SESSION['vnpay_orders'][$orderId] = true;
                    unset($_SESSION['cart'], $_SESSION['applied_coupon']);
                    header('Location: ' . $paymentUrl);
                    exit();
                }

                unset($_SESSION['cart'], $_SESSION['applied_coupon']);
                $this->view('client/cart/success', [
                    'title' => 'Đặt hàng thành công',
                    'orderId' => $orderId,
                    'total' => $total,
                    'paymentMethod' => $paymentMethodInput,
                    'paymentSettings' => $publicQrSettings
                ]);
                return;
            } catch (DomainException $e) {
                $error = $e->getMessage();
                if ($couponId !== null && strpos($error, 'Mã giảm giá') === 0) {
                    unset($_SESSION['applied_coupon']);
                    $discount = 0;
                    $total = $subtotal;
                }
            }
        }

        $this->view('client/cart/checkout', [
            'title' => 'Thanh toán đơn hàng',
            'cart' => $_SESSION['cart'],
            'total' => $total,
            'error' => $error,
            'paymentOptions' => $paymentOptions,
            'paymentSettings' => $publicQrSettings,
            'selectedPaymentMethod' => $selectedPaymentMethod
        ]);
    }

    private function postText($key, $maximumLength) {
        $value = $_POST[$key] ?? '';
        if (!is_string($value)) {
            throw new DomainException('Thông tin người nhận không hợp lệ.');
        }
        $value = trim($value);
        $length = preg_match_all('/./us', $value);
        if ($length === false || $length > $maximumLength) {
            throw new DomainException('Thông tin người nhận vượt quá độ dài cho phép.');
        }
        return $value;
    }
}