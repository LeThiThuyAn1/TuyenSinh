<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-file" aria-hidden="true"></span> Quản Lý Phách Bài Thi</h3>
    </div>

    <!-- BƯỚC 2 & 3: DANH SÁCH ĐIỂM THI CỦA KỲ TUYỂN SINH HIỆN TẠI -->
    <div style="margin-bottom: 20px;">
        <h4 style="font-size: 15px; margin-bottom: 10px; color: #1e293b;">1. Chọn Điểm Thi Cần Xử Lý Phách</h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px;">
            <?php foreach ($sites as $site): 
                $isActive = ($selectedSite === $site['MaDiemThi']);
            ?>
            <a href="index.php?controller=sogddt&action=phach&diem_thi=<?= urlencode($site['MaDiemThi']) ?>"
               style="display: block; text-decoration: none; padding: 14px; border-radius: 8px; border: 2px solid <?= $isActive ? 'var(--primary)' : '#e2e8f0' ?>; background: <?= $isActive ? '#eff6ff' : '#fff' ?>; color: inherit;">
                <div style="font-weight: 700; font-size: 15px; color: var(--primary); margin-bottom: 4px;">
                    <span class="ui-icon icon-school" aria-hidden="true"></span> <?= htmlspecialchars($site['TenDiemThi']) ?>
                </div>
                <div style="font-size: 13px; color: #64748b; margin-bottom: 6px;">
                    <?= htmlspecialchars($site['DiaDiem']) ?>
                </div>
                <div style="font-size: 12px; color: #334155;">
                    Số phòng thi: <strong><?= intval($site['SoPhongThucTe']) ?></strong> |
                    Thí sinh dự thi: <strong><?= intval($site['TongThiSinh']) ?></strong>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($lastPhachResult): ?>
    <!-- BƯỚC 15: HIỂN THỊ THÔNG BÁO THÀNH CÔNG KÈM DANH SÁCH MÃ PHÁCH VỪA TẠO -->
    <div class="alert alert-success" style="position: static; margin-bottom: 20px;">
        <div style="font-weight: 700; margin-bottom: 8px;">
            <span class="ui-icon icon-check" aria-hidden="true"></span> Cấp số phách thành công cho môn <?= htmlspecialchars($lastPhachResult['mon_thi']) ?> (<?= count($lastPhachResult['codes']) ?> mã phách vừa tạo):
        </div>
        <div style="display: flex; flex-wrap: wrap; gap: 6px;">
            <?php foreach ($lastPhachResult['codes'] as $code): ?>
                <span class="badge badge-primary" style="font-family: monospace; font-size: 13px;"><?= htmlspecialchars($code) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($siteInfo): ?>
    <!-- BƯỚC 4, 5, 6: DANH SÁCH MÔN THI TẠI ĐIỂM THI ĐÃ CHỌN -->
    <div style="border-top: 1px solid #e2e8f0; padding-top: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
            <h4 style="font-size: 15px; margin: 0; color: #1e293b;">
                2. Danh Sách Môn Thi Tại: <span style="color: var(--primary);"><?= htmlspecialchars($siteInfo['TenDiemThi']) ?></span>
            </h4>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="button" class="btn btn-outline btn-sm" onclick="openModal('modalPrintSelect')">
                    <span class="ui-icon icon-print" aria-hidden="true"></span> In Danh Sách Phách
                </button>
            </div>
        </div>

        <?php
        // Kiểm tra thông báo Exception 5.1 hoặc 9.1 nếu người dùng vừa chọn 1 môn thi cụ thể
        $selectedSubInfo = null;
        if ($selectedSubject !== '') {
            foreach ($subjects as $sub) {
                if ($sub['MaMonThi'] === $selectedSubject) {
                    $selectedSubInfo = $sub;
                    break;
                }
            }
        }
        ?>

        <?php if ($selectedSubInfo && $selectedSubInfo['TrangThaiPhach'] === 'DaCapPhach'): ?>
        <!-- Exception 5.1: Môn đã được cấp phách -->
        <div class="alert alert-info" style="position: static; margin-bottom: 16px;">
            ℹ️ <strong>Thông báo:</strong> Tất cả bài thi của môn <strong><?= htmlspecialchars($selectedSubInfo['TenMonThi']) ?></strong> đã được cấp mã phách. Nút "Cấp số phách" đã được khóa.
        </div>
        <?php elseif ($selectedSubInfo && !$selectedSubInfo['IsMatch']): ?>
        <!-- Exception 9.1: Sai lệch số lượng bài thi -->
        <div class="alert alert-danger" style="position: static; margin-bottom: 16px;">
            <span class="ui-icon icon-warning" aria-hidden="true"></span> <strong>Cảnh báo sai lệch dữ liệu:</strong> Môn <strong><?= htmlspecialchars($selectedSubInfo['TenMonThi']) ?></strong> có số lượng bài thi thực tế (<?= $selectedSubInfo['SoBaiThiThucTe'] ?>) không khớp với danh sách thí sinh dự thi của tất cả phòng thi (<?= $selectedSubInfo['TongThiSinh'] ?>). Nút "Cấp số phách" đã bị khóa.
        </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mã Môn</th>
                        <th>Tên Môn Thi</th>
                        <th>Số Phòng Thi</th>
                        <th>Thí Sinh Dự Thi</th>
                        <th>Bài Thi Thực Tế</th>
                        <th>Trạng Thái Phách</th>
                        <th>Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subjects as $sub): 
                        $isDone = ($sub['TrangThaiPhach'] === 'DaCapPhach');
                        $isMatch = $sub['IsMatch'];
                        $canAssign = (!$isDone && $isMatch);
                    ?>
                    <tr style="<?= $selectedSubject === $sub['MaMonThi'] ? 'background: #f0f9ff;' : '' ?>">
                        <td><code><?= htmlspecialchars($sub['MaMonThi']) ?></code></td>
                        <td>
                            <a href="index.php?controller=sogddt&action=phach&diem_thi=<?= urlencode($selectedSite) ?>&mon_thi=<?= urlencode($sub['MaMonThi']) ?>" style="font-weight: 700; color: #0f172a; text-decoration: none;">
                                <?= htmlspecialchars($sub['TenMonThi']) ?>
                            </a>
                        </td>
                        <td><?= $sub['SoPhongThi'] ?> phòng</td>
                        <td><strong><?= $sub['TongThiSinh'] ?></strong> thí sinh</td>
                        <td>
                            <strong style="color: <?= $isMatch ? 'var(--success)' : 'var(--danger)' ?>;">
                                <?= $sub['SoBaiThiThucTe'] ?>
                            </strong> bài
                            <?php if (!$isMatch && !$isDone): ?>
                                <span class="badge badge-danger" style="margin-left: 4px;">Sai lệch</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isDone): ?>
                                <span class="badge badge-success">Đã cấp phách</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Chưa cấp phách</span>
                            <?php endif; ?>
                        </td>
                        <td style="display: flex; gap: 8px; flex-wrap: wrap;">
                            <?php if ($canAssign): ?>
                                <button type="button" class="btn btn-primary btn-sm"
                                        onclick="openAssignPhachModal('<?= htmlspecialchars($selectedSite, ENT_QUOTES) ?>', '<?= htmlspecialchars($siteInfo['TenDiemThi'], ENT_QUOTES) ?>', '<?= htmlspecialchars($sub['MaMonThi'], ENT_QUOTES) ?>', '<?= htmlspecialchars($sub['TenMonThi'], ENT_QUOTES) ?>', <?= intval($sub['SoPhongThi']) ?>, <?= intval($sub['SoBaiThiThucTe']) ?>)">
                                    <span class="ui-icon icon-lock" aria-hidden="true"></span> Cấp Số Phách
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn btn-outline btn-sm" disabled title="<?= $isDone ? 'Tất cả bài thi của môn này đã được cấp mã phách' : 'Sai lệch số lượng bài thi' ?>" style="opacity: 0.5; cursor: not-allowed;">
                                    <span class="ui-icon icon-lock" aria-hidden="true"></span> Cấp Số Phách
                                </button>
                            <?php endif; ?>

                            <?php if ($isDone): ?>
                                <a href="index.php?controller=sogddt&action=printPhach&diem_thi=<?= urlencode($selectedSite) ?>&mon_thi=<?= urlencode($sub['MaMonThi']) ?>" class="btn btn-success btn-sm">
                                    <span class="ui-icon icon-print" aria-hidden="true"></span> In Danh Sách Phách
                                </a>
                            <?php else: ?>
                                <button type="button" class="btn btn-outline btn-sm" disabled style="opacity: 0.5; cursor: not-allowed;">
                                    <span class="ui-icon icon-print" aria-hidden="true"></span> In Danh Sách Phách
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php else: ?>
        <div class="alert alert-info" style="position: static;">
            ℹ️ Vui lòng chọn một <strong>Điểm thi</strong> ở trên để xem danh sách môn thi và thực hiện cấp số phách / in danh sách phách.
        </div>
    <?php endif; ?>
</div>

<!-- MODAL XÁC NHẬN CẤP SỐ PHÁCH (Bước 10 & 11) -->
<div id="modalAssignPhach" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4><span class="ui-icon icon-lock" aria-hidden="true"></span> Xác Nhận Cấp Số Phách</h4>
            <button type="button" class="modal-close" onclick="requestCancelAssignPhach()">&times;</button>
        </div>
        <form action="index.php?controller=sogddt&action=assignPhach" method="POST">
            <input type="hidden" name="diem_thi" id="phach_diem_thi">
            <input type="hidden" name="mon_thi" id="phach_mon_thi">

            <div style="background: #f8fafc; padding: 14px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 16px; line-height: 1.8;">
                <div><strong>Điểm thi:</strong> <span id="phach_ten_diem_thi"></span></div>
                <div><strong>Môn thi:</strong> <span id="phach_ten_mon_thi" style="color: var(--primary); font-weight: 700;"></span></div>
                <div><strong>Số phòng thi:</strong> <span id="phach_so_phong"></span> phòng</div>
                <div><strong>Tổng số bài thi:</strong> <span id="phach_tong_bai" style="color: var(--success); font-weight: 700;"></span> bài</div>
            </div>

            <p style="font-size: 13px; color: #475569; margin-bottom: 16px;">
                Hệ thống sẽ tự động sinh mã phách ngẫu nhiên, duy nhất và bảo mật cho từng bài thi, đồng thời ghi nhận lịch sử người thực hiện vào nhật ký hệ thống.
            </p>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="requestCancelAssignPhach()">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary">Xác nhận</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL CHỌN MÔN IN DANH SÁCH PHÁCH (Alternative flow 4.1) -->
<div id="modalPrintSelect" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4><span class="ui-icon icon-print" aria-hidden="true"></span> In Danh Sách Phách Để Chấm Thi</h4>
            <button type="button" class="modal-close" onclick="closeModal('modalPrintSelect')">&times;</button>
        </div>
        <?php
        $assignedSubjects = array_filter($subjects, fn($s) => $s['TrangThaiPhach'] === 'DaCapPhach');
        ?>
        <?php if (empty($assignedSubjects)): ?>
            <p style="color: #64748b;">Chưa có môn thi nào được cấp mã phách tại điểm thi này.</p>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalPrintSelect')">Đóng</button>
            </div>
        <?php else: ?>
            <p style="font-size: 14px; margin-bottom: 12px;">Chọn môn thi đã được cấp mã phách để in phiếu bàn giao bài thi (ẩn toàn bộ họ tên và SBD):</p>
            <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 16px;">
                <?php foreach ($assignedSubjects as $as): ?>
                <a href="index.php?controller=sogddt&action=printPhach&diem_thi=<?= urlencode($selectedSite) ?>&mon_thi=<?= urlencode($as['MaMonThi']) ?>"
                   class="btn btn-outline" style="justify-content: space-between; display: flex;">
                    <span><strong><?= htmlspecialchars($as['TenMonThi']) ?></strong> (<?= $as['SoBaiThiThucTe'] ?> bài thi)</span>
                    <span>In phiếu bàn giao →</span>
                </a>
                <?php endforeach; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalPrintSelect')">Đóng</button>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function openAssignPhachModal(diemThiId, tenDiemThi, monThiId, tenMonThi, soPhong, tongBai) {
    document.getElementById('phach_diem_thi').value = diemThiId;
    document.getElementById('phach_mon_thi').value = monThiId;
    document.getElementById('phach_ten_diem_thi').textContent = tenDiemThi;
    document.getElementById('phach_ten_mon_thi').textContent = tenMonThi;
    document.getElementById('phach_so_phong').textContent = soPhong;
    document.getElementById('phach_tong_bai').textContent = tongBai;
    openModal('modalAssignPhach');
}

function requestCancelAssignPhach() {
    // Exception 11.1: Sở GD&ĐT hủy cấp số phách
    if (confirm('Bạn có chắc chắn muốn hủy thao tác cấp số phách?')) {
        closeModal('modalAssignPhach');
    }
}
</script>
