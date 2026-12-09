<div class="grid-stats">
    <div class="stat-card">
        <div class="stat-icon"><span class="ui-icon icon-building" aria-hidden="true"></span></div>
        <div>
            <div class="stat-value"><?= $siteCount ?></div>
            <div class="stat-label">Điểm thi trên địa bàn</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><span class="ui-icon icon-clipboard" aria-hidden="true"></span></div>
        <div>
            <div class="stat-value"><?= $councilCount ?></div>
            <div class="stat-label">Hội đồng thi thành lập</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><span class="ui-icon icon-user" aria-hidden="true"></span></div>
        <div>
            <div class="stat-value"><?= $candidateCount ?></div>
            <div class="stat-label">Tổng thí sinh đăng ký</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><span class="ui-icon icon-award" aria-hidden="true"></span></div>
        <div>
            <div class="stat-value"><?= $admittedCount ?></div>
            <div class="stat-label">Thí sinh đã trúng tuyển</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-bolt" aria-hidden="true"></span> Thao Tác Nghiệp Vụ Trọng Tâm Tuyển Sinh</h3>
    </div>
    <div style="display: flex; gap: 16px; flex-wrap: wrap;">
        <a href="index.php?controller=sogddt&action=admission" class="btn btn-primary" style="padding: 12px 20px;">
            <span class="ui-icon icon-gear" aria-hidden="true"></span> Thuật Toán Xét Tuyển Tự Động (TH1, TH2, TH3)
        </a>
        <a href="index.php?controller=sogddt&action=phach" class="btn btn-outline" style="padding: 12px 20px;">
            <span class="ui-icon icon-file" aria-hidden="true"></span> Quản Lý Đánh Phách Bài Thi
        </a>
        <a href="index.php?controller=sogddt&action=councils" class="btn btn-outline" style="padding: 12px 20px;">
            <span class="ui-icon icon-clipboard" aria-hidden="true"></span> Điểm Thi & Hội Đồng Thi
        </a>
        <a href="index.php?controller=sogddt&action=statistics" class="btn btn-outline" style="padding: 12px 20px;">
            <span class="ui-icon icon-chart" aria-hidden="true"></span> Thống Kê Điểm Chuẩn & Báo Cáo
        </a>
    </div>
</div>

<?php if (!empty($demoStatus)): ?>
<div class="card" style="margin-top:16px; border-color:#c7d2fe; background:#f8fafc;">
    <div class="card-header" style="flex-wrap:wrap; gap:12px;">
        <h3 class="card-title"><span class="ui-icon icon-refresh" aria-hidden="true"></span> Chế Độ Demo — Reset Nghiệp Vụ Để Test Lại</h3>
        <span class="badge badge-info">Demo Mode</span>
    </div>
    <p style="color:#475569; margin-bottom:14px;">
        Hiện có <strong><?= (int)$demoStatus['results'] ?></strong> kết quả xét tuyển (<?= (int)$demoStatus['published'] ?> đã công bố),
        <strong><?= (int)$demoStatus['enrollments'] ?></strong> xác nhận nhập học,
        <strong><?= (int)$demoStatus['appeals'] ?></strong> đơn phúc khảo,
        <strong><?= (int)$demoStatus['ungradedPapers'] ?>/<?= (int)$demoStatus['totalPapers'] ?></strong> bài chưa nhập điểm.
    </p>
    <div style="display:flex; flex-wrap:wrap; gap:10px;">
        <form method="post" action="index.php?controller=sogddt&action=demoReset" onsubmit="return confirm('Reset các chức năng (xét tuyển, nhập học, phúc khảo, mở khóa môn) về trạng thái demo sạch để làm lại?')" style="margin:0;">
            <input type="hidden" name="reset_mode" value="workflow">
            <input type="hidden" name="return_to" value="index">
            <button type="submit" class="btn btn-primary">Reset chức năng để làm lại</button>
        </form>
        <form method="post" action="index.php?controller=sogddt&action=demoReset" onsubmit="return confirm('Reset toàn bộ điểm bài thi về chưa chấm và xóa kết quả để test từ đầu?')" style="margin:0;">
            <input type="hidden" name="reset_mode" value="grading_full">
            <input type="hidden" name="return_to" value="index">
            <button type="submit" class="btn btn-outline">Reset cả điểm thi về chưa chấm</button>
        </form>
    </div>
</div>
<?php endif; ?>
