<?php
require_once('Model/mBaiThi.php');
require_once('Model/mChamThi.php');
require_once('Model/mCanBo.php');
require_once('Model/mExcel.php');
class CChamThi extends CBase {
    public function __construct(){ $this->folder='chamthi'; }
    private function roles(){return ['ThuKyChamThi','HoiDongCham','Admin'];}
    private function bags($user, $p) {
        $all = $p->getAllBags();
        if (in_array($user['VaiTro'], ['Admin', 'SoGDDT'], true)) {
            return $all;
        }
        $ids = $this->scope($user)['bags'];
        $bags = [];
        foreach ($all as $bag) {
            if (in_array($bag['MaBi'], $ids, true)) {
                $bags[] = $bag;
            }
        }
        return $bags;
    }

    public function index() {
        $user = $this->requireAuth(array_merge($this->roles(), ['SoGDDT']));
        $p = new MBaiThi();
        $bags = $this->bags($user, $p);
        $subjects = $p->getAllSubjects();
        $subject = $_GET['subject'] ?? '';
        $selected = null;
        foreach ($subjects as $s) {
            if ($s['MaMonThi'] === $subject) {
                $selected = $s;
            }
        }
        $allBags = $p->getAllBags();
        $stats = $p->bagStats();
        $this->render('index', [
            'allBags' => $allBags, 'stats' => $stats,
            'title' => 'Quản lý điểm bài thi', 'subjects' => $subjects,
            'bags' => $bags, 'selected' => $selected, 'user' => $user
        ]);
    }

    public function scores() {
        $user = $this->requireAuth(array_merge($this->roles(), ['SoGDDT']));
        $p = new MBaiThi();
        $bagId = $_GET['bag_id'] ?? '';
        $this->requireBagScope($user, $bagId);
        $bag = null;
        foreach ($this->bags($user, $p) as $b) {
            if ($b['MaBi'] === $bagId) {
                $bag = $b;
            }
        }
        if (!$bag) {
            $this->forbidden();
        }
        $subject = null;
        foreach ($p->getAllSubjects() as $s) {
            if ($s['MaMonThi'] === $bag['MaMonThi']) {
                $subject = $s;
            }
        }
        $mode = $_GET['mode'] ?? 'view';
        if (!in_array($mode, ['view', 'input', 'adjust', 'history'], true)) {
            $mode = 'view';
        }
        $readOnly = $subject['TrangThaiKhoaDiem'] === 'DaKhoa'
            || $user['VaiTro'] === 'SoGDDT'
            || $bag['TrangThaiPhach'] !== 'DaDanhPhach';
        if ($readOnly && $mode !== 'history') {
            $mode = 'view';
        }
        $keyword = trim($_GET['phach_q'] ?? '');
        $recent = in_array($mode, ['view', 'adjust'], true) && ($_GET['sort'] ?? '') === 'recent';
        $total = $p->countExams(null, $bagId, $keyword, $mode);
        $pages = max(1, (int)ceil($total / 20));
        $page = max(1, min((int)($_GET['page'] ?? 1), $pages));
        $exams = $p->getAllExamsWithPhach(null, $page, $bagId, $keyword, $mode, $recent);
        $history = [];
        if ($mode === 'history') {
            $history = $p->history($bagId, $keyword);
        }
        $draft = $_SESSION['score_batch_draft'][$bagId] ?? [];
        unset($_SESSION['score_batch_draft'][$bagId]);
        $this->render('scores', [
            'title' => 'Quản lý điểm theo bì', 'bag' => $bag,
            'subject' => $subject, 'mode' => $mode, 'exams' => $exams,
            'history' => $history, 'keyword' => $keyword, 'page' => $page,
            'pages' => $pages, 'total' => $total, 'draft' => $draft, 'recent' => $recent,
            'stats' => $p->bagStats()[$bagId] ?? ['total' => 0, 'done' => 0]
        ]);
    }
    public function saveBatch() {
        $user = $this->requireAuth($this->roles());
        $pBaiThi = new MBaiThi();
        $bag = $_POST['bag_id'] ?? '';
        $this->requireBagScope($user, $bag);
        $con = (new Connect())->connect();
        $rows = [];
        try {
            foreach ($_POST as $key => $value) {
                if (!preg_match('/^phach_(\d+)$/D', $key, $matches)) {
                    continue;
                }
                $i = $matches[1];
                $score1 = $_POST['s1_'.$i] ?? '';
                $score2 = $_POST['s2_'.$i] ?? '';
                $score3 = $_POST['s3_'.$i] ?? '';
                if ($score1 === '' && $score2 === '' && $score3 === '') {
                    continue;
                }
                $exam = $pBaiThi->findByPhach($value);
                if (!$exam || $exam['MaBi'] !== $bag) {
                    throw new RuntimeException('Mã phách không thuộc bì.');
                }
                $rows[] = [$exam, $score1, $score2, $score3];
            }
            if (!$rows) {
                throw new RuntimeException('Vui lòng nhập ít nhất một bài.');
            }
            if (!$con) {
                throw new RuntimeException('Không kết nối được CSDL.');
            }
            $con->beginTransaction();
            foreach ($rows as $row) {
                $exam = $row[0];
                $score3 = $row[3] === '' ? null : $row[3];
                $ok = $pBaiThi->updateScore($exam['MaBaiThi'], $row[1], $row[2], $score3,
                    'Nhập điểm theo bì', $user['MaTaiKhoan'], 'input');
                if (!$ok) {
                    throw new RuntimeException('Không lưu được mã phách '.$exam['MaPhach'].': kiểm tra điểm, trạng thái hoặc môn đã khóa.');
                }
            }
            $con->commit();
            $this->setFlash('success', 'Đã lưu '.count($rows).' bài thi.');
        } catch (Throwable $e) {
            if ($con && $con->inTransaction()) {
                $con->rollBack();
            }
            $_SESSION['score_batch_draft'][$bag] = $_POST;
            $this->setFlash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'Không lưu được dữ liệu.');
        }
        $this->redirect('chamthi', 'scores', ['bag_id'=>$bag, 'mode'=>'input',
            'page'=>max(1, (int)($_POST['return_page'] ?? 1)), 'phach_q'=>$_POST['return_q'] ?? '']);
    }

    public function saveScore() {
        $user = $this->requireAuth($this->roles());
        $pBaiThi = new MBaiThi();
        $exam = $pBaiThi->findByPhach($_POST['exam_id'] ?? '');
        if (!$exam) {
            $this->forbidden();
        }
        $this->requireBagScope($user, $exam['MaBi']);
        $mode = $_POST['mode'] ?? 'adjust';
        if (!in_array($mode, ['adjust','third','input'], true)) {
            $this->forbidden();
        }
        $reason = trim($_POST['reason'] ?? '');
        if ($mode === 'third') $reason = 'Bổ sung điểm vòng 3';
        if ($mode === 'input') $reason = 'Nhập điểm bài thi';
        $score3 = $_POST['score3'] ?? '';
        if ($score3 === '') $score3 = null;
        $ok = $pBaiThi->updateScore($exam['MaBaiThi'], $_POST['score1'] ?? '',
            $_POST['score2'] ?? '', $score3, $reason, $user['MaTaiKhoan'], $mode);
        if ($ok) {
            $this->setFlash('success', 'Đã lưu điểm.');
        } else {
            $this->setFlash('danger', 'Không lưu được: kiểm tra điểm, lý do và trạng thái khóa.');
        }
        $this->redirect('chamthi', 'scores', ['bag_id'=>$exam['MaBi'], 'mode'=>$mode === 'adjust' ? 'adjust' : 'input']);
    }

    public function lockSubject() {
        $user = $this->requireAuth($this->roles());
        $pBaiThi = new MBaiThi();
        $subjectId = $_POST['subject'] ?? '';
        if ($subjectId === '') {
            $this->forbidden();
        }
        foreach ($pBaiThi->getAllBags() as $bag) {
            if ($bag['MaMonThi'] === $subjectId) {
                $this->requireBagScope($user, $bag['MaBi']);
            }
        }
        if ($pBaiThi->lockSubject($subjectId)) {
            $this->setFlash('success', 'Đã khóa điểm môn thi.');
        } else {
            $this->setFlash('danger', 'Chưa thể khóa: còn bài chưa có điểm kết luận hoặc môn đã khóa.');
        }
        $this->redirect('chamthi', 'index', ['subject'=>$subjectId]);
    }
    public function publishSubject(){ $u=$this->requireAuth(['Admin','SoGDDT']);$p=new MBaiThi();$id=$_POST['subject']??'';$ok=$p->publishSubject($id,$u['MaTaiKhoan']);$this->setFlash($ok?'success':'danger',$ok?'Đã công bố điểm.':'Cần nhập đủ và khóa điểm.');$this->redirect('chamthi','index',['subject'=>$id]); }
    public function assignments() {
        $user = $this->requireAuth($this->roles());
        $pBaiThi = new MBaiThi();
        $pChamThi = new MChamThi();
        $bags = $this->bags($user, $pBaiThi);
        $ids = array_column($bags, 'MaBi');
        $rows = [];
        // Chỉ hiển thị phân công thuộc các bì được quản lý.
        foreach ($pChamThi->all(true) as $assignment) {
            if (in_array($assignment['MaBi'], $ids, true)) {
                $rows[] = $assignment;
            }
        }
        // Thống kê các bì đã đánh phách, gồm cả môn đã khóa điểm.
        $progress = [];
        $rounds = [];
        foreach ($rows as $row) {
            if ($row['TrangThai'] === 'DaPhanCong') {
                $rounds[$row['MaBi']][(int) $row['LanCham']] = $row['MaCanBo'];
            }
        }
        $subjects = $pBaiThi->getAllSubjects();
        foreach ($subjects as $subject) {
            $progress[$subject['MaMonThi']] = ['name' => $subject['TenMonThi'], 'total' => 0, 'done' => 0];
        }
        foreach ($bags as $bag) {
            $id = $bag['MaMonThi'];
            if ($bag['TrangThaiPhach'] !== 'DaDanhPhach' || !isset($progress[$id])) {
                continue;
            }
            $progress[$id]['total']++;
            $assigned = $rounds[$bag['MaBi']] ?? [];
            if (isset($assigned[1], $assigned[2]) && $assigned[1] !== $assigned[2]) {
                $progress[$id]['done']++;
            }
        }
        $this->render('assignments', [
            'progress' => $progress,
            'title' => 'Quản lý công tác chấm thi',
            'bags' => $bags,
            'rows' => $rows,
            'officers' => (new MCanBo())->all(),
            'subjects' => $pBaiThi->getAllSubjects()
        ]);
    }

    public function saveAssignment() {
        $user = $this->requireAuth($this->roles());
        $pChamThi = new MChamThi();
        $bag = $_POST['bag_id'] ?? '';
        $this->requireBagScope($user, $bag);
        $id = $_POST['id'] ?? '';
        $officer = $_POST['officer_id'] ?? '';
        $round = $_POST['round'] ?? '';

        // Không có mã phân công thì thêm mới, có mã thì cập nhật.
        if ($id === '') {
            $ok = $pChamThi->assign($bag, $officer, $round, $user['MaTaiKhoan']);
        } else {
            $ok = $pChamThi->edit($id, $bag, $officer, $user['MaTaiKhoan']);
        }
        if ($ok) {
            $this->setFlash('success', 'Đã lưu phân công.');
        } else {
            $this->setFlash('danger', 'Không lưu được: kiểm tra mã phách, môn chuyên môn và phân công trùng.');
        }
        $this->redirect('chamthi', 'assignments');
    }

    public function cancelAssignment() {
        $user = $this->requireAuth($this->roles());
        $pChamThi = new MChamThi();
        $id = $_POST['id'] ?? '';
        $bag = $_POST['bag_id'] ?? '';
        $this->requireBagScope($user, $bag);
        $ok = $pChamThi->cancel($id, $user['MaTaiKhoan'], $bag);
        if ($ok) {
            $this->setFlash('success', 'Đã hủy phân công.');
        } else {
            $this->setFlash('danger', 'Không hủy được phân công.');
        }
        $this->redirect('chamthi', 'assignments');
    }

    public function exportScores(){
        $u=$this->requireAuth(array_merge($this->roles(),['SoGDDT']));$p=new MBaiThi();
        $subject=$_GET['subject']??'';$bag=$_GET['bag_id']??'';
        if($bag!=='')$this->requireBagScope($u,$bag);
        $ids=[];foreach($this->bags($u,$p) as $b){if(($bag!==''&&$b['MaBi']===$bag)||($bag===''&&$subject!==''&&$b['MaMonThi']===$subject))$ids[]=$b['MaBi'];}
        if(!$ids)$this->forbidden();
        $rows=[['STT','Môn thi','Mã bì','Mã phách','Vòng 1','Vòng 2','Vòng 3','Điểm kết luận','Trạng thái']];
        $labels=['KhopDiem'=>'Hoàn thành','LechDiem'=>'Chờ vòng 3','ChuaNhap'=>'Chưa nhập'];
        foreach($p->getAllExamsWithPhach($ids) as $e)$rows[]=[count($rows),$e['TenMonThi'],$e['MaBi'],$e['MaPhach'],$e['DiemVong1'],$e['DiemVong2'],$e['DiemVong3'],$e['DiemSo'],$labels[$e['TrangThaiNhapDiem']]??$e['TrangThaiNhapDiem']];
        (new MExcel())->download('BangDiem_'.preg_replace('/[^a-zA-Z0-9_-]/','_',$bag?:$subject),$rows);
    }
    public function exportAssignments() {
        $user = $this->requireAuth($this->roles());
        $pBaiThi = new MBaiThi();
        $pChamThi = new MChamThi();
        $pExcel = new MExcel();
        $ids = array_column($this->bags($user, $pBaiThi), 'MaBi');
        $rows = [['Mã bì','Môn thi','Người chấm','Vòng','Trạng thái']];
        foreach ($pChamThi->all(true) as $assignment) {
            if (in_array($assignment['MaBi'], $ids, true)) {
                $status = 'Đã hủy';
                if ($assignment['TrangThai'] === 'DaPhanCong') {
                    $status = 'Đã phân công';
                }
                $rows[] = [$assignment['MaBi'], $assignment['TenMonThi'],
                    $assignment['HoTen'], $assignment['LanCham'], $status];
            }
        }
        $pExcel->download('DanhSachPhanCong', $rows);
    }

}
