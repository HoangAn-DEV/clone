<?php
// ============================================================
// File: api/process_booking.php
// Dùng để: Xử lý việc đặt phòng (kiểm tra dữ liệu, tính tiền, lưu vào DB)
// ============================================================

// 1. NHẬP FILE PHỤ CẦN
require_once __DIR__ . '/../includes/auth.php';

// 2. KIỂM TRA PHƯƠNG THỨC YÊU CẦU
// Chỉ chấp nhận POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL);
    exit;
}

// 3. THIẾT LẬP ĐƯỜNG DẪN VÀ HỀ SỐ
$thu_muc_cccd = __DIR__ . '/../uploads/cccd/';
$phi_them_moi_khach = 50000;  // Phí thêm cho khách thứ 3 trở lên
$nguong_su_dung_phi = 2;       // Bắt đầu tính phí từ khách thứ 3

// ============================================================
// HÀM PHỤ TRỢ: KIỂM TRA VÀ UPLOAD ẢNH CCCD
// ============================================================
function upload_anh_cccd($ten_field, $booking_id, $vi_tri, $thu_muc_dich) {
    // Bước 1: Kiểm tra file có được upload không
    if (!isset($_FILES[$ten_field]) || $_FILES[$ten_field]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    
    // Bước 2: Lấy thông tin file
    $file = $_FILES[$ten_field];
    
    // Bước 3: Kiểm tra loại file
    $cac_loai_cho_phep = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $loai_file = mime_content_type($file['tmp_name']);
    
    if (!in_array($loai_file, $cac_loai_cho_phep)) {
        return null; // File không phải ảnh
    }
    
    // Bước 4: Kiểm tra kích thước (tối đa 5MB)
    $kich_thuoc_toi_da = 5 * 1024 * 1024;
    if ($file['size'] > $kich_thuoc_toi_da) {
        return null; // File quá nặng
    }
    
    // Bước 5: Xác định đuôi file
    $bang_anh_xa = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp'
    ];
    $duoi = $bang_anh_xa[$loai_file] ?? 'jpg';
    
    // Bước 6: Tạo tên file
    $ten_file = 'cccd-' . $booking_id . '-' . $vi_tri . '.' . $duoi;
    $duong_dan_dich = $thu_muc_dich . $ten_file;
    
    // Bước 7: Di chuyển file từ thư mục tạm sang thư mục upload
    if (!move_uploaded_file($file['tmp_name'], $duong_dan_dich)) {
        return null; // Lỗi khi di chuyển
    }
    
    // Trả về đường dẫn tương đối để lưu vào DB
    return 'uploads/cccd/' . $ten_file;
}

// ============================================================
// BƯỚC 1: LẤY DỮ LIỆU TỪ FORM
// ============================================================

// Lấy thông tin phòng
$ma_phong = (int)($_POST['room_id'] ?? 0);
$slug_phong = trim($_POST['room_slug'] ?? '');
$ten_phong = trim($_POST['room_name'] ?? '');

// Lấy thông tin khách hàng
$ho_ten = trim($_POST['ho_ten'] ?? '');
$so_dien_thoai = trim($_POST['so_dt'] ?? '');
$email = trim($_POST['email'] ?? '');
$so_khach = (int)($_POST['so_khach'] ?? 2);

// Đảm bảo số khách từ 1 đến 4
if ($so_khach < 1) {
    $so_khach = 1;
}
if ($so_khach > 4) {
    $so_khach = 4;
}

// Lấy các ca được chọn (sang, chiều, đêm)
$ca_sang_chon = [];
$ca_chieu_chon = [];
$ca_dem_chon = [];

// Hàm kiểm tra slot code hợp lệ
function kiem_tra_slot_hop_le($gia_tri) {
    if (!is_string($gia_tri)) {
        return false;
    }
    // Kiểm tra định dạng: chỉ chứa chữ cái, số, gạch ngang
    return preg_match('/^[a-z0-9\-]+$/', $gia_tri) === 1;
}

// Kiểm tra và lọc ca sáng
if (isset($_POST['ca_sang']) && is_array($_POST['ca_sang'])) {
    foreach ($_POST['ca_sang'] as $slot) {
        if (kiem_tra_slot_hop_le($slot)) {
            $ca_sang_chon[] = $slot;
        }
    }
}

// Kiểm tra và lọc ca chiều
if (isset($_POST['ca_chieu']) && is_array($_POST['ca_chieu'])) {
    foreach ($_POST['ca_chieu'] as $slot) {
        if (kiem_tra_slot_hop_le($slot)) {
            $ca_chieu_chon[] = $slot;
        }
    }
}

// Kiểm tra và lọc ca đêm
if (isset($_POST['ca_dem']) && is_array($_POST['ca_dem'])) {
    foreach ($_POST['ca_dem'] as $slot) {
        if (kiem_tra_slot_hop_le($slot)) {
            $ca_dem_chon[] = $slot;
        }
    }
}

// Tính tổng số ca
$so_ca_sang = count($ca_sang_chon);
$so_ca_chieu = count($ca_chieu_chon);
$so_ca_dem = count($ca_dem_chon);
$tong_so_ca = $so_ca_sang + $so_ca_chieu + $so_ca_dem;

// ============================================================
// BƯỚC 2: KIỂM TRA DỮ LIỆU HỢP LỆ
// ============================================================

$danh_sach_loi = []; // Mảng chứa các lỗi (nếu có)

// Kiểm tra họ và tên
if (empty($ho_ten)) {
    $danh_sach_loi[] = 'Vui lòng nhập họ và tên.';
}

// Kiểm tra số điện thoại
if (empty($so_dien_thoai)) {
    $danh_sach_loi[] = 'Vui lòng nhập số điện thoại.';
} else {
    // Lấy chỉ số, bỏ ký tự khác
    $chu_so_dt = preg_replace('/\D/', '', $so_dien_thoai);
    // Số điện thoại Việt: 9-11 chữ số
    if (!preg_match('/^[0-9]{9,11}$/', $chu_so_dt)) {
        $danh_sach_loi[] = 'Số điện thoại không hợp lệ (cần 9-11 chữ số).';
    }
}

// Kiểm tra email (nếu được nhập)
if (!empty($email)) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $danh_sach_loi[] = 'Địa chỉ email không đúng định dạng.';
    }
}

// Kiểm tra chọn ít nhất 1 ca
if ($tong_so_ca === 0 || $tong_so_ca > 21) {
    $danh_sach_loi[] = 'Bạn cần chọn ít nhất 1 khung giờ.';
}

// Kiểm tra nhất trí điều khoản độ tuổi
if (!isset($_POST['xac_nhan_tuoi']) || empty($_POST['xac_nhan_tuoi'])) {
    $danh_sach_loi[] = 'Bạn cần xác nhận điều khoản về độ tuổi.';
}

// Kiểm tra ảnh CCCD mặt trước
$cccd_truoc_co_upload = isset($_FILES['cccd_truoc']) && 
                        $_FILES['cccd_truoc']['error'] === UPLOAD_ERR_OK && 
                        $_FILES['cccd_truoc']['size'] > 0;

if (!$cccd_truoc_co_upload) {
    $danh_sach_loi[] = 'Vui lòng tải lên ảnh CCCD mặt trước.';
}

// Kiểm tra ảnh CCCD mặt sau
$cccd_sau_co_upload = isset($_FILES['cccd_sau']) && 
                      $_FILES['cccd_sau']['error'] === UPLOAD_ERR_OK && 
                      $_FILES['cccd_sau']['size'] > 0;

if (!$cccd_sau_co_upload) {
    $danh_sach_loi[] = 'Vui lòng tải lên ảnh CCCD mặt sau.';
}

// Kiểm tra phòng tồn tại trong database
$ket_noi = db();
$cau_lenh_room = $ket_noi->prepare("SELECT * FROM rooms WHERE id = ? AND is_active = 1 LIMIT 1");
$cau_lenh_room->bind_param('i', $ma_phong);
$cau_lenh_room->execute();
$du_lieu_phong = $cau_lenh_room->get_result()->fetch_assoc();
$cau_lenh_room->close();

if (!$du_lieu_phong) {
    $danh_sach_loi[] = 'Phòng được chọn không tồn tại.';
}

// ---- NẾU CÓ LỖI → QUAY LẠI TRANG TRƯỚC ----
if (!empty($danh_sach_loi)) {
    $_SESSION['booking_errors'] = $danh_sach_loi;
    header('Location: ' . BASE_URL . 'pages/user/booking_result.php?status=error');
    exit;
}

// ============================================================
// BƯỚC 3: TÍNH TIỀN
// ============================================================

// Tính tiền từng ca
$tien_ca_sang = $so_ca_sang * $du_lieu_phong['price_morning'];      // Giá sáng
$tien_ca_chieu = $so_ca_chieu * $du_lieu_phong['price_afternoon'];  // Giá chiều
$tien_ca_dem = $so_ca_dem * $du_lieu_phong['price_overnight'];      // Giá đêm

// Tổng tiền phòng
$tong_tien_phong = $tien_ca_sang + $tien_ca_chieu + $tien_ca_dem;

// Tính phí thêm (nếu số khách > 2)
$phi_them = 0;
if ($so_khach > $nguong_su_dung_phi) {
    $so_khach_them = $so_khach - $nguong_su_dung_phi;
    $phi_them = $so_khach_them * $phi_them_moi_khach;
}

// Tổng tiền cuối cùng
$tong_tien_cuoi = $tong_tien_phong + $phi_them;

// ============================================================
// BƯỚC 4: LƯU VÀO DATABASE (CÓ TRANSACTION)
// ============================================================

$ket_noi->begin_transaction(); // Bắt đầu giao dịch

try {
    // --- BƯỚC 4A: LƯU THÔNG TIN ĐẶT PHÒNG ---
    $user_id = $_SESSION['user_id'] ?? null;
    
    $cau_lenh_them = $ket_noi->prepare(
        "INSERT INTO bookings
         (user_id, room_id, room_slug, room_name, ho_ten, so_dt, email, so_khach,
          tien_sang, tien_chieu, tien_dem, phu_thu, tong_cuoi)
         VALUES (?,?,?,?,?,?,?,?, ?,?,?,?,?)"
    );
    
    $cau_lenh_them->bind_param(
        'iisssssiiiiii',
        $user_id,
        $ma_phong,
        $slug_phong,
        $ten_phong,
        $ho_ten,
        $so_dien_thoai,
        $email,
        $so_khach,
        $tien_ca_sang,
        $tien_ca_chieu,
        $tien_ca_dem,
        $phi_them,
        $tong_tien_cuoi
    );
    
    $cau_lenh_them->execute();
    $id_dat_phong = (int)$ket_noi->insert_id; // Lấy ID mới được tạo
    $cau_lenh_them->close();
    
    // --- BƯỚC 4B: UPLOAD ẢNH CCCD ---
    $duong_dan_cccd_truoc = upload_anh_cccd('cccd_truoc', $id_dat_phong, 'truoc', $thu_muc_cccd);
    $duong_dan_cccd_sau = upload_anh_cccd('cccd_sau', $id_dat_phong, 'sau', $thu_muc_cccd);
    
    // Nếu upload thành công, lưu đường dẫn vào database
    if ($duong_dan_cccd_truoc || $duong_dan_cccd_sau) {
        $cau_lenh_cccd = $ket_noi->prepare("UPDATE bookings SET cccd_truoc=?, cccd_sau=? WHERE id=?");
        $cau_lenh_cccd->bind_param('ssi', $duong_dan_cccd_truoc, $duong_dan_cccd_sau, $id_dat_phong);
        $cau_lenh_cccd->execute();
        $cau_lenh_cccd->close();
    }
    
    // --- BƯỚC 4C: KIỂM TRA TRÙNG LỊCH ---
    $cau_lenh_kiem_tra = $ket_noi->prepare(
        "SELECT id FROM booking_slots
         WHERE room_slug = ? AND loai_ca = ? AND col_ngay = ? LIMIT 1"
    );
    
    // Khai báo mảng: loại ca => danh sách slot
    $cac_loai_ca = [
        'sang'  => $ca_sang_chon,
        'chieu' => $ca_chieu_chon,
        'dem'   => $ca_dem_chon,
    ];
    
    // Kiểm tra từng slot
    foreach ($cac_loai_ca as $loai_ca => $danh_sach_slot) {
        foreach ($danh_sach_slot as $ma_slot) {
            // Lấy số ngày từ cuối slot (ví dụ: "slot-1" → ngày 1)
            $so_ngay = (int)substr($ma_slot, -1);
            
            $cau_lenh_kiem_tra->bind_param("ssi", $slug_phong, $loai_ca, $so_ngay);
            $cau_lenh_kiem_tra->execute();
            $ket_qua = $cau_lenh_kiem_tra->get_result();
            
            if ($ket_qua->num_rows > 0) {
                // Có ai đó đã đặt ca này rồi
                throw new Exception("Ca $loai_ca - ngày $so_ngay đã có người đặt. Vui lòng chọn ca khác.");
            }
        }
    }
    $cau_lenh_kiem_tra->close();
    
    // --- BƯỚC 4D: THÊM CÁC SLOT VÀO BẢNG booking_slots ---
    $cau_lenh_them_slot = $ket_noi->prepare(
        "INSERT INTO booking_slots (booking_id, room_id, room_slug, loai_ca, col_ngay, slot_code)
         VALUES (?,?,?,?,?,?)"
    );
    
    foreach ($cac_loai_ca as $loai_ca => $danh_sach_slot) {
        foreach ($danh_sach_slot as $ma_slot) {
            $so_ngay = (int)substr($ma_slot, -1);
            
            $cau_lenh_them_slot->bind_param(
                'iissis',
                $id_dat_phong,
                $ma_phong,
                $slug_phong,
                $loai_ca,
                $so_ngay,
                $ma_slot
            );
            $cau_lenh_them_slot->execute();
        }
    }
    $cau_lenh_them_slot->close();
    
    // --- BƯỚC 4E: LƯU GD THÀNH CÔNG ---
    $ket_noi->commit(); // Lưu tất cả các thay đổi
    
    // Lưu thông tin kết quả để hiển thị trên trang xác nhận
    $_SESSION['booking_result'] = [
        'booking_id' => $id_dat_phong,
        'created_at' => date('d/m/Y H:i:s'),
        'room'       => $du_lieu_phong,
        'ho_ten'     => $ho_ten,
        'so_dt'      => $so_dien_thoai,
        'email'      => $email,
        'so_khach'   => $so_khach,
        'ca_sang'    => $ca_sang_chon,
        'ca_chieu'   => $ca_chieu_chon,
        'ca_dem'     => $ca_dem_chon,
        'tien_sang'  => $tien_ca_sang,
        'tien_chieu' => $tien_ca_chieu,
        'tien_dem'   => $tien_ca_dem,
        'phu_thu'    => $phi_them,
        'tong_cuoi'  => $tong_tien_cuoi,
    ];
    
    // Chuyển hướng tới trang xác nhận
    header('Location: ' . BASE_URL . 'pages/user/booking_result.php?status=success');
    exit;
    
} catch (Exception $loi) {
    // Nếu có lỗi, hoàn tác tất cả
    $ket_noi->rollback();
    
    // Ghi lỗi vào file log
    error_log('[Booking] Lỗi: ' . $loi->getMessage());
    
    $_SESSION['booking_errors'] = [$loi->getMessage()];
    header('Location: ' . BASE_URL . 'pages/user/booking_result.php?status=error');
    exit;
}
