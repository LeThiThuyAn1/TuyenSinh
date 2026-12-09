<button type="button" class="btn btn-outline btn-sm" style="margin-bottom:16px;" onclick="openModal('modalImportSchools')"><span class="ui-icon icon-download" aria-hidden="true"></span> Nhập danh sách</button>
<div id="modalImportSchools" class="modal-overlay <?= !empty($importResult) ? 'active' : '' ?>">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Nhập danh sách đơn vị / trường học</h4>
            <button type="button" class="modal-close" onclick="closeModal('modalImportSchools')">&times;</button>
        </div>
    <p style="margin-top:12px;">Tải mẫu, thay dữ liệu minh họa rồi tải lên file .xlsx hoặc CSV UTF-8. Giữ nguyên tiêu đề; tối đa 5 MB và 2000 dòng mỗi lần.</p>
    <a class="btn btn-outline btn-sm" href="index.php?controller=admin&action=downloadSchoolTemplate"><span class="ui-icon icon-download" aria-hidden="true"></span> Tải mẫu Excel (.xlsx)</a>
    <form action="index.php?controller=admin&action=importSchools" method="post" enctype="multipart/form-data" style="margin-top:16px;">
        <label class="form-label" for="school-file">File danh sách đơn vị và trường học</label>
        <input id="school-file" class="form-control" type="file" name="school_file" accept=".xlsx,.csv" required>
        <p>Loại đơn vị: THPT, THCS hoặc So. Số điện thoại giữ dạng Text để không mất số 0 đầu. Tổng chỉ tiêu dành cho THPT; THCS/Sở để trống hoặc nhập 0.</p>
        <button class="btn btn-primary" type="submit">Tải lên &amp; nhập danh sách</button>
    </form>
<?php if (!empty($importResult)): ?>
<div>
    <p>Đã thêm <?= (int) $importResult['successCount'] ?> đơn vị. Mã đơn vị trùng không bị ghi đè.</p>
    <?php if (!empty($importResult['errors'])): ?>
    <table class="table"><thead><tr><th>Dòng Excel</th><th>Lý do</th></tr></thead><tbody>
    <?php foreach ($importResult['errors'] as $error): ?>
        <tr><td><?= (int) $error['line'] ?></td><td><?= htmlspecialchars($error['message']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
</div>
<?php endif; ?>
    </div>
</div>
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-school" aria-hidden="true"></span> Danh Sách Trường Học & Đơn Vị</h3>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddSchool')">+ Thêm Trường Học Mới</button>
    </div>
    <form method="get" action="index.php" class="form-row" style="align-items:end; margin-bottom:16px;">
        <input type="hidden" name="controller" value="admin">
        <input type="hidden" name="action" value="schools">
        <div class="form-group" style="flex:2; min-width:220px;">
            <label class="form-label" for="school-search">Tìm theo mã hoặc tên</label>
            <input id="school-search" type="search" name="q" class="form-control" value="<?= htmlspecialchars($schoolKeyword ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Nhập mã hoặc tên trường">
        </div>
        <div class="form-group" style="flex:1; min-width:180px;">
            <label class="form-label" for="school-filter-type">Loại đơn vị</label>
            <select id="school-filter-type" name="type" class="form-control">
                <option value="THPT" <?= ($schoolType ?? 'THPT') === 'THPT' ? 'selected' : '' ?>>Trường THPT</option>
                <option value="THCS" <?= ($schoolType ?? '') === 'THCS' ? 'selected' : '' ?>>Trường THCS</option>
                <option value="So" <?= ($schoolType ?? '') === 'So' ? 'selected' : '' ?>>Sở GD&amp;ĐT</option>
                <option value="ALL" <?= ($schoolType ?? '') === 'ALL' ? 'selected' : '' ?>>Tất cả đơn vị</option>
            </select>
        </div>
        <button type="submit" class="btn btn-outline">Tìm kiếm</button>
        <a class="btn btn-outline" href="index.php?controller=admin&amp;action=schools&amp;type=THPT">Xóa bộ lọc</a>
    </form>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã Đơn Vị</th>
                    <th>Tên Trường / Cơ Quan</th>
                    <th>Loại</th>
                    <th>Khu Vực</th>
                    <th>Địa Chỉ</th>
                    <th>Số Điện Thoại</th>
                    <th>Chỉ Tiêu</th>
                    <th>Trạng Thái</th>
                    <th>Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($schools as $s): $isActive=($s['TrangThai']??'')==='HoatDong' && (($s['LoaiDonVi']??'')!=='THPT' || ($s['TrangThaiHoatDong']??'')==='HoatDong'); ?>
                <tr>
                    <td><code><?= htmlspecialchars($s['MaDonVi']) ?></code></td>
                    <td><strong><?= htmlspecialchars($s['TenDonVi']) ?></strong></td>
                    <td>
                        <span class="badge <?= $s['LoaiDonVi'] === 'THPT' ? 'badge-primary' : ($s['LoaiDonVi'] === 'THCS' ? 'badge-info' : 'badge-warning') ?>">
                            <?= htmlspecialchars($s['LoaiDonVi']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($s['KhuVuc'] ?? '') ?></td>
                    <td><?= htmlspecialchars($s['DiaChi'] ?? '') ?></td>
                    <td><?= htmlspecialchars($s['SDT'] ?? '') ?></td>
                    <td><?= $s['LoaiDonVi']==='THPT' ? (int)($s['TongChiTieu']??0) : '—' ?></td>
                    <td><span class="badge <?= $isActive?'badge-success':'badge-warning' ?>"><?= $isActive?'Hoạt động':'Ngừng hoạt động' ?></span></td>
                    <td>
                        <button class="btn btn-outline btn-sm" type="button" data-school='<?= htmlspecialchars(json_encode($s, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>' onclick="openSchoolDetails(this)">Chi tiết</button>
                        <button class="btn btn-outline btn-sm" type="button" data-school='<?= htmlspecialchars(json_encode($s, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>' onclick="openEditSchool(this)">Chỉnh sửa</button>
                        <?php if ($isActive): ?>
                        <form method="post" action="index.php?controller=admin&amp;action=deactivateSchool" style="display:inline" onsubmit="return confirm('Chuyển đơn vị này sang trạng thái Ngừng hoạt động? Bạn có thể kích hoạt lại sau.')">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($s['MaDonVi'], ENT_QUOTES, 'UTF-8') ?>">
                            <button class="btn btn-warning btn-sm" type="submit">Ngừng hoạt động</button>
                        </form>
                        <form method="post" action="index.php?controller=admin&amp;action=deleteSchool" style="display:inline" onsubmit="return confirm('Xóa vật lý đơn vị này nếu chưa có dữ liệu liên quan? Nếu đang được sử dụng, hệ thống sẽ giữ lại và chuyển sang Ngừng hoạt động. Bạn có muốn tiếp tục?')">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($s['MaDonVi'], ENT_QUOTES, 'UTF-8') ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Xóa</button>
                        </form>
                        <?php else: ?>
                        <form method="post" action="index.php?controller=admin&amp;action=activateSchool" style="display:inline">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($s['MaDonVi'], ENT_QUOTES, 'UTF-8') ?>">
                            <button class="btn btn-success btn-sm" type="submit">Kích hoạt</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($schools)): ?>
                <tr><td colspan="9" style="text-align:center; color:#64748b;"><?= ($schoolType ?? 'THPT') === 'THPT' ? 'Không tìm thấy trường THPT.' : 'Không tìm thấy đơn vị phù hợp với điều kiện lọc.' ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL THÊM TRƯỜNG HỌC MỚI (ÁP DỤNG REGEX VALIDATION) -->
<div id="modalAddSchool" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Thêm Đơn Vị / Trường Học Mới</h4>
            <button class="modal-close" onclick="closeModal('modalAddSchool')">&times;</button>
        </div>
        <form action="index.php?controller=admin&action=createSchool" method="POST">
            <div class="form-group">
                <label class="form-label">Mã trường/đơn vị (*)</label>
                <input type="text" name="school_id" class="form-control" required data-validate="school_id" placeholder="THPT-04 hoặc THCS-03">
            </div>
            <div class="form-group">
                <label class="form-label">Tên trường (*)</label>
                <input type="text" name="school_name" class="form-control" required placeholder="THPT Nguyễn Du">
            </div>
            <div class="form-group">
                <label class="form-label">Loại đơn vị (*)</label>
                <select id="school-type" name="school_type" class="form-control" required>
                    <option value="THPT">Trường THPT</option>
                    <option value="THCS">Trường THCS</option>
                    <option value="So">Sở GD&ĐT</option>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Khu vực</label>
                    <input type="text" name="region" class="form-control" value="KhuVuc_1">
                </div>
                <div class="form-group">
                    <label class="form-label">Tổng chỉ tiêu (nếu là THPT)</label>
                    <input id="school-quota" type="number" name="quota" class="form-control" value="600" min="0" max="100000" step="1" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Địa chỉ</label>
                <input type="text" name="address" class="form-control" placeholder="Quận 1, TP.HCM">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Số điện thoại</label>
                    <input type="tel" name="phone" class="form-control" pattern="0[0-9]{8,10}" title="Nhập 9–11 chữ số, bắt đầu bằng 0; có thể dùng số bàn của trường." placeholder="02839990001">
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" data-validate="email" placeholder="c3.nguyendu@hcm.edu.vn">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalAddSchool')">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary">Lưu Trường Học</button>
            </div>
        </form>
    </div>
</div>

<div id="modalSchoolDetails" class="modal-overlay"><div class="modal-content"><div class="modal-header"><h4>Chi tiết trường học / đơn vị</h4><button class="modal-close" type="button" onclick="closeModal('modalSchoolDetails')">&times;</button></div>
<dl id="school-details" style="display:grid;grid-template-columns:minmax(130px,1fr) 2fr;gap:10px;margin:16px 0;"></dl><button type="button" class="btn btn-outline" onclick="closeModal('modalSchoolDetails')">Đóng</button></div></div>

<div id="modalEditSchool" class="modal-overlay"><div class="modal-content"><div class="modal-header"><h4>Chỉnh sửa đơn vị / trường học</h4><button class="modal-close" type="button" onclick="closeModal('modalEditSchool')">&times;</button></div>
<form method="post" action="index.php?controller=admin&action=editSchool"><input type="hidden" name="school_id" id="edit-school-id">
<?php foreach(['school_name'=>'Tên đơn vị','address'=>'Địa chỉ','region'=>'Khu vực','phone'=>'Số điện thoại','email'=>'Email']as$field=>$label): ?><label class="form-label" for="edit-school-<?= $field ?>"><?= $label ?></label><input class="form-control" id="edit-school-<?= $field ?>" name="<?= $field ?>" <?= $field==='school_name'?'required maxlength="150"':'' ?> <?= $field==='phone'?'pattern="0[0-9]{8,10}" title="Nhập 9–11 chữ số, bắt đầu bằng 0."':'' ?> type="<?= $field==='email'?'email':($field==='phone'?'tel':'text') ?>"><?php endforeach; ?>
<div class="modal-footer"><button class="btn btn-outline" type="button" onclick="closeModal('modalEditSchool')">Hủy</button><button class="btn btn-primary" type="submit">Lưu thay đổi</button></div></form></div></div>
<script>
function openSchoolDetails(button) {
    const school = JSON.parse(button.dataset.school);
    const isActive = school.TrangThai === 'HoatDong' && (school.LoaiDonVi !== 'THPT' || school.TrangThaiHoatDong === 'HoatDong');
    const rows = [
        ['Mã', school.MaDonVi], ['Tên', school.TenDonVi], ['Loại đơn vị', school.LoaiDonVi],
        ['Khu vực', school.KhuVuc || '—'], ['Địa chỉ', school.DiaChi || '—'],
        ['Điện thoại', school.SDT || '—'], ['Email', school.Email || '—'],
        ['Tổng chỉ tiêu', school.LoaiDonVi === 'THPT' ? (school.TongChiTieu || 0) : '—'],
        ['Trạng thái', isActive ? 'Hoạt động' : 'Ngừng hoạt động']
    ];
    const details = document.getElementById('school-details');
    details.replaceChildren();
    rows.forEach(function (row) {
        const label = document.createElement('dt'); label.textContent = row[0];
        const value = document.createElement('dd'); value.textContent = row[1];
        details.append(label, value);
    });
    openModal('modalSchoolDetails');
}

function openEditSchool(button) {
    const school=JSON.parse(button.dataset.school);
    document.getElementById('edit-school-id').value=school.MaDonVi;
    const fields={school_name:'TenDonVi',address:'DiaChi',region:'KhuVuc',phone:'SDT',email:'Email'};
    Object.entries(fields).forEach(([input,key])=>document.getElementById('edit-school-'+input).value=school[key]||'');
    openModal('modalEditSchool');
}

const schoolTypeInput = document.getElementById('school-type');
const schoolQuotaInput = document.getElementById('school-quota');
function updateSchoolQuotaField() {
    const isHighSchool = schoolTypeInput.value === 'THPT';
    schoolQuotaInput.disabled = !isHighSchool;
    schoolQuotaInput.required = isHighSchool;
    if (!isHighSchool) schoolQuotaInput.value = '0';
    else if (schoolQuotaInput.value === '0') schoolQuotaInput.value = '600';
}
schoolTypeInput.addEventListener('change', updateSchoolQuotaField);
updateSchoolQuotaField();

</script>
