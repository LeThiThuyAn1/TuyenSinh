# Đặc tả Cơ chế & Thuật toán Xét tuyển Lớp 10 (UC19 & UC24)

## 1. Quy tắc tính Điểm xét tuyển (ĐXT) & Điều kiện sơ loại
1. **Công thức tính điểm:**
   $$\text{ĐXT} = (\text{Điểm Toán} \times \text{Hệ số}) + (\text{Điểm Ngữ văn} \times \text{Hệ số}) + (\text{Điểm Ngoại ngữ} \times \text{Hệ số}) + \text{Điểm Ưu tiên}$$
2. **Điều kiện hợp lệ:**
   - Thí sinh có `HoSoThiSinh.DangKyDuThi = TRUE` và `TrangThaiHoSo = 'DaDuyet'`.
   - Thí sinh dự thi đủ số môn quy định, không vi phạm quy chế hủy bài thi và không có môn nào bị điểm liệt ($\text{Điểm} \le 0$).
3. **Tiêu chí phụ (Tie-breaker):**
   - Trường hợp nhiều thí sinh bằng điểm nhau ở mức điểm chuẩn cuối cùng của một nguyện vọng, hệ thống sắp xếp ưu tiên theo thứ tự:
     1. Tổng điểm 3 môn thi (chưa cộng điểm ưu tiên).
     2. Điểm môn Toán.
     3. Điểm môn Ngữ văn.
     4. Điểm trung bình cả năm lớp 9 (`HoSoThiSinh.DiemTB_Lop9`).

---

## 2. Nguyên tắc phân bổ chỉ tiêu theo 3 Nguyện vọng (NV1, NV2, NV3)
- Mỗi thí sinh được đăng ký tối đa 3 nguyện vọng xếp theo thứ tự ưu tiên từ cao xuống thấp: **NV1 $\rightarrow$ NV2 $\rightarrow$ NV3**.
- **Nguyên tắc loại trừ:** Thí sinh đã trúng tuyển ở nguyện vọng ưu tiên cao hơn sẽ tự động bị loại khỏi danh sách xét tuyển của các nguyện vọng thấp hơn (và các trường khác).
- Với mỗi trường THPT có tổng chỉ tiêu là $C$:
  - **Nguyện vọng 1 (NV1):** Dành tối đa **$50\%$** tổng chỉ tiêu ($T_1 = \text{round}(0.5 \times C)$).
    - *Trường hợp 1 (Đủ/Thừa NV1):* Số thí sinh đạt điều kiện NV1 ($N_1 \ge T_1$). Lấy đủ $T_1$ thí sinh từ trên xuống. Phân bổ tiếp **$30\%$** chỉ tiêu cho NV2 ($T_2 = \text{round}(0.3 \times C)$) và **$20\%$** còn lại cho NV3 ($T_3 = C - |DS_{NV1}| - T_2$).
    - *Trường hợp 2 (Thiếu NV1):* $N_1 < T_1$. Lấy toàn bộ $N_1$ thí sinh. Phần chỉ tiêu thiếu hụt ($\Delta_1 = T_1 - N_1$) được điều chuyển sang NV2 và NV3 theo tỷ lệ **$60\%$ cho NV2** và **$40\%$ cho NV3**:
      $$T_2 = \text{round}(0.3 \times C + 0.6 \times \Delta_1)$$
      $$T_3 = C - N_1 - T_2$$
  - **Nguyện vọng 2 (NV2):** Xét danh sách thí sinh đăng ký NV2 vào trường (đã loại bỏ những em đậu NV1 ở trường khác).
    - Nếu số thí sinh khả dụng $N_2 \ge T_2$: Lấy $T_2$ thí sinh cao điểm nhất.
    - Nếu $N_2 < T_2$: Lấy toàn bộ $N_2$ thí sinh; phần thiếu hụt ($\Delta_2 = T_2 - N_2$) được cộng dồn toàn bộ sang chỉ tiêu NV3 ($T_3 \leftarrow T_3 + \Delta_2$).
  - **Nguyện vọng 3 (NV3):** Vét cạn số chỉ tiêu $T_3$ còn lại từ danh sách thí sinh đăng ký NV3 khả dụng.

---

## 3. Mã giả triển khai chuẩn (Reference Implementation)

```javascript
/**
 * Thuật toán xét tuyển lớp 10 đợt chính thức (UC19)
 * @param {Array} schools - Danh sách trường THPT kèm TongChiTieu
 * @param {Array} candidates - Danh sách thí sinh kèm điểm từng môn, DiemUuTien, DiemTBLop9
 * @param {Array} preferences - Danh sách nguyện vọng (MaThiSinh, MaTruongTHPT, ThuTuNguyenVong)
 * @returns {Array} Danh sách KetQuaXetTuyen (TrangThaiDuyet = 'TamThoi')
 */
function runAdmissionAlgorithm(schools, candidates, preferences) {
  // 1. Lọc thí sinh đủ điều kiện & tính TongDiem
  const validCandidatesMap = new Map();
  for (const c of candidates) {
    if (!c.dangKyDuThi || c.trangThaiHoSo !== 'DaDuyet') continue;
    if (c.diemToan <= 0 || c.diemVan <= 0 || c.diemNgoaiNgu <= 0) continue; // Điểm liệt

    const tongDiemMon = (c.diemToan * c.heSoToan) + (c.diemVan * c.heSoVan) + (c.diemNgoaiNgu * c.heSoNgoaiNgu);
    const diemXetTuyen = Number((tongDiemMon + c.diemUuTien).toFixed(2));

    validCandidatesMap.set(c.maThiSinh, {
      ...c,
      tongDiemMon,
      diemXetTuyen
    });
  }

  // Hàm sắp xếp theo Điểm xét tuyển giảm dần + Tiêu chí phụ
  const compareCandidates = (a, b) => {
    if (b.diemXetTuyen !== a.diemXetTuyen) return b.diemXetTuyen - a.diemXetTuyen;
    if (b.tongDiemMon !== a.tongDiemMon) return b.tongDiemMon - a.tongDiemMon;
    if (b.diemToan !== a.diemToan) return b.diemToan - a.diemToan;
    if (b.diemVan !== a.diemVan) return b.diemVan - a.diemVan;
    return b.diemTBLop9 - a.diemTBLop9;
  };

  const admittedStudentIds = new Set();
  const admittedRecords = [];

  // Helper lấy danh sách thí sinh đăng ký NV k vào trường maTruong chưa trúng tuyển nơi nào
  const getPool = (maTruong, thuTuNV) => {
    const pool = [];
    for (const pref of preferences) {
      if (pref.maTruongTHPT === maTruong && pref.thuTuNguyenVong === thuTuNV) {
        if (!admittedStudentIds.has(pref.maThiSinh) && validCandidatesMap.has(pref.maThiSinh)) {
          pool.push({
            ...validCandidatesMap.get(pref.maThiSinh),
            maNguyenVong: pref.maNguyenVong
          });
        }
      }
    }
    return pool.sort(compareCandidates);
  };

  const commitAdmitted = (selectedList, maTruong) => {
    for (const item of selectedList) {
      admittedStudentIds.add(item.maThiSinh);
      admittedRecords.push({
        maThiSinh: item.maThiSinh,
        maTruongTHPT: maTruong,
        maNguyenVong: item.maNguyenVong,
        dotXetTuyen: 'ChinhThuc',
        diemXetTuyen: item.diemXetTuyen,
        ketQua: 'TrungTuyen',
        trangThaiDuyet: 'TamThoi',
        trangThaiCongBo: 'ChuaCongBo',
        trangThaiNhapHoc: 'ChuaXacNhan'
      });
    }
  };

  // 2. Chạy xét tuyển cho từng trường THPT
  for (const school of schools) {
    const C = school.tongChiTieu;
    if (C <= 0) continue;

    // --- BƯỚC 1: XÉT NV1 ---
    const poolNV1 = getPool(school.maTruong, 1);
    const targetNV1 = Math.round(0.5 * C);
    let takenNV1 = [];
    let quotaNV2 = 0;
    let quotaNV3 = 0;

    if (poolNV1.length >= targetNV1) {
      takenNV1 = poolNV1.slice(0, targetNV1);
      quotaNV2 = Math.round(0.3 * C);
      quotaNV3 = C - takenNV1.length - quotaNV2;
    } else {
      takenNV1 = poolNV1;
      const deltaNV1 = targetNV1 - poolNV1.length;
      quotaNV2 = Math.round(0.3 * C + deltaNV1 * 0.6);
      quotaNV3 = C - takenNV1.length - quotaNV2;
    }
    commitAdmitted(takenNV1, school.maTruong);

    // --- BƯỚC 2: XÉT NV2 ---
    const poolNV2 = getPool(school.maTruong, 2);
    let takenNV2 = [];
    if (poolNV2.length >= quotaNV2) {
      takenNV2 = poolNV2.slice(0, quotaNV2);
    } else {
      takenNV2 = poolNV2;
      const deltaNV2 = quotaNV2 - poolNV2.length;
      quotaNV3 += deltaNV2;
    }
    commitAdmitted(takenNV2, school.maTruong);

    // --- BƯỚC 3: XÉT NV3 ---
    const poolNV3 = getPool(school.maTruong, 3);
    const takenNV3 = poolNV3.slice(0, Math.max(0, quotaNV3));
    commitAdmitted(takenNV3, school.maTruong);
  }

  // 3. Ghi nhận danh sách thí sinh không trúng tuyển nguyện vọng nào
  for (const [maThiSinh, candidate] of validCandidatesMap.entries()) {
    if (!admittedStudentIds.has(maThiSinh)) {
      admittedRecords.push({
        maThiSinh,
        maTruongTHPT: null,
        maNguyenVong: null,
        dotXetTuyen: 'ChinhThuc',
        diemXetTuyen: candidate.diemXetTuyen,
        ketQua: 'KhongTrungTuyen',
        trangThaiDuyet: 'TamThoi',
        trangThaiCongBo: 'ChuaCongBo',
        trangThaiNhapHoc: 'ChuaXacNhan'
      });
    }
  }

  return admittedRecords;
}
```

---

## 4. Xét tuyển Bổ sung (UC24)
- **Điều kiện kích hoạt:** Đợt xét tuyển chính thức đã hoàn tất bước `UC22` (Xác nhận nhập học) và trường THPT vẫn còn chỉ tiêu trống:
  $$\text{Chỉ tiêu bổ sung} = \text{Tổng chỉ tiêu được giao} - \text{Số thí sinh đã xác nhận nhập học (DaNhapHoc)}$$
- **Đối tượng tham gia:** Thí sinh chưa trúng tuyển ở đợt chính thức (`KetQua = 'KhongTrungTuyen'`) hoặc đã hủy xác nhận nhập học theo quy định của Sở GD&ĐT.
- **Cơ chế xét:** Sắp xếp thí sinh đăng ký xét tuyển bổ sung vào trường theo `DiemXetTuyen` từ cao xuống thấp và lấy đủ đến khi hết chỉ tiêu bổ sung.