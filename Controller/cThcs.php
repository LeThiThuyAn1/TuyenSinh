<?php
/**
 * CONTROLLER: PHÂN HỆ TRƯỜNG THCS (ThcsController)
 */
require_once("Model/mThiSinh.php");
require_once("Model/mDonVi.php");
require_once("Model/mNhatKy.php");
require_once("Model/mYeuCauHoSo.php");
require_once("Model/mNhapHoSo.php");

class CThcs extends CBase {
    public function __construct() {
        $this->folder = 'thcs';
    }

    public function index() {
        $pThiSinh = new MThiSinh();
        $pDonVi = new MDonVi();
        $user = $this->requireAuth(['THCS', 'Admin']);
        $scope = $this->scope($user);
        $candidateFilter = [];
        if ($user['VaiTro'] !== 'Admin') {
            if (!$scope['unit']) {
                $this->forbidden();
            }
            $candidateFilter['MaTruongTHCS'] = $scope['unit'];
        }

        // Tìm kiếm và phân trang, mỗi trang 20 hồ sơ.
        $candidateFilter['Keyword'] = trim($_GET['q'] ?? '');
        $candidateTotal = $pThiSinh->countCandidates($candidateFilter);
        $candidatePages = max(1, (int)ceil($candidateTotal / 20));
        $candidatePage = max(1, min((int)($_GET['page'] ?? 1), $candidatePages));
        $candidateFilter['Page'] = $candidatePage;
        $candidates = $pThiSinh->all($candidateFilter);
        $thcsSchools = $pDonVi->getByLoai('THCS');
        if ($user['VaiTro'] !== 'Admin') {
            $allowedSchools = [];
            foreach ($thcsSchools as $school) {
                if ($school['MaDonVi'] === $scope['unit']) {
                    $allowedSchools[] = $school;
                }
            }
            $thcsSchools = $allowedSchools;
        }

        $importResult = $_SESSION['import_candidates_result_thcs'] ?? null;
        unset($_SESSION['import_candidates_result_thcs']);

        $pYeuCau = new MYeuCauHoSo();
        // Chỉ lấy yêu cầu thuộc trường đang quản lý, giữ nguyên xử lý UC08.
        $requestUnit = null;
        if ($user['VaiTro'] !== 'Admin') {
            $requestUnit = $scope['unit'];
        }
        $profileRequests = $pYeuCau->all(null, $requestUnit);
        $pendingProfileRequests = 0;
        foreach ($profileRequests as $request) {
            if ($request['TrangThai'] === 'ChoDuyet') {
                $pendingProfileRequests++;
            }
        }
        $this->render('index', [
            'profileRequests' => $profileRequests,
            'pendingProfileRequests' => $pendingProfileRequests,
            'profileFields' => $pYeuCau->fields(),
            'importResult' => $importResult,
            'importSchools' => $pDonVi->all(),
            'title' => 'Quản Lý Hồ Sơ Thí Sinh Lớp 9',
            'candidateTotal'=>$candidateTotal,'candidatePage'=>$candidatePage,'candidatePages'=>$candidatePages,
            'candidates' => $candidates,
            'thcsSchools' => $thcsSchools
        ]);
    }

    public function decideProfileRequest() {
        $user=$this->requireAuth(['THCS','Admin']);$p=new MYeuCauHoSo();
        $ok=$p->decide($_POST['request_id']??'',$_POST['decision']??'',$user);
        $this->setFlash($ok?'success':'danger',$ok?'Đã xử lý yêu cầu.':'Không xử lý được: yêu cầu không hợp lệ, hồ sơ đã đổi hoặc ngoài phạm vi.');
        $this->redirect('thcs');
    }

    public function createCandidate() {
        $pThiSinh = new MThiSinh();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['THCS', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tsId = 'TS-' . strtoupper(substr(uniqid(), -4));
            $sbd = trim($_POST['sbd'] ?? '');
            
            $tsData = [
                'MaThiSinh' => $tsId,
                'HoTen' => trim($_POST['fullname'] ?? ''),
                'NgaySinh' => trim($_POST['dob'] ?? ''),
                'GioiTinh' => trim($_POST['gender'] ?? 'Nam'),
                'CCCD' => trim($_POST['cccd'] ?? ''),
                'DiaChi' => trim($_POST['address'] ?? ''),
                'Email' => trim($_POST['email'] ?? ''),
                'Sdt' => trim($_POST['phone'] ?? '')
            ];

            $hsData = [
                'MaHoSo' => 'HS-' . $tsId,
                'MaTruongTHCS' => trim($_POST['thcs_id'] ?? ''),
                'LopHoc' => trim($_POST['class_name'] ?? ''),
                'SoBaoDanh' => $sbd,
                'DangKyDuThi' => true,
                'HinhThucDangKy' => 'DuThi',
                'DiemUuTien' => trim($_POST['priority_score'] ?? '0'),
                'DiemTrungBinhLop9' => trim($_POST['gpa9'] ?? '')
            ];

            $this->requireCandidateScope($user, $hsData);
            $error = $this->validateProfile($tsData, $hsData);
            if ($error !== '') {
                $this->setFlash('danger', $error);
                $this->redirect('thcs', 'index');
            }
            if ($pThiSinh->create($tsData, $hsData)) {
                $pNhatKy->log('ThemHoSoThiSinh', $user['MaTaiKhoan'], 'ThiSinh', $tsId, null, $tsData, 'Thêm mới thí sinh');
                $this->setFlash('success', 'Thêm hồ sơ thí sinh ' . $tsData['HoTen'] . ' (SBD: ' . $sbd . ') thành công!');
            } else {
                $this->setFlash('danger', 'Lỗi tạo hồ sơ: CCCD hoặc SBD đã tồn tại trong hệ thống.');
            }
        }
        $this->redirect('thcs', 'index');
    }

    // Xem hồ sơ trước khi chỉnh sửa; chỉ trường quản lý mới được xem.
    public function viewCandidate() {
        $user = $this->requireAuth(['THCS', 'Admin']);
        $id = trim($_GET['id'] ?? '');
        $student = (new MThiSinh())->find($id);
        $this->requireCandidateScope($user, $student);
        if (!$student) {
            $this->setFlash('warning', 'Không tìm thấy hồ sơ thí sinh.');
            $this->redirect('thcs', 'index');
        }
        $this->render('candidate', ['title'=>'Chi tiết hồ sơ thí sinh', 'student'=>$student]);
    }

    private function validateProfile($tsData, $hsData) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tsData['NgaySinh'])) {
            return 'Ngày sinh không hợp lệ.';
        }
        if ($hsData['DiemTrungBinhLop9'] === '') {
            return 'Vui lòng nhập điểm trung bình lớp 9.';
        }
        $data = array_merge($tsData, $hsData);
        $schools = [];
        foreach ((new MDonVi())->getByLoai('THCS') as $school) {
            $schools[$school['MaDonVi']] = 'THCS';
        }
        if (!is_numeric($data['DiemUuTien']) || $data['DiemUuTien'] < 0 || $data['DiemUuTien'] > 5) {
            return 'DiemUuTien phải từ 0 đến 5';
        }
        $data['DiemUuTien'] = '0'; // Các trường còn lại dùng bộ kiểm tra hồ sơ có sẵn.
        $validator = new MNhapHoSo();
        return $validator->validate($data, $schools);
    }

    public function editCandidate() {
        $pThiSinh = new MThiSinh();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['THCS', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = trim($_POST['candidate_id'] ?? '');
            $old = $pThiSinh->find($id);
            $this->requireCandidateScope($user, $old);
            if (!$old) {
                $this->forbidden();
            }
            $tsData = [
                'HoTen' => trim($_POST['fullname'] ?? ''),
                'NgaySinh' => trim($_POST['dob'] ?? ''),
                'GioiTinh' => trim($_POST['gender'] ?? 'Nam'),
                'CCCD' => trim($_POST['cccd'] ?? ''),
                'DiaChi' => trim($_POST['address'] ?? ''),
                'Email' => trim($_POST['email'] ?? ''),
                'Sdt' => trim($_POST['phone'] ?? '')
            ];

            $hsData = [
                'LopHoc' => trim($_POST['class_name'] ?? ''),
                'DiemUuTien' => trim($_POST['priority_score'] ?? '0'),
                'DiemTrungBinhLop9' => trim($_POST['gpa9'] ?? '')
            ];

            $error = $this->validateProfile($tsData, array_merge($hsData, [
                'MaTruongTHCS'=>$old['MaTruongTHCS'], 'SoBaoDanh'=>$old['SoBaoDanh']
            ]));
            if ($error !== '') {
                $this->setFlash('danger', $error);
                $this->redirect('thcs', 'viewCandidate', ['id'=>$id]);
            }
            if ($pThiSinh->update($id, $tsData, $hsData)) {
                $pNhatKy->log('CapNhatHoSoThiSinh', $user['MaTaiKhoan'], 'ThiSinh', $id, null, $tsData, 'Cập nhật hồ sơ');
                $this->setFlash('success', 'Cập nhật hồ sơ thí sinh thành công.');
            } else {
                $this->setFlash('danger', 'Lỗi cập nhật hồ sơ.');
                $this->redirect('thcs', 'viewCandidate', ['id'=>$id]);
            }
        }
        $this->redirect('thcs', 'index');
    }

    public function deleteCandidate() {
        $pThiSinh = new MThiSinh();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['THCS', 'Admin']);
        $id = trim($_POST['id'] ?? '');
        if ($id !== '') {
            $this->requireCandidateScope($user, $pThiSinh->find($id));
            if ($pThiSinh->delete($id)) {
                $pNhatKy->log('XoaHoSoThiSinh', $user['MaTaiKhoan'], 'ThiSinh', $id, null, null, 'Xóa thí sinh');
                $this->setFlash('success', 'Đã xóa hồ sơ thí sinh.');
            } else {
                $this->setFlash('danger', 'Không thể xóa hồ sơ đã phát sinh nguyện vọng, bài thi, yêu cầu chỉnh sửa hoặc kết quả.');
            }
        }
        $this->redirect('thcs', 'index');
    }
    public function importCandidates() {
        $this->requireAuth(['THCS', 'Admin']);
        require_once("Controller/cCandidateImport.php");
        $p = new CCandidateImport();
        $p->upload('thcs');
    }

    public function downloadCandidateTemplate() {
        $this->requireAuth(['THCS', 'Admin']);
        require_once("Controller/cCandidateImport.php");
        $p = new CCandidateImport();
        $p->downloadTemplate('thcs');
    }
}
