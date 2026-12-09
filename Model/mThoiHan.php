<?php
require_once('Model/connect.php');
require_once('Model/mNhatKy.php');
require_once('Model/mNhapExcel.php');

class MThoiHan {
    public function getCycles() {
        $con = (new Connect())->connect();
        if (!$con) {
            return [];
        }
        return $con->query('SELECT * FROM KyTuyenSinh ORDER BY NamTuyenSinh DESC, MaKy')->fetchAll();
    }

    public function all() {
        $con = (new Connect())->connect();
        if (!$con) {
            return [];
        }
        return $con->query('SELECT * FROM DotTuyenSinh ORDER BY MaKy,MaDot')->fetchAll();
    }

    public function find($id) {
        $con = (new Connect())->connect();
        if (!$con) {
            return null;
        }
        $stmt = $con->prepare('SELECT * FROM DotTuyenSinh WHERE MaDot=:id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return $row;
    }

    public function isOpen($id) {
        $row = $this->find($id);
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
        if (!$row || $row['TrangThai'] !== 'DangMo') {
            return false;
        }
        return $row['NgayBatDau'] <= $today && $today <= $row['NgayKetThuc'];
    }

    public function supplementaryOpen() {
        $period = $this->find('HAN-NHAPHOC');
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
        if (!$this->isOpen('DOT-02') || !$period) {
            return false;
        }
        return $period['TrangThai'] === 'DaDong' || $period['NgayKetThuc'] < $today;
    }

    public function update($id, $start, $end, $status, $actor) {
        foreach ([$start, $end] as $value) {
            $date = DateTime::createFromFormat('!Y-m-d', $value);
            if (!$date || $date->format('Y-m-d') !== $value) {
                return false;
            }
        }
        if ($start > $end || !in_array($status, ['ChuaMo', 'DangMo', 'DaDong'], true)) {
            return false;
        }
        $con = (new Connect())->connect();
        if (!$con) {
            return false;
        }
        try {
            $con->beginTransaction();
            $old = $this->find($id);
            if (!$old) {
                throw new RuntimeException('Không có đợt.');
            }
            $stmt = $con->prepare('UPDATE DotTuyenSinh SET NgayBatDau=:start,NgayKetThuc=:end,TrangThai=:status WHERE MaDot=:id');
            $data = ['start'=>$start, 'end'=>$end, 'status'=>$status, 'id'=>$id];
            $stmt->execute($data);
            $log = new MNhatKy();
            $log->log('CapNhatThoiHan', $actor, 'DotTuyenSinh', $id, $old, $data, 'Điều chỉnh thời hạn nghiệp vụ');
            $con->commit();
            return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return false;
        }
    }

    public function usedSchedules() {
        $con = (new Connect())->connect();
        if (!$con) {
            return [];
        }
        return $con->query('SELECT DISTINCT MaLichThi FROM PhanCongCoiThi')->fetchAll(PDO::FETCH_COLUMN);
    }

    // Giữ lịch sử phân công; chỉ điều chỉnh lịch chưa bắt đầu thi.
    public function changeSchedule($id, $data, $actor, $reason = '') {
        $con = (new Connect())->connect();
        if (!$con) {
            throw new RuntimeException('Không kết nối được CSDL.');
        }
        try {
            $con->beginTransaction();
            $stmt = $con->prepare('SELECT * FROM LichThi WHERE MaLichThi=? FOR UPDATE');
            $stmt->execute([$id]);
            $old = $stmt->fetch();
            if (!$old) {
                throw new RuntimeException('Không tìm thấy lịch thi.');
            }
            $stmt = $con->prepare('SELECT COUNT(*) FROM PhanCongCoiThi WHERE MaLichThi=?');
            $stmt->execute([$id]);
            $used = (int)$stmt->fetchColumn() > 0;
            $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
            if ($old['NgayThi'].' '.$old['ThoiGianBatDau'] <= $now->format('Y-m-d H:i:s')) {
                throw new RuntimeException('Lịch thi đã bắt đầu, không thể sửa hoặc xóa.');
            }
            if ($data === null) {
                if ($used) {
                    throw new RuntimeException('Lịch thi đã có phân công, không thể xóa.');
                }
                $stmt = $con->prepare('DELETE FROM LichThi WHERE MaLichThi=?');
                $stmt->execute([$id]);
                $action = 'XoaLichThi';
            } else {
                $p = new MNhapExcel();
                $data = $p->validateSchedule($con, $data, $id);
                if ($data['MaLichThi'] !== $id) {
                    throw new RuntimeException('Không thể đổi mã lịch thi.');
                }
                if ($data['NgayThi'].' '.$data['ThoiGianBatDau'] <= $now->format('Y-m-d H:i:s')) {
                    throw new RuntimeException('Thời gian mới phải ở sau thời điểm hiện tại.');
                }
                if ($used) {
                    if ($data['MaMonThi'] !== $old['MaMonThi']) {
                        throw new RuntimeException('Không thể đổi môn thi của lịch đã có phân công.');
                    }
                    if (trim($reason) === '') {
                        throw new RuntimeException('Vui lòng nhập lý do điều chỉnh lịch thi.');
                    }
                }
                $this->checkScheduleChange($con, $id, $data);
                $stmt = $con->prepare('UPDATE LichThi SET MaMonThi=:MaMonThi, NgayThi=:NgayThi, BuoiThi=:BuoiThi, ThoiGianBatDau=:ThoiGianBatDau, ThoiLuongPhut=:ThoiLuongPhut WHERE MaLichThi=:MaLichThi');
                $stmt->execute($data);
                $action = 'CapNhatLichThi';
            }
            $log = new MNhatKy();
            if (!$log->log($action, $actor, 'LichThi', $id, $old, $data, trim($reason))) {
                throw new RuntimeException('Không lưu được nhật ký.');
            }
            $con->commit();
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            throw $e;
        }
    }

    // Kiểm tra lịch mới và các phân công đang có hiệu lực trước khi lưu.
    private function checkScheduleChange($con, $id, $data) {
        $start = $data['NgayThi'].' '.$data['ThoiGianBatDau'];
        $end = (new DateTimeImmutable($start))->modify('+'.(int)$data['ThoiLuongPhut'].' minutes')->format('Y-m-d H:i:s');
        if (substr($end, 0, 10) !== $data['NgayThi']) {
            throw new RuntimeException('Lịch thi không được kéo dài sang ngày khác.');
        }
        // Lịch thi chung không được chồng giờ với môn thi khác.
        $stmt = $con->prepare("SELECT MaLichThi FROM LichThi WHERE MaLichThi<>? AND NgayThi=?
            AND ThoiGianBatDau < ? AND ? < ADDTIME(ThoiGianBatDau, SEC_TO_TIME(ThoiLuongPhut*60))");
        $stmt->execute([$id, $data['NgayThi'], substr($end, 11), $data['ThoiGianBatDau']]);
        $otherSchedule = $stmt->fetchColumn();
        if ($otherSchedule) {
            throw new RuntimeException('Thời gian mới trùng giờ với lịch '.$otherSchedule.'.');
        }

        $stmt = $con->prepare("SELECT * FROM PhanCongCoiThi WHERE MaLichThi=? AND TrangThai='DaPhanCong' FOR UPDATE");
        $stmt->execute([$id]);
        $assignments = $stmt->fetchAll();
        foreach ($assignments as $pc) {
            // Cùng buổi hoặc chồng giờ đều bị coi là trùng lịch cán bộ (như UC16).
            $stmt = $con->prepare("SELECT other.MaPhanCong FROM PhanCongCoiThi other
                JOIN LichThi lt ON lt.MaLichThi=other.MaLichThi
                WHERE other.MaCanBo=? AND other.MaPhanCong<>? AND other.TrangThai='DaPhanCong'
                AND (other.MaLichThi=? OR (lt.NgayThi=? AND (lt.BuoiThi=? OR
                (lt.ThoiGianBatDau < ? AND ? < ADDTIME(lt.ThoiGianBatDau, SEC_TO_TIME(lt.ThoiLuongPhut*60))))))");
            $stmt->execute([$pc['MaCanBo'], $pc['MaPhanCong'], $id, $data['NgayThi'], $data['BuoiThi'], substr($end, 11), $data['ThoiGianBatDau']]);
            $conflict = $stmt->fetchColumn();
            if ($conflict) {
                throw new RuntimeException('Cán bộ '.$pc['MaCanBo'].' bị trùng lịch tại phân công '.$conflict.'.');
            }

            // Không để hai cán bộ giữ cùng vị trí trong một phòng và buổi thi.
            $stmt = $con->prepare("SELECT other.MaPhanCong FROM PhanCongCoiThi other
                JOIN LichThi lt ON lt.MaLichThi=other.MaLichThi
                WHERE other.MaPhongThi=? AND other.VaiTroCoiThi=? AND other.MaPhanCong<>?
                AND other.TrangThai='DaPhanCong' AND (other.MaLichThi=? OR (lt.NgayThi=? AND lt.BuoiThi=?))");
            $stmt->execute([$pc['MaPhongThi'], $pc['VaiTroCoiThi'], $pc['MaPhanCong'], $id, $data['NgayThi'], $data['BuoiThi']]);
            $conflict = $stmt->fetchColumn();
            if ($conflict) {
                throw new RuntimeException('Phòng '.$pc['MaPhongThi'].' bị trùng vị trí tại phân công '.$conflict.'.');
            }

            // Kiểm tra thời gian mới nằm trong thời gian hoạt động của hội đồng tương ứng.
            $stmt = $con->prepare("SELECT COUNT(*) FROM HoiDongThi hd
                JOIN PhongThi p ON p.MaDiemThi=hd.MaDiemThi
                JOIN ThanhVienHoiDong tv ON tv.MaHoiDong=hd.MaHoiDong
                WHERE p.MaPhongThi=? AND tv.MaCanBo=? AND hd.LoaiHoiDong='CoiThi'
                AND hd.TrangThai='HoatDong' AND hd.ThoiGianBatDau<=? AND hd.ThoiGianKetThuc>=?");
            $stmt->execute([$pc['MaPhongThi'], $pc['MaCanBo'], $start, $end]);
            if (!$stmt->fetchColumn()) {
                throw new RuntimeException('Lịch mới nằm ngoài thời gian hội đồng hoặc cán bộ không thuộc hội đồng: '.$pc['MaPhanCong'].'.');
            }
        }
    }

}
