<?php
class OrderController extends Controller {
    private $orderModel;

    public function __construct() {
        $this->orderModel = $this->model('OrderModel');
    }

    public function index() {
        $orders = $this->orderModel->getAll();
        $this->view('admin/orders/index', [
            'title' => 'Quản lý đơn hàng',
            'orders' => $orders
        ]);
    }

    public function detail($id) {
        $order = $this->orderModel->getById($id);
        if (!$order) {
            $this->redirect('admin/order');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->orderModel->updateStatus($id, $_POST['status']);
            $this->redirect("admin/order/detail/$id");
        }

        $details = $this->orderModel->getOrderDetails($id);
        $this->view('admin/orders/detail', [
            'title' => 'Chi tiết đơn hàng #' . $id,
            'order' => $order,
            'details' => $details
        ]);
    }
}