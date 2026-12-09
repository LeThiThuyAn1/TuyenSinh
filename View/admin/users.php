<?php if (($_GET['section'] ?? '') === 'accounts'): ?>
<?php
$accountGroup=$accountGroup??'staff';
$eligibleStaff = [];
foreach ($staffList as $staff) {
    if (empty($staff['MaTaiKhoan']) && ($staff['TrangThai'] ?? '') !== 'KhongHoatDong') {
        $eligibleStaff[] = $staff;
    }
}
$accountRoles = array_intersect_key($roleOptions, array_flip(['THCS','THPT','SoGDDT','ThuKyCoiThi','ThuKyChamThi','ThuKyPhucKhao']));
$accountRoles['ThuKyChamThi']='Thư ký HĐ chấm thi';
?>
<style>
    .account-issue-btn {
        min-height: 40px;
        padding: 10px 18px;
        font-size: 14px;
        font-weight: 600;
        border-radius: 8px;
    }
    .account-tabs {
        display: flex;
        gap: 24px;
        flex-wrap: wrap;
        border-bottom: 1px solid #e5e7eb;
        margin: 16px 0;
    }
    .account-tab {
        padding: 10px 0;
        border-bottom: 3px solid transparent;
        color: #64748b;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
    }
    .account-tab.active, .account-tab:hover { color: #5144d5; }
    .account-tab.active { border-bottom-color: #5144d5; }
    .account-search { display: flex; align-items: stretch; gap: 8px; flex-wrap: wrap; margin: 16px 0; }
    .account-search-field { position: relative; flex: 1 1 220px; max-width: 340px; }
    .account-search-field .form-control { width: 100%; padding-left: 36px; box-sizing: border-box; min-height: 40px; }
    .account-search-field .ui-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
    .account-search .btn { min-height: 40px; }
    .account-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: nowrap;
        white-space: nowrap;
    }
    .account-actions form { margin: 0; display: inline-flex; }
    .account-actions .btn {
        background: transparent;
        border: 0;
        box-shadow: none;
        padding: 4px 0;
        font-size: 13px;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .account-actions .btn:hover { background: transparent; text-decoration: underline; }
    .account-actions .account-edit { color: #5144d5; }
    .account-actions .account-reset { color: #475569; }
    .account-actions .account-lock { color: #dc2626; }
    .account-actions .account-unlock { color: #15803d; }
    .account-pagination { margin-top: 14px; font-size: 13px; color: #64748b; }
</style>
<div class="card"><div class="card-header"><h3 class="card-title">Danh sách tài khoản</h3><?php if($accountGroup==='staff'): ?><button type="button" class="btn btn-primary account-issue-btn" onclick="openModal('modalIssueAccount')">+ Cấp tài khoản</button><?php endif; ?></div>
<div class="account-tabs">
<?php foreach(['staff'=>'Cán bộ sử dụng hệ thống','students'=>'Thí sinh/Phụ huynh'] as $key=>$label): ?><a class="account-tab <?= $accountGroup===$key?'active':'' ?>" href="index.php?controller=admin&action=users&section=accounts&account_group=<?= $key ?>"><?= $label ?></a><?php endforeach; ?>
</div>
<form method="get" action="index.php" class="account-search"><input type="hidden" name="controller" value="admin"><input type="hidden" name="action" value="users"><input type="hidden" name="section" value="accounts"><input type="hidden" name="account_group" value="<?= $accountGroup ?>"><div class="account-search-field"><span class="ui-icon icon-search" aria-hidden="true"></span><input class="form-control" name="account_q" value="<?= htmlspecialchars($_GET['account_q']??'') ?>" placeholder="Tìm họ tên hoặc tên đăng nhập" aria-label="Tìm họ tên hoặc tên đăng nhập"></div><button class="btn btn-outline" type="submit">Tìm kiếm</button></form>
<div class="table-responsive"><table class="table"><thead><tr><th>Tên đăng nhập</th><th><?= $accountGroup==='students'?'Họ tên thí sinh':'Họ và tên' ?></th><th>Vai trò</th><th>Phạm vi quản lý</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach($accounts['rows'] as $account): ?><tr><td><?= htmlspecialchars($account['TenDangNhap']) ?></td><td><?= htmlspecialchars($account['HoTen'] ?? '—') ?></td><td><?= htmlspecialchars($roleOptions[$account['VaiTro']]??($account['VaiTro']==='ThiSinh'?'Thí sinh':$account['VaiTro'])) ?></td><td><?= htmlspecialchars($account['PhamVi'] ?? '') ?></td><td style="white-space:nowrap;"><span class="badge <?= $account['TrangThai']==='KichHoat'?'badge-success':'badge-danger' ?>"><?= htmlspecialchars(['KichHoat'=>'Đang hoạt động','BiKhoa'=>'Đã khóa'][$account['TrangThai']]??$account['TrangThai']) ?></span></td><td><div class="account-actions">
<?php if($accountGroup==='staff' && $account['VaiTro']!=='Admin'): ?><button type="button" class="btn account-edit" onclick='editAccount(<?= htmlspecialchars(json_encode($account,JSON_UNESCAPED_UNICODE),ENT_QUOTES) ?>)'><span class="ui-icon icon-edit" aria-hidden="true"></span> Cập nhật</button><?php endif; ?>
<?php if ($account['VaiTro'] !== 'Admin' && $account['MaTaiKhoan'] !== $_SESSION['user']['MaTaiKhoan']): ?>
<button type="button" class="btn account-reset" data-id="<?= htmlspecialchars($account['MaTaiKhoan'], ENT_QUOTES) ?>" data-username="<?= htmlspecialchars($account['TenDangNhap'], ENT_QUOTES) ?>" onclick="confirmResetPassword(this)"><span class="ui-icon icon-key" aria-hidden="true"></span> Đặt lại mật khẩu</button>
<?php endif; ?>
<?php if($account['VaiTro'] !== 'Admin' && $account['MaTaiKhoan']!==$_SESSION['user']['MaTaiKhoan']): ?><form method="post" action="index.php?controller=admin&action=setAccountStatus" onsubmit="return confirm('Thay đổi trạng thái tài khoản?')"><input type="hidden" name="account_id" value="<?= htmlspecialchars($account['MaTaiKhoan']) ?>"><input type="hidden" name="account_group" value="<?= $accountGroup ?>"><input type="hidden" name="status" value="<?= $account['TrangThai']==='KichHoat'?'BiKhoa':'KichHoat' ?>"><button class="btn <?= $account['TrangThai']==='KichHoat'?'account-lock':'account-unlock' ?>" type="submit"><span class="ui-icon <?= $account['TrangThai']==='KichHoat'?'icon-lock':'icon-check' ?>" aria-hidden="true"></span> <?= $account['TrangThai']==='KichHoat'?'Khóa':'Mở khóa' ?></button></form><?php endif; ?>
<?php if ($account['VaiTro'] === 'Admin'): ?><span style="color:#94a3b8">—</span><?php endif; ?>
</div></td></tr><?php endforeach; ?>
<?php if(empty($accounts['rows'])): ?><tr><td colspan="6" style="text-align:center">Không tìm thấy tài khoản.</td></tr><?php endif; ?>
</tbody></table></div><p class="account-pagination">Tổng <?= (int)$accounts['total'] ?> tài khoản — Trang <?= (int)($accounts['page']??1) ?>/<?= (int)($accounts['pages']??1) ?></p>
<?php foreach([-1=>'Trang trước',1=>'Trang sau'] as $step=>$label): $page=($accounts['page']??1)+$step;if($page<1||$page>($accounts['pages']??1))continue; ?><a class="btn btn-outline btn-sm" href="index.php?<?= htmlspecialchars(http_build_query(['controller'=>'admin','action'=>'users','section'=>'accounts','account_group'=>$accountGroup,'account_q'=>$_GET['account_q']??'','account_page'=>$page])) ?>"><?= $label ?></a><?php endforeach; ?></div>
<div id="modalIssueAccount" class="modal-overlay"><div class="modal-content"><div class="modal-header"><h4>Cấp tài khoản cho cán bộ</h4><button type="button" class="modal-close" onclick="closeModal('modalIssueAccount')">&times;</button></div>
<?php if (!$eligibleStaff): ?><p>Không có cán bộ đang hoạt động và chưa được cấp tài khoản.</p><div class="modal-footer"><button class="btn btn-outline" type="button" onclick="closeModal('modalIssueAccount')">Đóng</button></div><?php else: ?>
<form method="post" action="index.php?controller=admin&action=createUser"><input type="hidden" name="account_mode" value="issue">
<div class="form-group"><label class="form-label">Cán bộ (*)</label><select name="staff_id" class="form-control" required><option value="">Chọn cán bộ</option><?php foreach($eligibleStaff as $staff): ?><option value="<?= htmlspecialchars($staff['MaCanBo']) ?>"><?= htmlspecialchars($staff['HoTen'].' — '.($staff['TenDonVi']??'')) ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label class="form-label">Tên đăng nhập (*)</label><input class="form-control" name="username" required minlength="3" maxlength="30" pattern="[a-zA-Z0-9_]+"></div>
<div class="form-group"><label class="form-label">Vai trò (*)</label><select name="role" class="form-control" required><option value="">Chọn vai trò</option><?php foreach($accountRoles as $key=>$label): ?><option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($label) ?></option><?php endforeach; ?></select></div>
<p style="color:#64748b;font-size:13px">Phạm vi truy cập được xác định theo đơn vị và hội đồng của cán bộ. Hệ thống tạo mật khẩu ban đầu tự động.</p><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalIssueAccount')">Hủy bỏ</button><button type="submit" class="btn btn-primary">Xác nhận cấp tài khoản</button></div></form><?php endif; ?></div></div>
<div id="modalEditAccount" class="modal-overlay"><div class="modal-content"><div class="modal-header"><h4>Cập nhật thông tin tài khoản</h4><button type="button" class="modal-close" onclick="closeModal('modalEditAccount')">&times;</button></div><form method="post" id="editAccountForm" action="index.php?controller=admin&action=assignRole"><input type="hidden" name="account_mode" value="update"><input type="hidden" name="account_id"><div class="form-group"><label class="form-label">Tên đăng nhập</label><input class="form-control" name="display_username" readonly></div><div class="form-group"><label class="form-label">Vai trò (*)</label><select name="role" class="form-control" required><?php foreach($accountRoles as $key=>$label): ?><option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($label) ?></option><?php endforeach; ?></select></div><div class="form-group"><label class="form-label">Phạm vi quản lý hiện tại</label><input class="form-control" name="display_scope" readonly></div><p style="color:#64748b;font-size:13px">Phạm vi truy cập được xác định theo đơn vị và hội đồng của cán bộ.</p><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalEditAccount')">Hủy bỏ</button><button type="submit" class="btn btn-primary">Lưu thay đổi</button></div></form></div></div>
<div id="modalResetPassword" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Đặt lại mật khẩu</h4>
            <button type="button" class="modal-close" onclick="closeModal('modalResetPassword')">&times;</button>
        </div>
        <form method="post" action="index.php?controller=admin&action=resetPassword">
            <input type="hidden" name="account_id" id="resetAccountId">
            <input type="hidden" name="account_group" value="<?= htmlspecialchars($accountGroup) ?>">
            <p>Bạn có chắc chắn muốn đặt lại mật khẩu cho tài khoản <strong id="resetAccountName"></strong> không?</p>
            <p style="color:#64748b;font-size:13px">Mật khẩu cũ sẽ không còn hiệu lực sau khi xác nhận.</p>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalResetPassword')">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary">Xác nhận</button>
            </div>
        </form>
    </div>
</div>
<?php
$issueResult = $_SESSION['issue_account_result'] ?? null;
$resetResult = $_SESSION['reset_password_result'] ?? null;
unset($_SESSION['issue_account_result'], $_SESSION['reset_password_result']);
$isIssueResult = $issueResult !== null;
$resetResult = $issueResult ?? $resetResult;
?>
<?php if ($resetResult): ?>
<div id="modalResetResult" class="modal-overlay active">
    <div class="modal-content">
        <div class="modal-header"><h4><?= $isIssueResult ? 'Cấp tài khoản thành công' : 'Đặt lại mật khẩu thành công' ?></h4></div>
        <div class="form-group">
            <label class="form-label">Tên đăng nhập</label>
            <input class="form-control" value="<?= htmlspecialchars($resetResult['username'], ENT_QUOTES) ?>" readonly>
        </div>
        <div class="form-group">
            <label class="form-label" for="resetNewPassword"><?= $isIssueResult ? 'Mật khẩu ban đầu' : 'Mật khẩu mới' ?></label>
            <div style="display:flex;gap:8px;align-items:center;">
                <input class="form-control" id="resetNewPassword" value="<?= htmlspecialchars($resetResult['password'], ENT_QUOTES) ?>" readonly>
                <button type="button" class="btn btn-outline" style="white-space:nowrap" onclick="copyResetPassword()">Sao chép</button>
            </div>
            <p id="resetCopyMessage" role="status" style="font-size:13px;color:#64748b"></p>
        </div>
        <p style="color:#64748b;font-size:13px">Vui lòng sao chép mật khẩu để bàn giao an toàn cho người dùng. Mật khẩu chỉ hiển thị một lần.</p>
        <div class="modal-footer">
            <button type="button" class="btn btn-primary" onclick="finishResetPassword()">Hoàn tất</button>
        </div>
    </div>
</div>
<?php endif; ?>
<script>
function confirmResetPassword(button) {
    document.getElementById('resetAccountId').value = button.dataset.id;
    document.getElementById('resetAccountName').textContent = button.dataset.username;
    openModal('modalResetPassword');
}

async function copyResetPassword() {
    const field = document.getElementById('resetNewPassword');
    const message = document.getElementById('resetCopyMessage');
    try {
        await navigator.clipboard.writeText(field.value);
        message.textContent = 'Đã sao chép mật khẩu.';
    } catch (error) {
        field.select();
        message.textContent = 'Nhấn Ctrl+C để sao chép mật khẩu.';
    }
}

function finishResetPassword() {
    document.getElementById('resetNewPassword').value = '';
    document.getElementById('modalResetResult').remove();
}
</script>
<script>
function editAccount(account) {
    const form = document.getElementById('editAccountForm');
    form.elements.account_id.value = account.MaTaiKhoan;
    form.elements.display_username.value = account.TenDangNhap;
    form.elements.display_scope.value = account.PhamVi || '';
    form.elements.role.value = account.VaiTro;
    openModal('modalEditAccount');
}
</script>

<?php else: ?>
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-users" aria-hidden="true"></span> Quản Lý Nhân Sự</h3>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalImportStaff')"><span class="ui-icon icon-download" aria-hidden="true"></span> Nhập Danh Sách</button>
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddStaff')">+ Thêm Mới Nhân Sự</button>
        </div>
    </div>

    <?php if (!empty($relatedDeletePrompt)): ?>
    <!-- Exception 3.2.1: Không thể xóa do nhân sự đang có dữ liệu liên quan -->
    <div class="alert alert-warning" style="position: static; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <span class="ui-icon icon-warning" aria-hidden="true"></span> <?= htmlspecialchars($relatedDeletePrompt['message']) ?>
        </div>
        <a href="index.php?controller=admin&action=disableUser&id=<?= urlencode($relatedDeletePrompt['id']) ?>"
           class="btn btn-warning btn-sm"
           onclick="return confirm('Xác nhận chuyển trạng thái nhân sự này sang Không hoạt động?')">
            <span class="ui-icon icon-close" aria-hidden="true"></span> Chuyển Sang Không Hoạt Động
        </a>
    </div>
    <?php endif; ?>

    <?php if (!empty($importResult) && !empty($importResult['errorRows'])): ?>
    <!-- Alternative 3.4: Danh sách các dòng lỗi khi nhập hàng loạt -->
    <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 14px; margin-bottom: 16px;">
        <div style="font-weight: 700; color: #991b1b; margin-bottom: 8px;">
            <span class="ui-icon icon-warning" aria-hidden="true"></span> Danh sách các dòng dữ liệu lỗi (đã thêm thành công <?= intval($importResult['successCount']) ?> nhân sự):
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Dòng</th>
                        <th>Họ Tên</th>
                        <th>Tên Đăng Nhập</th>
                        <th>Lỗi Chi Tiết</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($importResult['errorRows'] as $err): ?>
                    <tr>
                        <td><strong>#<?= intval($err['line']) ?></strong></td>
                        <td><?= htmlspecialchars($err['fullname']) ?></td>
                        <td><code><?= htmlspecialchars($err['username']) ?></code></td>
                        <td style="color: #b91c1c;"><?= htmlspecialchars($err['reason']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã CB</th>
                    <th>Họ Tên</th>
                    <th>Đơn Vị Công Tác</th>
                    <th>Chức Vụ</th>
                    <th>Vai Trò / Quyền Hạn</th>
                    <th>Email / SĐT</th>
                    <th>Trạng Thái</th>
                    <th>Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($staffList as $s): 
                    $isActive = ($s['TrangThai'] !== 'KhongHoatDong' && ($s['TrangThaiTaiKhoan'] ?? 'KichHoat') !== 'BiKhoa');
                    $roleKey = $s['VaiTro'] ?? '';
                    $roleLabel = $roleOptions[$roleKey] ?? ($roleKey ?: 'Chưa gán');
                ?>
                <tr>
                    <td><code><?= htmlspecialchars($s['MaCanBo']) ?></code></td>
                    <td>
                        <strong><?= htmlspecialchars($s['HoTen']) ?></strong>
                        <?php if (!empty($s['TenDangNhap'])): ?>
                            <div style="font-size: 12px; color: #64748b;">TK: <code><?= htmlspecialchars($s['TenDangNhap']) ?></code></div>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($s['TenDonVi'] ?? '—') ?></td>
                    <td>
                        <?= htmlspecialchars($s['ChucVuCongTac'] ?? '—') ?>
                        <?php if (!empty($s['MonGiangDay'])): ?>
                            <div style="font-size: 12px; color: #64748b;">Môn: <?= htmlspecialchars($s['MonGiangDay']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-primary"><?= htmlspecialchars($roleLabel) ?></span>
                        <?php if (!empty($s['QuyenTruyCap'])): ?>
                            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">Quyền: <?= htmlspecialchars($s['QuyenTruyCap']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div><?= htmlspecialchars($s['Email'] ?? '—') ?></div>
                        <div style="font-size: 12px; color: #64748b;"><?= htmlspecialchars($s['Sdt'] ?? '—') ?></div>
                    </td>
                    <td>
                        <?php if ($isActive): ?>
                            <span class="badge badge-success">Hoạt động</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Không hoạt động</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                            <button type="button" class="btn btn-outline btn-sm"
                                    onclick='openEditStaffModal(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)'>
                                <span class="ui-icon icon-edit" aria-hidden="true"></span> Chỉnh sửa
                            </button>
                            <button type="button" class="btn btn-primary btn-sm"
                                    onclick='openAssignRoleModal(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)'>
                                <span class="ui-icon icon-key" aria-hidden="true"></span> Phân quyền
                            </button>
                            <?php if (($s['TenDangNhap'] ?? '') !== 'admin_system'): ?>
                                <?php if ($isActive): ?>
                                    <a href="index.php?controller=admin&action=deleteUser&id=<?= urlencode($s['MaCanBo']) ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Bạn có chắc chắn muốn xóa nhân sự <?= htmlspecialchars($s['HoTen'], ENT_QUOTES) ?>? (Nếu có dữ liệu liên quan, hệ thống sẽ đề nghị vô hiệu hóa)')">
                                        <span class="ui-icon icon-delete" aria-hidden="true"></span> Xóa
                                    </a>
                                <?php else: ?>
                                    <a href="index.php?controller=admin&action=enableUser&id=<?= urlencode($s['MaCanBo']) ?>"
                                       class="btn btn-success btn-sm"
                                       onclick="return confirm('Kích hoạt lại nhân sự này?')">
                                        <span class="ui-icon icon-check" aria-hidden="true"></span> Kích hoạt
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL THÊM MỚI NHÂN SỰ (Basic flow bước 3-8) -->
<div id="modalAddStaff" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4><span class="ui-icon icon-plus" aria-hidden="true"></span> Thêm Mới Nhân Sự</h4>
            <button type="button" class="modal-close" onclick="closeModal('modalAddStaff')">&times;</button>
        </div>
        <form action="index.php?controller=admin&action=createUser" method="POST">
            <div class="form-group">
                <label class="form-label">Họ và tên (*)</label>
                <input type="text" name="fullname" class="form-control" required data-validate="fullname" placeholder="Ví dụ: Nguyễn Văn An">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label class="form-label">Đơn vị công tác (*)</label>
                    <select name="unit_id" class="form-control" required>
                        <option value="">-- Chọn đơn vị --</option>
                        <?php foreach ($units as $u): ?>
                        <option value="<?= htmlspecialchars($u['MaDonVi']) ?>"><?= htmlspecialchars($u['TenDonVi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Chức vụ (*)</label>
                    <input type="text" name="position" class="form-control" required placeholder="Ví dụ: Chuyên viên / Giáo viên">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label class="form-label">Vai trò / Quyền hạn (*)</label>
                    <select name="role" class="form-control" required>
                        <?php foreach ($roleOptions as $rk => $rl): ?>
                        <option value="<?= htmlspecialchars($rk) ?>"><?= htmlspecialchars($rl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Môn giảng dạy</label>
                    <input type="text" name="subject" class="form-control" placeholder="Ví dụ: Toán, Ngữ Văn">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" data-validate="email" placeholder="email@hcm.edu.vn">
                </div>
                <div class="form-group">
                    <label class="form-label">Số điện thoại</label>
                    <input type="text" name="phone" class="form-control" data-validate="phone" placeholder="0901234567">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalAddStaff')">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary">Xác Nhận Lưu</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL CHỈNH SỬA NHÂN SỰ (Alternative flow 3.1) -->
<div id="modalEditStaff" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4><span class="ui-icon icon-edit" aria-hidden="true"></span> Chỉnh Sửa Thông Tin Nhân Sự</h4>
            <button type="button" class="modal-close" onclick="closeModal('modalEditStaff')">&times;</button>
        </div>
        <form action="index.php?controller=admin&action=editUser" method="POST">
            <input type="hidden" name="staff_id" id="edit_staff_id">
            <div class="form-group">
                <label class="form-label">Họ và tên (*)</label>
                <input type="text" name="fullname" id="edit_fullname" class="form-control" required data-validate="fullname">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label class="form-label">Đơn vị công tác (*)</label>
                    <select name="unit_id" id="edit_unit_id" class="form-control" required>
                        <option value="">-- Chọn đơn vị --</option>
                        <?php foreach ($units as $u): ?>
                        <option value="<?= htmlspecialchars($u['MaDonVi']) ?>"><?= htmlspecialchars($u['TenDonVi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Chức vụ (*)</label>
                    <input type="text" name="position" id="edit_position" class="form-control" required>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label class="form-label">Vai trò / Quyền hạn (*)</label>
                    <select name="role" id="edit_role" class="form-control" required>
                        <?php foreach ($roleOptions as $rk => $rl): ?>
                        <option value="<?= htmlspecialchars($rk) ?>"><?= htmlspecialchars($rl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Môn giảng dạy</label>
                    <input type="text" name="subject" id="edit_subject" class="form-control">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="edit_email" class="form-control" data-validate="email">
                </div>
                <div class="form-group">
                    <label class="form-label">Số điện thoại</label>
                    <input type="text" name="phone" id="edit_phone" class="form-control" data-validate="phone">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Trạng thái</label>
                <select name="status" id="edit_status" class="form-control">
                    <option value="SanSang">Hoạt động</option>
                    <option value="KhongHoatDong">Không hoạt động (Vô hiệu hóa)</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalEditStaff')">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary">Xác Nhận Lưu</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PHÂN QUYỀN NHÂN SỰ (Alternative flow 3.3) -->
<div id="modalAssignRole" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4><span class="ui-icon icon-key" aria-hidden="true"></span> Phân Quyền Nhân Sự</h4>
            <button type="button" class="modal-close" onclick="closeModal('modalAssignRole')">&times;</button>
        </div>
        <form action="index.php?controller=admin&action=assignRole" method="POST">
            <input type="hidden" name="staff_id" id="role_staff_id">
            <p style="margin-bottom: 14px;">Nhân sự: <strong id="role_staff_name" style="color: var(--primary);"></strong></p>

            <div class="form-group">
                <label class="form-label">Vai trò / Quyền hạn (*)</label>
                <select name="role" id="role_select" class="form-control" required>
                    <?php foreach ($roleOptions as $rk => $rl): ?>
                    <option value="<?= htmlspecialchars($rk) ?>"><?= htmlspecialchars($rl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Phạm vi quyền truy cập</label>
                <input type="text" name="permissions" id="role_permissions" class="form-control" placeholder="Ví dụ: EXAM_PROCTOR, GRADING_ENTRY, APPEAL_MANAGEMENT, ALL">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalAssignRole')">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary">Xác Nhận Phân Quyền</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL NHẬP DANH SÁCH NHÂN SỰ HÀNG LOẠT (Alternative flow 3.4) -->
<div id="modalImportStaff" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4><span class="ui-icon icon-download" aria-hidden="true"></span> Nhập Danh Sách Nhân Sự Hàng Loạt</h4>
            <button type="button" class="modal-close" onclick="closeModal('modalImportStaff')">&times;</button>
        </div>
        <form action="index.php?controller=admin&action=importUsers" method="POST" enctype="multipart/form-data">
            <div style="background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 14px; font-size: 13px;">
                <p style="margin-top: 0; margin-bottom: 8px;">Tải lên file Excel (<code>.xlsx</code>) hoặc CSV (<code>.csv</code>) theo mẫu quy định gồm các cột:</p>
                <code>HoTen, MaDonVi, ChucVuCongTac, MonGiangDay, VaiTro, TenDangNhap, Email, Sdt</code>
                <div style="margin-top: 10px;">
                    <a href="index.php?controller=admin&action=downloadUserTemplate" class="btn btn-outline btn-sm"><span class="ui-icon icon-file" aria-hidden="true"></span> Tải mẫu Excel (.xlsx)</a>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Chọn file danh sách nhân sự (.xlsx / .csv) (*)</label>
                <input type="file" name="staff_file" class="form-control" accept=".xlsx,.csv" required>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalImportStaff')">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary">Tải Lên & Nhập Danh Sách</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditStaffModal(staff) {
    document.getElementById('edit_staff_id').value = staff.MaCanBo || '';
    document.getElementById('edit_fullname').value = staff.HoTen || '';
    document.getElementById('edit_unit_id').value = staff.MaDonVi || '';
    document.getElementById('edit_position').value = staff.ChucVuCongTac || '';
    document.getElementById('edit_role').value = staff.VaiTro || 'ThuKyCoiThi';
    document.getElementById('edit_subject').value = staff.MonGiangDay || '';
    document.getElementById('edit_email').value = staff.Email || '';
    document.getElementById('edit_phone').value = staff.Sdt || '';
    document.getElementById('edit_status').value = (staff.TrangThai === 'KhongHoatDong') ? 'KhongHoatDong' : 'SanSang';
    openModal('modalEditStaff');
}

function openAssignRoleModal(staff) {
    document.getElementById('role_staff_id').value = staff.MaCanBo || '';
    document.getElementById('role_staff_name').textContent = staff.HoTen || '';
    document.getElementById('role_select').value = staff.VaiTro || 'ThuKyCoiThi';
    document.getElementById('role_permissions').value = staff.QuyenTruyCap || 'ALL';
    openModal('modalAssignRole');
}
</script>

<?php endif; ?>
