<?php
class ProductController extends Controller {
    private $productModel;
    private $categoryModel;

    public function __construct() {
        $this->productModel = $this->model('ProductModel');
        $this->categoryModel = $this->model('CategoryModel');
    }

    public function index() {
        $products = $this->productModel->getAllAdmin();
        $this->view('admin/products/index', [
            'title' => 'Quản lý sản phẩm ví',
            'products' => $products
        ]);
    }

    public function create() {
        $categories = $this->categoryModel->getAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $thumbnail = $this->uploadImage($_FILES['thumbnail'] ?? null, 'default-wallet.jpg');

            $productId = $this->productModel->create([
                'category_id' => $_POST['category_id'],
                'name' => trim($_POST['name']),
                'price' => $_POST['price'],
                'sale_price' => $_POST['sale_price'],
                'material' => trim($_POST['material']),
                'dimensions' => trim($_POST['dimensions']),
                'description' => trim($_POST['description']),
                'thumbnail' => $thumbnail
            ]);

            if (!empty($_POST['color_name'])) {
                $this->productModel->addVariant(
                    $productId,
                    trim($_POST['color_name']),
                    $_POST['color_code'] ?? '#000000',
                    (int)$_POST['stock_quantity']
                );
            }

            $this->redirect('admin/product');
        }

        $this->view('admin/products/form', [
            'title' => 'Thêm sản phẩm ví mới',
            'categories' => $categories,
            'product' => null
        ]);
    }

    public function edit($id) {
        $product = $this->productModel->getById($id);
        if (!$product) {
            $this->redirect('admin/product');
        }

        $categories = $this->categoryModel->getAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $thumbnail = $this->uploadImage($_FILES['thumbnail'] ?? null, $product['thumbnail']);

            $this->productModel->update($id, [
                'category_id' => $_POST['category_id'],
                'name' => trim($_POST['name']),
                'price' => $_POST['price'],
                'sale_price' => $_POST['sale_price'],
                'material' => trim($_POST['material']),
                'dimensions' => trim($_POST['dimensions']),
                'description' => trim($_POST['description']),
                'thumbnail' => $thumbnail
            ]);

            $this->redirect('admin/product');
        }

        $this->view('admin/products/form', [
            'title' => 'Cập nhật sản phẩm ví',
            'categories' => $categories,
            'product' => $product
        ]);
    }

    public function delete($id) {
        $this->productModel->delete($id);
        $this->redirect('admin/product');
    }

    public function variants($productId) {
        $product = $this->productModel->getById($productId);
        if (!$product) {
            $this->redirect('admin/product');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->productModel->addVariant(
                $productId,
                trim($_POST['color_name']),
                $_POST['color_code'],
                (int)$_POST['stock_quantity']
            );
            $this->redirect("admin/product/variants/$productId");
        }

        $variants = $this->productModel->getVariants($productId);
        $this->view('admin/products/variants', [
            'title' => 'Biến thể màu sắc: ' . $product['name'],
            'product' => $product,
            'variants' => $variants
        ]);
    }

    public function deleteVariant($variantId, $productId) {
        $this->productModel->deleteVariant($variantId);
        $this->redirect("admin/product/variants/$productId");
    }

    private function uploadImage($file, $default) {
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = time() . '_' . uniqid() . '.' . $ext;
            $targetDir = PUBLIC_ROOT . '/uploads/products/';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            if (move_uploaded_file($file['tmp_name'], $targetDir . $filename)) {
                return $filename;
            }
        }
        return $default;
    }
}