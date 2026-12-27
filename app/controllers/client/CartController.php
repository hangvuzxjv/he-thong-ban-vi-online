<?php
class CartController extends Controller {
    private $orderModel;
    private $flashSaleModel;
    private $antiFraudModel;

    public function __construct() {
        $this->orderModel = $this->model('ClientOrderModel');
        $this->flashSaleModel = $this->model('FlashSaleModel');
        $this->antiFraudModel = $this->model('AntiFraudModel');
        if (!is_array($_SESSION['cart'] ?? null)) {
            $_SESSION['cart'] = [];
        }
    }

    public function index() {
        $this->refreshCartPrices();
        $cartError = $_SESSION['cart_error'] ?? '';
        unset($_SESSION['cart_error']);
        $subtotal = 0;

        foreach ($_SESSION['cart'] as $item) {
            $subtotal += (int)($item['total_price'] ?? 0);
        }

        $this->view('client/cart/index', [
            'title' => 'Giỏ hàng của bạn',
            'cart' => $_SESSION['cart'],
            'subtotal' => $subtotal,
            'total' => $subtotal,
            'cartError' => $cartError
        ]);
    }

    public function add() {
        $this->requirePost();
        $productId = $this->positiveInteger($_POST['product_id'] ?? null);
        $formState = $this->submittedCartFormState();
        $variantInput = $_POST['variant_id'] ?? null;
        if ($variantInput === null || $variantInput === '') {
            $this->failCartAdd('Vui lòng chọn màu sắc.', $productId, $formState);
        }

        $variantId = $this->positiveInteger($variantInput);
        if ($variantId === null) {
            $this->failCartAdd('Màu sắc đã chọn không hợp lệ.', $productId, $formState);
        }

        $variant = $this->orderModel->getVariantInfo($variantId);
        if (!$variant) {
            $this->failCartAdd('Màu sắc không hợp lệ hoặc sản phẩm không còn được bán.', $productId, $formState);
        }
        if ($productId !== null && $productId !== (int)$variant['product_id']) {
            $this->failCartAdd('Lựa chọn sản phẩm không hợp lệ.', $productId, $formState, $variant);
        }
        $productId = (int)$variant['product_id'];

        $quantity = $this->positiveInteger($_POST['quantity'] ?? null);
        if ($quantity === null) {
            $this->failCartAdd('Số lượng phải là số nguyên lớn hơn 0.', $productId, $formState, $variant);
        }

        $customNoteInput = $_POST['custom_note'] ?? '';
        if (!is_string($customNoteInput)) {
            $this->failCartAdd('Nội dung khắc tên không hợp lệ.', $productId, $formState, $variant);
        }
        $customNote = trim($customNoteInput);
        $customNoteLength = preg_match_all('/./us', $customNote);
        if ($customNoteLength === false || $customNoteLength > 255) {
            $this->failCartAdd('Nội dung khắc tên không được vượt quá 255 ký tự.', $productId, $formState, $variant);
        }

        $stockQuantity = max(0, (int)$variant['stock_quantity']);
        if ($stockQuantity === 0) {
            $this->failCartAdd('Màu sắc này hiện đã hết hàng.', $productId, $formState, $variant);
        }
        $remainingStock = max(0, $stockQuantity - $this->cartQuantityForVariant($variantId));
        if ($quantity > $remainingStock) {
            $this->failCartAdd(
                $remainingStock > 0
                    ? 'Số lượng vượt tồn kho. Bạn có thể thêm tối đa ' . $remainingStock . ' sản phẩm màu này.'
                    : 'Số lượng trong giỏ đã đạt tồn kho của màu này.',
                $productId,
                $formState,
                $variant
            );
        }

        $finalPrice = $variant['sale_price'] ?: $variant['price'];
        $key = $variantId . '_' . md5($customNote);
        if (isset($_SESSION['cart'][$key])) {
            $oldQuantity = (int)$_SESSION['cart'][$key]['quantity'];
            $_SESSION['cart'][$key]['quantity'] += $quantity;
            $_SESSION['cart'][$key]['custom_note'] = $customNote;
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
        $this->refreshCartPrices();
        $this->logActivity('cart.item_added', 'cart_item', $variantId, [
            'quantity' => $oldQuantity
        ], [
            'quantity' => (int)$_SESSION['cart'][$key]['quantity']
        ]);

        $message = 'Đã thêm ' . $variant['product_name'] . ' vào giỏ hàng.';
        if (isset($_POST['buy_now'])) {
            if ($this->expectsJsonResponse()) {
                $this->sendCartAddResponse(true, $message, $variant, 200, true);
            }
            $this->redirect('cart/checkout');
        }

        if ($this->expectsJsonResponse()) {
            $this->sendCartAddResponse(true, $message, $variant);
        }

        $this->storeCartAddFeedback($productId, true, $message, $formState);
        $this->redirect('product/detail/' . $productId);
    }

    private function failCartAdd($message, $productId, $formState, $variant = null) {
        if ($this->expectsJsonResponse()) {
            $this->sendCartAddResponse(false, $message, $variant, 422);
        }
        if ($productId !== null) {
            $this->storeCartAddFeedback($productId, false, $message, $formState);
            $this->redirect('product/detail/' . $productId);
        }
        $_SESSION['cart_error'] = $message;
        $this->redirect('cart');
    }

    private function sendCartAddResponse($ok, $message, $variant = null, $statusCode = 200, $checkoutRequired = false) {
        $cartSummary = $this->cartSummary();
        $itemName = is_array($variant) ? (string)$variant['product_name'] : null;
        $itemImage = null;
        if (is_array($variant)) {
            $itemImage = !empty($variant['thumbnail'])
                ? BASE_URL . '/uploads/products/' . rawurlencode($variant['thumbnail'])
                : BASE_URL . '/assets/client/placeholder.svg';
        }

        $payload = [
            'ok' => (bool)$ok,
            'message' => (string)$message,
            'cart_count' => $cartSummary['count'],
            'item_name' => $itemName,
            'item_image' => $itemImage,
            'subtotal' => $cartSummary['subtotal'],
            'checkout_required' => (bool)$checkoutRequired,
            'requires_login' => $checkoutRequired && empty($_SESSION['user']),
            'checkout_url' => $checkoutRequired ? $this->internalRoutePath('cart/checkout') : ''
        ];
        $json = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        if ($json === false) {
            throw new RuntimeException('Không thể tạo phản hồi JSON cho giỏ hàng.');
        }

        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo $json;
        exit;
    }

    private function cartSummary() {
        $count = 0;
        $subtotal = 0;
        foreach ($_SESSION['cart'] ?? [] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $quantity = max(0, (int)($item['quantity'] ?? 0));
            $count += $quantity;
            $subtotal += (int)($item['total_price'] ?? ((float)($item['price'] ?? 0) * $quantity));
        }
        return ['count' => $count, 'subtotal' => $subtotal];
    }

    private function cartQuantityForVariant($variantId) {
        $quantity = 0;
        foreach ($_SESSION['cart'] ?? [] as $item) {
            if (is_array($item) && (int)($item['variant_id'] ?? 0) === (int)$variantId) {
                $quantity += max(0, (int)($item['quantity'] ?? 0));
            }
        }
        return $quantity;
    }

    private function positiveInteger($value) {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $integer = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);
        return $integer === false ? null : (int)$integer;
    }

    private function submittedCartFormState() {
        $variantId = $_POST['variant_id'] ?? '';
        $quantity = $_POST['quantity'] ?? '1';
        $customNote = $_POST['custom_note'] ?? '';
        return [
            'variant_id' => is_scalar($variantId) ? (string)$variantId : '',
            'quantity' => is_scalar($quantity) ? (string)$quantity : '1',
            'custom_note' => is_string($customNote) ? $customNote : ''
        ];
    }

    private function storeCartAddFeedback($productId, $ok, $message, $formState) {
        if (!isset($_SESSION['cart_add_feedback']) || !is_array($_SESSION['cart_add_feedback'])) {
            $_SESSION['cart_add_feedback'] = [];
        }
        $_SESSION['cart_add_feedback'][(int)$productId] = [
            'ok' => (bool)$ok,
            'message' => (string)$message,
            'form' => $formState
        ];
    }

    protected function handleCsrfFailure($cartAddRequest) {
        if ($cartAddRequest) {
            $message = 'Phiên bảo mật đã hết hạn. Vui lòng thử thêm sản phẩm lại.';
            if ($this->expectsJsonResponse()) {
                $this->sendCartAddResponse(false, $message, null, 403);
            }

            $productId = $this->positiveInteger($_POST['product_id'] ?? null);
            if ($productId !== null) {
                $this->storeCartAddFeedback($productId, false, $message, $this->submittedCartFormState());
                $this->redirect('product/detail/' . $productId);
            }
        }
        parent::handleCsrfFailure($cartAddRequest);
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
        $activeUser = $this->requireActiveCheckoutUser();
        if (empty($_SESSION['cart'])) {
            $this->redirect('cart');
        }

        $priceChanged = $this->refreshCartPrices();
        $paymentSettingsModel = $this->model('PaymentSettingsModel');
        $checkoutOptions = $paymentSettingsModel->getCheckoutOptions();
        $paymentOptions = $checkoutOptions['methods'];
        $publicQrSettings = $checkoutOptions['qr'];
        $hasPersonalizedItems = false;
        foreach ($_SESSION['cart'] as $cartItem) {
            if (is_array($cartItem) && trim((string)($cartItem['custom_note'] ?? '')) !== '') {
                $hasPersonalizedItems = true;
                break;
            }
        }
        $error = $priceChanged
            ? 'Giá đã thay đổi vì flash sale kết thúc. Vui lòng kiểm tra lại tổng tiền rồi xác nhận lại.'
            : ($hasPersonalizedItems && !$paymentOptions['VNPAY']
                ? 'Tạm thời chưa thể đặt sản phẩm khắc tên vì thanh toán VNPay đang tắt. Vui lòng liên hệ cửa hàng hoặc quay lại sau.'
                : '');
        $phoneForEligibility = (string)($_SESSION['checkout_phone'] ?? '');
        $userIdForEligibility = (int)$activeUser['id'];
        $codEligibility = $this->antiFraudModel->getCodEligibility(
            $userIdForEligibility,
            $phoneForEligibility,
            $_SESSION['cart']
        );
        if($hasPersonalizedItems) { foreach($paymentOptions as $method=>$enabled) if($method!=='VNPAY') $paymentOptions[$method]=false; }
        if (!$codEligibility['allowed']) {
            $paymentOptions['COD'] = false;
        }
        $enabledMethods = array_keys(array_filter($paymentOptions));
        $selectedPaymentMethod = !empty($paymentOptions['COD'])
            ? 'COD'
            : (in_array('VNPAY', $enabledMethods, true) ? 'VNPAY' : ($enabledMethods[0] ?? ''));
        if (empty($_SESSION['checkout_idempotency_key'])) {
            $_SESSION['checkout_idempotency_key'] = bin2hex(random_bytes(16));
        }
        $idempotencyKey = (string)$_SESSION['checkout_idempotency_key'];
        $subtotal = 0;
        foreach ($_SESSION['cart'] as $item) {
            $subtotal += (int)($item['total_price'] ?? 0);
        }

        $total = $subtotal;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($priceChanged) {
                $error = 'Giá đã thay đổi vì flash sale kết thúc. Vui lòng kiểm tra lại tổng tiền rồi xác nhận lại.';
            } else {
                try {
                    $paymentMethodInput = $_POST['payment_method'] ?? '';
                    if ($hasPersonalizedItems && !$paymentOptions['VNPAY']) {
                        throw new DomainException('Tạm thời chưa thể đặt sản phẩm khắc tên vì thanh toán VNPay đang tắt. Vui lòng liên hệ cửa hàng hoặc quay lại sau.');
                    }
                    if (!is_string($paymentMethodInput) || !$paymentSettingsModel->isMethodEnabled($paymentMethodInput)) {
                        throw new DomainException('Phương thức thanh toán đã tắt hoặc không hợp lệ.');
                    }
                    $selectedPaymentMethod = $paymentMethodInput;
                    $customerName = $this->postText('customer_name', 100);
                    $phone = OrderFlow::phone($this->postText('phone', 20));
                    if (!$phone) throw new DomainException('Số di động Việt Nam không hợp lệ.');
                    $shippingAddress = $this->postText('shipping_address', 5000);
                    if ($customerName === '' || $phone === '' || $shippingAddress === '') {
                        throw new DomainException('Vui lòng nhập đầy đủ thông tin người nhận.');
                    }
                    $_SESSION['checkout_phone'] = $phone;
                    $codEligibility = $this->antiFraudModel->getCodEligibility(
                        $userIdForEligibility,
                        $phone,
                        $_SESSION['cart']
                    );
                    if ($paymentMethodInput === 'COD' && !$codEligibility['allowed']) {
                        throw new DomainException($codEligibility['reason']);
                    }

                    if ($hasPersonalizedItems && $paymentMethodInput !== 'VNPAY') {
                        throw new DomainException('Sản phẩm được cá nhân hóa theo yêu cầu cần thanh toán trước để chúng tôi tiến hành khắc tên.');
                    }

                    $duplicateSignature = $this->antiFraudModel->buildDuplicateSignature(
                        $userIdForEligibility,
                        $phone,
                        $shippingAddress,
                        $_SESSION['cart']
                    );

                    $vnpayConfig = null;
                    $clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
                    if ($paymentMethodInput === 'VNPAY') {
                        if (!is_string($clientIp) || !filter_var($clientIp, FILTER_VALIDATE_IP)) {
                            throw new DomainException('Không xác định được địa chỉ IP để tạo yêu cầu thanh toán.');
                        }
                        $vnpayConfig = $paymentSettingsModel->getVnpayConfig();
                    }

                    $orderId = $this->orderModel->createOrder([
                        'user_id' => (int)$activeUser['id'],
                        'customer_name' => $customerName,
                        'phone' => $phone,
                        'shipping_address' => $shippingAddress,
                        'payment_method' => $paymentMethodInput,
                        'idempotency_key' => $idempotencyKey,
                        'duplicate_signature' => $duplicateSignature,
                        'requires_cod_review' => $codEligibility['requires_review'] ? 1 : 0,
                        'personalization_paid' => 0
                    ], $_SESSION['cart']);
                    $createdOrder = $this->orderModel->getOrderPaymentInfo($orderId);
                    if (!$createdOrder) {
                        throw new RuntimeException('Không tìm thấy đơn hàng vừa tạo.');
                    }
                    $total = (int)$createdOrder['total_money'];

                    $this->logActivity('order.created', 'order', $orderId, null, [
                        'total_money' => $total,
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
                        unset($_SESSION['cart']);
                        unset($_SESSION['checkout_idempotency_key'], $_SESSION['checkout_phone']);
                        header('Location: ' . $paymentUrl);
                        exit();
                    }

                    unset($_SESSION['cart']);
                    unset($_SESSION['checkout_idempotency_key'], $_SESSION['checkout_phone']);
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
                    $this->refreshCartPrices();
                    $subtotal = 0;
                    foreach ($_SESSION['cart'] as $item) {
                        $subtotal += (int)($item['total_price'] ?? 0);
                    }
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
            'selectedPaymentMethod' => $selectedPaymentMethod,
            'codEligibility' => $codEligibility,
            'idempotencyKey' => $idempotencyKey
        ]);
    }

    private function requireActiveCheckoutUser() {
        $sessionUser = $_SESSION['user'] ?? null;
        if (is_array($sessionUser) && ($sessionUser['role'] ?? '') === 'admin') {
            $message = 'Tài khoản quản trị không thể đặt hàng. Hãy mở cửa sổ riêng tư và đăng nhập bằng tài khoản khách hàng.';
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
                http_response_code(403);
                exit($message);
            }
            $_SESSION['cart_error'] = $message;
            $this->redirect('cart');
            exit;
        }
        $userId = is_array($sessionUser)
            ? filter_var($sessionUser['id'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1]
            ])
            : false;
        if ($userId === false) {
            unset($_SESSION['user']);
            $this->redirectToCheckoutLogin();
        }

        $user = $this->model('ClientUserModel')->getActiveCustomerForCheckout((int)$userId);
        if (!$user) {
            unset($_SESSION['user']);
            $this->redirectToCheckoutLogin();
        }

        $_SESSION['user']['id'] = (int)$user['id'];
        $_SESSION['user']['name'] = $user['fullname'];
        $_SESSION['user']['email'] = $user['email'];
        $_SESSION['user']['role'] = $user['role'];
        return $user;
    }

    private function redirectToCheckoutLogin() {
        $loginUrl = BASE_URL . '/auth/login?redirect='
            . rawurlencode($this->internalRoutePath('cart/checkout'));
        header('Location: ' . $loginUrl);
        exit();
    }

    private function refreshCartPrices() {
        $groups = [];
        foreach ($_SESSION['cart'] as $key => $item) {
            if (!is_array($item)) {
                continue;
            }
            $variantId = $this->positiveInteger($item['variant_id'] ?? null);
            $quantity = $this->positiveInteger($item['quantity'] ?? null);
            if ($variantId === null || $quantity === null) {
                $_SESSION['cart'][$key]['unavailable'] = true;
                $_SESSION['cart'][$key]['total_price'] = 0;
                continue;
            }
            $variant = $this->orderModel->getVariantInfo($variantId);
            if (!$variant) {
                $_SESSION['cart'][$key]['unavailable'] = true;
                $_SESSION['cart'][$key]['total_price'] = 0;
                $_SESSION['cart_error'] = 'Một sản phẩm trong giỏ không còn được bán. Vui lòng xóa sản phẩm đó.';
                continue;
            }
            $groups[(int)$variant['product_id']]['lines'][] = [
                'key' => $key,
                'variant' => $variant,
                'quantity' => $quantity
            ];
            $groups[(int)$variant['product_id']]['quantity'] =
                ($groups[(int)$variant['product_id']]['quantity'] ?? 0) + $quantity;
        }
        ksort($groups, SORT_NUMERIC);

        $userId = filter_var($_SESSION['user']['id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);
        $userId = $userId === false ? null : (int)$userId;
        $reservedBySale = [];
        $priceChanged = false;
        foreach ($groups as $productId => $group) {
            $effectivePrice = $this->flashSaleModel->getEffectivePrice(
                $productId,
                $group['quantity'],
                $userId,
                null,
                false,
                $reservedBySale
            );
            if ($effectivePrice['sale_quantity'] > 0) {
                $reservedBySale[$effectivePrice['flash_sale_id']] =
                    ($reservedBySale[$effectivePrice['flash_sale_id']] ?? 0) + $effectivePrice['sale_quantity'];
            }

            $saleRemaining = (int)$effectivePrice['sale_quantity'];
            foreach ($group['lines'] as $line) {
                $key = $line['key'];
                $oldSaleQuantity = (int)($_SESSION['cart'][$key]['flash_sale_quantity'] ?? 0);
                $saleQuantity = min($line['quantity'], $saleRemaining);
                $regularQuantity = $line['quantity'] - $saleQuantity;
                if ($oldSaleQuantity > $saleQuantity) {
                    $priceChanged = true;
                }
                $saleRemaining -= $saleQuantity;
                $variant = $line['variant'];
                $_SESSION['cart'][$key] = array_merge($_SESSION['cart'][$key], [
                    'product_name' => $variant['product_name'],
                    'color_name' => $variant['color_name'],
                    'thumbnail' => $variant['thumbnail'],
                    'regular_price' => $effectivePrice['regular_price'],
                    'flash_sale_price' => $effectivePrice['sale_price'],
                    'flash_sale_quantity' => $saleQuantity,
                    'regular_quantity' => $regularQuantity,
                    'flash_sale_item_id' => $saleQuantity > 0 ? $effectivePrice['flash_sale_item_id'] : null,
                    'flash_sale_active' => $effectivePrice['flash_sale_active'],
                    'flash_sale_remaining' => $effectivePrice['quota_remaining'],
                    'flash_sale_seconds' => $effectivePrice['remaining_seconds'],
                    'price' => $saleQuantity === $line['quantity']
                        ? $effectivePrice['price']
                        : $effectivePrice['regular_price'],
                    'total_price' => ($saleQuantity * (int)($effectivePrice['sale_price'] ?? 0))
                        + ($regularQuantity * (int)$effectivePrice['regular_price']),
                    'unavailable' => false
                ]);
            }
        }

        if ($priceChanged) {
            $_SESSION['cart_error'] = 'Giá đã thay đổi vì flash sale kết thúc';
        }
        return $priceChanged;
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
