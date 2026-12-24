<?php
class WishlistModel extends Database {
    public function getProductIdsByUser($userId) {
        $rows = $this->queryAll(
            "SELECT w.product_id
             FROM wishlist w
             JOIN products p ON p.id = w.product_id
             JOIN categories c ON c.id = p.category_id
             WHERE w.user_id = ? AND p.status = 1 AND c.status = 1",
            [$userId]
        );
        return array_map('intval', array_column($rows, 'product_id'));
    }

    public function getProductsByUser($userId) {
        $products = $this->queryAll(
            "SELECT p.*, c.name AS category_name
             FROM wishlist w
             JOIN products p ON p.id = w.product_id
             JOIN categories c ON c.id = p.category_id
             WHERE w.user_id = ? AND p.status = 1 AND c.status = 1
             ORDER BY w.created_at DESC",
            [$userId]
        );
        if (empty($products)) {
            return $products;
        }

        $productIds = array_map('intval', array_column($products, 'id'));
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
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
            $product['card_images'] = $imagesByProduct[(int)$product['id']] ?? [];
        }
        unset($product);
        return $products;
    }

    public function countActiveByUser($userId) {
        $row = $this->queryOne(
            "SELECT COUNT(*) AS total
             FROM wishlist w
             JOIN products p ON p.id = w.product_id
             JOIN categories c ON c.id = p.category_id
             WHERE w.user_id = ? AND p.status = 1 AND c.status = 1",
            [$userId]
        );
        return (int)$row['total'];
    }

    public function isFavoriteForUser($userId, $productId) {
        return (bool)$this->queryOne(
            'SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ?',
            [$userId, $productId]
        );
    }

    public function toggleForUser($userId, $productId) {
        $this->conn->beginTransaction();
        try {
            $user = $this->queryOne("SELECT id FROM users WHERE id = ? FOR UPDATE", [$userId]);
            $product = $this->queryOne(
                "SELECT p.id
                 FROM products p
                 JOIN categories c ON c.id = p.category_id
                 WHERE p.id = ? AND p.status = 1 AND c.status = 1
                 FOR UPDATE",
                [$productId]
            );
            if (!$user || !$product) {
                $this->conn->rollBack();
                return null;
            }

            $favorite = $this->queryOne(
                "SELECT product_id FROM wishlist WHERE user_id = ? AND product_id = ? FOR UPDATE",
                [$userId, $productId]
            );
            if ($favorite) {
                $this->execute(
                    "DELETE FROM wishlist WHERE user_id = ? AND product_id = ?",
                    [$userId, $productId]
                );
                $added = false;
            } else {
                $this->execute(
                    "INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)",
                    [$userId, $productId]
                );
                $added = true;
            }

            $this->conn->commit();
            return $added;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function removeForUser($userId, $productId) {
        return $this->execute(
            "DELETE FROM wishlist WHERE user_id = ? AND product_id = ?",
            [$userId, $productId]
        );
    }
}
