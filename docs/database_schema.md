# THIẾT KẾ CƠ SỞ DỮ LIỆU – HỆ THỐNG TUYỂN SINH LỚP 10

## 1. Công nghệ
Sử dụng MySQL/MariaDB trên XAMPP. PHP kết nối CSDL bằng PDO hoặc MySQLi. Các khóa chính, khóa ngoại, unique và index cần được triển khai theo sơ đồ quan hệ đã thống nhất.

## 2. Danh sách bảng và thuộc tính
Các bảng/thuộc tính dưới đây được giữ theo tài liệu thiết kế đầu vào; việc chuyển từ Node/React sang PHP không làm thay đổi mô hình dữ liệu.

### Nhóm Quản trị và hệ thống
- **KyTuyenSinh**: `MaKy` (PK), `TenKy`, `NamTuyenSinh`, `TrangThai`.
- **DotTuyenSinh**: `MaDot` (PK), `TenDot`, `LoaiDot`, `NgayBatDau`, `NgayKetThuc`, `TrangThai`, `MaKy` (FK).
- **TaiKhoan**: `MaTaiKhoan` (PK), `TenDangNhap` (Unique), `MatKhauBam`, `VaiTro`, `QuyenTruyCap`, `Email`, `Sdt`, `TrangThai`, `NgayCap`.
- **NhatKyHeThong**: `MaNhatKy` (PK), `HanhDong`, `ThoiGian`, `MaTaiKhoan` (FK), `DoiTuongTacDong`, `MaDoiTuong`.

### Nhóm Tổ chức và trường học
- **DonVi**: `MaDonVi` (PK), `TenDonVi`, `LoaiDonVi` (THCS/THPT/So), `DiaChi`, `KhuVuc`, `SDT`, `Email`, `TrangThai`.
- **TruongTHPT**: `MaTruong` (PK, FK DonVi), `TongChiTieu`, `TrangThaiHoatDong`.
- **ChiTieuTuyenSinh**: `MaChiTieu` (PK), `MaTruong` (FK), `NamHoc`, `TongChiTieu`, `LoaiDien`, `SoLuong`, `TrangThai`.
- **DiemChuan**: `MaDiemChuan` (PK), `MaTruong` (FK), `LoaiDien`, `ThuTuNguyenVong`, `MucDiem`, `TrangThai`.

### Nhóm Nhân sự và hội đồng
- **CanBo**: `MaCanBo` (PK), `HoTen`, `Sdt`, `Email`, `MonGiangDay`, `ChucVuCongTac`, `TrangThai`, `MaTaiKhoan` (FK).
- **DiemThi**: `MaDiemThi` (PK), `TenDiemThi`, `DiaDiem`, `SoPhongThi`, `TrangThai`.
- **HoiDongThi**: `MaHoiDong` (PK), `TenHoiDong`, `LoaiHoiDong` (Coi thi/Chấm thi/Phúc khảo), `SoQuyetDinh`, `ThoiGianBatDau`, `ThoiGianKetThuc`, `MaDiemThi` (FK), `TrangThai`.
- **ThanhVienHoiDong**: `MaThanhVien` (PK), `MaHoiDong` (FK), `MaCanBo` (FK), `ChucVu`.
- **PhongThi**: `MaPhongThi` (PK), `TenPhongThi`, `SucChua`, `SoGiamThiQuyDinh`, `MaDiemThi` (FK).
- **LichThi**: `MaLichThi` (PK), `NgayThi`, `BuoiThi`, `GioBatDau`, `GioKetThuc`, `MaMonThi` (FK), `MaHoiDong` (FK).
- **PhanCongCoiThi**: `MaPhanCongCoiThi` (PK), `MaCanBo` (FK), `MaHoiDong` (FK), `MaLichThi` (FK), `MaPhongThi` (FK), `NhiemVu`, `KhuVucGiamSat`, `TrangThai`, `LyDoHuy`, `ThoiGianPhanCong`.

### Nhóm Thí sinh, hồ sơ và nguyện vọng
- **ThiSinh**: `MaThiSinh` (PK), `HoTen`, `NgaySinh`, `GioiTinh`, `CCCD`, `DiaChi`, `Email`, `Sdt`, `MaTaiKhoan` (FK).
- **HoSoThiSinh**: `MaHoSo` (PK), `MaThiSinh` (FK), `LopHoc`, `SoBaoDanh`, `DangKyDuThi`, `HinhThucDangKy`, `NgayDangKy`, `TrangThaiHoSo`, `DiemUuTien`.
- **YeuCauChinhSuaHoSo**: `MaYeuCau` (PK), `MaHoSo` (FK), `NoiDungChinhSua`, `GiaTriCu`, `GiaTriMoi`, `NgayGui`, `TrangThai`.
- **NguyenVong**: `MaNguyenVong` (PK), `MaThiSinh` (FK), `MaTruong` (FK), `ThuTuNguyenVong` (1, 2, 3), `LoaiDien`, `NgayDangKy`, `TrangThai`.

### Nhóm Chấm thi, phách và điểm
- **MonThi**: `MaMonThi` (PK), `TenMonThi`, `TrangThaiKhoaDiem`, `ThoiGianKhoa`, `TrangThaiCongBo`, `TienDoNhapDiem`.
- **BiBaiThi**: `MaBi` (PK), `MaThung`, `MaMonThi` (FK), `TrangThaiNiemPhong`, `SoLuongBaiThiThucTe`, `TrangThaiPhach`, `TienDoNhapDiem`.
- **BaiThi**: `MaBaiThi` (PK), `MaBi` (FK), `MaPhach` (Unique), `SoBaoDanh`, `DiemSo`, `TrangThaiNhapDiem`, `ThoiGianCapPhach`, `ThoiGianNhapDiem`, `ThoiGianCapNhat`.
- **PhanCongChamThi**: `MaPhanCongCham` (PK), `MaBi` (FK), `MaCanBo` (FK), `LanCham` (1 hoặc 2), `TrangThai`, `LyDoHuy`, `ThoiGianPhanCong`.
- **LichSuDieuChinhDiem**: `MaDieuChinh` (PK), `MaBaiThi` (FK), `DiemCu`, `DiemMoi`, `LyDo`, `ThoiGianDieuChinh`, `MaTaiKhoan` (FK).
- **PhucKhao**: `MaPhucKhao` (PK), `MaThiSinh` (FK), `MaMonThi` (FK), `NgayDangKy`, `TrangThai`, `DiemTruocPhucKhao`, `DiemSauPhucKhao`, `GhiChu`, `ThoiGianNhapKetQua`, `MaCanBo` (FK).

### Nhóm Xét tuyển và nhập học
- **KetQuaXetTuyen**: `MaKetQuaXetTuyen` (PK), `MaThiSinh` (FK), `MaTruong` (FK), `MaNguyenVong` (FK), `DiemXetTuyen`, `KetQua`, `TrangThaiDuyet`, `TrangThaiCongBo`, `NgayCongBo`, `DotXetTuyen`.
- **XacNhanNhapHoc**: `MaXacNhan` (PK), `MaThiSinh` (FK), `MaKetQuaXetTuyen` (FK), `TrangThaiXacNhan`, `ThoiGianXacNhan`.

## 3. Lưu ý cần rà soát trước khi tạo schema.sql
- Tài liệu đầu vào ghi “24 bảng”, nhưng danh sách chi tiết hiện liệt kê **27 bảng**. Cần đối chiếu Domain Diagram và đặc tả Use Case để chốt số lượng chính xác.
- `LichThi` tham chiếu `MaMonThi`; cần bảo đảm bảng `MonThi` được tạo trước hoặc thêm khóa ngoại sau.
- Cần rà soát thống nhất `MaTruong`/`MaDonVi` giữa các bảng, đặc biệt quan hệ `TruongTHPT` – `DonVi`.
- Cần xác định kiểu dữ liệu, độ dài, NULL/NOT NULL, quy tắc ON DELETE/ON UPDATE, unique và index cho từng cột trước khi sinh SQL.
- `MaPhach` cần unique; `TenDangNhap` cần unique.
- Các cột mật khẩu chỉ lưu hash do `password_hash()` tạo ra.
- Không tự ý thêm/bớt bảng hoặc thay đổi nghiệp vụ chỉ vì chuyển công nghệ sang PHP.
