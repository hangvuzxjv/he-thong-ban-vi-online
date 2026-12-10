<?php
class CouponController extends Controller {
    private $couponModel;

    public function __construct() {
        $this->couponModel = $this->model('CouponModel');
    }

    public function index() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->couponModel->create(
                trim($_POST['code']),
                $_POST['discount_type'],
                $_POST['discount_value'],
                $_POST['min_order'],
                $_POST['expiry_date']
            );
            $this->redirect('admin/coupon');
        }

        $status = $this->queryString('status');
        $filters = [
            'search' => $this->queryString('search'),
            'status' => in_array($status, ['active', 'disabled', 'expired'], true) ? $status : ''
        ];
        $result = $this->couponModel->getAll($filters, $this->currentPage(), 15);
        $this->view('admin/coupons/index', [
            'title' => 'Quản lý mã giảm giá',
            'coupons' => $result['items'],
            'pagination' => $result['pagination'],
            'filters' => $filters
        ]);
    }

    public function delete($id) {
        $this->requirePost();
        $this->couponModel->delete($id);
        $this->redirect('admin/coupon');
    }
}