</main>
<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="footer-brand"><?= e(BRAND_NAME) ?></div>
                <div class="footer-tagline mt-1"><?= e(BRAND_TAGLINE) ?></div>
                <p class="mt-3 mb-0">Ví da chọn lọc, hoàn thiện chỉn chu và mang dấu ấn riêng với dịch vụ khắc tên laser.</p>
            </div>
            <div class="col-lg-2 col-md-6">
                <h2>Mua sắm</h2>
                <ul>
                    <li><a href="<?= BASE_URL ?>">Trang chủ</a></li>
                    <li><a href="<?= BASE_URL ?>/product">Bộ sưu tập</a></li>
                    <li><a href="<?= BASE_URL ?>/cart">Giỏ hàng</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6">
                <h2>Hỗ trợ</h2>
                <ul>
                    <li>Chính sách đổi trả</li>
                    <li>Thông tin vận chuyển</li>
                    <li>Dịch vụ khắc tên</li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6">
                <h2>Liên hệ</h2>
                <ul>
                    <li><a href="tel:0901234567"><i class="bi bi-telephone me-2" aria-hidden="true"></i>0901 234 567</a></li>
                    <li><a href="mailto:support@shopvi.com"><i class="bi bi-envelope me-2" aria-hidden="true"></i>support@shopvi.com</a></li>
                    <li><i class="bi bi-geo-alt me-2" aria-hidden="true"></i>Vĩnh Long, Việt Nam</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom d-flex flex-column flex-sm-row justify-content-between gap-2">
            <span>&copy; <?= date('Y') ?> <?= e(BRAND_NAME) ?>.</span>
            <span><?= e(BRAND_TAGLINE) ?></span>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/js/theme.js"></script>
</body>
</html>
