<?php
/** Thuật toán thuần dữ liệu; xét lần lượt NV1 toàn bộ trường, rồi NV2, NV3. */
class MThuatToanXetTuyen {
    public function compare($a,$b) {
        foreach (['Diem','TongDiemMon','DiemToan','DiemVan','DiemTrungBinhLop9'] as $key) {
            $diff = (float)($b[$key] ?? 0) <=> (float)($a[$key] ?? 0);
            if ($diff) {
                return $diff;
            }
        }
        return strcmp($a['MaThiSinh'],$b['MaThiSinh']);
    }
    public function run($schools,$candidates,$wishes) {
        // Danh sách trúng tuyển, điểm chuẩn, số đã tuyển, chỉ tiêu và nhóm nguyện vọng.
        $admitted = [];
        $cutoffs = [];
        $taken = [];
        $targets = [];
        $pools = [];
        // Gom nguyện vọng hợp lệ theo trường và thứ tự ưu tiên.
        foreach ($wishes as $wish) {
            $id = $wish['MaThiSinh'];
            $nv = (int)$wish['ThuTuNguyenVong'];
            if (!isset($candidates[$id]) || $nv<1 || $nv>3) {
                continue;
            }
            $row = $candidates[$id];
            $row['MaNguyenVong'] = $wish['MaNguyenVong'];
            $row['NV'] = $nv;
            $pools[$wish['MaTruong']][$nv][] = $row;
        }
        // Tính chỉ tiêu NV1, NV2 theo công thức hiện có.
        foreach ($schools as $school) {
            $id = $school['MaTruong'];
            $quota = max(0,(int)$school['ChiTieu']);
            $target1 = min($quota,(int)round(0.5*$quota));
            $actual1 = min($target1,count($pools[$id][1] ?? []));
            $target2 = min($quota-$actual1,(int)round(0.3*$quota+0.6*($target1-$actual1)));
            $targets[$id] = [1=>$target1,2=>$target2];
            $taken[$id] = 0;
        }
        // Xét lần lượt toàn bộ NV1, NV2 rồi NV3.
        for ($nv = 1; $nv <= 3; $nv++) {
            foreach ($schools as $school) {
                $id = $school['MaTruong'];
                $quota = max(0,(int)$school['ChiTieu']);
                // NV3 sử dụng toàn bộ chỉ tiêu còn lại; NV1 và NV2 theo chỉ tiêu đã tính.
                if ($nv === 3) {
                    $target = $quota - $taken[$id];
                } else {
                    $target = min($targets[$id][$nv], $quota - $taken[$id]);
                }
                $pool = $pools[$id][$nv] ?? [];
                usort($pool,[$this,'compare']);
                $count = 0;
                foreach ($pool as $row) {
                    if ($count >= $target) {
                        break;
                    }
                    if (isset($admitted[$row['MaThiSinh']])) {
                        continue;
                    }
                    $row['MaTruong'] = $id;
                    $admitted[$row['MaThiSinh']] = $row;
                    $taken[$id]++;
                    $count++;
                    $cutoffs[$id][$nv] = $row['Diem'];
                }
            }
        }
        $remaining = [];
        foreach ($schools as $school) {
            $remaining[$school['MaTruong']] = max(0,(int)$school['ChiTieu']-$taken[$school['MaTruong']]);
        }
        return ['admitted'=>$admitted,'cutoffs'=>$cutoffs,'remaining'=>$remaining];
    }
}
