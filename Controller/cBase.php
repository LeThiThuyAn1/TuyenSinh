<?php
require_once("Model/mTaiKhoan.php");
require_once("Model/mQuyen.php");
/**
 * CONTROLLER CƠ SỞ (BASE CONTROLLER)
 * Theo cấu trúc projectCaNhan (render view file qua layouts/application.php)
 */
class CBase {
    protected $folder;

    function render($file, $data = array()) {
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(24));
        $view_file = 'View/' . $this->folder . '/' . $file . '.php';
        if (is_file($view_file)) {
            extract($data, EXTR_SKIP);
            ob_start();
            require $view_file;
            $content = ob_get_clean();
            $csrfField='<input type="hidden" name="csrf_token" value="'.htmlspecialchars($_SESSION['csrf_token']).'">';
            $content=preg_replace('/<form\b[^>]*method=["\']post["\'][^>]*>/i','$0'.$csrfField,$content);
            require("View/layouts/application.php");
        } else {
            header('Location: index.php?controller=pages&action=error');
            exit;
        }
    }

    function redirect($controller, $action = 'index', $params = []) {
        $url = "index.php?controller={$controller}&action={$action}";
        foreach ($params as $k => $v) {
            $url .= "&{$k}=" . urlencode($v);
        }
        header("Location: {$url}");
        exit;
    }

    function json($data, $statusCode = 200) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($statusCode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    function requireAuth($allowedRoles = []) {
        if (!isset($_SESSION['user'])) {
            $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Vui lòng đăng nhập để tiếp tục.'];
            $this->redirect('auth', 'login');
        }
        $pTaiKhoan = new MTaiKhoan();
        $user = $pTaiKhoan->find($_SESSION['user']['MaTaiKhoan']);
        if (!$user || $user['TrangThai'] !== 'KichHoat') {
            unset($_SESSION['user']);
            $this->redirect('auth', 'login');
        }
        unset($user['MatKhauBam']);
        $_SESSION['user'] = $user;
        if (!empty($allowedRoles) && !in_array($user['VaiTro'], $allowedRoles)) {
            $this->forbidden();
        }
        return $user;
    }

    function forbidden() {
        http_response_code(403);
        echo 'Bạn không có quyền truy cập dữ liệu hoặc chức năng này.';
        exit;
    }
    function scope($user) { $p = new MQuyen(); return $p->getScope($user); }
    function schoolScope($user, $requested = '') {
        if (!is_string($requested)) $this->forbidden();
        if ($user['VaiTro'] === 'Admin') return $requested ?: 'THPT-01';
        $scope = $this->scope($user);
        if (!$scope['unit'] || ($requested !== '' && $requested !== $scope['unit'])) $this->forbidden();
        return $scope['unit'];
    }
    function requireCandidateScope($user, $candidate) {
        if ($user['VaiTro'] === 'Admin') return;
        $scope=$this->scope($user);
        if (!$candidate || !$scope['unit'] || $candidate['MaTruongTHCS'] !== $scope['unit']) $this->forbidden();
    }
    function requireBagScope($user, $bagId) {
        if (in_array($user['VaiTro'], ['Admin','SoGDDT'], true)) return;
        $scope=$this->scope($user);
        if (!in_array($bagId,$scope['bags'],true)) $this->forbidden();
    }

    function setFlash($type, $message) {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }
}
