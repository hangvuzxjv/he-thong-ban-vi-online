<?php
class BannerController extends Controller {
    private $bannerModel;

    public function __construct() {
        $this->bannerModel = $this->model('BannerModel');
    }

    public function index() {
        $result = $this->bannerModel->getAllAdmin($this->currentPage(), 15);
        $notice = $_SESSION['banner_notice'] ?? '';
        unset($_SESSION['banner_notice']);
        $this->view('admin/banners/index', [
            'title' => 'Quản lý banner',
            'banners' => $result['items'],
            'pagination' => $result['pagination'],
            'notice' => $notice
        ]);
    }

    public function create() {
        $banner = [
            'title' => '',
            'is_active' => 1,
            'image_filename' => ''
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $formData = $this->getFormData();
                $banner = array_merge($banner, $formData);
                $data = $this->validateFormData($formData);
                $imageFilename = $this->uploadImage($_FILES['image'] ?? null, true);
            } catch (RuntimeException $error) {
                $this->renderForm('Thêm banner', $banner, $error->getMessage());
                return;
            }

            $data['image_filename'] = $imageFilename;
            $bannerId = $this->bannerModel->create($data);
            $this->logActivity('banner.created', 'banner', $bannerId, null, [
                'title' => $data['title'],
                'image_filename' => $imageFilename,
                'is_active' => $data['is_active']
            ]);
            $_SESSION['banner_notice'] = 'Đã thêm banner.';
            $this->redirect('admin/banner');
        }

        $this->renderForm('Thêm banner', $banner);
    }

    public function edit($id) {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        $banner = $id !== false && $id > 0 ? $this->bannerModel->getById($id) : false;
        if (!$banner) {
            $this->redirect('admin/banner');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $formBanner = $banner;

            try {
                $formData = $this->getFormData();
                $formBanner = array_merge($banner, $formData);
                $data = $this->validateFormData($formData);
                $imageFilename = $this->uploadImage($_FILES['image'] ?? null, false);
            } catch (RuntimeException $error) {
                $this->renderForm('Cập nhật banner', $formBanner, $error->getMessage());
                return;
            }

            $data['image_filename'] = $imageFilename ?? $banner['image_filename'];
            $this->bannerModel->update($id, $data);
            $this->logActivity('banner.updated', 'banner', $id, [
                'title' => $banner['title'],
                'image_filename' => $banner['image_filename'],
                'is_active' => (int)$banner['is_active']
            ], [
                'title' => $data['title'],
                'image_filename' => $data['image_filename'],
                'is_active' => $data['is_active']
            ]);
            if ($imageFilename !== null && !$this->removeImage($banner['image_filename'])) {
                $_SESSION['banner_notice'] = 'Đã cập nhật banner nhưng không thể xóa ảnh cũ khỏi máy chủ.';
            } else {
                $_SESSION['banner_notice'] = 'Đã cập nhật banner.';
            }
            $this->redirect('admin/banner');
        }

        $this->renderForm('Cập nhật banner', $banner);
    }

    public function toggle($id) {
        $this->requirePost();
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1 || !$this->bannerModel->getById($id)) {
            $this->redirect('admin/banner');
        }

        $banner = $this->bannerModel->getById($id);
        $this->bannerModel->toggleStatus($id);
        $this->logActivity('banner.status_toggled', 'banner', $id, [
            'is_active' => (int)$banner['is_active']
        ], [
            'is_active' => (int)$banner['is_active'] === 1 ? 0 : 1
        ]);
        $_SESSION['banner_notice'] = 'Đã cập nhật trạng thái banner.';
        $this->redirect('admin/banner');
    }

    public function move($id, $direction) {
        $this->requirePost();
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1 || !in_array($direction, ['up', 'down'], true)) {
            $this->redirect('admin/banner');
        }

        $banner = $this->bannerModel->getById($id);
        if ($this->bannerModel->move($id, $direction)) {
            $updatedBanner = $this->bannerModel->getById($id);
            $this->logActivity('banner.order_changed', 'banner', $id, [
                'sort_order' => (int)$banner['sort_order']
            ], [
                'sort_order' => (int)$updatedBanner['sort_order']
            ]);
            $_SESSION['banner_notice'] = 'Đã cập nhật thứ tự banner.';
        } else {
            $_SESSION['banner_notice'] = 'Banner đang ở vị trí đầu hoặc cuối danh sách.';
        }
        $this->redirect('admin/banner');
    }

    public function delete($id) {
        $this->requirePost();
        $id = filter_var($id, FILTER_VALIDATE_INT);
        $banner = $id !== false && $id > 0 ? $this->bannerModel->getById($id) : false;
        if (!$banner) {
            $this->redirect('admin/banner');
        }

        $this->bannerModel->delete($id);
        $this->logActivity('banner.deleted', 'banner', $id, [
            'title' => $banner['title'],
            'image_filename' => $banner['image_filename'],
            'is_active' => (int)$banner['is_active'],
            'sort_order' => (int)$banner['sort_order']
        ]);
        $_SESSION['banner_notice'] = $this->removeImage($banner['image_filename'])
            ? 'Đã xóa banner.'
            : 'Đã xóa banner nhưng không thể xóa ảnh khỏi máy chủ.';
        $this->redirect('admin/banner');
    }

    private function renderForm($title, $banner, $error = '') {
        $this->view('admin/banners/form', [
            'title' => $title,
            'banner' => $banner,
            'error' => $error
        ]);
    }

    private function getFormData() {
        $title = $_POST['title'] ?? null;
        $isActive = $_POST['is_active'] ?? null;
        if (!is_string($title) || ($isActive !== null && $isActive !== '1')) {
            throw new RuntimeException('Dữ liệu banner gửi lên không hợp lệ.');
        }

        return [
            'title' => trim($title),
            'is_active' => $isActive === '1' ? 1 : 0
        ];
    }

    private function validateFormData($data) {
        if ($data['title'] === '' || mb_strlen($data['title'], 'UTF-8') > 255) {
            throw new RuntimeException('Tiêu đề là bắt buộc và không được vượt quá 255 ký tự.');
        }
        return $data;
    }

    private function uploadImage($file, $required) {
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                throw new RuntimeException('Vui lòng chọn ảnh banner.');
            }
            return null;
        }

        $tmpName = $file['tmp_name'] ?? '';
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !is_string($tmpName)
            || $tmpName === ''
            || !is_uploaded_file($tmpName)) {
            throw new RuntimeException('Không thể tải ảnh lên.');
        }

        $size = filesize($tmpName);
        if ($size === false || $size < 1 || $size > 2 * 1024 * 1024) {
            throw new RuntimeException('Ảnh phải có dung lượng tối đa 2 MB.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];
        $imageInfo = getimagesize($tmpName);
        if (!isset($extensions[$mime]) || $imageInfo === false || $imageInfo['mime'] !== $mime) {
            throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP hợp lệ.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        $targetDir = PUBLIC_ROOT . '/uploads/banners/';
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh banner.');
        }
        if (!move_uploaded_file($tmpName, $targetDir . $filename)) {
            throw new RuntimeException('Không thể lưu ảnh banner đã tải lên.');
        }

        return $filename;
    }

    private function removeImage($filename) {
        if (!is_string($filename) || !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/i', $filename)) {
            error_log('Không xóa ảnh banner do tên tệp không hợp lệ.');
            return false;
        }

        $path = PUBLIC_ROOT . '/uploads/banners/' . $filename;
        return !is_file($path) || unlink($path);
    }
}
