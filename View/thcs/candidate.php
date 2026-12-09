<style>
.candidate-back { display:inline-flex; align-items:center; gap:6px; text-decoration:none; color:inherit; margin-bottom:16px; }
.candidate-back:hover { text-decoration:underline; }
.candidate-header { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; }
.candidate-actions { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.candidate-actions form { margin:0; }
.candidate-actions .btn { white-space:nowrap; }
.candidate-table th { width:30%; border-bottom-width:1px; }
.candidate-table th, .candidate-table td { padding:10px 16px; }
</style>
<a class="candidate-back" href="index.php?controller=thcs">
    <span aria-hidden="true">&larr;</span> Quay lại
</a>
<div class="card">
    <div class="card-header candidate-header">
        <h3 class="card-title">Thông tin hồ sơ thí sinh</h3>
        <div class="candidate-actions">
            <button type="button" class="btn btn-primary" onclick="openModal('editCandidate')">Chỉnh sửa</button>
            <form method="post" action="index.php?controller=thcs&amp;action=deleteCandidate" onsubmit="return confirm('Xác nhận xóa hồ sơ thí sinh này?')">
                <input type="hidden" name="id" value="<?= htmlspecialchars($student['MaThiSinh']) ?>">
                <button type="submit" class="btn btn-danger">Xóa hồ sơ</button>
            </form>
        </div>
    </div>
    <div class="table-responsive"><table class="table candidate-table"><tbody>
        <?php
        $fields = ['MaThiSinh'=>'Mã thí sinh','SoBaoDanh'=>'Số báo danh','HoTen'=>'Họ và tên','CCCD'=>'CCCD','NgaySinh'=>'Ngày sinh','GioiTinh'=>'Giới tính','TenTruongTHCS'=>'Trường THCS','LopHoc'=>'Lớp','DiaChi'=>'Địa chỉ','Email'=>'Email','Sdt'=>'Số điện thoại','DiemUuTien'=>'Điểm ưu tiên','DiemTrungBinhLop9'=>'Điểm trung bình lớp 9'];
        foreach ($fields as $key=>$label):
            $value = $student[$key] ?? '';
            if ($key === 'NgaySinh' && $value) $value = date('d/m/Y', strtotime($value));
            if ($key === 'GioiTinh' && $value === 'Nu') $value = 'Nữ';
        ?>
            <tr><th scope="row"><?= $label ?></th><td><?= htmlspecialchars((string)($value === '' ? '—' : $value)) ?></td></tr>
        <?php endforeach; ?>
    </tbody></table></div>

</div>
<div id="editCandidate" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header"><h4>Chỉnh sửa hồ sơ</h4><button type="button" class="modal-close" onclick="closeModal('editCandidate')">&times;</button></div>
        <form method="post" action="index.php?controller=thcs&amp;action=editCandidate" onsubmit="return confirm('Xác nhận cập nhật thông tin hồ sơ?')">
            <input type="hidden" name="candidate_id" value="<?= htmlspecialchars($student['MaThiSinh']) ?>">
            <div class="form-row">
                <div class="form-group"><label class="form-label">Họ và tên *</label><input class="form-control" name="fullname" required value="<?= htmlspecialchars($student['HoTen']) ?>"></div>
                <div class="form-group"><label class="form-label">CCCD *</label><input class="form-control" name="cccd" required pattern="[0-9]{12}" value="<?= htmlspecialchars($student['CCCD']) ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label">Ngày sinh *</label><input class="form-control" type="date" name="dob" required value="<?= htmlspecialchars($student['NgaySinh']) ?>"></div>
                <div class="form-group"><label class="form-label">Giới tính *</label><select name="gender" class="form-control"><option value="Nam" <?= $student['GioiTinh'] === 'Nam' ? 'selected' : '' ?>>Nam</option><option value="Nu" <?= $student['GioiTinh'] === 'Nu' ? 'selected' : '' ?>>Nữ</option></select></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label">Số báo danh</label><input class="form-control" readonly value="<?= htmlspecialchars($student['SoBaoDanh'] ?? '') ?>"></div>
                <div class="form-group"><label class="form-label">Lớp *</label><input class="form-control" name="class_name" required value="<?= htmlspecialchars($student['LopHoc'] ?? '') ?>"></div>
            </div>
            <div class="form-group"><label class="form-label">Địa chỉ</label><input class="form-control" name="address" value="<?= htmlspecialchars($student['DiaChi'] ?? '') ?>"></div>
            <div class="form-row">
                <div class="form-group"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= htmlspecialchars($student['Email'] ?? '') ?>"></div>
                <div class="form-group"><label class="form-label">Số điện thoại</label><input class="form-control" name="phone" pattern="0[0-9]{9}" value="<?= htmlspecialchars($student['Sdt'] ?? '') ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label">Điểm ưu tiên</label><input class="form-control" type="number" name="priority_score" min="0" max="5" step="0.01" value="<?= htmlspecialchars((string)($student['DiemUuTien'] ?? 0)) ?>"></div>
                <div class="form-group"><label class="form-label">Điểm trung bình lớp 9 *</label><input class="form-control" type="number" name="gpa9" min="0" max="10" step="0.01" required value="<?= htmlspecialchars((string)($student['DiemTrungBinhLop9'] ?? '')) ?>"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('editCandidate')">Hủy bỏ</button><button type="submit" class="btn btn-primary">Lưu thay đổi</button></div>
        </form>
    </div>
</div>
