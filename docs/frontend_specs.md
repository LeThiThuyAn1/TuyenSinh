# ĐẶC TẢ GIAO DIỆN – PHP VIEW

## 1. Công nghệ giao diện
Giao diện được xây dựng bằng PHP View kết hợp:
- HTML5, CSS3 và JavaScript.
- Bootstrap 5 để bố trí trang, biểu mẫu, bảng và hộp thoại.
- Có thể dùng DataTables để phân trang/tìm kiếm bảng dữ liệu.
- Có thể dùng Chart.js cho biểu đồ thống kê.

Không sử dụng React/Next.js, SPA, Tailwind bắt buộc, Axios hoặc React Context. Mỗi request được PHP xử lý và trả về trang HTML; JavaScript chỉ hỗ trợ tương tác phía trình duyệt khi cần.

## 2. Bố cục giao diện
- Trang đăng nhập riêng.
- Sau khi đăng nhập, hiển thị layout gồm header, menu/sidebar, vùng nội dung và footer.
- Menu hiển thị theo vai trò tài khoản.
- Các màn hình danh sách có tìm kiếm, lọc, phân trang và nút thao tác phù hợp.
- Biểu mẫu thêm/sửa dùng POST; sau khi xử lý thành công nên chuyển hướng về trang danh sách (Post/Redirect/Get) để tránh gửi lặp khi tải lại.

## 3. Màn hình theo vai trò

### Quản trị viên
- Quản lý tài khoản: cấp tài khoản, khóa/mở khóa, đặt lại mật khẩu, xem lịch sử.
- Quản lý nhân sự.
- Quản lý đơn vị, trường THPT và chỉ tiêu tuyển sinh.

### Sở Giáo dục và Đào tạo
- Thành lập điểm thi và hội đồng thi.
- Quản lý mã phách.
- Chạy, xem và phê duyệt kết quả xét tuyển.
- Công bố kết quả và xem báo cáo thống kê.

### Trường THCS
- Xem danh sách hồ sơ thuộc trường.
- Thêm mới và chỉnh sửa hồ sơ theo quyền được cấp.
- Gửi/ghi nhận yêu cầu chỉnh sửa hồ sơ theo quy trình.

### Trường THPT
- Tra cứu kết quả và danh sách thí sinh trúng tuyển thuộc phạm vi trường.
- Thực hiện nghiệp vụ xét tuyển bổ sung nếu được phân quyền.

### Thí sinh / Phụ huynh
- Xem hồ sơ cá nhân.
- Gửi đề nghị chỉnh sửa thông tin.
- Đăng ký nguyện vọng NV1, NV2, NV3 hoặc xác nhận không dự thi.
- Tra cứu kết quả thi sau khi công bố.
- Đăng ký phúc khảo và xem kết quả phúc khảo.
- Xác nhận nhập học.

### Thư ký Hội đồng Coi thi
- Phân công coi thi theo lịch, môn, phòng thi/khu vực giám sát.
- Xem cảnh báo trùng lịch trước khi lưu phân công.

### Thư ký Hội đồng Chấm thi
- Quản lý phân công chấm thi theo mã phách/túi bài thi.
- Nhập điểm trong phạm vi được giao.
- Điều chỉnh điểm phải nhập lý do.
- Khóa điểm theo điều kiện nghiệp vụ đã quy định.

### Thư ký Hội đồng Phúc khảo
- Tiếp nhận danh sách phúc khảo.
- Ghi nhận kết quả chấm phúc khảo theo mã phách.
- Lưu người thực hiện và thời gian thao tác.

## 4. Kiểm tra dữ liệu và thông báo
- Dùng thuộc tính HTML và JavaScript để hỗ trợ kiểm tra dữ liệu trước khi gửi.
- PHP phải kiểm tra lại toàn bộ dữ liệu ở phía máy chủ.
- Hiển thị thông báo thành công/lỗi bằng session flash message hoặc thành phần Bootstrap.
- Với dữ liệu không hợp lệ, hiển thị rõ trường bị lỗi và giữ lại dữ liệu người dùng đã nhập nếu phù hợp.
- Các nút thao tác quan trọng như khóa điểm, duyệt kết quả, xóa dữ liệu cần có xác nhận.

## 5. Nguyên tắc giao diện
- Ẩn chức năng không thuộc vai trò, nhưng việc ẩn giao diện không thay thế kiểm tra quyền ở Controller.
- Dữ liệu phải được escape khi hiển thị ra HTML.
- Danh sách lớn cần phân trang ở server.
- Không tải toàn bộ dữ liệu nhạy cảm về trình duyệt nếu không cần thiết.
