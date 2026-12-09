<?php
if (empty($_SESSION['import_token'])) {
    $_SESSION['import_token'] = bin2hex(random_bytes(24));
}
?>
<button type="button" class="btn btn-outline btn-sm" style="margin-bottom:16px;" onclick="openModal('modalImportCandidates')"><span class="ui-icon icon-download" aria-hidden="true"></span> Nhập danh sách hồ sơ</button>
<div id="modalImportCandidates" class="modal-overlay <?= !empty($importResult) ? 'active' : '' ?>">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Nhập danh sách hồ sơ từ Excel</h4>
            <button type="button" class="modal-close" onclick="closeModal('modalImportCandidates')">&times;</button>
        </div>
    <p>Tải mẫu, thay các dòng minh họa bằng hồ sơ của bạn rồi tải lên. Nhận file .xlsx hoặc CSV UTF-8, tối đa 5 MB và 2000 dòng.</p>
    <a class="btn btn-outline" href="index.php?controller=<?= htmlspecialchars($importController) ?>&action=downloadCandidateTemplate"><span class="ui-icon icon-download" aria-hidden="true"></span> Tải mẫu Excel (.xlsx)</a>
    <form action="index.php?controller=<?= htmlspecialchars($importController) ?>&action=importCandidates" method="post" enctype="multipart/form-data" style="margin-top:16px;">
        <input type="hidden" name="import_token" value="<?= htmlspecialchars($_SESSION['import_token']) ?>">
        <label class="form-label" for="candidate-file">File danh sách hồ sơ</label>
        <input id="candidate-file" type="file" name="candidate_file" class="form-control" accept=".xlsx,.csv" required>
        <p>Giữ nguyên tiêu đề. Ngày sinh: YYYY-MM-DD; giới tính: Nam/Nu. CCCD, số điện thoại và số báo danh giữ dạng Text để không mất số 0 đầu.</p>
        <p><?php if ($importController === 'thpt'): ?>NV1–NV3 dùng mã trường THPT, không trùng trường và nhập liên tục từ NV1; có thể để trống cả ba. <?php endif; ?>Mỗi hồ sơ được tạo tài khoản bằng số báo danh, mật khẩu ban đầu 123. Chức năng này không tự xét trúng tuyển hoặc xác nhận nhập học.</p>
        <button class="btn btn-primary" type="submit">Tải lên &amp; nhập danh sách</button>
    </form>
<?php if (!empty($importResult)): ?>
<div>
    <p>Đã thêm <?= (int) $importResult['successCount'] ?> hồ sơ. Các dòng lỗi không được lưu; hồ sơ trùng không bị ghi đè.</p>
    <?php if (!empty($importResult['errors'])): ?>
    <table class="table"><thead><tr><th>Dòng Excel</th><th>Lý do</th></tr></thead><tbody>
    <?php foreach ($importResult['errors'] as $error): ?>
        <tr><td><?= (int) $error['line'] ?></td><td><?= htmlspecialchars($error['message']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
</div>
<?php endif; ?>
<details>
    <summary style="cursor:pointer;">Mã trường dùng trong file Excel</summary>
    <table class="table"><thead><tr><th>Mã trường</th><th>Tên trường</th><th>Loại</th></tr></thead><tbody>
    <?php foreach ($importSchools as $school): if (!in_array($school['LoaiDonVi'], ['THCS','THPT'], true)) continue; if ($importController === 'thcs' && $school['LoaiDonVi'] !== 'THCS') continue; ?>
        <tr><td><?= htmlspecialchars($school['MaDonVi']) ?></td><td><?= htmlspecialchars($school['TenDonVi']) ?></td><td><?= htmlspecialchars($school['LoaiDonVi']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
</details>
    </div>
</div>
