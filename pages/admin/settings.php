<?php
// ============================================================
// File: pages/admin/settings.php
// Dùng để: Trang quản trị cài đặt chung của hệ thống
// ============================================================

// 1. NHẬP FILE CẦN THIẾT
// auth.php chứa hàm require_admin(), db(), session
require_once __DIR__ . '/../../includes/auth.php';

// 2. KẾT NỐI DATABASE
$ket_noi = db();

// ============================================================
// BƯỚC 1: XỬ LÝ LƯU CÀI ĐẶT (khi admin submit form)
// ============================================================

// Kiểm tra: form có được submit (POST) không?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Danh sách các cài đặt được phép cập nhật
    // Dùng mảng để định nghĩa rõ ràng (tránh admin gửi key lạ)
    $danh_sach_cai_dat = [
        'site_name',               // Tên website
        'surcharge_per_guest',     // Phụ thu mỗi khách thêm
        'surcharge_threshold',     // Ngưỡng bắt đầu tính phụ thu
        'bank_name',               // Tên ngân hàng
        'bank_account',            // Số tài khoản
        'bank_holder',             // Chủ tài khoản
        'contact_zalo',            // Zalo liên hệ
        'contact_address'          // Địa chỉ liên hệ
    ];
    
    // Chuẩn bị câu UPDATE
    // Tại sao dùng prepare()?
    //   - Chống SQL Injection (hacker không thể chèn mã SQL)
    //   - Dễ bảo mật hơn
    $cau_lenh = $ket_noi->prepare("UPDATE settings SET setting_value=? WHERE setting_key=?");
    
    // Lặp qua từng cài đặt, lấy giá trị từ form và cập nhật DB
    foreach ($danh_sach_cai_dat as $ten_cai_dat) {
        
        // Lấy giá trị từ form, xóa khoảng trắng thừa
        // ?? '' = nếu không có key thì gán chuỗi rỗng
        $gia_tri = trim($_POST[$ten_cai_dat] ?? '');
        
        // bind_param('ss', $gia_tri, $ten_cai_dat)
        // 'ss' = 2 tham số kiểu string
        // Thứ tự: setting_value=?, setting_key=?
        $cau_lenh->bind_param('ss', $gia_tri, $ten_cai_dat);
        
        // execute() = chạy câu UPDATE
        $cau_lenh->execute();
    }
    
    // Đóng prepared statement để giải phóng bộ nhớ
    $cau_lenh->close();
    
    // Lưu thông báo thành công vào session
    $_SESSION['success'] = 'Cài đặt đã được lưu thành công!';
    
    // Chuyển hướng về trang này (PRG pattern = Post-Redirect-Get)
    // Tác dụng: nếu user refresh trang, form không bị resubmit
    header('Location: settings.php');
    exit;
}

// ============================================================
// BƯỚC 2: LẤY TOÀN BỘ CÀI ĐẶT TỪ DATABASE
// ============================================================

// Mảng lưu cài đặt (key => value)
// VD: $cai_dat['site_name'] = 'SKIBIDI TOLET'
$cai_dat = [];

// Query lấy tất cả cài đặt
$ket_qua = $ket_noi->query("SELECT * FROM settings");

// Lặp qua từng hàng kết quả
// fetch_assoc() = trả về 1 hàng dạng mảng liên kết (key => value)
while ($hang = $ket_qua->fetch_assoc()) {
    // Lưu vào mảng: setting_key => setting_value
    $cai_dat[$hang['setting_key']] = $hang['setting_value'];
}

// ============================================================
// BƯỚC 3: SETUP BIẾN HIỂN THỊ
// ============================================================

// Tiêu đề trang (hiển thị trong tab browser)
$tieu_de_trang = 'Cài đặt hệ thống';

// Menu active (để sidebar biết cái nào cần highlight)
$trang_hien_tai = 'settings';

// Include header admin (chứa sidebar, navbar, CSS)
// Sử dụng 2 biến vừa đặt ở trên
include __DIR__ . '/../../includes/admin_header.php';
?>

<!-- ============================================================ -->
<!-- GIAO DIỆN FORM CÀI ĐẶT -->
<!-- ============================================================ -->
<div class="admin-form">
    <h3>⚙️ Cấu hình hệ thống</h3>
    <form method="POST">

        <!-- ===== PHẦN 1: Thông tin chung ===== -->
        <div class="settings-section">Thông tin chung</div>
        <div class="form-row full">
            <div class="form-group">
                <label>Tên website</label>
                <!-- Hiển thị giá trị hiện tại, dùng hàm e() để escape HTML chống XSS -->
                <input type="text" name="site_name" value="<?= e($cai_dat['site_name'] ?? '') ?>" placeholder="SKIBIDI TOLET">
            </div>
        </div>

        <!-- ===== PHẦN 2: Chính sách phụ thu ===== -->
        <!-- Khi số khách vượt ngưỡng (threshold), mỗi khách thêm sẽ bị tính phụ thu -->
        <div class="settings-section">Chính sách phụ thu</div>
        <div class="form-row">
            <div class="form-group">
                <label>Phụ thu mỗi khách thêm (đ)</label>
                <!-- Số tiền phụ thu cho mỗi khách vượt ngưỡng, mặc định 50.000đ -->
                <input type="number" name="surcharge_per_guest" value="<?= e($cai_dat['surcharge_per_guest'] ?? '50000') ?>">
            </div>
            <div class="form-group">
                <label>Bắt đầu phụ thu từ khách thứ</label>
                <!-- Ngưỡng bắt đầu tính phụ thu, mặc định từ khách thứ 2 -->
                <input type="number" name="surcharge_threshold" value="<?= e($cai_dat['surcharge_threshold'] ?? '2') ?>">
            </div>
        </div>

        <!-- ===== PHẦN 3: Thông tin thanh toán (ngân hàng) ===== -->
        <!-- Dùng để hiển thị cho khách hàng khi chuyển khoản -->
        <div class="settings-section">Thông tin thanh toán</div>
        <div class="form-row">
            <div class="form-group">
                <label>Ngân hàng</label>
                <input type="text" name="bank_name" value="<?= e($cai_dat['bank_name'] ?? '') ?>" placeholder="MB Bank">
            </div>
            <div class="form-group">
                <label>Số tài khoản</label>
                <input type="text" name="bank_account" value="<?= e($cai_dat['bank_account'] ?? '') ?>" placeholder="0123456789">
            </div>
        </div>
        <div class="form-row full">
            <div class="form-group">
                <label>Chủ tài khoản</label>
                <input type="text" name="bank_holder" value="<?= e($cai_dat['bank_holder'] ?? '') ?>" placeholder="NGUYEN VAN A">
            </div>
        </div>

        <!-- ===== PHẦN 4: Thông tin liên hệ ===== -->
        <div class="settings-section">Thông tin liên hệ</div>
        <div class="form-row">
            <div class="form-group">
                <label>Số Zalo liên hệ</label>
                <input type="text" name="contact_zalo" value="<?= e($cai_dat['contact_zalo'] ?? '') ?>" placeholder="0399190522">
            </div>
            <div class="form-group">
                <label>Địa chỉ</label>
                <input type="text" name="contact_address" value="<?= e($cai_dat['contact_address'] ?? '') ?>" placeholder="256 Đ. Nguyễn Văn Cừ, Cần Thơ">
            </div>
        </div>

        <!-- Nút submit form -->
        <div style="padding-top:24px;border-top:1px solid rgba(0,0,0,0.06);margin-top:28px;">
            <button type="submit" class="act-btn primary" style="padding:12px 32px;font-size:0.9rem">
                💾 Lưu cài đặt
            </button>
        </div>
    </form>
</div>

<?php
// Include footer admin (đóng layout, JS chung)
include __DIR__ . '/../../includes/admin_footer.php';
?>
