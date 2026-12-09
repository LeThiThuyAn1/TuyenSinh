# THUẬT TOÁN VÀ CƠ CHẾ XÉT TUYỂN VÀO LỚP 10

Tài liệu này mô tả nghiệp vụ xét tuyển độc lập với ngôn ngữ lập trình. Khi triển khai PHP MVC, thuật toán được đặt trong `app/services/AdmissionService.php`; Controller chỉ tiếp nhận yêu cầu, kiểm tra quyền và gọi Service.

## 1. Quy ước ký hiệu
- `C`: Tổng chỉ tiêu tuyển sinh của trường THPT.
- `N1`, `N2`, `N3`: Số hồ sơ hợp lệ theo NV1, NV2, NV3.
- `round()`: Hàm làm tròn thành số nguyên.

## 2. Trường hợp 1: NV1 đủ lượng học sinh (`N1 >= 0.5 × C`)
- Lấy đủ 50% chỉ tiêu từ NV1.
- Phần chỉ tiêu còn lại được xét cho NV2 và NV3:
  - NV2 có định mức 30% chỉ tiêu gốc (`0.3 × C`).
  - Nếu N2 không đủ định mức, lấy toàn bộ N2 và chuyển phần thiếu sang NV3.
  - NV3 nhận 20% chỉ tiêu gốc cộng phần thiếu từ NV2.
- Trong từng nguyện vọng, sắp xếp theo điểm từ cao xuống thấp để lựa chọn.

## 3. Trường hợp 2: NV1 không đủ chỉ tiêu (`N1 < 0.5 × C`)
- Lấy toàn bộ N1.
- Tính phần thiếu: `ΔNV1 = (0.5 × C) - N1`.
- Phân bổ phần thiếu theo tỷ lệ NV2: 60%, NV3: 40%.
- Chỉ tiêu thực tế NV2: `round(0.3 × C + ΔNV1 × 0.6)`.
- Nếu N2 không đủ chỉ tiêu thực tế, lấy toàn bộ N2 và chuyển phần còn thiếu sang NV3.

## 4. Trường hợp 3: Xét NV3 và hoàn tất chỉ tiêu
- Chỉ tiêu NV3 bằng 20% chỉ tiêu gốc cộng phần thiếu từ NV1 và NV2.
- Sắp xếp hồ sơ NV3 theo điểm từ cao xuống thấp.
- Nếu tổng số hồ sơ được chọn đủ chỉ tiêu C, kết thúc xét tuyển.
- Nếu tổng N1 + N2 + N3 vẫn nhỏ hơn C, ghi nhận chỉ tiêu còn trống và kích hoạt phương án xét tuyển bổ sung theo quy chế được áp dụng.

## 5. Lưu ý khi triển khai
- Đây là phần mô tả quy tắc nghiệp vụ được cung cấp; không tự ý thay đổi tỷ lệ hoặc điều kiện khi chuyển sang PHP.
- Trước khi lập trình chính thức, cần xác nhận quy tắc làm tròn khi chỉ tiêu không chia hết, cách xử lý đồng điểm, điều kiện hợp lệ và nguyên tắc một thí sinh chỉ trúng tuyển một nguyện vọng.
- Nên kiểm thử Service bằng các bộ dữ liệu mẫu cho cả ba trường hợp và các tình huống biên.
- Thuật toán không phụ thuộc React, Node.js hay REST API; có thể được gọi trực tiếp từ PHP Controller.
