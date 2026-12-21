<?php
class ProductController extends Controller {
    private $productModel;

    public function __construct() {
        $this->productModel = $this->model('ClientProductModel');
    }

    public function index() {
        $keywordInput = $_GET['q'] ?? '';
        $categoryInput = $_GET['cat'] ?? 0;
        $minPriceInput = $_GET['min_price'] ?? '';
        $maxPriceInput = $_GET['max_price'] ?? '';
        $colorInput = $_GET['color'] ?? '';
        $sortInput = $_GET['sort'] ?? 'newest';
        $availabilityInput = $_GET['stock'] ?? 'all';
        $pageInput = $_GET['page'] ?? 1;

        $keyword = is_string($keywordInput) ? trim($keywordInput) : '';
        $categoryId = is_scalar($categoryInput) ? max(0, (int)$categoryInput) : 0;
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
        $availability = is_string($availabilityInput) && in_array($availabilityInput, ['all', 'in_stock', 'out_of_stock'], true)
            ? $availabilityInput
            : 'all';
        $page = is_scalar($pageInput) ? max(1, (int)$pageInput) : 1;

        $categories = $this->productModel->getActiveCategories();
        $colors = $this->productModel->getAvailableColors();
        $result = $this->productModel->filterProducts(
            $keyword,
            $categoryId,
            $sort,
            $minPrice,
            $maxPrice,
            $availability,
            $colorCode,
            $page,
            12
        );
        $wishlistIds = $this->getWishlistProductIds();

        $this->view('client/products/index', [
            'title' => 'Tất cả mẫu ví da',
            'categories' => $categories,
            'colors' => $colors,
            'products' => $result['products'],
            'totalResults' => $result['total'],
            'currentPage' => $result['page'],
            'totalPages' => $result['total_pages'],
            'keyword' => $keyword,
            'categoryId' => $categoryId,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'colorCode' => $colorCode,
            'sort' => $sort,
            'availability' => $availability,
            'wishlistIds' => $wishlistIds
        ]);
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
        $reviews = $this->productModel->getReviewsByProduct($id);
        $relatedProducts = $this->productModel->getRelatedProducts($product['category_id'], $id, 4);
        $categories = $this->productModel->getActiveCategories();
        $wishlistIds = $this->getWishlistProductIds();

        $this->view('client/products/detail', [
            'title' => $product['name'],
            'categories' => $categories,
            'product' => $product,
            'variants' => $variants,
            'productImages' => $productImages,
            'reviews' => $reviews,
            'relatedProducts' => $relatedProducts,
            'wishlistIds' => $wishlistIds
        ]);
    }

    private function getWishlistProductIds() {
        if (!isset($_SESSION['user'])) {
            return [];
        }

        return $this->model('WishlistModel')->getProductIdsByUser($_SESSION['user']['id']);
    }
}