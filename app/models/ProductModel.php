<?php
class ProductModel extends Database {
    public function getAllAdmin($filters = [], $page = 1, $perPage = 15) {
        $where = ['1 = 1'];
        $params = [];

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = 'p.name LIKE ?';
            $params[] = '%' . $search . '%';
        }

        $categoryId = filter_var($filters['category_id'] ?? '', FILTER_VALIDATE_INT);
        if ($categoryId !== false && $categoryId > 0) {
            $where[] = 'p.category_id = ?';
            $params[] = $categoryId;
        }

        $status = $filters['status'] ?? '';
        if (in_array($status, ['0', '1'], true)) {
            $where[] = 'p.status = ?';
            $params[] = (int)$status;
        }

        if (($filters['out_of_stock'] ?? '') === '1') {
            $where[] = 'COALESCE(inventory.total_stock, 0) <= 0';
        }

        $from = " FROM products p
                  JOIN categories c ON c.id = p.category_id
                  LEFT JOIN (
                      SELECT product_id, SUM(stock_quantity) AS total_stock
                      FROM product_variants
                      GROUP BY product_id
                  ) inventory ON inventory.product_id = p.id
                  WHERE " . implode(' AND ', $where);
        return $this->paginate(
            'SELECT p.*, c.name AS category_name, COALESCE(inventory.total_stock, 0) AS total_stock' . $from . ' ORDER BY p.id DESC',
            'SELECT COUNT(*) AS total' . $from,
            $params,
            $page,
            $perPage
        );
    }

    public function getById($id) {
        return $this->queryOne("SELECT * FROM products WHERE id = ?", [$id]);
    }

    public function create($data) {
        $sql = "INSERT INTO products (category_id, name, price, sale_price, material, dimensions, description, thumbnail) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $this->execute($sql, [
            $data['category_id'],
            $data['name'],
            $data['price'],
            $data['sale_price'] ?: null,
            $data['material'],
            $data['dimensions'],
            $data['description'],
            $data['thumbnail']
        ]);
        return $this->lastInsertId();
    }

    public function update($id, $data) {
        $sql = "UPDATE products SET category_id = ?, name = ?, price = ?, sale_price = ?, material = ?, dimensions = ?, description = ?, thumbnail = ? WHERE id = ?";
        return $this->execute($sql, [
            $data['category_id'],
            $data['name'],
            $data['price'],
            $data['sale_price'] ?: null,
            $data['material'],
            $data['dimensions'],
            $data['description'],
            $data['thumbnail'],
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

    public function addVariant($productId, $colorName, $colorCode, $stock) {
        $sql = "INSERT INTO product_variants (product_id, color_name, color_code, stock_quantity) VALUES (?, ?, ?, ?)";
        $this->execute($sql, [$productId, $colorName, $colorCode, $stock]);
        return $this->lastInsertId();
    }

    public function deleteVariant($variantId) {
        return $this->execute("DELETE FROM product_variants WHERE id = ?", [$variantId]);
    }
}