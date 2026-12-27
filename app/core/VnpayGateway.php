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
        $hashData = $this->buildHashData($inputData);
        $secureHash = hash_hmac('sha512', $hashData, $config['hash_secret']);
        return self::SANDBOX_URL . '?' . $hashData . '&vnp_SecureHash=' . urlencode($secureHash);
    }

    public function verifyResponse($params, $hashSecret, &$diagnostics = null) {
        $diagnostics = null;
        if (!is_array($params)) {
            return false;
        }

        $providedHash = $params['vnp_SecureHash'] ?? null;
        $inputData = [];
        $validParameters = true;
        foreach ($params as $key => $value) {
            if (!is_string($key)) {
                continue;
            }
            if (strpos($key, 'vnp_') !== 0) {
                continue;
            }
            if (!is_string($value)) {
                $validParameters = false;
                continue;
            }
            if ($key !== 'vnp_SecureHash' && $key !== 'vnp_SecureHashType') {
                $inputData[$key] = $value;
            }
        }

        $expectedHash = null;
        if (is_string($hashSecret) && $hashSecret !== ''
            && $validParameters && $inputData) {
            $expectedHash = hash_hmac('sha512', $this->buildHashData($inputData), $hashSecret);
        }

        $isValid = is_string($providedHash)
            && preg_match('/\A[a-f0-9]{128}\z/i', $providedHash) === 1
            && is_string($expectedHash)
            && hash_equals(strtolower($expectedHash), strtolower($providedHash));
        if (!$isValid) {
            $diagnostics = $this->buildSignatureDiagnostics(
                $params,
                $expectedHash,
                $providedHash,
                $hashSecret
            );
        }
        return $isValid;
    }

    private function buildHashData($inputData) {
        ksort($inputData, SORT_STRING);
        $parts = [];
        foreach ($inputData as $key => $value) {
            $parts[] = urlencode((string)$key) . '=' . urlencode((string)$value);
        }
        return implode('&', $parts);
    }

    private function buildSignatureDiagnostics($params, $expectedHash, $providedHash, $hashSecret) {
        $receivedParameters = [];
        foreach ($params as $key => $value) {
            if (!is_string($key) || strpos($key, 'vnp_') !== 0) {
                continue;
            }
            $diagnosticKey = is_string($hashSecret) && $hashSecret !== ''
                && strpos($key, $hashSecret) !== false
                ? '[redacted parameter name]'
                : $key;
            if ($key === 'vnp_SecureHash') {
                $receivedParameters[$diagnosticKey] = $this->signatureSummary($value, $hashSecret);
            } elseif (!is_string($value)) {
                $receivedParameters[$diagnosticKey] = '[non-string value]';
            } elseif (is_string($hashSecret) && $hashSecret !== ''
                && strpos($value, $hashSecret) !== false) {
                $receivedParameters[$diagnosticKey] = '[redacted]';
            } else {
                $receivedParameters[$diagnosticKey] = $value;
            }
        }

        $transactionCode = $params['vnp_TransactionNo'] ?? null;
        if (!is_string($transactionCode) || $transactionCode === '') {
            $transactionCode = $params['vnp_TxnRef'] ?? null;
        }
        if (is_string($transactionCode) && is_string($hashSecret) && $hashSecret !== ''
            && strpos($transactionCode, $hashSecret) !== false) {
            $transactionCode = '[redacted]';
        }
        return [
            'transaction_code' => is_string($transactionCode) ? $transactionCode : null,
            'received_vnp_parameters' => $receivedParameters,
            'calculated_signature' => $this->signatureSummary($expectedHash, $hashSecret),
            'received_signature' => $this->signatureSummary($providedHash, $hashSecret)
        ];
    }

    private function signatureSummary($signature, $hashSecret = null) {
        $prefix = is_string($signature) ? substr($signature, 0, 6) : null;
        if ($prefix !== null && is_string($hashSecret) && $hashSecret !== ''
            && strpos($prefix, $hashSecret) !== false) {
            $prefix = '[redacted]';
        }
        return [
            'length' => is_string($signature) ? strlen($signature) : null,
            'prefix' => $prefix
        ];
    }
}
