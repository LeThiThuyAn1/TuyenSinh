<style>
    .appeal-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 14px;
        margin-bottom: 16px;
    }
    .appeal-stat.card {
        margin: 0;
        padding: 16px 20px;
        min-width: 0;
    }
    .appeal-stat-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        color: #64748b;
        font-size: 14px;
        font-weight: 600;
    }
    .appeal-stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        border-radius: 10px;
        font-size: 22px;
    }
    .appeal-stat-number {
        margin: 0 0 4px;
        font-size: 32px;
        font-weight: 700;
        line-height: 1.2;
    }
    .appeal-stat-caption {
        color: #64748b;
        font-size: 12px;
        margin: 0;
    }
</style>
<div class="appeal-stats">
    <div class="card appeal-stat">
        <div class="appeal-stat-heading">
            <span>Tổng số đơn</span>
            <span class="appeal-stat-icon" style="background:#eeecfc;color:#5144d5;">
                <span class="ui-icon icon-file" aria-hidden="true"></span>
            </span>
        </div>
        <h3 class="appeal-stat-number" style="color:#5144d5;"><?= $totalAppeals ?></h3>
        <p class="appeal-stat-caption">Tất cả đơn, kể cả đơn bị từ chối</p>
    </div>
    <div class="card appeal-stat">
        <div class="appeal-stat-heading">
            <span>Chờ ghi nhận kết quả</span>
            <span class="appeal-stat-icon" style="background:#fff4de;color:#b45309;">
                <span class="ui-icon icon-clipboard" aria-hidden="true"></span>
            </span>
        </div>
        <h3 class="appeal-stat-number" style="color:#b45309;"><?= $pendingAppeals ?></h3>
        <p class="appeal-stat-caption">Đơn cần xử lý</p>
    </div>
    <div class="card appeal-stat">
        <div class="appeal-stat-heading">
            <span>Đã có kết quả</span>
            <span class="appeal-stat-icon" style="background:#e5f6ed;color:#198754;">
                <span class="ui-icon icon-check" aria-hidden="true"></span>
            </span>
        </div>
        <h3 class="appeal-stat-number" style="color:#198754;"><?= $completedAppeals ?></h3>
        <p class="appeal-stat-caption">Đơn đã hoàn tất</p>
    </div>
</div>
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-search" aria-hidden="true"></span> Danh sách đơn phúc khảo</h3>
        <div><?php if ($canUpdate) {
    $excelKind = "appeals";
    require("View/shared/excel_list.php");
} ?>
</div>
    </div>
    <form method="get" action="index.php" class="form-row">
        <input type="hidden" name="controller" value="phuckhao">
        <input type="hidden" name="action" value="index">
        <div class="form-group"><label class="form-label">Mã phách</label><input name="keyword" class="form-control" value="<?= htmlspecialchars($keyword) ?>" placeholder="Nhập mã phách"></div>
        <div class="form-group"><label class="form-label">Môn thi</label><select name="subject" class="form-control"><option value="">Tất cả môn thi</option>
            <?php foreach ($subjects as $id => $name): ?><option value="<?= htmlspecialchars($id) ?>" <?= $id === $subject ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option><?php endforeach; ?>
        </select></div>
        <div class="form-group"><label class="form-label">Trạng thái</label><select name="status" class="form-control"><option value="">Tất cả trạng thái</option>
            <?php foreach (['ChoXuLy'=>'Chờ xử lý','DangCham'=>'Đang chấm','DaCoKetQua'=>'Đã có kết quả','TuChoi'=>'Từ chối'] as $id => $name): ?><option value="<?= $id ?>" <?= $id === $status ? 'selected' : '' ?>><?= $name ?></option><?php endforeach; ?>
        </select></div>
        <div class="form-group"><label class="form-label">&nbsp;</label><button class="btn btn-primary" type="submit">Tìm kiếm</button> <a class="btn btn-outline" href="index.php?controller=phuckhao&action=index">Đặt lại</a></div>
    </form>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã Đơn</th>
                    <th>Mã phách</th>
                    <th>Môn Thi</th>
                    <th>Điểm Gốc</th>
                    <th>Điểm Sau Phúc Khảo</th>
                    <th>Trạng Thái</th>
                    <th>Cán Bộ Xử Lý</th>
                    <th>Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($appeals)): ?>
                <tr>
                    <td colspan="8" style="text-align: center; color: #94a3b8; padding: 24px;"><?= ($keyword !== '' || $subject !== '' || $status !== '') ? 'Không có đơn phúc khảo phù hợp.' : 'Hiện chưa có đơn phúc khảo nào.' ?></td>
                </tr>
                <?php else: ?>
                    <?php foreach ($appeals as $rowNumber => $pk): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($pk['MaPhucKhao']) ?></code></td>
                        <td><strong><?= htmlspecialchars($pk['MaPhach']) ?></strong></td>
                        <td><span class="badge badge-info"><?= htmlspecialchars($pk['TenMonThi']) ?></span></td>
                        <td><strong style="color: #64748b;"><?= htmlspecialchars($pk['DiemTruocPhucKhao']) ?></strong></td>
                        <td>
                            <strong style="color: var(--success); font-size: 16px;">
                                <?= htmlspecialchars($pk['DiemSauPhucKhao'] ?? 'Chưa chấm') ?>
                            </strong>
                        </td>
                        <td>
                            <span class="badge <?= $pk['TrangThai'] === 'DaCoKetQua' ? 'badge-success' : 'badge-warning' ?>">
                                <?= htmlspecialchars($pk['TrangThai']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($pk['TenCanBoXuLy'] ?? '—') ?></td>
                        <td>
                            <?php if ($canUpdate && in_array($pk['TrangThai'], ['ChoXuLy','DangCham'], true)): ?>
                            <button type="button" class="btn btn-primary btn-sm" onclick="openAppealModal(this.dataset.id,this.dataset.phach,this.dataset.subject,this.dataset.score)"
                                data-id="<?= htmlspecialchars($pk['MaPhucKhao']) ?>" data-phach="<?= htmlspecialchars($pk['MaPhach'] ?? '') ?>"
                                data-subject="<?= htmlspecialchars($pk['TenMonThi']) ?>" data-score="<?= htmlspecialchars((string)$pk['DiemTruocPhucKhao']) ?>"><span class="ui-icon icon-edit" aria-hidden="true"></span> Ghi Nhận Điểm</button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-outline btn-sm" onclick="openModal('detailAppeal<?= $rowNumber ?>')">Chi tiết</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php $pageQuery = ['controller'=>'phuckhao','action'=>'index','keyword'=>$keyword,'subject'=>$subject,'status'=>$status]; ?>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-top:16px;">
        <span>Hiển thị <?= $total ? ($page - 1) * $pageSize + 1 : 0 ?>–<?= min($total, $page * $pageSize) ?> / <?= $total ?> đơn</span>
        <div style="display:flex;align-items:center;gap:8px;">
            <?php if ($page > 1): $pageQuery['page'] = $page - 1; ?>
                <a class="btn btn-outline btn-sm" href="index.php?<?= htmlspecialchars(http_build_query($pageQuery)) ?>">Trang trước</a>
            <?php endif; ?>
            <span>Trang <?= $page ?>/<?= $pages ?></span>
            <?php if ($page < $pages): $pageQuery['page'] = $page + 1; ?>
                <a class="btn btn-outline btn-sm" href="index.php?<?= htmlspecialchars(http_build_query($pageQuery)) ?>">Trang sau</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php foreach ($appeals as $rowNumber => $pk): ?>
<div id="detailAppeal<?= $rowNumber ?>" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Chi tiết đơn phúc khảo</h4>
            <button type="button" class="modal-close" onclick="closeModal('detailAppeal<?= $rowNumber ?>')">&times;</button>
        </div>
        <?php
        $fields = ['MaPhucKhao'=>'Mã đơn', 'MaPhach'=>'Mã phách', 'TenMonThi'=>'Môn thi',
            'DiemTruocPhucKhao'=>'Điểm trước phúc khảo', 'DiemSauPhucKhao'=>'Điểm sau phúc khảo',
            'TenCanBoXuLy'=>'Cán bộ xử lý', 'NgayDangKy'=>'Ngày đăng ký',
            'ThoiGianNhapKetQua'=>'Thời gian ghi nhận', 'GhiChu'=>'Ghi chú'];
        ?>
        <table class="table">
            <?php foreach ($fields as $key => $label): ?>
                <tr><th><?= htmlspecialchars($label) ?></th><td><?= htmlspecialchars((string)($pk[$key] ?? '—')) ?></td></tr>
            <?php endforeach; ?>
            <tr><th>Trạng Thái</th><td><?= htmlspecialchars($pk['TrangThai']) ?></td></tr>
        </table>
        <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('detailAppeal<?= $rowNumber ?>')">Đóng</button></div>
    </div>
</div>
<?php endforeach; ?>

<?php if ($canUpdate): ?>
<div id="modalUpdateAppeal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Xử Lý Kết Quả Phúc Khảo: <span id="spanCandidateName" style="color: var(--primary);"></span></h4>
            <button class="modal-close" onclick="closeModal('modalUpdateAppeal')">&times;</button>
        </div>
        <form action="index.php?controller=phuckhao&action=updateAppeal" method="POST">
            <input type="hidden" name="appeal_id" id="inputAppealId">
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Môn thi</label>
                    <input type="text" id="spanSubjectName" class="form-control" readonly style="background: #f1f5f9;">
                </div>
                <div class="form-group">
                    <label class="form-label">Điểm trước phúc khảo</label>
                    <input type="text" id="spanOldScore" class="form-control" readonly style="background: #f1f5f9;">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Điểm sau phúc khảo (0.00 - 10.00) (*)</label>
                <input type="text" name="new_score" class="form-control" required data-validate="score" placeholder="Nhập điểm mới">
            </div>

            <?php if ($isAdmin): ?>
            <div class="form-group">
                <label class="form-label">Cán bộ chủ trì chấm lại (*)</label>
                <select name="officer_id" class="form-control" required>
                    <option value="">Chọn cán bộ</option>
                    <?php foreach ($officers as $o): ?>
                    <option value="<?= $o['MaCanBo'] ?>"><?= htmlspecialchars($o['HoTen']) ?> (<?= $o['MonGiangDay'] ?? '' ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="form-group">
                <label class="form-label">Biên bản đối thoại / Lý do điều chỉnh (*)</label>
                <textarea name="note" class="form-control" rows="3" required placeholder="Ghi nhận sai sót cộng điểm hoặc chấm lại bài thi theo đối thoại..."></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalUpdateAppeal')">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary">Lưu Kết Quả Phúc Khảo</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAppealModal(appealId, name, subject, oldScore) {
    document.getElementById('inputAppealId').value = appealId;
    document.getElementById('spanCandidateName').textContent = name;
    document.getElementById('spanSubjectName').value = subject;
    document.getElementById('spanOldScore').value = oldScore;
    openModal('modalUpdateAppeal');
}
</script>

<?php endif; ?>
