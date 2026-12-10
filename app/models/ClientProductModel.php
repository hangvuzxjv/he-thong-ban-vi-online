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

    public function filterProducts($keyword = '', $categoryId = 0, $sort = 'newest', $minPrice = null, $maxPrice = null, $availability = 'all', $page = 1, $perPage = 12) {
        $stockJoin = " LEFT JOIN (
            SELECT product_id, SUM(stock_quantity) AS total_stock
            FROM product_variants
            GROUP BY product_id
        ) inventory ON inventory.product_id = p.id";
        $where = " FROM products p
                   JOIN categories c ON p.category_id = c.id" . $stockJoin . "
                   WHERE p.status = 1 AND c.status = 1";
        $params = [];

        if ($keyword !== '') {
            $where .= " AND (p.name LIKE ? OR p.material LIKE ?)";
            $params[] = "%$keyword%";
            $params[] = "%$keyword%";
        }

        if ($categoryId > 0) {
            $where .= " AND p.category_id = ?";
            $params[] = $categoryId;
        }

        if ($minPrice !== null) {
            $where .= " AND COALESCE(NULLIF(p.sale_price, 0), p.price) >= ?";
            $params[] = $minPrice;
        }

        if ($maxPrice !== null) {
            $where .= " AND COALESCE(NULLIF(p.sale_price, 0), p.price) <= ?";
            $params[] = $maxPrice;
        }

        if ($availability === 'in_stock') {
            $where .= " AND COALESCE(inventory.total_stock, 0) > 0";
        } elseif ($availability === 'out_of_stock') {
            $where .= " AND COALESCE(inventory.total_stock, 0) <= 0";
        }

        $count = $this->queryOne("SELECT COUNT(*) AS total" . $where, $params);
        $totalResults = (int)$count['total'];
        $perPage = max(1, (int)$perPage);
        $totalPages = max(1, (int)ceil($totalResults / $perPage));
        $page = min(max(1, (int)$page), $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT p.*, c.name AS category_name, COALESCE(inventory.total_stock, 0) AS total_stock" . $where;
        switch ($sort) {
            case 'price_asc':
                $sql .= " ORDER BY COALESCE(NULLIF(p.sale_price, 0), p.price) ASC, p.id DESC";
                break;
            case 'price_desc':
                $sql .= " ORDER BY COALESCE(NULLIF(p.sale_price, 0), p.price) DESC, p.id DESC";
                break;
            case 'name_asc':
                $sql .= " ORDER BY p.name ASC, p.id DESC";
                break;
            default:
                $sql .= " ORDER BY p.id DESC";
                break;
        }

        $sql .= " LIMIT " . $perPage . " OFFSET " . $offset;

        return [
            'products' => $this->queryAll($sql, $params),
            'total' => $totalResults,
            'page' => $page,
            'total_pages' => $totalPages
        ];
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