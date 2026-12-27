<?php
class PaymentController extends Controller {
    public function vnpayReturn() {
        require_once APP_ROOT . '/core/VnpayGateway.php';
        $settingsModel = $this->model('PaymentSettingsModel');
        $config = $settingsModel->getVnpayCallbackConfig();
        $gateway = new VnpayGateway();
        $status = 'failed';
        $message = 'Không thể xác thực kết quả thanh toán VNPay.';
        $orderId = null;
        $orderModel = null;
        $signatureDiagnostics = null;
        $signatureValid = $gateway->verifyResponse(
            $_GET,
            $config['hash_secret'],
            $signatureDiagnostics
        );
        if (!$signatureValid && APP_DEBUG && is_array($signatureDiagnostics)) {
            $diagnosticJson = json_encode(
                $signatureDiagnostics,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
            );
            if (is_string($diagnosticJson)) {
                error_log('VNPay signature verification failed: ' . $diagnosticJson);
            }
        }

        if ($signatureValid
            && is_string($_GET['vnp_TmnCode'] ?? null)
            && hash_equals($config['tmn_code'], $_GET['vnp_TmnCode'])
            && (!array_key_exists('vnp_CurrCode', $_GET)
                || (is_string($_GET['vnp_CurrCode']) && $_GET['vnp_CurrCode'] === 'VND'))
            && (!array_key_exists('vnp_Version', $_GET)
                || (is_string($_GET['vnp_Version']) && $_GET['vnp_Version'] === '2.1.0'))
            && is_string($_GET['vnp_TxnRef'] ?? null)
            && preg_match('/\A([1-9]\d{0,9})(?:-[a-f0-9]{16})?\z/', $_GET['vnp_TxnRef'], $txnRefMatch)) {
            $orderId = (int)$txnRefMatch[1];
            if (($_GET['vnp_ResponseCode'] ?? '') === '00'
                && ($_GET['vnp_TransactionStatus'] ?? '') === '00'
                && is_string($_GET['vnp_Amount'] ?? null)
                && preg_match('/\A\d+\z/', $_GET['vnp_Amount'])) {
                $amountInMinorUnits = filter_var($_GET['vnp_Amount'], FILTER_VALIDATE_INT);
                if ($amountInMinorUnits !== false && $amountInMinorUnits % 100 === 0) {
                    $reference = $_GET['vnp_TransactionNo'] ?? $_GET['vnp_TxnRef'];
                    if (!is_string($reference) || $reference === '' || strlen($reference) > 100) {
                        $reference = $_GET['vnp_TxnRef'];
                    }

                    $orderModel = $this->model('OrderModel');
                    $transition = $orderModel->markVnpayPaid(
                        $orderId,
                        (int)($amountInMinorUnits / 100),
                        $reference
                    );
                    if (in_array($transition['status'], ['paid', 'paid_cancelled'], true)) {
                        $this->logActivity('order.payment_updated', 'order', $orderId, $transition['old'], $transition['new']);
                        if ($transition['status'] === 'paid_cancelled') {
                            $status = 'warning';
                            $message = 'Thanh toán đã nhận nhưng đơn hàng đã bị hủy. Vui lòng liên hệ cửa hàng để được hỗ trợ hoàn tiền.';
                        } else {
                            $status = 'success';
                            $message = 'Thanh toán thành công. Cửa hàng sẽ tiếp tục xử lý đơn hàng.';
                        }
                    } elseif ($transition['status'] === 'already_paid') {
                        $status = 'success';
                        $message = 'Thanh toán cho đơn hàng này đã được ghi nhận trước đó.';
                    } else {
                        $message = 'Thông tin đơn hàng hoặc số tiền thanh toán không khớp.';
                    }
                } else {
                    $message = 'Số tiền thanh toán VNPay không hợp lệ.';
                }
            } else {
                $responseCode = $_GET['vnp_ResponseCode'] ?? null;
                $transactionStatus = $_GET['vnp_TransactionStatus'] ?? null;
                $validFailureCodes = is_string($responseCode)
                    && preg_match('/\A\d{2}\z/', $responseCode)
                    && is_string($transactionStatus)
                    && preg_match('/\A\d{2}\z/', $transactionStatus)
                    && ($responseCode !== '00' || $transactionStatus !== '00');

                if ($validFailureCodes) {
                    $orderModel = $this->model('OrderModel');
                    $failureTransition = $orderModel->cancelFailedVnpayOrder($orderId);
                    if ($failureTransition['status'] === 'cancelled') {
                        $this->logActivity(
                            'order.vnpay_failed_cancelled',
                            'order',
                            $orderId,
                            $failureTransition['old'],
                            $failureTransition['new']
                        );
                    }
                    if (in_array($failureTransition['status'], ['cancelled', 'already_cancelled'], true)) {
                        $status = 'warning';
                        $message = 'Thanh toán thất bại, đơn đã được hủy, bạn có thể đặt lại';
                    } else {
                        $message = 'Giao dịch VNPay chưa hoàn tất.';
                    }
                } else {
                    $message = 'Giao dịch VNPay chưa hoàn tất.';
                }
            }
        }

        if ($orderId !== null) {
            $orderModel = $orderModel ?: $this->model('OrderModel');
            $retryOrder = $orderModel->getVnpayOrderForRetry($orderId);
            $isOwner = isset($_SESSION['user']['id'])
                && $retryOrder
                && (int)$retryOrder['user_id'] === (int)$_SESSION['user']['id'];
            $canRetry = $retryOrder && $isOwner;
        } else {
            $canRetry = false;
        }

        if (in_array($status, ['success', 'warning'], true) && $orderId !== null) {
            unset($_SESSION['vnpay_orders'][$orderId]);
        }
        $this->view('client/payment/vnpay-return', [
            'title' => 'Kết quả thanh toán VNPay',
            'status' => $status,
            'message' => $message,
            'orderId' => $orderId,
            'canRetry' => $canRetry
        ]);
    }

    public function retry($id) {
        $this->requirePost();
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            http_response_code(404);
            exit('Không tìm thấy đơn thanh toán.');
        }

        $userId = filter_var($_SESSION['user']['id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);
        $user = $userId === false
            ? false
            : $this->model('ClientUserModel')->getActiveCustomerForCheckout((int)$userId);
        if (!$user) {
            unset($_SESSION['user']);
            $loginUrl = BASE_URL . '/auth/login?redirect='
                . rawurlencode($this->internalRoutePath('account/orders'));
            header('Location: ' . $loginUrl);
            exit();
        }

        $orderModel = $this->model('OrderModel');
        $order = $orderModel->getVnpayOrderForRetry($id);
        $isOwner = $order
            && (int)$order['user_id'] === (int)$user['id'];
        if (!$order || !$isOwner) {
            http_response_code(404);
            exit('Không tìm thấy đơn thanh toán.');
        }

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!is_string($ipAddress) || !filter_var($ipAddress, FILTER_VALIDATE_IP)) {
            throw new DomainException('Không xác định được địa chỉ IP để tạo yêu cầu thanh toán.');
        }

        require_once APP_ROOT . '/core/VnpayGateway.php';
        $settingsModel = $this->model('PaymentSettingsModel');
        $gateway = new VnpayGateway();
        $txnRef = $id . '-' . bin2hex(random_bytes(8));
        $paymentUrl = $gateway->createPaymentUrl(
            $settingsModel->getVnpayConfig(),
            $txnRef,
            $order['total_money'],
            $ipAddress
        );
        header('Location: ' . $paymentUrl);
        exit();
    }
}
