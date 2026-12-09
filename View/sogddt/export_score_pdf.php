<style>
@media print {
    .sidebar, .topbar, .no-print { display: none !important; }
    .main-wrapper { margin-left: 0 !important; padding: 0 !important; }
    .card { box-shadow: none !important; border: none !important; }
    body { background: #fff !important; }
}
</style>

<div class="card">
    <div class="no-print" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0;">
        <a href="index.php?controller=sogddt&action=statistics" class="btn btn-outline btn-sm">← Quay Lại Báo Cáo</a>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><span class="ui-icon icon-print" aria-hidden="true"></span> In / Lưu File PDF</button>
    </div>

    <div style="text-align: center; margin-bottom: 20px;">
        <div style="font-weight: 700; font-size: 14px; text-transform: uppercase;">Sở Giáo Dục và Đào Tạo</div>
        <h2 style="margin: 6px 0; font-size: 20px;">BÁO CÁO THỐNG KÊ ĐIỂM THI TUYỂN SINH VÀO LỚP 10</h2>
        <div style="font-size: 13px; color: #475569;">Ngày xuất báo cáo: <?= date('d/m/Y H:i') ?></div>
    </div>

    <?php $sum = $report['summary']; ?>
    <div style="display: flex; justify-content: space-around; background: #f8fafc; padding: 12px; border: 1px solid #cbd5e1; border-radius: 6px; margin-bottom: 20px; font-size: 14px;">
        <div>Tổng bài thi: <strong><?= $sum['total_papers'] ?></strong></div>
        <div>Điểm TB: <strong><?= number_format($sum['avg_score'], 2) ?></strong></div>
        <div>Cao nhất: <strong><?= number_format($sum['max_score'], 2) ?></strong></div>
        <div>Thấp nhất: <strong><?= number_format($sum['min_score'], 2) ?></strong></div>
        <div>Tỷ lệ đạt >= 5.0: <strong><?= $sum['above_avg_rate'] ?>%</strong></div>
    </div>

    <h4 style="margin-bottom: 8px;">1. Phổ Điểm</h4>
    <table class="table" style="margin-bottom: 20px;">
        <thead>
            <tr>
                <th>Khoảng Điểm</th>
                <th>Số Lượng Bài Thi</th>
                <th>Tỷ Lệ (%)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($report['distribution'] as $range => $cnt): ?>
            <tr>
                <td><?= htmlspecialchars($range) ?></td>
                <td><?= $cnt ?></td>
                <td><?= round(($cnt / $sum['total_papers']) * 100, 1) ?>%</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h4 style="margin-bottom: 8px;">2. Bảng Chi Tiết Điểm Thi</h4>
    <table class="table">
        <thead>
            <tr>
                <th>STT</th>
                <th>SBD</th>
                <th>Họ Tên Thí Sinh</th>
                <th>Trường THPT (NV1)</th>
                <th>Khu Vực</th>
                <th>Môn Thi</th>
                <th>Điểm Kết Luận</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($report['rows'] as $i => $r): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($r['SoBaoDanh'] ?? '') ?></td>
                <td><?= htmlspecialchars($r['HoTen'] ?? '') ?></td>
                <td><?= htmlspecialchars($r['TenTruongNV1'] ?? '—') ?></td>
                <td><?= htmlspecialchars($r['KhuVuc'] ?? '—') ?></td>
                <td><?= htmlspecialchars($r['TenMonThi']) ?></td>
                <td><strong><?= number_format($r['DiemSo'], 2) ?></strong></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
