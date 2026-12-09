<?php
require_once("Model/mThoiHan.php");
require_once("Model/connect.php");
require_once("Model/mThuatToanXetTuyen.php");
require_once("Model/mNhatKy.php");
/**
 * MODEL: XÉT TUYỂN & NHẬP HỌC (KetQuaXetTuyen, DiemChuan, XacNhanNhapHoc)
 * Triển khai thuật toán xét tuyển tự động theo đúng đặc tả tuyển sinh lớp 10:
 * - TH1: N1 >= 0.5 * C (50% NV1, 30% NV2, 20% NV3)
 * - TH2: N1 < 0.5 * C (Lấy toàn bộ N1, delta bù sang NV2 & NV3 theo tỷ lệ 60/40)
 * - TH3: Vét cạn NV3 và xét bổ sung
 */
class MXetTuyen {
    public function getAllResults($filter = []) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT kq.*, ts.HoTen, ts.CCCD, hs.SoBaoDanh, hs.LopHoc, dvTHCS.TenDonVi AS TruongTHCS,
                       dvTHPT.TenDonVi AS TruongTrungTuyen, xn.TrangThaiXacNhan
                FROM KetQuaXetTuyen kq
                JOIN ThiSinh ts ON kq.MaThiSinh = ts.MaThiSinh
                JOIN HoSoThiSinh hs ON ts.MaThiSinh = hs.MaThiSinh
                LEFT JOIN DonVi dvTHCS ON hs.MaTruongTHCS = dvTHCS.MaDonVi
                LEFT JOIN DonVi dvTHPT ON kq.MaTruong = dvTHPT.MaDonVi
                LEFT JOIN XacNhanNhapHoc xn ON kq.MaKetQuaXetTuyen = xn.MaKetQuaXetTuyen
                WHERE 1=1";
        $params = [];
        if (!empty($filter['MaTruong'])) {
            $sql .= " AND kq.MaTruong = :MaTruong";
            $params['MaTruong'] = $filter['MaTruong'];
        }
        if (!empty($filter['KetQua'])) {
            $sql .= " AND kq.KetQua LIKE :KetQua";
            $params['KetQua'] = $filter['KetQua']==='TrungTuyen' ? 'TrungTuyen%' : $filter['KetQua'];
        }
        if (!empty($filter['BoSung'])) {
            $sql .= " AND (kq.KetQua='KhongTrungTuyen' OR xn.TrangThaiXacNhan='KhongNhapHoc')";
        }
        if (!empty($filter['PublishedOnly'])) {
            $sql .= " AND kq.TrangThaiCongBo='DaCongBo'";
        }
        $sql .= " ORDER BY kq.DiemXetTuyen DESC, ts.HoTen ASC";
        if (isset($filter['Page'])) {
            $sql .= ' LIMIT 20 OFFSET '.((max(1,(int)$filter['Page'])-1)*20);
        }
        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countResults() {
        $p=new Connect();
        $con=$p->connect();
        return $con?(int)$con->query('SELECT COUNT(*) FROM KetQuaXetTuyen')->fetchColumn():0;
    }

    public function getResultByCandidateId($maThiSinh) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return null;
        }
        $sql = "SELECT kq.*, dv.TenDonVi AS TenTruongTHPT, xn.TrangThaiXacNhan, xn.ThoiGianXacNhan
                FROM KetQuaXetTuyen kq
                LEFT JOIN DonVi dv ON kq.MaTruong = dv.MaDonVi
                LEFT JOIN XacNhanNhapHoc xn ON kq.MaKetQuaXetTuyen = xn.MaKetQuaXetTuyen
                WHERE kq.MaThiSinh = :id AND kq.TrangThaiCongBo = 'DaCongBo'
                LIMIT 1";
        $stmt = $con->prepare($sql);
        $stmt->execute(['id' => $maThiSinh]);
        return $stmt->fetch() ?: null;
    }

    // Kiểm tra trước khi chạy, chỉ đọc dữ liệu và không thay đổi thuật toán.
    public function admissionChecklist() {
        $con = (new Connect())->connect();
        if (!$con) {
            return null;
        }
        try {
            $enrolled = $con->query("SELECT COUNT(*) FROM XacNhanNhapHoc WHERE TrangThaiXacNhan='DaNhapHoc'")->fetchColumn();
            $published = $con->query("SELECT COUNT(*) FROM KetQuaXetTuyen WHERE TrangThaiCongBo='DaCongBo'")->fetchColumn();
            $wishes = $con->query("SELECT COUNT(*) FROM NguyenVong WHERE TrangThai='HopLe'")->fetchColumn();
            $schools = $con->query("SELECT t.MaTruong,c.SoLuong AS ChiTieu FROM TruongTHPT t
                JOIN ChiTieuTuyenSinh c ON t.MaTruong=c.MaTruong AND c.LoaiDien='Thuong' AND c.TrangThai='HieuLuc'
                WHERE t.TrangThaiHoatDong='HoatDong' AND c.NamHoc=(SELECT MAX(c2.NamHoc) FROM ChiTieuTuyenSinh c2 WHERE c2.MaTruong=t.MaTruong AND c2.LoaiDien='Thuong' AND c2.TrangThai='HieuLuc')
                ORDER BY t.MaTruong")->fetch();
            $candidates = $con->query("SELECT ts.MaThiSinh,hs.SoBaoDanh,hs.DiemUuTien,hs.DiemTrungBinhLop9,
                SUM(bt.DiemSo*m.HeSo) AS TongDiemMon,
                MAX(CASE WHEN b.MaMonThi='TOAN' THEN bt.DiemSo END) AS DiemToan,
                MAX(CASE WHEN b.MaMonThi='VAN' THEN bt.DiemSo END) AS DiemVan
                FROM ThiSinh ts JOIN HoSoThiSinh hs ON ts.MaThiSinh=hs.MaThiSinh
                JOIN BaiThi bt ON hs.SoBaoDanh=bt.SoBaoDanh JOIN BiBaiThi b ON bt.MaBi=b.MaBi
                JOIN MonThi m ON b.MaMonThi=m.MaMonThi
                WHERE hs.DangKyDuThi=1 AND hs.TrangThaiHoSo='DaDuyet' AND b.MaMonThi IN ('TOAN','VAN','ANH')
                GROUP BY ts.MaThiSinh,hs.SoBaoDanh,hs.DiemUuTien,hs.DiemTrungBinhLop9
                HAVING COUNT(*)=3 AND COUNT(DISTINCT b.MaMonThi)=3 AND MIN(bt.DiemSo)>0
                    AND MAX(bt.DiemSo)<=10 AND SUM(bt.TrangThaiNhapDiem='KhopDiem')=3")->fetch();
            return [
                'Chưa có thí sinh xác nhận nhập học' => (int) $enrolled === 0,
                'Kết quả chưa được công bố' => (int) $published === 0,
                'Có nguyện vọng hợp lệ' => (int) $wishes > 0,
                'Có trường THPT và chỉ tiêu hợp lệ' => (bool) $schools,
                'Có thí sinh đủ điều kiện xét tuyển' => (bool) $candidates
            ];
        } catch (Exception $e) {
            return null;
        }
    }

    public function runAutomatedAdmission($actor = null) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['success' => false, 'message' => 'Lỗi kết nối CSDL'];
        }

        try {
            $con->beginTransaction();

            $con->query('SELECT MaKy FROM KyTuyenSinh FOR UPDATE')->fetchAll();
            if ($con->query("SELECT COUNT(*) FROM XacNhanNhapHoc WHERE TrangThaiXacNhan='DaNhapHoc'")->fetchColumn()>0) {
                throw new RuntimeException('Đã có thí sinh nhập học; không thể ghi lại kết quả chính thức.');
            }
            if ($con->query("SELECT COUNT(*) FROM KetQuaXetTuyen WHERE TrangThaiCongBo='DaCongBo'")->fetchColumn()>0) {
                throw new RuntimeException('Kết quả đã công bố; không thể chạy lại xét tuyển.');
            }
            if (!$con->query("SELECT COUNT(*) FROM NguyenVong WHERE TrangThai='HopLe'")->fetchColumn()) {
                throw new RuntimeException('Chưa có dữ liệu nguyện vọng hợp lệ.');
            }
            $sqlScores="SELECT ts.MaThiSinh,hs.SoBaoDanh,hs.DiemUuTien,hs.DiemTrungBinhLop9,
                SUM(bt.DiemSo*m.HeSo) AS TongDiemMon,
                MAX(CASE WHEN b.MaMonThi='TOAN' THEN bt.DiemSo END) AS DiemToan,
                MAX(CASE WHEN b.MaMonThi='VAN' THEN bt.DiemSo END) AS DiemVan
                FROM ThiSinh ts JOIN HoSoThiSinh hs ON ts.MaThiSinh=hs.MaThiSinh
                JOIN BaiThi bt ON hs.SoBaoDanh=bt.SoBaoDanh JOIN BiBaiThi b ON bt.MaBi=b.MaBi
                JOIN MonThi m ON b.MaMonThi=m.MaMonThi
                WHERE hs.DangKyDuThi=1 AND hs.TrangThaiHoSo='DaDuyet' AND b.MaMonThi IN ('TOAN','VAN','ANH')
                GROUP BY ts.MaThiSinh,hs.SoBaoDanh,hs.DiemUuTien,hs.DiemTrungBinhLop9
                HAVING COUNT(*)=3 AND COUNT(DISTINCT b.MaMonThi)=3 AND MIN(bt.DiemSo)>0
                    AND MAX(bt.DiemSo)<=10 AND SUM(bt.TrangThaiNhapDiem='KhopDiem')=3";
            // Chuẩn bị dữ liệu đầu vào cho thuật toán xét tuyển có sẵn.
            $candidateScores = $con->query($sqlScores)->fetchAll();
            $scoresMap = [];
            $candidateMap = [];
            foreach ($candidateScores as $candidate) {
                $candidate['Diem']=round((float)$candidate['TongDiemMon']+(float)$candidate['DiemUuTien'],2);
                $scoresMap[$candidate['MaThiSinh']] = $candidate['Diem'];
                $candidateMap[$candidate['MaThiSinh']] = $candidate;
            }
            $schools=$con->query("SELECT t.MaTruong,c.SoLuong AS ChiTieu FROM TruongTHPT t
                JOIN ChiTieuTuyenSinh c ON t.MaTruong=c.MaTruong AND c.LoaiDien='Thuong' AND c.TrangThai='HieuLuc'
                WHERE t.TrangThaiHoatDong='HoatDong' AND c.NamHoc=(SELECT MAX(c2.NamHoc) FROM ChiTieuTuyenSinh c2 WHERE c2.MaTruong=t.MaTruong AND c2.LoaiDien='Thuong' AND c2.TrangThai='HieuLuc')
                ORDER BY t.MaTruong")->fetchAll();
            if (!$schools || !$candidateScores) {
                throw new RuntimeException('Chưa có trường/chỉ tiêu hoặc thí sinh đủ điều kiện xét tuyển.');
            }
            $wishes=$con->query("SELECT * FROM NguyenVong WHERE TrangThai='HopLe' ORDER BY ThuTuNguyenVong")->fetchAll();
            // Gọi thuật toán hiện tại, không thay đổi cách xét tuyển.
            $algorithm = new MThuatToanXetTuyen();
            $selection = $algorithm->run($schools, $candidateMap, $wishes);
            $admittedCandidates = $selection['admitted'];
            $schoolCutoffs = $selection['cutoffs'];

            // 4. Lưu lại Kết quả xét tuyển vào KetQuaXetTuyen
            $con->exec("DELETE FROM KetQuaXetTuyen");
            $stmtKQ = $con->prepare("INSERT INTO KetQuaXetTuyen (MaKetQuaXetTuyen, MaThiSinh, MaTruong, MaNguyenVong, DiemXetTuyen, KetQua, TrangThaiDuyet, TrangThaiCongBo, NgayCongBo, DotXetTuyen)
                                    VALUES (:MaKQ, :MaTS, :MaTruong, :MaNV, :Diem, :KetQua, 'ChoDuyet', 'ChuaCongBo', NULL, 'ChinhThuc')");

            // Lưu thí sinh trúng tuyển
            foreach ($admittedCandidates as $tsId => $info) {
                $kqCode = 'TrungTuyenNV' . $info['NV'];
                $stmtKQ->execute([
                    'MaKQ' => 'KQ-' . $tsId,
                    'MaTS' => $tsId,
                    'MaTruong' => $info['MaTruong'],
                    'MaNV' => $info['MaNguyenVong'],
                    'Diem' => $info['Diem'],
                    'KetQua' => $kqCode
                ]);
            }

            // Lưu thí sinh không trúng tuyển
            foreach ($candidateScores as $cs) {
                $tsId = $cs['MaThiSinh'];
                if (!isset($admittedCandidates[$tsId])) {
                    // Lấy NV1 của em đó làm trường tham chiếu
                    $refSchool = 'THPT-01';
                    $refNV = null;
                    foreach ($wishes as $w) {
                        if ($w['MaThiSinh'] === $tsId && intval($w['ThuTuNguyenVong']) === 1) {
                            $refSchool = $w['MaTruong'];
                            $refNV = $w['MaNguyenVong'];
                            break;
                        }
                    }
                    $stmtKQ->execute([
                        'MaKQ' => 'KQ-' . $tsId,
                        'MaTS' => $tsId,
                        'MaTruong' => $refSchool,
                        'MaNV' => $refNV,
                        'Diem' => $scoresMap[$tsId] ?? 0.0,
                        'KetQua' => 'KhongTrungTuyen'
                    ]);
                }
            }

            // 5. Cập nhật Điểm chuẩn từng trường
            $con->exec("DELETE FROM DiemChuan");
            $stmtDC = $con->prepare("INSERT INTO DiemChuan (MaDiemChuan, MaTruong, LoaiDien, ThuTuNguyenVong, MucDiem, TrangThai)
                                    VALUES (:MaDC, :MaTruong, 'Thuong', :ThuTu, :MucDiem, 'TamThoi')");
            $dcIdx = 1;
            foreach ($schoolCutoffs as $schoolId => $cutoffs) {
                foreach ($cutoffs as $order => $score) {
                    $stmtDC->execute([
                        'MaDC' => 'DC-' . str_pad($dcIdx++, 3, '0', STR_PAD_LEFT),
                        'MaTruong' => $schoolId,
                        'ThuTu' => $order,
                        'MucDiem' => $score
                    ]);
                }
            }

            $log=new MNhatKy();
            $log->log('ChayXetTuyen', $actor, 'XetTuyen', 'ChinhThuc', null, ['TrungTuyen'=>count($admittedCandidates),'ConTrong'=>$selection['remaining']], 'Tạo kết quả tạm');
            $con->commit();
            return ['success' => true, 'totalAdmitted' => count($admittedCandidates)];
        } catch (Exception $e) {
            $con->rollBack();
            return ['success' => false, 'message' => 'Lỗi xét tuyển: ' . $e->getMessage()];
        }
    }

    public function approveResults($actor) {
        $p=new Connect();
        $con=$p->connect();
        if (!$con) {
            return false;
        }
        try {
            $con->beginTransaction();
            $con->query('SELECT MaKy FROM KyTuyenSinh FOR UPDATE')->fetchAll();
            if (!$con->query('SELECT COUNT(*) FROM KetQuaXetTuyen')->fetchColumn()) {
                throw new RuntimeException('Chưa có kết quả.');
            }
            $con->exec("UPDATE KetQuaXetTuyen SET TrangThaiDuyet='DaDuyet' WHERE TrangThaiCongBo='ChuaCongBo'");
            $log=new MNhatKy();
            $log->log('DuyetKetQua',$actor,'XetTuyen','ChinhThuc','ChoDuyet','DaDuyet','Phê duyệt kết quả tạm');
            $con->commit();
            return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return false;
        }
    }
    public function publishResults($actor = null) {
        $p=new Connect();$con=$p->connect();if (!$con) return false;
        try {
            $con->beginTransaction();$con->query('SELECT MaKy FROM KyTuyenSinh FOR UPDATE')->fetchAll();
            if (!$con->query('SELECT COUNT(*) FROM KetQuaXetTuyen')->fetchColumn() || $con->query("SELECT COUNT(*) FROM KetQuaXetTuyen WHERE TrangThaiDuyet!='DaDuyet'")->fetchColumn()>0) throw new RuntimeException('Cần duyệt toàn bộ kết quả trước khi công bố.');
            $con->exec("UPDATE KetQuaXetTuyen SET TrangThaiCongBo='DaCongBo',NgayCongBo=NOW() WHERE TrangThaiCongBo='ChuaCongBo'");
            $con->exec("UPDATE DiemChuan SET TrangThai='ChinhThuc'");
            $log=new MNhatKy();$log->log('CongBoKetQua',$actor,'XetTuyen','ChinhThuc','ChuaCongBo','DaCongBo','Công bố kết quả đã duyệt');
            $con->commit();return true;
        } catch (Exception $e) {if ($con->inTransaction()) $con->rollBack();return false;}
    }

    public function confirmEnrollment($maThiSinh, $maKQ, $status = 'DaNhapHoc') {
        $p = new Connect(); $con = $p->connect();
        if (!$con || !in_array($status,['DaNhapHoc','KhongNhapHoc'],true)) return false;
        try {
            $con->beginTransaction();
            $stmt=$con->prepare("SELECT * FROM KetQuaXetTuyen WHERE MaKetQuaXetTuyen=:id AND MaThiSinh=:candidate
                AND KetQua LIKE 'TrungTuyen%' AND TrangThaiCongBo='DaCongBo' FOR UPDATE");
            $stmt->execute(['id'=>$maKQ,'candidate'=>$maThiSinh]);
            if (!$stmt->fetch()) throw new RuntimeException('Không có kết quả trúng tuyển đã công bố.');
            $stmt=$con->prepare("SELECT * FROM XacNhanNhapHoc WHERE MaThiSinh=:candidate FOR UPDATE");
            $stmt->execute(['candidate'=>$maThiSinh]); $old=$stmt->fetch();
            // Mỗi thí sinh chỉ được ghi nhận lựa chọn một lần; không cho phép ghi đè.
            if ($old) {
                throw new RuntimeException('Thí sinh đã xác nhận lựa chọn nhập học trước đó.');
            }

            $stmt=$con->prepare("INSERT INTO XacNhanNhapHoc (MaXacNhan,MaThiSinh,MaKetQuaXetTuyen,TrangThaiXacNhan,ThoiGianXacNhan) VALUES (:id,:candidate,:result,:status,NOW())");
            $stmt->execute(['id'=>'NNH-'.$maThiSinh,'candidate'=>$maThiSinh,'result'=>$maKQ,'status'=>$status]);
            $log = new MNhatKy();
            $log->log('XacNhanNhapHoc',$_SESSION['user']['MaTaiKhoan'] ?? null,'ThiSinh',$maThiSinh,$old ?: null,$status,'Thí sinh cập nhật xác nhận nhập học');
            $con->commit(); return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) $con->rollBack();
            return false;
        }
    }


    /**
     * Tổng hợp dữ liệu phục vụ use case Xét tuyển bổ sung của trường THPT.
     * Chỉ lấy thí sinh có kết quả chính thức đã công bố, có nguyện vọng hợp lệ
     * vào trường đang xem và chưa xác nhận nhập học ở trường khác.
     */
    public function getSupplementaryOverview($schoolId) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [
                'school' => null, 'quota' => 0, 'confirmed' => 0, 'remaining' => 0,
                'pending' => 0, 'mainRoundReady' => false, 'candidates' => []
            ];
        }

        $stmt = $con->prepare("
            SELECT t.MaTruong, d.TenDonVi,
                   c.SoLuong AS ChiTieu,
                   c.NamHoc
            FROM TruongTHPT t
            JOIN DonVi d ON d.MaDonVi = t.MaTruong
            LEFT JOIN ChiTieuTuyenSinh c ON c.MaTruong = t.MaTruong
                AND c.LoaiDien = 'Thuong' AND c.TrangThai = 'HieuLuc'
                AND c.NamHoc = (
                    SELECT MAX(c2.NamHoc) FROM ChiTieuTuyenSinh c2
                    WHERE c2.MaTruong = t.MaTruong
                      AND c2.LoaiDien = 'Thuong' AND c2.TrangThai = 'HieuLuc'
                )
            WHERE t.MaTruong = :school AND t.TrangThaiHoatDong = 'HoatDong'
            LIMIT 1
        ");
        $stmt->execute(['school' => $schoolId]);
        $school = $stmt->fetch() ?: null;
        $quota = (int)($school['ChiTieu'] ?? 0);

        $stmt = $con->prepare("
            SELECT COUNT(DISTINCT kq.MaThiSinh)
            FROM KetQuaXetTuyen kq
            JOIN XacNhanNhapHoc xn ON xn.MaKetQuaXetTuyen = kq.MaKetQuaXetTuyen
            WHERE kq.MaTruong = :school
              AND kq.KetQua LIKE 'TrungTuyen%'
              AND xn.TrangThaiXacNhan = 'DaNhapHoc'
        ");
        $stmt->execute(['school' => $schoolId]);
        $confirmed = (int)$stmt->fetchColumn();

        $stmt = $con->prepare("
            SELECT COUNT(*)
            FROM KetQuaXetTuyen kq
            LEFT JOIN XacNhanNhapHoc xn ON xn.MaKetQuaXetTuyen = kq.MaKetQuaXetTuyen
            WHERE kq.MaTruong = :school
              AND kq.DotXetTuyen = 'BoSung'
              AND (kq.TrangThaiCongBo <> 'DaCongBo' OR xn.MaXacNhan IS NULL)
        ");
        $stmt->execute(['school' => $schoolId]);
        $pending = (int)$stmt->fetchColumn();

        $stmt = $con->query("
            SELECT COUNT(*) AS Tong,
                   SUM(CASE WHEN TrangThaiCongBo <> 'DaCongBo' THEN 1 ELSE 0 END) AS ChuaCongBo
            FROM KetQuaXetTuyen
            WHERE DotXetTuyen = 'ChinhThuc'
        ");
        $mainStatus = $stmt->fetch() ?: ['Tong' => 0, 'ChuaCongBo' => 0];
        $mainRoundReady = (int)$mainStatus['Tong'] > 0 && (int)$mainStatus['ChuaCongBo'] === 0;

        $candidates = [];
        if ($school) {
            $sql = "
                SELECT kq.MaKetQuaXetTuyen, kq.MaThiSinh, kq.MaTruong AS MaTruongCu, kq.DiemXetTuyen,
                       ts.HoTen, ts.CCCD, hs.SoBaoDanh, hs.LopHoc,
                       nvTruong.MaNguyenVong AS MaNguyenVongPhuHop,
                       nvTruong.ThuTuNguyenVong AS ThuTuNguyenVongPhuHop,
                       xn.TrangThaiXacNhan,
                       dvTHCS.TenDonVi AS TruongTHCS,
                       dsNV.DanhSachNguyenVong,
                       diem.DiemToan, diem.DiemVan, diem.DiemAnh
                FROM KetQuaXetTuyen kq
                JOIN ThiSinh ts ON ts.MaThiSinh = kq.MaThiSinh
                JOIN HoSoThiSinh hs ON hs.MaThiSinh = kq.MaThiSinh
                JOIN NguyenVong nvTruong ON nvTruong.MaThiSinh = kq.MaThiSinh
                    AND nvTruong.MaTruong = :school
                    AND nvTruong.TrangThai = 'HopLe'
                LEFT JOIN XacNhanNhapHoc xn ON xn.MaThiSinh = kq.MaThiSinh
                LEFT JOIN DonVi dvTHCS ON dvTHCS.MaDonVi = hs.MaTruongTHCS
                LEFT JOIN (
                    SELECT nv.MaThiSinh,
                           GROUP_CONCAT(CONCAT('NV', nv.ThuTuNguyenVong, ': ', dv.TenDonVi)
                               ORDER BY nv.ThuTuNguyenVong SEPARATOR ' | ') AS DanhSachNguyenVong
                    FROM NguyenVong nv
                    JOIN DonVi dv ON dv.MaDonVi = nv.MaTruong
                    WHERE nv.TrangThai = 'HopLe'
                    GROUP BY nv.MaThiSinh
                ) dsNV ON dsNV.MaThiSinh = kq.MaThiSinh
                LEFT JOIN (
                    SELECT bt.SoBaoDanh,
                           MAX(CASE WHEN b.MaMonThi = 'TOAN' THEN bt.DiemSo END) AS DiemToan,
                           MAX(CASE WHEN b.MaMonThi = 'VAN' THEN bt.DiemSo END) AS DiemVan,
                           MAX(CASE WHEN b.MaMonThi = 'ANH' THEN bt.DiemSo END) AS DiemAnh
                    FROM BaiThi bt
                    JOIN BiBaiThi b ON b.MaBi = bt.MaBi
                    GROUP BY bt.SoBaoDanh
                ) diem ON diem.SoBaoDanh = hs.SoBaoDanh
                WHERE kq.DotXetTuyen = 'ChinhThuc'
                  AND kq.TrangThaiCongBo = 'DaCongBo'
                  AND (
                      kq.KetQua = 'KhongTrungTuyen'
                      OR xn.TrangThaiXacNhan = 'KhongNhapHoc'
                  )
                  AND (xn.TrangThaiXacNhan IS NULL OR xn.TrangThaiXacNhan = 'KhongNhapHoc')
                ORDER BY kq.DiemXetTuyen DESC,
                         nvTruong.ThuTuNguyenVong ASC,
                         hs.SoBaoDanh ASC
            ";
            $stmt = $con->prepare($sql);
            $stmt->execute(['school' => $schoolId]);
            $candidates = $stmt->fetchAll();
        }

        return [
            'school' => $school,
            'quota' => $quota,
            'confirmed' => $confirmed,
            'remaining' => max(0, $quota - $confirmed),
            'pending' => $pending,
            'mainRoundReady' => $mainRoundReady,
            'candidates' => $candidates
        ];
    }

    /**
     * Xét tuyển bổ sung theo danh sách xếp hạng điểm xét tuyển.
     * Chỉ tiêu còn thiếu = chỉ tiêu trường - số thí sinh đã xác nhận nhập học.
     * Kết quả mới ở trạng thái chờ Sở GD&ĐT duyệt và công bố.
     */
    public function runSupplementarySelection($schoolId, $actor = null) {
        $period = new MThoiHan();
        if (!$period->supplementaryOpen()) {
            return ['success' => false, 'message' => 'Đợt xét tuyển bổ sung chưa mở hoặc đợt xác nhận nhập học chính thức chưa kết thúc.'];
        }

        $p = new Connect();
        $con = $p->connect();
        if (!$con) return ['success' => false, 'message' => 'Không kết nối được cơ sở dữ liệu.'];

        try {
            $con->beginTransaction();

            $stmt = $con->prepare("
                SELECT MaTruong FROM TruongTHPT
                WHERE MaTruong = :school AND TrangThaiHoatDong = 'HoatDong'
                FOR UPDATE
            ");
            $stmt->execute(['school' => $schoolId]);
            if (!$stmt->fetch()) throw new RuntimeException('Trường THPT không hợp lệ hoặc đã ngừng hoạt động.');

            $stmt = $con->prepare("
                SELECT SoLuong
                FROM ChiTieuTuyenSinh
                WHERE MaTruong = :school AND LoaiDien = 'Thuong' AND TrangThai = 'HieuLuc'
                ORDER BY NamHoc DESC LIMIT 1 FOR UPDATE
            ");
            $stmt->execute(['school' => $schoolId]);
            $quotaValue = $stmt->fetchColumn();
            if ($quotaValue === false) throw new RuntimeException('Trường chưa được khai báo chỉ tiêu tuyển sinh hợp lệ.');
            $quota = (int)$quotaValue;

            $stmt = $con->query("
                SELECT COUNT(*) FROM KetQuaXetTuyen
                WHERE DotXetTuyen = 'ChinhThuc'
            ");
            $mainTotal = (int)$stmt->fetchColumn();
            $stmt = $con->query("
                SELECT COUNT(*) FROM KetQuaXetTuyen
                WHERE DotXetTuyen = 'ChinhThuc' AND TrangThaiCongBo <> 'DaCongBo'
            ");
            $mainUnpublished = (int)$stmt->fetchColumn();
            if ($mainTotal === 0 || $mainUnpublished > 0) {
                throw new RuntimeException('Chưa hoàn thành hoặc chưa công bố đầy đủ kết quả xét tuyển chính thức.');
            }

            // Không chạy chồng nhiều đợt khi danh sách bổ sung trước đó còn chờ duyệt/công bố/xác nhận.
            $stmt = $con->prepare("
                SELECT COUNT(*)
                FROM KetQuaXetTuyen kq
                LEFT JOIN XacNhanNhapHoc xn ON xn.MaKetQuaXetTuyen = kq.MaKetQuaXetTuyen
                WHERE kq.MaTruong = :school
                  AND kq.DotXetTuyen = 'BoSung'
                  AND (
                      kq.TrangThaiCongBo <> 'DaCongBo'
                      OR xn.MaXacNhan IS NULL
                  )
            ");
            $stmt->execute(['school' => $schoolId]);
            if ((int)$stmt->fetchColumn() > 0) {
                throw new RuntimeException('Danh sách xét tuyển bổ sung trước đó vẫn đang chờ công bố hoặc thí sinh xác nhận nhập học.');
            }

            $stmt = $con->prepare("
                SELECT COUNT(DISTINCT kq.MaThiSinh)
                FROM KetQuaXetTuyen kq
                JOIN XacNhanNhapHoc xn ON xn.MaKetQuaXetTuyen = kq.MaKetQuaXetTuyen
                WHERE kq.MaTruong = :school
                  AND kq.KetQua LIKE 'TrungTuyen%'
                  AND xn.TrangThaiXacNhan = 'DaNhapHoc'
            ");
            $stmt->execute(['school' => $schoolId]);
            $confirmed = (int)$stmt->fetchColumn();
            $vacancies = max(0, $quota - $confirmed);
            if ($vacancies <= 0) throw new RuntimeException('Trường đã đủ chỉ tiêu, không còn chỉ tiêu xét tuyển bổ sung.');

            $overview = $this->getSupplementaryOverview($schoolId);
            $candidates = $overview['candidates'];
            if (!$candidates) throw new RuntimeException('Không có thí sinh đủ điều kiện và có nguyện vọng hợp lệ vào trường này.');

            $selected = 0;
            foreach ($candidates as $candidate) {
                if ($selected >= $vacancies) break;

                // Khóa từng thí sinh để tránh được xét đồng thời vào hai trường.
                $stmt = $con->prepare("SELECT MaThiSinh FROM ThiSinh WHERE MaThiSinh = :id FOR UPDATE");
                $stmt->execute(['id' => $candidate['MaThiSinh']]);
                if (!$stmt->fetch()) continue;

                $stmt = $con->prepare("SELECT TrangThaiXacNhan FROM XacNhanNhapHoc WHERE MaThiSinh = :id FOR UPDATE");
                $stmt->execute(['id' => $candidate['MaThiSinh']]);
                $confirmationStatus = $stmt->fetchColumn();
                if ($confirmationStatus === 'DaNhapHoc') continue;
                if ($confirmationStatus !== false && $confirmationStatus !== 'KhongNhapHoc') continue;

                $stmt = $con->prepare("
                    UPDATE KetQuaXetTuyen
                    SET MaTruong = :school,
                        MaNguyenVong = :wish,
                        KetQua = 'TrungTuyenBoSung',
                        TrangThaiDuyet = 'ChoDuyet',
                        TrangThaiCongBo = 'ChuaCongBo',
                        NgayCongBo = NULL,
                        DotXetTuyen = 'BoSung'
                    WHERE MaKetQuaXetTuyen = :result
                      AND MaThiSinh = :candidate
                      AND DotXetTuyen = 'ChinhThuc'
                      AND TrangThaiCongBo = 'DaCongBo'
                ");
                $stmt->execute([
                    'school' => $schoolId,
                    'wish' => $candidate['MaNguyenVongPhuHop'],
                    'result' => $candidate['MaKetQuaXetTuyen'],
                    'candidate' => $candidate['MaThiSinh']
                ]);
                if ($stmt->rowCount() !== 1) continue;

                // Lựa chọn không nhập học ở đợt chính thức được thay bằng kết quả bổ sung mới.
                if ($confirmationStatus === 'KhongNhapHoc') {
                    $stmt = $con->prepare("DELETE FROM XacNhanNhapHoc WHERE MaThiSinh = :id AND TrangThaiXacNhan = 'KhongNhapHoc'");
                    $stmt->execute(['id' => $candidate['MaThiSinh']]);
                }

                $log = new MNhatKy();
                $log->log(
                    'XetTuyenBoSung',
                    $actor,
                    'KetQuaXetTuyen',
                    $candidate['MaKetQuaXetTuyen'],
                    ['MaTruongCu' => $candidate['MaTruongCu'], 'KetQuaCu' => 'KetQuaChinhThuc'],
                    [
                        'MaTruong' => $schoolId,
                        'KetQua' => 'TrungTuyenBoSung',
                        'DiemXetTuyen' => $candidate['DiemXetTuyen'],
                        'ThuTuNguyenVong' => $candidate['ThuTuNguyenVongPhuHop']
                    ],
                    'Xét tuyển bổ sung theo chỉ tiêu còn thiếu và điểm xét tuyển'
                );
                $selected++;
            }

            if ($selected === 0) throw new RuntimeException('Không có thí sinh nào được ghi nhận trong lần xét tuyển này.');

            $con->commit();
            return [
                'success' => true,
                'selectedCount' => $selected,
                'vacanciesBefore' => $vacancies,
                'message' => 'Đã xác định ' . $selected . ' thí sinh trúng tuyển bổ sung. Kết quả đang chờ Sở GD&ĐT duyệt và công bố.'
            ];
        } catch (Exception $e) {
            if ($con->inTransaction()) $con->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

}
