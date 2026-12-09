<?php
require_once("Model/connect.php");

class MCanBo {
    public function all() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT cb.*, dv.TenDonVi, tk.TenDangNhap, tk.VaiTro
                FROM CanBo cb
                LEFT JOIN DonVi dv ON cb.MaDonVi = dv.MaDonVi
                LEFT JOIN TaiKhoan tk ON cb.MaTaiKhoan = tk.MaTaiKhoan
                ORDER BY cb.HoTen";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function create($data) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        $sql = "INSERT INTO CanBo (MaCanBo, HoTen, Sdt, Email, MonGiangDay, ChucVuCongTac, TrangThai, MaTaiKhoan, MaDonVi)
                VALUES (:MaCanBo, :HoTen, :Sdt, :Email, :MonGiangDay, :ChucVuCongTac, 'SanSang', :MaTaiKhoan, :MaDonVi)";
        $stmt = $con->prepare($sql);
        return $stmt->execute([
            'MaCanBo' => $data['MaCanBo'],
            'HoTen' => $data['HoTen'],
            'Sdt' => $data['Sdt'] ?? null,
            'Email' => $data['Email'] ?? null,
            'MonGiangDay' => $data['MonGiangDay'] ?? null,
            'ChucVuCongTac' => $data['ChucVuCongTac'] ?? null,
            'MaTaiKhoan' => !empty($data['MaTaiKhoan']) ? $data['MaTaiKhoan'] : null,
            'MaDonVi' => !empty($data['MaDonVi']) ? $data['MaDonVi'] : null
        ]);
    }

    // =========================================================================
    // USE CASE 2: QUẢN LÝ NHÂN SỰ (Admin)
    // =========================================================================

    public function getRoleOptions() {
        return [
            'ThuKyCoiThi'   => 'Thư ký HĐ coi thi',
            'ThuKyChamThi'  => 'Thư ký HĐ chấm thi (HĐ chỉ thị)',
            'ThuKyPhucKhao' => 'Thư ký HĐ phúc khảo',
            'SoGDDT'        => 'Cán bộ Sở GD&ĐT',
            'THCS'          => 'Cán bộ Trường THCS',
            'THPT'          => 'Cán bộ Trường THPT',
            'HoiDongThi' => 'Thành viên hội đồng coi thi',
            'HoiDongCham' => 'Thành viên hội đồng chấm thi',
            'HoiDongPhucKhao' => 'Thành viên hội đồng phúc khảo',
            'Admin'         => 'Quản trị viên'
        ];
    }

    public function getAllStaff() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT cb.*, dv.TenDonVi, tk.TenDangNhap, tk.VaiTro, tk.QuyenTruyCap, tk.TrangThai AS TrangThaiTaiKhoan, tk.NgayCap
                FROM CanBo cb
                LEFT JOIN DonVi dv ON cb.MaDonVi = dv.MaDonVi
                LEFT JOIN TaiKhoan tk ON cb.MaTaiKhoan = tk.MaTaiKhoan
                ORDER BY cb.TrangThai = 'KhongHoatDong' ASC, cb.HoTen ASC";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function find($maCanBo) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return null;
        }
        $sql = "SELECT cb.*, dv.TenDonVi, tk.TenDangNhap, tk.VaiTro, tk.QuyenTruyCap, tk.TrangThai AS TrangThaiTaiKhoan
                FROM CanBo cb
                LEFT JOIN DonVi dv ON cb.MaDonVi = dv.MaDonVi
                LEFT JOIN TaiKhoan tk ON cb.MaTaiKhoan = tk.MaTaiKhoan
                WHERE cb.MaCanBo = :id LIMIT 1";
        $stmt = $con->prepare($sql);
        $stmt->execute(['id' => $maCanBo]);
        return $stmt->fetch() ?: null;
    }

    public function validateStaffData($data, $isUpdate = false, $excludeMaCanBo = null, $excludeMaTaiKhoan = null, $profileOnly = false) {
        $p = new Connect();
        $con = $p->connect();
        $errors = [];

        $hoTen = trim($data['HoTen'] ?? '');
        $maDonVi = trim($data['MaDonVi'] ?? '');
        $chucVu = trim($data['ChucVuCongTac'] ?? '');
        $vaiTro = trim($data['VaiTro'] ?? '');
        $email = trim($data['Email'] ?? '');
        $sdt = trim($data['Sdt'] ?? '');
        $username = trim($data['TenDangNhap'] ?? '');

        if ($hoTen === '') {
            $errors[] = 'Họ tên nhân sự không được để trống.';
        } elseif (!preg_match('/^[a-zA-ZÀÁÂÃÈÉÊÌÍÒÓÔÕÙÚĂĐĨŨƠàáâãèéêìíòóôõùúăđĩũơƯĂẠẢẤẦẨẪẬẮẰẲẴẶẸẺẼỀỀỂưăạảấầẩẫậắằẳẵặẹẻẽềềểỄỆỈỊỌỎỐỒỔỖỘỚỜỞỠỢỤỦỨỪễệỉịọỏốồổỗộớờởỡợụủứừỬỮỰỲỴÝỶỸửữựỳỵỷỹ\s]{2,50}$/u', $hoTen)) {
            $errors[] = 'Họ tên phải là chữ cái Tiếng Việt hợp lệ từ 2 đến 50 ký tự.';
        }

        if ($maDonVi === '') {
            $errors[] = 'Đơn vị công tác không được để trống.';
        }

        if ($chucVu === '') {
            $errors[] = 'Chức vụ công tác không được để trống.';
        }

        $validRoles = array_keys($this->getRoleOptions());
        if ((!$profileOnly || $vaiTro !== '') && ($vaiTro === '' || !in_array($vaiTro, $validRoles, true))) {
            $errors[] = 'Vai trò/Quyền hạn không hợp lệ.';
        }

        if (!$isUpdate && !$profileOnly && $username === '') {
            $errors[] = 'Tên đăng nhập không được để trống.';
        } elseif ($username !== '' && !preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
            $errors[] = 'Tên đăng nhập phải từ 3 đến 30 ký tự (chữ, số hoặc dấu gạch dưới).';
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Địa chỉ Email không đúng định dạng.';
        }

        if ($sdt !== '' && !preg_match('/^(0[3|5|7|8|9])[0-9]{8}$/', $sdt)) {
            $errors[] = 'Số điện thoại không đúng định dạng (10 chữ số, đầu 03/05/07/08/09).';
        }

        if ($con) {
            if ($username !== '') {
                $sql = "SELECT MaTaiKhoan FROM TaiKhoan WHERE TenDangNhap = :u";
                $params = ['u' => $username];
                if ($excludeMaTaiKhoan) {
                    $sql .= " AND MaTaiKhoan != :ex";
                    $params['ex'] = $excludeMaTaiKhoan;
                }
                $stmt = $con->prepare($sql);
                $stmt->execute($params);
                if ($stmt->fetch()) {
                    $errors[] = "Tên đăng nhập '$username' đã tồn tại trong hệ thống.";
                }
            }

            if ($email !== '') {
                $sql = "SELECT MaCanBo FROM CanBo WHERE Email = :e";
                $params = ['e' => $email];
                if ($excludeMaCanBo) {
                    $sql .= " AND MaCanBo != :ex";
                    $params['ex'] = $excludeMaCanBo;
                }
                $stmt = $con->prepare($sql);
                $stmt->execute($params);
                if ($stmt->fetch()) {
                    $errors[] = "Email '$email' đã thuộc về một nhân sự khác.";
                }
            }

            if ($sdt !== '') {
                $sql = "SELECT MaCanBo FROM CanBo WHERE Sdt = :s";
                $params = ['s' => $sdt];
                if ($excludeMaCanBo) {
                    $sql .= " AND MaCanBo != :ex";
                    $params['ex'] = $excludeMaCanBo;
                }
                $stmt = $con->prepare($sql);
                $stmt->execute($params);
                if ($stmt->fetch()) {
                    $errors[] = "Số điện thoại '$sdt' đã thuộc về một nhân sự khác.";
                }
            }
        }

        return ['valid' => empty($errors), 'errors' => $errors];
    }

    public function createStaffWithAccount($data) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['success' => false, 'message' => 'Không thể lưu thông tin nhân sự do lỗi kết nối cơ sở dữ liệu.'];
        }

        $validation = $this->validateStaffData($data, false);
        if (!$validation['valid']) {
            return ['success' => false, 'message' => implode(' ', $validation['errors'])];
        }

        try {
            $con->beginTransaction();

            $maTK = 'TK-' . strtoupper(substr(uniqid(), -6));
            $maCB = 'CB-' . strtoupper(substr(uniqid(), -6));
            $password = !empty($data['MatKhau']) ? $data['MatKhau'] : '123';

            $stmtTK = $con->prepare("INSERT INTO TaiKhoan (MaTaiKhoan, TenDangNhap, MatKhauBam, VaiTro, QuyenTruyCap, Email, Sdt, TrangThai)
                                    VALUES (:MaTK, :TenDN, :Pass, :VaiTro, :Quyen, :Email, :Sdt, 'KichHoat')");
            $stmtTK->execute([
                'MaTK' => $maTK,
                'TenDN' => trim($data['TenDangNhap']),
                'Pass' => password_hash($password, PASSWORD_BCRYPT),
                'VaiTro' => $data['VaiTro'],
                'Quyen' => $data['QuyenTruyCap'] ?? 'ALL',
                'Email' => trim($data['Email'] ?? '') ?: null,
                'Sdt' => trim($data['Sdt'] ?? '') ?: null
            ]);

            $stmtCB = $con->prepare("INSERT INTO CanBo (MaCanBo, HoTen, Sdt, Email, MonGiangDay, ChucVuCongTac, TrangThai, MaTaiKhoan, MaDonVi)
                                    VALUES (:MaCB, :HoTen, :Sdt, :Email, :Mon, :ChucVu, 'SanSang', :MaTK, :MaDV)");
            $stmtCB->execute([
                'MaCB' => $maCB,
                'HoTen' => trim($data['HoTen']),
                'Sdt' => trim($data['Sdt'] ?? '') ?: null,
                'Email' => trim($data['Email'] ?? '') ?: null,
                'Mon' => trim($data['MonGiangDay'] ?? '') ?: null,
                'ChucVu' => trim($data['ChucVuCongTac']),
                'MaTK' => $maTK,
                'MaDV' => $data['MaDonVi']
            ]);

            $con->commit();
            return ['success' => true, 'message' => 'Thêm mới nhân sự thành công.', 'MaCanBo' => $maCB];
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return ['success' => false, 'message' => 'Không thể lưu thông tin nhân sự (lỗi hệ thống/CSDL).'];
        }
    }

    public function updateStaffWithAccount($maCanBo, $data) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['success' => false, 'message' => 'Không thể lưu thông tin nhân sự do lỗi kết nối cơ sở dữ liệu.'];
        }

        $existing = $this->find($maCanBo);
        if (!$existing) {
            return ['success' => false, 'message' => 'Không tìm thấy nhân sự cần chỉnh sửa.'];
        }

        $validation = $this->validateStaffData($data, true, $maCanBo, $existing['MaTaiKhoan'] ?? null);
        if (!$validation['valid']) {
            return ['success' => false, 'message' => implode(' ', $validation['errors'])];
        }

        try {
            $con->beginTransaction();

            $trangThaiCB = ($data['TrangThai'] ?? 'SanSang') === 'KhongHoatDong' ? 'KhongHoatDong' : 'SanSang';
            $trangThaiTK = $trangThaiCB === 'KhongHoatDong' ? 'BiKhoa' : 'KichHoat';

            $stmtCB = $con->prepare("UPDATE CanBo
                                    SET HoTen = :HoTen, Sdt = :Sdt, Email = :Email, MonGiangDay = :Mon,
                                        ChucVuCongTac = :ChucVu, MaDonVi = :MaDV, TrangThai = :TrangThai
                                    WHERE MaCanBo = :MaCB");
            $stmtCB->execute([
                'HoTen' => trim($data['HoTen']),
                'Sdt' => trim($data['Sdt'] ?? '') ?: null,
                'Email' => trim($data['Email'] ?? '') ?: null,
                'Mon' => trim($data['MonGiangDay'] ?? '') ?: null,
                'ChucVu' => trim($data['ChucVuCongTac']),
                'MaDV' => $data['MaDonVi'],
                'TrangThai' => $trangThaiCB,
                'MaCB' => $maCanBo
            ]);

            if (!empty($existing['MaTaiKhoan'])) {
                $stmtTK = $con->prepare("UPDATE TaiKhoan
                                        SET VaiTro = :VaiTro, QuyenTruyCap = :Quyen, Email = :Email, Sdt = :Sdt, TrangThai = :TrangThai
                                        WHERE MaTaiKhoan = :MaTK");
                $stmtTK->execute([
                    'VaiTro' => $data['VaiTro'],
                    'Quyen' => $data['QuyenTruyCap'] ?? ($existing['QuyenTruyCap'] ?? 'ALL'),
                    'Email' => trim($data['Email'] ?? '') ?: null,
                    'Sdt' => trim($data['Sdt'] ?? '') ?: null,
                    'TrangThai' => $trangThaiTK,
                    'MaTK' => $existing['MaTaiKhoan']
                ]);
            }

            $con->commit();
            return ['success' => true, 'message' => 'Cập nhật thông tin nhân sự thành công.'];
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return ['success' => false, 'message' => 'Không thể lưu thông tin nhân sự (lỗi hệ thống/CSDL).'];
        }
    }

    public function createStaffProfile($data) {
        $validation = $this->validateStaffData($data, false, null, null, true);
        if (!$validation['valid']) return ['success'=>false, 'message'=>implode(' ', $validation['errors'])];
        try {
            $data['MaCanBo'] = 'CB-'.strtoupper(bin2hex(random_bytes(6)));
            $data['MaTaiKhoan'] = null;
            if (!$this->create($data)) return ['success'=>false,'message'=>'Không thêm được hồ sơ nhân sự.'];
            return ['success'=>true,'MaCanBo'=>$data['MaCanBo'],'message'=>'Đã thêm hồ sơ nhân sự. Có thể cấp tài khoản tại Quản lý tài khoản.'];
        } catch (Exception $e) {
            return ['success'=>false,'message'=>'Không thể lưu hồ sơ nhân sự (lỗi hệ thống/CSDL).'];
        }
    }

    public function updateStaffProfile($maCanBo, $data) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['success' => false, 'message' => 'Không thể lưu thông tin nhân sự do lỗi kết nối cơ sở dữ liệu.'];
        }

        $existing = $this->find($maCanBo);
        if (!$existing) {
            return ['success' => false, 'message' => 'Không tìm thấy nhân sự cần chỉnh sửa.'];
        }

        $validation = $this->validateStaffData($data, true, $maCanBo, $existing['MaTaiKhoan'] ?? null, true);
        if (!$validation['valid']) {
            return ['success' => false, 'message' => implode(' ', $validation['errors'])];
        }

        try {
            $con->beginTransaction();

            $trangThaiCB = ($data['TrangThai'] ?? 'SanSang') === 'KhongHoatDong' ? 'KhongHoatDong' : 'SanSang';
            $trangThaiTK = $trangThaiCB === 'KhongHoatDong' ? 'BiKhoa' : ($existing['TrangThaiTaiKhoan'] ?? 'KichHoat');

            $stmtCB = $con->prepare("UPDATE CanBo
                                    SET HoTen = :HoTen, Sdt = :Sdt, Email = :Email, MonGiangDay = :Mon,
                                        ChucVuCongTac = :ChucVu, MaDonVi = :MaDV, TrangThai = :TrangThai
                                    WHERE MaCanBo = :MaCB");
            $stmtCB->execute([
                'HoTen' => trim($data['HoTen']),
                'Sdt' => trim($data['Sdt'] ?? '') ?: null,
                'Email' => trim($data['Email'] ?? '') ?: null,
                'Mon' => trim($data['MonGiangDay'] ?? '') ?: null,
                'ChucVu' => trim($data['ChucVuCongTac']),
                'MaDV' => $data['MaDonVi'],
                'TrangThai' => $trangThaiCB,
                'MaCB' => $maCanBo
            ]);

            if (!empty($existing['MaTaiKhoan'])) {
                $stmtTK = $con->prepare("UPDATE TaiKhoan
                                        SET Email = :Email, Sdt = :Sdt, TrangThai = :TrangThai
                                        WHERE MaTaiKhoan = :MaTK");
                $stmtTK->execute([
                    'Email' => trim($data['Email'] ?? '') ?: null,
                    'Sdt' => trim($data['Sdt'] ?? '') ?: null,
                    'TrangThai' => $trangThaiTK,
                    'MaTK' => $existing['MaTaiKhoan']
                ]);
            }

            $con->commit();
            return ['success' => true, 'message' => 'Cập nhật thông tin nhân sự thành công.'];
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return ['success' => false, 'message' => 'Không thể lưu thông tin nhân sự (lỗi hệ thống/CSDL).'];
        }
    }

    public function checkRelatedBusinessData($maCanBo) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $related = [];

        $checks = [
            ['sql' => "SELECT COUNT(*) FROM PhanCongCoiThi WHERE MaCanBo = :id", 'label' => 'Phân công coi thi'],
            ['sql' => "SELECT COUNT(*) FROM PhanCongChamThi WHERE MaCanBo = :id", 'label' => 'Phân công chấm thi'],
            ['sql' => "SELECT COUNT(*) FROM PhucKhao WHERE MaCanBo = :id", 'label' => 'Xử lý phúc khảo'],
            ['sql' => "SELECT COUNT(*) FROM ThanhVienHoiDong WHERE MaCanBo = :id", 'label' => 'Thành viên hội đồng']
        ];

        foreach ($checks as $chk) {
            $stmt = $con->prepare($chk['sql']);
            $stmt->execute(['id' => $maCanBo]);
            $cnt = intval($stmt->fetchColumn());
            if ($cnt > 0) {
                $related[] = $chk['label'] . " ($cnt)";
            }
        }
        return $related;
    }

    public function deleteStaff($maCanBo) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['success' => false, 'hasRelated' => false, 'message' => 'Lỗi kết nối cơ sở dữ liệu.'];
        }

        $staff = $this->find($maCanBo);
        if (!$staff) {
            return ['success' => false, 'hasRelated' => false, 'message' => 'Không tìm thấy nhân sự.'];
        }

        $related = $this->checkRelatedBusinessData($maCanBo);
        if (!empty($related)) {
            return [
                'success' => false,
                'hasRelated' => true,
                'related' => $related,
                'message' => 'Không thể xóa nhân sự "' . $staff['HoTen'] . '" vì đang có dữ liệu liên quan: ' . implode(', ', $related) . '. Đề nghị chuyển sang trạng thái "Không hoạt động" (vô hiệu hóa) thay thế.'
            ];
        }

        try {
            $con->beginTransaction();
            $stmtCB = $con->prepare("DELETE FROM CanBo WHERE MaCanBo = :id");
            $stmtCB->execute(['id' => $maCanBo]);

            if (!empty($staff['MaTaiKhoan']) && ($staff['TenDangNhap'] ?? '') !== 'admin_system') {
                $stmtTK = $con->prepare("DELETE FROM TaiKhoan WHERE MaTaiKhoan = :tk");
                $stmtTK->execute(['tk' => $staff['MaTaiKhoan']]);
            }

            $con->commit();
            return ['success' => true, 'hasRelated' => false, 'message' => 'Đã xóa nhân sự "' . $staff['HoTen'] . '" thành công.'];
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return ['success' => false, 'hasRelated' => false, 'message' => 'Không thể xóa nhân sự do lỗi hệ thống.'];
        }
    }

    public function setStaffStatus($maCanBo, $active = false) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['success' => false, 'message' => 'Lỗi kết nối cơ sở dữ liệu.'];
        }

        $staff = $this->find($maCanBo);
        if (!$staff) return ['success' => false, 'message' => 'Không tìm thấy nhân sự.'];

        try {
            $con->beginTransaction();
            $cbStatus = $active ? 'SanSang' : 'KhongHoatDong';
            $tkStatus = $active ? 'KichHoat' : 'BiKhoa';

            $stmtCB = $con->prepare("UPDATE CanBo SET TrangThai = :st WHERE MaCanBo = :id");
            $stmtCB->execute(['st' => $cbStatus, 'id' => $maCanBo]);

            if (!empty($staff['MaTaiKhoan'])) {
                $stmtTK = $con->prepare("UPDATE TaiKhoan SET TrangThai = :st WHERE MaTaiKhoan = :tk");
                $stmtTK->execute(['st' => $tkStatus, 'tk' => $staff['MaTaiKhoan']]);
            }

            $con->commit();
            $msg = $active
                ? 'Đã kích hoạt lại nhân sự "' . $staff['HoTen'] . '" thành công.'
                : 'Đã chuyển trạng thái nhân sự "' . $staff['HoTen'] . '" sang "Không hoạt động" thành công.';
            return ['success' => true, 'message' => $msg];
        } catch (Exception $e) {
            if ($con->inTransaction()) $con->rollBack();
            return ['success' => false, 'message' => 'Lỗi cập nhật trạng thái nhân sự.'];
        }
    }

    public function assignRole($maCanBo, $vaiTro, $quyenTruyCap) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['success' => false, 'message' => 'Lỗi kết nối cơ sở dữ liệu.'];
        }

        $validRoles = array_keys($this->getRoleOptions());
        if (!in_array($vaiTro, $validRoles, true)) {
            return ['success' => false, 'message' => 'Vai trò/quyền hạn không hợp lệ.'];
        }

        $staff = $this->find($maCanBo);
        if (!$staff || empty($staff['MaTaiKhoan'])) {
            return ['success' => false, 'message' => 'Nhân sự chưa được gắn tài khoản đăng nhập.'];
        }

        try {
            $stmt = $con->prepare("UPDATE TaiKhoan SET VaiTro = :v, QuyenTruyCap = :q WHERE MaTaiKhoan = :tk");
            $stmt->execute([
                'v' => $vaiTro,
                'q' => trim($quyenTruyCap) ?: 'ALL',
                'tk' => $staff['MaTaiKhoan']
            ]);
            return ['success' => true, 'message' => 'Phân quyền cho nhân sự "' . $staff['HoTen'] . '" thành công.'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Không thể lưu phân quyền (lỗi hệ thống).'];
        }
    }
}
