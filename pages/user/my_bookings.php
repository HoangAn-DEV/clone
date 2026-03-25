<?php
// ============================================================
// File: pages/user/my_bookings.php
// Dùng để: Hiển thị lịch sử đặt phòng của user đã đăng nhập
// ============================================================

// 1. NHẬP FILE CẦN THIẾT
require_once __DIR__ . '/../../includes/auth.php';

// 2. KIỂM TRA: PHẢI ĐĂNG NHẬP MỚI XEM ĐƯỢC
// Nếu chưa login → bị chuyển hướng về trang login
require_login();

// ============================================================
// BƯỚC 1: LẤY ID USER HIỆN TẠI
// ============================================================

// $_SESSION['user_id'] được lưu khi user đăng nhập thành công
$id_user = $_SESSION['user_id'];

// ============================================================
// BƯỚC 2: QUERY LẤY TẤT CẢ ĐƠN ĐẶT PHÒNG CỦA USER
// ============================================================

// prepare() = chuẩn bị câu SQL với dấu ? trống
$cau_lenh = db()->prepare(
    "SELECT * FROM bookings WHERE user_id = ? ORDER BY id DESC"
);

// bind_param('i', $id_user) = thay ? bằng $id_user, kiểu i (integer)
$cau_lenh->bind_param('i', $id_user);

// execute() = chạy câu SELECT
$cau_lenh->execute();

// get_result() = lấy kết quả query
$ket_qua = $cau_lenh->get_result();

// ============================================================
// BƯỚC 3: SETUP BIẾN HIỂN THỊ
// ============================================================

// Tiêu đề trang (hiển thị trong tab browser)
$tieu_de_trang = 'Lịch sử đặt phòng';

// Include header user (navbar, CSS chung)
include __DIR__ . '/../../includes/header.php';
?>

<div class="container" style="margin-top:40px; margin-bottom:60px;">
    <h2 class="section-title">Lịch sử đặt phòng của bạn</h2>

    <!-- Hiển thị thông báo thành công / lỗi (flash message) -->
    <?php if (!empty($_SESSION['success'])): ?>
        <div style="background:#d4edda;color:#155724;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px;">
            <?= e($_SESSION['success']) ?>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <div style="background:#f8d7da;color:#721c24;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:14px;">
            <?= e($_SESSION['error']) ?>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <!-- Kiểm tra: user có đơn đặt phòng không? -->
    <?php if ($ket_qua->num_rows > 0): // Có đơn ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Phòng</th>
                        <th>Số khách</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Ngày đặt</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <!-- Lặp qua từng đơn đặt phòng -->
                <?php while ($du_lieu_don = $ket_qua->fetch_assoc()): ?>
                    <tr>
                        <!-- Mã đơn (ID) -->
                        <td>#<?= $du_lieu_don['id'] ?></td>

                        <!-- Tên phòng (e() = escape HTML để chống XSS) -->
                        <td><?= e($du_lieu_don['room_name']) ?></td>

                        <!-- Số khách -->
                        <td><?= $du_lieu_don['so_khach'] ?></td>

                        <!-- Tổng tiền (vnd() = format tiền VND) -->
                        <td style="font-weight:700;color:var(--accent)">
                            <?= vnd($du_lieu_don['tong_cuoi']) ?>
                        </td>

                        <!-- Trạng thái (badge = nhãn) -->
                        <td>
                            <?php
                            // match() (PHP 8+) = kiểm tra giá trị, tương tự switch nhưng gọn hơn
                            match($du_lieu_don['trang_thai']) {
                                'cho_xac_nhan'  => print '<span class="badge badge-pending">⏳ Chờ xác nhận</span>',
                                'da_thanh_toan' => print '<span class="badge badge-paid">✅ Đã thanh toán</span>',
                                'yeu_cau_huy'   => print '<span class="badge badge-cancel-request">🔄 Đang yêu cầu hủy</span>',
                                'da_huy'        => print '<span class="badge badge-canceled">❌ Đã hủy</span>',
                                default         => print '<span class="badge">' . e($du_lieu_don['trang_thai']) . '</span>',
                            };
                            ?>
                        </td>

                        <!-- Ngày và giờ đặt (date() = định dạng ngày, strtotime() = chuyển chuỗi thành timestamp) -->
                        <td><?= date('d/m/Y H:i', strtotime($du_lieu_don['created_at'])) ?></td>

                        <!-- Thao tác: nút yêu cầu hủy -->
                        <td>
                            <?php
                            // Chỉ hiện nút "Yêu cầu hủy" nếu đơn đang chờ xác nhận hoặc đã thanh toán
                            $cho_phep_huy = in_array($du_lieu_don['trang_thai'], ['cho_xac_nhan', 'da_thanh_toan']);
                            if ($cho_phep_huy):
                            ?>
                                <a href="<?= BASE_URL ?>api/cancel_request.php?id=<?= $du_lieu_don['id'] ?>"
                                   class="act-btn orange"
                                   onclick="return confirm('Bạn có chắc muốn yêu cầu hủy đơn #<?= $du_lieu_don['id'] ?>?')">
                                    Yêu cầu hủy
                                </a>
                            <?php elseif ($du_lieu_don['trang_thai'] === 'yeu_cau_huy'): ?>
                                <span style="color:var(--text-muted);font-size:13px;">Đang chờ admin...</span>
                            <?php else: ?>
                                <span style="color:var(--text-muted);font-size:13px;">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: // Chưa có đơn nào ?>
        <!-- Empty state = hiển thị khi không có dữ liệu -->
        <div class="card" style="text-align:center; max-width:500px; margin:0 auto;">
            <div class="result-header" style="border:none;padding:0;margin:0;">
                <span class="icon">📋</span>
                <h1 style="font-size:20px;">Chưa có đơn đặt phòng</h1>
                <p>Hãy khám phá các phòng tuyệt vời của chúng tôi!</p>
            </div>
            <div class="btn-group" style="justify-content:center;margin-top:20px;">
                <!-- Link về trang chủ để đặt phòng -->
                <a href="<?= BASE_URL ?>" class="btn btn-primary">Đặt phòng ngay</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
