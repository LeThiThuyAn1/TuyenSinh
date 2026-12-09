<?php
// Xác định trang chính sau khi đăng nhập.
function getControllerByRole($role) {
    switch ($role) {
        case 'Admin': return 'admin';
        case 'SoGDDT': return 'sogddt';
        case 'THCS': return 'thcs';
        case 'THPT': return 'thpt';
        case 'ThuKyCoiThi':
        case 'HoiDongThi': return 'coithi';
        case 'ThuKyChamThi':
        case 'HoiDongCham': return 'chamthi';
        case 'ThuKyPhucKhao':
        case 'HoiDongPhucKhao': return 'phuckhao';
        case 'ThiSinh': return 'thisinh';
        default: return 'auth';
    }
}
