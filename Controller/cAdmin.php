<?php
require_once("Model/mExcel.php");
/**
 * CONTROLLER: PHÂN HỆ QUẢN TRỊ VIÊN (AdminController)
 */
require_once("Model/mTaiKhoan.php");
require_once("Model/mDonVi.php");
require_once("Model/mChiTieu.php");
require_once("Model/mCanBo.php");
require_once("Model/mThiSinh.php");
require_once("Model/mNhatKy.php");
require_once("Model/mDemo.php");

class CAdmin extends CBase {
    public function __construct() {
        $this->folder = 'admin';
    }

    public function index() {
        $user = $this->requireAuth(['Admin']);
        $pDemo = new MDemo();
        $this->render('index', [
            'title' => 'Chào mừng',
            'accountName' => $user['TenDangNhap'],
            'demoStatus' => $pDemo->getDemoStatus(),
            'demoAccounts' => MDemo::getDemoAccounts()
        ]);
    }

    public function demoReset() {
        $user = $this->requireAuth(['Admin']);
        $mode = trim((string)($_POST['reset_mode'] ?? 'workflow'));
        $pDemo = new MDemo();
        $res = $mode === 'full_restore'
            ? $pDemo->restoreFullDatabase($user['MaTaiKhoan'])
            : $pDemo->resetWorkflows($user['MaTaiKhoan'], $mode);
        $this->setFlash($res['success'] ? 'success' : 'danger', $res['message']);
        $this->redirect('admin', 'index');
    }

    public function users() {
        $pCanBo = new MCanBo();
        $pDonVi = new MDonVi();
        $this->requireAuth(['Admin']);
        $staffList = $pCanBo->getAllStaff();
        $units = $pDonVi->all();
        $roleOptions = $pCanBo->getRoleOptions();

        $importResult = $_SESSION['import_staff_result'] ?? null;
        if (isset($_SESSION['import_staff_result'])) {
            unset($_SESSION['import_staff_result']);
        }

        $relatedDeletePrompt = $_SESSION['related_delete_staff'] ?? null;
        if (isset($_SESSION['related_delete_staff'])) {
            unset($_SESSION['related_delete_staff']);
        }

        $pTaiKhoan = new MTaiKhoan();
        $accountGroup = 'staff';
        if (($_GET['account_group'] ?? '') === 'students') {
            $accountGroup = 'students';
        }
        $keyword = trim($_GET['account_q'] ?? '');
        $page = (int)($_GET['account_page'] ?? 1);
        $accounts = $pTaiKhoan->accountPage($keyword, $page, 20, $accountGroup);
        if (($_GET['section'] ?? '') === 'accounts') {
            foreach ($accounts['rows'] as $key => $account) {
                $accounts['rows'][$key]['PhamVi'] = $pTaiKhoan->accountScopeLabel($account);
            }
        }
        $this->render('users', [
            'accounts'=>$accounts, 'accountGroup'=>$accountGroup,
            'title' => ($_GET['section']??'')==='accounts'?'Quản lý tài khoản':'Quản lý nhân sự',
            'staffList' => $staffList,
            'units' => $units,
            'roleOptions' => $roleOptions,
            'importResult' => $importResult,
            'relatedDeletePrompt' => $relatedDeletePrompt
        ]);
    }

    public function createUser() {
        $pCanBo = new MCanBo();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['account_mode']??'')==='issue') {
            $pTaiKhoan = new MTaiKhoan();
            $staffId = trim($_POST['staff_id'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $role = trim($_POST['role'] ?? '');
            $res = $pTaiKhoan->issueStaffAccount($staffId, $username, $role, $user['MaTaiKhoan']);
            if ($res['success']) {
                $_SESSION['issue_account_result'] = [
                    'username' => $username,
                    'password' => $res['password']
                ];
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
            $this->redirect('admin','users',['section'=>'accounts','account_group'=>'staff']);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'HoTen' => trim($_POST['fullname'] ?? ''),
                'MaDonVi' => trim($_POST['unit_id'] ?? ''),
                'ChucVuCongTac' => trim($_POST['position'] ?? ''),
                'MonGiangDay' => trim($_POST['subject'] ?? ''),
                'VaiTro' => trim($_POST['role'] ?? ''),
                'QuyenTruyCap' => trim($_POST['permissions'] ?? 'ALL'),
                'Email' => trim($_POST['email'] ?? ''),
                'Sdt' => trim($_POST['phone'] ?? '')
            ];

            $res = $pCanBo->createStaffProfile($data);
            if ($res['success']) {
                $pNhatKy->log('ThemNhanSu', $user['MaTaiKhoan'], 'CanBo', $res['MaCanBo'], null, $data['HoTen'] . ' (' . $data['VaiTro'] . ')', 'Thêm mới nhân sự');
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('admin', 'users');
    }

    public function editUser() {
        $pCanBo = new MCanBo();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $maCanBo = trim($_POST['staff_id'] ?? '');
            $data = [
                'HoTen' => trim($_POST['fullname'] ?? ''),
                'MaDonVi' => trim($_POST['unit_id'] ?? ''),
                'ChucVuCongTac' => trim($_POST['position'] ?? ''),
                'MonGiangDay' => trim($_POST['subject'] ?? ''),
                'VaiTro' => trim($_POST['role'] ?? ''),
                'QuyenTruyCap' => trim($_POST['permissions'] ?? 'ALL'),
                'Email' => trim($_POST['email'] ?? ''),
                'Sdt' => trim($_POST['phone'] ?? ''),
                'TrangThai' => trim($_POST['status'] ?? 'SanSang')
            ];

            $res = $pCanBo->updateStaffWithAccount($maCanBo, $data);
            if ($res['success']) {
                $pNhatKy->log('CapNhatNhanSu', $user['MaTaiKhoan'], 'CanBo', $maCanBo, null, $data['HoTen'] . ' (' . $data['VaiTro'] . ')', 'Cập nhật thông tin nhân sự');
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('admin', 'users');
    }

    public function deleteUser() {
        $pCanBo = new MCanBo();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['Admin']);
        $id = trim($_GET['id'] ?? $_POST['id'] ?? '');
        if ($id !== '') {
            $res = $pCanBo->deleteStaff($id);
            if ($res['success']) {
                $pNhatKy->log('XoaNhanSu', $user['MaTaiKhoan'], 'CanBo', $id, null, 'DaXoa', 'Xóa nhân sự');
                $this->setFlash('success', $res['message']);
            } else {
                if (!empty($res['hasRelated'])) {
                    $_SESSION['related_delete_staff'] = [
                        'id' => $id,
                        'message' => $res['message']
                    ];
                }
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('admin', 'users');
    }

    public function disableUser() {
        $pCanBo = new MCanBo();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['Admin']);
        $id = trim($_GET['id'] ?? $_POST['id'] ?? '');
        if ($id !== '') {
            $res = $pCanBo->setStaffStatus($id, false);
            if ($res['success']) {
                $pNhatKy->log('VoHieuHoaNhanSu', $user['MaTaiKhoan'], 'CanBo', $id, 'SanSang', 'KhongHoatDong', 'Vô hiệu hóa nhân sự');
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('admin', 'users');
    }

    public function enableUser() {
        $pCanBo = new MCanBo();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['Admin']);
        $id = trim($_GET['id'] ?? $_POST['id'] ?? '');
        if ($id !== '') {
            $res = $pCanBo->setStaffStatus($id, true);
            if ($res['success']) {
                $pNhatKy->log('KichHoatNhanSu', $user['MaTaiKhoan'], 'CanBo', $id, 'KhongHoatDong', 'SanSang', 'Kích hoạt lại nhân sự');
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('admin', 'users');
    }

    public function assignRole() {
        $pCanBo = new MCanBo();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['account_mode']??'')==='update') {
            $pTaiKhoan = new MTaiKhoan();
            $accountId = trim($_POST['account_id'] ?? '');
            $role = trim($_POST['role'] ?? '');
            $ok = $pTaiKhoan->updateStaffAccountRole($accountId, $role, $user['MaTaiKhoan']);
            if ($ok) {
                $this->setFlash('success', 'Đã cập nhật vai trò tài khoản.');
            } else {
                $this->setFlash('danger', 'Không cập nhật được: kiểm tra tài khoản và vai trò phù hợp với đơn vị công tác.');
            }
            $this->redirect('admin','users',['section'=>'accounts','account_group'=>'staff']);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $maCanBo = trim($_POST['staff_id'] ?? '');
            $vaiTro = trim($_POST['role'] ?? '');
            $quyen = trim($_POST['permissions'] ?? 'ALL');

            $res = $pCanBo->assignRole($maCanBo, $vaiTro, $quyen);
            if ($res['success']) {
                $pNhatKy->log('PhanQuyenNhanSu', $user['MaTaiKhoan'], 'CanBo', $maCanBo, null, $vaiTro . ' / ' . $quyen, 'Phân quyền nhân sự');
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('admin', 'users');
    }

    public function downloadUserTemplate() {
        $this->requireAuth(['Admin']);
        $excel = new MExcel();
        $excel->download('mau_nhap_nhan_su', [
            ['HoTen','MaDonVi','ChucVuCongTac','MonGiangDay','VaiTro','TenDangNhap','Email','Sdt'],
            ['Nguyễn Thị Lan','THPT-01','Thư ký hội đồng','Toán','ThuKyCoiThi','lan_nguyen_ct','lan@example.test','0912345001'],
            ['Trần Văn Bình','SO-TPHCM','Chuyên viên khảo thí','Ngữ Văn','ThuKyPhucKhao','binh_tran_pk','binh@example.test','0912345002']
        ]);
    }

    public function importUsers() {
        $pCanBo = new MCanBo();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['staff_file']['tmp_name'])) {
            $this->setFlash('danger', 'Vui lòng chọn file Excel (.xlsx) hoặc CSV (.csv) theo mẫu quy định.');
            $this->redirect('admin', 'users');
        }

        try {
            $excel = new MExcel();
            $rows = $excel->read($_FILES['staff_file'], ['HoTen','MaDonVi','ChucVuCongTac','MonGiangDay','VaiTro','TenDangNhap','Email','Sdt']);
        } catch (Exception $e) {
            $this->setFlash('danger', $e->getMessage());
            $this->redirect('admin', 'users');
        }

        $successCount = 0;
        $errorRows = [];

        // Bỏ qua dòng tiêu đề (index 0)
        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            if (empty(array_filter($r, fn($v) => trim((string)$v) !== ''))) {
                continue;
            }

            $data = [
                'HoTen' => trim((string)($r[0] ?? '')),
                'MaDonVi' => trim((string)($r[1] ?? '')),
                'ChucVuCongTac' => trim((string)($r[2] ?? '')),
                'MonGiangDay' => trim((string)($r[3] ?? '')),
                'VaiTro' => trim((string)($r[4] ?? '')),
                'TenDangNhap' => trim((string)($r[5] ?? '')),
                'Email' => trim((string)($r[6] ?? '')),
                'Sdt' => trim((string)($r[7] ?? '')),
                'MatKhau' => '123',
                'QuyenTruyCap' => 'ALL'
            ];

            $res = $pCanBo->createStaffWithAccount($data);
            if ($res['success']) {
                $successCount++;
            } else {
                $errorRows[] = [
                    'line' => $i + 1,
                    'fullname' => $data['HoTen'],
                    'username' => $data['TenDangNhap'],
                    'reason' => $res['message']
                ];
            }
        }

        if ($successCount > 0) {
            $pNhatKy->log('NhapDanhSachNhanSu', $user['MaTaiKhoan'], 'CanBo', 'BATCH', null, "Them thanh cong $successCount nhan su", 'Nhập danh sách nhân sự hàng loạt');
        }

        $_SESSION['import_staff_result'] = [
            'successCount' => $successCount,
            'errorRows' => $errorRows
        ];

        if ($successCount > 0 && empty($errorRows)) {
            $this->setFlash('success', "Đã nhập thành công $successCount nhân sự vào hệ thống.");
        } elseif ($successCount > 0) {
            $this->setFlash('warning', "Đã thêm thành công $successCount nhân sự. Có " . count($errorRows) . " dòng dữ liệu lỗi cần chỉnh sửa.");
        } else {
            $this->setFlash('danger', "Không có nhân sự nào được thêm. Tất cả " . count($errorRows) . " dòng đều có lỗi dữ liệu.");
        }

        $this->redirect('admin', 'users');
    }

    public function setAccountStatus() {
        $user = $this->requireAuth(['Admin']);
        $pTaiKhoan = new MTaiKhoan();
        $accountId = $_POST['account_id'] ?? '';
        $status = $_POST['status'] ?? '';
        $ok = $pTaiKhoan->setAccountStatus($accountId, $status, $user['MaTaiKhoan']);
        if ($ok) {
            $this->setFlash('success', 'Đã cập nhật trạng thái tài khoản.');
        } else {
            $this->setFlash('danger', 'Không cập nhật được: không được tự khóa hoặc khóa quản trị viên cuối cùng.');
        }
        $group = 'staff';
        if (($_POST['account_group'] ?? '') === 'students') {
            $group = 'students';
        }
        $this->redirect('admin', 'users', ['section' => 'accounts', 'account_group' => $group]);
    }

    public function resetPassword() {
        $user = $this->requireAuth(['Admin']);
        $pTaiKhoan = new MTaiKhoan();
        $accountId = $_POST['account_id'] ?? '';
        $group = 'staff';
        if (($_POST['account_group'] ?? '') === 'students') {
            $group = 'students';
        }

        $params = ['section' => 'accounts', 'account_group' => $group];
        if (!is_string($accountId) || $accountId === '') {
            $this->setFlash('danger', 'Tài khoản không hợp lệ.');
            $this->redirect('admin', 'users', $params);
        }
        $account = $pTaiKhoan->find($accountId);
        if (!$account || $accountId === $user['MaTaiKhoan'] || $account['VaiTro'] === 'Admin') {
            $this->setFlash('danger', 'Không được đặt lại mật khẩu tài khoản quản trị viên hoặc tài khoản không tồn tại.');
            $this->redirect('admin', 'users', $params);
        }

        $password = bin2hex(random_bytes(6));
        if ($pTaiKhoan->setPassword($accountId, $password, $user['MaTaiKhoan'])) {
            $_SESSION['reset_password_result'] = [
                'username' => $account['TenDangNhap'],
                'password' => $password
            ];
        } else {
            $this->setFlash('danger', 'Không đặt lại được mật khẩu.');
        }
        $this->redirect('admin', 'users', $params);
    }

    public function schools() {
        $pDonVi = new MDonVi();
        $this->requireAuth(['Admin']);
        $keyword = trim((string)($_GET['q'] ?? ''));
        $schoolType = trim((string)($_GET['type'] ?? 'THPT'));
        if (!in_array($schoolType, ['ALL', 'THPT', 'THCS', 'So'], true)) $schoolType = 'THPT';
        $schools = $pDonVi->search($keyword, $schoolType);
        $importResult = $_SESSION['import_schools_result'] ?? null;
        unset($_SESSION['import_schools_result']);
        $this->render('schools', [
            'importResult' => $importResult,
            'title' => 'Quản lý trường học',
            'schools' => $schools,
            'schoolKeyword' => $keyword,
            'schoolType' => $schoolType
        ]);
    }

    public function downloadSchoolTemplate() {
        $this->requireAuth(['Admin']);
        $pDonVi = new MDonVi();
        $excel = new MExcel();
        $excel->download('mau_don_vi_truong_hoc', [
            $pDonVi->importHeaders(),
            ['THPT-07', 'THPT Nguyễn Du', 'THPT', 'TP.HCM', 'KhuVuc_1', '02839990001', 'thpt07@example.test', '300'],
            ['THCS-07', 'THCS Nguyễn Trãi', 'THCS', 'TP.HCM', 'KhuVuc_2', '02839990002', 'thcs07@example.test', '0'],
            ['SO-DEMO', 'Sở GD&ĐT mẫu', 'So', 'TP.HCM', 'KhuVuc_1', '02839990003', 'so@example.test', '0']
        ]);
    }

    public function importSchools() {
        $user = $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('admin', 'schools');
        try {
            $pDonVi = new MDonVi();
            $excel = new MExcel();
            $rows = $excel->read($_FILES['school_file'] ?? [], $pDonVi->importHeaders());
            $result = $pDonVi->importRows($rows);
            $_SESSION['import_schools_result'] = $result;
            if ($result['successCount'] > 0) {
                $pNhatKy = new MNhatKy();
                $pNhatKy->log('NhapDanhSachDonVi', $user['MaTaiKhoan'], 'DonVi', 'BATCH', null,
                    ['SoLuong' => $result['successCount']], 'Nhập danh sách đơn vị và trường học từ Excel');
            }
            $this->setFlash(empty($result['errors']) ? 'success' : 'warning',
                'Đã thêm ' . $result['successCount'] . ' đơn vị; ' . count($result['errors']) . ' dòng lỗi.');
        } catch (Exception $e) {
            $this->setFlash('danger', $e->getMessage());
        }
        $this->redirect('admin', 'schools');
    }

    public function createSchool() {
        $pDonVi = new MDonVi();
        $user = $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'MaDonVi' => trim($_POST['school_id'] ?? ''),
                'TenDonVi' => trim($_POST['school_name'] ?? ''),
                'LoaiDonVi' => trim($_POST['school_type'] ?? 'THPT'),
                'DiaChi' => trim($_POST['address'] ?? ''),
                'KhuVuc' => trim($_POST['region'] ?? 'KhuVuc_1'),
                'SDT' => trim($_POST['phone'] ?? ''),
                'Email' => trim($_POST['email'] ?? ''),
                'TongChiTieu' => trim((string)($_POST['quota'] ?? '0'))
            ];

            $validationError = $pDonVi->validateImportRow($data);
            if ($validationError !== '') {
                $this->setFlash('danger', 'Không thể thêm đơn vị: ' . $validationError);
            } elseif ($pDonVi->create($data)) {
                $pNhatKy = new MNhatKy();
                $pNhatKy->log('ThemDonVi', $user['MaTaiKhoan'], 'DonVi', $data['MaDonVi'], null, $data, 'Thêm mới đơn vị/trường học');
                $this->setFlash('success', 'Thêm trường học thành công.');
            } else {
                $this->setFlash('danger', 'Mã trường đã tồn tại hoặc lỗi tạo trường.');
            }
        }
        $this->redirect('admin', 'schools');
    }

    public function editSchool() {
        $user=$this->requireAuth(['Admin']);$p=new MDonVi();$id=trim($_POST['school_id']??'');$old=$p->find($id);
        $data=['TenDonVi'=>trim($_POST['school_name']??''),'DiaChi'=>trim($_POST['address']??''),'KhuVuc'=>trim($_POST['region']??''),'SDT'=>trim($_POST['phone']??''),'Email'=>trim($_POST['email']??'')];
        $validationError=$p->validateUpdate($data);
        $ok=$old && $validationError==='' && $p->update($id,$data);
        if ($ok) {$log=new MNhatKy();$log->log('CapNhatDonVi',$user['MaTaiKhoan'],'DonVi',$id,$old,$data,'Chỉnh sửa thông tin đơn vị');}
        $message=$ok?'Đã cập nhật đơn vị.':($validationError!==''?$validationError:'Không tìm thấy đơn vị hoặc không lưu được thay đổi.');
        $this->setFlash($ok?'success':'danger',$message);$this->redirect('admin','schools');
    }

    public function deactivateSchool() {
        $pDonVi = new MDonVi();
        $user = $this->requireAuth(['Admin']);
        $id = trim((string)($_POST['id'] ?? ''));
        $old = $id !== '' ? $pDonVi->find($id) : null;
        $ok = $old && $pDonVi->deactivate($id);
        if ($ok) {
            (new MNhatKy())->log('NgungHoatDongDonVi', $user['MaTaiKhoan'], 'DonVi', $id,
                ['TrangThai' => $old['TrangThai'] ?? '', 'TrangThaiHoatDong' => $old['TrangThaiHoatDong'] ?? ''],
                ['TrangThai' => 'NgungHoatDong', 'TrangThaiHoatDong' => $old['LoaiDonVi'] === 'THPT' ? 'NgungHoatDong' : null],
                'Ngừng hoạt động đơn vị/trường học');
            $this->setFlash('warning', 'Đơn vị đã chuyển sang trạng thái Ngừng hoạt động. Có thể kích hoạt lại bất cứ lúc nào.');
        } else {
            $this->setFlash('danger', 'Không ngừng hoạt động được đơn vị. Hãy tải lại danh sách và kiểm tra dữ liệu.');
        }
        $this->redirect('admin', 'schools');
    }

    public function deleteSchool() {
        $pDonVi = new MDonVi();
        $user = $this->requireAuth(['Admin']);
        $id = trim((string)($_POST['id'] ?? ''));
        if ($id) {
            $result = $pDonVi->deleteSafely($id);
            if ($result['success'] && $result['mode'] === 'deleted') {
                $this->setFlash('success', 'Đã xóa đơn vị chưa có dữ liệu liên quan.');
                (new MNhatKy())->log('XoaDonVi', $user['MaTaiKhoan'], 'DonVi', $id, null, null, 'Xóa đơn vị chưa được sử dụng');
            } elseif ($result['success']) {
                $this->setFlash('warning', 'Đơn vị đang được sử dụng nên đã chuyển sang trạng thái Ngừng hoạt động.');
                (new MNhatKy())->log('NgungHoatDongDonVi', $user['MaTaiKhoan'], 'DonVi', $id, 'HoatDong', 'NgungHoatDong', 'Bảo toàn dữ liệu tham chiếu');
            } else {
                $this->setFlash('danger', 'Không xóa được đơn vị. Hãy tải lại danh sách và kiểm tra dữ liệu liên quan.');
            }
        } else {
            $this->setFlash('danger', 'Thiếu mã đơn vị cần xóa.');
        }
        $this->redirect('admin', 'schools');
    }

    public function activateSchool() {
        $user = $this->requireAuth(['Admin']);
        $pDonVi = new MDonVi();
        $id = trim((string)($_POST['id'] ?? ''));
        $old = $id !== '' ? $pDonVi->find($id) : null;
        $ok = $old && $pDonVi->reactivate($id);
        if ($ok) {
            (new MNhatKy())->log('KichHoatDonVi', $user['MaTaiKhoan'], 'DonVi', $id,
                ['TrangThai' => $old['TrangThai'] ?? '', 'TrangThaiHoatDong' => $old['TrangThaiHoatDong'] ?? ''],
                ['TrangThai' => 'HoatDong', 'TrangThaiHoatDong' => $old['LoaiDonVi'] === 'THPT' ? 'HoatDong' : null],
                'Kích hoạt lại đơn vị/trường học');
            $this->setFlash('success', 'Đã chuyển đơn vị về trạng thái Hoạt động.');
        } else {
            $this->setFlash('danger', 'Không kích hoạt được đơn vị. Hãy tải lại danh sách và kiểm tra cấu hình trường.');
        }
        $this->redirect('admin', 'schools');
    }

    public function quotas() {
        $pChiTieu = new MChiTieu();
        $pDonVi = new MDonVi();
        $this->requireAuth(['Admin']);
        $quotas = $pChiTieu->all();
        $thptSchools = $pDonVi->getByLoai('THPT');
        $this->render('quotas', [
            'title' => 'Quản lý chỉ tiêu tuyển sinh',
            'quotas' => $quotas,
            'thptSchools' => $thptSchools
        ]);
    }

    public function createQuota() {
        $pChiTieu = new MChiTieu();
        $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'MaChiTieu' => 'CT-' . strtoupper(substr(uniqid(), -5)),
                'MaTruong' => trim($_POST['school_id'] ?? ''),
                'NamHoc' => intval($_POST['year'] ?? 2026),
                'TongChiTieu' => intval($_POST['total_quota'] ?? 0),
                'LoaiDien' => trim($_POST['quota_type'] ?? 'Thuong'),
                'SoLuong' => intval($_POST['quantity'] ?? 0)
            ];

            if ($pChiTieu->create($data)) {
                $this->setFlash('success', 'Thêm chỉ tiêu tuyển sinh thành công.');
            } else {
                $this->setFlash('danger', 'Lỗi lưu chỉ tiêu.');
            }
        }
        $this->redirect('admin', 'quotas');
    }

    public function updateQuota() {
        $user = $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('admin', 'quotas');
        $pChiTieu = new MChiTieu();
        $id = $_POST['quota_id'] ?? '';
        $quantity = $_POST['quantity'] ?? '';
        $old = is_string($id) ? $pChiTieu->find($id) : null;
        if (!$old || !$pChiTieu->updateQuantity($id, $quantity)) {
            $this->setFlash('danger', 'Không cập nhật được. Số lượng phải là số nguyên từ 0 đến 100000.');
            $this->redirect('admin', 'quotas');
        }
        $pNhatKy = new MNhatKy();
        $pNhatKy->log('CapNhatChiTieu', $user['MaTaiKhoan'], 'ChiTieuTuyenSinh', $id,
            ['SoLuong' => $old['SoLuong']], ['SoLuong' => (int) $quantity], 'Chỉnh sửa chỉ tiêu tuyển sinh');
        $this->setFlash('success', 'Đã cập nhật chỉ tiêu và tổng chỉ tiêu của trường.');
        $this->redirect('admin', 'quotas');
    }

    public function logs() {
        $pNhatKy = new MNhatKy();
        $this->requireAuth(['Admin']);
        $logs = $pNhatKy->all();
        $this->render('logs', [
            'title' => 'Nhật ký hệ thống',
            'logs' => $logs
        ]);
    }
}
