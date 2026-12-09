<h3>Chào mừng, Quản trị viên!</h3>
<p style="margin-top:12px;">Chào mừng bạn đến với hệ thống tuyển sinh lớp 10. Chọn chức năng trên menu để bắt đầu.</p>

<?php if (!empty($demoStatus)): ?>
<div class="card" style="margin-top:20px; border-color:#c7d2fe; background:#f8fafc;">
    <div class="card-header" style="flex-wrap:wrap; gap:12px;">
        <h3 class="card-title"><span class="ui-icon icon-refresh" aria-hidden="true"></span> Chế Độ Demo &amp; Reset Dữ Liệu Kiểm Thử</h3>
        <span class="badge badge-info">Demo Mode</span>
    </div>
    <p style="color:#475569; margin-bottom:14px;">
        Trạng thái hiện tại:
        <strong><?= (int)$demoStatus['results'] ?></strong> kết quả xét tuyển
        (<strong><?= (int)$demoStatus['published'] ?></strong> đã công bố) ·
        <strong><?= (int)$demoStatus['enrollments'] ?></strong> xác nhận nhập học ·
        <strong><?= (int)$demoStatus['appeals'] ?></strong> đơn phúc khảo ·
        <strong><?= (int)$demoStatus['ungradedPapers'] ?>/<?= (int)$demoStatus['totalPapers'] ?></strong> bài chưa nhập điểm ·
        <strong><?= (int)$demoStatus['lockedSubjects'] ?></strong> môn đã khóa điểm.
    </p>
    <div style="display:flex; flex-wrap:wrap; gap:10px;">
        <form method="post" action="index.php?controller=admin&action=demoReset" onsubmit="return confirm('Reset toàn bộ kết quả xét tuyển, nhập học, phúc khảo, mở khóa môn thi và mở lại 5 thí sinh cuối để test chấm thi & xét tuyển từ đầu?')" style="margin:0;">
            <input type="hidden" name="reset_mode" value="workflow">
            <button type="submit" class="btn btn-primary">Reset chức năng để làm lại</button>
        </form>
        <form method="post" action="index.php?controller=admin&action=demoReset" onsubmit="return confirm('Xóa toàn bộ điểm bài thi (đưa tất cả bài thi về ChuaNhap) và kết quả để chấm lại từ đầu?')" style="margin:0;">
            <input type="hidden" name="reset_mode" value="grading_full">
            <button type="submit" class="btn btn-outline">Reset cả điểm thi về chưa chấm</button>
        </form>
        <form method="post" action="index.php?controller=admin&action=demoReset" onsubmit="return confirm('Nạp lại toàn bộ file database/tuyensinh10_xampp.sql rồi đưa về trạng thái demo ban đầu? Mọi dữ liệu thêm/sửa sẽ về mặc định.')" style="margin:0;">
            <input type="hidden" name="reset_mode" value="full_restore">
            <button type="submit" class="btn btn-danger">Khôi phục toàn bộ CSDL Demo gốc</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($demoAccounts)): ?>
<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-key" aria-hidden="true"></span> Danh Sách Tài Khoản Demo Để Test</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr><th>STT</th><th>Vai trò</th><th>Tên đăng nhập</th><th>Mật khẩu mặc định</th></tr>
            </thead>
            <tbody>
                <?php foreach ($demoAccounts as $idx => $acc): ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td><?= htmlspecialchars($acc['label']) ?></td>
                    <td><code><?= htmlspecialchars($acc['username']) ?></code></td>
                    <td><code><?= htmlspecialchars($acc['password']) ?></code></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
