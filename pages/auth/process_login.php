<?php
// ============================================================
// File: pages/auth/process_login.php
// Dùng để: Xử lý logic đăng nhập (kiểm tra email, mật khẩu, lưu session)
// ============================================================

// 1. NHẬP FILE CẦN THIẾT
// auth.php chứa hàm db(), BASE_URL, và session
require_once __DIR__ . '/../../includes/auth.php';

// 2. LẤY DỮ LIỆU TỪ FORM
// trim() = loại bỏ khoảng trắng ở đầu và cuối
// ?? '' = nếu không có value thì gán chuỗi rỗng
$email = trim($_POST['email'] ?? '');
$mat_khau = trim($_POST['password'] ?? '');

// 3. KIỂM TRA DỮ LIỆU CÓ RỖ KHÔNG
if (empty($email) || empty($mat_khau)) {
    $_SESSION['error'] = 'Vui lòng nhập đầy đủ email và mật khẩu.';
    header('Location: login.php');
    exit;
}

// ============================================================
// BƯỚC 1: TÌM USER TRONG DATABASE BẰNG EMAIL
// ============================================================

// prepare() = chuẩn bị câu SQL với dấu ? trống
// Tại sao dùng prepare()?
//   - Chống SQL Injection (hacker không thể chèn mã SQL qua input)
//   - VD: nếu dùng WHERE email='$email', hacker nhập ' OR 1=1 -- là hack được
//   - Dùng prepare() + bind_param() thì safe 100%

$cau_lenh = db()->prepare("SELECT id, name, password, role FROM users WHERE email = ? LIMIT 1");

// bind_param('s', $email) = thay dấu ? bằng $email
// 's' = string, 'i' = integer, 'd' = double, 'b' = blob
$cau_lenh->bind_param('s', $email);

// execute() = chạy câu SQL
$cau_lenh->execute();

// Lấy kết quả từ query (fetch_assoc() = trả về mảng với tên cột làm khóa)
$du_lieu_user = $cau_lenh->get_result()->fetch_assoc();

// Đóng prepared statement để giải phóng bộ nhớ
$cau_lenh->close();

// Kiểm tra: tìm thấy user không?
if (!$du_lieu_user) {
    // Không tìm thấy user nào có email này
    $_SESSION['error'] = 'Email không tồn tại trong hệ thống.';
    header('Location: login.php');
    exit;
}

// ============================================================
// BƯỚC 2: SO SÁNH MẬT KHẨU
// ============================================================

// password_verify($mat_khau_goc, $mat_khau_hash)
// - Tham số 1: mật khẩu người dùng vừa nhập
// - Tham số 2: mật khẩu đã mã hóa lưu trong DB
// - Trả về TRUE nếu khớp, FALSE nếu không khớp

// LƯU Ý: Trong database, mật khẩu KHÔNG lưu nguyên gốc mà lưu dạng hash
// Ví dụ: 'admin123' không lưu mà lưu '$2y$10$ABCxyz....' (chuỗi ~60 ký tự)
// Tại sao? → Nếu database bị leak vẫn an toàn (hash không giải mã ngược được)

if (!password_verify($mat_khau, $du_lieu_user['password'])) {
    // Mật khẩu người dùng nhập không khớp với hash trong DB
    $_SESSION['error'] = 'Mật khẩu không chính xác.';
    header('Location: login.php');
    exit;
}

// ============================================================
// BƯỚC 3: ĐĂNG NHẬP THÀNH CÔNG → LƯU SESSION
// ============================================================

// session_regenerate_id(true) = tạo session ID mới
// Tác dụng: chống session fixation attack (một kiểu hack)
session_regenerate_id(true);

// Lưu thông tin user vào $_SESSION
// $_SESSION là mảng toàn cục, lưu thông tin người dùng
// Các trang khác kiểm tra $_SESSION['user_id'] có tồn tại thì biết user đã đăng nhập

$_SESSION['user_id'] = $du_lieu_user['id'];       // ID user (con số)
$_SESSION['user_name'] = $du_lieu_user['name'];   // Tên hiển thị
$_SESSION['role'] = $du_lieu_user['role'];        // Quyền: 'admin' hoặc 'user'

// ============================================================
// BƯỚC 4: CHUYỂN HƯỚNG TRANG TỰA THEO QUYỀN
// ============================================================

if ($du_lieu_user['role'] === 'admin') {
    // USER là admin → đành trang dashboard quản trị
    header('Location: ' . BASE_URL . 'pages/admin/dashboard.php');
} else {
    // USER thường → về trang chủ/ homestay listing
    header('Location: ' . BASE_URL);
}

exit;
