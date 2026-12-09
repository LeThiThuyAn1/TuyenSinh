<?php
require_once("Model/mNhapExcel.php");

$pNhapExcel = new MNhapExcel();
$excelFormat = $pNhapExcel->formats()[$excelKind];

if (in_array(
    $_SESSION['user']['VaiTro'] ?? '',
    $excelFormat['roles'],
    true
)):

    if (empty($_SESSION['excel_token'])) {
        $_SESSION['excel_token'] = bin2hex(random_bytes(24));
    }

    $excelResult = $_SESSION['excel_result_'.$excelKind] ?? null;
    unset($_SESSION['excel_result_'.$excelKind]);

    $excelUpdates = in_array(
        $excelKind,
        ['scores', 'appeals', 'wishes', 'supplementary'],
        true
    );

    // Kiểm tra nhập điểm theo bì bài thi
    $isBagScores = $excelKind === 'scores'
        && isset($bag['MaBi']);

    // Đường dẫn tải mẫu Excel
    $templateUrl = 'index.php?controller=excel'
        .'&action=downloadTemplate'
        .'&kind='.urlencode($excelKind);

    // Truyền mã bì khi tải mẫu nhập điểm
    if ($isBagScores) {
        $templateUrl .= '&bag_id='.urlencode($bag['MaBi']);
    }
?>

<button type="button"
        class="btn btn-outline btn-sm"
        style="margin-bottom:16px;"
        onclick="openModal('modalExcel-<?= htmlspecialchars($excelKind) ?>')">

    <span class="ui-icon icon-download"
          aria-hidden="true"></span>

    <?= $isBagScores
        ? 'Nhập điểm từ Excel'
        : 'Nhập danh sách '.htmlspecialchars($excelFormat['title']) ?>

</button>

<div id="modalExcel-<?= htmlspecialchars($excelKind) ?>"
     class="modal-overlay <?= $excelResult ? 'active' : '' ?>">

    <div class="modal-content">

        <!-- Tiêu đề hộp thoại -->
        <div class="modal-header">

            <h4>
                <?= $isBagScores
                    ? 'Nhập điểm từ Excel'
                    : 'Nhập danh sách '.htmlspecialchars($excelFormat['title']) ?>
            </h4>

            <button type="button"
                    class="modal-close"
                    onclick="closeModal('modalExcel-<?= htmlspecialchars($excelKind) ?>')">
                &times;
            </button>

        </div>

        <!-- Hướng dẫn tải mẫu -->
        <?php if ($isBagScores): ?>

            <p style="margin-top:12px; font-size:13px; color:#6b7280;">
                Bì bài thi:
                <strong><?= htmlspecialchars($bag['MaBi']) ?></strong>
            </p>

            <p style="font-size:13px; line-height:1.6;">
                Tải mẫu Excel có sẵn mã phách, điền các điểm còn thiếu
                và tải file lên hệ thống. Giữ nguyên mã phách,
                tiêu đề cột và những điểm đã được lưu.
            </p>

        <?php else: ?>

            <p style="margin-top:12px;">
                Tải mẫu, thay dòng minh họa bằng dữ liệu
                cần nhập rồi tải file .xlsx hoặc CSV UTF-8.
                Giữ nguyên tiêu đề; tối đa 5 MB
                và 2000 dòng mỗi lần.
            </p>

        <?php endif; ?>

        <!-- Nút tải mẫu Excel -->
        <a class="btn btn-outline btn-sm"
           href="<?= htmlspecialchars($templateUrl, ENT_QUOTES, 'UTF-8') ?>"
           <?= $isBagScores
               ? 'style="color:#198754; border-color:#198754; text-decoration:none;"'
               : '' ?>>

            <span class="ui-icon icon-download"
                  aria-hidden="true"></span>

            Tải mẫu Excel (.xlsx)

        </a>

        <!-- Cấu trúc các cột -->
        <p>
            Các cột:
            <code>
                <?= htmlspecialchars(
                    implode(', ', $excelFormat['headers'])
                ) ?>
            </code>.
        </p>

        <!-- Hướng dẫn riêng của từng chức năng -->

        <?php if ($excelKind === 'councils'): ?>
            <p>
                Loại hội đồng: CoiThi, ChamThi, PhucKhao.
                Thời gian: YYYY-MM-DD HH:MM:SS.
            </p>
        <?php endif; ?>

        <?php if ($excelKind === 'schedules'): ?>
            <p>
                Ngày: YYYY-MM-DD; buổi: Sang/Chieu;
                giờ: HH:MM:SS; thời lượng tính bằng phút.
            </p>
        <?php endif; ?>

        <?php if ($excelKind === 'quotas'): ?>
            <p>
                Loại diện: Thuong, TuyenThang, Chuyen.
                Trường/năm/loại diện đã có chỉ tiêu sẽ báo trùng;
                dùng nút Chỉnh sửa để thay đổi.
            </p>
        <?php endif; ?>

        <?php if ($excelKind === 'proctors'): ?>
            <p>
                Vai trò: GiamThi_1, GiamThi_2, GiamSat.
                Dùng mã cán bộ, phòng và lịch thi có trong hệ thống.
            </p>
        <?php endif; ?>

        <!-- Hướng dẫn nhập điểm -->
        <?php if ($excelKind === 'scores'): ?>

            <div style="background:#f8f9fa;
                        border:1px solid #e5e7eb;
                        border-radius:6px;
                        padding:10px 12px;
                        margin:12px 0;
                        font-size:13px;
                        line-height:1.7;">

                <strong>Lưu ý khi nhập điểm:</strong>

                <ul style="margin:6px 0 0; padding-left:18px;">

                    <li>Điểm hợp lệ từ 0 đến 10.</li>

                    <li>Chỉ sử dụng mã phách đã được cấp.</li>

                    <li>
                        Nhập vòng 3 khi hai vòng đầu
                        chênh lệch trên 0,5 điểm.
                    </li>

                    <li>Không ghi đè điểm đã lưu.</li>

                    <li>
                        Bài chờ vòng 3 phải giữ nguyên
                        điểm của hai vòng đầu.
                    </li>

                    <li>Không nhập điểm đối với môn đã khóa.</li>

                    <li>
                        Có thể để trống cả ba ô điểm và lý do
                        nếu chưa muốn nhập bài mới.
                        Hệ thống sẽ tự động bỏ qua dòng đó.
                    </li>

                </ul>

            </div>

        <?php endif; ?>

        <?php if ($excelKind === 'appeals'): ?>
            <p>
                Chỉ nhập kết quả cho đơn phúc khảo
                đang chờ xử lý hoặc đang chấm.
                Điểm mới từ 0 đến 10.
            </p>
        <?php endif; ?>

        <?php if ($excelKind === 'wishes'): ?>
            <p>
                Nhập bằng SBD; NV liên tục từ NV1,
                không trùng trường.
                Không thay nguyện vọng của thí sinh
                đã có kết quả xét tuyển.
            </p>
        <?php endif; ?>

        <?php if ($excelKind === 'supplementary'): ?>
            <p>
                Chỉ tiếp nhận thí sinh chưa trúng tuyển
                vào trường còn chỉ tiêu.
                Số báo danh giữ dạng Text.
            </p>
        <?php endif; ?>

        <!-- Form tải file Excel lên -->
        <form action="index.php?controller=excel&amp;action=upload&amp;kind=<?= htmlspecialchars($excelKind) ?>"
              method="post"
              enctype="multipart/form-data">

            <?php if ($isBagScores): ?>

                <input type="hidden"
                       name="bag_id"
                       value="<?= htmlspecialchars($bag['MaBi']) ?>">

            <?php endif; ?>

            <input type="hidden"
                   name="excel_token"
                   value="<?= htmlspecialchars($_SESSION['excel_token']) ?>">

            <label class="form-label"
                   for="excel-file-<?= htmlspecialchars($excelKind) ?>">

                <?= $isBagScores
                    ? 'Chọn file bảng điểm'
                    : 'Chọn file danh sách' ?>

            </label>

            <input id="excel-file-<?= htmlspecialchars($excelKind) ?>"
                   class="form-control"
                   type="file"
                   name="list_file"
                   accept=".xlsx,.csv"
                   required>

            <?php if ($isBagScores): ?>

                <p style="font-size:12px;
                          color:#6b7280;
                          margin-top:6px;">
                    Định dạng .xlsx hoặc CSV UTF-8.
                    Tối đa 5 MB và 2000 dòng.
                </p>

            <?php endif; ?>

            <?php if ($excelUpdates): ?>

                <p <?= $isBagScores
                    ? 'style="font-size:13px; color:#6b7280;"'
                    : '' ?>>
                    Thao tác sẽ cập nhật các bản ghi hợp lệ
                    theo từng dòng trong file.
                </p>

            <?php endif; ?>

            <!-- Nút nhập điểm và hủy bỏ -->
            <?php if ($isBagScores): ?>

                <div style="display:flex;
                            justify-content:flex-end;
                            align-items:center;
                            gap:8px;
                            margin-top:16px;
                            padding-top:12px;
                            border-top:1px solid #e5e7eb;">

                    <button type="button"
                            class="btn btn-outline"
                            onclick="closeModal('modalExcel-<?= htmlspecialchars($excelKind) ?>')">
                        Hủy bỏ
                    </button>

                    <button class="btn btn-primary"
                            type="submit">
                        Nhập điểm
                    </button>

                </div>

            <?php else: ?>

                <button class="btn btn-primary"
                        type="submit"
                        style="margin-top:12px;">
                    Tải lên &amp; nhập danh sách
                </button>

            <?php endif; ?>

        </form>

        <!-- KẾT QUẢ NHẬP EXCEL -->
        <?php if ($excelResult): ?>

            <?php if ($excelKind === 'scores'): ?>

                <?php
                $successCount = (int)$excelResult['successCount'];
                $skippedCount = (int)($excelResult['skippedCount'] ?? 0);
                $errorCount = count($excelResult['errors']);
                ?>

                <div style="margin-top:20px;
                            padding-top:14px;
                            border-top:1px solid #e5e7eb;">

                    <h4 style="font-size:16px;
                               font-weight:600;
                               margin:0 0 12px;">
                        Kết quả nhập điểm
                    </h4>

                    <div style="display:grid;
                                grid-template-columns:repeat(3,minmax(0,1fr));
                                gap:10px;">

                        <!-- Số dòng thành công -->
                        <div style="background:#eaf6ee;
                                    border-radius:6px;
                                    padding:12px;
                                    text-align:center;">

                            <div style="font-size:24px;
                                        font-weight:700;
                                        color:#198754;">
                                <?= $successCount ?>
                            </div>

                            <div style="font-size:13px;
                                        color:#198754;">
                                Thành công
                            </div>

                        </div>

                        <!-- Số dòng bỏ qua -->
                        <div style="background:#fff4de;
                                    border-radius:6px;
                                    padding:12px;
                                    text-align:center;">

                            <div style="font-size:24px;
                                        font-weight:700;
                                        color:#a16207;">
                                <?= $skippedCount ?>
                            </div>

                            <div style="font-size:13px;
                                        color:#a16207;">
                                Bỏ qua
                            </div>

                        </div>

                        <!-- Số dòng lỗi -->
                        <div style="background:#fcebec;
                                    border-radius:6px;
                                    padding:12px;
                                    text-align:center;">

                            <div style="font-size:24px;
                                        font-weight:700;
                                        color:#dc3545;">
                                <?= $errorCount ?>
                            </div>

                            <div style="font-size:13px;
                                        color:#dc3545;">
                                Lỗi
                            </div>

                        </div>

                    </div>

                    <!-- Thông báo kết quả -->
                    <?php if ($successCount > 0): ?>

                        <p style="font-size:13px;
                                  color:#198754;
                                  margin:10px 0 4px;">
                            Đã cập nhật thành công
                            <?= $successCount ?> dòng điểm.
                        </p>

                    <?php endif; ?>

                    <?php if ($skippedCount > 0): ?>

                        <p style="font-size:13px;
                                  color:#6b7280;
                                  margin:4px 0;">
                            Các bài chưa điền điểm được bỏ qua
                            và có thể nhập bổ sung sau.
                        </p>

                    <?php endif; ?>

                    <?php if ($errorCount > 0): ?>

                        <p style="font-size:13px;
                                  color:#dc3545;
                                  margin:4px 0;">
                            Vui lòng kiểm tra các dòng lỗi bên dưới.
                        </p>

                    <?php endif; ?>

                </div>

            <?php else: ?>

                <!-- Giữ nguyên kết quả của chức năng khác -->
                <p>
                    Thành công:
                    <?= (int)$excelResult['successCount'] ?> dòng.
                    Lỗi:
                    <?= count($excelResult['errors']) ?> dòng.
                </p>

            <?php endif; ?>

            <!-- Bảng chi tiết lỗi -->
            <?php if ($excelResult['errors']): ?>

                <div class="table-responsive"
                     style="margin-top:12px;">

                    <table class="table">

                        <thead>
                            <tr>
                                <th>Dòng Excel</th>
                                <th>Lý do</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach (
                                $excelResult['errors'] as $excelError
                            ): ?>

                                <tr>
                                    <td>
                                        <?= (int)$excelError['line'] ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $excelError['message']
                                        ) ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        <?php endif; ?>

    </div>

</div>

<?php endif; ?>
