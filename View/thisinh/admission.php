<div class="admission-page">
    <?php if (!$admission): ?>
        <section class="card admission-empty">
            <div class="admission-empty-icon">⏳</div>
            <h3>Kết quả xét tuyển đang được xử lý</h3>
            <p>Sở Giáo dục & Đào tạo chưa công bố kết quả trúng tuyển của bạn. Vui lòng quay lại sau.</p>
        </section>
    <?php else:
        $isAdmitted = str_starts_with((string)($admission['KetQua'] ?? ''), 'TrungTuyen');
        $isSupplementary = ($admission['DotXetTuyen'] ?? '') === 'BoSung';
        $status = $admission['TrangThaiXacNhan'] ?? '';
        $isConfirmed = $status === 'DaNhapHoc';
        $isDeclined = $status === 'KhongNhapHoc';
        $schoolName = $admission['TenTruongTHPT'] ?? $admission['TruongTrungTuyen'] ?? 'Chưa có thông tin';
    ?>

        <section class="admission-notice <?= $isAdmitted ? 'notice-success' : 'notice-info' ?>">
            <?= $isAdmitted
                ? ($isSupplementary
                    ? 'Bạn đã trúng tuyển theo diện xét tuyển bổ sung. Vui lòng xem thông tin và thực hiện lựa chọn nhập học.'
                    : 'Kết quả trúng tuyển đã được công bố. Vui lòng xem thông tin và thực hiện lựa chọn nhập học.')
                : 'Kết quả xét tuyển đã được công bố. Bạn chưa trúng tuyển trong đợt này.' ?>
        </section>

        <!-- Khung 1: Kết quả trúng tuyển -->
        <section class="card admission-result-card">
            <div class="card-header">
                <h3 class="card-title"><span class="ui-icon icon-graduation" aria-hidden="true"></span> Kết quả trúng tuyển</h3>
                <span class="admission-pill <?= $isAdmitted ? 'pill-success' : 'pill-muted' ?>">
                    <?= $isAdmitted ? 'Đã trúng tuyển' : 'Chưa trúng tuyển' ?>
                </span>
            </div>

            <div class="admission-result <?= $isAdmitted ? 'result-success' : 'result-muted' ?>">
                <div class="result-symbol"><?= $isAdmitted ? '✓' : 'i' ?></div>
                <h2><?= $isAdmitted ? 'CHÚC MỪNG BẠN ĐÃ TRÚNG TUYỂN!' : 'BẠN CHƯA TRÚNG TUYỂN ĐỢT NÀY' ?></h2>
                <?php if ($isAdmitted): ?>
                    <p>Trúng tuyển vào</p>
                    <strong class="admission-school"><?= htmlspecialchars($schoolName) ?></strong>
                    <div class="admission-extra-info">
                        <div>
                            <span class="summary-label">Số báo danh</span>
                            <strong><?= htmlspecialchars($student['SoBaoDanh'] ?? '—') ?></strong>
                        </div>
                        <div>
                            <span class="summary-label">Điểm xét tuyển</span>
                            <strong><?= htmlspecialchars((string)($admission['DiemXetTuyen'] ?? '—')) ?> điểm</strong>
                        </div>
                        <div>
                            <span class="summary-label">Kết quả</span>
                            <strong><?= $isSupplementary ? 'Trúng tuyển bổ sung' : htmlspecialchars((string)($admission['KetQua'] ?? '—')) ?></strong>
                        </div>
                    </div>
                <?php else: ?>
                    <p>Kết quả xét tuyển của bạn hiện chưa đạt điều kiện trúng tuyển.</p>
                    <p class="admission-score">Điểm xét tuyển: <strong><?= htmlspecialchars((string)($admission['DiemXetTuyen'] ?? '—')) ?></strong></p>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($isAdmitted): ?>
        <!-- Khung 2: Xác nhận nhập học, tách riêng hoàn toàn với khung kết quả -->
        <section class="card enrollment-card">
            <div class="card-header">
                <h3 class="card-title"><span class="ui-icon icon-clipboard" aria-hidden="true"></span> Xác nhận nhập học</h3>
                <?php if ($isConfirmed): ?>
                    <span class="admission-pill pill-success">Đã xác nhận nhập học</span>
                <?php elseif ($isDeclined): ?>
                    <span class="admission-pill pill-danger">Đã chọn không nhập học</span>
                <?php else: ?>
                    <span class="admission-pill pill-warning">Chưa lựa chọn</span>
                <?php endif; ?>
            </div>

            <?php if ($isConfirmed || $isDeclined): ?>
                <div class="saved-choice <?= $isConfirmed ? 'saved-yes' : 'saved-no' ?>">
                    <strong><?= $isConfirmed
                        ? 'Bạn đã xác nhận nhập học thành công.'
                        : 'Hệ thống đã ghi nhận lựa chọn không nhập học của bạn.' ?></strong>
                    <p><?= $isConfirmed
                        ? 'Trạng thái “Đã nhập học” đã được lưu trên hệ thống.'
                        : 'Trạng thái “Không nhập học” đã được lưu trên hệ thống.' ?></p>
                    <?php if (!empty($admission['ThoiGianXacNhan'])): ?>
                        <small>Thời gian ghi nhận: <?= date('d/m/Y H:i', strtotime($admission['ThoiGianXacNhan'])) ?></small>
                    <?php endif; ?>
                </div>
                <p class="locked-choice-note"><span aria-hidden="true">🔒</span> Lựa chọn đã được ghi nhận. Bạn không thể thay đổi hoặc gửi lại.</p>
            <?php else: ?>
                <p class="enrollment-instruction">
                    Vui lòng chọn phương án nhập học bên dưới. Hệ thống sẽ hiển thị thông tin chi tiết
                    để bạn kiểm tra trước khi xác nhận lần cuối.
                </p>
                <div class="enrollment-actions">
                    <a class="btn btn-success" href="index.php?controller=thisinh&action=enrollmentConfirm&status=DaNhapHoc">
                        Xác nhận nhập học
                    </a>
                    <a class="btn btn-outline" href="index.php?controller=thisinh&action=enrollmentConfirm&status=KhongNhapHoc">
                        Không nhập học
                    </a>
                </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
.admission-page{display:flex;flex-direction:column;gap:20px}
.admission-empty{padding:54px 24px;text-align:center}
.admission-empty-icon{font-size:48px;margin-bottom:12px}
.admission-empty h3{font-size:20px;margin-bottom:8px}
.admission-empty p{color:#64748b}
.admission-notice{padding:14px 18px;border-radius:10px;font-size:14px;line-height:1.55}
.notice-success{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46}
.notice-info{background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af}
.admission-result-card,.enrollment-card{padding:22px}
.admission-result-card .card-header,.enrollment-card .card-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
.admission-pill{display:inline-flex;align-items:center;padding:6px 12px;border-radius:999px;font-size:12px;font-weight:700;white-space:nowrap}
.pill-success{background:#d1fae5;color:#065f46}.pill-muted{background:#e2e8f0;color:#475569}
.pill-warning{background:#fef3c7;color:#92400e}.pill-danger{background:#fee2e2;color:#991b1b}
.admission-result{border:1.5px solid;border-radius:14px;padding:30px 20px;text-align:center}
.result-success{background:#ecfdf5;border-color:#10b981;color:#065f46}
.result-muted{background:#f8fafc;border-color:#cbd5e1;color:#334155}
.result-symbol{width:54px;height:54px;display:flex;align-items:center;justify-content:center;border:3px solid currentColor;border-radius:50%;font-size:34px;font-weight:700;margin:0 auto 14px}
.admission-result h2{font-size:22px;font-weight:800;margin-bottom:12px}
.admission-result p{margin:7px 0}
.admission-school{display:block;font-size:21px;margin:7px 0 18px}
.admission-extra-info{max-width:760px;margin:18px auto 0;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;text-align:left}
.admission-extra-info>div{padding:12px 14px;border:1px solid rgba(6,95,70,.16);background:rgba(255,255,255,.65);border-radius:9px;display:flex;flex-direction:column;gap:5px}
.summary-label{font-size:12px;opacity:.8}
.admission-extra-info strong{font-size:14px;overflow-wrap:anywhere}
.enrollment-card{border:1px solid #e2e8f0}
.saved-choice{padding:18px;border-radius:10px;line-height:1.65}
.saved-choice p{margin:6px 0}
.saved-choice small{display:block;margin-top:8px}
.saved-yes{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46}
.saved-no{background:#fff7ed;border:1px solid #fed7aa;color:#9a3412}
.locked-choice-note{margin:12px 0 0;color:#64748b;font-size:13px}
.enrollment-instruction{margin:0;color:#64748b;font-size:14px;line-height:1.65}
.enrollment-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
@media(max-width:700px){
    .admission-result-card,.enrollment-card{padding:16px}
    .admission-result h2{font-size:18px}
    .admission-school{font-size:18px}
    .admission-extra-info{grid-template-columns:1fr}
}
</style>
