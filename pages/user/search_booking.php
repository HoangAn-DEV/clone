<?php
/**
 * ============================================================
 * pages/user/search_booking.php — Tra cứu đặt phòng bằng SĐT
 * ============================================================
 * Khách nhập SĐT → bấm "Tra cứu" → form gửi GET (?sdt=0901234567)
 * → File này query DB tìm đơn theo SĐT → hiển thị bảng kết quả
 * 
 * Ai cũng dùng được (không cần đăng nhập)
 */

require_once __DIR__ . '/../../includes/auth.php';

$base_url = BASE_URL;
$ket_qua  = null;  // null = chưa tìm kiếm (chưa nhập SĐT)
$so_dt    = '';    // Số điện thoại user nhập

// ============================================================
// BƯỚC 1: KIỂM TRA XEM NGƯỜI DÙNG CÓ NHẬP SĐT KHÔNG?
// ============================================================
// !empty() = kiểm tra chuỗi có rỗng không
if (!empty($_GET['sdt'])) {
    // Lấy SĐT từ URL và loại bỏ khoảng trắng hai đầu
    $so_dt = trim($_GET['sdt']);

    // ============================================================
    // BƯỚC 2: CHUẨN BỊ VÀ THỰC THI QUERY TÌM KIẾM
    // ============================================================
    // Query này lấy tất cả đơn đặt phòng có SĐT khớp với input
    // 
    // LEFT JOIN booking_slots:
    //   - Lấy thêm thông tin các ca đã đặt cho mỗi đơn
    // 
    // GROUP_CONCAT():
    //   - Gộp nhiều dòng slot thành 1 chuỗi duy nhất
    //   - VD: "sáng-01/01/2025,chiều-01/01/2025"
    // 
    // GROUP BY b.id:
    //   - Gộp theo từng đơn (vì 1 đơn có thể nhiều slot)
    // 
    // ORDER BY b.id DESC:
    //   - Sắp xếp mới nhất trước
    
    $cau_lenh = db()->prepare(
        "SELECT b.*, GROUP_CONCAT(
            CONCAT(s.loai_ca, '-', s.col_ngay) SEPARATOR ','
        ) AS slots
        FROM bookings b
        LEFT JOIN booking_slots s ON s.booking_id = b.id
        WHERE b.so_dt = ?
        GROUP BY b.id
        ORDER BY b.id DESC"
    );
    
    // Bind SĐT vào dấu ? (bind_param('s', ...) = string)
    $cau_lenh->bind_param('s', $so_dt);
    
    // Thực thi query
    $cau_lenh->execute();
    
    // Lấy kết quả query để dùng bên dưới
    $ket_qua = $cau_lenh->get_result();
}

// ============================================================
// BƯỚC 3: RENDER HEADER/NAVBAR
// ============================================================
// Render file header.php (chứa navbar và HTML head)
$page_title = 'Tra cứu booking';
include __DIR__ . '/../../includes/header.php';
?>

<!-- ============================================================ -->
<!-- BƯỚC 4: HIỂN THỊ FORM TRA CỨU SĐT -->
<!-- ============================================================ -->
<!-- 
  METHOD="GET" → SĐT sẽ hiện trên URL (?so_dt=xxx)
  Có lợi: người dùng có thể chia sẻ link kết quả
  ACTION="" (rỗng) = gửi form lại chính trang này
-->
<div class="search-page">
    <div class="search-card">
        <h2>🔎 Tra cứu đặt phòng</h2>
        <form action="" method="GET">
            <!-- 
              NAME="sdt" → tên parameter gửi lên URL
              VALUE=<?= e($so_dt) ?> → giữ lại SĐT đã nhập trước đó
            -->
            <input type="text" name="sdt" placeholder="Nhập số điện thoại"
                   value="<?= e($so_dt) ?>" required>
            <button type="submit" class="btn btn-primary" style="width:100%">Tra cứu</button>
        </form>
    </div>
</div>

<?php
// ============================================================
// BƯỚC 5: HIỂN THỊ KẾT QUẢ TÌM KIẾM (NẾU CÓ)
// ============================================================
// Chỉ hiện kết quả nếu đã thực hiện tìm kiếm ($ket_qua !== null)
if ($ket_qua !== null):
?>
<div class="container" style="margin-top:20px; margin-bottom:60px;">
    <?php if ($ket_qua->num_rows > 0): 
        // Trường hợp: TÌM THẤY đơn đặt phòng
    ?>
        <h3 class="section-title" style="margin-bottom:16px;">
            Tìm thấy <?= $ket_qua->num_rows ?> đơn đặt phòng
        </h3>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Phòng</th>
                        <th>Tên khách</th>
                        <th>Số khách</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Ngày đặt</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($du_lieu_don = $ket_qua->fetch_assoc()): ?>
                    <!-- Mỗi hàng là 1 đơn đặt phòng -->
                    <tr>
                        <!-- Hiển thị mã đơn -->
                        <td>#<?= $du_lieu_don['id'] ?></td>
                        
                        <!-- Tên phòng (escape: bỏ ký tự nguy hiểm HTML) -->
                        <td><?= e($du_lieu_don['room_name']) ?></td>
                        
                        <!-- Tên khách hàng -->
                        <td><?= e($du_lieu_don['ho_ten']) ?></td>
                        
                        <!-- Số khách -->
                        <td><?= $du_lieu_don['so_khach'] ?></td>
                        
                        <!-- Tổng tiền (dùng hàm vnd() để format thành tiền VNĐ) -->
                        <td style="font-weight:700;color:var(--accent)">
                            <?= vnd($du_lieu_don['tong_cuoi']) ?>
                        </td>
                        
                        <!-- Trạng thái với badge màu -->
                        <td>
                            <?php
                            // Hiển thị badge khác nhau tùy trạng thái đơn
                            if ($du_lieu_don['trang_thai'] === 'cho_xac_nhan') {
                                echo '<span class="badge badge-pending">⏳ Chờ xác nhận</span>';
                            } elseif ($du_lieu_don['trang_thai'] === 'da_thanh_toan') {
                                echo '<span class="badge badge-paid">✅ Đã thanh toán</span>';
                            } elseif ($du_lieu_don['trang_thai'] === 'da_huy') {
                                echo '<span class="badge badge-canceled">❌ Đã hủy</span>';
                            }
                            ?>
                        </td>
                        
                        <!-- Ngày tạo đơn (convert từ timestamp) -->
                        <td><?= date('d/m/Y H:i', strtotime($du_lieu_don['created_at'])) ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: 
        // Trường hợp: KHÔNG TÌM THẤY đơn
    ?>
        <div class="card" style="text-align:center; max-width:500px; margin:0 auto;">
            <div class="result-header" style="border:none; padding:0; margin:0;">
                <span class="icon">🔍</span>
                <h1 style="font-size:20px;">Không tìm thấy booking</h1>
                <p>SĐT "<?= e($so_dt) ?>" chưa có đơn đặt phòng nào.</p>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
