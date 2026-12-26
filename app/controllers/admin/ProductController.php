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
            'out_of_stock' => $this->queryString('out_of_stock') === '1' ? '1' : '',
            'low_stock' => $this->queryString('low_stock') === '1' ? '1' : ''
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
                $galleryImages = $this->uploadGalleryImages(
                    $this->normalizeGalleryFiles($_FILES['product_images'] ?? null)
                );
            } catch (RuntimeException $e) {
                $this->view('admin/products/form', [
                    'title' => 'Thêm sản phẩm ví mới',
                    'categories' => $categories,
                    'product' => null,
                    'productImages' => [],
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
            foreach ($galleryImages as $galleryImage) {
                $imageId = $this->productModel->addImage($productId, $galleryImage);
                $this->logActivity('product.image_added', 'product_image', $imageId, null, [
                    'product_id' => $productId,
                    'image' => $galleryImage
                ]);
            }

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
            'product' => null,
            'productImages' => []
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
                $galleryImages = $this->uploadGalleryImages(
                    $this->normalizeGalleryFiles($_FILES['product_images'] ?? null)
                );
            } catch (RuntimeException $e) {
                $this->view('admin/products/form', [
                    'title' => 'Cập nhật sản phẩm ví',
                    'categories' => $categories,
                    'product' => $product,
                    'productImages' => $this->productModel->getImages($id),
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
            foreach ($galleryImages as $galleryImage) {
                $imageId = $this->productModel->addImage($id, $galleryImage);
                $this->logActivity('product.image_added', 'product_image', $imageId, null, [
                    'product_id' => $id,
                    'image' => $galleryImage
                ]);
            }

            $this->redirect('admin/product');
        }

        $this->view('admin/products/form', [
            'title' => 'Cập nhật sản phẩm ví',
            'categories' => $categories,
            'product' => $product,
            'productImages' => $this->productModel->getImages($id)
        ]);
    }

    public function deleteImage($imageId, $productId) {
        $this->requirePost();
        $image = $this->productModel->getImage($imageId, $productId);
        if (!$image) {
            $this->redirect("admin/product/edit/$productId");
        }
        $this->productModel->deleteImage($imageId, $productId);
        $this->productModel->ensurePrimaryImage($productId);
        $this->removeProductImageFile($image['image']);
        $this->logActivity('product.image_deleted', 'product_image', $imageId, [
            'product_id' => (int)$productId,
            'image' => $image['image']
        ]);
        $this->redirect("admin/product/edit/$productId");
    }

    public function setPrimaryImage($imageId, $productId) {
        $this->requirePost();
        $image = $this->productModel->getImage($imageId, $productId);
        if ($image) {
            $this->productModel->setPrimaryImage($imageId, $productId);
            $this->logActivity('product.image_primary', 'product_image', $imageId, null, [
                'product_id' => (int)$productId,
                'image' => $image['image'],
                'is_primary' => 1
            ]);
        }
        $this->redirect("admin/product/edit/$productId");
    }

    public function updateImageOrder($imageId, $productId) {
        $this->requirePost();
        $image = $this->productModel->getImage($imageId, $productId);
        $sortOrder = filter_var($_POST['sort_order'] ?? null, FILTER_VALIDATE_INT);
        if ($image && $sortOrder !== false && $sortOrder >= 0) {
            $this->productModel->updateImageOrder($imageId, $productId, $sortOrder);
            $this->logActivity('product.image_order', 'product_image', $imageId, [
                'sort_order' => (int)$image['sort_order']
            ], [
                'sort_order' => (int)$sortOrder
            ]);
        }
        $this->redirect("admin/product/edit/$productId");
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

    public function restockVariant($variantId, $productId) {
        $this->requirePost();
        $variant = $this->productModel->getVariantById($variantId);
        if (!$variant || (int)$variant['product_id'] !== (int)$productId) {
            $_SESSION['variant_notice'] = 'Không tìm thấy biến thể cần nhập hàng.';
            $this->redirect("admin/product/variants/$productId");
        }

        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 100000]
        ]);
        if ($quantity === false) {
            $_SESSION['variant_notice'] = 'Số lượng nhập thêm phải từ 1 đến 100.000.';
            $this->redirect("admin/product/variants/$productId");
        }

        $oldStock = (int)$variant['stock_quantity'];
        $this->productModel->restockVariant($variantId, $quantity);
        $this->logActivity('product.variant_restocked', 'product_variant', $variantId, [
            'product_id' => (int)$productId,
            'color_name' => $variant['color_name'],
            'stock_quantity' => $oldStock
        ], [
            'product_id' => (int)$productId,
            'color_name' => $variant['color_name'],
            'stock_quantity' => $oldStock + (int)$quantity,
            'added_quantity' => (int)$quantity
        ]);
        $_SESSION['variant_notice'] = 'Đã nhập thêm ' . (int)$quantity . ' sản phẩm.';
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

    private function normalizeGalleryFiles($files) {
        if (!is_array($files) || !isset($files['name']) || !is_array($files['name'])) {
            return [];
        }
        $normalized = [];
        foreach ($files['name'] as $index => $name) {
            if (!is_string($name) || $name === '') {
                continue;
            }
            $normalized[] = [
                'name' => $name,
                'type' => $files['type'][$index] ?? '',
                'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$index] ?? 0
            ];
        }
        return $normalized;
    }

    private function uploadGalleryImages($files) {
        $filenames = [];
        foreach ($files as $file) {
            $filename = $this->uploadImage($file, null);
            if ($filename !== null) {
                $filenames[] = $filename;
            }
        }
        return $filenames;
    }

    private function removeProductImageFile($filename) {
        if (!is_string($filename) || !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/i', $filename)) {
            return;
        }
        $path = PUBLIC_ROOT . '/uploads/products/' . $filename;
        if (is_file($path) && !unlink($path)) {
            error_log('Không thể xóa ảnh sản phẩm.');
        }
    }
}