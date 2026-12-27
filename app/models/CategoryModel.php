<?php
class CategoryModel extends Database {
    public function getAll() {
        return $this->queryAll("SELECT * FROM categories ORDER BY id DESC");
    }

    public function getById($id) {
        return $this->queryOne("SELECT * FROM categories WHERE id = ?", [$id]);
    }

    public function create($name, $slug, $description, $status) {
        $sql = "INSERT INTO categories (name, slug, description, status) VALUES (?, ?, ?, ?)";
        $this->execute($sql, [$name, $slug, $description, $status]);
        return $this->lastInsertId();
    }

    public function getOrCreateUncategorizedId() {
        $category = $this->queryOne(
            "SELECT id FROM categories
             WHERE name = ? OR slug = ?
             ORDER BY id ASC
             LIMIT 1",
            ['Chưa phân loại', 'chua-phan-loai']
        );
        if ($category) {
            return (int)$category['id'];
        }

        return (int)$this->create('Chưa phân loại', 'chua-phan-loai', 'Danh mục mặc định', 1);
    }

    public function update($id, $name, $slug, $description, $status) {
        $sql = "UPDATE categories SET name = ?, slug = ?, description = ?, status = ? WHERE id = ?";
        return $this->execute($sql, [$name, $slug, $description, $status, $id]);
    }

    public function delete($id) {
        return $this->execute("DELETE FROM categories WHERE id = ?", [$id]);
    }

    public function hasProducts($id) {
        $result = $this->queryOne("SELECT COUNT(*) AS total FROM products WHERE category_id = ?", [$id]);
        return (int)$result['total'] > 0;
    }
}