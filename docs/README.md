# HỆ THỐNG TUYỂN SINH VÀO LỚP 10 – PHP MVC

## 1. Tổng quan
Dự án xây dựng hệ thống quản lý tuyển sinh vào lớp 10 theo mô hình **PHP MVC**, sử dụng PHP xử lý phía máy chủ và MySQL lưu trữ dữ liệu. Giao diện được render bằng PHP View kết hợp HTML, CSS, JavaScript và Bootstrap.

Hệ thống quản lý các nghiệp vụ:
- Quản lý tài khoản, nhân sự, đơn vị, trường THPT và chỉ tiêu tuyển sinh.
- Quản lý hồ sơ thí sinh và nguyện vọng.
- Tổ chức kỳ thi, điểm thi, hội đồng thi, lịch thi và phân công coi thi.
- Cấp mã phách, phân công chấm thi, nhập điểm, điều chỉnh điểm và khóa điểm.
- Đăng ký, xử lý phúc khảo.
- Xét tuyển, công bố kết quả và xác nhận nhập học.

## 2. Công nghệ sử dụng
- **Ngôn ngữ:** PHP 8.0 trở lên.
- **Kiến trúc:** Model – View – Controller (MVC).
- **Web server:** Apache (thông qua XAMPP).
- **Cơ sở dữ liệu:** MySQL / MariaDB.
- **Giao diện:** HTML5, CSS3, JavaScript, Bootstrap 5.
- **Kết nối CSDL:** MySQLi hoặc PDO (khuyến nghị PDO với prepared statements).
- **Xác thực:** PHP Session.
- **Mã hóa mật khẩu:** `password_hash()` và `password_verify()`.
- **Biểu đồ (nếu cần):** Chart.js.
- **Nhập/xuất Excel (nếu cần):** PhpSpreadsheet; có thể bổ sung sau, không bắt buộc để chạy hệ thống cơ bản.

Không yêu cầu Node.js, Express.js, React.js, Next.js, Vite, Axios hoặc JWT đối với phiên bản PHP MVC truyền thống.

## 3. Cách hoạt động
1. Người dùng truy cập website qua Apache.
2. `public/index.php` tiếp nhận request và chuyển đến Router.
3. Router xác định Controller và action cần xử lý.
4. Controller kiểm tra Session, quyền truy cập và dữ liệu đầu vào.
5. Model truy vấn MySQL.
6. Controller truyền dữ liệu sang View để hiển thị HTML.
7. Các thao tác thêm/sửa/xóa/gửi biểu mẫu sử dụng phương thức GET hoặc POST; dữ liệu được kiểm tra lại ở phía máy chủ.

## 4. Cấu trúc tài liệu
- `directory_tree.md`: Cấu trúc thư mục PHP MVC.
- `database_schema.md`: Thiết kế cơ sở dữ liệu.
- `frontend_specs.md`: Đặc tả giao diện PHP View.
- `backend_specs.md`: Luồng xử lý PHP MVC và mapping chức năng.
- `admission_mechanism.md`: Quy tắc/thuật toán xét tuyển.
- `security_and_logging.md`: Bảo mật, Session, phân quyền và nhật ký.

## 5. Cách chạy dự án trên XAMPP
1. Cài đặt và mở XAMPP.
2. Khởi động **Apache** và **MySQL**.
3. Đặt thư mục dự án trong `C:\xampp\htdocs\tuyen-sinh-lop10`.
4. Mở `http://localhost/phpmyadmin`, tạo database, ví dụ `tuyen_sinh_lop10`.
5. Import file SQL tạo bảng và dữ liệu mẫu (nếu có).
6. Cấu hình thông tin kết nối trong `app/config/database.php`.
7. Truy cập `http://localhost/tuyen-sinh-lop10/public/`.

Nếu cấu hình Virtual Host hoặc DocumentRoot trỏ thẳng đến thư mục `public`, có thể dùng URL ngắn hơn. Với bài tập/dự án học phần, có thể chạy bằng đường dẫn localhost thông thường.

## 6. Nguyên tắc triển khai
- Giữ nghiệp vụ và quy tắc tuyển sinh theo tài liệu yêu cầu đã thống nhất.
- Không truy vấn SQL trực tiếp trong View.
- Không đặt toàn bộ xử lý nghiệp vụ trong một file PHP duy nhất.
- Dùng prepared statements để hạn chế SQL Injection.
- Kiểm tra dữ liệu ở phía server kể cả khi đã kiểm tra bằng JavaScript.
- Kiểm tra quyền ở từng chức năng, không chỉ ẩn nút trên giao diện.
- Dùng transaction cho nghiệp vụ có nhiều thao tác ghi liên quan.
