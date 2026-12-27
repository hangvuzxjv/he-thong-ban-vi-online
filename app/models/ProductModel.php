<?php
require_once APP_ROOT . '/models/StockMovementModel.php';

class ProductModel extends Database {
    public function getAllAdmin($filters = [], $page = 1, $perPage = 15) {
        $where = ['1 = 1'];
        $params = [];

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = 'p.name LIKE ?';
            $params[] = '%' . $search . '%';
        }

        $gender = $filters['gender'] ?? '';
        if (in_array($gender, ['nam', 'nu', 'unisex'], true)) {
            $where[] = 'p.gender = ?';
            $params[] = $gender;
        }

        $status = $filters['status'] ?? '';
        if (in_array($status, ['0', '1'], true)) {
            $where[] = 'p.status = ?';
            $params[] = (int)$status;
        }

        if (($filters['out_of_stock'] ?? '') === '1') {
            $where[] = 'COALESCE(inventory.total_stock, 0) <= 0';
        }
        if (($filters['low_stock'] ?? '') === '1') {
            $where[] = 'COALESCE(inventory.total_stock, 0) <= 5';
        }

        $from = " FROM products p
                  LEFT JOIN (
                      SELECT product_id, SUM(stock_quantity) AS total_stock
                      FROM product_variants
                      GROUP BY product_id
                  ) inventory ON inventory.product_id = p.id
                  WHERE " . implode(' AND ', $where);
        return $this->paginate(
            'SELECT p.*, COALESCE(inventory.total_stock, 0) AS total_stock' . $from . ' ORDER BY p.id DESC',
            'SELECT COUNT(*) AS total' . $from,
            $params,
            $page,
            $perPage
        );
    }

    public function getById($id) {
        return $this->queryOne("SELECT * FROM products WHERE id = ?", [$id]);
    }

    public function getByIds($ids) {
        if (empty($ids)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        return $this->queryAll(
            "SELECT id, gender FROM products WHERE id IN ($placeholders)",
            array_map('intval', $ids)
        );
    }

    public function setGenderForProducts($ids, $gender) {
        if (empty($ids) || !in_array($gender, ['nam', 'nu', 'unisex'], true)) {
            return false;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        return $this->execute(
            "UPDATE products SET gender = ? WHERE id IN ($placeholders)",
            array_merge([$gender], array_map('intval', $ids))
        );
    }

    public function canFeatureAnotherProduct($excludeProductId = null) {
        $sql = 'SELECT COUNT(*) AS total FROM products WHERE is_featured = 1';
        $params = [];
        if ($excludeProductId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = (int)$excludeProductId;
        }
        $result = $this->queryOne($sql, $params);
        return (int)$result['total'] < 8;
    }

    public function setFeatured($productId, $isFeatured) {
        return $this->execute(
            'UPDATE products SET is_featured = ? WHERE id = ?',
            [(int)(bool)$isFeatured, (int)$productId]
        );
    }

    public function clearThumbnail($productId) {
        return $this->execute(
            "UPDATE products SET thumbnail = '' WHERE id = ?",
            [(int)$productId]
        );
    }

    public function isImageFileUsed($filename) {
        $result = $this->queryOne(
            "SELECT
                (SELECT COUNT(*) FROM product_images WHERE image = ?) +
                (SELECT COUNT(*) FROM products WHERE thumbnail = ?) AS total",
            [$filename, $filename]
        );
        return (int)$result['total'] > 0;
    }

    public function create($data) {
        $sql = "INSERT INTO products (category_id, name, price, sale_price, material, dimensions, description, thumbnail, is_featured, gender)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $this->execute($sql, [
            $data['category_id'],
            $data['name'],
            $data['price'],
            $data['sale_price'] ?: null,
            $data['material'],
            $data['dimensions'],
            $data['description'],
            $data['thumbnail'],
            !empty($data['is_featured']) ? 1 : 0,
            $data['gender']
        ]);
        return $this->lastInsertId();
    }

    public function update($id, $data) {
        $sql = "UPDATE products SET category_id = ?, name = ?, price = ?, sale_price = ?, material = ?, dimensions = ?, description = ?, thumbnail = ?, is_featured = ?, gender = ? WHERE id = ?";
        return $this->execute($sql, [
            $data['category_id'],
            $data['name'],
            $data['price'],
            $data['sale_price'] ?: null,
            $data['material'],
            $data['dimensions'],
            $data['description'],
            $data['thumbnail'],
            !empty($data['is_featured']) ? 1 : 0,
            $data['gender'],
            $id
        ]);
    }

    public function delete($id) {
        return $this->execute("DELETE FROM products WHERE id = ?", [$id]);
    }

    public function hasOrderHistory($productId) {
        $sql = "SELECT COUNT(*) AS total
                FROM order_details od
                JOIN product_variants pv ON od.variant_id = pv.id
                WHERE pv.product_id = ?";
        $result = $this->queryOne($sql, [$productId]);
        return (int)$result['total'] > 0;
    }

    public function hide($id) {
        return $this->execute("UPDATE products SET status = 0 WHERE id = ?", [$id]);
    }

    public function hasVariantOrderHistory($variantId) {
        $result = $this->queryOne(
            "SELECT COUNT(*) AS total FROM order_details WHERE variant_id = ?",
            [$variantId]
        );
        return (int)$result['total'] > 0;
    }

    public function getVariants($productId) {
        return $this->queryAll("SELECT * FROM product_variants WHERE product_id = ?", [$productId]);
    }

    public function getVariantById($variantId) {
        return $this->queryOne("SELECT * FROM product_variants WHERE id = ?", [$variantId]);
    }

    public function addVariant($productId, $colorName, $colorCode, $stock, $performedBy = null) {
        $stock = filter_var($stock, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 2147483647]
        ]);
        if ($stock === false) {
            throw new DomainException('Tồn kho ban đầu phải là số nguyên không âm.');
        }

        $this->conn->beginTransaction();
        try {
            $this->execute(
                'INSERT INTO product_variants (product_id, color_name, color_code, stock_quantity)
                 VALUES (?, ?, ?, ?)',
                [(int)$productId, $colorName, $colorCode, $stock]
            );
            $variantId = (int)$this->lastInsertId();
            StockMovementModel::record(
                $this->conn,
                $variantId,
                'opening',
                $stock,
                $stock,
                'Tồn ban đầu khi tạo màu sản phẩm',
                $performedBy,
                'variant',
                $variantId
            );
            $this->conn->commit();
            return $variantId;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function deleteVariant($variantId) {
        return $this->execute("DELETE FROM product_variants WHERE id = ?", [$variantId]);
    }

    public function getImages($productId) {
        return $this->queryAll(
            'SELECT * FROM product_images
             WHERE product_id = ?
             ORDER BY is_primary DESC, sort_order ASC, id ASC',
            [(int)$productId]
        );
    }

    public function addImage($productId, $filename) {
        $last = $this->queryOne(
            'SELECT COALESCE(MAX(sort_order), -1) + 1 AS next_order FROM product_images WHERE product_id = ?',
            [(int)$productId]
        );
        $primary = $this->queryOne(
            'SELECT COUNT(*) AS total FROM product_images WHERE product_id = ?',
            [(int)$productId]
        );
        $this->execute(
            'INSERT INTO product_images (product_id, image, sort_order, is_primary)
             VALUES (?, ?, ?, ?)',
            [(int)$productId, $filename, (int)$last['next_order'], (int)$primary['total'] === 0 ? 1 : 0]
        );
        return $this->lastInsertId();
    }

    public function getImage($imageId, $productId) {
        return $this->queryOne(
 'SELECT * FROM product_images WHERE id = ? AND product_id = ?',
            [(int)$imageId, (int)$productId]
        );
    }

    public function deleteImage($imageId, $productId) {
        return $this->execute(
            'DELETE FROM product_images WHERE id = ? AND product_id = ?',
            [(int)$imageId, (int)$productId]
        );
    }

    public function ensurePrimaryImage($productId) {
        $primary = $this->queryOne(
            'SELECT id FROM product_images
             WHERE product_id = ? AND is_primary = 1
             LIMIT 1',
            [(int)$productId]
        );
        if ($primary) {
            return;
        }
        $first = $this->queryOne(
            'SELECT id FROM product_images
             WHERE product_id = ?
             ORDER BY sort_order ASC, id ASC
             LIMIT 1',
            [(int)$productId]
        );
        if ($first) {
            $this->execute(
                'UPDATE product_images SET is_primary = 1 WHERE id = ?',
                [(int)$first['id']]
            );
        }
    }

    public function setPrimaryImage($imageId, $productId) {
        $this->execute(
            'UPDATE product_images SET is_primary = 0 WHERE product_id = ?',
            [(int)$productId]
        );
        return $this->execute(
            'UPDATE product_images SET is_primary = 1 WHERE id = ? AND product_id = ?',
            [(int)$imageId, (int)$productId]
        );
    }

    public function updateImageOrder($imageId, $productId, $sortOrder) {
        return $this->execute(
            'UPDATE product_images SET sort_order = ? WHERE id = ? AND product_id = ?',
            [(int)$sortOrder, (int)$imageId, (int)$productId]
        );
    }
}