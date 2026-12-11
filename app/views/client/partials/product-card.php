<?php
$cardProduct = $productCard;
$regularPrice = (float)($cardProduct['price'] ?? 0);
$salePrice = (float)($cardProduct['sale_price'] ?? 0);
$hasSale = $salePrice > 0 && $regularPrice > $salePrice;
$discountPercent = $hasSale ? (int)round(100 - ($salePrice / $regularPrice * 100)) : 0;
$isFavorite = in_array((int)$cardProduct['id'], $wishlistIds ?? [], true);
$productImage = !empty($cardProduct['thumbnail'])
    ? BASE_URL . '/uploads/products/' . rawurlencode($cardProduct['thumbnail'])
    : BASE_URL . '/assets/client/placeholder.svg';
$colorVariants = $cardProduct['variants'] ?? $cardProduct['color_variants'] ?? [];
?>
<article class="card product-card">
    <a class="product-card-media" href="<?= BASE_URL ?>/product/detail/<?= e($cardProduct['id']) ?>" aria-label="<?= e($cardProduct['name']) ?>">
        <img src="<?= e($productImage) ?>" alt="<?= e($cardProduct['name']) ?>" class="product-card-image" loading="lazy" onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/client/placeholder.svg'">
        <?php if ($hasSale): ?>
            <span class="product-card-discount">-<?= e($discountPercent) ?>%</span>
        <?php endif; ?>
    </a>
    <form method="POST" action="<?= BASE_URL ?>/wishlist/toggle/<?= e($cardProduct['id']) ?>" class="product-card-favorite">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? BASE_URL) ?>">
        <button type="submit" aria-label="<?= $isFavorite ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' ?>">
            <i class="bi <?= $isFavorite ? 'bi-heart-fill text-danger' : 'bi-heart' ?>" aria-hidden="true"></i>
        </button>
    </form>
    <div class="card-body d-flex flex-column">
        <small class="product-card-category"><?= e($cardProduct['category_name'] ?? '') ?></small>
        <h3 class="product-card-name">
            <a href="<?= BASE_URL ?>/product/detail/<?= e($cardProduct['id']) ?>"><?= e($cardProduct['name']) ?></a>
        </h3>
        <?php if (is_array($colorVariants) && !empty($colorVariants)): ?>
            <div class="product-card-colors" aria-label="Màu sắc có sẵn">
                <?php foreach (array_slice($colorVariants, 0, 5) as $variant): ?>
                    <?php if (is_array($variant) && !empty($variant['color_code'])): ?>
                        <span class="product-card-color" style="background-color: <?= e($variant['color_code']) ?>" title="<?= e($variant['color_name'] ?? '') ?>"></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="product-card-prices mt-auto">
            <?php if ($hasSale): ?>
                <span class="product-card-price"><?= number_format($salePrice) ?> đ</span>
                <span class="product-card-old-price"><?= number_format($regularPrice) ?> đ</span>
            <?php else: ?>
                <span class="product-card-price"><?= number_format($regularPrice) ?> đ</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="product-card-action">
        <a href="<?= BASE_URL ?>/product/detail/<?= e($cardProduct['id']) ?>" class="btn btn-primary btn-sm">Chọn màu &amp; Mua</a>
    </div>
</article>
