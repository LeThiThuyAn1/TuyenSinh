<?php if (!$registrationOpen): ?><div class="alert alert-warning">Ngoài thời hạn đăng ký nguyện vọng. Vui lòng liên hệ trường hoặc Sở GD&amp;ĐT.</div><?php endif; ?>
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-target" aria-hidden="true"></span> Đăng Ký & Điều Chỉnh Nguyện Vọng Tuyển Sinh Lớp 10</h3>
    </div>
    <p style="color: #64748b; font-size: 14px; margin-bottom: 24px;">
        * Thí sinh được phép đăng ký tối đa <strong>3 nguyện vọng (NV1, NV2, NV3)</strong> vào các trường THPT công lập. Ba nguyện vọng phải chọn 3 trường khác nhau.
    </p>

    <form action="index.php?controller=thisinh&action=savePreferences" method="POST" id="formWishes">
        <label class="form-label" for="participate">Đăng ký dự thi</label>
        <select id="participate" name="participate" class="form-control"><option value="1" <?= !empty($student['DangKyDuThi'])?'selected':'' ?>>Có dự thi</option><option value="0" <?= empty($student['DangKyDuThi'])?'selected':'' ?>>Không dự thi</option></select>
        <?php
        $nvMap = [];
        foreach ($wishes as $w) {
            $nvMap[$w['ThuTuNguyenVong']] = $w['MaTruong'];
        }
        ?>

        <div class="form-group" style="background: #f8fafc; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 20px;">
            <label class="form-label" style="font-size: 16px; color: var(--primary);">
                Nguyện Vọng 1 (Ưu tiên cao nhất) (*)
            </label>
            <select name="nv1" id="selectNV1" class="form-control" required style="font-size: 15px; font-weight: 600;">
                <option value="">-- Chọn trường THPT cho NV1 --</option>
                <?php foreach ($schools as $s): ?>
                <option value="<?= $s['MaDonVi'] ?>" <?= (($nvMap[1] ?? '') === $s['MaDonVi']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['TenDonVi']) ?> (<?= $s['KhuVuc'] ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="background: #f8fafc; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 20px;">
            <label class="form-label" style="font-size: 16px; color: var(--warning);">
                Nguyện Vọng 2 (không bắt buộc)
            </label>
            <select name="nv2" id="selectNV2" class="form-control" style="font-size: 15px; font-weight: 600;">
                <option value="">-- Chọn trường THPT cho NV2 --</option>
                <?php foreach ($schools as $s): ?>
                <option value="<?= $s['MaDonVi'] ?>" <?= (($nvMap[2] ?? '') === $s['MaDonVi']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['TenDonVi']) ?> (<?= $s['KhuVuc'] ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="background: #f8fafc; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 24px;">
            <label class="form-label" style="font-size: 16px; color: var(--danger);">
                Nguyện Vọng 3 (không bắt buộc)
            </label>
            <select name="nv3" id="selectNV3" class="form-control" style="font-size: 15px; font-weight: 600;">
                <option value="">-- Chọn trường THPT cho NV3 --</option>
                <?php foreach ($schools as $s): ?>
                <option value="<?= $s['MaDonVi'] ?>" <?= (($nvMap[3] ?? '') === $s['MaDonVi']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['TenDonVi']) ?> (<?= $s['KhuVuc'] ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 12px;">
            <a href="index.php?controller=thisinh&action=index" class="btn btn-outline">Quay lại</a>
            <button type="submit" class="btn btn-primary" style="padding: 12px 28px; font-size: 15px;">
                <span class="ui-icon icon-save" aria-hidden="true"></span> Lưu Đăng Ký Nguyện Vọng
            </button>
        </div>
    </form>
</div>

<script>
function updateParticipation() {
    const enabled = document.getElementById('participate').value === '1';
    ['selectNV1','selectNV2','selectNV3'].forEach(function (id) { document.getElementById(id).disabled = !enabled; });
    document.getElementById('selectNV1').required = enabled;
}
document.getElementById('participate').addEventListener('change', updateParticipation);
updateParticipation();

const wishSelectIds = ['selectNV1', 'selectNV2', 'selectNV3'];
function updateAvailableSchools(changedSelect) {
    const selectedSchools = new Map();

    // Keep the changed selection; clear later duplicate selections from old data.
    wishSelectIds.forEach(function (id) {
        const select = document.getElementById(id);
        const value = select.value;
        if (!value) return;

        if (selectedSchools.has(value)) {
            if (id === changedSelect && changedSelect) {
                const earlierSelect = document.getElementById(selectedSchools.get(value));
                earlierSelect.value = '';
                selectedSchools.set(value, id);
            } else {
                select.value = '';
            }
        } else {
            selectedSchools.set(value, id);
        }
    });

    wishSelectIds.forEach(function (id) {
        const select = document.getElementById(id);
        Array.from(select.options).forEach(function (option) {
            if (!option.value) return;
            const selectedInOtherWish = selectedSchools.has(option.value) && selectedSchools.get(option.value) !== id;
            option.hidden = selectedInOtherWish;
            option.disabled = selectedInOtherWish;
        });
    });
}

wishSelectIds.forEach(function (id) {
    document.getElementById(id).addEventListener('change', function () {
        updateAvailableSchools(id);
    });
});
updateAvailableSchools();

document.getElementById('formWishes').addEventListener('submit', function(e) {
    if (document.getElementById('participate').value === '0') return;
    const values = ['selectNV1','selectNV2','selectNV3'].map(id=>document.getElementById(id).value);
    const chosen = values.filter(Boolean);
    if (new Set(chosen).size !== chosen.length || (!values[1] && values[2])) {
        e.preventDefault(); alert('Nguyện vọng phải liên tục từ NV1 và không trùng trường.');
    }
});
</script>
