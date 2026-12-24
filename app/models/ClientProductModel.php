<?php
class ClientProductModel extends Database {
    public function getActiveCategories() {
        return $this->queryAll(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = 1) AS product_count
             FROM categories c
             WHERE c.status = 1
             ORDER BY c.id ASC"
        );
    }

    public function getAvailableColors() {
        return $this->queryAll(
            "SELECT DISTINCT color_name, color_code FROM product_variants pv
             JOIN products p ON p.id = pv.product_id
             JOIN categories c ON c.id = p.category_id
             WHERE p.status = 1 AND c.status = 1
             ORDER BY color_name ASC"
        );
    }

    public function getFeaturedProducts($limit = 8) {
        $sql = "SELECT p.*, c.name AS category_name, COALESCE(inventory.total_stock, 0) AS total_stock,
                   CASE WHEN newest_products.id IS NULL THEN 0 ELSE 1 END AS is_new
                FROM products p 
                JOIN categories c ON p.category_id = c.id 
            LEFT JOIN (
                SELECT p_new.id FROM products p_new
                JOIN categories c_new ON c_new.id = p_new.category_id
                WHERE p_new.status = 1 AND c_new.status = 1
                ORDER BY p_new.created_at DESC, p_new.id DESC LIMIT 4
            ) newest_products ON newest_products.id = p.id
                LEFT JOIN (
                    SELECT product_id, SUM(stock_quantity) AS total_stock
                    FROM product_variants
                    GROUP BY product_id
                ) inventory ON inventory.product_id = p.id
                WHERE p.status = 1 AND c.status = 1
                ORDER BY p.created_at DESC, p.id DESC LIMIT " . max(1, (int)$limit);
        $products = $this->queryAll($sql);
        return $this->attachVariantDetails($products);
    }

    public function filterProducts($keyword = '', $categoryId = 0, $sort = 'newest', $minPrice = null, $maxPrice = null, $availability = 'all', $colorCode = '', $page = 1, $perPage = 12) {
        $stockJoin = " LEFT JOIN (
            SELECT p_new.id FROM products p_new
            JOIN categories c_new ON c_new.id = p_new.category_id
            WHERE p_new.status = 1 AND c_new.status = 1
            ORDER BY p_new.created_at DESC, p_new.id DESC LIMIT 4
        ) newest_products ON newest_products.id = p.id
        LEFT JOIN (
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

        if ($colorCode !== '') {
            $where .= " AND EXISTS (
                SELECT 1 FROM product_variants color_variant
                WHERE color_variant.product_id = p.id AND color_variant.color_code = ?
            )";
            $params[] = $colorCode;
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

        $sql = "SELECT p.*, c.name AS category_name, COALESCE(inventory.total_stock, 0) AS total_stock,
                       CASE WHEN newest_products.id IS NULL THEN 0 ELSE 1 END AS is_new" . $where;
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
            case 'name_desc':
                $sql .= " ORDER BY p.name DESC, p.id DESC";
                break;
            default:
                $sql .= " ORDER BY p.created_at DESC, p.id DESC";
                break;
        }

        $sql .= " LIMIT " . $perPage . " OFFSET " . $offset;
        $products = $this->attachVariantDetails($this->queryAll($sql, $params));

        return [
            'products' => $products,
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

    public function getProductImages($productId) {
        return $this->queryAll(
            'SELECT * FROM product_images
             WHERE product_id = ?
             ORDER BY is_primary DESC, sort_order ASC, id ASC',
            [(int)$productId]
        );
    }

    public function getRelatedProducts($categoryId, $excludeProductId, $limit = 4) {
        $limit = max(1, min(12, (int)$limit));
        $sql = "SELECT p.*, c.name AS category_name, COALESCE(inventory.total_stock, 0) AS total_stock,
                   CASE WHEN newest_products.id IS NULL THEN 0 ELSE 1 END AS is_new
                FROM products p
                JOIN categories c ON p.category_id = c.id
            LEFT JOIN (
                    SELECT p_new.id FROM products p_new
                    JOIN categories c_new ON c_new.id = p_new.category_id
                    WHERE p_new.status = 1 AND c_new.status = 1
                    ORDER BY p_new.created_at DESC, p_new.id DESC LIMIT 4
            ) newest_products ON newest_products.id = p.id
                LEFT JOIN (
                    SELECT product_id, SUM(stock_quantity) AS total_stock
                    FROM product_variants
                    GROUP BY product_id
                ) inventory ON inventory.product_id = p.id
                WHERE p.status = 1 AND c.status = 1
                    AND p.category_id = ? AND p.id <> ?
                ORDER BY p.created_at DESC, p.id DESC
                LIMIT " . $limit;
        return $this->attachVariantDetails($this->queryAll($sql, [(int)$categoryId, (int)$excludeProductId]));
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
        $this->execute($sql, [$userId, $productId, $rating, $comment]);
        return $this->lastInsertId();
    }

    private function attachVariantDetails($products) {
        if (empty($products)) {
            return $products;
        }

        $productIds = array_map('intval', array_column($products, 'id'));
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $variants = $this->queryAll(
            "SELECT product_id, color_name, color_code, stock_quantity
             FROM product_variants WHERE product_id IN ($placeholders)
             ORDER BY id ASC",
            $productIds
        );
        $variantsByProduct = [];
        foreach ($variants as $variant) {
            $variantsByProduct[(int)$variant['product_id']][] = $variant;
        }

        $images = $this->queryAll(
            "SELECT product_id, image
             FROM product_images
             WHERE product_id IN ($placeholders)
             ORDER BY product_id ASC, is_primary DESC, sort_order ASC, id ASC",
            $productIds
        );
        $imagesByProduct = [];
        foreach ($images as $image) {
            $productId = (int)$image['product_id'];
            if (!isset($imagesByProduct[$productId])) {
                $imagesByProduct[$productId] = [];
            }
            if (count($imagesByProduct[$productId]) < 4) {
                $imagesByProduct[$productId][] = $image['image'];
            }
        }
        foreach ($products as &$product) {
            $productId = (int)$product['id'];
            $product['variants'] = $variantsByProduct[$productId] ?? [];
            $product['color_count'] = count($product['variants']);
            $product['card_images'] = $imagesByProduct[$productId] ?? [];
        }
        unset($product);

        return $products;
    }
}