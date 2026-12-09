<?php
/**
 * CONTROLLER: HỘI ĐỒNG COI THI (CoiThiController)
 */
require_once("Model/mCoiThi.php");
require_once("Model/mBaiThi.php");
require_once("Model/mCanBo.php");
require_once("Model/mNhapExcel.php");
require_once("Model/mNhatKy.php");

class CCoiThi extends CBase {
    public function __construct() {
        $this->folder = 'coithi';
    }

    public function index() {
        $pCoiThi = new MCoiThi();
        $pCanBo = new MCanBo();
        $user = $this->requireAuth(['ThuKyCoiThi', 'HoiDongThi', 'Admin', 'SoGDDT']);
        $scope = $this->scope($user);
        $allAccess = in_array($user['VaiTro'], ['Admin','SoGDDT'], true);
        $councils = [];
        $memberCouncils = [];
        foreach ($pCoiThi->councilMembers() as $member) {
            if ($member['MaCanBo'] === $scope['officer']) {
                $memberCouncils[] = $member['MaHoiDong'];
            }
        }
        foreach ($pCoiThi->getAllCouncils() as $council) {
            if ($council['LoaiHoiDong'] !== 'CoiThi') {
                continue;
            }
            if ($allAccess || in_array($council['MaHoiDong'], $memberCouncils, true)) {
                $councils[] = $council;
            }
        }
        $councilId = $_GET['council_id'] ?? '';
        if ($councilId === '') {
            $councilId = $councils[0]['MaHoiDong'] ?? '';
        }
        $selected = null;
        foreach ($councils as $council) {
            if ($council['MaHoiDong'] === $councilId) {
                $selected = $council;
            }
        }
        if ($councilId !== '' && !$selected) {
            $this->forbidden();
        }
        $rooms = [];
        $assignments = [];
        $officers = [];
        if ($selected) {
            foreach ($pCoiThi->getAllRooms() as $room) {
                if ($room['MaDiemThi'] === $selected['MaDiemThi']) {
                    $rooms[] = $room;
                }
            }
            foreach ($pCoiThi->getAllAssignments() as $assignment) {
                if ($assignment['MaDiemThi'] === $selected['MaDiemThi']) {
                    $assignments[] = $assignment;
                }
            }
            $memberIds = [];
            foreach ($pCoiThi->councilMembers() as $member) {
                if ($member['MaHoiDong'] === $councilId) {
                    $memberIds[] = $member['MaCanBo'];
                }
            }
            foreach ($pCanBo->all() as $officer) {
                if (in_array($officer['MaCanBo'], $memberIds, true) && $officer['TrangThai'] !== 'KhongHoatDong') {
                    $officers[] = $officer;
                }
            }
        }
        $schedules = $pCoiThi->getAllSchedules();
        $canModify = in_array($user['VaiTro'], ['ThuKyCoiThi','HoiDongThi','Admin'], true);
        $canAssign = $canModify && $selected && $selected['TrangThai'] === 'HoatDong';
        $busy = [];
        $officerIds = array_column($officers, 'MaCanBo');
        if ($canAssign) {
            foreach ($pCoiThi->busyBySchedule() as $row) {
                if (in_array($row['MaCanBo'], $officerIds, true)) {
                    $busy[$row['MaLichThi']][] = $row['MaCanBo'];
                }
            }
        }
        // Giữ danh sách đầy đủ để kiểm tra vị trí còn trống, không phụ thuộc bộ lọc.
        $roomAssignments = $assignments;
        $roomProgress = [];
        if ($selected && $selected['TrangThai'] === 'HoatDong') {
            $roomProgress = $pCoiThi->roomProgress($rooms, $schedules, $roomAssignments, $selected);
        }
        $keyword = trim($_GET['q'] ?? '');
        $scheduleFilter = $_GET['schedule'] ?? '';
        $statusFilter = $_GET['status'] ?? '';
        $filtered = [];
        foreach ($assignments as $assignment) {
            if ($keyword !== '' && mb_stripos($assignment['TenCanBo'].' '.$assignment['MaCanBo'], $keyword) === false) {
                continue;
            }
            if ($scheduleFilter !== '' && $assignment['MaLichThi'] !== $scheduleFilter) {
                continue;
            }
            if ($statusFilter !== '' && $assignment['TrangThai'] !== $statusFilter) {
                continue;
            }
            $filtered[] = $assignment;
        }
        $assignments = $filtered;
        $pBaiThi = new MBaiThi();
        $this->render('index', [
            'title'=>'Phân công cán bộ coi thi', 'assignments'=>$assignments,
            'officers'=>$officers, 'rooms'=>$rooms, 'schedules'=>$schedules,
            'roomAssignments'=>$roomAssignments, 'roomProgress'=>$roomProgress,
            'examSubjects'=>$pBaiThi->getAllSubjects(), 'canModify'=>$canModify,
            'canAssign'=>$canAssign, 'councils'=>$councils, 'selectedCouncil'=>$selected, 'busy'=>$busy, 'keyword'=>$keyword, 'scheduleFilter'=>$scheduleFilter, 'statusFilter'=>$statusFilter
        ]);
    }

    public function createSchedule() {
        $this->requireAuth(['SoGDDT', 'Admin']);
        $this->redirect('sogddt', 'periods', ['tab' => 'schedules']);
    }

    public function assign() {
        $pCoiThi = new MCoiThi();
        $user = $this->requireAuth(['ThuKyCoiThi', 'HoiDongThi', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'MaPhanCong' => 'PC-' . strtoupper(substr(uniqid(), -6)),
                'MaCanBo' => trim($_POST['officer_id'] ?? ''),
                'MaPhongThi' => trim($_POST['room_id'] ?? ''),
                'MaLichThi' => trim($_POST['schedule_id'] ?? ''),
                'VaiTroCoiThi' => trim($_POST['role'] ?? '')
            ];

            $scope = $this->scope($user);
            $councilId = $_POST['council_id'] ?? '';
            $selected = null;
            foreach ($pCoiThi->getAllCouncils() as $council) {
                if ($council['MaHoiDong'] === $councilId && $council['LoaiHoiDong'] === 'CoiThi' && $council['TrangThai'] === 'HoatDong') {
                    $selected = $council;
                }
            }
            if (!$selected) {
                $this->forbidden();
            }
            if ($user['VaiTro'] !== 'Admin' && !in_array($selected['MaDiemThi'], $scope['sites'], true)) {
                $this->forbidden();
            }
            $allowed = false;
            foreach ($pCoiThi->getAllRooms() as $room) {
                if ($room['MaPhongThi'] === $data['MaPhongThi'] && $room['MaDiemThi'] === $selected['MaDiemThi']) {
                    $allowed = true;
                }
            }
            if (!$allowed) {
                $this->forbidden();
            }
            $editId = trim($_POST['assignment_id'] ?? '');
            if ($editId !== '') {
                $old = null;
                foreach ($pCoiThi->getAllAssignments() as $row) {
                    if ($row['MaPhanCong'] === $editId) {
                        $old = $row;
                    }
                }
                if (!$old || $old['MaDiemThi'] !== $selected['MaDiemThi']) {
                    $this->forbidden();
                }
                $data['MaCanBo']=$old['MaCanBo'];
                $data['MaLichThi']=$old['MaLichThi'];
                $data['MaPhanCong']=$editId;
            }
            $data['MaHoiDong'] = $councilId;
            $res = $pCoiThi->assignProctor($data, $user['MaTaiKhoan'], $editId !== '' ? $editId : null);
            if ($res['success']) {
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('coithi', 'index', ['council_id'=>$_POST['council_id'] ?? '']);
    }

    public function deleteAssign() {
        $pCoiThi = new MCoiThi();
        $user = $this->requireAuth(['ThuKyCoiThi', 'HoiDongThi', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('coithi');
        }
        $id = trim($_POST['id'] ?? '');
        $reason = trim($_POST['reason'] ?? '');
        if ($id) {
            $scope = $this->scope($user);
            $allowed = $user['VaiTro'] === 'Admin';
            foreach ($pCoiThi->getAllAssignments() as $assignment) {
                if ($assignment['MaPhanCong'] === $id && in_array($assignment['MaDiemThi'], $scope['sites'], true)) {
                    $allowed = true;
                }
            }
            if (!$allowed) {
                $this->forbidden();
            }
            $ok = $reason !== '' && $pCoiThi->deleteAssignment($id, $user['MaTaiKhoan'], $reason);
            $this->setFlash($ok?'success':'danger', $ok?'Đã hủy phân công coi thi.':'Không thể hủy. Vui lòng nhập lý do và chọn phân công đang hiệu lực.');
        }
        $this->redirect('coithi', 'index', ['council_id'=>$_POST['council_id'] ?? '']);
    }
}
