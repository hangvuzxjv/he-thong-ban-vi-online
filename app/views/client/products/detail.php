<?php
$productImage = !empty($product['thumbnail'])
    ? BASE_URL . '/uploads/products/' . rawurlencode($product['thumbnail'])
    : BASE_URL . '/assets/client/placeholder.svg';
$galleryImages = [['src' => $productImage, 'alt' => $product['name']]];
foreach ($variants as $variantImage) {
    if (!empty($variantImage['image'])) {
        $variantImageUrl = BASE_URL . '/uploads/products/' . rawurlencode($variantImage['image']);
        $knownImages = array_column($galleryImages, 'src');
        if (!in_array($variantImageUrl, $knownImages, true)) {
            $galleryImages[] = ['src' => $variantImageUrl, 'alt' => $product['name'] . ' - ' . $variantImage['color_name']];
        }
    }
}
$regularPrice = (float)($product['price'] ?? 0);
$salePrice = (float)($product['sale_price'] ?? 0);
$hasSale = $salePrice > 0 && $regularPrice > $salePrice;
$isFavorite = in_array((int)$product['id'], $wishlistIds ?? [], true);
require_once APP_ROOT . '/views/client/layouts/header.php';
?>

<div class="container product-detail-page">
    <nav class="store-breadcrumb product-detail-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>">Trang chủ</a>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
        <a href="<?= BASE_URL ?>/product">Sản phẩm</a>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
        <a href="<?= BASE_URL ?>/product?cat=<?= e($product['category_id']) ?>"><?= e($product['category_name']) ?></a>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
        <span aria-current="page"><?= e($product['name']) ?></span>
    </nav>

    <section class="product-detail-main" aria-labelledby="product-detail-title">
        <div class="product-gallery <?= count($galleryImages) > 1 ? 'has-thumbnails' : 'no-thumbnails' ?>">
            <?php if (count($galleryImages) > 1): ?>
                <div class="product-gallery-thumbnails" aria-label="Ảnh sản phẩm">
                    <?php foreach ($galleryImages as $imageIndex => $galleryImage): ?>
                        <button type="button" class="product-gallery-thumbnail <?= $imageIndex === 0 ? 'is-active' : '' ?>" data-gallery-image="<?= e($imageIndex) ?>" aria-label="Xem ảnh <?= e($imageIndex + 1) ?>">
                            <img src="<?= e($galleryImage['src']) ?>" alt="" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="product-gallery-main">
                <img id="product-main-image" src="<?= e($galleryImages[0]['src']) ?>" alt="<?= e($galleryImages[0]['alt']) ?>" onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/client/placeholder.svg'">
            </div>
        </div>

        <div class="product-detail-info">
            <div class="product-detail-heading">
                <div>
                    <a class="product-detail-category" href="<?= BASE_URL ?>/product?cat=<?= e($product['category_id']) ?>"><?= e($product['category_name']) ?></a>
                    <h1 id="product-detail-title"><?= e($product['name']) ?></h1>
                </div>
                <form method="POST" action="<?= BASE_URL ?>/wishlist/toggle/<?= e($product['id']) ?>" class="product-detail-wishlist">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? BASE_URL) ?>">
                    <button type="submit" aria-label="<?= $isFavorite ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' ?>">
                        <i class="bi <?= $isFavorite ? 'bi-heart-fill text-danger' : 'bi-heart' ?>" aria-hidden="true"></i>
                    </button>
                </form>
            </div>

            <div class="product-detail-price">
                <?php if ($hasSale): ?>
                    <strong class="product-detail-sale-price"><?= number_format($salePrice) ?> đ</strong>
                    <del><?= number_format($regularPrice) ?> đ</del>
                <?php else: ?>
                    <strong><?= number_format($regularPrice) ?> đ</strong>
                <?php endif; ?>
            </div>

            <p class="product-detail-specs">
                <?php if (!empty($product['material'])): ?><span><?= e($product['material']) ?></span><?php endif; ?>
                <?php if (!empty($product['dimensions'])): ?><span>Kích thước: <?= e($product['dimensions']) ?></span><?php endif; ?>
            </p>

            <form action="<?= BASE_URL ?>/cart/add" method="POST" class="product-purchase-form">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">

                <fieldset class="product-color-picker">
                    <legend>Màu sắc <span class="product-color-selected" data-selected-color></span></legend>
                    <?php if (empty($variants)): ?>
                        <p class="product-no-variants">Hiện chưa có màu hàng sẵn.</p>
                    <?php else: ?>
                        <div class="product-color-options">
                            <?php $firstAvailableVariant = null; foreach ($variants as $variant) { if ((int)$variant['stock_quantity'] > 0) { $firstAvailableVariant = (int)$variant['id']; break; } } ?>
                            <?php foreach ($variants as $variant): ?>
                                <label class="product-color-choice <?= (int)$variant['stock_quantity'] <= 0 ? 'is-unavailable' : '' ?>" title="<?= e($variant['color_name']) ?><?= (int)$variant['stock_quantity'] <= 0 ? ' — Hết hàng' : '' ?>">
                                    <input type="radio" name="variant_id" value="<?= e($variant['id']) ?>" data-color-name="<?= e($variant['color_name']) ?>" data-stock="<?= e(max(0, (int)$variant['stock_quantity'])) ?>" data-variant-image="<?= !empty($variant['image']) ? e(BASE_URL . '/uploads/products/' . rawurlencode($variant['image'])) : '' ?>" <?= (int)$variant['id'] === $firstAvailableVariant ? 'checked' : '' ?> <?= (int)$variant['stock_quantity'] <= 0 ? 'disabled' : '' ?> required>
                                    <span class="product-color-dot" style="--variant-color: <?= e($variant['color_code'] ?? '#000000') ?>" aria-hidden="true"></span>
                                    <span class="visually-hidden"><?= e($variant['color_name']) ?><?= (int)$variant['stock_quantity'] <= 0 ? ' — Hết hàng' : '' ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </fieldset>

                <div class="product-engraving-field">
                    <label for="product-custom-note">Khắc tên / ghi chú <span>(tùy chọn)</span></label>
                    <input id="product-custom-note" type="text" name="custom_note" class="form-control" maxlength="255" placeholder="Nhập tên hoặc lời nhắn">
                </div>

                <div class="product-quantity-field">
                    <span>Số lượng</span>
                    <div class="product-quantity-control">
                        <button type="button" data-quantity-step="-1" aria-label="Giảm số lượng">−</button>
                        <input type="number" name="quantity" value="1" min="1" max="10" inputmode="numeric" aria-label="Số lượng">
                        <button type="button" data-quantity-step="1" aria-label="Tăng số lượng">+</button>
                    </div>
                </div>

                <div class="product-purchase-actions">
                    <button type="submit" class="btn product-add-to-cart" <?= empty($firstAvailableVariant) ? 'disabled' : '' ?>>Thêm vào giỏ</button>
                    <button type="submit" name="buy_now" value="1" class="btn product-buy-now" <?= empty($firstAvailableVariant) ? 'disabled' : '' ?>>Mua ngay</button>
                </div>
            </form>

            <ul class="product-promise-list" aria-label="Cam kết dịch vụ">
                <li><i class="bi bi-truck" aria-hidden="true"></i><span>Giao hàng toàn quốc</span></li>
                <li><i class="bi bi-arrow-repeat" aria-hidden="true"></i><span>Hỗ trợ đổi trả trong 7 ngày</span></li>
                <li><i class="bi bi-telephone" aria-hidden="true"></i><span>Tư vấn sản phẩm qua hotline</span></li>
            </ul>

            <div class="product-detail-accordions accordion" id="productDetailAccordion">
                <section class="accordion-item">
                    <h2 class="accordion-header" id="product-description-heading">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#product-description-panel" aria-expanded="true" aria-controls="product-description-panel">Mô tả</button>
                    </h2>
                    <div id="product-description-panel" class="accordion-collapse collapse show" aria-labelledby="product-description-heading" data-bs-parent="#productDetailAccordion">
                        <div class="accordion-body">
                            <?php if (!empty($product['description'])): ?>
                                <?= nl2br(e($product['description'])) ?>
                            <?php else: ?>
                                <p class="mb-2">Chất liệu: <?= e($product['material'] ?? 'Đang cập nhật') ?></p>
                                <p class="mb-0">Kích thước: <?= e($product['dimensions'] ?? 'Đang cập nhật') ?></p>
                            <?php endif; ?>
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
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#product-care-panel" aria-expanded="false" aria-controls="product-care-panel">Bảo quản</button>
                    </h2>
                    <div id="product-care-panel" class="accordion-collapse collapse" aria-labelledby="product-care-heading" data-bs-parent="#productDetailAccordion">
                        <div class="accordion-body">Giữ sản phẩm khô thoáng, tránh ngâm nước hoặc tiếp xúc lâu với nguồn nhiệt. Lau nhẹ bằng khăn mềm và bảo quản nơi khô ráo khi không sử dụng.</div>
                    </div>
                </section>
            </div>
        </div>
    </section>

    <section class="product-reviews-section" aria-labelledby="product-reviews-title">
        <div class="product-section-heading">
            <span class="store-eyebrow">Chia sẻ trải nghiệm</span>
            <h2 id="product-reviews-title">Đánh giá sản phẩm <span>(<?= count($reviews) ?>)</span></h2>
        </div>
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

        <div class="product-review-list">
            <?php if (empty($reviews)): ?>
                <p class="text-muted">Chưa có đánh giá nào. Hãy là người đầu tiên chia sẻ cảm nhận.</p>
            <?php endif; ?>
            <?php foreach ($reviews as $review): ?>
                <article class="product-review-item">
                    <div class="product-review-meta">
                        <strong><?= e($review['fullname']) ?></strong>
                        <span class="product-review-stars" aria-label="<?= e($review['rating']) ?> trên 5 sao"><?= e(str_repeat('★', (int)$review['rating'])) ?></span>
                    </div>
                    <p><?= e($review['comment']) ?></p>
                    <time datetime="<?= e(date('c', strtotime($review['created_at']))) ?>"><?= e(date('d/m/Y H:i', strtotime($review['created_at']))) ?></time>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if (!empty($relatedProducts)): ?>
        <section class="product-related-section" aria-labelledby="product-related-title">
            <div class="product-section-heading">
                <span class="store-eyebrow">Khám phá thêm</span>
                <h2 id="product-related-title">Có thể bạn sẽ thích</h2>
            </div>
            <div class="row g-3 product-grid">
                <?php foreach ($relatedProducts as $productCard): ?>
                    <div class="col-6 col-lg-3">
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
            var max = Number(quantityInput.max) || 10;
            quantityInput.value = String(Math.min(max, Math.max(min, Number(quantityInput.value || min) + delta)));
        });
    });

    var selectedColor = document.querySelector('[data-selected-color]');
    var variantInputs = document.querySelectorAll('.product-color-choice input[name="variant_id"]');
    function updateSelectedColor() {
        var selectedVariant = document.querySelector('.product-color-choice input[name="variant_id"]:checked');
        if (selectedColor) selectedColor.textContent = selectedVariant ? '— ' + selectedVariant.dataset.colorName : '';
        if (selectedVariant && selectedVariant.dataset.variantImage) {
            var mainImage = document.getElementById('product-main-image');
            if (mainImage) mainImage.src = selectedVariant.dataset.variantImage;
        }
        if (quantityInput && selectedVariant) {
            quantityInput.max = String(Math.max(1, Math.min(10, Number(selectedVariant.dataset.stock) || 1)));
            quantityInput.value = String(Math.min(Number(quantityInput.value) || 1, Number(quantityInput.max)));
        }
    }
    variantInputs.forEach(function (input) { input.addEventListener('change', updateSelectedColor); });
    updateSelectedColor();

    var mainImage = document.getElementById('product-main-image');
    document.querySelectorAll('[data-gallery-image]').forEach(function (button) {
        button.addEventListener('click', function () {
            var image = button.querySelector('img');
            if (mainImage && image) mainImage.src = image.src;
            document.querySelectorAll('.product-gallery-thumbnail').forEach(function (thumbnail) { thumbnail.classList.remove('is-active'); });
            button.classList.add('is-active');
        });
    });
});
</script>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>

