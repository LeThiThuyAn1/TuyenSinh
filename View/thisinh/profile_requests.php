<?php
$escape = static function ($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
};
$displayValue = static function ($field, $value) {
    if ($value === null || $value === '') return 'Chưa cập nhật';
    if ($field === 'NgaySinh') {
        $time = strtotime((string)$value);
        return $time ? date('d/m/Y', $time) : (string)$value;
    }
    if ($field === 'GioiTinh') {
        return $value === 'Nu' ? 'Nữ' : ($value === 'Nam' ? 'Nam' : (string)$value);
    }
    return (string)$value;
};
$currentValues = [];
foreach ($profileFields as $field => $label) {
    $currentValues[$field] = (string)($student[$field] ?? '');
}
?>
<div class="card request-intro-card">
    <div class="request-page-heading">
        <div>
            <h3 class="card-title">Đề nghị chỉnh sửa thông tin</h3>
            <p class="request-muted">
                Bạn có thể gửi đề nghị điều chỉnh thông tin cá nhân trong hồ sơ.
                Hệ thống sẽ ghi nhận yêu cầu để nhà trường xem xét.
            </p>
        </div>
        <span class="badge badge-info">Thí sinh</span>
    </div>
    <div class="request-candidate-summary">
        <div>
            <span class="request-label">Họ và tên</span>
            <strong><?= $escape($student['HoTen'] ?? '') ?></strong>
        </div>
        <div>
            <span class="request-label">Mã thí sinh</span>
            <strong><?= $escape($student['MaThiSinh'] ?? '') ?></strong>
        </div>
        <div>
            <span class="request-label">Số báo danh</span>
            <strong><?= $escape($student['SoBaoDanh'] ?? 'Chưa cấp') ?></strong>
        </div>
        <div>
            <span class="request-label">Mã hồ sơ</span>
            <strong><?= $escape($student['MaHoSo'] ?? '—') ?></strong>
        </div>
    </div>
</div>

<div class="card request-edit-card">
    <div class="card-header">
        <h3 class="card-title">1. Thông tin hồ sơ hiện tại</h3>
        <span class="badge badge-success">Thông tin đang lưu</span>
    </div>
    <div class="request-current-grid">
        <?php foreach ($profileFields as $field => $label): ?>
            <div class="request-current-item">
                <span class="request-label"><?= $escape($label) ?></span>
                <strong><?= $escape($displayValue($field, $currentValues[$field])) ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card request-edit-card">
    <div class="card-header">
        <h3 class="card-title">2. Tạo đề nghị chỉnh sửa</h3>
        <span class="badge badge-primary">Các trường được phép chỉnh sửa</span>
    </div>
    <p class="request-muted request-help">
        Chọn một thông tin trong danh sách, nhập giá trị mới và nêu rõ lý do.
        Những thông tin không có trong danh sách không thể chỉnh sửa tại chức năng này.
    </p>

    <form method="post" action="index.php?controller=thisinh&action=requestProfileChange"
          class="request-form" id="profileChangeForm"
          onsubmit="return confirm('Bạn xác nhận gửi đề nghị chỉnh sửa thông tin này? Hồ sơ chính thức sẽ không thay đổi cho đến khi đề nghị được xem xét.');">
        <div class="form-group">
            <label class="form-label" for="requestField">Thông tin cần chỉnh sửa</label>
            <select class="form-control" name="field" id="requestField" required>
                <option value="">-- Chọn thông tin cần chỉnh sửa --</option>
                <?php foreach ($profileFields as $field => $label): ?>
                    <option value="<?= $escape($field) ?>"
                            data-current="<?= $escape($currentValues[$field]) ?>">
                        <?= $escape($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="request-selected-info" id="selectedCurrentWrap" hidden>
            <span class="request-label">Giá trị hiện tại</span>
            <strong id="selectedCurrentValue">—</strong>
        </div>

        <div class="form-group" id="newValueGroup">
            <label class="form-label" for="newValue">Giá trị mới</label>
            <input class="form-control" type="text" id="newValue" name="new_value"
                   maxlength="255" placeholder="Chọn thông tin cần chỉnh sửa trước"
                   required disabled>
            <small class="request-hint" id="newValueHint">
                Vui lòng chọn thông tin cần chỉnh sửa ở phía trên.
            </small>
        </div>

        <div class="form-group">
            <label class="form-label" for="requestReason">Lý do đề nghị chỉnh sửa</label>
            <textarea class="form-control" id="requestReason" name="reason"
                      rows="3" maxlength="1000" required
                      placeholder="Nhập lý do cần điều chỉnh thông tin..."></textarea>
            <small class="request-hint">Tối đa 1.000 ký tự.</small>
        </div>

        <div class="request-notice">
            <strong>Lưu ý:</strong> Gửi đề nghị không làm thay đổi hồ sơ chính thức.
            Hồ sơ chỉ được cập nhật sau khi đề nghị được cơ quan có thẩm quyền xem xét và chấp thuận.
        </div>

        <div class="request-actions">
            <button type="submit" class="btn btn-primary" id="submitRequest" disabled>
                Gửi đề nghị chỉnh sửa
            </button>
            <a href="index.php?controller=thisinh&action=profile"
               class="btn btn-outline">Quay lại hồ sơ</a>
        </div>
    </form>
</div>

<div class="card request-history-card">
    <div class="card-header">
        <h3 class="card-title">3. Lịch sử đề nghị chỉnh sửa</h3>
        <span class="badge badge-info"><?= count($profileRequests) ?> đề nghị</span>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Ngày gửi</th>
                    <th>Thông tin</th>
                    <th>Giá trị cũ</th>
                    <th>Giá trị đề nghị</th>
                    <th>Lý do</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($profileRequests)): ?>
                    <tr>
                        <td colspan="6" class="request-empty">
                            Bạn chưa gửi đề nghị chỉnh sửa thông tin nào.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($profileRequests as $request):
                        $change = json_decode($request['NoiDungYeuCau'] ?? '', true) ?: [];
                        $field = $change['field'] ?? '';
                        $status = $request['TrangThai'] ?? '';
                        $statusLabels = [
                            'ChoDuyet' => 'Chờ duyệt',
                            'DaDuyet' => 'Đã duyệt',
                            'TuChoi' => 'Từ chối'
                        ];
                        $statusClass = [
                            'ChoDuyet' => 'badge-warning',
                            'DaDuyet' => 'badge-success',
                            'TuChoi' => 'badge-danger'
                        ];
                    ?>
                        <tr>
                            <td><?= $escape(!empty($request['NgayTao']) ? date('d/m/Y H:i', strtotime($request['NgayTao'])) : '—') ?></td>
                            <td><?= $escape($profileFields[$field] ?? 'Thông tin khác') ?></td>
                            <td><?= $escape($displayValue($field, $change['old'] ?? '')) ?></td>
                            <td><?= $escape($displayValue($field, $change['new'] ?? '')) ?></td>
                            <td><?= $escape($change['reason'] ?? '—') ?></td>
                            <td><span class="badge <?= $escape($statusClass[$status] ?? 'badge-info') ?>">
                                <?= $escape($statusLabels[$status] ?? $status) ?>
                            </span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const fieldSelect = document.getElementById('requestField');
    const currentWrap = document.getElementById('selectedCurrentWrap');
    const currentValue = document.getElementById('selectedCurrentValue');
    const newValueGroup = document.getElementById('newValueGroup');
    const newValueHint = document.getElementById('newValueHint');
    const submitButton = document.getElementById('submitRequest');

    function updateSelectedField() {
        const option = fieldSelect.options[fieldSelect.selectedIndex];
        const field = fieldSelect.value;
        const current = option ? (option.dataset.current || '') : '';
        const inputType = {
            NgaySinh: 'date',
            Email: 'email',
            Sdt: 'tel'
        };
        const placeholders = {
            HoTen: 'Nhập họ và tên mới',
            NgaySinh: 'Chọn ngày sinh mới',
            GioiTinh: 'Chọn giới tính mới',
            CCCD: 'Nhập CCCD gồm 12 chữ số',
            DiaChi: 'Nhập địa chỉ mới',
            Email: 'Nhập email mới',
            Sdt: 'Nhập số điện thoại mới'
        };

        currentWrap.hidden = !field;
        currentValue.textContent = current || 'Chưa cập nhật';
        newValueGroup.innerHTML = '';

        const label = document.createElement('label');
        label.className = 'form-label';
        label.htmlFor = 'newValue';
        label.textContent = 'Giá trị mới';
        newValueGroup.appendChild(label);

        let control;
        if (field === 'GioiTinh') {
            control = document.createElement('select');
            control.innerHTML = '<option value="">-- Chọn giới tính --</option><option value="Nam">Nam</option><option value="Nu">Nữ</option>';
        } else {
            control = document.createElement('input');
            control.type = inputType[field] || 'text';
            control.maxLength = field === 'CCCD' ? 12 : (field === 'Sdt' ? 10 : 255);
            if (field === 'CCCD') control.inputMode = 'numeric';
            if (field === 'Sdt') control.inputMode = 'tel';
            if (field === 'NgaySinh') control.max = new Date().toISOString().slice(0, 10);
        }
        control.className = 'form-control';
        control.id = 'newValue';
        control.name = 'new_value';
        control.required = true;
        control.disabled = !field;
        control.placeholder = placeholders[field] || 'Chọn thông tin cần chỉnh sửa trước';
        newValueGroup.appendChild(control);

        const hint = document.createElement('small');
        hint.className = 'request-hint';
        hint.textContent = field === 'NgaySinh' ? 'Ngày sinh phải ở định dạng ngày hợp lệ và không nằm trong tương lai.'
            : field === 'CCCD' ? 'CCCD phải gồm đúng 12 chữ số.'
            : field === 'Sdt' ? 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.'
            : field === 'GioiTinh' ? 'Chọn Nam hoặc Nữ.'
            : 'Nhập thông tin chính xác để cơ quan có thẩm quyền xem xét.';
        newValueGroup.appendChild(hint);
        submitButton.disabled = !field;
    }

    fieldSelect.addEventListener('change', updateSelectedField);
    updateSelectedField();
})();
</script>
