<?php
class HomeController extends Controller {
    private $productModel;

    public function __construct() {
        $this->productModel = $this->model('ClientProductModel');
    }

    public function index() {
        $categories = $this->productModel->getActiveCategories();
        $products = $this->productModel->getFeaturedProducts(8);

        $this->view('client/home/index', [
            'title' => 'Trang chủ - Cửa Hàng Ví Da Cao Cấp',
            'categories' => $categories,
            'products' => $products
        ]);
    }
}