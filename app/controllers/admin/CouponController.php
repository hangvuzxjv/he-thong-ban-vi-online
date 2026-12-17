<?php
class CouponController extends Controller {
    private $couponModel;

    public function __construct() {
        $this->couponModel = $this->model('CouponModel');
    }

    public function index() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $code = strtoupper(trim($_POST['code']));
            $type = $_POST['discount_type'];
            $value = $_POST['discount_value'];
            $minOrder = $_POST['min_order'];
            $expiryDate = $_POST['expiry_date'];
            $couponId = $this->couponModel->create(
                $code,
                $type,
                $value,
                $minOrder,
                $expiryDate
            );
            $this->logActivity('coupon.created', 'coupon', $couponId, null, [
                'code' => $code,
                'discount_type' => $type,
                'discount_value' => $value,
                'min_order' => $minOrder,
                'expiry_date' => $expiryDate
            ]);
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
        $coupon = $this->couponModel->getById($id);
        if ($coupon) {
            $this->couponModel->delete($id);
            $this->logActivity('coupon.deleted', 'coupon', $id, [
                'code' => $coupon['code'],
                'discount_type' => $coupon['discount_type'],
                'discount_value' => $coupon['discount_value'],
                'min_order' => $coupon['min_order'],
                'expiry_date' => $coupon['expiry_date']
            ]);
        }
        $this->redirect('admin/coupon');
    }
}