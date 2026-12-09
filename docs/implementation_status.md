# Đối chiếu chức năng PHP MVC

Nguồn chuẩn: `README.md`, `backend_specs.md`, `frontend_specs.md`, `database_schema.md`, `security_and_logging.md`. Các bản đặc tả API/DDL cũ chỉ được dùng để làm rõ nghiệp vụ; không chuyển ứng dụng sang Node, JWT hoặc REST API.

## Các chức năng và vị trí sử dụng

| Nhóm | Chức năng đã có / được bổ sung | Vị trí trên giao diện |
|---|---|---|
| Tài khoản | Cấp tài khoản cán bộ; quản lý mọi tài khoản gồm thí sinh; khóa/mở khóa; đặt lại mật khẩu; người dùng đổi mật khẩu | Admin → Nhân sự; menu Đổi mật khẩu |
| Đơn vị | Thêm/sửa đơn vị, nhập Excel/CSV, tải mẫu | Admin → Trường học |
| Chỉ tiêu | Thêm/sửa theo trường/năm/diện; chặn trùng; đồng bộ tổng; nhập Excel | Admin → Chỉ tiêu |
| Hồ sơ | Nhập tay/Excel; tìm kiếm và phân trang; giới hạn theo THCS | THCS |
| Chỉnh sửa hồ sơ | Thí sinh gửi đề nghị theo từng trường dữ liệu; THCS duyệt/từ chối; kiểm tra dữ liệu cũ để tránh ghi đè thay đổi khác | Thí sinh → Trang cá nhân; THCS → Yêu cầu chỉnh sửa |
| Đăng ký | Có/không dự thi; 1–3 NV liên tục, không trùng trường; không sửa sau khi có kết quả | Thí sinh → Nguyện vọng; THCS hỗ trợ nhập NV bằng Excel |
| Tổ chức thi | Thêm tay/Excel điểm thi, hội đồng, phòng, lịch thi; thêm/thu hồi thành viên; kiểm tra lịch hội đồng trùng; xác nhận đủ Chủ tịch/Phó chủ tịch/Thư ký | Sở → Điểm & Hội đồng thi; Coi thi |
| Coi thi | Phân công theo phòng/lịch/vai trò; chặn trùng giờ và phòng quá hai giám thị; hủy có nhật ký; phạm vi điểm thi | Coi thi |
| Phách | Cấp phách ngẫu nhiên duy nhất; đối chiếu số bài; in bàn giao ẩn danh | Sở → Quản lý phách |
| Chấm thi | Phân công bì bài/vòng chấm, hủy; chỉ xem/sửa bì được phân công; nhập điểm, lý do; lịch sử điểm cũ/mới; tiến độ thực tế; khóa đủ 100%; Sở/Admin công bố điểm | Sở → Hội đồng thi; Chấm thi |
| Phúc khảo | Chỉ nhận đơn sau công bố, trong hạn, không trùng; không tin điểm do trình duyệt gửi; bảng xử lý chỉ có mã phách; cập nhật điểm thật và lịch sử, kể cả khi môn đã khóa | Thí sinh → Phúc khảo; Hội đồng phúc khảo |
| Xét tuyển | Loại hồ sơ không dự thi/chưa duyệt, thiếu môn/điểm liệt/điểm chưa khớp; tính hệ số; TH1/TH2/TH3; bù NV2 sang NV3; tiêu chí phụ; xét NV1 trên mọi trường trước NV2/NV3 | Sở → Xét tuyển tự động |
| Phê duyệt | Chạy tạo bản tạm → Duyệt → Công bố; từ chối công bố khi còn bản chưa duyệt; không bịa điểm chuẩn cho nhóm không có người đỗ | Sở → Xét tuyển tự động |
| Nhập học | Chỉ xác nhận kết quả trúng tuyển đã công bố, của chính tài khoản; xác nhận/không nhập học/hủy; nhật ký | Thí sinh → Trúng tuyển & Nhập học |
| Bổ sung | Sau giai đoạn nhập học chính thức, trong đợt bổ sung; kiểm tra chỗ còn trống; nhận người chưa đỗ hoặc đã hủy nhập học; Excel xếp điểm giảm dần, báo lỗi theo dòng gốc | THPT → Xét tuyển bổ sung |
| Tra cứu | THPT chỉ xem trường mình và kết quả đã công bố; thí sinh chỉ xem hồ sơ mình và điểm đã công bố | THPT, Thí sinh |
| Bảo mật | PHP Session, kiểm tra trạng thái tài khoản lại ở server, POST + CSRF, cookie HttpOnly/SameSite, prepared statements, MIME/dung lượng file, escape HTML, chặn truy cập thư mục nội bộ | Áp dụng cho các luồng tương ứng |
| Nhật ký | Xem người thực hiện, đối tượng, thời gian, lý do và dữ liệu cũ/mới; không lưu mật khẩu/token vào nhật ký | Admin → Nhật ký |

## Thời hạn phải cấu hình trước khi sử dụng

Sở → Điểm & Hội đồng thi → **Thời hạn các nghiệp vụ tuyển sinh**:

- `HAN-NV`: đăng ký/ngừng dự thi và nguyện vọng.
- `HAN-PHUCKHAO`: nhận đơn phúc khảo.
- `HAN-NHAPHOC`: xác nhận/hủy nhập học chính thức.
- `DOT-02`: đợt xét tuyển bổ sung; chỉ nhận sau khi đóng hoặc hết hạn nhập học chính thức.

Ba thời hạn mới dùng bảng `DotTuyenSinh` hiện có và mặc định **Chưa mở**. Quản trị/Sở đặt ngày bắt đầu, ngày kết thúc và trạng thái Đang mở theo lịch thực tế; kiểm tra ngày theo múi giờ Việt Nam, tính cả ngày kết thúc. Không tự chuyển lịch kỳ thi hoặc mở các nghiệp vụ khi cài đặt.

## Quy ước triển khai

- Giữ `index.php`, `functions.php`, `Model/`, `Controller/`, `View/`, `assets/`.
- `MThuatToanXetTuyen` chứa thuật toán thuần dữ liệu; `MXetTuyen` đọc/ghi DB, Controller kiểm tra quyền và gọi Model.
- Giữ tên cột thực tế của schema PHP: `DiemTrungBinhLop9`, `DiemSo`, `MaTruong`, `ChoDuyet/DaDuyet` tương ứng bản tạm/đã duyệt.
- Khi mọi tiêu chí phụ đều bằng nhau, mã thí sinh là thứ tự ổn định cuối cùng, không vượt chỉ tiêu.
- Chỉ tiêu thường dùng cho thuật toán NV1–NV3; tổng chỉ tiêu trường được đồng bộ từ các diện đang hiệu lực của năm học tương ứng.
- Chỗ đang được đề nghị trúng tuyển được giữ để tránh tiếp nhận bổ sung vượt chỉ tiêu; chọn Không nhập học/Hủy xác nhận sẽ giải phóng chỗ.
- Giữ một file SQL cài mới: `database/tuyensinh10_xampp.sql`. Không import lại vào DB đang dùng vì có lệnh xóa/tạo bảng.
- Không đổi giao diện chào mừng, không thêm mục nhập Excel riêng, không tự ẩn thông báo; nút đăng xuất chỉ có một vị trí.

## Xác minh

Đã kiểm tra cú pháp PHP/JavaScript, thuật toán thuần dữ liệu, các luồng MySQL trong transaction có rollback, 8 vai trò qua Apache, tải mẫu Excel, chặn GET ghi dữ liệu, CSRF, phạm vi truy cập và truy cập SQL công khai. File SQL được thử import vào DB tạm riêng, sau đó xóa DB tạm. Dữ liệu hồ sơ/điểm/kết quả của DB đang dùng không bị ghi lại trong kiểm thử.
