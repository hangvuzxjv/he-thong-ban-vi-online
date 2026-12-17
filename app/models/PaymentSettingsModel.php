<?php
class PaymentSettingsModel extends Database {
    public function getAdminSettings() {
        return $this->queryOne(
            'SELECT id, cod_enabled, qr_enabled, qr_image_filename, bank_name, account_name,
                    account_number, vnpay_enabled, vnpay_tmn_code, vnpay_environment,
                    vnpay_localhost_url, vnpay_hosting_url,
                    (vnpay_hash_secret IS NOT NULL AND vnpay_hash_secret <> \'\') AS vnpay_hash_secret_configured
             FROM payment_settings WHERE id = 1'
        ) ?: $this->missingSettings();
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
        return $this->execute(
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
                $data['vnpay_tmn_code'],
                $data['vnpay_hash_secret'],
                $data['vnpay_hash_secret'],
                $data['vnpay_environment'],
                $data['vnpay_localhost_url'],
                $data['vnpay_hosting_url']
            ]
        );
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
