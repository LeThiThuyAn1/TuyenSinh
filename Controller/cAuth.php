<?php
require_once("functions.php");
/**
 * CONTROLLER: XÁC THỰC & ĐĂNG NHẬP (AuthController)
 */
require_once("Model/mTaiKhoan.php");
require_once("Model/mNhatKy.php");

class CAuth extends CBase {
    public function __construct() {
        $this->folder = 'auth';
    }

    public function login() {
        if (isset($_SESSION['user'])) {
            $role = $_SESSION['user']['VaiTro'];
            $target = getControllerByRole($role);
            $this->redirect($target, 'index');
        }

        $this->render('login', ['title' => 'Đăng Nhập - Hệ Thống Tuyển Sinh Lớp 10']);
    }

    public function processLogin() {
        $pTaiKhoan = new MTaiKhoan();
        $pNhatKy = new MNhatKy();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('auth', 'login');
        }

        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        // Dữ liệu đăng nhập phải là chuỗi.
        if (!is_string($username) || !is_string($password)) {
            $this->setFlash('danger', 'Tên đăng nhập hoặc mật khẩu không chính xác.');
            $this->redirect('auth', 'login');
        }
        $username = trim($username);

        if (empty($username) || empty($password)) {
            $this->setFlash('danger', 'Vui lòng nhập tên đăng nhập và mật khẩu.');
            $this->redirect('auth', 'login');
        }

        $user = $pTaiKhoan->authenticate($username, $password);
        if (!$user) {
            $this->setFlash('danger', 'Tên đăng nhập hoặc mật khẩu không chính xác.');
            $this->redirect('auth', 'login');
        }

        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $pNhatKy->log('DangNhap', $user['MaTaiKhoan'], 'TaiKhoan', $user['MaTaiKhoan'], null, 'Dang nhap thanh cong', 'Nguoi dung dang nhap');

        $displayName = $user['TenDangNhap'];
        if ($user['VaiTro'] === 'Admin') {
            $displayName = 'Quản trị viên';
        }

        $this->setFlash('success', 'Đăng nhập thành công! Chào mừng ' . $displayName . '!');
        
        $role = $user['VaiTro'];
        $target = getControllerByRole($role);
        $this->redirect($target, 'index');
    }

    public function quickLogin() {
        $pTaiKhoan = new MTaiKhoan();
        $username = $_POST['user'] ?? $_GET['user'] ?? '';
        $demoUsers = [
            'admin_system', 'canbo_sogddt', 'thcs_votruongtoan',
            'thpt_lehongphong', 'thuky_coithi', 'thuky_chamthi',
            'thuky_phuckhao', '100101', '100102', '100103'
        ];
        if (!is_string($username) || !in_array($username, $demoUsers, true)) {
            $this->setFlash('danger', 'Vui lòng chọn một tài khoản mẫu hợp lệ.');
            $this->redirect('auth', 'login');
        }
        $p = new Connect();
        if (!$p->connect()) {
            $this->setFlash('danger', 'Không kết nối được cơ sở dữ liệu. Vui lòng bật MySQL trong XAMPP.');
            $this->redirect('auth', 'login');
        }

        // Tự động đăng nhập với mật khẩu mặc định 123
        $user = $pTaiKhoan->authenticate($username, '123');
        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user'] = $user;
            $this->setFlash('success', 'Đã chuyển nhanh sang vai trò: ' . $user['VaiTro']);
            $role = $user['VaiTro'];
            $target = getControllerByRole($role);
            $this->redirect($target, 'index');
        }

        $this->setFlash('danger', 'Tài khoản mẫu chưa được tạo, đã bị khóa hoặc đã đổi mật khẩu. Hãy đăng nhập bằng mật khẩu hiện tại.');
        $this->redirect('auth', 'login');
    }

    public function changePassword() {
        $this->requireAuth();$this->render('password',['title'=>'Đổi mật khẩu']);
    }
    public function updatePassword() {
        $user=$this->requireAuth();$password=$_POST['new_password']??'';$current=$_POST['current_password']??'';
        if (!is_string($password)||!is_string($current)||$password!==($_POST['confirm_password']??'')) {
            $this->setFlash('danger','Mật khẩu xác nhận không khớp.');$this->redirect('auth','changePassword');
        }
        $p=new MTaiKhoan();$ok=$p->setPassword($user['MaTaiKhoan'],$password,$user['MaTaiKhoan'],$current);
        if ($ok) session_regenerate_id(true);
        $this->setFlash($ok?'success':'danger',$ok?'Đã đổi mật khẩu.':'Mật khẩu hiện tại sai hoặc mật khẩu mới không đủ 8–72 byte.');$this->redirect('auth','changePassword');
    }

    public function logout() {
        $pNhatKy = new MNhatKy();

        // Ghi nhật ký trước khi xóa thông tin tài khoản khỏi session.
        if (isset($_SESSION['user'])) {
            $maTaiKhoan = $_SESSION['user']['MaTaiKhoan'];
            $pNhatKy->log(
                'DangXuat', $maTaiKhoan, 'TaiKhoan', $maTaiKhoan,
                null, null, 'Nguoi dung dang xuat'
            );
            unset($_SESSION['user']);
        }

        // Xóa toàn bộ dữ liệu phiên và cookie phiên đăng nhập.
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '', time() - 3600,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }

        // Hủy phiên cũ, không tạo phiên mới và không thêm thông báo.
        session_destroy();
        header("Location: index.php?controller=auth&action=login");
        exit;
    }
}
