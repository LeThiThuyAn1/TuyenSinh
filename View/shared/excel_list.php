<?php
require_once("Model/mNhapExcel.php");
$pNhapExcel=new MNhapExcel();
$excelFormat=$pNhapExcel->formats()[$excelKind];
if (in_array($_SESSION['user']['VaiTro'] ?? '',$excelFormat['roles'],true)):
if (empty($_SESSION['excel_token'])) $_SESSION['excel_token']=bin2hex(random_bytes(24));
$excelResult=$_SESSION['excel_result_'.$excelKind] ?? null;
unset($_SESSION['excel_result_'.$excelKind]);
$excelUpdates=in_array($excelKind,['scores','appeals','wishes','supplementary'],true);
?>
<button type="button" class="btn btn-outline btn-sm" style="margin-bottom:16px;" onclick="openModal('modalExcel-<?= htmlspecialchars($excelKind) ?>')"><span class="ui-icon icon-download" aria-hidden="true"></span> Nhập danh sách <?= htmlspecialchars($excelFormat['title']) ?></button>
<div id="modalExcel-<?= htmlspecialchars($excelKind) ?>" class="modal-overlay <?= $excelResult ? 'active' : '' ?>">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Nhập danh sách <?= htmlspecialchars($excelFormat['title']) ?></h4>
            <button type="button" class="modal-close" onclick="closeModal('modalExcel-<?= htmlspecialchars($excelKind) ?>')">&times;</button>
        </div>
    <p style="margin-top:12px;">Tải mẫu, thay dòng minh họa bằng dữ liệu cần nhập rồi tải file .xlsx hoặc CSV UTF-8. Giữ nguyên tiêu đề; tối đa 5 MB và 2000 dòng mỗi lần.</p>
    <a class="btn btn-outline btn-sm" href="index.php?controller=excel&action=downloadTemplate&kind=<?= htmlspecialchars($excelKind) ?>"><span class="ui-icon icon-download" aria-hidden="true"></span> Tải mẫu Excel (.xlsx)</a>
    <p>Các cột: <code><?= htmlspecialchars(implode(', ',$excelFormat['headers'])) ?></code>.</p>
    <?php if ($excelKind==='councils'): ?><p>Loại hội đồng: CoiThi, ChamThi, PhucKhao. Thời gian: YYYY-MM-DD HH:MM:SS.</p><?php endif; ?>
    <?php if ($excelKind==='schedules'): ?><p>Ngày: YYYY-MM-DD; buổi: Sang/Chieu; giờ: HH:MM:SS; thời lượng tính bằng phút.</p><?php endif; ?>
    <?php if ($excelKind==='quotas'): ?><p>Loại diện: Thuong, TuyenThang, Chuyen. Trường/năm/loại diện đã có chỉ tiêu sẽ báo trùng; dùng nút Chỉnh sửa để thay đổi.</p><?php endif; ?>
    <?php if ($excelKind==='proctors'): ?><p>Vai trò: GiamThi_1, GiamThi_2, GiamSat. Dùng mã cán bộ, phòng và lịch thi có trong hệ thống.</p><?php endif; ?>
    <?php if ($excelKind==='scores'): ?><p>Chỉ dùng mã phách đã cấp; điểm từ 0 đến 10, có thể bỏ trống vòng 3. Môn đã khóa sẽ không nhập được.</p><?php endif; ?>
    <?php if ($excelKind==='appeals'): ?><p>Chỉ nhập kết quả cho đơn phúc khảo đang chờ xử lý hoặc đang chấm. Điểm mới từ 0 đến 10.</p><?php endif; ?>
    <?php if ($excelKind==='wishes'): ?><p>Nhập bằng SBD; NV liên tục từ NV1, không trùng trường. Không thay nguyện vọng của thí sinh đã có kết quả xét tuyển.</p><?php endif; ?>
    <?php if ($excelKind==='supplementary'): ?><p>Chỉ tiếp nhận thí sinh chưa trúng tuyển vào trường còn chỉ tiêu. Số báo danh giữ dạng Text.</p><?php endif; ?>
    <form action="index.php?controller=excel&action=upload&kind=<?= htmlspecialchars($excelKind) ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="excel_token" value="<?= htmlspecialchars($_SESSION['excel_token']) ?>">
        <label class="form-label" for="excel-file-<?= htmlspecialchars($excelKind) ?>">Chọn file danh sách</label>
        <input id="excel-file-<?= htmlspecialchars($excelKind) ?>" class="form-control" type="file" name="list_file" accept=".xlsx,.csv" required>
        <?php if ($excelUpdates): ?><p>Thao tác sẽ cập nhật các bản ghi hợp lệ theo từng dòng trong file.</p><?php endif; ?>
        <button class="btn btn-primary" type="submit" style="margin-top:12px;">Tải lên &amp; nhập danh sách</button>
    </form>
    <?php if ($excelResult): ?>
        <p>Thành công: <?= (int)$excelResult['successCount'] ?> dòng. Lỗi: <?= count($excelResult['errors']) ?> dòng.</p>
        <?php if ($excelResult['errors']): ?>
        <div class="table-responsive"><table class="table"><thead><tr><th>Dòng Excel</th><th>Lý do</th></tr></thead><tbody>
        <?php foreach ($excelResult['errors'] as $excelError): ?>
        <tr><td><?= (int)$excelError['line'] ?></td><td><?= htmlspecialchars($excelError['message']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php endif; ?>
    <?php endif; ?>
    </div>
</div>
<?php endif; ?>
