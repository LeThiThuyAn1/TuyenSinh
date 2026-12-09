<?php
require_once("Model/connect.php");
require_once("Model/mNhatKy.php");
require_once("Model/mBaiThi.php");

/**
 * MODEL: CHẾ ĐỘ DEMO, RESET DỮ LIỆU NGHIỆP VỤ & TÀI KHOẢN KIỂM THỬ
 */
class MDemo {
    public static function getDemoAccounts() {
        return [
            ['id' => 'TK-ADMIN',    'username' => 'admin_system',      'password' => '123', 'role' => 'Admin',         'label' => 'Quản trị viên (Admin)',       'icon' => 'icon-crown'],
            ['id' => 'TK-SOGDDT',   'username' => 'canbo_sogddt',      'password' => '123', 'role' => 'SoGDDT',        'label' => 'Sở GD&ĐT',                    'icon' => 'icon-building'],
            ['id' => 'TK-THCS01',   'username' => 'thcs_votruongtoan', 'password' => '123', 'role' => 'THCS',          'label' => 'Trường THCS',                 'icon' => 'icon-school'],
            ['id' => 'TK-THPT01',   'username' => 'thpt_lehongphong',  'password' => '123', 'role' => 'THPT',          'label' => 'Trường THPT',                 'icon' => 'icon-graduation'],
            ['id' => 'TK-COITHI',   'username' => 'thuky_coithi',      'password' => '123', 'role' => 'ThuKyCoiThi',   'label' => 'Thư ký HĐ Coi thi',           'icon' => 'icon-clipboard'],
            ['id' => 'TK-CHAMTHI',  'username' => 'thuky_chamthi',     'password' => '123', 'role' => 'ThuKyChamThi',  'label' => 'Thư ký HĐ Chấm thi',          'icon' => 'icon-edit'],
            ['id' => 'TK-PHUCKHAO', 'username' => 'thuky_phuckhao',    'password' => '123', 'role' => 'ThuKyPhucKhao', 'label' => 'Thư ký HĐ Phúc khảo',         'icon' => 'icon-search'],
            ['id' => 'TK-STUDENT01','username' => '100101',            'password' => '123', 'role' => 'ThiSinh',       'label' => 'Thí sinh (SBD 100101)',       'icon' => 'icon-user'],
            ['id' => 'TK-STUDENT02','username' => '100102',            'password' => '123', 'role' => 'ThiSinh',       'label' => 'Thí sinh (SBD 100102)',       'icon' => 'icon-user'],
            ['id' => 'TK-STUDENT03','username' => '100103',            'password' => '123', 'role' => 'ThiSinh',       'label' => 'Thí sinh (SBD 100103)',       'icon' => 'icon-user']
        ];
    }

    public function getDemoStatus() {
        $con = (new Connect())->connect();
        if (!$con) {
            return null;
        }
        return [
            'results' => (int)$con->query("SELECT COUNT(*) FROM KetQuaXetTuyen")->fetchColumn(),
            'published' => (int)$con->query("SELECT COUNT(*) FROM KetQuaXetTuyen WHERE TrangThaiCongBo='DaCongBo'")->fetchColumn(),
            'enrollments' => (int)$con->query("SELECT COUNT(*) FROM XacNhanNhapHoc")->fetchColumn(),
            'appeals' => (int)$con->query("SELECT COUNT(*) FROM PhucKhao")->fetchColumn(),
            'ungradedPapers' => (int)$con->query("SELECT COUNT(*) FROM BaiThi WHERE DiemSo IS NULL")->fetchColumn(),
            'totalPapers' => (int)$con->query("SELECT COUNT(*) FROM BaiThi")->fetchColumn(),
            'lockedSubjects' => (int)$con->query("SELECT COUNT(*) FROM MonThi WHERE TrangThaiKhoaDiem='DaKhoa'")->fetchColumn()
        ];
    }

    /**
     * Reset các chức năng nghiệp vụ về trạng thái sạch để test lại từ đầu.
     * $mode:
     *  - 'admission_only': Chỉ xóa kết quả xét tuyển, điểm chuẩn, nhập học để chạy lại xét tuyển.
     *  - 'workflow': Reset toàn bộ kết quả xét tuyển, nhập học, phúc khảo, mở khóa/bỏ công bố môn thi, mở thời hạn test, đặt 5 thí sinh cuối chưa chấm.
     *  - 'grading_full': Reset giống 'workflow' nhưng xóa toàn bộ điểm BaiThi về ChuaNhap để chấm lại từ đầu.
     */
    public function resetWorkflows($actor = null, $mode = 'workflow') {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['success' => false, 'message' => 'Không kết nối được cơ sở dữ liệu.'];
        }

        if (!in_array($mode, ['admission_only', 'workflow', 'grading_full'], true)) {
            $mode = 'workflow';
        }

        if ($mode === 'workflow') {
            $gradedCount = (int)$con->query("SELECT COUNT(*) FROM BaiThi WHERE DiemSo IS NOT NULL")->fetchColumn();
            if ($gradedCount === 0) {
                return $this->restoreFullDatabase($actor);
            }
        }

        try {
            $con->beginTransaction();

            // 1. Xóa kết quả xét tuyển, điểm chuẩn, xác nhận nhập học để làm lại
            $con->exec("DELETE FROM XacNhanNhapHoc");
            $con->exec("DELETE FROM KetQuaXetTuyen");
            $con->exec("DELETE FROM DiemChuan");

            if ($mode !== 'admission_only') {
                // 2. Xóa đơn phúc khảo, lịch sử điều chỉnh điểm, yêu cầu chỉnh sửa hồ sơ
                $con->exec("DELETE FROM PhucKhao");
                $con->exec("DELETE FROM LichSuDieuChinhDiem");
                $con->exec("DELETE FROM YeuCauChinhSuaHoSo");

                // 3. Mở khóa và đặt lại trạng thái chưa công bố cho các môn thi
                $con->exec("UPDATE MonThi SET TrangThaiKhoaDiem='DangMo', TrangThaiCongBo='ChuaCongBo'");

                // 4. Mở thời hạn các đợt tuyển sinh/nghiệp vụ để test ngay
                $con->exec("UPDATE DotTuyenSinh
                    SET NgayBatDau = DATE_SUB(CURDATE(), INTERVAL 1 DAY),
                        NgayKetThuc = DATE_ADD(CURDATE(), INTERVAL 30 DAY),
                        TrangThai = 'DangMo'
                    WHERE MaDot IN ('DOT-01', 'DOT-02', 'HAN-NV', 'HAN-PHUCKHAO', 'HAN-NHAPHOC')");

                // 5. Đặt lại điểm bài thi tùy chế độ
                if ($mode === 'grading_full') {
                    $con->exec("UPDATE BaiThi
                        SET DiemVong1=NULL, DiemVong2=NULL, DiemVong3=NULL, DiemSo=NULL,
                            TrangThaiNhapDiem='ChuaNhap', ThoiGianNhapDiem=NULL, ThoiGianCapNhat=NULL");
                } else {
                    // Giữ 175 thí sinh đã chấm (đủ điều kiện chạy xét tuyển ngay) và mở 5 thí sinh cuối (100276..100280) để test nhập/chấm điểm
                    $con->exec("UPDATE BaiThi
                        SET DiemVong1=NULL, DiemVong2=NULL, DiemVong3=NULL, DiemSo=NULL,
                            TrangThaiNhapDiem='ChuaNhap', ThoiGianNhapDiem=NULL, ThoiGianCapNhat=NULL
                        WHERE SoBaoDanh IN ('100276','100277','100278','100279','100280')");
                }

                // 6. Khôi phục trạng thái kích hoạt & mật khẩu '123' cho các tài khoản demo
                $demoHash = password_hash('123', PASSWORD_BCRYPT);
                $stmtAcc = $con->prepare("UPDATE TaiKhoan SET MatKhauBam=:h, TrangThai='KichHoat' WHERE MaTaiKhoan=:id");
                foreach (self::getDemoAccounts() as $acc) {
                    $stmtAcc->execute(['h' => $demoHash, 'id' => $acc['id']]);
                }
            } else {
                // Chỉ mở khóa/bỏ công bố kết quả xét tuyển để chạy lại
                $con->exec("UPDATE MonThi SET TrangThaiCongBo='ChuaCongBo'");
            }

            $con->commit();

            // Cập nhật lại tiến độ nhập điểm từng môn & từng bì
            $pBaiThi = new MBaiThi();
            foreach (['TOAN', 'VAN', 'ANH'] as $sub) {
                $pBaiThi->refreshProgress($sub);
            }

            $log = new MNhatKy();
            $log->log('ResetDemo', $actor, 'HeThong', $mode, null, ['mode' => $mode], 'Đưa các chức năng về trạng thái demo để thực hiện lại');

            return ['success' => true, 'message' => 'Đã reset dữ liệu nghiệp vụ về trạng thái demo sẵn sàng kiểm thử lại!'];
        } catch (Exception $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            return ['success' => false, 'message' => 'Không thể reset dữ liệu demo: ' . $e->getMessage()];
        }
    }

    /**
     * Nạp lại toàn bộ file database/tuyensinh10_xampp.sql rồi áp dụng trạng thái demo sạch.
     */
    public function restoreFullDatabase($actor = null) {
        $sqlPath = __DIR__ . '/../database/tuyensinh10_xampp.sql';
        if (!is_file($sqlPath)) {
            return ['success' => false, 'message' => 'Không tìm thấy file database/tuyensinh10_xampp.sql.'];
        }
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['success' => false, 'message' => 'Không kết nối được cơ sở dữ liệu.'];
        }

        $sql = file_get_contents($sqlPath);
        if ($sql === false) {
            return ['success' => false, 'message' => 'Không đọc được file SQL mẫu.'];
        }

        // Loại bỏ comment dòng -- và tách theo dấu ; cuối câu lệnh
        $lines = preg_split("/\r\n|\n|\r/", $sql);
        $cleanLines = [];
        foreach ($lines as $line) {
            $trimmed = ltrim($line);
            if ($trimmed === '' || strpos($trimmed, '--') === 0) {
                continue;
            }
            $cleanLines[] = $line;
        }
        $statements = preg_split('/;\s*(\r?\n|$)/', implode("\n", $cleanLines));

        try {
            foreach ($statements as $stmt) {
                $stmt = trim($stmt);
                if ($stmt === '' || stripos($stmt, 'START TRANSACTION') === 0 || stripos($stmt, 'COMMIT') === 0) {
                    continue;
                }
                $con->exec($stmt);
            }
            return $this->resetWorkflows($actor, 'workflow');
        } catch (Exception $e) {
            $con->exec('SET FOREIGN_KEY_CHECKS = 1');
            return ['success' => false, 'message' => 'Lỗi khôi phục CSDL mẫu: ' . $e->getMessage()];
        }
    }
}
