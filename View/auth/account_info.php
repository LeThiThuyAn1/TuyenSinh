<?php
// Chỉ hiển thị thông tin phiên hiện tại, không nhận mã tài khoản từ URL.
$accountFields = [
    'Tên đăng nhập' => $user['TenDangNhap'] ?? '',
    'Vai trò' => $roleLabel,
    'Email' => $user['Email'] ?? '',
    'Số điện thoại' => $user['Sdt'] ?? '',
    'Trạng thái' => ['KichHoat'=>'Đang hoạt động','BiKhoa'=>'Đã khóa'][$user['TrangThai'] ?? ''] ?? ($user['TrangThai'] ?? '')
];
?>
<section class="account-page">
    <p class="account-page-intro">Thông tin tài khoản đang sử dụng trên hệ thống.</p>
    <div class="account-panel">
        <div class="account-panel-head">
            <span class="user-avatar" aria-hidden="true"><?= htmlspecialchars($avatarLetter) ?></span>
            <div><h3><?= htmlspecialchars($displayName) ?></h3><p><?= htmlspecialchars($roleLabel) ?></p></div>
        </div>
        <dl class="account-fields">
            <?php foreach ($accountFields as $label => $value): ?>
                <div class="account-field"><dt><?= htmlspecialchars($label) ?></dt><dd><?= htmlspecialchars((string)($value !== '' && $value !== null ? $value : 'Chưa cập nhật')) ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <div class="account-panel-footer">
            <a class="btn btn-outline" href="index.php">Về trang chính</a>
            <a class="btn btn-primary" href="index.php?controller=auth&amp;action=changePassword">Đổi mật khẩu</a>
        </div>
    </div>
</section>
