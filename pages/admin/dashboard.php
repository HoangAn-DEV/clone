<?php
// ============================================================
// File: pages/admin/dashboard.php
// Dùng để: Trang bảng điều khiển admin (dashboard = overview của hệ thống)
// ============================================================

// 1. NHẬP FILE CẦN THIẾT
require_once __DIR__ . '/../../includes/auth.php';

// 2. KẾT NỐI DATABASE
$ket_noi = db();

// ============================================================
// BƯỚC 1: LẤY DỮ LIỆU THỐNG KÊ
// ============================================================

// Mảng lưu các số liệu thống kê (stats = statistics)
$thong_ke = [];

// 1️⃣ TỔNG SỐ ĐƠN ĐẶT PHÒNG
// COUNT(*) = đếm tổng số dòng trong bảng bookings
$thong_ke['tong_don'] = $ket_noi->query(
    "SELECT COUNT(*) tong_co FROM bookings"
)->fetch_assoc()['tong_co'];

// 2️⃣ SỐ ĐƠN CHỜ DUYỆT
// WHERE trang_thai='cho_xac_nhan' = chỉ lấy đơn đang chờ admin duyệt
$thong_ke['don_cho_duyet'] = $ket_noi->query(
    "SELECT COUNT(*) tong_co FROM bookings WHERE trang_thai='cho_xac_nhan'"
)->fetch_assoc()['tong_co'];

// 3️⃣ DOANH THU TỪ CÁC ĐƠN ĐÃ THANH TOÁN
// SUM(tong_cuoi) = tính tổng cột tong_cuoi (tổng tiền mỗi đơn)
// COALESCE() = nếu SUM trả về NULL (không có dữ liệu) thì gán 0
// WHERE trang_thai='da_thanh_toan' = chỉ tính đơn đã thanh toán
$thong_ke['doanh_thu'] = $ket_noi->query(
    "SELECT COALESCE(SUM(tong_cuoi), 0) tong_tien FROM bookings WHERE trang_thai='da_thanh_toan'"
)->fetch_assoc()['tong_tien'];

// 4️⃣ SỐ PHÒNG ĐANG HOẠT ĐỘNG
// is_active=1 = phòng đang được bật/hiển thị trên website
$thong_ke['so_phong'] = $ket_noi->query(
    "SELECT COUNT(*) tong_co FROM rooms WHERE is_active=1"
)->fetch_assoc()['tong_co'];

// 5️⃣ TỔNG SỐ THÀNH VIÊN
$thong_ke['so_thanh_vien'] = $ket_noi->query(
    "SELECT COUNT(*) tong_co FROM users"
)->fetch_assoc()['tong_co'];

// ============================================================
// BƯỚC 2: LẤY 10 ĐƠN ĐẶT PHÒNG MỚI NHẤT
// ============================================================

// ORDER BY id DESC = sắp xếp GIẢM dần theo ID (đơn mới nhất ở đầu)
// LIMIT 10 = chỉ lấy top 10 dòng đầu tiên
$ket_qua_don_moi = $ket_noi->query(
    "SELECT * FROM bookings ORDER BY id DESC LIMIT 10"
);

// ============================================================
// BƯỚC 3: XỬ LÝ NGÀY TIẾNG VIỆT
// ============================================================

// date('w') trả về 0-6 (0=Chủ nhật, 1=Thứ hai,...6=Thứ bảy)
$danh_sach_thu = ['Chủ nhật','Thứ hai','Thứ ba','Thứ tư','Thứ năm','Thứ sáu','Thứ bảy'];

// Mảng tên tháng tiếng Việt, phần tử [0] để trống vì tháng bắt đầu từ 1
$danh_sach_thang = ['','Tháng 1','Tháng 2','Tháng 3','Tháng 4','Tháng 5','Tháng 6',
                    'Tháng 7','Tháng 8','Tháng 9','Tháng 10','Tháng 11','Tháng 12'];

$thu_hom_nay = $danh_sach_thu[date('w')];       // Tên thứ
$ngay_hom_nay = date('d');                        // Ngày
$thang_hom_nay = $danh_sach_thang[(int)date('m')]; // Tháng
$nam_hom_nay = date('Y');                         // Năm

// ============================================================
// BƯỚC 4: SETUP BIẾN HIỂN THỊ
// ============================================================

// Tiêu đề trang
$tieu_de_trang = 'Bảng điều khiển';

// Menu active (sidebar biết trang nào cần highlight)
$trang_hien_tai = 'dashboard';

// Include header admin (sidebar, navbar, CSS, JS)
include __DIR__ . '/../../includes/admin_header.php';
?>

<!-- ============================================================ -->
<!-- WELCOME BANNER (banner = biểu ngữ chào mừng)                -->
<!-- ============================================================ -->
<div class="welcome-banner">
    <h2>Xin chào, <?= e(current_user()['name']) ?></h2>
    <p>Đây là tổng quan hoạt động homestay của bạn hôm nay.</p>
    <div class="welcome-date">
        <div class="date-day"><?= $ngay_hom_nay ?></div>
        <div class="date-info"><?= $thu_hom_nay ?>, <?= $thang_hom_nay ?> <?= $nam_hom_nay ?></div>
    </div>
</div>

<!-- ============================================================ -->
<!-- STAT CARDS (stat = thống kê, card = thẻ hiển thị)            -->
<!-- 5 thẻ: Tổng đơn | Chờ duyệt | Doanh thu | Phòng | Thành viên -->
<!-- ============================================================ -->
<div class="stat-grid">
    <!-- Thẻ 1: Tổng số đơn đặt phòng -->
    <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-label">Tổng đơn đặt</div>
        <div class="stat-value"><?= $thong_ke['tong_don'] ?></div>
        <div class="stat-sub">Tất cả đơn trong hệ thống</div>
    </div>
    <!-- Thẻ 2: Số đơn đang chờ duyệt -->
    <div class="stat-card">
        <div class="stat-icon orange-icon">⏳</div>
        <div class="stat-label">Chờ duyệt</div>
        <div class="stat-value orange"><?= $thong_ke['don_cho_duyet'] ?></div>
        <div class="stat-sub">Cần xử lý ngay</div>
    </div>
    <!-- Thẻ 3: Tổng doanh thu -->
    <div class="stat-card">
        <div class="stat-icon green-icon">💰</div>
        <div class="stat-label">Doanh thu</div>
        <div class="stat-value green"><?= vnd($thong_ke['doanh_thu']) ?></div>
        <div class="stat-sub">Đã thanh toán</div>
    </div>
    <!-- Thẻ 4: Số phòng đang hoạt động -->
    <div class="stat-card">
        <div class="stat-icon blue-icon">🏠</div>
        <div class="stat-label">Phòng hoạt động</div>
        <div class="stat-value"><?= $thong_ke['so_phong'] ?></div>
        <div class="stat-sub">Đang mở đặt</div>
    </div>
    <!-- Thẻ 5: Tổng số thành viên -->
    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-label">Thành viên</div>
        <div class="stat-value"><?= $thong_ke['so_thanh_vien'] ?></div>
        <div class="stat-sub">Tài khoản đã đăng ký</div>
    </div>
</div>

<!-- ============================================================ -->
<!-- QUICK ACTIONS (hành động nhanh - các nút tắt cho admin)      -->
<!-- ============================================================ -->
<div class="quick-actions">
    <!-- Chỉ hiện nút "Duyệt đơn chờ" nếu có đơn pending -->
    <?php if ($thong_ke['don_cho_duyet'] > 0): ?>
    <a href="<?= BASE_URL ?>pages/admin/bookings.php?status=cho_xac_nhan" class="quick-action-btn">
        <span class="qa-icon amber">⚡</span>
        Duyệt <?= $thong_ke['don_cho_duyet'] ?> đơn chờ
    </a>
    <?php endif; ?>
    <!-- Nút tắt: đi đến trang quản lý phòng -->
    <a href="<?= BASE_URL ?>pages/admin/rooms.php" class="quick-action-btn">
        <span class="qa-icon emerald">+</span>
        Thêm phòng mới
    </a>
    <!-- Nút tắt: đi đến trang cài đặt hệ thống -->
    <a href="<?= BASE_URL ?>pages/admin/settings.php" class="quick-action-btn">
        <span class="qa-icon sky">⚙</span>
        Cài đặt hệ thống
    </a>
</div>

<!-- ============================================================ -->
<!-- BẢNG ĐƠN ĐẶT PHÒNG GẦN ĐÂY (10 đơn mới nhất)              -->
<!-- ============================================================ -->
<div class="admin-table-wrap">
    <div class="admin-table-header">
        <h3>Đơn đặt phòng gần đây</h3>
        <!-- Link "Xem tất cả" dẫn đến trang danh sách đầy đủ -->
        <a href="<?= BASE_URL ?>pages/admin/bookings.php" class="act-btn blue">Xem tất cả →</a>
    </div>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Phòng</th>
                    <th>Khách hàng</th>
                    <th>Liên hệ</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Thời gian</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <!-- num_rows = số dòng kết quả. Nếu = 0 nghĩa là chưa có đơn nào -->
            <?php if ($ket_qua_don_moi->num_rows === 0): ?>
                <tr><td colspan="8">
                    <!-- Empty state = trạng thái trống, hiển thị khi không có dữ liệu -->
                    <div class="empty-state">
                        <div class="empty-icon">📋</div>
                        <h3>Chưa có đơn nào</h3>
                        <p>Đơn đặt phòng sẽ xuất hiện tại đây</p>
                    </div>
                </td></tr>
            <?php endif; ?>

            <!-- Lặp qua từng đơn đặt phòng -->
            <?php while ($r = $ket_qua_don_moi->fetch_assoc()): ?>
                <tr>
                    <td class="td-bold">#<?= $r['id'] ?></td>
                    <td><?= e($r['room_name']) ?></td>
                    <td class="td-bold"><?= e($r['ho_ten']) ?></td>
                    <td class="td-muted"><?= e($r['so_dt']) ?></td>
                    <td class="td-accent"><?= vnd($r['tong_cuoi']) ?></td>
                    <td>
                        <!-- match() (PHP 8+) = so khớp giá trị, tương tự switch nhưng gọn hơn -->
                        <!-- Hiển thị badge (nhãn) theo trạng thái đơn -->
                        <?php match($r['trang_thai']) {
                            'cho_xac_nhan'  => print '<span class="badge badge-pending">⏳ Chờ duyệt</span>',
                            'da_thanh_toan' => print '<span class="badge badge-paid">✓ Đã thanh toán</span>',
                            'da_huy'        => print '<span class="badge badge-canceled">✕ Đã hủy</span>',
                            default         => print '<span class="badge">' . e($r['trang_thai']) . '</span>',
                        }; ?>
                    </td>
                    <!-- date() = định dạng ngày giờ. 'd/m H:i' = ngày/tháng giờ:phút -->
                    <!-- strtotime() = chuyển chuỗi ngày thành timestamp (mốc thời gian dạng số) -->
                    <td class="td-muted"><?= date('d/m H:i', strtotime($r['created_at'])) ?></td>
                    <td>
                        <!-- Các nút hành động cho từng đơn -->
                        <div class="act-group">
                            <!-- Nút "Duyệt": chỉ hiện nếu đơn đang chờ xác nhận -->
                            <?php if ($r['trang_thai'] === 'cho_xac_nhan'): ?>
                                <a href="<?= BASE_URL ?>api/booking_action.php?action=approve&id=<?= $r['id'] ?>" class="act-btn green">✓ Duyệt</a>
                            <?php endif; ?>
                            <!-- Nút "Hủy": hiện cho tất cả đơn chưa bị hủy -->
                            <?php if ($r['trang_thai'] !== 'da_huy'): ?>
                                <a href="<?= BASE_URL ?>api/booking_action.php?action=cancel&id=<?= $r['id'] ?>" class="act-btn orange">Hủy</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// Include footer admin (đóng layout, chứa JS chung)
include __DIR__ . '/../../includes/admin_footer.php';
?>
