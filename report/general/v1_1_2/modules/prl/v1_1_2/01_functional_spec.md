# MODULE PRL — ĐẶC TẢ CHỨC NĂNG (Lương & Nhân sự)
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** "Hợp đồng lao động" → "Cấu trúc lương"; thêm TNCN đầy đủ vào công thức lương

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Cấu trúc lương (Salary Structure)** | Quy định tổng thể về các khoản lương, phụ cấp và khấu trừ của một nhân viên; thay thế thuật ngữ "hợp đồng lao động" trong hệ thống |
| **Lương cơ bản (Basic Salary)** | Mức lương thỏa thuận cố định hàng tháng trong cấu trúc lương |
| **Lương đóng BHXH (SI Base Salary)** | Mức lương dùng để tính đóng BHXH; thường = lương cơ bản (có thể khác theo quy định) |
| **BHXH (Social Insurance)** | Bảo hiểm xã hội; tỷ lệ NV đóng 8%, công ty đóng 17.5% của lương BHXH |
| **BHYT (Health Insurance)** | Bảo hiểm y tế; NV đóng 1.5%, công ty đóng 3% |
| **BHTN (Unemployment Insurance)** | Bảo hiểm thất nghiệp; NV đóng 1%, công ty đóng 1% |
| **Tổng BHXH NV (Total SI Employee)** | 8% + 1.5% + 1% = 10.5% của lương đóng BHXH |
| **Tổng BHXH CT (Total SI Employer)** | 17.5% + 3% + 1% = 21.5% của lương đóng BHXH |
| **TNCN (Personal Income Tax — PIT)** | Thuế thu nhập cá nhân; tính theo biểu lũy tiến từng phần 7 bậc |
| **Thu nhập chịu thuế** | Thu nhập tính thuế = Lương gross - BHXH NV - Khấu trừ gia cảnh |
| **Khấu trừ gia cảnh** | Bản thân: 11 triệu/tháng; mỗi người phụ thuộc: 4.4 triệu/tháng |
| **Lương net** | Tiền thực nhận = gross - BHXH NV - TNCN - Tạm ứng |
| **Kỳ lương (Payroll Run)** | Chu kỳ tính lương, thường là 1 tháng; mỗi kỳ tạo 1 bảng lương |
| **Bảng công (Attendance Sheet)** | Ghi nhận số ngày/giờ làm việc thực tế của từng NV trong tháng |

---

## II. TỔNG QUAN

Module PRL quản lý hồ sơ nhân viên, cấu trúc lương, chấm công, tính lương và các loại bảo hiểm theo quy định Việt Nam.

**Điểm mới v1.1.2:**
- "Hợp đồng lao động" → **"Cấu trúc lương"** (`prl_salary_structures`)
- Công thức tính lương đầy đủ: BHXH/BHYT/BHTN + **TNCN** + tạm ứng
- Hạch toán TNCN: Dr 334, Cr 3335 (Thuế TNCN phải nộp)

---

## III. DANH SÁCH CHỨC NĂNG

### 3.1 Quản lý nhân viên

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-EMP-01 | Tạo hồ sơ nhân viên | `prl_employees` + liên kết `sys_profiles` |
| PRL-EMP-02 | Cập nhật hồ sơ | Thông tin cá nhân, NH, người phụ thuộc |
| PRL-EMP-03 | Nghỉ việc | Đặt `termination_date`, tính lương cuối |
| PRL-EMP-04 | Quản lý phụ thuộc | CRUD người phụ thuộc (tính khấu trừ TNCN) |
| PRL-EMP-05 | Phòng ban / Chức vụ | CRUD phòng ban, chức vụ |

### 3.2 Cấu trúc lương *(đổi tên từ Hợp đồng lao động)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-SS-01 | Tạo cấu trúc lương | `prl_salary_structures` — lương cơ bản + khoản mục |
| PRL-SS-02 | Thêm khoản mục lương | `prl_salary_structure_items` — phụ cấp/khấu trừ |
| PRL-SS-03 | Cập nhật cấu trúc | Tạo phiên bản mới (effective_from mới) |
| PRL-SS-04 | Cảnh báo hết hạn | Thông báo trước 30 ngày hết hạn |

### 3.3 Chấm công

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-ATT-01 | Tạo bảng công | `prl_attendance_sheets` theo tháng |
| PRL-ATT-02 | Nhập chấm công | `prl_attendance_records` từng NV/ngày |
| PRL-ATT-03 | Import Excel | Nhập hàng loạt |
| PRL-ATT-04 | Phê duyệt bảng công | Duyệt trước khi tính lương |

### 3.4 Tính lương

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-PR-01 | Tạo kỳ tính lương | `prl_payroll_runs` |
| PRL-PR-02 | Tính lương tự động | Tính gross + BHXH + TNCN + net |
| PRL-PR-03 | Phê duyệt lương | Workflow duyệt |
| PRL-PR-04 | Ghi sổ lương | Kích hoạt PAYROLL_POSTED → journal + FND |
| PRL-PR-05 | Xuất bảng lương | Excel/PDF |

### 3.5 Bảo hiểm xã hội

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-SI-01 | Cấu hình tỷ lệ BHXH | `prl_si_configs` theo quy định hiện hành |
| PRL-SI-02 | Tính BHXH tự động | NV + CT per kỳ lương |
| PRL-SI-03 | Báo cáo nộp BHXH | Danh sách đóng theo tháng |

### 3.6 Tạm ứng lương

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-ADV-01 | Tạo tạm ứng | `prl_salary_advances` |
| PRL-ADV-02 | Phê duyệt tạm ứng | Workflow duyệt |
| PRL-ADV-03 | Trừ tạm ứng | Tự động trừ vào lương kỳ tính |

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Công thức tính lương đầy đủ (v1.1.2)

```
Tính lương gross:
  gross_salary = basic_salary × (worked_days / total_working_days)
               + SUM(allowances)
               - SUM(deductions)

Tính BHXH phần nhân viên (10.5%):
  si_employee = si_base_salary × 0.105
    (BHXH: 8% + BHYT: 1.5% + BHTN: 1%)

Tính BHXH phần công ty (21.5%):
  si_employer = si_base_salary × 0.215
    (BHXH: 17.5% + BHYT: 3% + BHTN: 1%)

Tính thu nhập chịu thuế TNCN:
  taxable_income = gross_salary
                 - si_employee
                 - personal_deduction (11,000,000 VND/tháng)
                 - dependent_deduction (4,400,000 × số người PT)
                 - salary_advances (tạm ứng trong kỳ)

Tính TNCN (biểu lũy tiến 7 bậc):
  pit_amount = TaxTable(taxable_income)
    Bậc 1: ≤5tr  → 5%
    Bậc 2: 5–10tr → 10%
    Bậc 3: 10–18tr → 15%
    Bậc 4: 18–32tr → 20%
    Bậc 5: 32–52tr → 25%
    Bậc 6: 52–80tr → 30%
    Bậc 7: >80tr → 35%

Lương net (tiền thực nhận):
  net_salary = gross_salary
             - si_employee
             - pit_amount
             - salary_advances
```

### 4.2 Sự kiện PAYROLL_POSTED (cập nhật)

```
[PRL Module]:
  prl_payroll_runs.is_posted = 1
  INSERT prl_employee_payables (mỗi NV)
  INSERT bus_event_queue {PAYROLL_POSTED, payroll_run_id}

[ACC Handler — async]:
  INSERT acc_journal_vouchers
  Entries:
    Dr 641/642/622, Cr 334      — Chi phí lương
    Dr 641/642/622, Cr 3383     — BHXH phần công ty
    Dr 334,         Cr 3335     — Thuế TNCN khấu trừ (MỚI)
    Dr 334,         Cr 111/112  — Trả lương (nếu ghi sổ ngay)

[FND Handler — async]:
  INSERT fnd_cash_payments (payment_type=2) — nếu trả lương ngay
```

### 4.3 Ràng buộc

- Không sửa bảng lương đã ghi sổ — điều chỉnh vào kỳ tiếp
- `prl_employees.id` = `sys_profiles.id` (1:1)
- Tỷ lệ BHXH không vượt giới hạn: NV ≤ 10.5%, CT ≤ 21.5%
- Lương cơ bản ≥ lương tối thiểu vùng theo quy định hiện hành
- Số người phụ thuộc được giảm trừ: tối đa 5 người/NV

---

## V. PHÂN QUYỀN MODULE PRL

| Action | Permission code |
|--------|----------------|
| Xem nhân viên | `prl.employee.view` |
| Tạo/sửa nhân viên | `prl.employee.create/update` |
| Quản lý cấu trúc lương | `prl.salary_structure.create/update` |
| Nhập chấm công | `prl.attendance.create` |
| Duyệt chấm công | `prl.attendance.approve` |
| Tính lương | `prl.payroll_run.create` |
| Phê duyệt lương | `prl.payroll_run.approve` |
| Ghi sổ lương | `prl.payroll_run.post` |
| Xuất bảng lương | `prl.report.export` |
