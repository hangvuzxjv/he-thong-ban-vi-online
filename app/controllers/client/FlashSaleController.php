<?php
class FlashSaleController extends Controller {
    public function index() {
        $sale = $this->model('FlashSaleModel')->getSaleForCustomerPage();
        $products = [];
        if ($sale) {
            $productModel = $this->model('ClientProductModel');
            $saleItems = [];
            foreach ($sale['items'] as $item) {
                $saleItems[(int)$item['product_id']] = $item;
            }
            $products = $productModel->getProductsByIds(array_keys($saleItems));
            foreach ($products as &$product) {
                $item = $saleItems[(int)$product['id']];
                $product['flash_sale'] = array_merge($item, [
                    'flash_sale_active' => $sale['sale']['is_active'],
                    'is_upcoming' => !$sale['sale']['is_active'],
                    'remaining_seconds' => $sale['sale']['seconds_remaining']
                ]);
            }
            unset($product);
        }
        $this->view('client/flash-sale/index', [
            'title' => 'Flash sale',
            'sale' => $sale,
            'products' => $products,
            'wishlistIds' => isset($_SESSION['user'])
                ? $this->model('WishlistModel')->getProductIdsByUser($_SESSION['user']['id'])
                : []
        ]);
    }
}
