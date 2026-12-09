<?php
/**
 * CONTROLLER: PHÂN HỆ THÍ SINH & PHỤ HUYNH (ThiSinhController)
 */
require_once("Model/mThiSinh.php");
require_once("Model/mNguyenVong.php");
require_once("Model/mDonVi.php");
require_once("Model/mBaiThi.php");
require_once("Model/mXetTuyen.php");
require_once("Model/mPhucKhao.php");
require_once("Model/mNhatKy.php");
require_once("Model/mYeuCauHoSo.php");

class CThiSinh extends CBase {
    public function __construct() {
        $this->folder = 'thisinh';
    }

    private function getStudent() {
        $pThiSinh = new MThiSinh();
        $user = $this->requireAuth(['ThiSinh', 'Admin']);
        $student = $pThiSinh->findByUserId($user['MaTaiKhoan']);
        if (!$student) {
            http_response_code(404);
            echo 'Không tìm thấy hồ sơ thí sinh tương ứng với tài khoản đang đăng nhập.';
            exit;
        }
        return $student;
    }

    public function index() {
        $pNguyenVong = new MNguyenVong();
        $pBaiThi = new MBaiThi();
        $pXetTuyen = new MXetTuyen();
        $student = $this->getStudent();
        $wishes = $student ? $pNguyenVong->getByCandidateId($student['MaThiSinh']) : [];
        $scores = $student ? $pBaiThi->getScoresBySBD($student['SoBaoDanh']) : [];
        $admission = $student ? $pXetTuyen->getResultByCandidateId($student['MaThiSinh']) : null;

        $pYeuCau = new MYeuCauHoSo();
        $this->render('index', [
            'profileRequests' => $pYeuCau->all($student['MaThiSinh']),
            'profileFields' => $pYeuCau->fields(),
            'title' => 'Cổng Thông Tin Thí Sinh - Tuyển Sinh Lớp 10',
            'student' => $student,
            'wishes' => $wishes,
            'scores' => $scores,
            'admission' => $admission
        ]);
    }

    public function profile() {
        // UC: Xem hồ sơ thí sinh - chỉ truy xuất hồ sơ gắn với tài khoản đang đăng nhập.
        $student = $this->getStudent();
        $maThiSinh = (string)($student['MaThiSinh'] ?? '');

        // Hồ sơ dự thi phải tồn tại; chỉ có bản ghi ThiSinh là chưa đủ.
        if ($maThiSinh === '' || empty($student['MaHoSo'])) {
            http_response_code(404);
            echo 'Không tìm thấy hồ sơ dự thi tương ứng với thí sinh đang đăng nhập.';
            exit;
        }

        // Nếu chưa truyền ID, chuyển sang URL chuẩn có mã thí sinh, ví dụ id=TS-001.
        $requestedId = trim((string)($_GET['id'] ?? ''));
        if ($requestedId === '') {
            header('Location: index.php?controller=thisinh&action=profile&id=' . rawurlencode($maThiSinh));
            exit;
        }

        // Ngăn truy cập hồ sơ người khác bằng cách tự sửa tham số id trên URL.
        if (!hash_equals($maThiSinh, $requestedId)) {
            http_response_code(403);
            echo 'Bạn không có quyền xem hồ sơ thí sinh này.';
            exit;
        }

        $this->render('profile', [
            'title' => 'Xem hồ sơ thí sinh',
            'student' => $student
        ]);
    }

    /** Sở GD&ĐT tra cứu danh sách hồ sơ trong phạm vi quản lý toàn tỉnh. */
    public function soSearch() {
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        $pThiSinh = new MThiSinh();
        $keyword = trim($_GET['keyword'] ?? '');
        $school = trim($_GET['school'] ?? '');
        $filter = [];
        if ($keyword !== '') $filter['Keyword'] = $keyword;
        if ($school !== '') $filter['MaTruongTHCS'] = $school;
        $this->render('so_search', [
            'title' => 'Tra cứu hồ sơ thí sinh',
            'candidates' => $pThiSinh->all($filter),
            'keyword' => $keyword,
            'school' => $school
        ]);
    }

    /** Sở GD&ĐT chỉ xem chi tiết; không có thao tác cập nhật/xóa tại màn hình này. */
    public function soView() {
        $this->requireAuth(['SoGDDT', 'Admin']);
        $id = trim($_GET['id'] ?? '');
        if ($id === '') { http_response_code(400); echo 'Thiếu mã thí sinh.'; exit; }
        $pThiSinh = new MThiSinh();
        $student = $pThiSinh->find($id);
        if (!$student) { http_response_code(404); echo 'Không tìm thấy hồ sơ thí sinh.'; exit; }
        $this->render('so_view', ['title' => 'Chi tiết hồ sơ thí sinh', 'student' => $student]);
    }

    public function profileRequests() {
        $student=$this->getStudent();$p=new MYeuCauHoSo();
        $this->render('profile_requests',[
            'title'=>'Chỉnh sửa hồ sơ',
            'student'=>$student,
            'profileFields'=>$p->fields(),
            'profileRequests'=>$p->all($student['MaThiSinh'])
        ]);
    }

    public function requestProfileChange() {
        $student = $this->getStudent();
        $p = new MYeuCauHoSo();

        $field = isset($_POST['field']) && is_string($_POST['field']) ? trim($_POST['field']) : '';
        $newValue = isset($_POST['new_value']) && is_string($_POST['new_value']) ? trim($_POST['new_value']) : '';
        $reason = isset($_POST['reason']) && is_string($_POST['reason']) ? trim($_POST['reason']) : '';
        $actor = $_SESSION['user']['MaTaiKhoan'] ?? '';

        $ok = $p->send($student['MaThiSinh'], $field, $newValue, $reason, $actor);
        $message = $ok
            ? 'Đề nghị chỉnh sửa đã được ghi nhận và đang chờ xem xét. Hồ sơ chính thức chưa bị thay đổi.'
            : ($p->getLastError() ?: 'Không thể ghi nhận đề nghị chỉnh sửa. Vui lòng kiểm tra lại thông tin.');

        $this->setFlash($ok ? 'success' : 'danger', $message);
        $this->redirect('thisinh', 'profileRequests');
    }

    public function preferences() {
        $pNguyenVong = new MNguyenVong();
        $pDonVi = new MDonVi();
        $student = $this->getStudent();
        $wishes = $student ? $pNguyenVong->getByCandidateId($student['MaThiSinh']) : [];
        $schools = $pDonVi->getActiveByLoai('THPT');

        $period=new MThoiHan();
        $this->render('preferences', [
            'registrationOpen'=>$period->isOpen('HAN-NV'),
            'title' => 'Đăng Ký & Điều Chỉnh Nguyện Vọng',
            'student' => $student,
            'wishes' => $wishes,
            'schools' => $schools
        ]);
    }

    public function savePreferences() {
        $pNguyenVong = new MNguyenVong();
        $student = $this->getStudent();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $student) {
            $wishes = [
                ['order' => 1, 'schoolId' => trim($_POST['nv1'] ?? ''), 'type' => 'Thuong'],
                ['order' => 2, 'schoolId' => trim($_POST['nv2'] ?? ''), 'type' => 'Thuong'],
                ['order' => 3, 'schoolId' => trim($_POST['nv3'] ?? ''), 'type' => 'Thuong']
            ];

            $res = $pNguyenVong->saveWishes($student['MaThiSinh'], $wishes, ($_POST['participate'] ?? '1') === '1');
            if ($res['success']) {
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('thisinh', 'preferences');
    }

    public function scores() {
        $pBaiThi = new MBaiThi();
        $student = $this->getStudent();
        $scores = $student ? $pBaiThi->getScoresBySBD($student['SoBaoDanh']) : [];

        $this->render('scores', [
            'title' => 'Tra Cứu Kết Quả Điểm Thi',
            'student' => $student,
            'scores' => $scores
        ]);
    }

    public function admission() {
        $pXetTuyen = new MXetTuyen();
        $student = $this->getStudent();
        $admission = $student ? $pXetTuyen->getResultByCandidateId($student['MaThiSinh']) : null;
        $period = new MThoiHan();

        $this->render('admission', [
            'title' => 'Kết Quả Trúng Tuyển & Xác Nhận Nhập Học',
            'student' => $student,
            'admission' => $admission,
            'enrollmentOpen' => $period->isOpen('HAN-NHAPHOC')
        ]);
    }

    /**
     * Bước xem lại thông tin trước khi xác nhận (UC: Xác nhận nhập học).
     * GET chỉ hiển thị bản tóm tắt; không ghi dữ liệu.
     */
    public function enrollmentConfirm() {
        $student = $this->getStudent();
        $pXetTuyen = new MXetTuyen();
        $admission = $pXetTuyen->getResultByCandidateId($student['MaThiSinh']);
        $status = trim((string)($_GET['status'] ?? 'DaNhapHoc'));

        if (!$admission || !str_starts_with((string)($admission['KetQua'] ?? ''), 'TrungTuyen')) {
            $this->setFlash('danger', 'Bạn chưa có kết quả trúng tuyển đã công bố nên chưa thể xác nhận nhập học.');
            $this->redirect('thisinh', 'admission');
        }
        if (!empty($admission['TrangThaiXacNhan'])) {
            $this->setFlash('warning', 'Bạn đã gửi lựa chọn nhập học trước đó. Hệ thống không cho phép chọn lại.');
            $this->redirect('thisinh', 'admission');
        }
        if (!in_array($status, ['DaNhapHoc', 'KhongNhapHoc'], true)) {
            $this->setFlash('danger', 'Lựa chọn xác nhận không hợp lệ.');
            $this->redirect('thisinh', 'admission');
        }
        $this->render('admission_confirm', [
            'title' => 'Kiểm Tra Xác Nhận Nhập Học',
            'student' => $student,
            'admission' => $admission,
            'selectedStatus' => $status
        ]);
    }

    /**
     * POST: ghi nhận lựa chọn sau khi thí sinh đã xem và xác nhận lại.
     */
    public function confirmEnrollment() {
        $student = $this->getStudent();
        $pXetTuyen = new MXetTuyen();
        $admission = $pXetTuyen->getResultByCandidateId($student['MaThiSinh']);
        $status = trim((string)($_POST['status'] ?? ''));

        if (!$admission || !str_starts_with((string)($admission['KetQua'] ?? ''), 'TrungTuyen')
            || !in_array($status, ['DaNhapHoc', 'KhongNhapHoc'], true)) {
            $this->setFlash('danger', 'Không thể ghi nhận lựa chọn. Vui lòng kiểm tra lại kết quả trúng tuyển và lựa chọn của bạn.');
            $this->redirect('thisinh', 'admission');
        }
        if (!empty($admission['TrangThaiXacNhan'])) {
            $this->setFlash('warning', 'Lựa chọn của bạn đã được ghi nhận trước đó. Bạn không thể xác nhận lại.');
            $this->redirect('thisinh', 'admission');
        }

        $ok = $pXetTuyen->confirmEnrollment(
            $student['MaThiSinh'],
            $admission['MaKetQuaXetTuyen'],
            $status
        );

        $message = $ok
            ? ($status === 'DaNhapHoc'
                ? 'Xác nhận nhập học thành công. Hệ thống đã ghi nhận trạng thái Đã nhập học.'
                : 'Hệ thống đã ghi nhận lựa chọn Không nhập học.')
            : 'Không thể ghi nhận xác nhận nhập học. Vui lòng thử lại.';

        $this->setFlash($ok ? 'success' : 'danger', $message);
        $this->redirect('thisinh', 'admission');
    }

    public function appeal() {
        $pPhucKhao = new MPhucKhao();
        $pBaiThi = new MBaiThi();
        $student = $this->getStudent();
        $appeals = $student ? $pPhucKhao->getByCandidateId($student['MaThiSinh']) : [];
        $subjects = $pBaiThi->getAllSubjects();
        $scores = $student ? $pBaiThi->getScoresBySBD($student['SoBaoDanh']) : [];

        $this->render('appeal', [
            'title' => 'Đăng Ký & Theo Dõi Đơn Phúc Khảo',
            'student' => $student,
            'appeals' => $appeals,
            'subjects' => $subjects,
            'scores' => $scores
        ]);
    }

    public function appealHistory() {
        $pPhucKhao = new MPhucKhao();
        $student = $this->getStudent();
        $appeals = $student ? $pPhucKhao->getByCandidateId($student['MaThiSinh']) : [];

        $this->render('appeal_history', [
            'title' => 'Xem Lại Đơn Đăng Ký Phúc Khảo',
            'student' => $student,
            'appeals' => $appeals
        ]);
    }

    public function sendAppeal() {
        $pPhucKhao = new MPhucKhao();
        $student = $this->getStudent();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $student) {
            $subject = trim($_POST['subject'] ?? 'TOAN');
            $currentScore = floatval($_POST['current_score'] ?? 0.0);
            $reason = trim($_POST['reason'] ?? '');

            $data = [
                'MaPhucKhao' => 'PK-' . strtoupper(substr(uniqid(), -6)),
                'MaThiSinh' => $student['MaThiSinh'],
                'MaMonThi' => $subject,
                'DiemTruocPhucKhao' => $currentScore,
                'GhiChu' => $reason
            ];

            if ($pPhucKhao->create($data)) {
                $this->setFlash('success', 'Đã nộp đơn phúc khảo môn ' . $subject . ' thành công!');
            } else {
                $this->setFlash('danger', 'Không nộp được: môn chưa công bố, đã có đơn hoặc ngoài thời hạn phúc khảo.');
            }
        }
        $this->redirect('thisinh', 'appeal');
    }
}
