<?php
/**
 * CONTROLLER: TRANG TĨNH & THÔNG BÁO LỖI (PagesController)
 */
class CPages extends CBase {
    public function __construct() {
        $this->folder = 'pages';
    }

    public function home() {
        $this->redirect('auth', 'login');
    }

    public function error() {
        http_response_code(404);
        $this->render('error', ['title' => 'Lỗi 404 - Không tìm thấy trang']);
    }
}
