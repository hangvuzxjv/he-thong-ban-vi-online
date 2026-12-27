<?php
class ProductController extends Controller {
    private $productModel;

    public function __construct() {
        $this->productModel = $this->model('ClientProductModel');
    }

    public function index() {
        if (array_key_exists('cat', $_GET)) {
            header('Location: ' . BASE_URL . '/product', true, 301);
            exit;
        }

        $keywordInput = $_GET['q'] ?? '';
        $minPriceInput = $_GET['min_price'] ?? '';
        $maxPriceInput = $_GET['max_price'] ?? '';
        $colorInput = $_GET['color'] ?? '';
        $sortInput = $_GET['sort'] ?? 'newest';
        $genderInput = $_GET['gender'] ?? '';
        $pageInput = $_GET['page'] ?? 1;
        $featuredOnly = isset($_GET['featured']) && $_GET['featured'] === '1';
        $flashSaleOnly = isset($_GET['flash_sale']) && $_GET['flash_sale'] === '1';

        $keyword = $this->normalizeKeyword($keywordInput);
        $minPrice = is_string($minPriceInput) && $minPriceInput !== '' && is_numeric($minPriceInput)
            ? max(0, (int)$minPriceInput)
            : null;
        $maxPrice = is_string($maxPriceInput) && $maxPriceInput !== '' && is_numeric($maxPriceInput)
            ? max(0, (int)$maxPriceInput)
            : null;
        $colorCode = is_string($colorInput) && preg_match('/^#[0-9a-fA-F]{6}$/', $colorInput)
            ? strtoupper($colorInput)
            : '';
        $sort = is_string($sortInput) && in_array($sortInput, ['newest', 'price_asc', 'price_desc', 'name_asc', 'name_desc'], true)
            ? $sortInput
            : 'newest';
        $gender = is_string($genderInput) && in_array($genderInput, ['nam', 'nu'], true)
            ? $genderInput
            : '';
        $page = is_scalar($pageInput) ? max(1, (int)$pageInput) : 1;

        $colors = $this->productModel->getAvailableColors();
        $result = $this->productModel->filterProducts(
            $keyword,
            $sort,
            $minPrice,
            $maxPrice,
            $colorCode,
            $page,
            12,
            $featuredOnly,
            $gender,
            $flashSaleOnly
        );
        $wishlistIds = $this->getWishlistProductIds();
        $genderTitles = ['nam' => 'Ví nam', 'nu' => 'Ví nữ'];
        $genderLabel = $genderTitles[$gender] ?? '';

        $this->view('client/products/index', [
            'title' => $genderLabel !== ''
                ? $genderLabel
                : ($flashSaleOnly ? 'Đang flash sale' : ($featuredOnly ? 'Sản phẩm nổi bật' : 'Tất cả sản phẩm')),
            'colors' => $colors,
            'products' => $result['products'],
            'totalResults' => $result['total'],
            'currentPage' => $result['page'],
            'totalPages' => $result['total_pages'],
            'keyword' => $keyword,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'colorCode' => $colorCode,
            'sort' => $sort,
            'gender' => $gender,
            'genderLabel' => $genderLabel,
            'featuredOnly' => $featuredOnly,
            'flashSaleOnly' => $flashSaleOnly,
            'wishlistIds' => $wishlistIds
        ]);
    }

    public function suggestions() {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        $keyword = $this->normalizeKeyword($_GET['q'] ?? '');
        if (mb_strlen($keyword, 'UTF-8') < 2) {
            echo '[]';
            return;
        }

        $suggestions = $this->productModel->getSearchSuggestions($keyword, 5);
        foreach ($suggestions as &$suggestion) {
            $suggestion['price'] = (float)$suggestion['price'];
            $suggestion['image'] = !empty($suggestion['image'])
                ? BASE_URL . '/uploads/products/' . rawurlencode($suggestion['image'])
                : BASE_URL . '/assets/client/placeholder.svg';
        }
        unset($suggestion);

        $json = json_encode(
            $suggestions,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        if ($json === false) {
            throw new RuntimeException('Không thể tạo dữ liệu gợi ý tìm kiếm.');
        }
        echo $json;
    }

    public function detail($id) {
        $product = $this->productModel->getProductDetail($id);
        if (!$product) {
            $this->redirect('product');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user'])) {
            $rating = (int)$_POST['rating'];
            $comment = trim($_POST['comment']);
            if ($rating >= 1 && $rating <= 5 && !empty($comment)) {
                $reviewId = $this->productModel->addReview($_SESSION['user']['id'], $id, $rating, $comment);
                $this->logActivity('review.created', 'review', $reviewId, null, [
                    'product_id' => (int)$id,
                    'rating' => $rating
                ]);
                $this->redirect("product/detail/$id");
            }
        }

        $variants = $this->productModel->getVariantsByProduct($id);
        $productImages = $this->productModel->getProductImages($id);
        $flashSaleItems = $this->model('FlashSaleModel')->getCurrentItemsForProducts([(int)$id]);
        $reviews = $this->productModel->getReviewsByProduct($id);
        $cartQuantitiesByVariant = [];
        foreach ($_SESSION['cart'] ?? [] as $cartItem) {
            if (!is_array($cartItem)) {
                continue;
            }
            $variantId = (int)($cartItem['variant_id'] ?? 0);
            if ($variantId > 0) {
                $cartQuantitiesByVariant[$variantId] = ($cartQuantitiesByVariant[$variantId] ?? 0)
                    + max(0, (int)($cartItem['quantity'] ?? 0));
            }
        }
        $cartFeedback = null;
        $cartAddFeedback = $_SESSION['cart_add_feedback'] ?? [];
        $productId = (int)$product['id'];
        if (is_array($cartAddFeedback) && isset($cartAddFeedback[$productId]) && is_array($cartAddFeedback[$productId])) {
            $cartFeedback = $cartAddFeedback[$productId];
            unset($_SESSION['cart_add_feedback'][$productId]);
            if (empty($_SESSION['cart_add_feedback'])) {
                unset($_SESSION['cart_add_feedback']);
            }
        }
        $relatedProducts = $this->productModel->getRelatedProducts(
            $id,
            $product['sale_price'] ?: $product['price'],
            4
        );
        $wishlistIds = $this->getWishlistProductIds();

        $this->view('client/products/detail', [
            'title' => $product['name'],
            'product' => $product,
            'flashSale' => $flashSaleItems[(int)$id] ?? null,
            'variants' => $variants,
            'productImages' => $productImages,
            'reviews' => $reviews,
            'relatedProducts' => $relatedProducts,
            'wishlistIds' => $wishlistIds,
            'cartQuantitiesByVariant' => $cartQuantitiesByVariant,
            'cartFeedback' => $cartFeedback
        ]);
    }

    private function getWishlistProductIds() {
        if (!isset($_SESSION['user'])) {
            return [];
        }

        return $this->model('WishlistModel')->getProductIdsByUser($_SESSION['user']['id']);
    }

    private function normalizeKeyword($input) {
        if (!is_string($input)) {
            return '';
        }

        $keyword = preg_replace('/\s+/u', ' ', trim($input));
        return is_string($keyword) ? $keyword : trim($input);
    }
}