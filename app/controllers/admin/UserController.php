<?php
class UserController extends Controller {
    private $userModel;

    public function __construct() {
        $this->userModel = $this->model('UserModel');
    }

    public function index() {
        $role = $this->queryString('role');
        $filters = [
            'search' => $this->queryString('search'),
            'role' => in_array($role, ['admin', 'customer', 'client'], true) ? $role : '',
            'locked' => in_array($this->queryString('locked'), ['0', '1'], true)
                ? $this->queryString('locked')
                : ''
        ];
        $result = $this->userModel->getAll($filters, $this->currentPage(), 15);
        $this->view('admin/users/index', [
            'title' => 'Quản lý người dùng',
            'users' => $result['items'],
            'pagination' => $result['pagination'],
            'filters' => $filters
        ]);
    }

    public function toggle($id) {
        $this->requirePost();
        $this->userModel->toggleStatus($id);
        $this->redirect('admin/user');
    }
}