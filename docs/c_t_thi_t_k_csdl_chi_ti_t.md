# Đặc tả Thiết kế Cơ sở dữ liệu (Database Schema)

## 1. Tổng quan & Quy ước
- **Hệ quản trị CSDL:** MySQL 8.0+ / MariaDB 10.6+ (Charset: `utf8mb4`, Collation: `utf8mb4_unicode_ci`).
- **Quy ước đặt tên:** PascalCase cho tên bảng và tên cột; khóa chính bắt đầu bằng `Ma...` (hoặc `ID`).
- **Toàn vẹn dữ liệu:** Sử dụng ràng buộc khóa ngoại (`FOREIGN KEY`), duy nhất (`UNIQUE`), và kiểm tra miền giá trị (`CHECK`) để thực thi trực tiếp các Business Rules (BR) ở tầng lưu trữ.

---

## 2. Chi tiết DDL SQL (24 Thực thể)

```sql
-- ==========================================================
-- NHÓM 1: QUẢN TRỊ HỆ THỐNG & PHÂN QUYỀN
-- ==========================================================

CREATE TABLE KyTuyenSinh (
    MaKy VARCHAR(20) PRIMARY KEY,
    TenKy VARCHAR(150) NOT NULL,
    NamTuyenSinh INT NOT NULL,
    TrangThai ENUM('DangChuanBi', 'DangDienRa', 'DaKetThuc') DEFAULT 'DangChuanBi'
) ENGINE=InnoDB;

CREATE TABLE DotTuyenSinh (
    MaDot VARCHAR(20) PRIMARY KEY,
    MaKy VARCHAR(20) NOT NULL,
    TenDot VARCHAR(150) NOT NULL,
    LoaiDot ENUM('ChinhThuc', 'BoSung') NOT NULL,
    NgayBatDau DATETIME NOT NULL,
    NgayKetThuc DATETIME NOT NULL,
    TrangThai ENUM('ChuaMo', 'DangMo', 'DaDong') DEFAULT 'ChuaMo',
    FOREIGN KEY (MaKy) REFERENCES KyTuyenSinh(MaKy)
) ENGINE=InnoDB;

CREATE TABLE DonVi (
    MaDonVi VARCHAR(20) PRIMARY KEY,
    TenDonVi VARCHAR(200) NOT NULL,
    LoaiDonVi ENUM('SoGDDT', 'THCS', 'THPT') NOT NULL,
    DiaChi VARCHAR(255),
    KhuVuc VARCHAR(50),
    SDT VARCHAR(15),
    Email VARCHAR(100),
    TrangThai ENUM('DangHoatDong', 'TamNgung', 'NgungHoatDong') DEFAULT 'DangHoatDong'
) ENGINE=InnoDB;

CREATE TABLE CanBo (
    MaCanBo VARCHAR(20) PRIMARY KEY,
    MaDonVi VARCHAR(20) NOT NULL,
    HoTen VARCHAR(100) NOT NULL,
    NgaySinh DATE,
    GioiTinh ENUM('Nam', 'Nu'),
    CCCD VARCHAR(12) UNIQUE NOT NULL,
    ChucVu VARCHAR(100),
    ChuyenMon VARCHAR(100),
    Email VARCHAR(100),
    SDT VARCHAR(15),
    TrangThai ENUM('DangCongTac', 'NghiPhep', 'NgungCongTac') DEFAULT 'DangCongTac',
    FOREIGN KEY (MaDonVi) REFERENCES DonVi(MaDonVi)
) ENGINE=InnoDB;

CREATE TABLE TaiKhoan (
    MaTaiKhoan VARCHAR(20) PRIMARY KEY,
    MaCanBo VARCHAR(20) UNIQUE NULL,          -- BR02: 1 cán bộ tối đa 1 tài khoản nghiệp vụ
    TenDangNhap VARCHAR(50) NOT NULL UNIQUE, -- BR03: Duy nhất toàn hệ thống
    MatKhauBam VARCHAR(255) NOT NULL,        -- NFR01: Bcrypt hash
    VaiTro ENUM(
        'Admin', 
        'SoGDDT', 
        'TruongTHCS', 
        'TruongTHPT', 
        'ThuKyCoiThi', 
        'ThuKyChamThi', 
        'ThuKyPhucKhao', 
        'ThiSinh'
    ) NOT NULL,
    QuyenTruyCap JSON NULL,                  -- Phạm vi dữ liệu (VD: {"maDonVi": "THCS01", "maDiemThi": "DT01"})
    Email VARCHAR(100),
    SDT VARCHAR(15),
    TrangThai ENUM('DangHoatDong', 'DaKhoa') DEFAULT 'DangHoatDong',
    NgayCap DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (MaCanBo) REFERENCES CanBo(MaCanBo)
) ENGINE=InnoDB;

CREATE TABLE NhatKyHeThong (
    MaNhatKy BIGINT AUTO_INCREMENT PRIMARY KEY,
    MaTaiKhoan VARCHAR(20) NOT NULL,
    HanhDong VARCHAR(100) NOT NULL,          -- BR04, BR22: Cấp TK, Khóa TK, Sửa điểm, Phân công...
    DoiTuongTacDong VARCHAR(50) NOT NULL,
    MaDoiTuong VARCHAR(50) NOT NULL,
    ChiTiet JSON NULL,
    ThoiGian DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (MaTaiKhoan) REFERENCES TaiKhoan(MaTaiKhoan)
) ENGINE=InnoDB;

-- ==========================================================
-- NHÓM 2: CHỈ TIÊU, HỒ SƠ THÍ SINH & NGUYỆN VỌNG
-- ==========================================================

CREATE TABLE ChiTieuTuyenSinh (
    MaChiTieu VARCHAR(20) PRIMARY KEY,
    MaTruong VARCHAR(20) NOT NULL,
    MaKy VARCHAR(20) NOT NULL,
    LoaiDien ENUM('Thuong', 'TuyenThang', 'CuTuyen', 'Chuyen') DEFAULT 'Thuong',
    SoLuong INT NOT NULL CHECK (SoLuong >= 0), -- BR06: Không âm
    TrangThai ENUM('HieuLuc', 'HetHieuLuc') DEFAULT 'HieuLuc',
    UNIQUE KEY uq_truong_ky_dien (MaTruong, MaKy, LoaiDien), -- BR06: Không trùng lặp
    FOREIGN KEY (MaTruong) REFERENCES DonVi(MaDonVi),
    FOREIGN KEY (MaKy) REFERENCES KyTuyenSinh(MaKy)
) ENGINE=InnoDB;

CREATE TABLE ThiSinh (
    MaThiSinh VARCHAR(20) PRIMARY KEY,
    MaTaiKhoan VARCHAR(20) UNIQUE NULL,
    MaTruongTHCS VARCHAR(20) NOT NULL,
    HoTen VARCHAR(100) NOT NULL,
    NgaySinh DATE NOT NULL,
    GioiTinh ENUM('Nam', 'Nu') NOT NULL,
    CCCD VARCHAR(12) UNIQUE NOT NULL,
    DiaChi VARCHAR(255),
    Email VARCHAR(100),
    SDT VARCHAR(15),
    FOREIGN KEY (MaTaiKhoan) REFERENCES TaiKhoan(MaTaiKhoan),
    FOREIGN KEY (MaTruongTHCS) REFERENCES DonVi(MaDonVi)
) ENGINE=InnoDB;

CREATE TABLE HoSoThiSinh (
    MaHoSo VARCHAR(20) PRIMARY KEY,
    MaThiSinh VARCHAR(20) NOT NULL UNIQUE,
    MaKy VARCHAR(20) NOT NULL,
    LopHoc VARCHAR(20),
    SoBaoDanh VARCHAR(20) UNIQUE NULL,
    DangKyDuThi BOOLEAN DEFAULT TRUE,        -- TRUE: Dự thi, FALSE: Không dự thi
    HinhThucDangKy VARCHAR(50) DEFAULT 'TrucTuyen',
    NgayDangKy DATETIME DEFAULT CURRENT_TIMESTAMP,
    TrangThaiHoSo ENUM('ChoDuyet', 'DaDuyet', 'TuChoi', 'DaKhoa') DEFAULT 'ChoDuyet',
    DiemUuTien DECIMAL(4,2) DEFAULT 0.00,
    DiemTB_Lop9 DECIMAL(4,2) DEFAULT 0.00,   -- Tiêu chí phụ xét tuyển khi bằng điểm
    FOREIGN KEY (MaThiSinh) REFERENCES ThiSinh(MaThiSinh),
    FOREIGN KEY (MaKy) REFERENCES KyTuyenSinh(MaKy)
) ENGINE=InnoDB;

CREATE TABLE NguyenVong (
    MaNguyenVong VARCHAR(20) PRIMARY KEY,
    MaThiSinh VARCHAR(20) NOT NULL,
    MaTruongTHPT VARCHAR(20) NOT NULL,
    ThuTuNguyenVong TINYINT NOT NULL CHECK (ThuTuNguyenVong IN (1, 2, 3)), -- BR12: Tối đa 3 NV
    LoaiDien VARCHAR(50) DEFAULT 'Thuong',
    NgayDangKy DATETIME DEFAULT CURRENT_TIMESTAMP,
    TrangThai ENUM('DangDangKy', 'DaXacNhan', 'DaHuy') DEFAULT 'DangDangKy',
    UNIQUE KEY uq_ts_thutu (MaThiSinh, ThuTuNguyenVong),
    UNIQUE KEY uq_ts_truong (MaThiSinh, MaTruongTHPT),
    FOREIGN KEY (MaThiSinh) REFERENCES ThiSinh(MaThiSinh),
    FOREIGN KEY (MaTruongTHPT) REFERENCES DonVi(MaDonVi)
) ENGINE=InnoDB;

-- ==========================================================
-- NHÓM 3: TỔ CHỨC ĐIỂM THI, HỘI ĐỒNG & COI THI
-- ==========================================================

CREATE TABLE DiemThi (
    MaDiemThi VARCHAR(20) PRIMARY KEY,
    MaKy VARCHAR(20) NOT NULL,
    MaTruongDatDiem VARCHAR(20) NOT NULL,
    TenDiemThi VARCHAR(150) NOT NULL,
    DiaChi VARCHAR(255),
    SoPhongToiDa INT NOT NULL,
    TrangThai ENUM('ChuanBi', 'SanSang', 'DangThi', 'HoanThanh') DEFAULT 'ChuanBi',
    FOREIGN KEY (MaKy) REFERENCES KyTuyenSinh(MaKy),
    FOREIGN KEY (MaTruongDatDiem) REFERENCES DonVi(MaDonVi)
) ENGINE=InnoDB;

CREATE TABLE PhongThi (
    MaPhongThi VARCHAR(20) PRIMARY KEY,
    MaDiemThi VARCHAR(20) NOT NULL,
    TenPhong VARCHAR(50) NOT NULL,
    SucChuaToiDa INT NOT NULL DEFAULT 24,
    SoGiamThiQuyDinh TINYINT NOT NULL DEFAULT 2, -- BR17
    FOREIGN KEY (MaDiemThi) REFERENCES DiemThi(MaDiemThi)
) ENGINE=InnoDB;

CREATE TABLE MonThi (
    MaMonThi VARCHAR(20) PRIMARY KEY,
    TenMonThi VARCHAR(100) NOT NULL,
    HeSo INT NOT NULL DEFAULT 1,
    TrangThaiKhoaDiem ENUM('ChuaKhoa', 'DaKhoa') DEFAULT 'ChuaKhoa', -- BR23
    ThoiGianKhoa DATETIME NULL,
    TrangThaiCongBo ENUM('ChuaCongBo', 'DaCongBo') DEFAULT 'ChuaCongBo',
    TienDoNhapDiem DECIMAL(5,2) DEFAULT 0.00
) ENGINE=InnoDB;

CREATE TABLE LichThi (
    MaLichThi VARCHAR(20) PRIMARY KEY,
    MaKy VARCHAR(20) NOT NULL,
    MaMonThi VARCHAR(20) NOT NULL,
    NgayThi DATE NOT NULL,
    BuoiThi ENUM('Sang', 'Chieu') NOT NULL,
    GioBatDau TIME NOT NULL,
    ThoiGianLamBai INT NOT NULL,             -- Tính bằng phút
    FOREIGN KEY (MaKy) REFERENCES KyTuyenSinh(MaKy),
    FOREIGN KEY (MaMonThi) REFERENCES MonThi(MaMonThi)
) ENGINE=InnoDB;

CREATE TABLE HoiDongThi (
    MaHoiDong VARCHAR(20) PRIMARY KEY,
    MaDiemThi VARCHAR(20) NOT NULL UNIQUE,   -- BR14: Mỗi điểm thi tối đa 1 hội đồng
    TenHoiDong VARCHAR(200) NOT NULL,
    SoQuyetDinh VARCHAR(50) NOT NULL,
    NgayThanhLap DATE NOT NULL,
    ThoiGianBatDau DATETIME NOT NULL,
    ThoiGianKetThuc DATETIME NOT NULL,
    TrangThai ENUM('HoatDong', 'KetThuc') DEFAULT 'HoatDong',
    FOREIGN KEY (MaDiemThi) REFERENCES DiemThi(MaDiemThi)
) ENGINE=InnoDB;

CREATE TABLE ThanhVienHoiDong (
    MaThanhVien VARCHAR(20) PRIMARY KEY,
    MaHoiDong VARCHAR(20) NOT NULL,
    MaCanBo VARCHAR(20) NOT NULL,
    ChucVuHoiDong ENUM('TruongHoiDong', 'PhoHoiDong', 'ThuKy', 'UyVien') NOT NULL, -- BR14
    FOREIGN KEY (MaHoiDong) REFERENCES HoiDongThi(MaHoiDong),
    FOREIGN KEY (MaCanBo) REFERENCES CanBo(MaCanBo)
) ENGINE=InnoDB;

CREATE TABLE PhanCongCoiThi (
    MaPhanCongCoi VARCHAR(20) PRIMARY KEY,
    MaHoiDong VARCHAR(20) NOT NULL,
    MaLichThi VARCHAR(20) NOT NULL,
    MaPhongThi VARCHAR(20) NOT NULL,
    MaCanBo VARCHAR(20) NOT NULL,
    NhiemVu ENUM('GiamThi1', 'GiamThi2', 'GiamSat') NOT NULL,
    TrangThai ENUM('DaPhanCong', 'HoanThanh', 'VangMat') DEFAULT 'DaPhanCong',
    FOREIGN KEY (MaHoiDong) REFERENCES HoiDongThi(MaHoiDong),
    FOREIGN KEY (MaLichThi) REFERENCES LichThi(MaLichThi),
    FOREIGN KEY (MaPhongThi) REFERENCES PhongThi(MaPhongThi),
    FOREIGN KEY (MaCanBo) REFERENCES CanBo(MaCanBo)
) ENGINE=InnoDB;

-- ==========================================================
-- NHÓM 4: LÀM PHÁCH, CHẤM ĐIỂM & PHÚC KHẢO
-- ==========================================================

CREATE TABLE BiBaiThi (
    MaBi VARCHAR(20) PRIMARY KEY,
    MaDiemThi VARCHAR(20) NOT NULL,
    MaThung VARCHAR(20) NOT NULL,
    MaMonThi VARCHAR(20) NOT NULL,
    TrangThaiNiemPhong ENUM('DaNiemPhong', 'DaMo') DEFAULT 'DaNiemPhong',
    SoLuongBaiThiThucTe INT NOT NULL,
    TrangThaiPhach ENUM('ChuaCapPhach', 'DaCapPhach') DEFAULT 'ChuaCapPhach',
    TienDoNhapDiem DECIMAL(5,2) DEFAULT 0.00,
    FOREIGN KEY (MaDiemThi) REFERENCES DiemThi(MaDiemThi),
    FOREIGN KEY (MaMonThi) REFERENCES MonThi(MaMonThi)
) ENGINE=InnoDB;

CREATE TABLE PhanCongChamThi (
    MaPhanCongCham VARCHAR(20) PRIMARY KEY,
    MaBi VARCHAR(20) NOT NULL,
    MaCanBo VARCHAR(20) NOT NULL,
    VaiTroCham ENUM('Cham1', 'Cham2', 'ChamKiemTra') NOT NULL,
    NgayPhanCong DATETIME DEFAULT CURRENT_TIMESTAMP,
    TrangThai ENUM('DangCham', 'DaHoanThanh') DEFAULT 'DangCham',
    FOREIGN KEY (MaBi) REFERENCES BiBaiThi(MaBi),
    FOREIGN KEY (MaCanBo) REFERENCES CanBo(MaCanBo)
) ENGINE=InnoDB;

CREATE TABLE BaiThi (
    MaBaiThi VARCHAR(20) PRIMARY KEY,
    MaBi VARCHAR(20) NOT NULL,
    MaThiSinh VARCHAR(20) NOT NULL,
    MaMonThi VARCHAR(20) NOT NULL,
    MaPhach VARCHAR(30) UNIQUE NULL,         -- BR18: Duy nhất, ẩn danh khi chấm
    ThoiGianCapPhach DATETIME NULL,
    DiemThi DECIMAL(4,2) NULL CHECK (DiemThi >= 0 AND DiemThi <= 10), -- BR21
    TrangThaiNhapDiem ENUM('ChuaNhap', 'DaNhap') DEFAULT 'ChuaNhap',
    ThoiGianNhapDiem DATETIME NULL,
    ThoiGianCapNhat DATETIME NULL,
    UNIQUE KEY uq_ts_monthi (MaThiSinh, MaMonThi),
    FOREIGN KEY (MaBi) REFERENCES BiBaiThi(MaBi),
    FOREIGN KEY (MaThiSinh) REFERENCES ThiSinh(MaThiSinh),
    FOREIGN KEY (MaMonThi) REFERENCES MonThi(MaMonThi)
) ENGINE=InnoDB;

CREATE TABLE LichSuDieuChinhDiem (
    MaDieuChinh BIGINT AUTO_INCREMENT PRIMARY KEY,
    MaBaiThi VARCHAR(20) NOT NULL,
    MaTaiKhoan VARCHAR(20) NOT NULL,
    DiemCu DECIMAL(4,2) NOT NULL,
    DiemMoi DECIMAL(4,2) NOT NULL CHECK (DiemMoi >= 0 AND DiemMoi <= 10),
    LyDo TEXT NOT NULL,                      -- BR22: Bắt buộc có lý do
    ThoiGianDieuChinh DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (MaBaiThi) REFERENCES BaiThi(MaBaiThi),
    FOREIGN KEY (MaTaiKhoan) REFERENCES TaiKhoan(MaTaiKhoan)
) ENGINE=InnoDB;

CREATE TABLE PhucKhao (
    MaPhucKhao VARCHAR(20) PRIMARY KEY,
    MaBaiThi VARCHAR(20) NOT NULL UNIQUE,    -- BR25: Mỗi bài thi tối đa 1 đơn phúc khảo
    MaThiSinh VARCHAR(20) NOT NULL,
    NgayDangKy DATETIME DEFAULT CURRENT_TIMESTAMP,
    TrangThai ENUM('ChoXuLy', 'DaTiepNhan', 'DaXuLy', 'TuChoi') DEFAULT 'ChoXuLy',
    DiemTruocPhucKhao DECIMAL(4,2) NOT NULL,
    DiemSauPhucKhao DECIMAL(4,2) NULL CHECK (DiemSauPhucKhao >= 0 AND DiemSauPhucKhao <= 10),
    GhiChu TEXT NULL,
    MaCanBoXuLy VARCHAR(20) NULL,
    ThoiGianNhapKetQua DATETIME NULL,
    FOREIGN KEY (MaBaiThi) REFERENCES BaiThi(MaBaiThi),
    FOREIGN KEY (MaThiSinh) REFERENCES ThiSinh(MaThiSinh)
) ENGINE=InnoDB;

-- ==========================================================
-- NHÓM 5: XÉT TUYỂN & NHẬP HỌC
-- ==========================================================

CREATE TABLE KetQuaXetTuyen (
    MaKetQuaXetTuyen VARCHAR(20) PRIMARY KEY,
    MaThiSinh VARCHAR(20) NOT NULL,
    MaTruongTHPT VARCHAR(20) NOT NULL,
    MaNguyenVong VARCHAR(20) NULL,
    DotXetTuyen ENUM('ChinhThuc', 'BoSung') NOT NULL,
    DiemXetTuyen DECIMAL(5,2) NOT NULL,
    KetQua ENUM('TrungTuyen', 'KhongTrungTuyen') NOT NULL,
    TrangThaiDuyet ENUM('TamThoi', 'DaPheDuyet') DEFAULT 'TamThoi', -- BR28
    TrangThaiCongBo ENUM('ChuaCongBo', 'DaCongBo') DEFAULT 'ChuaCongBo',
    NgayCongBo DATETIME NULL,
    TrangThaiNhapHoc ENUM('ChuaXacNhan', 'DaNhapHoc', 'KhongNhapHoc') DEFAULT 'ChuaXacNhan', -- BR29
    ThoiGianXacNhan DATETIME NULL,
    FOREIGN KEY (MaThiSinh) REFERENCES ThiSinh(MaThiSinh),
    FOREIGN KEY (MaTruongTHPT) REFERENCES DonVi(MaDonVi),
    FOREIGN KEY (MaNguyenVong) REFERENCES NguyenVong(MaNguyenVong)
) ENGINE=InnoDB;
```