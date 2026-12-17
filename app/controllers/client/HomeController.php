<?php
class HomeController extends Controller {
    private $productModel;
    private $bannerModel;

    public function __construct() {
        $this->productModel = $this->model('ClientProductModel');
        $this->bannerModel = $this->model('BannerModel');
    }

    public function index() {
        $categories = $this->productModel->getActiveCategories();
        $products = $this->productModel->getFeaturedProducts(8);
        $banners = $this->bannerModel->getActive();

        $wishlistIds = [];
        if (isset($_SESSION['user'])) {
            $wishlistIds = $this->model('WishlistModel')->getProductIdsByUser($_SESSION['user']['id']);
        }

        $this->view('client/home/index', [
            'title' => 'Trang chủ - Cửa Hàng Ví Da Cao Cấp',
            'categories' => $categories,
            'products' => $products,
            'banners' => $banners,
            'wishlistIds' => $wishlistIds
        ]);
    }
}