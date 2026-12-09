# Hệ thống tuyển sinh lớp 10

Source code được tổ chức theo `Hung_MQ/projectCaNhan`:

- `Model/`: lớp `M...` truy vấn cơ sở dữ liệu, ví dụ `MTaiKhoan`, `MThiSinh`.
- `Controller/`: lớp `C...` xử lý yêu cầu, phân quyền và truyền dữ liệu sang View.
- `View/`: giao diện theo từng phân hệ, layout chung ở `View/layouts/application.php`.
- `Model/connect.php`: lớp `Connect` cung cấp `connect()` và `disconnect()`.
- `index.php`: khởi tạo session, chọn phân hệ theo vai trò, kiểm tra controller/action được phép và gọi lớp `C...`.
- `assets/`: CSS và JavaScript.
- `database/`: file SQL cài đặt tổng hợp và tài liệu cấu trúc dữ liệu.

Cách gọi Model viết từng bước giống project cá nhân:

```php
$pThiSinh = new MThiSinh();
$dsThiSinh = $pThiSinh->all();
```

Trong Model, tạo `$p = new Connect()`, lấy `$con = $p->connect()`, thực hiện truy vấn rồi trả kết quả. Hàm `getControllerByRole()` trong `functions.php` dùng chung cho điều hướng sau đăng nhập. Thống kê đếm điểm dùng vòng lặp `foreach` và điều kiện `if` để dễ theo dõi.
 Các kết nối dùng chung PDO trong mỗi request để bảo toàn giao dịch nhiều Model. PDO và prepared statements được giữ lại vì hệ thống có truy vấn tham số và transaction; không thay bằng SQL ghép chuỗi của project mẫu.

## Chạy trên XAMPP

1. Bật Apache và MySQL.
2. Với cài đặt mới, import `database/tuyensinh10_xampp.sql` bằng phpMyAdmin.
3. Toàn bộ cấu trúc và dữ liệu mẫu đã nằm trong `database/tuyensinh10_xampp.sql`, chỉ cần import một file khi cài mới. Nếu đang có dữ liệu cần giữ, hãy sao lưu trước: import file này sẽ xóa và tạo lại các bảng.
4. Truy cập `http://localhost/PHP/tuyenSinh10System/` với vị trí thư mục hiện tại.
5. Tài khoản mẫu: `admin_system`, `canbo_sogddt`, `thcs_votruongtoan`, `thpt_lehongphong`, `thuky_coithi`, `thuky_chamthi`, `thuky_phuckhao`, `100101`; mật khẩu `123`.

Mặc định kết nối `127.0.0.1:3306`, database `tuyensinh10`, user `root`, mật khẩu rỗng. Có thể cấu hình qua biến môi trường `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`.

URL hiện có `index.php?controller=...&action=...` được giữ nguyên. Các phân hệ gồm quản trị, Sở GD&ĐT, THCS, THPT, coi thi, chấm thi, phúc khảo và thí sinh.

## Nhập danh sách bằng Excel

- THPT và THCS: mở nút **Nhập danh sách hồ sơ** ngay trên trang chức năng của trường. Admin có thể nhập tại trang quản lý hồ sơ THCS.
- Tải mẫu `.xlsx`, thay các dòng minh họa, giữ nguyên tiêu đề rồi tải lại file. Hỗ trợ `.xlsx` và CSV UTF-8, tối đa 5 MB / 2000 dòng mỗi lần.
- Mẫu hồ sơ gồm thông tin cá nhân, trường THCS, SBD, điểm ưu tiên, điểm lớp 9 và NV1–NV3. Mã trường tham khảo ngay trên trang nhập. Có thể để trống cả ba NV.
- CCCD, điện thoại và SBD giữ dạng Text; ngày sinh dạng `YYYY-MM-DD`. Không dùng công thức. File Excel mẫu giữ mọi ô ở dạng chuỗi để bảo toàn số 0 đầu.
- Mỗi dòng hợp lệ tạo hồ sơ, tài khoản thí sinh (SBD, mật khẩu ban đầu `123`) và nguyện vọng trong cùng giao dịch. Không tự tạo điểm thi hoặc kết quả trúng tuyển. Dòng lỗi có số dòng và lý do, không ghi đè hồ sơ cũ.
- Admin → Quản lý nhân sự → Nhập danh sách: cũng hỗ trợ Excel/CSV và tải mẫu `.xlsx`.
- Các luồng nhập Excel và dữ liệu mẫu đã được kiểm tra; xem bảng đối chiếu triển khai trong `docs/implementation_status.md`.

### Các danh sách khác có thể nhập Excel

Mở hộp thoại bằng nút **Nhập danh sách …** ngay tại chức năng:

| Chức năng | Dữ liệu nhập |
|---|---|
| Admin → Chỉ tiêu | Chỉ tiêu theo trường, năm học, loại diện; mã đã có dùng Chỉnh sửa |
| Sở → Điểm & Hội đồng thi | Điểm thi, hội đồng thi, phòng thi (mỗi loại có mẫu riêng) |
| Coi thi | Lịch thi và phân công cán bộ coi thi |
| Chấm thi | Điểm vòng 1, 2, 3 theo mã phách; không nhập khi môn đã khóa |
| Phúc khảo | Kết quả của đơn đang chờ xử lý/đang chấm |
| Sở → Xét tuyển tự động | Nguyện vọng theo SBD, trước khi thí sinh có kết quả xét tuyển |
| THPT → Xét tuyển bổ sung | Tiếp nhận thí sinh chưa trúng tuyển vào trường còn chỉ tiêu |

Nhập các danh sách tham chiếu trước (đơn vị/trường, điểm thi, phòng thi, lịch thi), sau đó nhập danh sách dùng các mã này. Mỗi dòng hợp lệ được lưu riêng; lỗi có số dòng và lý do. Các trang thống kê, nhật ký và kết quả chỉ đọc dữ liệu, không nhận file nhập riêng.

## Các chức năng bổ sung theo docs

Xem [bảng đối chiếu triển khai](docs/implementation_status.md) để biết vị trí của yêu cầu sửa hồ sơ, đổi/đặt lại mật khẩu, phân công chấm, duyệt/công bố và quản lý thời hạn.

**Cần cấu hình trước:** Sở → Điểm & Hội đồng thi → Thời hạn các nghiệp vụ tuyển sinh. Ba thời hạn mới (nguyện vọng, phúc khảo, nhập học) mặc định Chưa mở; chọn ngày thực tế và Đang mở khi sử dụng. Các nghiệp vụ thay đổi dữ liệu gửi POST có token biểu mẫu; các nút trên giao diện đã gửi đúng phương thức.

Dùng PHP Session; không bổ sung JWT. `APP_DEBUG=1` chỉ dùng khi cần hiển thị chi tiết lỗi ở môi trường phát triển. Mặc định lỗi kỹ thuật được ghi log, thông báo cho người dùng không chứa SQL hoặc đường dẫn máy chủ.
