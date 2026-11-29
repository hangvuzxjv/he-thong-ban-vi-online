<?php
class DashboardController extends Controller {
    public function index() {
        $orderModel = $this->model('OrderModel');
        $stats = $orderModel->getStats();

        $this->view('admin/dashboard/index', [
            'title' => 'Tổng quan hệ thống',
            'stats' => $stats
        ]);
    }
}