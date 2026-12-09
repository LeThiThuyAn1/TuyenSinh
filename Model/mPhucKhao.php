<?php
require_once("Model/mThoiHan.php");
require_once("Model/connect.php");
require_once("Model/mNhatKy.php");
require_once("Model/mBaiThi.php");
/**
 * MODEL: PHÚC KHẢO BÀI THI (PhucKhao)
 */
class MPhucKhao {
    public function all() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT pk.MaPhucKhao,pk.MaMonThi,pk.NgayDangKy,pk.TrangThai,
            pk.DiemTruocPhucKhao,pk.DiemSauPhucKhao,pk.GhiChu,pk.ThoiGianNhapKetQua,
            bt.MaPhach,pt.MaDiemThi,m.TenMonThi,cb.HoTen AS TenCanBoXuLy
            FROM PhucKhao pk JOIN HoSoThiSinh hs ON pk.MaThiSinh=hs.MaThiSinh
            JOIN PhongThi pt ON hs.MaPhongThi=pt.MaPhongThi
            JOIN BaiThi bt ON bt.SoBaoDanh=hs.SoBaoDanh
            JOIN BiBaiThi b ON bt.MaBi=b.MaBi AND b.MaMonThi=pk.MaMonThi
            JOIN MonThi m ON pk.MaMonThi=m.MaMonThi
            LEFT JOIN CanBo cb ON pk.MaCanBo=cb.MaCanBo ORDER BY pk.NgayDangKy DESC";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function getByCandidateId($maThiSinh) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT pk.*, m.TenMonThi
                FROM PhucKhao pk
                JOIN MonThi m ON pk.MaMonThi = m.MaMonThi
                WHERE pk.MaThiSinh = :id
                ORDER BY pk.NgayDangKy DESC";
        $stmt = $con->prepare($sql);
        $stmt->execute(['id' => $maThiSinh]);
        return $stmt->fetchAll();
    }

    public function create($data) {
        $period=new MThoiHan();if(!$period->isOpen('HAN-PHUCKHAO'))return false;
        $p = new Connect(); $con = $p->connect();
        if (!$con) return false;
        // Điểm trước phúc khảo phải lấy từ DB, không nhận điểm do trình duyệt gửi.
        $stmt = $con->prepare("SELECT bt.DiemSo FROM BaiThi bt JOIN BiBaiThi b ON bt.MaBi=b.MaBi
            JOIN HoSoThiSinh hs ON bt.SoBaoDanh=hs.SoBaoDanh
            JOIN MonThi m ON b.MaMonThi=m.MaMonThi
            WHERE hs.MaThiSinh=:candidate AND b.MaMonThi=:subject AND m.TrangThaiCongBo='DaCongBo'");
        $stmt->execute(['candidate'=>$data['MaThiSinh'],'subject'=>$data['MaMonThi']]);
        $score = $stmt->fetch();
        if (!$score || $score['DiemSo'] === null) return false;
        $stmt = $con->prepare("SELECT COUNT(*) FROM PhucKhao WHERE MaThiSinh=:candidate AND MaMonThi=:subject AND TrangThai != 'TuChoi'");
        $stmt->execute(['candidate'=>$data['MaThiSinh'],'subject'=>$data['MaMonThi']]);
        if ($stmt->fetchColumn() > 0) return false;
        $stmt = $con->prepare("INSERT INTO PhucKhao (MaPhucKhao,MaThiSinh,MaMonThi,TrangThai,DiemTruocPhucKhao,GhiChu) VALUES (:id,:candidate,:subject,'ChoXuLy',:score,:note)");
        return $stmt->execute(['id'=>$data['MaPhucKhao'],'candidate'=>$data['MaThiSinh'],'subject'=>$data['MaMonThi'],'score'=>$score['DiemSo'],'note'=>$data['GhiChu']]);
    }

    public function updateResult($maPhucKhao, $diemMoi, $ghiChu, $maCanBo, $actor = null) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        // Điểm phải nằm trong khoảng 0 đến 10 và có ghi chú.
        if (!is_numeric($diemMoi) || $diemMoi < 0 || $diemMoi > 10 || trim($ghiChu) === '') {
            return false;
        }
        try {
            $ownTransaction = !$con->inTransaction();
            if ($ownTransaction) {
                $con->beginTransaction();
            }
            $stmt = $con->prepare("SELECT * FROM PhucKhao WHERE MaPhucKhao=:id AND TrangThai IN ('ChoXuLy','DangCham') FOR UPDATE");
            $stmt->execute(['id'=>$maPhucKhao]);
            $appeal = $stmt->fetch();
            if (!$appeal) {
                throw new RuntimeException('Đơn đã xử lý hoặc không tồn tại.');
            }
            $stmt = $con->prepare("SELECT COUNT(*) FROM CanBo WHERE MaCanBo=? AND TrangThai<>'KhongHoatDong'");
            $stmt->execute([$maCanBo]);
            if (!$stmt->fetchColumn()) {
                throw new RuntimeException('Cán bộ xử lý không hợp lệ.');
            }
            $stmt = $con->prepare("SELECT bt.* FROM BaiThi bt JOIN BiBaiThi b ON bt.MaBi=b.MaBi
                JOIN HoSoThiSinh hs ON bt.SoBaoDanh=hs.SoBaoDanh
                WHERE hs.MaThiSinh=:candidate AND b.MaMonThi=:subject FOR UPDATE");
            $stmt->execute(['candidate'=>$appeal['MaThiSinh'],'subject'=>$appeal['MaMonThi']]);
            $old = $stmt->fetch();
            if (!$old || $old['DiemSo'] === null) {
                throw new RuntimeException('Không có điểm thi.');
            }
            $stmt=$con->prepare("UPDATE BaiThi SET DiemSo=:score,TrangThaiNhapDiem='KhopDiem',ThoiGianCapNhat=NOW() WHERE MaBaiThi=:id");
            $stmt->execute(['score'=>$diemMoi,'id'=>$old['MaBaiThi']]);
            $stmt=$con->prepare("UPDATE PhucKhao SET DiemSauPhucKhao=:score,TrangThai='DaCoKetQua',GhiChu=:note,MaCanBo=:officer,ThoiGianNhapKetQua=NOW() WHERE MaPhucKhao=:id");
            $stmt->execute(['score'=>$diemMoi,'note'=>$ghiChu,'officer'=>$maCanBo,'id'=>$maPhucKhao]);
            $stmt=$con->prepare("INSERT INTO LichSuDieuChinhDiem (MaDieuChinh,MaBaiThi,DiemCu,DiemMoi,LyDo,MaTaiKhoan) VALUES (:id,:paper,:old,:new,:reason,:actor)");
            $stmt->execute(['id'=>'DC-'.bin2hex(random_bytes(8)),'paper'=>$old['MaBaiThi'],'old'=>$old['DiemSo'],'new'=>$diemMoi,'reason'=>$ghiChu,'actor'=>$actor]);
            $pBaiThi = new MBaiThi();
            $pBaiThi->refreshProgress($appeal['MaMonThi']);
            $log = new MNhatKy();
            $log->log('CapNhatPhucKhao',$actor,'BaiThi',$old['MaBaiThi'],['Diem'=>$old['DiemSo']],['Diem'=>$diemMoi,'MaPhucKhao'=>$maPhucKhao],$ghiChu);
            if ($ownTransaction) {
                $con->commit();
            }
            return true;
        } catch (Exception $e) {
            if (!empty($ownTransaction) && $con->inTransaction()) {
                $con->rollBack();
            }
            return false;
        }
    }
}
