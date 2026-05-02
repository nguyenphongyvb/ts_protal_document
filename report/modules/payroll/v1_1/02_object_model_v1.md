# MODULE LƯƠNG — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. DANH SÁCH ĐỐI TƯỢNG

| Đối tượng | Loại | Mô tả |
|-----------|------|-------|
| Employee | Entity (ext partners) | Thông tin nhân viên mở rộng |
| EmployeeDepartment | Master | Phòng ban |
| EmployeePosition | Master | Chức vụ |
| EmploymentContract | Aggregate Root | Hợp đồng lao động |
| ContractSalaryItem | Entity | Khoản lương trong hợp đồng |
| SalaryItem | Master | Danh mục khoản lương/phụ cấp/khấu trừ |
| AttendanceSheet | Aggregate Root | Bảng công theo kỳ |
| AttendanceRecord | Entity | Công của từng NV |
| PayrollRun | Aggregate Root | Kỳ tính lương |
| PayrollRecord | Entity | Bảng lương của từng NV |
| PayrollRecordLine | Entity | Từng khoản trong phiếu lương NV |
| SalaryAdvance | Aggregate Root | Tạm ứng lương |
| EmployeePayable | Entity | Công nợ lương NV |

---

## 2. CHI TIẾT TỪNG ĐỐI TƯỢNG

### 2.1 Employee (mở rộng từ partners)

```
Employee (extends Partner, partner_type = 3)
├── id: UUID (= partners.id)
├── -- Thông tin cá nhân
├── date_of_birth: date
├── gender: enum {1=Nam, 2=Nữ, 3=Khác}
├── id_card_number: string(20)     -- CMND/CCCD
├── id_card_date: date
├── id_card_place: string
├── tax_code: string(20)           -- MSTCN
├── social_insurance_number: string(20)
├── -- Thông tin công việc
├── department_id: UUID → EmployeeDepartment
├── position_id: UUID → EmployeePosition
├── hire_date: date
├── probation_end_date: date (nullable)
├── termination_date: date (nullable)
├── employment_status: enum {1=Đang làm, 2=Nghỉ việc, 3=Tạm nghỉ}
├── -- Tài khoản nhận lương
├── salary_bank_account: string(50)
├── salary_bank_id: UUID → Bank
├── -- Giảm trừ gia cảnh
├── num_dependents: int DEFAULT 0
└── branch_id: UUID
```

---

### 2.2 SalaryItem

```
SalaryItem
├── id: UUID
├── code: string(20)
├── name: string(255)
├── item_type: enum {1=Thu nhập, 2=Khấu trừ, 3=Đóng góp CT}
├── calculation_type: enum {1=Cố định, 2=% lương CB, 3=Công thức, 4=Thủ công}
├── formula: text (nullable)       -- Công thức nếu calculation_type = 3
├── is_taxable: bool               -- Tính vào thu nhập chịu thuế?
├── is_si_included: bool           -- Tính vào lương đóng BHXH?
├── accounting_account: string(20) -- TK kế toán
├── sort_order: int
└── is_active: bool
```

Ví dụ khoản lương chuẩn:

| Code | Tên | Type | calculation_type | is_taxable |
|------|-----|------|-----------------|-----------|
| BASIC | Lương cơ bản | 1=Thu nhập | 1=Cố định | ✓ |
| MEAL | Phụ cấp ăn | 1=Thu nhập | 1=Cố định | ✗ (≤730K) |
| PHONE | Phụ cấp ĐT | 1=Thu nhập | 1=Cố định | ✗ |
| OT | Làm thêm giờ | 1=Thu nhập | 3=Công thức | ✓ |
| BHXH_EE | BHXH phần NV | 2=Khấu trừ | 2=% lương CB | ✗ |
| BHYT_EE | BHYT phần NV | 2=Khấu trừ | 2=% lương CB | ✗ |
| BHTN_EE | BHTN phần NV | 2=Khấu trừ | 2=% lương CB | ✗ |
| PIT | Thuế TNCN | 2=Khấu trừ | 3=Công thức | — |
| ADVANCE | Trừ tạm ứng | 2=Khấu trừ | 4=Thủ công | ✗ |
| BHXH_ER | BHXH phần CT | 3=Đóng góp CT | 2=% | — |
| BHYT_ER | BHYT phần CT | 3=Đóng góp CT | 2=% | — |

---

### 2.3 EmploymentContract

```
EmploymentContract
├── id: UUID
├── employee_id: UUID → Employee
├── contract_number: string
├── contract_type: enum {1=Thử việc, 2=Xác định TH, 3=Không xác định TH, 4=Thời vụ}
├── start_date: date
├── end_date: date (nullable)
├── base_salary: decimal(18,4)     -- Lương cơ bản theo hợp đồng
├── si_base_salary: decimal(18,4)  -- Lương đóng BHXH (có thể khác lương CB)
├── probation_salary_rate: decimal(10,6) -- Tỷ lệ lương thử việc (0.85)
├── position_id: UUID → EmployeePosition
├── department_id: UUID → EmployeeDepartment
├── is_current: bool               -- Hợp đồng hiện tại
├── branch_id: UUID
└── salary_items: ContractSalaryItem[]  -- Các khoản cố định trong HĐ
```

---

### 2.4 AttendanceRecord

```
AttendanceRecord
├── id: UUID
├── attendance_sheet_id: UUID
├── employee_id: UUID
├── -- Ngày công
├── standard_days: decimal(4,2)    -- Số công chuẩn trong kỳ (VD: 26)
├── worked_days: decimal(4,2)      -- Số ngày thực tế đi làm
├── annual_leave_days: decimal(4,2) -- Nghỉ phép năm
├── sick_leave_days: decimal(4,2)
├── unpaid_leave_days: decimal(4,2) -- Nghỉ không lương
├── holiday_days: decimal(4,2)
├── -- Giờ OT
├── ot_normal_hours: decimal(6,2)  -- OT ngày thường
├── ot_weekend_hours: decimal(6,2) -- OT cuối tuần
├── ot_holiday_hours: decimal(6,2) -- OT ngày lễ
└── note: text
```

---

### 2.5 PayrollRecord (Phiếu lương từng NV)

```
PayrollRecord
├── id: UUID
├── payroll_run_id: UUID → PayrollRun
├── employee_id: UUID → Employee
├── -- Tổng hợp
├── gross_salary: decimal(18,4)    -- Tổng thu nhập trước khấu trừ
├── total_deductions: decimal(18,4) -- Tổng khấu trừ
├── net_salary: decimal(18,4)      -- Lương thực nhận
├── -- BHXH / BHYT
├── si_base: decimal(18,4)         -- Lương đóng BHXH
├── si_employee: decimal(18,4)     -- BHXH/BHYT/BHTN phần NV
├── si_employer: decimal(18,4)     -- BHXH/BHYT/BHTN phần CT
├── -- Thuế TNCN
├── taxable_income: decimal(18,4)  -- Thu nhập chịu thuế
├── pit_amount: decimal(18,4)      -- Thuế TNCN tạm tính
├── -- Tạm ứng
├── advance_deducted: decimal(18,4) -- Tạm ứng trừ trong kỳ
├── -- Trạng thái
├── status: enum {1=Nháp, 2=Đã duyệt, 3=Đã trả, 4=Hủy}
├── payment_date: date (nullable)
└── lines: PayrollRecordLine[]
```

---

### 2.6 PayrollRecordLine (Từng khoản lương)

```
PayrollRecordLine
├── id: UUID
├── record_id: UUID → PayrollRecord
├── salary_item_id: UUID → SalaryItem
├── item_name: string (snapshot)
├── item_type: enum
├── amount: decimal(18,4)
└── note: string (nullable)
```

---

### 2.7 SalaryAdvance

```
SalaryAdvance
├── id: UUID
├── document_number: string
├── document_date: date
├── employee_id: UUID → Employee
├── amount: decimal(18,4)
├── purpose: text
├── payroll_period_year: int    -- Trừ vào lương kỳ nào
├── payroll_period_month: int
├── cash_payment_id: UUID (nullable) -- Phiếu chi tạm ứng
├── status: enum {1=Chờ duyệt, 2=Đã chi, 3=Đã trừ lương, 4=Từ chối}
├── branch_id: UUID
└── created_by / created_at
```

---

## 3. SƠ ĐỒ QUAN HỆ

```
EmployeeDepartment ──1:N── Employee ──1:N── EmploymentContract ──1:N── ContractSalaryItem
EmployeePosition   ──1:N─┘                                              └──N:1── SalaryItem
                          │
                          ├──1:N── AttendanceRecord ──N:1── AttendanceSheet
                          │
                          ├──1:N── PayrollRecord ──N:1── PayrollRun
                          │           │
                          │           └──1:N── PayrollRecordLine ──N:1── SalaryItem
                          │
                          └──1:N── SalaryAdvance ──1:1── CashPayment (module Quỹ)

PayrollRun ──1:1── JournalVoucher (module Kế toán) khi hạch toán
PayrollRecord ──1:N── CashPayment khi chi lương
Employee extends Partner (partners.id = employees.id)
```

---

## 4. SỰ KIỆN (DOMAIN EVENTS)

| Sự kiện | Kích hoạt khi | Xử lý |
|---------|---------------|-------|
| `PayrollRunApproved` | Duyệt bảng lương | Lock records, sinh JournalVoucher |
| `SalaryPaid` | Chi trả lương NV | CashPayment, bút toán Nợ 334/Có 111 |
| `SalaryAdvanceIssued` | Chi tạm ứng lương | CashPayment, bút toán Nợ 334/Có 111 |
| `AdvanceDeducted` | Tự động trừ TU vào bảng lương | Thêm ADVANCE line vào PayrollRecord |
| `ContractExpired` | Hợp đồng hết hạn | Cảnh báo HR để gia hạn |

---

## 5. CHIẾN LƯỢC TÍNH LƯƠNG

### 5.1 Thứ tự tính

```
1. Lấy hợp đồng hiện tại (is_current=1) của NV
2. Lấy bảng công của NV trong kỳ
3. Tính lương theo ngày công:
   prorate_ratio = worked_days / standard_days
   basic_salary_this_period = base_salary × prorate_ratio

4. Với mỗi salary_item trong hợp đồng:
   - calculation_type=1 (cố định): amount = contract_salary_item.amount × prorate_ratio
   - calculation_type=2 (% lương CB): amount = base_salary × rate
   - calculation_type=3 (công thức): evaluate formula
   - calculation_type=4 (thủ công): amount = manually entered

5. Tính OT:
   ot_normal  = hourly_rate × 1.5 × ot_normal_hours
   ot_weekend = hourly_rate × 2.0 × ot_weekend_hours
   ot_holiday = hourly_rate × 3.0 × ot_holiday_hours
   hourly_rate = base_salary / (standard_days × 8)

6. Tính BHXH/BHYT/BHTN:
   BHXH_ee  = si_base_salary × 8%
   BHYT_ee  = si_base_salary × 1.5%
   BHTN_ee  = si_base_salary × 1%
   Total_EE = 10.5%
   
   BHXH_er  = si_base_salary × 17.5%
   BHYT_er  = si_base_salary × 3%
   BHTN_er  = si_base_salary × 1%
   Total_ER = 21.5%

7. Tính thu nhập chịu thuế (taxable_income):
   gross_taxable = SUM(taxable_items)
   taxable_income = gross_taxable - si_employee - personal_deduction - dependent_deduction
   
   personal_deduction    = 11,000,000 / tháng
   dependent_deduction   = 4,400,000 × num_dependents / tháng

8. Tính thuế TNCN (biểu lũy tiến từng phần):
   (Theo VN hiện hành)
   Bậc 1: ≤ 5M → 5%
   Bậc 2: 5M-10M → 10%
   Bậc 3: 10M-18M → 15%
   Bậc 4: 18M-32M → 20%
   Bậc 5: 32M-52M → 25%
   Bậc 6: 52M-80M → 30%
   Bậc 7: >80M → 35%

9. Trừ tạm ứng trong kỳ:
   advance_deducted = SUM(salary_advance.amount WHERE period = current)

10. Net salary = gross - si_employee - pit - advance_deducted - other_deductions
```
