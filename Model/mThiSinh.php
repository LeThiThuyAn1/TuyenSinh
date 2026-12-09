<?php
require_once("Model/connect.php");
require_once("Model/mTaiKhoan.php");
/**
 * MODEL: THÍ SINH & HỒ SƠ DỰ THI (ThiSinh, HoSoThiSinh)
 */
class MThiSinh {
    public function all($filter = []) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT ts.*, hs.MaHoSo, hs.MaTruongTHCS, hs.LopHoc, hs.SoBaoDanh, hs.DangKyDuThi, 
                       hs.HinhThucDangKy, hs.TrangThaiHoSo, hs.DiemUuTien, hs.DiemTrungBinhLop9,
                       dv.TenDonVi AS TenTruongTHCS, dv.DiaChi AS DiaChiTruongTHCS, pt.TenPhong AS TenPhongThi, dt.TenDiemThi, dt.DiaDiem AS DiaChiDiemThi
                FROM ThiSinh ts
                LEFT JOIN HoSoThiSinh hs ON ts.MaThiSinh = hs.MaThiSinh
                LEFT JOIN DonVi dv ON hs.MaTruongTHCS = dv.MaDonVi
                LEFT JOIN PhongThi pt ON hs.MaPhongThi = pt.MaPhongThi
                LEFT JOIN DiemThi dt ON pt.MaDiemThi = dt.MaDiemThi
                WHERE 1=1";
        $params = [];
        if (!empty($filter['MaTruongTHCS'])) {
            $sql .= " AND hs.MaTruongTHCS = :MaTruongTHCS";
            $params['MaTruongTHCS'] = $filter['MaTruongTHCS'];
        }
        if (!empty($filter['Keyword'])) {
            $sql .= " AND (ts.MaThiSinh LIKE :kw OR ts.HoTen LIKE :kw OR ts.CCCD LIKE :kw OR hs.SoBaoDanh LIKE :kw)";
            $params['kw'] = '%' . $filter['Keyword'] . '%';
        }
        $sql .= " ORDER BY hs.SoBaoDanh ASC, ts.HoTen ASC";
        if (isset($filter['Page'])) {
            $sql .= ' LIMIT 20 OFFSET '.((max(1,(int)$filter['Page'])-1)*20);
        }
        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countCandidates($filter = []) {
        $p=new Connect();
        $con=$p->connect();
        if (!$con) {
            return 0;
        }
        $sql='SELECT COUNT(DISTINCT ts.MaThiSinh) FROM ThiSinh ts LEFT JOIN HoSoThiSinh hs ON ts.MaThiSinh=hs.MaThiSinh WHERE 1=1';
        $params=[];
        if (!empty($filter['MaTruongTHCS'])) {
            $sql.=' AND hs.MaTruongTHCS=:school';
            $params['school']=$filter['MaTruongTHCS'];
        }
        if (!empty($filter['Keyword'])) {
            $sql.=' AND (ts.HoTen LIKE :q1 OR ts.CCCD LIKE :q2 OR hs.SoBaoDanh LIKE :q3)';
            $params['q1']=$params['q2']=$params['q3']='%'.$filter['Keyword'].'%';
        }
        $stmt=$con->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function find($id) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return null;
        }
        $sql = "SELECT ts.*, hs.MaHoSo, hs.MaTruongTHCS, hs.LopHoc, hs.SoBaoDanh, hs.DangKyDuThi, 
                       hs.HinhThucDangKy, hs.TrangThaiHoSo, hs.DiemUuTien, hs.DiemTrungBinhLop9,
                       dv.TenDonVi AS TenTruongTHCS, dv.DiaChi AS DiaChiTruongTHCS, pt.TenPhong AS TenPhongThi, dt.TenDiemThi, dt.DiaDiem AS DiaChiDiemThi
                FROM ThiSinh ts
                LEFT JOIN HoSoThiSinh hs ON ts.MaThiSinh = hs.MaThiSinh
                LEFT JOIN DonVi dv ON hs.MaTruongTHCS = dv.MaDonVi
                LEFT JOIN PhongThi pt ON hs.MaPhongThi = pt.MaPhongThi
                LEFT JOIN DiemThi dt ON pt.MaDiemThi = dt.MaDiemThi
                WHERE ts.MaThiSinh = :id";
        $stmt = $con->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findByUserId($userId) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return null;
        }
        $sql = "SELECT ts.*, hs.MaHoSo, hs.MaTruongTHCS, hs.LopHoc, hs.SoBaoDanh, hs.DangKyDuThi, 
                       hs.HinhThucDangKy, hs.TrangThaiHoSo, hs.DiemUuTien, hs.DiemTrungBinhLop9,
                       dv.TenDonVi AS TenTruongTHCS, dv.DiaChi AS DiaChiTruongTHCS, pt.TenPhong AS TenPhongThi, dt.TenDiemThi, dt.DiaDiem AS DiaChiDiemThi
                FROM ThiSinh ts
                LEFT JOIN HoSoThiSinh hs ON ts.MaThiSinh = hs.MaThiSinh
                LEFT JOIN DonVi dv ON hs.MaTruongTHCS = dv.MaDonVi
                LEFT JOIN PhongThi pt ON hs.MaPhongThi = pt.MaPhongThi
                LEFT JOIN DiemThi dt ON pt.MaDiemThi = dt.MaDiemThi
                WHERE ts.MaTaiKhoan = :userId";
        $stmt = $con->prepare($sql);
        $stmt->execute(['userId' => $userId]);
        return $stmt->fetch() ?: null;
    }

    public function create($tsData, $hsData, $wishes = []) {
        if ($wishes) {
            require_once("Model/mThoiHan.php");
            $period=new MThoiHan();
            if(!$period->isOpen('HAN-NV')) {
                return false;
            }
        }
        $pTaiKhoan = new MTaiKhoan();
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        try {
            $con->beginTransaction();
            // 1. Tạo tài khoản đăng nhập thí sinh (SBD làm username, MK mặc định: 123)
            $accountId = 'TK-TS-' . $tsData['MaThiSinh'];
            $pTaiKhoan->create([
                'MaTaiKhoan' => $accountId,
                'TenDangNhap' => $hsData['SoBaoDanh'],
                'MatKhau' => '123',
                'VaiTro' => 'ThiSinh',
                'QuyenTruyCap' => 'STUDENT_PORTAL',
                'Email' => $tsData['Email'] ?? null,
                'Sdt' => $tsData['Sdt'] ?? null
            ]);

            // 2. Tạo bản ghi ThiSinh
            $stmt1 = $con->prepare("INSERT INTO ThiSinh (MaThiSinh, HoTen, NgaySinh, GioiTinh, CCCD, DiaChi, Email, Sdt, MaTaiKhoan)
                                   VALUES (:MaThiSinh, :HoTen, :NgaySinh, :GioiTinh, :CCCD, :DiaChi, :Email, :Sdt, :MaTaiKhoan)");
            $stmt1->execute([
                'MaThiSinh' => $tsData['MaThiSinh'],
                'HoTen' => $tsData['HoTen'],
                'NgaySinh' => $tsData['NgaySinh'],
                'GioiTinh' => $tsData['GioiTinh'],
                'CCCD' => $tsData['CCCD'],
                'DiaChi' => $tsData['DiaChi'] ?? '',
                'Email' => $tsData['Email'] ?? '',
                'Sdt' => $tsData['Sdt'] ?? '',
                'MaTaiKhoan' => $accountId
            ]);

            // 3. Tạo bản ghi HoSoThiSinh
            $stmt2 = $con->prepare("INSERT INTO HoSoThiSinh (MaHoSo, MaThiSinh, MaTruongTHCS, LopHoc, SoBaoDanh, DangKyDuThi, HinhThucDangKy, TrangThaiHoSo, DiemUuTien, DiemTrungBinhLop9)
                                   VALUES (:MaHoSo, :MaThiSinh, :MaTruongTHCS, :LopHoc, :SoBaoDanh, :DangKyDuThi, :HinhThucDangKy, 'DaDuyet', :DiemUuTien, :DiemTrungBinhLop9)");
            $stmt2->execute([
                'MaHoSo' => $hsData['MaHoSo'],
                'MaThiSinh' => $tsData['MaThiSinh'],
                'MaTruongTHCS' => $hsData['MaTruongTHCS'],
                'LopHoc' => $hsData['LopHoc'],
                'SoBaoDanh' => $hsData['SoBaoDanh'],
                'DangKyDuThi' => !empty($hsData['DangKyDuThi']) ? 1 : 0,
                'HinhThucDangKy' => $hsData['HinhThucDangKy'] ?? 'DuThi',
                'DiemUuTien' => floatval($hsData['DiemUuTien'] ?? 0.0),
                'DiemTrungBinhLop9' => floatval($hsData['DiemTrungBinhLop9'] ?? 0.0)
            ]);

            // Lưu cùng giao dịch: hồ sơ lỗi thì tài khoản và nguyện vọng cũng không được lưu.
            if (!empty($wishes)) {
                $stmtNV = $con->prepare("INSERT INTO NguyenVong (MaNguyenVong, MaThiSinh, MaTruong, ThuTuNguyenVong, LoaiDien, TrangThai)
                    VALUES (:id, :candidate, :school, :order, 'Thuong', 'HopLe')");
                foreach ($wishes as $order => $school) {
                    $stmtNV->execute(['id'=>'NV-'.$tsData['MaThiSinh'].'-'.$order, 'candidate'=>$tsData['MaThiSinh'], 'school'=>$school, 'order'=>$order]);
                }
            }
            $con->commit();
            return true;
        } catch (Exception $e) {
            $con->rollBack();
            return false;
        }
    }

    public function update($maThiSinh, $tsData, $hsData) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        try {
            $con->beginTransaction();
            $stmt1 = $con->prepare("UPDATE ThiSinh SET HoTen = :HoTen, NgaySinh = :NgaySinh, GioiTinh = :GioiTinh, CCCD = :CCCD, DiaChi = :DiaChi, Email = :Email, Sdt = :Sdt WHERE MaThiSinh = :id");
            $stmt1->execute([
                'HoTen' => $tsData['HoTen'],
                'NgaySinh' => $tsData['NgaySinh'],
                'GioiTinh' => $tsData['GioiTinh'],
                'CCCD' => $tsData['CCCD'],
                'DiaChi' => $tsData['DiaChi'] ?? '',
                'Email' => $tsData['Email'] ?? '',
                'Sdt' => $tsData['Sdt'] ?? '',
                'id' => $maThiSinh
            ]);

            $stmt2 = $con->prepare("UPDATE HoSoThiSinh SET LopHoc = :LopHoc, DiemUuTien = :DiemUuTien, DiemTrungBinhLop9 = :DiemTrungBinhLop9 WHERE MaThiSinh = :id");
            $stmt2->execute([
                'LopHoc' => $hsData['LopHoc'],
                'DiemUuTien' => floatval($hsData['DiemUuTien'] ?? 0.0),
                'DiemTrungBinhLop9' => floatval($hsData['DiemTrungBinhLop9'] ?? 0.0),
                'id' => $maThiSinh
            ]);

            $con->commit();
            return true;
        } catch (Exception $e) {
            $con->rollBack();
            return false;
        }
    }

    public function delete($maThiSinh) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        try {
            $con->beginTransaction();
            $stmt = $con->prepare('SELECT ts.MaTaiKhoan, hs.MaHoSo, hs.SoBaoDanh, hs.MaPhongThi FROM ThiSinh ts JOIN HoSoThiSinh hs ON ts.MaThiSinh=hs.MaThiSinh WHERE ts.MaThiSinh=? FOR UPDATE');
            $stmt->execute([$maThiSinh]);
            $profile = $stmt->fetch();
            if (!$profile || !empty($profile['MaPhongThi'])) {
                throw new RuntimeException('Hồ sơ đã được bố trí thi hoặc không tồn tại.');
            }
            // Không xóa hồ sơ đã có dữ liệu nghiệp vụ để tránh xóa dây chuyền.
            foreach (['NguyenVong', 'PhucKhao', 'KetQuaXetTuyen', 'XacNhanNhapHoc'] as $table) {
                $stmt = $con->prepare("SELECT COUNT(*) FROM $table WHERE MaThiSinh=?");
                $stmt->execute([$maThiSinh]);
                if ($stmt->fetchColumn() > 0) {
                    throw new RuntimeException('Hồ sơ đang được sử dụng.');
                }
            }
            $stmt = $con->prepare('SELECT COUNT(*) FROM BaiThi WHERE SoBaoDanh=?');
            $stmt->execute([$profile['SoBaoDanh']]);
            if ($stmt->fetchColumn() > 0) {
                throw new RuntimeException('Hồ sơ đã có bài thi.');
            }
            $stmt = $con->prepare('SELECT COUNT(*) FROM YeuCauChinhSuaHoSo WHERE MaHoSo=?');
            $stmt->execute([$profile['MaHoSo']]);
            if ($stmt->fetchColumn() > 0) {
                throw new RuntimeException('Hồ sơ có yêu cầu chỉnh sửa.');
            }
            $stmt = $con->prepare('DELETE FROM ThiSinh WHERE MaThiSinh=?');
            $stmt->execute([$maThiSinh]);
            if (!empty($profile['MaTaiKhoan'])) {
                $stmt = $con->prepare("UPDATE TaiKhoan SET TrangThai='BiKhoa' WHERE MaTaiKhoan=? AND VaiTro='ThiSinh'");
                $stmt->execute([$profile['MaTaiKhoan']]);
            }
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
