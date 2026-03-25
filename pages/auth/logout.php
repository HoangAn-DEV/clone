<?php
/**
 * ============================================================
 * pages/auth/logout.php — Đăng xuất
 * ============================================================
 * Khi user bấm nút "Đăng xuất" → chạy file này.
 * 
 * Công với hoạt động:
 * 1. Gọi session_start() → bắt đầu session (cần để hủy)
 * 2. Nạp config.php → lấy hằng BASE_URL
 * 3. Gọi session_destroy() → xóa toàn bộ data session
 *    (user_id, user_name, role... tất cả mất)
 * 4. Redirect về trang đăng nhập
 */

// ============================================================
// BƯỚC 1: KHỞI ĐỘNG SESSION
// ============================================================
// PHẢI gọi session_start() trước khi destroy()
// Nếu không start, sẽ không có session để hủy
session_start();

// ============================================================
// BƯỚC 2: NẠP CONFIG ĐỂ LẤY HẰNG BASE_URL
// ============================================================
// BASE_URL là đường dẫn gốc của website
// VD: BASE_URL = 'http://localhost/homestay/'
require_once __DIR__ . '/../../includes/config.php';

// ============================================================
// BƯỚC 3: HỦY SESSION (XÓA TẤT CẢ DỮ LIỆU ĐĂNG NHẬP)
// ============================================================
// session_destroy() xóa:
//   - $_SESSION['user_id']
//   - $_SESSION['user_name']
//   - $_SESSION['user_role']
//   - ... tất cả các biến session
// User bây giờ coi như chưa đăng nhập
session_destroy();

// ============================================================
// BƯỚC 4: CHUYỂN HƯỚNG VỀ TRANG ĐĂNG NHẬP
// ============================================================
// Dùng header() để redirect (phải gọi trước khi output HTML)
header('Location: ' . BASE_URL . 'pages/auth/login.php');

// exit = dừng script tại đây (không chạy code phía dưới)
exit;
