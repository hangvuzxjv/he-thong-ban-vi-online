<?php
class OrderController extends Controller {
    private $orderModel;

    public function __construct() {
        $this->orderModel = $this->model('OrderModel');
    }

    public function index() {
        $filters = [
            'search' => $this->queryString('search'),
            'status' => $this->queryString('status'),
            'payment_status' => $this->queryString('payment_status'),
            'date_from' => $this->validDate($this->queryString('date_from')),
            'date_to' => $this->validDate($this->queryString('date_to'))
        ];
        if (!in_array($filters['status'], ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
            $filters['status'] = '';
        }
        if (!in_array($filters['payment_status'], ['unpaid', 'paid', 'refunded'], true)) {
            $filters['payment_status'] = '';
        }

        $result = $this->orderModel->getAll($filters, $this->currentPage(), 15);
        $this->view('admin/orders/index', [
            'title' => 'Quản lý đơn hàng',
            'orders' => $result['items'],
            'pagination' => $result['pagination'],
            'filters' => $filters
        ]);
    }

    private function validDate($value) {
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : '';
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
                    $transition = $this->orderModel->updateStatus($id, $_POST['status'] ?? '');
                    if (!$transition) {
                        $error = 'Không thể cập nhật trạng thái đơn hàng.';
                    } else {
                        $this->logActivity('order.status_updated', 'order', $id, $transition['old'], $transition['new']);
                    }
                } elseif ($action === 'confirm_payment' || $action === 'refund_payment') {
                    $noteInput = $_POST['payment_note'] ?? '';
                    $note = is_string($noteInput) ? trim($noteInput) : '';
                    $noteLength = preg_match_all('/./us', $note);
                    if ($noteLength === false || $noteLength > 2000) {
                        throw new DomainException('Ghi chú thanh toán không được vượt quá 2000 ký tự.');
                    }
                    $transition = $this->orderModel->updatePaymentStatus(
                        $id,
                        $action,
                        $note
                    );
                    $this->logActivity('order.payment_updated', 'order', $id, $transition['old'], $transition['new']);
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

    public function paymentSettings() {
        require_once APP_ROOT . '/controllers/admin/PaymentSettingsController.php';
        (new PaymentSettingsController())->index();
    }

    public function savePaymentSettings() {
        require_once APP_ROOT . '/controllers/admin/PaymentSettingsController.php';
        (new PaymentSettingsController())->save();
    }

}