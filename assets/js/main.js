/**
 * ============================================================
 * main.js — JavaScript chính cho trang public
 * ============================================================
 */

// ===== 1. MENU MOBILE =====
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('menuToggle');
    const nav    = document.getElementById('navMenu');

    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            toggle.classList.toggle('active');
            nav.classList.toggle('active');
        });
        nav.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                toggle.classList.remove('active');
                nav.classList.remove('active');
            });
        });
    }
});


// ===== 2. MODAL ĐẶT PHÒNG =====
const ROOM_PRICES = {};
document.querySelectorAll('.modal-overlay[data-phong]').forEach(modal => {
    const slug  = modal.dataset.phong;
    const sang  = parseInt(modal.dataset.giaSang  || 0);
    const chieu = parseInt(modal.dataset.giaChieu || 0);
    const dem   = parseInt(modal.dataset.giaDem   || 0);
    if (slug && sang) ROOM_PRICES[slug] = { sang, chieu, dem };
});

function vnd(amount) {
    return amount.toLocaleString('vi-VN') + 'đ';
}

function resetModal(modal) {
    modal.querySelectorAll('input.gio-cb').forEach(cb => {
        cb.checked = false;
        const label = cb.nextElementSibling;
        if (label) label.textContent = 'Trống';
    });
    const form = modal.querySelector('form');
    if (form) form.reset();

    // Reset preview ảnh CCCD
    modal.querySelectorAll('.upload-box').forEach(box => {
        const preview   = box.querySelector('.cccd-preview');
        const text      = box.querySelector('.upload-text');
        const removeBtn = box.querySelector('.cccd-remove');
        const input     = box.querySelector('input[type=file]');
        if (preview)   { preview.src = ''; preview.style.display = 'none'; }
        if (text)      text.style.display = '';
        if (removeBtn) removeBtn.style.display = 'none';
        if (input)     input.value = '';
        box.classList.remove('has-image', 'cccd-required-error');
    });

    const summary = modal.querySelector('.price-summary');
    if (!summary) return;
    ['cnt-sang','tien-sang','cnt-chieu','tien-chieu',
     'cnt-dem','tien-dem','cnt-total','tien-total'].forEach(cls => {
        const el = summary.querySelector('.' + cls);
        if (el) el.textContent = cls.startsWith('cnt') ? '0' : '0đ';
    });
}

function closeModal(modal) {
    resetModal(modal);
    location.hash = '';
}

function updateSummary(modal) {
    const slug    = modal.dataset.phong;
    const prices  = ROOM_PRICES[slug];
    const summary = modal.querySelector('.price-summary');
    if (!summary || !prices) return;

    const countSang  = modal.querySelectorAll('tr.row-morning   input.gio-cb:checked').length;
    const countChieu = modal.querySelectorAll('tr.row-afternoon input.gio-cb:checked').length;
    const countDem   = modal.querySelectorAll('tr.row-overnight input.gio-cb:checked').length;
    const totalSlots = countSang + countChieu + countDem;

    const tienSang  = countSang  * prices.sang;
    const tienChieu = countChieu * prices.chieu;
    const tienDem   = countDem   * prices.dem;

    const soKhach = parseInt(modal.querySelector('.so-khach-select')?.value || 2);
    const phuThu  = (totalSlots > 0 && soKhach > 2) ? (soKhach - 2) * 50000 : 0;
    const tongTien = tienSang + tienChieu + tienDem + phuThu;

    summary.querySelector('.cnt-sang').textContent    = countSang;
    summary.querySelector('.tien-sang').textContent   = vnd(tienSang);
    summary.querySelector('.cnt-chieu').textContent   = countChieu;
    summary.querySelector('.tien-chieu').textContent  = vnd(tienChieu);
    summary.querySelector('.cnt-dem').textContent     = countDem;
    summary.querySelector('.tien-dem').textContent    = vnd(tienDem);
    summary.querySelector('.cnt-total').textContent   = totalSlots;
    summary.querySelector('.tien-total').textContent  = vnd(tongTien);

    modal.querySelectorAll('input.gio-cb').forEach(cb => {
        const label = cb.nextElementSibling;
        if (label) label.textContent = cb.checked ? 'Đang chọn' : 'Trống';
    });
}

// ===== KHỞI TẠO SỰ KIỆN CHO MODAL =====
document.addEventListener('DOMContentLoaded', () => {

    document.querySelectorAll('.modal-overlay').forEach(modal => {

        modal.querySelectorAll('input.gio-cb').forEach(cb => {
            cb.addEventListener('change', () => updateSummary(modal));
        });

        modal.querySelector('.so-khach-select')
            ?.addEventListener('change', () => updateSummary(modal));

        modal.querySelector('.close-btn')
            ?.addEventListener('click', () => resetModal(modal));

        // ---- VALIDATE CCCD KHI SUBMIT FORM ----
        const form = modal.querySelector('form');
        if (form) {
            form.addEventListener('submit', function(e) {
                const boxes = modal.querySelectorAll('.upload-box');
                let valid = true;

                boxes.forEach(box => {
                    const input = box.querySelector('input[type=file]');
                    const hasSrc = box.querySelector('.cccd-preview')?.src &&
                                   box.querySelector('.cccd-preview').style.display !== 'none';
                    // Kiểm tra đã chọn file chưa
                    if (!input || !input.files || input.files.length === 0) {
                        box.classList.add('cccd-required-error');
                        valid = false;
                    } else {
                        box.classList.remove('cccd-required-error');
                    }
                });

                if (!valid) {
                    e.preventDefault(); // Chặn submit
                    // Cuộn đến ô CCCD
                    modal.querySelector('.cccd-required-error')
                         ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }
    });

    document.addEventListener('click', e => {
        if (e.target.classList.contains('modal-overlay')) {
            closeModal(e.target);
        }
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            const active = document.querySelector('.modal-overlay:target');
            if (active) closeModal(active);
        }
    });

    window.addEventListener('hashchange', () => {
        if (!window.location.hash) {
            document.querySelectorAll('.modal-overlay').forEach(resetModal);
        }
    });
});


// ===== 3. VALIDATE FORM ĐĂNG KÝ =====
const registerForm = document.getElementById('registerForm');
if (registerForm) {
    registerForm.addEventListener('submit', function (e) {
        let valid = true;

        const name   = document.getElementById('name')?.value.trim();
        const email  = document.getElementById('email')?.value.trim();
        const pass   = document.getElementById('password')?.value;
        const repass = document.getElementById('repassword')?.value;
        const phone  = document.getElementById('phone')?.value.trim();

        const showErr = (id, msg) => {
            const el = document.getElementById(id);
            if (el) el.textContent = msg;
        };

        showErr('nameError', name ? '' : 'Vui lòng nhập họ tên');
        if (!name) valid = false;

        const emailOk = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        showErr('emailError', emailOk ? '' : 'Email không hợp lệ');
        if (!emailOk) valid = false;

        showErr('passError', pass.length >= 6 ? '' : 'Mật khẩu >= 6 ký tự');
        if (pass.length < 6) valid = false;

        showErr('repassError', pass === repass ? '' : 'Mật khẩu không khớp');
        if (pass !== repass) valid = false;

        if (phone && !/^[0-9]{10}$/.test(phone)) {
            showErr('phoneError', 'SĐT phải 10 số');
            valid = false;
        } else {
            showErr('phoneError', '');
        }

        if (!valid) e.preventDefault();
    });
}


// ===== 4. VALIDATE FORM ĐĂNG NHẬP =====
const loginForm = document.getElementById('loginForm');
if (loginForm) {
    loginForm.addEventListener('submit', function (e) {
        let valid = true;

        const email = document.getElementById('loginEmail')?.value.trim();
        const pass  = document.getElementById('loginPass')?.value;

        const showErr = (id, msg) => {
            const el = document.getElementById(id);
            if (el) el.textContent = msg;
        };

        showErr('loginEmailError', email ? '' : 'Nhập email');
        if (!email) valid = false;

        showErr('loginPassError', pass ? '' : 'Nhập mật khẩu');
        if (!pass) valid = false;

        if (!valid) e.preventDefault();
    });
}


// ===== 5. PREVIEW ẢNH CCCD =====
function previewCCCD(input) {
    const box       = input.parentElement;
    const preview   = box.querySelector('.cccd-preview');
    const text      = box.querySelector('.upload-text');
    const removeBtn = box.querySelector('.cccd-remove');

    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            text.style.display = 'none';
            removeBtn.style.display = 'flex';
            box.classList.add('has-image');
            box.classList.remove('cccd-required-error'); // Xóa lỗi khi đã chọn ảnh
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function removeCCCD(btn) {
    const box     = btn.parentElement;
    const preview = box.querySelector('.cccd-preview');
    const text    = box.querySelector('.upload-text');
    const input   = box.querySelector('input[type=file]');

    preview.src = '';
    preview.style.display = 'none';
    text.style.display = '';
    btn.style.display = 'none';
    input.value = '';
    box.classList.remove('has-image');
}


// ===== 5. THANH TÌM KIẾM PHÒNG TRÊN HEADER =====
document.addEventListener('DOMContentLoaded', function() {
    var input   = document.getElementById('searchRoom');
    var results = document.getElementById('searchResults');

    // Nếu trang không có thanh search thì bỏ qua
    if (!input || !results) return;

    // Hàm bỏ dấu tiếng Việt để so sánh dễ hơn
    function boDau(str) {
        return str.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase();
    }

    // Hàm format tiền VNĐ
    function formatVND(so) {
        return Number(so).toLocaleString('vi-VN') + 'đ';
    }

    // Khi gõ vào ô tìm kiếm
    input.addEventListener('input', function() {
        var tuKhoa = input.value.trim();

        // Nếu ô trống thì ẩn kết quả
        if (tuKhoa === '') {
            results.classList.remove('active');
            results.innerHTML = '';
            return;
        }

        var tuKhoaKhongDau = boDau(tuKhoa);

        // Lọc phòng có tên khớp với từ khóa
        var ketQua = DS_PHONG.filter(function(phong) {
            return boDau(phong.name).indexOf(tuKhoaKhongDau) !== -1;
        });

        // Tạo HTML kết quả
        var html = '';
        if (ketQua.length > 0) {
            ketQua.forEach(function(phong) {
                // Link dẫn đến modal đặt phòng trên trang chủ
                var link = BASE_URL + '#modal-' + phong.slug;
                var anh  = phong.image_url || '';

                html += '<a href="' + link + '">';
                if (anh) {
                    html += '<img src="' + BASE_URL + anh + '" alt="">';
                }
                html += '<div class="search-room-info">';
                html += '<strong>' + phong.name + '</strong>';
                html += '<small>Từ ' + formatVND(phong.price_morning) + '</small>';
                html += '</div></a>';
            });
        } else {
            html = '<div class="search-no-result">Không tìm thấy phòng nào</div>';
        }

        results.innerHTML = html;
        results.classList.add('active');
    });

    // Bấm ra ngoài thì ẩn kết quả
    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !results.contains(e.target)) {
            results.classList.remove('active');
        }
    });

    // Bấm vào ô input lại thì hiện lại kết quả (nếu có)
    input.addEventListener('focus', function() {
        if (results.innerHTML !== '' && input.value.trim() !== '') {
            results.classList.add('active');
        }
    });
});
