<?php
class ProductController extends Controller {
    private $productModel;

    public function __construct() {
        $this->productModel = $this->model('ClientProductModel');
    }

    public function index() {
        $keyword = trim($_GET['q'] ?? '');
        $categoryId = (int)($_GET['cat'] ?? 0);
        $sort = $_GET['sort'] ?? 'newest';

        $categories = $this->productModel->getActiveCategories();
        $products = $this->productModel->filterProducts($keyword, $categoryId, $sort);

        $this->view('client/products/index', [
            'title' => 'Tất cả mẫu ví da',
            'categories' => $categories,
            'products' => $products,
            'keyword' => $keyword,
            'categoryId' => $categoryId,
            'sort' => $sort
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

        $this->view('client/products/detail', [
            'title' => $product['name'],
            'categories' => $categories,
            'product' => $product,
            'variants' => $variants,
            'reviews' => $reviews
        ]);
    }
}