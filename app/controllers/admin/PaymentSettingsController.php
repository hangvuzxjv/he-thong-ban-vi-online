<?php
class PaymentSettingsController extends Controller {
    private $paymentSettingsModel;

    public function __construct() {
        $this->paymentSettingsModel = $this->model('PaymentSettingsModel');
    }

    public function index($error = '') {
        $settings = $this->paymentSettingsModel->getAdminSettings();
        $notice = $_SESSION['payment_settings_notice'] ?? '';
        unset($_SESSION['payment_settings_notice']);

        $this->view('admin/orders/payment-settings', [
            'title' => 'Cài đặt thanh toán',
            'settings' => $settings,
            'error' => $error,
            'notice' => $notice
        ]);
    }

    public function save() {
        $this->requirePost();
        $oldSettings = $this->paymentSettingsModel->getAdminSettings();
        $newImage = null;
        try {
            $data = $this->readFormData($oldSettings);
            $newImage = $this->uploadQrImage($_FILES['qr_image'] ?? null);
            if ($newImage !== null) {
                $data['qr_image_filename'] = $newImage;
            }
            if ($data['qr_enabled']
                && (!is_string($data['qr_image_filename']) || $data['qr_image_filename'] === '')) {
                throw new DomainException('Vui lòng tải ảnh QR trước khi bật QR Pay.');
            }
            if ($data['qr_enabled']
                && ($data['bank_name'] === '' || $data['account_name'] === '' || $data['account_number'] === '')) {
                throw new DomainException('Vui lòng nhập ngân hàng, chủ tài khoản và số tài khoản để bật QR Pay.');
            }
            if ($data['vnpay_enabled']) {
                if ($data['vnpay_tmn_code'] === ''
                    || (!$oldSettings['vnpay_hash_secret_configured'] && $data['vnpay_hash_secret'] === null)) {
                    throw new DomainException('Vui lòng nhập TmnCode và HashSecret để bật VNPay.');
                }
                if (!$this->isValidBaseUrl($data['vnpay_localhost_url'])
                    || !$this->isValidBaseUrl($data['vnpay_hosting_url'])) {
                    throw new DomainException('Vui lòng nhập URL gốc hợp lệ cho cả Localhost và Hosting.');
                }
            } elseif (($data['vnpay_localhost_url'] !== '' && !$this->isValidBaseUrl($data['vnpay_localhost_url']))
                || ($data['vnpay_hosting_url'] !== '' && !$this->isValidBaseUrl($data['vnpay_hosting_url']))) {
                throw new DomainException('URL gốc chỉ được dùng http hoặc https, không gồm query hay fragment.');
            }

            if (!$this->paymentSettingsModel->updateSettings($data)) {
                throw new RuntimeException('Không thể lưu cài đặt thanh toán.');
            }

            $newSettings = $this->paymentSettingsModel->getAdminSettings();
            $this->logActivity(
                'payment.settings_updated',
                'payment_settings',
                1,
                $this->auditSnapshot($oldSettings),
                $this->auditSnapshot($newSettings)
            );
            $notice = 'Đã lưu cài đặt thanh toán.';
            if ($newImage !== null && $oldSettings['qr_image_filename'] !== $newImage) {
                if (!$this->removeQrImage($oldSettings['qr_image_filename'])) {
                    $notice = 'Đã lưu cài đặt nhưng không thể xóa ảnh QR cũ khỏi máy chủ.';
                }
            }
            $_SESSION['payment_settings_notice'] = $notice;
            $this->redirect('admin/order/paymentSettings');
        } catch (DomainException | InvalidArgumentException $error) {
            if ($newImage !== null) {
                $this->removeQrImage($newImage);
            }
            $settings = array_merge($oldSettings, $this->safePostedValues($oldSettings));
            $this->view('admin/orders/payment-settings', [
                'title' => 'Cài đặt thanh toán',
                'settings' => $settings,
                'error' => $error->getMessage(),
                'notice' => ''
            ]);
        }
    }

    private function readFormData($oldSettings) {
        $data = [
            'cod_enabled' => $this->readToggle('cod_enabled'),
            'qr_enabled' => $this->readToggle('qr_enabled'),
            'qr_image_filename' => $oldSettings['qr_image_filename'] ?? '',
            'bank_name' => $this->readText('bank_name', 100),
            'account_name' => $this->readText('account_name', 120),
            'account_number' => $this->readText('account_number', 64),
            'vnpay_enabled' => $this->readToggle('vnpay_enabled'),
            'vnpay_tmn_code' => $this->readText('vnpay_tmn_code', 64),
            'vnpay_hash_secret' => null,
            'vnpay_environment' => $this->readText('vnpay_environment', 16),
            'vnpay_localhost_url' => $this->readText('vnpay_localhost_url', 255),
            'vnpay_hosting_url' => $this->readText('vnpay_hosting_url', 255)
        ];
        if (!in_array($data['vnpay_environment'], ['localhost', 'hosting'], true)) {
            throw new DomainException('Môi trường VNPay không hợp lệ.');
        }

        $secretInput = $_POST['vnpay_hash_secret'] ?? '';
        if (!is_string($secretInput)) {
            throw new DomainException('HashSecret không hợp lệ.');
        }
        $secret = trim($secretInput);
        if ($secret !== '') {
            if (strlen($secret) > 255) {
                throw new DomainException('HashSecret không được vượt quá 255 ký tự.');
            }
            $data['vnpay_hash_secret'] = $secret;
        }
        return $data;
    }

    private function readToggle($key) {
        $value = $_POST[$key] ?? '0';
        if (!is_string($value) || !in_array($value, ['0', '1'], true)) {
            throw new DomainException('Giá trị bật/tắt không hợp lệ.');
        }
        return (int)$value;
    }

    private function readText($key, $maximumLength) {
        $value = $_POST[$key] ?? '';
        if (!is_string($value)) {
            throw new DomainException('Thông tin cấu hình không hợp lệ.');
        }
        $value = trim($value);
        $length = preg_match_all('/./us', $value);
        if ($length === false || $length > $maximumLength) {
            throw new DomainException('Một trường cấu hình vượt quá độ dài cho phép.');
        }
        return $value;
    }

    private function isValidBaseUrl($url) {
        if (!is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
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

    private function uploadQrImage($file) {
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $tmpName = $file['tmp_name'] ?? '';
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !is_string($tmpName)
            || $tmpName === ''
            || !is_uploaded_file($tmpName)) {
            throw new DomainException('Không thể tải ảnh QR lên.');
        }

        $size = filesize($tmpName);
        if ($size === false || $size < 1 || $size > 2 * 1024 * 1024) {
            throw new DomainException('Ảnh QR phải có dung lượng tối đa 2 MB.');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $imageInfo = getimagesize($tmpName);
        if (!isset($extensions[$mime]) || $imageInfo === false || $imageInfo['mime'] !== $mime) {
            throw new DomainException('Chỉ chấp nhận ảnh QR JPG, PNG hoặc WebP hợp lệ.');
        }

        $directory = PUBLIC_ROOT . '/uploads/payment/qr/';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Không thể tạo thư mục ảnh QR.');
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($tmpName, $directory . $filename)) {
            throw new RuntimeException('Không thể lưu ảnh QR.');
        }
        return $filename;
    }

    private function removeQrImage($filename) {
        if ($filename === null || $filename === '') {
            return true;
        }
        if (!is_string($filename) || !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/i', $filename)) {
            error_log('Không xóa ảnh QR do tên tệp không hợp lệ.');
            return false;
        }
        $path = PUBLIC_ROOT . '/uploads/payment/qr/' . $filename;
        if (!is_file($path) || unlink($path)) {
            return true;
        }
        if (is_file($path)) {
            error_log('Không thể xóa ảnh QR thanh toán cũ.');
        }
        return false;
    }

    private function safePostedValues($oldSettings) {
        $safe = [];
        foreach ([
            'cod_enabled', 'qr_enabled', 'bank_name', 'account_name', 'account_number',
            'vnpay_enabled', 'vnpay_tmn_code', 'vnpay_environment',
            'vnpay_localhost_url', 'vnpay_hosting_url'
        ] as $key) {
            if (isset($_POST[$key]) && is_string($_POST[$key])) {
                $safe[$key] = $_POST[$key];
            }
        }
        $safe['vnpay_hash_secret_configured'] = (bool)$oldSettings['vnpay_hash_secret_configured'];
        return $safe;
    }

    private function auditSnapshot($settings) {
        return [
            'cod_enabled' => (int)$settings['cod_enabled'],
            'qr_enabled' => (int)$settings['qr_enabled'],
            'qr_image_filename' => $settings['qr_image_filename'],
            'bank_name' => $settings['bank_name'],
            'account_name' => $settings['account_name'],
            'account_number' => $settings['account_number'],
            'vnpay_enabled' => (int)$settings['vnpay_enabled'],
            'vnpay_environment' => $settings['vnpay_environment'],
            'vnpay_localhost_url' => $settings['vnpay_localhost_url'],
            'vnpay_hosting_url' => $settings['vnpay_hosting_url']
        ];
    }
}
