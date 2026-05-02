# MODULE LƯƠNG — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. MỐI QUAN HỆ GIỮA LƯƠNG VÀ KẾ TOÁN

### 1.1 Bảng lương kích hoạt nhiều bút toán

Khi duyệt bảng lương, hệ thống sinh **hai nhóm bút toán**:

**Nhóm 1 — Hạch toán chi phí lương:**

| event_code | Nợ | Có | Ghi chú |
|-----------|:---:|:---:|---------|
| PAYROLL_POST_LABOR | 622 | 334 | Lương công nhân SX |
| PAYROLL_POST_SALES | 641 | 334 | Lương NVBH |
| PAYROLL_POST_ADMIN | 642 | 334 | Lương nhân viên hành chính |
| PAYROLL_POST_SI_ER | 622/641/642 | 338 | BHXH/BHYT/BHTN phần công ty |
| PAYROLL_POST_PIT | (không bút toán thêm) | 333 | Thuế TNCN (từ 334) |

**Nhóm 2 — Chi trả lương (khi thực trả):**

| event_code | Nợ | Có | Ghi chú |
|-----------|:---:|:---:|---------|
| SALARY_PAYMENT_CASH | 334 | 111 | Chi lương tiền mặt |
| SALARY_PAYMENT_BANK | 334 | 112 | Chi lương chuyển khoản |
| SALARY_ADVANCE | 334 | 111 | Chi tạm ứng lương |

### 1.2 Tài khoản liên quan

| TK | Tên | Vai trò |
|----|-----|---------|
| 334 | Phải trả người lao động | Nợ lương chưa trả |
| 338 | Phải trả, phải nộp khác | BHXH/BHYT/BHTN |
| 333 | Thuế và các khoản nộp NN | Thuế TNCN |
| 622 | Chi phí nhân công trực tiếp | Lương SX |
| 641 | Chi phí bán hàng | Lương NVBH |
| 642 | Chi phí QLDN | Lương bộ phận quản lý |
| 141 | Tạm ứng | Tạm ứng công tác |

---

## 2. LOGIC TÍNH TOÁN CHI TIẾT

### 2.1 Tính lương theo ngày công

```
prorate_ratio = worked_days / standard_days_in_period

basic_salary_earned = base_salary × prorate_ratio

VD: NV lương CB 10,000,000, đi làm 20/26 ngày
  prorate_ratio = 20/26 = 0.769231
  basic_salary_earned = 10,000,000 × 0.769231 = 7,692,310
```

### 2.2 Tính lương OT

```
hourly_rate = base_salary / (standard_days × 8 hours)

ot_normal_pay  = hourly_rate × 1.5 × ot_normal_hours    -- Ngày thường ×150%
ot_weekend_pay = hourly_rate × 2.0 × ot_weekend_hours   -- Cuối tuần ×200%
ot_holiday_pay = hourly_rate × 3.0 × ot_holiday_hours   -- Ngày lễ ×300%

VD: Lương CB 10,000,000, standard = 26 ngày
  hourly_rate = 10,000,000 / (26 × 8) = 48,077 VND/h
  OT 4h ngày thường = 48,077 × 1.5 × 4 = 288,462 VND
```

### 2.3 Tính BHXH/BHYT/BHTN (năm 2026)

```
Mức đóng (% lương đóng BHXH):
  BHXH_ee = 8%,  BHXH_er = 17.5%
  BHYT_ee = 1.5%, BHYT_er = 3%
  BHTN_ee = 1%,  BHTN_er = 1%
  
  Total_ee = 10.5%  (trừ vào lương NV)
  Total_er = 21.5%  (chi phí thêm của công ty)

si_employee = si_base_salary × 10.5%
si_employer = si_base_salary × 21.5%

Trần lương đóng BHXH = 20 × mức lương cơ sở
  (mức lương cơ sở 2026 = 2,340,000 VND → trần = 46,800,000)
```

### 2.4 Tính thuế TNCN tạm tính (biểu lũy tiến)

```
Bước 1: Tính thu nhập chịu thuế (TNCT)
  gross_taxable = SUM(all income items WHERE is_taxable = TRUE)
  TNCT = gross_taxable - si_employee - personal_allowance - dependent_allowance
  
  personal_allowance    = 11,000,000
  dependent_allowance   = 4,400,000 × num_dependents

Bước 2: Áp dụng biểu lũy tiến (nếu TNCT > 0)
  tax = 0
  brackets = [
    (0,        5_000_000,  0.05),
    (5_000_000, 10_000_000, 0.10),
    (10_000_000, 18_000_000, 0.15),
    (18_000_000, 32_000_000, 0.20),
    (32_000_000, 52_000_000, 0.25),
    (52_000_000, 80_000_000, 0.30),
    (80_000_000, +∞,         0.35),
  ]
  
  remaining = TNCT
  FOR (lower, upper, rate) IN brackets:
    taxable_in_bracket = MIN(remaining, upper - lower)
    IF taxable_in_bracket <= 0: break
    tax += taxable_in_bracket × rate
    remaining -= taxable_in_bracket
  
  pit_amount = tax

VD: TNCT = 25,000,000
  Bậc 1: 5M × 5% = 250,000
  Bậc 2: 5M × 10% = 500,000
  Bậc 3: 8M × 15% = 1,200,000
  Bậc 4: 7M × 20% = 1,400,000
  Tổng thuế = 3,350,000
```

### 2.5 Tính net salary

```
gross_income  = SUM(income_lines.amount)
total_deduct  = si_employee + pit + advance_deducted + other_deductions
net_salary    = gross_income - total_deduct

Công nợ lương NV:
  employee_payable.amount = net_salary
  Khi chi lương: employee_payable.amount -= payment_amount
```

---

## 3. RÀNG BUỘC NGHIỆP VỤ

### 3.1 Tính toàn vẹn bảng lương

| Ràng buộc | Công thức kiểm tra |
|-----------|-------------------|
| Net ≥ 0 | net_salary ≥ 0 (trừ đi nhiều hơn thu về → cần xử lý) |
| Cân bằng bút toán | SUM(Nợ chi phí) = SUM(Có 334) + SUM(Có 338) + SUM(Có 333) |
| Một kỳ một lần | UNIQUE (payroll_run: period_year, period_month, branch_id) |
| Trần BHXH | si_base_salary ≤ 46,800,000 (2026) |

### 3.2 Tính tạm ứng

```
max_advance = base_salary × max_advance_rate  (mặc định 50%)

IF salary_advance.amount > max_advance:
    → Cảnh báo / Cần duyệt đặc biệt
```

---

## 4. CÁC TRƯỜNG HỢP KIỂM THỬ

### TC-PAY-001: Tính lương đủ tháng

| Điều kiện | Kết quả |
|-----------|---------|
| Lương CB = 15,000,000; đi làm đủ 26/26 ngày | basic = 15,000,000 |
| Phụ cấp ăn = 730,000 (không tính thuế) | — |
| BHXH_ee = 15M × 8% = 1,200,000 | — |
| BHYT_ee = 15M × 1.5% = 225,000 | — |
| BHTN_ee = 15M × 1% = 150,000 | — |
| gross = 15,730,000; TNCT = 15M - 1,575,000 - 11M = 2,425,000 | PIT = 2,425,000 × 5% = 121,250 |
| Net = 15,730,000 - 1,575,000 - 121,250 = 14,033,750 | |

### TC-PAY-002: Tính lương thiếu công

| Điều kiện | Kết quả |
|-----------|---------|
| Lương CB = 10,000,000; đi làm 20/26 ngày | prorate = 20/26 |
| basic earned = 10M × (20/26) = 7,692,308 | — |

### TC-PAY-003: Tạm ứng lương

| Bước | Hành động | Kết quả |
|------|-----------|---------|
| 1 | Tạm ứng 3,000,000 tháng 4 | advance status = Đã chi |
| 2 | Tính lương T4, net = 10,000,000 | ADVANCE line: -3,000,000 |
| 3 | Net trả thực tế = 10M - 3M = 7,000,000 | — |

### TC-PAY-004: BHXH trần lương đóng

| Điều kiện | Kết quả |
|-----------|---------|
| Lương CB = 60,000,000 (vượt trần) | si_base = 46,800,000 (trần 2026) |
| BHXH_ee = 46,800,000 × 8% = 3,744,000 | Không dùng lương 60M để tính |

### TC-PAY-005: Thuế TNCN — NV có người phụ thuộc

| Điều kiện | Kết quả |
|-----------|---------|
| gross_taxable = 30,000,000 | — |
| si_employee = 3,150,000 | — |
| TNCT = 30M - 3.15M - 11M - 4.4M × 2 = 7,050,000 | PIT = 5M×5% + 2.05M×10% = 250,000 + 205,000 = 455,000 |

### TC-PAY-006: Duyệt bảng lương và hạch toán

| Bước | Hành động | Kết quả |
|------|-----------|---------|
| 1 | Duyệt payroll_run tháng 4/2026 | status = Approved |
| 2 | Hạch toán | journal_voucher: Nợ 641 / Có 334 (net) + Nợ 641/Có 338 (BHXH CT) |
| 3 | Chi lương chuyển khoản | cash_payment; Nợ 334 / Có 112 |

### TC-PAY-007: Không tạo 2 kỳ lương cho cùng tháng

| Bước | Hành động | Kết quả |
|------|-----------|---------|
| 1 | Tạo payroll_run T4/2026 | Thành công |
| 2 | Tạo lại payroll_run T4/2026 | Lỗi: "Kỳ lương đã tồn tại" |

---

## 5. KPI NHÂN SỰ

| KPI | Công thức |
|-----|-----------|
| Chi phí lương / doanh thu | Tổng lương / Doanh thu × 100% |
| Lương bình quân | Tổng lương net / Số NV |
| Tỷ lệ tạm ứng | Tổng TU / Tổng lương × 100% |
| Số NV đang làm | COUNT(employment_status=1) |
| Biến động lương | (Tổng lương kỳ này - kỳ trước) / kỳ trước × 100% |
