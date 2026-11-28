<?php
class HomeController extends Controller {
    public function index() {
        $db = new Database();
        $products = $db->queryAll("SELECT * FROM products");

        $this->view('client/home/index', [
            'title' => 'Trang chủ - Shop Ví Da',
            'products' => $products
        ]);
    }
}
