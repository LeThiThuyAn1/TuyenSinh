# Cập nhật chức năng Xem hồ sơ thí sinh

## Nội dung đã cập nhật
- Tài khoản vai trò `ThiSinh` xem hồ sơ gắn với chính `MaTaiKhoan` đang đăng nhập.
- Bổ sung màn hình tra cứu danh sách hồ sơ cho `SoGDDT` và `Admin` tại `index.php?controller=thisinh&action=soSearch`.
- Bổ sung màn hình chi tiết chỉ đọc tại `index.php?controller=thisinh&action=soView&id=...`.
- Tách trường hợp không tìm thấy hồ sơ (HTTP 404) khỏi trường hợp không có quyền (HTTP 403).
- Bổ sung thông tin hồ sơ cá nhân dạng chỉ xem cho thí sinh.
- Không thêm thao tác cập nhật/xóa vào các màn hình xem hồ sơ.

## Chạy trên XAMPP
1. Giải nén thư mục `tuyenSinh10System-main` vào `C:\xampp\htdocs\`.
2. Bật Apache và MySQL trong XAMPP.
3. Mở phpMyAdmin và import `database/tuyensinh10_xampp.sql` nếu chưa có cơ sở dữ liệu.
4. Kiểm tra cấu hình kết nối trong `Model/connect.php`.
5. Mở `http://localhost/tuyenSinh10System-main/`.
6. Đăng nhập bằng tài khoản có vai trò `ThiSinh` để xem hồ sơ cá nhân; hoặc `SoGDDT` để vào mục **Tra Cứu Hồ Sơ Thí Sinh**.

## Lưu ý kiểm thử
Mã PHP đã được kiểm tra cú pháp bằng `php -l`. Cần chạy trên máy có CSDL đã import và tài khoản/ dữ liệu mẫu phù hợp để kiểm thử luồng đăng nhập, phân quyền và kết quả truy vấn thực tế.


## Cập nhật giao diện Xem hồ sơ thí sinh
- Trang `controller=thisinh&action=profile` sử dụng giao diện bảng hai cột đồng bộ với các trang thông tin cá nhân/hồ sơ dự thi của hệ thống.
- Thông tin được chia thành: Thông Tin Cá Nhân, Thông Tin Thí Sinh và Thông Tin Hồ Sơ Dự Thi.
- Trang chi tiết dành cho Sở GD&ĐT (`action=soView`) dùng cùng cách trình bày, có đường dẫn quay lại danh sách và không có thao tác sửa/xóa.
- Model bổ sung địa chỉ trường THCS, địa chỉ điểm thi và tìm kiếm theo mã thí sinh.
- Đã chạy `php -l` cho toàn bộ 71 tệp PHP: không phát hiện lỗi cú pháp.
- Cần kiểm thử tích hợp trên XAMPP với database thực tế và tài khoản đúng vai trò trước khi kết luận hoàn toàn đạt yêu cầu.


## Màn hình Xem hồ sơ cho cả hai vai trò
- Thí sinh: vào menu `Xem Hồ Sơ Thí Sinh` (action `profile`), chỉ xem hồ sơ gắn với tài khoản đang đăng nhập.
- Sở GD&ĐT: vào menu `Tra Cứu Hồ Sơ Thí Sinh`, tìm kiếm danh sách và mở `Xem hồ sơ` (action `soSearch`/`soView`).
- Hai màn hình chi tiết dùng cùng bố cục: thông tin tổng quan và các bảng hai cột theo nhóm; không có thao tác sửa/xóa trực tiếp.
- Phạm vi dữ liệu Sở GD&ĐT hiện là toàn bộ dữ liệu tuyển sinh của CSDL dự án (dự án hiện chưa có trường phân vùng địa bàn/quyền theo đơn vị). Nếu triển khai nhiều Sở/địa bàn trong cùng CSDL, cần bổ sung ràng buộc phạm vi theo mã địa bàn trước khi dùng thực tế.

## Cập nhật tham số mã thí sinh trên URL
- Khi thí sinh mở `index.php?controller=thisinh&action=profile` mà chưa có `id`, hệ thống tự chuyển đến URL chuẩn có mã thật, ví dụ `index.php?controller=thisinh&action=profile&id=TS-001`.
- Tham số `id` là `MaThiSinh`, không phải `MaHoSo`.
- Hệ thống đối chiếu `id` trên URL với `MaThiSinh` gắn với tài khoản đang đăng nhập. Nếu khác nhau, trả về HTTP 403.
- Nếu thí sinh chưa có bản ghi hồ sơ dự thi (`MaHoSo`), hệ thống trả về HTTP 404 thay vì hiển thị trang hồ sơ rỗng.
