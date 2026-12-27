<?php
class HomeController extends Controller {
    private $productModel;
    private $bannerModel;
    private $flashSaleModel;

    public function __construct() {
        $this->productModel = $this->model('ClientProductModel');
        $this->bannerModel = $this->model('BannerModel');
        $this->flashSaleModel = $this->model('FlashSaleModel');
    }

    public function index() {
        $newProducts = $this->productModel->getNewestProducts(4);
        $featuredProducts = $this->productModel->getHomepageFeaturedProducts(
            array_column($newProducts, 'id'),
            4
        );
        $banners = $this->bannerModel->getActive();
        $flashSale = $this->flashSaleModel->getHomepageSale(4);
        if ($flashSale) {
            $saleItemsByProduct = [];
            foreach ($flashSale['items'] as $item) {
                $saleItemsByProduct[(int)$item['product_id']] = $item;
            }
            $flashSaleProducts = $this->productModel->getProductsByIds(array_keys($saleItemsByProduct));
            foreach ($flashSaleProducts as &$product) {
                $item = $saleItemsByProduct[(int)$product['id']];
                $product['flash_sale'] = array_merge($item, [
                    'flash_sale_active' => $flashSale['sale']['is_active'],
                    'is_upcoming' => !$flashSale['sale']['is_active'],
                    'remaining_seconds' => $flashSale['sale']['seconds_remaining']
                ]);
            }
            unset($product);
            $flashSale['products'] = $flashSaleProducts;
        }

        $wishlistIds = [];
        if (isset($_SESSION['user'])) {
            $wishlistIds = $this->model('WishlistModel')->getProductIdsByUser($_SESSION['user']['id']);
        }

        $this->view('client/home/index', [
            'title' => 'Trang chủ - Cửa Hàng Ví Da Cao Cấp',
            'newProducts' => $newProducts,
            'featuredProducts' => $featuredProducts,
            'banners' => $banners,
            'flashSale' => $flashSale,
            'wishlistIds' => $wishlistIds
        ]);
    }
}