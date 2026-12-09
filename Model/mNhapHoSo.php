<?php
require_once("Model/mThoiHan.php");
require_once("Model/mThiSinh.php");
require_once("Model/mDonVi.php");
class MNhapHoSo {
    public function headers($includeWishes = true) {
        $headers = ['HoTen','NgaySinh','GioiTinh','CCCD','DiaChi','Email','Sdt','MaTruongTHCS','LopHoc','SoBaoDanh','DiemUuTien','DiemTrungBinhLop9'];
        if ($includeWishes) {
            $headers = array_merge($headers, ['NV1','NV2','NV3']);
        }
        return $headers;
    }

    public function import($rows, $unit = null, $role = null, $includeWishes = true) {
        if ($role === 'THCS') {
            $includeWishes = false;
        }
        $headers = $this->headers($includeWishes);
        $pDonVi = new MDonVi();
        $schools = [];
        foreach ($pDonVi->all() as $school) {
            $schools[$school['MaDonVi']] = $school['LoaiDonVi'];
        }
        $pThiSinh = new MThiSinh();
        $result = ['successCount'=>0, 'errors'=>[]];
        for ($i = 1; $i < count($rows); $i++) {
            $row = array_pad($rows[$i], count($headers), '');
            if (implode('', $row) === '') {
                continue;
            }
            if (count($row) !== count($headers)) {
                $result['errors'][] = ['line'=>$i+1, 'message'=>'Số cột không đúng mẫu.'];
                continue;
            }
            $data = array_combine($headers, $row);
            $error = $this->validate($data, $schools);
            if ($includeWishes && !empty($data['NV1'])) {
                $period = new MThoiHan();
                if (!$period->isOpen('HAN-NV')) {
                    $error = 'Ngoài thời hạn đăng ký nguyện vọng; có thể nhập hồ sơ không có NV.';
                }
            }
            if ($role === 'THCS' && (!$unit || $data['MaTruongTHCS'] !== $unit)) {
                $error = 'Chỉ được nhập hồ sơ thuộc trường THCS của bạn.';
            }
            if ($role === 'THPT' && (!$unit || ($data['NV1'] ?? '') !== $unit)) {
                $error = 'Hồ sơ nhập bởi THPT phải có NV1 vào trường của bạn.';
            }
            if ($error !== '') {
                $result['errors'][] = ['line'=>$i+1, 'message'=>$error];
                continue;
            }
            $id = 'TS-' . bin2hex(random_bytes(6));
            $ts = array_intersect_key($data, array_flip(['HoTen','NgaySinh','GioiTinh','CCCD','DiaChi','Email','Sdt']));
            $ts['MaThiSinh'] = $id;
            $hs = array_intersect_key($data, array_flip(['MaTruongTHCS','LopHoc','SoBaoDanh','DiemUuTien','DiemTrungBinhLop9']));
            $hs['MaHoSo'] = 'HS-' . $id;
            $hs['DangKyDuThi'] = true;
            $wishes = [];
            for ($n = 1; $n <= 3; $n++) {
                if ($includeWishes && !empty($data['NV'.$n])) {
                    $wishes[$n] = $data['NV'.$n];
                }
            }
            if ($pThiSinh->create($ts, $hs, $wishes)) {
                $result['successCount']++;
            } else {
                $result['errors'][] = ['line'=>$i+1, 'message'=>'Không lưu được hồ sơ: CCCD, SBD hoặc tài khoản trùng, hoặc dữ liệu không hợp lệ.'];
            }
        }
        return $result;
    }

    public function validate(&$data, $schools) {
        foreach ($data as $key => $value) {
            $data[$key] = trim((string) $value);
        }
        foreach (['HoTen','NgaySinh','GioiTinh','CCCD','MaTruongTHCS','LopHoc','SoBaoDanh'] as $field) {
            if ($data[$field] === '') {
                return 'Thiếu dữ liệu bắt buộc: ' . $field;
            }
        }
        if (is_numeric($data['NgaySinh'])) {
            $serial = (int) $data['NgaySinh'];
            if ($serial < 1 || $serial > 100000) {
                return 'Ngày sinh Excel không hợp lệ.';
            }
            $data['NgaySinh'] = gmdate('Y-m-d', ($serial - 25569) * 86400);
        }
        $date = DateTime::createFromFormat('!Y-m-d', $data['NgaySinh']);
        if (!$date || $date->format('Y-m-d') !== $data['NgaySinh'] || $data['NgaySinh'] >= date('Y-m-d')) {
            return 'Ngày sinh phải đúng dạng YYYY-MM-DD và nằm trong quá khứ.';
        }
        if (!in_array($data['GioiTinh'], ['Nam','Nu'], true)) {
            return 'GioiTinh phải là Nam hoặc Nu.';
        }
        if (!preg_match('/^\d{12}$/', $data['CCCD'])) {
            return 'CCCD phải đủ 12 chữ số; giữ cột dạng Text.';
        }
        if (!preg_match('/^[0-9A-Za-z_-]{3,30}$/', $data['SoBaoDanh'])) {
            return 'Số báo danh chỉ gồm chữ, số, gạch dưới hoặc gạch ngang (3–30 ký tự).';
        }
        if (($schools[$data['MaTruongTHCS']] ?? '') !== 'THCS') {
            return 'Mã trường THCS không tồn tại.';
        }
        if ($data['Email'] !== '' && !filter_var($data['Email'], FILTER_VALIDATE_EMAIL)) {
            return 'Email không hợp lệ.';
        }
        if ($data['Sdt'] !== '' && !preg_match('/^0\d{9}$/', $data['Sdt'])) {
            return 'Số điện thoại phải có 10 chữ số, bắt đầu bằng 0.';
        }
        foreach (['DiemUuTien'=>3, 'DiemTrungBinhLop9'=>10] as $field=>$max) {
            if ($data[$field] === '') {
                $data[$field] = '0';
            }
            if (!is_numeric($data[$field]) || $data[$field] < 0 || $data[$field] > $max) {
                return $field . ' phải từ 0 đến ' . $max;
            }
        }
        $selected = [];
        $hasEmpty = false;
        for ($n = 1; $n <= 3; $n++) {
            $school = $data['NV'.$n] ?? '';
            if ($school === '') {
                $hasEmpty = true;
                continue;
            }
            if ($hasEmpty) {
                return 'Nguyện vọng phải nhập liên tục từ NV1.';
            }
            if (($schools[$school] ?? '') !== 'THPT') {
                return 'Mã trường NV' . $n . ' không tồn tại.';
            }
            if (in_array($school, $selected, true)) {
                return 'NV1, NV2, NV3 không được trùng trường.';
            }
            $selected[] = $school;
        }
        return '';
    }
}
