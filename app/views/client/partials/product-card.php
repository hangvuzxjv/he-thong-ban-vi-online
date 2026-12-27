<?php
$cardProduct = $productCard;
$regularPrice = (float)($cardProduct['price'] ?? 0);
$salePrice = (float)($cardProduct['sale_price'] ?? 0);
$hasSale = $salePrice > 0 && $regularPrice > $salePrice;
$flashSale = is_array($cardProduct['flash_sale'] ?? null) ? $cardProduct['flash_sale'] : null;
$normalPrice = $hasSale ? $salePrice : $regularPrice;
$flashSalePrice = (float)($flashSale['flash_sale_price'] ?? 0);
$flashSaleRemaining = (int)($flashSale['flash_sale_remaining'] ?? 0);
$flashSaleUpcoming = !empty($flashSale['is_upcoming']);
$hasAvailableFlashSale = $flashSale !== null
    && $flashSaleRemaining > 0
    && $flashSalePrice > 0
    && ($flashSaleUpcoming || $flashSalePrice < $normalPrice);
$flashSaleSoldOut = $flashSale !== null && !$flashSaleUpcoming && $flashSaleRemaining <= 0;
$displayPrice = $hasAvailableFlashSale ? $flashSalePrice : ($hasSale ? $salePrice : $regularPrice);
$showOldPrice = $hasAvailableFlashSale || $hasSale;
$oldPrice = $hasAvailableFlashSale ? $normalPrice : $regularPrice;
$discountPercent = $showOldPrice && $oldPrice > 0 && $displayPrice < $oldPrice
    ? (int)round(100 - ($displayPrice / $oldPrice * 100))
    : 0;
$isOutOfStock = (isset($cardProduct['status']) && (int)$cardProduct['status'] !== 1)
    || (int)($cardProduct['total_stock'] ?? 0) <= 0;
$isBestSeller = !empty($cardProduct['is_best_seller'] ?? $cardProduct['is_bestseller'] ?? $cardProduct['best_seller'] ?? false);
$productLabel = !empty($cardProduct['is_new']) ? 'New' : ($isBestSeller ? 'Bán chạy' : '');
$cardImages = [];
foreach ($cardProduct['card_images'] ?? [] as $cardImage) {
    if (!empty($cardImage)) {
        $cardImages[] = BASE_URL . '/uploads/products/' . rawurlencode($cardImage);
    }
}
if (empty($cardImages)) {
    $cardImages[] = !empty($cardProduct['thumbnail'])
        ? BASE_URL . '/uploads/products/' . rawurlencode($cardProduct['thumbnail'])
        : BASE_URL . '/assets/client/placeholder.svg';
}
$hoverImage = isset($cardImages[1]) ? $cardImages[1] : '';
$colorVariants = $cardProduct['variants'] ?? $cardProduct['color_variants'] ?? [];
$variantCount = isset($cardProduct['color_count'])
    ? max(0, (int)$cardProduct['color_count'])
    : (is_array($colorVariants) ? count($colorVariants) : 0);
?>
<article class="card product-card<?= $isOutOfStock ? ' product-card-out-of-stock' : '' ?>">
    <a class="product-card-link" href="<?= BASE_URL ?>/product/detail/<?= e($cardProduct['id']) ?>" aria-label="Xem chi tiết <?= e($cardProduct['name']) ?>">
        <div class="product-card-media">
            <img src="<?= e($cardImages[0]) ?>"
                 alt="<?= e($cardProduct['name']) ?>"
                 class="product-card-image"
                 loading="lazy"
                 width="1000"
                 height="1000"
                 onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/client/placeholder.svg'">
            <?php if ($hoverImage !== ''): ?>
                <img src="<?= e($hoverImage) ?>"
                     alt=""
                     class="product-card-image product-card-hover-image"
                     data-product-card-hover-image
                     aria-hidden="true"
                     loading="lazy"
                     decoding="async"
                     width="1000"
                     height="1000">
            <?php endif; ?>
            <?php if ($showOldPrice && $discountPercent > 0): ?>
                <span class="product-card-discount">-<?= e($discountPercent) ?>%</span>
            <?php endif; ?>
            <?php if ($flashSale !== null): ?>
                <span class="product-card-flash-badge"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> FLASH SALE</span>
            <?php endif; ?>
            <?php if ($isOutOfStock): ?>
                <span class="product-card-stock-badge">Hết hàng</span>
            <?php endif; ?>
        </div>
        <div class="product-card-body">
            <span class="product-card-label"><?= e($productLabel) ?></span>
            <h2 class="product-card-name"><?= e($cardProduct['name']) ?></h2>
            <p class="product-card-color-count"><?= e($variantCount) ?> phiên bản màu sắc</p>
            <div class="product-card-prices">
                <?php if ($flashSaleSoldOut): ?>
                    <span class="product-card-flash-sold">Đã hết suất flash sale</span>
                    <span class="product-card-price"><?= number_format($normalPrice) ?> đ</span>
                <?php elseif ($showOldPrice): ?>
                    <span class="product-card-price product-card-price-sale"><?= number_format($displayPrice) ?> đ</span>
                    <del class="product-card-old-price"><?= number_format($oldPrice) ?> đ</del>
                <?php else: ?>
                    <span class="product-card-price"><?= number_format($regularPrice) ?> đ</span>
                <?php endif; ?>
            </div>
            <?php if ($flashSale !== null): ?>
                <?php
                $quota = (int)($flashSale['quota'] ?? 0);
                $sold = (int)($flashSale['sold'] ?? 0);
                $progress = $quota > 0 ? min(100, (int)floor($sold * 100 / $quota)) : 0;
                ?>
                <div class="product-card-flash-meta">
                    <span data-flash-countdown="<?= e($flashSale['remaining_seconds'] ?? 0) ?>"
                          data-countdown-prefix="<?= $flashSaleUpcoming ? 'Bắt đầu sau ' : 'Kết thúc sau ' ?>"></span>
                    <?php if ($quota > 0): ?><span>Đã bán <?= number_format($sold) ?>/<?= number_format($quota) ?></span><?php endif; ?>
                </div>
                <?php if ($quota > 0): ?>
                    <div class="product-card-flash-progress" aria-hidden="true"><span style="width: <?= e($progress) ?>%"></span></div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </a>
</article>
