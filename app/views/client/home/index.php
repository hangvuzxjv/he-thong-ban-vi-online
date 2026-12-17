<?php
$heroProduct = $products[0] ?? null;
$heroImage = !empty($heroProduct['thumbnail'])
    ? BASE_URL . '/uploads/products/' . rawurlencode($heroProduct['thumbnail'])
    : BASE_URL . '/assets/client/placeholder.svg';
$banners = is_array($banners ?? null) ? $banners : [];
$productsByCategory = [];
foreach ($products as $product) {
    $productsByCategory[(int)$product['category_id']][] = $product;
}
require_once APP_ROOT . '/views/client/layouts/header.php';
?>

<?php if (!empty($banners)): ?>
    <section class="store-banner-section" aria-label="Banner cửa hàng">
        <div
            id="storeBannerCarousel"
            class="carousel slide store-banner-carousel"
            <?php if (count($banners) > 1): ?>
                data-bs-ride="carousel"
                data-bs-interval="6000"
                data-bs-pause="hover"
            <?php endif; ?>>
            <?php if (count($banners) > 1): ?>
                <div class="carousel-indicators">
                    <?php foreach ($banners as $index => $banner): ?>
                        <button
                            type="button"
                            data-bs-target="#storeBannerCarousel"
                            data-bs-slide-to="<?= e($index) ?>"
                            class="<?= $index === 0 ? 'active' : '' ?>"
                            aria-label="Chuyển đến banner <?= e($index + 1) ?>"
                            <?= $index === 0 ? 'aria-current="true"' : '' ?>></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="carousel-inner">
                <?php foreach ($banners as $index => $banner): ?>
                    <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                        <div class="store-banner-slide">
                            <img
                                src="<?= e(BASE_URL . '/uploads/banners/' . rawurlencode($banner['image_filename'])) ?>"
                                alt="<?= e($banner['title']) ?>"
                                class="store-banner-image"
                                <?= $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (count($banners) > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#storeBannerCarousel" data-bs-slide="prev" aria-label="Banner trước">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#storeBannerCarousel" data-bs-slide="next" aria-label="Banner tiếp theo">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                </button>
            <?php endif; ?>
        </div>
    </section>
<?php else: ?>
<section class="store-hero">
    <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-6 store-hero-copy">
                <span class="store-eyebrow">Da thật · Dấu ấn riêng</span>
                <h1 class="store-hero-title">Một chiếc ví, câu chuyện của riêng bạn.</h1>
                <p class="store-hero-description">Ví da bò chọn lọc, hoàn thiện tỉ mỉ và khắc tên miễn phí — món quà tinh tế cho bạn và người thương.</p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="<?= BASE_URL ?>/product" class="btn btn-primary btn-lg">Khám phá bộ sưu tập</a>
                    <a href="#personalization" class="btn btn-outline-secondary btn-lg">Khắc tên miễn phí</a>
                </div>
            </div>
            <div class="col-lg-6 store-hero-visual">
                <div class="store-hero-frame">
                    <img src="<?= e($heroImage) ?>" alt="<?= e($heroProduct['name'] ?? 'Ví da TV Store') ?>" class="store-hero-image" loading="lazy" onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/client/placeholder.svg'">
                </div>
                <span class="store-hero-caption"><i class="bi bi-stars me-1" aria-hidden="true"></i>Chế tác để đồng hành mỗi ngày</span>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<div class="container">
    <section class="store-promises reveal-on-scroll" aria-label="Cam kết của TV Store">
        <div class="row row-cols-2 row-cols-lg-4 g-0">
            <div class="col"><div class="store-promise"><i class="bi bi-patch-check" aria-hidden="true"></i><span>Da bò thật</span></div></div>
            <div class="col"><div class="store-promise"><i class="bi bi-shield-check" aria-hidden="true"></i><span>Bảo hành 12 tháng</span></div></div>
            <div class="col"><div class="store-promise"><i class="bi bi-arrow-repeat" aria-hidden="true"></i><span>Đổi trả 7 ngày</span></div></div>
            <div class="col"><div class="store-promise"><i class="bi bi-pen" aria-hidden="true"></i><span>Khắc tên laser miễn phí</span></div></div>
        </div>
    </section>

    <section class="store-section reveal-on-scroll">
        <div class="store-section-heading">
            <span class="store-eyebrow">Chọn phong cách của bạn</span>
            <h2 class="store-section-title">Danh mục nổi bật</h2>
        </div>
        <div class="row g-3">
            <?php foreach ($categories as $cat): ?>
                <?php
                $categoryProducts = $productsByCategory[(int)$cat['id']] ?? [];
                $categoryImage = !empty($categoryProducts[0]['thumbnail'])
                    ? BASE_URL . '/uploads/products/' . rawurlencode($categoryProducts[0]['thumbnail'])
                    : BASE_URL . '/assets/client/placeholder.svg';
                $categoryCount = (int)($cat['product_count'] ?? 0);
                ?>
                <div class="col-6 col-lg-3">
                    <a href="<?= BASE_URL ?>/product?cat=<?= e($cat['id']) ?>" class="store-category-card">
                        <div class="store-category-media">
                            <img src="<?= e($categoryImage) ?>" alt="<?= e($cat['name']) ?>" class="store-category-image" loading="lazy" onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/client/placeholder.svg'">
                        </div>
                        <div class="store-category-copy">
                            <h3><?= e($cat['name']) ?></h3>
                            <p><?= e($categoryCount) ?> sản phẩm</p>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="store-section reveal-on-scroll">
        <div class="store-section-heading store-section-heading-row">
            <div>
                <span class="store-eyebrow">Vừa lên kệ</span>
                <h2 class="store-section-title">Mẫu mới nhất</h2>
            </div>
            <a href="<?= BASE_URL ?>/product" class="btn btn-outline-secondary">Xem tất cả <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
        </div>
        <?php if (empty($products)): ?>
            <div class="empty-state text-center">
                <div class="empty-state-icon mb-3"><i class="bi bi-wallet2" aria-hidden="true"></i></div>
                <h3 class="h5 fw-bold">Sản phẩm đang được cập nhật</h3>
                <p class="text-muted mb-0">Vui lòng quay lại sau để khám phá các mẫu ví mới.</p>
            </div>
        <?php else: ?>
            <div class="row g-3 product-grid">
                <?php foreach ($products as $productCard): ?>
                    <div class="col-lg-3 col-md-4 col-6">
                        <?php require APP_ROOT . '/views/client/partials/product-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="store-personalization reveal-on-scroll" id="personalization">
    <div class="container">
        <div class="store-section-heading text-center">
            <span class="store-eyebrow">Đậm dấu ấn cá nhân</span>
            <h2 class="store-section-title">Khắc tên cá nhân hóa</h2>
            <p class="text-muted mb-0 mt-2">Ba bước đơn giản để tạo nên món quà mang dấu ấn riêng.</p>
        </div>
        <div class="row g-3">
            <div class="col-md-4"><article class="store-step"><span>01</span><h3>Chọn ví</h3><p>Tìm kiểu dáng và màu da bạn yêu thích.</p></article></div>
            <div class="col-md-4"><article class="store-step"><span>02</span><h3>Nhập tên</h3><p>Thêm tên hoặc lời nhắn khi đặt hàng.</p></article></div>
            <div class="col-md-4"><article class="store-step"><span>03</span><h3>Nhận hàng</h3><p>Chúng tôi khắc laser và gửi ví đến bạn.</p></article></div>
        </div>
        <div class="text-center mt-4"><a href="<?= BASE_URL ?>/product" class="btn btn-primary">Chọn chiếc ví của bạn</a></div>
    </div>
</section>

<div class="container">
    <section class="store-newsletter reveal-on-scroll">
        <div class="row align-items-center g-4">
            <div class="col-lg-5">
                <span class="store-eyebrow">Ở lại cùng TV Store</span>
                <h2 class="store-section-title">Nhận tin mới &amp; ưu đãi</h2>
                <p class="mb-0 mt-2">Cập nhật bộ sưu tập mới và những câu chuyện về đồ da.</p>
            </div>
            <div class="col-lg-7">
                <form class="store-newsletter-form" data-store-newsletter>
                    <label class="visually-hidden" for="store-newsletter-email">Địa chỉ email</label>
                    <div class="input-group">
                        <input id="store-newsletter-email" type="email" class="form-control" placeholder="Email của bạn" required>
                        <button type="submit" class="btn btn-primary">Đăng ký</button>
                    </div>
                    <p class="store-newsletter-status mb-0 mt-2" data-store-newsletter-status aria-live="polite"></p>
                </form>
            </div>
        </div>
    </section>
</div>

<script src="<?= BASE_URL ?>/assets/client/storefront.js"></script>
<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>
