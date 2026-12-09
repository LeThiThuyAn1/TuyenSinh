<?php
$baseUrl = 'index.php?controller=sogddt&action=admission';
$labels = [
    'Thuong' => 'Thường', 'TuyenThang' => 'Tuyển thẳng', 'Chuyen' => 'Chuyên',
    'HopLe' => 'Hợp lệ', 'KhongHopLe' => 'Không hợp lệ',
    'TrungTuyenNV1' => 'Trúng tuyển NV1', 'TrungTuyenNV2' => 'Trúng tuyển NV2',
    'TrungTuyenNV3' => 'Trúng tuyển NV3', 'TrungTuyenBoSung' => 'Trúng tuyển bổ sung',
    'KhongTrungTuyen' => 'Không trúng tuyển', 'ChoDuyet' => 'Chờ duyệt',
    'DaDuyet' => 'Đã duyệt', 'ChuaCongBo' => 'Chưa công bố',
    'DaCongBo' => 'Đã công bố', 'DaNhapHoc' => 'Đã nhập học',
    'KhongNhapHoc' => 'Không nhập học', 'ChuaXacNhan' => 'Chưa xác nhận'
];
$tabNames = ['register' => 'Danh sách đăng ký', 'cutoff' => 'Điểm chuẩn', 'result' => 'Kết quả xét tuyển'];
// Chỉ giữ bộ lọc tương ứng khi chuyển trang.
$query = ['controller' => 'sogddt', 'action' => 'admission', 'tab' => $tab];
if ($tab === 'register') {
    $query['school_id'] = $schoolId;
    $query['wish_order'] = $wishOrder;
    $query['wish_search'] = $wishSearch;
} elseif ($tab === 'cutoff') {
    $query['cutoff_search'] = $cutoffSearch;
} else {
    $query['result_school'] = $resultSchool;
    $query['result_search'] = $resultSearch;
    $query['result_status'] = $resultStatus;
    $query['approval_status'] = $approvalStatus;
    $query['publish_status'] = $publishStatus;
}
?>
<style>
.admission-header { flex-wrap:wrap; gap:12px; }
.admission-tabs { display:flex; flex-wrap:wrap; gap:24px; border-bottom:1px solid #e5e7eb; margin-bottom:20px; }
.admission-tabs a { padding:12px 0; color:#64748b; text-decoration:none; font-weight:600; }
.admission-tabs a.active { border-bottom:3px solid #5144d5; color:#5144d5; }
.admission-filters { display:flex; flex-wrap:wrap; gap:12px; align-items:end; margin-bottom:16px; }
.admission-pagination { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px; margin-top:16px; color:#64748b; }
.admission-pagination nav { display:flex; flex-wrap:wrap; gap:6px; }
</style>
<div class="card" style="background: linear-gradient(135deg, #f0fdf4 0%, #e0e7ff 100%); border-color: #c7d2fe;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
        <div>
            <h3 style="font-size: 20px; font-weight: 800; color: #1e1b4b; margin-bottom: 6px;">
                <span class="ui-icon icon-bolt" aria-hidden="true"></span> Xét tuyển tự động
            </h3>
            <p style="font-size: 14px; color: #4338ca; max-width: 750px;">
               Thực hiện xét tuyển dựa trên điểm xét tuyển, thứ tự nguyện vọng và chỉ tiêu của từng trường THPT.
            </p>
        </div>
        <div style="display: flex; flex-wrap: wrap; gap: 10px;">
            <form method="post" action="index.php?controller=sogddt&action=runAdmission" onsubmit="return confirm('Chạy thuật toán xét tuyển tự động cho toàn bộ kỳ thi?')" style="margin:0;">
                <button type="submit" class="btn btn-primary">
                <span class="ui-icon icon-gear" aria-hidden="true"></span> Chạy xét tuyển tự động
            </button>
            </form>
            <form method="post" action="index.php?controller=sogddt&action=approveAdmission"><button class="btn btn-outline" type="submit" onclick="return confirm('Duyệt toàn bộ kết quả xét tuyển?')">Duyệt kết quả</button></form>
            <form method="post" action="index.php?controller=sogddt&action=publish" onsubmit="return confirm('Công bố kết quả trúng tuyển và điểm chuẩn đến toàn bộ thí sinh?')" style="margin:0;">
                <button type="submit" class="btn btn-success">
                <span class="ui-icon icon-megaphone" aria-hidden="true"></span> Công bố kết quả
            </button>
            </form>
            <form method="post" action="index.php?controller=sogddt&action=demoReset" onsubmit="return confirm('Reset toàn bộ kết quả xét tuyển, điểm chuẩn và xác nhận nhập học để chạy lại xét tuyển từ đầu?')" style="margin:0;">
                <input type="hidden" name="reset_mode" value="admission_only">
                <input type="hidden" name="return_to" value="admission">
                <button type="submit" class="btn btn-danger">Reset xét tuyển (làm lại)</button>
            </form>
        </div>
    </div>
    <?php
    // Chỉ hiển thị trạng thái và lý do cần lưu ý.
    $statusTitle = 'Sẵn sàng xét tuyển';
    $statusColor = '#198754';
    $statusMessage = '';
    if ($admissionChecklist === null) {
        $statusTitle = 'Chưa kiểm tra được điều kiện xét tuyển';
        $statusColor = '#92600e';
    } elseif (!$admissionChecklist['Chưa có thí sinh xác nhận nhập học'] || !$admissionChecklist['Kết quả chưa được công bố']) {
        $statusTitle = 'Không thể chạy lại xét tuyển';
        $statusColor = '#4338ca';
        if (!$admissionChecklist['Kết quả chưa được công bố']) {
            $statusTitle = 'Đã công bố kết quả xét tuyển';
            $statusMessage = 'Không thể chạy lại xét tuyển.';
        }
        if (!$admissionChecklist['Chưa có thí sinh xác nhận nhập học']) {
            $statusMessage = 'Đã có thí sinh xác nhận nhập học. Không thể chạy lại xét tuyển.';
        }
    } else {
        $reasons = [];
        if (!$admissionChecklist['Có nguyện vọng hợp lệ']) {
            $reasons[] = 'Chưa có nguyện vọng hợp lệ';
        }
        if (!$admissionChecklist['Có trường THPT và chỉ tiêu hợp lệ']) {
            $reasons[] = 'Chưa có trường THPT và chỉ tiêu hợp lệ';
        }
        if (!$admissionChecklist['Có thí sinh đủ điều kiện xét tuyển']) {
            $reasons[] = 'Chưa có thí sinh đủ điều kiện xét tuyển';
        }
        if (!empty($reasons)) {
            $statusTitle = 'Chưa thể thực hiện xét tuyển';
            $statusColor = '#92600e';
            $statusMessage = implode('; ', $reasons) . '.';
        }
    }
    ?>
    <div role="status" style="margin-top:14px;padding:10px 14px;border-left:3px solid <?= $statusColor ?>;border-radius:6px;background:#fff;font-size:14px;">
        <strong style="color:<?= $statusColor ?>;"><?= htmlspecialchars($statusTitle) ?></strong>
        <?php if ($statusMessage !== ''): ?>
            <span style="display:block;color:#475569;margin-top:3px;"><?= htmlspecialchars($statusMessage) ?></span>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <nav class="admission-tabs" aria-label="Các danh sách xét tuyển">
        <?php foreach ($tabNames as $tabId => $tabName): ?>
            <a href="<?= $baseUrl ?>&amp;tab=<?= $tabId ?>" class="<?= $tab === $tabId ? 'active' : '' ?>" <?= $tab === $tabId ? 'aria-current="page"' : '' ?>><?= $tabName ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($tab === 'register'): ?>
    <div class="card-header admission-header">
        <h3 class="card-title"><span class="ui-icon icon-users" aria-hidden="true"></span> Thí sinh đăng ký theo trường THPT</h3>
        <?php $excelKind = "wishes"; require("View/shared/excel_list.php"); ?>
    </div>
    <form action="index.php" method="get" class="admission-filters">
        <input type="hidden" name="controller" value="sogddt">
        <input type="hidden" name="action" value="admission">
        <input type="hidden" name="tab" value="register">
        <div>
            <label class="form-label" for="admission-school">Trường THPT</label>
            <select class="form-control" id="admission-school" name="school_id">
                <?php foreach ($schools as $school): ?>
                    <option value="<?= htmlspecialchars($school['MaDonVi']) ?>" <?= $schoolId === $school['MaDonVi'] ? 'selected' : '' ?>><?= htmlspecialchars($school['TenDonVi']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label" for="admission-wish">Nguyện vọng đăng ký vào trường</label>
            <select class="form-control" id="admission-wish" name="wish_order">
                <option value="">Tất cả nguyện vọng</option>
                <?php for ($i = 1; $i <= 3; $i++): ?>
                    <option value="<?= $i ?>" <?= $wishOrder === (string) $i ? 'selected' : '' ?>>NV<?= $i ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label class="form-label" for="wish-search">Tìm thí sinh</label>
            <input class="form-control" id="wish-search" name="wish_search" placeholder="SBD hoặc họ tên" value="<?= htmlspecialchars($wishSearch) ?>">
        </div>
        <button type="submit" class="btn btn-primary">Tìm kiếm</button>
        <a class="btn btn-outline" href="<?= $baseUrl ?>&amp;tab=register">Đặt lại</a>
    </form>
    <?php if ($selectedSchool): ?>
        <p><strong><?= htmlspecialchars($selectedSchool['TenDonVi']) ?></strong> — <?= $total ?> lượt đăng ký theo bộ lọc.</p>
    <?php endif; ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>SBD</th><th>Họ và tên</th><th>Trường THCS</th><th>NV vào trường đang chọn</th><th>NV1</th><th>NV2</th><th>NV3</th><th>Loại diện</th><th>Trạng thái NV</th></tr></thead>
            <tbody>
                <?php foreach ($schoolWishes as $wish): ?>
                    <tr>
                        <td><?= htmlspecialchars($wish['SoBaoDanh'] ?? 'Chưa cấp') ?></td>
                        <td><?= htmlspecialchars($wish['HoTen']) ?></td>
                        <td><?= htmlspecialchars($wish['TruongTHCS'] ?? '—') ?></td>
                        <td><span class="badge badge-info">NV<?= (int) $wish['ThuTuNguyenVong'] ?></span></td>
                        <td><?= htmlspecialchars($wish['NV1'] ?? 'Chưa đăng ký') ?></td>
                        <td><?= htmlspecialchars($wish['NV2'] ?? 'Chưa đăng ký') ?></td>
                        <td><?= htmlspecialchars($wish['NV3'] ?? 'Chưa đăng ký') ?></td>
                        <td><?= htmlspecialchars($labels[$wish['LoaiDien']] ?? $wish['LoaiDien']) ?></td>
                        <td><?= htmlspecialchars($labels[$wish['TrangThai']] ?? $wish['TrangThai']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($schoolWishes)): ?>
                    <tr><td colspan="9"><?= $selectedSchool ? 'Chưa có thí sinh đăng ký phù hợp với bộ lọc.' : 'Chưa có trường THPT hoặc trường được chọn không hợp lệ.' ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($tab === 'cutoff'): ?>
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-target" aria-hidden="true"></span> Điểm chuẩn trúng tuyển các trường THPT</h3>
    </div>
    <form method="get" action="index.php" class="admission-filters">
        <input type="hidden" name="controller" value="sogddt">
        <input type="hidden" name="action" value="admission">
        <input type="hidden" name="tab" value="cutoff">
        <div><label class="form-label" for="cutoff-search">Trường THPT</label>
            <input class="form-control" id="cutoff-search" name="cutoff_search" placeholder="Tìm tên trường" value="<?= htmlspecialchars($cutoffSearch) ?>"></div>
        <button class="btn btn-primary" type="submit">Tìm kiếm</button>
        <a class="btn btn-outline" href="<?= $baseUrl ?>&amp;tab=cutoff">Đặt lại</a>
    </form>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Trường THPT</th>
                    <th>Loại Diện</th>
                    <th>Điểm Chuẩn NV1</th>
                    <th>Điểm Chuẩn NV2</th>
                    <th>Điểm Chuẩn NV3</th>
                    <th>Đã Trúng Tuyển / Chỉ Tiêu</th>
                    <th>Tình Trạng Chỉ Tiêu</th>
                    <th>Trạng Thái</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $grouped = [];
                $cutoffStatus = [];
                foreach ($cutoffs as $c) {
                    $grouped[$c['MaTruong']][$c['ThuTuNguyenVong']] = $c['MucDiem'];
                    $cutoffStatus[$c['MaTruong']]=$c['TrangThai'];
                }
                foreach ($admissionCounts as $schoolCount):
                    $scores = $grouped[$schoolCount['MaTruong']] ?? [];
                    $admitted = (int) $schoolCount['DaTrungTuyen'];
                    $quota = $schoolCount['ChiTieu'];
                    $remaining = $quota === null ? null : (int) $quota - $admitted;
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($schoolCount['TenDonVi']) ?></strong></td>
                    <td><span class="badge badge-info">Thường</span></td>
                    <td><strong style="color: var(--primary); font-size: 15px;"><?= $scores[1] ?? '—' ?></strong></td>
                    <td><strong style="color: var(--warning); font-size: 15px;"><?= $scores[2] ?? '—' ?></strong></td>
                    <td><strong style="color: var(--danger); font-size: 15px;"><?= $scores[3] ?? '—' ?></strong></td>
                    <td><strong><?= $admitted ?> / <?= $quota === null ? 'Chưa đặt' : (int) $quota ?></strong></td>
                    <td>
                        <?php if ($remaining === null): ?>
                            <span class="badge badge-warning">Chưa có chỉ tiêu</span>
                        <?php elseif ($remaining > 0): ?>
                            <span class="badge badge-warning">Còn thiếu <?= $remaining ?></span>
                        <?php elseif ($remaining === 0): ?>
                            <span class="badge badge-success">Đủ chỉ tiêu</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Vượt <?= -$remaining ?></span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-info"><?= empty($scores) ? 'Chưa có điểm chuẩn' : (($cutoffStatus[$schoolCount['MaTruong']]??'')==='ChinhThuc'?'Chính thức':'Tạm thời') ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($admissionCounts)): ?><tr><td colspan="8">Không có trường phù hợp.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-award" aria-hidden="true"></span> Danh sách kết quả xét tuyển</h3>
    </div>
    <form method="get" action="index.php" class="admission-filters">
        <input type="hidden" name="controller" value="sogddt">
        <input type="hidden" name="action" value="admission">
        <input type="hidden" name="tab" value="result">
        <div><label class="form-label" for="result-search">Tìm thí sinh</label>
            <input class="form-control" id="result-search" name="result_search" placeholder="SBD hoặc họ tên" value="<?= htmlspecialchars($resultSearch) ?>"></div>
        <div><label class="form-label" for="result-school">Trường trúng tuyển</label>
            <select class="form-control" id="result-school" name="result_school">
                <option value="">Tất cả trường</option>
                <?php foreach ($schools as $school): ?>
                    <option value="<?= htmlspecialchars($school['MaDonVi']) ?>" <?= $resultSchool === $school['MaDonVi'] ? 'selected' : '' ?>><?= htmlspecialchars($school['TenDonVi']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <?php
        $resultFilters = [
            ['result_status', 'Kết quả xét tuyển', $resultStatus, ['' => 'Tất cả kết quả', 'TrungTuyen' => 'Tất cả trúng tuyển', 'TrungTuyenNV1' => 'Trúng tuyển NV1', 'TrungTuyenNV2' => 'Trúng tuyển NV2', 'TrungTuyenNV3' => 'Trúng tuyển NV3', 'TrungTuyenBoSung' => 'Trúng tuyển bổ sung', 'KhongTrungTuyen' => 'Không trúng tuyển']],
            ['approval_status', 'Phê duyệt', $approvalStatus, ['' => 'Tất cả', 'ChoDuyet' => 'Chờ duyệt', 'DaDuyet' => 'Đã duyệt']],
            ['publish_status', 'Công bố', $publishStatus, ['' => 'Tất cả', 'ChuaCongBo' => 'Chưa công bố', 'DaCongBo' => 'Đã công bố']]
        ];
        foreach ($resultFilters as $filter): ?>
            <div><label class="form-label" for="<?= $filter[0] ?>"><?= $filter[1] ?></label>
                <select class="form-control" name="<?= $filter[0] ?>" id="<?= $filter[0] ?>">
                    <?php foreach ($filter[3] as $value => $label): ?>
                        <option value="<?= htmlspecialchars($value) ?>" <?= $filter[2] === $value ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </select></div>
        <?php endforeach; ?>
        <button class="btn btn-primary" type="submit">Tìm kiếm</button>
        <a class="btn btn-outline" href="<?= $baseUrl ?>&amp;tab=result">Đặt lại</a>
    </form>
    <p style="font-size:14px;color:#64748b;margin-bottom:12px;">Bộ lọc trường chỉ áp dụng cho thí sinh trúng tuyển. Để xem thí sinh không trúng tuyển, chọn Tất cả trường.</p>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>SBD</th>
                    <th>Họ và Tên</th>
                    <th>Trường THCS</th>
                    <th>Điểm Xét Tuyển</th>
                    <th>Trường Trúng Tuyển</th>
                    <th>Kết Quả Xét Tuyển</th>
                    <th>Phê Duyệt / Công Bố</th>
                    <th>Xác Nhận Nhập Học</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $r): ?>
                <?php $isAdmitted = str_starts_with($r['KetQua'], 'TrungTuyen'); ?>
                <tr>
                    <td><code><?= htmlspecialchars($r['SoBaoDanh']) ?></code></td>
                    <td><strong><?= htmlspecialchars($r['HoTen']) ?></strong></td>
                    <td><?= htmlspecialchars($r['TruongTHCS'] ?? '') ?></td>
                    <td><strong style="color: var(--primary); font-size: 16px;"><?= htmlspecialchars($r['DiemXetTuyen']) ?></strong></td>
                    <td><?= $isAdmitted ? htmlspecialchars($r['TruongTrungTuyen'] ?? '—') : '—' ?></td>
                    <td>
                        <span class="badge <?= $isAdmitted ? 'badge-success' : 'badge-danger' ?>">
                            <?= htmlspecialchars($labels[$r['KetQua']] ?? $r['KetQua']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge <?= $r['TrangThaiCongBo'] === 'DaCongBo' ? 'badge-success' : 'badge-warning' ?>">
                            <?= htmlspecialchars(($labels[$r['TrangThaiDuyet']] ?? $r['TrangThaiDuyet']).' / '.($labels[$r['TrangThaiCongBo']] ?? $r['TrangThaiCongBo'])) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($isAdmitted): ?>
                            <span class="badge <?= ($r['TrangThaiXacNhan'] ?? '') === 'DaNhapHoc' ? 'badge-primary' : 'badge-outline' ?>">
                                <?= htmlspecialchars($labels[$r['TrangThaiXacNhan'] ?? ''] ?? $r['TrangThaiXacNhan'] ?? 'Chưa xác nhận') ?>
                            </span>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($results)): ?><tr><td colspan="8">Không có kết quả phù hợp.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <?php
    $first = 0;
    $last = 0;
    if ($total > 0) {
        $first = ($page - 1) * $pageSize + 1;
        $last = min($page * $pageSize, $total);
    }
    $unit = 'kết quả';
    if ($tab === 'register') {
        $unit = 'lượt đăng ký';
    } elseif ($tab === 'cutoff') {
        $unit = 'trường';
    }
    ?>
    <div class="admission-pagination">
        <span>Hiển thị <?= $first ?>–<?= $last ?> / <?= $total ?> <?= $unit ?> — Trang <?= $page ?>/<?= $pages ?></span>
        <?php if ($pages > 1): ?>
            <nav aria-label="Phân trang">
                <?php if ($page > 1):
                    $query[$pageKey] = $page - 1; ?>
                    <a class="btn btn-outline btn-sm" href="index.php?<?= htmlspecialchars(http_build_query($query)) ?>">Trang trước</a>
                <?php endif; ?>
                <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++):
                    $query[$pageKey] = $i; ?>
                    <a class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-outline' ?>" href="index.php?<?= htmlspecialchars(http_build_query($query)) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
                <?php endfor; ?>
                <?php if ($page < $pages):
                    $query[$pageKey] = $page + 1; ?>
                    <a class="btn btn-outline btn-sm" href="index.php?<?= htmlspecialchars(http_build_query($query)) ?>">Trang sau</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>
