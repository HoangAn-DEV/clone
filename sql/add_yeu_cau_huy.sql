-- ============================================================
-- Migration: Thêm trạng thái 'yeu_cau_huy' vào bảng bookings
-- Chạy file này trong phpMyAdmin để cập nhật database
-- ============================================================

-- Thêm giá trị 'yeu_cau_huy' vào ENUM cột trang_thai
ALTER TABLE bookings
    MODIFY COLUMN trang_thai
    ENUM('cho_xac_nhan','da_thanh_toan','da_huy','yeu_cau_huy')
    NOT NULL DEFAULT 'cho_xac_nhan';
