<div class="card">
    <div class="card-header">
        <div>
            <h3 class="card-title"><span class="ui-icon icon-file" aria-hidden="true"></span> Đơn đăng ký phúc khảo đã nộp</h3>
            <p class="text-muted">Danh sách chỉ gồm các đơn thuộc tài khoản thí sinh đang đăng nhập.</p>
        </div>
        <a class="btn btn-primary btn-sm" href="index.php?controller=thisinh&amp;action=appeal">Nộp đơn phúc khảo</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Mã môn</th>
                    <th>Môn thi</th>
                    <th>Ngày nộp</th>
                    <th>Điểm trước</th>
                    <th>Điểm sau</th>
                    <th>Trạng thái</th>
                    <th>Ghi chú</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($appeals)): ?>
                    <tr><td colspan="8" style="text-align:center;color:#64748b;padding:24px;">Bạn chưa nộp đơn đăng ký phúc khảo nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($appeals as $appeal):
                        $statusLabels = [
                            'ChoXuLy' => 'Chờ xử lý',
                            'DangCham' => 'Đang chấm lại',
                            'DaCoKetQua' => 'Đã có kết quả',
                            'TuChoi' => 'Từ chối'
                        ];
                        $status = $appeal['TrangThai'] ?? '';
                    ?>
                    <tr>
                        <td><code><?= htmlspecialchars($appeal['MaPhucKhao'] ?? '') ?></code></td>
                        <td><?= htmlspecialchars($appeal['MaMonThi'] ?? '') ?></td>
                        <td><strong><?= htmlspecialchars($appeal['TenMonThi'] ?? '') ?></strong></td>
                        <td><?= htmlspecialchars($appeal['NgayDangKy'] ?? '') ?></td>
                        <td><?= htmlspecialchars($appeal['DiemTruocPhucKhao'] ?? '') ?></td>
                        <td><?= htmlspecialchars($appeal['DiemSauPhucKhao'] ?? '—') ?></td>
                        <td><span class="badge <?= $status === 'DaCoKetQua' ? 'badge-success' : ($status === 'TuChoi' ? 'badge-danger' : 'badge-warning') ?>"><?= htmlspecialchars($statusLabels[$status] ?? $status) ?></span></td>
                        <td><?= htmlspecialchars($appeal['GhiChu'] ?? '') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
