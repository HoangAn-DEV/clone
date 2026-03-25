<?php
/**
 * ============================================================
 * pages/user/account.php — Trang thông tin tài khoản cá nhân
 * ============================================================
 * Hiển thị thông tin chi tiết của user đang đăng nhập:
 * - Họ tên, email, số điện thoại, địa chỉ
 * - Vai trò (Quản trị viên / Khách hàng)
 * - Ngày tạo tài khoản
 *
 * Yêu cầu: phải đăng nhập (require_login)
 */

require_once __DIR__ . '/../../includes/auth.php';

// ============================================================
// BƯỚC 1: YÊU CẦU ĐĂNG NHẬP
// ============================================================
// require_login() sẽ redirect đến trang login nếu chưa đăng nhập
require_login();

// ============================================================
// BƯỚC 2: LẤY THÔNG TIN TÀI KHOẢN TỪ DATABASE
// ============================================================
// Lấy ID user từ session
$id_user = (int) current_user()['id'];

// Query dữ liệu tô chủ: tên, email, SĐT, địa chỉ, vai trò, ngày tạo
$cau_lenh = db()->prepare(
    "SELECT name, email, phone, address, role, created_at 
     FROM users 
     WHERE id = ? 
     LIMIT 1"
);

// Bind ID user (i = integer type)
$cau_lenh->bind_param('i', $id_user);

// Thực thi query
$cau_lenh->execute();

// Lấy kết quả (fetch_assoc = một dòng thành mảng key-value)
$du_lieu_user = $cau_lenh->get_result()->fetch_assoc();

// ============================================================
// BƯỚC 3: KIỂM TRA XEM NGƯỜI DÙNG CÓ TỒN TẠI KHÔNG
// ============================================================
// Nếu không tìm thấy user trong DB → redirect về trang chủ
// (không nên xảy ra, nhưng kiểm tra vòng lặp)
if (!$du_lieu_user) {
    // BASE_URL được định nghĩa trong config.php
    $dia_chi_trang_chu = defined('BASE_URL') ? BASE_URL : '/homestay/';
    header('Location: ' . $dia_chi_trang_chu);
    exit;
}

// ============================================================
// BƯỚC 4: RENDER HEADER + NAV
// ============================================================
$page_title = 'Thông tin tài khoản';
require_once __DIR__ . '/../../includes/header.php';
?>
?>

<!-- ============================================================ -->
<!-- BƯỚC 5: HIỂN THỊ NỘI DUNG TRANG THÔNG TIN TÀI KHOẢN -->
<!-- ============================================================ -->
<section class="account-page">
    <div class="account-container">

        <!-- PHẦN 1: HEADER TÀI KHOẢN (AVATAR + TÊN + VAI TRÒ) -->
        <!-- ============================================================ -->
        <div class="account-header">
            <!-- 
              Avatar tròn hiển thị chữ cái đầu tiên của tên
              mb_substr() hỗ trợ ký tự Việt (Ế, Ễ, ... etc)
            -->
            <div class="account-avatar">
                <?= mb_substr($du_lieu_user['name'], 0, 1, 'UTF-8') ?>
            </div>
            
            <!-- Tên user -->
            <h1 class="account-name"><?= e($du_lieu_user['name']) ?></h1>
            
            <!-- Vai trò: admin → "Quản trị viên", user → "Khách hàng" -->
            <span class="account-role">
                <?= $du_lieu_user['role'] === 'admin' ? 'Quản trị viên' : 'Khách hàng' ?>
            </span>
        </div>

        <!-- PHẦN 2: CHI TIẾT THÔNG TIN TÀI KHOẢN -->
        <!-- ============================================================ -->
        <div class="account-body">

            <!-- DÒNG 1: EMAIL -->
            <div class="account-row">
                <div class="account-label">
                    <!-- SVG icon thư -->
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                        <polyline points="22,6 12,13 2,6"/>
                    </svg>
                    Email
                </div>
                <div class="account-value">
                    <?= e($du_lieu_user['email'] ?? 'Chưa cập nhật') ?>
                </div>
            </div>

            <!-- DÒNG 2: SỐ ĐIỆN THOẠI -->
            <div class="account-row">
                <div class="account-label">
                    <!-- SVG icon điện thoại -->
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72 12.84 12.84 0 00.7 2.81 2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 16.92z"/>
                    </svg>
                    Số điện thoại
                </div>
                <div class="account-value">
                    <?= e($du_lieu_user['phone'] ?? 'Chưa cập nhật') ?>
                </div>
            </div>

            <!-- DÒNG 3: ĐỊA CHỈ -->
            <div class="account-row">
                <div class="account-label">
                    <!-- SVG icon vị trí -->
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    Địa chỉ
                </div>
                <div class="account-value">
                    <?= e($du_lieu_user['address'] ?? 'Chưa cập nhật') ?>
                </div>
            </div>

            <!-- DÒNG 4: NGÀY TẠO TÀI KHOẢN -->
            <div class="account-row">
                <div class="account-label">
                    <!-- SVG icon lịch -->
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    Ngày tham gia
                </div>
                <div class="account-value">
                    <?php 
                    // Format ngày: d/m/Y = ngày/tháng/năm
                    // strtotime() chuyển text thời gian → timestamp (số giây)
                    echo date('d/m/Y', strtotime($du_lieu_user['created_at']));
                    ?>
                </div>
            </div>
        </div>

        <!-- PHẦN 3: CÁC NÚT HÀNH ĐỘNG -->
        <!-- ============================================================ -->
        <div class="account-actions">
            <!-- NÚT 1: XEM LỊCH SỬ ĐẶT PHÒNG -->
            <a href="<?= $base_url ?>pages/user/my_bookings.php" class="account-btn">
                <!-- SVG icon clipboard -->
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 4h2a2 2 0 012 2v14a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h2"/>
                    <rect x="8" y="2" width="8" height="4" rx="1"/>
                </svg>
                Lịch sử đặt phòng
            </a>
            
            <!-- NÚT 2: VÀO TRANG QUẢN TRỊ (CHỈ HIỆN NẾU LÀ ADMIN) -->
            <?php if (is_admin()): // is_admin() kiểm tra session role ?>
            <a href="<?= $base_url ?>pages/admin/dashboard.php" class="account-btn">
                <!-- SVG icon bánh răng (settings) -->
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="3"/>
                    <path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/>
                </svg>
                Quản trị
            </a>
            <?php endif; ?>
            
            <!-- NÚT 3: ĐĂNG XUẤT -->
            <a href="<?= $base_url ?>pages/auth/logout.php" class="account-btn account-btn-logout">
                <!-- SVG icon đăng xuất (exit) -->
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                Đăng xuất
            </a>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
