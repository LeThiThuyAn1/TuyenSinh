<?php
require_once("Model/connect.php");
require_once("Model/mNhatKy.php");
require_once("Model/mQuyen.php");
class MYeuCauHoSo {
    private $lastError = '';

    public function getLastError() {
        return $this->lastError;
    }

    public function fields() {
        // Chỉ cho phép đề nghị sửa thông tin cá nhân; không cho sửa mã thí sinh,
        // số báo danh, trường học, điểm số hoặc trạng thái hồ sơ.
        return [
            'HoTen' => 'Họ và tên',
            'NgaySinh' => 'Ngày sinh',
            'GioiTinh' => 'Giới tính',
            'CCCD' => 'CCCD',
            'DiaChi' => 'Địa chỉ',
            'Email' => 'Email',
            'Sdt' => 'Số điện thoại'
        ];
    }

    private function valid($field, $value) {
        if (!is_string($field) || !is_string($value) || !array_key_exists($field, $this->fields())) {
            $this->lastError = 'Thông tin được chọn không nằm trong phạm vi cho phép chỉnh sửa.';
            return false;
        }

        $value = trim($value);
        if ($value === '') {
            $this->lastError = 'Vui lòng nhập giá trị mới.';
            return false;
        }

        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        $limits = [
            'HoTen' => 150, 'NgaySinh' => 10, 'GioiTinh' => 3,
            'CCCD' => 12, 'DiaChi' => 255, 'Email' => 150, 'Sdt' => 10
        ];
        if ($length > $limits[$field]) {
            $this->lastError = 'Giá trị nhập quá dài.';
            return false;
        }

        if ($field === 'HoTen' && !preg_match("/^[\\p{L}\\p{M}\\s.'’-]+$/u", $value)) {
            $this->lastError = 'Họ tên chỉ được chứa chữ cái và khoảng trắng.';
            return false;
        }
        if ($field === 'NgaySinh') {
            $date = DateTime::createFromFormat('!Y-m-d', $value);
            if (!$date || $date->format('Y-m-d') !== $value || $value >= date('Y-m-d')) {
                $this->lastError = 'Ngày sinh không hợp lệ hoặc nằm trong tương lai.';
                return false;
            }
        }
        if ($field === 'GioiTinh' && !in_array($value, ['Nam', 'Nu'], true)) {
            $this->lastError = 'Vui lòng chọn giới tính Nam hoặc Nữ.';
            return false;
        }
        if ($field === 'CCCD' && !preg_match('/^\\d{12}$/', $value)) {
            $this->lastError = 'CCCD phải gồm đúng 12 chữ số.';
            return false;
        }
        if ($field === 'Sdt' && !preg_match('/^0\\d{9}$/', $value)) {
            $this->lastError = 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.';
            return false;
        }
        if ($field === 'Email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->lastError = 'Địa chỉ email không đúng định dạng.';
            return false;
        }

        return true;
    }

    public function all($studentId = null, $unit = null) {
        $p=new Connect();$con=$p->connect();if (!$con) return [];
        $sql='SELECT yc.*,hs.MaThiSinh,hs.MaTruongTHCS,hs.SoBaoDanh,ts.HoTen FROM YeuCauChinhSuaHoSo yc JOIN HoSoThiSinh hs ON yc.MaHoSo=hs.MaHoSo JOIN ThiSinh ts ON hs.MaThiSinh=ts.MaThiSinh WHERE 1=1';$params=[];
        if ($studentId!==null) {$sql.=' AND hs.MaThiSinh=:student';$params['student']=$studentId;}
        if ($unit!==null) {$sql.=' AND hs.MaTruongTHCS=:unit';$params['unit']=$unit;}
        $sql.=' ORDER BY yc.NgayTao DESC';$stmt=$con->prepare($sql);$stmt->execute($params);return $stmt->fetchAll();
    }
    public function send($studentId, $field, $value, $reason, $actor) {
        $this->lastError = '';
        if (!is_string($studentId) || trim($studentId) === '') {
            $this->lastError = 'Không xác định được hồ sơ thí sinh.';
            return false;
        }
        if (!is_string($reason) || trim($reason) === '') {
            $this->lastError = 'Vui lòng nhập lý do đề nghị chỉnh sửa.';
            return false;
        }
        $reason = trim($reason);
        $reasonLength = function_exists('mb_strlen') ? mb_strlen($reason, 'UTF-8') : strlen($reason);
        if ($reasonLength > 1000) {
            $this->lastError = 'Lý do đề nghị không được vượt quá 1.000 ký tự.';
            return false;
        }
        if (!$this->valid($field, $value)) return false;
        $value = trim($value);

        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            $this->lastError = 'Không thể kết nối cơ sở dữ liệu. Vui lòng thử lại.';
            return false;
        }

        try {
            $con->beginTransaction();
            $stmt = $con->prepare(
                'SELECT ts.*, hs.MaHoSo
                 FROM ThiSinh ts
                 INNER JOIN HoSoThiSinh hs ON ts.MaThiSinh = hs.MaThiSinh
                 WHERE ts.MaThiSinh = :id
                 FOR UPDATE'
            );
            $stmt->execute(['id' => $studentId]);
            $student = $stmt->fetch();

            if (!$student || empty($student['MaHoSo'])) {
                throw new RuntimeException('Không tìm thấy hồ sơ thí sinh để gửi đề nghị.');
            }
            if (!array_key_exists($field, $student)) {
                throw new RuntimeException('Thông tin được chọn không tồn tại trong hồ sơ.');
            }
            if ((string)$student[$field] === $value) {
                throw new RuntimeException('Giá trị mới phải khác thông tin hiện tại.');
            }

            $id = 'YC-' . bin2hex(random_bytes(6));
            $content = json_encode([
                'field' => $field,
                'old' => (string)$student[$field],
                'new' => $value,
                'reason' => $reason
            ], JSON_UNESCAPED_UNICODE);

            $stmt = $con->prepare(
                "INSERT INTO YeuCauChinhSuaHoSo
                    (MaYeuCau, MaHoSo, NoiDungYeuCau, TrangThai)
                 VALUES (:id, :profile, :content, 'ChoDuyet')"
            );
            $stmt->execute([
                'id' => $id,
                'profile' => $student['MaHoSo'],
                'content' => $content
            ]);

            // Chỉ ghi nhận đề nghị; KHÔNG cập nhật bảng ThiSinh ở bước gửi.
            $con->commit();

            $log = new MNhatKy();
            $log->log('GuiYeuCauSuaHoSo', $actor, 'YeuCauChinhSuaHoSo', $id, null, $content, $reason);
            return true;
        } catch (Throwable $e) {
            if ($con->inTransaction()) $con->rollBack();
            $this->lastError = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Không thể ghi nhận đề nghị chỉnh sửa. Vui lòng thử lại.';
            error_log('MYeuCauHoSo::send - ' . $e->getMessage());
            return false;
        }
    }

    public function decide($id,$decision,$user) {
        if (!in_array($decision,['DaDuyet','TuChoi'],true)) return false;
        $p=new Connect();$con=$p->connect();if (!$con) return false;
        try {
            $con->beginTransaction();
            $stmt=$con->prepare("SELECT yc.*,hs.MaThiSinh,hs.MaTruongTHCS FROM YeuCauChinhSuaHoSo yc JOIN HoSoThiSinh hs ON yc.MaHoSo=hs.MaHoSo WHERE yc.MaYeuCau=:id AND yc.TrangThai='ChoDuyet' FOR UPDATE");$stmt->execute(['id'=>$id]);$request=$stmt->fetch();
            if (!$request) throw new RuntimeException('Không có yêu cầu đang chờ.');
            if ($user['VaiTro']!=='Admin') {$q=new MQuyen();$scope=$q->getScope($user);if (!$scope['unit']||$scope['unit']!==$request['MaTruongTHCS']) throw new RuntimeException('Ngoài phạm vi.');}
            $change=json_decode($request['NoiDungYeuCau'],true);
            if ($decision==='DaDuyet') {
                if (!$change || !$this->valid($change['field']??'', $change['new']??'')) throw new RuntimeException('Nội dung yêu cầu không hợp lệ.');
                $stmt=$con->prepare('SELECT * FROM ThiSinh WHERE MaThiSinh=:id FOR UPDATE');$stmt->execute(['id'=>$request['MaThiSinh']]);$old=$stmt->fetch();
                if (($old[$change['field']]??null)!==$change['old']) throw new RuntimeException('Hồ sơ đã thay đổi, cần gửi yêu cầu mới.');
                $stmt=$con->prepare('UPDATE ThiSinh SET '.$change['field'].'=:value WHERE MaThiSinh=:id');$stmt->execute(['value'=>$change['new'],'id'=>$request['MaThiSinh']]);
            }
            $stmt=$con->prepare('UPDATE YeuCauChinhSuaHoSo SET TrangThai=:status,NgayXuLy=NOW(),NguoiXuLy=:actor WHERE MaYeuCau=:id');$stmt->execute(['status'=>$decision,'actor'=>$user['MaTaiKhoan'],'id'=>$id]);
            $log=new MNhatKy();$log->log('XuLyYeuCauSuaHoSo',$user['MaTaiKhoan'],'YeuCauChinhSuaHoSo',$id,$request,$decision,'Xử lý đề nghị chỉnh sửa');
            $con->commit();return true;
        } catch (Exception $e) {if ($con->inTransaction()) $con->rollBack();return false;}
    }
}
