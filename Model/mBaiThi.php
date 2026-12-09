<?php
require_once("Model/connect.php");
require_once("Model/mNhatKy.php");

class MBaiThi {
    public function bagStats() {
        $con = (new Connect())->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT MaBi, COUNT(*) total,
                SUM(DiemSo IS NOT NULL AND TrangThaiNhapDiem='KhopDiem') done,
                SUM(CASE WHEN TrangThaiNhapDiem='LechDiem' AND DiemSo IS NULL THEN 1 ELSE 0 END) pendingThird
                FROM BaiThi GROUP BY MaBi";
        $rows = $con->query($sql)->fetchAll();
        $stats = [];
        foreach ($rows as $row) {
            $stats[$row['MaBi']] = $row;
        }
        return $stats;
    }
    public function getAllSubjects() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $dl = $con->query("SELECT * FROM MonThi ORDER BY MaMonThi");
        return $dl->fetchAll();
    }

    public function getAllBags() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT b.*, m.TenMonThi 
                FROM BiBaiThi b
                JOIN MonThi m ON b.MaMonThi = m.MaMonThi
                ORDER BY b.MaMonThi, b.MaBi";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function getExamsByBag($maBi) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT bt.MaBaiThi, bt.MaBi, bt.MaPhach, bt.DiemVong1, bt.DiemVong2, bt.DiemVong3, bt.DiemSo, bt.TrangThaiNhapDiem, b.MaMonThi, m.TenMonThi
                FROM BaiThi bt
                JOIN BiBaiThi b ON bt.MaBi = b.MaBi
                JOIN MonThi m ON b.MaMonThi = m.MaMonThi
                WHERE bt.MaBi = :maBi
                ORDER BY bt.MaPhach";
        $stmt = $con->prepare($sql);
        $stmt->execute(['maBi' => $maBi]);
        return $stmt->fetchAll();
    }

private function examFilter($bagIds, $bag, $keyword, $mode = 'view') {

    $where = " WHERE bt.MaPhach IS NOT NULL
               AND bt.MaPhach <> ''
               AND bt.MaPhach NOT LIKE 'CHUA-%'";

    $params = [];

    if ($bagIds !== null) {
        if (!$bagIds) {
            $where .= ' AND 1=0';
        } else {
            $placeholders = [];

            foreach (array_values($bagIds) as $i => $id) {
                $placeholders[] = ':bag'.$i;
                $params['bag'.$i] = $id;
            }

            $where .= ' AND bt.MaBi IN ('
                    . implode(',', $placeholders) . ')';
        }
    }

    if ($bag !== null) {
        $where .= ' AND bt.MaBi = :selected';
        $params['selected'] = $bag;
    }

    if ($keyword !== '') {
        $where .= ' AND bt.MaPhach LIKE :keyword';
        $params['keyword'] = '%'.$keyword.'%';
    }

    // Tab nhập điểm: chỉ lấy bài chưa có điểm kết luận
    if ($mode === 'input') {
        $where .= ' AND bt.DiemSo IS NULL';
    }

    // Tab điều chỉnh: chỉ lấy bài đã có điểm kết luận
    if ($mode === 'adjust') {
        $where .= ' AND bt.DiemSo IS NOT NULL';
    }

    return [$where, $params];
}

public function countExams(
    $bagIds = null,
    $bag = null,
    $keyword = '',
    $mode = 'view'
) {
    $p = new Connect();
    $con = $p->connect();

    if (!$con) {
        return 0;
    }

    [$where, $params] = $this->examFilter(
        $bagIds, $bag, $keyword, $mode
    );

    $stmt = $con->prepare(
        'SELECT COUNT(*) FROM BaiThi bt'.$where
    );

    $stmt->execute($params);

    return (int)$stmt->fetchColumn();
}

public function getAllExamsWithPhach(
    $bagIds = null,
    $page = null,
    $bag = null,
    $keyword = '',
    $mode = 'view',
    $recent = false
) {
    $p = new Connect();
    $con = $p->connect();

    if (!$con) {
        return [];
    }

    [$where, $params] = $this->examFilter(
        $bagIds, $bag, $keyword, $mode
    );

    $sql = 'SELECT bt.MaBaiThi, bt.MaBi, bt.MaPhach,
                   bt.DiemVong1, bt.DiemVong2,
                   bt.DiemVong3, bt.DiemSo,
                   bt.TrangThaiNhapDiem,
                   b.MaMonThi, m.TenMonThi
            FROM BaiThi bt
            JOIN BiBaiThi b ON bt.MaBi = b.MaBi
            JOIN MonThi m ON b.MaMonThi = m.MaMonThi'
            .$where;

    $sql .= $recent
        ? ' ORDER BY bt.ThoiGianNhapDiem IS NULL, bt.ThoiGianNhapDiem DESC, bt.MaPhach ASC'
        : ' ORDER BY bt.MaPhach';

    if ($page !== null) {
        $sql .= ' LIMIT 20 OFFSET '
              . ((max(1, (int)$page) - 1) * 20);
    }

    $stmt = $con->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

    public function getScoresBySBD($sbd) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT bt.*, m.TenMonThi, m.HeSo, m.TrangThaiCongBo
                FROM BaiThi bt
                JOIN BiBaiThi b ON bt.MaBi = b.MaBi
                JOIN MonThi m ON b.MaMonThi = m.MaMonThi
                WHERE bt.SoBaoDanh = :sbd AND m.TrangThaiCongBo='DaCongBo'
                ORDER BY m.MaMonThi";
        $stmt = $con->prepare($sql);
        $stmt->execute(['sbd' => $sbd]);
        return $stmt->fetchAll();
    }

    public function findExam($id) {
        $p = new Connect(); $con = $p->connect();
        if (!$con) {
            return null;
        }
        $stmt = $con->prepare("SELECT bt.*, b.MaMonThi FROM BaiThi bt JOIN BiBaiThi b ON bt.MaBi=b.MaBi WHERE bt.MaBaiThi=:id");
        $stmt->execute(['id'=>$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByPhach($phach) {
        $p=new Connect();$con=$p->connect();if (!$con) return null;
        $stmt=$con->prepare('SELECT bt.*,b.MaMonThi FROM BaiThi bt JOIN BiBaiThi b ON bt.MaBi=b.MaBi WHERE bt.MaPhach=:id');$stmt->execute(['id'=>$phach]);return $stmt->fetch()?:null;
    }

    public function updateScore($maBaiThi, $score1, $score2, $score3 = null, $reason = '', $actor = null, $mode = 'adjust') {
        $p = new Connect(); $con = $p->connect();
        if (!$con || trim($reason) === '') {
            return false;
        }
        foreach ([$score1,$score2] as $score) {
            if (!is_numeric($score) || $score < 0 || $score > 10) {
                return false;
            }
        }
        if ($score3 !== null && $score3 !== '' && (!is_numeric($score3) || $score3 < 0 || $score3 > 10)) {
            return false;
        }
        $s1 = (float) $score1; $s2 = (float) $score2;
        $s3 = null;
        if ($score3 !== null && $score3 !== '') {
            $s3 = (float)$score3;
        }
        if (!in_array($mode,['input','third','adjust'],true) || (round(abs($s1-$s2), 2)<=0.5 && $s3!==null)) {
            return false;
        }
        $status = 'KhopDiem';
        $final = round(($s1+$s2)/2, 2);
        if (round(abs($s1-$s2), 2) > 0.5) {
            $final = $s3;
            if ($s3 === null) $status = 'LechDiem';
        }
        try {
            $ownTransaction = !$con->inTransaction();
            if ($ownTransaction) {
                $con->beginTransaction();
            }
            $stmt = $con->prepare("SELECT bt.*, m.MaMonThi, m.TrangThaiKhoaDiem, b.TrangThaiPhach FROM BaiThi bt
                JOIN BiBaiThi b ON bt.MaBi=b.MaBi JOIN MonThi m ON b.MaMonThi=m.MaMonThi
                WHERE bt.MaBaiThi=:id FOR UPDATE");
            $stmt->execute(['id'=>$maBaiThi]);
            $old = $stmt->fetch();
            if (!$old || $old['TrangThaiPhach']!=='DaDanhPhach' || empty($old['MaPhach']) || strpos($old['MaPhach'],'CHUA-')===0 || $old['TrangThaiKhoaDiem'] === 'DaKhoa') {
                throw new RuntimeException('Môn đã khóa hoặc bài thi không tồn tại.');
            }
            if ($mode === 'input' && ($old['DiemVong1'] !== null || $old['DiemVong2'] !== null || $old['DiemSo'] !== null)) {
                throw new RuntimeException('Bài đã có điểm.');
            }
            if ($mode === 'adjust' && $old['DiemSo'] === null) {
                throw new RuntimeException('Bài chưa có điểm kết luận.');
            }
            if ($mode === 'third' && ($old['TrangThaiNhapDiem'] !== 'LechDiem' || $s3 === null || (float)$old['DiemVong1'] !== $s1 || (float)$old['DiemVong2'] !== $s2)) {
                throw new RuntimeException('Chỉ bổ sung vòng 3 cho bài lệch điểm.');
            }
            if ($old['DiemSo'] !== null && $final === null) {
                throw new RuntimeException('Không được xóa điểm kết luận khi điều chỉnh.');
            }
            $stmt = $con->prepare("UPDATE BaiThi SET DiemVong1=:s1,DiemVong2=:s2,DiemVong3=:s3,
                DiemSo=:final,TrangThaiNhapDiem=:status,ThoiGianNhapDiem=NOW(),ThoiGianCapNhat=NOW() WHERE MaBaiThi=:id");
            $stmt->execute(['s1'=>$s1,'s2'=>$s2,'s3'=>$s3,'final'=>$final,'status'=>$status,'id'=>$maBaiThi]);
            if ($old['DiemSo'] !== null && $final !== null && ((float)$old['DiemSo'] !== $final || (float)$old['DiemVong1'] !== $s1 || (float)$old['DiemVong2'] !== $s2 || ($old['DiemVong3'] === null ? null : (float)$old['DiemVong3']) !== $s3)) {
                $stmt = $con->prepare("INSERT INTO LichSuDieuChinhDiem (MaDieuChinh,MaBaiThi,DiemCu,DiemMoi,LyDo,MaTaiKhoan) VALUES (:id,:paper,:old,:new,:reason,:actor)");
                $stmt->execute(['id'=>'DC-'.bin2hex(random_bytes(8)),'paper'=>$maBaiThi,'old'=>$old['DiemSo'],'new'=>$final,'reason'=>$reason,'actor'=>$actor]);
            }
            $this->refreshProgress($old['MaMonThi']);
            $stmt=$con->prepare("UPDATE MonThi SET TrangThaiCongBo='ChuaCongBo' WHERE MaMonThi=:id");$stmt->execute(['id'=>$old['MaMonThi']]);
            $log = new MNhatKy();
            $log->log('NhapDieuChinhDiem',$actor,'BaiThi',$maBaiThi,
                ['V1'=>$old['DiemVong1'],'V2'=>$old['DiemVong2'],'V3'=>$old['DiemVong3'],'Diem'=>$old['DiemSo']],
                ['V1'=>$s1,'V2'=>$s2,'V3'=>$s3,'Diem'=>$final,'TrangThai'=>$status],$reason);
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

    public function refreshProgress($subject) {
        $con = (new Connect())->connect();
        if (!$con) {
            return false;
        }
        $stmt = $con->prepare("SELECT COUNT(*) AS Total,SUM(bt.DiemSo IS NOT NULL AND bt.TrangThaiNhapDiem='KhopDiem') AS Done FROM BaiThi bt JOIN BiBaiThi b ON bt.MaBi=b.MaBi WHERE b.MaMonThi=:id");
        $stmt->execute(['id'=>$subject]);
        $count = $stmt->fetch();
        $total = (int)$count['Total'];
        $done = (int)$count['Done'];
        $progress = 0;
        if ($total > 0) {
            $progress = round(100 * $done / $total, 2);
        }
        $stmt = $con->prepare('UPDATE MonThi SET TienDoNhapDiem=:progress WHERE MaMonThi=:id');
        $stmt->execute(['progress'=>$progress,'id'=>$subject]);
        // Cập nhật tiến độ từng bì theo số bài đã có điểm kết luận.
        $stmt = $con->prepare("UPDATE BiBaiThi b SET TienDoNhapDiem=COALESCE((SELECT ROUND(100*SUM(bt.DiemSo IS NOT NULL AND bt.TrangThaiNhapDiem='KhopDiem')/COUNT(*),2) FROM BaiThi bt WHERE bt.MaBi=b.MaBi),0) WHERE b.MaMonThi=:id");
        $stmt->execute(['id'=>$subject]);
        return $progress;
    }

    public function isComplete($subject) {
        $con = (new Connect())->connect();
        if (!$con) {
            return false;
        }
        $stmt = $con->prepare("SELECT COUNT(*) AS total, SUM(bt.DiemSo IS NOT NULL AND bt.TrangThaiNhapDiem='KhopDiem') AS done FROM BaiThi bt JOIN BiBaiThi b ON bt.MaBi=b.MaBi WHERE b.MaMonThi=?");
        $stmt->execute([$subject]);
        $count = $stmt->fetch();
        $total = (int)$count['total'];
        $done = (int)$count['done'];
        return $total > 0 && $total === $done;
    }
    public function history($bag, $keyword = '') {
        $con = (new Connect())->connect();
        if (!$con) {
            return [];
        }
        $sql = 'SELECT h.DiemCu,h.DiemMoi,h.LyDo,h.ThoiGianDieuChinh,
                    h.MaTaiKhoan,t.TenDangNhap,b.MaPhach
                FROM LichSuDieuChinhDiem h
                JOIN BaiThi b ON h.MaBaiThi=b.MaBaiThi
                LEFT JOIN TaiKhoan t ON h.MaTaiKhoan=t.MaTaiKhoan
                WHERE b.MaBi=?';
        $params = [$bag];
        if ($keyword !== '') {
            $sql .= ' AND b.MaPhach LIKE ?';
            $params[] = '%'.$keyword.'%';
        }
        $sql .= ' ORDER BY h.ThoiGianDieuChinh DESC';
        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    public function lockSubject($subject) {
        $p=new Connect();$con=$p->connect();if (!$con) return false;
        try {
            $con->beginTransaction();$stmt=$con->prepare('SELECT MaMonThi FROM MonThi WHERE MaMonThi=:id AND TrangThaiKhoaDiem<>\'DaKhoa\' FOR UPDATE');$stmt->execute(['id'=>$subject]);
            if (!$stmt->fetch() || $this->refreshProgress($subject)<100 || !$this->isComplete($subject)) {
                throw new RuntimeException('Chưa nhập đủ điểm.');
            }
            $stmt=$con->prepare("UPDATE MonThi SET TrangThaiKhoaDiem='DaKhoa' WHERE MaMonThi=:id");$stmt->execute(['id'=>$subject]);
            $log=new MNhatKy();$log->log('KhoaDiemMonThi',$_SESSION['user']['MaTaiKhoan']??null,'MonThi',$subject,'DangMo','DaKhoa','Khóa khi hoàn tất 100%');
            $con->commit();return true;
        } catch (Exception $e) {if ($con->inTransaction()) $con->rollBack();return false;}
    }
    public function publishSubject($subject,$actor) {
        $p=new Connect();$con=$p->connect();if (!$con) return false;
        try {
            $con->beginTransaction();$stmt=$con->prepare("SELECT * FROM MonThi WHERE MaMonThi=:id AND TrangThaiKhoaDiem='DaKhoa' FOR UPDATE");$stmt->execute(['id'=>$subject]);
            if (!$stmt->fetch() || $this->refreshProgress($subject)<100 || !$this->isComplete($subject)) {
                throw new RuntimeException('Môn cần khóa và nhập đủ điểm.');
            }
            $stmt=$con->prepare("UPDATE MonThi SET TrangThaiCongBo='DaCongBo' WHERE MaMonThi=:id");$stmt->execute(['id'=>$subject]);
            $log=new MNhatKy();$log->log('CongBoDiemMonThi',$actor,'MonThi',$subject,'ChuaCongBo','DaCongBo','Công bố điểm môn đã khóa');
            $con->commit();return true;
        } catch (Exception $e) {if ($con->inTransaction()) $con->rollBack();return false;}
    }

    // =========================================================================
    // USE CASE 1: XEM BÁO CÁO ĐIỂM THI (Sở GD&ĐT)
    // =========================================================================

    public function getScoreReportFilterOptions() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return null;
        }
        try {
            $schools = $con->query("SELECT MaDonVi, TenDonVi, KhuVuc FROM DonVi WHERE LoaiDonVi = 'THPT' ORDER BY TenDonVi")->fetchAll();
            $subjects = $con->query("SELECT MaMonThi, TenMonThi, HeSo FROM MonThi ORDER BY MaMonThi")->fetchAll();
            $regions = $con->query("SELECT DISTINCT KhuVuc FROM DonVi WHERE KhuVuc IS NOT NULL AND KhuVuc != '' ORDER BY KhuVuc")->fetchAll(PDO::FETCH_COLUMN);
            $years = $con->query("SELECT DISTINCT NamTuyenSinh FROM KyTuyenSinh ORDER BY NamTuyenSinh DESC")->fetchAll(PDO::FETCH_COLUMN);
            if (empty($years)) {
                $years = [date('Y')];
            }
            return [
                'schools' => $schools,
                'subjects' => $subjects,
                'regions' => $regions,
                'years' => $years
            ];
        } catch (Exception $e) {
            return null;
        }
    }

    public function getScoreReportData($filters = []) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['error' => true, 'message' => 'Lỗi truy xuất dữ liệu: Không thể kết nối cơ sở dữ liệu.'];
        }

        try {
            $where = ["bt.DiemSo IS NOT NULL"];
            $params = [];

            if (!empty($filters['school'])) {
                $where[] = "EXISTS (SELECT 1 FROM NguyenVong nv_f WHERE nv_f.MaThiSinh = ts.MaThiSinh AND nv_f.MaTruong = :school)";
                $params['school'] = $filters['school'];
            }

            if (!empty($filters['subject'])) {
                $where[] = "b.MaMonThi = :subject";
                $params['subject'] = $filters['subject'];
            }

            if (!empty($filters['region'])) {
                $where[] = "(dv_thcs.KhuVuc = :region OR dv_nv1.KhuVuc = :region)";
                $params['region'] = $filters['region'];
            }

            if (!empty($filters['year'])) {
                $yearInt = intval($filters['year']);
                $where[] = "YEAR(COALESCE(bt.ThoiGianNhapDiem, bt.ThoiGianCapPhach)) = :year_bt";
                $params['year_bt'] = $yearInt;
            }

            if (isset($filters['min_score']) && $filters['min_score'] !== '') {
                $where[] = "bt.DiemSo >= :min_score";
                $params['min_score'] = floatval($filters['min_score']);
            }

            if (isset($filters['max_score']) && $filters['max_score'] !== '') {
                $where[] = "bt.DiemSo <= :max_score";
                $params['max_score'] = floatval($filters['max_score']);
            }

            $whereSql = implode(' AND ', $where);

            $sql = "SELECT bt.MaBaiThi, bt.MaPhach, bt.SoBaoDanh, bt.DiemVong1, bt.DiemVong2, bt.DiemVong3, bt.DiemSo, bt.ThoiGianNhapDiem,
                           b.MaMonThi, m.TenMonThi, m.HeSo,
                           ts.MaThiSinh, ts.HoTen,
                           dv_thcs.TenDonVi AS TenTruongTHCS,
                           COALESCE(dv_nv1.KhuVuc, dv_thcs.KhuVuc) AS KhuVuc,
                           nv1.MaTruong AS MaTruongNV1,
                           dv_nv1.TenDonVi AS TenTruongNV1
                    FROM BaiThi bt
                    JOIN BiBaiThi b ON bt.MaBi = b.MaBi
                    JOIN MonThi m ON b.MaMonThi = m.MaMonThi
                    LEFT JOIN HoSoThiSinh hs ON bt.SoBaoDanh = hs.SoBaoDanh
                    LEFT JOIN ThiSinh ts ON hs.MaThiSinh = ts.MaThiSinh
                    LEFT JOIN DonVi dv_thcs ON hs.MaTruongTHCS = dv_thcs.MaDonVi
                    LEFT JOIN NguyenVong nv1 ON ts.MaThiSinh = nv1.MaThiSinh AND nv1.ThuTuNguyenVong = 1
                    LEFT JOIN DonVi dv_nv1 ON nv1.MaTruong = dv_nv1.MaDonVi
                    WHERE $whereSql
                    ORDER BY bt.DiemSo DESC, bt.SoBaoDanh ASC, m.MaMonThi ASC";

            $stmt = $con->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            if (empty($rows)) {
                return [
                    'error' => false,
                    'empty' => true,
                    'rows' => [],
                    'summary' => null,
                    'subject_stats' => [],
                    'distribution' => [],
                    'student_rankings' => [],
                    'school_rankings' => []
                ];
            }

            // Tổng hợp chỉ số
            $scores = [];
            $aboveAvgCount = 0;
            $excellentCount = 0;
            foreach ($rows as $row) {
                $score = floatval($row['DiemSo']);
                $scores[] = $score;
                if ($score >= 5) {
                    $aboveAvgCount++;
                }
                if ($score >= 8) {
                    $excellentCount++;
                }
            }
            $totalPapers = count($scores);
            $avgScore = round(array_sum($scores) / $totalPapers, 2);
            $maxScore = max($scores);
            $minScore = min($scores);

            // Phổ điểm theo khoảng
            $buckets = [
                '0.0 - <2.0' => 0,
                '2.0 - <4.0' => 0,
                '4.0 - <5.0' => 0,
                '5.0 - <6.5' => 0,
                '6.5 - <8.0' => 0,
                '8.0 - <9.0' => 0,
                '9.0 - 10.0' => 0,
            ];
            foreach ($scores as $s) {
                if ($s < 2.0) $buckets['0.0 - <2.0']++;
                elseif ($s < 4.0) $buckets['2.0 - <4.0']++;
                elseif ($s < 5.0) $buckets['4.0 - <5.0']++;
                elseif ($s < 6.5) $buckets['5.0 - <6.5']++;
                elseif ($s < 8.0) $buckets['6.5 - <8.0']++;
                elseif ($s < 9.0) $buckets['8.0 - <9.0']++;
                else $buckets['9.0 - 10.0']++;
            }

            // Thống kê theo môn thi
            $subjectMap = [];
            $studentMap = [];
            $schoolMap = [];
            foreach ($rows as $r) {
                $s = floatval($r['DiemSo']);
                $mId = $r['MaMonThi'];
                if (!isset($subjectMap[$mId])) {
                    $subjectMap[$mId] = ['MaMonThi' => $mId, 'TenMonThi' => $r['TenMonThi'], 'scores' => []];
                }
                $subjectMap[$mId]['scores'][] = $s;

                $sbd = $r['SoBaoDanh'];
                if (!isset($studentMap[$sbd])) {
                    $studentMap[$sbd] = [
                        'SoBaoDanh' => $sbd,
                        'HoTen' => $r['HoTen'] ?? 'Chưa rõ',
                        'TenTruongNV1' => $r['TenTruongNV1'] ?? '—',
                        'KhuVuc' => $r['KhuVuc'] ?? '—',
                        'total' => 0.0,
                        'count' => 0
                    ];
                }
                $studentMap[$sbd]['total'] += $s;
                $studentMap[$sbd]['count']++;

                $schName = $r['TenTruongNV1'] ?? 'Chưa đăng ký NV1';
                if (!isset($schoolMap[$schName])) {
                    $schoolMap[$schName] = ['TenTruong' => $schName, 'scores' => []];
                }
                $schoolMap[$schName]['scores'][] = $s;
            }

            $subjectStats = [];
            foreach ($subjectMap as $m) {
                $cnt = count($m['scores']);
                $pass = 0;
                foreach ($m['scores'] as $score) {
                    if ($score >= 5) {
                        $pass++;
                    }
                }
                $subjectStats[] = [
                    'MaMonThi' => $m['MaMonThi'],
                    'TenMonThi' => $m['TenMonThi'],
                    'count' => $cnt,
                    'avg' => round(array_sum($m['scores']) / $cnt, 2),
                    'max' => max($m['scores']),
                    'min' => min($m['scores']),
                    'pass_rate' => round(($pass / $cnt) * 100, 1)
                ];
            }

            $studentRankings = array_values($studentMap);
            foreach ($studentRankings as &$sr) {
                $sr['avg'] = round($sr['total'] / max(1, $sr['count']), 2);
                $sr['total'] = round($sr['total'], 2);
            }
            unset($sr);
            usort($studentRankings, fn($a, $b) => $b['avg'] <=> $a['avg'] ?: $b['total'] <=> $a['total']);

            $schoolRankings = [];
            foreach ($schoolMap as $sch) {
                $cnt = count($sch['scores']);
                $pass = 0;
                foreach ($sch['scores'] as $score) {
                    if ($score >= 5) {
                        $pass++;
                    }
                }
                $schoolRankings[] = [
                    'TenTruong' => $sch['TenTruong'],
                    'count' => $cnt,
                    'avg' => round(array_sum($sch['scores']) / $cnt, 2),
                    'max' => max($sch['scores']),
                    'pass_rate' => round(($pass / $cnt) * 100, 1)
                ];
            }
            usort($schoolRankings, fn($a, $b) => $b['avg'] <=> $a['avg']);

            return [
                'error' => false,
                'empty' => false,
                'rows' => $rows,
                'summary' => [
                    'total_papers' => $totalPapers,
                    'avg_score' => $avgScore,
                    'max_score' => $maxScore,
                    'min_score' => $minScore,
                    'above_avg_count' => $aboveAvgCount,
                    'above_avg_rate' => round(($aboveAvgCount / $totalPapers) * 100, 1),
                    'excellent_count' => $excellentCount
                ],
                'subject_stats' => $subjectStats,
                'distribution' => $buckets,
                'student_rankings' => $studentRankings,
                'school_rankings' => $schoolRankings
            ];
        } catch (Exception $e) {
            return ['error' => true, 'message' => 'Lỗi truy xuất dữ liệu điểm thi: ' . $e->getMessage()];
        }
    }

    // =========================================================================
    // USE CASE 3: QUẢN LÝ PHÁCH (Sở GD&ĐT)
    // =========================================================================

    public function getExamSitesForPhach() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT dt.MaDiemThi, dt.TenDiemThi, dt.DiaDiem, dt.TrangThai,
                       COUNT(DISTINCT pt.MaPhongThi) AS SoPhongThucTe,
                       COUNT(DISTINCT hs.MaHoSo) AS TongThiSinh
                FROM DiemThi dt
                LEFT JOIN PhongThi pt ON dt.MaDiemThi = pt.MaDiemThi
                LEFT JOIN HoSoThiSinh hs ON pt.MaPhongThi = hs.MaPhongThi AND hs.DangKyDuThi = 1
                GROUP BY dt.MaDiemThi, dt.TenDiemThi, dt.DiaDiem, dt.TrangThai
                ORDER BY dt.TenDiemThi";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function getSubjectsBySiteForPhach($maDiemThi) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con || empty($maDiemThi)) return [];

        $stmtSite = $con->prepare("SELECT COUNT(DISTINCT pt.MaPhongThi) AS SoPhong, COUNT(DISTINCT hs.MaHoSo) AS TongThiSinh
                                  FROM PhongThi pt
                                  LEFT JOIN HoSoThiSinh hs ON pt.MaPhongThi = hs.MaPhongThi AND hs.DangKyDuThi = 1
                                  WHERE pt.MaDiemThi = :dt");
        $stmtSite->execute(['dt' => $maDiemThi]);
        $siteInfo = $stmtSite->fetch() ?: ['SoPhong' => 0, 'TongThiSinh' => 0];
        $soPhong = intval($siteInfo['SoPhong']);
        $tongThiSinh = intval($siteInfo['TongThiSinh']);

        $subjects = $con->query("SELECT MaMonThi, TenMonThi FROM MonThi ORDER BY MaMonThi")->fetchAll();
        $result = [];

        foreach ($subjects as $sub) {
            $sql = "SELECT COUNT(bt.MaBaiThi) AS SoBaiThi,
                           SUM(CASE WHEN b.TrangThaiPhach = 'DaDanhPhach' AND bt.MaPhach IS NOT NULL AND bt.MaPhach != '' AND bt.MaPhach NOT LIKE 'CHUA-%' THEN 1 ELSE 0 END) AS SoDaCapPhach
                    FROM BaiThi bt
                    JOIN BiBaiThi b ON bt.MaBi = b.MaBi
                    JOIN HoSoThiSinh hs ON bt.SoBaoDanh = hs.SoBaoDanh
                    JOIN PhongThi pt ON hs.MaPhongThi = pt.MaPhongThi
                    WHERE b.MaMonThi = :mon AND pt.MaDiemThi = :dt";
            $stmt = $con->prepare($sql);
            $stmt->execute(['mon' => $sub['MaMonThi'], 'dt' => $maDiemThi]);
            $row = $stmt->fetch();

            $soBaiThi = intval($row['SoBaiThi'] ?? 0);
            $soDaCap = intval($row['SoDaCapPhach'] ?? 0);

            $trangThai = ($soBaiThi > 0 && $soDaCap === $soBaiThi) ? 'DaCapPhach' : 'ChuaCapPhach';
            $isMatch = ($soBaiThi > 0 && $soBaiThi === $tongThiSinh);

            $result[] = [
                'MaMonThi' => $sub['MaMonThi'],
                'TenMonThi' => $sub['TenMonThi'],
                'SoPhongThi' => $soPhong,
                'TongThiSinh' => $tongThiSinh,
                'SoBaiThiThucTe' => $soBaiThi,
                'TrangThaiPhach' => $trangThai,
                'IsMatch' => $isMatch
            ];
        }

        return $result;
    }

    public function assignPhachForSubject($maDiemThi, $maMonThi, $maTaiKhoan) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['success' => false, 'message' => 'Cấp số phách thất bại do lỗi kết nối cơ sở dữ liệu, vui lòng thử lại sau.'];
        }

        $subjects = $this->getSubjectsBySiteForPhach($maDiemThi);
        $target = null;
        foreach ($subjects as $s) {
            if ($s['MaMonThi'] === $maMonThi) {
                $target = $s;
                break;
            }
        }

        if (!$target) {
            return ['success' => false, 'message' => 'Không tìm thấy môn thi tại điểm thi đã chọn.'];
        }

        if ($target['TrangThaiPhach'] === 'DaCapPhach') {
            return ['success' => false, 'message' => 'Tất cả bài thi của môn này đã được cấp mã phách.'];
        }

        if (!$target['IsMatch']) {
            return ['success' => false, 'message' => 'Sai lệch số lượng bài thi: Số lượng bài thi thực tế (' . $target['SoBaiThiThucTe'] . ') không khớp với danh sách thí sinh dự thi (' . $target['TongThiSinh'] . ') của các phòng thi.'];
        }

        try {
            $con->beginTransaction();

            $sql = "SELECT bt.MaBaiThi, bt.MaBi
                    FROM BaiThi bt
                    JOIN BiBaiThi b ON bt.MaBi = b.MaBi
                    JOIN HoSoThiSinh hs ON bt.SoBaoDanh = hs.SoBaoDanh
                    JOIN PhongThi pt ON hs.MaPhongThi = pt.MaPhongThi
                    WHERE b.MaMonThi = :mon AND pt.MaDiemThi = :dt
                    ORDER BY RAND()";
            $stmt = $con->prepare($sql);
            $stmt->execute(['mon' => $maMonThi, 'dt' => $maDiemThi]);
            $papers = $stmt->fetchAll();

            if (empty($papers)) {
                $con->rollBack();
                return ['success' => false, 'message' => 'Không có dữ liệu bài thi để cấp phách.'];
            }

            $prefix = 'PH-' . strtoupper(substr($maMonThi, 0, 1)) . '-';
            $checkStmt = $con->prepare("SELECT 1 FROM BaiThi WHERE MaPhach = :p LIMIT 1");
            $updPaperStmt = $con->prepare("UPDATE BaiThi SET MaPhach = :p, ThoiGianCapPhach = NOW() WHERE MaBaiThi = :id");

            $generatedCodes = [];
            $bagIds = [];

            foreach ($papers as $paper) {
                $bagIds[$paper['MaBi']] = true;
                do {
                    $code = $prefix . strtoupper(bin2hex(random_bytes(3)));
                    $checkStmt->execute(['p' => $code]);
                    $exists = $checkStmt->fetch() !== false || in_array($code, $generatedCodes, true);
                } while ($exists);

                $updPaperStmt->execute([
                    'p' => $code,
                    'id' => $paper['MaBaiThi']
                ]);
                $generatedCodes[] = $code;
            }

            $updBagStmt = $con->prepare("UPDATE BiBaiThi SET TrangThaiPhach = 'DaDanhPhach' WHERE MaBi = :bi");
            foreach (array_keys($bagIds) as $maBi) {
                $updBagStmt->execute(['bi' => $maBi]);
            }

            $logStmt = $con->prepare("INSERT INTO NhatKyHeThong (MaNhatKy, HanhDong, ThoiGian, MaTaiKhoan, DoiTuongTacDong, MaDoiTuong, DuLieuCu, DuLieuMoi, LyDo)
                                     VALUES (:nk, 'CapSoPhach', NOW(), :tk, 'MonThi', :dt, 'ChuaCapPhach', 'DaCapPhach', :lydo)");
            $logStmt->execute([
                'nk' => 'NK-' . uniqid(),
                'tk' => $maTaiKhoan,
                'dt' => $maDiemThi . ':' . $maMonThi,
                'lydo' => 'Cấp mã phách ngẫu nhiên cho ' . count($generatedCodes) . ' bài thi môn ' . $maMonThi . ' tại điểm thi ' . $maDiemThi
            ]);

            $con->commit();
            return [
                'success' => true,
                'message' => 'Cấp số phách thành công cho ' . count($generatedCodes) . ' bài thi!',
                'codes' => $generatedCodes
            ];
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return ['success' => false, 'message' => 'Cấp số phách thất bại do lỗi kết nối cơ sở dữ liệu, vui lòng thử lại sau.'];
        }
    }

    public function getPhachHandoverList($maDiemThi, $maMonThi) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT bt.MaPhach, m.MaMonThi, m.TenMonThi
                FROM BaiThi bt
                JOIN BiBaiThi b ON bt.MaBi = b.MaBi
                JOIN MonThi m ON b.MaMonThi = m.MaMonThi
                JOIN HoSoThiSinh hs ON bt.SoBaoDanh = hs.SoBaoDanh
                JOIN PhongThi pt ON hs.MaPhongThi = pt.MaPhongThi
                WHERE pt.MaDiemThi = :dt
                  AND b.MaMonThi = :mon
                  AND b.TrangThaiPhach = 'DaDanhPhach'
                  AND bt.MaPhach IS NOT NULL
                  AND bt.MaPhach != ''
                  AND bt.MaPhach NOT LIKE 'CHUA-%'
                ORDER BY bt.MaPhach ASC";
        $stmt = $con->prepare($sql);
        $stmt->execute(['dt' => $maDiemThi, 'mon' => $maMonThi]);
        return $stmt->fetchAll();
    }
}
