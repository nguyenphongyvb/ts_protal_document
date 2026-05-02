# MODULE PRL — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. BIỂU ĐỒ QUAN HỆ

```
sys_profiles (EMPLOYEE)
        │ 1:1
prl_employees ──► prl_employee_departments
        │       ──► prl_employee_positions
        │
        ├── prl_employment_contracts ──► prl_contract_salary_items ──► prl_salary_items
        │
        ├── prl_attendance_sheets ──► prl_attendance_records
        │
        ├── prl_salary_advances
        │
        └── prl_payroll_runs
                    │
            prl_payroll_records ──► prl_payroll_record_lines
                    │
            prl_employee_payables ──► fnd_cash_payments (cash_payment_id)
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### Employee (prl_employees)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| id | CHAR(36) | = sys_profiles.id (1:1) |
| employee_code | VARCHAR(20) | Mã nhân viên |
| department_id | CHAR(36) | FK → prl_employee_departments |
| position_id | CHAR(36) | FK → prl_employee_positions |
| hire_date | DATE | Ngày vào làm |
| termination_date | DATE NULL | Ngày nghỉ việc |
| tax_code | VARCHAR(20) NULL | Mã số thuế TNCN |

### EmploymentContract (prl_employment_contracts)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| contract_type | TINYINT | 1=Thử việc, 2=Xác định thời hạn, 3=Không xác định |
| basic_salary | DECIMAL(18,4) | Lương cơ bản trong HĐ |
| si_base_salary | DECIMAL(18,4) | Lương đóng BHXH |
| start_date | DATE | Ngày hiệu lực |
| end_date | DATE NULL | Ngày hết hạn |
| status | TINYINT | 1=Hiệu lực, 2=Hết hạn, 3=Hủy |

### PayrollRun (prl_payroll_runs)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| period_year | SMALLINT | Năm tính lương |
| period_month | TINYINT | Tháng tính lương |
| working_days | TINYINT | Ngày làm việc trong tháng |
| status | TINYINT | 1=Nháp, 2=Đã tính, 3=Đã duyệt, 4=Đã ghi sổ, 5=Hủy |
| is_approved | TINYINT(1) | Đã phê duyệt |
| is_posted | TINYINT(1) | Đã ghi sổ |

### PayrollRecord (prl_payroll_records)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| employee_id | CHAR(36) | FK → prl_employees |
| worked_days | DECIMAL(5,1) | Ngày công thực tế |
| gross_salary | DECIMAL(18,4) | Tổng lương trước thuế |
| si_employee | DECIMAL(18,4) | BHXH phần NV |
| si_employer | DECIMAL(18,4) | BHXH phần CT |
| pit_amount | DECIMAL(18,4) | Thuế TNCN |
| salary_advance | DECIMAL(18,4) | Trừ tạm ứng |
| net_salary | DECIMAL(18,4) | Thực nhận |
| cash_payment_id | CHAR(36) NULL | FK → fnd_cash_payments |

---

## III. LUỒNG TÍNH LƯƠNG

```
1. Tạo prl_payroll_runs (period_year, period_month)
2. Hệ thống tự động:
   a. Lấy tất cả nhân viên đang có HĐ hiệu lực
   b. Lấy bảng chấm công đã duyệt
   c. Tính gross_salary = basic_salary × (worked_days / working_days) + allowances
   d. Tính si_employee, si_employer theo prl_si_configs
   e. Tính pit_amount theo biểu thuế TNCN
   f. Tính net_salary = gross - si_employee - pit - salary_advance
   g. INSERT prl_payroll_records + lines
3. Manager duyệt → is_approved = 1
4. Kế toán ghi sổ → PAYROLL_POSTED → ACC journal + FND cash_payments
```

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SYS | `prl_employees.id` = `sys_profiles.id` (1:1, EMPLOYEE type) |
| FND | `prl_payroll_records.cash_payment_id` → `fnd_cash_payments.id` |
| ACC | Nhận PAYROLL_POSTED → journal Dr 642, Cr 334+3383 |
