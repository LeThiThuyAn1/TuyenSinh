<?php
$e = static fn($value) => htmlspecialchars((string)($value !== null && $value !== '' ? $value : 'Chưa cập nhật'), ENT_QUOTES, 'UTF-8');
$dateOfBirth = !empty($student['NgaySinh']) ? date('d/m/Y', strtotime($student['NgaySinh'])) : 'Chưa cập nhật';

$statusRaw = (string)($student['TrangThaiHoSo'] ?? '');
$statusLabels = [
    'DaDuyet' => 'Đã duyệt',
    'ChoDuyet' => 'Chờ duyệt',
    'TuChoi' => 'Từ chối',
    'CanBoSung' => 'Cần bổ sung',
    'ChuaDuyet' => 'Chưa duyệt'
];
$statusLabel = $statusLabels[$statusRaw] ?? ($statusRaw !== '' ? $statusRaw : 'Chưa cập nhật');
$statusClass = $statusRaw === 'DaDuyet' ? 'profile-status-approved' : 'profile-status-pending';

$registrationLabels = [
    'DuThi' => 'Dự thi',
    'XetTuyen' => 'Xét tuyển'
];
$registrationType = $student['HinhThucDangKy'] ?? '';
$registrationType = $registrationLabels[$registrationType] ?? $registrationType;

$personal = [
    'Họ và tên' => $student['HoTen'] ?? '',
    'Ngày sinh' => $dateOfBirth,
    'Giới tính' => ($student['GioiTinh'] ?? '') === 'Nu' ? 'Nữ' : (($student['GioiTinh'] ?? '') === 'Nam' ? 'Nam' : ($student['GioiTinh'] ?? '')),
    'CCCD' => $student['CCCD'] ?? '',
    'Địa chỉ' => $student['DiaChi'] ?? '',
    'Email' => $student['Email'] ?? '',
    'Số điện thoại' => $student['Sdt'] ?? ''
];
$education = [
    'Lớp' => $student['LopHoc'] ?? '',
    'Trường THCS' => $student['TenTruongTHCS'] ?? '',
    'Địa chỉ trường THCS' => $student['DiaChiTruongTHCS'] ?? ''
];
$admission = [
    'Đăng ký dự thi' => isset($student['DangKyDuThi']) ? ((int)$student['DangKyDuThi'] === 1 ? 'Có' : 'Không') : '',
    'Hình thức đăng ký' => $registrationType,
    'Điểm ưu tiên' => isset($student['DiemUuTien']) ? number_format((float)$student['DiemUuTien'], 2) : '',
    'Điểm trung bình lớp 9' => isset($student['DiemTrungBinhLop9']) ? number_format((float)$student['DiemTrungBinhLop9'], 2) : '',
    'Địa điểm thi' => $student['TenDiemThi'] ?? '',
    'Địa chỉ điểm thi' => $student['DiaChiDiemThi'] ?? '',
    'Phòng thi' => $student['TenPhongThi'] ?? ''
];
$renderFields = static function(array $fields) use ($e) {
    foreach ($fields as $label => $value): ?>
        <div class="profile-field">
            <div class="profile-field-label"><?= $e($label) ?></div>
            <div class="profile-field-value"><?= $e($value) ?></div>
        </div>
    <?php endforeach;
};
?>
<div class="profile-page">
    <div class="profile-heading">
        <div>
            <div class="profile-eyebrow">CỔNG THÔNG TIN TUYỂN SINH LỚP 10</div>
            <h2 class="profile-page-title">Hồ sơ thí sinh</h2>
            <p class="profile-page-description">Thông tin cá nhân và hồ sơ đăng ký dự thi của bạn.</p>
        </div>
        <a href="index.php?controller=thisinh&action=profileRequests" class="btn btn-primary profile-edit-button">
            <span class="ui-icon icon-edit" aria-hidden="true"></span>
            Đề nghị chỉnh sửa thông tin
        </a>
    </div>

    <section class="profile-overview">
        <div class="profile-overview-heading">
            <div>
                <div class="profile-overview-label">THÔNG TIN HỒ SƠ</div>
                <div class="profile-candidate-name"><?= $e($student['HoTen'] ?? '') ?></div>
            </div>
            <span class="profile-status <?= $statusClass ?>"><?= $e($statusLabel) ?></span>
        </div>
        <div class="profile-summary-grid">
            <div class="profile-summary-item">
                <span>Mã thí sinh</span>
                <strong><?= $e($student['MaThiSinh'] ?? '') ?></strong>
            </div>
            <div class="profile-summary-item">
                <span>Mã hồ sơ</span>
                <strong><?= $e($student['MaHoSo'] ?? '') ?></strong>
            </div>
            <div class="profile-summary-item">
                <span>Số báo danh</span>
                <strong><?= $e($student['SoBaoDanh'] ?? '') ?></strong>
            </div>
        </div>
    </section>

    <section class="profile-section">
        <div class="profile-section-heading">
            <span class="profile-section-number">01</span>
            <div>
                <h3>Thông tin cá nhân</h3>
                <p>Thông tin định danh và liên hệ của thí sinh</p>
            </div>
        </div>
        <div class="profile-fields-grid">
            <?php $renderFields($personal); ?>
        </div>
    </section>

    <section class="profile-section">
        <div class="profile-section-heading">
            <span class="profile-section-number">02</span>
            <div>
                <h3>Thông tin học tập</h3>
                <p>Thông tin trường và lớp học hiện tại</p>
            </div>
        </div>
        <div class="profile-fields-grid">
            <?php $renderFields($education); ?>
        </div>
    </section>

    <section class="profile-section">
        <div class="profile-section-heading">
            <span class="profile-section-number">03</span>
            <div>
                <h3>Thông tin đăng ký dự thi</h3>
                <p>Thông tin đăng ký và phân công dự thi</p>
            </div>
        </div>
        <div class="profile-fields-grid">
            <?php $renderFields($admission); ?>
        </div>
    </section>

    <div class="profile-note">
        <span class="ui-icon icon-file" aria-hidden="true"></span>
        Hồ sơ này được hiển thị để tra cứu. Nếu cần thay đổi thông tin, vui lòng gửi đề nghị chỉnh sửa.
    </div>
</div>
