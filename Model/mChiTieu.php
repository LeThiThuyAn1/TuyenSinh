<?php
require_once("Model/connect.php");

class MChiTieu {
    public function all() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT c.*, d.TenDonVi, d.KhuVuc
                FROM ChiTieuTuyenSinh c
                JOIN DonVi d ON c.MaTruong = d.MaDonVi
                ORDER BY c.NamHoc DESC, d.TenDonVi";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function create($data) {
        $quantity=filter_var($data['SoLuong']??null,FILTER_VALIDATE_INT);
        $year=filter_var($data['NamHoc']??null,FILTER_VALIDATE_INT);
        if ($quantity===false||$quantity<0||$quantity>100000||$year===false||$year<2000||$year>2100||!in_array($data['LoaiDien']??'',['Thuong','TuyenThang','Chuyen'],true)) return false;
        $p=new Connect();$con=$p->connect();if (!$con) return false;
        try {
            $con->beginTransaction();$stmt=$con->prepare('SELECT MaTruong FROM TruongTHPT WHERE MaTruong=:id FOR UPDATE');$stmt->execute(['id'=>$data['MaTruong']]);
            if (!$stmt->fetch()) throw new RuntimeException('Không có trường THPT.');
            $stmt=$con->prepare('SELECT COUNT(*) FROM ChiTieuTuyenSinh WHERE MaTruong=:school AND NamHoc=:year AND LoaiDien=:type');$stmt->execute(['school'=>$data['MaTruong'],'year'=>$year,'type'=>$data['LoaiDien']]);
            if ($stmt->fetchColumn()>0) throw new RuntimeException('Chỉ tiêu trùng.');
            $stmt=$con->prepare("INSERT INTO ChiTieuTuyenSinh (MaChiTieu,MaTruong,NamHoc,TongChiTieu,LoaiDien,SoLuong,TrangThai) VALUES (:id,:school,:year,:total,:type,:quantity,'HieuLuc')");
            $stmt->execute(['id'=>$data['MaChiTieu'],'school'=>$data['MaTruong'],'year'=>$year,'total'=>$quantity,'type'=>$data['LoaiDien'],'quantity'=>$quantity]);
            if (!$this->updateQuantity($data['MaChiTieu'],$quantity)) throw new RuntimeException('Không đồng bộ được tổng chỉ tiêu.');
            $con->commit();return true;
        } catch (Exception $e) {if ($con->inTransaction()) $con->rollBack();return false;}
    }

    public function find($id) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) return null;
        $stmt = $con->prepare("SELECT * FROM ChiTieuTuyenSinh WHERE MaChiTieu = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function updateQuantity($id, $quantity) {
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
        if ($quantity === false || $quantity < 0 || $quantity > 100000) return false;
        $p = new Connect();
        $con = $p->connect();
        if (!$con) return false;
        try {
            $ownTransaction=!$con->inTransaction();
            if ($ownTransaction) $con->beginTransaction();
            $quota = $this->find($id);
            if (!$quota) throw new RuntimeException('Không tìm thấy chỉ tiêu.');
            $stmt = $con->prepare("SELECT MaTruong FROM TruongTHPT WHERE MaTruong = :school FOR UPDATE");
            $stmt->execute(['school' => $quota['MaTruong']]);
            if (!$stmt->fetch()) throw new RuntimeException('Không tìm thấy trường THPT.');
            $stmt = $con->prepare("UPDATE ChiTieuTuyenSinh SET SoLuong = :quantity WHERE MaChiTieu = :id");
            $stmt->execute(['quantity' => $quantity, 'id' => $id]);
            $stmt = $con->prepare("SELECT COALESCE(SUM(SoLuong), 0) FROM ChiTieuTuyenSinh
                WHERE MaTruong = :school AND NamHoc = :year AND TrangThai = 'HieuLuc'");
            $stmt->execute(['school' => $quota['MaTruong'], 'year' => $quota['NamHoc']]);
            $total = (int) $stmt->fetchColumn();
            $stmt = $con->prepare("UPDATE ChiTieuTuyenSinh SET TongChiTieu = :total WHERE MaTruong = :school AND NamHoc = :year");
            $stmt->execute(['total' => $total, 'school' => $quota['MaTruong'], 'year' => $quota['NamHoc']]);
            $stmt = $con->prepare("SELECT MAX(NamHoc) FROM ChiTieuTuyenSinh WHERE MaTruong = :school AND TrangThai = 'HieuLuc'");
            $stmt->execute(['school' => $quota['MaTruong']]);
            if ((int) $stmt->fetchColumn() === (int) $quota['NamHoc']) {
                $stmt = $con->prepare("UPDATE TruongTHPT SET TongChiTieu = :total WHERE MaTruong = :school");
                $stmt->execute(['total' => $total, 'school' => $quota['MaTruong']]);
            }
            if ($ownTransaction) $con->commit();
            return true;
        } catch (Exception $e) {
            if (!empty($ownTransaction) && $con->inTransaction()) $con->rollBack();
            return false;
        }
    }

    public function getAdmissionCounts() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT t.MaTruong, d.TenDonVi, c.SoLuong AS ChiTieu,
                       COUNT(DISTINCT CASE WHEN xn.TrangThaiXacNhan IS NULL OR xn.TrangThaiXacNhan!='KhongNhapHoc' THEN kq.MaThiSinh END) AS DaTrungTuyen
                FROM TruongTHPT t
                JOIN DonVi d ON t.MaTruong = d.MaDonVi
                LEFT JOIN ChiTieuTuyenSinh c ON c.MaTruong = t.MaTruong
                    AND c.LoaiDien = 'Thuong' AND c.TrangThai = 'HieuLuc'
                    AND c.NamHoc = (SELECT MAX(c2.NamHoc) FROM ChiTieuTuyenSinh c2
                        WHERE c2.MaTruong = t.MaTruong AND c2.LoaiDien = 'Thuong'
                        AND c2.TrangThai = 'HieuLuc')
                LEFT JOIN KetQuaXetTuyen kq ON kq.MaTruong = t.MaTruong
                    AND kq.KetQua IN ('TrungTuyenNV1', 'TrungTuyenNV2', 'TrungTuyenNV3', 'TrungTuyenBoSung')
                LEFT JOIN XacNhanNhapHoc xn ON kq.MaKetQuaXetTuyen=xn.MaKetQuaXetTuyen
                WHERE t.TrangThaiHoatDong = 'HoatDong'
                GROUP BY t.MaTruong, d.TenDonVi, c.SoLuong
                ORDER BY d.TenDonVi";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function getAllDiemChuan() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT dc.*, d.TenDonVi 
                FROM DiemChuan dc
                JOIN DonVi d ON dc.MaTruong = d.MaDonVi
                ORDER BY d.TenDonVi, dc.ThuTuNguyenVong";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }
}
