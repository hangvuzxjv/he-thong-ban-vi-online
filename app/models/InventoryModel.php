<?php
require_once APP_ROOT . '/models/StockMovementModel.php';

class InventoryModel extends Database {
    public function getThreshold() {
        $setting = $this->queryOne(
            'SELECT low_stock_threshold FROM inventory_settings WHERE id = 1'
        );
        if (!$setting) {
            throw new RuntimeException('Không tìm thấy cài đặt tồn kho. Vui lòng chạy migration kho.');
        }
        return (int)$setting['low_stock_threshold'];
    }

    public function updateThreshold($threshold) {
        return $this->execute(
            'UPDATE inventory_settings SET low_stock_threshold = ? WHERE id = 1',
            [(int)$threshold]
        );
    }

    public function getSummary($threshold) {
        return $this->queryOne(
            'SELECT COUNT(DISTINCT pv.product_id) AS total_products,
                    COALESCE(SUM(COALESCE(pv.stock_quantity, 0)), 0) AS total_quantity,
                    COALESCE(SUM(CASE WHEN COALESCE(pv.stock_quantity, 0) > 0
                                           AND COALESCE(pv.stock_quantity, 0) <= ? THEN 1 ELSE 0 END), 0) AS low_variants,
                    COALESCE(SUM(CASE WHEN COALESCE(pv.stock_quantity, 0) <= 0 THEN 1 ELSE 0 END), 0) AS out_variants
             FROM product_variants pv',
            [(int)$threshold]
        );
    }

    public function getVariants($filters, $page, $perPage, $threshold) {
        $where = ['1 = 1'];
        $params = [];
        if ($filters['search'] !== '') {
            $where[] = 'p.name LIKE ?';
            $params[] = '%' . $filters['search'] . '%';
        }
        if ($filters['status'] === 'available') {
            $where[] = 'COALESCE(pv.stock_quantity, 0) > ?';
            $params[] = (int)$threshold;
        } elseif ($filters['status'] === 'low') {
            $where[] = 'COALESCE(pv.stock_quantity, 0) > 0 AND COALESCE(pv.stock_quantity, 0) <= ?';
            $params[] = (int)$threshold;
        } elseif ($filters['status'] === 'out') {
            $where[] = 'COALESCE(pv.stock_quantity, 0) <= 0';
        }

        $from = ' FROM product_variants pv JOIN products p ON p.id = pv.product_id WHERE ' . implode(' AND ', $where);
        $direction = $filters['sort'] === 'desc' ? 'DESC' : 'ASC';
        return $this->paginate(
            'SELECT pv.id AS variant_id, pv.product_id, pv.color_name, pv.color_code,
                    COALESCE(pv.stock_quantity, 0) AS stock_quantity,
                    p.name, p.thumbnail' . $from
                . ' ORDER BY COALESCE(pv.stock_quantity, 0) ' . $direction . ', p.name ASC, pv.id ASC',
            'SELECT COUNT(*) AS total' . $from,
            $params,
            $page,
            $perPage
        );
    }

    public function getVariantsForExport($filters, $threshold) {
        $where = ['1 = 1'];
        $params = [];
        if ($filters['search'] !== '') {
            $where[] = 'p.name LIKE ?';
            $params[] = '%' . $filters['search'] . '%';
        }
        if ($filters['status'] === 'available') {
            $where[] = 'COALESCE(pv.stock_quantity, 0) > ?';
            $params[] = (int)$threshold;
        } elseif ($filters['status'] === 'low') {
            $where[] = 'COALESCE(pv.stock_quantity, 0) > 0 AND COALESCE(pv.stock_quantity, 0) <= ?';
            $params[] = (int)$threshold;
        } elseif ($filters['status'] === 'out') {
            $where[] = 'COALESCE(pv.stock_quantity, 0) <= 0';
        }
        $direction = $filters['sort'] === 'desc' ? 'DESC' : 'ASC';
        return $this->queryAll(
            'SELECT pv.id AS variant_id, pv.product_id, pv.color_name, pv.color_code,
                    COALESCE(pv.stock_quantity, 0) AS stock_quantity, p.name
             FROM product_variants pv JOIN products p ON p.id = pv.product_id
             WHERE ' . implode(' AND ', $where)
                . ' ORDER BY COALESCE(pv.stock_quantity, 0) ' . $direction . ', p.name ASC, pv.id ASC',
            $params
        );
    }

    public function getProductSuggestions($search) {
        return $this->queryAll(
            'SELECT id, name FROM products WHERE name LIKE ? ORDER BY name ASC LIMIT 10',
            ['%' . $search . '%']
        );
    }

    public function getProductSuggestionsById($productId) {
        return $this->queryOne(
            'SELECT id, name FROM products WHERE id = ?',
            [(int)$productId]
        );
    }

    public function getVariantsForProduct($productId) {
        return $this->queryAll(
            'SELECT id, color_name, COALESCE(stock_quantity, 0) AS stock_quantity
             FROM product_variants WHERE product_id = ? ORDER BY color_name ASC, id ASC',
            [(int)$productId]
        );
    }

    public function importStock($lines, $supplierNote, $performedBy) {
        if (!$lines || count($lines) > 50) {
            throw new DomainException('Phiếu nhập phải có từ 1 đến 50 dòng.');
        }

        $normalizedLines = [];
        $totals = [];
        foreach ($lines as $line) {
            if (!is_array($line)) {
                throw new DomainException('Dữ liệu phiếu nhập không hợp lệ.');
            }
            $productId = filter_var($line['product_id'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1]
            ]);
            $variantId = filter_var($line['variant_id'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1]
            ]);
            $quantity = filter_var($line['quantity'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 100000]
            ]);
            if ($productId === false || $variantId === false || $quantity === false) {
                throw new DomainException('Sản phẩm, màu hoặc số lượng nhập không hợp lệ.');
            }
            $normalizedLines[] = [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => $quantity
            ];
            $totals[$variantId] = ($totals[$variantId] ?? 0) + $quantity;
            if ($totals[$variantId] > 2147483647) {
                throw new DomainException('Tổng số lượng nhập vượt quá giới hạn.');
            }
        }

        if (!is_string($supplierNote)) {
            throw new DomainException('Ghi chú/nhà cung cấp không hợp lệ.');
        }
        $supplierNote = trim($supplierNote);
        if (strlen($supplierNote) > 255) {
            throw new DomainException('Ghi chú/nhà cung cấp không được vượt quá 255 ký tự.');
        }

        $this->conn->beginTransaction();
        try {
            $variantIds = array_keys($totals);
            sort($variantIds, SORT_NUMERIC);
            $placeholders = implode(',', array_fill(0, count($variantIds), '?'));
            $statement = $this->conn->prepare(
                "SELECT pv.id, pv.product_id, COALESCE(pv.stock_quantity, 0) AS stock_quantity
                 FROM product_variants pv WHERE pv.id IN ($placeholders) ORDER BY pv.id FOR UPDATE"
            );
            $statement->execute($variantIds);
            $lockedVariants = [];
            $lockedRows = $statement->fetchAll(PDO::FETCH_ASSOC);
            foreach ($lockedRows as $variant) {
                $lockedVariants[(int)$variant['id']] = (int)$variant['stock_quantity'];
            }
            if (count($lockedVariants) !== count($variantIds)) {
                throw new DomainException('Một hoặc nhiều màu sản phẩm không còn tồn tại.');
            }
            $variantProducts = [];
            foreach ($lockedRows as $variant) {
                $variantProducts[(int)$variant['id']] = (int)$variant['product_id'];
            }
            foreach ($normalizedLines as $line) {
                if (($variantProducts[$line['variant_id']] ?? null) !== $line['product_id']) {
                    throw new DomainException('Màu sắc không thuộc sản phẩm đã chọn.');
                }
            }
            foreach ($totals as $variantId => $quantity) {
                $stockAfter = $lockedVariants[$variantId] + $quantity;
                if ($stockAfter < 0) {
                    throw new DomainException('Tồn kho hiện tại âm; hãy kiểm kê trước khi nhập hàng.');
                }
                if ($stockAfter > 2147483647) {
                    throw new DomainException('Tồn kho sau nhập vượt quá giới hạn.');
                }
            }

            $statement = $this->conn->prepare(
                'INSERT INTO stock_receipts (supplier_note, created_by) VALUES (?, ?)'
            );
            $statement->execute([$supplierNote, $performedBy]);
            $receiptId = (int)$this->conn->lastInsertId();

            foreach ($totals as $variantId => $quantity) {
                $statement = $this->conn->prepare(
                    'UPDATE product_variants SET stock_quantity = ? WHERE id = ?'
                );
                $statement->execute([$lockedVariants[$variantId] + $quantity, $variantId]);
            }

            $currentStocks = $lockedVariants;
            foreach ($normalizedLines as $line) {
                $variantId = $line['variant_id'];
                $currentStocks[$variantId] += $line['quantity'];
                StockMovementModel::record(
                    $this->conn,
                    $variantId,
                    'import',
                    $line['quantity'],
                    $currentStocks[$variantId],
                    $supplierNote !== '' ? $supplierNote : 'Nhập kho',
                    $performedBy,
                    'receipt',
                    $receiptId,
                    $receiptId
                );
            }

            $this->conn->commit();
            return $receiptId;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function quickImport($variantId, $quantity, $performedBy, $note = 'Nhập kho nhanh') {
        $variantId = filter_var($variantId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
        if ($variantId === false || $quantity === false) {
            throw new DomainException('Số lượng nhập nhanh không hợp lệ.');
        }

        $this->conn->beginTransaction();
        try {
            $variant = $this->queryOne(
                'SELECT COALESCE(stock_quantity, 0) AS stock_quantity
                 FROM product_variants WHERE id = ? FOR UPDATE',
                [$variantId]
            );
            if (!$variant) {
                throw new DomainException('Không tìm thấy màu sản phẩm cần nhập kho.');
            }
            $stockAfter = (int)$variant['stock_quantity'] + $quantity;
            if ($stockAfter < 0) {
                throw new DomainException('Tồn kho hiện tại âm; hãy kiểm kê trước khi nhập hàng.');
            }
            if ($stockAfter > 2147483647) {
                throw new DomainException('Tồn kho sau nhập vượt quá giới hạn.');
            }
            $this->execute('UPDATE product_variants SET stock_quantity = ? WHERE id = ?', [$stockAfter, $variantId]);
            StockMovementModel::record(
                $this->conn,
                $variantId,
                'import',
                $quantity,
                $stockAfter,
                $note,
                $performedBy
            );
            $this->conn->commit();
            return ['before' => (int)$variant['stock_quantity'], 'after' => $stockAfter];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function adjustStock($variantId, $actualStock, $reason, $performedBy) {
        $variantId = filter_var($variantId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $actualStock = filter_var($actualStock, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);
        if (!is_string($reason)) {
            throw new DomainException('Lý do kiểm kê không hợp lệ.');
        }
        $reason = trim($reason);
        if ($variantId === false || $actualStock === false || $reason === '' || strlen($reason) > 1000) {
            throw new DomainException('Tồn kho thực tế hoặc lý do kiểm kê không hợp lệ.');
        }

        $this->conn->beginTransaction();
        try {
            $variant = $this->queryOne(
                'SELECT COALESCE(stock_quantity, 0) AS stock_quantity
                 FROM product_variants WHERE id = ? FOR UPDATE',
                [$variantId]
            );
            if (!$variant) {
                throw new DomainException('Không tìm thấy màu sản phẩm cần kiểm kê.');
            }
            $before = (int)$variant['stock_quantity'];
            $difference = (int)$actualStock - $before;
            $this->execute(
                'UPDATE product_variants SET stock_quantity = ? WHERE id = ?',
                [(int)$actualStock, $variantId]
            );
            StockMovementModel::record(
                $this->conn,
                $variantId,
                'adjustment',
                $difference,
                (int)$actualStock,
                $reason,
                $performedBy
            );
            $this->conn->commit();
            return ['before' => $before, 'after' => (int)$actualStock, 'difference' => $difference];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function getMovements($filters, $page, $perPage) {
        $where = ['1 = 1'];
        $params = [];
        if ($filters['product_id'] > 0) {
            $where[] = 'sm.product_id_snapshot = ?';
            $params[] = $filters['product_id'];
        }
        if ($filters['type'] !== '') {
            $where[] = 'sm.movement_type = ?';
            $params[] = $filters['type'];
        }
        if ($filters['date_from'] !== '') {
            $where[] = 'sm.created_at >= ?';
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if ($filters['date_to'] !== '') {
            $where[] = 'sm.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $filters['date_to'];
        }

        $from = ' FROM stock_movements sm
                  LEFT JOIN product_variants pv ON pv.id = sm.variant_id
                  LEFT JOIN products p ON p.id = pv.product_id
                  LEFT JOIN users u ON u.id = sm.performed_by
                  WHERE ' . implode(' AND ', $where);
        return $this->paginate(
            'SELECT sm.*, COALESCE(sm.product_name, p.name) AS display_product_name,
                    COALESCE(sm.product_image, p.thumbnail) AS display_product_image,
                    COALESCE(sm.color_name, pv.color_name) AS display_color_name,
                    u.fullname AS performer_name' . $from . ' ORDER BY sm.created_at DESC, sm.id DESC',
            'SELECT COUNT(*) AS total' . $from,
            $params,
            $page,
            $perPage
        );
    }

    public function getProductsForFilter() {
        return $this->queryAll(
            'SELECT id, name FROM products ORDER BY name ASC'
        );
    }
}
