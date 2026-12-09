<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$url = '?controller=chamthi&action=scores&bag_id='
    . urlencode($bag['MaBi']);

$locked = $subject['TrangThaiKhoaDiem'] === 'DaKhoa';

$readOnly = $locked
    || ($_SESSION['user']['VaiTro'] ?? '') === 'SoGDDT'
    || $bag['TrangThaiPhach'] !== 'DaDanhPhach';

// Danh sách chức năng
$labels = [
    'view' => 'Xem chi tiết',
    'input' => 'Nhập điểm',
    'adjust' => 'Điều chỉnh điểm',
    'history' => 'Lịch sử điều chỉnh'
];

// Trạng thái bài thi
$status = [
    'ChuaNhap' => 'Chưa nhập',
    'KhopDiem' => 'Đã khớp điểm',
    'LechDiem' => 'Chờ vòng 3',
    'NhapV1' => 'Đã nhập vòng 1',
    'NhapV2' => 'Đã nhập vòng 2'
];

// Màu sắc trạng thái bài thi
$statusColors = [
    'ChuaNhap' => 'text-muted-score',
    'KhopDiem' => 'text-success-score',
    'LechDiem' => 'text-warning-score',
    'NhapV1' => 'text-primary-score',
    'NhapV2' => 'text-primary-score'
];

// Tính tiến độ thực tế của bì bài thi
$totalExams = (int)($stats['total'] ?? 0);
$completedExams = (int)($stats['done'] ?? 0);

$progress = $totalExams > 0
    ? round($completedExams / $totalExams * 100, 2)
    : 0;

$isCompleted = $totalExams > 0
    && $completedExams === $totalExams;

$formatPct = fn($v) => str_replace('.', ',', (string)$v);

// Trạng thái của bì
if ($locked) {
    $bagStatus = 'Đã khóa điểm';
    $bagStatusClass = 'status-locked';
} elseif ($bag['TrangThaiPhach'] !== 'DaDanhPhach') {
    $bagStatus = 'Chưa cấp phách';
    $bagStatusClass = 'status-locked';
} elseif ($isCompleted) {
    $bagStatus = 'Hoàn thành';
    $bagStatusClass = 'status-ready';
} else {
    $bagStatus = 'Đang nhập điểm';
    $bagStatusClass = 'status-pending';
}

// Kiểm tra có cần hiển thị cột Thao tác hay không
$showAction = false;

if (!$readOnly && in_array($mode, ['input', 'adjust'])) {
    foreach ($exams as $e) {
        if (
            ($mode === 'input'
                && $e['TrangThaiNhapDiem'] === 'LechDiem')
            ||
            ($mode === 'adjust'
                && $e['DiemSo'] !== null)
        ) {
            $showAction = true;
            break;
        }
    }
}

// Khôi phục dữ liệu nhập khi xảy ra lỗi
$saved = [];

foreach ($draft as $k => $v) {
    if (preg_match('/^phach_(\d+)$/D', $k, $m)) {
        $saved[$v] = [
            $draft['s1_'.$m[1]] ?? '',
            $draft['s2_'.$m[1]] ?? '',
            $draft['s3_'.$m[1]] ?? ''
        ];
    }
}

$editable = 0;
$canBatch = $mode === 'input' && !$readOnly;
?>

<style>
    .score-search-field { position: relative; max-width: 100%; }
    .score-search-field .ui-icon {
        position: absolute; left: 12px; top: 50%;
        transform: translateY(-50%); color: #94a3b8;
        pointer-events: none;
    }
    .score-search-field .form-control { padding-left: 34px; min-height: 38px; }
    .score-search .btn { min-height: 38px; }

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
    }

    /* Tiêu đề */
    .bag-heading {
        margin-bottom: 14px;
    }

    .bag-title {
        font-size: 21px;
        font-weight: 700;
        color: #1f2937;
        margin: 0 0 5px;
    }

    .bag-description {
        font-size: 14px;
        color: #6b7280;
        margin: 0;
        line-height: 1.5;
    }

    /* Khung tiến độ */
    .bag-summary {
        padding: 16px !important;
        margin-bottom: 14px;
    }

    .bag-line {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .bag-progress {
        height: 7px;
        background: #e9ecef;
        border-radius: 6px;
        overflow: hidden;
        margin: 8px 0 0;
    }

    .bag-progress span {
        display: block;
        height: 100%;
        background: #5144d5;
        border-radius: 6px;
    }

    .bag-progress.completed span {
        background: #198754;
    }

    .bag-percent {
        color: #5144d5;
        font-size: 20px;
        font-weight: 700;
    }

    .bag-percent.completed {
        color: #198754;
    }

    .bag-status {
        display: inline-block;
        padding: 4px 9px;
        font-size: 12px;
        font-weight: 500;
        border-radius: 5px;
        white-space: nowrap;
    }

    .status-pending {
        background: #fff4de;
        color: #a16207;
    }

    .status-ready {
        background: #e8f5ec;
        color: #198754;
    }

    .status-locked {
        background: #f0f1f3;
        color: #6b7280;
    }

    /* Thanh tab chức năng */
    .score-tabs {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 18px;
        border-bottom: 1px solid #e5e7eb;
        margin-bottom: 16px;
    }

    .score-tab {
        display: inline-block;
        padding: 8px 2px 11px;
        color: #6b7280 !important;
        font-size: 14px;
        font-weight: 500;
        text-decoration: none !important;
        border-bottom: 2px solid transparent;
        margin-bottom: -1px;
    }

    .score-tab:hover {
        color: #5144d5 !important;
    }

    .score-tab.active {
        color: #5144d5 !important;
        font-weight: 600;
        border-bottom-color: #5144d5;
    }

    /* Tiêu đề nội dung */
    .score-content-title {
        font-size: 17px;
        font-weight: 600;
        color: #1f2937;
        margin: 0;
    }

    /* Tìm kiếm */
    .score-search {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin: 12px 0;
    }

    .score-search .form-control {
        flex: 0 1 270px;
        width: 270px;
        max-width: 100%;
        min-height: 34px;
        font-size: 13px;
    }

    .score-search .btn {
        flex: 0 0 auto;
        width: auto;
        padding: 8px 14px;
        font-size: 13px;
        white-space: nowrap;
    }

    .score-help {
        color: #6b7280;
        font-size: 13px;
        line-height: 1.6;
        margin: 10px 0;
    }

    /* Bảng điểm */
    .score-table th {
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
        padding: 10px 12px;
    }

    .score-table td {
        font-size: 13px;
        padding: 9px 12px;
        vertical-align: middle;
    }

    .score-table .score-number {
        width: 85px;
        min-width: 75px;
        max-width: 100%;
        min-height: 34px;
        padding: 6px 8px;
        font-size: 13px;
    }

    .score-number:disabled {
        background: #f3f4f6;
        cursor: not-allowed;
        opacity: 1;
    }

    .score-final {
        font-weight: 600;
        color: #1f2937;
    }

    .text-muted-score {
        color: #6b7280;
    }

    .text-success-score {
        color: #198754;
        font-weight: 500;
    }

    .text-warning-score {
        color: #a16207;
        font-weight: 500;
    }

    .text-primary-score {
        color: #5144d5;
    }

    /* Nút xuất Excel */
    .score-export {
        color: #198754 !important;
        border: 1px solid #198754 !important;
        background: transparent;
        font-size: 13px;
        text-decoration: none !important;
    }

    .score-export:hover {
        background: #e8f5ec;
        color: #146c43 !important;
    }

    /* Nút điều chỉnh và bổ sung vòng 3 */
    .score-action {
        color: #5144d5 !important;
        border: none !important;
        background: transparent;
        font-size: 12px;
        white-space: nowrap;
        padding: 6px 10px;
    }

    .score-action:hover {
        background: transparent;
        text-decoration: underline;
    }

    /* Phân trang */
    .score-pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        padding: 12px 0 6px;
        color: #6b7280;
        font-size: 13px;
    }

    .score-page-buttons {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .score-page-buttons .btn {
        padding: 6px 10px;
        font-size: 12px;
        text-decoration: none !important;
    }

    .score-current-page {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 30px;
        height: 30px;
        background: #5144d5;
        color: #ffffff;
        font-size: 13px;
        border-radius: 5px;
    }

    /* Nút lưu và hủy */
    .score-save-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        padding-top: 12px;
        margin-top: 8px;
        border-top: 1px solid #e5e7eb;
    }

    .score-save-actions .btn {
        width: auto;
        padding: 8px 16px;
        font-size: 13px;
        text-decoration: none !important;
    }

    .score-empty {
        text-align: center;
        color: #6b7280;
        padding: 20px !important;
    }

    /* Thông báo chỉ được xem */
    .score-readonly-note {
        font-size: 13px;
        color: #6b7280;
        margin-top: 10px;
        padding: 8px 10px;
        background: #f3f4f6;
        border-radius: 5px;
    }
    /* Nút nhập Excel ngang hàng với tiêu đề */
    .score-tab-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 12px;
    }

    .score-tab-header > button.btn {
        margin-left: auto;
        margin-bottom: 0 !important;
        color: #198754 !important;
        border: 1px solid #198754 !important;
        background: transparent;
        padding: 7px 12px;
        font-size: 13px;
        white-space: nowrap;
        width: auto;
    }

    .score-tab-header > button.btn:hover {
        background: #e8f5ec;
    }
</style>

<!-- QUAY LẠI DANH SÁCH BÌ -->
<a class="score-back"
   href="?controller=chamthi&amp;action=index&amp;subject=<?= urlencode($bag['MaMonThi']) ?>">

    <span style="font-size:18px;">←</span>
    Danh sách bì bài thi

</a>

<!-- TIÊU ĐỀ TRANG -->
<div class="bag-heading">

    <h2 class="bag-title">
        Quản lý điểm bài thi
    </h2>

    <p class="bag-description">
        <?= $h($subject['TenMonThi']) ?>
        · Bì bài thi: <?= $h($bag['MaBi']) ?>
    </p>

</div>

<!-- TIẾN ĐỘ NHẬP ĐIỂM -->
<div class="card bag-summary">

    <div class="bag-line">

        <strong>Tiến độ nhập điểm</strong>

        <span class="bag-status <?= $bagStatusClass ?>">
            <?= $bagStatus ?>
        </span>

    </div>

    <div class="bag-line" style="margin-top:8px;">

        <span class="bag-description">
            Hoàn thành: <?= $completedExams ?>/<?= $totalExams ?> bài
        </span>

        <span class="bag-percent <?= $isCompleted ? 'completed' : '' ?>">
            <?= $formatPct($progress) ?>%
        </span>

    </div>

    <div class="bag-progress <?= $isCompleted ? 'completed' : '' ?>">
        <span style="width:<?= max(0, min(100, $progress)) ?>%"></span>
    </div>

    <?php if ($locked): ?>

        <div class="score-readonly-note">
            Môn thi đã khóa điểm. Chỉ được xem điểm,
            lịch sử điều chỉnh và xuất Excel.
        </div>

    <?php elseif ($bag['TrangThaiPhach'] !== 'DaDanhPhach'): ?>

        <div class="score-readonly-note">
            Bì bài thi chưa được cấp phách nên chưa thể nhập điểm.
        </div>

    <?php endif; ?>

</div>

<!-- NỘI DUNG QUẢN LÝ ĐIỂM -->
<div class="card">

    <!-- THANH TAB -->
    <div class="score-tabs">

        <?php foreach ($labels as $key => $label):

            if (
                $readOnly &&
                in_array($key, ['input', 'adjust'])
            ) {
                continue;
            }

            if ($key === 'input' && $isCompleted) {
                continue;
            }

            if ($key === 'adjust' && !$completedExams) {
                continue;
            }
        ?>

            <a class="score-tab <?= $mode === $key ? 'active' : '' ?>"
               href="<?= $h($url.'&mode='.$key) ?>">

                <?= $h($label) ?>

            </a>

        <?php endforeach; ?>

    </div>

    <!-- TIÊU ĐỀ TAB -->
    <div class="card-header score-tab-header">

        <h3 class="score-content-title">
            <?= $h($labels[$mode] ?? 'Xem chi tiết') ?>
        </h3>

        <?php if (
            $mode === 'view' &&
            $bag['TrangThaiPhach'] === 'DaDanhPhach'
        ): ?>

            <a class="btn btn-outline btn-sm score-export"
               href="?controller=chamthi&amp;action=exportScores&amp;bag_id=<?= urlencode($bag['MaBi']) ?>">

                Xuất Excel

            </a>

        <?php endif; ?>

    <!-- NHẬP EXCEL -->
    <?php if ($canBatch):

        $excelKind = 'scores';

        require 'View/chamthi/excel_list.php';

    endif; ?>

    </div>

        <!-- TÌM KIẾM MÃ PHÁCH -->
        <form method="get"
              action="index.php"
              class="score-search" id="scoreSearch">

            <input type="hidden"
                   name="controller"
                   value="chamthi">

            <input type="hidden"
                   name="action"
                   value="scores">

            <input type="hidden"
                   name="bag_id"
                   value="<?= $h($bag['MaBi']) ?>">

            <input type="hidden"
                   name="mode"
                   value="<?= $h($mode) ?>">

            <?php if (in_array($mode, ['view', 'adjust'], true)): ?>
                <select class="form-control" name="sort" aria-label="Sắp xếp bài thi" onchange="this.form.requestSubmit()">
                    <option value="">Theo mã phách</option>
                    <option value="recent" <?= !empty($recent) ? 'selected' : '' ?>>Mới nhập gần đây</option>
                </select>
            <?php endif; ?>

            <div class="score-search-field">
            <span class="ui-icon icon-search" aria-hidden="true"></span>
            <input class="form-control"
                   name="phach_q"
                   placeholder="Nhập mã phách..."
                   value="<?= $h($keyword) ?>" aria-label="Nhập mã phách">
            </div>

            <button class="btn btn-outline"
                    type="submit">
                Tìm kiếm
            </button>



        </form>

    <?php if ($mode === 'history'): ?>

        <!-- LỊCH SỬ ĐIỀU CHỈNH -->
        <div class="table-responsive">

            <table class="table score-table">

                <thead>
                    <tr>
                        <th>Mã phách</th>
                        <th>Điểm cũ</th>
                        <th>Điểm mới</th>
                        <th>Lý do</th>
                        <th>Người thực hiện</th>
                        <th>Thời gian</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($history as $r): ?>

                        <tr>

                            <td>
                                <?= $h($r['MaPhach'] ?? '—') ?>
                            </td>

                            <td>
                                <?= $h($r['DiemCu'] ?? '—') ?>
                            </td>

                            <td class="text-success-score">
                                <?= $h($r['DiemMoi'] ?? '—') ?>
                            </td>

                            <td>
                                <?= $h($r['LyDo'] ?? '—') ?>
                            </td>

                            <td>
                                <?= $h($r['TenDangNhap'] ?? '—') ?>
                            </td>

                            <td>
                                <?= !empty($r['ThoiGianDieuChinh']) ? date('d/m/Y H:i', strtotime($r['ThoiGianDieuChinh'])) : '—' ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$history): ?>

                        <tr>
                            <td colspan="6" class="score-empty">
                                <?= $keyword !== '' ? 'Không tìm thấy lịch sử phù hợp.' : 'Chưa có lịch sử điều chỉnh điểm.' ?>
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <!-- HƯỚNG DẪN -->
        <?php if ($canBatch): ?>

            <p class="score-help">
                Nhập điểm từ 0 đến 10. Bỏ trống cả dòng
                nếu chưa muốn nhập. Nếu hai vòng đầu lệch
                trên 0,5 điểm, có thể nhập hoặc bổ sung vòng 3 sau.
            </p>

            <form method="post"
                  action="?controller=chamthi&amp;action=saveBatch"
                  id="batchScores">

                <input type="hidden"
                       name="return_page"
                       value="<?= $page ?>">

                <input type="hidden"
                       name="return_q"
                       value="<?= $h($keyword) ?>">

                <input type="hidden"
                       name="bag_id"
                       value="<?= $h($bag['MaBi']) ?>">

        <?php elseif ($mode === 'adjust' && !$readOnly): ?>

            <p class="score-help">
                Chọn bài thi cần điều chỉnh và nhập lý do.
                Hệ thống sẽ lưu lịch sử thay đổi điểm.
            </p>

        <?php endif; ?>

        <!-- BẢNG ĐIỂM -->
        <div class="table-responsive">

            <table class="table score-table">

                <thead>
                    <tr>
                        <th>Mã phách</th>
                        <th>Vòng 1</th>
                        <th>Vòng 2</th>
                        <th>Vòng 3</th>
                        <th>Điểm kết luận</th>
                        <th>Trạng thái</th>

                        <?php if ($showAction): ?>
                            <th>Thao tác</th>
                        <?php endif; ?>

                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($exams as $i => $e):

                        $fresh =
                            $e['DiemVong1'] === null &&
                            $e['DiemVong2'] === null &&
                            $e['DiemSo'] === null;

                        $third =
                            $e['TrangThaiNhapDiem'] === 'LechDiem';

                        $examStatus = $e['TrangThaiNhapDiem'];

                        $examStatusClass =
                            $statusColors[$examStatus]
                            ?? 'text-muted-score';
                    ?>

                        <tr>

                            <td style="white-space:nowrap;">
                                <?= $h($e['MaPhach']) ?>
                            </td>

                            <?php if ($canBatch && $fresh):

                                $editable++;
                            ?>

                                <!-- Vòng 1 -->
                                <td>

                                    <input type="hidden"
                                           name="phach_<?= $i ?>"
                                           value="<?= $h($e['MaPhach']) ?>">

                                    <input class="form-control score-number"
                                           type="number"
                                           min="0"
                                           max="10"
                                           step="0.01"
                                           name="s1_<?= $i ?>"
                                           placeholder="—"
                                           aria-label="Điểm vòng 1"
                                           value="<?= $h($saved[$e['MaPhach']][0] ?? '') ?>">

                                </td>

                                <!-- Vòng 2 -->
                                <td>

                                    <input class="form-control score-number"
                                           type="number"
                                           min="0"
                                           max="10"
                                           step="0.01"
                                           name="s2_<?= $i ?>"
                                           placeholder="—"
                                           aria-label="Điểm vòng 2"
                                           value="<?= $h($saved[$e['MaPhach']][1] ?? '') ?>">

                                </td>

                                <!-- Vòng 3 -->
                                <td>

                                    <input class="form-control score-number"
                                           type="number"
                                           min="0"
                                           max="10"
                                           step="0.01"
                                           name="s3_<?= $i ?>"
                                           placeholder="—"
                                           aria-label="Điểm vòng 3"
                                           value="<?= $h($saved[$e['MaPhach']][2] ?? '') ?>">

                                </td>

                            <?php else: ?>

                                <?php foreach (
                                    ['DiemVong1', 'DiemVong2', 'DiemVong3']
                                    as $k
                                ): ?>

                                    <td>
                                        <?= $h($e[$k] ?? '—') ?>
                                    </td>

                                <?php endforeach; ?>

                            <?php endif; ?>

                            <!-- Điểm kết luận -->
                            <td class="score-final">
                                <?= $h($e['DiemSo'] ?? '—') ?>
                            </td>

                            <!-- Trạng thái -->
                            <td>

                                <span class="<?= $examStatusClass ?>">
                                    <?= $h($status[$examStatus] ?? $examStatus) ?>
                                </span>

                            </td>

                            <!-- Thao tác -->
                            <?php if ($showAction): ?>

                                <td>

                                    <?php if (
                                        !$readOnly &&
                                        (
                                            ($mode === 'input' && $third)
                                            ||
                                            ($mode === 'adjust'
                                                && $e['DiemSo'] !== null)
                                        )
                                    ): ?>

                                        <button type="button"
                                                class="btn btn-outline btn-sm score-action"
                                                data-score="<?= $h(json_encode([
                                                    $e['MaPhach'],
                                                    $e['DiemVong1'],
                                                    $e['DiemVong2'],
                                                    $e['DiemVong3'],
                                                    $mode === 'input'
                                                        ? 'third'
                                                        : 'adjust'
                                                ])) ?>"
                                                onclick="editScore(this)">

                                            <span class="ui-icon icon-edit" aria-hidden="true"></span>
                                            <?= $mode === 'input'
                                                ? 'Bổ sung vòng 3'
                                                : 'Điều chỉnh' ?>

                                        </button>

                                    <?php else: ?>

                                        <span class="text-muted-score">—</span>

                                    <?php endif; ?>

                                </td>

                            <?php endif; ?>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$exams): ?>

                        <tr>
                            <td colspan="<?= $showAction ? 7 : 6 ?>"
                                class="score-empty">

                                <?php if ($keyword !== ''): ?>

                                    Không tìm thấy mã phách phù hợp.

                                <?php elseif ($mode === 'input'): ?>

                                    Không có bài thi cần nhập điểm.

                                <?php elseif ($mode === 'adjust'): ?>

                                    Chưa có bài thi đủ điều kiện điều chỉnh.

                                <?php else: ?>

                                    Chưa có dữ liệu bài thi.

                                <?php endif; ?>

                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <!-- PHÂN TRANG -->
        <div class="score-pagination">

            <span>

                <?php if ($total > 0): ?>

                    Hiển thị <?= ($page - 1) * 20 + 1 ?>
                    – <?= min($page * 20, $total) ?>
                    trên <?= $total ?> bài

                <?php else: ?>

                    0 bài thi

                <?php endif; ?>

            </span>

            <?php if ($pages > 1): ?>

                <div class="score-page-buttons">

                    <?php if ($page > 1): ?>

                        <a class="btn btn-outline btn-sm"
                           href="<?= $h(
                               $url
                               .'&mode='.$mode
                               .'&phach_q='.urlencode($keyword)
                               .(!empty($recent) ? '&sort=recent' : '')
                               .'&page='.($page - 1)
                           ) ?>">

                            ‹ Trước

                        </a>

                    <?php endif; ?>

                    <span class="score-current-page">
                        <?= $page ?>
                    </span>

                    <span>/ <?= $pages ?></span>

                    <?php if ($page < $pages): ?>

                        <a class="btn btn-outline btn-sm"
                           href="<?= $h(
                               $url
                               .'&mode='.$mode
                               .'&phach_q='.urlencode($keyword)
                               .(!empty($recent) ? '&sort=recent' : '')
                               .'&page='.($page + 1)
                           ) ?>">

                            Sau ›

                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>

        <!-- LƯU ĐIỂM VÀ HỦY BỎ -->
        <?php if ($canBatch): ?>

            <?php if ($editable): ?>

                <div class="score-save-actions">

                    <a class="btn btn-outline"
                       href="<?= $h($url.'&mode=view') ?>"
                       id="cancelBatch">

                        Hủy bỏ

                    </a>

                    <button class="btn btn-primary"
                            type="submit">

                        Lưu điểm

                    </button>

                </div>

            <?php endif; ?>

            </form>

        <?php endif; ?>

    <?php endif; ?>

</div>

<!-- HỘP THOẠI ĐIỀU CHỈNH VÀ BỔ SUNG VÒNG 3 -->
<?php if (
    !$readOnly &&
    in_array($mode, ['input', 'adjust'])
): ?>

    <div id="scoreEdit" class="modal-overlay">

        <div class="modal-content">

            <div class="modal-header">

                <h4 id="scoreTitle">
                    Điều chỉnh điểm
                </h4>

                <button type="button"
                        class="modal-close"
                        onclick="closeModal('scoreEdit')">
                    ×
                </button>

            </div>

            <form method="post"
                  action="?controller=chamthi&amp;action=saveScore">

                <input type="hidden"
                       name="exam_id"
                       id="exid">

                <input type="hidden"
                       name="mode"
                       id="exmode">

                <?php foreach ([1, 2, 3] as $i): ?>

                    <label class="form-label"
                           for="sc<?= $i ?>">

                        Điểm vòng <?= $i ?>

                    </label>

                    <input type="number"
                           min="0"
                           max="10"
                           step="0.01"
                           name="score<?= $i ?>"
                           id="sc<?= $i ?>"
                           class="form-control"
                           <?= $i < 3 ? 'required' : '' ?>>

                <?php endforeach; ?>

                <div id="reasonWrap">

                    <label class="form-label"
                           for="reason">

                        Lý do điều chỉnh (bắt buộc)

                    </label>

                    <textarea class="form-control"
                              name="reason"
                              id="reason"
                              rows="3"
                              placeholder="Nhập lý do điều chỉnh điểm"></textarea>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-outline"
                            onclick="closeModal('scoreEdit')">

                        Hủy bỏ

                    </button>

                    <button type="submit"
                            class="btn btn-primary">

                        Xác nhận lưu

                    </button>

                </div>

            </form>

        </div>

    </div>

    <script>
        // Chỉ cho nhập vòng 3 khi hai vòng đầu lệch trên 0,5
        function syncThirdField() {
            const a = document.getElementById('sc1');
            const b = document.getElementById('sc2');
            const c = document.getElementById('sc3');

            const need =
                a.value !== '' &&
                b.value !== '' &&
                Math.round(
                    Math.abs(Number(a.value) - Number(b.value)) * 100
                ) > 50;

            c.disabled = !need;

            if (!need) {
                c.value = '';
            }
        }

        document.getElementById('sc1')
            .addEventListener('input', syncThirdField);

        document.getElementById('sc2')
            .addEventListener('input', syncThirdField);

        // Mở hộp thoại điều chỉnh điểm hoặc bổ sung vòng 3
        function editScore(btn) {

            const [id, a, b, c, mode] =
                JSON.parse(btn.dataset.score);

            document.getElementById('scoreTitle').textContent =
                (mode === 'third'
                    ? 'Bổ sung vòng 3 — '
                    : 'Điều chỉnh điểm — ') + id;

            document.getElementById('exid').value = id;

            document.getElementById('exmode').value = mode;

            [a, b, c].forEach((v, i) => {

                const el =
                    document.getElementById('sc' + (i + 1));

                el.value = v ?? '';

                el.readOnly =
                    mode === 'third' && i < 2;

                el.required =
                    i < 2 || mode === 'third';

            });

            document.getElementById('reasonWrap').hidden =
                mode === 'third';

            document.getElementById('reason').required =
                mode !== 'third';

            document.getElementById('reason').value = '';

            syncThirdField();

            openModal('scoreEdit');
        }
    </script>

<?php endif; ?>

<script>
    (function () {

        const f = document.getElementById('batchScores');

        if (!f) {
            return;
        }

        // Nhận biết dữ liệu nháp được khôi phục
        let dirty = Array.from(
            f.querySelectorAll('input[type="number"]')
        ).some(input => input.value !== '');

        // Kiểm tra điều kiện nhập điểm vòng 3
        const sync = () => {

            for (const a of f.querySelectorAll('input[name^="s1_"]')) {

                const i = a.name.slice(3);

                const b = f.elements['s2_' + i];
                const c = f.elements['s3_' + i];

                const need =
                    a.value !== '' &&
                    b.value !== '' &&
                    Math.round(
                        Math.abs(Number(a.value) - Number(b.value)) * 100
                    ) > 50;

                c.disabled = !need;

                if (!need) {
                    c.value = '';
                }
            }
        };

        f.addEventListener('input', () => {

            dirty = true;

            sync();

        });

        sync();

        // Khi lưu thành công yêu cầu nhập điểm
        f.addEventListener('submit', () => {
            dirty = false;
        });

        // Hủy dữ liệu đang nhập
        const cancel = document.getElementById('cancelBatch');

        if (cancel) {

            cancel.addEventListener('click', e => {

                if (
                    dirty &&
                    !confirm('Bạn có muốn hủy dữ liệu chưa lưu?')
                ) {
                    e.preventDefault();
                    return;
                }

                dirty = false;

            });
        }

        // Cảnh báo khi chuyển tab, chuyển trang
        // hoặc rời trang mà chưa lưu điểm
        window.addEventListener('beforeunload', e => {

            if (dirty) {

                e.preventDefault();

                e.returnValue = '';

            }
        });

    })();
</script>


<script>
(function () {
    const form = document.getElementById('scoreSearch');
    if (!form) return;

    const field = form.elements['phach_q'];
    const hasFilter = <?= trim((string)$keyword) !== '' ? 'true' : 'false' ?>;
    let resetting = false;

    function resetSearch() {
        if (resetting) return;
        resetting = true;
        field.value = '';
        form.requestSubmit();
    }

    // Xóa hết từ khóa thì tải lại danh sách của tab hiện tại.
    field.addEventListener('input', function () {
        if (hasFilter && field.value.trim() === '') resetSearch();
    });

})();
</script>
