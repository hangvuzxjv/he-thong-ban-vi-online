<?php
class VnpayGateway {
    private const SANDBOX_URL = 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';

    public function createPaymentUrl($config, $orderId, $amount, $ipAddress) {
        if (!is_string($config['hash_secret'] ?? null) || $config['hash_secret'] === ''
            || !is_string($config['tmn_code'] ?? null) || $config['tmn_code'] === ''
            || !is_string($config['base_url'] ?? null) || $config['base_url'] === '') {
            throw new DomainException('Cấu hình VNPay chưa đầy đủ.');
        }
        if (!filter_var($ipAddress, FILTER_VALIDATE_IP)) {
            throw new DomainException('Không xác định được địa chỉ IP để tạo yêu cầu thanh toán.');
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $expire = $now->modify('+15 minutes');
        $inputData = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => $config['tmn_code'],
            'vnp_Amount' => (string)((int)$amount * 100),
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => (string)$orderId,
            'vnp_OrderInfo' => 'Thanh toan don hang ' . $orderId,
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => rtrim($config['base_url'], '/') . '/payment/vnpayReturn',
            'vnp_IpAddr' => $ipAddress,
            'vnp_CreateDate' => $now->format('YmdHis'),
            'vnp_ExpireDate' => $expire->format('YmdHis')
        ];
        ksort($inputData, SORT_STRING);
        $secureHash = hash_hmac('sha512', $this->buildHashData($inputData), $config['hash_secret']);
        $inputData['vnp_SecureHash'] = $secureHash;
        return self::SANDBOX_URL . '?' . http_build_query($inputData, '', '&', PHP_QUERY_RFC1738);
    }

    public function verifyResponse($params, $hashSecret) {
        if (!is_array($params) || !is_string($hashSecret) || $hashSecret === '') {
            return false;
        }
        $providedHash = $params['vnp_SecureHash'] ?? null;
        if (!is_string($providedHash) || !preg_match('/\A[a-f0-9]{128}\z/i', $providedHash)) {
            return false;
        }

        $inputData = [];
        foreach ($params as $key => $value) {
            if (!is_string($key)) {
                return false;
            }
            if (strpos($key, 'vnp_') !== 0) {
                continue;
            }
            if (!is_string($value)) {
                return false;
            }
            if ($key !== 'vnp_SecureHash' && $key !== 'vnp_SecureHashType') {
                $inputData[$key] = $value;
            }
        }
        if (!$inputData) {
            return false;
        }

        ksort($inputData, SORT_STRING);
        $expectedHash = hash_hmac('sha512', $this->buildHashData($inputData), $hashSecret);
        return hash_equals(strtolower($expectedHash), strtolower($providedHash));
    }

    private function buildHashData($inputData) {
        $parts = [];
        foreach ($inputData as $key => $value) {
            $parts[] = urlencode((string)$key) . '=' . urlencode((string)$value);
        }
        return implode('&', $parts);
    }
}
