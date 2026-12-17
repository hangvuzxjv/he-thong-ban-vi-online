<?php
class ProductController extends Controller {
    private $productModel;
    private $categoryModel;

    public function __construct() {
        $this->productModel = $this->model('ProductModel');
        $this->categoryModel = $this->model('CategoryModel');
    }

    public function index() {
        $categoryId = filter_var($this->queryString('category_id'), FILTER_VALIDATE_INT);
        $filters = [
            'search' => $this->queryString('search'),
            'category_id' => $categoryId !== false && $categoryId > 0 ? (string)$categoryId : '',
            'status' => $this->queryString('status'),
            'out_of_stock' => $this->queryString('out_of_stock') === '1' ? '1' : ''
        ];
        if (!in_array($filters['status'], ['', '0', '1'], true)) {
            $filters['status'] = '';
        }

        $result = $this->productModel->getAllAdmin($filters, $this->currentPage(), 15);
        $notice = $_SESSION['product_notice'] ?? '';
        unset($_SESSION['product_notice']);
        $this->view('admin/products/index', [
            'title' => 'Quản lý sản phẩm ví',
            'products' => $result['items'],
            'pagination' => $result['pagination'],
            'filters' => $filters,
            'categories' => $this->categoryModel->getAll(),
            'notice' => $notice
        ]);
    }

    public function create() {
        $categories = $this->categoryModel->getAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $thumbnail = $this->uploadImage($_FILES['thumbnail'] ?? null, 'default-wallet.jpg');
            } catch (RuntimeException $e) {
                $this->view('admin/products/form', [
                    'title' => 'Thêm sản phẩm ví mới',
                    'categories' => $categories,
                    'product' => null,
                    'error' => $e->getMessage()
                ]);
                return;
            }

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
            $this->logActivity('product.created', 'product', $productId, null, [
                'category_id' => $_POST['category_id'],
                'name' => trim($_POST['name']),
                'price' => $_POST['price'],
                'sale_price' => $_POST['sale_price'],
                'material' => trim($_POST['material']),
                'dimensions' => trim($_POST['dimensions']),
                'thumbnail' => $thumbnail,
                'status' => 1
            ]);

            if (!empty($_POST['color_name'])) {
                $variantId = $this->productModel->addVariant(
                    $productId,
                    trim($_POST['color_name']),
                    $_POST['color_code'] ?? '#000000',
                    (int)$_POST['stock_quantity']
                );
                $this->logActivity('product.variant_added', 'product_variant', $variantId, null, [
                    'product_id' => $productId,
                    'color_name' => trim($_POST['color_name']),
                    'color_code' => $_POST['color_code'] ?? '#000000',
                    'stock_quantity' => (int)$_POST['stock_quantity']
                ]);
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
            try {
                $thumbnail = $this->uploadImage($_FILES['thumbnail'] ?? null, $product['thumbnail']);
            } catch (RuntimeException $e) {
                $this->view('admin/products/form', [
                    'title' => 'Cập nhật sản phẩm ví',
                    'categories' => $categories,
                    'product' => $product,
                    'error' => $e->getMessage()
                ]);
                return;
            }

            $updatedProduct = [
                'category_id' => $_POST['category_id'],
                'name' => trim($_POST['name']),
                'price' => $_POST['price'],
                'sale_price' => $_POST['sale_price'],
                'material' => trim($_POST['material']),
                'dimensions' => trim($_POST['dimensions']),
                'description' => trim($_POST['description']),
                'thumbnail' => $thumbnail
            ];
            $this->productModel->update($id, $updatedProduct);
            $updatedAuditValues = array_merge($updatedProduct, ['status' => $product['status']]);
            $this->logActivity('product.updated', 'product', $id, $this->productAuditValues($product), $this->productAuditValues($updatedAuditValues));

            $this->redirect('admin/product');
        }

        $this->view('admin/products/form', [
            'title' => 'Cập nhật sản phẩm ví',
            'categories' => $categories,
            'product' => $product
        ]);
    }

    public function delete($id) {
        $this->requirePost();
        $product = $this->productModel->getById($id);
        if (!$product) {
            $this->redirect('admin/product');
        }

        if ($this->productModel->hasOrderHistory($id)) {
            $this->productModel->hide($id);
            $this->logActivity('product.hidden', 'product', $id, [
                'status' => (int)$product['status']
            ], [
                'status' => 0
            ]);
            $_SESSION['product_notice'] = 'Sản phẩm đã có trong đơn hàng nên đã được ẩn thay vì xóa.';
        } else {
            $this->productModel->delete($id);
            $this->logActivity('product.deleted', 'product', $id, $this->productAuditValues($product));
            $_SESSION['product_notice'] = 'Đã xóa sản phẩm.';
        }
        $this->redirect('admin/product');
    }

    public function variants($productId) {
        $product = $this->productModel->getById($productId);
        if (!$product) {
            $this->redirect('admin/product');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $variantId = $this->productModel->addVariant(
                $productId,
                trim($_POST['color_name']),
                $_POST['color_code'],
                (int)$_POST['stock_quantity']
            );
            $this->logActivity('product.variant_added', 'product_variant', $variantId, null, [
                'product_id' => $productId,
                'color_name' => trim($_POST['color_name']),
                'color_code' => $_POST['color_code'],
                'stock_quantity' => (int)$_POST['stock_quantity']
            ]);
            $this->redirect("admin/product/variants/$productId");
        }

        $variants = $this->productModel->getVariants($productId);
        $notice = $_SESSION['variant_notice'] ?? '';
        unset($_SESSION['variant_notice']);
        $this->view('admin/products/variants', [
            'title' => 'Biến thể màu sắc: ' . $product['name'],
            'product' => $product,
            'variants' => $variants,
            'notice' => $notice
        ]);
    }

    public function deleteVariant($variantId, $productId) {
        $this->requirePost();
        if ($this->productModel->hasVariantOrderHistory($variantId)) {
            $_SESSION['variant_notice'] = 'Không thể xóa biến thể đã xuất hiện trong đơn hàng.';
        } else {
            $variant = $this->productModel->getVariantById($variantId);
            if ($variant && (int)$variant['product_id'] === (int)$productId) {
                $this->productModel->deleteVariant($variantId);
                $this->logActivity('product.variant_deleted', 'product_variant', $variantId, [
                    'product_id' => (int)$variant['product_id'],
                    'color_name' => $variant['color_name'],
                    'color_code' => $variant['color_code'],
                    'stock_quantity' => (int)$variant['stock_quantity']
                ]);
                $_SESSION['variant_notice'] = 'Đã xóa biến thể.';
            } else {
                $_SESSION['variant_notice'] = 'Không tìm thấy biến thể.';
            }
        }
        $this->redirect("admin/product/variants/$productId");
    }

    private function productAuditValues($product) {
        return [
            'category_id' => $product['category_id'] ?? null,
            'name' => $product['name'] ?? null,
            'price' => $product['price'] ?? null,
            'sale_price' => $product['sale_price'] ?? null,
            'material' => $product['material'] ?? null,
            'dimensions' => $product['dimensions'] ?? null,
            'thumbnail' => $product['thumbnail'] ?? null,
            'status' => isset($product['status']) ? (int)$product['status'] : null
        ];
    }

    private function uploadImage($file, $default) {
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $default;
        }

        $tmpName = $file['tmp_name'] ?? '';
        if ($file['error'] !== UPLOAD_ERR_OK || !is_string($tmpName) || $tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new RuntimeException('Không thể tải ảnh lên.');
        }

        $size = filesize($tmpName);
        if ($size === false || $size > 2 * 1024 * 1024) {
            throw new RuntimeException('Ảnh không được vượt quá 2 MB.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];
        if (!isset($extensions[$mime])) {
            throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        $targetDir = PUBLIC_ROOT . '/uploads/products/';
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
        }
        if (!chmod($targetDir, 0755)) {
            throw new RuntimeException('Không thể thiết lập quyền thư mục lưu ảnh.');
        }
        if (!move_uploaded_file($tmpName, $targetDir . $filename)) {
            throw new RuntimeException('Không thể lưu ảnh đã tải lên.');
        }

        return $filename;
    }
}