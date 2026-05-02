# MODULE PRL — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- `delivery_staff_id` trong SHP đổi FK → `sys_profiles.id`; PRL tham chiếu profile_id thay vì user_id
- `prl_si_configs` và `prl_tax_brackets` được làm rõ là bảng cấu hình tỷ lệ (không hard-code)

---

## I. BIỂU ĐỒ QUAN HỆ

```
sys_profiles (EMPLOYEE)
        │ 1:1
prl_employees ──► prl_employee_departments
        │       ──► prl_employee_positions
        │
        ├── prl_salary_structures ──► prl_salary_structure_items
        │
        ├── prl_attendance_sheets ──► prl_attendance_records
        │
        ├── prl_salary_advances
        │
        └── prl_payroll_runs
                    │
            prl_payroll_records ──► prl_payroll_record_lines
                    │  (delivery_order_count, delivery_allowance,
                    │   service_revenue, service_commission)
                    │
            prl_employee_payables ──► fnd_cash_payments (cash_payment_id)

--- Cấu hình tỷ lệ BHXH và biểu thuế TNCN ---
prl_si_configs       (si_employee_rate=10.5%, si_employer_rate=21.5%, effective_from/to)
prl_tax_brackets     (7 bậc lũy tiến 5%→35%, effective_from/to)

--- Cấu hình phụ cấp và hoa hồng ---
prl_delivery_allowance_configs  (allowance_per_order, min_orders, effective_from/to)
prl_service_commission_configs  (role, commission_rate, effective_from/to)

--- Nguồn dữ liệu tính lương (cross-module) ---
shp_orders (delivery_staff_id=sys_profiles.id, status=5, carrier_type=internal)
  → delivery_order_count cho NV có profile_id tương ứng
sal_invoice_technical_staff (staff_id=sys_profiles.id, revenue_share)
  → service_revenue cho NV có profile_id tương ứng
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### Employee (prl_employees) *(không đổi)*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| id | CHAR(36) | = sys_profiles.id (1:1) |
| employee_code | VARCHAR(20) | Mã NV |
| hire_date | DATE | Ngày vào làm |
| termination_date | DATE NULL | Ngày nghỉ việc |
| bank_account | VARCHAR(50) NULL | Tài khoản NH nhận lương |

### SalaryStructure (prl_salary_structures) *(không đổi)*

### SIConfig (prl_si_configs) — *làm rõ v1.1.5*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| si_employee_rate | DECIMAL(5,4) | Tỷ lệ BHXH phần NV (mặc định 0.105 = 10.5%) |
| si_employer_rate | DECIMAL(5,4) | Tỷ lệ BHXH phần DN (mặc định 0.215 = 21.5%) |
| si_base_cap | DECIMAL(18,4) NULL | Trần lương tính BHXH (NULL = không giới hạn) |
| effective_from | DATE | Ngày bắt đầu hiệu lực |
| effective_to | DATE NULL | Ngày kết thúc (NULL = không hết hạn) |

### TaxBracket (prl_tax_brackets) — *làm rõ v1.1.5*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| bracket_level | TINYINT | Bậc 1–7 |
| income_from | DECIMAL(18,4) | Thu nhập tính thuế từ (VND/tháng) |
| income_to | DECIMAL(18,4) NULL | Đến (NULL = không giới hạn, bậc 7) |
| tax_rate | DECIMAL(5,4) | Tỷ lệ thuế (0.05=5%, 0.35=35%...) |
| progressive_deduction | DECIMAL(18,4) | Số tiền trừ lũy tiến (theo biểu rút gọn) |
| effective_from | DATE | Ngày bắt đầu hiệu lực |
| effective_to | DATE NULL | Ngày kết thúc |

### PayrollRun (prl_payroll_runs) *(không đổi)*

### PayrollRecord (prl_payroll_records) — *cập nhật v1.1.5*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| employee_id | CHAR(36) | FK → prl_employees (= sys_profiles.id) |
| worked_days | DECIMAL(5,2) | Ngày công thực tế |
| basic_salary | DECIMAL(18,4) | Lương cơ bản |
| gross_salary | DECIMAL(18,4) | Tổng: basic × hệ số + phụ cấp + delivery_allowance + service_commission |
| si_employee | DECIMAL(18,4) | BHXH phần NV (tỷ lệ từ prl_si_configs) |
| si_employer | DECIMAL(18,4) | BHXH phần CT (tỷ lệ từ prl_si_configs) |
| taxable_income | DECIMAL(18,4) | Thu nhập chịu thuế |
| tncn_amount | DECIMAL(18,4) | Thuế TNCN (biểu từ prl_tax_brackets) |
| salary_advance | DECIMAL(18,4) | Tạm ứng trừ vào lương |
| delivery_order_count | INT | Số chuyến giao thành công (từ shp_orders, delivery_staff_id=sys_profiles.id) |
| delivery_allowance | DECIMAL(18,4) | Phụ cấp giao vận = count × allowance_per_order |
| service_revenue | DECIMAL(18,4) | Doanh thu dịch vụ phân bổ trong kỳ |
| service_commission | DECIMAL(18,4) | Hoa hồng KT dịch vụ |
| net_salary | DECIMAL(18,4) | Thực nhận = gross - si_emp - tncn - advance |

### DeliveryAllowanceConfig (prl_delivery_allowance_configs)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| allowance_per_order | DECIMAL(18,4) | Phụ cấp/chuyến giao thành công (VND) |
| min_orders_per_month | INT | Số chuyến tối thiểu (0 = không yêu cầu) |
| effective_from | DATE | Ngày bắt đầu hiệu lực |
| effective_to | DATE NULL | Ngày kết thúc (NULL = không hết hạn) |
| branch_id | CHAR(36) | Chi nhánh áp dụng |

### ServiceCommissionConfig (prl_service_commission_configs)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| role | ENUM('main','support') | Vai trò KTV |
| commission_rate | DECIMAL(5,4) | Tỷ lệ hoa hồng |
| effective_from | DATE | Ngày bắt đầu hiệu lực |
| effective_to | DATE NULL | Ngày kết thúc |
| branch_id | CHAR(36) | Chi nhánh áp dụng |

---

## III. LUỒNG TÍNH LƯƠNG

```
1. Tạo prl_payroll_runs (period_year, period_month)
2. Hệ thống tự động:
   a. Lấy NV đang có cấu trúc lương hiệu lực
   b. Lấy bảng chấm công đã duyệt
   c. Tính gross_salary cơ bản: basic × (worked/total) + allowances cố định
   d. Tính delivery_allowance:
      - Đếm shp_orders WHERE delivery_staff_id=emp.profile_id AND status=5
        AND carrier_type='internal' AND month(document_date)=period_month
      - Lấy config hiệu lực → allowance_per_order
      - delivery_allowance = count × allowance_per_order (nếu count >= min_orders)
   e. Tính service_commission:
      - Lấy SUM(revenue_share) FROM sal_invoice_technical_staff
        WHERE staff_id=emp.profile_id AND invoice posted in period
      - Lấy config hiệu lực theo role → commission_rate
      - service_commission = service_revenue × commission_rate
   f. gross_salary += delivery_allowance + service_commission
   g. Lấy si_configs hiệu lực → tính si_employee, si_employer
   h. Lấy tax_brackets hiệu lực → tính tncn_amount theo biểu lũy tiến
   i. net_salary = gross - si_employee - tncn - salary_advances
   j. INSERT prl_payroll_records + prl_payroll_record_lines
3. Manager duyệt → is_approved = 1
4. Kế toán ghi sổ → PAYROLL_POSTED → ACC + FND
```

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SYS | `prl_employees.id` = `sys_profiles.id` (1:1, EMPLOYEE type) |
| FND | `prl_employee_payables.cash_payment_id` → `fnd_cash_payments.id` |
| ACC | Nhận PAYROLL_POSTED → journal Dr 641/642, Cr 334+3383+3335 |
| SHP | `shp_orders.delivery_staff_id` = `sys_profiles.id` → đếm chuyến → `delivery_order_count` |
| SAL | `sal_invoice_technical_staff.staff_id` = `sys_profiles.id` → `service_revenue` |
