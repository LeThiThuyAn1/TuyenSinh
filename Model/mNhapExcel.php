<?php
require_once("Model/connect.php");
require_once("Model/mBaiThi.php");
require_once("Model/mCoiThi.php");
require_once("Model/mPhucKhao.php");
require_once("Model/mNhatKy.php");
require_once("Model/mQuyen.php");
require_once("Model/mXetTuyen.php");
/** Danh sách mẫu và xử lý các chức năng nhập Excel còn lại. */
class MNhapExcel {
    public function formats() {
        return [
            'quotas'=>['title'=>'chỉ tiêu', 'page'=>['admin','quotas'], 'roles'=>['Admin'],
                'headers'=>['MaTruong','NamHoc','LoaiDien','SoLuong'],
                'sample'=>['THPT-07','2026','Thuong','300']],
            'sites'=>['title'=>'điểm thi', 'page'=>['sogddt','councils'], 'roles'=>['Admin','SoGDDT'],
                'headers'=>['MaDiemThi','TenDiemThi','DiaDiem','SoPhongThi'],
                'sample'=>['DT-03','Điểm thi mẫu','TP.HCM','10']],
            'councils'=>['title'=>'hội đồng thi', 'page'=>['sogddt','councils'], 'roles'=>['Admin','SoGDDT'],
                'headers'=>['MaHoiDong','TenHoiDong','LoaiHoiDong','SoQuyetDinh','ThoiGianBatDau','ThoiGianKetThuc','MaDiemThi'],
                'sample'=>['HD-COI-03','Hội đồng coi thi mẫu','CoiThi','QD-03','2026-06-05 07:00:00','2026-06-07 17:00:00','DT-01']],
            'rooms'=>['title'=>'phòng thi', 'page'=>['sogddt','councils'], 'roles'=>['Admin','SoGDDT'],
                'headers'=>['MaPhongThi','TenPhong','MaDiemThi','SucChua'],
                'sample'=>['PT-09','Phòng thi 09','DT-01','24']],
            'schedules'=>['title'=>'lịch thi', 'page'=>['sogddt','periods'], 'roles'=>['Admin','SoGDDT'],
                'headers'=>['MaLichThi','MaMonThi','NgayThi','BuoiThi','ThoiGianBatDau','ThoiLuongPhut'],
                'sample'=>['LT-TOAN-02','TOAN','2026-06-08','Sang','07:30:00','120']],
            'proctors'=>['title'=>'phân công coi thi', 'page'=>['coithi','index'], 'roles'=>['Admin','ThuKyCoiThi','HoiDongThi'],
                'headers'=>['MaCanBo','MaPhongThi','MaLichThi','VaiTroCoiThi'],
                'sample'=>['CB-04','PT-03','LT-TOAN-01','GiamThi_1']],
            'scores'=>['title'=>'điểm thi theo mã phách', 'page'=>['chamthi','index'], 'roles'=>['Admin','ThuKyChamThi','HoiDongCham'],
                'headers'=>['MaPhach','DiemVong1','DiemVong2','DiemVong3','LyDo'],
                'sample'=>['PH-T-8801','8.5','8.5','','Nhập theo biên bản chấm thi']],
            'appeals'=>['title'=>'kết quả phúc khảo', 'page'=>['phuckhao','index'], 'roles'=>['Admin','ThuKyPhucKhao','HoiDongPhucKhao'],
                'headers'=>['MaPhucKhao','DiemMoi','MaCanBo','GhiChu'],
                'sample'=>['PK-001','8.5','CB-05','Đã đối chiếu biên bản phúc khảo']],
            'wishes'=>['title'=>'nguyện vọng thí sinh', 'page'=>['sogddt','admission'], 'roles'=>['Admin','SoGDDT'],
                'headers'=>['SoBaoDanh','NV1','NV2','NV3'],
                'sample'=>['900001','THPT-01','THPT-02','THPT-03']],
        ];
    }

    public function import($kind, $rows, $actor, $bag=null) {
        $format = $this->formats()[$kind];
        $result = [
            'successCount' => 0,
            'skippedCount' => 0,
            'errors' => []
        ];
        $sourceLines=[];
        $seen = [];
        for ($i=1; $i<count($rows); $i++) {
            $row = array_map(function ($value) { return trim((string)$value); }, $rows[$i]);
            if (implode('', $row) === '') continue;
            $row = array_pad($row, count($format['headers']), '');
            try {
                if (count($row) !== count($format['headers'])) throw new RuntimeException('Số cột không đúng mẫu.');
                $data = array_combine($format['headers'], $row);

                // Bỏ qua bài có mã phách nhưng chưa nhập điểm
                if (
                    $kind === 'scores' &&
                    $data['MaPhach'] !== '' &&
                    $data['DiemVong1'] === '' &&
                    $data['DiemVong2'] === '' &&
                    $data['DiemVong3'] === '' &&
                    $data['LyDo'] === ''
                ) {
                    $result['skippedCount']++;
                    continue;
                }

                $key = $row[0];
                if ($kind === 'quotas') $key = implode('|', $row);
                if ($kind === 'proctors') $key = implode('|', $row);
                if (isset($seen[$key])) throw new RuntimeException('Dữ liệu lặp lại trong cùng file.');
                $saved = $this->save($kind, $data, $actor, $bag);
                $seen[$key] = true;
                if ($saved === false) {
                    $result['skippedCount']++;
                } else {
                    $result['successCount']++;
                }
            } catch (Exception $e) {
                $message = $e instanceof PDOException ? 'Mã bị trùng, mã tham chiếu không tồn tại hoặc dữ liệu không lưu được.' : $e->getMessage();
                $result['errors'][] = ['line'=>$sourceLines[$i]??($i+1), 'message'=>$message];
            }
        }
        return $result;
    }

    private function integer($value, $max=100000) {
        $number = filter_var($value, FILTER_VALIDATE_INT);
        if ($number === false || $number < 0 || $number > $max) throw new RuntimeException('Số lượng phải là số nguyên từ 0 đến '.$max.'.');
        return $number;
    }
    private function dateValue($value, $format='Y-m-d') {
        if (is_numeric($value)) $value = gmdate($format, (int)round(((float)$value-25569)*86400));
        $date = DateTime::createFromFormat('!'.$format, $value);
        if (!$date || $date->format($format) !== $value) throw new RuntimeException('Ngày/giờ không đúng dạng '.$format.'.');
        return $value;
    }
    private function exists($con, $table, $field, $id) {
        $stmt=$con->prepare("SELECT * FROM $table WHERE $field=:id");
        $stmt->execute(['id'=>$id]); $row=$stmt->fetch();
        if (!$row) throw new RuntimeException('Không tìm thấy mã '.$id.' trong '.$table.'.');
        return $row;
    }
    private function insert($con, $table, $data) {
        // Tên bảng và cột chỉ được truyền từ các nhánh cố định bên dưới.
        $columns=array_keys($data);
        $stmt=$con->prepare('INSERT INTO '.$table.' ('.implode(',',$columns).') VALUES (:'.implode(',:',$columns).')');
        $stmt->execute($data);
    }

    // Dùng chung cho nhập Excel, thêm và chỉnh sửa lịch thi.
    public function validateSchedule($con, $data, $exclude = '') {
        foreach ($this->formats()['schedules']['headers'] as $field) {
            if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
                throw new RuntimeException('Thiếu thông tin: '.$field.'.');
            }
        }
        if (mb_strlen($data['MaLichThi']) > 50) {
            throw new RuntimeException('Mã lịch thi quá dài.');
        }
        $this->exists($con, 'MonThi', 'MaMonThi', $data['MaMonThi']);
        $data['NgayThi'] = $this->dateValue($data['NgayThi']);
        $time = $data['ThoiGianBatDau'];
        if (is_numeric($time)) {
            if ((float)$time < 0 || (float)$time >= 1) {
                throw new RuntimeException('Giờ thi không hợp lệ.');
            }
            $time = gmdate('H:i:s', (int)round((float)$time * 86400));
        }
        if (preg_match('/^\d{2}:\d{2}$/', $time)) $time .= ':00';
        $data['ThoiGianBatDau'] = $this->dateValue($time, 'H:i:s');
        $data['ThoiLuongPhut'] = $this->integer($data['ThoiLuongPhut'], 360);
        if (!$data['ThoiLuongPhut'] || !in_array($data['BuoiThi'], ['Sang', 'Chieu'], true)) {
            throw new RuntimeException('Thời lượng hoặc buổi thi không hợp lệ.');
        }
        $stmt = $con->prepare('SELECT COUNT(*) FROM LichThi WHERE MaMonThi=? AND NgayThi=? AND BuoiThi=? AND MaLichThi<>?');
        $stmt->execute([$data['MaMonThi'], $data['NgayThi'], $data['BuoiThi'], $exclude]);
        if ($stmt->fetchColumn() > 0) {
            throw new RuntimeException('Môn thi đã có lịch trong buổi này.');
        }
        return $data;
    }

    public function save($kind, $d, $actor, $bag=null) {
        foreach ($d as $field=>$value) {
            if ($value === '' && !in_array($field, ['DiemVong3','NV2','NV3'], true) && !($kind==='scores' && $field==='LyDo')) throw new RuntimeException('Thiếu cột bắt buộc: '.$field.'.');
            if ($kind==='scores' && str_starts_with($field,'Ma') && !preg_match('/^[A-Za-z0-9_-]{1,50}$/',$value)) throw new RuntimeException('Mã '.$field.' chỉ gồm chữ, số, gạch ngang hoặc gạch dưới, tối đa 50 ký tự.');
            if (mb_strlen($value) > 500) throw new RuntimeException('Nội dung cột '.$field.' quá dài.');
        }
        $p=new Connect(); $con=$p->connect();
        if (!$con) throw new RuntimeException('Không kết nối được CSDL.');
        try {
            $con->beginTransaction();
            $stmt=$con->prepare("SELECT * FROM TaiKhoan WHERE MaTaiKhoan=:id AND TrangThai='KichHoat'");$stmt->execute(['id'=>$actor]);$user=$stmt->fetch();
            if (!$user || !in_array($user['VaiTro'],$this->formats()[$kind]['roles'],true)) throw new RuntimeException('Không có quyền nhập danh sách này.');
            $pQuyen=new MQuyen();$scope=$pQuyen->getScope($user);
            if (!in_array($user['VaiTro'],['Admin','SoGDDT'],true)) {
                if ($kind==='scores') {
                    $stmt=$con->prepare('SELECT MaBi FROM BaiThi WHERE MaPhach=:id');$stmt->execute(['id'=>$d['MaPhach']]);
                    if (!in_array($stmt->fetchColumn(),$scope['bags'],true)) throw new RuntimeException('Bì bài ngoài phạm vi chấm được phân công.');
                }
                if ($kind==='proctors') {
                    $room=$this->exists($con,'PhongThi','MaPhongThi',$d['MaPhongThi']);
                    if (!in_array($room['MaDiemThi'],$scope['sites'],true)) throw new RuntimeException('Phòng thi ngoài phạm vi hội đồng.');
                }
                if ($kind==='appeals') {
                    $stmt=$con->prepare('SELECT pt.MaDiemThi FROM PhucKhao pk JOIN HoSoThiSinh hs ON pk.MaThiSinh=hs.MaThiSinh JOIN PhongThi pt ON hs.MaPhongThi=pt.MaPhongThi WHERE pk.MaPhucKhao=:id');
                    $stmt->execute(['id'=>$d['MaPhucKhao']]);
                    if (!in_array($stmt->fetchColumn(),$scope['sites'],true)) {
                        throw new RuntimeException('Đơn phúc khảo ngoài phạm vi.');
                    }
                    $d['MaCanBo']=$scope['officer'];
                }
                if ($kind==='wishes') {
                    $profile=$this->exists($con,'HoSoThiSinh','SoBaoDanh',$d['SoBaoDanh']);
                    if (!$scope['unit']||$profile['MaTruongTHCS']!==$scope['unit']) throw new RuntimeException('Thí sinh không thuộc trường THCS của bạn.');
                }
            }
            $old=null;
            switch ($kind) {
                case 'quotas':
                    $school=$this->exists($con,'TruongTHPT','MaTruong',$d['MaTruong']);
                    $year=$this->integer($d['NamHoc'],2100);
                    if ($year<2000 || !in_array($d['LoaiDien'],['Thuong','TuyenThang','Chuyen'],true)) throw new RuntimeException('Năm học hoặc loại diện không hợp lệ.');
                    $quantity=$this->integer($d['SoLuong']);
                    $stmt=$con->prepare('SELECT COUNT(*) FROM ChiTieuTuyenSinh WHERE MaTruong=:school AND NamHoc=:year AND LoaiDien=:type');
                    $stmt->execute(['school'=>$d['MaTruong'],'year'=>$year,'type'=>$d['LoaiDien']]);
                    if ($stmt->fetchColumn()>0) throw new RuntimeException('Trường đã có chỉ tiêu cho năm học/loại diện này. Dùng nút Chỉnh sửa để thay đổi.');
                    $this->insert($con,'ChiTieuTuyenSinh',['MaChiTieu'=>'CT-'.bin2hex(random_bytes(6)),'MaTruong'=>$d['MaTruong'],'NamHoc'=>$year,'TongChiTieu'=>$quantity,'LoaiDien'=>$d['LoaiDien'],'SoLuong'=>$quantity,'TrangThai'=>'HieuLuc']);
                    $stmt=$con->prepare("SELECT SUM(SoLuong) FROM ChiTieuTuyenSinh WHERE MaTruong=:school AND NamHoc=:year AND TrangThai='HieuLuc'");
                    $stmt->execute(['school'=>$d['MaTruong'],'year'=>$year]);$total=$stmt->fetchColumn();
                    $stmt=$con->prepare('UPDATE ChiTieuTuyenSinh SET TongChiTieu=:total WHERE MaTruong=:school AND NamHoc=:year');
                    $stmt->execute(['total'=>$total,'school'=>$d['MaTruong'],'year'=>$year]);
                    $stmt=$con->prepare('SELECT MAX(NamHoc) FROM ChiTieuTuyenSinh WHERE MaTruong=:school');$stmt->execute(['school'=>$d['MaTruong']]);
                    if ((int)$stmt->fetchColumn()===$year) {
                        $stmt=$con->prepare('UPDATE TruongTHPT SET TongChiTieu=:total WHERE MaTruong=:school');$stmt->execute(['total'=>$total,'school'=>$d['MaTruong']]);
                    }
                    break;
                case 'sites':
                    $d['SoPhongThi']=$this->integer($d['SoPhongThi'],1000);$d['TrangThai']='HoatDong';
                    $this->insert($con,'DiemThi',$d);break;
                case 'councils':
                    if (!in_array($d['LoaiHoiDong'], ['CoiThi','ChamThi','PhucKhao'], true)) {
                        throw new RuntimeException('Loại hội đồng không hợp lệ.');
                    }
                    if (trim($d['TenHoiDong']) === '' || trim($d['SoQuyetDinh']) === '') {
                        throw new RuntimeException('Tên hội đồng và số quyết định không được để trống.');
                    }
                    $this->exists($con, 'DiemThi', 'MaDiemThi', $d['MaDiemThi']);
                    $stmt = $con->prepare('SELECT COUNT(*) FROM HoiDongThi WHERE MaDiemThi=:site AND LoaiHoiDong=:type');
                    $stmt->execute(['site'=>$d['MaDiemThi'], 'type'=>$d['LoaiHoiDong']]);
                    if ($stmt->fetchColumn() > 0) {
                        throw new RuntimeException('Điểm thi đã có hội đồng cùng loại.');
                    }
                    $d['ThoiGianBatDau'] = $this->dateValue($d['ThoiGianBatDau'], 'Y-m-d H:i:s');
                    $d['ThoiGianKetThuc'] = $this->dateValue($d['ThoiGianKetThuc'], 'Y-m-d H:i:s');
                    if ($d['ThoiGianKetThuc'] <= $d['ThoiGianBatDau']) {
                        throw new RuntimeException('Thời gian kết thúc phải sau thời gian bắt đầu.');
                    }
                    $d['TrangThai'] = 'ThanhLap';
                    $this->insert($con, 'HoiDongThi', $d);
                    break;
                case 'rooms':
                    // Khóa điểm thi để các thao tác bổ sung phòng không ghi đè số lượng.
                    $stmt = $con->prepare('SELECT MaDiemThi FROM DiemThi WHERE MaDiemThi = ? FOR UPDATE');
                    $stmt->execute([$d['MaDiemThi']]);
                    if (!$stmt->fetch()) throw new RuntimeException('Không tìm thấy điểm thi.');
                    $d['SucChua']=$this->integer($d['SucChua'],1000);
                    if (!$d['SucChua']) throw new RuntimeException('Sức chứa phải lớn hơn 0.');
                    $d['TrangThai']='KhaDung';$this->insert($con,'PhongThi',$d);
                    $stmt = $con->prepare('SELECT COUNT(*) FROM PhongThi WHERE MaDiemThi = ?');
                    $stmt->execute([$d['MaDiemThi']]);
                    $roomTotal = (int)$stmt->fetchColumn();
                    $stmt = $con->prepare('UPDATE DiemThi SET SoPhongThi = ? WHERE MaDiemThi = ?');
                    $stmt->execute([$roomTotal, $d['MaDiemThi']]);
                    break;
                case 'schedules':
                    $d = $this->validateSchedule($con, $d);
                    $this->insert($con, 'LichThi', $d);
                    break;
                case 'proctors':
                    $this->exists($con,'CanBo','MaCanBo',$d['MaCanBo']);
                    $this->exists($con,'PhongThi','MaPhongThi',$d['MaPhongThi']);
                    $this->exists($con,'LichThi','MaLichThi',$d['MaLichThi']);
                    if (!in_array($d['VaiTroCoiThi'],['GiamThi_1','GiamThi_2','GiamSat'],true)) throw new RuntimeException('Vai trò coi thi không hợp lệ.');
                    $pCoiThi = new MCoiThi();
                    $d['MaPhanCong'] = 'PC-'.bin2hex(random_bytes(6));
                    $res=$pCoiThi->assignProctor($d, $actor);
                    if (!$res['success']) {
                        throw new RuntimeException($res['message']);
                    }
                    break;
                case 'scores':
                    if ($bag === null || $bag === '') throw new RuntimeException('Vui lòng chọn bì bài thi.');
                    foreach (['DiemVong1','DiemVong2','DiemVong3'] as $field) {
                        if ($field==='DiemVong3' && $d[$field]==='') continue;
                        if (!is_numeric($d[$field]) || $d[$field]<0 || $d[$field]>10) throw new RuntimeException('Điểm phải từ 0 đến 10.');
                    }
                    $stmt=$con->prepare('SELECT bt.*,m.TrangThaiKhoaDiem FROM BaiThi bt JOIN BiBaiThi b ON bt.MaBi=b.MaBi JOIN MonThi m ON b.MaMonThi=m.MaMonThi WHERE bt.MaPhach=:id FOR UPDATE');
                    $stmt->execute(['id'=>$d['MaPhach']]);
                    $old = $stmt->fetch();
                    if (!$old || $old['TrangThaiKhoaDiem']==='DaKhoa') throw new RuntimeException('Mã phách không tồn tại hoặc môn đã khóa điểm.');
                    if ($bag!==null && $old['MaBi']!==$bag) throw new RuntimeException('Mã phách không thuộc bì đang chọn.');
                    // Dòng chờ vòng 3 có sẵn điểm cũ: chưa điền vòng 3 thì không cập nhật.
                    if ($old['TrangThaiNhapDiem'] === 'LechDiem' && $old['DiemSo'] === null &&
                        $d['DiemVong3'] === '' && (float)$old['DiemVong1'] === (float)$d['DiemVong1'] &&
                        (float)$old['DiemVong2'] === (float)$d['DiemVong2']) {
                        $con->commit();
                        return false;
                    }
                    // Bài lệch điểm chỉ được bổ sung vòng 3.
                    $mode = 'input';
                    if ($old['TrangThaiNhapDiem'] === 'LechDiem') {
                        $mode = 'third';
                    }
                    $pBaiThi=new MBaiThi();
                    if (!$pBaiThi->updateScore($old['MaBaiThi'],$d['DiemVong1'],$d['DiemVong2'],$d['DiemVong3']===''?null:$d['DiemVong3'],'Nhập Excel',$actor,$mode)) throw new RuntimeException('Không lưu được điểm.');
                    break;
                case 'appeals':
                    if (!is_numeric($d['DiemMoi']) || $d['DiemMoi']<0 || $d['DiemMoi']>10) {
                        throw new RuntimeException('Điểm phúc khảo phải từ 0 đến 10.');
                    }
                    $old=$this->exists($con,'PhucKhao','MaPhucKhao',$d['MaPhucKhao']);
                    if (!in_array($old['TrangThai'],['ChoXuLy','DangCham'],true)) {
                        throw new RuntimeException('Đơn đã xử lý hoặc bị từ chối, không ghi đè.');
                    }
                    $this->exists($con,'CanBo','MaCanBo',$d['MaCanBo']);
                    $pPhucKhao=new MPhucKhao();
                    if (!$pPhucKhao->updateResult($d['MaPhucKhao'],$d['DiemMoi'],$d['GhiChu'],$d['MaCanBo'],$actor)) {
                        throw new RuntimeException('Không lưu được kết quả phúc khảo.');
                    }
                    break;
                case 'wishes':
                    $student=$this->exists($con,'HoSoThiSinh','SoBaoDanh',$d['SoBaoDanh']);
                    $stmt=$con->prepare('SELECT COUNT(*) FROM KetQuaXetTuyen WHERE MaThiSinh=:id');$stmt->execute(['id'=>$student['MaThiSinh']]);
                    if ($stmt->fetchColumn()>0) throw new RuntimeException('Thí sinh đã có kết quả xét tuyển, không thay đổi nguyện vọng.');
                    $used=[];$empty=false;
                    for ($nv=1;$nv<=3;$nv++) {
                        if ($d['NV'.$nv]==='') {$empty=true;continue;}
                        if ($empty || in_array($d['NV'.$nv],$used,true)) throw new RuntimeException('NV phải liên tục từ NV1 và không trùng trường.');
                        $this->exists($con,'TruongTHPT','MaTruong',$d['NV'.$nv]);$used[]=$d['NV'.$nv];
                    }
                    $stmt=$con->prepare('DELETE FROM NguyenVong WHERE MaThiSinh=:id');$stmt->execute(['id'=>$student['MaThiSinh']]);
                    foreach ($used as $index=>$school) $this->insert($con,'NguyenVong',['MaNguyenVong'=>'NV-'.$student['MaThiSinh'].'-'.($index+1),'MaThiSinh'=>$student['MaThiSinh'],'MaTruong'=>$school,'ThuTuNguyenVong'=>$index+1,'LoaiDien'=>'Thuong','TrangThai'=>'HopLe']);
                    break;
                default: throw new RuntimeException('Chức năng nhập không hợp lệ.');
            }
            $log=new MNhatKy();$log->log('NhapExcel_'.$kind,$actor,'NhapDanhSach',$kind,$old,$d,'Nhập một dòng Excel');
            $con->commit();
        } catch (Exception $e) {
            if ($con->inTransaction()) $con->rollBack();
            throw $e;
        }
    }
}
