<?php
$periodStatuses = ['ChuaMo' => 'Chưa mở', 'DangMo' => 'Đang mở', 'DaDong' => 'Đã đóng'];
$cycleStatuses = ['ChuaBatDau' => 'Chưa bắt đầu', 'DangDienRa' => 'Đang diễn ra', 'DaKetThuc' => 'Đã kết thúc'];
?>
<?php
$tab = $_GET['tab'] ?? 'periods';
$showSchedules = $tab === 'schedules';
$nowSchedule = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i:s');
$baseUrl = 'index.php?controller=sogddt&action=periods';
?>
<style>
.period-tabs { display:flex; gap:24px; border-bottom:1px solid #e5e7eb; margin-bottom:20px; }
.period-tabs a { padding:12px 0; color:#64748b; text-decoration:none; font-weight:600; }
.period-tabs a.active { border-bottom:3px solid #5144d5; color:#5144d5; }
.period-save { min-height:36px; padding:7px 18px; }
.schedule-toolbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.schedule-toolbar > .btn { margin-bottom:0 !important; min-height:40px; padding:9px 14px; }
.schedule-field { margin-bottom:16px; }
.schedule-footer { display:flex; justify-content:flex-end; gap:10px; border-top:1px solid #e5e7eb; padding-top:16px; margin-top:20px; }
.schedule-action { background:none; border:0; cursor:pointer; color:#5144d5; font:inherit; padding:4px 6px; white-space:nowrap; }
.schedule-action.delete { color:#b91c1c; }
</style>
<?php if (empty($cycles)): ?>
    <div class="card">Chưa có thông tin kỳ tuyển sinh.</div>
<?php endif; ?>

<?php foreach ($cycles as $cycle): ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Thông tin kỳ tuyển sinh</h3>
            <span class="badge <?= $cycle['TrangThai'] === 'DangDienRa' ? 'badge-success' : 'badge-info' ?>">
                <?= htmlspecialchars($cycleStatuses[$cycle['TrangThai']] ?? $cycle['TrangThai'] ?? '') ?>
            </span>
        </div>
        <strong><?= htmlspecialchars($cycle['TenKy']) ?></strong>
        <p style="margin-top:8px;color:#64748b;">Mã kỳ: <?= htmlspecialchars($cycle['MaKy']) ?> &nbsp; | &nbsp; Năm tuyển sinh: <?= (int)$cycle['NamTuyenSinh'] ?></p>
    </div>

<?php endforeach; ?>
<div class="card">
    <div class="period-tabs">
        <a href="<?= $baseUrl ?>" class="<?= !$showSchedules ? 'active' : '' ?>">Thời hạn tuyển sinh</a>
        <a href="<?= $baseUrl ?>&amp;tab=schedules" class="<?= $showSchedules ? 'active' : '' ?>">Lịch thi</a>
    </div>
<?php if (!$showSchedules): ?>
<?php foreach ($cycles as $cycle): ?>
        <div class="card-header">
            <h3 class="card-title">Thời hạn tuyển sinh</h3>
        </div>
        <p style="color:#64748b;margin-bottom:16px;">Thiết lập thời gian và trạng thái từng đợt. Xét tuyển bổ sung cần mở đợt bổ sung và kết thúc thời hạn nhập học chính thức.</p>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Đợt / Thời hạn</th>
                        <th>Ngày bắt đầu</th>
                        <th>Ngày kết thúc</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $hasPeriods = false; ?>
                    <?php foreach ($periods as $i => $period): ?>
                        <?php
                        if ($period['MaKy'] !== $cycle['MaKy']) {
                            continue;
                        }
                        ?>
                        <?php $hasPeriods = true; $formId = 'period-' . $i; ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($period['TenDot']) ?></strong></td>
                            <td><input class="form-control" type="date" name="start" form="<?= $formId ?>" aria-label="Ngày bắt đầu" value="<?= htmlspecialchars($period['NgayBatDau']) ?>" required></td>
                            <td><input class="form-control" type="date" name="end" form="<?= $formId ?>" aria-label="Ngày kết thúc" value="<?= htmlspecialchars($period['NgayKetThuc']) ?>" required></td>
                            <td>
                                <select class="form-control" name="status" form="<?= $formId ?>" aria-label="Trạng thái">
                                    <?php foreach ($periodStatuses as $value => $label): ?>
                                        <option value="<?= $value ?>" <?= $period['TrangThai'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <form id="<?= $formId ?>" method="post" action="index.php?controller=sogddt&action=updatePeriod">
                                    <input type="hidden" name="period_id" value="<?= htmlspecialchars($period['MaDot']) ?>">
                                    <button class="btn btn-primary btn-sm period-save" type="submit">Lưu</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$hasPeriods): ?>
                        <tr><td colspan="5">Chưa có đợt hoặc thời hạn tuyển sinh.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
<?php endforeach; ?>
<?php else: ?>
    <div class="card-header" style="flex-wrap:wrap;gap:12px">
        <h3 class="card-title">Danh sách lịch thi</h3>
        <div class="schedule-toolbar">
            <?php $excelKind = 'schedules'; require('View/shared/excel_list.php'); ?>
            <button class="btn btn-primary" type="button" onclick="openModal('modalScheduleNew')">+ Thêm lịch thi</button>
        </div>
    </div>
    <p style="color:#64748b;margin-bottom:16px;">Lịch thi chung phục vụ phân công coi thi. Lịch chưa bắt đầu có thể chỉnh sửa. Lịch đã có phân công không được xóa.</p>
    <div class="table-responsive"><table class="table">
        <thead><tr><th>Mã lịch thi</th><th>Môn thi</th><th>Ngày thi</th><th>Buổi</th><th>Bắt đầu</th><th>Thời lượng</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($schedules as $i => $schedule): ?>
            <tr>
                <td><?= htmlspecialchars($schedule['MaLichThi']) ?></td>
                <td><?= htmlspecialchars($schedule['TenMonThi']) ?></td>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($schedule['NgayThi']))) ?></td>
                <td><?= $schedule['BuoiThi'] === 'Sang' ? 'Sáng' : 'Chiều' ?></td>
                <td><?= htmlspecialchars(substr($schedule['ThoiGianBatDau'], 0, 5)) ?></td>
                <td><?= (int)$schedule['ThoiLuongPhut'] ?> phút</td>
                <td style="white-space:nowrap">
                    <?php $started = $schedule['NgayThi'].' '.$schedule['ThoiGianBatDau'] <= $nowSchedule; ?>
                    <?php $used = in_array($schedule['MaLichThi'], $usedSchedules, true); ?>
                    <?php if ($started): ?>
                        <span style="color:#64748b">Đã bắt đầu thi</span>
                    <?php else: ?>
                        <button type="button" class="schedule-action" onclick="openModal('modalSchedule<?= $i ?>')">Chỉnh sửa</button>
                        <?php if ($used): ?>
                            <button type="button" class="schedule-action" style="color:#9ca3af;cursor:not-allowed" disabled title="Lịch đã có phân công">Xóa</button>
                        <?php else: ?>
                            <button type="button" class="schedule-action delete" onclick="openModal('modalDeleteSchedule<?= $i ?>')">Xóa</button>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($schedules)): ?><tr><td colspan="7">Chưa có lịch thi.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <p style="color:#64748b;font-size:13px;margin-top:12px">Tổng <?= count($schedules) ?> lịch thi</p>
    <?php
    $scheduleForms = ['New' => ['MaLichThi'=>'','MaMonThi'=>'','NgayThi'=>'','BuoiThi'=>'','ThoiGianBatDau'=>'','ThoiLuongPhut'=>'']];
    foreach ($schedules as $i => $schedule) {
        if ($schedule['NgayThi'].' '.$schedule['ThoiGianBatDau'] > $nowSchedule) $scheduleForms[$i] = $schedule;
    }
    foreach ($scheduleForms as $i => $schedule):
        $isNew = $i === 'New';
        $used = !$isNew && in_array($schedule['MaLichThi'], $usedSchedules, true);
        $modalId = 'modalSchedule'.$i;
    ?>
    <div id="<?= $modalId ?>" class="modal-overlay"><div class="modal-content">
        <div class="modal-header"><h4><?= $isNew ? 'Thêm lịch thi' : 'Chỉnh sửa lịch thi' ?></h4><button class="modal-close" type="button" onclick="closeModal('<?= $modalId ?>')">&times;</button></div>
        <form method="post" action="index.php?controller=sogddt&action=saveSchedule" style="margin-top:16px">
            <input type="hidden" name="mode" value="<?= $isNew ? 'new' : 'edit' ?>">
            <div class="schedule-field"><label class="form-label">Mã lịch thi</label><input class="form-control" name="MaLichThi" maxlength="50" value="<?= htmlspecialchars($schedule['MaLichThi']) ?>" <?= $isNew ? '' : 'readonly' ?> required></div>
            <div class="schedule-field"><label class="form-label">Môn thi</label><select name="MaMonThi" class="form-control" <?= $used ? 'disabled' : '' ?> required><option value="">Chọn môn thi</option><?php foreach ($subjects as $subject): ?><option value="<?= htmlspecialchars($subject['MaMonThi']) ?>" <?= $subject['MaMonThi'] === $schedule['MaMonThi'] ? 'selected' : '' ?>><?= htmlspecialchars($subject['TenMonThi']) ?></option><?php endforeach; ?></select><?php if ($used): ?><input type="hidden" name="MaMonThi" value="<?= htmlspecialchars($schedule['MaMonThi']) ?>"><?php endif; ?></div>
            <div class="schedule-field"><label class="form-label">Ngày thi</label><input type="date" class="form-control" name="NgayThi" value="<?= htmlspecialchars($schedule['NgayThi']) ?>" required></div>
            <div class="schedule-field"><label class="form-label">Buổi thi</label><select class="form-control" name="BuoiThi" required><option value="">Chọn buổi thi</option><option value="Sang" <?= $schedule['BuoiThi'] === 'Sang' ? 'selected' : '' ?>>Sáng</option><option value="Chieu" <?= $schedule['BuoiThi'] === 'Chieu' ? 'selected' : '' ?>>Chiều</option></select></div>
            <div class="schedule-field"><label class="form-label">Thời gian bắt đầu</label><input class="form-control" type="time" name="ThoiGianBatDau" value="<?= htmlspecialchars(substr($schedule['ThoiGianBatDau'],0,5)) ?>" required></div>
            <div class="schedule-field"><label class="form-label">Thời lượng (phút)</label><input class="form-control" type="number" name="ThoiLuongPhut" min="1" max="360" value="<?= htmlspecialchars((string)$schedule['ThoiLuongPhut']) ?>" required></div>
            <?php if ($used): ?>
                <p style="color:#64748b;margin-bottom:12px">Lịch đã có phân công. Hệ thống sẽ kiểm tra lại các phân công trước khi lưu; nếu hợp lệ, lịch mới sẽ được áp dụng cho các phân công hiện có.</p>
                <div class="schedule-field"><label class="form-label">Lý do điều chỉnh (*)</label><textarea class="form-control" name="LyDo" required maxlength="500" rows="3"></textarea></div>
            <?php endif; ?>
            <div class="schedule-footer"><button type="button" class="btn btn-outline" onclick="closeModal('<?= $modalId ?>')">Hủy bỏ</button><button type="submit" class="btn btn-primary">Lưu</button></div>
        </form>
    </div></div>
    <?php if (!$isNew && !$used): ?>
    <div id="modalDeleteSchedule<?= $i ?>" class="modal-overlay"><div class="modal-content">
        <div class="modal-header"><h4>Xóa lịch thi</h4><button class="modal-close" type="button" onclick="closeModal('modalDeleteSchedule<?= $i ?>')">&times;</button></div>
        <p style="margin-top:16px">Bạn có chắc chắn muốn xóa lịch thi <?= htmlspecialchars($schedule['MaLichThi']) ?>?</p>
        <form method="post" action="index.php?controller=sogddt&action=deleteSchedule">
            <input type="hidden" name="MaLichThi" value="<?= htmlspecialchars($schedule['MaLichThi']) ?>">
            <div class="schedule-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalDeleteSchedule<?= $i ?>')">Hủy bỏ</button><button type="submit" class="btn btn-danger">Xác nhận xóa</button></div>
        </form>
    </div></div>
    <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>
</div>
