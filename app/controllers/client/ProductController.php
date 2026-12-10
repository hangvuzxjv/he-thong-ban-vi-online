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
        $sort = is_string($sortInput) && in_array($sortInput, ['newest', 'price_asc', 'price_desc', 'name_asc'], true)
            ? $sortInput
            : 'newest';
        $availability = is_string($availabilityInput) && in_array($availabilityInput, ['all', 'in_stock', 'out_of_stock'], true)
            ? $availabilityInput
            : 'all';
        $page = is_scalar($pageInput) ? max(1, (int)$pageInput) : 1;

        $categories = $this->productModel->getActiveCategories();
        $result = $this->productModel->filterProducts(
            $keyword,
            $categoryId,
            $sort,
            $minPrice,
            $maxPrice,
            $availability,
            $page,
            12
        );
        $wishlistIds = $this->getWishlistProductIds();

        $this->view('client/products/index', [
            'title' => 'Tất cả mẫu ví da',
            'categories' => $categories,
            'products' => $result['products'],
            'totalResults' => $result['total'],
            'currentPage' => $result['page'],
            'totalPages' => $result['total_pages'],
            'keyword' => $keyword,
            'categoryId' => $categoryId,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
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
                $this->productModel->addReview($_SESSION['user']['id'], $id, $rating, $comment);
                $this->redirect("product/detail/$id");
            }
        }

        $variants = $this->productModel->getVariantsByProduct($id);
        $reviews = $this->productModel->getReviewsByProduct($id);
        $categories = $this->productModel->getActiveCategories();
        $wishlistIds = $this->getWishlistProductIds();

        $this->view('client/products/detail', [
            'title' => $product['name'],
            'categories' => $categories,
            'product' => $product,
            'variants' => $variants,
            'reviews' => $reviews,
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