<?php
require_once("Model/connect.php");
require_once("Model/mNhatKy.php");
/**
 * MODEL: TÀI KHOẢN (TaiKhoan)
 * Tương tác CSDL qua (new Connect())->connect() theo cấu trúc projectCaNhan
 */
class MTaiKhoan {
    public function authenticate($username, $password) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return null;
        }

        $stmt = $con->prepare("SELECT * FROM TaiKhoan WHERE TenDangNhap = :u AND TrangThai = 'KichHoat' LIMIT 1");
        $stmt->execute(['u' => $username]);
        $user = $stmt->fetch();

        if (!$user) {
            return null;
        }

        $hash = $user['MatKhauBam'];

        // Dữ liệu SQL mẫu phiên bản cũ có hash không khớp mật khẩu 123.
        $oldDemoHash = '$2y$10$w8T9H6V2T5p/7Pq8Qz9jOeh5E6MvYq3wZt0mK5l8y4G1b3a2s5d6e';
        $demoAccounts = [
            'TK-ADMIN' => 'admin_system',
            'TK-SOGDDT' => 'canbo_sogddt',
            'TK-THCS01' => 'thcs_votruongtoan',
            'TK-THPT01' => 'thpt_lehongphong',
            'TK-COITHI' => 'thuky_coithi',
            'TK-CHAMTHI' => 'thuky_chamthi',
            'TK-PHUCKHAO' => 'thuky_phuckhao',
            'TK-STUDENT01' => '100101',
            'TK-STUDENT02' => '100102',
            'TK-STUDENT03' => '100103'
        ];
        $demoUsername = $demoAccounts[$user['MaTaiKhoan']] ?? null;
        if ($password === '123' && $hash === $oldDemoHash && $username === $demoUsername) {
            $hash = password_hash('123', PASSWORD_BCRYPT);
            $sql = "UPDATE TaiKhoan SET MatKhauBam = :newHash
                    WHERE MaTaiKhoan = :id AND MatKhauBam = :oldHash";
            $stmt = $con->prepare($sql);
            $stmt->execute([
                'newHash' => $hash,
                'id' => $user['MaTaiKhoan'],
                'oldHash' => $oldDemoHash
            ]);
            // Nếu mật khẩu vừa được đổi bởi yêu cầu khác, xác thực lại giá trị hiện tại.
            $stmt = $con->prepare("SELECT * FROM TaiKhoan WHERE MaTaiKhoan = :id AND TrangThai = 'KichHoat'");
            $stmt->execute(['id' => $user['MaTaiKhoan']]);
            $user = $stmt->fetch();
            if (!$user) {
                return null;
            }
            $hash = $user['MatKhauBam'];
        }
        // So sánh mật khẩu nhập vào với mật khẩu đã băm.
        if (password_verify($password, $hash)) {
            return $user;
        }
        return null;
    }

    public function all() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $stmt = $con->query("SELECT MaTaiKhoan, TenDangNhap, VaiTro, QuyenTruyCap, Email, Sdt, TrangThai, NgayCap FROM TaiKhoan ORDER BY NgayCap DESC");
        return $stmt->fetchAll();
    }

    public function find($id) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return null;
        }
        $stmt = $con->prepare("SELECT * FROM TaiKhoan WHERE MaTaiKhoan = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function create($data) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        $sql = "INSERT INTO TaiKhoan (MaTaiKhoan, TenDangNhap, MatKhauBam, VaiTro, QuyenTruyCap, Email, Sdt, TrangThai)
                VALUES (:MaTaiKhoan, :TenDangNhap, :MatKhauBam, :VaiTro, :QuyenTruyCap, :Email, :Sdt, :TrangThai)";
        $stmt = $con->prepare($sql);
        return $stmt->execute([
            'MaTaiKhoan' => $data['MaTaiKhoan'],
            'TenDangNhap' => $data['TenDangNhap'],
            'MatKhauBam' => password_hash($data['MatKhau'], PASSWORD_BCRYPT),
            'VaiTro' => $data['VaiTro'],
            'QuyenTruyCap' => $data['QuyenTruyCap'] ?? 'ALL',
            'Email' => $data['Email'] ?? null,
            'Sdt' => $data['Sdt'] ?? null,
            'TrangThai' => $data['TrangThai'] ?? 'KichHoat'
        ]);
    }

    public function delete($id) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        $stmt = $con->prepare("DELETE FROM TaiKhoan WHERE MaTaiKhoan = :id");
        return $stmt->execute(['id' => $id]);
    }
    public function setPassword($id, $password, $actor, $current = null) {
        if (!is_string($password) || strlen($password)<8 || strlen($password)>72) return false;
        $p=new Connect();$con=$p->connect();if (!$con) return false;
        try {
            $con->beginTransaction();$stmt=$con->prepare('SELECT * FROM TaiKhoan WHERE MaTaiKhoan=:id FOR UPDATE');$stmt->execute(['id'=>$id]);$user=$stmt->fetch();
            if (!$user || ($current!==null && !password_verify($current,$user['MatKhauBam']))) throw new RuntimeException('Không xác thực được tài khoản.');
            $stmt=$con->prepare('UPDATE TaiKhoan SET MatKhauBam=:hash WHERE MaTaiKhoan=:id');$stmt->execute(['hash'=>password_hash($password,PASSWORD_DEFAULT),'id'=>$id]);
            $log=new MNhatKy();$log->log($current===null?'DatLaiMatKhau':'DoiMatKhau',$actor,'TaiKhoan',$id,null,null,'Thay đổi mật khẩu');
            $con->commit();return true;
        } catch (Exception $e) {if ($con->inTransaction()) $con->rollBack();return false;}
    }

    public function setAccountStatus($id,$status,$actor) {
        // Không cho tự khóa tài khoản và chỉ chấp nhận hai trạng thái hợp lệ.
        $validStatus = in_array($status, ['KichHoat', 'BiKhoa'], true);
        $selfLock = $id === $actor && $status === 'BiKhoa';
        if (!$validStatus || $selfLock) {
            return false;
        }
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        try {
            $con->beginTransaction();
            $admins = $con->query("SELECT MaTaiKhoan FROM TaiKhoan WHERE VaiTro='Admin' AND TrangThai='KichHoat' ORDER BY MaTaiKhoan FOR UPDATE")->fetchAll();
            $stmt = $con->prepare('SELECT VaiTro,TrangThai FROM TaiKhoan WHERE MaTaiKhoan=:id FOR UPDATE');
            $stmt->execute(['id'=>$id]);
            $old = $stmt->fetch();
            if (!$old || ($old['VaiTro']==='Admin' && $old['TrangThai']==='KichHoat' && $status==='BiKhoa' && count($admins)<=1)) {
                throw new RuntimeException('Không khóa quản trị viên cuối cùng.');
            }
            $stmt = $con->prepare('UPDATE TaiKhoan SET TrangThai=:status WHERE MaTaiKhoan=:id');
            $stmt->execute(['status'=>$status,'id'=>$id]);
            $log = new MNhatKy();
            $log->log('CapNhatTrangThaiTaiKhoan',$actor,'TaiKhoan',$id,$old['TrangThai'],$status,'Khóa/mở khóa tài khoản');
            $con->commit();
            return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return false;
        }
    }

    public function accountPage($keyword, $page, $limit = 20, $group = '') {
        $con = (new Connect())->connect();
        if (!$con) {
            return ['rows'=>[], 'total'=>0, 'page'=>1, 'pages'=>1];
        }

        // Lay ho ten tu ho so lien ket, giu ca tai khoan chua co ho so.
        $from = " FROM TaiKhoan tk
            LEFT JOIN (SELECT MaTaiKhoan, MIN(HoTen) AS HoTen FROM CanBo WHERE MaTaiKhoan IS NOT NULL GROUP BY MaTaiKhoan) cb
                ON cb.MaTaiKhoan = tk.MaTaiKhoan AND tk.VaiTro <> 'ThiSinh'
            LEFT JOIN (SELECT MaTaiKhoan, MIN(HoTen) AS HoTen FROM ThiSinh WHERE MaTaiKhoan IS NOT NULL GROUP BY MaTaiKhoan) ts
                ON ts.MaTaiKhoan = tk.MaTaiKhoan AND tk.VaiTro = 'ThiSinh'";
        $where = " WHERE (tk.TenDangNhap LIKE :q OR COALESCE(cb.HoTen, ts.HoTen, '') LIKE :name_q)";
        $params = ['q'=>'%'.$keyword.'%', 'name_q'=>'%'.$keyword.'%'];
        if ($group === 'students') {
            $where .= " AND tk.VaiTro='ThiSinh'";
        } elseif ($group === 'staff') {
            $where .= " AND tk.VaiTro<>'ThiSinh'";
        }
        $stmt = $con->prepare('SELECT COUNT(*)'.$from.$where);
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();
        $limit = max(1, (int)$limit);
        $pages = max(1, (int)ceil($total / $limit));
        $page = max(1, min((int)$page, $pages));
        $offset = ($page - 1) * $limit;
        $stmt = $con->prepare('SELECT tk.MaTaiKhoan,tk.TenDangNhap,tk.VaiTro,tk.QuyenTruyCap,tk.TrangThai,tk.NgayCap,COALESCE(cb.HoTen,ts.HoTen) AS HoTen'.$from.$where.' ORDER BY tk.TenDangNhap LIMIT '.$limit.' OFFSET '.$offset);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        return ['rows'=>$rows, 'total'=>$total, 'page'=>$page, 'pages'=>$pages];
    }

    // Vai trò của trường/Sở phải phù hợp với đơn vị công tác.
    // Vai trò hội đồng được cấp trước; phạm vi dữ liệu có sau khi phân công.
    private function validUnitRole($con, $unitId, $role) {
        $types = ['THCS'=>'THCS', 'THPT'=>'THPT', 'SoGDDT'=>'So'];
        if (!isset($types[$role])) {
            return true;
        }
        $stmt = $con->prepare("SELECT LoaiDonVi FROM DonVi WHERE MaDonVi=? AND TrangThai='HoatDong'");
        $stmt->execute([$unitId]);
        return $stmt->fetchColumn() === $types[$role];
    }

    public function accountScopeLabel($account) {
        if (in_array($account['VaiTro'], ['Admin','SoGDDT'], true)) {
            return 'Toàn hệ thống';
        }
        if ($account['VaiTro'] === 'ThiSinh') {
            return 'Hồ sơ cá nhân';
        }
        require_once('Model/mQuyen.php');
        $scope = (new MQuyen())->getScope($account);
        $con = (new Connect())->connect();
        if (!$con || !$scope['officer']) {
            return 'Chưa có phạm vi quản lý';
        }
        if (in_array($account['VaiTro'], ['THCS','THPT'], true)) {
            $stmt = $con->prepare('SELECT TenDonVi FROM DonVi WHERE MaDonVi=?');
            $stmt->execute([$scope['unit']]);
            $unitName = $stmt->fetchColumn();
            if (!$unitName) {
                return 'Chưa có đơn vị';
            }
            return $unitName;
        }
        if (in_array($account['VaiTro'], ['ThuKyChamThi','HoiDongCham'], true)) {
            if (!$scope['bags']) {
                return 'Chưa có phạm vi bì bài thi';
            }
            return count($scope['bags']).' bì bài thi';
        }
        if (!$scope['sites']) {
            return 'Chưa được phân công hội đồng';
        }
        $names = [];
        $stmt = $con->prepare('SELECT TenDiemThi FROM DiemThi WHERE MaDiemThi=?');
        foreach ($scope['sites'] as $siteId) {
            $stmt->execute([$siteId]);
            $name = $stmt->fetchColumn();
            if ($name) {
                $names[] = $name;
            }
        }
        $scopeLabel = implode(', ', $names);
        if (!$scopeLabel) {
            return 'Chưa có phạm vi quản lý';
        }
        return $scopeLabel;
    }
    // UC02: cấp tài khoản cho cán bộ đã có hồ sơ, không tạo lại hồ sơ.
    public function issueStaffAccount($staffId, $username, $role, $actor) {
        $roles = ['THCS','THPT','SoGDDT','ThuKyCoiThi','ThuKyChamThi','ThuKyPhucKhao'];
        if (!in_array($role,$roles,true) || !preg_match('/^[a-zA-Z0-9_]{3,30}$/D',$username)) {
            return ['success'=>false,'message'=>'Tên đăng nhập hoặc vai trò không hợp lệ.'];
        }
        $con = (new Connect())->connect();
        if (!$con) {
            return ['success'=>false,'message'=>'Không kết nối được CSDL.'];
        }
        try {
            $con->beginTransaction();
            $q = $con->prepare("SELECT * FROM CanBo WHERE MaCanBo=? FOR UPDATE");
            $q->execute([$staffId]);
            $staff = $q->fetch();
            if (!$staff || !empty($staff['MaTaiKhoan']) || $staff['TrangThai']==='KhongHoatDong') {
                throw new RuntimeException('Cán bộ không đủ điều kiện cấp tài khoản.');
            }
            if (!$this->validUnitRole($con, $staff['MaDonVi'], $role)) {
                throw new RuntimeException('Vai trò không phù hợp với đơn vị công tác.');
            }
            $q = $con->prepare('SELECT MaTaiKhoan FROM TaiKhoan WHERE TenDangNhap=?');
            $q->execute([$username]);
            if ($q->fetch()) {
                throw new RuntimeException('Tên đăng nhập đã tồn tại.');
            }
            $id = 'TK-'.bin2hex(random_bytes(8));
            $password = bin2hex(random_bytes(6));
            $data = [
                'MaTaiKhoan' => $id,
                'TenDangNhap' => $username,
                'MatKhau' => $password,
                'VaiTro' => $role,
                'QuyenTruyCap' => 'ALL',
                'Email' => $staff['Email'],
                'Sdt' => $staff['Sdt'],
                'TrangThai' => 'KichHoat'
            ];
            $ok = $this->create($data);
            if (!$ok) {
                throw new RuntimeException('Không tạo được tài khoản.');
            }
            $q = $con->prepare('UPDATE CanBo SET MaTaiKhoan=? WHERE MaCanBo=?');
            $q->execute([$id,$staffId]);
            (new MNhatKy())->log('CapTaiKhoan',$actor,'TaiKhoan',$id,null,['TenDangNhap'=>$username,'VaiTro'=>$role,'MaCanBo'=>$staffId],'Cấp tài khoản cán bộ');
            $con->commit();
            return ['success'=>true,'message'=>'Đã cấp tài khoản '.$username.'.','password'=>$password];
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            $message = 'Không cấp được tài khoản. Kiểm tra tên đăng nhập bị trùng.';
            if ($e instanceof RuntimeException && !($e instanceof PDOException)) {
                $message = $e->getMessage();
            }
            return ['success' => false, 'message' => $message];
        }
    }
    // Phạm vi thực tế được xác định từ đơn vị/hội đồng trong MQuyen; không nhập quyền tự do.
    public function updateStaffAccountRole($id,$role,$actor) {
        $roles = ['THCS','THPT','SoGDDT','ThuKyCoiThi','ThuKyChamThi','ThuKyPhucKhao'];
        if ($id===$actor || !in_array($role,$roles,true)) {
            return false;
        }
        $con = (new Connect())->connect();
        if (!$con) {
            return false;
        }
        try {
            $con->beginTransaction();
            $q = $con->prepare('SELECT VaiTro FROM TaiKhoan WHERE MaTaiKhoan=? FOR UPDATE');
            $q->execute([$id]);
            $old = $q->fetch();
            if (!$old || in_array($old['VaiTro'],['Admin','ThiSinh'],true)) {
                throw new RuntimeException('Không được đổi vai trò tài khoản này.');
            }
            $q = $con->prepare('SELECT MaCanBo,MaDonVi FROM CanBo WHERE MaTaiKhoan=?');
            $q->execute([$id]);
            $staff = $q->fetch();
            if (!$staff) {
                throw new RuntimeException('Tài khoản chưa liên kết cán bộ.');
            }
            if (!$this->validUnitRole($con, $staff['MaDonVi'], $role)) {
                throw new RuntimeException('Vai trò không phù hợp với đơn vị công tác.');
            }
            $q = $con->prepare('UPDATE TaiKhoan SET VaiTro=? WHERE MaTaiKhoan=?');
            $q->execute([$role,$id]);
            (new MNhatKy())->log('CapNhatTaiKhoan',$actor,'TaiKhoan',$id,$old,['VaiTro'=>$role],'Cập nhật vai trò tài khoản');
            $con->commit();
            return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return false;
        }
    }
}

