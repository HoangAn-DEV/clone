<?php
// ============================================================
// File: pages/admin/users.php
// Dùng để: Trang quản lý người dùng (cấp/hạ quyền, xóa tài khoản)
// ============================================================

// 1. NHẬP FILE CẦN THIẾT
require_once __DIR__ . '/../../includes/auth.php';

// 2. KẾT NỐI DATABASE
$ket_noi = db();

// ============================================================
// BƯỚC 1: XỬ LÝ HÀNH ĐỘNG (cấp admin, hạ user, xóa)
// ============================================================

// Kiểm tra: URL có action và id không?
// VD: users.php?action=make_admin&id=5
if (isset($_GET['action'], $_GET['id'])) {
    
    // Lấy ID user cần thao tác, ép kiểu int để chống injection
    $id_user_can_thaoc = (int)$_GET['id'];
    
    // Lấy hành động (make_admin, make_user, delete)
    $hanh_dong = $_GET['action'];
    
    // ---- KIỂM TRA: không cho admin tự thay đổi chính mình ----
    // Tại sao? → Tránh vô tình tự xóa/hạ quyền chính mình
    if ($id_user_can_thaoc === (int)$_SESSION['user_id']) {
        // Đây là tài khoản của admin đang đăng nhập
        $_SESSION['error'] = 'Không thể thay đổi chính mình.';
    } else {
        // ---- THỰC HIỆN HÀNH ĐỘNG ----
        // match() = PHP 8+ cấu trúc switch ngắn gọn
        // Tương tự với switch nhưng ngắn hơn
        
        if ($hanh_dong === 'make_admin') {
            // HÀNH ĐỘNG 1: CẤP QUYỀN ADMIN
            // Đổi role từ 'user' → 'admin'
            $cau_lenh = $ket_noi->prepare("UPDATE users SET role='admin' WHERE id=?");
            $cau_lenh->bind_param('i', $id_user_can_thaoc);
            $cau_lenh->execute();
            $cau_lenh->close();
            $_SESSION['success'] = 'Đã cấp quyền Admin.';
        }
        
        else if ($hanh_dong === 'make_user') {
            // HÀNH ĐỘNG 2: HẠ QUYỀN XUỐNG USER
            // Đổi role từ 'admin' → 'user'
            $cau_lenh = $ket_noi->prepare("UPDATE users SET role='user' WHERE id=?");
            $cau_lenh->bind_param('i', $id_user_can_thaoc);
            $cau_lenh->execute();
            $cau_lenh->close();
            $_SESSION['success'] = 'Đã hạ quyền xuống User.';
        }
        
        else if ($hanh_dong === 'delete') {
            // HÀNH ĐỘNG 3: XÓA TÀI KHOẢN
            // DELETE = xóa hàng khỏi bảng users (các booking liên quan cũng bị xóa)
            $cau_lenh = $ket_noi->prepare("DELETE FROM users WHERE id=?");
            $cau_lenh->bind_param('i', $id_user_can_thaoc);
            $cau_lenh->execute();
            $cau_lenh->close();
            $_SESSION['success'] = 'Đã xóa người dùng.';
        }
        
        else {
            // Hành động không hợp lệ
            $_SESSION['error'] = 'Hành động không tồn tại.';
        }
    }
    
    // Chuyển hướng về trang users
    // PRG pattern = Post-Redirect-Get (tránh resubmit khi refresh)
    header('Location: users.php'); 
    exit;
}

// ============================================================
// BƯỚC 2: LẤY DỮ LIỆU HIỂN THỊ
// ============================================================

// Query lấy tất cả user, sắp xếp theo ID tăng dần
$ket_qua_user = $ket_noi->query("SELECT * FROM users ORDER BY id ASC");

// Đếm tổng số tài khoản
// COUNT(*) = đếm số hàng trả về
// fetch_assoc()['c'] = lấy giá trị cột 'c' (alias COUNT(*) AS c)
$tong_so_user = $ket_noi->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'];

// Đếm số admin
// WHERE role='admin' = chỉ đếm admin
$tong_so_admin = $ket_noi->query("SELECT COUNT(*) c FROM users WHERE role='admin'")->fetch_assoc()['c'];

// ============================================================
// BƯỚC 3: SETUP BIẾN HIỂN THỊ
// ============================================================

// Tiêu đề trang
$tieu_de_trang = 'Quản lý người dùng';

// Menu active (để sidebar biết cái nào cần highlight)
$trang_hien_tai = 'users';

// Include header admin (sidebar, navbar, CSS)
include __DIR__ . '/../../includes/admin_header.php';
?>

<!-- ============================================================ -->
<!-- PHẦN THỐNG KÊ: 3 ô hiển thị tổng tài khoản / admin / user  -->
<!-- ============================================================ -->
<div class="stat-grid" style="margin-bottom:24px;">
    <!-- Ô 1: Tổng số tài khoản -->
    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-label">Tổng tài khoản</div>
        <div class="stat-value"><?= $tong_so_user ?></div>
    </div>
    <!-- Ô 2: Số quản trị viên (admin) -->
    <div class="stat-card">
        <div class="stat-icon green-icon">🛡️</div>
        <div class="stat-label">Quản trị viên</div>
        <div class="stat-value"><?= $tong_so_admin ?></div>
    </div>
    <!-- Ô 3: Số người dùng thường = tổng - admin -->
    <div class="stat-card">
        <div class="stat-icon blue-icon">👤</div>
        <div class="stat-label">Người dùng</div>
        <div class="stat-value"><?= $tong_so_user - $tong_so_admin ?></div>
    </div>
</div>

<!-- ============================================================ -->
<!-- BẢNG DANH SÁCH TÀI KHOẢN                                    -->
<!-- ============================================================ -->
<div class="admin-table-wrap">
    <div class="admin-table-header">
        <h3>Danh sách tài khoản</h3>
    </div>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Số điện thoại</th>
                    <th>Vai trò</th>
                    <th>Ngày tạo</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <!-- Lặp qua từng user trong kết quả query -->
            <?php while ($user = $ket_qua_user->fetch_assoc()): ?>
                <tr>
                    <td class="td-bold">#<?= $user['id'] ?></td>
                    <td>
                        <!-- Avatar: lấy chữ cái đầu tên, admin=vàng gold, user=xám -->
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:32px;height:32px;border-radius:8px;background:<?= $user['role']==='admin' ? 'linear-gradient(135deg,#c8a96e,#a88a4e)' : 'linear-gradient(135deg,#e5e7eb,#d1d5db)' ?>;display:flex;align-items:center;justify-content:center;color:<?= $user['role']==='admin' ? '#fff' : '#6b7280' ?>;font-size:0.75rem;font-weight:700;flex-shrink:0;">
                                <?= mb_substr($user['name'], 0, 1, 'UTF-8') ?>
                            </div>
                            <!-- Tên user, dùng e() để escape HTML chống XSS -->
                            <span class="td-bold"><?= e($user['name']) ?></span>
                        </div>
                    </td>
                    <td class="td-muted"><?= e($user['email']) ?></td>
                    <!-- Nếu không có SĐT thì hiển thị dấu gạch ngang -->
                    <td class="td-muted"><?= e($user['phone'] ?? '—') ?></td>
                    <td>
                        <!-- Badge vai trò: Admin (xanh) hoặc User (vàng) -->
                        <?= $user['role']==='admin'
                            ? '<span class="badge badge-paid">🛡️ Admin</span>'
                            : '<span class="badge badge-pending">👤 User</span>' ?>
                    </td>
                    <!-- Định dạng ngày tạo: dd/mm/yyyy -->
                    <td class="td-muted"><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                    <td>
                        <!-- Chỉ hiện nút thao tác nếu KHÔNG phải tài khoản mình -->
                        <?php if ($user['id'] !== (int)$_SESSION['user_id']): ?>
                        <div class="act-group">
                            <?php if ($user['role']==='user'): ?>
                                <!-- User thường → hiện nút "Lên Admin" -->
                                <a href="users.php?action=make_admin&id=<?= $user['id'] ?>" class="act-btn green" data-confirm="Cấp quyền Admin cho '<?= e($user['name']) ?>'?">↑ Lên Admin</a>
                            <?php else: ?>
                                <!-- Admin → hiện nút "Hạ User" -->
                                <a href="users.php?action=make_user&id=<?= $user['id'] ?>" class="act-btn orange" data-confirm="Hạ quyền '<?= e($user['name']) ?>' xuống User?">↓ Hạ User</a>
                            <?php endif; ?>
                            <!-- Nút xóa tài khoản (có confirm trước khi xóa) -->
                            <a href="users.php?action=delete&id=<?= $user['id'] ?>" class="act-btn red" data-confirm="Xóa tài khoản '<?= e($user['name']) ?>'? Hành động này không thể hoàn tác.">🗑 Xóa</a>
                        </div>
                        <?php else: ?>
                            <!-- Nếu là tài khoản mình → chỉ hiện badge, không cho thao tác -->
                            <span class="badge" style="background:var(--accent-soft);color:var(--accent-text);">Tài khoản của bạn</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// Include footer admin (đóng layout, JS chung)
include __DIR__ . '/../../includes/admin_footer.php';
?>
