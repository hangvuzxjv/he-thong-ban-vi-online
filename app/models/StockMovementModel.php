<?php
class StockMovementModel {
    public static function record(
        PDO $connection,
        $variantId,
        $movementType,
        $quantityChange,
        $stockAfter,
        $note = null,
        $performedBy = null,
        $referenceType = null,
        $referenceId = null,
        $receiptId = null
    ) {
        $statement = $connection->prepare(
            'SELECT pv.id, pv.product_id, pv.color_name, pv.color_code, p.name, p.thumbnail
             FROM product_variants pv
             JOIN products p ON p.id = pv.product_id
             WHERE pv.id = ?'
        );
        $statement->execute([(int)$variantId]);
        $variant = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$variant) {
            throw new RuntimeException('Không tìm thấy màu sản phẩm để ghi lịch sử kho.');
        }

        $statement = $connection->prepare(
            'INSERT INTO stock_movements
                (variant_id, variant_id_snapshot, product_id_snapshot, product_name, color_name,
                 color_code, product_image, movement_type, quantity_change, stock_after, note,
                 receipt_id, reference_type, reference_id, performed_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            (int)$variant['id'],
            (int)$variant['id'],
            (int)$variant['product_id'],
            $variant['name'],
            $variant['color_name'],
            $variant['color_code'],
            $variant['thumbnail'],
            $movementType,
            (int)$quantityChange,
            (int)$stockAfter,
            $note,
            $receiptId,
            $referenceType,
            $referenceId,
            $performedBy
        ]);
    }
}
