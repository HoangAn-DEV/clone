<?php
/**
 * ============================================================
 * pages/user/booking_result.php — Kết quả đặt phòng
 * ============================================================
 * Sau khi api/process_booking.php xử lý xong:
 *   - Thành công → redirect đến đây với ?status=success
 *     + dữ liệu lưu trong $_SESSION['booking_result']
 *   - Lỗi → redirect đến đây với ?status=error
 *     + lỗi lưu trong $_SESSION['booking_errors']
 * 
 * Trang này đọc session → hiển thị kết quả → xóa session
 */

require_once __DIR__ . '/../../includes/auth.php';

// ============================================================
// BƯỚC 1: LẤY TRẠNG THÁI TỪ URL VÀ CHUẨN BỊ DỮ LIỆU
// ============================================================
// URL sẽ được nguyễn hướng đến:
//   - ?status=success → đặt phòng thành công
//   - ?status=error   → đặt phòng thất bại
$trang_thai = $_GET['status'] ?? '';
$base_url = BASE_URL;

// Mảng để chuyển đổi số thứ (2-8) thành tên thứ tiếng Việt
// VD: 2 = 'Thứ 2', 8 = 'CN' (Chủ nhật)
$danh_sach_ten_thu = [
    '2' => 'Thứ 2', '3' => 'Thứ 3', '4' => 'Thứ 4',
    '5' => 'Thứ 5', '6' => 'Thứ 6', '7' => 'Thứ 7', '8' => 'CN',
];

// ============================================================
// BƯỚC 2: HÀM CHUYỂN ĐỔI MÃ CA → TÊN THỨ
// ============================================================
/**
 * Hàm này nhận mảng mã ca (VD: ['xn-m3', 'xn-m5'])
 * Trích ký tự cuối cùng = số thứ (3 = Thứ 4, 5 = Thứ 6)
 * Trả về mảng tên thứ (VD: ['Thứ 4', 'Thứ 6'])
 */
function chuyen_ma_ca_thanh_thu(array $danh_sach, array $ten_thu): array {
    $result = [];
    foreach ($danh_sach as $ma_ca) {
        // Lấy ký tự cuối cùng của mã ca
        // VD: 'xn-m3' → ký tự cuối = '3'
        $so_thu = substr(trim($ma_ca), -1);
        
        // Tìm tên thứ trong bảng, nếu không có thì dùng "Ngày X"
        $result[] = $ten_thu[$so_thu] ?? 'Ngày ' . $so_thu;
    }
    return $result;
}

// ============================================================
// BƯỚC 3: CÁC TRANG CÓ TÊN KHÁC NHAU TỪ TỰ TRẠNG THÁI
// ============================================================
$page_title = $trang_thai === 'success' ? 'Xác nhận đặt phòng' : 'Lỗi đặt phòng';
?>
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — SKIBIDI TOLET</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base_url ?>assets/css/main.css">
</head>
<body>

<!-- ============================================================ -->
<!-- BƯỚC 4: HIỂN THỊ HEADER (LOGO + NAVIGATION) -->
<!-- ============================================================ -->
<header class="site-header">
    <a href="<?= $base_url ?>" class="logo">SKIBIDI <span>TOLET</span></a>
    <nav>
        <a href="<?= $base_url ?>">Trang chủ</a>
        <a href="<?= $base_url ?>pages/user/search_booking.php">Tra cứu</a>
    </nav>
</header>

<div class="result-page">

<?php 
// ============================================================
// BƯỚC 5: HIỂN THỊ KẾT QUẢ THEO TRẠNG THÁI
// ============================================================
if ($trang_thai === 'error'): 
?>
    <!-- TRƯỜNG HỢP 1: LỖI ĐẶT PHÒNG -->
    <!-- ============================================================ -->
    <!-- TRƯỜNG HỢP 1: LỖI ĐẶT PHÒNG -->
    <!-- ============================================================ -->
    <?php
    // Lấy mảng lỗi từ $_SESSION['booking_errors']
    // Sau đó XÓA session để chỉ hiển thị 1 lần (không reload được lại lỗi)
    $danh_sach_loi = $_SESSION['booking_errors'] ?? ['Có lỗi không xác định.'];
    unset($_SESSION['booking_errors']);
    ?>
    <div class="card card-error">
        <div class="result-header">
            <span class="icon">❌</span>
            <h1>Đặt phòng chưa thành công</h1>
            <p>Vui lòng kiểm tra và thử lại.</p>
        </div>
        
        <!-- Liệt kê từng lỗi dưới dạng danh sách -->
        <ul class="error-list">
            <?php foreach ($danh_sach_loi as $noi_dung_loi): ?>
                <li><?= e($noi_dung_loi) ?></li>
            <?php endforeach; ?>
        </ul>
        
        <!-- Nút hành động -->
        <div class="btn-group">
            <!-- 
              javascript:history.back() = quay lại trang trước đó
              (nên dùng hơn vì người dùng có thể đã điền form)
            -->
            <a href="javascript:history.back()" class="btn btn-primary">← Quay lại sửa</a>
            <a href="<?= $base_url ?>" class="btn btn-outline">🏠 Về trang chủ</a>
        </div>
    </div>

<?php elseif ($trang_thai === 'success' && isset($_SESSION['booking_result'])): 
    // TRƯỜNG HỢP 2: ĐẶT PHÒNG THÀNH CÔNG
    // ============================================================
?>
    <?php
    // Lấy dữ liệu kết quả từ $_SESSION['booking_result']
    // Sau đó XÓA session
    $du_lieu_ket_qua = $_SESSION['booking_result'];
    unset($_SESSION['booking_result']);

    // Rút gọn dữ liệu để dễ dùng
    $thong_tin_phong  = $du_lieu_ket_qua['room'];              // Thông tin phòng
    $thu_ca_sang  = chuyen_ma_ca_thanh_thu($du_lieu_ket_qua['ca_sang'],  $danh_sach_ten_thu);  // Chuyển mã → tên thứ
    $thu_ca_chieu = chuyen_ma_ca_thanh_thu($du_lieu_ket_qua['ca_chieu'], $danh_sach_ten_thu);
    $thu_ca_dem   = chuyen_ma_ca_thanh_thu($du_lieu_ket_qua['ca_dem'],   $danh_sach_ten_thu);
    
    // Đếm số ca mỗi loại
    $so_luong_ca_sang  = count($du_lieu_ket_qua['ca_sang']);
    $so_luong_ca_chieu = count($du_lieu_ket_qua['ca_chieu']);
    $so_luong_ca_dem   = count($du_lieu_ket_qua['ca_dem']);
    ?>

    <!-- TRƯỜNG HỢP 2: ĐẶT PHÒNG THÀNH CÔNG -->
    <!-- ============================================================ -->
    <div class="card">
        <div class="result-header">
            <span class="icon">🎉</span>
            <h1>Đặt phòng thành công!</h1>
            <p>Mã đơn: <strong>#<?= $du_lieu_ket_qua['booking_id'] ?></strong></p>
            <p style="font-size:0.85rem;color:#888;margin-top:4px">
                🕐 Đặt lúc: <strong><?= e($du_lieu_ket_qua['created_at'] ?? '—') ?></strong>
            </p>
        </div>

        <!-- PHẦN 1: THÔNG TIN KHÁCH HÀN G -->
        <div class="info-block">
            <div class="info-block-title">Thông tin khách</div>
            <div class="info-grid">
                <!-- Họ và tên -->
                <div class="info-box">
                    <div class="label">Họ và tên</div>
                    <div class="value"><?= e($du_lieu_ket_qua['ho_ten']) ?></div>
                </div>
                
                <!-- Số điện thoại -->
                <div class="info-box">
                    <div class="label">Số điện thoại</div>
                    <div class="value"><?= e($du_lieu_ket_qua['so_dt']) ?></div>
                </div>
                
                <!-- Email (nếu có) -->
                <?php if ($du_lieu_ket_qua['email']): ?>
                <div class="info-box">
                    <div class="label">Email</div>
                    <div class="value"><?= e($du_lieu_ket_qua['email']) ?></div>
                </div>
                <?php endif; ?>
                
                <!-- Số khách -->
                <div class="info-box highlight">
                    <div class="label">Số khách</div>
                    <div class="value"><?= $du_lieu_ket_qua['so_khach'] ?> người</div>
                </div>
            </div>
        </div>

        <!-- PHẦN 2: PHÒNG VÀ KHUNG GIỜ ĐÃ ĐẶT -->
        <div class="info-block">
            <div class="info-block-title">Phòng &amp; khung giờ</div>
            <table class="admin-table" style="box-shadow:none;">
                <thead>
                    <tr>
                        <th>Khung giờ</th>
                        <th>Ngày</th>
                        <th style="text-align:right">Đơn giá</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- CA SÁNG -->
                    <?php if ($so_luong_ca_sang > 0): ?>
                    <tr>
                        <td>
                            <strong><?= e($thong_tin_phong['name']) ?></strong><br>
                            <small style="color:var(--muted)">Sáng · 09:00–12:00</small>
                        </td>
                        <td>
                            <?php foreach ($thu_ca_sang as $ten_thu): ?>
                                <span class="badge badge-pending" style="margin:2px">
                                    <?= $ten_thu ?>
                                </span>
                            <?php endforeach; ?>
                            <br>
                            <small style="color:var(--muted)"><?= $so_luong_ca_sang ?> ca</small>
                        </td>
                        <td style="text-align:right;color:var(--accent);font-weight:700">
                            <?= vnd($thong_tin_phong['price_morning']) ?>/ca
                        </td>
                    </tr>
                    <?php endif; ?>
                    
                    <!-- CA CHIỀU -->
                    <?php if ($so_luong_ca_chieu > 0): ?>
                    <tr>
                        <td>
                            <strong><?= e($thong_tin_phong['name']) ?></strong><br>
                            <small style="color:var(--muted)">Chiều · 13:00–16:00</small>
                        </td>
                        <td>
                            <?php foreach ($thu_ca_chieu as $ten_thu): ?>
                                <span class="badge badge-pending" style="margin:2px">
                                    <?= $ten_thu ?>
                                </span>
                            <?php endforeach; ?>
                            <br>
                            <small style="color:var(--muted)"><?= $so_luong_ca_chieu ?> ca</small>
                        </td>
                        <td style="text-align:right;color:var(--accent);font-weight:700">
                            <?= vnd($thong_tin_phong['price_afternoon']) ?>/ca
                        </td>
                    </tr>
                    <?php endif; ?>
                    
                    <!-- CA ĐÊM -->
                    <?php if ($so_luong_ca_dem > 0): ?>
                    <tr>
                        <td>
                            <strong><?= e($thong_tin_phong['name']) ?></strong><br>
                            <small style="color:var(--muted)">Qua đêm · 20:00–08:00</small>
                        </td>
                        <td>
                            <?php foreach ($thu_ca_dem as $ten_thu): ?>
                                <span class="badge badge-pending" style="margin:2px">
                                    <?= $ten_thu ?>
                                </span>
                            <?php endforeach; ?>
                            <br>
                            <small style="color:var(--muted)"><?= $so_luong_ca_dem ?> ca</small>
                        </td>
                        <td style="text-align:right;color:var(--accent);font-weight:700">
                            <?= vnd($thong_tin_phong['price_overnight']) ?>/ca
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- PHẦN 3: CHI TIẾT TÍNH TOÁN TỔNG TIỀN -->
        <div class="info-block">
            <div class="info-block-title">Tổng tiền</div>
            <table class="total-table">
                <!-- Chi tiết sáng -->
                <?php if ($so_luong_ca_sang > 0): ?>
                <tr>
                    <td class="label-col">
                        Sáng: <?= $so_luong_ca_sang ?> ca × <?= vnd($thong_tin_phong['price_morning']) ?>
                    </td>
                    <td class="amount-col">
                        <?= vnd($du_lieu_ket_qua['tien_sang']) ?>
                    </td>
                </tr>
                <?php endif; ?>
                
                <!-- Chi tiết chiều -->
                <?php if ($so_luong_ca_chieu > 0): ?>
                <tr>
                    <td class="label-col">
                        Chiều: <?= $so_luong_ca_chieu ?> ca × <?= vnd($thong_tin_phong['price_afternoon']) ?>
                    </td>
                    <td class="amount-col">
                        <?= vnd($du_lieu_ket_qua['tien_chieu']) ?>
                    </td>
                </tr>
                <?php endif; ?>
                
                <!-- Chi tiết đêm -->
                <?php if ($so_luong_ca_dem > 0): ?>
                <tr>
                    <td class="label-col">
                        Đêm: <?= $so_luong_ca_dem ?> ca × <?= vnd($thong_tin_phong['price_overnight']) ?>
                    </td>
                    <td class="amount-col">
                        <?= vnd($du_lieu_ket_qua['tien_dem']) ?>
                    </td>
                </tr>
                <?php endif; ?>
                
                <!-- Phụ thu khách thêm (nếu có) -->
                <?php if ($du_lieu_ket_qua['phu_thu'] > 0): ?>
                <tr class="surcharge-row">
                    <td class="label-col">
                        Phụ thu <?= $du_lieu_ket_qua['so_khach'] - 2 ?> khách
                    </td>
                    <td class="amount-col">
                        +<?= vnd($du_lieu_ket_qua['phu_thu']) ?>
                    </td>
                </tr>
                <?php endif; ?>
                
                <!-- TỔNG CỘNG -->
                <tr class="total-row">
                    <td class="label-col">TỔNG</td>
                    <td class="amount-col">
                        <?= vnd($du_lieu_ket_qua['tong_cuoi']) ?>
                    </td>
                </tr>
            </table>
        </div>

        <!-- PHẦN 4: HƯỚNG DẪN THANH TOÁN -->
        <div class="info-block">
            <div class="payment-note">
                💳 <strong>Chuyển khoản:</strong>
                <strong>MB Bank: 0965544925 — DUONG HOANG AN</strong><br>
                Nội dung: <strong>
                    <?= mb_strtoupper(preg_replace('/\s+/', '', $du_lieu_ket_qua['ho_ten']), 'UTF-8') ?>-<?= $du_lieu_ket_qua['so_dt'] ?>
                </strong><br>
                Nhân viên xác nhận trong vòng 30 phút.
            </div>
        </div>

        <!-- NÚT HÀNH ĐỘNG -->
        <div class="btn-group">
            <a href="<?= $base_url ?>" class="btn btn-outline">← Đặt thêm phòng</a>
            <!-- 
              window.print() = mở hộp thoại in trang
              Người dùng có thể in xác nhận hoặc lưu thành PDF
            -->
            <button onclick="window.print()" class="btn btn-primary">🖨 In xác nhận</button>
        </div>
    </div>

<?php else: 
    // TRƯỜNG HỢP 3: KHÔNG CÓ DỮ LIỆU
    // (VD: reload trang sau khi đã xem, hoặc truy cập trực tiếp mà không có session)
?>
    <div class="card" style="text-align:center;">
        <div class="result-header" style="border:none;margin:0;padding:0;">
            <span class="icon">🔍</span>
            <h1 style="font-size:20px;">Không có dữ liệu</h1>
            <p>Vui lòng quay lại trang chủ để đặt phòng.</p>
        </div>
        <div class="btn-group" style="justify-content:center;">
            <a href="<?= $base_url ?>" class="btn btn-primary">← Về trang chủ</a>
        </div>
    </div>
<?php endif; ?>

</div>
</body>
</html>
