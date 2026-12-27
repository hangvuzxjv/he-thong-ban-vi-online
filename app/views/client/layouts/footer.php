<?php require_once APP_ROOT . '/views/partials/inline-brand-logo.php'; ?>
</main>
<footer class="site-footer">
    <div class="container">
        <div class="footer-main row g-4">
            <div class="col-lg-4 col-md-6">
                <a class="footer-brand" href="<?= BASE_URL ?>" aria-label="TV Store">
                    <span class="footer-brand-logo"><?= $inlineBrandLogoSvg ?></span>
                </a>
                <p class="footer-description">Ví da và phụ kiện da được chọn lọc, hoàn thiện chỉn chu và mang dấu ấn riêng của bạn.</p>
                <div class="footer-socials">
                    <?php foreach(['Facebook','Instagram','TikTok'] as $network):
                    $url=$GLOBALS['localConfig'][strtoupper($network).'_URL']??'';
                    if(is_string($url) && filter_var($url,FILTER_VALIDATE_URL) && strpos($url,'https://')===0): ?>
                    <a href="<?= e($url) ?>" aria-label="<?= $network ?>"><i class="bi bi-<?= strtolower($network) ?>"></i></a>
                    <?php endif; endforeach ?>
                </div>
            </div>
            <div class="col-lg-2 col-md-6">
                <h2>Sản phẩm</h2>
                <ul>
                    <li><a href="<?= BASE_URL ?>/product">Tất cả sản phẩm</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6">
                <h2>Chính sách</h2>
                <ul>
                    <li><details><summary>Chính sách đổi trả</summary><p class="small mt-2">Cửa hàng hỗ trợ đổi trả trong 7 ngày. Liên hệ cửa hàng kèm mã đơn để kiểm tra điều kiện.</p></details></li>
                    <li><details><summary>Chính sách bảo hành</summary><p class="small mt-2">Bảo hành 12 tháng. Vui lòng cung cấp mã đơn và mô tả tình trạng sản phẩm khi liên hệ.</p></details></li>
                    <li><details><summary>Thông tin vận chuyển</summary><p class="small mt-2">Theo dõi trạng thái và mã vận đơn trong mục Đơn hàng của tôi khi cửa hàng đã bàn giao.</p></details></li>
                    <li><details><summary>Hướng dẫn khắc tên</summary><p class="small mt-2">Nhập nội dung trên trang sản phẩm và thanh toán trước qua VNPay. Đơn đã bắt đầu khắc cần liên hệ cửa hàng nếu muốn thay đổi.</p></details></li>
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
                    <?php if (!empty($tawkChat['enabled'])): ?>
                        <li><button class="footer-chat-button" type="button" data-tawk-chat-link hidden>Chat với cửa hàng</button></li>
                    <?php elseif (!empty($tawkChat['configured']) && !isset($_SESSION['user'])): ?>
                        <li><a class="footer-chat-button" href="<?= e($tawkChat['login_url']) ?>">Chat với cửa hàng</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <?php if (!empty($tawkChat['enabled'])): ?>
            <p class="footer-chat-policy mb-3">Cuộc trò chuyện được lưu để hỗ trợ khách hàng.</p>
        <?php endif; ?>
        <div class="footer-bottom d-flex flex-column flex-sm-row justify-content-between gap-2">
            <span>&copy; <?= date('Y') ?> <?= e(BRAND_NAME) ?>. All rights reserved.</span>
            <span>Da thật — Dấu ấn riêng</span>
        </div>
    </div>
</footer>
<div class="modal fade login-required-modal" id="login-required-modal" tabindex="-1"
     aria-labelledby="login-required-title" aria-describedby="login-required-description"
     aria-hidden="true"
     data-login-url="<?= e($checkoutAuthUrls['login'] ?? BASE_URL . '/auth/login') ?>">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <div class="login-required-icon" aria-hidden="true"><i class="bi bi-person-lock"></i></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body pt-3 text-center">
                <h2 class="h5 fw-bold mb-2" id="login-required-title">Vui lòng đăng nhập</h2>
                <p class="text-muted mb-0" id="login-required-description">Bạn cần đăng nhập để tiếp tục đặt hàng và theo dõi đơn hàng của mình.</p>
            </div>
            <div class="modal-footer border-0 pt-2 d-grid gap-2">
                <a class="btn btn-warning fw-bold" href="<?= e($checkoutAuthUrls['login'] ?? BASE_URL . '/auth/login') ?>">Đăng nhập ngay</a>
                <a class="btn btn-outline-dark" href="<?= e($checkoutAuthUrls['register'] ?? BASE_URL . '/auth/register') ?>">Đăng ký tài khoản</a>
                <button type="button" class="btn btn-link text-muted text-decoration-none" data-bs-dismiss="modal">Tiếp tục mua sắm</button>
            </div>
        </div>
    </div>
</div>
<?php if (!empty($tawkChat['configured']) && !isset($_SESSION['user'])): ?>
    <a class="guest-chat-fixed" href="<?= e($tawkChat['login_url']) ?>">
        <i class="bi bi-chat-dots" aria-hidden="true"></i>
        <span>Chat với cửa hàng</span>
    </a>
<?php endif; ?>
<div class="cart-feedback-toast" data-cart-toast role="status" aria-live="polite" hidden></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/js/theme.js?v=<?= filemtime(PUBLIC_ROOT . '/js/theme.js') ?>"></script>
<script src="<?= BASE_URL ?>/js/flash-sale-countdown.js?v=<?= filemtime(PUBLIC_ROOT . '/js/flash-sale-countdown.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/client/payment-order.js?v=<?= filemtime(PUBLIC_ROOT . '/assets/client/payment-order.js') ?>"></script>
<?php if (!empty($tawkChat['enabled'])): ?>
    <?php
    $tawkJsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR;
    ?>
    <script>
        var Tawk_API = window.Tawk_API = window.Tawk_API || {};
        var Tawk_LoadStart = window.Tawk_LoadStart = new Date();
        var tawkPropertyId = <?= json_encode($tawkChat['property_id'], $tawkJsonFlags) ?>;
        var tawkWidgetId = <?= json_encode($tawkChat['widget_id'], $tawkJsonFlags) ?>;
        var tawkCustomer = <?= json_encode($tawkChat['customer'], $tawkJsonFlags) ?>;
        var tawkSecureHash = <?= json_encode($tawkChat['secure_hash'], $tawkJsonFlags) ?>;
        var tawkChatLink = document.querySelector('[data-tawk-chat-link]');
        var tawkProductButton = document.querySelector('[data-tawk-product-chat]');

        Tawk_API.onLoad = function () {
            if (typeof Tawk_API.setAttributes === 'function') {
                var customerAttributes = {
                    name: tawkCustomer.name,
                    email: tawkCustomer.email
                };
                if (tawkSecureHash) {
                    customerAttributes.hash = tawkSecureHash;
                }
                Tawk_API.setAttributes(customerAttributes);
            }
            if (tawkChatLink && typeof Tawk_API.maximize === 'function') {
                tawkChatLink.hidden = false;
            }
            if (tawkProductButton && typeof Tawk_API.maximize === 'function') {
                tawkProductButton.hidden = false;
            }
        };

        if (tawkProductButton) {
            Tawk_API.customStyle = {
                visibility: {
                    mobile: { position: 'br', xOffset: '15px', yOffset: '90px' }
                }
            };
            tawkProductButton.addEventListener('click', function () {
                if (typeof Tawk_API.setAttributes === 'function') {
                    Tawk_API.setAttributes({
                        page: window.location.pathname,
                        product: tawkProductButton.getAttribute('data-product-name') || ''
                    });
                }
                if (typeof Tawk_API.maximize === 'function') {
                    Tawk_API.maximize();
                }
            });
        }

        if (tawkChatLink) {
            tawkChatLink.addEventListener('click', function () {
                if (typeof Tawk_API.maximize === 'function') {
                    Tawk_API.maximize();
                }
            });
        }

        var loadTawkWidget = function () {
            var s0 = document.getElementsByTagName('script')[0];
            if (!s0 || !s0.parentNode) {
                return;
            }
            var s1 = document.createElement('script');
            s1.async = true;
            s1.src = 'https://embed.tawk.to/' + tawkPropertyId + '/' + tawkWidgetId;
            s1.charset = 'UTF-8';
            s1.setAttribute('crossorigin', '*');
            s0.parentNode.insertBefore(s1, s0);
        };
        if (document.readyState === 'complete') {
            loadTawkWidget();
        } else {
            window.addEventListener('load', loadTawkWidget, { once: true });
        }
    </script>
<?php endif; ?>
<?php if (isset($_SESSION['user'])): ?>
    <script>
        document.querySelectorAll('[data-logout-form]').forEach(function (form) {
            form.addEventListener('submit', function () {
                if (window.Tawk_API && typeof window.Tawk_API.endChat === 'function') {
                    window.Tawk_API.endChat();
                }
            });
        });
    </script>
<?php endif; ?>
</body>
</html>
