<?php
class CategoryController extends Controller {
    private $categoryModel;

    public function __construct() {
        $this->categoryModel = $this->model('CategoryModel');
    }

    public function index() {
        $categories = $this->categoryModel->getAll();
        $notice = $_SESSION['category_notice'] ?? '';
        unset($_SESSION['category_notice']);
        $this->view('admin/categories/index', [
            'title' => 'Quản lý danh mục ví',
            'categories' => $categories,
            'notice' => $notice
        ]);
    }

    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name']);
            $slug = $this->createSlug($name);
            $description = trim($_POST['description']);
            $status = isset($_POST['status']) ? 1 : 0;

            $this->categoryModel->create($name, $slug, $description, $status);
            $this->redirect('admin/category');
        }
        $this->view('admin/categories/form', [
            'title' => 'Thêm danh mục mới',
            'category' => null
        ]);
    }

    public function edit($id) {
        $category = $this->categoryModel->getById($id);
        if (!$category) {
            $this->redirect('admin/category');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name']);
            $slug = $this->createSlug($name);
            $description = trim($_POST['description']);
            $status = isset($_POST['status']) ? 1 : 0;

            $this->categoryModel->update($id, $name, $slug, $description, $status);
            $this->redirect('admin/category');
        }

        $this->view('admin/categories/form', [
            'title' => 'Cập nhật danh mục',
            'category' => $category
        ]);
    }

    public function delete($id) {
        $this->requirePost();
        if ($this->categoryModel->hasProducts($id)) {
            $_SESSION['category_notice'] = 'Không thể xóa danh mục vì vẫn còn sản phẩm thuộc danh mục này.';
        } else {
            $this->categoryModel->delete($id);
            $_SESSION['category_notice'] = 'Đã xóa danh mục.';
        }
        $this->redirect('admin/category');
    }

    private function createSlug($str) {
        $str = mb_strtolower($str, 'UTF-8');
        $unicode = [
            'a'=>'á|à|ả|ã|ạ|ă|ắ|ặ|ằ|ẳ|ẵ|â|ấ|ầ|ẩ|ẫ|ậ',
            'd'=>'đ',
            'e'=>'é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ',
            'i'=>'í|ì|ỉ|ĩ|ị',
            'o'=>'ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ',
            'u'=>'ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự',
            'y'=>'ý|ỳ|ỷ|ỹ|ỵ',
        ];
        foreach ($unicode as $nonUnicode => $uni) {
            $str = preg_replace("/($uni)/i", $nonUnicode, $str);
        }
        $str = preg_replace('/[^a-z0-9\s-]/', '', $str);
        $str = preg_replace('/[\s-]+/', '-', trim($str));
        return $str;
    }
}