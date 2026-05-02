# MODULE PRL — ĐẶC TẢ CHỨC NĂNG (Lương & Nhân sự)
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- `delivery_staff_id` đổi FK từ `usr_users.id` → `sys_profiles.id` (type_code=EMPLOYEE)
- Tỷ lệ BHXH (NV 10.5%, DN 21.5%) và biểu thuế TNCN 7 bậc được cấu hình trong `prl_si_configs` / `prl_tax_brackets` — không hard-code; cung cấp seed data mặc định

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Cấu trúc lương (Salary Structure)** | Quy định tổng thể về lương cơ bản, phụ cấp và khấu trừ của một NV |
| **Lương cơ bản (Basic Salary)** | Mức lương thỏa thuận cố định hàng tháng |
| **Phụ cấp giao vận (Delivery Allowance)** | Khoản thưởng/phụ cấp cho NV giao vận nội bộ dựa trên số chuyến giao thành công |
| **Hoa hồng kỹ thuật dịch vụ (Service Commission)** | Khoản hoa hồng cho NV kỹ thuật tham gia bán/thực hiện dịch vụ; tính theo doanh thu phân bổ |
| **BHXH (Social Insurance)** | Bảo hiểm xã hội; tỷ lệ cấu hình trong `prl_si_configs` (mặc định: NV 10.5%, CT 21.5%) |
| **TNCN (Personal Income Tax)** | Thuế TNCN; biểu lũy tiến cấu hình trong `prl_tax_brackets` (mặc định: 7 bậc 5%→35%) |
| **prl_si_configs** | Bảng cấu hình tỷ lệ BHXH — thay đổi được khi Nhà nước sửa luật |
| **prl_tax_brackets** | Bảng biểu thuế TNCN — thay đổi được khi Nhà nước sửa biểu thuế |
| **Lương net** | Tiền thực nhận = gross - BHXH NV - TNCN - Tạm ứng |
| **Kỳ lương (Payroll Run)** | Chu kỳ tính lương hàng tháng |

---

## II. TỔNG QUAN

Module PRL quản lý hồ sơ nhân viên, cấu trúc lương, chấm công, tính lương và bảo hiểm.

**Tính năng tính lương:**
- **Phụ cấp giao vận nội bộ:** Nguồn từ `shp_orders` (carrier_type=internal, status=5, `delivery_staff_id` = `sys_profiles.id`)
- **Hoa hồng kỹ thuật dịch vụ:** Nguồn từ `sal_invoice_technical_staff.revenue_share`
- **BHXH cấu hình được:** Tỷ lệ trong `prl_si_configs` (effective_from/to)
- **TNCN cấu hình được:** Biểu thuế trong `prl_tax_brackets` (effective_from/to)

---

## III. DANH SÁCH CHỨC NĂNG

### 3.1 Quản lý nhân viên

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-EMP-01 | Tạo hồ sơ nhân viên | `prl_employees` + liên kết `sys_profiles` (1:1) |
| PRL-EMP-02 | Cập nhật hồ sơ | Thông tin cá nhân, NH, người phụ thuộc |
| PRL-EMP-03 | Nghỉ việc | Đặt `termination_date` |
| PRL-EMP-04 | Quản lý phụ thuộc | Người phụ thuộc tính khấu trừ TNCN |
| PRL-EMP-05 | Phòng ban / Chức vụ | CRUD phòng ban, chức vụ |

### 3.2 Cấu trúc lương

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-SS-01 | Tạo cấu trúc lương | `prl_salary_structures` |
| PRL-SS-02 | Cập nhật cấu trúc | Tạo phiên bản mới có effective_from |
| PRL-SS-03 | Gán cấu trúc cho NV | Một NV có 1 cấu trúc hiệu lực tại mỗi thời điểm |

### 3.3 Chấm công

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-ATT-01 | Tạo bảng chấm công | `prl_attendance_sheets` theo tháng |
| PRL-ATT-02 | Nhập ngày công | `prl_attendance_records` (từng ngày) |
| PRL-ATT-03 | Duyệt chấm công | Manager phê duyệt |

### 3.4 Cấu hình BHXH (v1.1.5 — cấu hình được)

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-SI-01 | Xem cấu hình BHXH | Tỷ lệ NV và DN hiện hành từ `prl_si_configs` |
| PRL-SI-02 | Tạo cấu hình BHXH mới | Khi Nhà nước thay đổi tỷ lệ — tạo bản mới có effective_from |

### 3.5 Cấu hình biểu thuế TNCN (v1.1.5 — cấu hình được)

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-TAX-01 | Xem biểu thuế TNCN | Bảng 7 bậc thuế lũy tiến từ `prl_tax_brackets` |
| PRL-TAX-02 | Tạo biểu thuế mới | Khi Nhà nước thay đổi biểu thuế — tạo bản mới có effective_from |

### 3.6 Cấu hình phụ cấp giao vận

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-DA-01 | Tạo cấu hình phụ cấp giao vận | `prl_delivery_allowance_configs` — phụ cấp/chuyến + điều kiện |
| PRL-DA-02 | Cập nhật cấu hình | Tạo phiên bản mới (effective_from mới) |
| PRL-DA-03 | Xem lịch sử giao vận NV | Số chuyến giao theo tháng từ SHP |

### 3.7 Cấu hình hoa hồng kỹ thuật dịch vụ

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-SC-01 | Tạo cấu hình hoa hồng | `prl_service_commission_configs` — % theo vai trò |
| PRL-SC-02 | Xem doanh thu dịch vụ NV | Doanh thu phân bổ theo tháng từ SAL |

### 3.8 Tính lương

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-PR-01 | Tạo kỳ tính lương | `prl_payroll_runs` |
| PRL-PR-02 | Tính lương tự động | Bao gồm delivery_allowance + service_commission; BHXH và TNCN từ bảng cấu hình |
| PRL-PR-03 | Phê duyệt lương | Workflow duyệt |
| PRL-PR-04 | Ghi sổ lương | PAYROLL_POSTED → journal + FND |
| PRL-PR-05 | Xuất bảng lương | Excel/PDF (có cột phụ cấp giao vận và hoa hồng KT) |

### 3.9 Tạm ứng lương

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-ADV-01 | Tạo tạm ứng | `prl_salary_advances` |
| PRL-ADV-02 | Phê duyệt tạm ứng | Trừ vào `net_salary` trong kỳ tính lương |

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Công thức tính lương gross

```
gross_salary = basic_salary × (worked_days / total_working_days)
             + SUM(allowances từ salary_structure_items)
             + delivery_allowance     ← từ shp_orders (delivery_staff_id = sys_profiles.id)
             + service_commission     ← từ sal_invoice_technical_staff
             - SUM(deductions)

delivery_allowance:
  delivery_order_count = COUNT(shp_orders WHERE delivery_staff_id = NV's profile_id
                                AND carrier_type='internal' AND status=5
                                AND MONTH(document_date) = period_month)
  IF delivery_order_count >= config.min_orders_per_month:
    delivery_allowance = delivery_order_count × config.allowance_per_order
  ELSE: delivery_allowance = 0

service_commission:
  service_revenue = SUM(sal_invoice_technical_staff.revenue_share
                        WHERE staff_id = NV's profile_id AND invoice posted in period)
  service_commission = service_revenue × config.commission_rate
```

### 4.2 BHXH — lấy từ prl_si_configs (v1.1.5)

```
Tỷ lệ BHXH lấy từ bản ghi hiệu lực trong prl_si_configs:
  SELECT si_employee_rate, si_employer_rate, si_base_cap
  FROM prl_si_configs
  WHERE effective_from <= :period_last_day
    AND (effective_to IS NULL OR effective_to >= :period_first_day)
  ORDER BY effective_from DESC LIMIT 1

Mặc định (seed data):
  si_employee_rate = 0.105   (10.5%)
  si_employer_rate = 0.215   (21.5%)
  si_base_cap = NULL         (không giới hạn, hoặc thiết lập theo tháng lương cơ sở × 20)

Tính:
  si_employee = MIN(si_base_salary, si_base_cap) × si_employee_rate
  si_employer = MIN(si_base_salary, si_base_cap) × si_employer_rate
```

### 4.3 TNCN — lấy từ prl_tax_brackets (v1.1.5)

```
Biểu thuế lấy từ prl_tax_brackets có effective_from phù hợp:
  SELECT bracket_level, income_from, income_to, tax_rate, progressive_deduction
  FROM prl_tax_brackets
  WHERE effective_from <= :period_last_day
    AND (effective_to IS NULL OR effective_to >= :period_first_day)
  ORDER BY bracket_level

Mặc định (seed data — 7 bậc TT111/2013):
  Bậc 1: ≤ 5 triệu          → 5%
  Bậc 2: 5–10 triệu         → 10%
  Bậc 3: 10–18 triệu        → 15%
  Bậc 4: 18–32 triệu        → 20%
  Bậc 5: 32–52 triệu        → 25%
  Bậc 6: 52–80 triệu        → 30%
  Bậc 7: > 80 triệu         → 35%

Tính:
  taxable_income = gross_salary - si_employee - personal_deduction - dependent_deduction
  tncn_amount = tính lũy tiến theo biểu thuế hiệu lực
```

### 4.4 Công thức net

```
net_salary = gross_salary - si_employee - tncn_amount - salary_advance
```

### 4.5 Sự kiện PAYROLL_POSTED

```
[PRL Module]:
  prl_payroll_runs.is_posted = 1
  INSERT prl_employee_payables (mỗi NV)
  INSERT bus_event_queue {PAYROLL_POSTED}

[ACC Handler]:
  Dr 641 (gross - delivery_allowance - service_commission)  — Lương kinh doanh/HC
  Dr 641/642 (delivery_allowance)                           — Phụ cấp giao vận
  Dr 641 (service_commission)                               — Hoa hồng KT dịch vụ
  Dr 641/642 (si_employer)                                  — BHXH công ty
  Cr 334 (net + si_employee + tncn_amount)
  Cr 3383 (si_employer + si_employee)
  Cr 3335 (tncn_amount)

[FND Handler]:
  INSERT fnd_cash_payments (amount = SUM(net_salary))
```

### 4.6 Ràng buộc

- Không sửa bảng lương đã ghi sổ
- `delivery_staff_id` trong SHP phải là `sys_profiles.id` (EMPLOYEE) — nhất quán với PRL
- `delivery_allowance` tính từ SHP với delivery_staff_id = employee's profile_id
- `service_commission` tính từ SAL với staff_id = employee's profile_id
- Luôn dùng config BHXH/TNCN có `effective_from` phù hợp với kỳ lương đang tính

---

## V. PHÂN QUYỀN MODULE PRL

| Action | Permission code |
|--------|----------------|
| Xem nhân viên | `prl.employee.view` |
| Tạo/sửa nhân viên | `prl.employee.create/update` |
| Quản lý cấu trúc lương | `prl.salary_structure.create/update` |
| Cấu hình BHXH | `prl.si_config.manage` |
| Cấu hình biểu thuế TNCN | `prl.tax_bracket.manage` |
| Cấu hình phụ cấp giao vận | `prl.delivery_allowance.manage` |
| Cấu hình hoa hồng KT | `prl.service_commission.manage` |
| Nhập chấm công | `prl.attendance.create` |
| Duyệt chấm công | `prl.attendance.approve` |
| Tính lương | `prl.payroll_run.create` |
| Phê duyệt lương | `prl.payroll_run.approve` |
| Ghi sổ lương | `prl.payroll_run.post` |
| Xuất bảng lương | `prl.report.export` |
