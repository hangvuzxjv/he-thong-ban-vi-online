</main>
<footer class="site-footer">
    <div class="container">
        <div class="footer-main row g-4">
            <div class="col-lg-4 col-md-6">
                <a class="footer-brand" href="<?= BASE_URL ?>" aria-label="<?= e(BRAND_NAME) ?> - Trang chủ">
                    <span class="footer-brand-wordmark"><strong>TV</strong><small>STORE</small></span>
                </a>
                <p class="footer-description">Ví da và phụ kiện da được chọn lọc, hoàn thiện chỉn chu và mang dấu ấn riêng của bạn.</p>
                <div class="footer-socials">
                    <a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="#" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-6">
                <h2>Danh mục</h2>
                <ul>
                    <?php $footerCategories = is_array($categories ?? null) ? $categories : []; ?>
                    <?php foreach (array_slice($footerCategories, 0, 5) as $category): ?>
                        <li><a href="<?= BASE_URL ?>/product?cat=<?= e($category['id']) ?>"><?= e($category['name']) ?></a></li>
                    <?php endforeach; ?>
                    <?php if (!$footerCategories): ?>
                        <li><a href="<?= BASE_URL ?>/product">Tất cả sản phẩm</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6">
                <h2>Chính sách</h2>
                <ul>
                    <li><a href="#">Chính sách đổi trả</a></li>
                    <li><a href="#">Chính sách bảo hành</a></li>
                    <li><a href="#">Thông tin vận chuyển</a></li>
                    <li><a href="#">Hướng dẫn khắc tên</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6">
                <h2>Nhận ưu đãi</h2>
                <p>Đăng ký để nhận ưu đãi và mẫu ví mới nhất.</p>
                <form class="footer-newsletter" action="#" method="POST">
                    <label class="visually-hidden" for="footer-email">Email</label>
                    <input id="footer-email" type="email" name="email" placeholder="Nhập email của bạn" required>
                    <button type="submit" aria-label="Đăng ký nhận tin"><i class="bi bi-arrow-right"></i></button>
                </form>
                <ul class="footer-contact mt-3">
                    <li><a href="tel:0901234567"><i class="bi bi-telephone me-2" aria-hidden="true"></i>0901 234 567</a></li>
                    <li><a href="mailto:contact@tvstore.vn"><i class="bi bi-envelope me-2" aria-hidden="true"></i>contact@tvstore.vn</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom d-flex flex-column flex-sm-row justify-content-between gap-2">
            <span>&copy; <?= date('Y') ?> <?= e(BRAND_NAME) ?>. All rights reserved.</span>
            <span>Da thật — Dấu ấn riêng</span>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/js/theme.js?v=<?= filemtime(PUBLIC_ROOT . '/js/theme.js') ?>"></script>
</body>
</html>
