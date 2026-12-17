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
            $couponCode = trim($_POST['coupon_code'] ?? '');
            $coupon = $this->orderModel->getValidCoupon($couponCode, $subtotal);
            if ($coupon) {
                $_SESSION['applied_coupon'] = $coupon;
                $couponMsg = "Áp dụng thành công mã " . $coupon['code'];
            } else {
                unset($_SESSION['applied_coupon']);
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
                unset($_SESSION['applied_coupon']);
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
                    $_SESSION['cart'][$key]['quantity'] += $quantity;
                } else {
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
        unset($_SESSION['cart'][$key]);
        $this->redirect('cart');
    }

    public function checkout() {
        if (empty($_SESSION['cart'])) {
            $this->redirect('cart');
        }

        $error = '';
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
                $orderId = $this->orderModel->createOrder([
                    'user_id' => $_SESSION['user']['id'] ?? null,
                    'coupon_id' => $couponId,
                    'customer_name' => trim($_POST['customer_name']),
                    'phone' => trim($_POST['phone']),
                    'shipping_address' => trim($_POST['shipping_address']),
                    'payment_method' => $_POST['payment_method']
                ], $_SESSION['cart']);

                unset($_SESSION['cart'], $_SESSION['applied_coupon']);
                $this->view('client/cart/success', [
                    'title' => 'Đặt hàng thành công',
                    'orderId' => $orderId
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
            'error' => $error
        ]);
    }
}