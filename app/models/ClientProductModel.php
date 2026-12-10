<?php
class ClientProductModel extends Database {
    public function getActiveCategories() {
        return $this->queryAll("SELECT * FROM categories WHERE status = 1 ORDER BY id ASC");
    }

    public function getFeaturedProducts($limit = 8) {
        $sql = "SELECT p.*, c.name AS category_name 
                FROM products p 
                JOIN categories c ON p.category_id = c.id 
                WHERE p.status = 1 AND c.status = 1
                ORDER BY p.id DESC LIMIT " . (int)$limit;
        return $this->queryAll($sql);
    }

    public function filterProducts($keyword = '', $categoryId = 0, $sort = 'newest') {
        $sql = "SELECT p.*, c.name AS category_name 
                FROM products p 
                JOIN categories c ON p.category_id = c.id 
                WHERE p.status = 1 AND c.status = 1";
        $params = [];

        if (!empty($keyword)) {
            $sql .= " AND (p.name LIKE ? OR p.material LIKE ?)";
            $params[] = "%$keyword%";
            $params[] = "%$keyword%";
        }

        if ($categoryId > 0) {
            $sql .= " AND p.category_id = ?";
            $params[] = $categoryId;
        }

        switch ($sort) {
            case 'price_asc':
                $sql .= " ORDER BY COALESCE(p.sale_price, p.price) ASC";
                break;
            case 'price_desc':
                $sql .= " ORDER BY COALESCE(p.sale_price, p.price) DESC";
                break;
            default:
                $sql .= " ORDER BY p.id DESC";
                break;
        }

        return $this->queryAll($sql, $params);
    }

    public function getProductDetail($id) {
        $sql = "SELECT p.*, c.name AS category_name 
                FROM products p 
                JOIN categories c ON p.category_id = c.id 
                WHERE p.id = ? AND p.status = 1 AND c.status = 1";
        return $this->queryOne($sql, [$id]);
    }

    public function getVariantsByProduct($productId) {
        return $this->queryAll("SELECT * FROM product_variants WHERE product_id = ?", [$productId]);
    }

    public function getReviewsByProduct($productId) {
        $sql = "SELECT r.*, u.fullname 
                FROM reviews r 
                JOIN users u ON r.user_id = u.id 
                WHERE r.product_id = ? 
                ORDER BY r.created_at DESC";
        return $this->queryAll($sql, [$productId]);
    }

    public function addReview($userId, $productId, $rating, $comment) {
        $sql = "INSERT INTO reviews (user_id, product_id, rating, comment) VALUES (?, ?, ?, ?)";
        return $this->execute($sql, [$userId, $productId, $rating, $comment]);
    }
}