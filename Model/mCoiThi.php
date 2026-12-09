<?php
require_once("Model/connect.php");
require_once("Model/mNhatKy.php");

class MCoiThi {
    public function getAllSites() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $dl = $con->query("SELECT d.*, (SELECT COUNT(*) FROM PhongThi p WHERE p.MaDiemThi = d.MaDiemThi) AS SoPhongThucTe FROM DiemThi d ORDER BY d.TenDiemThi");
        return $dl->fetchAll();
    }

    // UC20: dùng danh sách trường và hồ sơ hiện có, không đổi cấu trúc CSDL.
    public function getSchoolsForSite() {
        $con = (new Connect())->connect();
        if (!$con) return [];
        return $con->query("SELECT d.MaDonVi, d.TenDonVi, d.LoaiDonVi, d.DiaChi,
            (SELECT COUNT(*) FROM HoSoThiSinh hs WHERE hs.MaTruongTHCS = d.MaDonVi
                AND hs.DangKyDuThi = 1 AND hs.HinhThucDangKy = 'DuThi'
                AND hs.TrangThaiHoSo = 'DaDuyet' AND hs.MaPhongThi IS NULL) AS SoThiSinh
            FROM DonVi d WHERE d.LoaiDonVi IN ('THCS','THPT') AND d.TrangThai = 'HoatDong'
            ORDER BY d.TenDonVi")->fetchAll();
    }

    public function createSiteFromSchools($siteId, $hostId, $schoolIds, $roomCount, $capacity, $actor) {
        if (!preg_match('/^[A-Za-z0-9_-]{1,50}$/D', $siteId)) {
            throw new RuntimeException('Mã điểm thi chỉ gồm chữ, số, dấu gạch ngang hoặc gạch dưới, tối đa 50 ký tự.');
        }
        $roomCount = filter_var($roomCount, FILTER_VALIDATE_INT);
        $capacity = filter_var($capacity, FILTER_VALIDATE_INT);
        if ($roomCount === false || $roomCount < 1 || $roomCount > 1000 ||
            $capacity === false || $capacity < 1 || $capacity > 1000) {
            throw new RuntimeException('Số phòng và sức chứa phải là số nguyên từ 1 đến 1000.');
        }
        if (!is_array($schoolIds) || !$schoolIds) throw new RuntimeException('Vui lòng chọn trường THCS cần phân bổ.');
        foreach ($schoolIds as $id) {
            if (!is_string($id) || $id === '' || strlen($id) > 50) throw new RuntimeException('Mã trường không hợp lệ.');
        }
        $schoolIds = array_values(array_unique($schoolIds));
        sort($schoolIds);
        $con = (new Connect())->connect();
        if (!$con) throw new RuntimeException('Không kết nối được CSDL.');
        $con->beginTransaction();
        try {
            $stmt = $con->prepare("SELECT MaDonVi, TenDonVi, DiaChi FROM DonVi WHERE MaDonVi = ? AND LoaiDonVi IN ('THCS','THPT') AND TrangThai = 'HoatDong' FOR UPDATE");
            $stmt->execute([$hostId]);
            $host = $stmt->fetch();
            if (!$host || trim((string)$host['DiaChi']) === '') throw new RuntimeException('Trường làm điểm thi không hợp lệ hoặc chưa có địa chỉ.');
            $siteName = 'Điểm thi '.$host['TenDonVi'];
            if (mb_strlen($siteName) > 255) throw new RuntimeException('Tên điểm thi quá dài.');
            $stmt = $con->prepare('SELECT MaDiemThi FROM DiemThi WHERE TenDiemThi = ? AND DiaDiem = ? FOR UPDATE');
            $stmt->execute([$siteName, $host['DiaChi']]);
            if ($stmt->fetch()) throw new RuntimeException('Trường này đã được tạo làm điểm thi với cùng tên và địa chỉ.');
            $school = $con->prepare("SELECT MaDonVi FROM DonVi WHERE MaDonVi = ? AND LoaiDonVi = 'THCS' AND TrangThai = 'HoatDong' FOR UPDATE");
            $candidate = $con->prepare("SELECT MaHoSo FROM HoSoThiSinh WHERE MaTruongTHCS = ? AND DangKyDuThi = 1
                AND HinhThucDangKy = 'DuThi' AND TrangThaiHoSo = 'DaDuyet' AND MaPhongThi IS NULL
                ORDER BY SoBaoDanh, MaHoSo FOR UPDATE");
            $profiles = [];
            foreach ($schoolIds as $id) {
                $school->execute([$id]);
                if (!$school->fetch()) throw new RuntimeException('Trường THCS được chọn không hợp lệ.');
                $candidate->execute([$id]);
                $rows = $candidate->fetchAll();
                if (!$rows) throw new RuntimeException('Trường '.$id.' không còn thí sinh đủ điều kiện chưa xếp phòng. Vui lòng tải lại danh sách.');
                foreach ($rows as $row) $profiles[] = $row['MaHoSo'];
            }
            if (count($profiles) > $roomCount * $capacity) throw new RuntimeException('Sức chứa không đủ cho số thí sinh đã chọn.');
            $stmt = $con->prepare("INSERT INTO DiemThi (MaDiemThi, TenDiemThi, DiaDiem, SoPhongThi, TrangThai) VALUES (?, ?, ?, ?, 'HoatDong')");
            $stmt->execute([$siteId, $siteName, $host['DiaChi'], $roomCount]);
            $room = $con->prepare("INSERT INTO PhongThi (MaPhongThi, TenPhong, MaDiemThi, SucChua, TrangThai) VALUES (?, ?, ?, ?, 'KhaDung')");
            $assign = $con->prepare('UPDATE HoSoThiSinh SET MaPhongThi = ? WHERE MaHoSo = ? AND MaPhongThi IS NULL');
            for ($i = 0; $i < $roomCount; $i++) {
                $roomId = 'PT-'.substr(hash('sha256', $siteId), 0, 20).'-'.($i + 1);
                $room->execute([$roomId, 'Phòng thi '.str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT), $siteId, $capacity]);
                foreach (array_slice($profiles, $i * $capacity, $capacity) as $profile) {
                    $assign->execute([$roomId, $profile]);
                    if ($assign->rowCount() !== 1) throw new RuntimeException('Hồ sơ đã thay đổi. Vui lòng thử lại.');
                }
            }
            if (!(new MNhatKy())->log('TaoDiemThi', $actor, 'DiemThi', $siteId, null,
                ['TruongToChuc'=>$hostId, 'TruongPhanBo'=>$schoolIds, 'SoThiSinh'=>count($profiles), 'SoPhongThi'=>$roomCount, 'SucChua'=>$capacity], 'Tạo điểm thi và xếp phòng')) {
                throw new RuntimeException('Không ghi được nhật ký.');
            }
            $con->commit();
            return count($profiles);
        } catch (Throwable $e) {
            if ($con->inTransaction()) $con->rollBack();
            throw $e;
        }
    }

    public function getAllCouncils() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT h.*, d.TenDiemThi 
                FROM HoiDongThi h
                LEFT JOIN DiemThi d ON h.MaDiemThi = d.MaDiemThi
                ORDER BY h.ThoiGianBatDau DESC";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function getAllRooms() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT p.*, d.TenDiemThi 
                FROM PhongThi p
                JOIN DiemThi d ON p.MaDiemThi = d.MaDiemThi
                ORDER BY d.TenDiemThi, p.TenPhong";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    // Chi tiết chỉ đọc: danh sách thí sinh đã được xếp phòng tại điểm thi.
    public function getSiteCandidates($siteId) {
        $con = (new Connect())->connect();
        if (!$con) return [];
        $stmt = $con->prepare("SELECT hs.MaPhongThi, hs.SoBaoDanh, ts.HoTen, d.TenDonVi
            FROM HoSoThiSinh hs JOIN ThiSinh ts ON ts.MaThiSinh = hs.MaThiSinh
            JOIN PhongThi p ON p.MaPhongThi = hs.MaPhongThi
            JOIN DonVi d ON d.MaDonVi = hs.MaTruongTHCS
            WHERE p.MaDiemThi = ? ORDER BY hs.SoBaoDanh, hs.MaHoSo");
        $stmt->execute([$siteId]);
        return $stmt->fetchAll();
    }

    public function getAllSchedules() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT l.*, m.TenMonThi 
                FROM LichThi l
                JOIN MonThi m ON l.MaMonThi = m.MaMonThi
                ORDER BY l.NgayThi, l.ThoiGianBatDau";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function getAllAssignments() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT pc.*, p.MaDiemThi, cb.HoTen AS TenCanBo, cb.MonGiangDay, p.TenPhong, dt.TenDiemThi, m.TenMonThi, lt.NgayThi, lt.BuoiThi, lt.ThoiGianBatDau
                FROM PhanCongCoiThi pc
                JOIN CanBo cb ON pc.MaCanBo = cb.MaCanBo
                JOIN PhongThi p ON pc.MaPhongThi = p.MaPhongThi
                JOIN DiemThi dt ON p.MaDiemThi = dt.MaDiemThi
                JOIN LichThi lt ON pc.MaLichThi = lt.MaLichThi
                JOIN MonThi m ON lt.MaMonThi = m.MaMonThi
                ORDER BY lt.NgayThi, lt.ThoiGianBatDau, p.TenPhong";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    // Thống kê theo từng lịch thi, không tính phân công đã hủy hoặc giám sát hành lang.
    public function roomProgress($rooms, $schedules, $assignments, $council) {
        $assignedRoles = [];
        foreach ($assignments as $assignment) {
            if ($assignment['TrangThai'] !== 'DaPhanCong') {
                continue;
            }
            $role = $assignment['VaiTroCoiThi'];
            if ($role !== 'GiamThi_1' && $role !== 'GiamThi_2') {
                continue;
            }
            $assignedRoles[$assignment['MaLichThi']][$assignment['MaPhongThi']][$role] = true;
        }
        $progress = [];
        foreach ($schedules as $schedule) {
            $start = $schedule['NgayThi'].' '.$schedule['ThoiGianBatDau'];
            $end = (new DateTimeImmutable($start))->modify('+'.(int)$schedule['ThoiLuongPhut'].' minutes')->format('Y-m-d H:i:s');
            if ($start < $council['ThoiGianBatDau'] || $end > $council['ThoiGianKetThuc']) {
                continue;
            }
            $scheduleId = $schedule['MaLichThi'];
            $complete = 0;
            foreach ($rooms as $room) {
                $roles = $assignedRoles[$scheduleId][$room['MaPhongThi']] ?? [];
                if (isset($roles['GiamThi_1']) && isset($roles['GiamThi_2'])) {
                    $complete++;
                }
            }
            $progress[] = [
                'schedule' => $schedule,
                'total' => count($rooms),
                'complete' => $complete,
                'missing' => count($rooms) - $complete
            ];
        }
        return $progress;
    }

    public function councilMembers() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        return $con->query("SELECT tv.*,hd.TenHoiDong,hd.TrangThai AS TrangThaiHoiDong,cb.HoTen FROM ThanhVienHoiDong tv
            JOIN HoiDongThi hd ON tv.MaHoiDong=hd.MaHoiDong JOIN CanBo cb ON tv.MaCanBo=cb.MaCanBo ORDER BY hd.TenHoiDong,cb.HoTen")->fetchAll();
    }
    public function addCouncilMember($council, $officer, $role, $actor) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con || !in_array($role,['ChuTich','PhoChuTich','ThuKy','UyVien'],true)) {
            return false;
        }
        try {
            $con->beginTransaction();
            $stmt=$con->prepare("SELECT MaHoiDong,TrangThai,LoaiHoiDong FROM HoiDongThi WHERE MaHoiDong=:id FOR UPDATE");
            $stmt->execute(['id'=>$council]);
            $targetCouncil = $stmt->fetch();
            if (!$targetCouncil) {
                throw new RuntimeException('Không có hội đồng.');
            }
            $stmt = $con->prepare("SELECT MaCanBo FROM CanBo WHERE MaCanBo=? AND TrangThai<>'KhongHoatDong' FOR UPDATE");
            $stmt->execute([$officer]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('Cán bộ không hoạt động hoặc không tồn tại.');
            }
            // Thư ký phải có tài khoản hoạt động đúng loại hội đồng.
            if ($role === 'ThuKy') {
                $secretaryRoles = ['CoiThi'=>'ThuKyCoiThi', 'ChamThi'=>'ThuKyChamThi', 'PhucKhao'=>'ThuKyPhucKhao'];
                $requiredRole = $secretaryRoles[$targetCouncil['LoaiHoiDong']] ?? null;
                $stmt = $con->prepare("SELECT tk.VaiTro, tk.TrangThai FROM CanBo cb JOIN TaiKhoan tk ON cb.MaTaiKhoan=tk.MaTaiKhoan WHERE cb.MaCanBo=? FOR UPDATE");
                $stmt->execute([$officer]);
                $account = $stmt->fetch();
                if (!$requiredRole || !$account || $account['VaiTro'] !== $requiredRole || $account['TrangThai'] !== 'KichHoat') {
                    throw new RuntimeException('Thư ký phải có tài khoản hoạt động đúng loại hội đồng.');
                }
            }
            $stmt=$con->prepare("SELECT COUNT(*) FROM ThanhVienHoiDong WHERE MaHoiDong=:council AND MaCanBo=:officer");
            $stmt->execute(['council'=>$council,'officer'=>$officer]);
            if ($stmt->fetchColumn()>0) {
                throw new RuntimeException('Thành viên trùng.');
            }
            $stmt=$con->prepare("SELECT COUNT(*) FROM ThanhVienHoiDong tv JOIN HoiDongThi old ON tv.MaHoiDong=old.MaHoiDong
                JOIN HoiDongThi target ON target.MaHoiDong=:council
                WHERE tv.MaCanBo=:officer AND old.MaHoiDong!=target.MaHoiDong
                AND old.ThoiGianBatDau<target.ThoiGianKetThuc AND target.ThoiGianBatDau<old.ThoiGianKetThuc");
            $stmt->execute(['council'=>$council,'officer'=>$officer]);if ($stmt->fetchColumn()>0) throw new RuntimeException('Cán bộ có lịch hội đồng trùng.');
            $data=['id'=>'TV-'.bin2hex(random_bytes(6)),'council'=>$council,'officer'=>$officer,'role'=>$role];
            $stmt=$con->prepare("INSERT INTO ThanhVienHoiDong (MaThanhVien,MaHoiDong,MaCanBo,VaiTroTrongHoiDong) VALUES (:id,:council,:officer,:role)");
            $stmt->execute($data);
            $log=new MNhatKy(); $log->log('ThemThanhVienHoiDong',$actor,'ThanhVienHoiDong',$data['id'],null,$data,'Cấp phạm vi theo hội đồng');
            $con->commit();
            return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return false;
        }
    }
    public function removeCouncilMember($id, $actor) {
        $p = new Connect();
        $con = $p->connect(); if (!$con) return false;
        try {
            $con->beginTransaction();
            $stmt=$con->prepare("SELECT * FROM ThanhVienHoiDong WHERE MaThanhVien=:id FOR UPDATE");
            $stmt->execute(['id'=>$id]); $old=$stmt->fetch(); if (!$old) throw new RuntimeException('Không có thành viên.');
            $stmt = $con->prepare('SELECT * FROM HoiDongThi WHERE MaHoiDong=? FOR UPDATE');
            $stmt->execute([$old['MaHoiDong']]);
            $council = $stmt->fetch();
            if (!$council) {
                throw new RuntimeException('Không có hội đồng.');
            }
            if ($council['TrangThai'] === 'HoatDong') {
                throw new RuntimeException('Không thu hồi thành viên của hội đồng đã xác nhận.');
            }
            $stmt = $con->prepare('DELETE FROM ThanhVienHoiDong WHERE MaThanhVien=:id');
            $stmt->execute(['id'=>$id]);
            $log=new MNhatKy(); $log->log('XoaThanhVienHoiDong',$actor,'ThanhVienHoiDong',$id,$old,null,'Thu hồi phạm vi hội đồng');
            $con->commit();
            return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return false;
        }
    }

    public function finalizeCouncil($id, $actor) {
        $con = (new Connect())->connect();
        if (!$con) {
            return false;
        }
        try {
            $con->beginTransaction();
            $stmt = $con->prepare('SELECT * FROM HoiDongThi WHERE MaHoiDong=? FOR UPDATE');
            $stmt->execute([$id]);
            $council = $stmt->fetch();
            if (!$council || $council['TrangThai'] !== 'ThanhLap') {
                throw new RuntimeException('Hội đồng không ở trạng thái chờ xác nhận.');
            }
            if (trim($council['TenHoiDong']) === '' || trim($council['SoQuyetDinh'] ?? '') === '' ||
                !$council['ThoiGianBatDau'] || !$council['ThoiGianKetThuc'] ||
                $council['ThoiGianBatDau'] >= $council['ThoiGianKetThuc']) {
                throw new RuntimeException('Thông tin hội đồng hoặc thời gian không hợp lệ.');
            }
            $stmt = $con->prepare('SELECT MaDiemThi FROM DiemThi WHERE MaDiemThi=?');
            $stmt->execute([$council['MaDiemThi']]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('Điểm thi không tồn tại.');
            }
            $stmt = $con->prepare("SELECT COUNT(DISTINCT tv.VaiTroTrongHoiDong) FROM ThanhVienHoiDong tv JOIN CanBo cb ON tv.MaCanBo=cb.MaCanBo WHERE tv.MaHoiDong=? AND tv.VaiTroTrongHoiDong IN ('ChuTich','PhoChuTich','ThuKy') AND cb.TrangThai<>'KhongHoatDong'");
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() !== 3) {
                throw new RuntimeException('Thiếu Chủ tịch, Phó chủ tịch hoặc Thư ký đang hoạt động.');
            }
            $stmt = $con->prepare("UPDATE HoiDongThi SET TrangThai='HoatDong' WHERE MaHoiDong=?");
            $stmt->execute([$id]);
            $log = new MNhatKy();
            $log->log('ThanhLapHoiDong', $actor, 'HoiDongThi', $id, $council, 'HoatDong', 'Xác nhận đủ thành phần hội đồng');
            $con->commit();
            return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return false;
        }
    }

    public function cancelDraftCouncil($id, $actor) {
        $con = (new Connect())->connect();
        if (!$con) {
            return false;
        }
        try {
            $con->beginTransaction();
            $stmt = $con->prepare('SELECT * FROM HoiDongThi WHERE MaHoiDong=? FOR UPDATE');
            $stmt->execute([$id]);
            $council = $stmt->fetch();
            if (!$council || $council['TrangThai'] !== 'ThanhLap') {
                throw new RuntimeException('Chỉ hủy hội đồng chưa xác nhận.');
            }
            // Không hủy hội đồng mẫu hoặc hội đồng đã có thành viên, tránh làm mất phạm vi truy cập.
            $stmt = $con->prepare('SELECT COUNT(*) FROM ThanhVienHoiDong WHERE MaHoiDong=?');
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                throw new RuntimeException('Cần thu hồi thành viên trước khi hủy hội đồng.');
            }
            if ($council['LoaiHoiDong'] === 'CoiThi') {
                $stmt = $con->prepare("SELECT COUNT(*) FROM PhanCongCoiThi pc JOIN PhongThi p ON pc.MaPhongThi=p.MaPhongThi WHERE p.MaDiemThi=? AND pc.TrangThai='DaPhanCong'");
                $stmt->execute([$council['MaDiemThi']]);
                if ($stmt->fetchColumn() > 0) {
                    throw new RuntimeException('Điểm thi đã có phân công coi thi.');
                }
            }
            $stmt = $con->prepare('DELETE FROM HoiDongThi WHERE MaHoiDong=?');
            $stmt->execute([$id]);
            $log = new MNhatKy();
            $log->log('HuyThanhLapHoiDong', $actor, 'HoiDongThi', $id, $council, null, 'Hủy hội đồng đang chuẩn bị');
            $con->commit();
            return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return false;
        }
    }

    public function checkConflict($maCanBo, $maLichThi, $exclude = '') {
        $p = new Connect(); $con = $p->connect();
        if (!$con) {
            return true;
        }
        $stmt = $con->prepare("SELECT COUNT(*) FROM PhanCongCoiThi pc
            JOIN LichThi old ON pc.MaLichThi=old.MaLichThi
            JOIN LichThi target ON target.MaLichThi=:schedule
            WHERE pc.MaCanBo=:officer AND pc.TrangThai='DaPhanCong' AND pc.MaPhanCong<>:exclude
                AND old.NgayThi=target.NgayThi
                AND (old.BuoiThi=target.BuoiThi OR (
                    old.ThoiGianBatDau < ADDTIME(target.ThoiGianBatDau, SEC_TO_TIME(target.ThoiLuongPhut*60))
                    AND target.ThoiGianBatDau < ADDTIME(old.ThoiGianBatDau, SEC_TO_TIME(old.ThoiLuongPhut*60))))");
        $stmt->execute(['schedule'=>$maLichThi,'officer'=>$maCanBo,'exclude'=>$exclude]);
        return (int)$stmt->fetchColumn() > 0;
    }

    // Danh sách cán bộ bận theo từng lịch, dùng để lọc trong biểu mẫu.
    public function busyBySchedule() {
        $con = (new Connect())->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT DISTINCT target.MaLichThi, pc.MaCanBo
                FROM PhanCongCoiThi pc
                JOIN LichThi old ON pc.MaLichThi=old.MaLichThi
                JOIN LichThi target ON old.NgayThi=target.NgayThi
                WHERE pc.TrangThai='DaPhanCong'
                AND (old.BuoiThi=target.BuoiThi OR (
                    old.ThoiGianBatDau < ADDTIME(target.ThoiGianBatDau, SEC_TO_TIME(target.ThoiLuongPhut*60))
                    AND target.ThoiGianBatDau < ADDTIME(old.ThoiGianBatDau, SEC_TO_TIME(old.ThoiLuongPhut*60))))";
        return $con->query($sql)->fetchAll();
    }

    public function assignProctor($data, $actor = null, $editId = null) {
        $p = new Connect(); $con = $p->connect();
        if (!$con) {
            return ['success'=>false,'message'=>'Lỗi kết nối CSDL'];
        }
        try {
            $ownTransaction = !$con->inTransaction();
            if ($ownTransaction) {
                $con->beginTransaction();
            }
            $old = null;
            if ($editId !== null) {
                $stmt = $con->prepare("SELECT * FROM PhanCongCoiThi WHERE MaPhanCong=:id FOR UPDATE");
                $stmt->execute(['id'=>$editId]); $old=$stmt->fetch();
                if (!$old || $old['TrangThai'] !== 'DaPhanCong' || $old['MaCanBo'] !== $data['MaCanBo']) {
                    throw new RuntimeException('Phân công không còn hiệu lực hoặc cán bộ không hợp lệ.');
                }
            }
            $stmt = $con->prepare("SELECT MaCanBo FROM CanBo WHERE MaCanBo=:id AND TrangThai != 'KhongHoatDong' FOR UPDATE");
            $stmt->execute(['id'=>$data['MaCanBo']]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('Cán bộ không hợp lệ.');
            }
            if (!in_array($data['VaiTroCoiThi'], ['GiamThi_1','GiamThi_2','GiamSat'], true)) {
                throw new RuntimeException('Vai trò coi thi không hợp lệ.');
            }
            $stmt = $con->prepare('SELECT MaPhongThi,MaDiemThi FROM PhongThi WHERE MaPhongThi=:id FOR UPDATE');
            $stmt->execute(['id'=>$data['MaPhongThi']]);
            $room = $stmt->fetch();
            if (!$room) {
                throw new RuntimeException('Phòng thi không tồn tại.');
            }
            // Cán bộ phải thuộc hội đồng coi thi đã xác nhận tại đúng điểm thi.
            $stmt = $con->prepare("SELECT hd.MaHoiDong FROM HoiDongThi hd JOIN ThanhVienHoiDong tv ON hd.MaHoiDong=tv.MaHoiDong WHERE hd.MaDiemThi=? AND hd.LoaiHoiDong='CoiThi' AND hd.TrangThai='HoatDong' AND tv.MaCanBo=? FOR UPDATE");
            $stmt->execute([$room['MaDiemThi'], $data['MaCanBo']]);
            $council = $stmt->fetch();
            if (!$council) {
                throw new RuntimeException('Cán bộ không thuộc hội đồng coi thi đã xác nhận tại điểm thi này.');
            }
            if (!empty($data['MaHoiDong']) && $council['MaHoiDong'] !== $data['MaHoiDong']) {
                throw new RuntimeException('Cán bộ không thuộc hội đồng đang chọn.');
            }
            if ($actor !== null) {
                $stmt = $con->prepare("SELECT VaiTro FROM TaiKhoan WHERE MaTaiKhoan=? AND TrangThai='KichHoat'");
                $stmt->execute([$actor]);
                $actorRole = $stmt->fetchColumn();
                if ($actorRole !== 'Admin') {
                    $stmt = $con->prepare("SELECT COUNT(*) FROM ThanhVienHoiDong tv JOIN CanBo cb ON cb.MaCanBo=tv.MaCanBo WHERE tv.MaHoiDong=? AND cb.MaTaiKhoan=? AND cb.TrangThai<>'KhongHoatDong'");
                    $stmt->execute([$council['MaHoiDong'], $actor]);
                    if (!$stmt->fetchColumn() || !in_array($actorRole, ['ThuKyCoiThi','HoiDongThi'], true)) {
                        throw new RuntimeException('Hội đồng ngoài phạm vi quản lý.');
                    }
                }
            }
            $stmt = $con->prepare('SELECT MaLichThi FROM LichThi WHERE MaLichThi=?');
            $stmt->execute([$data['MaLichThi']]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('Lịch thi không tồn tại.');
            }
            if ($this->checkConflict($data['MaCanBo'], $data['MaLichThi'], $editId ?? '')) {
                throw new RuntimeException('Cán bộ đã có lịch coi thi trùng giờ.');
            }
            $stmt = $con->prepare("SELECT COUNT(*) FROM PhanCongCoiThi pc JOIN LichThi old ON pc.MaLichThi=old.MaLichThi JOIN LichThi target ON target.MaLichThi=:schedule WHERE pc.MaPhongThi=:room AND pc.VaiTroCoiThi=:role AND pc.TrangThai='DaPhanCong' AND pc.MaPhanCong<>:exclude AND old.NgayThi=target.NgayThi AND old.BuoiThi=target.BuoiThi");
            $stmt->execute(['room'=>$data['MaPhongThi'],'schedule'=>$data['MaLichThi'],'role'=>$data['VaiTroCoiThi'],'exclude'=>$editId ?? '']);
            if ($stmt->fetchColumn() > 0) {
                throw new RuntimeException('Phòng thi đã có người đảm nhiệm vai trò này.');
            }
            if ($data['VaiTroCoiThi']!=='GiamSat') {
                $stmt=$con->prepare("SELECT COUNT(*) FROM PhanCongCoiThi pc JOIN LichThi current ON pc.MaLichThi=current.MaLichThi
                    JOIN LichThi target ON target.MaLichThi=:schedule WHERE pc.MaPhongThi=:room AND pc.TrangThai='DaPhanCong'
                    AND pc.MaPhanCong<>:exclude AND pc.VaiTroCoiThi IN ('GiamThi_1','GiamThi_2') AND current.NgayThi=target.NgayThi AND current.BuoiThi=target.BuoiThi");
                $stmt->execute(['schedule'=>$data['MaLichThi'],'room'=>$data['MaPhongThi'],'exclude'=>$editId ?? '']);if ($stmt->fetchColumn()>=2) throw new RuntimeException('Phòng đã đủ hai giám thị trong buổi thi.');
            }
            $params=['id'=>$editId ?? $data['MaPhanCong'],'officer'=>$data['MaCanBo'],'room'=>$data['MaPhongThi'],'schedule'=>$data['MaLichThi'],'role'=>$data['VaiTroCoiThi']];
            if ($editId !== null) {
                $stmt=$con->prepare("UPDATE PhanCongCoiThi SET MaCanBo=:officer,MaPhongThi=:room,MaLichThi=:schedule,VaiTroCoiThi=:role WHERE MaPhanCong=:id");
            } else {
                $stmt=$con->prepare("INSERT INTO PhanCongCoiThi (MaPhanCong,MaCanBo,MaPhongThi,MaLichThi,VaiTroCoiThi,TrangThai) VALUES (:id,:officer,:room,:schedule,:role,'DaPhanCong')");
            }
            $stmt->execute($params);
            $log = new MNhatKy();
            $log->log($editId !== null?'CapNhatPhanCongCoiThi':'PhanCongCoiThi',$actor,'PhanCongCoiThi',$params['id'],$old,$data,$editId !== null?'Cập nhật phân công':'Phân công cán bộ coi thi');
            if ($ownTransaction) {
                $con->commit();
            }
            return ['success'=>true,'message'=>$editId !== null?'Cập nhật phân công coi thi thành công.':'Phân công cán bộ coi thi thành công.'];
        } catch (Exception $e) {
            if (!empty($ownTransaction) && $con->inTransaction()) {
                $con->rollBack();
            }
            return ['success'=>false,'message'=>$e instanceof RuntimeException ? $e->getMessage() : 'Không lưu được phân công.'];
        }
    }

    public function deleteAssignment($id, $actor = null, $reason = 'Hủy bởi người quản lý') {
        $p = new Connect(); $con = $p->connect();
        if (!$con) {
            return false;
        }
        try {
            $ownTransaction = !$con->inTransaction();
            if ($ownTransaction) {
                $con->beginTransaction();
            }
            $stmt = $con->prepare("SELECT * FROM PhanCongCoiThi WHERE MaPhanCong=:id FOR UPDATE");
            $stmt->execute(['id'=>$id]); $old=$stmt->fetch();
            if (!$old || $old['TrangThai'] !== 'DaPhanCong' || trim($reason)==='' || strlen($reason)>2000) {
                throw new RuntimeException('Phân công hoặc lý do hủy không hợp lệ.');
            }
            $stmt = $con->prepare("UPDATE PhanCongCoiThi SET TrangThai='DaHuy',LyDoHuy=:reason WHERE MaPhanCong=:id");
            $stmt->execute(['id'=>$id,'reason'=>trim($reason)]);
            $log = new MNhatKy();
            $log->log('HuyPhanCongCoiThi',$actor,'PhanCongCoiThi',$id,$old,'DaHuy',trim($reason));
            if ($ownTransaction) {
                $con->commit(); return true;
            }
        } catch (Exception $e) {
            if (!empty($ownTransaction) && $con->inTransaction()) {
                $con->rollBack();
            }
            return false;
        }
    }
}
