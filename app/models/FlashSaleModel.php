<?php
class FlashSaleModel extends Database {
    private function serverNow() {
        return new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
    }

    public function getEffectivePrice($productId, $quantity, $userId = null, $connection = null, $lock = false, $reservedBySale = []) {
        $productId = filter_var($productId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($productId === false || $quantity === false) {
            throw new DomainException('Sản phẩm hoặc số lượng không hợp lệ.');
        }

        $db = $connection instanceof PDO ? $connection : $this->conn;
        $productSql = 'SELECT id, price, sale_price FROM products WHERE id = ? AND status = 1';
        if ($lock) {
            $productSql .= ' FOR UPDATE';
        }
        $product = $this->queryOneUsing($db, $productSql, [$productId]);
        if (!$product) {
            throw new DomainException('Sản phẩm không còn được bán.');
        }

        $regularPrice = (int)$product['price'];
        if ((int)($product['sale_price'] ?? 0) > 0) {
            $regularPrice = (int)$product['sale_price'];
        }
        $now = $this->serverNow();
        $nowString = $now->format('Y-m-d H:i:s');
        $saleSql = 'SELECT fs.id AS flash_sale_id, fs.name AS flash_sale_name, fs.per_user_limit,
                           fs.starts_at, fs.ends_at, fsi.id AS flash_sale_item_id,
                           fsi.sale_price AS flash_sale_price, fsi.quota, fsi.sold
                    FROM flash_sales fs
                    JOIN flash_sale_items fsi ON fsi.flash_sale_id = fs.id
                    WHERE fsi.product_id = ? AND fs.status = 1
                      AND fs.starts_at <= ? AND fs.ends_at > ?
                    ORDER BY fs.starts_at DESC, fs.id DESC
                    LIMIT 1';
        if ($lock) {
            $saleSql .= ' FOR UPDATE';
        }
        $sale = $this->queryOneUsing($db, $saleSql, [$productId, $nowString, $nowString]);

        $baseResult = [
            'price' => $regularPrice,
            'regular_price' => $regularPrice,
            'sale_price' => null,
            'total_price' => $regularPrice * (int)$quantity,
            'flash_sale_active' => false,
            'flash_sale_item_id' => null,
            'flash_sale_id' => null,
            'flash_sale_name' => '',
            'sale_quantity' => 0,
            'regular_quantity' => (int)$quantity,
            'quota_remaining' => 0,
            'user_limit_remaining' => 0,
            'remaining_seconds' => 0,
            'starts_at' => null,
            'ends_at' => null
        ];
        if (!$sale) {
            return $baseResult;
        }

        $quotaRemaining = max(0, (int)$sale['quota'] - (int)$sale['sold']);
        $userPurchased = 0;
        if ($userId !== null) {
            $purchased = $this->queryOneUsing(
                $db,
                "SELECT COALESCE(SUM(od.quantity), 0) AS quantity
                 FROM order_details od
                 JOIN flash_sale_items fsi ON fsi.id = od.flash_sale_item_id
                 JOIN orders o ON o.id = od.order_id
                 WHERE fsi.flash_sale_id = ? AND o.user_id = ? AND o.status NOT IN ('cancelled','returned')",
                [(int)$sale['flash_sale_id'], (int)$userId]
            );
            $userPurchased = (int)($purchased['quantity'] ?? 0);
        }

        $reserved = max(0, (int)($reservedBySale[(int)$sale['flash_sale_id']] ?? 0));
        $userLimitRemaining = max(0, (int)$sale['per_user_limit'] - $userPurchased - $reserved);
        $saleQuantity = min((int)$quantity, $quotaRemaining, $userLimitRemaining);
        $flashSalePrice = (int)$sale['flash_sale_price'];
        $regularQuantity = (int)$quantity - $saleQuantity;

        return [
            'price' => $saleQuantity > 0 ? $flashSalePrice : $regularPrice,
            'regular_price' => $regularPrice,
            'sale_price' => $flashSalePrice,
            'total_price' => ($saleQuantity * $flashSalePrice) + ($regularQuantity * $regularPrice),
            'flash_sale_active' => true,
            'flash_sale_item_id' => (int)$sale['flash_sale_item_id'],
            'flash_sale_id' => (int)$sale['flash_sale_id'],
            'flash_sale_name' => $sale['flash_sale_name'],
            'sale_quantity' => $saleQuantity,
            'regular_quantity' => $regularQuantity,
            'quota_remaining' => $quotaRemaining,
            'user_limit_remaining' => $userLimitRemaining,
            'remaining_seconds' => max(0, $this->dateTime($sale['ends_at'])->getTimestamp() - $now->getTimestamp()),
            'starts_at' => $sale['starts_at'],
            'ends_at' => $sale['ends_at']
        ];
    }

    public function getHomepageSale($itemLimit = 4) {
        $now = $this->serverNow();
        $nowString = $now->format('Y-m-d H:i:s');
        $sales = $this->queryAll(
            'SELECT id, name, starts_at, ends_at
             FROM flash_sales
             WHERE status = 1 AND ends_at > ?
             ORDER BY CASE WHEN starts_at <= ? THEN 0 ELSE 1 END ASC, starts_at ASC, id ASC',
            [$nowString, $nowString]
        );

        foreach ($sales as $sale) {
            $isActive = $sale['starts_at'] <= $nowString;
            $secondsRemaining = $this->dateTime($isActive ? $sale['ends_at'] : $sale['starts_at'])
                ->getTimestamp() - $now->getTimestamp();
            $items = $this->getSaleItemsForView((int)$sale['id'], $itemLimit);
            if (!$items) {
                continue;
            }
            return [
                'sale' => [
                    'id' => (int)$sale['id'],
                    'name' => $sale['name'],
                    'starts_at' => $sale['starts_at'],
                    'ends_at' => $sale['ends_at'],
                    'is_active' => $isActive,
                    'seconds_remaining' => max(0, $secondsRemaining)
                ],
                'items' => $items
            ];
        }
        return null;
    }

    public function getCurrentSaleSummary() {
        $sale = $this->getHomepageSale(1000);
        if (!$sale || !$sale['sale']['is_active']) {
            return null;
        }
        $summary = $this->queryOne(
            'SELECT COALESCE(SUM(quota), 0) AS quota, COALESCE(SUM(sold), 0) AS sold
             FROM flash_sale_items WHERE flash_sale_id = ?',
            [$sale['sale']['id']]
        );
        $sale['summary'] = [
            'quota' => (int)$summary['quota'],
            'sold' => (int)$summary['sold']
        ];
        return $sale;
    }

    public function getSaleForCustomerPage() {
        return $this->getHomepageSale(null);
    }

    public function getCurrentItemsForProducts($productIds) {
        $productIds = array_values(array_unique(array_filter(
            array_map('intval', (array)$productIds),
            static function ($id) {
                return $id > 0;
            }
        )));
        if (!$productIds) {
            return [];
        }
        $now = $this->serverNow()->format('Y-m-d H:i:s');
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $items = $this->queryAll(
            'SELECT fsi.product_id, fsi.id AS flash_sale_item_id, fsi.flash_sale_id,
                    fsi.sale_price AS flash_sale_price, fsi.quota, fsi.sold,
                    fs.name AS flash_sale_name, fs.ends_at
             FROM flash_sale_items fsi
             JOIN flash_sales fs ON fs.id = fsi.flash_sale_id
             WHERE fsi.product_id IN (' . $placeholders . ')
               AND fs.status = 1 AND fs.starts_at <= ? AND fs.ends_at > ?
             ORDER BY fs.starts_at DESC, fs.id DESC',
            array_merge($productIds, [$now, $now])
        );
        $result = [];
        $nowTimestamp = $this->serverNow()->getTimestamp();
        foreach ($items as $item) {
            $productId = (int)$item['product_id'];
            if (isset($result[$productId])) {
                continue;
            }
            $item['flash_sale_item_id'] = (int)$item['flash_sale_item_id'];
            $item['flash_sale_id'] = (int)$item['flash_sale_id'];
            $item['flash_sale_price'] = (int)$item['flash_sale_price'];
            $item['flash_sale_remaining'] = max(0, (int)$item['quota'] - (int)$item['sold']);
            $item['remaining_seconds'] = max(
                0,
                $this->dateTime($item['ends_at'])->getTimestamp() - $nowTimestamp
            );
            $item['flash_sale_active'] = true;
            $result[$productId] = $item;
        }
        return $result;
    }

    public function getAdminSales($page = 1, $perPage = 15) {
        $count = $this->queryOne('SELECT COUNT(*) AS total FROM flash_sales');
        $perPage = max(1, (int)$perPage);
        $totalPages = max(1, (int)ceil((int)$count['total'] / $perPage));
        $page = min(max(1, (int)$page), $totalPages);
        $offset = ($page - 1) * $perPage;
        $sales = $this->queryAll(
            'SELECT fs.*,
                    COALESCE(items.product_count, 0) AS product_count,
                    COALESCE(items.sold, 0) AS sold,
                    COALESCE(revenue.revenue, 0) AS revenue
             FROM flash_sales fs
             LEFT JOIN (
                 SELECT flash_sale_id, COUNT(*) AS product_count, SUM(sold) AS sold
                 FROM flash_sale_items GROUP BY flash_sale_id
             ) items ON items.flash_sale_id = fs.id
             LEFT JOIN (
                 SELECT fsi.flash_sale_id, SUM(od.quantity * od.price) AS revenue
                 FROM flash_sale_items fsi
                 JOIN order_details od ON od.flash_sale_item_id = fsi.id
                 JOIN orders o ON o.id = od.order_id
                 WHERE o.payment_status = \'paid\' AND o.status <> \'cancelled\'
                 GROUP BY fsi.flash_sale_id
             ) revenue ON revenue.flash_sale_id = fs.id
             ORDER BY fs.created_at DESC, fs.id DESC
             LIMIT ' . $perPage . ' OFFSET ' . $offset
        );
        $now = $this->serverNow();
        foreach ($sales as &$sale) {
            $sale['status_label'] = $this->statusLabel($sale, $now);
        }
        unset($sale);
        return [
            'sales' => $sales,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_results' => (int)$count['total'],
                'per_page' => $perPage
            ]
        ];
    }

    public function getById($saleId) {
        $sale = $this->queryOne('SELECT * FROM flash_sales WHERE id = ?', [(int)$saleId]);
        if (!$sale) {
            return null;
        }
        $sale['items'] = $this->queryAll(
            'SELECT fsi.id, fsi.product_id, fsi.sale_price, fsi.quota, fsi.sold,
                    p.name, p.price, p.sale_price AS regular_sale_price,
                    COALESCE(inventory.total_stock, 0) AS total_stock
             FROM flash_sale_items fsi
             JOIN products p ON p.id = fsi.product_id
             LEFT JOIN (
                 SELECT product_id, SUM(stock_quantity) AS total_stock
                 FROM product_variants GROUP BY product_id
             ) inventory ON inventory.product_id = p.id
             WHERE fsi.flash_sale_id = ?
             ORDER BY fsi.id ASC',
            [(int)$saleId]
        );
        return $sale;
    }

    public function searchProducts($keyword, $limit = 10) {
        $limit = max(1, min(20, (int)$limit));
        $keyword = trim((string)$keyword);
        if (mb_strlen($keyword, 'UTF-8') < 2) {
            return [];
        }
        return $this->queryAll(
            'SELECT p.id, p.name, p.price, p.sale_price,
                    COALESCE(inventory.total_stock, 0) AS total_stock,
                    COALESCE(NULLIF(p.sale_price, 0), p.price) AS current_price
             FROM products p
             LEFT JOIN (
                 SELECT product_id, SUM(stock_quantity) AS total_stock
                 FROM product_variants GROUP BY product_id
             ) inventory ON inventory.product_id = p.id
             WHERE p.status = 1 AND p.name LIKE ?
             ORDER BY p.name ASC, p.id ASC
             LIMIT ' . $limit,
            ['%' . mb_substr($keyword, 0, 100, 'UTF-8') . '%']
        );
    }

    public function saveSale($saleId, $name, $startsAt, $endsAt, $status, $perUserLimit, $items) {
        $saleId = $saleId === null ? null : (int)$saleId;
        $name = trim((string)$name);
        $startsAt = $this->normalizeDateTime($startsAt);
        $endsAt = $this->normalizeDateTime($endsAt);
        $status = (int)$status;
        $perUserLimit = filter_var($perUserLimit, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647]
        ]);
        if ($name === '' || mb_strlen($name, 'UTF-8') > 150
            || $startsAt >= $endsAt
            || !in_array($status, [0, 1], true)
            || $perUserLimit === false
            || !is_array($items)
            || !$items) {
            throw new DomainException('Thông tin đợt flash sale không hợp lệ.');
        }

        $normalizedItems = [];
        foreach ($items as $item) {
            $productId = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $salePrice = filter_var($item['sale_price'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quota = filter_var($item['quota'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 2147483647]
            ]);
            if ($productId === false || $salePrice === false || $quota === false
                || isset($normalizedItems[$productId])) {
                throw new DomainException('Sản phẩm, giá sale hoặc hạn mức trong danh sách không hợp lệ.');
            }
            $normalizedItems[$productId] = [
                'product_id' => (int)$productId,
                'sale_price' => (int)$salePrice,
                'quota' => (int)$quota
            ];
        }
        ksort($normalizedItems, SORT_NUMERIC);

        $this->conn->beginTransaction();
        try {
            $existingSale = null;
            if ($saleId !== null) {
                $existingSale = $this->queryOne('SELECT * FROM flash_sales WHERE id = ? FOR UPDATE', [$saleId]);
                if (!$existingSale) {
                    throw new DomainException('Không tìm thấy đợt flash sale.');
                }
            }
            if ($status === 1) {
                $this->assertNoOverlap($startsAt, $endsAt, $saleId);
            }

            $existingItems = $existingSale
                ? $this->queryAll('SELECT * FROM flash_sale_items WHERE flash_sale_id = ? FOR UPDATE', [$saleId])
                : [];
            $existingByProduct = [];
            foreach ($existingItems as $existingItem) {
                $existingByProduct[(int)$existingItem['product_id']] = $existingItem;
            }

            foreach ($normalizedItems as $productId => $item) {
                $product = $this->queryOne(
                    'SELECT price, sale_price, status FROM products WHERE id = ? FOR UPDATE',
                    [$productId]
                );
                if (!$product || (int)$product['status'] !== 1) {
                    throw new DomainException('Một sản phẩm đã bị ẩn hoặc không còn tồn tại.');
                }
                $variantStocks = $this->queryAll(
                    'SELECT stock_quantity FROM product_variants WHERE product_id = ? FOR UPDATE',
                    [$productId]
                );
                $totalStock = array_sum(array_map('intval', array_column($variantStocks, 'stock_quantity')));
                $currentPrice = (int)$product['price'];
                if ((int)($product['sale_price'] ?? 0) > 0) {
                    $currentPrice = (int)$product['sale_price'];
                }
                if ($item['sale_price'] >= $currentPrice) {
                    throw new DomainException('Giá flash sale phải thấp hơn giá bán hiện tại.');
                }
                $sold = (int)($existingByProduct[$productId]['sold'] ?? 0);
                if ($item['quota'] < $sold
                    || $item['quota'] > $totalStock + $sold) {
                    throw new DomainException('Hạn mức phải đủ số đã bán và không vượt tồn kho khả dụng.');
                }
            }

            if ($existingSale) {
                $this->execute(
                    'UPDATE flash_sales
                     SET name = ?, starts_at = ?, ends_at = ?, status = ?, per_user_limit = ?
                     WHERE id = ?',
                    [$name, $startsAt, $endsAt, $status, (int)$perUserLimit, $saleId]
                );
            } else {
                $this->execute(
                    'INSERT INTO flash_sales (name, starts_at, ends_at, status, per_user_limit)
                     VALUES (?, ?, ?, ?, ?)',
                    [$name, $startsAt, $endsAt, $status, (int)$perUserLimit]
                );
                $saleId = (int)$this->lastInsertId();
            }

            foreach ($existingByProduct as $productId => $existingItem) {
                if (isset($normalizedItems[$productId])) {
                    $this->execute(
                        'UPDATE flash_sale_items SET sale_price = ?, quota = ? WHERE id = ?',
                        [
                            $normalizedItems[$productId]['sale_price'],
                            $normalizedItems[$productId]['quota'],
                            (int)$existingItem['id']
                        ]
                    );
                    continue;
                }
                $references = $this->queryOne(
                    'SELECT COUNT(*) AS total FROM order_details WHERE flash_sale_item_id = ?',
                    [(int)$existingItem['id']]
                );
                if ((int)$references['total'] > 0) {
                    throw new DomainException('Không thể xóa sản phẩm flash sale đã có đơn hàng.');
                }
                $this->execute('DELETE FROM flash_sale_items WHERE id = ?', [(int)$existingItem['id']]);
            }

            foreach ($normalizedItems as $productId => $item) {
                if (isset($existingByProduct[$productId])) {
                    continue;
                }
                $this->execute(
                    'INSERT INTO flash_sale_items (flash_sale_id, product_id, sale_price, quota, sold)
                     VALUES (?, ?, ?, ?, 0)',
                    [$saleId, $productId, $item['sale_price'], $item['quota']]
                );
            }

            $this->conn->commit();
            return ['id' => $saleId, 'old' => $existingSale, 'new' => $this->getById($saleId)];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function toggleSale($saleId) {
        $this->conn->beginTransaction();
        try {
            $sale = $this->queryOne('SELECT * FROM flash_sales WHERE id = ? FOR UPDATE', [(int)$saleId]);
            if (!$sale) {
                throw new DomainException('Không tìm thấy đợt flash sale.');
            }
            $newStatus = (int)$sale['status'] === 1 ? 0 : 1;
            if ($newStatus === 1) {
                $this->assertNoOverlap($sale['starts_at'], $sale['ends_at'], (int)$saleId);
            }
            $this->execute('UPDATE flash_sales SET status = ? WHERE id = ?', [$newStatus, (int)$saleId]);
            $this->conn->commit();
            return ['old' => $sale, 'new' => $this->getById($saleId)];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function deleteSale($saleId) {
        $this->conn->beginTransaction();
        try {
            $sale = $this->queryOne('SELECT * FROM flash_sales WHERE id = ? FOR UPDATE', [(int)$saleId]);
            if (!$sale) {
                throw new DomainException('Không tìm thấy đợt flash sale.');
            }
            $references = $this->queryOne(
                'SELECT COUNT(*) AS total
                 FROM order_details od
                 JOIN flash_sale_items fsi ON fsi.id = od.flash_sale_item_id
                 WHERE fsi.flash_sale_id = ?',
                [(int)$saleId]
            );
            if ((int)$references['total'] > 0) {
                throw new DomainException('Chỉ xóa được đợt flash sale chưa có đơn hàng.');
            }
            $this->execute('DELETE FROM flash_sales WHERE id = ?', [(int)$saleId]);
            $this->conn->commit();
            return $sale;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    private function getSaleItemsForView($saleId, $itemLimit) {
        $limitSql = $itemLimit === null ? '' : ' LIMIT ' . max(1, min(1000, (int)$itemLimit));
        $items = $this->queryAll(
            'SELECT fsi.id AS flash_sale_item_id, fsi.product_id, fsi.sale_price AS flash_sale_price,
                    fsi.quota, fsi.sold, p.name, p.price, p.sale_price AS regular_sale_price,
                    p.thumbnail, p.status,
                    COALESCE(inventory.total_stock, 0) AS total_stock
             FROM flash_sale_items fsi
             JOIN products p ON p.id = fsi.product_id
             LEFT JOIN (
                 SELECT product_id, SUM(stock_quantity) AS total_stock
                 FROM product_variants GROUP BY product_id
             ) inventory ON inventory.product_id = p.id
             WHERE fsi.flash_sale_id = ? AND p.status = 1
             ORDER BY fsi.id ASC' . $limitSql,
            [(int)$saleId]
        );
        foreach ($items as &$item) {
            $item['price'] = (int)$item['price'];
            $item['sale_price'] = (int)$item['price'];
            if ((int)($item['regular_sale_price'] ?? 0) > 0) {
                $item['sale_price'] = (int)$item['regular_sale_price'];
            }
            $item['flash_sale_price'] = (int)$item['flash_sale_price'];
            $item['flash_sale_remaining'] = max(0, (int)$item['quota'] - (int)$item['sold']);
            $item['flash_sale_item_id'] = (int)$item['flash_sale_item_id'];
        }
        unset($item);
        return $items;
    }

    private function assertNoOverlap($startsAt, $endsAt, $excludeId = null) {
        $rows = $this->queryAll('SELECT id, status, starts_at, ends_at FROM flash_sales ORDER BY id FOR UPDATE');
        foreach ($rows as $sale) {
            if ((int)$sale['status'] !== 1 || (int)$sale['id'] === (int)$excludeId) {
                continue;
            }
            if ($sale['starts_at'] < $endsAt && $sale['ends_at'] > $startsAt) {
                throw new DomainException('Thời gian bị trùng với một đợt flash sale đang bật.');
            }
        }
    }

    private function statusLabel($sale, DateTimeImmutable $now) {
        if ((int)$sale['status'] !== 1) {
            return 'Tắt';
        }
        $start = $this->dateTime($sale['starts_at']);
        $end = $this->dateTime($sale['ends_at']);
        if ($now < $start) {
            return 'Sắp diễn ra';
        }
        return $now < $end ? 'Đang diễn ra' : 'Đã kết thúc';
    }

    private function normalizeDateTime($value) {
        if (!is_string($value)) {
            throw new DomainException('Thời gian flash sale không hợp lệ.');
        }
        $value = trim(str_replace('T', ' ', $value));
        if (preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}\z/', $value)) {
            $value .= ':00';
        }
        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $value,
            new DateTimeZone('Asia/Ho_Chi_Minh')
        );
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d H:i:s') !== $value) {
            throw new DomainException('Thời gian flash sale không hợp lệ.');
        }
        return $date->format('Y-m-d H:i:s');
    }

    private function dateTime($value) {
        return new DateTimeImmutable((string)$value, new DateTimeZone('Asia/Ho_Chi_Minh'));
    }

    private function queryOneUsing(PDO $connection, $sql, $params = []) {
        $statement = $connection->prepare($sql);
        $statement->execute($params);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }
}
