<?php
class PaymentSettingsModel extends Database {
    public function getAdminCustomerCareSettings() {
        $settings = $this->queryOne(
            'SELECT tawk_enabled, tawk_property_id, tawk_widget_id,
                    (tawk_js_api_key IS NOT NULL AND TRIM(tawk_js_api_key) <> \'\') AS tawk_js_api_key_configured
             FROM payment_settings WHERE id = 1'
        );
        if (!$settings) {
            throw new RuntimeException('Không tìm thấy cài đặt chăm sóc khách hàng.');
        }
        $settings['tawk_enabled'] = (bool)$settings['tawk_enabled'];
        return $settings;
    }

    public function getCustomerChatSettings() {
        $settings = $this->getAdminCustomerCareSettings();
        if (!$settings['tawk_enabled']
            || !preg_match('/\A[A-Za-z0-9]{10,40}\z/', $settings['tawk_property_id'])
            || !preg_match('/\A[A-Za-z0-9]{1,40}\z/', $settings['tawk_widget_id'])) {
            return ['enabled' => false, 'property_id' => '', 'widget_id' => ''];
        }
        return [
            'enabled' => true,
            'property_id' => $settings['tawk_property_id'],
            'widget_id' => $settings['tawk_widget_id']
        ];
    }

    public function getCustomerChatSecureHash($email) {
        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return '';
        }
        $settings = $this->queryOne(
            'SELECT tawk_js_api_key FROM payment_settings WHERE id = 1'
        );
        if (!$settings) {
            throw new RuntimeException('Không tìm thấy cài đặt chăm sóc khách hàng.');
        }
        $apiKey = (string)$settings['tawk_js_api_key'];
        return $apiKey === '' ? '' : hash_hmac('sha256', $email, $apiKey);
    }

    public function updateCustomerCareSettings($enabled, $propertyId, $widgetId, $jsApiKey = null) {
        if (!in_array($enabled, [0, 1], true)
            || !is_string($propertyId)
            || !is_string($widgetId)
            || ($propertyId !== '' && !preg_match('/\A[A-Za-z0-9]{10,40}\z/', $propertyId))
            || ($widgetId !== '' && !preg_match('/\A[A-Za-z0-9]{1,40}\z/', $widgetId))
            || ($enabled === 1 && ($propertyId === '' || $widgetId === ''))) {
            throw new DomainException('Property ID hoặc Widget ID không đúng định dạng.');
        }

        if ($jsApiKey !== null && !is_string($jsApiKey)) {
            throw new DomainException('JavaScript API Key không hợp lệ.');
        }
        if (is_string($jsApiKey)) {
            $jsApiKey = trim($jsApiKey);
            if (strlen($jsApiKey) > 255 || preg_match('/[\x00-\x1f\x7f]/', $jsApiKey)) {
                throw new DomainException('JavaScript API Key vượt quá giới hạn hoặc chứa ký tự không hợp lệ.');
            }
            if ($jsApiKey === '') {
                $jsApiKey = null;
            }
        }

        $jsApiKeyChanged = false;
        if ($jsApiKey !== null) {
            $storedKey = $this->queryOne(
                'SELECT tawk_js_api_key FROM payment_settings WHERE id = 1'
            );
            if (!$storedKey) {
                throw new RuntimeException('Không tìm thấy cài đặt chăm sóc khách hàng.');
            }
            $jsApiKeyChanged = !hash_equals((string)$storedKey['tawk_js_api_key'], $jsApiKey);
        }

        $updated = $this->execute(
            'UPDATE payment_settings
             SET tawk_enabled = ?, tawk_property_id = ?, tawk_widget_id = ?,
                 tawk_js_api_key = CASE WHEN ? IS NULL THEN tawk_js_api_key ELSE ? END,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = 1',
            [$enabled, $propertyId, $widgetId, $jsApiKey, $jsApiKey]
        );
        if (!$updated) {
            throw new RuntimeException('Không thể lưu cài đặt chăm sóc khách hàng.');
        }
        return ['js_api_key_changed' => $jsApiKeyChanged];
    }

    public function getAdminSettings() {
        $settings = $this->queryOne(
            'SELECT id, cod_enabled, qr_enabled, qr_image_filename, bank_name, account_name,
                    account_number, vnpay_enabled, vnpay_tmn_code, vnpay_environment,
                    vnpay_localhost_url, vnpay_hosting_url,
                    (vnpay_hash_secret IS NOT NULL AND TRIM(vnpay_hash_secret) <> \'\') AS vnpay_hash_secret_configured
             FROM payment_settings WHERE id = 1'
        );
        if (!$settings) {
            return $this->missingSettings();
        }
        $settings['vnpay_tmn_code'] = trim((string)$settings['vnpay_tmn_code']);
        return $settings;
    }

    public function getCheckoutSettings() {
        $settings = $this->queryOne(
            'SELECT cod_enabled, qr_enabled, qr_image_filename, bank_name, account_name, account_number,
                    vnpay_enabled, vnpay_tmn_code, vnpay_hash_secret, vnpay_environment,
                    vnpay_localhost_url, vnpay_hosting_url
             FROM payment_settings WHERE id = 1'
        );
        if (!$settings) {
            $this->missingSettings();
        }

        $settings['vnpay_tmn_code'] = trim((string)$settings['vnpay_tmn_code']);
        $settings['vnpay_hash_secret'] = is_string($settings['vnpay_hash_secret'])
            ? trim($settings['vnpay_hash_secret'])
            : '';
        $settings['cod_enabled'] = (bool)$settings['cod_enabled'];
        $settings['qr_enabled'] = (bool)$settings['qr_enabled'];
        $settings['vnpay_enabled'] = (bool)$settings['vnpay_enabled'];
        return $settings;
    }

    public function getPublicQrSettings() {
        $settings = $this->getCheckoutSettings();
        return $this->publicQrSettings($settings);
    }

    public function getCheckoutOptions() {
        $settings = $this->getCheckoutSettings();
        return [
            'methods' => [
                'COD' => $this->isMethodEnabledWithSettings('COD', $settings),
                'QR_PAY' => $this->isMethodEnabledWithSettings('QR_PAY', $settings),
                'VNPAY' => $this->isMethodEnabledWithSettings('VNPAY', $settings)
            ],
            'qr' => $this->publicQrSettings($settings)
        ];
    }

    private function publicQrSettings($settings) {
        return [
            'enabled' => $settings['qr_enabled'],
            'image_filename' => $settings['qr_image_filename'],
            'bank_name' => $settings['bank_name'],
            'account_name' => $settings['account_name'],
            'account_number' => $settings['account_number']
        ];
    }

    public function isMethodEnabled($method) {
        return $this->isMethodEnabledWithSettings($method, $this->getCheckoutSettings());
    }

    private function isMethodEnabledWithSettings($method, $settings) {
        if ($method === 'COD') {
            return $settings['cod_enabled'];
        }
        if ($method === 'QR_PAY') {
            return $settings['qr_enabled']
                && is_string($settings['qr_image_filename'])
                && $settings['qr_image_filename'] !== ''
                && is_string($settings['bank_name'])
                && $settings['bank_name'] !== ''
                && is_string($settings['account_name'])
                && $settings['account_name'] !== ''
                && is_string($settings['account_number'])
                && $settings['account_number'] !== '';
        }
        if ($method === 'VNPAY') {
            $baseUrl = $settings['vnpay_environment'] === 'localhost'
                ? $settings['vnpay_localhost_url']
                : $settings['vnpay_hosting_url'];
            return $settings['vnpay_enabled']
                && is_string($settings['vnpay_tmn_code'])
                && $settings['vnpay_tmn_code'] !== ''
                && is_string($settings['vnpay_hash_secret'])
                && $settings['vnpay_hash_secret'] !== ''
                && $this->isHttpUrl($baseUrl);
        }
        return false;
    }

    public function getVnpayConfig() {
        $settings = $this->getCheckoutSettings();
        $baseUrl = $settings['vnpay_environment'] === 'localhost'
            ? $settings['vnpay_localhost_url']
            : $settings['vnpay_hosting_url'];

        if (!$settings['vnpay_enabled']
            || !is_string($settings['vnpay_tmn_code'])
            || $settings['vnpay_tmn_code'] === ''
            || !is_string($settings['vnpay_hash_secret'])
            || $settings['vnpay_hash_secret'] === ''
            || !$this->isHttpUrl($baseUrl)) {
            throw new DomainException('VNPay đang tắt hoặc chưa được cấu hình đầy đủ.');
        }

        return [
            'tmn_code' => $settings['vnpay_tmn_code'],
            'hash_secret' => $settings['vnpay_hash_secret'],
            'environment' => $settings['vnpay_environment'],
            'base_url' => rtrim($baseUrl, '/')
        ];
    }

    public function getVnpayCallbackConfig() {
        $settings = $this->getCheckoutSettings();
        if (!is_string($settings['vnpay_tmn_code']) || $settings['vnpay_tmn_code'] === ''
            || !is_string($settings['vnpay_hash_secret']) || $settings['vnpay_hash_secret'] === '') {
            throw new RuntimeException('Không tìm thấy thông tin xác thực VNPay để kiểm tra kết quả.');
        }
        return [
            'tmn_code' => $settings['vnpay_tmn_code'],
            'hash_secret' => $settings['vnpay_hash_secret']
        ];
    }

    public function updateSettings($data) {
        $tmnCode = $data['vnpay_tmn_code'] ?? null;
        $hashSecret = $data['vnpay_hash_secret'] ?? null;
        if (!is_string($tmnCode) || ($hashSecret !== null && !is_string($hashSecret))) {
            throw new DomainException('Thông tin xác thực VNPay không hợp lệ.');
        }
        $tmnCode = trim($tmnCode);
        $hashSecret = $hashSecret === null ? null : trim($hashSecret);
        if (strlen($tmnCode) > 64 || ($hashSecret !== null && strlen($hashSecret) > 255)) {
            throw new DomainException('Thông tin xác thực VNPay vượt quá độ dài cột lưu trữ.');
        }

        $this->conn->beginTransaction();
        try {
            if (!$this->execute(
                'UPDATE payment_settings
                 SET cod_enabled = ?, qr_enabled = ?, qr_image_filename = ?, bank_name = ?,
                     account_name = ?, account_number = ?, vnpay_enabled = ?, vnpay_tmn_code = ?,
                     vnpay_hash_secret = CASE WHEN ? IS NULL THEN vnpay_hash_secret ELSE ? END,
                     vnpay_environment = ?, vnpay_localhost_url = ?, vnpay_hosting_url = ?,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = 1',
                [
                    $data['cod_enabled'],
                    $data['qr_enabled'],
                    $data['qr_image_filename'],
                    $data['bank_name'],
                    $data['account_name'],
                    $data['account_number'],
                    $data['vnpay_enabled'],
                    $tmnCode,
                    $hashSecret,
                    $hashSecret,
                    $data['vnpay_environment'],
                    $data['vnpay_localhost_url'],
                    $data['vnpay_hosting_url']
                ]
            )) {
                throw new RuntimeException('Không thể lưu cài đặt thanh toán.');
            }

            $storedCredentials = $this->queryOne(
                'SELECT vnpay_tmn_code, vnpay_hash_secret FROM payment_settings WHERE id = 1'
            );
            if (!$storedCredentials
                || !hash_equals($tmnCode, trim((string)$storedCredentials['vnpay_tmn_code']))
                || ($hashSecret !== null
                    && (!is_string($storedCredentials['vnpay_hash_secret'])
                        || !hash_equals($hashSecret, trim($storedCredentials['vnpay_hash_secret']))))) {
                throw new DomainException(
                    'Thông tin xác thực VNPay không được lưu đầy đủ. Vui lòng kiểm tra độ dài cột cấu hình.'
                );
            }

            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            $errorInfo = $e->errorInfo ?? [];
            if ($e->getCode() === '22001' || (int)($errorInfo[1] ?? 0) === 1406) {
                throw new DomainException(
                    'Thông tin xác thực VNPay vượt quá độ dài cột lưu trữ.'
                );
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    private function isHttpUrl($url) {
        if (!is_string($url) || $url === '') {
            return false;
        }
        $parts = parse_url($url);
        return is_array($parts)
            && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && !empty($parts['host'])
            && !isset($parts['user'])
            && !isset($parts['pass'])
            && !isset($parts['query'])
            && !isset($parts['fragment']);
    }

    private function missingSettings() {
        throw new RuntimeException('Không tìm thấy cấu hình thanh toán. Vui lòng chạy migration quản trị mới nhất.');
    }
}
