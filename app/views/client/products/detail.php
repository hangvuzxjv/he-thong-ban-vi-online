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
$isFavorite = in_array((int)$product['id'], $wishlistIds ?? [], true);
require_once APP_ROOT . '/views/client/layouts/header.php';
?>

<style>
.product-detail-page {
    max-width:1140px;
    margin:0 auto;
    width:100%;
    padding-right:16px;
    padding-left:16px;
}
.product-detail-main { display:grid; grid-template-columns:minmax(0,520px) minmax(0,1fr); gap:48px; min-width:0; width:100%; align-items:start; }
.pg-wrap { min-width:0; max-width:520px; width:100%; }
.pg-main { position:relative; width:100%; max-width:80vh; max-height:80vh; aspect-ratio:1/1; overflow:hidden; background:#f5f5f5; border-radius:8px; }
.pg-slide { position:absolute; inset:0; width:100%; height:100%; object-fit:contain; max-width:100%; opacity:0; transition:opacity .4s; }
.pg-slide.active { opacity:1; }
.pg-prev,.pg-next { position:absolute; top:50%; z-index:2; width:42px; height:42px; margin-top:-21px; border:0; background:rgba(255,255,255,.92); color:#23282b; font-size:2rem; line-height:38px; }
.pg-prev { left:10px; }
.pg-next { right:10px; }
.pg-dots { position:absolute; right:0; bottom:12px; left:0; z-index:3; display:flex; justify-content:center; gap:8px; }
.pg-dots button { width:9px; height:9px; padding:0; border:0; border-radius:50%; background:#bbb; }
.pg-dots button.active { background:#23282b; }
.product-detail-page,.product-detail-info { min-width:0; max-width:100%; }
@media (max-width:767.98px) { .product-detail-main { grid-template-columns:minmax(0,1fr); gap:24px; } .pg-wrap { max-width:100%; } }
</style>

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
        <div class="pg-wrap">
            <div class="pg-main" data-pg-main>
                <?php foreach ($galleryImages as $imageIndex => $galleryImage): ?>
                    <img class="pg-slide<?= $imageIndex === 0 ? ' active' : '' ?>" data-pg-slide="<?= e($imageIndex) ?>" src="<?= e($galleryImage['src']) ?>" alt="<?= e($galleryImage['alt']) ?>">
                <?php endforeach; ?>
                <?php if (count($galleryImages) > 1): ?>
                    <button type="button" class="pg-prev" data-pg-prev aria-label="Ảnh trước">&#8249;</button>
                    <button type="button" class="pg-next" data-pg-next aria-label="Ảnh sau">&#8250;</button>
                    <div class="pg-dots">
                        <?php foreach ($galleryImages as $imageIndex => $galleryImage): ?>
                            <button type="button" class="<?= $imageIndex === 0 ? 'active' : '' ?>" data-pg-dot="<?= e($imageIndex) ?>" aria-label="Ảnh <?= e($imageIndex + 1) ?>"></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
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
        if (quantityInput && selectedVariant) {
            quantityInput.max = String(Math.max(1, Math.min(10, Number(selectedVariant.dataset.stock) || 1)));
            quantityInput.value = String(Math.min(Number(quantityInput.value) || 1, Number(quantityInput.max)));
        }
    }
    variantInputs.forEach(function (input) { input.addEventListener('change', updateSelectedColor); });
    updateSelectedColor();

    var pgMain = document.querySelector('[data-pg-main]');
    var pgSlides = document.querySelectorAll('[data-pg-slide]');
    var pgDots = document.querySelectorAll('[data-pg-dot]');
    var pgIndex = 0;
    var pgTimer = null;
    var pgTouchX = null;
    var pgCount = pgSlides.length;

    for (var i = 0; i < pgCount; i++) {
        var preload = new Image();
        preload.src = pgSlides[i].src;
    }
    function pgShow(index) {
        if (pgCount < 1) return;
        pgIndex = (index + pgCount) % pgCount;
        pgSlides.forEach(function (slide, i) { slide.classList.toggle('active', i === pgIndex); });
        pgDots.forEach(function (dot, i) { dot.classList.toggle('active', i === pgIndex); });
        var next = new Image();
        next.src = pgSlides[(pgIndex + 1) % pgCount].src;
    }
    function pgStart() {
        pgStop();
        if (pgCount > 1) pgTimer = window.setInterval(function () { pgShow(pgIndex + 1); }, 4000);
    }
    function pgStop() {
        if (pgTimer) window.clearInterval(pgTimer);
        pgTimer = null;
    }
    if (pgCount > 1) {
        document.querySelector('[data-pg-prev]')?.addEventListener('click', function () { pgShow(pgIndex - 1); });
        document.querySelector('[data-pg-next]')?.addEventListener('click', function () { pgShow(pgIndex + 1); });
        pgDots.forEach(function (dot) {
            dot.addEventListener('click', function () { pgShow(Number(dot.getAttribute('data-pg-dot'))); });
        });
        pgMain.addEventListener('mouseenter', pgStop);
        pgMain.addEventListener('mouseleave', pgStart);
        pgMain.addEventListener('touchstart', function (event) { pgTouchX = event.changedTouches[0].clientX; }, { passive: true });
        pgMain.addEventListener('touchend', function (event) {
            if (pgTouchX === null) return;
            var distance = event.changedTouches[0].clientX - pgTouchX;
            if (Math.abs(distance) > 50) pgShow(pgIndex + (distance < 0 ? 1 : -1));
            pgTouchX = null;
        }, { passive: true });
        pgMain.addEventListener('click', function (event) {
            if (!event.target.closest('[data-pg-prev], [data-pg-next], [data-pg-dot]')) pgShow(pgIndex + 1);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') pgShow(pgIndex - 1);
            if (event.key === 'ArrowRight') pgShow(pgIndex + 1);
        });
        pgStart();
    }
});
</script>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>

