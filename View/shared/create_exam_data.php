<?php
require_once("Model/mNhapExcel.php");
$pExamData=new MNhapExcel();$examFormat=$pExamData->formats()[$examDataKind];
$examLabels=['MaDiemThi'=>'Mã điểm thi','TenDiemThi'=>'Tên điểm thi','DiaDiem'=>'Địa điểm','SoPhongThi'=>'Số phòng thi','MaHoiDong'=>'Mã hội đồng','TenHoiDong'=>'Tên hội đồng','LoaiHoiDong'=>'Loại hội đồng','SoQuyetDinh'=>'Số quyết định','ThoiGianBatDau'=>'Thời gian bắt đầu','ThoiGianKetThuc'=>'Thời gian kết thúc','MaPhongThi'=>'Mã phòng thi','TenPhong'=>'Tên phòng','SucChua'=>'Sức chứa','MaLichThi'=>'Mã lịch thi','MaMonThi'=>'Môn thi','NgayThi'=>'Ngày thi','BuoiThi'=>'Buổi thi','ThoiLuongPhut'=>'Thời lượng (phút)'];
$examCreateTitle = $examDataKind === 'rooms' ? 'Bổ sung phòng thi' : 'Thêm '.$examFormat['title'];
$examActions=['sites'=>'createSite','councils'=>'createCouncil','rooms'=>'createRoom','schedules'=>'createSchedule'];
if(in_array($_SESSION['user']['VaiTro']??'',$examFormat['roles'],true)):
?>
<button type="button" class="btn btn-primary btn-sm" style="margin-bottom:12px;" onclick="openModal('modalCreate-<?= $examDataKind ?>')"><?= htmlspecialchars($examCreateTitle) ?></button>
<div id="modalCreate-<?= $examDataKind ?>" class="modal-overlay"><div class="modal-content">
<div class="modal-header"><h4><?= htmlspecialchars($examCreateTitle) ?></h4><button type="button" class="modal-close" onclick="closeModal('modalCreate-<?= $examDataKind ?>')">&times;</button></div>
<form method="post" action="index.php?controller=<?= $examDataKind==='schedules'?'coithi':'sogddt' ?>&action=<?= $examActions[$examDataKind] ?>">
<?php if ($examDataKind === 'sites'): ?>
<input type="hidden" name="TruongPhanBo" id="siteSchoolIds" value="[]">
<div style="display:grid;gap:14px">
    <div><label class="form-label" for="siteCode">Mã điểm thi (*)</label><input class="form-control" id="siteCode" name="MaDiemThi" placeholder="VD: DT-03" maxlength="50" pattern="[A-Za-z0-9_\-]+" required></div>
    <div><label class="form-label" for="siteHost">Trường được chọn làm địa điểm thi (*)</label>
        <select class="form-control" id="siteHost" name="TruongToChuc" required>
            <option value="">Chọn trường tổ chức thi</option>
            <?php foreach (($siteSchools ?? []) as $school): ?>
                <option value="<?= htmlspecialchars($school['MaDonVi']) ?>" data-name="<?= htmlspecialchars($school['TenDonVi']) ?>" data-address="<?= htmlspecialchars($school['DiaChi'] ?? '') ?>"><?= htmlspecialchars($school['TenDonVi']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div><label class="form-label" for="siteName">Tên điểm thi</label><input class="form-control" id="siteName" readonly placeholder="Tự động lấy theo trường đã chọn"></div>
    <div><label class="form-label" for="siteAddress">Địa điểm</label><input class="form-control" id="siteAddress" readonly placeholder="Tự động lấy địa chỉ trường"></div>
    <div><label class="form-label">Phân bổ thí sinh theo trường THCS (*)</label>
        <p style="font-size:13px;color:#64748b;margin:0 0 8px">Chọn các trường có thí sinh sẽ đến dự thi tại điểm thi này. Chỉ tính hồ sơ đã duyệt, đăng ký dự thi và chưa được xếp phòng.</p>
        <div style="border:1px solid #e5e7eb;border-radius:8px;padding:12px;max-height:180px;overflow:auto" id="siteSchools">
            <?php $hasCandidates = false; foreach (($siteSchools ?? []) as $school): if ($school['LoaiDonVi'] !== 'THCS' || (int)$school['SoThiSinh'] < 1) continue; $hasCandidates = true; ?>
                <label style="display:flex;align-items:center;gap:10px;padding:7px 0;cursor:pointer"><input type="checkbox"  value="<?= htmlspecialchars($school['MaDonVi']) ?>" data-count="<?= (int)$school['SoThiSinh'] ?>"><span style="flex:1"><?= htmlspecialchars($school['TenDonVi']) ?></span><span style="color:#64748b;white-space:nowrap"><?= (int)$school['SoThiSinh'] ?> thí sinh</span></label>
            <?php endforeach; if (!$hasCandidates): ?><p style="color:#64748b;margin:0">Không có thí sinh đủ điều kiện chưa được xếp phòng.</p><?php endif; ?>
        </div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div><label class="form-label">Số trường được phân bổ</label><strong id="siteSchoolTotal" style="display:block">0 trường</strong></div>
        <div><label class="form-label">Tổng số thí sinh dự thi</label><strong id="siteStudentTotal" style="display:block;color:#5144d5">0 thí sinh</strong></div>
        <div><label class="form-label" for="siteRooms">Số phòng thi (*)</label><input class="form-control" type="number" id="siteRooms" name="SoPhongThi" min="1" max="1000" required></div>
        <div><label class="form-label" for="siteCapacity">Sức chứa mỗi phòng (*)</label><input class="form-control" type="number" id="siteCapacity" name="SucChua" min="1" max="1000" value="24" required></div>
    </div>
    <p id="siteCapacityHint" style="font-size:13px;color:#64748b;margin:0" aria-live="polite"></p>
</div>
<div style="display:flex;justify-content:flex-end;gap:10px;border-top:1px solid #e5e7eb;padding-top:16px;margin-top:20px">
    <button type="button" class="btn btn-outline" onclick="closeModal('modalCreate-sites')">Hủy bỏ</button>
    <button class="btn btn-primary" type="submit" id="siteSave" <?= !$hasCandidates ? 'disabled' : '' ?>>Xác nhận lưu</button>
</div>
<script>
(function () {
    const host = document.getElementById('siteHost');
    const rooms = document.getElementById('siteRooms');
    const capacity = document.getElementById('siteCapacity');
    const schools = document.getElementById('siteSchools');
    const save = document.getElementById('siteSave');
    function refreshSite() {
        const option = host.options[host.selectedIndex];
        document.getElementById('siteName').value = host.value ? 'Điểm thi ' + option.dataset.name : '';
        document.getElementById('siteAddress').value = host.value ? option.dataset.address : '';
        const checked = Array.from(schools.querySelectorAll('input:checked'));
        document.getElementById('siteSchoolIds').value = JSON.stringify(checked.map(item => item.value));
        const total = checked.reduce((sum, item) => sum + Number(item.dataset.count), 0);
        document.getElementById('siteSchoolTotal').textContent = checked.length + ' trường';
        document.getElementById('siteStudentTotal').textContent = total + ' thí sinh';
        const cap = Number(capacity.value);
        const minimum = cap > 0 ? Math.ceil(total / cap) : 0;
        const insufficient = Number(rooms.value) * cap < total;
        const hint = document.getElementById('siteCapacityHint');
        hint.textContent = total ? 'Cần ít nhất ' + minimum + ' phòng.' + (insufficient ? ' Số phòng hiện tại chưa đủ.' : '') : 'Chọn trường THCS để tính số phòng cần thiết.';
        hint.style.color = insufficient ? '#b91c1c' : '#64748b';
        save.disabled = !host.value || !option.dataset.address || !total || insufficient || !rooms.checkValidity() || !capacity.checkValidity();
    }
    host.addEventListener('change', refreshSite);
    schools.addEventListener('change', refreshSite);
    rooms.addEventListener('input', refreshSite);
    capacity.addEventListener('input', refreshSite);
    host.closest('form').addEventListener('submit', refreshSite);
    refreshSite();
})();
</script>
<?php else: ?>
<?php foreach($examFormat['headers']as$examIndex=>$examField): ?>
<label class="form-label"><?= htmlspecialchars($examDataKind === 'rooms' ? (['MaDiemThi'=>'Điểm thi (*)','MaPhongThi'=>'Mã phòng thi (*)','TenPhong'=>'Tên phòng thi (*)','SucChua'=>'Sức chứa (thí sinh/phòng) (*)'][$examField] ?? $examLabels[$examField]) : $examLabels[$examField]) ?></label>
<?php if($examField==='LoaiHoiDong'): ?><select class="form-control" name="LoaiHoiDong"><option value="CoiThi">Coi thi</option><option value="ChamThi">Chấm thi</option><option value="PhucKhao">Phúc khảo</option></select>
<?php elseif($examField==='BuoiThi'): ?><select class="form-control" name="BuoiThi"><option value="Sang">Sáng</option><option value="Chieu">Chiều</option></select>
<?php elseif($examField==='MaDiemThi' && $examDataKind!=='sites'): ?><select class="form-control" name="MaDiemThi"><?php foreach($sites as$examSite): ?><option value="<?= htmlspecialchars($examSite['MaDiemThi']) ?>"><?= htmlspecialchars($examSite['TenDiemThi']) ?></option><?php endforeach; ?></select>
<?php elseif($examField==='MaMonThi'): ?><select class="form-control" name="MaMonThi"><?php foreach($examSubjects as$examSubject): ?><option value="<?= htmlspecialchars($examSubject['MaMonThi']) ?>"><?= htmlspecialchars($examSubject['TenMonThi']) ?></option><?php endforeach; ?></select>
<?php else:
$examInputType=$examField==='NgayThi'?'date':(($examField==='ThoiGianBatDau'&&$examDataKind==='schedules')?'time':(in_array($examField,['ThoiGianBatDau','ThoiGianKetThuc'],true)?'datetime-local':(in_array($examField,['SoPhongThi','SucChua','ThoiLuongPhut'],true)?'number':'text')));
?>
<input class="form-control" type="<?= $examInputType ?>" name="<?= htmlspecialchars($examField) ?>" placeholder="<?= htmlspecialchars($examFormat['sample'][$examIndex]) ?>" required <?= $examInputType==='number'?'min="0" max="1000"':'' ?>>
<?php endif; ?>
<?php endforeach; ?>

<button class="btn btn-primary" type="submit">Xác nhận lưu</button>
<?php endif; ?>
</form></div></div>
<?php endif; ?>
