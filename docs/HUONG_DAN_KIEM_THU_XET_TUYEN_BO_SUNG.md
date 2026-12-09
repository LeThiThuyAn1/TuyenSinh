# Kiểm thử chức năng Xét tuyển bổ sung

## Giao diện và thao tác
- Trang THPT hiển thị chỉ tiêu, số đã xác nhận nhập học, số chỉ tiêu còn thiếu và danh sách ứng viên.
- Bảng ứng viên bỏ cột liệt kê toàn bộ nguyện vọng; vẫn hiển thị thứ tự nguyện vọng phù hợp tại trường (NV1/NV2/NV3).
- Điểm Toán, Văn, Anh và điểm xét tuyển được giữ để cán bộ kiểm tra căn cứ xếp hạng.
- Chỉ có một nút `Thực hiện xét tuyển bổ sung` cho toàn bộ danh sách, không có nút tiếp nhận riêng từng thí sinh.

## Luồng đúng đặc tả
1. Kết quả xét tuyển chính thức đã được công bố đầy đủ.
2. Đợt xét tuyển bổ sung đang mở và thời hạn xác nhận nhập học chính thức đã đóng.
3. THPT kiểm tra chỉ tiêu, số đã xác nhận nhập học, danh sách thí sinh và điểm/nguyện vọng liên quan.
4. THPT chọn `Thực hiện xét tuyển bổ sung`.
5. Hệ thống xếp hạng theo điểm xét tuyển giảm dần; nếu bằng điểm, ưu tiên thứ tự nguyện vọng tại trường, sau đó theo SBD; số lượng không vượt chỉ tiêu còn thiếu.
6. Kết quả được lưu ở trạng thái chờ Sở GD&ĐT duyệt và công bố.
7. Sau khi Sở duyệt/công bố, thí sinh mới tra cứu kết quả và thực hiện xác nhận nhập học.

## Mở điều kiện để chạy thử trên XAMPP

File `database/mo_dot_bo_sung_demo.sql` đã tự chọn CSDL `tuyensinh10` bằng lệnh `USE`, nên có thể chạy từ tab SQL của phpMyAdmin mà không gặp lỗi `#1046 - No database selected`. Nếu bạn đặt tên CSDL khác, hãy sửa tên trong lệnh `USE` cho khớp với `DB_NAME` trong `Model/connect.php`.

Nếu dùng CSDL mẫu đã import trước đó, vào phpMyAdmin > CSDL `tuyensinh10` > tab SQL và chạy file `database/mo_dot_bo_sung_demo.sql`. File này mở `DOT-02` trong 30 ngày kể từ hiện tại và đóng `HAN-NHAPHOC`, chỉ phục vụ kiểm thử. Sau đó tải lại trang THPT.

Nếu nút vẫn bị khóa, kiểm tra thông báo ngay phía trên bảng: kết quả chính thức phải công bố đầy đủ; trường phải còn chỉ tiêu; không còn danh sách bổ sung cũ đang chờ duyệt/công bố/xác nhận; và phải có ứng viên đủ điều kiện.

**Lưu ý:** Chỉ chạy SQL mở đợt trên dữ liệu demo. Với môi trường thật, Sở GD&ĐT phải phê duyệt thời hạn trước khi THPT thực hiện.
