<?php
class OrderController extends Controller {
    private $orderModel;

    public function __construct() {
        $this->orderModel = $this->model('OrderModel');
    }

    public function index() {
        $filters = [
            'method'=>$this->queryString('method'),'special'=>$this->queryString('special'),
            'search' => $this->queryString('search'),
            'status' => $this->queryString('status'),
            'payment_status' => $this->queryString('payment_status'),
            'date_from' => $this->validDate($this->queryString('date_from')),
            'date_to' => $this->validDate($this->queryString('date_to')),
            'risk' => $this->queryString('risk')
        ];
        if (!in_array($filters['status'], array_keys(OrderFlow::STATES), true)) {
            $filters['status'] = '';
        }
        if (!in_array($filters['payment_status'], ['unpaid','paid','refunded','refund_pending','failed','awaiting'], true)) {
            $filters['payment_status'] = '';
        }
        if (!in_array($filters['risk'], ['review', 'fraud', 'restricted'], true)) {
            $filters['risk'] = '';
        }

        $_SESSION['order_list_filters']=http_build_query($filters+['page'=>$this->currentPage()]);
        $result = $this->orderModel->getAll($filters, $this->currentPage(), 15);
        $this->view('admin/orders/index', [
            'title' => 'Quản lý đơn hàng',
            'counts'=>array_column($this->orderModel->queryAll('SELECT status, COUNT(*) AS total FROM orders GROUP BY status'),'total','status'),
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
                    $transition = $this->orderModel->updateStatus(
                        $id,
                        $_POST['status'] ?? '',
                        (int)$_SESSION['user']['id'], $_POST
                    );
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
                } elseif ($action === 'confirm_violation') {
                    $violationType = $_POST['violation_type'] ?? '';
                    $reason = trim((string)($_POST['violation_reason'] ?? ''));
                    $note = trim((string)($_POST['admin_note'] ?? ''));
                    if ($reason === '') {
                        throw new DomainException('Vui lòng nhập lý do vi phạm.');
                    }
                    $result = $this->orderModel->confirmViolation(
                        $id,
                        $violationType,
                        $reason,
                        $note,
                        (int)$_SESSION['user']['id']
                    );
                    if (($result['status'] ?? '') === 'already_confirmed') {
                        $error = 'Vi phạm này đã được ghi nhận; không trừ điểm lặp.';
                    } else {
                        $this->logActivity('order.violation_confirmed', 'order', $id, null, $result);
                    }
                } elseif ($action === 'undo_violation') {
                    $reviewId = filter_var($_POST['review_id'] ?? null, FILTER_VALIDATE_INT);
                    if (!$reviewId || !$this->orderModel->queryOne('SELECT id FROM order_risk_reviews WHERE order_id=? AND id=?',[$id,$reviewId])) {
                        throw new DomainException('Không tìm thấy bản ghi vi phạm.');
                    }
                    $result = $this->orderModel->undoViolation(
                        (int)$reviewId,
                        (int)$_SESSION['user']['id']
                    );
                    if ($result) {
                        $this->logActivity('order.violation_undone', 'order', $id, null, $result);
                    }
                } elseif ($action === 'approve_cod_review') {
                    $this->orderModel->approveCodReview(
                        $id,
                        (int)$_SESSION['user']['id']
                    );
                    $this->logActivity('order.cod_review_approved', 'order', $id);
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
        $reputationSummary = null;
        $riskReviews = [];
        if (!empty($order['user_id'])) {
            $antiFraud = $this->model('AntiFraudModel');
            $reputationSummary = $antiFraud->getCustomerSummary((int)$order['user_id']);
            $riskReviews = $antiFraud->queryAll(
                'SELECT rr.*, u.fullname AS reviewer_name
                 FROM order_risk_reviews rr
                 LEFT JOIN users u ON u.id = rr.reviewed_by
                 WHERE rr.order_id = ?
                 ORDER BY rr.reviewed_at DESC',
                [$id]
            );
        }
        $this->view('admin/orders/detail', [
            'title' => 'Chi tiết đơn hàng #' . $id,
            'order' => $order,
            'details' => $details,
            'error' => $error,
            'reputationSummary' => $reputationSummary,
            'riskReviews' => $riskReviews,
            'flow'=>$this->orderModel->flow($id),
            'events'=>$this->orderModel->timeline($id),
            'rules'=>$this->model('AntiFraudModel')->getSettings()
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
