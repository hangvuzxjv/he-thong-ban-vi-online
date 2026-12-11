<?php
$cardProduct = $productCard;
$salePrice = (float)($cardProduct['sale_price'] ?? 0);
$regularPrice = (float)($cardProduct['price'] ?? 0);
$hasSale = $salePrice > 0 && $regularPrice > $salePrice;
$discountPercent = $hasSale ? (int)round((($regularPrice - $salePrice) / $regularPrice) * 100) : 0;
$favorite = in_array((int)$cardProduct['id'], $wishlistIds ?? [], true);
$colors = $cardProduct['variants'] ?? $cardProduct['color_variants'] ?? [];
$image = !empty($cardProduct['thumbnail'])
    ? BASE_URL . '/uploads/products/' . rawurlencode($cardProduct['thumbnail'])
    : BASE_URL . '/assets/client/placeholder.svg';
?>
<article class="card product-card">
    <a class="product-card-media" href="<?= BASE_URL ?>/product/detail/<?= e($cardProduct['id']) ?>" aria-label="<?= e($cardProduct['name']) ?>">
        <img src="<?= e($image) ?>" class="product-card-image" alt="<?= e($cardProduct['name']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/client/placeholder.svg'">
        <?php if ($hasSale): ?>
            <span class="product-discount">-<?= e($discountPercent) ?>%</span>
        <?php endif; ?>
    </a>
    <form method="POST" action="<?= BASE_URL ?>/wishlist/toggle/<?= e($cardProduct['id']) ?>" class="product-favorite">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? BASE_URL) ?>">
        <button type="submit" aria-label="<?= $favorite ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' ?>">
            <i class="bi <?= $favorite ? 'bi-heart-fill text-danger' : 'bi-heart' ?>"></i>
        </button>
    </form>
    <div class="card-body d-flex flex-column">
        <small class="product-category-label"><?= e($cardProduct['category_name'] ?? '') ?></small>
        <h3 class="product-card-title">
            <a class="product-card-link" href="<?= BASE_URL ?>/product/detail/<?= e($cardProduct['id']) ?>"><?= e($cardProduct['name']) ?></a>
        </h3>
        <div class="mt-auto">
            <?php if ($hasSale): ?>
                <span class="product-price"><?= number_format($salePrice) ?> đ</span>
                <span class="product-old-price ms-1"><?= number_format($regularPrice) ?> đ</span>
            <?php else: ?>
                <span class="product-price"><?= number_format($regularPrice) ?> đ</span>
            <?php endif; ?>
            <?php if (is_array($colors) && !empty($colors)): ?>
                <div class="product-color-dots" aria-label="Màu sắc có sẵn">
                    <?php foreach (array_slice($colors, 0, 5) as $color): ?>
                        <?php if (is_array($color) && !empty($color['color_code'])): ?>
                            <span class="product-color-dot" style="background-color: <?= e($color['color_code']) ?>" title="<?= e($color['color_name'] ?? '') ?>"></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="product-card-action">
        <a href="<?= BASE_URL ?>/product/detail/<?= e($cardProduct['id']) ?>" class="btn btn-dark btn-sm">Chọn màu &amp; Mua</a>
    </div>
</article>
