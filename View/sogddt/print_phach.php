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
        <a href="index.php?controller=sogddt&action=phach&diem_thi=<?= urlencode($siteInfo['MaDiemThi'] ?? '') ?>&mon_thi=<?= urlencode($monThi) ?>" class="btn btn-outline btn-sm">
            ← Quay Lại Quản Lý Phách
        </a>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
            <span class="ui-icon icon-print" aria-hidden="true"></span> Xác Nhận In Phiếu Bàn Giao
        </button>
    </div>

    <div style="text-align: center; margin-bottom: 20px;">
        <div style="font-weight: 700; font-size: 13px; text-transform: uppercase;">Sở Giáo Dục và Đào Tạo</div>
        <h2 style="margin: 6px 0; font-size: 20px;">PHIẾU BÀN GIAO BÀI THI (DANH SÁCH PHÁCH)</h2>
        <div style="font-size: 14px; color: #334155;">
            Điểm thi: <strong><?= htmlspecialchars($siteInfo['TenDiemThi'] ?? '') ?></strong> |
            Môn thi: <strong><?= htmlspecialchars($tenMonThi) ?></strong> |
            Tổng số bài: <strong><?= count($handoverList) ?></strong>
        </div>
        <div style="font-size: 12px; color: #64748b; margin-top: 4px;">
            (Bảo mật: Đã ẩn toàn bộ họ tên và số báo danh của thí sinh)
        </div>
    </div>

    <!-- BIỂU MẪU CHỈ GỒM: SỐ THỨ TỰ, MÃ PHÁCH, MÔN THI -->
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 80px;">Số Thứ Tự</th>
                    <th>Mã Phách</th>
                    <th>Môn Thi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($handoverList as $idx => $item): ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td><strong style="font-family: monospace; font-size: 15px; color: var(--primary);"><?= htmlspecialchars($item['MaPhach']) ?></strong></td>
                    <td><?= htmlspecialchars($item['TenMonThi']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
