<?php
$cardProduct = $productCard;
$regularPrice = (float)($cardProduct['price'] ?? 0);
$salePrice = (float)($cardProduct['sale_price'] ?? 0);
$hasSale = $salePrice > 0 && $regularPrice > $salePrice;
$discountPercent = $hasSale ? (int)round(100 - ($salePrice / $regularPrice * 100)) : 0;
$isOutOfStock = (int)($cardProduct['total_stock'] ?? 0) <= 0;
$isNewProduct = !empty($cardProduct['is_new']);
$isFavorite = in_array((int)$cardProduct['id'], $wishlistIds ?? [], true);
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
$colorVariants = $cardProduct['variants'] ?? $cardProduct['color_variants'] ?? [];
$uniqueColors = [];
foreach ($colorVariants as $colorVariant) {
    if (!empty($colorVariant['color_code']) && preg_match('/^#[0-9a-fA-F]{6}$/', (string)$colorVariant['color_code'])) {
        $uniqueColors[strtoupper($colorVariant['color_code'])] = $colorVariant;
    }
}
?>
<article class="card product-card">
    <a class="product-card-link" href="<?= BASE_URL ?>/product/detail/<?= e($cardProduct['id']) ?>" aria-label="Xem chi tiết <?= e($cardProduct['name']) ?>">
        <div class="product-card-media">
            <?php foreach ($cardImages as $imageIndex => $cardImage): ?>
                <img src="<?= e($cardImage) ?>"
                     alt="<?= e($cardProduct['name']) ?>"
                     class="product-card-image product-card-hover-image<?= $imageIndex === 0 ? ' active' : '' ?>"
                     <?= $imageIndex > 0 ? 'loading="lazy"' : '' ?>
                     onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/client/placeholder.svg'">
            <?php endforeach; ?>
            <?php if ($hasSale): ?>
                <span class="product-card-discount">-<?= e($discountPercent) ?>%</span>
            <?php endif; ?>
            <?php if ($isOutOfStock): ?>
                <span class="product-card-stock-badge">Hết hàng</span>
            <?php endif; ?>
        </div>
        <div class="card-body d-flex flex-column">
            <small class="product-card-category"><?= e($cardProduct['category_name'] ?? '') ?></small>
            <div class="product-card-hover-meta">
                <span class="product-card-label<?= $isNewProduct ? ' product-card-new' : '' ?>"><?= $isNewProduct ? 'New' : '' ?></span>
                <?php if (count($cardImages) > 1): ?>
                    <div class="product-card-thumbnails" aria-hidden="true">
                        <?php foreach ($cardImages as $imageIndex => $cardImage): ?>
                            <img class="product-card-thumbnail<?= $imageIndex === 0 ? ' active' : '' ?>"
                                 data-src="<?= e($cardImage) ?>"
                                 alt=""
                                 data-index="<?= e($imageIndex) ?>">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <h2 class="product-card-name"><?= e($cardProduct['name']) ?></h2>
            <div class="product-card-color-row" aria-label="<?= e(count($uniqueColors)) ?> màu sắc">
                <span class="product-card-color-count"><?= e(count($uniqueColors)) ?> màu</span>
                <div class="product-card-colors" aria-hidden="true">
                    <?php foreach (array_slice($uniqueColors, 0, 5) as $variant): ?>
                        <span class="product-card-color" style="background-color: <?= e($variant['color_code']) ?>" title="<?= e($variant['color_name'] ?? '') ?>"></span>
                    <?php endforeach; ?>
                    <?php if (count($uniqueColors) > 5): ?>
                        <span class="product-card-color-more">+<?= e(count($uniqueColors) - 5) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="product-card-prices mt-auto">
                <?php if ($hasSale): ?>
                    <span class="product-card-price product-card-price-sale"><?= number_format($salePrice) ?> đ</span>
                    <span class="product-card-old-price"><?= number_format($regularPrice) ?> đ</span>
                <?php else: ?>
                    <span class="product-card-price"><?= number_format($regularPrice) ?> đ</span>
                <?php endif; ?>
            </div>
        </div>
    </a>
    <form method="POST" action="<?= BASE_URL ?>/wishlist/toggle/<?= e($cardProduct['id']) ?>" class="product-card-favorite">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? BASE_URL) ?>">
        <button type="submit" aria-label="<?= $isFavorite ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' ?>">
            <i class="bi <?= $isFavorite ? 'bi-heart-fill text-danger' : 'bi-heart' ?>" aria-hidden="true"></i>
        </button>
    </form>
</article>
