<?php
$queryBase = http_build_query([
    'school' => $filters['school'] ?? '',
    'subject' => $filters['subject'] ?? '',
    'region' => $filters['region'] ?? '',
    'year' => $filters['year'] ?? '',
    'min_score' => $filters['min_score'] ?? '',
    'max_score' => $filters['max_score'] ?? ''
]);
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-chart" aria-hidden="true"></span> Xem Báo Cáo Điểm Thi Tuyển Sinh Lớp 10</h3>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="index.php?controller=chamthi&amp;action=index" class="btn btn-primary btn-sm">Công bố điểm thi</a>
        <?php if (empty($report['error']) && empty($report['empty'])): ?>
            <a href="index.php?controller=sogddt&action=exportScoreReport&format=excel&<?= $queryBase ?>" class="btn btn-success btn-sm">
                <span class="ui-icon icon-download" aria-hidden="true"></span> Xuất Excel
            </a>
            <a href="index.php?controller=sogddt&action=exportScoreReport&format=pdf&<?= $queryBase ?>" target="_blank" class="btn btn-primary btn-sm">
                <span class="ui-icon icon-print" aria-hidden="true"></span> Xuất PDF
            </a>
        <?php endif; ?>
        </div>
    </div>

    <!-- BỘ LỌC TIÊU CHÍ BÁO CÁO (Bước 2 & 3) -->
    <form method="GET" action="index.php" style="background: #f8fafc; padding: 16px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 20px;">
        <input type="hidden" name="controller" value="sogddt">
        <input type="hidden" name="action" value="statistics">

        <div class="form-row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Trường THPT</label>
                <select name="school" class="form-control">
                    <option value="">-- Tất cả trường THPT --</option>
                    <?php foreach ($filterOptions['schools'] as $sch): ?>
                    <option value="<?= htmlspecialchars($sch['MaDonVi']) ?>" <?= ($filters['school'] ?? '') === $sch['MaDonVi'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($sch['TenDonVi']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Môn thi</label>
                <select name="subject" class="form-control">
                    <option value="">-- Tất cả môn thi --</option>
                    <?php foreach ($filterOptions['subjects'] as $sub): ?>
                    <option value="<?= htmlspecialchars($sub['MaMonThi']) ?>" <?= ($filters['subject'] ?? '') === $sub['MaMonThi'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($sub['TenMonThi']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Khu vực</label>
                <select name="region" class="form-control">
                    <option value="">-- Tất cả khu vực --</option>
                    <?php foreach ($filterOptions['regions'] as $reg): ?>
                    <option value="<?= htmlspecialchars($reg) ?>" <?= ($filters['region'] ?? '') === $reg ? 'selected' : '' ?>>
                        <?= htmlspecialchars($reg) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Năm học</label>
                <select name="year" class="form-control">
                    <option value="">-- Tất cả năm học --</option>
                    <?php foreach ($filterOptions['years'] as $yr): ?>
                    <option value="<?= htmlspecialchars($yr) ?>" <?= (string)($filters['year'] ?? '') === (string)$yr ? 'selected' : '' ?>>
                        <?= htmlspecialchars($yr) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Điểm từ</label>
                <input type="number" step="0.25" min="0" max="10" name="min_score" class="form-control" placeholder="0.00" value="<?= htmlspecialchars($filters['min_score'] ?? '') ?>">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Đến điểm</label>
                <input type="number" step="0.25" min="0" max="10" name="max_score" class="form-control" placeholder="10.00" value="<?= htmlspecialchars($filters['max_score'] ?? '') ?>">
            </div>
        </div>

        <div style="margin-top: 14px; display: flex; gap: 10px;">
            <button type="submit" class="btn btn-primary btn-sm"><span class="ui-icon icon-search" aria-hidden="true"></span> Xem Báo Cáo</button>
            <a href="index.php?controller=sogddt&action=statistics" class="btn btn-outline btn-sm"><span class="ui-icon icon-refresh" aria-hidden="true"></span> Đặt Lại Bộ Lọc</a>
        </div>
    </form>

    <?php if (!empty($report['error'])): ?>
        <!-- Exception 4.1: Lỗi truy xuất dữ liệu -->
        <div class="alert alert-danger" style="position: static;">
            <span class="ui-icon icon-close" aria-hidden="true"></span> <strong>Lỗi truy xuất dữ liệu:</strong> <?= htmlspecialchars($report['message']) ?>
        </div>
    <?php elseif (!empty($report['empty'])): ?>
        <!-- Alternative flow 3.1: Không có dữ liệu điểm thi phù hợp -->
        <div class="alert alert-warning" style="position: static;">
            <span class="ui-icon icon-warning" aria-hidden="true"></span> <strong>Không có dữ liệu phù hợp</strong> với tiêu chí lọc đã chọn. Vui lòng điều chỉnh lại tiêu chí thống kê ở trên.
        </div>
    <?php else: ?>
        <?php $sum = $report['summary']; ?>
        <!-- TỔNG HỢP CHỈ SỐ -->
        <div class="grid-stats" style="margin-bottom: 24px;">
            <div class="stat-card">
                <div class="stat-icon"><span class="ui-icon icon-clipboard" aria-hidden="true"></span></div>
                <div>
                    <div class="stat-value"><?= $sum['total_papers'] ?></div>
                    <div class="stat-label">Tổng số bài thi</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><span class="ui-icon icon-chart" aria-hidden="true"></span></div>
                <div>
                    <div class="stat-value"><?= number_format($sum['avg_score'], 2) ?></div>
                    <div class="stat-label">Điểm trung bình</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><span class="ui-icon icon-award" aria-hidden="true"></span></div>
                <div>
                    <div class="stat-value"><?= number_format($sum['max_score'], 2) ?> / <?= number_format($sum['min_score'], 2) ?></div>
                    <div class="stat-label">Cao nhất / Thấp nhất</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><span class="ui-icon icon-check" aria-hidden="true"></span></div>
                <div>
                    <div class="stat-value"><?= $sum['above_avg_rate'] ?>%</div>
                    <div class="stat-label">Tỷ lệ đạt >= 5.0 (<?= $sum['above_avg_count'] ?> bài)</div>
                </div>
            </div>
        </div>

        <!-- BIỂU ĐỒ PHỔ ĐIỂM & THỐNG KÊ THEO MÔN -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 20px; margin-bottom: 24px;">
            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; background: #fff;">
                <h4 style="margin-top: 0; margin-bottom: 14px; font-size: 15px;"><span class="ui-icon icon-chart" aria-hidden="true"></span> Biểu Đồ Phổ Điểm</h4>
                <?php
                $maxBucket = max(1, max($report['distribution']));
                foreach ($report['distribution'] as $range => $count):
                    $pct = round(($count / $sum['total_papers']) * 100, 1);
                    $barW = round(($count / $maxBucket) * 100);
                ?>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px; font-size: 13px;">
                    <div style="width: 85px; font-weight: 600; color: #334155;"><?= htmlspecialchars($range) ?></div>
                    <div style="flex: 1; background: #f1f5f9; height: 20px; border-radius: 4px; overflow: hidden;">
                        <div style="width: <?= $barW ?>%; height: 100%; background: var(--primary); transition: width 0.3s;"></div>
                    </div>
                    <div style="width: 90px; text-align: right; color: #475569;">
                        <strong><?= $count ?></strong> (<?= $pct ?>%)
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; background: #fff;">
                <h4 style="margin-top: 0; margin-bottom: 14px; font-size: 15px;"><span class="ui-icon icon-book" aria-hidden="true"></span> Điểm Trung Bình Theo Môn Thi</h4>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Môn Thi</th>
                                <th>Số Bài</th>
                                <th>Điểm TB</th>
                                <th>Cao / Thấp</th>
                                <th>Đạt >= 5.0</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($report['subject_stats'] as $st): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($st['TenMonThi']) ?></strong></td>
                                <td><?= $st['count'] ?></td>
                                <td><strong style="color: var(--primary);"><?= number_format($st['avg'], 2) ?></strong></td>
                                <td><?= number_format($st['max'], 2) ?> / <?= number_format($st['min'], 2) ?></td>
                                <td><span class="badge badge-success"><?= $st['pass_rate'] ?>%</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- BẢNG XẾP HẠNG -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 20px; margin-bottom: 24px;">
            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; background: #fff;">
                <h4 style="margin-top: 0; margin-bottom: 12px; font-size: 15px;"><span class="ui-icon icon-award" aria-hidden="true"></span> Xếp Hạng Thí Sinh (Theo Điểm TB)</h4>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Hạng</th>
                                <th>SBD</th>
                                <th>Họ Tên</th>
                                <th>Tổng Điểm</th>
                                <th>Điểm TB</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($report['student_rankings'], 0, 10) as $idx => $sr): ?>
                            <tr>
                                <td><strong>#<?= $idx + 1 ?></strong></td>
                                <td><code><?= htmlspecialchars($sr['SoBaoDanh']) ?></code></td>
                                <td><?= htmlspecialchars($sr['HoTen']) ?></td>
                                <td><?= number_format($sr['total'], 2) ?> (<?= $sr['count'] ?> môn)</td>
                                <td><strong style="color: var(--success);"><?= number_format($sr['avg'], 2) ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; background: #fff;">
                <h4 style="margin-top: 0; margin-bottom: 12px; font-size: 15px;"><span class="ui-icon icon-school" aria-hidden="true"></span> Xếp Hạng Theo Trường THPT (NV1)</h4>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Hạng</th>
                                <th>Trường THPT</th>
                                <th>Số Bài</th>
                                <th>Điểm TB</th>
                                <th>Tỷ Lệ >= 5.0</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($report['school_rankings'] as $idx => $schr): ?>
                            <tr>
                                <td><strong>#<?= $idx + 1 ?></strong></td>
                                <td><?= htmlspecialchars($schr['TenTruong']) ?></td>
                                <td><?= $schr['count'] ?></td>
                                <td><strong style="color: var(--primary);"><?= number_format($schr['avg'], 2) ?></strong></td>
                                <td><span class="badge badge-info"><?= $schr['pass_rate'] ?>%</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- BẢNG CHI TIẾT ĐIỂM THI -->
        <h4 style="margin-bottom: 12px; font-size: 15px;"><span class="ui-icon icon-clipboard" aria-hidden="true"></span> Bảng Chi Tiết Điểm Thi (<?= count($report['rows']) ?> bản ghi)</h4>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>SBD</th>
                        <th>Họ Tên Thí Sinh</th>
                        <th>Trường THCS</th>
                        <th>Trường THPT (NV1)</th>
                        <th>Khu Vực</th>
                        <th>Môn Thi</th>
                        <th>Điểm V1</th>
                        <th>Điểm V2</th>
                        <th>Điểm Kết Luận</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['rows'] as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><code><?= htmlspecialchars($r['SoBaoDanh'] ?? '') ?></code></td>
                        <td><strong><?= htmlspecialchars($r['HoTen'] ?? '') ?></strong></td>
                        <td><?= htmlspecialchars($r['TenTruongTHCS'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($r['TenTruongNV1'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($r['KhuVuc'] ?? '—') ?></td>
                        <td><span class="badge badge-primary"><?= htmlspecialchars($r['TenMonThi']) ?></span></td>
                        <td><?= $r['DiemVong1'] !== null ? number_format($r['DiemVong1'], 2) : '—' ?></td>
                        <td><?= $r['DiemVong2'] !== null ? number_format($r['DiemVong2'], 2) : '—' ?></td>
                        <td><strong style="color: var(--success); font-size: 15px;"><?= number_format($r['DiemSo'], 2) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
