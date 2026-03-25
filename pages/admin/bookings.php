<?php
// ============================================================
// File: pages/admin/bookings.php
// Dùng để: Trang quản lý đơn đặt phòng (Admin)
// ============================================================

// 1. NHẬP FILE CẦN THIẾT
require_once __DIR__ . '/../../includes/auth.php';

// 2. KẾT NỐI DATABASE
$ket_noi = db();

// ============================================================
// BƯỚC 1: LẤY FILTER TRẠNG THÁI TỪ URL
// ============================================================

// Lấy tham số status từ URL
// VD: bookings.php?status=cho_xac_nhan
$trang_thai_filter = $_GET['status'] ?? '';

// Danh sách trạng thái cho phép
$trang_thai_hop_le = ['cho_xac_nhan', 'da_thanh_toan', 'da_huy', 'yeu_cau_huy'];

// Biến WHERE clause (điều kiện SQL)
$dieu_kien_where = '';
$cac_tham_so = [];
$cac_kieu = '';

// Kiểm tra: filter có hợp lệ không?
if (in_array($trang_thai_filter, $trang_thai_hop_le)) {
    // Thêm WHERE clause
    $dieu_kien_where = "WHERE b.trang_thai = ?";
    $cac_tham_so = [$trang_thai_filter];
    $cac_kieu = 's'; // string
}

// ============================================================
// BƯỚC 2: BUILD QUERY - LẤY DANH SÁCH ĐƠN VỚI SLOT INFO
// ============================================================

// GROUP_CONCAT = gộp nhiều dòng thành 1 chuỗi
// CONCAT = nối chuỗi
// CASE...WHEN = if-else trong SQL
// Tác dụng: hiển thị các slot được dặt (Sáng T1 15/03, Chiều T2 16/03, etc)

$cau_sql = "SELECT b.*,
    GROUP_CONCAT(DISTINCT CONCAT(
        CASE s.loai_ca WHEN 'sang' THEN '☀️ Sáng' WHEN 'chieu' THEN '🌤 Chiều' ELSE '🌙 Đêm' END,
        ' T', s.col_ngay, ' ',
        DATE_FORMAT(
            DATE_ADD(
                DATE_SUB(DATE(b.created_at), INTERVAL WEEKDAY(b.created_at) DAY),
                INTERVAL (s.col_ngay - 2) DAY
            ), '%d/%m'
        ),
        ' (',
        CASE s.loai_ca WHEN 'sang' THEN '09:00-12:00' WHEN 'chieu' THEN '13:00-16:00' ELSE '20:00-08:00' END,
        ')'
    ) ORDER BY s.col_ngay, s.loai_ca SEPARATOR '\n') AS thong_tin_slot
    FROM bookings b 
    LEFT JOIN booking_slots s ON s.booking_id = b.id
    $dieu_kien_where 
    GROUP BY b.id 
    ORDER BY b.id DESC";

// Chạy query
if ($cac_tham_so) {
    // Có filter → dùng prepared statement
    $cau_lenh = $ket_noi->prepare($cau_sql);
    $cau_lenh->bind_param($cac_kieu, ...$cac_tham_so);
    $cau_lenh->execute();
    $ket_qua = $cau_lenh->get_result();
} else {
    // Không có filter → query bình thường
    $ket_qua = $ket_noi->query($cau_sql);
}

// ============================================================
// BƯỚC 3: ĐẾM THỐNG KÊ TRẠNG THÁI
// ============================================================

// Đếm từng loại trạng thái để hiển thị tabs
$tong_tat_ca = $ket_noi->query("SELECT COUNT(*) tong_co FROM bookings")->fetch_assoc()['tong_co'];
$tong_cho_duyet = $ket_noi->query("SELECT COUNT(*) tong_co FROM bookings WHERE trang_thai='cho_xac_nhan'")->fetch_assoc()['tong_co'];
$tong_da_thanh_toan = $ket_noi->query("SELECT COUNT(*) tong_co FROM bookings WHERE trang_thai='da_thanh_toan'")->fetch_assoc()['tong_co'];
$tong_da_huy = $ket_noi->query("SELECT COUNT(*) tong_co FROM bookings WHERE trang_thai='da_huy'")->fetch_assoc()['tong_co'];
$tong_yeu_cau_huy = $ket_noi->query("SELECT COUNT(*) tong_co FROM bookings WHERE trang_thai='yeu_cau_huy'")->fetch_assoc()['tong_co'];

// ============================================================
// BƯỚC 4: SETUP BIẾN HIỂN THỊ
// ============================================================

$tieu_de_trang = 'Quản lý đơn đặt phòng';
$trang_hien_tai = 'bookings';

// Include header admin
include __DIR__ . '/../../includes/admin_header.php';
?>

<!-- ============================================================ -->
<!-- LIGHTBOX XEM ẢNH CCCD                                       -->
<!-- Hiện khi admin bấm nút "Xem CCCD" của từng đơn              -->
<!-- ============================================================ -->
<div id="cccdLightbox" style="
    display:none; position:fixed; inset:0; z-index:9999;
    background:rgba(0,0,0,0.85); align-items:center; justify-content:center;
    gap:24px; flex-wrap:wrap; padding:40px 20px;"
    onclick="if(event.target===this) closeCCCD()">
    <button onclick="closeCCCD()" style="
        position:fixed; top:20px; right:28px;
        background:rgba(255,255,255,0.12); border:none; color:#fff;
        font-size:1.5rem; cursor:pointer; width:44px; height:44px;
        border-radius:50%; display:flex; align-items:center; justify-content:center;">✕</button>
    <div style="text-align:center">
        <p style="color:rgba(255,255,255,0.6); font-size:0.75rem; margin-bottom:10px; text-transform:uppercase; letter-spacing:1px;">Mặt trước</p>
        <img id="cccdTruocImg" src="" alt="CCCD mặt trước" style="max-width:min(420px,90vw); max-height:70vh; border-radius:12px; box-shadow:0 8px 40px rgba(0,0,0,0.5); object-fit:contain;">
        <p id="cccdTruocMissing" style="color:rgba(255,255,255,0.4); font-size:0.85rem; display:none;">Không có ảnh mặt trước</p>
    </div>
    <div style="text-align:center">
        <p style="color:rgba(255,255,255,0.6); font-size:0.75rem; margin-bottom:10px; text-transform:uppercase; letter-spacing:1px;">Mặt sau</p>
        <img id="cccdSauImg" src="" alt="CCCD mặt sau" style="max-width:min(420px,90vw); max-height:70vh; border-radius:12px; box-shadow:0 8px 40px rgba(0,0,0,0.5); object-fit:contain;">
        <p id="cccdSauMissing" style="color:rgba(255,255,255,0.4); font-size:0.85rem; display:none;">Không có ảnh mặt sau</p>
    </div>
</div>

<script>
function showCCCD(truocUrl, sauUrl, baseUrl) {
    const lb = document.getElementById('cccdLightbox');
    const truocImg  = document.getElementById('cccdTruocImg');
    const sauImg    = document.getElementById('cccdSauImg');
    const truocMiss = document.getElementById('cccdTruocMissing');
    const sauMiss   = document.getElementById('cccdSauMissing');

    if (truocUrl) {
        truocImg.src = baseUrl + truocUrl;
        truocImg.style.display = 'block';
        truocMiss.style.display = 'none';
    } else {
        truocImg.style.display = 'none';
        truocMiss.style.display = 'block';
    }

    if (sauUrl) {
        sauImg.src = baseUrl + sauUrl;
        sauImg.style.display = 'block';
        sauMiss.style.display = 'none';
    } else {
        sauImg.style.display = 'none';
        sauMiss.style.display = 'block';
    }

    lb.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeCCCD() {
    document.getElementById('cccdLightbox').style.display = 'none';
    document.body.style.overflow = '';
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeCCCD();
});
</script>

<!-- ============================================================ -->
<!-- FILTER BAR                                                    -->
<!-- ============================================================ -->
<div class="filter-bar">
    <a href="bookings.php" class="filter-btn <?= !$trang_thai_filter ? 'active' : '' ?>">
        Tất cả <span style="opacity:0.7;margin-left:4px"><?= $tong_tat_ca ?></span>
    </a>
    <a href="bookings.php?status=cho_xac_nhan" class="filter-btn <?= $trang_thai_filter==='cho_xac_nhan' ? 'active-warn' : '' ?>">
        ⏳ Chờ duyệt <span style="opacity:0.7;margin-left:4px"><?= $tong_cho_duyet ?></span>
    </a>
    <a href="bookings.php?status=da_thanh_toan" class="filter-btn <?= $trang_thai_filter==='da_thanh_toan' ? 'active-ok' : '' ?>">
        ✓ Đã thanh toán <span style="opacity:0.7;margin-left:4px"><?= $tong_da_thanh_toan ?></span>
    </a>
    <a href="bookings.php?status=yeu_cau_huy" class="filter-btn <?= $trang_thai_filter==='yeu_cau_huy' ? 'active-warn' : '' ?>">
        🔄 Yêu cầu hủy <span style="opacity:0.7;margin-left:4px"><?= $tong_yeu_cau_huy ?></span>
    </a>
    <a href="bookings.php?status=da_huy" class="filter-btn <?= $trang_thai_filter==='da_huy' ? 'active-err' : '' ?>">
        ✕ Đã hủy <span style="opacity:0.7;margin-left:4px"><?= $tong_da_huy ?></span>
    </a>
</div>

<!-- ============================================================ -->
<!-- BẢNG DANH SÁCH ĐƠN ĐẶT PHÒNG                               -->
<!-- ============================================================ -->
<div class="admin-table-wrap">
    <div class="admin-table-header">
        <h3>
            <?php match($trang_thai_filter) {
                'cho_xac_nhan'  => print 'Đơn chờ duyệt',
                'da_thanh_toan' => print 'Đơn đã thanh toán',
                'yeu_cau_huy'   => print 'Đơn yêu cầu hủy',
                'da_huy'        => print 'Đơn đã hủy',
                default         => print 'Tất cả đơn đặt phòng',
            }; ?>
            <span style="color:var(--text-muted);font-family:'DM Sans',sans-serif;font-size:0.85rem;font-weight:500;margin-left:8px">(<?= $ket_qua->num_rows ?>)</span>
        </h3>
    </div>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Phòng</th>
                    <th>Khách hàng</th>
                    <th>SĐT</th>
                    <th>Số khách</th>
                    <th>Ca đặt</th>
                    <th>Tổng tiền</th>
                    <th>CCCD</th>
                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($ket_qua->num_rows === 0): ?>
                <tr><td colspan="11">
                    <div class="empty-state">
                        <div class="empty-icon">📋</div>
                        <h3>Không tìm thấy đơn nào</h3>
                        <p>Thử thay đổi bộ lọc phía trên</p>
                    </div>
                </td></tr>
            <?php endif; ?>

            <?php while ($du_lieu_don = $ket_qua->fetch_assoc()): ?>
                <tr>
                    <td class="td-bold">#<?= $du_lieu_don['id'] ?></td>
                    <td><?= e($du_lieu_don['room_name']) ?></td>
                    <td class="td-bold"><?= e($du_lieu_don['ho_ten']) ?></td>
                    <td class="td-muted"><?= e($du_lieu_don['so_dt']) ?></td>
                    <td><?= $du_lieu_don['so_khach'] ?> người</td>
                    <!-- slot_info mỗi dòng 1 ca, dùng nl2br để xuống dòng -->
                    <td style="font-size:0.8rem;line-height:1.7;white-space:pre-line"><?= e($du_lieu_don['thong_tin_slot'] ?? '—') ?></td>
                    <td class="td-accent"><?= vnd($du_lieu_don['tong_cuoi']) ?></td>

                    <!-- CỘT CCCD: nút xem ảnh hoặc badge "Thiếu" -->
                    <td>
                        <?php
                        $co_truoc = !empty($du_lieu_don['cccd_truoc']);
                        $co_sau   = !empty($du_lieu_don['cccd_sau']);
                        if ($co_truoc || $co_sau):
                            // Escape đường dẫn để dùng trong JS string
                            $truoc_js = addslashes($du_lieu_don['cccd_truoc'] ?? '');
                            $sau_js   = addslashes($du_lieu_don['cccd_sau']   ?? '');
                        ?>
                            <button
                                onclick="showCCCD('<?= $truoc_js ?>', '<?= $sau_js ?>', '<?= BASE_URL ?>')"
                                style="
                                    background:linear-gradient(135deg,#3b82f6,#2563eb);
                                    color:#fff; border:none; cursor:pointer;
                                    padding:5px 12px; border-radius:6px;
                                    font-size:0.75rem; font-weight:600;
                                    display:flex; align-items:center; gap:5px;
                                    white-space:nowrap;">
                                🪪 Xem ảnh
                            </button>
                        <?php else: ?>
                            <span class="badge badge-canceled" style="font-size:0.7rem">Không có</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php match($du_lieu_don['trang_thai']) {
                            'cho_xac_nhan'  => print '<span class="badge badge-pending">⏳ Chờ duyệt</span>',
                            'da_thanh_toan' => print '<span class="badge badge-paid">✓ Đã TT</span>',
                            'yeu_cau_huy'   => print '<span class="badge badge-cancel-request">🔄 Yêu cầu hủy</span>',
                            'da_huy'        => print '<span class="badge badge-canceled">✕ Đã hủy</span>',
                            default         => print '<span class="badge">' . e($du_lieu_don['trang_thai']) . '</span>',
                        }; ?>
                    </td>
                    <td class="td-muted"><?= date('d/m/Y H:i', strtotime($du_lieu_don['created_at'])) ?></td>
                    <td>
                        <div class="act-group">
                            <?php if ($du_lieu_don['trang_thai'] === 'cho_xac_nhan'): ?>
                                <a href="<?= BASE_URL ?>api/booking_action.php?action=approve&id=<?= $du_lieu_don['id'] ?>" class="act-btn green">✓ Duyệt</a>
                            <?php endif; ?>

                            <?php if ($du_lieu_don['trang_thai'] === 'yeu_cau_huy'): ?>
                                <!-- Đơn đang yêu cầu hủy → admin chấp nhận hoặc từ chối -->
                                <a href="<?= BASE_URL ?>api/booking_action.php?action=approve_cancel&id=<?= $du_lieu_don['id'] ?>" class="act-btn green" data-confirm="Chấp nhận hủy đơn #<?= $du_lieu_don['id'] ?>? Slot sẽ được giải phóng.">✓ Chấp nhận hủy</a>
                                <a href="<?= BASE_URL ?>api/booking_action.php?action=reject_cancel&id=<?= $du_lieu_don['id'] ?>" class="act-btn blue">✕ Từ chối</a>
                            <?php endif; ?>

                            <?php if ($du_lieu_don['trang_thai'] !== 'da_huy' && $du_lieu_don['trang_thai'] !== 'yeu_cau_huy'): ?>
                                <a href="<?= BASE_URL ?>api/booking_action.php?action=cancel&id=<?= $du_lieu_don['id'] ?>" class="act-btn orange">Hủy</a>
                            <?php endif; ?>
                            <a href="<?= BASE_URL ?>api/booking_action.php?action=delete&id=<?= $du_lieu_don['id'] ?>" class="act-btn red" data-confirm="Bạn có chắc muốn xóa đơn #<?= $du_lieu_don['id'] ?>? Hành động này không thể hoàn tác.">Xóa</a>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>