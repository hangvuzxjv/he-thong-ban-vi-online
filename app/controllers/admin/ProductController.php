<?php
class ProductController extends Controller {
    private $productModel;
    private $categoryModel;

    public function __construct() {
        $this->productModel = $this->model('ProductModel');
        $this->categoryModel = $this->model('CategoryModel');
    }

    public function index() {
        $filters = [
            'search' => $this->queryString('search'),
            'status' => $this->queryString('status'),
            'gender' => $this->queryString('gender'),
            'out_of_stock' => $this->queryString('out_of_stock') === '1' ? '1' : '',
            'low_stock' => $this->queryString('low_stock') === '1' ? '1' : ''
        ];
        if (!in_array($filters['status'], ['', '0', '1'], true)) {
            $filters['status'] = '';
        }
        if (!in_array($filters['gender'], ['', 'nam', 'nu', 'unisex'], true)) {
            $filters['gender'] = '';
        }

        $result = $this->productModel->getAllAdmin($filters, $this->currentPage(), 15);
        $notice = $_SESSION['product_notice'] ?? '';
        unset($_SESSION['product_notice']);
        $this->view('admin/products/index', [
            'title' => 'Quản lý sản phẩm ví',
            'products' => $result['items'],
            'pagination' => $result['pagination'],
            'filters' => $filters,
            'notice' => $notice
        ]);
    }

    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $colorName = $_POST['color_name'] ?? '';
            if (!is_string($colorName)) {
                $this->view('admin/products/form', [
                    'title' => 'Thêm sản phẩm ví mới',
                    'product' => null,
                    'productImages' => [],
                    'canFeatureAnotherProduct' => $this->productModel->canFeatureAnotherProduct(),
                    'error' => 'Tên màu không hợp lệ.'
                ]);
                return;
            }
            $colorName = trim($colorName);
            $colorCode = $_POST['color_code'] ?? '#000000';
            $initialStock = filter_var($_POST['stock_quantity'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0, 'max_range' => 2147483647]
            ]);
            if ($colorName !== '' && ($initialStock === false
                || !is_string($colorCode) || !preg_match('/^#[0-9a-fA-F]{6}$/', $colorCode))) {
                $this->view('admin/products/form', [
                    'title' => 'Thêm sản phẩm ví mới',
                    'product' => null,
                    'productImages' => [],
                    'canFeatureAnotherProduct' => $this->productModel->canFeatureAnotherProduct(),
                    'error' => 'Màu sắc hoặc tồn kho ban đầu không hợp lệ.'
                ]);
                return;
            }
            $gender = $this->validatedProductGender($_POST['gender'] ?? null);
            if ($gender === null) {
                $this->view('admin/products/form', [
                    'title' => 'Thêm sản phẩm ví mới',
                    'product' => null,
                    'productImages' => [],
                    'canFeatureAnotherProduct' => $this->productModel->canFeatureAnotherProduct(),
                    'error' => 'Vui lòng chọn đối tượng Nam, Nữ hoặc Unisex.'
                ]);
                return;
            }

            $isFeatured = isset($_POST['is_featured']) && $_POST['is_featured'] === '1';
            if ($isFeatured && !$this->productModel->canFeatureAnotherProduct()) {
                $this->view('admin/products/form', [
                    'title' => 'Thêm sản phẩm ví mới',
                    'product' => null,
                    'productImages' => [],
                    'canFeatureAnotherProduct' => false,
                    'error' => 'Chỉ có thể đánh dấu tối đa 8 sản phẩm nổi bật.'
                ]);
                return;
            }

            try {
                $thumbnail = $this->uploadImage($_FILES['thumbnail'] ?? null, 'default-wallet.jpg');
                $galleryImages = $this->uploadGalleryImages(
                    $this->normalizeGalleryFiles($_FILES['product_images'] ?? null)
                );
            } catch (RuntimeException $e) {
                $this->view('admin/products/form', [
                    'title' => 'Thêm sản phẩm ví mới',
                    'product' => null,
                    'productImages' => [],
                    'canFeatureAnotherProduct' => $this->productModel->canFeatureAnotherProduct(),
                    'error' => $e->getMessage()
                ]);
                return;
            }

            $categoryId = $this->categoryModel->getOrCreateUncategorizedId();
            $productId = $this->productModel->create([
                'category_id' => $categoryId,
                'name' => trim($_POST['name']),
                'price' => $_POST['price'],
                'sale_price' => $_POST['sale_price'],
                'material' => trim($_POST['material']),
                'dimensions' => trim($_POST['dimensions']),
                'description' => trim($_POST['description']),
                'thumbnail' => $thumbnail,
                'is_featured' => $isFeatured,
                'gender' => $gender
            ]);
            $this->logActivity('product.created', 'product', $productId, null, [
                'category_id' => $categoryId,
                'name' => trim($_POST['name']),
                'price' => $_POST['price'],
                'sale_price' => $_POST['sale_price'],
                'material' => trim($_POST['material']),
                'dimensions' => trim($_POST['dimensions']),
                'thumbnail' => $thumbnail,
                'is_featured' => $isFeatured ? 1 : 0,
                'gender' => $gender,
                'status' => 1
            ]);
            foreach ($galleryImages as $galleryImage) {
                $imageId = $this->productModel->addImage($productId, $galleryImage);
                $this->logActivity('product.image_added', 'product_image', $imageId, null, [
                    'product_id' => $productId,
                    'image' => $galleryImage
                ]);
            }

            if ($colorName !== '') {
                $variantId = $this->productModel->addVariant(
                    $productId,
                    $colorName,
                    $colorCode,
                    $initialStock,
                    (int)$_SESSION['user']['id']
                );
                $this->logActivity('product.variant_added', 'product_variant', $variantId, null, [
                    'product_id' => $productId,
                    'color_name' => $colorName,
                    'color_code' => $colorCode,
                    'stock_quantity' => $initialStock
                ]);
            }

            $this->redirect('admin/product');
        }

        $this->view('admin/products/form', [
            'title' => 'Thêm sản phẩm ví mới',
            'product' => null,
            'productImages' => [],
            'canFeatureAnotherProduct' => $this->productModel->canFeatureAnotherProduct()
        ]);
    }

    public function edit($id) {
        $product = $this->productModel->getById($id);
        if (!$product) {
            $this->redirect('admin/product');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $gender = $this->validatedProductGender($_POST['gender'] ?? null);
            if ($gender === null) {
                $this->view('admin/products/form', [
                    'title' => 'Cập nhật sản phẩm ví',
                    'product' => $product,
                    'productImages' => $this->productModel->getImages($id),
                    'canFeatureAnotherProduct' => $this->productModel->canFeatureAnotherProduct($id),
                    'error' => 'Vui lòng chọn đối tượng Nam, Nữ hoặc Unisex.'
                ]);
                return;
            }

            $isFeatured = isset($_POST['is_featured']) && $_POST['is_featured'] === '1';
            if ($isFeatured
                && (int)$product['is_featured'] !== 1
                && !$this->productModel->canFeatureAnotherProduct($id)) {
                $this->view('admin/products/form', [
                    'title' => 'Cập nhật sản phẩm ví',
                    'product' => $product,
                    'productImages' => $this->productModel->getImages($id),
                    'canFeatureAnotherProduct' => false,
                    'error' => 'Chỉ có thể đánh dấu tối đa 8 sản phẩm nổi bật.'
                ]);
                return;
            }

            try {
                $thumbnail = $this->uploadImage($_FILES['thumbnail'] ?? null, $product['thumbnail']);
                $galleryImages = $this->uploadGalleryImages(
                    $this->normalizeGalleryFiles($_FILES['product_images'] ?? null)
                );
            } catch (RuntimeException $e) {
                $this->view('admin/products/form', [
                    'title' => 'Cập nhật sản phẩm ví',
                    'product' => $product,
                    'productImages' => $this->productModel->getImages($id),
                    'canFeatureAnotherProduct' => $this->productModel->canFeatureAnotherProduct($id),
                    'error' => $e->getMessage()
                ]);
                return;
            }

            $categoryId = $this->categoryModel->getOrCreateUncategorizedId();
            $updatedProduct = [
                'category_id' => $categoryId,
                'name' => trim($_POST['name']),
                'price' => $_POST['price'],
                'sale_price' => $_POST['sale_price'],
                'material' => trim($_POST['material']),
                'dimensions' => trim($_POST['dimensions']),
                'description' => trim($_POST['description']),
                'thumbnail' => $thumbnail,
                'is_featured' => $isFeatured,
                'gender' => $gender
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
            'product' => $product,
            'productImages' => $this->productModel->getImages($id),
            'canFeatureAnotherProduct' => $this->productModel->canFeatureAnotherProduct($id),
            'notice' => $this->takeProductNotice(),
            'noticeType' => $this->takeProductNoticeType()
        ]);
    }

    public function bulkSetGender() {
        $this->requirePost();
        $gender = $this->validatedProductGender($_POST['gender'] ?? null);
        $submittedIds = $_POST['product_ids'] ?? null;
        if ($gender === null || !is_array($submittedIds) || empty($submittedIds)) {
            $_SESSION['product_notice'] = 'Chọn sản phẩm và giới tính hợp lệ trước khi gán.';
            $this->redirect('admin/product');
        }

        $productIds = [];
        foreach ($submittedIds as $submittedId) {
            if (!is_scalar($submittedId)) {
                $_SESSION['product_notice'] = 'Danh sách sản phẩm không hợp lệ.';
                $this->redirect('admin/product');
            }
            $productId = filter_var($submittedId, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1]
            ]);
            if ($productId === false) {
                $_SESSION['product_notice'] = 'Danh sách sản phẩm không hợp lệ.';
                $this->redirect('admin/product');
            }
            $productIds[(int)$productId] = (int)$productId;
        }
        $productIds = array_values($productIds);
        if (empty($productIds)) {
            $_SESSION['product_notice'] = 'Chọn ít nhất một sản phẩm.';
            $this->redirect('admin/product');
        }

        $products = $this->productModel->getByIds($productIds);
        if (count($products) !== count($productIds)) {
            $_SESSION['product_notice'] = 'Một hoặc nhiều sản phẩm không còn tồn tại.';
            $this->redirect('admin/product');
        }
        if (!$this->productModel->setGenderForProducts($productIds, $gender)) {
            throw new RuntimeException('Không thể gán giới tính cho các sản phẩm đã chọn.');
        }

        foreach ($products as $product) {
            $this->logActivity('product.gender_bulk_assigned', 'product', (int)$product['id'], [
                'gender' => $product['gender']
            ], [
                'gender' => $gender
            ]);
        }
        $genderLabels = ['nam' => 'Nam', 'nu' => 'Nữ', 'unisex' => 'Unisex'];
        $_SESSION['product_notice'] = 'Đã gán ' . $genderLabels[$gender] . ' cho ' . count($products) . ' sản phẩm.';
        $this->redirect('admin/product');
    }

    public function toggleFeatured($id) {
        $this->requirePost();
        $product = $this->productModel->getById($id);
        if (!$product) {
            $_SESSION['product_notice'] = 'Không tìm thấy sản phẩm.';
            $this->redirect('admin/product');
        }

        $oldValue = (int)$product['is_featured'];
        $newValue = $oldValue === 1 ? 0 : 1;
        if ($newValue === 1 && !$this->productModel->canFeatureAnotherProduct($id)) {
            $_SESSION['product_notice'] = 'Chỉ có thể đánh dấu tối đa 8 sản phẩm nổi bật.';
            $this->redirect('admin/product');
        }

        if (!$this->productModel->setFeatured($id, $newValue)) {
            throw new RuntimeException('Không thể cập nhật trạng thái sản phẩm nổi bật.');
        }
        $this->logActivity('product.featured_toggled', 'product', $id, [
            'is_featured' => $oldValue
        ], [
            'is_featured' => $newValue
        ]);
        $_SESSION['product_notice'] = $newValue === 1
            ? 'Đã đánh dấu sản phẩm nổi bật.'
            : 'Đã bỏ đánh dấu sản phẩm nổi bật.';
        $this->redirect('admin/product');
    }

    public function deleteImage($imageId, $productId) {
        $this->requirePost();
        $image = $this->productModel->getImage($imageId, $productId);
        if (!$image) {
            $this->redirect("admin/product/edit/$productId");
        }
        if (!$this->productModel->deleteImage($imageId, $productId)) {
            throw new RuntimeException('Không thể xóa ảnh khỏi cơ sở dữ liệu.');
        }
        $this->productModel->ensurePrimaryImage($productId);
        $fileIsUsed = $this->productModel->isImageFileUsed($image['image']);
        $fileRemoved = $fileIsUsed || $this->removeProductImageFile($image['image']);
        $this->logActivity('product.image_deleted', 'product_image', $imageId, [
            'product_id' => (int)$productId,
            'image' => $image['image']
        ]);
        if ($fileIsUsed) {
            $_SESSION['product_notice'] = 'Đã xóa ảnh khỏi sản phẩm. Tệp được giữ lại vì vẫn còn tham chiếu khác.';
            $_SESSION['product_notice_type'] = 'warning';
        } elseif ($fileRemoved) {
            $_SESSION['product_notice'] = 'Đã xóa ảnh sản phẩm.';
            $_SESSION['product_notice_type'] = 'success';
        } else {
            $_SESSION['product_notice'] = 'Ảnh đã được xóa khỏi cơ sở dữ liệu nhưng không thể xóa tệp trên máy chủ.';
            $_SESSION['product_notice_type'] = 'warning';
        }
        $this->redirect("admin/product/edit/$productId");
    }

    public function deleteThumbnail($productId) {
        $this->requirePost();
        $product = $this->productModel->getById($productId);
        if (!$product) {
            $this->redirect('admin/product');
        }

        $filename = (string)($product['thumbnail'] ?? '');
        if ($filename === '') {
            $this->redirect("admin/product/edit/$productId");
        }

        if (!$this->productModel->clearThumbnail($productId)) {
            throw new RuntimeException('Không thể xóa ảnh đại diện khỏi cơ sở dữ liệu.');
        }
        $this->logActivity('product.image_deleted', 'product', $productId, [
            'product_id' => (int)$productId,
            'image' => $filename,
            'image_type' => 'thumbnail'
        ]);

        $fileIsUsed = $this->productModel->isImageFileUsed($filename);
        $fileRemoved = $fileIsUsed || $this->removeProductImageFile($filename);
        if ($fileIsUsed) {
            $_SESSION['product_notice'] = 'Đã xóa ảnh đại diện. Tệp được giữ lại vì vẫn còn tham chiếu khác.';
            $_SESSION['product_notice_type'] = 'warning';
        } elseif ($fileRemoved) {
            $_SESSION['product_notice'] = 'Đã xóa ảnh đại diện.';
            $_SESSION['product_notice_type'] = 'success';
        } else {
            $_SESSION['product_notice'] = 'Ảnh đại diện đã được xóa khỏi cơ sở dữ liệu nhưng không thể xóa tệp trên máy chủ.';
            $_SESSION['product_notice_type'] = 'warning';
        }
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
            $this->requirePost();
            $colorNameInput = $_POST['color_name'] ?? '';
            $colorName = is_string($colorNameInput) ? trim($colorNameInput) : '';
            $colorCode = $_POST['color_code'] ?? '#000000';
            if ($colorName === '' || strlen($colorName) > 50
                || !is_string($colorCode) || !preg_match('/^#[0-9a-fA-F]{6}$/', $colorCode)) {
                $_SESSION['variant_notice'] = 'Tên màu hoặc mã màu không hợp lệ.';
                $this->redirect("admin/product/variants/$productId");
            }
            $variantId = $this->productModel->addVariant(
                $productId,
                $colorName,
                $colorCode,
                0,
                (int)$_SESSION['user']['id']
            );
            $this->logActivity('product.variant_added', 'product_variant', $variantId, null, [
                'product_id' => $productId,
                'color_name' => $colorName,
                'color_code' => $colorCode,
                'stock_quantity' => 0
            ]);
            $this->redirect("admin/product/variants/$productId");
        }

        $variants = $this->productModel->getVariants($productId);
        $notice = $_SESSION['variant_notice'] ?? '';
        unset($_SESSION['variant_notice']);
        $this->view('admin/products/variants', [
            'title' => 'Màu sắc: ' . $product['name'],
            'product' => $product,
            'variants' => $variants,
            'notice' => $notice
        ]);
    }

    public function deleteVariant($variantId, $productId) {
        $this->requirePost();
        if ($this->productModel->hasVariantOrderHistory($variantId)) {
            $_SESSION['variant_notice'] = 'Không thể xóa màu đã xuất hiện trong đơn hàng.';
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
                $_SESSION['variant_notice'] = 'Đã xóa màu sản phẩm.';
            } else {
                $_SESSION['variant_notice'] = 'Không tìm thấy màu sản phẩm.';
            }
        }
        $this->redirect("admin/product/variants/$productId");
    }

    public function restockVariant($variantId, $productId) {
        $this->requirePost();
        $variant = $this->productModel->getVariantById($variantId);
        if (!$variant || (int)$variant['product_id'] !== (int)$productId) {
            $_SESSION['variant_notice'] = 'Không tìm thấy màu sản phẩm cần nhập hàng.';
            $this->redirect("admin/product/variants/$productId");
        }

        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 100000]
        ]);
        if ($quantity === false) {
            $_SESSION['variant_notice'] = 'Số lượng nhập thêm phải từ 1 đến 100.000.';
            $this->redirect("admin/product/variants/$productId");
        }

        $inventoryModel = $this->model('InventoryModel');
        try {
            $change = $inventoryModel->quickImport(
                $variantId,
                $quantity,
                (int)$_SESSION['user']['id'],
                'Nhập kho từ trang màu sắc'
            );
        } catch (DomainException $e) {
            $_SESSION['variant_notice'] = $e->getMessage();
            $this->redirect("admin/product/variants/$productId");
        }
        $this->logActivity('product.variant_restocked', 'product_variant', $variantId, [
            'product_id' => (int)$productId,
            'color_name' => $variant['color_name'],
            'stock_quantity' => $change['before']
        ], [
            'product_id' => (int)$productId,
            'color_name' => $variant['color_name'],
            'stock_quantity' => $change['after'],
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
            'is_featured' => isset($product['is_featured']) ? (int)$product['is_featured'] : 0,
            'gender' => $product['gender'] ?? 'unisex',
            'status' => isset($product['status']) ? (int)$product['status'] : null
        ];
    }

    private function validatedProductGender($gender) {
        return is_string($gender) && in_array($gender, ['nam', 'nu', 'unisex'], true)
            ? $gender
            : null;
    }

    private function uploadImage($file, $default) {
        $uploadError = is_array($file) ? ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            return $default;
        }

        $tmpName = $file['tmp_name'] ?? '';
        if ($uploadError !== UPLOAD_ERR_OK || !is_string($tmpName) || $tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new RuntimeException('Không thể tải ảnh lên.');
        }

        $size = filesize($tmpName);
        if ($size === false || $size < 1 || $size > 2 * 1024 * 1024) {
            throw new RuntimeException('Ảnh không được vượt quá 2 MB.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];
        $imageInfo = getimagesize($tmpName);
        if (!isset($extensions[$mime])
            || $imageInfo === false
            || ($imageInfo['mime'] ?? '') !== $mime
            || (int)$imageInfo[0] < 1
            || (int)$imageInfo[1] < 1) {
            throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP hợp lệ.');
        }

        $targetDir = PUBLIC_ROOT . '/uploads/products/';
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
        }
        if (!chmod($targetDir, 0755)) {
            throw new RuntimeException('Không thể thiết lập quyền thư mục lưu ảnh.');
        }

        $imageLoaders = [
            'image/jpeg' => 'imagecreatefromjpeg',
            'image/png' => 'imagecreatefrompng',
            'image/webp' => 'imagecreatefromwebp'
        ];
        $imageLoader = $imageLoaders[$mime];
        if (function_exists('imagewebp') && function_exists($imageLoader)) {
            $sourceImage = $imageLoader($tmpName);
            if ($sourceImage === false) {
                throw new RuntimeException('Không thể đọc ảnh đã tải lên.');
            }

            $canvas = imagecreatetruecolor(1000, 1250);
            if ($canvas === false) {
                imagedestroy($sourceImage);
                throw new RuntimeException('Không thể xử lý ảnh đã tải lên.');
            }

            $white = imagecolorallocate($canvas, 255, 255, 255);
            if ($white === false || !imagefill($canvas, 0, 0, $white)) {
                imagedestroy($sourceImage);
                imagedestroy($canvas);
                throw new RuntimeException('Không thể xử lý ảnh đã tải lên.');
            }

            $scale = min(1000 / (int)$imageInfo[0], 1250 / (int)$imageInfo[1]);
            $width = max(1, (int)round((int)$imageInfo[0] * $scale));
            $height = max(1, (int)round((int)$imageInfo[1] * $scale));
            $left = (int)floor((1000 - $width) / 2);
            $top = (int)floor((1250 - $height) / 2);
            $resampled = imagecopyresampled($canvas, $sourceImage, $left, $top, 0, 0, $width, $height, (int)$imageInfo[0], (int)$imageInfo[1]);
            imagedestroy($sourceImage);
            if (!$resampled) {
                imagedestroy($canvas);
                throw new RuntimeException('Không thể xử lý ảnh đã tải lên.');
            }

            $filename = bin2hex(random_bytes(16)) . '.webp';
            $saved = imagewebp($canvas, $targetDir . $filename, 85);
            imagedestroy($canvas);
            if (!$saved) {
                if (is_file($targetDir . $filename)) {
                    unlink($targetDir . $filename);
                }
                throw new RuntimeException('Không thể lưu ảnh WebP đã xử lý.');
            }
        } else {
            $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
            if (!move_uploaded_file($tmpName, $targetDir . $filename)) {
                throw new RuntimeException('Không thể lưu ảnh đã tải lên.');
            }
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
        if (!is_string($filename)) {
            return false;
        }
        if ($filename === '') {
            return true;
        }
        if (!preg_match('/\A[a-z0-9][a-z0-9._-]*\z/i', $filename)
            || $filename === '.'
            || $filename === '..') {
            return false;
        }

        $uploadDirectory = realpath(PUBLIC_ROOT . '/uploads/products');
        if ($uploadDirectory === false) {
            return true;
        }
        $candidate = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;
        if (is_link($candidate)) {
            error_log('Từ chối xóa ảnh sản phẩm là symbolic link.');
            return false;
        }
        $path = realpath($candidate);
        if ($path === false) {
            return true;
        }
        if (dirname($path) !== $uploadDirectory || !is_file($path)) {
            error_log('Từ chối xóa ảnh nằm ngoài thư mục tải ảnh sản phẩm.');
            return false;
        }
        if (!unlink($path)) {
            error_log('Không thể xóa ảnh sản phẩm.');
            return false;
        }
        return true;
    }

    private function takeProductNotice() {
        $notice = $_SESSION['product_notice'] ?? '';
        unset($_SESSION['product_notice']);
        return is_string($notice) ? $notice : '';
    }

    private function takeProductNoticeType() {
        $noticeType = $_SESSION['product_notice_type'] ?? 'success';
        unset($_SESSION['product_notice_type']);
        return in_array($noticeType, ['success', 'warning', 'danger', 'info'], true)
            ? $noticeType
            : 'success';
    }
}