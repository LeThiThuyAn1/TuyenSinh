<?php
// Chức năng chung để nhập và xuất Excel
class MExcel {

    public function read($file, $headers) {

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException(
                'Không tải được file. Vui lòng chọn lại file.'
            );
        }

        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new RuntimeException('File tối đa 5 MB.');
        }

        $ext = strtolower(
            pathinfo($file['name'], PATHINFO_EXTENSION)
        );

        $mime = (new finfo(FILEINFO_MIME_TYPE))
            ->file($file['tmp_name']);

        $allowed = $ext === 'xlsx'
            ? [
                'application/zip',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/octet-stream'
            ]
            : [
                'text/plain',
                'text/csv',
                'application/csv',
                'application/vnd.ms-excel'
            ];

        if (!in_array($mime, $allowed, true)) {
            throw new RuntimeException(
                'Nội dung file không phù hợp định dạng Excel/CSV.'
            );
        }

        if ($ext === 'csv') {

            $rows = $this->readCsv($file['tmp_name']);

        } elseif ($ext === 'xlsx') {

            $rows = $this->readXlsx($file['tmp_name']);

        } else {

            throw new RuntimeException(
                'Chỉ nhận file .xlsx hoặc .csv.'
            );
        }

        if (count($rows) < 2) {
            throw new RuntimeException('File chưa có dữ liệu.');
        }

        $actual = array_map('trim', $rows[0]);

        if ($actual !== $headers) {
            throw new RuntimeException(
                'Các cột không đúng mẫu. Hãy tải mẫu mới và giữ nguyên dòng tiêu đề.'
            );
        }

        if (count($rows) > 2001) {
            throw new RuntimeException(
                'Mỗi lần nhập tối đa 2000 dòng.'
            );
        }

        return $rows;
    }

    // Đọc file CSV
    private function readCsv($path) {

        $handle = fopen($path, 'r');

        if (!$handle) {
            throw new RuntimeException(
                'Không đọc được file CSV.'
            );
        }

        $first = fgets($handle);

        $delimiter =
            substr_count($first ?: '', ';')
            > substr_count($first ?: '', ',')
            ? ';' : ',';

        rewind($handle);

        $rows = [];

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {

            if (!$rows) {
                $row[0] = preg_replace(
                    '/^\xEF\xBB\xBF/',
                    '',
                    $row[0] ?? ''
                );
            }

            $rows[] = array_map(function ($value) {
                return trim((string)$value);
            }, $row);

            if (count($rows) > 2001) {
                break;
            }
        }

        fclose($handle);

        return $rows;
    }

    // Đọc nội dung XML trong file Excel
    private function xml($zip, $path) {

        $stat = $zip->statName($path);

        if (!$stat || $stat['size'] > 20 * 1024 * 1024) {
            throw new RuntimeException(
                'Cấu trúc Excel không hợp lệ hoặc quá lớn.'
            );
        }

        $text = $zip->getFromName($path);

        if (stripos($text, '<!DOCTYPE') !== false) {
            throw new RuntimeException(
                'File Excel không hợp lệ.'
            );
        }

        $xml = @simplexml_load_string(
            $text,
            'SimpleXMLElement',
            LIBXML_NONET
        );

        if (!$xml) {
            throw new RuntimeException(
                'Không đọc được nội dung Excel.'
            );
        }

        $xml->registerXPathNamespace(
            's',
            'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
        );

        return $xml;
    }

    // Đọc file Excel .xlsx
    private function readXlsx($path) {

        if (!class_exists('ZipArchive')) {
            throw new RuntimeException(
                'PHP cần bật extension zip để đọc Excel.'
            );
        }

        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new RuntimeException('File Excel bị lỗi.');
        }

        try {

            $strings = [];

            // Đọc dữ liệu chuỗi dùng chung
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {

                $xml = $this->xml(
                    $zip,
                    'xl/sharedStrings.xml'
                );

                foreach ($xml->xpath('//s:si') as $item) {

                    $item->registerXPathNamespace(
                        's',
                        'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
                    );

                    $text = '';

                    foreach ($item->xpath('.//s:t') as $part) {
                        $text .= (string)$part;
                    }

                    $strings[] = $text;
                }
            }

            // Đọc nội dung trang tính đầu tiên
            $xml = $this->xml(
                $zip,
                'xl/worksheets/sheet1.xml'
            );

            $rows = [];
            $lastRow = 0;

            foreach ($xml->xpath('//s:sheetData/s:row') as $row) {

                $rowNumber = (int)$row['r'];

                if ($rowNumber < 1 || $rowNumber > 2001) {
                    throw new RuntimeException(
                        'Mỗi lần nhập tối đa 2000 dòng.'
                    );
                }

                while (++$lastRow < $rowNumber) {
                    $rows[] = [];
                }

                $data = [];

                foreach ($row->c as $cell) {

                    $letters = preg_replace(
                        '/[0-9]/',
                        '',
                        (string)$cell['r']
                    );

                    $column = 0;

                    for ($i = 0; $i < strlen($letters); $i++) {

                        $column =
                            $column * 26
                            + ord($letters[$i]) - 64;
                    }

                    if ($column < 1 || $column > 100) {
                        throw new RuntimeException(
                            'Số cột Excel không hợp lệ.'
                        );
                    }

                    while (count($data) < $column) {
                        $data[] = '';
                    }

                    // Không cho nhập dữ liệu dưới dạng công thức
                    if (
                        (string)$cell['t'] === 'f'
                        || isset($cell->f)
                    ) {
                        throw new RuntimeException(
                            'Hãy thay công thức bằng giá trị trước khi nhập.'
                        );
                    }

                    $value = (string)$cell->v;

                    if ((string)$cell['t'] === 's') {

                        $value =
                            $strings[(int)$value] ?? '';
                    }

                    if ((string)$cell['t'] === 'inlineStr') {

                        $cell->registerXPathNamespace(
                            's',
                            'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
                        );

                        $value = '';

                        foreach (
                            $cell->xpath('.//s:is//s:t')
                            as $part
                        ) {
                            $value .= (string)$part;
                        }
                    }

                    $data[$column - 1] = trim($value);
                }

                $rows[] = $data;
            }

            return $rows;

        } finally {

            $zip->close();
        }
    }

    // Tạo nội dung file Excel
    public function content($rows) {

        $escape = function ($value) {

            return htmlspecialchars(
                (string)$value,
                ENT_XML1 | ENT_QUOTES,
                'UTF-8'
            );
        };

        $sheet = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $i => $row) {

            $sheet .= '<row r="' . ($i + 1) . '">';

            foreach (array_values($row) as $j => $value) {

                $n = $j + 1;
                $col = '';

                while ($n > 0) {

                    $n--;

                    $col = chr(65 + $n % 26) . $col;

                    $n = intdiv($n, 26);
                }

                $sheet .=
                    '<c r="' . $col . ($i + 1)
                    . '" t="inlineStr">'
                    . '<is><t xml:space="preserve">'
                    . $escape($value)
                    . '</t></is></c>';
            }

            $sheet .= '</row>';
        }

        $sheet .= '</sheetData></worksheet>';

        // Các thành phần bắt buộc của file Excel
        $files = [];

        $files['[Content_Types].xml'] =
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>';

        $files['_rels/.rels'] =
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $files['xl/workbook.xml'] =
            '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="Danh sach" sheetId="1" r:id="rId1"/>'
            . '</sheets>'
            . '</workbook>';

        $files['xl/_rels/workbook.xml.rels'] =
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '</Relationships>';

        $files['xl/worksheets/sheet1.xml'] = $sheet;

        // Đóng gói dữ liệu theo cấu trúc ZIP
        $body = '';
        $directory = '';

        foreach ($files as $name => $data) {

            $size = strlen($data);
            $crc = crc32($data);
            $offset = strlen($body);

            $body .= pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20,
                0x800,
                0,
                0,
                33,
                $crc,
                $size,
                $size,
                strlen($name),
                0
            );

            $body .= $name . $data;

            $directory .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                0x800,
                0,
                0,
                33,
                $crc,
                $size,
                $size,
                strlen($name),
                0,
                0,
                0,
                0,
                0,
                $offset
            );

            $directory .= $name;
        }

        $end = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            count($files),
            count($files),
            strlen($directory),
            strlen($body),
            0
        );

        return $body . $directory . $end;
    }

    // Ghi file Excel vào đường dẫn
    public function write($path, $rows) {

        if (!is_string($path) || $path === '') {
            throw new RuntimeException(
                'Đường dẫn lưu Excel không hợp lệ.'
            );
        }

        if (
            file_put_contents(
                $path,
                $this->content($rows)
            ) === false
        ) {
            throw new RuntimeException(
                'Không ghi được file Excel.'
            );
        }
    }

    // Xuất file Excel xuống máy người dùng
    public function download($name, $rows) {

        // Tạo nội dung file Excel
        $content = $this->content($rows);

        // Xóa dữ liệu thừa trong bộ đệm
        // Tránh HTML hoặc ký tự thừa làm hỏng file Excel
        while (ob_get_level() > 0) {

            if (!ob_end_clean()) {
                break;
            }
        }

        // Kiểm tra dữ liệu đã được gửi trước đó chưa
        if (headers_sent($file, $line)) {

            throw new RuntimeException(
                'Không thể xuất Excel: dữ liệu đã được gửi tại '
                . $file . ':' . $line
            );
        }

        // Chuẩn hóa tên file
        $name = preg_replace(
            '/[^a-zA-Z0-9_-]/',
            '_',
            $name
        );

        // Khai báo định dạng Excel
        header(
            'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );

        header(
            'Content-Disposition: attachment; filename="'
            . $name . '.xlsx"'
        );

        header(
            'Content-Length: ' . strlen($content)
        );

        header(
            'Cache-Control: no-store, no-cache, must-revalidate'
        );

        // Trả file Excel về trình duyệt
        echo $content;

        exit;
    }
}
