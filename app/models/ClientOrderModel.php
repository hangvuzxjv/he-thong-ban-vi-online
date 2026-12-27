<?php
require_once APP_ROOT . '/models/StockMovementModel.php';
require_once APP_ROOT . '/models/FlashSaleModel.php';
require_once APP_ROOT . '/models/AntiFraudModel.php';
require_once APP_ROOT . '/models/PaymentSettingsModel.php';

class ClientOrderModel extends Database {
    public function getVariantInfo($variantId) {
        $sql = "SELECT pv.*, p.name AS product_name, p.price, p.sale_price, p.thumbnail
                FROM product_variants pv
                JOIN products p ON pv.product_id = p.id
                WHERE pv.id = ? AND p.status = 1";
        return $this->queryOne($sql, [$variantId]);
    }

    public function getOrderPaymentInfo($orderId) {
        return $this->queryOne(
            'SELECT total_money, payment_method FROM orders WHERE id = ?',
            [$orderId]
        );
    }

    public function createOrder($data, $cartItems) {
        $data['phone']=OrderFlow::phone((string)($data['phone']??''));
        if (!$data['phone']) throw new DomainException('Số điện thoại không hợp lệ.');
        if (!in_array($data['payment_method'] ?? '', ['COD', 'QR_PAY', 'VNPAY'], true)) {
            throw new DomainException('Phương thức thanh toán không hợp lệ.');
        }
        if (!is_array($cartItems) || !$cartItems) {
            throw new DomainException('Giỏ hàng trống.');
        }

        $userId = filter_var($data['user_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);
        if ($userId === false) {
            throw new DomainException('Vui lòng đăng nhập bằng tài khoản đang hoạt động để đặt hàng.');
        }
        $data['user_id'] = (int)$userId;

        $hasPersonalizedItems = false;
        foreach ($cartItems as $item) {
            if (is_array($item) && trim((string)($item['custom_note'] ?? '')) !== '') {
                $hasPersonalizedItems = true;
                break;
            }
        }
        if ($hasPersonalizedItems) {
            if (($data['payment_method'] ?? '') !== 'VNPAY') {
                throw new DomainException('Sản phẩm được cá nhân hóa theo yêu cầu cần thanh toán trước để chúng tôi tiến hành khắc tên.');
            }
            $paymentSettings = new PaymentSettingsModel($this->conn);
            if (!$paymentSettings->isMethodEnabled('VNPAY')) {
                throw new DomainException('Tạm thời chưa thể đặt sản phẩm khắc tên vì thanh toán VNPay đang tắt. Vui lòng liên hệ cửa hàng hoặc quay lại sau.');
            }
        }

        $knownActiveUser = $this->queryOne(
            "SELECT id FROM users
             WHERE id = ? AND status = 1 AND role IN ('client', 'customer')",
            [(int)$data['user_id']]
        );
        if (!$knownActiveUser) {
            throw new DomainException('Tài khoản không tồn tại hoặc đã bị khóa. Vui lòng đăng nhập lại.');
        }

        // Bound lock waits on the checkout connection, without retrying a purchase.
        if ($this->conn->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $this->conn->exec('SET SESSION innodb_lock_wait_timeout = 5');
        }
        $this->conn->beginTransaction();

        try {
            $activeUser = $this->queryOne(
                "SELECT id FROM users
                 WHERE id = ? AND status = 1 AND role IN ('client', 'customer')
                 FOR UPDATE",
                [(int)$data['user_id']]
            );
            if (!$activeUser) {
                throw new DomainException('Tài khoản không tồn tại hoặc đã bị khóa. Vui lòng đăng nhập lại.');
            }

            $antiFraud = new AntiFraudModel($this->conn);
            $eligibility = $antiFraud->validateCreateOrder(
                $this->conn,
                $data,
                $cartItems
            );
            $data['requires_cod_review']=$data['payment_method']==='COD' && !empty($eligibility['requires_review']) ? 1 : 0;
            $quantities = [];
            $lines = [];
            $expectedTotal = 0;
            $hasExpectedTotal = true;
            foreach ($cartItems as $item) {
                if (!is_array($item) || !array_key_exists('total_price', $item)) {
                    $hasExpectedTotal = false;
                } else {
                    $expectedTotal += max(0, (int)$item['total_price']);
                }
                $variantId = (int)($item['variant_id'] ?? 0);
                $quantity = (int)($item['quantity'] ?? 0);
                if ($variantId <= 0 || $quantity <= 0) {
                    throw new DomainException('Giỏ hàng có sản phẩm hoặc số lượng không hợp lệ.');
                }

                $quantities[$variantId] = ($quantities[$variantId] ?? 0) + $quantity;
                $lines[] = [
                    'variant_id' => $variantId,
                    'quantity' => $quantity,
                    'custom_note' => is_string($item['custom_note'] ?? null)
                        ? trim($item['custom_note'])
                        : ''
                ];
            }

            ksort($quantities, SORT_NUMERIC);
            $stockAfterByVariant = [];
            $productIdByVariant = [];
            foreach ($quantities as $variantId => $quantity) {
                $variant = $this->queryOne(
                    "SELECT pv.product_id, COALESCE(pv.stock_quantity, 0) AS stock_quantity
                     FROM product_variants pv
                     JOIN products p ON pv.product_id = p.id
                     WHERE pv.id = ? AND p.status = 1
                     FOR UPDATE",
                    [$variantId]
                );
                if (!$variant || (int)$variant['stock_quantity'] < $quantity) {
                    throw new DomainException('Sản phẩm trong giỏ không đủ tồn kho. Vui lòng cập nhật số lượng.');
                }
                $productIdByVariant[$variantId] = (int)$variant['product_id'];
                $stockAfterByVariant[$variantId] = (int)$variant['stock_quantity'] - $quantity;
            }

            foreach ($quantities as $variantId => $quantity) {
                $this->execute(
                    'UPDATE product_variants SET stock_quantity = COALESCE(stock_quantity, 0) - ? WHERE id = ?',
                    [$quantity, $variantId]
                );
            }

            $linesByProduct = [];
            foreach ($lines as $line) {
                $productId = $productIdByVariant[$line['variant_id']];
                $linesByProduct[$productId][] = $line;
            }
            ksort($linesByProduct, SORT_NUMERIC);

            $flashSaleModel = new FlashSaleModel($this->conn);
            $userId = isset($data['user_id']) && $data['user_id'] !== ''
                ? (int)$data['user_id']
                : null;
            $reservedBySale = [];
            $pricedProducts = [];
            $total = 0;
            foreach ($linesByProduct as $productId => $productLines) {
                $productQuantity = array_sum(array_column($productLines, 'quantity'));
                $price = $flashSaleModel->getEffectivePrice(
                    $productId,
                    $productQuantity,
                    $userId,
                    $this->conn,
                    true,
                    $reservedBySale
                );
                if ($price['sale_quantity'] > 0) {
                    $reserveStatement = $this->conn->prepare(
                        'UPDATE flash_sale_items
                         SET sold = sold + ?
                         WHERE id = ? AND sold + ? <= quota'
                    );
                    $reserveStatement->execute([
                        $price['sale_quantity'],
                        $price['flash_sale_item_id'],
                        $price['sale_quantity']
                    ]);
                    if ($reserveStatement->rowCount() !== 1) {
                        throw new DomainException('Hạn mức flash sale vừa hết. Vui lòng cập nhật giỏ hàng.');
                    }
                    $reservedBySale[$price['flash_sale_id']] =
                        ($reservedBySale[$price['flash_sale_id']] ?? 0) + $price['sale_quantity'];
                }
                $total += $price['total_price'];
                $pricedProducts[$productId] = [
                    'price' => $price,
                    'lines' => $productLines
                ];
            }
            if ($hasExpectedTotal && $expectedTotal !== $total) {
                throw new DomainException('Giá đã thay đổi vì flash sale kết thúc. Vui lòng kiểm tra lại giỏ hàng.');
            }

            $this->execute(
                "INSERT INTO orders
                    (user_id, coupon_id, discount_amount, customer_name, phone, shipping_address, total_money,
                     payment_method, payment_status, status, stock_restocked, idempotency_key,
                     duplicate_signature, requires_cod_review, personalization_paid)
                 VALUES (?, NULL, 0, ?, ?, ?, ?, ?, 'unpaid', 'pending', 0, ?, ?, ?, ?)",
                [
                    $data['user_id'],
                    $data['customer_name'],
                    $data['phone'],
                    $data['shipping_address'],
                    max(0, $total),
                    $data['payment_method'],
                    $data['idempotency_key'] !== '' ? $data['idempotency_key'] : null,
                    $data['duplicate_signature'] !== '' ? $data['duplicate_signature'] : null,
                    (int)($data['requires_cod_review'] ?? 0),
                    (int)($data['personalization_paid'] ?? 0)
                ]
            );

            $orderId = $this->lastInsertId();
            foreach ($quantities as $variantId => $quantity) {
                StockMovementModel::record(
                    $this->conn,
                    $variantId,
                    'sale',
                    -$quantity,
                    $stockAfterByVariant[$variantId],
                    'Bán theo đơn #' . (int)$orderId,
                    $data['user_id'] ?? null,
                    'order',
                    (int)$orderId
                );
            }

            foreach ($pricedProducts as $productData) {
                $price = $productData['price'];
                $saleRemaining = (int)$price['sale_quantity'];
                foreach ($productData['lines'] as $line) {
                    $saleLineQuantity = min($line['quantity'], $saleRemaining);
                    $regularLineQuantity = $line['quantity'] - $saleLineQuantity;
                    if ($saleLineQuantity > 0) {
                        $this->insertOrderDetail(
                            $orderId,
                            $line,
                            $saleLineQuantity,
                            (int)$price['sale_price'],
                            (int)$price['flash_sale_item_id']
                        );
                        $saleRemaining -= $saleLineQuantity;
                    }
                    if ($regularLineQuantity > 0) {
                        $this->insertOrderDetail(
                            $orderId,
                            $line,
                            $regularLineQuantity,
                            (int)$price['regular_price'],
                            null
                        );
                    }
                }
                if ($saleRemaining !== 0) {
                    throw new RuntimeException('Không thể phân bổ đúng số lượng flash sale cho đơn hàng.');
                }
            }

            $this->conn->commit();
            return $orderId;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            if ($e instanceof PDOException && in_array((int)($e->errorInfo[1] ?? 0), [1205, 1213], true)) {
                throw new DomainException('Hệ thống đang bận. Vui lòng kiểm tra lịch sử đơn hàng trước khi thử lại.', 0, $e);
            }
            throw $e;
        }
    }

    private function insertOrderDetail($orderId, $line, $quantity, $price, $flashSaleItemId) {
        $this->execute(
            'INSERT INTO order_details
                (order_id, variant_id, quantity, price, custom_note, flash_sale_item_id)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                (int)$orderId,
                (int)$line['variant_id'],
                (int)$quantity,
                (int)$price,
                $line['custom_note'] !== '' ? $line['custom_note'] : null,
                $flashSaleItemId
            ]
        );
    }
}
