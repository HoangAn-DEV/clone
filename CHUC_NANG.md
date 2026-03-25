
### Trang chính

| File | Chức năng |
|------|-----------|
| `index.php` | Trang chủ — hiển thị danh sách phòng, modal đặt phòng, slot đã được đặt |

---

### pages/user/ — Trang người dùng

| File | Chức năng |
|------|-----------|
| `account.php` | Xem thông tin tài khoản cá nhân (tên, email, ngày tạo...) |
| `my_bookings.php` | Xem lịch sử đặt phòng của tài khoản đang đăng nhập |
| `search_booking.php` | Tra cứu đơn đặt phòng bằng số điện thoại — **không cần đăng nhập** |
| `booking_result.php` | Hiển thị thông báo thành công hoặc lỗi sau khi đặt phòng xong |

---

### pages/admin/ — Trang quản trị

> Tất cả trang admin đều **yêu cầu tài khoản có quyền admin**.

| File | Chức năng |
|------|-----------|
| `dashboard.php` | Bảng điều khiển — tổng quan: số đơn, doanh thu, phòng, thành viên |
| `bookings.php` | Danh sách đơn đặt phòng — lọc theo trạng thái, duyệt / hủy đơn |
| `rooms.php` | Quản lý phòng — thêm / sửa / xóa phòng, đặt giá từng ca |
| `users.php` | Quản lý tài khoản — cấp / hạ quyền admin, xóa tài khoản |
| `settings.php` | Cài đặt chung của hệ thống |

---

### pages/auth/ — Xác thực

| File | Chức năng |
|------|-----------|
| `login.php` | Form đăng nhập (email + mật khẩu) |
| `register.php` | Form đăng ký tài khoản mới |
| `process_login.php` | Xử lý logic đăng nhập — kiểm tra email/mật khẩu, lưu session |
| `process_register.php` | Xử lý logic đăng ký — hash mật khẩu, lưu user vào DB |
| `logout.php` | Hủy session, chuyển về trang đăng nhập |

---

### includes/ — File dùng chung

| File | Chức năng |
|------|-----------|
| `config.php` | Cấu hình — tự phát hiện `BASE_URL` theo vị trí thư mục project |
| `db.php` | Kết nối MySQL — dùng pattern Singleton (chỉ 1 kết nối duy nhất) |
| `auth.php` | Xác thực & phân quyền — `require_login()`, `require_admin()`, `is_admin()`, hàm `e()`, `vnd()`, flash message |
| `header.php` | Phần đầu trang public — `<!DOCTYPE>`, thẻ `<head>`, navbar |
| `footer.php` | Phần cuối trang public — footer, thẻ `</body></html>` |
| `admin_header.php` | Phần đầu trang admin — sidebar, topbar (dùng riêng cho trang admin) |
| `admin_footer.php` | Phần cuối trang admin — đóng layout, modal xác nhận xóa, JS admin |

---

### api/ — Xử lý backend (không có giao diện)

| File | Chức năng |
|------|-----------|
| `process_booking.php` | Nhận form đặt phòng — kiểm tra dữ liệu, tính tiền, upload ảnh CCCD, lưu vào DB |
| `booking_action.php` | Xử lý hành động đơn — duyệt (`approve`), hủy (`cancel`), xóa (`delete`) — **cần quyền admin** |
| `room_action.php` | Xử lý phòng — thêm (`create`), sửa (`update`), xóa (`delete`) — **cần quyền admin** |

---

### sql/ — Database

| File | Chức năng |
|------|-----------|
| `schema.sql` | Tạo database `skibidi_tolet` với đầy đủ bảng + tài khoản admin mặc định |
| `add_cccd_columns.sql` | Migration — thêm cột `cccd_truoc`, `cccd_sau` vào bảng `bookings` |
| `update_images.sql` | Cập nhật đường dẫn ảnh cho các phòng |

---

### assets/ — Tài nguyên tĩnh

| File/Thư mục | Chức năng |
|--------------|-----------|
| `css/main.css` | CSS cho trang public |
| `css/admin.css` | CSS cho trang admin |
| `js/main.js` | JavaScript cho trang public (modal đặt phòng, chọn slot...) |
| `js/admin.js` | JavaScript cho trang admin (modal xác nhận xóa, v.v.) |
| `img/` | Ảnh phòng (room-xine.jpg, room-signature.jpg, ...) |

---

## Luồng hoạt động

```
Khách vào trang chủ (index.php)
  → Chọn phòng → Chọn ca/ngày → Điền form → api/process_booking.php
  → Kết quả: pages/user/booking_result.php

Admin đăng nhập (pages/auth/login.php)
  → Dashboard → Quản lý đơn / Phòng / Users
  → Duyệt đơn: api/booking_action.php?action=approve
```

---

## Bảng database chính

| Bảng | Lưu gì |
|------|--------|
| `users` | Tài khoản người dùng (admin/user) |
| `rooms` | Danh sách phòng + giá ca sáng/chiều/đêm |
| `bookings` | Đơn đặt phòng (thông tin khách, tiền, trạng thái) |
| `booking_slots` | Chi tiết từng slot đã đặt (phòng + ca + ngày) |
| `v_booked_slots` | View — slot đã đặt (dùng để hiển thị lịch trên trang chủ) |
