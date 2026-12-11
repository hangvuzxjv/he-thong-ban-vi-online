<?php
$heroProduct = $products[0] ?? null;
$heroImage = !empty($heroProduct['thumbnail'])
    ? BASE_URL . '/uploads/products/' . rawurlencode($heroProduct['thumbnail'])
    : BASE_URL . '/assets/client/placeholder.svg';
$categoryProducts = [];
foreach ($products as $product) {
    $categoryProducts[(int)$product['category_id']][] = $product;
}
require_once APP_ROOT . '/views/client/layouts/header.php';
?>

<section class="home-hero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-6 hero-copy">
                <span class="hero-eyebrow">Da thật · Dấu ấn riêng</span>
                <h1 class="hero-title">Một chiếc ví, câu chuyện của riêng bạn.</h1>
                <p class="hero-description mb-4">Ví da bò chọn lọc, hoàn thiện tỉ mỉ và khắc tên miễn phí — món quà tinh tế cho bạn và người thương.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= BASE_URL ?>/product" class="btn btn-dark btn-lg px-4">Khám phá bộ sưu tập</a>
                    <a href="#personalization" class="btn btn-outline-dark btn-lg px-4">Khắc tên miễn phí</a>
                </div>
            </div>
            <div class="col-lg-6 hero-visual">
                <div class="hero-image-frame">
                    <img src="<?= e($heroImage) ?>" class="hero-image" alt="<?= e($heroProduct['name'] ?? 'Ví da Thư Vũ Store') ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/client/placeholder.svg'">
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container">
    <section class="promise-strip reveal" aria-label="Cam kết của Thư Vũ Store">
        <div class="row row-cols-2 row-cols-lg-4 g-1">
            <div class="col"><div class="promise-item"><i class="bi bi-patch-check"></i><span>Da bò thật</span></div></div>
            <div class="col"><div class="promise-item"><i class="bi bi-shield-check"></i><span>Bảo hành 12 tháng</span></div></div>
            <div class="col"><div class="promise-item"><i class="bi bi-arrow-repeat"></i><span>Đổi trả 7 ngày</span></div></div>
            <div class="col"><div class="promise-item"><i class="bi bi-pen"></i><span>Khắc tên laser miễn phí</span></div></div>
        </div>
    </section>

    <section class="home-section reveal">
        <div class="section-heading">
            <span class="section-eyebrow">Chọn phong cách của bạn</span>
            <h2 class="section-title">Danh mục nổi bật</h2>
        </div>
        <div class="row g-3">
            <?php foreach ($categories as $cat): ?>
                <?php
                $categoryId = (int)$cat['id'];
                $categoryItems = $categoryProducts[$categoryId] ?? [];
                $categoryImage = !empty($categoryItems[0]['thumbnail'])
                    ? BASE_URL . '/uploads/products/' . rawurlencode($categoryItems[0]['thumbnail'])
                    : BASE_URL . '/assets/client/placeholder.svg';
                $hasTotal = isset($cat['product_count']) || isset($cat['products_count']);
                $categoryCount = (int)($cat['product_count'] ?? $cat['products_count'] ?? count($categoryItems));
                ?>
                <div class="col-6 col-lg-3">
                    <a href="<?= BASE_URL ?>/product?cat=<?= e($cat['id']) ?>" class="category-card">
                        <div class="category-image-wrap">
                            <img src="<?= e($categoryImage) ?>" class="category-image" alt="<?= e($cat['name']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= BASE_URL ?>/assets/client/placeholder.svg'">
                        </div>
                        <div class="category-copy">
                            <h3><?= e($cat['name']) ?></h3>
                            <p><?= e($categoryCount) ?> <?= $hasTotal ? 'sản phẩm' : 'mẫu mới' ?></p>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="home-section reveal">
        <div class="section-heading d-flex flex-wrap align-items-end justify-content-between gap-3">
            <div>
                <span class="section-eyebrow">Vừa lên kệ</span>
                <h2 class="section-title">Mẫu mới nhất</h2>
            </div>
            <a href="<?= BASE_URL ?>/product" class="btn btn-outline-dark">Xem tất cả <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
        <?php if (empty($products)): ?>
            <div class="empty-state">
                <div class="empty-state-icon mb-3"><i class="bi bi-wallet2"></i></div>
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

<section class="customization-section reveal" id="personalization">
    <div class="container">
        <div class="section-heading text-center">
            <span class="section-eyebrow">Đậm dấu ấn cá nhân</span>
            <h2 class="section-title">Khắc tên cá nhân hóa</h2>
            <p class="text-muted mt-2 mb-0">Ba bước đơn giản để tạo nên món quà mang dấu ấn riêng.</p>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-md-4"><div class="step-card"><span class="step-number">1</span><h3>Chọn ví</h3><p>Tìm kiểu dáng và màu da bạn yêu thích.</p></div></div>
            <div class="col-md-4"><div class="step-card"><span class="step-number">2</span><h3>Nhập tên</h3><p>Thêm tên hoặc lời nhắn khi đặt hàng.</p></div></div>
            <div class="col-md-4"><div class="step-card"><span class="step-number">3</span><h3>Nhận hàng</h3><p>Chúng tôi khắc laser và gửi ví đến bạn.</p></div></div>
        </div>
        <div class="text-center"><a href="<?= BASE_URL ?>/product" class="btn btn-dark px-4">Chọn chiếc ví của bạn</a></div>
    </div>
</section>

<div class="container">
    <section class="home-section reveal">
        <div class="section-heading">
            <span class="section-eyebrow">Lời nhắn từ khách hàng</span>
            <h2 class="section-title">Cảm nhận khách hàng</h2>
        </div>
        <div class="row g-3">
            <div class="col-md-4"><article class="testimonial-card"><div class="testimonial-stars" aria-label="5 trên 5 sao">★★★★★</div><p class="testimonial-quote">“Da mềm, đường chỉ đẹp và phần khắc tên rất sắc nét. Món quà sinh nhật thật sự ý nghĩa.”</p><p class="testimonial-name">Minh Anh · Ví gập</p></article></div>
            <div class="col-md-4"><article class="testimonial-card"><div class="testimonial-stars" aria-label="5 trên 5 sao">★★★★★</div><p class="testimonial-quote">“Đóng gói chỉn chu, màu da ngoài đời đẹp hơn hình. Tư vấn chọn màu cũng rất nhiệt tình.”</p><p class="testimonial-name">Quốc Bảo · Ví dài</p></article></div>
            <div class="col-md-4"><article class="testimonial-card"><div class="testimonial-stars" aria-label="5 trên 5 sao">★★★★★</div><p class="testimonial-quote">“Ví gọn, cầm chắc tay và dùng hằng ngày rất tiện. Mình thích nhất nét khắc tinh tế.”</p><p class="testimonial-name">Thu Hà · Ví mini</p></article></div>
        </div>
    </section>

    <section class="home-section reveal pb-5">
        <div class="newsletter-panel">
            <div class="row align-items-center g-4">
                <div class="col-lg-5">
                    <span class="section-eyebrow">Ở lại cùng Thư Vũ</span>
                    <h2 class="section-title">Nhận tin mới & ưu đãi</h2>
                    <p class="mb-0 mt-2">Đăng ký để cập nhật bộ sưu tập và những câu chuyện về đồ da.</p>
                </div>
                <div class="col-lg-7">
                    <form class="newsletter-form" data-newsletter-form>
                        <label class="visually-hidden" for="newsletter-email">Địa chỉ email</label>
                        <div class="input-group">
                            <input id="newsletter-email" type="email" class="form-control" placeholder="Email của bạn" required>
                            <button type="submit" class="btn btn-warning px-4">Đăng ký</button>
                        </div>
                        <p class="newsletter-status mt-2 mb-0" data-newsletter-status aria-live="polite"></p>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

<?php require_once APP_ROOT . '/views/client/layouts/footer.php'; ?>