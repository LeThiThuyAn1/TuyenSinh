<?php
/**
 * CONTROLLER: PHÂN HỆ TRƯỜNG THPT (ThptController)
 */
require_once("Model/mDonVi.php");
require_once("Model/mXetTuyen.php");
require_once("Model/mChiTieu.php");
require_once("Model/mThoiHan.php");
require_once("Model/mThiSinh.php");

class CThpt extends CBase {
    public function __construct() {
        $this->folder = 'thpt';
    }

    public function index() {
        $pXetTuyen = new MXetTuyen();
        $pDonVi = new MDonVi();
        $user = $this->requireAuth(['THPT', 'Admin']);
        $schoolId = $this->schoolScope($user, $_GET['school_id'] ?? '');
        $results = $pXetTuyen->getAllResults(['MaTruong' => $schoolId,'PublishedOnly'=>true]);
        $schoolInfo = $pDonVi->getByLoai('THPT');
        if ($user['VaiTro'] !== 'Admin') $schoolInfo = array_values(array_filter($schoolInfo, function ($school) use ($schoolId) { return $school['MaDonVi'] === $schoolId; }));

        $importResult = $_SESSION['import_candidates_result_thpt'] ?? null;
        unset($_SESSION['import_candidates_result_thpt']);

        $this->render('index', [
            'importResult' => $importResult,
            'importSchools' => $pDonVi->all(),
            'title' => 'Trường THPT - Tra Cứu Kết Quả Tuyển Sinh',
            'results' => $results,
            'schools' => $schoolInfo,
            'currentSchool' => $schoolId
        ]);
    }

    public function results() {
        $pXetTuyen = new MXetTuyen();
        $pDonVi = new MDonVi();
        $user = $this->requireAuth(['THPT', 'Admin']);
        $schoolId = $this->schoolScope($user, $_GET['school_id'] ?? '');
        $results = $pXetTuyen->getAllResults(['MaTruong' => $schoolId, 'KetQua' => 'TrungTuyen','PublishedOnly'=>true]);
        $schools = $pDonVi->getByLoai('THPT');
        if ($user['VaiTro'] !== 'Admin') $schools = array_values(array_filter($schools, function ($school) use ($schoolId) { return $school['MaDonVi'] === $schoolId; }));

        $this->render('results', [
            'title' => 'Danh Sách Thí Sinh Trúng Tuyển Vào Trường',
            'results' => $results,
            'schools' => $schools,
            'currentSchool' => $schoolId
        ]);
    }

    public function supplementary() {
        $pDonVi = new MDonVi();
        $pXetTuyen = new MXetTuyen();
        $pThoiHan = new MThoiHan();
        $user = $this->requireAuth(['THPT', 'Admin']);
        $schoolId = $this->schoolScope($user, $_GET['school_id'] ?? '');
        $schools = $pDonVi->getByLoai('THPT');
        if ($user['VaiTro'] !== 'Admin') {
            $schools = array_values(array_filter($schools, function ($school) use ($schoolId) {
                return $school['MaDonVi'] === $schoolId;
            }));
        }

        $overview = $pXetTuyen->getSupplementaryOverview($schoolId);
        $supplementaryResults = $pXetTuyen->getAllResults(['MaTruong' => $schoolId, 'KetQua' => 'TrungTuyenBoSung']);
        $this->render('supplementary', [
            'title' => 'Xét Tuyển Bổ Sung Vào Lớp 10',
            'schools' => $schools,
            'currentSchool' => $schoolId,
            'overview' => $overview,
            'supplementaryResults' => $supplementaryResults,
            'supplementaryOpen' => $pThoiHan->supplementaryOpen()
        ]);
    }

    public function runSupplementary() {
        $pXetTuyen = new MXetTuyen();
        $user = $this->requireAuth(['THPT', 'Admin']);
        $schoolId = $this->schoolScope($user, $_POST['school_id'] ?? '');

        $result = $pXetTuyen->runSupplementarySelection($schoolId, $user['MaTaiKhoan']);
        if (!empty($result['success'])) {
            $this->setFlash('success', $result['message']);
        } else {
            $this->setFlash('danger', $result['message'] ?? 'Không thể xử lý kết quả xét tuyển bổ sung. Vui lòng thử lại.');
        }
        $this->redirect('thpt', 'supplementary', ['school_id' => $schoolId]);
    }

    public function importCandidates() {
        $this->requireAuth(['THPT', 'Admin']);
        require_once("Controller/cCandidateImport.php");
        $p = new CCandidateImport();
        $p->upload('thpt');
    }

    public function downloadCandidateTemplate() {
        $this->requireAuth(['THPT', 'Admin']);
        require_once("Controller/cCandidateImport.php");
        $p = new CCandidateImport();
        $p->downloadTemplate();
    }
}
