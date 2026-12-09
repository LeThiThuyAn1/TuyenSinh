<?php
$baseUrl = 'index.php?controller=sogddt&action=councils';
$tab = $_GET['tab'] ?? 'sites';
if (isset($_SESSION['excel_result_councils'])) {
    $tab = 'councils';
}
$selectedId = $_GET['council_id'] ?? '';
$selectedCouncil = null;
foreach ($councils as $council) {
    if ($council['MaHoiDong'] === $selectedId) {
        $selectedCouncil = $council;
        $tab = 'councils';
        break;
    }
}
$types = ['CoiThi'=>'Coi thi', 'ChamThi'=>'Chấm thi', 'PhucKhao'=>'Phúc khảo'];
$roles = ['ChuTich'=>'Chủ tịch', 'PhoChuTich'=>'Phó chủ tịch', 'ThuKy'=>'Thư ký', 'UyVien'=>'Ủy viên'];
$statuses = ['ThanhLap'=>'Chờ xác nhận', 'HoatDong'=>'Đã xác nhận thành lập'];
$keyword = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? '';
?>
<style>
.council-tabs { display:flex; gap:24px; border-bottom:1px solid #e5e7eb; margin-bottom:20px; }
.council-tabs a { padding:12px 0; color:#64748b; text-decoration:none; font-weight:600; }
.council-tabs a.active { border-bottom:3px solid #5144d5; color:#5144d5; }
.council-toolbar { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.council-toolbar > .btn { min-height:40px; margin-bottom:0 !important; font-size:14px; padding:9px 14px; }
.council-action { color:#5144d5; border:0; background:transparent; padding:4px 0; cursor:pointer; font-size:14px; text-decoration:none; white-space:nowrap; }
.council-action:hover { text-decoration:underline; }
.council-member-actions { display:flex; align-items:center; gap:16px; flex-wrap:wrap; }
.council-member-actions form { margin:0; }
.council-danger { color:#b91c1c; }
.council-fields { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
.council-fields .full { grid-column:1/-1; }
.council-footer { display:flex; justify-content:flex-end; align-items:center; gap:10px; border-top:1px solid #e5e7eb; padding-top:16px; margin-top:20px; }
.council-status { white-space:nowrap; }
@media(max-width:700px){ .council-fields {grid-template-columns:1fr;} }
</style>
<div class="card">
    <div class="council-tabs">
        <a href="<?= $baseUrl ?>&tab=sites" class="<?= $tab !== 'councils' ? 'active' : '' ?>">Điểm thi</a>
        <a href="<?= $baseUrl ?>&tab=councils" class="<?= $tab === 'councils' ? 'active' : '' ?>">Hội đồng thi</a>
    </div>
<?php if ($tab !== 'councils'): ?>
    <div class="council-toolbar">
        <?php foreach (['sites','rooms'] as $examDataKind) require('View/shared/create_exam_data.php'); ?>
        <?php foreach (['sites','rooms'] as $excelKind) require('View/shared/excel_list.php'); ?>
    </div>
<?php else: ?>
    <?php if (!$selectedCouncil): ?>
        <div class="card-header">
            <h3 class="card-title">Danh sách hội đồng thi</h3>
            <div class="council-toolbar">
                <?php $excelKind = 'councils'; require('View/shared/excel_list.php'); ?>
                <button class="btn btn-primary" type="button" onclick="openModal('modalCreate-councils')">+ Thêm hội đồng thi</button>
            </div>
        </div>
        <form method="get" action="index.php" class="council-toolbar" style="margin-bottom:16px">
            <input type="hidden" name="controller" value="sogddt">
            <input type="hidden" name="action" value="councils">
            <input type="hidden" name="tab" value="councils">
            <input class="form-control" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Tìm mã hoặc tên hội đồng" style="max-width:320px">
            <select class="form-control" name="type" style="max-width:220px">
                <option value="">Tất cả loại hội đồng</option>
                <?php foreach ($types as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $key === $type ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-outline" type="submit">Tìm kiếm</button>
        </form>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Mã hội đồng</th><th>Tên hội đồng</th><th>Loại hội đồng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php $found = false; foreach ($councils as $council):
                if ($type !== '' && $council['LoaiHoiDong'] !== $type) {
                    continue;
                }
                if ($keyword !== '') {
                    $searchText = $council['MaHoiDong'].' '.$council['TenHoiDong'];
                    $position = function_exists('mb_stripos') ? mb_stripos($searchText, $keyword) : stripos($searchText, $keyword);
                    if ($position === false) {
                        continue;
                    }
                }
                $found = true;
            ?>
                <tr>
                    <td><?= htmlspecialchars($council['MaHoiDong']) ?></td>
                    <td><strong><?= htmlspecialchars($council['TenHoiDong']) ?></strong></td>
                    <td><?= htmlspecialchars($types[$council['LoaiHoiDong']] ?? $council['LoaiHoiDong']) ?></td>
                    <td><span class="badge council-status <?= $council['TrangThai'] === 'ThanhLap' ? 'badge-warning' : 'badge-success' ?>"><?= htmlspecialchars($statuses[$council['TrangThai']] ?? $council['TrangThai']) ?></span></td>
                    <td><a class="council-action" href="<?= $baseUrl ?>&tab=councils&council_id=<?= urlencode($council['MaHoiDong']) ?>">Chi tiết</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$found): ?><tr><td colspan="5" style="text-align:center">Không có hội đồng phù hợp.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
        <div id="modalCreate-councils" class="modal-overlay"><div class="modal-content">
            <div class="modal-header"><h4>Thêm hội đồng thi</h4><button class="modal-close" type="button" onclick="closeModal('modalCreate-councils')">&times;</button></div>
            <form method="post" action="index.php?controller=sogddt&action=createCouncil">
                <div class="council-fields" style="margin-top:16px">
                    <div><label class="form-label">Loại hội đồng</label><select class="form-control" name="LoaiHoiDong" required><?php foreach ($types as $key=>$label): ?><option value="<?= $key ?>"><?= $label ?></option><?php endforeach; ?></select></div>
                    <div><label class="form-label">Điểm thi</label><select class="form-control" name="MaDiemThi" required><option value="">Chọn điểm thi</option><?php foreach ($sites as $site): ?><option value="<?= htmlspecialchars($site['MaDiemThi']) ?>"><?= htmlspecialchars($site['TenDiemThi']) ?></option><?php endforeach; ?></select></div>
                    <div><label class="form-label">Mã hội đồng</label><input class="form-control" name="MaHoiDong" required maxlength="50" placeholder="Nhập mã hội đồng"></div>
                    <div><label class="form-label">Số quyết định</label><input class="form-control" name="SoQuyetDinh" required maxlength="100" placeholder="Nhập số quyết định"></div>
                    <div class="full"><label class="form-label">Tên hội đồng</label><input class="form-control" name="TenHoiDong" required maxlength="255" placeholder="Nhập tên hội đồng"></div>
                    <div><label class="form-label">Thời gian bắt đầu</label><input class="form-control" type="datetime-local" name="ThoiGianBatDau" required></div>
                    <div><label class="form-label">Thời gian kết thúc</label><input class="form-control" type="datetime-local" name="ThoiGianKetThuc" required></div>
                </div>
                <div class="council-footer"><button class="btn btn-outline" type="button" onclick="closeModal('modalCreate-councils')">Hủy bỏ</button><button class="btn btn-primary" type="submit">Lưu</button></div>
            </form>
        </div></div>
    <?php else: ?>
        <?php
        $isDraft = $selectedCouncil['TrangThai'] === 'ThanhLap';
        $members = [];
        $memberIds = [];
        foreach ($councilMembers as $member) {
            if ($member['MaHoiDong'] === $selectedId) {
                $members[] = $member;
                $memberIds[] = $member['MaCanBo'];
            }
        }
        // Sắp xếp theo chức vụ, giữ thứ tự ban đầu trong cùng chức vụ.
        $orderedMembers = [];
        foreach (array_keys($roles) as $role) {
            foreach ($members as $member) {
                if ($member['VaiTroTrongHoiDong'] === $role) {
                    $orderedMembers[] = $member;
                }
            }
        }
        foreach ($members as $member) {
            if (!isset($roles[$member['VaiTroTrongHoiDong']])) {
                $orderedMembers[] = $member;
            }
        }
        $members = $orderedMembers;
        $officerProfiles = [];
        foreach ($allOfficers as $officer) {
            $officerProfiles[$officer['MaCanBo']] = $officer;
        }
        $missingRoles = [];
        foreach (['ChuTich', 'PhoChuTich', 'ThuKy'] as $requiredRole) {
            $hasRole = false;
            foreach ($members as $member) {
                $profile = $officerProfiles[$member['MaCanBo']] ?? null;
                if ($member['VaiTroTrongHoiDong'] === $requiredRole && $profile && $profile['TrangThai'] !== 'KhongHoatDong') {
                    $hasRole = true;
                    break;
                }
            }
            if (!$hasRole) {
                $missingRoles[] = $roles[$requiredRole];
            }
        }
        ?>
        <a class="council-action" href="<?= $baseUrl ?>&tab=councils">&larr; Danh sách hội đồng thi</a>
        <div class="card-header" style="margin-top:16px"><h3 class="card-title">Chi tiết hội đồng thi</h3><span class="badge council-status <?= $isDraft ? 'badge-warning' : 'badge-success' ?>"><?= htmlspecialchars($statuses[$selectedCouncil['TrangThai']] ?? $selectedCouncil['TrangThai']) ?></span></div>
        <table class="table"><tbody>
            <?php $details = ['Mã hội đồng'=>$selectedId, 'Tên hội đồng'=>$selectedCouncil['TenHoiDong'], 'Loại hội đồng'=>$types[$selectedCouncil['LoaiHoiDong']] ?? $selectedCouncil['LoaiHoiDong'], 'Số quyết định'=>$selectedCouncil['SoQuyetDinh'], 'Điểm thi'=>$selectedCouncil['TenDiemThi'] ?? '', 'Thời gian bắt đầu'=>$selectedCouncil['ThoiGianBatDau'], 'Thời gian kết thúc'=>$selectedCouncil['ThoiGianKetThuc']]; ?>
            <?php foreach ($details as $label=>$value): ?><tr><th style="width:30%" scope="row"><?= $label ?></th><td><?= htmlspecialchars($value ?? '') ?></td></tr><?php endforeach; ?>
        </tbody></table>
        <div class="card-header" style="margin-top:24px"><h3 class="card-title">Danh sách thành viên</h3><button class="btn btn-primary" type="button" onclick="openModal('modalCouncilMember')">+ Thêm thành viên</button></div>
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Mã cán bộ</th><th>Cán bộ</th><th>Chức vụ</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($members as $i => $member): ?>
                <tr>
                    <td><?= htmlspecialchars($member['MaCanBo']) ?></td>
                    <td><?= htmlspecialchars($member['HoTen']) ?></td>
                    <td><?= htmlspecialchars($roles[$member['VaiTroTrongHoiDong']] ?? $member['VaiTroTrongHoiDong']) ?></td>
                    <td><div class="council-member-actions">
                        <button class="council-action" type="button" onclick="openModal('modalOfficerDetail<?= $i ?>')"><span class="ui-icon icon-user" aria-hidden="true"></span> Chi tiết</button>
                        <?php if ($isDraft): ?>
                            <form method="post" action="index.php?controller=sogddt&action=removeCouncilMember" onsubmit="return confirm('Thu hồi thành viên này?')">
                                <input type="hidden" name="id" value="<?= htmlspecialchars($member['MaThanhVien']) ?>">
                                <input type="hidden" name="council_id" value="<?= htmlspecialchars($selectedId) ?>">
                                <button class="council-action council-danger" type="submit"><span class="ui-icon icon-close" aria-hidden="true"></span> Thu hồi</button>
                            </form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$members): ?><tr><td colspan="4" style="text-align:center">Chưa có thành viên.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
        <?php foreach ($members as $i => $member): ?>
            <?php
            $profile = $officerProfiles[$member['MaCanBo']] ?? [];
            $fields = [
                'Mã cán bộ' => $member['MaCanBo'],
                'Họ và tên' => $member['HoTen'],
                'Đơn vị công tác' => $profile['TenDonVi'] ?? '',
                'Chức vụ công tác' => $profile['ChucVuCongTac'] ?? '',
                'Môn giảng dạy' => $profile['MonGiangDay'] ?? '',
                'Email' => $profile['Email'] ?? '',
                'Số điện thoại' => $profile['Sdt'] ?? '',
                'Trạng thái' => $profile['TrangThai'] ?? '',
                'Chức vụ trong hội đồng' => $roles[$member['VaiTroTrongHoiDong']] ?? $member['VaiTroTrongHoiDong']
            ];
            ?>
            <div id="modalOfficerDetail<?= $i ?>" class="modal-overlay"><div class="modal-content">
                <div class="modal-header"><h4>Thông tin cán bộ</h4><button class="modal-close" type="button" onclick="closeModal('modalOfficerDetail<?= $i ?>')">&times;</button></div>
                <table class="table" style="margin-top:16px"><tbody>
                    <?php foreach ($fields as $label => $value): ?>
                        <tr><th scope="row" style="width:42%"><?= htmlspecialchars($label) ?></th><td><?= htmlspecialchars((string)$value !== '' ? (string)$value : '—') ?></td></tr>
                    <?php endforeach; ?>
                </tbody></table>
                <div class="council-footer"><button class="btn btn-outline" type="button" onclick="closeModal('modalOfficerDetail<?= $i ?>')">Đóng</button></div>
            </div></div>
        <?php endforeach; ?>
        <?php if ($isDraft): ?>
            <?php if ($missingRoles): ?>
                <p style="color:#92651a;margin-top:12px">Còn thiếu chức vụ: <?= htmlspecialchars(implode(', ', $missingRoles)) ?>.</p>
            <?php else: ?>
                <p style="color:#64748b;margin-top:12px">Đã đủ Chủ tịch, Phó chủ tịch và Thư ký.</p>
            <?php endif; ?>
            <div class="council-footer">
                <?php if (!$members): ?><form method="post" action="index.php?controller=sogddt&action=cancelDraftCouncil" onsubmit="return confirm('Hủy hội đồng đang chuẩn bị?')"><input type="hidden" name="council_id" value="<?= htmlspecialchars($selectedId) ?>"><button class="btn btn-outline council-danger" type="submit">Hủy thành lập</button></form><?php endif; ?>
                <form method="post" action="index.php?controller=sogddt&action=finalizeCouncil" onsubmit="return confirm('Xác nhận thành lập hội đồng?')"><input type="hidden" name="council_id" value="<?= htmlspecialchars($selectedId) ?>"><button class="btn btn-primary" type="submit" <?= $missingRoles ? 'disabled' : '' ?>>Xác nhận thành lập</button></form>
            </div>
        <?php endif; ?>
        <div id="modalCouncilMember" class="modal-overlay"><div class="modal-content">
            <div class="modal-header"><h4>Thêm thành viên</h4><button class="modal-close" type="button" onclick="closeModal('modalCouncilMember')">&times;</button></div>
            <form method="post" action="index.php?controller=sogddt&action=addCouncilMember">
                <input type="hidden" name="council_id" value="<?= htmlspecialchars($selectedId) ?>">
                <?php
                $secretaryRoles = ['CoiThi'=>'ThuKyCoiThi', 'ChamThi'=>'ThuKyChamThi', 'PhucKhao'=>'ThuKyPhucKhao'];
                $requiredSecretaryRole = $secretaryRoles[$selectedCouncil['LoaiHoiDong']] ?? '';
                $accountRoles = ['ThuKyCoiThi'=>'Thư ký HĐ coi thi', 'ThuKyChamThi'=>'Thư ký HĐ chấm thi', 'ThuKyPhucKhao'=>'Thư ký HĐ phúc khảo', 'THCS'=>'Cán bộ THCS', 'THPT'=>'Cán bộ THPT', 'SoGDDT'=>'Cán bộ Sở GD&ĐT', 'Admin'=>'Quản trị viên', 'HoiDongThi'=>'Thành viên HĐ coi thi', 'HoiDongCham'=>'Thành viên HĐ chấm thi', 'HoiDongPhucKhao'=>'Thành viên HĐ phúc khảo'];
                ?>
                <div style="margin-top:16px"><label class="form-label" for="councilMemberRole">Chức vụ trong hội đồng (*)</label><select id="councilMemberRole" class="form-control" name="member_role" required><option value="">Chọn chức vụ</option><?php foreach ($roles as $key=>$label): ?><option value="<?= $key ?>"><?= $label ?></option><?php endforeach; ?></select></div>
                <div style="margin-top:16px">
                    <label class="form-label" for="councilMemberOfficer">Cán bộ (*)</label>
                    <select id="councilMemberOfficer" class="form-control" name="officer_id" required disabled>
                        <option value="">Chọn chức vụ trước</option>
                        <?php foreach ($gradingOfficers as $officer): if (in_array($officer['MaCanBo'], $memberIds, true)) continue;
                            $accountRole = $officer['VaiTro'] ?? '';
                            $accountLabel = $accountRole ? ($accountRoles[$accountRole] ?? $accountRole) : 'Chưa có tài khoản';
                            if ($accountRole && ($officer['TrangThaiTaiKhoan'] ?? '') !== 'KichHoat') $accountLabel .= ' (không hoạt động)';
                            $eligibleSecretary = $requiredSecretaryRole !== '' && $accountRole === $requiredSecretaryRole && ($officer['TrangThaiTaiKhoan'] ?? '') === 'KichHoat';
                        ?>
                            <option value="<?= htmlspecialchars($officer['MaCanBo']) ?>" data-secretary="<?= $eligibleSecretary ? '1' : '0' ?>"><?= htmlspecialchars($officer['HoTen'].' — '.($officer['TenDonVi'] ?? 'Chưa có đơn vị').' — '.$accountLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p id="councilMemberHint" style="color:#64748b;font-size:13px;margin-top:8px"></p>
                </div>
                <script>
                (function () {
                    const role = document.getElementById('councilMemberRole');
                    const officer = document.getElementById('councilMemberOfficer');
                    const hint = document.getElementById('councilMemberHint');
                    const options = Array.from(officer.options).slice(1);
                    function filterOfficers() {
                        const secretary = role.value === 'ThuKy';
                        const eligible = options.filter(option => !secretary || option.dataset.secretary === '1');
                        officer.replaceChildren(new Option(role.value ? (eligible.length ? 'Chọn cán bộ' : 'Không có cán bộ phù hợp') : 'Chọn chức vụ trước', ''));
                        if (role.value) eligible.forEach(option => officer.appendChild(option));
                        officer.disabled = !role.value;
                        hint.textContent = secretary ? (eligible.length ? 'Chỉ hiển thị cán bộ có tài khoản thư ký đúng loại hội đồng và đang hoạt động.' : 'Chưa có cán bộ phù hợp. Kiểm tra vai trò và trạng thái tài khoản tại Quản lý tài khoản.') : (role.value ? 'Không bắt buộc có tài khoản đăng nhập.' : '');
                    }
                    role.addEventListener('change', filterOfficers);
                    filterOfficers();
                })();
                </script>
                <div class="council-footer"><button class="btn btn-outline" type="button" onclick="closeModal('modalCouncilMember')">Hủy bỏ</button><button class="btn btn-primary" type="submit">Lưu</button></div>
            </form>
        </div></div>
    <?php endif; ?>
<?php endif; ?>
</div>
<?php if ($tab !== 'councils'): ?>
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-building" aria-hidden="true"></span> Danh Sách Điểm Thi Tuyển Sinh</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã Điểm Thi</th>
                    <th>Tên Điểm Thi</th>
                    <th>Địa Điểm</th>
                    <th>Số phòng thực tế</th>
                    <th>Trạng Thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sites as $s): ?>
                <tr>
                    <td><code><?= htmlspecialchars($s['MaDiemThi']) ?></code></td>
                    <td><strong><?= htmlspecialchars($s['TenDiemThi']) ?></strong></td>
                    <td><?= htmlspecialchars($s['DiaDiem']) ?></td>
                    <td><?= (int)$s['SoPhongThucTe'] ?> phòng</td>
                    <td><span class="badge badge-success"><?= htmlspecialchars($s['TrangThai']) ?></span></td>
                    <td><a class="council-action" href="<?= $baseUrl ?>&amp;tab=sites&amp;site_id=<?= urlencode($s['MaDiemThi']) ?>#site-detail">Chi tiết</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (!empty($selectedSite)): ?>
<?php
$detailRooms = array_values(array_filter($rooms, fn($r) => $r['MaDiemThi'] === $selectedSite['MaDiemThi']));
$candidatesByRoom = [];
foreach ($siteCandidates as $candidate) $candidatesByRoom[$candidate['MaPhongThi']][] = $candidate;
$totalCapacity = array_sum(array_column($detailRooms, 'SucChua'));
?>
<div class="card" id="site-detail">
    <div class="card-header"><h3 class="card-title">Chi tiết <?= htmlspecialchars($selectedSite['TenDiemThi']) ?></h3>
        <a class="btn btn-outline btn-sm" href="<?= $baseUrl ?>&amp;tab=sites">Đóng chi tiết</a></div>
    <p style="color:#64748b;margin-bottom:16px"><?= htmlspecialchars($selectedSite['DiaDiem']) ?></p>
    <div style="display:flex;gap:32px;flex-wrap:wrap;margin-bottom:20px">
        <div><span class="form-label">Số phòng thực tế</span><strong style="display:block;font-size:23px"><?= count($detailRooms) ?></strong></div>
        <div><span class="form-label">Tổng sức chứa</span><strong style="display:block;font-size:23px"><?= $totalCapacity ?></strong></div>
        <div><span class="form-label">Thí sinh đã xếp phòng</span><strong style="display:block;font-size:23px;color:#5144d5"><?= count($siteCandidates) ?></strong></div>
    </div>
    <div class="table-responsive"><table class="table">
        <thead><tr><th>Mã phòng</th><th>Tên phòng</th><th>Thí sinh / Sức chứa</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($detailRooms as $room): $roomCandidates = $candidatesByRoom[$room['MaPhongThi']] ?? []; ?>
            <tr><td><?= htmlspecialchars($room['MaPhongThi']) ?></td><td><?= htmlspecialchars($room['TenPhong']) ?></td>
            <td><?= count($roomCandidates) ?> / <?= (int)$room['SucChua'] ?></td>
            <td><details><summary class="council-action">Xem thí sinh</summary>
                <?php if (!$roomCandidates): ?><p style="color:#64748b">Chưa có thí sinh.</p><?php else: ?>
                <table class="table"><thead><tr><th>SBD</th><th>Họ tên</th><th>Trường THCS</th></tr></thead><tbody>
                <?php foreach ($roomCandidates as $candidate): ?><tr><td><?= htmlspecialchars($candidate['SoBaoDanh'] ?? 'Chưa có') ?></td><td><?= htmlspecialchars($candidate['HoTen']) ?></td><td><?= htmlspecialchars($candidate['TenDonVi']) ?></td></tr><?php endforeach; ?>
                </tbody></table><?php endif; ?>
            </details></td></tr>
        <?php endforeach; ?>
        <?php if (!$detailRooms): ?><tr><td colspan="4">Chưa có phòng thi.</td></tr><?php endif; ?>
        </tbody></table></div>
</div>
<?php endif; ?>

<?php endif; ?>
