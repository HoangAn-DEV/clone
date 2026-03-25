<?php
// ============================================================
// File: api/booking_action.php
// Dùng để: Xử lý các hành động với đơn đặt phòng (duyệt, hủy, xóa)
// ============================================================

// 1. NHẬP CÁC FILE PHỤ CẦN
// auth.php chứa hàm require_admin(), db(), BASE_URL
require_once __DIR__ . '/../includes/auth.php';

// 2. KIỂM TRA QUYỀN ADMIN
// Nếu không phải admin, chương trình sẽ dừng ở đây
require_admin();

// 3. LẤY DỮ LIỆU TỪ URL
// Ví dụ: booking_action.php?action=approve&id=5
$hanh_dong = $_GET['action'] ?? '';  // Hành động: approve, cancel, delete
$booking_id = (int)($_GET['id'] ?? 0); // ID đơn đặt phòng

// 4. KIỂM TRA DỮ LIỆU CÓ HỢP LỆ KHÔNG
$danh_sach_hanh_dong_hop_le = ['approve', 'cancel', 'delete', 'approve_cancel', 'reject_cancel'];
$co_loi = false;

if ($booking_id <= 0) {
    // ID không hợp lệ
    $_SESSION['error'] = 'ID đơn không hợp lệ.';
    $co_loi = true;
}

if (!in_array($hanh_dong, $danh_sach_hanh_dong_hop_le)) {
    // Hành động không tồn tại
    $_SESSION['error'] = 'Hành động không tồn tại.';
    $co_loi = true;
}

// Nếu có lỗi, quay lại trang quản lý
if ($co_loi) {
    header('Location: ' . BASE_URL . 'pages/admin/bookings.php');
    exit;
}

// 5. KẾT NỐI DATABASE
$ket_noi = db();

// ============================================================
// HÀM PHỤ TRỢ: XÓA FILE CCCD
// ============================================================
function xoa_file_cccd($ket_noi, $booking_id) {
    // Bước 1: Lấy tên file từ database
    $sql = "SELECT cccd_truoc, cccd_sau FROM bookings WHERE id=? LIMIT 1";
    $cau_lenh = $ket_noi->prepare($sql);
    $cau_lenh->bind_param('i', $booking_id);
    $cau_lenh->execute();
    $ket_qua = $cau_lenh->get_result();
    $dong_du_lieu = $ket_qua->fetch_assoc();
    $cau_lenh->close();
    
    // Bước 2: Nếu không có dủ liệu, thoát hàm
    if (!$dong_du_lieu) {
        return;
    }
    
    // Bước 3: Xóa file trên ổ cứng
    $thu_muc_goc = __DIR__ . '/../'; // Thư mục chính của project
    
    // Xóa ảnh CCCD mặt trước (nếu có)
    if (!empty($dong_du_lieu['cccd_truoc'])) {
        $duong_dan_file = $thu_muc_goc . $dong_du_lieu['cccd_truoc'];
        if (file_exists($duong_dan_file)) {
            unlink($duong_dan_file); // Xóa file
        }
    }
    
    // Xóa ảnh CCCD mặt sau (nếu có)
    if (!empty($dong_du_lieu['cccd_sau'])) {
        $duong_dan_file = $thu_muc_goc . $dong_du_lieu['cccd_sau'];
        if (file_exists($duong_dan_file)) {
            unlink($duong_dan_file); // Xóa file
        }
    }
}

// ============================================================
// THỰC HIỆN HÀNH ĐỘNG TƯƠNG ỨNG
// ============================================================

if ($hanh_dong == 'approve') {
    // ---- HÀNH ĐỘNG 1: DUYỆT ĐƠN ----
    
    $sql = "UPDATE bookings SET trang_thai='da_thanh_toan' WHERE id=?";
    $cau_lenh = $ket_noi->prepare($sql);
    $cau_lenh->bind_param('i', $booking_id);
    $cau_lenh->execute();
    $cau_lenh->close();
    
    $_SESSION['success'] = "Đã duyệt đơn #$booking_id thành công.";
}

else if ($hanh_dong == 'cancel') {
    // ---- HÀNH ĐỘNG 2: HỦY ĐƠN ----
    
    // Bước 1: Xóa file CCCD
    xoa_file_cccd($ket_noi, $booking_id);
    
    // Bước 2: Bắt đầu transaction (để lưu 2 thao tác cùng lúc)
    $ket_noi->begin_transaction();
    
    try {
        // Thao tác 1: Cập nhật trạng thái đơn thành "đã hủy"
        $sql_1 = "UPDATE bookings SET trang_thai='da_huy' WHERE id=?";
        $cau_lenh_1 = $ket_noi->prepare($sql_1);
        $cau_lenh_1->bind_param('i', $booking_id);
        $cau_lenh_1->execute();
        $cau_lenh_1->close();
        
        // Thao tác 2: Xóa tất cả slot của đơn này để giải phóng lịch
        $sql_2 = "DELETE FROM booking_slots WHERE booking_id=?";
        $cau_lenh_2 = $ket_noi->prepare($sql_2);
        $cau_lenh_2->bind_param('i', $booking_id);
        $cau_lenh_2->execute();
        $cau_lenh_2->close();
        
        // Nếu không có lỗi, lưu cả 2 thao tác
        $ket_noi->commit();
        $_SESSION['success'] = "Đã hủy đơn #$booking_id.";
        
    } catch (Exception $loi) {
        // Nếu có lỗi, hoàn tác cả 2 thao tác
        $ket_noi->rollback();
        $_SESSION['error'] = 'Lỗi khi hủy đơn: ' . $loi->getMessage();
    }
}

else if ($hanh_dong == 'approve_cancel') {
    // ---- HÀNH ĐỘNG: ADMIN CHẤP NHẬN YÊU CẦU HỦY ----
    // Giống hành động cancel nhưng chỉ áp dụng cho đơn có trạng thái 'yeu_cau_huy'

    // Bước 1: Xóa file CCCD
    xoa_file_cccd($ket_noi, $booking_id);

    // Bước 2: Transaction — cập nhật trạng thái + xóa slot
    $ket_noi->begin_transaction();

    try {
        // Cập nhật trạng thái thành "đã hủy"
        $sql_1 = "UPDATE bookings SET trang_thai='da_huy' WHERE id=? AND trang_thai='yeu_cau_huy'";
        $cau_lenh_1 = $ket_noi->prepare($sql_1);
        $cau_lenh_1->bind_param('i', $booking_id);
        $cau_lenh_1->execute();
        $cau_lenh_1->close();

        // Xóa slot để giải phóng lịch
        $sql_2 = "DELETE FROM booking_slots WHERE booking_id=?";
        $cau_lenh_2 = $ket_noi->prepare($sql_2);
        $cau_lenh_2->bind_param('i', $booking_id);
        $cau_lenh_2->execute();
        $cau_lenh_2->close();

        $ket_noi->commit();
        $_SESSION['success'] = "Đã chấp nhận yêu cầu hủy đơn #$booking_id.";

    } catch (Exception $loi) {
        $ket_noi->rollback();
        $_SESSION['error'] = 'Lỗi khi hủy đơn: ' . $loi->getMessage();
    }
}

else if ($hanh_dong == 'reject_cancel') {
    // ---- HÀNH ĐỘNG: ADMIN TỪ CHỐI YÊU CẦU HỦY ----
    // Đưa đơn về trạng thái trước đó (da_thanh_toan hoặc cho_xac_nhan)
    // Mặc định chuyển về 'da_thanh_toan' vì thường đơn đã TT mới yêu cầu hủy

    $sql = "UPDATE bookings SET trang_thai='da_thanh_toan' WHERE id=? AND trang_thai='yeu_cau_huy'";
    $cau_lenh = $ket_noi->prepare($sql);
    $cau_lenh->bind_param('i', $booking_id);
    $cau_lenh->execute();
    $cau_lenh->close();

    $_SESSION['success'] = "Đã từ chối yêu cầu hủy đơn #$booking_id. Đơn được giữ nguyên.";
}

else if ($hanh_dong == 'delete') {
    // ---- HÀNH ĐỘNG 3: XÓA ĐƠN ----
    
    // Bước 1: Xóa file CCCD
    xoa_file_cccd($ket_noi, $booking_id);
    
    // Bước 2: Xóa đơn khỏi database
    $sql = "DELETE FROM bookings WHERE id=?";
    $cau_lenh = $ket_noi->prepare($sql);
    $cau_lenh->bind_param('i', $booking_id);
    $cau_lenh->execute();
    $cau_lenh->close();
    
    $_SESSION['success'] = "Đã xóa đơn #$booking_id.";
}

// ============================================================
// QUAY LẠI TRANG QUẢN LÝ
// ============================================================
header('Location: ' . BASE_URL . 'pages/admin/bookings.php');
exit;
