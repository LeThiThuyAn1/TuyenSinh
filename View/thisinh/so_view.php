<?php
$e = static fn($value) => htmlspecialchars((string)($value !== null && $value !== '' ? $value : 'Chưa cập nhật'), ENT_QUOTES, 'UTF-8');
$dateOfBirth = !empty($student['NgaySinh']) ? date('d/m/Y', strtotime($student['NgaySinh'])) : 'Chưa cập nhật';
$summary = [
    'Mã thí sinh' => $student['MaThiSinh'] ?? '',
    'Mã hồ sơ' => $student['MaHoSo'] ?? '',
    'Số báo danh' => $student['SoBaoDanh'] ?? '',
    'Trạng thái hồ sơ' => $student['TrangThaiHoSo'] ?? ''
];
$sections = [
    'Thông Tin Cá Nhân' => [
        'Họ và tên' => $student['HoTen'] ?? '',
        'Ngày sinh' => $dateOfBirth,
        'Giới tính' => $student['GioiTinh'] ?? '',
        'CCCD' => $student['CCCD'] ?? '',
        'Địa chỉ' => $student['DiaChi'] ?? '',
        'Email' => $student['Email'] ?? '',
        'Số điện thoại' => $student['Sdt'] ?? ''
    ],
    'Thông Tin Thí Sinh' => [
        'Mã thí sinh' => $student['MaThiSinh'] ?? '',
        'Số báo danh' => $student['SoBaoDanh'] ?? '',
        'Lớp' => $student['LopHoc'] ?? '',
        'Trường THCS' => $student['TenTruongTHCS'] ?? '',
        'Địa chỉ trường THCS' => $student['DiaChiTruongTHCS'] ?? ''
    ],
    'Thông Tin Hồ Sơ Dự Thi' => [
        'Đăng ký dự thi' => isset($student['DangKyDuThi']) ? ((int)$student['DangKyDuThi'] === 1 ? 'Có' : 'Không') : '',
        'Hình thức đăng ký' => $student['HinhThucDangKy'] ?? '',
        'Trạng thái hồ sơ' => $student['TrangThaiHoSo'] ?? '',
        'Điểm ưu tiên' => isset($student['DiemUuTien']) ? number_format((float)$student['DiemUuTien'], 2) : '',
        'Điểm trung bình lớp 9' => isset($student['DiemTrungBinhLop9']) ? number_format((float)$student['DiemTrungBinhLop9'], 2) : '',
        'Điểm thi' => $student['TenDiemThi'] ?? '',
        'Địa chỉ điểm thi' => $student['DiaChiDiemThi'] ?? '',
        'Phòng thi' => $student['TenPhongThi'] ?? ''
    ]
];
?>
<div class="card">
    <div class="card-header">
        <div>
            <h3 class="card-title">Chi Tiết Hồ Sơ Thí Sinh</h3>
            <p class="text-muted" style="margin:6px 0 0;">Thông tin hồ sơ trong phạm vi quản lý của Sở GD&ĐT. Chế độ chỉ xem.</p>
        </div>
        <span class="badge badge-success">Chỉ xem</span>
    </div>
    
    <div class="grid-stats" style="grid-template-columns:repeat(auto-fit,minmax(210px,1fr));">
        <?php foreach ($summary as $label => $value): ?>
        <div class="stat-card" style="display:block;">
            <div class="stat-label"><?= $e($label) ?></div>
            <div class="stat-value" style="font-size:25px;overflow-wrap:anywhere;"><?= $e($value) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php foreach ($sections as $sectionTitle => $rows): ?>
<div class="card">
    <div class="card-header"><h3 class="card-title"><?= $e($sectionTitle) ?></h3></div>
    <div class="table-responsive">
        <table class="table"><tbody>
            <?php foreach ($rows as $label => $value): ?>
            <tr>
                <th style="width:38%;min-width:190px;background:#f8fafc;"><?= $e($label) ?></th>
                <td><?= $e($value) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody></table>
    </div>
</div>
<?php endforeach; ?>
<p class="back-button">
    <a class="btn btn-primary" href="index.php?controller=thisinh&action=soSearch">
        ← Quay lại danh sách hồ sơ
    </a>
</p>
<div class="card"><p class="text-muted" style="margin:0;">Chức năng chỉ cho phép xem hồ sơ, không cung cấp thao tác chỉnh sửa hoặc xóa thông tin.</p></div>
