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

        $coupons = $this->couponModel->getAll();
        $this->view('admin/coupons/index', [
            'title' => 'Quản lý mã giảm giá',
            'coupons' => $coupons
        ]);
    }

    public function delete($id) {
        $this->requirePost();
        $this->couponModel->delete($id);
        $this->redirect('admin/coupon');
    }
}