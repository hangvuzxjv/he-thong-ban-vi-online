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
        $id = (int)$id;
        $order = $this->orderModel->getById($id);
        if (!$order) {
            $this->redirect('admin/order');
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requirePost();
            $action = $_POST['action'] ?? '';
            try {
                if ($action === 'update_status') {
                    if (!$this->orderModel->updateStatus($id, $_POST['status'] ?? '')) {
                        $error = 'Không thể cập nhật trạng thái đơn hàng.';
                    }
                } elseif ($action === 'confirm_payment' || $action === 'refund_payment') {
                    $noteInput = $_POST['payment_note'] ?? '';
                    $note = is_string($noteInput) ? trim($noteInput) : '';
                    $noteLength = preg_match_all('/./us', $note);
                    if ($noteLength === false || $noteLength > 2000) {
                        throw new DomainException('Ghi chú thanh toán không được vượt quá 2000 ký tự.');
                    }
                    $this->orderModel->updatePaymentStatus(
                        $id,
                        $action,
                        $note
                    );
                } else {
                    $error = 'Thao tác không hợp lệ.';
                }
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }

            if ($error === '') {
                $this->redirect("admin/order/detail/$id");
            }
            $order = $this->orderModel->getById($id);
        }

        $details = $this->orderModel->getOrderDetails($id);
        $this->view('admin/orders/detail', [
            'title' => 'Chi tiết đơn hàng #' . $id,
            'order' => $order,
            'details' => $details,
            'error' => $error
        ]);
    }
}