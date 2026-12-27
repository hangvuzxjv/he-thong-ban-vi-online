<?php
require_once APP_ROOT . '/models/FlashSaleModel.php';

class ClientProductModel extends Database {
    public function getAvailableColors() {
        return $this->queryAll(
            "SELECT DISTINCT color_name, color_code FROM product_variants pv
             JOIN products p ON p.id = pv.product_id
             WHERE p.status = 1
             ORDER BY color_name ASC"
        );
    }

    public function getNewestProducts($limit = 4) {
        $limit = max(1, min(4, (int)$limit));
        $products = $this->queryAll(
            "SELECT p.*, COALESCE(inventory.total_stock, 0) AS total_stock, 1 AS is_new
             FROM products p
             LEFT JOIN (
                 SELECT product_id, SUM(stock_quantity) AS total_stock
                 FROM product_variants
                 GROUP BY product_id
             ) inventory ON inventory.product_id = p.id
             WHERE p.status = 1
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT " . $limit
        );
        return $this->attachVariantDetails($products);
    }

    public function getHomepageFeaturedProducts($newProductIds, $limit = 4) {
        $limit = max(1, min(4, (int)$limit));
        $inventoryJoin = " LEFT JOIN (
            SELECT product_id, SUM(stock_quantity) AS total_stock
            FROM product_variants
            GROUP BY product_id
        ) inventory ON inventory.product_id = p.id";

        $products = $this->queryAll(
            "SELECT p.*, COALESCE(inventory.total_stock, 0) AS total_stock
             FROM products p" . $inventoryJoin . "
             WHERE p.status = 1 AND p.is_featured = 1
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT " . $limit
        );
        if (!empty($products)) {
            return $this->attachVariantDetails($products);
        }

        $products = $this->queryAll(
            "SELECT p.*, COALESCE(inventory.total_stock, 0) AS total_stock,
                    sales.ordered_quantity
             FROM products p
             JOIN (
                 SELECT pv.product_id, SUM(order_details.quantity) AS ordered_quantity
                 FROM product_variants pv
                 JOIN order_details ON order_details.variant_id = pv.id
                 JOIN orders ON orders.id = order_details.order_id
                 WHERE orders.status <> 'cancelled'
                 GROUP BY pv.product_id
             ) sales ON sales.product_id = p.id
             " . $inventoryJoin . "
             WHERE p.status = 1
             ORDER BY ordered_quantity DESC, p.id DESC
             LIMIT " . $limit
        );
        if (!empty($products)) {
            foreach ($products as &$product) {
                $product['is_best_seller'] = 1;
            }
            unset($product);
            return $this->attachVariantDetails($products);
        }

        $newProductIds = array_values(array_unique(array_filter(
            array_map('intval', (array)$newProductIds),
            static function ($productId) {
                return $productId > 0;
            }
        )));
        $excludeSql = '';
        if (!empty($newProductIds)) {
            $excludeSql = ' AND p.id NOT IN (' . implode(',', array_fill(0, count($newProductIds), '?')) . ')';
        }
        $products = $this->queryAll(
            "SELECT p.*, COALESCE(inventory.total_stock, 0) AS total_stock
             FROM products p" . $inventoryJoin . "
             WHERE p.status = 1" . $excludeSql . "
             ORDER BY RAND()
             LIMIT " . $limit,
            $newProductIds
        );
        return $this->attachVariantDetails($products);
    }

    public function filterProducts($keyword = '', $sort = 'newest', $minPrice = null, $maxPrice = null, $colorCode = '', $page = 1, $perPage = 12, $featuredOnly = false, $gender = '', $flashSaleOnly = false) {
        $joins = " LEFT JOIN (
            SELECT p_new.id FROM products p_new
            WHERE p_new.status = 1
            ORDER BY p_new.created_at DESC, p_new.id DESC LIMIT 4
        ) newest_products ON newest_products.id = p.id
        LEFT JOIN (
            SELECT product_id, SUM(stock_quantity) AS total_stock
            FROM product_variants
            GROUP BY product_id
        ) inventory ON inventory.product_id = p.id";
        $where = " FROM products p" . $joins . " WHERE p.status = 1";
        $params = [];

        if ($keyword !== '') {
            $where .= $this->searchCondition($keyword, $params);
        }

        if ($gender === 'nam' || $gender === 'nu') {
            $where .= ' AND p.gender IN (?, ?)';
            $params[] = $gender;
            $params[] = 'unisex';
        }

        if ($flashSaleOnly) {
            $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i:s');
            $where .= ' AND EXISTS (
                SELECT 1 FROM flash_sale_items current_flash_item
                JOIN flash_sales current_flash_sale ON current_flash_sale.id = current_flash_item.flash_sale_id
                WHERE current_flash_item.product_id = p.id
                  AND current_flash_sale.status = 1
                  AND current_flash_sale.starts_at <= ?
                  AND current_flash_sale.ends_at > ?
                  AND current_flash_item.sold < current_flash_item.quota
            )';
            $params[] = $now;
            $params[] = $now;
        }

        if ($featuredOnly) {
            $featuredCount = $this->queryOne(
                'SELECT COUNT(*) AS total FROM products WHERE status = 1 AND is_featured = 1'
            );
            if ((int)$featuredCount['total'] > 0) {
                $where .= ' AND p.is_featured = 1';
            } else {
                $bestSellerCount = $this->queryOne(
                    "SELECT COUNT(DISTINCT pv.product_id) AS total
                     FROM product_variants pv
                     JOIN order_details ON order_details.variant_id = pv.id
                     JOIN orders ON orders.id = order_details.order_id
                     JOIN products ON products.id = pv.product_id
                     WHERE products.status = 1 AND orders.status <> 'cancelled'"
                );
                if ((int)$bestSellerCount['total'] > 0) {
                    $where .= " AND EXISTS (
                        SELECT 1
                        FROM product_variants featured_variant
                        JOIN order_details featured_order_detail ON featured_order_detail.variant_id = featured_variant.id
                        JOIN orders featured_order ON featured_order.id = featured_order_detail.order_id
                        WHERE featured_variant.product_id = p.id
                          AND featured_order.status <> 'cancelled'
                    )";
                } else {
                    $where .= ' AND newest_products.id IS NULL';
                }
            }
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

        $count = $this->queryOne("SELECT COUNT(*) AS total" . $where, $params);
        $totalResults = (int)$count['total'];
        $perPage = max(1, (int)$perPage);
        $totalPages = max(1, (int)ceil($totalResults / $perPage));
        $page = min(max(1, (int)$page), $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT p.*, COALESCE(inventory.total_stock, 0) AS total_stock,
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
        $sql = "SELECT p.* FROM products p WHERE p.id = ? AND p.status = 1";
        return $this->queryOne($sql, [$id]);
    }

    public function getProductsByIds($productIds) {
        $productIds = array_values(array_unique(array_filter(
            array_map('intval', (array)$productIds),
            static function ($id) {
                return $id > 0;
            }
        )));
        if (!$productIds) {
            return [];
        }
        $products = $this->queryAll(
            'SELECT p.*, COALESCE(inventory.total_stock, 0) AS total_stock
             FROM products p
             LEFT JOIN (
                 SELECT product_id, SUM(stock_quantity) AS total_stock
                 FROM product_variants GROUP BY product_id
             ) inventory ON inventory.product_id = p.id
             WHERE p.status = 1 AND p.id IN (' . implode(',', array_fill(0, count($productIds), '?')) . ')',
            $productIds
        );
        $products = $this->attachVariantDetails($products);
        $productsById = [];
        foreach ($products as $product) {
            $productsById[(int)$product['id']] = $product;
        }
        $orderedProducts = [];
        foreach ($productIds as $productId) {
            if (isset($productsById[$productId])) {
                $orderedProducts[] = $productsById[$productId];
            }
        }
        return $orderedProducts;
    }

    public function getProductImages($productId) {
        return $this->queryAll(
            'SELECT * FROM product_images
             WHERE product_id = ?
             ORDER BY is_primary DESC, sort_order ASC, id ASC',
            [(int)$productId]
        );
    }

    public function getRelatedProducts($excludeProductId, $referencePrice, $limit = 4) {
        $limit = max(1, min(12, (int)$limit));
        $sql = "SELECT p.*, COALESCE(inventory.total_stock, 0) AS total_stock,
                   CASE WHEN newest_products.id IS NULL THEN 0 ELSE 1 END AS is_new
                FROM products p
            LEFT JOIN (
                    SELECT p_new.id FROM products p_new
                    WHERE p_new.status = 1
                    ORDER BY p_new.created_at DESC, p_new.id DESC LIMIT 4
            ) newest_products ON newest_products.id = p.id
                LEFT JOIN (
                    SELECT product_id, SUM(stock_quantity) AS total_stock
                    FROM product_variants
                    GROUP BY product_id
                ) inventory ON inventory.product_id = p.id
                WHERE p.status = 1 AND p.id <> ?
                ORDER BY ABS(COALESCE(NULLIF(p.sale_price, 0), p.price) - ?) ASC,
                         p.created_at DESC, p.id DESC
                LIMIT " . $limit;
        return $this->attachVariantDetails($this->queryAll(
            $sql,
            [(int)$excludeProductId, (float)$referencePrice]
        ));
    }

    public function getSearchSuggestions($keyword, $limit = 5) {
        $params = [];
        $searchCondition = $this->searchCondition($keyword, $params);
        $limit = max(1, min(5, (int)$limit));
        $sql = "SELECT p.id, p.name,
                       COALESCE(NULLIF(p.sale_price, 0), p.price) AS price,
                       COALESCE(
                           (SELECT pi.image
                            FROM product_images pi
                            WHERE pi.product_id = p.id AND NULLIF(pi.image, '') IS NOT NULL
                            ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
                            LIMIT 1),
                           NULLIF(p.thumbnail, '')
                       ) AS image
                FROM products p
                WHERE p.status = 1" . $searchCondition . "
                ORDER BY p.created_at DESC, p.id DESC
                LIMIT " . $limit;
        return $this->queryAll($sql, $params);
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

    private function searchCondition($keyword, &$params) {
        $pattern = '%' . $keyword . '%';
        $params[] = $pattern;
        $params[] = $pattern;
        return " AND (
            CONCAT_WS(' ', p.name, p.material, p.description) COLLATE utf8mb4_unicode_ci LIKE ?
            OR EXISTS (
                SELECT 1 FROM product_variants search_variant
                WHERE search_variant.product_id = p.id
                  AND search_variant.color_name COLLATE utf8mb4_unicode_ci LIKE ?
            )
        )";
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
            "SELECT pi.product_id, pi.image
             FROM product_images pi
             WHERE pi.product_id IN ($placeholders)
               AND NULLIF(pi.image, '') IS NOT NULL
               AND (
                   SELECT COUNT(*)
                   FROM product_images prior_image
                   WHERE prior_image.product_id = pi.product_id
                     AND NULLIF(prior_image.image, '') IS NOT NULL
                     AND (
                         prior_image.is_primary > pi.is_primary
                         OR (prior_image.is_primary = pi.is_primary AND prior_image.sort_order < pi.sort_order)
                         OR (
                             prior_image.is_primary = pi.is_primary
                             AND prior_image.sort_order = pi.sort_order
                             AND prior_image.id < pi.id
                         )
                     )
               ) < 2
             ORDER BY pi.product_id ASC, pi.is_primary DESC, pi.sort_order ASC, pi.id ASC",
            $productIds
        );
        $imagesByProduct = [];
        foreach ($images as $image) {
            $productId = (int)$image['product_id'];
            $imagesByProduct[$productId][] = $image['image'];
        }
        foreach ($products as &$product) {
            $productId = (int)$product['id'];
            $product['variants'] = $variantsByProduct[$productId] ?? [];
            $product['color_count'] = count($product['variants']);
            $product['card_images'] = $imagesByProduct[$productId] ?? [];
        }
        unset($product);

        $flashSaleItems = (new FlashSaleModel())->getCurrentItemsForProducts($productIds);
        foreach ($products as &$product) {
            $product['flash_sale'] = $flashSaleItems[(int)$product['id']] ?? null;
        }
        unset($product);

        return $products;
    }
}