<div class="supplementary-page">
    <section class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title"><span class="ui-icon icon-target" aria-hidden="true"></span> Xét tuyển bổ sung lớp 10</h3>
                <p class="supplementary-subtitle">
                    Trường THPT kiểm tra chỉ tiêu còn thiếu, danh sách thí sinh đủ điều kiện và thực hiện xét tuyển bổ sung.
                </p>
            </div>
            <span class="badge badge-primary">Đợt 2</span>
        </div>

        <?php if (($_SESSION['user']['VaiTro'] ?? '') === 'Admin'): ?>
        <form method="GET" action="index.php" class="school-filter">
            <input type="hidden" name="controller" value="thpt">
            <input type="hidden" name="action" value="supplementary">
            <label class="form-label" for="supplementary-school">Trường THPT</label>
            <select class="form-control" id="supplementary-school" name="school_id" onchange="this.form.submit()">
                <?php foreach ($schools as $school): ?>
                    <option value="<?= htmlspecialchars($school['MaDonVi']) ?>" <?= $currentSchool === $school['MaDonVi'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($school['TenDonVi']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php endif; ?>

        <?php if (empty($overview['school'])): ?>
            <div class="alert alert-warning">Không tìm thấy thông tin trường THPT hoặc trường đã ngừng hoạt động.</div>
        <?php else: ?>
            <div class="selected-school">
                <span class="summary-label">Trường đang thực hiện xét tuyển</span>
                <strong><?= htmlspecialchars($overview['school']['TenDonVi']) ?></strong>
            </div>

            <div class="supplementary-stats">
                <div class="supplementary-stat">
                    <span>Chỉ tiêu tuyển sinh</span>
                    <strong><?= (int)$overview['quota'] ?></strong>
                    <small>Chỉ tiêu thường đang có hiệu lực</small>
                </div>
                <div class="supplementary-stat">
                    <span>Đã xác nhận nhập học</span>
                    <strong><?= (int)$overview['confirmed'] ?></strong>
                    <small>Thí sinh đã xác nhận vào trường</small>
                </div>
                <div class="supplementary-stat stat-highlight">
                    <span>Chỉ tiêu còn thiếu</span>
                    <strong><?= (int)$overview['remaining'] ?></strong>
                    <small>Chỉ tiêu trừ số đã xác nhận nhập học</small>
                </div>
                <div class="supplementary-stat">
                    <span>Thí sinh đủ điều kiện</span>
                    <strong><?= count($overview['candidates']) ?></strong>
                    <small>Có nguyện vọng hợp lệ vào trường</small>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <?php if (!empty($overview['school'])): ?>
    <section class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Danh sách thí sinh xem xét bổ sung</h3>
                <p class="supplementary-subtitle">
                    Danh sách được sắp xếp theo điểm xét tuyển giảm dần; nếu bằng điểm, ưu tiên thứ tự nguyện vọng của trường, sau đó theo số báo danh.
                </p>
            </div>
            <span class="badge badge-primary"><?= count($overview['candidates']) ?> thí sinh</span>
        </div>

        <div class="supplementary-status">
            <?php if (!$overview['mainRoundReady']): ?>
                <span class="status-dot status-warning"></span>
                Chưa thể xét bổ sung: kết quả xét tuyển chính thức chưa được công bố đầy đủ.
            <?php elseif (!$supplementaryOpen): ?>
                <span class="status-dot status-warning"></span>
                Đợt xét tuyển bổ sung hiện chưa mở. Vui lòng kiểm tra thời hạn đợt 2 và thời hạn xác nhận nhập học.
            <?php elseif ((int)$overview['remaining'] <= 0): ?>
                <span class="status-dot status-muted"></span>
                Trường đã đủ chỉ tiêu, hiện không còn chỉ tiêu xét tuyển bổ sung.
            <?php elseif ((int)$overview['pending'] > 0): ?>
                <span class="status-dot status-warning"></span>
                Danh sách xét tuyển bổ sung trước đó vẫn đang chờ Sở duyệt/công bố hoặc thí sinh xác nhận. Chưa thể chạy đợt tiếp theo.
            <?php else: ?>
                <span class="status-dot status-success"></span>
                Đủ điều kiện thực hiện xét tuyển bổ sung.
            <?php endif; ?>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Số báo danh</th>
                        <th>Họ và tên</th>
                        <th>CCCD</th>
                        <th>Trường THCS</th>
                        <th>Điểm Toán</th>
                        <th>Điểm Văn</th>
                        <th>Điểm Anh</th>
                        <th>Điểm xét tuyển</th>
                        <th>NV tại trường</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($overview['candidates'])): ?>
                    <tr>
                        <td colspan="10" class="empty-cell">Không có thí sinh đủ điều kiện và có nguyện vọng hợp lệ vào trường này.</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($overview['candidates'] as $index => $candidate): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><code><?= htmlspecialchars($candidate['SoBaoDanh']) ?></code></td>
                            <td><strong><?= htmlspecialchars($candidate['HoTen']) ?></strong></td>
                            <td><?= htmlspecialchars($candidate['CCCD'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($candidate['TruongTHCS'] ?? '—') ?></td>
                            <td><?= $candidate['DiemToan'] !== null ? htmlspecialchars((string)$candidate['DiemToan']) : '—' ?></td>
                            <td><?= $candidate['DiemVan'] !== null ? htmlspecialchars((string)$candidate['DiemVan']) : '—' ?></td>
                            <td><?= $candidate['DiemAnh'] !== null ? htmlspecialchars((string)$candidate['DiemAnh']) : '—' ?></td>
                            <td><strong class="score-value"><?= htmlspecialchars((string)$candidate['DiemXetTuyen']) ?></strong></td>
                            <td><span class="badge badge-primary">NV<?= (int)$candidate['ThuTuNguyenVongPhuHop'] ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="supplementary-footer">
            <div class="supplementary-explain">
                <strong>Nguyên tắc xử lý</strong>
                <p>Hệ thống chỉ xét thí sinh chưa trúng tuyển ở đợt chính thức hoặc đã chọn không nhập học, chưa xác nhận nhập học tại trường khác và có nguyện vọng hợp lệ vào trường đang xét. Hệ thống xếp theo điểm xét tuyển giảm dần; nếu bằng điểm thì ưu tiên thứ tự nguyện vọng tại trường, sau đó theo số báo danh. Số lượng được chọn không vượt quá chỉ tiêu còn thiếu.</p>
                <p>Kết quả sau khi chạy sẽ ở trạng thái chờ Sở GD&amp;ĐT duyệt và công bố. Sau khi công bố, thí sinh có thể tra cứu kết quả và thực hiện xác nhận nhập học.</p>
            </div>

            <?php
                $canRunSupplementary = !empty($overview['mainRoundReady'])
                    && !empty($supplementaryOpen)
                    && (int)$overview['remaining'] > 0
                    && (int)$overview['pending'] === 0
                    && !empty($overview['candidates']);
            ?>
            <form action="index.php?controller=thpt&action=runSupplementary" method="POST">
                <input type="hidden" name="school_id" value="<?= htmlspecialchars($currentSchool) ?>">
                <button type="submit" class="btn btn-primary" <?= $canRunSupplementary ? '' : 'disabled' ?>
                    onclick="return confirm('Hệ thống sẽ xếp hạng thí sinh theo điểm xét tuyển và ghi nhận danh sách trúng tuyển bổ sung trong phạm vi chỉ tiêu còn thiếu. Bạn có chắc chắn muốn thực hiện?')">
                    <span class="ui-icon icon-play" aria-hidden="true"></span>
                    Thực hiện xét tuyển bổ sung
                </button>
            </form>
        </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($overview['school'])): ?>
    <section class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Kết quả xét tuyển bổ sung đã lập</h3>
                <p class="supplementary-subtitle">Danh sách thí sinh được hệ thống xác định trúng tuyển bổ sung. Kết quả cần được Sở GD&amp;ĐT duyệt và công bố trước khi thí sinh tra cứu.</p>
            </div>
            <span class="badge badge-primary"><?= count($supplementaryResults) ?> kết quả</span>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Số báo danh</th>
                        <th>Họ và tên</th>
                        <th>Điểm xét tuyển</th>
                        <th>Kết quả</th>
                        <th>Trạng thái duyệt</th>
                        <th>Công bố</th>
                        <th>Xác nhận nhập học</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($supplementaryResults)): ?>
                    <tr><td colspan="7" class="empty-cell">Chưa có kết quả xét tuyển bổ sung nào được lập cho trường.</td></tr>
                    <?php else: ?>
                        <?php foreach ($supplementaryResults as $result): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($result['SoBaoDanh']) ?></code></td>
                            <td><strong><?= htmlspecialchars($result['HoTen']) ?></strong></td>
                            <td><strong class="score-value"><?= htmlspecialchars((string)$result['DiemXetTuyen']) ?></strong></td>
                            <td><span class="badge badge-success">Trúng tuyển bổ sung</span></td>
                            <td><?= htmlspecialchars($result['TrangThaiDuyet'] ?? 'ChoDuyet') ?></td>
                            <td><?= htmlspecialchars($result['TrangThaiCongBo'] ?? 'ChuaCongBo') ?></td>
                            <td><?= htmlspecialchars($result['TrangThaiXacNhan'] ?? 'Chưa xác nhận') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endif; ?>
</div>

<style>
.supplementary-page{display:flex;flex-direction:column;gap:20px}
.supplementary-page .card{padding:22px;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 2px 8px rgba(15,23,42,.05)}
.supplementary-page .card-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:18px}
.supplementary-subtitle{color:#64748b;font-size:13px;line-height:1.6;margin:7px 0 0}
.school-filter{display:flex;align-items:center;gap:12px;margin:14px 0 18px;max-width:560px}
.school-filter .form-label{margin:0;white-space:nowrap}
.school-filter select{max-width:360px}
.selected-school{padding:13px 16px;border:1px solid #e2e8f0;background:#f8fafc;border-radius:10px;display:flex;flex-direction:column;gap:5px;margin:14px 0 18px}
.selected-school strong{font-size:17px;color:#0f172a}
.summary-label{font-size:12px;color:#64748b}
.supplementary-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.supplementary-stat{padding:15px;border:1px solid #e2e8f0;border-radius:10px;background:#fff;display:flex;flex-direction:column;gap:6px}
.supplementary-stat span{font-size:13px;color:#64748b}
.supplementary-stat strong{font-size:26px;color:#0f172a}
.supplementary-stat small{font-size:11px;color:#94a3b8;line-height:1.4}
.stat-highlight{background:#eff6ff;border-color:#bfdbfe}
.stat-highlight strong{color:#1d4ed8}
.supplementary-status{padding:12px 14px;border-radius:9px;background:#f8fafc;border:1px solid #e2e8f0;margin:0 0 16px;font-size:13px;color:#475569;display:flex;align-items:center;gap:9px}
.status-dot{width:9px;height:9px;border-radius:50%;display:inline-block;flex:0 0 9px}
.status-warning{background:#f59e0b}.status-muted{background:#94a3b8}.status-success{background:#10b981}
.empty-cell{text-align:center;color:#94a3b8;padding:24px!important}
.score-value{color:var(--primary);font-size:15px}
.supplementary-footer{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;margin-top:18px;padding-top:18px;border-top:1px solid #e2e8f0}
.supplementary-explain{max-width:760px}
.supplementary-explain strong{font-size:14px}
.supplementary-explain p{margin:6px 0 0;color:#64748b;font-size:12px;line-height:1.6}
.supplementary-footer form{flex:0 0 auto}
.supplementary-footer button{white-space:nowrap;min-height:42px;padding:10px 18px;font-weight:600}
@media(max-width:950px){.supplementary-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.supplementary-footer{align-items:stretch;flex-direction:column}.supplementary-footer form button{width:100%}}
@media(max-width:600px){.supplementary-page .card{padding:15px}.supplementary-stats{grid-template-columns:1fr}.school-filter{align-items:stretch;flex-direction:column}.school-filter select{max-width:none}.supplementary-page .card-header{flex-direction:column}}
</style>
