<?php
/**
 * ============================================================
 * includes/footer.php — Phần cuối trang (dùng chung)
 * ============================================================
 * Include ở CUỐI mỗi trang public.
 * Tạo ra: footer, link JS, đóng </body></html>
 */
$base_url = defined('BASE_URL') ? BASE_URL : '/homestay/';
?>

<!-- ===== FOOTER — id="lien-he" để link #lien-he cuộn xuống đây ===== -->
<footer class="footer" id="lien-he">
    <div class="container">
        <!-- Phần kêu gọi feedback -->
        <div class="footer-top">
            <h2>Trải nghiệm của bạn tại <span>SKIBIDI TOLET</span> rất quan trọng</h2>
            <p>Chia sẻ suy nghĩ để chúng tôi cải thiện dịch vụ tốt hơn.</p>
            <!-- target="_blank" = mở link trong tab mới -->
            <a href="https://zalo.me/0399190522" target="_blank" class="btn-feedback">
                Chia sẻ suy nghĩ của bạn
            </a>
        </div>

        <hr class="footer-divider"> <!-- Đường kẻ ngang phân cách -->

        <!-- 3 cột thông tin — CSS grid tự chia đều -->
        <div class="footer-main">
            <!-- Cột 1: Chính sách -->
            <div class="footer-col">
                <h3>CHÍNH SÁCH</h3>
                <ul> <!-- ul = danh sách không đánh số -->
                    <li><a href="#">Chính sách bảo mật</a></li>   <!-- # = link chưa có trang -->
                    <li><a href="#">Nội quy và quy định</a></li>
                    <li><a href="#">Hình thức thanh toán</a></li>
                    <li><a href="#">Câu hỏi thường gặp</a></li>
                </ul>
            </div>
            <!-- Cột 2: Mạng xã hội -->
            <div class="footer-col">
                <h3>THEO DÕI CHÚNG TÔI</h3>
                <div class="social-icons">
                    <!-- Facebook — icon SVG inline (không cần file ảnh) -->
                    <a href="https://www.facebook.com/luccan139" target="_blank" class="social-icon facebook" title="Facebook">
                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    </a>
                    <!-- Instagram -->
                    <a href="https://www.instagram.com/d.hoangan_" target="_blank" class="social-icon instagram" title="Instagram">
                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
                    </a>
                    <!-- TikTok -->
                    <a href="https://www.tiktok.com/@phd170306" target="_blank" class="social-icon tiktok" title="TikTok">
                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                    </a>
                    <!-- Zalo -->
                    <a href="https://zalo.me/0399190522" target="_blank" class="social-icon zalo" title="Zalo">
                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm5.568 14.655c-.237.607-.712 1.088-1.31 1.37-.36.17-.752.26-1.15.26-.345 0-.694-.066-1.025-.2-.764-.31-1.69-.96-2.678-1.88a15.9 15.9 0 01-1.374-1.467c-.776-.93-1.2-1.682-1.334-2.376-.09-.47-.03-.91.18-1.304.213-.4.553-.72.972-.927a1.84 1.84 0 011.42-.108c.28.1.52.28.68.52l.65.99c.14.21.16.47.07.7l-.32.77c-.05.12-.02.26.07.35l.4.43c.48.5 1.05.98 1.63 1.35l.48.28c.1.06.23.05.33-.03l.67-.48c.2-.14.45-.17.68-.07l1.05.45c.25.11.44.32.52.58.08.26.04.55-.08.79z"/></svg>
                    </a>
                </div>
            </div>
            <!-- Cột 3: Thông tin liên hệ -->
            <div class="footer-col">
                <h3>LIÊN HỆ</h3>
                <!-- Link bấm vào mở Google Maps -->
                <p>📍 <a href="https://maps.app.goo.gl/TJbmMtLRtuktuQU69" target="_blank">
                    256 Đ. Nguyễn Văn Cừ, An Hoà, Ninh Kiều, Cần Thơ
                </a></p>
                <p>📞 Zalo: <a href="https://zalo.me/0399190522">0399190522</a></p>
            </div>
        </div>

        <hr class="footer-divider">

        <!-- Tags SEO — giúp Google hiểu nội dung trang -->
        <div class="footer-tags">
            <span class="tag">Home local Cần Thơ</span>
            <span class="tag">Homestay máy chiếu</span>
            <span class="tag">Tự check-in</span>
        </div>

        <!-- Copyright — date('Y') = năm hiện tại (vd: 2026) -->
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> SKIBIDI TOLET. All rights reserved.</p>
        </div>
    </div>
</footer>

<!-- Nạp file JavaScript chính -->
<!-- defer = tải JS sau khi HTML load xong (trang hiện nhanh hơn) -->
<script src="<?= $base_url ?>assets/js/main.js" defer></script>
</body>
</html>
