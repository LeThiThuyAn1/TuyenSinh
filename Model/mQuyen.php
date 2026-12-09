<?php
require_once("Model/connect.php");

class MQuyen {

    public function getScope($user) {

        $p = new Connect();
        $con = $p->connect();

        $scope = [
            'unit' => null,
            'officer' => null,
            'sites' => [],
            'bags' => []
        ];

        if (!$con) return $scope;

        // Lấy thông tin cán bộ
        $stmt = $con->prepare("
            SELECT MaCanBo, MaDonVi
            FROM CanBo
            WHERE MaTaiKhoan = :id
            AND TrangThai != 'KhongHoatDong'
            ORDER BY MaCanBo
            LIMIT 1
        ");

        $stmt->execute([
            'id' => $user['MaTaiKhoan']
        ]);

        $staff = $stmt->fetch();

        if (!$staff) return $scope;

        $scope['unit'] = $staff['MaDonVi'];
        $scope['officer'] = $staff['MaCanBo'];

        // Xác định loại hội đồng
        $type = in_array(
            $user['VaiTro'],
            ['ThuKyCoiThi', 'HoiDongThi'],
            true
        ) ? 'CoiThi' : (
            in_array(
                $user['VaiTro'],
                ['ThuKyPhucKhao', 'HoiDongPhucKhao'],
                true
            ) ? 'PhucKhao' : 'ChamThi'
        );

        // Lấy danh sách điểm thi thuộc hội đồng
        $stmt = $con->prepare("
            SELECT DISTINCT hd.MaDiemThi
            FROM ThanhVienHoiDong tv
            JOIN HoiDongThi hd
                ON tv.MaHoiDong = hd.MaHoiDong
            WHERE tv.MaCanBo = :id
            AND hd.LoaiHoiDong = :type
        ");

        $stmt->execute([
            'id' => $staff['MaCanBo'],
            'type' => $type
        ]);

        $scope['sites'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Lấy các bì được phân công chấm
        $stmt = $con->prepare("
            SELECT DISTINCT MaBi
            FROM PhanCongChamThi
            WHERE MaCanBo = :id
            AND TrangThai = 'DaPhanCong'
        ");

        $stmt->execute([
            'id' => $staff['MaCanBo']
        ]);

        $scope['bags'] = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Phân quyền theo mô hình một Hội đồng chấm thi tập trung
        if (in_array(
            $user['VaiTro'],
            ['ThuKyChamThi', 'HoiDongCham'],
            true
        )) {

            // Kiểm tra cán bộ có thuộc Hội đồng chấm thi không
            $stmt = $con->prepare("
                SELECT COUNT(*)
                FROM ThanhVienHoiDong tv
                JOIN HoiDongThi hd
                    ON tv.MaHoiDong = hd.MaHoiDong
                WHERE tv.MaCanBo = :id
                AND hd.LoaiHoiDong = 'ChamThi'
            ");

            $stmt->execute([
                'id' => $staff['MaCanBo']
            ]);

            $isMember = (int)$stmt->fetchColumn() > 0;

            // Kiểm tra hệ thống chỉ có một Hội đồng chấm thi
            $stmt = $con->query("
                SELECT COUNT(*)
                FROM HoiDongThi
                WHERE LoaiHoiDong = 'ChamThi'
            ");

            $councilCount = (int)$stmt->fetchColumn();

            if ($isMember && $councilCount === 1) {

                // Hội đồng tập trung quản lý toàn bộ bì
                $stmt = $con->query("
                    SELECT MaBi
                    FROM BiBaiThi
                ");

                $scope['bags'] =
                    $stmt->fetchAll(PDO::FETCH_COLUMN);

            } else {

                // Không tự động mở rộng quyền khi chưa xác định
                // được phạm vi quản lý của hội đồng
                $scope['bags'] = [];

            }
        }

        return $scope;
    }
}
