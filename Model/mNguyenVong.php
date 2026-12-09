<?php
require_once("Model/connect.php");

class MNguyenVong {
    public function getByCandidateId($maThiSinh) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT nv.*, d.TenDonVi AS TenTruongTHPT, d.DiaChi, d.KhuVuc, t.TongChiTieu
                FROM NguyenVong nv
                JOIN TruongTHPT t ON nv.MaTruong = t.MaTruong
                JOIN DonVi d ON t.MaTruong = d.MaDonVi
                WHERE nv.MaThiSinh = :id
                ORDER BY nv.ThuTuNguyenVong ASC";
        $stmt = $con->prepare($sql);
        $stmt->execute(['id' => $maThiSinh]);
        return $stmt->fetchAll();
    }

    public function getBySchool($schoolId, $order = '') {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT nv.MaThiSinh, nv.ThuTuNguyenVong, nv.LoaiDien, nv.TrangThai,
                       ts.HoTen, hs.SoBaoDanh, thcs.TenDonVi AS TruongTHCS,
                       wishes.NV1, wishes.NV2, wishes.NV3
                FROM NguyenVong nv
                JOIN ThiSinh ts ON nv.MaThiSinh = ts.MaThiSinh
                LEFT JOIN HoSoThiSinh hs ON ts.MaThiSinh = hs.MaThiSinh
                LEFT JOIN DonVi thcs ON hs.MaTruongTHCS = thcs.MaDonVi
                LEFT JOIN (
                    SELECT n.MaThiSinh,
                           MAX(CASE WHEN n.ThuTuNguyenVong = 1 THEN d.TenDonVi END) AS NV1,
                           MAX(CASE WHEN n.ThuTuNguyenVong = 2 THEN d.TenDonVi END) AS NV2,
                           MAX(CASE WHEN n.ThuTuNguyenVong = 3 THEN d.TenDonVi END) AS NV3
                    FROM NguyenVong n
                    JOIN DonVi d ON n.MaTruong = d.MaDonVi
                    GROUP BY n.MaThiSinh
                ) wishes ON ts.MaThiSinh = wishes.MaThiSinh
                WHERE nv.MaTruong = :school";
        $params = ['school' => $schoolId];
        if ($order !== '') {
            $sql .= " AND nv.ThuTuNguyenVong = :nv";
            $params['nv'] = $order;
        }
        $sql .= " ORDER BY nv.ThuTuNguyenVong, hs.SoBaoDanh, ts.HoTen";
        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function saveWishes($maThiSinh, $wishes, $participate = true) {
        $p = new Connect();$con=$p->connect();
        if (!$con) return ['success'=>false,'message'=>'Lỗi kết nối CSDL.'];
        try {
            $con->beginTransaction();
            $stmt=$con->prepare('SELECT * FROM HoSoThiSinh WHERE MaThiSinh=:id FOR UPDATE');$stmt->execute(['id'=>$maThiSinh]);$profile=$stmt->fetch();
            if (!$profile || $profile['TrangThaiHoSo']==='DaKhoa') throw new RuntimeException('Hồ sơ đã khóa hoặc không tồn tại.');
            $stmt=$con->prepare('SELECT COUNT(*) FROM KetQuaXetTuyen WHERE MaThiSinh=:id');$stmt->execute(['id'=>$maThiSinh]);
            if ($stmt->fetchColumn()>0) throw new RuntimeException('Đã có kết quả xét tuyển, không thay đổi đăng ký.');
            $schools=[];$selected=[];$gap=false;
            if ($participate) {
                foreach ($wishes as $wish) {
                    $school=trim($wish['schoolId']);
                    if ($school==='') {$gap=true;continue;}
                    if ($gap || in_array($school,$schools,true)) throw new RuntimeException('Nguyện vọng phải liên tục từ NV1 và không trùng trường.');
                    $stmt=$con->prepare("SELECT MaTruong FROM TruongTHPT WHERE MaTruong=:id AND TrangThaiHoatDong='HoatDong'");$stmt->execute(['id'=>$school]);
                    if (!$stmt->fetch()) throw new RuntimeException('Trường nguyện vọng không hợp lệ.');
                    $schools[]=$school;$selected[]=$wish;
                }
                if (count($selected)<1 || count($selected)>3) throw new RuntimeException('Chọn từ 1 đến 3 nguyện vọng.');
            }
            $stmt=$con->prepare('DELETE FROM NguyenVong WHERE MaThiSinh=:id');$stmt->execute(['id'=>$maThiSinh]);
            $stmt=$con->prepare("INSERT INTO NguyenVong (MaNguyenVong,MaThiSinh,MaTruong,ThuTuNguyenVong,LoaiDien,TrangThai) VALUES (:id,:student,:school,:nv,'Thuong','HopLe')");
            foreach ($selected as $index=>$wish) $stmt->execute(['id'=>'NV-'.$maThiSinh.'-'.($index+1),'student'=>$maThiSinh,'school'=>$wish['schoolId'],'nv'=>$index+1]);
            $stmt=$con->prepare('UPDATE HoSoThiSinh SET DangKyDuThi=:participate WHERE MaThiSinh=:id');$stmt->execute(['participate'=>$participate?1:0,'id'=>$maThiSinh]);
            require_once("Model/mNhatKy.php");$log=new MNhatKy();$log->log('CapNhatDangKyDuThi',$_SESSION['user']['MaTaiKhoan']??null,'ThiSinh',$maThiSinh,null,['DangKyDuThi'=>$participate,'Truong'=>$schools],'Cập nhật đăng ký và nguyện vọng');
            $con->commit();return ['success'=>true,'message'=>$participate?'Đã lưu nguyện vọng.':'Đã xác nhận không dự thi.'];
        } catch (Exception $e) {if ($con->inTransaction()) $con->rollBack();return ['success'=>false,'message'=>$e instanceof PDOException?'Không lưu được đăng ký.':$e->getMessage()];}
    }
}
