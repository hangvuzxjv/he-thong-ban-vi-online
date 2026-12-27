<?php
class InventoryController extends Controller {
    private $inventoryModel;

    public function __construct() {
        $this->inventoryModel = $this->model('InventoryModel');
    }

    public function index() {
        $filters = $this->inventoryFilters();
        $threshold = $this->inventoryModel->getThreshold();
        $result = $this->inventoryModel->getVariants($filters, $this->currentPage(), 20, $threshold);
        $notice = $_SESSION['inventory_notice'] ?? '';
        $noticeType = $_SESSION['inventory_notice_type'] ?? 'success';
        unset($_SESSION['inventory_notice'], $_SESSION['inventory_notice_type']);

        $this->view('admin/inventory/index', [
            'title' => 'Tồn kho',
            'filters' => $filters,
            'threshold' => $threshold,
            'summary' => $this->inventoryModel->getSummary($threshold),
            'variants' => $result['items'],
            'pagination' => $result['pagination'],
            'notice' => $notice,
            'noticeType' => $noticeType
        ]);
    }

    public function import() {
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requirePost();
            $variantIds = $_POST['variant_id'] ?? [];
            $quantities = $_POST['quantity'] ?? [];
            $productIds = $_POST['product_id'] ?? [];
            if (!is_array($variantIds) || !is_array($quantities) || !is_array($productIds)
                || count($variantIds) !== count($quantities)
                || count($variantIds) !== count($productIds)) {
                $error = 'Dữ liệu phiếu nhập không hợp lệ.';
            } else {
                $lines = [];
                foreach ($variantIds as $index => $variantId) {
                    $lines[] = [
                        'product_id' => $productIds[$index] ?? null,
                        'variant_id' => $variantId,
                        'quantity' => $quantities[$index] ?? null
                    ];
                }
                try {
                    $receiptId = $this->inventoryModel->importStock(
                        $lines,
                        $_POST['supplier_note'] ?? '',
                        $this->currentUserId()
                    );
                    $this->logActivity('inventory.receipt_created', 'stock_receipt', $receiptId, null, [
                        'line_count' => count($lines),
                        'supplier_note' => trim((string)($_POST['supplier_note'] ?? ''))
                    ]);
                    $_SESSION['inventory_notice'] = 'Đã lưu phiếu nhập #' . $receiptId . '.';
                    $_SESSION['inventory_notice_type'] = 'success';
                    $this->redirect('admin/inventory/import');
                } catch (DomainException $e) {
                    $error = $e->getMessage();
                }
            }
        }

        $prefillProduct = null;
        $prefillVariants = [];
        $productId = filter_var($this->queryString('product_id'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);
        if ($productId !== false) {
            $product = $this->inventoryModel->getProductSuggestionsById($productId);
            if ($product) {
                $prefillProduct = $product;
                $prefillVariants = $this->inventoryModel->getVariantsForProduct($productId);
            }
        }

        $notice = $_SESSION['inventory_notice'] ?? '';
        $noticeType = $_SESSION['inventory_notice_type'] ?? 'success';
        unset($_SESSION['inventory_notice'], $_SESSION['inventory_notice_type']);
        $this->view('admin/inventory/import', [
            'title' => 'Nhập kho',
            'error' => $error,
            'notice' => $notice,
            'noticeType' => $noticeType,
            'prefillProduct' => $prefillProduct,
            'prefillVariants' => $prefillVariants
        ]);
    }

    public function history() {
        $filters = [
            'product_id' => $this->validPositiveInt($this->queryString('product_id')),
            'type' => $this->queryString('type'),
            'date_from' => $this->validDate($this->queryString('date_from')),
            'date_to' => $this->validDate($this->queryString('date_to'))
        ];
        $types = ['opening', 'import', 'adjustment', 'sale', 'cancellation'];
        if (!in_array($filters['type'], $types, true)) {
            $filters['type'] = '';
        }
        if ($filters['date_from'] !== '' && $filters['date_to'] !== ''
            && $filters['date_from'] > $filters['date_to']) {
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }
        $result = $this->inventoryModel->getMovements($filters, $this->currentPage(), 25);
        $this->view('admin/inventory/history', [
            'title' => 'Lịch sử kho',
            'filters' => $filters,
            'products' => $this->inventoryModel->getProductsForFilter(),
            'movements' => $result['items'],
            'pagination' => $result['pagination']
        ]);
    }

    public function saveSettings() {
        $this->requirePost();
        $threshold = filter_var($_POST['low_stock_threshold'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647]
        ]);
        if ($threshold === false) {
            $_SESSION['inventory_notice'] = 'Ngưỡng cảnh báo phải là số nguyên lớn hơn 0.';
            $_SESSION['inventory_notice_type'] = 'danger';
            $this->redirect('admin/inventory');
        }
        $oldThreshold = $this->inventoryModel->getThreshold();
        $this->inventoryModel->updateThreshold($threshold);
        $this->logActivity('inventory.threshold_updated', 'inventory_settings', 1, [
            'low_stock_threshold' => $oldThreshold
        ], [
            'low_stock_threshold' => $threshold
        ]);
        $_SESSION['inventory_notice'] = 'Đã cập nhật ngưỡng cảnh báo sắp hết.';
        $_SESSION['inventory_notice_type'] = 'success';
        $this->redirect('admin/inventory');
    }

    public function quickImport($variantId, $quantity) {
        $this->requirePost();
        try {
            $change = $this->inventoryModel->quickImport(
                $variantId,
                $quantity,
                $this->currentUserId(),
                'Nhập nhanh +' . (int)$quantity
            );
            $this->logActivity('inventory.quick_imported', 'product_variant', $variantId, [
                'stock_quantity' => $change['before']
            ], [
                'stock_quantity' => $change['after'],
                'added_quantity' => (int)$quantity
            ]);
            $_SESSION['inventory_notice'] = 'Đã nhập thêm ' . (int)$quantity . ' sản phẩm.';
            $_SESSION['inventory_notice_type'] = 'success';
        } catch (DomainException $e) {
            $_SESSION['inventory_notice'] = $e->getMessage();
            $_SESSION['inventory_notice_type'] = 'danger';
        }
        $this->redirect('admin/inventory');
    }

    public function adjust($variantId) {
        $this->requirePost();
        try {
            $change = $this->inventoryModel->adjustStock(
                $variantId,
                $_POST['actual_stock'] ?? null,
                $_POST['reason'] ?? '',
                $this->currentUserId()
            );
            $this->logActivity('inventory.stock_adjusted', 'product_variant', $variantId, [
                'stock_quantity' => $change['before']
            ], [
                'stock_quantity' => $change['after'],
                'difference' => $change['difference'],
                'reason' => trim((string)($_POST['reason'] ?? ''))
            ]);
            $_SESSION['inventory_notice'] = 'Đã cập nhật tồn kho kiểm kê.';
            $_SESSION['inventory_notice_type'] = 'success';
        } catch (DomainException $e) {
            $_SESSION['inventory_notice'] = $e->getMessage();
            $_SESSION['inventory_notice_type'] = 'danger';
        }
        $this->redirect('admin/inventory');
    }

    public function searchProducts() {
        $search = $this->queryString('q');
        if (strlen($search) < 2) {
            $this->jsonResponse([]);
            return;
        }
        $this->jsonResponse($this->inventoryModel->getProductSuggestions(substr($search, 0, 100)));
    }

    public function productVariants($productId) {
        $productId = filter_var($productId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($productId === false) {
            http_response_code(400);
            $this->jsonResponse(['error' => 'Mã sản phẩm không hợp lệ.']);
            return;
        }
        $this->jsonResponse($this->inventoryModel->getVariantsForProduct($productId));
    }

    public function exportCsv() {
        $filters = $this->inventoryFilters();
        $rows = $this->inventoryModel->getVariantsForExport($filters, $this->inventoryModel->getThreshold());
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="ton-kho-' . date('Ymd-His') . '.csv"');
        $output = fopen('php://output', 'wb');
        if ($output === false) {
            throw new RuntimeException('Không thể tạo tệp CSV.');
        }
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Mã mẫu màu', 'Mã sản phẩm', 'Tên sản phẩm', 'Màu sắc', 'Tồn kho']);
        foreach ($rows as $row) {
            fputcsv($output, [
                (int)$row['variant_id'],
                (int)$row['product_id'],
                $this->safeCsvText($row['name']),
                $this->safeCsvText($row['color_name']),
                (int)$row['stock_quantity']
            ]);
        }
        fclose($output);
    }

    private function inventoryFilters() {
        $status = $this->queryString('status');
        if (!in_array($status, ['', 'available', 'low', 'out'], true)) {
            $status = '';
        }
        $sort = $this->queryString('sort');
        if (!in_array($sort, ['asc', 'desc'], true)) {
            $sort = 'asc';
        }
        return [
            'search' => substr($this->queryString('search'), 0, 100),
            'status' => $status,
            'sort' => $sort
        ];
    }

    private function validDate($value) {
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : '';
    }

    private function validPositiveInt($value) {
        $integer = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $integer === false ? 0 : $integer;
    }

    private function currentUserId() {
        $userId = filter_var($_SESSION['user']['id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);
        return $userId === false ? null : $userId;
    }

    private function jsonResponse($value) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    }

    private function safeCsvText($value) {
        $value = (string)$value;
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) ? "'" . $value : $value;
    }
}
