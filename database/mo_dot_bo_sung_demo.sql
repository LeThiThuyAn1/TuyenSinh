-- Chon CSDL dung voi cau hinh Model/connect.php (DB_NAME mac dinh: tuyensinh10).
USE `tuyensinh10`;

-- CHI DUNG DE KIEM THU DU LIEU MAU TREN XAMPP
-- Mo DOT-02 trong 30 ngay ke tu hom nay va dong thoi han xac nhan nhap hoc chinh thuc.
-- Khong chay tren moi truong that neu So GD&DT chua phe duyet mo dot.

UPDATE DotTuyenSinh
SET NgayBatDau = DATE_SUB(CURDATE(), INTERVAL 1 DAY),
    NgayKetThuc = DATE_ADD(CURDATE(), INTERVAL 30 DAY),
    TrangThai = 'DangMo'
WHERE MaDot = 'DOT-02';

UPDATE DotTuyenSinh
SET NgayKetThuc = DATE_SUB(CURDATE(), INTERVAL 1 DAY),
    TrangThai = 'DaDong'
WHERE MaDot = 'HAN-NHAPHOC';

-- Kiem tra lai thoi han sau khi mo dot demo.
SELECT MaDot, TenDot, NgayBatDau, NgayKetThuc, TrangThai
FROM DotTuyenSinh
WHERE MaDot IN ('DOT-02', 'HAN-NHAPHOC');
