<?php
class UserController extends Controller {
    private $userModel;

    public function __construct() {
        $this->userModel = $this->model('UserModel');
    }

    public function index() {
        $users = $this->userModel->getAll();
        $this->view('admin/users/index', [
            'title' => 'Quản lý người dùng',
            'users' => $users
        ]);
    }

    public function toggle($id) {
        $this->requirePost();
        $this->userModel->toggleStatus($id);
        $this->redirect('admin/user');
    }
}