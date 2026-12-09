<?php
/**
 * CONTROLLER: PHÂN HỆ SỞ GIÁO DỤC VÀ ĐÀO TẠO (SoGddtController)
 */
require_once("Model/mDonVi.php");
require_once("Model/mNguyenVong.php");
require_once("Model/mCoiThi.php");
require_once("Model/mChamThi.php");
require_once("Model/mCanBo.php");
require_once("Model/mBaiThi.php");
require_once("Model/mXetTuyen.php");
require_once("Model/mChiTieu.php");
require_once("Model/mThiSinh.php");
require_once("Model/mNhatKy.php");
require_once("Model/mNhapExcel.php");
require_once("Model/mThoiHan.php");
require_once("Model/mDemo.php");

class CSoGddt extends CBase {
    public function __construct() {
        $this->folder = 'sogddt';
    }

    public function index() {
        $pCoiThi = new MCoiThi();
        $pThiSinh = new MThiSinh();
        $pXetTuyen = new MXetTuyen();
        $pDemo = new MDemo();
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        $sites = $pCoiThi->getAllSites();
        $councils = $pCoiThi->getAllCouncils();
        $candidates = $pThiSinh->all();
        $results = $pXetTuyen->getAllResults();

        $this->render('index', [
            'title' => 'Sở GD&ĐT - Tổng Quan Quản Lý Tuyển Sinh 10',
            'siteCount' => count($sites),
            'councilCount' => count($councils),
            'candidateCount' => count($candidates),
            'admittedCount' => count(array_filter($results, fn($r) => str_starts_with($r['KetQua'], 'TrungTuyen'))),
            'demoStatus' => $pDemo->getDemoStatus()
        ]);
    }

    public function demoReset() {
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        $mode = trim((string)($_POST['reset_mode'] ?? 'workflow'));
        $returnTo = trim((string)($_POST['return_to'] ?? 'index'));
        $pDemo = new MDemo();
        $res = $mode === 'full_restore'
            ? $pDemo->restoreFullDatabase($user['MaTaiKhoan'])
            : $pDemo->resetWorkflows($user['MaTaiKhoan'], $mode);
        $this->setFlash($res['success'] ? 'success' : 'danger', $res['message']);
        $this->redirect('sogddt', in_array($returnTo, ['index', 'admission'], true) ? $returnTo : 'index');
    }

    public function councils() {
        $this->requireAuth(['SoGDDT', 'Admin']);
        $pCoiThi = new MCoiThi();
        $pCanBo = new MCanBo();
        $sites = $pCoiThi->getAllSites();
        $councils = $pCoiThi->getAllCouncils();
        $rooms = $pCoiThi->getAllRooms();
        $selectedSite = null;
        $siteCandidates = [];
        $siteId = $_GET['site_id'] ?? '';
        foreach ($sites as $site) {
            if ($site['MaDiemThi'] === $siteId) {
                $selectedSite = $site;
                $siteCandidates = $pCoiThi->getSiteCandidates($siteId);
                break;
            }
        }
        $officers = [];
        $allOfficers = $pCanBo->getAllStaff();
        foreach ($allOfficers as $officer) {
            if ($officer['TrangThai'] !== 'KhongHoatDong') {
                $officers[] = $officer;
            }
        }
        $this->render('councils', [
            'title' => 'Thành lập điểm thi & hội đồng thi',
            'sites' => $sites,
            'siteSchools' => $pCoiThi->getSchoolsForSite(),
            'selectedSite' => $selectedSite,
            'siteCandidates' => $siteCandidates,
            'councils' => $councils,
            'rooms' => $rooms,
            'gradingOfficers' => $officers,
            'allOfficers' => $allOfficers,
            'councilMembers' => $pCoiThi->councilMembers()
        ]);
    }

    private function createExamData($kind) {
        $user=$this->requireAuth(['SoGDDT','Admin']);$p=new MNhapExcel();$format=$p->formats()[$kind];$data=[];
        foreach($format['headers']as$field) {$data[$field]=trim($_POST[$field]??'');if(str_starts_with($field,'ThoiGian') && str_contains($data[$field],'T')) {$data[$field]=str_replace('T',' ',$data[$field]);if(strlen($data[$field])===16)$data[$field].=':00';}}
        try {$p->save($kind,$data,$user['MaTaiKhoan']);$this->setFlash('success','Đã thêm '.$format['title'].'.');}
        catch(Exception $e){$this->setFlash('danger',$e instanceof PDOException?'Mã bị trùng hoặc dữ liệu không lưu được.':$e->getMessage());}
        $this->redirect('sogddt','councils');
    }
    // Giao diện riêng để xem và cập nhật thời hạn tuyển sinh.
    public function periods() {
        $this->requireAuth(['SoGDDT', 'Admin']);
        $pThoiHan = new MThoiHan();
        $pCoiThi = new MCoiThi();
        $pBaiThi = new MBaiThi();
        $this->render('periods', [
            'title' => 'Thiết lập kỳ tuyển sinh',
            'cycles' => $pThoiHan->getCycles(),
            'periods' => $pThoiHan->all(),
            'schedules' => $pCoiThi->getAllSchedules(),
            'subjects' => $pBaiThi->getAllSubjects(),
            'usedSchedules' => $pThoiHan->usedSchedules()
        ]);
    }

    public function updatePeriod() {
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        $pThoiHan = new MThoiHan();
        $ok = $pThoiHan->update($_POST['period_id'] ?? '', $_POST['start'] ?? '',
            $_POST['end'] ?? '', $_POST['status'] ?? '', $user['MaTaiKhoan']);
        if ($ok) {
            $this->setFlash('success', 'Đã lưu thời hạn.');
        } else {
            $this->setFlash('danger', 'Ngày bắt đầu/kết thúc hoặc trạng thái không hợp lệ.');
        }
        $this->redirect('sogddt', 'periods');
    }

    public function saveSchedule() {
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        $p = new MNhapExcel();
        $data = [];
        foreach ($p->formats()['schedules']['headers'] as $field) {
            $data[$field] = trim($_POST[$field] ?? '');
        }
        try {
            if (($_POST['mode'] ?? '') === 'edit') {
                $pThoiHan = new MThoiHan();
                $pThoiHan->changeSchedule($data['MaLichThi'], $data, $user['MaTaiKhoan'], trim($_POST['LyDo'] ?? ''));
                $this->setFlash('success', 'Đã cập nhật lịch thi.');
            } else {
                $p->save('schedules', $data, $user['MaTaiKhoan']);
                $this->setFlash('success', 'Đã thêm lịch thi.');
            }
        } catch (Exception $e) {
            $message = $e->getMessage();
            if ($e instanceof PDOException) {
                $message = 'Mã bị trùng hoặc dữ liệu không lưu được.';
            }
            $this->setFlash('danger', $message);
        }
        $this->redirect('sogddt', 'periods', ['tab' => 'schedules']);
    }

    public function deleteSchedule() {
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        try {
            $pThoiHan = new MThoiHan();
            $pThoiHan->changeSchedule($_POST['MaLichThi'] ?? '', null, $user['MaTaiKhoan']);
            $this->setFlash('success', 'Đã xóa lịch thi.');
        } catch (Exception $e) {
            $message = $e->getMessage();
            if ($e instanceof PDOException) {
                $message = 'Không thể xóa lịch thi.';
            }
            $this->setFlash('danger', $message);
        }
        $this->redirect('sogddt', 'periods', ['tab' => 'schedules']);
    }

    public function createSite() {
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->redirect('sogddt', 'councils', ['tab'=>'sites']);
            return;
        }
        try {
            $count = (new MCoiThi())->createSiteFromSchools(
                trim((string)($_POST['MaDiemThi'] ?? '')),
                trim((string)($_POST['TruongToChuc'] ?? '')),
                json_decode((string)($_POST['TruongPhanBo'] ?? '[]'), true), $_POST['SoPhongThi'] ?? '',
                $_POST['SucChua'] ?? '', $user['MaTaiKhoan']);
            $this->setFlash('success', 'Đã tạo điểm thi, phòng thi và phân bổ '.$count.' thí sinh.');
        } catch (Exception $e) {
            $this->setFlash('danger', $e instanceof PDOException ? 'Mã bị trùng hoặc dữ liệu không lưu được.' : $e->getMessage());
        }
        $this->redirect('sogddt', 'councils', ['tab'=>'sites']);
    }
    public function createCouncil() {
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        $pNhapExcel = new MNhapExcel();
        $format = $pNhapExcel->formats()['councils'];
        $data = [];
        foreach ($format['headers'] as $field) {
            $data[$field] = trim($_POST[$field] ?? '');
        }
        foreach (['ThoiGianBatDau', 'ThoiGianKetThuc'] as $field) {
            $data[$field] = str_replace('T', ' ', $data[$field]);
            if (strlen($data[$field]) === 16) {
                $data[$field] .= ':00';
            }
        }
        try {
            $pNhapExcel->save('councils', $data, $user['MaTaiKhoan']);
            $this->setFlash('success', 'Đã thêm hội đồng thi.');
            $this->redirect('sogddt', 'councils', ['tab'=>'councils', 'council_id'=>$data['MaHoiDong']]);
        } catch (Exception $e) {
            $message = $e->getMessage();
            if ($e instanceof PDOException) {
                $message = 'Mã bị trùng hoặc dữ liệu không lưu được.';
            }
            $this->setFlash('danger', $message);
        }
        $this->redirect('sogddt', 'councils', ['tab'=>'councils']);
    }
    public function createRoom() {$this->createExamData('rooms');}

    public function finalizeCouncil() {
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        $pCoiThi = new MCoiThi();
        $id = $_POST['council_id'] ?? '';
        if ($pCoiThi->finalizeCouncil($id, $user['MaTaiKhoan'])) {
            $this->setFlash('success', 'Đã xác nhận thành lập hội đồng.');
        } else {
            $this->setFlash('danger', 'Hội đồng phải có đủ Chủ tịch, Phó chủ tịch, Thư ký và thời gian hợp lệ.');
        }
        $this->redirect('sogddt', 'councils', ['tab'=>'councils', 'council_id'=>$id]);
    }

    public function cancelDraftCouncil() {
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        $pCoiThi = new MCoiThi();
        $id = $_POST['council_id'] ?? '';
        if ($pCoiThi->cancelDraftCouncil($id, $user['MaTaiKhoan'])) {
            $this->setFlash('success', 'Đã hủy hội đồng đang chuẩn bị.');
            $this->redirect('sogddt', 'councils', ['tab'=>'councils']);
        }
        $this->setFlash('danger', 'Chỉ hủy được hội đồng chưa xác nhận, chưa có thành viên và chưa có phân công coi thi liên quan.');
        $this->redirect('sogddt', 'councils', ['tab'=>'councils', 'council_id'=>$id]);
    }

    // Phân công chấm thi thuộc UC14, không thực hiện tại màn hình của Sở.
    public function assignGrading() {
        $this->requireAuth(['SoGDDT', 'Admin']);
        $this->setFlash('danger', 'Phân công chấm thi thuộc Thư ký Hội đồng chấm thi.');
        $this->redirect('sogddt', 'councils', ['tab'=>'councils']);
    }

    public function cancelGrading() {
        $this->assignGrading();
    }

    public function addCouncilMember() {
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        $pCoiThi = new MCoiThi();
        $id = $_POST['council_id'] ?? '';
        $officer = $_POST['officer_id'] ?? '';
        $role = $_POST['member_role'] ?? '';
        if ($pCoiThi->addCouncilMember($id, $officer, $role, $user['MaTaiKhoan'])) {
            $this->setFlash('success', 'Đã thêm thành viên.');
        } else {
            $this->setFlash('danger', 'Không thêm được: kiểm tra vai trò tài khoản của Thư ký, trạng thái cán bộ, thành viên trùng hoặc lịch hội đồng trùng.');
        }
        $this->redirect('sogddt', 'councils', ['tab'=>'councils', 'council_id'=>$id]);
    }

    public function removeCouncilMember() {
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        $pCoiThi = new MCoiThi();
        $id = $_POST['id'] ?? '';
        $councilId = $_POST['council_id'] ?? '';
        if ($pCoiThi->removeCouncilMember($id, $user['MaTaiKhoan'])) {
            $this->setFlash('success', 'Đã thu hồi thành viên.');
        } else {
            $this->setFlash('danger', 'Không thu hồi được thành viên.');
        }
        $this->redirect('sogddt', 'councils', ['tab'=>'councils', 'council_id'=>$councilId]);
    }

    public function phach() {
        $pBaiThi = new MBaiThi();
        $this->requireAuth(['SoGDDT', 'Admin']);
        $sites = $pBaiThi->getExamSitesForPhach();
        $selectedSite = trim($_GET['diem_thi'] ?? '');
        $selectedSubject = trim($_GET['mon_thi'] ?? '');

        $subjects = [];
        $siteInfo = null;
        if ($selectedSite !== '') {
            foreach ($sites as $st) {
                if ($st['MaDiemThi'] === $selectedSite) {
                    $siteInfo = $st;
                    break;
                }
            }
            if ($siteInfo) {
                $subjects = $pBaiThi->getSubjectsBySiteForPhach($selectedSite);
            }
        }

        $lastPhachResult = $_SESSION['last_phach_codes'] ?? null;
        if (isset($_SESSION['last_phach_codes'])) {
            unset($_SESSION['last_phach_codes']);
        }

        $this->render('phach', [
            'title' => 'Quản Lý Phách Bài Thi',
            'sites' => $sites,
            'selectedSite' => $selectedSite,
            'siteInfo' => $siteInfo,
            'subjects' => $subjects,
            'selectedSubject' => $selectedSubject,
            'lastPhachResult' => $lastPhachResult
        ]);
    }

    public function assignPhach() {
        $pBaiThi = new MBaiThi();
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $diemThi = trim($_POST['diem_thi'] ?? '');
            $monThi = trim($_POST['mon_thi'] ?? '');

            $res = $pBaiThi->assignPhachForSubject($diemThi, $monThi, $user['MaTaiKhoan']);
            if ($res['success']) {
                $_SESSION['last_phach_codes'] = [
                    'diem_thi' => $diemThi,
                    'mon_thi' => $monThi,
                    'codes' => $res['codes']
                ];
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
            header('Location: index.php?controller=sogddt&action=phach&diem_thi=' . urlencode($diemThi) . '&mon_thi=' . urlencode($monThi));
            exit;
        }
        $this->redirect('sogddt', 'phach');
    }

    public function printPhach() {
        $pBaiThi = new MBaiThi();
        $this->requireAuth(['SoGDDT', 'Admin']);
        $diemThi = trim($_GET['diem_thi'] ?? '');
        $monThi = trim($_GET['mon_thi'] ?? '');

        if ($diemThi === '' || $monThi === '') {
            $this->setFlash('danger', 'Vui lòng chọn điểm thi và môn thi đã cấp phách để in danh sách.');
            $this->redirect('sogddt', 'phach');
        }

        $sites = $pBaiThi->getExamSitesForPhach();
        $siteInfo = null;
        foreach ($sites as $st) {
            if ($st['MaDiemThi'] === $diemThi) {
                $siteInfo = $st;
                break;
            }
        }

        $handoverList = $pBaiThi->getPhachHandoverList($diemThi, $monThi);
        if (empty($handoverList)) {
            $this->setFlash('danger', 'Môn thi này chưa có bài thi nào được cấp mã phách tại điểm thi đã chọn.');
            header('Location: index.php?controller=sogddt&action=phach&diem_thi=' . urlencode($diemThi));
            exit;
        }

        $this->render('print_phach', [
            'title' => 'In Phiếu Bàn Giao Bài Thi (Danh Sách Phách)',
            'siteInfo' => $siteInfo,
            'monThi' => $monThi,
            'tenMonThi' => $handoverList[0]['TenMonThi'],
            'handoverList' => $handoverList
        ]);
    }

    public function admission() {
        $this->requireAuth(['SoGDDT', 'Admin']);
        $pXetTuyen = new MXetTuyen();
        $pChiTieu = new MChiTieu();
        $pDonVi = new MDonVi();
        $pNguyenVong = new MNguyenVong();
        $schools = $pDonVi->getByLoai('THPT');

        // Mỗi tab có bộ lọc riêng, không ảnh hưởng dữ liệu xét tuyển.
        $tab = $this->admissionInput('tab');
        if (!in_array($tab, ['register', 'cutoff', 'result'], true)) {
            $tab = 'register';
        }
        $schoolId = $this->admissionInput('school_id');
        $wishOrder = $this->admissionInput('wish_order');
        $wishSearch = $this->admissionInput('wish_search');
        $cutoffSearch = $this->admissionInput('cutoff_search');
        $resultSchool = $this->admissionInput('result_school');
        $resultSearch = $this->admissionInput('result_search');
        $resultStatus = $this->admissionInput('result_status');
        $approvalStatus = $this->admissionInput('approval_status');
        $publishStatus = $this->admissionInput('publish_status');
        if (!in_array($wishOrder, ['', '1', '2', '3'], true)) {
            $wishOrder = '';
        }
        if (!in_array($resultStatus, ['', 'TrungTuyen', 'TrungTuyenNV1', 'TrungTuyenNV2', 'TrungTuyenNV3', 'TrungTuyenBoSung', 'KhongTrungTuyen'], true)) {
            $resultStatus = '';
        }
        if (!in_array($approvalStatus, ['', 'ChoDuyet', 'DaDuyet'], true)) {
            $approvalStatus = '';
        }
        if (!in_array($publishStatus, ['', 'ChuaCongBo', 'DaCongBo'], true)) {
            $publishStatus = '';
        }
        $selectedSchool = null;
        if ($schoolId === '' && !empty($schools)) {
            $schoolId = $schools[0]['MaDonVi'];
        }
        foreach ($schools as $school) {
            if ($school['MaDonVi'] === $schoolId) {
                $selectedSchool = $school;
                break;
            }
        }
        $schoolWishes = [];
        $admissionCounts = [];
        $cutoffs = [];
        $results = [];
        $rows = [];
        $pageKey = 'wish_page';

        if ($tab === 'register') {
            if ($selectedSchool) {
                foreach ($pNguyenVong->getBySchool($schoolId, $wishOrder) as $wish) {
                    if ($this->admissionMatches($wish['SoBaoDanh'] ?? '', $wishSearch) ||
                        $this->admissionMatches($wish['HoTen'], $wishSearch)) {
                        $rows[] = $wish;
                    }
                }
            }
        } elseif ($tab === 'cutoff') {
            $pageKey = 'cutoff_page';
            $cutoffs = $pChiTieu->getAllDiemChuan();
            foreach ($pChiTieu->getAdmissionCounts() as $schoolCount) {
                if ($this->admissionMatches($schoolCount['TenDonVi'], $cutoffSearch)) {
                    $rows[] = $schoolCount;
                }
            }
        } else {
            $pageKey = 'result_page';
            // Tái sử dụng bộ lọc của Model; chỉ lọc danh sách hiển thị.
            $filter = ['MaTruong' => $resultSchool, 'KetQua' => $resultStatus];
            foreach ($pXetTuyen->getAllResults($filter) as $result) {
                // Trường tham chiếu của thí sinh không trúng tuyển không phải trường trúng tuyển.
                if ($resultSchool !== '' && !str_starts_with($result['KetQua'], 'TrungTuyen')) {
                    continue;
                }
                if ($approvalStatus !== '' && $result['TrangThaiDuyet'] !== $approvalStatus) {
                    continue;
                }
                if ($publishStatus !== '' && $result['TrangThaiCongBo'] !== $publishStatus) {
                    continue;
                }
                if ($this->admissionMatches($result['SoBaoDanh'] ?? '', $resultSearch) ||
                    $this->admissionMatches($result['HoTen'], $resultSearch)) {
                    $rows[] = $result;
                }
            }
        }

        // Phân trang sau khi lọc để tổng số và số trang luôn khớp.
        $pageSize = 20;
        $total = count($rows);
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = max(1, min((int) $this->admissionInput($pageKey), $pages));
        $offset = ($page - 1) * $pageSize;
        $pageRows = array_slice($rows, $offset, $pageSize);
        if ($tab === 'register') {
            $schoolWishes = $pageRows;
        } elseif ($tab === 'cutoff') {
            $admissionCounts = $pageRows;
        } else {
            $results = $pageRows;
        }
        $this->render('admission', [
            'admissionChecklist' => $pXetTuyen->admissionChecklist(),
            'title' => 'Xét tuyển tự động & Điểm chuẩn tuyển sinh',
            'tab' => $tab, 'pageKey' => $pageKey, 'page' => $page,
            'pages' => $pages, 'total' => $total, 'pageSize' => $pageSize,
            'schools' => $schools, 'schoolId' => $schoolId,
            'wishOrder' => $wishOrder, 'wishSearch' => $wishSearch,
            'selectedSchool' => $selectedSchool, 'schoolWishes' => $schoolWishes,
            'cutoffSearch' => $cutoffSearch, 'cutoffs' => $cutoffs,
            'admissionCounts' => $admissionCounts, 'results' => $results,
            'resultSchool' => $resultSchool, 'resultSearch' => $resultSearch,
            'resultStatus' => $resultStatus, 'approvalStatus' => $approvalStatus,
            'publishStatus' => $publishStatus
        ]);
    }

    private function admissionInput($key) {
        $value = $_GET[$key] ?? '';
        if (!is_string($value)) {
            return '';
        }
        return trim($value);
    }

    private function admissionMatches($value, $keyword) {
        if ($keyword === '') {
            return true;
        }
        if (function_exists('mb_stripos')) {
            return mb_stripos((string) $value, $keyword, 0, 'UTF-8') !== false;
        }
        return stripos((string) $value, $keyword) !== false;
    }

    public function runAdmission() {
        $pXetTuyen = new MXetTuyen();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        $res = $pXetTuyen->runAutomatedAdmission($user['MaTaiKhoan']);
        if ($res['success']) {
            $this->setFlash('success', 'Thuật toán xét tuyển đã chạy thành công! Tổng số thí sinh trúng tuyển: ' . $res['totalAdmitted']);
        } else {
            $this->setFlash('danger', $res['message']);
        }
        $this->redirect('sogddt', 'admission', ['tab' => 'result']);
    }

    public function approveAdmission() {
        $user = $this->requireAuth(['SoGDDT','Admin']);
        $pXetTuyen = new MXetTuyen();
        $ok = $pXetTuyen->approveResults($user['MaTaiKhoan']);
        if ($ok) {
            $this->setFlash('success', 'Đã duyệt kết quả. Có thể công bố.');
        } else {
            $this->setFlash('danger', 'Chưa có kết quả để duyệt.');
        }
        $this->redirect('sogddt', 'admission');
    }

    public function publish() {
        $pXetTuyen = new MXetTuyen();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        if ($pXetTuyen->publishResults($user['MaTaiKhoan'])) {
            $this->setFlash('success', 'Đã công bố điểm chuẩn và danh sách trúng tuyển đến tất cả thí sinh!');
        } else {
            $this->setFlash('danger', 'Không công bố được: cần duyệt toàn bộ kết quả trước.');
        }
        $this->redirect('sogddt', 'admission');
    }

    public function statistics() {
        $pBaiThi = new MBaiThi();
        $this->requireAuth(['SoGDDT', 'Admin']);

        $filters = [
            'school'    => trim($_GET['school'] ?? ''),
            'subject'   => trim($_GET['subject'] ?? ''),
            'region'    => trim($_GET['region'] ?? ''),
            'year'      => trim($_GET['year'] ?? ''),
            'min_score' => trim($_GET['min_score'] ?? ''),
            'max_score' => trim($_GET['max_score'] ?? '')
        ];

        $filterOptions = $pBaiThi->getScoreReportFilterOptions();
        if ($filterOptions === null) {
            $report = ['error' => true, 'message' => 'Lỗi truy xuất dữ liệu: Không thể tải danh mục tiêu chí lọc từ cơ sở dữ liệu.'];
            $filterOptions = ['schools' => [], 'subjects' => [], 'regions' => [], 'years' => []];
        } else {
            $report = $pBaiThi->getScoreReportData($filters);
        }

        $this->render('statistics', [
            'title' => 'Xem Báo Cáo Điểm Thi Tuyển Sinh Lớp 10',
            'filterOptions' => $filterOptions,
            'filters' => $filters,
            'report' => $report
        ]);
    }

    public function exportScoreReport() {
        $pBaiThi = new MBaiThi();
        $this->requireAuth(['SoGDDT', 'Admin']);

        $format = strtolower(trim($_GET['format'] ?? 'excel'));
        $filters = [
            'school'    => trim($_GET['school'] ?? ''),
            'subject'   => trim($_GET['subject'] ?? ''),
            'region'    => trim($_GET['region'] ?? ''),
            'year'      => trim($_GET['year'] ?? ''),
            'min_score' => trim($_GET['min_score'] ?? ''),
            'max_score' => trim($_GET['max_score'] ?? '')
        ];

        $report = $pBaiThi->getScoreReportData($filters);
        if (!empty($report['error']) || !empty($report['empty']) || empty($report['rows'])) {
            $this->setFlash('danger', 'Lỗi xuất báo cáo: Không có dữ liệu điểm thi phù hợp hoặc không thể tạo file báo cáo.');
            $qs = http_build_query($filters);
            header('Location: index.php?controller=sogddt&action=statistics' . ($qs ? '&' . $qs : ''));
            exit;
        }

        if ($format === 'excel') {
            $filename = 'bao_cao_diem_thi_' . date('Ymd_His') . '.xls';
            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Pragma: no-cache');
            header('Expires: 0');

            echo "\xEF\xBB\xBF"; // UTF-8 BOM
            echo '<html><head><meta charset="UTF-8"></head><body>';
            echo '<h2>BÁO CÁO ĐIỂM THI TUYỂN SINH VÀO LỚP 10</h2>';
            echo '<p>Ngày xuất: ' . date('d/m/Y H:i:s') . '</p>';
            echo '<p>Tổng bài thi: ' . $report['summary']['total_papers']
                . ' | Điểm TB: ' . $report['summary']['avg_score']
                . ' | Cao nhất: ' . $report['summary']['max_score']
                . ' | Thấp nhất: ' . $report['summary']['min_score']
                . ' | Tỷ lệ >= 5.0: ' . $report['summary']['above_avg_rate'] . '%</p>';

            echo '<table border="1" cellspacing="0" cellpadding="5">';
            echo '<thead><tr style="background:#e2e8f0;font-weight:bold;">
                    <th>STT</th><th>SBD</th><th>Họ Tên Thí Sinh</th><th>Trường THCS</th><th>Nguyện Vọng 1</th><th>Khu Vực</th><th>Môn Thi</th><th>Điểm V1</th><th>Điểm V2</th><th>Điểm V3</th><th>Điểm Kết Luận</th>
                  </tr></thead><tbody>';
            foreach ($report['rows'] as $i => $r) {
                echo '<tr>';
                echo '<td>' . ($i + 1) . '</td>';
                echo '<td>' . htmlspecialchars($r['SoBaoDanh'] ?? '') . '</td>';
                echo '<td>' . htmlspecialchars($r['HoTen'] ?? '') . '</td>';
                echo '<td>' . htmlspecialchars($r['TenTruongTHCS'] ?? '') . '</td>';
                echo '<td>' . htmlspecialchars($r['TenTruongNV1'] ?? '—') . '</td>';
                echo '<td>' . htmlspecialchars($r['KhuVuc'] ?? '—') . '</td>';
                echo '<td>' . htmlspecialchars($r['TenMonThi'] ?? '') . '</td>';
                echo '<td>' . ($r['DiemVong1'] ?? '') . '</td>';
                echo '<td>' . ($r['DiemVong2'] ?? '') . '</td>';
                echo '<td>' . ($r['DiemVong3'] ?? '') . '</td>';
                echo '<td><strong>' . ($r['DiemSo'] ?? '') . '</strong></td>';
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
            exit;
        } elseif ($format === 'pdf') {
            $this->render('export_score_pdf', [
                'title' => 'Xuất Báo Cáo Điểm Thi (PDF)',
                'report' => $report,
                'filters' => $filters
            ]);
            return;
        } else {
            $this->setFlash('danger', 'Lỗi xuất báo cáo: Định dạng file xuất không được hỗ trợ.');
            $this->redirect('sogddt', 'statistics');
        }
    }
}
