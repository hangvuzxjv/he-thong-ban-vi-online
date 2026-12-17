<?php
class ClientOrderModel extends Database {
    public function getVariantInfo($variantId) {
        $sql = "SELECT pv.*, p.name AS product_name, p.price, p.sale_price, p.thumbnail 
                FROM product_variants pv 
                JOIN products p ON pv.product_id = p.id 
                JOIN categories c ON p.category_id = c.id
                WHERE pv.id = ? AND p.status = 1 AND c.status = 1";
        return $this->queryOne($sql, [$variantId]);
    }

    public function getValidCoupon($code, $subtotal) {
        $sql = "SELECT * FROM coupons
                WHERE code = ?
                AND status = 1
                AND expiry_date >= CURDATE()
                AND min_order <= ?
                AND (usage_limit IS NULL OR usage_count < usage_limit)";
        return $this->queryOne($sql, [strtoupper($code), $subtotal]);
    }

    public function getOrderPaymentInfo($orderId) {
        return $this->queryOne(
            'SELECT total_money, payment_method FROM orders WHERE id = ?',
            [$orderId]
        );
    }

    public function createOrder($data, $cartItems) {
        if (!in_array($data['payment_method'] ?? '', ['COD', 'QR_PAY', 'VNPAY'], true)) {
            throw new DomainException('Phương thức thanh toán không hợp lệ.');
        }

        $this->conn->beginTransaction();

        try {
            $subtotal = 0;
            $quantities = [];
            foreach ($cartItems as $item) {
                $variantId = (int)($item['variant_id'] ?? 0);
                $quantity = (int)($item['quantity'] ?? 0);
                if ($variantId <= 0 || $quantity <= 0) {
                    throw new DomainException('Giỏ hàng có sản phẩm hoặc số lượng không hợp lệ.');
                }

                $quantities[$variantId] = ($quantities[$variantId] ?? 0) + $quantity;
                $subtotal += (int)($item['price'] ?? 0) * $quantity;
            }

            if (empty($quantities)) {
                throw new DomainException('Giỏ hàng trống.');
            }

            $coupon = null;
            $couponId = !empty($data['coupon_id']) ? (int)$data['coupon_id'] : null;
            $discount = 0;
            if ($couponId !== null) {
                $coupon = $this->queryOne(
                    "SELECT * FROM coupons
                     WHERE id = ?
                     AND status = 1
                     AND expiry_date >= CURDATE()
                     AND min_order <= ?
                     AND (usage_limit IS NULL OR usage_count < usage_limit)
                     FOR UPDATE",
                    [$couponId, $subtotal]
                );
                if (!$coupon) {
                    throw new DomainException('Mã giảm giá không còn hợp lệ. Vui lòng áp dụng lại.');
                }

                $discount = $coupon['discount_type'] === 'percent'
                    ? (int)round($subtotal * (float)$coupon['discount_value'] / 100)
                    : (int)$coupon['discount_value'];
                $discount = min($subtotal, max(0, $discount));
            }

            ksort($quantities, SORT_NUMERIC);
            foreach ($quantities as $variantId => $quantity) {
                $variant = $this->queryOne(
                    "SELECT pv.stock_quantity
                     FROM product_variants pv
                     JOIN products p ON pv.product_id = p.id
                     JOIN categories c ON p.category_id = c.id
                     WHERE pv.id = ? AND p.status = 1 AND c.status = 1
                     FOR UPDATE",
                    [$variantId]
                );
                if (!$variant || (int)$variant['stock_quantity'] < $quantity) {
                    throw new DomainException('Sản phẩm trong giỏ không đủ tồn kho. Vui lòng cập nhật số lượng.');
                }

                $this->execute(
                    "UPDATE product_variants SET stock_quantity = stock_quantity - ? WHERE id = ?",
                    [$quantity, $variantId]
                );
            }

            $this->execute(
                "INSERT INTO orders
                    (user_id, coupon_id, discount_amount, customer_name, phone, shipping_address, total_money, payment_method, payment_status, status, stock_restocked)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'unpaid', 'pending', 0)",
                [
                    $data['user_id'],
                    $couponId,
                    $discount,
                    $data['customer_name'],
                    $data['phone'],
                    $data['shipping_address'],
                    max(0, $subtotal - $discount),
                    $data['payment_method']
                ]
            );

            $orderId = $this->lastInsertId();
            foreach ($cartItems as $item) {
                $this->execute(
                    "INSERT INTO order_details (order_id, variant_id, quantity, price, custom_note)
                     VALUES (?, ?, ?, ?, ?)",
                    [
                        $orderId,
                        (int)$item['variant_id'],
                        (int)$item['quantity'],
                        (int)$item['price'],
                        $item['custom_note'] ?? null
                    ]
                );
            }

            if ($couponId !== null) {
                $this->execute("UPDATE coupons SET usage_count = usage_count + 1 WHERE id = ?", [$couponId]);
            }

            $this->conn->commit();
            return $orderId;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}