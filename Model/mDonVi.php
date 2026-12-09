<?php
require_once("Model/connect.php");

class MDonVi {
    public function all() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $dl = $con->query("SELECT * FROM DonVi ORDER BY LoaiDonVi, TenDonVi");
        return $dl->fetchAll();
    }

    public function search($keyword = '', $type = 'THPT') {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) return [];

        $sql = "SELECT d.*, t.TongChiTieu, t.TrangThaiHoatDong
                FROM DonVi d LEFT JOIN TruongTHPT t ON t.MaTruong = d.MaDonVi
                WHERE 1=1";
        $params = [];
        if (in_array($type, ['THPT', 'THCS', 'So'], true)) {
            $sql .= ' AND d.LoaiDonVi = :type';
            $params['type'] = $type;
        }
        if ($keyword !== '') {
            $sql .= ' AND (d.MaDonVi LIKE :codeKeyword OR d.TenDonVi LIKE :nameKeyword)';
            $params['codeKeyword'] = '%' . $keyword . '%';
            $params['nameKeyword'] = '%' . $keyword . '%';
        }
        $sql .= ' ORDER BY d.LoaiDonVi, d.TenDonVi';
        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find($id) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) return null;
        $stmt = $con->prepare("SELECT d.*, t.TongChiTieu, t.TrangThaiHoatDong
            FROM DonVi d LEFT JOIN TruongTHPT t ON t.MaTruong=d.MaDonVi WHERE d.MaDonVi=:id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function getActiveByLoai($loai) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) return [];
        $stmt = $con->prepare("SELECT d.*, t.TongChiTieu FROM DonVi d
            LEFT JOIN TruongTHPT t ON t.MaTruong=d.MaDonVi
            WHERE d.LoaiDonVi=:loai AND d.TrangThai='HoatDong'
              AND (d.LoaiDonVi<>'THPT' OR t.TrangThaiHoatDong='HoatDong')
            ORDER BY d.TenDonVi");
        $stmt->execute(['loai' => $loai]);
        return $stmt->fetchAll();
    }

    public function getByLoai($loai) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $stmt = $con->prepare("SELECT * FROM DonVi WHERE LoaiDonVi = :loai ORDER BY TenDonVi");
        $stmt->execute(['loai' => $loai]);
        return $stmt->fetchAll();
    }

    public function getTHPTWithQuota() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT d.*, t.TongChiTieu, t.TrangThaiHoatDong 
                FROM DonVi d
                JOIN TruongTHPT t ON d.MaDonVi = t.MaTruong
                WHERE d.LoaiDonVi = 'THPT'
                ORDER BY d.TenDonVi";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function create($data) {
        if ($this->validateImportRow($data) !== '') return false;
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        try {
            $con->beginTransaction();
            $stmt1 = $con->prepare("INSERT INTO DonVi (MaDonVi, TenDonVi, LoaiDonVi, DiaChi, KhuVuc, SDT, Email, TrangThai)
                                   VALUES (:MaDonVi, :TenDonVi, :LoaiDonVi, :DiaChi, :KhuVuc, :SDT, :Email, 'HoatDong')");
            $stmt1->execute([
                'MaDonVi' => $data['MaDonVi'],
                'TenDonVi' => $data['TenDonVi'],
                'LoaiDonVi' => $data['LoaiDonVi'],
                'DiaChi' => $data['DiaChi'] ?? '',
                'KhuVuc' => $data['KhuVuc'] ?? 'KhuVuc_1',
                'SDT' => $data['SDT'] ?? '',
                'Email' => $data['Email'] ?? ''
            ]);

            if ($data['LoaiDonVi'] === 'THPT') {
                $stmt2 = $con->prepare("INSERT INTO TruongTHPT (MaTruong, TongChiTieu, TrangThaiHoatDong)
                                       VALUES (:MaTruong, :TongChiTieu, 'HoatDong')");
                $stmt2->execute([
                    'MaTruong' => $data['MaDonVi'],
                    'TongChiTieu' => intval($data['TongChiTieu'] ?? 0)
                ]);
            }
            $con->commit();
            return true;
        } catch (Exception $e) {
            $con->rollBack();
            return false;
        }
    }

    public function importHeaders() {
        return ['MaDonVi', 'TenDonVi', 'LoaiDonVi', 'DiaChi', 'KhuVuc', 'SDT', 'Email', 'TongChiTieu'];
    }

    public function importRows($rows) {
        $result = ['successCount' => 0, 'errors' => []];
        for ($i = 1; $i < count($rows); $i++) {
            $row = array_map(function ($value) { return trim((string) $value); }, $rows[$i]);
            if (implode('', $row) === '') continue;
            $row = array_pad($row, count($this->importHeaders()), '');
            if (count($row) !== count($this->importHeaders())) {
                $result['errors'][] = ['line' => $i + 1, 'message' => 'Số cột không đúng mẫu.'];
                continue;
            }
            $data = array_combine($this->importHeaders(), $row);
            $error = $this->validateImportRow($data);
            if ($error === '' && !$this->create($data)) {
                $error = 'Mã đơn vị đã tồn tại hoặc không lưu được dữ liệu.';
            }
            if ($error !== '') {
                $result['errors'][] = ['line' => $i + 1, 'message' => $error];
            } else {
                $result['successCount']++;
            }
        }
        return $result;
    }

    public function validateImportRow(&$data) {
        if (!preg_match('/^(THPT|THCS|SO)-[A-Za-z0-9_-]{1,45}$/', $data['MaDonVi'])) return 'Mã đơn vị phải bắt đầu bằng THPT-, THCS- hoặc SO- và chỉ gồm chữ, số, gạch ngang hoặc gạch dưới.';
        if ($data['TenDonVi'] === '' || mb_strlen($data['TenDonVi']) > 150) return 'Tên đơn vị bắt buộc và tối đa 150 ký tự.';
        if (!in_array($data['LoaiDonVi'], ['THPT', 'THCS', 'So'], true)) return 'Loại đơn vị phải là THPT, THCS hoặc So.';
        if (mb_strlen($data['DiaChi']) > 255 || mb_strlen($data['KhuVuc']) > 50) return 'Địa chỉ tối đa 255 ký tự, khu vực tối đa 50 ký tự.';
        if ($data['KhuVuc'] === '') $data['KhuVuc'] = 'KhuVuc_1';
        if ($data['SDT'] !== '' && !preg_match('/^0[0-9]{8,10}$/', $data['SDT'])) return 'Số điện thoại phải có 9–11 chữ số, bắt đầu bằng 0.';
        if ($data['Email'] !== '' && (strlen($data['Email']) > 150 || !filter_var($data['Email'], FILTER_VALIDATE_EMAIL))) return 'Email không hợp lệ.';
        if ($data['TongChiTieu'] === '') $data['TongChiTieu'] = '0';
        $quota = filter_var($data['TongChiTieu'], FILTER_VALIDATE_INT);
        if ($quota === false || $quota < 0 || $quota > 100000) return 'Tổng chỉ tiêu phải là số nguyên từ 0 đến 100000.';
        if ($data['LoaiDonVi'] !== 'THPT' && $quota !== 0) return 'Đơn vị THCS/Sở để tổng chỉ tiêu bằng 0 hoặc để trống.';
        return '';
    }

    public function validateUpdate($data) {
        $name = trim((string)($data['TenDonVi'] ?? ''));
        $address = trim((string)($data['DiaChi'] ?? ''));
        $region = trim((string)($data['KhuVuc'] ?? ''));
        $phone = trim((string)($data['SDT'] ?? ''));
        $email = trim((string)($data['Email'] ?? ''));
        if ($name === '' || mb_strlen($name) > 150) return 'Tên đơn vị bắt buộc và tối đa 150 ký tự.';
        if (mb_strlen($address) > 255 || mb_strlen($region) > 50) return 'Địa chỉ tối đa 255 ký tự, khu vực tối đa 50 ký tự.';
        if ($phone !== '' && !preg_match('/^0[0-9]{8,10}$/', $phone)) return 'Số điện thoại phải có 9–11 chữ số, bắt đầu bằng 0.';
        if ($email !== '' && (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL))) return 'Email không hợp lệ.';
        return '';
    }

    public function update($id, $data) {
        $validationError = $this->validateUpdate($data);
        if ($validationError !== '') return false;
        $p = new Connect();
        $con = $p->connect();
        if (!$con) return false;
        $stmt = $con->prepare('UPDATE DonVi SET TenDonVi=:name, DiaChi=:address, KhuVuc=:region, SDT=:phone, Email=:email WHERE MaDonVi=:id');
        return $stmt->execute([
            'name' => trim($data['TenDonVi']), 'address' => trim($data['DiaChi'] ?? ''),
            'region' => trim($data['KhuVuc'] ?? ''), 'phone' => trim($data['SDT'] ?? ''),
            'email' => trim($data['Email'] ?? ''), 'id' => $id
        ]);
    }

    public function deactivate($id) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) return false;
        try {
            $con->beginTransaction();
            $stmt = $con->prepare('SELECT MaDonVi, LoaiDonVi FROM DonVi WHERE MaDonVi=:id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $unit = $stmt->fetch();
            if (!$unit) throw new RuntimeException('Không tìm thấy đơn vị.');

            $stmt = $con->prepare("UPDATE DonVi SET TrangThai='NgungHoatDong' WHERE MaDonVi=:id");
            $stmt->execute(['id' => $id]);
            if ($unit['LoaiDonVi'] === 'THPT') {
                $stmt = $con->prepare("UPDATE TruongTHPT SET TrangThaiHoatDong='NgungHoatDong' WHERE MaTruong=:id");
                $stmt->execute(['id' => $id]);
            }
            $con->commit();
            return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) $con->rollBack();
            return false;
        }
    }

    public function deleteSafely($id) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) return ['success' => false, 'mode' => 'error'];
        try {
            $con->beginTransaction();
            $stmt = $con->prepare('SELECT MaDonVi, LoaiDonVi FROM DonVi WHERE MaDonVi=:id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $unit = $stmt->fetch();
            if (!$unit) throw new RuntimeException('Không tìm thấy đơn vị.');

            $references = [
                ['CanBo', 'MaDonVi'],
                ['HoSoThiSinh', 'MaTruongTHCS']
            ];
            if ($unit['LoaiDonVi'] === 'THPT') {
                $references = array_merge($references, [
                    ['ChiTieuTuyenSinh', 'MaTruong'], ['DiemChuan', 'MaTruong'],
                    ['NguyenVong', 'MaTruong'], ['KetQuaXetTuyen', 'MaTruong']
                ]);
            }
            $hasReferences = false;
            foreach ($references as [$table, $column]) {
                $check = $con->prepare("SELECT COUNT(*) FROM `$table` WHERE `$column`=:id");
                $check->execute(['id' => $id]);
                if ((int)$check->fetchColumn() > 0) { $hasReferences = true; break; }
            }

            if ($hasReferences) {
                $stmt = $con->prepare("UPDATE DonVi SET TrangThai='NgungHoatDong' WHERE MaDonVi=:id");
                $stmt->execute(['id' => $id]);
                if ($unit['LoaiDonVi'] === 'THPT') {
                    $stmt = $con->prepare("UPDATE TruongTHPT SET TrangThaiHoatDong='NgungHoatDong' WHERE MaTruong=:id");
                    $stmt->execute(['id' => $id]);
                }
                $con->commit();
                return ['success' => true, 'mode' => 'deactivated'];
            }

            $stmt = $con->prepare('DELETE FROM DonVi WHERE MaDonVi=:id');
            $stmt->execute(['id' => $id]);
            $con->commit();
            return ['success' => true, 'mode' => 'deleted'];
        } catch (Exception $e) {
            if ($con->inTransaction()) $con->rollBack();
            return ['success' => false, 'mode' => 'error'];
        }
    }

    public function reactivate($id) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) return false;
        try {
            $con->beginTransaction();
            $stmt = $con->prepare('SELECT LoaiDonVi FROM DonVi WHERE MaDonVi=:id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $unit = $stmt->fetch();
            if (!$unit) throw new RuntimeException('Không tìm thấy đơn vị.');

            if ($unit['LoaiDonVi'] === 'THPT') {
                $stmt = $con->prepare('SELECT MaTruong FROM TruongTHPT WHERE MaTruong=:id FOR UPDATE');
                $stmt->execute(['id' => $id]);
                if ($stmt->fetchColumn() === false) throw new RuntimeException('Thiếu cấu hình trường THPT.');
                $stmt = $con->prepare("UPDATE TruongTHPT SET TrangThaiHoatDong='HoatDong' WHERE MaTruong=:id");
                $stmt->execute(['id' => $id]);
            }

            $stmt = $con->prepare("UPDATE DonVi SET TrangThai='HoatDong' WHERE MaDonVi=:id");
            $stmt->execute(['id' => $id]);
            $con->commit();
            return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) $con->rollBack();
            return false;
        }
    }

    public function delete($id) {
        return $this->deleteSafely($id)['success'];
    }
}
