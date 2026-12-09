<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$canWrite = $user['VaiTro'] !== 'SoGDDT';

// Tính tiến độ nhập điểm của môn thi
$sum = function ($id, $source) use ($stats) {
    $n = 0;
    $d = 0;
    $pendingThird = 0;

    foreach ($source as $b) {
        if ($b['MaMonThi'] === $id) {
            $n += (int)($stats[$b['MaBi']]['total'] ?? 0);
            $d += (int)($stats[$b['MaBi']]['done'] ?? 0);
            $pendingThird += (int)($stats[$b['MaBi']]['pendingThird'] ?? 0);
        }
    }

    $pct = 0;
    if ($n > 0) {
        $pct = round(100 * $d / $n, 2);
    }
    return [$n, $d, $pct, $pendingThird];
};

// Hiển thị phần trăm theo định dạng tiếng Việt
$formatPct = fn($pct) => str_replace('.', ',', (string)$pct);

// Sắp xếp thứ tự môn thi
$subjectOrder = function ($name) {
    $name = mb_strtolower($name, 'UTF-8');

    if (str_contains($name, 'toán')) {
        return 1;
    }

    if (str_contains($name, 'văn')) {
        return 2;
    }

    if (
        str_contains($name, 'ngoại ngữ') ||
        str_contains($name, 'tiếng anh')
    ) {
        return 3;
    }

    return 4;
};

usort($subjects, function ($a, $b) use ($subjectOrder) {
    return $subjectOrder($a['TenMonThi'])
        <=> $subjectOrder($b['TenMonThi']);
});
?>

<style>
    .score-row-action {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        color: #5144d5 !important;
        font-size: 13px;
        font-weight: 500;
        white-space: nowrap;
        text-decoration: none;
    }
    .score-row-action:hover { text-decoration: underline; }

    /* Khung từng môn thi */
    .subject-link {
        display: block;
        color: inherit;
        text-decoration: none !important;
        background: #ffffff;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 10px 14px;
        margin: 8px 0;
        cursor: pointer;
        transition: background 0.2s, border-color 0.2s;
    }

    .subject-link:hover {
        border-color: #5144d5;
        background: #f7f6ff;
    }

    .subject-link:focus-visible {
        outline: 2px solid #5144d5;
        outline-offset: 2px;
    }

    .subject-link:visited {
        color: inherit;
    }

    .subject-link strong {
        font-size: 16px;
    }

    /* Tiêu đề và mô tả */
    .score-title {
        font-size: 21px;
        font-weight: 700;
        margin: 0 0 5px;
        color: #1f2937;
    }

    .score-description {
        font-size: 14px;
        color: #6b7280;
        line-height: 1.5;
        margin: 0 0 12px;
    }

    /* Bố cục các hàng thông tin */
    .score-line {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* Thanh tiến độ */
    .score-progress {
        height: 6px;
        background: #e9ecef;
        border-radius: 6px;
        overflow: hidden;
        margin: 4px 0;
    }

    .score-progress span {
        display: block;
        height: 100%;
        background: #5144d5;
        border-radius: 6px;
    }

    .score-progress.completed span {
        background: #198754;
    }

    .score-label {
        font-size: 14px;
        color: #6b7280;
    }

    /* Trạng thái nhập điểm */
    .score-status {
        display: inline-flex;
        align-items: center;
        padding: 4px 9px;
        border-radius: 5px;
        font-size: 12px;
        font-weight: 500;
        white-space: nowrap;
    }

    /* Đang nhập điểm */
    .status-pending {
        background: #fff4de;
        color: #a16207;
    }

    /* Hoàn thành, chờ khóa điểm */
    .status-ready {
        background: #e8f5ec;
        color: #198754;
    }

    /* Đã khóa điểm */
    .status-locked {
        background: #f0f1f3;
        color: #6b7280;
    }

    /* Đường dẫn xem danh sách bì */
    .score-detail-link {
        font-size: 14px;
        color: #5144d5;
        font-weight: 500;
    }

    /* Đường dẫn quay lại */
    .score-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #5144d5 !important;
        text-decoration: none !important;
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 10px;
    }

    .score-back:hover {
        color: #3730a3 !important;
        text-decoration: none !important;
    }

    /* Tiêu đề trang chi tiết môn */
    .score-page-heading {
        margin-bottom: 14px;
    }

    /* Khung tiến độ môn thi */
    .score-summary {
        padding: 12px 16px !important;
        margin-bottom: 12px;
    }

    /* Phần trăm tiến độ */
    .score-percent {
        font-size: 22px;
        font-weight: 700;
        color: #5144d5;
        line-height: 1.2;
    }

    .score-percent.completed {
        color: #198754;
    }

    .score-note {
        font-size: 13px;
        color: #6b7280;
        line-height: 1.5;
        margin: 3px 0;
    }

    /* Khu vực khóa điểm */
    .score-footer {
        border-top: 1px solid #e5e7eb;
        padding-top: 8px;
        margin-top: 8px;
    }

    .score-footer form {
        margin: 0;
    }

    /* Nút khóa điểm */
    .score-lock-button {
        padding: 8px 14px;
        font-size: 13px;
        white-space: nowrap;
        border-radius: 6px;
        background: #dc3545;
        border-color: #dc3545;
        color: #ffffff;
    }

    .score-lock-button:hover:not(:disabled) {
        background: #bb2d3b;
        border-color: #bb2d3b;
    }

    /* Nút khóa điểm khi chưa đủ điều kiện */
    .score-footer button:disabled {
        background: #e5e7eb !important;
        border-color: #e5e7eb !important;
        color: #6b7280 !important;
        opacity: 1;
        cursor: not-allowed;
    }

    .score-success-text {
        color: #198754;
        font-weight: 600;
        font-size: 13px;
    }

    .score-warning-text {
        color: #a16207;
        font-weight: 600;
        font-size: 13px;
    }

    /* Nút xuất Excel */
    .score-export {
        color: #198754 !important;
        border: 1px solid #198754 !important;
        background: transparent;
        text-decoration: none !important;
    }

    .score-export:hover {
        color: #146c43 !important;
        background: #e8f5ec;
    }

    /* Trạng thái của bì bài thi */
    .bag-completed {
        color: #198754;
        font-weight: 500;
    }

    .bag-pending {
        color: #a16207;
        font-weight: 500;
    }

    .bag-no-code {
        color: #6b7280;
    }

    /* Khu vực công bố điểm */
    .score-publish {
        margin-top: 12px;
    }
</style>

<?php if (!$selected): ?>

    <!-- DANH SÁCH MÔN THI -->
    <div class="card">
        <h3 class="score-title">
            Danh sách môn thi
        </h3>

        <p class="score-description">
            Theo dõi tiến độ nhập điểm và quản lý điểm theo từng môn thi.
        </p>

        <?php
        $shownSubjects = 0;

        foreach ($subjects as $s):

            $subjectId = $s['MaMonThi'];

            [$n, $d, $pct, $pendingThird] = $sum($subjectId, $bags);

            if (!$n) {
                continue;
            }

            $shownSubjects++;

            $isLocked = $s['TrangThaiKhoaDiem'] === 'DaKhoa';

            // Kiểm tra tiến độ toàn bộ môn thi
            [$allTotal, $allDone] = $sum($subjectId, $allBags);

            // Kiểm tra phạm vi quản lý
            $isFullScope =
                count(array_filter(
                    $bags,
                    fn($b) => $b['MaMonThi'] === $subjectId
                ))
                ===
                count(array_filter(
                    $allBags,
                    fn($b) => $b['MaMonThi'] === $subjectId
                ));

            $isCompleted = $n > 0 && $d === $n;

            // Xác định trạng thái hiển thị
            if ($isLocked) {

                $statusText = 'Đã khóa điểm';
                $statusClass = 'status-locked';

            } elseif (
                $isFullScope &&
                $allTotal > 0 &&
                $allTotal === $allDone
            ) {

                $statusText = 'Chờ khóa điểm';
                $statusClass = 'status-ready';

            } elseif ($isCompleted) {

                $statusText = 'Hoàn thành phạm vi';
                $statusClass = 'status-ready';

            } elseif ($n > 0 && $d === 0) {

                $statusText = 'Chưa hoàn tất bài nào';
                $statusClass = 'status-locked';

            } else {

                $statusText = 'Đang nhập điểm';
                $statusClass = 'status-pending';
            }
        ?>

            <a class="subject-link"
               href="?controller=chamthi&amp;action=index&amp;subject=<?= urlencode($subjectId) ?>">

                <!-- Tên môn và trạng thái -->
                <div class="score-line">

                    <strong>
                        <?= $h($s['TenMonThi']) ?>
                    </strong>

                    <span class="score-status <?= $statusClass ?>">
                        <?= $statusText ?>
                    </span>

                </div>

                <!-- Tiến độ nhập điểm -->
                <div class="score-line" style="margin-top:4px;">

                    <span class="score-label">
                        Tiến độ nhập điểm
                    </span>

                    <strong style="color:<?= $isCompleted ? '#198754' : '#5144d5' ?>">
                        <?= $formatPct($pct) ?>%
                    </strong>

                </div>

                <!-- Thanh tiến độ -->
                <div class="score-progress <?= $isCompleted ? 'completed' : '' ?>">

                    <span style="width:<?= $pct ?>%"></span>

                </div>

                <!-- Số bài hoàn thành -->
                <div class="score-line">

                    <span class="score-label">
                        Hoàn thành: <?= $d ?>/<?= $n ?> bài
                        <?php if ($pendingThird > 0): ?>
                            · <strong style="color:#b91c1c"><?= $pendingThird ?> bài chờ vòng 3</strong>
                        <?php endif; ?>
                    </span>

                    <span class="score-detail-link">
                        Xem danh sách bì ›
                    </span>

                </div>

            </a>

        <?php endforeach; ?>

        <?php if (!$shownSubjects): ?>

            <p class="score-note">
                Chưa có bì bài thi trong phạm vi quản lý.
            </p>

        <?php endif; ?>

    </div>

<?php else: ?>

    <?php
    // Thông tin môn thi đang được chọn
    $id = $selected['MaMonThi'];

    $locked = $selected['TrangThaiKhoaDiem'] === 'DaKhoa';

    // Tiến độ trong phạm vi quản lý
    [$n, $d, $pct, $pendingThird] = $sum($id, $bags);

    // Tiến độ toàn môn
    [$all, $done] = $sum($id, $allBags);

    // Kiểm tra phạm vi quản lý
    $fullScope =
        count(array_filter(
            $bags,
            fn($b) => $b['MaMonThi'] === $id
        ))
        ===
        count(array_filter(
            $allBags,
            fn($b) => $b['MaMonThi'] === $id
        ));

    // Điều kiện được phép khóa điểm
    $eligible = $fullScope && $all > 0 && $all === $done;

    $isCompleted = $n > 0 && $d === $n;

    // Trạng thái môn thi
    if ($locked) {

        $statusText = 'Đã khóa điểm';
        $statusClass = 'status-locked';

    } elseif ($eligible) {

        $statusText = 'Chờ khóa điểm';
        $statusClass = 'status-ready';

    } elseif ($isCompleted) {

        $statusText = 'Hoàn thành phạm vi';
        $statusClass = 'status-ready';

    } elseif ($n > 0 && $d === 0) {

        $statusText = 'Chưa hoàn tất bài nào';
        $statusClass = 'status-locked';

    } else {

        $statusText = 'Đang nhập điểm';
        $statusClass = 'status-pending';
    }
    ?>

    <!-- QUAY LẠI DANH SÁCH MÔN THI -->
    <a class="score-back"
       href="?controller=chamthi&amp;action=index">

        <span style="font-size:18px;">←</span>
        Danh sách môn thi

    </a>

    <!-- TIÊU ĐỀ TRANG -->
    <div class="score-page-heading">

        <h2 class="score-title">
            Quản lý điểm môn <?= $h($selected['TenMonThi']) ?>
        </h2>

        <p class="score-description" style="margin-bottom:0;">
            Theo dõi tiến độ và quản lý điểm các bì bài thi.
        </p>

    </div>

    <!-- KHUNG TIẾN ĐỘ NHẬP ĐIỂM -->
    <div class="card score-summary">

        <!-- Tiêu đề và trạng thái -->
        <div class="score-line">

            <strong>
                Tiến độ nhập điểm
                <?= !$fullScope ? '(phạm vi quản lý)' : '' ?>
            </strong>

            <span class="score-status <?= $statusClass ?>">
                <?= $statusText ?>
            </span>

        </div>

        <!-- Tỷ lệ hoàn thành -->
        <div class="score-line" style="margin-top:6px;">

            <span class="score-percent <?= $isCompleted ? 'completed' : '' ?>">

                <?= $formatPct($pct) ?>%

            </span>

            <span class="score-note">
                <?= $d ?>/<?= $n ?> bài đã hoàn thành
                <?php if ($pendingThird > 0): ?>
                    · <strong style="color:#b91c1c"><?= $pendingThird ?> bài chờ vòng 3</strong>
                <?php endif; ?>
            </span>

        </div>

        <!-- Thanh tiến độ -->
        <div class="score-progress <?= $isCompleted ? 'completed' : '' ?>">

            <span style="width:<?= $pct ?>%"></span>

        </div>

        <!-- Thông báo và nút khóa điểm -->
        <div class="score-line score-footer">

            <div>

                <?php if ($locked): ?>

                    <p class="score-note">
                        Môn thi đã khóa điểm. Chỉ được xem điểm, lịch sử và xuất Excel.
                    </p>

                <?php elseif (!$fullScope): ?>

                    <p class="score-warning-text">
                        Bạn không quản lý toàn bộ bì của môn thi này.
                    </p>

                    <p class="score-note">
                        Không đủ quyền khóa điểm toàn môn.
                    </p>

                <?php elseif (!$n): ?>

                    <p class="score-warning-text">
                        Môn thi chưa có dữ liệu bài thi.
                    </p>

                    <p class="score-note">
                        Chưa đủ điều kiện khóa điểm.
                    </p>

                <?php elseif ($eligible): ?>

                    <div class="score-success-text">
                        Đã hoàn tất nhập điểm.
                    </div>

                    <p class="score-note">
                        Đủ điều kiện khóa điểm môn thi.
                    </p>

                <?php else: ?>

                    <div class="score-warning-text">

                        Còn <?= max(0, $n - $d) ?> bài
                        chưa hoàn tất nhập điểm.

                    </div>

                    <p class="score-note">
                        Chưa đủ điều kiện khóa điểm.
                    </p>

                <?php endif; ?>

            </div>

            <!-- Chỉ hiển thị nút khóa khi có quyền
                 và môn thi chưa bị khóa -->
            <?php if ($canWrite && !$locked): ?>

                <form method="post"
                      action="?controller=chamthi&amp;action=lockSubject"
                      onsubmit="return confirm('Bạn có chắc chắn muốn khóa điểm môn thi này? Sau khi khóa, không thể nhập mới hoặc điều chỉnh điểm thông thường.');">

                    <input type="hidden"
                           name="subject"
                           value="<?= $h($id) ?>">

                    <button type="submit"
                            class="btn btn-danger score-lock-button"
                            <?= !$eligible ? 'disabled' : '' ?>>

                        Khóa điểm môn thi

                    </button>

                </form>

            <?php endif; ?>

        </div>

        <!-- Giữ nguyên chức năng công bố điểm
             của Admin và Sở GD&ĐT -->
        <?php if (
            in_array($user['VaiTro'], ['Admin', 'SoGDDT']) &&
            $locked &&
            $selected['TrangThaiCongBo'] !== 'DaCongBo'
        ): ?>

            <div class="score-publish">

                <form method="post"
                      action="?controller=chamthi&amp;action=publishSubject">

                    <input type="hidden"
                           name="subject"
                           value="<?= $h($id) ?>">

                    <button type="submit"
                            class="btn btn-primary">

                        Công bố điểm

                    </button>

                </form>

            </div>

        <?php endif; ?>

    </div>

    <!-- DANH SÁCH BÌ BÀI THI -->
    <div class="card">

        <div class="card-header">

            <h3>Danh sách bì bài thi</h3>

            <?php if ($n): ?>

                <a class="btn btn-outline btn-sm score-export"
                   href="?controller=chamthi&amp;action=exportScores&amp;subject=<?= urlencode($id) ?>">

                    Xuất Excel

                </a>

            <?php endif; ?>

        </div>

        <div class="table-responsive">

            <table class="table">

                <thead>
                    <tr>
                        <th>Mã bì</th>
                        <th>Số bài</th>
                        <th>Hoàn thành</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>

                <tbody>

                    <?php
                    $shown = 0;

                    foreach ($bags as $b):

                        if ($b['MaMonThi'] !== $id) {
                            continue;
                        }

                        $shown++;

                        $t = (int)($stats[$b['MaBi']]['total'] ?? 0);

                        $k = (int)($stats[$b['MaBi']]['done'] ?? 0);

                        // Trạng thái bì bài thi
                        if ($b['TrangThaiPhach'] !== 'DaDanhPhach') {

                            $bagStatus = 'Chưa cấp phách';
                            $bagClass = 'bag-no-code';

                        } elseif ($t > 0 && $k === $t) {

                            $bagStatus = 'Hoàn thành';
                            $bagClass = 'bag-completed';

                        } else {

                            $bagStatus = 'Chưa hoàn thành';
                            $bagClass = 'bag-pending';
                        }
                    ?>

                        <tr>

                            <td>
                                <?= $h($b['MaBi']) ?>
                            </td>

                            <td>
                                <?= $t ?>
                            </td>

                            <td>
                                <?= $k ?>/<?= $t ?>
                            </td>

                            <td>

                                <span class="<?= $bagClass ?>">
                                    <?= $bagStatus ?>
                                </span>
                                <?php $bagPendingThird = (int)($stats[$b['MaBi']]['pendingThird'] ?? 0); ?>
                                <?php if ($bagPendingThird > 0): ?>
                                    <div style="color:#b91c1c;font-size:13px"><?= $bagPendingThird ?> bài chờ vòng 3</div>
                                <?php endif; ?>

                            </td>

                            <td>

                                <a class="score-row-action"
                                   href="?controller=chamthi&amp;action=scores&amp;bag_id=<?= urlencode($b['MaBi']) ?>">

                                    <span class="ui-icon icon-file" aria-hidden="true"></span> Chi tiết

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$shown): ?>

                        <tr>
                            <td colspan="5">
                                Không có bì trong phạm vi quản lý.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

<?php endif; ?>
