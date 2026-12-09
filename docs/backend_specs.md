# ĐẶC TẢ BACK-END – PHP MVC

## 1. Kiến trúc xử lý
Ứng dụng dùng mô hình **Model – View – Controller**:
1. `public/index.php` nhận request.
2. Router phân tích URL và gọi Controller tương ứng.
3. Controller kiểm tra Session, vai trò, phạm vi dữ liệu và dữ liệu đầu vào.
4. Controller gọi Model để truy vấn MySQL hoặc Service để xử lý nghiệp vụ.
5. Controller nạp View và truyền dữ liệu để hiển thị.
6. Với thao tác POST thành công, Controller thường redirect về trang phù hợp.

Không cần xây dựng REST API riêng nếu hệ thống chỉ sử dụng giao diện PHP truyền thống. Có thể bổ sung endpoint JSON riêng khi thật sự cần AJAX, nhưng không phải kiến trúc bắt buộc.

## 2. Kết nối cơ sở dữ liệu
- Dùng PDO hoặc MySQLi.
- Ưu tiên prepared statements.
- Thông tin kết nối đặt trong `app/config/database.php`, không ghi lặp ở nhiều Model.
- Không đưa mật khẩu CSDL hoặc thông tin bí mật lên mã nguồn công khai.
- Dùng transaction cho các thao tác nhiều bước cần bảo đảm toàn vẹn.

## 3. Controller đề xuất
| Controller | Chức năng chính |
|---|---|
| `AuthController` | Đăng nhập, đăng xuất |
| `AdminController` | Tài khoản, nhân sự, trường, chỉ tiêu |
| `HoSoController` | Danh sách, thêm/sửa và xử lý hồ sơ |
| `ThiSinhController` | Thông tin cá nhân, nguyện vọng, tra cứu |
| `HoiDongThiController` | Điểm thi, hội đồng, lịch thi, phân công coi thi |
| `ChamThiController` | Phân công chấm, nhập điểm, điều chỉnh và khóa điểm |
| `PhucKhaoController` | Đăng ký và ghi nhận kết quả phúc khảo |
| `XetTuyenController` | Chạy xét tuyển, duyệt/công bố kết quả, nhập học |

Tên Controller có thể thay đổi theo quy ước dự án, nhưng cần thống nhất và tránh để nhiều Controller cùng xử lý một nghiệp vụ.

## 4. Mapping chức năng và luồng xử lý
### Đăng nhập
- Form gửi `TenDangNhap`, `MatKhau` bằng POST.
- Controller tìm tài khoản qua Model.
- Dùng `password_verify()` kiểm tra mật khẩu.
- Nếu hợp lệ, tạo Session chứa mã tài khoản, vai trò và thông tin phạm vi cần thiết.
- Đăng xuất phải hủy Session.

### Quản trị
- Controller nhận dữ liệu form.
- Kiểm tra quyền quản trị và validate dữ liệu.
- Model thực hiện thêm/sửa/khóa tài khoản, nhân sự, trường và chỉ tiêu.
- Ghi nhật ký cho thao tác quan trọng.

### Hồ sơ và nguyện vọng
- Lấy dữ liệu theo phạm vi đơn vị/trường hoặc tài khoản thí sinh.
- Kiểm tra dữ liệu bắt buộc, định dạng và quy tắc nghiệp vụ.
- Lưu hồ sơ, yêu cầu chỉnh sửa và nguyện vọng bằng Model.

### Tổ chức thi và chấm thi
- Kiểm tra trùng lịch trước khi lưu phân công.
- Sinh mã phách duy nhất bằng cơ chế ngẫu nhiên an toàn và kiểm tra trùng trong CSDL.
- Khi in bàn giao, chỉ truy xuất các trường được phép; không đưa họ tên/SBD vào danh sách cần bảo mật mã phách.
- Khi điều chỉnh điểm, lưu điểm cũ, điểm mới, lý do, người thực hiện và thời gian.
- Kiểm tra điều kiện khóa điểm ở server trước khi cập nhật.

### Phúc khảo và xét tuyển
- Tiếp nhận đăng ký phúc khảo và ghi nhận kết quả.
- Xét tuyển được xử lý trong Service riêng, ví dụ `AdmissionService`.
- Chỉ người có quyền mới được chạy, duyệt hoặc công bố kết quả.
- Lưu kết quả và trạng thái xử lý vào các bảng tương ứng.

## 5. Nguyên tắc lập trình
- Mỗi Controller phụ trách nhóm nghiệp vụ rõ ràng.
- Model chỉ phụ trách truy vấn và thao tác dữ liệu.
- Nghiệp vụ phức tạp đặt trong Service.
- Không đặt SQL trong View.
- Mọi request thay đổi dữ liệu phải dùng POST và nên có CSRF token.
- Kiểm tra quyền và phạm vi dữ liệu ở phía server cho từng action.
- Dùng transaction cho các quy trình nhiều bước.
- Ghi lỗi kỹ thuật vào log; không hiển thị chi tiết lỗi SQL cho người dùng cuối.
