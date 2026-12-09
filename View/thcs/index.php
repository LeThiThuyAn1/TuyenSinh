<style>
.thcs-search { display:flex; gap:8px; align-items:center; margin-bottom:16px; }
.thcs-search .form-control { flex:1; min-width:0; }
.thcs-search .btn { flex-shrink:0; white-space:nowrap; }
.thcs-card-header { flex-wrap:wrap; gap:12px; }
.thcs-actions { display:flex; align-items:center; justify-content:flex-end; flex-wrap:wrap; gap:8px; }
.thcs-actions > .btn { margin-bottom:0 !important; }
.thcs-status, .thcs-status .badge { white-space:nowrap; }
.thcs-row-actions { display:flex; align-items:center; gap:6px; white-space:nowrap; }
.thcs-row-actions form { margin:0; }
.thcs-row-actions .btn { white-space:nowrap; padding:5px 10px; }
 .thcs-tabs { display:flex; gap:24px; border-bottom:1px solid #e2e8f0; margin-bottom:20px; flex-wrap:wrap; }
.thcs-tabs a { padding:12px 0; color:#64748b; text-decoration:none; border-bottom:3px solid transparent; font-weight:600; }
.thcs-tabs a.active { color:var(--primary); border-bottom-color:var(--primary); }
.thcs-pagination { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; padding-top:16px; }
.thcs-pagination a { margin:0 2px; }
</style>
<?php
$activeTab = 'list';
if (($_GET['tab'] ?? '') === 'requests') {
    $activeTab = 'requests';
}
?>
<div class="thcs-tabs">
    <a class="<?= $activeTab === 'list' ? 'active' : '' ?>" href="index.php?controller=thcs&amp;action=index">Danh sách hồ sơ</a>
    <a class="<?= $activeTab === 'requests' ? 'active' : '' ?>" href="index.php?controller=thcs&amp;action=index&amp;tab=requests">Yêu cầu chỉnh sửa hồ sơ
        <?php if ($pendingProfileRequests > 0): ?>
            <span class="thcs-request-count" aria-label="<?= (int)$pendingProfileRequests ?> yêu cầu chờ xử lý"><?= (int)$pendingProfileRequests ?></span>
        <?php endif; ?>
    </a>
</div>
<?php if ($activeTab === 'list'): ?>
<form class="thcs-search" method="get" action="index.php"><input type="hidden" name="controller" value="thcs"><input class="form-control" name="q" value="<?= htmlspecialchars($_GET['q']??'') ?>" placeholder="Tìm họ tên, SBD hoặc CCCD"><button class="btn btn-outline" type="submit">Tìm hồ sơ</button></form>
<div class="card">
    <div class="card-header thcs-card-header">
        <h3 class="card-title"><span class="ui-icon icon-book" aria-hidden="true"></span> Danh sách hồ sơ thí sinh</h3>
        <div class="thcs-actions">
<?php
$importController = 'thcs';
require("View/shared/import_candidates.php");
?>
            <button class="btn btn-primary btn-sm" onclick="openModal('modalAddCandidate')">+ Thêm hồ sơ</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>SBD</th>
                    <th>Họ và tên</th>
                    <th>Lớp</th>
                    <th>CCCD</th>
                    <th>Ngày sinh</th>
                    <th>Giới tính</th>
                    <th>Trường THCS</th>
                    <th>Điểm UT</th>
                    <th>ĐTB lớp 9</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$candidates): ?><tr><td colspan="11" class="empty-state">Không tìm thấy hồ sơ thí sinh.</td></tr><?php endif; ?>
                <?php foreach ($candidates as $c): ?>
                <tr>
                    <td><code><?= htmlspecialchars($c['SoBaoDanh'] ?? 'Chưa cấp') ?></code></td>
                    <td><strong><?= htmlspecialchars($c['HoTen']) ?></strong></td>
                    <td><span class="badge badge-info"><?= htmlspecialchars($c['LopHoc'] ?? '') ?></span></td>
                    <td><?= htmlspecialchars($c['CCCD']) ?></td>
                    <td><?= $c['NgaySinh'] ? date('d/m/Y', strtotime($c['NgaySinh'])) : '—' ?></td>
                    <td><?= htmlspecialchars($c['GioiTinh'] === 'Nu' ? 'Nữ' : $c['GioiTinh']) ?></td>
                    <td><?= htmlspecialchars($c['TenTruongTHCS'] ?? '') ?></td>
                    <td><?= htmlspecialchars($c['DiemUuTien'] ?? '0.0') ?></td>
                    <td><strong style="color: var(--primary);"><?= htmlspecialchars($c['DiemTrungBinhLop9'] ?? '0.0') ?></strong></td>
                    <td class="thcs-status"><span class="badge badge-success"><?= htmlspecialchars(($c['TrangThaiHoSo'] ?? 'DaDuyet') === 'DaDuyet' ? 'Đã duyệt' : $c['TrangThaiHoSo']) ?></span></td>
                    <td>
                        <div class="thcs-row-actions">
                        <a href="index.php?controller=thcs&amp;action=viewCandidate&amp;id=<?= urlencode($c['MaThiSinh']) ?>" class="btn btn-outline btn-sm">Chi tiết</a>
                        <form method="post" action="index.php?controller=thcs&amp;action=deleteCandidate" onsubmit="return confirm('Bạn có chắc muốn xóa hồ sơ thí sinh này?')" style="display:inline;">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($c['MaThiSinh']) ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Xóa</button>
                        </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="thcs-pagination">
        <span>Tổng <?= (int)$candidateTotal ?> hồ sơ — Trang <?= (int)$candidatePage ?>/<?= (int)$candidatePages ?></span>
        <div>
            <?php if ($candidatePage > 1): ?>
                <a class="btn btn-outline btn-sm" href="index.php?<?= htmlspecialchars(http_build_query(['controller'=>'thcs','q'=>$_GET['q']??'','page'=>$candidatePage-1])) ?>">Trang trước</a>
            <?php endif; ?>
            <?php if ($candidatePage < $candidatePages): ?>
                <a class="btn btn-outline btn-sm" href="index.php?<?= htmlspecialchars(http_build_query(['controller'=>'thcs','q'=>$_GET['q']??'','page'=>$candidatePage+1])) ?>">Trang sau</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- MODAL THÊM HỒ SƠ THÍ SINH (QUY ĐỊNH CÁC REGEX CHẶT CHẼ) -->
<div id="modalAddCandidate" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Thêm hồ sơ thí sinh</h4>
            <button class="modal-close" onclick="closeModal('modalAddCandidate')">&times;</button>
        </div>
        <form action="index.php?controller=thcs&action=createCandidate" method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Họ và tên thí sinh (*)</label>
                    <input type="text" name="fullname" class="form-control" required data-validate="fullname" placeholder="Nguyễn Văn A">
                </div>
                <div class="form-group">
                    <label class="form-label">Số báo danh (6 số) (*)</label>
                    <input type="text" name="sbd" class="form-control" required data-validate="sbd" placeholder="100109">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Căn cước công dân (12 số) (*)</label>
                    <input type="text" name="cccd" class="form-control" required data-validate="cccd" placeholder="079208001234">
                </div>
                <div class="form-group">
                    <label class="form-label">Ngày sinh (*)</label>
                    <input type="date" name="dob" class="form-control" required value="2011-05-15">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Giới tính (*)</label>
                    <select name="gender" class="form-control">
                        <option value="Nam">Nam</option>
                        <option value="Nu">Nữ</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Lớp học (bắt đầu bằng 9) (*)</label>
                    <input type="text" name="class_name" class="form-control" required data-validate="class_name" placeholder="9A1">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Trường THCS (*)</label>
                    <select name="thcs_id" class="form-control" required>
                        <?php foreach ($thcsSchools as $ts): ?>
                        <option value="<?= $ts['MaDonVi'] ?>"><?= htmlspecialchars($ts['TenDonVi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Điểm ưu tiên (0 - 5)</label>
                    <input type="text" name="priority_score" class="form-control" value="0.0" data-validate="priority_score">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Điểm TB lớp 9 (0 - 10)</label>
                    <input type="text" name="gpa9" class="form-control" value="8.5" data-validate="gpa">
                </div>
                <div class="form-group">
                    <label class="form-label">Số điện thoại phụ huynh</label>
                    <input type="text" name="phone" class="form-control" data-validate="phone" placeholder="0901234567">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Email liên hệ</label>
                <input type="email" name="email" class="form-control" data-validate="email" placeholder="hocsinh@gmail.com">
            </div>

            <div class="form-group">
                <label class="form-label">Địa chỉ thường trú</label>
                <input type="text" name="address" class="form-control" placeholder="Quận 1, TP.HCM">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalAddCandidate')">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary">Lưu hồ sơ thí sinh</button>
            </div>
        </form>
    </div>
</div>
<?php else: ?>
<?php
// Lọc và phân trang chỉ để hiển thị; không thay đổi dữ liệu hay xử lý yêu cầu.
$requestKeyword = '';
if (isset($_GET['rq']) && is_string($_GET['rq'])) {
    $requestKeyword = trim($_GET['rq']);
}
$requestStatus = $_GET['status'] ?? '';
if (!in_array($requestStatus, ['', 'ChoDuyet', 'DaDuyet', 'TuChoi'], true)) {
    $requestStatus = '';
}
$filteredRequests = [];
foreach ($profileRequests as $request) {
    if ($requestStatus !== '' && $request['TrangThai'] !== $requestStatus) {
        continue;
    }
    $searchText = $request['HoTen'] . ' ' . ($request['SoBaoDanh'] ?? '');
    if ($requestKeyword !== '' && mb_stripos($searchText, $requestKeyword, 0, 'UTF-8') === false) {
        continue;
    }
    $filteredRequests[] = $request;
}
$requestTotal = count($filteredRequests);
$requestPages = max(1, (int)ceil($requestTotal / 20));
$requestPage = max(1, min((int)($_GET['rp'] ?? 1), $requestPages));
$profileRequests = array_slice($filteredRequests, ($requestPage - 1) * 20, 20);
?>
<form class="thcs-search" method="get" action="index.php">
    <input type="hidden" name="controller" value="thcs">
    <input type="hidden" name="action" value="index">
    <input type="hidden" name="tab" value="requests">
    <input class="form-control" name="rq" value="<?= htmlspecialchars($requestKeyword) ?>" placeholder="Tìm họ tên hoặc SBD">
    <select class="form-control" name="status" aria-label="Trạng thái yêu cầu">
        <option value="">Tất cả trạng thái</option>
        <option value="ChoDuyet" <?= $requestStatus === 'ChoDuyet' ? 'selected' : '' ?>>Chờ duyệt</option>
        <option value="DaDuyet" <?= $requestStatus === 'DaDuyet' ? 'selected' : '' ?>>Đã duyệt</option>
        <option value="TuChoi" <?= $requestStatus === 'TuChoi' ? 'selected' : '' ?>>Từ chối</option>
    </select>
    <button class="btn btn-outline" type="submit">Tìm kiếm</button>
</form>
<?php require("View/shared/profile_requests.php"); ?>
<div class="thcs-pagination">
    <span>Tổng <?= $requestTotal ?> yêu cầu — Trang <?= $requestPage ?>/<?= $requestPages ?></span>
    <div>
        <?php if ($requestPage > 1): ?>
            <a class="btn btn-outline btn-sm" href="index.php?<?= htmlspecialchars(http_build_query(['controller'=>'thcs','action'=>'index','tab'=>'requests','rq'=>$requestKeyword,'status'=>$requestStatus,'rp'=>$requestPage-1])) ?>">Trang trước</a>
        <?php endif; ?>
        <?php if ($requestPage < $requestPages): ?>
            <a class="btn btn-outline btn-sm" href="index.php?<?= htmlspecialchars(http_build_query(['controller'=>'thcs','action'=>'index','tab'=>'requests','rq'=>$requestKeyword,'status'=>$requestStatus,'rp'=>$requestPage+1])) ?>">Trang sau</a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
