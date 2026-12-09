<?php
require_once("Model/connect.php");
/**
 * MODEL: NHẬT KÝ HỆ THỐNG (NhatKyHeThong)
 */
class MNhatKy {
    public function all() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT nk.*, tk.TenDangNhap, tk.VaiTro
                FROM NhatKyHeThong nk
                LEFT JOIN TaiKhoan tk ON nk.MaTaiKhoan = tk.MaTaiKhoan
                ORDER BY nk.ThoiGian DESC
                LIMIT 100";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function log($action, $maTaiKhoan, $doiTuong, $maDoiTuong, $cu = null, $moi = null, $lyDo = '') {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        $sql = "INSERT INTO NhatKyHeThong (MaNhatKy, HanhDong, ThoiGian, MaTaiKhoan, DoiTuongTacDong, MaDoiTuong, DuLieuCu, DuLieuMoi, LyDo)
                VALUES (:MaNK, :Action, NOW(), :MaTK, :DoiTuong, :MaDT, :Cu, :Moi, :LyDo)";
        $stmt = $con->prepare($sql);
        return $stmt->execute([
            'MaNK' => 'NK-' . uniqid(),
            'Action' => $action,
            'MaTK' => $maTaiKhoan,
            'DoiTuong' => $doiTuong,
            'MaDT' => $maDoiTuong,
            'Cu' => is_array($cu) ? json_encode($cu, JSON_UNESCAPED_UNICODE) : $cu,
            'Moi' => is_array($moi) ? json_encode($moi, JSON_UNESCAPED_UNICODE) : $moi,
            'LyDo' => $lyDo
        ]);
    }
}
