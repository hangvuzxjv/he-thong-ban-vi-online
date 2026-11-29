<?php
class AccountController extends Controller {
    private $userModel;

    public function __construct() {
        if (!isset($_SESSION['user'])) {
            $this->redirect('auth/login');
        }
        $this->userModel = $this->model('ClientUserModel');
    }

    public function orders() {
        $orders = $this->userModel->getOrdersByUser($_SESSION['user']['id']);
        foreach ($orders as &$o) {
            $o['items'] = $this->userModel->getOrderDetails($o['id']);
        }

        $this->view('client/account/orders', [
            'title' => 'Lịch sử đơn hàng của tôi',
            'orders' => $orders
        ]);
    }
}