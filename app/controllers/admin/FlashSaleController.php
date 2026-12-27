<?php
class FlashSaleController extends Controller {
    private $flashSaleModel;

    public function __construct() {
        $this->flashSaleModel = $this->model('FlashSaleModel');
    }

    public function index() {
        $result = $this->flashSaleModel->getAdminSales($this->currentPage());
        $notice = $_SESSION['flash_sale_notice'] ?? '';
        unset($_SESSION['flash_sale_notice']);
        $this->view('admin/flash-sales/index', [
            'title' => 'Flash sale',
            'sales' => $result['sales'],
            'pagination' => $result['pagination'],
            'notice' => $notice
        ]);
    }

    public function create() {
        $this->renderForm(null, '');
    }

    public function edit($id) {
        $sale = $this->flashSaleModel->getById($id);
        if (!$sale) {
            http_response_code(404);
            exit('Không tìm thấy đợt flash sale.');
        }
        $this->renderForm($sale, '');
    }

    public function save() {
        $this->requirePost();
        $saleId = null;
        $name = '';
        $startsAt = '';
        $endsAt = '';
        $status = null;
        $perUserLimit = 2;
        $productIds = $_POST['product_id'] ?? [];
        $salePrices = $_POST['sale_price'] ?? [];
        $quotas = $_POST['quota'] ?? [];
        try {
            $saleId = $this->readPositiveInteger($_POST['sale_id'] ?? null, true);
            $name = $this->readString($_POST['name'] ?? null, 150);
            $startsAt = $this->readString($_POST['starts_at'] ?? null, 32);
            $endsAt = $this->readString($_POST['ends_at'] ?? null, 32);
            $status = $_POST['status'] ?? null;
            $perUserLimit = $this->readPositiveInteger($_POST['per_user_limit'] ?? null);
            if (!is_string($status) || !in_array($status, ['0', '1'], true)
                || !is_array($productIds) || !is_array($salePrices) || !is_array($quotas)
                || count($productIds) !== count($salePrices) || count($productIds) !== count($quotas)) {
                throw new DomainException('Thông tin đợt flash sale không hợp lệ.');
            }
            $items = [];
            foreach ($productIds as $index => $productId) {
                $items[] = [
                    'product_id' => $productId,
                    'sale_price' => $salePrices[$index] ?? null,
                    'quota' => $quotas[$index] ?? null
                ];
            }
            $result = $this->flashSaleModel->saveSale(
                $saleId,
                $name,
                $startsAt,
                $endsAt,
                (int)$status,
                $perUserLimit,
                $items
            );
            $this->logActivity(
                $saleId === null ? 'flash_sale.created' : 'flash_sale.updated',
                'flash_sale',
                $result['id'],
                $this->auditSale($result['old']),
                $this->auditSale($result['new'])
            );
            $_SESSION['flash_sale_notice'] = 'Đã lưu đợt flash sale.';
            $this->redirect('admin/flashSale');
        } catch (DomainException $error) {
            $postedSale = [
                'id' => $saleId,
                'name' => $name,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => $status,
                'per_user_limit' => $perUserLimit,
                'items' => $this->postedItems($productIds, $salePrices, $quotas)
            ];
            $this->renderForm($postedSale, $error->getMessage());
        }
    }

    public function toggle($id) {
        $this->requirePost();
        try {
            $result = $this->flashSaleModel->toggleSale($id);
            $this->logActivity(
                'flash_sale.toggled',
                'flash_sale',
                (int)$id,
                $this->auditSale($result['old']),
                $this->auditSale($result['new'])
            );
            $_SESSION['flash_sale_notice'] = 'Đã cập nhật trạng thái đợt flash sale.';
        } catch (DomainException $error) {
            $_SESSION['flash_sale_notice'] = $error->getMessage();
        }
        $this->redirect('admin/flashSale');
    }

    public function delete($id) {
        $this->requirePost();
        try {
            $deleted = $this->flashSaleModel->deleteSale($id);
            $this->logActivity(
                'flash_sale.deleted',
                'flash_sale',
                (int)$id,
                $this->auditSale($deleted),
                null
            );
            $_SESSION['flash_sale_notice'] = 'Đã xóa đợt flash sale.';
        } catch (DomainException $error) {
            $_SESSION['flash_sale_notice'] = $error->getMessage();
        }
        $this->redirect('admin/flashSale');
    }

    public function searchProducts() {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        $keyword = $_GET['q'] ?? '';
        if (!is_string($keyword)) {
            http_response_code(400);
            echo '[]';
            return;
        }
        $results = $this->flashSaleModel->searchProducts($keyword);
        $json = json_encode(
            $results,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        if ($json === false) {
            throw new RuntimeException('Không thể tạo kết quả tìm kiếm sản phẩm.');
        }
        echo $json;
    }

    private function renderForm($sale, $error) {
        $this->view('admin/flash-sales/form', [
            'title' => $sale && !empty($sale['id']) ? 'Sửa đợt flash sale' : 'Tạo đợt flash sale',
            'sale' => $sale,
            'error' => $error
        ]);
    }

    private function readString($value, $maximumLength) {
        if (!is_string($value)) {
            throw new DomainException('Thông tin đợt flash sale không hợp lệ.');
        }
        $value = trim($value);
        $length = preg_match_all('/./us', $value);
        if ($length === false || $length > $maximumLength) {
            throw new DomainException('Thông tin đợt flash sale vượt quá độ dài cho phép.');
        }
        return $value;
    }

    private function readPositiveInteger($value, $nullable = false) {
        if ($nullable && ($value === null || $value === '')) {
            return null;
        }
        $integer = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647]
        ]);
        if ($integer === false) {
            throw new DomainException('Thông tin số không hợp lệ.');
        }
        return (int)$integer;
    }

    private function postedItems($productIds, $salePrices, $quotas) {
        if (!is_array($productIds) || !is_array($salePrices) || !is_array($quotas)) {
            return [];
        }
        $items = [];
        foreach ($productIds as $index => $productId) {
            $productId = is_scalar($productId) ? (string)$productId : '';
            $salePrice = $salePrices[$index] ?? '';
            $quota = $quotas[$index] ?? '';
            $items[] = [
                'product_id' => $productId,
                'sale_price' => is_scalar($salePrice) ? (string)$salePrice : '',
                'quota' => is_scalar($quota) ? (string)$quota : '',
                'name' => ''
            ];
        }
        return $items;
    }

    private function auditSale($sale) {
        if (!is_array($sale)) {
            return null;
        }
        return [
            'name' => $sale['name'] ?? null,
            'starts_at' => $sale['starts_at'] ?? null,
            'ends_at' => $sale['ends_at'] ?? null,
            'status' => isset($sale['status']) ? (int)$sale['status'] : null,
            'per_user_limit' => isset($sale['per_user_limit']) ? (int)$sale['per_user_limit'] : null,
            'items' => array_map(static function ($item) {
                return [
                    'product_id' => (int)$item['product_id'],
                    'sale_price' => (int)$item['sale_price'],
                    'quota' => (int)$item['quota'],
                    'sold' => (int)($item['sold'] ?? 0)
                ];
            }, $sale['items'] ?? [])
        ];
    }
}
