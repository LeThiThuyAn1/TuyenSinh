<?php
$coiThiRoleLabels = ['GiamThi_1' => 'Giám thị 1', 'GiamThi_2' => 'Giám thị 2', 'GiamSat' => 'Giám sát hành lang'];
$coiThiSessionLabels = ['Sang' => 'Sáng', 'Chieu' => 'Chiều', 'Toi' => 'Tối'];
?>
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-clipboard" aria-hidden="true"></span> Danh sách phân công coi thi</h3>
        <?php if ($canModify): ?><button type="button" class="btn btn-primary" style="min-height:40px" onclick="editProctor(null)" <?= (!$canAssign || !$officers || !$rooms || !$schedules) ? 'disabled' : '' ?>>+ Phân công mới</button><?php endif; ?>
    </div>
    <form method="get" action="index.php" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; margin-bottom:16px;">
        <input type="hidden" name="controller" value="coithi">
        <input type="hidden" name="action" value="index">
        <div class="form-group" style="margin-bottom:0; min-width:240px;">
            <label class="form-label">Hội đồng coi thi</label>
            <select name="council_id" class="form-control" onchange="this.form.submit()">
                <?php foreach ($councils as $council): ?>
                <option value="<?= htmlspecialchars($council['MaHoiDong']) ?>" <?= $selectedCouncil && $council['MaHoiDong'] === $selectedCouncil['MaHoiDong'] ? 'selected' : '' ?>><?= htmlspecialchars($council['TenHoiDong']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
    <?php if ($selectedCouncil): ?>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;color:#64748b;flex-wrap:wrap">
            <span><?= htmlspecialchars($selectedCouncil['TenDiemThi'] ?? '') ?></span>
            <?php if ($selectedCouncil['TrangThai'] === 'HoatDong'): ?>
                <span class="badge badge-success">Đã thành lập</span>
            <?php else: ?>
                <span style="color:#92651a;background:#fbf3df;padding:4px 8px;border-radius:6px">Chờ xác nhận</span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($roomProgress) && !empty($rooms)): ?>
        <div style="border:1px solid #e5e7eb;border-radius:8px;padding:12px 16px;margin-bottom:16px">
            <h4 style="margin:0 0 6px">Tiến độ bố trí giám thị</h4>
            <p style="font-size:13px;color:#64748b;margin:0 0 10px">Mỗi phòng cần đủ Giám thị 1 và Giám thị 2. Thống kê theo từng lịch thi trong thời gian hoạt động của hội đồng, không phụ thuộc bộ lọc bên dưới.</p>
            <?php foreach ($roomProgress as $progress): ?>
                <?php
                $schedule = $progress['schedule'];
                $percent = round(100 * $progress['complete'] / $progress['total']);
                ?>
                <div style="margin:10px 0">
                    <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;font-size:13px">
                        <strong><?= htmlspecialchars($schedule['TenMonThi']) ?> · <?= date('d/m/Y', strtotime($schedule['NgayThi'])) ?> · <?= htmlspecialchars($coiThiSessionLabels[$schedule['BuoiThi']] ?? $schedule['BuoiThi']) ?></strong>
                        <span><?= $progress['complete'] ?>/<?= $progress['total'] ?> phòng đủ giám thị<?php if ($progress['missing'] > 0): ?> · <strong style="color:#a16207"><?= $progress['missing'] ?> phòng còn thiếu</strong><?php endif; ?></span>
                    </div>
                    <div style="height:6px;background:#e5e7eb;border-radius:5px;margin-top:6px;overflow:hidden">
                        <div style="height:100%;background:#5144d5;width:<?= $percent ?>%"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div style="display:flex;justify-content:flex-end;gap:12px;flex-wrap:wrap">
        <?php if ($canAssign): $excelKind = "proctors"; require("View/shared/excel_list.php"); endif; ?>
    </div>
    <form method="get" action="index.php" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:16px">
        <input type="hidden" name="controller" value="coithi">
        <input type="hidden" name="action" value="index">
        <input type="hidden" name="council_id" value="<?= htmlspecialchars($selectedCouncil['MaHoiDong'] ?? '') ?>">
        <div style="position:relative;width:230px">
            <span class="ui-icon icon-search" aria-hidden="true" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;pointer-events:none"></span>
            <input class="form-control" style="width:100%;padding-left:36px" name="q" placeholder="Tìm tên hoặc mã cán bộ" value="<?= htmlspecialchars($keyword) ?>">
        </div>
        <select class="form-control" name="schedule" style="width:auto;max-width:300px">
            <option value="">Tất cả lịch thi</option>
            <?php foreach ($schedules as $sc): ?>
                <option value="<?= htmlspecialchars($sc['MaLichThi']) ?>" <?= $scheduleFilter === $sc['MaLichThi'] ? 'selected' : '' ?>><?= htmlspecialchars($sc['TenMonThi'].' - '.date('d/m/Y',strtotime($sc['NgayThi'])).' - '.($coiThiSessionLabels[$sc['BuoiThi']] ?? $sc['BuoiThi'])) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="form-control" name="status" style="width:auto">
            <option value="">Tất cả trạng thái</option>
            <option value="DaPhanCong" <?= $statusFilter === 'DaPhanCong' ? 'selected' : '' ?>>Đã phân công</option>
            <option value="DaHuy" <?= $statusFilter === 'DaHuy' ? 'selected' : '' ?>>Đã hủy</option>
        </select>
        <button class="btn btn-outline" type="submit">Tìm kiếm</button>
        <a class="btn btn-outline" href="index.php?controller=coithi&amp;council_id=<?= urlencode($selectedCouncil['MaHoiDong'] ?? '') ?>">Xóa bộ lọc</a>
    </form>
    <?php if (!$selectedCouncil): ?>
        <p>Tài khoản chưa được phân quyền quản lý hội đồng thi nào.</p>
    <?php elseif ($selectedCouncil['TrangThai'] !== 'HoatDong'): ?>
        <p style="color:#92651a;margin:0 0 16px">Hội đồng chưa được xác nhận thành lập. Chưa thể phân công mới.</p>
    <?php elseif (!$schedules || !$officers || !$rooms): ?>
        <p>Chưa có đủ lịch thi, cán bộ hoặc phòng thi để phân công.</p>
    <?php endif; ?>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã PC</th>
                    <th>Cán Bộ Coi Thi</th>
                                        <th>Phòng Thi</th>
                    <th>Môn Thi</th>
                    <th>Ngày Thi & Buổi</th>
                    <th>Vai Trò</th>
                    <th>Trạng thái</th><th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($assignments as $a): ?>
                <tr>
                    <td style="white-space:nowrap"><code><?= htmlspecialchars($a['MaPhanCong']) ?></code></td>
                    <td><strong><?= htmlspecialchars($a['TenCanBo']) ?></strong></td>
                                        <td><?= htmlspecialchars($a['TenPhong']) ?></td>
                    <td><?= htmlspecialchars($a['TenMonThi']) ?></td>
                    <td><?= !empty($a['NgayThi']) ? date('d/m/Y',strtotime($a['NgayThi'])) : '—' ?> (<?= htmlspecialchars($coiThiSessionLabels[$a['BuoiThi']] ?? $a['BuoiThi']) ?>)</td>
                    <td><?= htmlspecialchars($coiThiRoleLabels[$a['VaiTroCoiThi']] ?? $a['VaiTroCoiThi']) ?></td>
                    <td style="white-space:nowrap"><span class="badge <?= $a['TrangThai']==='DaPhanCong'?'badge-success':'badge-danger' ?>"><?= $a['TrangThai']==='DaPhanCong'?'Đã phân công':($a['TrangThai']==='DaHuy'?'Đã hủy':htmlspecialchars($a['TrangThai']??'')) ?></span><?php if (!empty($a['LyDoHuy'])): ?><div style="font-size:12px;color:#64748b"><?= htmlspecialchars($a['LyDoHuy']) ?></div><?php endif; ?></td>
                    <td><div style="display:flex;gap:12px;flex-wrap:nowrap;white-space:nowrap">
                        <button type="button" style="background:none;border:0;color:#5144d5;cursor:pointer;padding:0" onclick='detailProctor(<?= htmlspecialchars(json_encode($a, JSON_UNESCAPED_UNICODE|JSON_HEX_APOS|JSON_HEX_QUOT), ENT_QUOTES) ?>)'><span class="ui-icon icon-user" aria-hidden="true" style="margin-right:5px"></span>Chi tiết</button>
                        <?php if ($canAssign && $a['TrangThai']==='DaPhanCong'): ?>
                        <?php if ($canAssign && in_array($a['MaCanBo'], array_column($officers,'MaCanBo'), true)): ?><button type="button" style="background:none;border:0;color:#5144d5;cursor:pointer;padding:0" onclick='editProctor(<?= htmlspecialchars(json_encode($a,JSON_UNESCAPED_UNICODE|JSON_HEX_APOS|JSON_HEX_QUOT),ENT_QUOTES) ?>)'><span class="ui-icon icon-edit" aria-hidden="true" style="margin-right:5px"></span>Chỉnh sửa</button><?php endif; ?>
                        <button type="button" style="background:none;border:0;color:#b91c1c;cursor:pointer;padding:0" onclick='cancelProctor(<?= htmlspecialchars(json_encode($a['MaPhanCong']),ENT_QUOTES) ?>)'><span class="ui-icon icon-close" aria-hidden="true" style="margin-right:5px"></span>Hủy</button>
                        <?php endif; ?></div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$assignments): ?><tr><td colspan="8" style="text-align:center">Chưa có phân công coi thi.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <p style="color:#64748b;font-size:13px;margin-top:12px">Tổng <?= count($assignments) ?> phân công</p>
</div>

<!-- MODAL PHÂN CÔNG COI THI (CẢNH BÁO TRÙNG LỊCH) -->
<div id="modalAssignProctor" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4 id="proctorTitle">Phân công cán bộ coi thi mới</h4>
            <button class="modal-close" onclick="closeModal('modalAssignProctor')">&times;</button>
        </div>
        <form id="proctorForm" action="index.php?controller=coithi&action=assign" method="POST">
            <input type="hidden" name="assignment_id" value="">
            <input type="hidden" name="council_id" value="<?= htmlspecialchars($selectedCouncil['MaHoiDong'] ?? '') ?>">
            <div class="form-group">
                <label class="form-label">Chọn lịch thi & buổi thi (*)</label>
                <select name="schedule_id" class="form-control" required onchange="filterProctors()">
                    <option value="">Chọn lịch thi</option>
                    <?php foreach ($schedules as $sc): ?>
                    <option value="<?= htmlspecialchars($sc['MaLichThi']) ?>">
                        Môn <?= htmlspecialchars($sc['TenMonThi']) ?> (<?= !empty($sc['NgayThi']) ? date('d/m/Y',strtotime($sc['NgayThi'])) : '—' ?> - Buổi <?= htmlspecialchars($coiThiSessionLabels[$sc['BuoiThi']] ?? $sc['BuoiThi']) ?> - <?= !empty($sc['ThoiGianBatDau']) ? date('H:i',strtotime($sc['ThoiGianBatDau'])) : '—' ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Chọn cán bộ / giáo viên (*)</label>
                <select name="officer_id" class="form-control" required onchange="updateSubmit()">
                    <option value="">Chọn cán bộ</option>
                    <?php foreach ($officers as $o): ?>
                    <option value="<?= htmlspecialchars($o['MaCanBo']) ?>">
                        <?= htmlspecialchars($o['HoTen']) ?> (Môn: <?= htmlspecialchars($o['MonGiangDay'] ?? 'Tất cả') ?> - <?= htmlspecialchars($o['TenDonVi'] ?? '') ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
                <p id="chooseScheduleFirst" style="font-size:13px;color:#64748b;margin-top:6px">Vui lòng chọn lịch thi trước.</p>
                <p id="noAvailableProctor" style="display:none;font-size:13px;color:#92651a;margin-top:6px">Không có cán bộ khả dụng trong buổi thi này.</p>
            </div>

            <div class="form-group">
                <label class="form-label">Vai trò coi thi (*)</label>
                <select name="role" class="form-control" required onchange="updateRoomLabel(); filterRooms()">
                    <option value="">Chọn vai trò</option>
                    <option value="GiamThi_1">Giám thị 1 (Chính)</option>
                    <option value="GiamThi_2">Giám thị 2</option>
                    <option value="GiamSat">Giám sát hành lang</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" id="proctorRoomLabel">Chọn phòng thi (*)</label>
                <select name="room_id" class="form-control" required onchange="updateSubmit()">
                    <option value="">Chọn phòng thi</option>
                    <?php foreach ($rooms as $r): ?>
                    <option value="<?= htmlspecialchars($r['MaPhongThi']) ?>">
                        <?= htmlspecialchars($r['TenPhong']) ?> - <?= htmlspecialchars($r['TenDiemThi']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <p id="noAvailableRoom" style="display:none;font-size:13px;color:#92651a;margin-top:6px">Không còn vị trí phù hợp trong buổi thi này.</p>
            </div>


            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalAssignProctor')">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary" id="proctorSubmit">Xác nhận phân công</button>
            </div>
        </form>
    </div>
</div>

<div id="modalCancelProctor" class="modal-overlay"><div class="modal-content">
    <div class="modal-header"><h4>Hủy phân công coi thi</h4><button type="button" class="modal-close" onclick="closeModal('modalCancelProctor')">&times;</button></div>
    <form action="index.php?controller=coithi&action=deleteAssign" method="post" id="cancelProctorForm">
        <input type="hidden" name="council_id" value="<?= htmlspecialchars($selectedCouncil['MaHoiDong'] ?? '') ?>"><input type="hidden" name="id"><div class="form-group"><label class="form-label">Lý do hủy (*)</label><textarea class="form-control" name="reason" required maxlength="500" rows="3" placeholder="Nhập lý do hủy phân công"></textarea></div>
        <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalCancelProctor')">Quay lại</button><button type="submit" class="btn btn-danger">Xác nhận hủy</button></div>
    </form></div></div>
<div id="modalDetailProctor" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header"><h4>Chi tiết phân công coi thi</h4><button type="button" class="modal-close" onclick="closeModal('modalDetailProctor')">&times;</button></div>
        <table class="table"><tbody id="proctorDetailRows"></tbody></table>
        <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalDetailProctor')">Đóng</button></div>
    </div>
</div>
<script>
function detailProctor(row) {
    const body = document.getElementById('proctorDetailRows');
    body.textContent = '';
    const fields = {'Mã phân công':'MaPhanCong','Mã cán bộ':'MaCanBo','Cán bộ':'TenCanBo','Môn giảng dạy':'MonGiangDay','Điểm thi':'TenDiemThi','Phòng thi':'TenPhong','Môn thi':'TenMonThi','Ngày thi':'NgayThi','Buổi thi':'BuoiThi','Vai trò':'VaiTroCoiThi','Trạng thái':'TrangThai','Lý do hủy':'LyDoHuy'};
    for (const label in fields) {
        const tr = body.insertRow();
        tr.insertCell().textContent = label;
        tr.insertCell().textContent = row[fields[label]] || '—';
    }
    openModal('modalDetailProctor');
}
function updateRoomLabel() {
    const f = document.getElementById('proctorForm');
    document.getElementById('proctorRoomLabel').textContent = f.elements.role.value === 'GiamSat' ? 'Phòng tham chiếu khu vực giám sát (*)' : 'Chọn phòng thi (*)';
}

const busyProctors = <?= json_encode((object)$busy, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
// Dữ liệu phân công đầy đủ của điểm thi, kể cả khi đang tìm kiếm.
const roomAssignments = <?= json_encode(array_values($roomAssignments ?? []), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
const examSchedules = <?= json_encode(array_values($schedules), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;

function updateSubmit() {
    const form = document.getElementById('proctorForm');
    const complete = form.elements.schedule_id.value && form.elements.officer_id.value
        && form.elements.role.value && form.elements.room_id.value;
    document.getElementById('proctorSubmit').disabled = !complete;
}

function filterRooms() {
    const form = document.getElementById('proctorForm');
    const room = form.elements.room_id;
    const role = form.elements.role.value;
    const scheduleId = form.elements.schedule_id.value;
    const editId = form.elements.assignment_id.value;
    let schedule = null;
    for (const item of examSchedules) {
        if (item.MaLichThi === scheduleId) schedule = item;
    }
    room.disabled = !schedule || !role;
    let available = 0;
    for (const option of room.options) {
        if (!option.value) continue;
        let occupied = false;
        let guards = 0;
        if (schedule && role) {
            for (const row of roomAssignments) {
                if (row.MaPhanCong === editId || row.TrangThai !== 'DaPhanCong') continue;
                if (row.MaPhongThi !== option.value || row.NgayThi !== schedule.NgayThi || row.BuoiThi !== schedule.BuoiThi) continue;
                if (row.VaiTroCoiThi === role) occupied = true;
                if (row.VaiTroCoiThi === 'GiamThi_1' || row.VaiTroCoiThi === 'GiamThi_2') guards++;
            }
        }
        option.disabled = occupied || (role !== 'GiamSat' && guards >= 2);
        if (!option.disabled) available++;
    }
    if (room.disabled || (room.selectedIndex >= 0 && room.options[room.selectedIndex].disabled)) room.value = '';
    document.getElementById('noAvailableRoom').style.display = !room.disabled && available === 0 ? 'block' : 'none';
    updateSubmit();
}

function filterProctors() {
    const form = document.getElementById('proctorForm');
    const select = form.elements.officer_id;
    const scheduleId = form.elements.schedule_id.value;
    const busy = busyProctors[scheduleId] || [];
    const editing = form.elements.assignment_id.value !== '';
    let available = 0;
    for (const option of select.options) {
        if (!option.value) continue;
        option.disabled = !editing && (!scheduleId || busy.includes(option.value));
        if (!option.disabled) available++;
    }
    if (!editing && select.selectedIndex >= 0 && select.options[select.selectedIndex].disabled) select.value = '';
    select.disabled = editing || !scheduleId || available === 0;
    form.elements.role.disabled = !scheduleId;
    if (!scheduleId) form.elements.role.value = '';
    document.getElementById('chooseScheduleFirst').style.display = scheduleId ? 'none' : 'block';
    document.getElementById('noAvailableProctor').style.display = scheduleId && available === 0 && !editing ? 'block' : 'none';
    updateRoomLabel();
    filterRooms();
}

function editProctor(row) {
    const form = document.getElementById('proctorForm');
    form.reset();
    form.elements.assignment_id.value = '';
    form.elements.schedule_id.disabled = false;
    form.elements.officer_id.disabled = false;
    for (const option of form.elements.officer_id.options) option.disabled = false;
    for (const option of form.elements.room_id.options) option.disabled = false;
    document.getElementById('proctorTitle').textContent = 'Phân công cán bộ coi thi mới';
    document.getElementById('proctorSubmit').textContent = 'Xác nhận phân công';
    if (row) {
        form.elements.assignment_id.value = row.MaPhanCong;
        form.elements.officer_id.value = row.MaCanBo;
        form.elements.schedule_id.value = row.MaLichThi;
        form.elements.schedule_id.disabled = true;
        form.elements.role.value = row.VaiTroCoiThi;
        form.elements.room_id.value = row.MaPhongThi;
        document.getElementById('proctorTitle').textContent = 'Cập nhật phân công coi thi';
        document.getElementById('proctorSubmit').textContent = 'Lưu thay đổi';
    }
    filterProctors();
    openModal('modalAssignProctor');
}
function cancelProctor(id) {
    const form = document.getElementById('cancelProctorForm');
    form.reset();
    form.elements.id.value = id;
    openModal('modalCancelProctor');
}
</script>
