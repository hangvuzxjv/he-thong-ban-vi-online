<?php
class ProductModel extends Database {
    public function getAllAdmin() {
        $sql = "SELECT p.*, c.name AS category_name, 
                (SELECT SUM(stock_quantity) FROM product_variants WHERE product_id = p.id) AS total_stock
                FROM products p
                JOIN categories c ON p.category_id = c.id
                ORDER BY p.id DESC";
        return $this->queryAll($sql);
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

    public function addVariant($productId, $colorName, $colorCode, $stock) {
        $sql = "INSERT INTO product_variants (product_id, color_name, color_code, stock_quantity) VALUES (?, ?, ?, ?)";
        return $this->execute($sql, [$productId, $colorName, $colorCode, $stock]);
    }

    public function deleteVariant($variantId) {
        return $this->execute("DELETE FROM product_variants WHERE id = ?", [$variantId]);
    }
}