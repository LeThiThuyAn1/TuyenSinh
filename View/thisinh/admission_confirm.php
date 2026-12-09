<div class="card enrollment-confirm-card">
    <div class="card-header">
        <h3 class="card-title">Kiểm tra thông tin xác nhận nhập học</h3>
        <span class="badge <?= $selectedStatus === 'DaNhapHoc' ? 'badge-success' : 'badge-warning' ?>">
            <?= $selectedStatus === 'DaNhapHoc' ? 'Lựa chọn: Nhập học' : 'Lựa chọn: Không nhập học' ?>
        </span>
    </div>

    <p class="confirm-intro">
        Vui lòng kiểm tra lại thông tin bên dưới trước khi xác nhận lựa chọn của bạn.
        Sau khi xác nhận, hệ thống sẽ ghi nhận trạng thái nhập học.
    </p>

    <div class="confirm-details">
        <div><span>Họ và tên</span><strong><?= htmlspecialchars($student['HoTen'] ?? '') ?></strong></div>
        <div><span>Số báo danh</span><strong><?= htmlspecialchars($student['SoBaoDanh'] ?? '') ?></strong></div>
        <div><span>Mã thí sinh</span><strong><?= htmlspecialchars($student['MaThiSinh'] ?? '') ?></strong></div>
        <div><span>Trường THPT trúng tuyển</span><strong><?= htmlspecialchars($admission['TenTruongTHPT'] ?? '') ?></strong></div>
        <div><span>Kết quả xét tuyển</span><strong><?= htmlspecialchars($admission['KetQua'] ?? '') ?></strong></div>
        <div><span>Điểm xét tuyển</span><strong><?= htmlspecialchars((string)($admission['DiemXetTuyen'] ?? '')) ?> điểm</strong></div>
    </div>

    <div class="confirm-choice <?= $selectedStatus === 'DaNhapHoc' ? 'choice-yes' : 'choice-no' ?>">
        <strong><?= $selectedStatus === 'DaNhapHoc' ? 'Bạn xác nhận sẽ nhập học tại trường đã trúng tuyển.' : 'Bạn xác nhận không nhập học tại trường đã trúng tuyển.' ?></strong>
        <p><?= $selectedStatus === 'DaNhapHoc'
            ? 'Hệ thống sẽ lưu trạng thái “Đã nhập học” sau khi bạn bấm nút xác nhận cuối cùng.'
            : 'Hệ thống sẽ lưu trạng thái “Không nhập học” sau khi bạn bấm nút xác nhận cuối cùng.' ?></p>
    </div>

    <form method="post" action="index.php?controller=thisinh&action=confirmEnrollment" class="confirm-actions">
        <input type="hidden" name="status" value="<?= htmlspecialchars($selectedStatus) ?>">
        <a class="btn btn-outline" href="index.php?controller=thisinh&action=admission">Quay lại</a>
        <button type="submit" class="btn <?= $selectedStatus === 'DaNhapHoc' ? 'btn-success' : 'btn-primary' ?>">
            Xác nhận lựa chọn
        </button>
    </form>
</div>

<style>
.enrollment-confirm-card{max-width:900px;margin:0 auto;padding:24px}
.enrollment-confirm-card .card-header{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.confirm-intro{color:#64748b;line-height:1.65;margin-bottom:20px}
.confirm-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.confirm-details>div{display:flex;flex-direction:column;gap:5px;padding:14px;border:1px solid #e2e8f0;background:#f8fafc;border-radius:9px}
.confirm-details span{font-size:12px;color:#64748b}
.confirm-details strong{font-size:14px;color:#1e293b}
.confirm-choice{margin-top:18px;padding:16px;border-radius:10px;line-height:1.6}
.confirm-choice p{margin-top:5px;font-size:13px}
.choice-yes{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46}
.choice-no{background:#fff7ed;border:1px solid #fed7aa;color:#9a3412}
.confirm-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:22px}
@media(max-width:650px){.enrollment-confirm-card{padding:16px}.confirm-details{grid-template-columns:1fr}.confirm-actions{flex-direction:column-reverse}.confirm-actions .btn{width:100%;text-align:center}}
</style>
