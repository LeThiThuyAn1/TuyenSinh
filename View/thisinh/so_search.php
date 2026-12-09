<div class="card so-search-card">
    <div class="card-header so-search-header">
        <div>
            <h3 class="card-title">Tra cứu hồ sơ thí sinh</h3>
            <p class="so-search-description">Tìm kiếm hồ sơ theo mã thí sinh, họ tên, CCCD hoặc số báo danh. Sở GD&ĐT chỉ xem dữ liệu, không chỉnh sửa hồ sơ.</p>
        </div>
        <span class="badge badge-primary">Sở GD&ĐT</span>
    </div>
    <form method="get" action="index.php" class="so-search-form">
    <input type="hidden" name="controller" value="thisinh">
    <input type="hidden" name="action" value="soSearch">

    <div class="so-search-input-wrap">
        <label for="keyword">Thông tin thí sinh</label>
        <input
            id="keyword"
            name="keyword"
            value="<?= htmlspecialchars($keyword ?? '', ENT_QUOTES, 'UTF-8') ?>"
            placeholder="Nhập mã thí sinh, họ tên, CCCD hoặc SBD..."
            autocomplete="off"
        >
    </div>

    <div class="so-search-actions">
        <button class="btn btn-primary" type="submit">
            <span aria-hidden="true">⌕</span> Tra cứu
        </button>

        <a class="btn btn-outline"
           href="index.php?controller=thisinh&amp;action=soSearch">
            Làm mới
        </a>
    </div>
</form>
</div>
<div class="card">
    <div class="card-header"><h3 class="card-title">Danh sách hồ sơ</h3><span class="badge badge-success"><?= count($candidates ?? []) ?> hồ sơ</span></div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Mã thí sinh</th><th>Họ tên</th><th>Ngày sinh</th><th>CCCD</th><th>SBD</th><th>Trường THCS</th><th>Trạng thái hồ sơ</th><th></th></tr></thead><tbody>
    <?php if (empty($candidates)): ?><tr><td colspan="8" style="text-align:center;padding:22px;">Không tìm thấy hồ sơ thí sinh phù hợp.</td></tr>
    <?php else: foreach ($candidates as $candidate): ?><tr>
        <td><?= htmlspecialchars($candidate['MaThiSinh'] ?? '') ?></td><td><strong><?= htmlspecialchars($candidate['HoTen'] ?? '') ?></strong></td><td><?= !empty($candidate['NgaySinh']) ? date('d/m/Y', strtotime($candidate['NgaySinh'])) : '—' ?></td><td><?= htmlspecialchars($candidate['CCCD'] ?? '') ?></td><td><?= htmlspecialchars($candidate['SoBaoDanh'] ?? '') ?></td><td><?= htmlspecialchars($candidate['TenTruongTHCS'] ?? '') ?></td><td><?= htmlspecialchars($candidate['TrangThaiHoSo'] ?? 'Chưa có hồ sơ') ?></td>
        <td><a class="btn btn-primary btn-sm" href="index.php?controller=thisinh&action=soView&id=<?= urlencode($candidate['MaThiSinh']) ?>">Xem hồ sơ</a></td>
    </tr><?php endforeach; endif; ?>
    </tbody></table></div>
</div>
