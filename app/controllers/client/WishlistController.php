<?php
class WishlistController extends Controller {
    public function toggle($productId) {
        $this->requirePost();
        if (!isset($_SESSION['user'])) {
            $this->redirect('login');
        }

        $wishlistModel = $this->model('WishlistModel');
        $result = $wishlistModel->toggleForUser(
            $_SESSION['user']['id'],
            (int)$productId
        );
        $_SESSION['user']['wishlist_count'] = $wishlistModel->countActiveByUser($_SESSION['user']['id']);
        $_SESSION['wishlist_notice'] = $result === null
            ? 'Sản phẩm hiện không còn được bán.'
            : ($result ? 'Đã thêm vào danh sách yêu thích.' : 'Đã xóa khỏi danh sách yêu thích.');
        $this->redirectToReturnUrl($productId);
    }

    public function remove($productId) {
        $this->requirePost();
        if (!isset($_SESSION['user'])) {
            $this->redirect('login');
        }

        $wishlistModel = $this->model('WishlistModel');
        $wishlistModel->removeForUser($_SESSION['user']['id'], (int)$productId);
        $_SESSION['user']['wishlist_count'] = $wishlistModel->countActiveByUser($_SESSION['user']['id']);
        $_SESSION['wishlist_notice'] = 'Đã xóa khỏi danh sách yêu thích.';
        $this->redirect('account/wishlist');
    }

    private function redirectToReturnUrl($productId) {
        $returnTo = $_POST['return_to'] ?? '';
        $returnTo = is_string($returnTo) ? $returnTo : '';
        $returnPath = parse_url($returnTo, PHP_URL_PATH);
        $basePath = rtrim((string)parse_url(BASE_URL, PHP_URL_PATH), '/');
        $basePath = $basePath === '' ? '' : $basePath;
        $allowedPrefix = $basePath . '/';

        if (is_string($returnPath)
            && strpos($returnPath, $allowedPrefix) === 0
            && parse_url($returnTo, PHP_URL_SCHEME) === null
            && parse_url($returnTo, PHP_URL_HOST) === null
            && strpbrk($returnTo, "\r\n\0") === false) {
            header('Location: ' . $returnTo);
            exit();
        }

        $this->redirect('product/detail/' . (int)$productId);
    }
}
