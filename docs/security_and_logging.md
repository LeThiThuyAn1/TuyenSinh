# BẢO MẬT, PHÂN QUYỀN VÀ GHI NHẬT KÝ – PHP MVC

## 1. Xác thực và quản lý phiên
- Mật khẩu lưu trong `TaiKhoan.MatKhauBam` phải được tạo bằng `password_hash($password, PASSWORD_DEFAULT)`; kiểm tra bằng `password_verify()`.
- Không lưu mật khẩu dạng văn bản thuần và không tự mã hóa mật khẩu bằng MD5/SHA1.
- Sử dụng PHP Session để quản lý trạng thái đăng nhập; không bắt buộc JWT/Refresh Token trong ứng dụng PHP MVC truyền thống.
- Sau khi đăng nhập thành công, nên gọi `session_regenerate_id(true)` để hạn chế Session Fixation.
- Khi đăng xuất, hủy dữ liệu Session và cookie Session phù hợp.
- Cookie Session nên bật `HttpOnly`, `Secure` khi chạy HTTPS và `SameSite`.

## 2. Phân quyền
- Dựa trên `VaiTro` và phạm vi công tác/đơn vị/điểm thi được lưu trong CSDL.
- Kiểm tra quyền tại Controller hoặc lớp kiểm tra quyền dùng chung trước khi thực hiện nghiệp vụ.
- Không chỉ dựa vào việc ẩn menu/nút trên giao diện.
- Người dùng chỉ được xem và sửa dữ liệu thuộc phạm vi được giao.
- Từ chối truy cập trái phép và hiển thị trang thông báo phù hợp; nếu có endpoint AJAX thì trả mã HTTP 403.

## 3. Bảo vệ dữ liệu đầu vào
- Dùng PDO/MySQLi prepared statements để chống SQL Injection.
- Escape dữ liệu khi xuất ra HTML để hạn chế XSS.
- Dùng CSRF token cho biểu mẫu thay đổi dữ liệu.
- Kiểm tra kiểu dữ liệu, độ dài, định dạng và điều kiện nghiệp vụ ở phía server.
- Với file tải lên: kiểm tra MIME, phần mở rộng, dung lượng; đổi tên file và không cho thực thi file tải lên.
- Không để file cấu hình, file SQL và log truy cập trực tiếp từ trình duyệt.

## 4. Ghi nhật ký hệ thống (Audit Trail)
Bảng `NhatKyHeThong` ghi nhận các thao tác quan trọng, ví dụ:
- Cấp tài khoản, khóa/mở khóa tài khoản, đặt lại mật khẩu.
- Thay đổi thông tin nhân sự, phân quyền.
- Thành lập hội đồng, phân công coi thi/chấm thi.
- Điều chỉnh điểm bài thi (điểm cũ, điểm mới, lý do, người thực hiện, thời gian).
- Cấp phách, duyệt và công bố kết quả xét tuyển.
- Ghi nhận kết quả phúc khảo và xác nhận nhập học khi cần truy vết.

Thông tin nhật ký nên có: tài khoản thực hiện, hành động, thời gian, đối tượng bị tác động và mã đối tượng. Không ghi mật khẩu, token hoặc dữ liệu bí mật vào log.

## 5. Xử lý lỗi
- Bật hiển thị lỗi chi tiết chỉ trong môi trường phát triển.
- Môi trường triển khai nên tắt `display_errors`, ghi lỗi vào file log.
- Thông báo cho người dùng cần dễ hiểu, không để lộ câu SQL, đường dẫn máy chủ hoặc thông tin cấu hình.
