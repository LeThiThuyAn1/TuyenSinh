# Đặc tả Kỹ thuật Back-end & API Contracts

## 1. Kiến trúc & Quy chuẩn chung
- **Tech Stack đề xuất:** Node.js (Express/Fastify) hoặc Java Spring Boot / .NET Core.
- **Xác thực & Phân quyền:** JWT (JSON Web Token) truyền qua Header `Authorization: Bearer <token>`.
- **Payload JWT:**
  ```json
  {
    "maTaiKhoan": "TK001",
    "vaiTro": "ThuKyChamThi",
    "quyenTruyCap": {
      "maDonVi": "SO_GDDT",
      "maDiemThi": "DT01"
    }
  }
  ```
- **Cấu trúc Response chuẩn (Mọi API bắt buộc tuân thủ):**
  ```json
  {
    "success": true,
    "message": "Thông báo tiếng Việt rõ ràng theo ngữ cảnh Use Case",
    "data": {},
    "errors": []
  }
  ```

---

## 2. Danh sách API Endpoints & Validation Rules

### 2.1. Nhóm Xác thực & Quản trị (UC01 - UC05)

#### `POST /api/auth/login` (UC01 - Đăng nhập)
- **Role:** Public
- **Request Body:**
  ```json
  { "tenDangNhap": "admin", "matKhau": "123456" }
  ```
- **Logic:** Kiểm tra `TrangThai == 'DangHoatDong'`, đối chiếu `MatKhauBam` (Bcrypt). Nếu tài khoản bị khóa trả về HTTP `403` với thông báo *"Tài khoản đã bị khóa, vui lòng liên hệ quản trị viên"*.

#### `POST /api/admin/accounts` (UC02 - Cấp tài khoản cán bộ)
- **Role:** `Admin`
- **Request Body:**
  ```json
  {
    "maCanBo": "CB012",
    "tenDangNhap": "thuky_dt01",
    "vaiTro": "ThuKyCoiThi",
    "quyenTruyCap": { "maDiemThi": "DT01" }
  }
  ```
- **Validation & Business Rules:**
  - **BR02:** Kiểm tra `CanBo` tồn tại, `TrangThai == 'DangCongTac'` và chưa có `TaiKhoan`.
  - **BR03:** `tenDangNhap` chưa tồn tại trong bảng `TaiKhoan`.
  - Tự động sinh mật khẩu ngẫu nhiên (hoặc mật khẩu mặc định), băm Bcrypt và ghi log `NhatKyHeThong`.

#### `PATCH /api/admin/accounts/:maTaiKhoan/status` (UC03 - Khóa/Mở khóa tài khoản)
- **Role:** `Admin`
- **Request Body:** `{ "trangThai": "DaKhoa", "lyDo": "Hết nhiệm kỳ coi thi" }`
- **Logic:** Cập nhật `TrangThai` và ghi `NhatKyHeThong` (BR04).

---

### 2.2. Nhóm Quản lý Dữ liệu & Hồ sơ Thí sinh (UC06 - UC12)

#### `POST /api/schools/quotas` (UC05 - Thiết lập chỉ tiêu tuyển sinh)
- **Role:** `SoGDDT`
- **Request Body:**
  ```json
  {
    "maTruong": "THPT01",
    "maKy": "KY2026",
    "loaiDien": "Thuong",
    "soLuong": 450
  }
  ```
- **Validation:** **BR06:** `soLuong >= 0`; không trùng cặp `(maTruong, maKy, loaiDien)`.

#### `POST /api/thcs/candidates` (UC06 - Nhập/Import thí sinh THCS)
- **Role:** `TruongTHCS`
- **Request Body:**
  ```json
  {
    "hoTen": "Nguyễn Văn An",
    "ngaySinh": "2011-05-12",
    "gioiTinh": "Nam",
    "cccd": "034211009988",
    "lopHoc": "9A1",
    "diemUuTien": 0.5,
    "diemTBLop9": 8.6
  }
  ```
- **Validation:** **BR08:** Hệ thống tự động lấy `MaTruongTHCS` từ `quyenTruyCap.maDonVi` của token cán bộ THCS đang đăng nhập. Kiểm tra trùng `CCCD`.

#### `POST /api/admission/preferences` (UC09 - Đăng ký nguyện vọng)
- **Role:** `ThiSinh` (hoặc `TruongTHCS` hỗ trợ nhập)
- **Request Body:**
  ```json
  {
    "maThiSinh": "TS001",
    "dangKyDuThi": true,
    "nguyenVongs": [
      { "thuTu": 1, "maTruongTHPT": "THPT01" },
      { "thuTu": 2, "maTruongTHPT": "THPT02" },
      { "thuTu": 3, "maTruongTHPT": "THPT03" }
    ]
  }
  ```
- **Validation:**
  - Kiểm tra `DotTuyenSinh` đang ở trạng thái `DangMo` và `HoSoThiSinh` chưa bị `DaKhoa`.
  - **BR11:** Nếu `dangKyDuThi == false`, mảng `nguyenVongs` phải rỗng.
  - **BR12:** Nếu `dangKyDuThi == true`, số lượng nguyện vọng từ 1 đến 3, không trùng `maTruongTHPT`, thứ tự `1, 2, 3` hợp lệ.

---

### 2.3. Nhóm Tổ chức Thi, Làm phách & Chấm điểm (UC13 - UC21)

#### `POST /api/exam/councils` (UC17 - Thành lập Hội đồng thi)
- **Role:** `SoGDDT`
- **Request Body:**
  ```json
  {
    "maDiemThi": "DT01",
    "tenHoiDong": "Hội đồng coi thi THPT Chuyên",
    "soQuyetDinh": "120/QĐ-SGDĐT",
    "thoiGianBatDau": "2026-06-01T07:00:00",
    "thoiGianKetThuc": "2026-06-03T17:00:00",
    "thanhViens": [
      { "maCanBo": "CB01", "chucVuHoiDong": "TruongHoiDong" },
      { "maCanBo": "CB02", "chucVuHoiDong": "PhoHoiDong" },
      { "maCanBo": "CB03", "chucVuHoiDong": "ThuKy" }
    ]
  }
  ```
- **Validation:**
  - **BR14:** Điểm thi chưa có hội đồng; bắt buộc có đủ 3 chức vụ `TruongHoiDong`, `PhoHoiDong`, `ThuKy`.
  - **BR15:** Kiểm tra các `maCanBo` không tham gia hội đồng khác có khoảng thời gian giao nhau.

#### `POST /api/exam/invigilation` (UC16 - Phân công coi thi)
- **Role:** `ThuKyCoiThi`
- **Request Body:**
  ```json
  {
    "maHoiDong": "HD01",
    "maLichThi": "LT01",
    "maPhongThi": "P01",
    "maCanBo": "CB05",
    "nhiemVu": "GiamThi1"
  }
  ```
- **Validation:**
  - **BR16:** `maCanBo` chưa được phân công ở bất kỳ phòng thi nào khác trong cùng `NgayThi` và `BuoiThi` của `maLichThi`.
  - **BR17:** Tổng số giám thị đã phân công vào `maPhongThi` trong buổi thi đó `< PhongThi.SoGiamThiQuyDinh`.

#### `POST /api/exam/encryption/generate` (UC21 - Dồn túi & Đánh số phách)
- **Role:** `SoGDDT`
- **Request Body:** `{ "maDiemThi": "DT01", "maMonThi": "TOAN" }`
- **Validation & Logic:**
  - **BR18:** Kiểm tra tổng `SoLuongBaiThiThucTe` của các bì thuộc điểm thi/môn thi khớp với số lượng bài thi thực tế.
  - Sinh chuỗi `MaPhach` ngẫu nhiên, duy nhất toàn hệ thống (không chứa quy luật suy ngược ra `SoBaoDanh`).
  - Cập nhật `BiBaiThi.TrangThaiPhach = 'DaCapPhach'`.

#### `GET /api/exam/scores/sheet/:maBi` (UC13 - Lấy phiếu nhập điểm theo Bì)
- **Role:** `ThuKyChamThi`
- **Security Rule (CRITICAL):** Tuyệt đối **KHÔNG** join hoặc trả về `MaThiSinh`, `SoBaoDanh`, `HoTen`, `CCCD`. Chỉ trả về:
  ```json
  {
    "maBi": "BI01",
    "maMonThi": "TOAN",
    "trangThaiKhoaDiem": "ChuaKhoa",
    "danhSachBaiThi": [
      { "maBaiThi": "BT01", "maPhach": "PH_882910", "diemThi": null, "trangThaiNhapDiem": "ChuaNhap" }
    ]
  }
  ```

#### `POST /api/exam/scores/batch` (UC13 - Nhập điểm theo lô)
- **Role:** `ThuKyChamThi`
- **Request Body:**
  ```json
  {
    "maBi": "BI01",
    "danhSachDiem": [
      { "maPhach": "PH_882910", "diemSo": 8.5 }
    ]
  }
  ```
- **Validation:**
  - **BR23:** Kiểm tra `MonThi.TrangThaiKhoaDiem == 'ChuaKhoa'`.
  - **BR21:** `0 <= diemSo <= 10` (bước nhảy hợp lệ, VD: 0.25). Nếu bài thi đã có `TrangThaiNhapDiem == 'DaNhap'`, bỏ qua hoặc báo lỗi không cho ghi đè trực tiếp.
  - Tính lại tỷ lệ `TienDoNhapDiem` cho `BiBaiThi` và `MonThi`.

#### `PUT /api/exam/scores/:maPhach` (UC13 - Điều chỉnh điểm đã nhập)
- **Role:** `ThuKyChamThi`
- **Request Body:** `{ "diemMoi": 8.75, "lyDo": "Nhập nhầm điểm câu hình học" }`
- **Validation:**
  - **BR23:** `MonThi.TrangThaiKhoaDiem == 'ChuaKhoa'`.
  - **BR22:** `lyDo` bắt buộc không được để trống. Lưu bản ghi vào `LichSuDieuChinhDiem` và `NhatKyHeThong`.

#### `POST /api/exam/scores/lock/:maMonThi` (UC13 - Khóa điểm môn thi)
- **Role:** `ThuKyChamThi`
- **Validation:** **BR23:** Bắt buộc `MonThi.TienDoNhapDiem == 100.00`. Cập nhật `TrangThaiKhoaDiem = 'DaKhoa'`.

---

### 2.4. Nhóm Phúc khảo, Xét tuyển & Nhập học (UC15, UC19, UC22, UC23, UC24)

#### `POST /api/regrading/requests` (UC15 - Thí sinh đăng ký phúc khảo)
- **Role:** `ThiSinh`
- **Request Body:** `{ "maBaiThi": "BT01" }`
- **Validation:**
  - **BR24:** Điểm thi môn đó đã ở trạng thái `DaCongBo` và đang trong thời hạn nhận đơn phúc khảo.
  - **BR25:** Chưa tồn tại bản ghi nào trong bảng `PhucKhao` có cùng `maBaiThi`.

#### `POST /api/regrading/results` (UC15 - Ghi nhận kết quả chấm phúc khảo)
- **Role:** `ThuKyPhucKhao`
- **Request Body:** `{ "maPhach": "PH_882910", "diemSauPhucKhao": 9.0, "ghiChu": "Cộng sót điểm ý 2b" }`
- **Validation:** **BR26:** Bài thi phải có đơn phúc khảo trạng thái `ChoXuLy` hoặc `DaTiepNhan`. Cập nhật `PhucKhao`, cập nhật `BaiThi.DiemThi` và ghi log.

#### `POST /api/admission/run` (UC19 - Chạy xét tuyển tự động)
- **Role:** `SoGDDT`
- **Request Body:** `{ "maKy": "KY2026" }`
- **Logic:** Gọi `AdmissionService.runAdmissionAlgorithm()` (chi tiết tại `admission_mechanism.md`), lưu kết quả với `TrangThaiDuyet = 'TamThoi'`.

#### `POST /api/admission/approve` (UC19 & UC23 - Phê duyệt & Công bố kết quả)
- **Role:** `SoGDDT`
- **Request Body:** `{ "maKy": "KY2026", "action": "PUBLISH" }`
- **Validation:** **BR28:** Chỉ cho phép `PUBLISH` (`TrangThaiCongBo = 'DaCongBo'`) khi toàn bộ bản ghi đã được chuyển sang `TrangThaiDuyet = 'DaPheDuyet'`.

#### `POST /api/admission/confirm-enrollment` (UC22 - Thí sinh xác nhận nhập học)
- **Role:** `ThiSinh`
- **Request Body:** `{ "maKetQuaXetTuyen": "KQ001", "xacNhan": true }`
- **Validation:** **BR29:** Chỉ thí sinh có `KetQua == 'TrungTuyen'` và trong thời hạn xác nhận mới được thực hiện. Cập nhật `TrangThaiNhapHoc = 'DaNhapHoc'`.

---

## 3. Máy trạng thái (State Machines)

```text
[Vòng đời Điểm Bài Thi & Môn Thi]
ChuaCapPhach ──(UC21: Cấp phách)──► DaCapPhach ──(UC14: Phân công chấm)──► DangCham
                                                                              │
                                                                    (UC13: Nhập điểm 100%)
                                                                              ▼
[Khóa UI nhập/sửa thường] ◄──(UC13: Khóa điểm)── DaNhapDuDiem (TrangThaiKhoaDiem = ChuaKhoa)
        │
        └──(UC15: Ghi nhận kết quả phúc khảo)──► Cập nhật DiemSauPhucKhao (Chỉ qua luồng Phúc khảo)

[Vòng đời Xét tuyển & Nhập học]
ChuaXetTuyen ──(UC19: Chạy thuật toán)──► TamThoi ──(Sở phê duyệt)──► DaPheDuyet
                                                                          │
                                                              (UC23: Công bố kết quả)
                                                                          ▼
[UC24: Xét tuyển bổ sung] ◄──(Nếu thiếu chỉ tiêu)── DaCongBo ──(UC22: Thí sinh xác nhận)──► DaNhapHoc / KhongNhapHoc
```