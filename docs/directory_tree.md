# Cấu trúc dự án PHP MVC hiện tại

```text
tuyenSinh10System/
├── index.php             # Nhận request và ánh xạ Controller/action
├── functions.php         # Hàm điều hướng vai trò
├── Model/                # M... truy vấn DB, xử lý Excel và thuật toán xét tuyển
│   ├── connect.php       # Kết nối PDO dùng chung
│   ├── mExcel.php        # Đọc Excel/CSV và tạo file mẫu
│   └── mThuatToanXetTuyen.php
├── Controller/           # C... kiểm tra quyền, nhận dữ liệu, gọi Model
├── View/                 # Giao diện theo chức năng, layout và thành phần chung
├── assets/               # CSS, JavaScript và icon SVG
├── database/
│   ├── tuyensinh10_xampp.sql
│   └── database_schema.md
└── docs/                 # Tài liệu yêu cầu và bảng đối chiếu triển khai
```

Không cần Node.js, JWT hoặc thư mục `public/` để chạy bản này. Truy cập `http://localhost/PHP/tuyenSinh10System/` với vị trí thư mục hiện tại. Các thư mục nội bộ được chặn truy cập HTTP bằng `.htaccess`, nhưng PHP vẫn có thể nạp file qua `require_once`.
