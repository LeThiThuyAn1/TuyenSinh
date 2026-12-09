<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$officerMap = array_column($officers, null, 'MaCanBo');
$subjectMap = array_column($subjects, null, 'MaMonThi');
$bagMap = array_column($bags, null, 'MaBi');
// Chỉ cho chọn bì đã đánh phách thuộc môn chưa khóa điểm.
$openBags = array_values(array_filter($bags, function ($b) use ($subjectMap) {
    return $b['TrangThaiPhach'] === 'DaDanhPhach'
        && isset($subjectMap[$b['MaMonThi']])
        && $subjectMap[$b['MaMonThi']]['TrangThaiKhoaDiem'] !== 'DaKhoa';
}));
$openSubjectIds = array_column($openBags, 'MaMonThi');
?>
<style>
.assignment-heading { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px; }
.assignment-heading h3 { font-size:21px; margin:0; color:#1f2937; }
.assignment-buttons, .assignment-actions, .assignment-filters { display:flex; align-items:center; flex-wrap:wrap; gap:8px; }
.assignment-filters { margin:14px 0; }
.assignment-filters .form-control { width:auto; min-width:150px; flex:0 1 auto; font-size:13px; }
.assignment-buttons .btn, .assignment-actions .btn { width:auto; font-size:13px; padding:7px 11px; white-space:nowrap; text-decoration:none; }
.assignment-buttons .assignment-export { color:#198754!important; border:1px solid #198754!important; font-size:12px; padding:4px 9px; min-height:28px; height:auto; line-height:1.4; }
.assignment-buttons .assignment-add { display:inline-flex; align-items:center; justify-content:center; gap:6px; font-size:13px; padding:8px 13px; min-height:34px; }
.assignment-add-icon { font-size:19px; font-weight:600; line-height:1; }
.assignment-export:hover { background:#e8f5ec; }
.assignment-view { color:#5144d5!important; border-color:#5144d5!important; }
.assignment-help { font-size:13px; color:#6b7280; line-height:1.6; margin:0 0 10px; }
.assignment-table th, .assignment-table td { font-size:13px; padding:10px 12px; vertical-align:middle; }
.assignment-table th { white-space:nowrap; }
.assignment-table tr[hidden] { display:none!important; }
.assignment-active { color:#198754; font-weight:500; }
.assignment-cancelled { color:#6b7280; }
.assignment-locked { color:#6b7280; font-size:12px; white-space:nowrap; }
.assignment-buttons button:disabled { opacity:.55; cursor:not-allowed; }
.assignment-count { font-size:13px; color:#6b7280; margin-top:12px; }
.assignment-empty { text-align:center; color:#6b7280; padding:20px!important; }
.officer-details { display:grid; grid-template-columns: minmax(100px, 38%) minmax(0,1fr); gap:10px 16px; font-size:14px; margin:12px 0; }
.officer-details dt { color:#6b7280; }
.officer-details dd { margin:0; overflow-wrap:anywhere; }
.officer-section { font-size:15px; font-weight:600; margin:16px 0 8px; }
</style>
<div class="card">
    <h3 class="card-title">Tiến độ phân công chấm thi</h3>
    <p class="assignment-help">Thống kê bì đã đánh phách có đủ hai cán bộ chấm vòng 1 và vòng 2.</p>
    <?php $hasBags = false; ?>
    <?php foreach ($progress as $item): ?>
        <?php if ($item['total'] === 0) continue; ?>
        <?php $hasBags = true; $missing = $item['total'] - $item['done']; ?>
        <div style="margin:12px 0;">
            <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                <strong><?= $h($item['name']) ?></strong>
                <span style="color:<?= $missing ? '#92600e' : '#198754' ?>;">
                    <?= $missing ? 'Còn '.$missing.' bì chưa đủ' : 'Đã phân công đủ' ?>
                </span>
            </div>
            <div style="background:#e5e7eb;height:6px;border-radius:4px;margin:6px 0;">
                <div style="background:#5144d5;height:6px;border-radius:4px;width:<?= 100 * $item['done'] / $item['total'] ?>%;"></div>
            </div>
            <small><?= $item['done'] ?>/<?= $item['total'] ?> bì đủ phân công</small>
        </div>
    <?php endforeach; ?>
    <?php if (!$hasBags): ?><p>Chưa có bì đã đánh phách trong phạm vi quản lý.</p><?php endif; ?>
</div>
<div class="card">
    <div class="assignment-heading">
        <h3>Danh sách phân công chấm thi</h3>
        <div class="assignment-buttons">
            <a class="btn btn-outline btn-sm assignment-export" href="?controller=chamthi&amp;action=exportAssignments">Xuất Excel</a>
            <button type="button" class="btn btn-primary assignment-add" onclick="newAssignment()" <?= !$openBags ? 'disabled' : '' ?>><span class="assignment-add-icon" aria-hidden="true">+</span> Thêm phân công</button>
        </div>
    </div>
    <p class="assignment-help">Phân công cán bộ đúng chuyên môn cho bì đã đánh phách. Vòng 1 và vòng 2 phải do hai cán bộ khác nhau chấm. Môn đã khóa điểm chỉ được xem và xuất danh sách phân công.</p>
    <div class="assignment-filters">
        <select id="filterSubject" class="form-control" aria-label="Lọc môn thi"><option value="">Tất cả môn thi</option><?php foreach($subjects as $s): ?><option><?= $h($s['TenMonThi']) ?></option><?php endforeach; ?></select>
        <select id="filterRound" class="form-control" aria-label="Lọc vòng chấm"><option value="">Tất cả vòng chấm</option><option value="1">Vòng 1</option><option value="2">Vòng 2</option></select>
        <select id="filterStatus" class="form-control" aria-label="Lọc trạng thái"><option value="">Tất cả trạng thái</option><option>Đã phân công</option><option>Đã hủy</option></select>
    </div>
    <div class="table-responsive">
        <table id="assignmentTable" class="table assignment-table">
            <thead><tr><th>Mã bì</th><th>Môn thi</th><th>Người chấm</th><th>Vòng chấm</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php foreach($rows as $r):
                $o = $officerMap[$r['MaCanBo']] ?? [];
                $active = $r['TrangThai'] === 'DaPhanCong';
                $subjectId = $bagMap[$r['MaBi']]['MaMonThi'] ?? '';
                $locked = !isset($subjectMap[$subjectId])
                    || $subjectMap[$subjectId]['TrangThaiKhoaDiem'] === 'DaKhoa';
                $details = [
                    'name' => $r['HoTen'], 'code' => $r['MaCanBo'],
                    'unit' => $o['TenDonVi'] ?? '', 'specialty' => $o['MonGiangDay'] ?? '',
                    'position' => $o['ChucVuCongTac'] ?? '',
                    'bag' => $r['MaBi'], 'subject' => $r['TenMonThi'],
                    'round' => $r['LanCham'], 'status' => $active ? 'Đã phân công' : 'Đã hủy'
                ];
            ?>
                <tr data-assignment data-round="<?= (int)$r['LanCham'] ?>">
                    <td><?= $h($r['MaBi']) ?></td><td><?= $h($r['TenMonThi']) ?></td><td><?= $h($r['HoTen']) ?></td><td>Vòng <?= (int)$r['LanCham'] ?></td>
                    <td><span class="<?= $active ? 'assignment-active' : 'assignment-cancelled' ?>"><?= $h($details['status']) ?></span></td>
                    <td><div class="assignment-actions">
                        <button type="button" class="btn btn-outline btn-sm assignment-view" data-row="<?= $h(json_encode($details)) ?>" onclick="showAssignment(this)">Xem cán bộ</button>
                        <?php if($active && !$locked && empty($r['DaNhapDiem'])): ?>
                        <button type="button" class="btn btn-outline btn-sm" data-row="<?= $h(json_encode([$r['MaPhanCongCham'],$r['MaBi'],$r['MaCanBo'],$r['LanCham']])) ?>" onclick="editAssignment(this)">Chỉnh sửa</button>
                        <form method="post" action="?controller=chamthi&amp;action=cancelAssignment" onsubmit="return confirm('Xác nhận hủy phân công này?')" style="margin:0;">
                            <input type="hidden" name="id" value="<?= $h($r['MaPhanCongCham']) ?>"><input type="hidden" name="bag_id" value="<?= $h($r['MaBi']) ?>"><button class="btn btn-danger btn-sm">Hủy</button>
                        </form>
                        <?php elseif($locked): ?>
                            <span class="assignment-locked">Đã khóa điểm</span>
                        <?php elseif($active && !empty($r['DaNhapDiem'])): ?>
                            <span class="assignment-locked">Đã nhập điểm</span>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
                <tr id="assignmentEmpty" <?= $rows ? 'hidden' : '' ?>><td colspan="6" class="assignment-empty">Không có phân công phù hợp.</td></tr>
            </tbody>
        </table>
    </div>
    <p class="assignment-count" id="assignmentCount">Hiển thị <?= count($rows) ?>/<?= count($rows) ?> phân công</p>
</div>
<div id="assignmentModal" class="modal-overlay"><div class="modal-content"><div class="modal-header"><h4 id="assignmentTitle">Thêm phân công</h4><button type="button" class="modal-close" onclick="closeModal('assignmentModal')">×</button></div><form method="post" action="?controller=chamthi&action=saveAssignment"><input type="hidden" name="id" id="assignmentId"><label class="form-label">Môn thi</label><select class="form-control" id="assignmentSubject" onchange="filterAssignment()"><option value="">Chọn môn</option><?php foreach($subjects as $s): if(!in_array($s['MaMonThi'],$openSubjectIds,true))continue; ?><option value="<?= $h($s['MaMonThi']) ?>"><?= $h($s['TenMonThi']) ?></option><?php endforeach; ?></select><label class="form-label">Vòng chấm</label><select class="form-control" id="assignmentRound" name="round" onchange="filterAssignment()"><option value="1">Vòng 1</option><option value="2">Vòng 2</option></select><label class="form-label">Bì bài thi</label><select class="form-control" name="bag_id" id="assignmentBag" required onchange="filterOfficers()"><option value="">Chọn bì</option><?php foreach($openBags as $b): ?><option data-subject="<?= $h($b['MaMonThi']) ?>" value="<?= $h($b['MaBi']) ?>"><?= $h($b['MaBi']) ?></option><?php endforeach; ?></select><input type="hidden" name="bag_id" id="fixedBag" disabled><label class="form-label">Người chấm</label><select class="form-control" name="officer_id" id="assignmentOfficer" required><option value="">Chọn người chấm</option><?php foreach($officers as $o):if($o['TrangThai']==='KhongHoatDong')continue; ?><option data-mon="<?= $h(mb_strtolower(trim($o['MonGiangDay']??''))) ?>" value="<?= $h($o['MaCanBo']) ?>"><?= $h($o['HoTen'].' — '.($o['MonGiangDay']??'')) ?></option><?php endforeach; ?></select><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('assignmentModal')">Hủy bỏ</button><button class="btn btn-primary">Lưu phân công</button></div></form></div></div>

<div id="assignmentDetails" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header"><h4>Thông tin cán bộ chấm thi</h4><button type="button" class="modal-close" onclick="closeModal('assignmentDetails')">×</button></div>
        <h3 id="officerName" style="font-size:19px;margin:12px 0 4px;"></h3>
        <p class="assignment-help">Cán bộ được phân công chấm thi</p>
        <dl class="officer-details">
            <dt>Mã cán bộ</dt><dd id="officerCode"></dd>
            <dt>Đơn vị công tác</dt><dd id="officerUnit"></dd>
            <dt>Môn giảng dạy</dt><dd id="officerSpecialty"></dd>
            <dt>Chức vụ công tác</dt><dd id="officerPosition"></dd>
        </dl>
        <div style="border-top:1px solid #e5e7eb;"></div>
        <h4 class="officer-section">Thông tin phân công hiện tại</h4>
        <dl class="officer-details">
            <dt>Mã bì</dt><dd id="officerBag"></dd>
            <dt>Môn thi</dt><dd id="officerSubject"></dd>
            <dt>Vòng chấm</dt><dd id="officerRound"></dd>
            <dt>Trạng thái</dt><dd id="officerStatus"></dd>
        </dl>
        <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('assignmentDetails')">Đóng</button></div>
    </div>
</div>
<script>
<?php
// Chuẩn bị dữ liệu phân công để lọc bì và cán bộ trên giao diện.
$assignmentData = [];
foreach ($rows as $r) {
    $assignmentData[] = [$r['MaBi'], (string)$r['LanCham'], $r['MaCanBo'], $r['TrangThai']];
}
?>
const assignments = <?= json_encode($assignmentData,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
function el(id) {
    return document.getElementById(id);
}

// Lọc cán bộ theo chuyên môn và phân công hiện có của bì.
function filterOfficers() {
    const subject = el('assignmentSubject');
    const name = subject.selectedOptions[0]?.textContent.toLowerCase() || '';
    const code = subject.value;
    const bag = el('assignmentBag').value;
    const names = [name, code.toLowerCase()];
    if (code === 'ANH') {
        names.push('tiếng anh');
    } else if (code === 'VAN') {
        names.push('văn');
    }
    for (const option of el('assignmentOfficer').options) {
        if (!option.value) {
            continue;
        }
        let used = false;
        for (const assignment of assignments) {
            if (assignment[0] === bag && assignment[2] === option.value &&
                assignment[3] === 'DaPhanCong' &&
                (!el('assignmentId').value || assignment[1] !== el('assignmentRound').value)) {
                used = true;
                break;
            }
        }
        const unavailable = !names.includes(option.dataset.mon) || used;
        option.hidden = unavailable;
        option.disabled = unavailable;
    }
    el('assignmentOfficer').value = '';
}

// Lọc bì theo môn và vòng chấm đã chọn.
function filterAssignment() {
    const subject = el('assignmentSubject').value;
    const round = el('assignmentRound').value;
    for (const option of el('assignmentBag').options) {
        if (!option.value) {
            continue;
        }
        let used = false;
        for (const assignment of assignments) {
            if (assignment[0] === option.value && assignment[1] === round && assignment[3] === 'DaPhanCong') {
                used = true;
                break;
            }
        }
        const unavailable = option.dataset.subject !== subject || used;
        option.hidden = unavailable;
        option.disabled = unavailable;
    }
    el('assignmentBag').value = '';
    filterOfficers();
}

function newAssignment() {
    el('assignmentTitle').textContent = 'Thêm phân công';
    el('assignmentId').value = '';
    el('assignmentSubject').disabled = false;
    el('assignmentRound').disabled = false;
    el('assignmentBag').disabled = false;
    el('fixedBag').disabled = true;
    el('assignmentSubject').value = '';
    el('assignmentRound').value = '1';
    filterAssignment();
    openModal('assignmentModal');
}

function editAssignment(btn) {
    const [id, bag, officer, round] = JSON.parse(btn.dataset.row);
    newAssignment();
    el('assignmentTitle').textContent = 'Chỉnh sửa phân công';
    el('assignmentId').value = id;
    let option = null;
    for (const item of el('assignmentBag').options) {
        if (item.value === bag) {
            option = item;
            break;
        }
    }
    if (!option) {
        closeModal('assignmentModal');
        return;
    }
    el('assignmentSubject').value = option.dataset.subject;
    el('assignmentRound').value = round;
    option.disabled = false;
    option.hidden = false;
    el('assignmentBag').value = bag;
    el('assignmentSubject').disabled = true;
    el('assignmentRound').disabled = true;
    el('assignmentBag').disabled = true;
    el('fixedBag').disabled = false;
    el('fixedBag').value = bag;
    filterOfficers();
    el('assignmentOfficer').value = officer;
}
function showAssignment(btn) {
    const data = JSON.parse(btn.dataset.row);
    for (const key of ['name','code','unit','specialty','position','bag','subject','round','status']) {
        const node = el('officer' + key[0].toUpperCase() + key.slice(1));
        node.textContent = key === 'round' ? 'Vòng ' + data[key] : (data[key] || '—');
    }
    el('officerStatus').className = data.status === 'Đã phân công' ? 'assignment-active' : 'assignment-cancelled';
    openModal('assignmentDetails');
}
function filterAssignmentTable() {
    const subject = el('filterSubject').value;
    const round = el('filterRound').value;
    const status = el('filterStatus').value;
    const rows = document.querySelectorAll('#assignmentTable tbody tr[data-assignment]');
    let visible = 0;
    for (const r of rows) {
        r.hidden = !((!subject || r.cells[1].textContent.trim() === subject) &&
            (!round || r.dataset.round === round) &&
            (!status || r.cells[4].textContent.trim() === status));
        if (!r.hidden) visible++;
    }
    el('assignmentEmpty').hidden = visible !== 0;
    el('assignmentCount').textContent = 'Hiển thị ' + visible + '/' + rows.length + ' phân công';
}
for (const id of ['filterSubject','filterRound','filterStatus']) el(id).addEventListener('change', filterAssignmentTable);
</script>
