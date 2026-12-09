<?php
/**
 * CONTROLLER: HỘI ĐỒNG PHÚC KHẢO (PhucKhaoController)
 */
require_once("Model/mPhucKhao.php");
require_once("Model/mCanBo.php");
require_once("Model/mBaiThi.php");

class CPhucKhao extends CBase {
    public function __construct() {
        $this->folder = 'phuckhao';
    }

    public function index() {
        $pPhucKhao = new MPhucKhao();
        $pCanBo = new MCanBo();
        $user = $this->requireAuth(['ThuKyPhucKhao', 'HoiDongPhucKhao', 'Admin', 'SoGDDT']);
        $appeals = $pPhucKhao->all();
        if (!in_array($user['VaiTro'], ['Admin','SoGDDT'], true)) {
            $scope = $this->scope($user);
            // Chỉ lấy đơn thuộc điểm thi được phân quyền.
            $allowedAppeals = [];
            foreach ($appeals as $appeal) {
                if (in_array($appeal['MaDiemThi'], $scope['sites'], true)) {
                    $allowedAppeals[] = $appeal;
                }
            }
            $appeals = $allowedAppeals;
        }
        // Thống kê trước khi lọc và phân trang, chỉ trong phạm vi được quản lý.
        $totalAppeals = count($appeals);
        $pendingAppeals = 0;
        $completedAppeals = 0;
        foreach ($appeals as $appeal) {
            if (in_array($appeal['TrangThai'], ['ChoXuLy', 'DangCham'], true)) {
                $pendingAppeals++;
            } elseif ($appeal['TrangThai'] === 'DaCoKetQua') {
                $completedAppeals++;
            }
        }
        $keyword = trim($_GET['keyword'] ?? '');
        $subject = trim($_GET['subject'] ?? '');
        $status = trim($_GET['status'] ?? '');
        // Lấy đầy đủ môn thi từ danh mục môn thi.
        $pBaiThi = new MBaiThi();
        $subjects = [];
        foreach ($pBaiThi->getAllSubjects() as $monThi) {
            $subjects[$monThi['MaMonThi']] = $monThi['TenMonThi'];
        }
        $filtered = [];
        foreach ($appeals as $appeal) {
            if ($keyword !== '' && stripos($appeal['MaPhach'] ?? '', $keyword) === false) {
                continue;
            }
            if ($subject !== '' && $appeal['MaMonThi'] !== $subject) {
                continue;
            }
            if ($status !== '' && $appeal['TrangThai'] !== $status) {
                continue;
            }
            $filtered[] = $appeal;
        }
        // Đưa đơn chờ ghi nhận lên đầu, giữ thứ tự cũ trong mỗi nhóm.
        $pending = [];
        $others = [];
        foreach ($filtered as $appeal) {
            if (in_array($appeal['TrangThai'], ['ChoXuLy', 'DangCham'], true)) {
                $pending[] = $appeal;
            } else {
                $others[] = $appeal;
            }
        }
        $filtered = array_merge($pending, $others);
        $total = count($filtered);
        $pageSize = 20;
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = max(1, min($pages, (int) ($_GET['page'] ?? 1)));
        $appeals = array_slice($filtered, ($page - 1) * $pageSize, $pageSize);
        $officers = $pCanBo->all();

        $this->render('index', [
            'title' => 'Ghi nhận kết quả phúc khảo',
            'canUpdate' => $user['VaiTro'] !== 'SoGDDT',
            'isAdmin' => $user['VaiTro'] === 'Admin',
            'appeals' => $appeals,
            'totalAppeals' => $totalAppeals, 'pendingAppeals' => $pendingAppeals,
            'completedAppeals' => $completedAppeals, 'total' => $total,
            'page' => $page, 'pages' => $pages, 'pageSize' => $pageSize,
            'keyword' => $keyword,
            'subject' => $subject,
            'status' => $status,
            'subjects' => $subjects,
            'officers' => $officers
        ]);
    }

    public function updateAppeal() {
        $pPhucKhao = new MPhucKhao();
        $user = $this->requireAuth(['ThuKyPhucKhao', 'HoiDongPhucKhao', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $pkId = trim($_POST['appeal_id'] ?? '');
            $newScore = $_POST['new_score'] ?? '';
            $note = trim($_POST['note'] ?? '');
            $officerId = trim($_POST['officer_id'] ?? '');

            if ($user['VaiTro'] !== 'Admin') {
                $scope = $this->scope($user);
                $allowed = false;
                foreach ($pPhucKhao->all() as $appeal) {
                    if ($appeal['MaPhucKhao'] === $pkId && in_array($appeal['MaDiemThi'], $scope['sites'], true)) {
                        $allowed = true;
                        break;
                    }
                }
                if (!$allowed) {
                    $this->forbidden();
                }
                $officerId = $scope['officer'];
            }
            $pCanBo = new MCanBo();
            $staff = $pCanBo->find($officerId);
            if (!$staff || $staff['TrangThai'] === 'KhongHoatDong') {
                $this->setFlash('danger', 'Cán bộ xử lý không hợp lệ.');
                $this->redirect('phuckhao', 'index');
            }
            if ($pPhucKhao->updateResult($pkId, $newScore, $note, $officerId, $user['MaTaiKhoan'])) {
                $this->setFlash('success', 'Đã cập nhật kết quả phúc khảo thành công!');
            } else {
                $this->setFlash('danger', 'Lỗi cập nhật kết quả phúc khảo.');
            }
        }
        $this->redirect('phuckhao', 'index');
    }
}
