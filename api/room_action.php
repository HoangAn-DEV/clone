<?php
// ============================================================
// File: api/room_action.php
// Dùng để: Xử lý thêm/sửa/xóa phòng từ quản trị viên
// ============================================================

// 1. NHẬP FILE CẦN THIẾT
require_once __DIR__ . '/../includes/auth.php';

// 2. KIỂM TRA QUYỀN ADMIN
// Nếu không phải admin thì dừng script
require_admin();

// 3. LẤY HÀNH ĐỘNG VÀ KẾT NỐI DATABASE
// $_REQUEST = gộp cả $_GET và $_POST (để lấy action từ URL hoặc form)
$hanh_dong = $_REQUEST['action'] ?? '';
$ket_noi = db();

// ============================================================
// THỰC HIỆN HẠ ĐỘ ĐỘNG
// switch = kiểm tra $hanh_dong, nếu khớp case nào thì thực thi
// ============================================================

switch ($hanh_dong) {

    // ================ HÀNH ĐỘNG 1: THÊM PHÒNG MỚI ================
    case 'create':
        
        // Kiểm tra: chỉ chấp nhận POST (form submit)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            break; // Thoát khỏi switch
        }
        
        // LẤY DỮ LIỆU TỪ FORM
        $slug_phong = trim($_POST['slug'] ?? '');
        $tien_to = trim($_POST['prefix'] ?? '');
        $ten_phong = trim($_POST['name'] ?? '');
        $mo_ta = trim($_POST['description'] ?? '');
        
        $gia_sang = (int)($_POST['price_morning'] ?? 0);
        $gia_chieu = (int)($_POST['price_afternoon'] ?? 0);
        $gia_dem = (int)($_POST['price_overnight'] ?? 0);
        
        $max_khach = (int)($_POST['max_guests'] ?? 4);
        $tien_ich = trim($_POST['amenities'] ?? '[]');
        $hinh_anh = trim($_POST['image_url'] ?? '');
        $tro_tu = (int)($_POST['sort_order'] ?? 0);
        
        // KIỂM TRA TRƯỜNG BẮT BUỘC
        if (empty($slug_phong) || empty($ten_phong)) {
            $_SESSION['error'] = 'Vui lòng nhập slug và tên phòng.';
            break;
        }
        
        // CHÈN PHÒNG MỚI VÀO DATABASE
        $cau_lenh = $ket_noi->prepare(
            "INSERT INTO rooms 
             (slug, prefix, name, description, price_morning, price_afternoon,
              price_overnight, max_guests, amenities, image_url, sort_order)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)"
        );
        
        // bind_param() = ứng các ? với giá trị
        // 'ssssiiiissi' = 4 string, 4 integer, 2 string, 1 integer
        $cau_lenh->bind_param(
            'ssssiiiissi',
            $slug_phong,      // s (string)
            $tien_to,         // s
            $ten_phong,       // s
            $mo_ta,           // s
            $gia_sang,        // i (integer)
            $gia_chieu,       // i
            $gia_dem,         // i
            $max_khach,       // i
            $tien_ich,        // s
            $hinh_anh,        // s
            $tro_tu           // i
        );
        
        // execute() = chạy câu INSERT
        if ($cau_lenh->execute()) {
            $_SESSION['success'] = "Đã thêm phòng \"$ten_phong\" thành công.";
        } else {
            // Nếu lỗi (vd: slug bị trùng do UNIQUE constraint)
            $_SESSION['error'] = 'Lỗi: ' . $ket_noi->error;
        }
        
        $cau_lenh->close();
        break;

    // ================ HÀNH ĐỘNG 2: CẬP NHẬT PHÒNG ================
    case 'update':
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            break;
        }
        
        // LẤY DỮ LIỆU TỪ FORM
        $id_phong = (int)($_POST['id'] ?? 0);
        $slug_phong = trim($_POST['slug'] ?? '');
        $tien_to = trim($_POST['prefix'] ?? '');
        $ten_phong = trim($_POST['name'] ?? '');
        $mo_ta = trim($_POST['description'] ?? '');
        
        $gia_sang = (int)($_POST['price_morning'] ?? 0);
        $gia_chieu = (int)($_POST['price_afternoon'] ?? 0);
        $gia_dem = (int)($_POST['price_overnight'] ?? 0);
        
        $max_khach = (int)($_POST['max_guests'] ?? 4);
        $tien_ich = trim($_POST['amenities'] ?? '[]');
        $hinh_anh = trim($_POST['image_url'] ?? '');
        $tro_tu = (int)($_POST['sort_order'] ?? 0);
        
        // isset($_POST['is_active']) = checkbox có được checked không?
        // Checked → gửi value, không checked → không gửi
        // ? = nếu isset (checked) → 1, còn lại → 0
        $con_hoat_dong = isset($_POST['is_active']) ? 1 : 0;
        
        // CẬP NHẬT PHÒNG
        $cau_lenh = $ket_noi->prepare(
            "UPDATE rooms 
             SET slug=?, prefix=?, name=?, description=?,
                 price_morning=?, price_afternoon=?, price_overnight=?,
                 max_guests=?, amenities=?, image_url=?, sort_order=?, is_active=?
             WHERE id=?"
        );
        
        // bind_param() = 'ssssiiiissiii' (12 dấu ? + 1 dấu ? cho WHERE id)
        // Tổng: 13 tham số
        $cau_lenh->bind_param(
            'ssssiiiissiii',
            $slug_phong,      // s
            $tien_to,         // s
            $ten_phong,       // s
            $mo_ta,           // s
            $gia_sang,        // i
            $gia_chieu,       // i
            $gia_dem,         // i
            $max_khach,       // i
            $tien_ich,        // s
            $hinh_anh,        // s
            $tro_tu,          // i
            $con_hoat_dong,   // i
            $id_phong         // i (WHERE id=?)
        );
        
        if ($cau_lenh->execute()) {
            $_SESSION['success'] = "Đã cập nhật phòng \"$ten_phong\".";
        } else {
            $_SESSION['error'] = 'Lỗi: ' . $ket_noi->error;
        }
        
        $cau_lenh->close();
        break;

    // ================ HÀNH ĐỘNG 3: XÓA PHÒNG ================
    case 'delete':
        
        // Lấy id từ URL (?id=5)
        $id_phong = (int)($_GET['id'] ?? 0);
        
        if ($id_phong > 0) {
            // XÓA PHÒNG KHỎI DATABASE
            // DELETE = xóa hàng khỏi bảng
            // Các bookings và booking_slots liên quan cũng bị xóa tự động
            // (nhờ ON DELETE CASCADE trong schema)
            
            $cau_lenh = $ket_noi->prepare("DELETE FROM rooms WHERE id=?");
            $cau_lenh->bind_param('i', $id_phong);
            $cau_lenh->execute();
            $cau_lenh->close();
            
            $_SESSION['success'] = 'Đã xóa phòng.';
        }
        break;

    // ================ LỖI: HÀNH ĐỘNG KHÔNG HỢP LỆ ================
    default:
        $_SESSION['error'] = 'Hành động không tồn tại.';
}

// ============================================================
// QUAY LẠI TRANG QUẢN LÝ PHÒNG
// ============================================================

header('Location: ' . BASE_URL . 'pages/admin/rooms.php');
exit;
