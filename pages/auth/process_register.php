<?php
// ============================================================
// File: pages/auth/process_register.php
// Dùng để: Xử lý logic đăng ký (kiểm tra dữ liệu, hash mật khẩu, lưu DB)
// ============================================================

// 1. NHẬP FILE CẦN THIẾT
require_once __DIR__ . '/../../includes/auth.php';

// ============================================================
// BƯỚC 1: LẤY DỮ LIỆU TỪ FORM
// ============================================================

// trim() = xóa khoảng trắng thừa ở đầu cuối
// ?? '' = nếu không có key thì gán giá trị rỗng
$ho_ten = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$mat_khau = trim($_POST['password'] ?? '');
$mat_khau_nhap_lai = trim($_POST['repassword'] ?? '');
$so_dt = trim($_POST['phone'] ?? '');
$địa_chi = trim($_POST['address'] ?? '');

// ============================================================
// BƯỚC 2: KIỂM TRA DỮ LIỆU HỢP LỆ
// ============================================================

// Kiểm tra các trường bắt buộc (không rỗng)
if (empty($ho_ten)) {
    $_SESSION['error'] = 'Vui lòng nhập họ và tên.';
    header('Location: register.php');
    exit;
}

if (empty($email)) {
    $_SESSION['error'] = 'Vui lòng nhập email.';
    header('Location: register.php');
    exit;
}

if (empty($mat_khau)) {
    $_SESSION['error'] = 'Vui lòng nhập mật khẩu.';
    header('Location: register.php');
    exit;
}

// Kiểm tra: mật khẩu nhập 2 lần phải khớp nhau
// !== = không bằng (kiểm tra cả giá trị lẫn kiểu dữ liệu)
if ($mat_khau !== $mat_khau_nhap_lai) {
    $_SESSION['error'] = 'Mật khẩu nhập lại không khớp.';
    header('Location: register.php');
    exit;
}

// Kiểm tra: mật khẩu phải tối thiểu 6 ký tự
// strlen($mat_khau) = đếm số ký tự trong chuỗi
if (strlen($mat_khau) < 6) {
    $_SESSION['error'] = 'Mật khẩu phải có ít nhất 6 ký tự.';
    header('Location: register.php');
    exit;
}

// Kiểm tra: email phải đúng định dạng
// filter_var($email, FILTER_VALIDATE_EMAIL) = kiểm tra email hợp lệ
// Trả về email nếu hợp lệ, FALSE nếu không hợp lệ
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'Email không đúng định dạng.';
    header('Location: register.php');
    exit;
}

// ============================================================
// BƯỚC 3: KIỂM TRA EMAIL ĐÃ TỒN TẠI CHƯA
// ============================================================

$ket_noi = db();

// Chuẩn bị câu SQL kiểm tra xem email này đã có ai dùng chưa
$cau_lenh_kiem_tra = $ket_noi->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");

// bind_param('s', $email) = thay dấu ? bằng giá trị $email
// 's' = string
$cau_lenh_kiem_tra->bind_param('s', $email);

// execute() = chạy câu SQL
$cau_lenh_kiem_tra->execute();

// store_result() = lưu kết quả để có thể dùng num_rows
$cau_lenh_kiem_tra->store_result();

// num_rows = số hàng được trả về
// Nếu num_rows > 0 = có kết quả = email này đã được dùng
if ($cau_lenh_kiem_tra->num_rows > 0) {
    $cau_lenh_kiem_tra->close();
    $_SESSION['error'] = 'Email này đã được đăng ký.';
    header('Location: register.php');
    exit;
}

$cau_lenh_kiem_tra->close();

// ============================================================
// BƯỚC 4: MÃ HÓA MẬT KHẨU
// ============================================================

// password_hash($mat_khau, PASSWORD_DEFAULT)
// - Tham số 1: mật khẩu gốc (văn bản)
// - Tham số 2: thuật toán (PASSWORD_DEFAULT = bcrypt, an toàn nhất)
// - Trả về: chuỗi hash dài ~60 ký tự
// - TẠI SAO MÃ HÓA?
//   → Nếu database bị leak, hacker không thể lấy mật khẩu gốc
//   → Hash không giải mã ngược được (one-way encryption)
// - VD: 'admin123' → '$2y$10$xxxxxxxxxxxxxxxxxxxxxxxxxxx'

$mat_khau_hash = password_hash($mat_khau, PASSWORD_DEFAULT);

// Mặc định user mới có vai trò là 'user' (không phải admin)
$vai_tro = 'user';

// ============================================================
// BƯỚC 5: THÊM USER MỚI VÀO DATABASE
// ============================================================

// Chuẩn bị câu SQL để thêm user
$cau_lenh_them = $ket_noi->prepare(
    "INSERT INTO users (name, email, password, phone, address, role) VALUES (?,?,?,?,?,?)"
);

// bind_param('ssssss', ...) = 6 tham số, tất cả là string
// Thứ tự: name, email, password, phone, address, role
$cau_lenh_them->bind_param(
    'ssssss',
    $ho_ten,           // name
    $email,            // email
    $mat_khau_hash,    // password (đã mã hóa)
    $so_dt,            // phone
    $địa_chi,          // address
    $vai_tro           // role
);

// execute() = chạy câu INSERT
// Trả về TRUE nếu thành công, FALSE nếu lỗi
if ($cau_lenh_them->execute()) {
    // Thêm thành công
    $cau_lenh_them->close();
    
    // Lưu thông báo thành công vào session
    $_SESSION['success'] = 'Đăng ký thành công! Vui lòng đăng nhập.';
    
    // Chuyển hướng tới trang login
    header('Location: login.php');
} else {
    // Thêm thất bại (có lỗi gì đó)
    $cau_lenh_them->close();
    
    $_SESSION['error'] = 'Đăng ký thất bại. Vui lòng thử lại.';
    header('Location: register.php');
}

exit;
