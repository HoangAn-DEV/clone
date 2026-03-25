<?php
// ============================================================
// File: api/cancel_request.php
// Dùng để: Khách hàng gửi yêu cầu hủy đơn đặt phòng
// ============================================================

// 1. NHẬP FILE CẦN THIẾT
require_once __DIR__ . '/../includes/auth.php';

// 2. PHẢI ĐĂNG NHẬP MỚI DÙNG ĐƯỢC
require_login();

// 3. LẤY ID ĐƠN TỪ URL
// VD: cancel_request.php?id=5
$booking_id = (int)($_GET['id'] ?? 0);

// 4. KIỂM TRA ID CÓ HỢP LỆ KHÔNG
if ($booking_id <= 0) {
    $_SESSION['error'] = 'ID đơn không hợp lệ.';
    header('Location: ' . BASE_URL . 'pages/user/my_bookings.php');
    exit;
}

// 5. KẾT NỐI DATABASE
$ket_noi = db();

// 6. LẤY THÔNG TIN ĐƠN ĐẶT PHÒNG
$cau_lenh = $ket_noi->prepare("SELECT * FROM bookings WHERE id=? AND user_id=?");
$id_user = $_SESSION['user_id'];
$cau_lenh->bind_param('ii', $booking_id, $id_user);
$cau_lenh->execute();
$don_dat = $cau_lenh->get_result()->fetch_assoc();
$cau_lenh->close();

// 7. KIỂM TRA: ĐƠN CÓ TỒN TẠI VÀ THUỘC VỀ USER NÀY KHÔNG?
if (!$don_dat) {
    $_SESSION['error'] = 'Không tìm thấy đơn đặt phòng.';
    header('Location: ' . BASE_URL . 'pages/user/my_bookings.php');
    exit;
}

// 8. KIỂM TRA: CHỈ CHO PHÉP YÊU CẦU HỦY NẾU ĐƠN ĐANG Ở TRẠNG THÁI HỢP LỆ
// Chỉ đơn "chờ xác nhận" hoặc "đã thanh toán" mới được yêu cầu hủy
$trang_thai_cho_phep = ['cho_xac_nhan', 'da_thanh_toan'];
if (!in_array($don_dat['trang_thai'], $trang_thai_cho_phep)) {
    $_SESSION['error'] = 'Đơn này không thể yêu cầu hủy.';
    header('Location: ' . BASE_URL . 'pages/user/my_bookings.php');
    exit;
}

// 9. CẬP NHẬT TRẠNG THÁI THÀNH "YÊU CẦU HỦY"
$cau_lenh_2 = $ket_noi->prepare("UPDATE bookings SET trang_thai='yeu_cau_huy' WHERE id=?");
$cau_lenh_2->bind_param('i', $booking_id);
$cau_lenh_2->execute();
$cau_lenh_2->close();

// 10. THÔNG BÁO THÀNH CÔNG
$_SESSION['success'] = "Đã gửi yêu cầu hủy đơn #$booking_id. Vui lòng chờ admin xác nhận.";

// 11. QUAY LẠI TRANG LỊCH SỬ
header('Location: ' . BASE_URL . 'pages/user/my_bookings.php');
exit;
