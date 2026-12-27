<?php
class CustomerCareController extends Controller {
    private $paymentSettingsModel;

    public function __construct() {
        $this->paymentSettingsModel = $this->model('PaymentSettingsModel');
    }

    public function index($error = '', $formSettings = null) {
        $settings = $formSettings ?? $this->paymentSettingsModel->getAdminCustomerCareSettings();
        $notice = $_SESSION['customer_care_notice'] ?? '';
        unset($_SESSION['customer_care_notice']);
        $this->view('admin/customer-care/index', [
            'title' => 'Chăm sóc khách hàng',
            'settings' => $settings,
            'error' => $error,
            'notice' => $notice
        ]);
    }

    public function save() {
        $this->requirePost();
        $oldSettings = $this->paymentSettingsModel->getAdminCustomerCareSettings();
        try {
            $settings = $this->readFormSettings();
            $updateResult = $this->paymentSettingsModel->updateCustomerCareSettings(
                $settings['tawk_enabled'] ? 1 : 0,
                $settings['tawk_property_id'],
                $settings['tawk_widget_id'],
                $settings['tawk_js_api_key']
            );
            $newSettings = $this->paymentSettingsModel->getAdminCustomerCareSettings();
            $oldSnapshot = $this->auditSnapshot($oldSettings);
            $newSnapshot = $this->auditSnapshot($newSettings);
            if ($oldSnapshot !== $newSnapshot || $updateResult['js_api_key_changed']) {
                if ($updateResult['js_api_key_changed']) {
                    $oldSnapshot['tawk_secure_mode_key_updated'] = false;
                    $newSnapshot['tawk_secure_mode_key_updated'] = true;
                }
                $this->logActivity(
                    'customer_care.settings_updated',
                    'payment_settings',
                    1,
                    $oldSnapshot,
                    $newSnapshot
                );
            }
            $_SESSION['customer_care_notice'] = 'Đã lưu cài đặt chăm sóc khách hàng.';
            $this->redirect('admin/customerCare');
        } catch (DomainException $error) {
            $formSettings = array_merge($oldSettings, $this->safePostedSettings());
            $this->index($error->getMessage(), $formSettings);
        }
    }

    private function readFormSettings() {
        $enabled = $_POST['tawk_enabled'] ?? '0';
        if (!is_string($enabled) || !in_array($enabled, ['0', '1'], true)) {
            throw new DomainException('Giá trị bật/tắt chat không hợp lệ.');
        }

        $propertyId = $_POST['tawk_property_id'] ?? '';
        $widgetId = $_POST['tawk_widget_id'] ?? '';
        $jsApiKey = $_POST['tawk_js_api_key'] ?? '';
        if (!is_string($propertyId) || !is_string($widgetId) || !is_string($jsApiKey)) {
            throw new DomainException('Property ID, Widget ID và JavaScript API Key phải là văn bản.');
        }
        $propertyId = trim($propertyId);
        $widgetId = trim($widgetId);
        $jsApiKey = trim($jsApiKey);
        if (($propertyId !== '' && !preg_match('/\A[A-Za-z0-9]{10,40}\z/', $propertyId))
            || ($widgetId !== '' && !preg_match('/\A[A-Za-z0-9]{1,40}\z/', $widgetId))) {
            throw new DomainException('ID chỉ được gồm chữ cái và chữ số, không nhập URL hoặc mã script.');
        }
        if (strlen($jsApiKey) > 255 || preg_match('/[\x00-\x1f\x7f]/', $jsApiKey)) {
            throw new DomainException('JavaScript API Key vượt quá giới hạn hoặc chứa ký tự không hợp lệ.');
        }
        if ($enabled === '1' && ($propertyId === '' || $widgetId === '')) {
            throw new DomainException('Cần nhập cả Property ID và Widget ID trước khi bật chat.');
        }
        return [
            'tawk_enabled' => $enabled === '1',
            'tawk_property_id' => $propertyId,
            'tawk_widget_id' => $widgetId,
            'tawk_js_api_key' => $jsApiKey === '' ? null : $jsApiKey
        ];
    }

    private function safePostedSettings() {
        $settings = [];
        foreach (['tawk_property_id', 'tawk_widget_id'] as $key) {
            if (isset($_POST[$key]) && is_string($_POST[$key])) {
                $settings[$key] = $_POST[$key];
            }
        }
        $enabled = $_POST['tawk_enabled'] ?? '0';
        if (is_string($enabled) && in_array($enabled, ['0', '1'], true)) {
            $settings['tawk_enabled'] = $enabled === '1';
        }
        return $settings;
    }

    private function auditSnapshot($settings) {
        return [
            'tawk_enabled' => (int)$settings['tawk_enabled'],
            'tawk_property_id' => $settings['tawk_property_id'],
            'tawk_widget_id' => $settings['tawk_widget_id'],
            'tawk_js_api_key_configured' => (bool)$settings['tawk_js_api_key_configured']
        ];
    }
}
