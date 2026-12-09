<?php
$user = $_SESSION['user'] ?? null;
$role = $user['VaiTro'] ?? '';
$adminAccounts = ($_GET['section'] ?? '') === 'accounts';
$displayName = $role === 'Admin' ? 'Quản trị viên' : ($user['TenDangNhap'] ?? '');
if ($role === 'Admin' && ($_GET['controller'] ?? '') === 'admin' && ($_GET['action'] ?? '') === 'users') {
    $title = $adminAccounts ? 'Quản lý tài khoản' : 'Quản lý nhân sự';
}
$roleLabels = [
    'Admin'=>'Quản trị viên', 'SoGDDT'=>'Sở GD&ĐT', 'THCS'=>'Trường THCS',
    'THPT'=>'Trường THPT', 'ThiSinh'=>'Thí sinh',
    'ThuKyCoiThi'=>'Thư ký Hội đồng coi thi', 'HoiDongThi'=>'Thư ký Hội đồng coi thi',
    'ThuKyChamThi'=>'Thư ký Hội đồng chấm thi', 'HoiDongCham'=>'Thư ký Hội đồng chấm thi',
    'ThuKyPhucKhao'=>'Thư ký Hội đồng phúc khảo', 'HoiDongPhucKhao'=>'Thư ký Hội đồng phúc khảo'
];
$roleLabel = $roleLabels[$role] ?? $role;
$avatarLetter = mb_substr($user['TenDangNhap'] ?? 'U', 0, 1);
$isLoggedIn = !empty($user);
// Trang thông tin chỉ đọc, dùng phiên đăng nhập hiện tại.
$isAccountPage = $isLoggedIn && ($_GET['view'] ?? '') === 'account' && ($_GET['controller'] ?? '') === 'auth' && ($_GET['action'] ?? '') === 'changePassword';
if ($isAccountPage) $title = 'Thông tin tài khoản';
$dbConnected = ((new Connect())->connect() !== null);
// Số yêu cầu chờ duyệt của đúng trường THCS, chỉ phục vụ hiển thị.
$sidebarPendingRequests = 0;
if ($role === 'THCS' && $dbConnected) {
    if (isset($pendingProfileRequests)) {
        $sidebarPendingRequests = $pendingProfileRequests;
    } else {
        require_once("Model/mQuyen.php");
        require_once("Model/mYeuCauHoSo.php");
        $requestScopeModel = new MQuyen();
        $requestScope = $requestScopeModel->getScope($user);
        if (!empty($requestScope['unit'])) {
            $requestModel = new MYeuCauHoSo();
            $sidebarRequests = $requestModel->all(null, $requestScope['unit']);
            foreach ($sidebarRequests as $sidebarRequest) {
                if ($sidebarRequest['TrangThai'] === 'ChoDuyet') {
                    $sidebarPendingRequests++;
                }
            }
        }
    }
}
// Chỉ đếm bài chờ vòng 3 thuộc các bì mà tài khoản được phép quản lý.
$sidebarPendingThird = 0;
if (in_array($role, ['ThuKyChamThi', 'HoiDongCham'], true) && $dbConnected) {
    require_once('Model/mQuyen.php');
    require_once('Model/mBaiThi.php');
    $scoreScopeModel = new MQuyen();
    $scoreScope = $scoreScopeModel->getScope($user);
    $scoreModel = new MBaiThi();
    $scoreStats = $scoreModel->bagStats();
    foreach ($scoreScope['bags'] as $bagId) {
        $sidebarPendingThird += (int)($scoreStats[$bagId]['pendingThird'] ?? 0);
    }
}
$flash = $_SESSION['flash'] ?? null;
if (isset($_SESSION['flash'])) {
    unset($_SESSION['flash']);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token']??'') ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Hệ Thống Tuyển Sinh Vào Lớp 10') ?></title>
    <!-- CSS Hệ thống -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .sidebar-nav .nav-item { gap: 10px; }
        .thcs-request-count { display:inline-flex; align-items:center; justify-content:center; min-width:22px; height:22px; padding:0 6px; border-radius:12px; background:#dc2626; color:#fff; font-size:12px; font-weight:600; flex-shrink:0; }
        .sidebar-nav .thcs-request-count { margin-left:auto; }
        .sidebar-nav .nav-item .ui-icon { width: 18px; height: 18px; flex-shrink: 0; }
        .account-menu { position: relative; }
        .account-menu summary { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border: 1px solid var(--border-color, #e2e8f0); border-radius: 8px; cursor: pointer; list-style: none; }
        .account-menu summary::-webkit-details-marker { display: none; }
        .account-chevron { width: 7px; height: 7px; border-right: 2px solid currentColor; border-bottom: 2px solid currentColor; transform: rotate(45deg); margin: 0 2px 4px; }
        .account-dropdown { position: absolute; right: 0; top: calc(100% + 8px); width: 250px; max-width: 85vw; background: #fff; color: #1e293b; border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 8px 24px #0f172a1a; z-index: 1000; padding: 6px; }
        .account-heading { padding: 12px; border-bottom: 1px solid #e2e8f0; overflow-wrap: anywhere; }
        .account-heading small { display: block; color: #64748b; margin-top: 5px; }
        .account-item { display: flex; align-items: center; gap: 10px; width: 100%; padding: 11px 12px; border: 0; border-radius: 6px; background: transparent; color: inherit; font: inherit; text-align: left; text-decoration: none; cursor: pointer; }
        .account-item:hover, .account-item:focus-visible { background: #f1f5f9; }
        .account-logout { color: #b91c1c; }
        .account-menu summary { border: 0; padding: 6px 8px; border-radius: 6px; font-size: 14px; }
        .account-menu summary:hover, .account-menu[open] summary { background: #f1f5f9; }
        .account-menu .user-avatar, .account-panel-head .user-avatar { flex-shrink: 0; }
        .header-account-name { font-weight: 600; }
        .account-dropdown { border-radius: 6px; box-shadow: 0 4px 14px #0f172a15; }
        .account-page { max-width: 880px; }
        .account-page-intro { color: #64748b; margin: 0 0 22px; }
        .account-panel { background: white; border: 1px solid #e2e8f0; border-radius: 8px; }
        .account-panel-head { display: flex; align-items: center; gap: 15px; padding: 22px 24px; border-bottom: 1px solid #e2e8f0; }
        .account-panel-head p { margin: 4px 0 0; color: #64748b; font-size: 14px; }
        .account-fields { margin: 0; padding: 0 24px; }
        .account-field { display: grid; grid-template-columns: minmax(130px, 30%) minmax(0,1fr); gap: 14px; padding: 16px 0; border-bottom: 1px solid #edf0f4; }
        .account-field:last-child { border: 0; }
        .account-field dt { color: #64748b; }
        .account-field dd { margin: 0; overflow-wrap: anywhere; }
        .account-panel-footer { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 10px; padding: 16px 24px; border-top: 1px solid #e2e8f0; }
        @media(max-width: 600px) { .account-field { grid-template-columns: 1fr; gap: 5px; } .account-panel-head,.account-panel-footer { padding: 16px; } .account-fields { padding: 0 16px; } }
    </style>
</head>
<body class="<?= $isLoggedIn ? 'app-dashboard' : 'app-auth' ?>">

    <?php if (!$dbConnected): ?>
    <div class="db-alert-banner">
        <span class="ui-icon icon-warning" aria-hidden="true"></span> <strong>Chưa kết nối MySQL XAMPP!</strong> Vui lòng bật module MySQL trong XAMPP và Import tập tin <code>database/tuyensinh10_xampp.sql</code> vào phpMyAdmin.
    </div>
    <?php endif; ?>

    <?php if ($isLoggedIn): ?>
    <div class="app-layout">
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <div class="brand-icon"><span class="ui-icon icon-graduation" aria-hidden="true"></span></div>
                <div class="brand-info">
                    <span class="brand-title">TUYENSINH10</span>
                    <span class="brand-subtitle">Hệ Thống Tuyển Sinh Lớp 10</span>
                </div>
            </div>

            <div class="user-profile-badge">
                <div class="user-avatar"><?= htmlspecialchars($avatarLetter) ?></div>
                <div class="user-meta">
                    <div class="user-name"><?= htmlspecialchars($displayName) ?></div>
                    <span class="badge badge-role"><?= htmlspecialchars($role === 'Admin' ? 'Admin' : $roleLabel) ?></span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <?php if ($role === 'Admin'): ?>
                    <a href="index.php?controller=admin&action=index" class="nav-item <?= ($this->folder === 'admin' && ($_GET['action'] ?? 'index') === 'index') ? 'active' : '' ?>"><span class="ui-icon icon-home" aria-hidden="true"></span> Trang chủ</a>
                    <a href="index.php?controller=admin&action=users" class="nav-item <?= ($_GET['action'] ?? '') === 'users' && !$adminAccounts ? 'active' : '' ?>"><span class="ui-icon icon-users" aria-hidden="true"></span> Quản lý nhân sự</a>
                    <a href="index.php?controller=admin&action=users&section=accounts" class="nav-item <?= (($_GET['action'] ?? '') === 'users' && $adminAccounts) ? 'active' : '' ?>"><span class="ui-icon icon-key" aria-hidden="true"></span> Quản lý tài khoản</a>
                    <a href="index.php?controller=admin&action=schools" class="nav-item <?= ($_GET['action'] ?? '') === 'schools' ? 'active' : '' ?>"><span class="ui-icon icon-school" aria-hidden="true"></span> Quản lý trường học</a>
                    <a href="index.php?controller=admin&action=quotas" class="nav-item <?= ($_GET['action'] ?? '') === 'quotas' ? 'active' : '' ?>"><span class="ui-icon icon-chart" aria-hidden="true"></span> Quản lý chỉ tiêu</a>
                    <a href="index.php?controller=admin&action=logs" class="nav-item <?= ($_GET['action'] ?? '') === 'logs' ? 'active' : '' ?>"><span class="ui-icon icon-file" aria-hidden="true"></span> Nhật ký hệ thống</a>
                <?php elseif ($role === 'SoGDDT'): ?>
                    <a href="index.php?controller=thisinh&action=soSearch" class="nav-item <?= ($_GET['action'] ?? '') === 'soSearch' || ($_GET['action'] ?? '') === 'soView' ? 'active' : '' ?>"><span class="ui-icon icon-users" aria-hidden="true"></span> Tra Cứu Hồ Sơ Thí Sinh</a>
                    <a href="index.php?controller=sogddt&action=index" class="nav-item <?= empty($_GET['action']) || $_GET['action'] === 'index' ? 'active' : '' ?>"><span class="ui-icon icon-building" aria-hidden="true"></span> Tổng Quan Sở GD&ĐT</a>
                    <a href="index.php?controller=sogddt&action=periods" class="nav-item <?= ($_GET['action'] ?? '') === 'periods' ? 'active' : '' ?>"><span class="ui-icon icon-gear" aria-hidden="true"></span> Thiết lập kỳ tuyển sinh</a>
                    <a href="index.php?controller=sogddt&action=councils" class="nav-item <?= ($_GET['action'] ?? '') === 'councils' ? 'active' : '' ?>"><span class="ui-icon icon-clipboard" aria-hidden="true"></span> Điểm & Hội Đồng Thi</a>
                    <a href="index.php?controller=sogddt&action=phach" class="nav-item <?= ($_GET['action'] ?? '') === 'phach' ? 'active' : '' ?>"><span class="ui-icon icon-file" aria-hidden="true"></span> Quản Lý Phách</a>
                    <a href="index.php?controller=sogddt&action=admission" class="nav-item <?= ($_GET['action'] ?? '') === 'admission' ? 'active' : '' ?>"><span class="ui-icon icon-gear" aria-hidden="true"></span> Xét Tuyển Tự Động</a>
                    <a href="index.php?controller=sogddt&action=statistics" class="nav-item <?= ($_GET['action'] ?? '') === 'statistics' ? 'active' : '' ?>"><span class="ui-icon icon-chart" aria-hidden="true"></span> Xem Báo Cáo Điểm Thi</a>
                <?php elseif ($role === 'THCS'): ?>
                    <a href="index.php?controller=thcs&action=index" class="nav-item active"><span class="ui-icon icon-book" aria-hidden="true"></span> Quản Lý Hồ Sơ Lớp 9<?php if ($sidebarPendingRequests > 0): ?><span class="thcs-request-count" aria-label="<?= (int)$sidebarPendingRequests ?> yêu cầu chờ xử lý"><?= (int)$sidebarPendingRequests ?></span><?php endif; ?></a>
                <?php elseif ($role === 'THPT'): ?>
                    <a href="index.php?controller=thpt&action=index" class="nav-item <?= empty($_GET['action']) || $_GET['action'] === 'index' ? 'active' : '' ?>"><span class="ui-icon icon-school" aria-hidden="true"></span> Tra Cứu Kết Quả</a>
                    <a href="index.php?controller=thpt&action=results" class="nav-item <?= ($_GET['action'] ?? '') === 'results' ? 'active' : '' ?>"><span class="ui-icon icon-award" aria-hidden="true"></span> Danh Sách Trúng Tuyển</a>
                    <a href="index.php?controller=thpt&action=supplementary" class="nav-item <?= ($_GET['action'] ?? '') === 'supplementary' ? 'active' : '' ?>"><span class="ui-icon icon-target" aria-hidden="true"></span> Xét Tuyển Bổ Sung</a>
                <?php elseif ($role === 'ThuKyCoiThi' || $role === 'HoiDongThi'): ?>
                    <a href="index.php?controller=coithi&action=index" class="nav-item active"><span class="ui-icon icon-clipboard" aria-hidden="true"></span> Phân Công Coi Thi</a>
                <?php elseif ($role === 'ThuKyChamThi' || $role === 'HoiDongCham'): ?>
                    <a href="index.php?controller=chamthi&action=assignments" class="nav-item <?= ($_GET['action']??'')==='assignments'?'active':'' ?>"><span class="ui-icon icon-users" aria-hidden="true"></span> Quản lý công tác chấm thi</a>
                    <a href="index.php?controller=chamthi&action=index" class="nav-item <?= in_array($_GET['action']??'index',['index','scores'])?'active':'' ?>"><span class="ui-icon icon-edit" aria-hidden="true"></span> Quản lý điểm bài thi<?php if ($sidebarPendingThird > 0): ?><span class="thcs-request-count" aria-label="<?= $sidebarPendingThird ?> bài chờ vòng 3"><?= $sidebarPendingThird ?></span><?php endif; ?></a>
                <?php elseif ($role === 'ThuKyPhucKhao' || $role === 'HoiDongPhucKhao'): ?>
                    <a href="index.php?controller=phuckhao&action=index" class="nav-item active"><span class="ui-icon icon-search" aria-hidden="true"></span> Xử Lý Phúc Khảo</a>
                <?php elseif ($role === 'ThiSinh'): ?>
                    <a href="index.php?controller=thisinh&action=index" class="nav-item <?= empty($_GET['action']) || $_GET['action'] === 'index' ? 'active' : '' ?>"><span class="ui-icon icon-home" aria-hidden="true"></span> Trang Cá Nhân Thí Sinh</a>
                    <a href="index.php?controller=thisinh&action=profile" class="nav-item <?= ($_GET['action'] ?? '') === 'profile' ? 'active' : '' ?>"><span class="ui-icon icon-file" aria-hidden="true"></span> Xem Hồ Sơ Thí Sinh</a>
                    <a href="index.php?controller=thisinh&action=profileRequests" class="nav-item <?= ($_GET['action'] ?? '') === 'profileRequests' ? 'active' : '' ?>"><span class="ui-icon icon-edit" aria-hidden="true"></span> Chỉnh Sửa Hồ Sơ</a>
                    <a href="index.php?controller=thisinh&action=preferences" class="nav-item <?= ($_GET['action'] ?? '') === 'preferences' ? 'active' : '' ?>"><span class="ui-icon icon-target" aria-hidden="true"></span> Đăng Ký Nguyện Vọng</a>
                    <a href="index.php?controller=thisinh&action=scores" class="nav-item <?= ($_GET['action'] ?? '') === 'scores' ? 'active' : '' ?>"><span class="ui-icon icon-chart" aria-hidden="true"></span> Tra Cứu Điểm Thi</a>
                    <a href="index.php?controller=thisinh&action=admission" class="nav-item <?= ($_GET['action'] ?? '') === 'admission' ? 'active' : '' ?>"><span class="ui-icon icon-graduation" aria-hidden="true"></span> Trúng Tuyển & Nhập Học</a>
                    <a href="index.php?controller=thisinh&action=appeal" class="nav-item <?= ($_GET['action'] ?? '') === 'appeal' ? 'active' : '' ?>"><span class="ui-icon icon-clipboard" aria-hidden="true"></span> Đơn Phúc Khảo</a>
                <?php endif; ?>

            </nav>
        </aside>

        <!-- MAIN CONTENT AREA -->
        <div class="main-wrapper">
            <header class="topbar">
                <div class="topbar-title">
                    <h4><?= htmlspecialchars($title ?? 'Hệ Thống Tuyển Sinh Lớp 10') ?></h4>
                </div>
                <div class="topbar-actions">
                    <details class="account-menu" id="accountMenu">
                        <summary><span class="user-avatar" aria-hidden="true"><?= htmlspecialchars($avatarLetter) ?></span><span class="header-account-name"><?= htmlspecialchars($displayName) ?></span><span class="account-chevron" aria-hidden="true"></span></summary>
                        <div class="account-dropdown">
                            <div class="account-heading"><strong><?= htmlspecialchars($roleLabel) ?></strong><small><?= htmlspecialchars($user['TenDangNhap'] ?? '') ?></small></div>
                            <a class="account-item" href="index.php?controller=auth&amp;action=changePassword&amp;view=account"<?= $isAccountPage ? ' aria-current="page"' : '' ?>><span class="ui-icon icon-user" aria-hidden="true"></span> Thông tin tài khoản</a>
                            <a class="account-item" href="index.php?controller=auth&action=changePassword"><span class="ui-icon icon-key" aria-hidden="true"></span> Đổi mật khẩu</a>
                            <form method="post" action="index.php?controller=auth&action=logout" onsubmit="return confirm('Bạn có chắc chắn muốn đăng xuất?')">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                <button class="account-item account-logout" type="submit"><span class="ui-icon icon-lock" aria-hidden="true"></span> Đăng xuất</button>
                            </form>
                        </div>
                    </details>
                </div>
            </header>

            <main class="content-body">
                <?php if ($flash): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
                <?php endif; ?>

                <?php if ($isAccountPage): ?>
                    <?php require __DIR__ . '/../auth/account_info.php'; ?>
                <?php else: ?>
                    <?= $content ?>
                <?php endif; ?>
            </main>
        </div>
    </div>
    <?php else: ?>
        <!-- Giao diện khi chưa đăng nhập (Auth Login) -->
        <main class="auth-wrapper">
            <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" style="max-width: 480px; margin: 15px auto;">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
            <?php endif; ?>

            <?= $content ?>
        </main>
    <?php endif; ?>

    <?php if ($isLoggedIn): ?>
    <script>
    (function () {
        const menu = document.getElementById('accountMenu');
        document.addEventListener('click', function (event) {
            if (!menu.contains(event.target)) menu.open = false;
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && menu.open) { menu.open = false; menu.querySelector('summary').focus(); }
        });
    })();
    </script>
    <?php endif; ?>

    <!-- FRONT-END ASSETS: REGEX VALIDATOR & MAIN JS -->
    <script src="assets/js/regex_validator.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
