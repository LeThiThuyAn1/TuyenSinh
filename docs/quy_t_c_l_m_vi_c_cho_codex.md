# AGENTS.md - Quy tắc phát triển Hệ thống Tuyển sinh Lớp 10

Tài liệu này định nghĩa các ràng buộc kiến trúc, bảo mật và quy trình phát triển bắt buộc dành cho AI Coding Agent (Codex) khi triển khai dự án.

## 1. Nguồn sự thật duy nhất (Single Source of Truth)
- Mọi thiết kế bảng, tên cột, kiểu dữ liệu và ràng buộc phải tuân thủ tuyệt đối `docs/database_schema.md`.
- Mọi API endpoint, cấu trúc JSON Request/Response và HTTP status code phải tuân thủ `docs/backend_specs.md`.
- Logic tính điểm xét tuyển, phân bổ chỉ tiêu NV1-NV2-NV3 và tiêu chí phụ phải cài đặt chính xác theo `docs/admission_mechanism.md`.

## 2. Nguyên tắc Bảo mật & Toàn vẹn Nghiệp vụ (Bắt buộc)
1. **Ẩn danh tuyệt đối khi chấm thi (Blind Grading):**
   - Trong tất cả các API thuộc luồng chấm thi và phúc khảo (`/api/exam/scores/*`, `/api/regrading/results`), tuyệt đối **KHÔNG** trả về `MaThiSinh`, `SoBaoDanh`, `HoTen` hoặc `CCCD`. Chỉ sử dụng `MaPhach` làm định danh duy nhất.
2. **Kiểm soát khóa điểm (Score Locking):**
   - Khi `MonThi.TrangThaiKhoaDiem == 'DaKhoa'`, mọi API nhập điểm mới (`POST /api/exam/scores/batch`) hoặc sửa điểm thường (`PUT /api/exam/scores/:maPhach`) đều phải từ chối với HTTP `403`. Điểm chỉ được cập nhật thông qua luồng xử lý phúc khảo (`POST /api/regrading/results`).
3. **Nhật ký kiểm toán (Audit Logging):**
   - Mọi thao tác nhạy cảm: cấp/khóa tài khoản, phân công coi thi/chấm thi, điều chỉnh điểm, ghi nhận kết quả phúc khảo và phê duyệt xét tuyển bắt buộc phải ghi nhận vào bảng `NhatKyHeThong`.
4. **Phân quyền theo phạm vi (Scope-based RBAC):**
   - Cán bộ `TruongTHCS` chỉ được xem và thao tác trên thí sinh có `MaTruongTHCS` khớp với `quyenTruyCap.maDonVi` trong JWT.
   - `ThuKyCoiThi` chỉ được thao tác trên `MaDiemThi` được phân công.

## 3. Ngôn ngữ & Giao diện người dùng (UI/UX)
- Toàn bộ nhãn giao diện (labels), nút bấm, placeholder, thông báo lỗi validation và thông báo thành công từ API phải sử dụng **Tiếng Việt** chuẩn xác theo thuật ngữ giáo dục (VD: *Số báo danh, Mã phách, Hội đồng coi thi, Nguyện vọng 1, Phúc khảo*).
- Định dạng ngày hiển thị trên UI theo chuẩn `DD/MM/YYYY` (hoặc `DD/MM/YYYY HH:mm`), định dạng điểm số làm tròn 2 chữ số thập phân (`0.00` - `10.00`).

## 4. Thứ tự triển khai chuẩn (Execution Order)
1. **Bước 1 (Database):** Khởi tạo `database/schema.sql` và `database/seed.sql` chứa đầy đủ dữ liệu mẫu cho 8 vai trò người dùng, 1 kỳ tuyển sinh, 3 trường THPT, 2 trường THCS và danh sách thí sinh mẫu.
2. **Bước 2 (Back-end & Unit Tests):** Xây dựng các tầng `Model -> Repository -> Service -> Controller -> Middleware`. Viết Unit Test kiểm chứng thuật toán xét tuyển tại `admission.service.test.js` (bao phủ cả trường hợp thiếu chỉ tiêu NV1, dồn chỉ tiêu NV2 sang NV3 và bằng điểm xét tiêu chí phụ).
3. **Bước 3 (Front-end):** Xây dựng giao diện phân luồng theo `VaiTro` sau khi đăng nhập, tích hợp đầy đủ các form nghiệp vụ và bảng biểu thống kê.