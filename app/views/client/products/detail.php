<?php
$galleryImages = [];
foreach ($productImages ?? [] as $productImage) {
    if (!empty($productImage['image'])) {
        $galleryImages[] = [
            'src' => BASE_URL . '/uploads/products/' . rawurlencode($productImage['image']),
            'alt' => $product['name']
        ];
    }
}
if (empty($galleryImages)) {
    $productImage = !empty($product['thumbnail'])
        ? BASE_URL . '/uploads/products/' . rawurlencode($product['thumbnail'])
        : BASE_URL . '/assets/client/placeholder.svg';
    $galleryImages[] = ['src' => $productImage, 'alt' => $product['name']];
}
$regularPrice = (float)($product['price'] ?? 0);
$salePrice = (float)($product['sale_price'] ?? 0);
$hasSale = $salePrice > 0 && $regularPrice > $salePrice;
$flashSale = is_array($flashSale ?? null) ? $flashSale : null;
$normalPrice = $hasSale ? $salePrice : $regularPrice;
$flashSaleRemaining = (int)($flashSale['flash_sale_remaining'] ?? 0);
$hasAvailableFlashSale = $flashSale !== null
    && $flashSaleRemaining > 0
    && (int)$flashSale['flash_sale_price'] < $normalPrice;
$isFavorite = in_array((int)$product['id'], $wishlistIds ?? [], true);
$productCode = 'SP-' . str_pad((string)$product['id'], 5, '0', STR_PAD_LEFT);
$reviewCount = count($reviews ?? []);
$averageRating = $reviewCount > 0
    ? array_sum(array_map(static function ($review) {
        return (int)($review['rating'] ?? 0);
    }, $reviews)) / $reviewCount
    : 0;
$cartFeedback = is_array($cartFeedback ?? null) ? $cartFeedback : [];
$cartFormState = is_array($cartFeedback['form'] ?? null) ? $cartFeedback['form'] : [];
$cartQuantitiesByVariant = is_array($cartQuantitiesByVariant ?? null) ? $cartQuantitiesByVariant : [];
$firstAvailableVariant = null;
foreach ($variants ?? [] as $variant) {
    $variantId = (int)$variant['id'];
    $remainingStock = max(
        0,
        (int)$variant['stock_quantity'] - (int)($cartQuantitiesByVariant[$variantId] ?? 0)
    );
    if ($remainingStock > 0) {
        $firstAvailableVariant = $variantId;
        break;
    }
}
$submittedVariantId = filter_var($cartFormState['variant_id'] ?? null, FILTER_VALIDATE_INT);
$selectedVariantId = $firstAvailableVariant;
if ($submittedVariantId !== false && $submittedVariantId !== null) {
    foreach ($variants ?? [] as $variant) {
        if ((int)$variant['id'] === (int)$submittedVariantId) {
            $selectedVariantId = (int)$variant['id'];
            break;
        }
    }
}
$selectedVariantRemainingStock = 1;
foreach ($variants ?? [] as $variant) {
    if ((int)$variant['id'] === $selectedVariantId) {
        $selectedVariantRemainingStock = max(
            0,
            (int)$variant['stock_quantity'] - (int)($cartQuantitiesByVariant[(int)$variant['id']] ?? 0)
        );
        break;
    }
}
$quantityValue = is_scalar($cartFormState['quantity'] ?? null)
    ? (string)$cartFormState['quantity']
    : '1';
$customNoteValue = is_string($cartFormState['custom_note'] ?? null)
    ? $cartFormState['custom_note']
    : '';
require_once APP_ROOT . '/views/client/layouts/header.php';
?>

<div class="container product-detail-page">
    <nav class="store-breadcrumb product-detail-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>">Trang chủ</a>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
        <a href="<?= BASE_URL ?>/product">Sản phẩm</a>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
        <span aria-current="page"><?= e($product['name']) ?></span>
    </nav>

    <section class="product-detail-main" aria-labelledby="product-detail-title">
        <div class="pg-wrap">
            <div class="pg-gallery" data-pg-gallery tabindex="0" aria-label="Thư viện ảnh sản phẩm">
                <div class="pg-main" data-pg-main>
                    <img class="pg-main-image"
                         data-pg-main-image
                         src="<?= e($galleryImages[0]['src']) ?>"
                         alt="<?= e($galleryImages[0]['alt']) ?>"
                         loading="eager"
                         width="1000"
                         height="1000">
                    <?php if (count($galleryImages) > 1): ?>
                        <button type="button" class="pg-gallery-arrow pg-gallery-prev" data-pg-prev aria-label="Ảnh trước">
                            <i class="bi bi-chevron-left" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="pg-gallery-arrow pg-gallery-next" data-pg-next aria-label="Ảnh tiếp theo">
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </button>
                    <?php endif; ?>
                </div>
                <?php if (count($galleryImages) > 1): ?>
                    <div class="pg-thumbnails" data-pg-thumbnails role="group" aria-label="Chọn ảnh sản phẩm">
                        <?php foreach ($galleryImages as $imageIndex => $galleryImage): ?>
                            <button type="button"
                                    class="pg-thumbnail<?= $imageIndex === 0 ? ' active' : '' ?>"
                                    data-pg-thumbnail="<?= e($imageIndex) ?>"
                                    data-pg-src="<?= e($galleryImage['src']) ?>"
                                    data-pg-alt="<?= e($galleryImage['alt']) ?>"
                                    aria-label="Xem ảnh <?= e($imageIndex + 1) ?>"
                                    <?= $imageIndex === 0 ? 'aria-current="true"' : '' ?>>
                                <img src="<?= e($galleryImage['src']) ?>" alt="" loading="lazy" width="1000" height="1000">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="product-detail-info">
            <div class="product-detail-heading">
                <h1 id="product-detail-title"><?= e($product['name']) ?></h1>
                <div class="product-detail-meta">
                    <span class="product-detail-code">Mã SP: <?= e($productCode) ?></span>
                    <form method="POST" action="<?= BASE_URL ?>/wishlist/toggle/<?= e($product['id']) ?>" class="product-detail-wishlist">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? BASE_URL) ?>">
                        <button type="submit" aria-label="<?= $isFavorite ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' ?>">
                            <i class="bi <?= $isFavorite ? 'bi-heart-fill text-danger' : 'bi-heart' ?>" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
            </div>

            <div class="product-detail-price">
                <?php if ($flashSale !== null): ?>
                    <div class="product-detail-flash-status">
                        <span class="product-card-flash-badge"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> FLASH SALE</span>
                        <?php if ($hasAvailableFlashSale): ?>
                            <span data-flash-countdown="<?= e($flashSale['remaining_seconds']) ?>" data-countdown-prefix="Kết thúc sau "></span>
                        <?php else: ?>
                            <strong class="product-card-flash-sold">Đã hết suất flash sale</strong>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if ($hasAvailableFlashSale): ?>
                    <strong class="product-detail-sale-price"><?= number_format((int)$flashSale['flash_sale_price']) ?> đ</strong>
                    <del><?= number_format($normalPrice) ?> đ</del>
                <?php elseif ($hasSale): ?>
                    <strong class="product-detail-sale-price"><?= number_format($salePrice) ?> đ</strong>
                    <del><?= number_format($regularPrice) ?> đ</del>
                <?php else: ?>
                    <strong><?= number_format($regularPrice) ?> đ</strong>
                <?php endif; ?>
            </div>
            <?php if ($hasAvailableFlashSale && (int)($flashSale['quota'] ?? 0) > 0): ?>
                <?php
                $flashQuota = (int)$flashSale['quota'];
                $flashSold = (int)$flashSale['sold'];
                $flashProgress = min(100, (int)floor($flashSold * 100 / $flashQuota));
                ?>
                <div class="product-detail-flash-meta">
                    <span>Đã bán <?= number_format($flashSold) ?>/<?= number_format($flashQuota) ?></span>
                    <div class="product-card-flash-progress" aria-hidden="true"><span style="width: <?= e($flashProgress) ?>%"></span></div>
                </div>
            <?php endif; ?>
            <div class="product-detail-divider"></div>

            <form id="product-purchase-form" action="<?= BASE_URL ?>/cart/add" method="POST" class="product-purchase-form">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">

                <fieldset class="product-color-picker">
                    <legend>Màu sắc: <span class="product-color-selected" data-selected-color></span></legend>
                    <?php if (empty($variants)): ?>
                        <p class="product-no-variants">Hiện chưa có màu hàng sẵn.</p>
                    <?php else: ?>
                        <div class="product-color-options">
                            <?php foreach ($variants as $variant): ?>
                                <?php
                                $variantId = (int)$variant['id'];
                                $variantStock = max(0, (int)$variant['stock_quantity']);
                                $variantRemainingStock = max(
                                    0,
                                    $variantStock - (int)($cartQuantitiesByVariant[$variantId] ?? 0)
                                );
                                $variantUnavailableLabel = $variantStock === 0
                                    ? ' — Hết hàng'
                                    : ($variantRemainingStock === 0 ? ' — Đã đạt tồn kho' : '');
                                ?>
                                <label class="product-color-choice <?= $variantRemainingStock === 0 ? 'is-unavailable' : '' ?>" title="<?= e($variant['color_name'] . $variantUnavailableLabel) ?>">
                                    <input type="radio" name="variant_id" value="<?= e($variant['id']) ?>" data-color-name="<?= e($variant['color_name']) ?>" data-stock="<?= e($variantRemainingStock) ?>" data-variant-image="<?= !empty($variant['image']) ? e(BASE_URL . '/uploads/products/' . rawurlencode($variant['image'])) : '' ?>" <?= $variantId === $selectedVariantId ? 'checked' : '' ?> <?= $variantRemainingStock === 0 ? 'disabled' : '' ?>>
                                    <span class="product-color-dot" style="--variant-color: <?= e($variant['color_code'] ?? '#000000') ?>" aria-hidden="true"></span>
                                    <span class="visually-hidden"><?= e($variant['color_name'] . $variantUnavailableLabel) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </fieldset>

                <div class="product-engraving-field">
                    <label for="product-custom-note">Khắc tên / ghi chú <span>(tùy chọn)</span></label>
                    <input id="product-custom-note" type="text" name="custom_note" class="form-control" maxlength="255" placeholder="Nhập tên hoặc lời nhắn" value="<?= e($customNoteValue) ?>">
                </div>

                <div class="product-quantity-field">
                    <span>Số lượng</span>
                    <div class="product-quantity-control">
                        <button type="button" data-quantity-step="-1" aria-label="Giảm số lượng">−</button>
                        <input type="number" name="quantity" value="<?= e($quantityValue) ?>" min="1" max="<?= e(max(1, $selectedVariantRemainingStock)) ?>" inputmode="numeric" aria-label="Số lượng">
                        <button type="button" data-quantity-step="1" aria-label="Tăng số lượng">+</button>
                    </div>
                </div>

                <div class="product-cart-feedback alert <?= !empty($cartFeedback['ok']) ? 'alert-success' : 'alert-danger' ?>"
                     data-cart-feedback role="<?= !empty($cartFeedback['ok']) ? 'status' : 'alert' ?>"
                     <?= empty($cartFeedback['message']) ? 'hidden' : '' ?>><?= e($cartFeedback['message'] ?? '') ?></div>

                <div class="product-purchase-actions">
                    <button type="submit" class="btn product-add-to-cart" <?= empty($firstAvailableVariant) ? 'disabled' : '' ?>>Thêm vào giỏ</button>
                    <button type="submit" name="buy_now" value="1" class="btn product-buy-now" <?= empty($firstAvailableVariant) ? 'disabled' : '' ?>>Mua ngay</button>
                </div>
            </form>

            <?php if (!empty($tawkChat['enabled'])): ?>
                <button type="button" class="btn btn-sm btn-outline-secondary product-chat-button"
                        data-tawk-product-chat data-product-name="<?= e($product['name']) ?>" hidden>
                    Hỏi về sản phẩm này
                </button>
            <?php elseif (!empty($tawkChat['configured']) && !isset($_SESSION['user'])): ?>
                <a class="btn btn-sm btn-outline-secondary product-chat-button"
                   href="<?= e($tawkChat['login_url']) ?>">Hỏi về sản phẩm này</a>
            <?php endif; ?>

            <ul class="product-promise-list" aria-label="Cam kết dịch vụ">
                <li><i class="bi bi-truck" aria-hidden="true"></i><span><strong>MIỄN PHÍ GIAO HÀNG</strong><small>Áp dụng cho đơn hàng toàn quốc</small></span></li>
                <li><i class="bi bi-arrow-repeat" aria-hidden="true"></i><span><strong>ĐỔI TRẢ TRONG 7 NGÀY</strong><small>Hỗ trợ theo chính sách cửa hàng</small></span></li>
                <li><i class="bi bi-telephone" aria-hidden="true"></i><span><strong>HOTLINE TƯ VẤN</strong><small><a href="tel:0901234567">0901 234 567</a></small></span></li>
            </ul>

            <div class="product-detail-accordions accordion" id="productDetailAccordion">
                <section class="accordion-item">
                    <h2 class="accordion-header" id="product-description-heading">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#product-description-panel" aria-expanded="true" aria-controls="product-description-panel">Mô tả sản phẩm</button>
                    </h2>
                    <div id="product-description-panel" class="accordion-collapse collapse show" aria-labelledby="product-description-heading" data-bs-parent="#productDetailAccordion">
                        <div class="accordion-body">
                            <?php if (!empty($product['description'])): ?>
                                <?= nl2br(e($product['description'])) ?>
                            <?php endif; ?>
                            <dl class="product-detail-specs">
                                <div><dt>Chất liệu</dt><dd><?= e($product['material'] ?? 'Đang cập nhật') ?></dd></div>
                                <div><dt>Kích thước</dt><dd><?= e($product['dimensions'] ?? 'Đang cập nhật') ?></dd></div>
                            </dl>
                        </div>
                    </div>
                </section>
                <section class="accordion-item">
                    <h2 class="accordion-header" id="product-shipping-heading">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#product-shipping-panel" aria-expanded="false" aria-controls="product-shipping-panel">Chính sách giao hàng &amp; đổi trả</button>
                    </h2>
                    <div id="product-shipping-panel" class="accordion-collapse collapse" aria-labelledby="product-shipping-heading" data-bs-parent="#productDetailAccordion">
                        <div class="accordion-body">Đơn hàng được đóng gói cẩn thận và giao đến địa chỉ bạn cung cấp. Liên hệ cửa hàng trong vòng 7 ngày kể từ khi nhận hàng để được hướng dẫn đổi trả theo tình trạng sản phẩm.</div>
                    </div>
                </section>
                <section class="accordion-item">
                    <h2 class="accordion-header" id="product-care-heading">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#product-care-panel" aria-expanded="false" aria-controls="product-care-panel">Hướng dẫn bảo quản</button>
                    </h2>
                    <div id="product-care-panel" class="accordion-collapse collapse" aria-labelledby="product-care-heading" data-bs-parent="#productDetailAccordion">
                        <div class="accordion-body">Giữ sản phẩm khô thoáng, tránh ngâm nước hoặc tiếp xúc lâu với nguồn nhiệt. Lau nhẹ bằng khăn mềm và bảo quản nơi khô ráo khi không sử dụng.</div>
                    </div>
                </section>
            </div>
        </div>
    </section>

    <div class="product-mobile-purchase-bar" role="group" aria-label="Thao tác mua sản phẩm">
        <button type="submit" form="product-purchase-form" class="btn product-add-to-cart" <?= empty($firstAvailableVariant) ? 'disabled' : '' ?>>Thêm vào giỏ</button>
        <button type="submit" form="product-purchase-form" name="buy_now" value="1" class="btn product-buy-now" <?= empty($firstAvailableVariant) ? 'disabled' : '' ?>>Mua ngay</button>
    </div>

    <section class="product-reviews-section" aria-labelledby="product-reviews-title">
        <div class="product-section-heading">
            <h2 id="product-reviews-title">Đánh giá</h2>
            <div class="product-rating-summary" aria-label="Điểm đánh giá trung bình">
                <?php if ($reviewCount > 0): ?>
                    <strong><?= number_format($averageRating, 1) ?></strong>
                    <span class="product-review-stars" aria-hidden="true"><?= e(str_repeat('★', (int)round($averageRating))) ?></span>
                    <span><?= e($reviewCount) ?> đánh giá</span>
                <?php else: ?>
                    <span>Chưa có đánh giá</span>
                <?php endif; ?>
            </div>
        </div>
        <button type="button" class="product-review-toggle" data-review-toggle
                aria-expanded="false" aria-controls="product-review-form-panel">Viết đánh giá</button>
        <div id="product-review-form-panel" class="product-review-form-panel" hidden>
            <?php if (isset($_SESSION['user'])): ?>
                <form method="POST" class="product-review-form">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <label for="product-review-rating">Đánh giá của bạn</label>
                    <div class="product-review-form-fields">
                        <select id="product-review-rating" name="rating" class="form-select">
                            <option value="5">5 sao - Tuyệt vời</option>
                            <option value="4">4 sao - Rất tốt</option>
                            <option value="3">3 sao - Bình thường</option>
                            <option value="2">2 sao - Tạm được</option>
                            <option value="1">1 sao - Kém</option>
                        </select>
                        <input type="text" name="comment" class="form-control" placeholder="Chia sẻ cảm nhận của bạn..." required>
                        <button type="submit" class="btn btn-primary">Gửi đánh giá</button>
                    </div>
                </form>
            <?php else: ?>
                <p class="product-review-login">Vui lòng <a href="<?= BASE_URL ?>/auth/login">đăng nhập</a> để gửi đánh giá sản phẩm.</p>
            <?php endif; ?>
        </div>

        <div class="product-review-list">
            <?php if ($reviewCount === 0): ?>
                <p class="text-muted">Chưa có đánh giá nào. Hãy là người đầu tiên chia sẻ cảm nhận.</p>
            <?php endif; ?>
            <?php foreach ($reviews as $reviewIndex => $review): ?>
                <article class="product-review-item" data-review-item <?= $reviewIndex >= 3 ? 'hidden' : '' ?>>
                    <div class="product-review-meta">
                        <strong><?= e($review['fullname']) ?></strong>
                        <span class="product-review-stars" aria-label="<?= e($review['rating']) ?> trên 5 sao"><?= e(str_repeat('★', (int)$review['rating'])) ?></span>
                    </div>
                    <p><?= e($review['comment']) ?></p>
                    <time datetime="<?= e(date('c', strtotime($review['created_at']))) ?>"><?= e(date('d/m/Y H:i', strtotime($review['created_at']))) ?></time>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($reviewCount > 3): ?>
            <button type="button" class="product-review-more" data-review-more>Xem thêm</button>
        <?php endif; ?>
    </section>

    <?php if (!empty($relatedProducts)): ?>
        <section class="product-related-section" aria-labelledby="product-related-title">
            <div class="product-section-heading">
                <h2 id="product-related-title">Có thể bạn sẽ thích</h2>
            </div>
            <div class="row g-3 product-grid">
                <?php foreach ($relatedProducts as $productCard): ?>
                    <div class="col-6 col-md-3 col-lg-3">
                        <?php require APP_ROOT . '/views/client/partials/product-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var quantityInput = document.querySelector('.product-quantity-control input[name="quantity"]');
    document.querySelectorAll('[data-quantity-step]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!quantityInput) return;
            var delta = Number(button.getAttribute('data-quantity-step'));
            var min = Number(quantityInput.min) || 1;
            var max = Number(quantityInput.max) || 1;
            quantityInput.value = String(Math.min(max, Math.max(min, Number(quantityInput.value || min) + delta)));
        });
    });

    var selectedColor = document.querySelector('[data-selected-color]');
    var variantInputs = document.querySelectorAll('.product-color-choice input[name="variant_id"]');
    function updateSelectedColor(clampQuantity) {
        var selectedVariant = document.querySelector('.product-color-choice input[name="variant_id"]:checked');
        if (selectedColor) selectedColor.textContent = selectedVariant ? '— ' + selectedVariant.dataset.colorName : '';
        if (quantityInput && selectedVariant) {
            quantityInput.max = String(Math.max(1, Number(selectedVariant.dataset.stock) || 1));
            if (clampQuantity && Number(quantityInput.value) > Number(quantityInput.max)) {
                quantityInput.value = quantityInput.max;
            }
        }
    }
    variantInputs.forEach(function (input) { input.addEventListener('change', updateSelectedColor); });
    updateSelectedColor();

    var gallery = document.querySelector('[data-pg-gallery]');
    var galleryImage = document.querySelector('[data-pg-main-image]');
    var galleryThumbnails = Array.from(document.querySelectorAll('[data-pg-thumbnail]'));
    var activeGalleryIndex = 0;
    function showGalleryImage(index) {
        if (!galleryImage || galleryThumbnails.length === 0) return;
        activeGalleryIndex = (index + galleryThumbnails.length) % galleryThumbnails.length;
        var activeThumbnail = galleryThumbnails[activeGalleryIndex];
        galleryImage.src = activeThumbnail.dataset.pgSrc;
        galleryImage.alt = activeThumbnail.dataset.pgAlt;
        galleryThumbnails.forEach(function (thumbnail, thumbnailIndex) {
            thumbnail.classList.toggle('active', thumbnailIndex === activeGalleryIndex);
            if (thumbnailIndex === activeGalleryIndex) {
                thumbnail.setAttribute('aria-current', 'true');
            } else {
                thumbnail.removeAttribute('aria-current');
            }
        });
        var thumbnailTrack = document.querySelector('[data-pg-thumbnails]');
        if (thumbnailTrack && thumbnailTrack.scrollWidth > thumbnailTrack.clientWidth) {
            var thumbnailRect = activeThumbnail.getBoundingClientRect();
            var trackRect = thumbnailTrack.getBoundingClientRect();
            var scrollLeft = thumbnailTrack.scrollLeft
                + thumbnailRect.left
                - trackRect.left
                - (thumbnailTrack.clientWidth - activeThumbnail.clientWidth) / 2;
            thumbnailTrack.scrollTo({
                left: scrollLeft,
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
            });
        }
    }
    galleryThumbnails.forEach(function (thumbnail) {
        thumbnail.addEventListener('click', function () {
            showGalleryImage(Number(thumbnail.getAttribute('data-pg-thumbnail')));
        });
    });
    var previousGalleryButton = document.querySelector('[data-pg-prev]');
    var nextGalleryButton = document.querySelector('[data-pg-next]');
    if (previousGalleryButton) {
        previousGalleryButton.addEventListener('click', function () {
            showGalleryImage(activeGalleryIndex - 1);
        });
    }
    if (nextGalleryButton) {
        nextGalleryButton.addEventListener('click', function () {
            showGalleryImage(activeGalleryIndex + 1);
        });
    }
    if (gallery) {
        gallery.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                showGalleryImage(activeGalleryIndex - 1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                showGalleryImage(activeGalleryIndex + 1);
            }
        });

        var touchStart = null;
        var galleryMain = gallery.querySelector('[data-pg-main]');
        if (galleryMain) {
            galleryMain.addEventListener('touchstart', function (event) {
                var touch = event.changedTouches[0];
                touchStart = { x: touch.clientX, y: touch.clientY };
            }, { passive: true });
            galleryMain.addEventListener('touchend', function (event) {
                if (!touchStart) return;
                var touch = event.changedTouches[0];
                var horizontalDistance = touch.clientX - touchStart.x;
                var verticalDistance = touch.clientY - touchStart.y;
                if (Math.abs(horizontalDistance) > 40 && Math.abs(horizontalDistance) > Math.abs(verticalDistance)) {
                    showGalleryImage(activeGalleryIndex + (horizontalDistance < 0 ? 1 : -1));
                }
                touchStart = null;
            }, { passive: true });
        }
    }

    var reviewToggle = document.querySelector('[data-review-toggle]');
    var reviewPanel = document.getElementById('product-review-form-panel');
    if (reviewToggle && reviewPanel) {
        reviewToggle.addEventListener('click', function () {
            var expanded = reviewPanel.hidden;
            reviewPanel.hidden = !expanded;
            reviewToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            reviewToggle.textContent = expanded ? 'Ẩn biểu mẫu' : 'Viết đánh giá';
        });
    }

    var reviewMore = document.querySelector('[data-review-more]');
    if (reviewMore) {
        reviewMore.addEventListener('click', function () {
            document.querySelectorAll('[data-review-item][hidden]').forEach(function (review) {
                review.hidden = false;
            });
            reviewMore.hidden = true;
        });
    }
});
</script>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>

