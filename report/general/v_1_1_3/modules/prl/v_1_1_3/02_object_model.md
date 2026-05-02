# MODULE PRL — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:** Thêm `delivery_order_count`, `delivery_allowance`, `service_revenue`, `service_commission` vào `prl_payroll_records`; bảng mới `prl_delivery_allowance_configs` và `prl_service_commission_configs`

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

--- Cấu hình mới ---
prl_delivery_allowance_configs  (allowance_per_order, min_orders, effective_from/to)
prl_service_commission_configs  (role, commission_rate, effective_from/to)

--- Nguồn dữ liệu tính lương (cross-module) ---
shp_orders (delivery_staff_id, status=5, carrier_type=internal) → delivery_order_count
sal_invoice_technical_staff (staff_id, revenue_share) → service_revenue
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### Employee (prl_employees) *(không đổi)*

### SalaryStructure (prl_salary_structures) *(không đổi)*

### PayrollRun (prl_payroll_runs) *(không đổi)*

### PayrollRecord (prl_payroll_records) — *cập nhật*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| employee_id | CHAR(36) | FK → prl_employees |
| worked_days | DECIMAL(5,2) | Ngày công thực tế |
| basic_salary | DECIMAL(18,4) | Lương cơ bản |
| gross_salary | DECIMAL(18,4) | Tổng lương = basic × hệ số + phụ cấp cố định + delivery_allowance + service_commission |
| si_employee | DECIMAL(18,4) | BHXH phần NV (10.5%) |
| si_employer | DECIMAL(18,4) | BHXH phần CT (21.5%) |
| taxable_income | DECIMAL(18,4) | Thu nhập chịu thuế |
| tncn_amount | DECIMAL(18,4) | Thuế TNCN |
| salary_advance | DECIMAL(18,4) | Tạm ứng trừ vào lương |
| **delivery_order_count** | INT | **MỚI** — Số chuyến giao thành công trong kỳ |
| **delivery_allowance** | DECIMAL(18,4) | **MỚI** — Phụ cấp giao vận = count × allowance_per_order |
| **service_revenue** | DECIMAL(18,4) | **MỚI** — Doanh thu dịch vụ phân bổ trong kỳ |
| **service_commission** | DECIMAL(18,4) | **MỚI** — Hoa hồng KT dịch vụ |
| net_salary | DECIMAL(18,4) | Thực nhận = gross - si_emp - tncn - advance |

### DeliveryAllowanceConfig (prl_delivery_allowance_configs) — *MỚI*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| allowance_per_order | DECIMAL(18,4) | Phụ cấp/chuyến giao thành công (VND) |
| min_orders_per_month | INT | Số chuyến tối thiểu (0 = không yêu cầu) |
| effective_from | DATE | Ngày bắt đầu hiệu lực |
| effective_to | DATE NULL | Ngày kết thúc (NULL = không hết hạn) |
| branch_id | CHAR(36) | Chi nhánh áp dụng |

### ServiceCommissionConfig (prl_service_commission_configs) — *MỚI*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| role | ENUM('main','support') | Vai trò KTV (main=KTV chính, support=KTV hỗ trợ) |
| commission_rate | DECIMAL(5,4) | Tỷ lệ hoa hồng = service_revenue × rate |
| effective_from | DATE | Ngày bắt đầu hiệu lực |
| effective_to | DATE NULL | Ngày kết thúc |
| branch_id | CHAR(36) | Chi nhánh áp dụng |

---

## III. LUỒNG TÍNH LƯƠNG (cập nhật)

```
1. Tạo prl_payroll_runs (period_year, period_month)
2. Hệ thống tự động:
   a. Lấy NV đang có cấu trúc lương hiệu lực
   b. Lấy bảng chấm công đã duyệt
   c. Tính gross_salary = basic × (worked/total) + allowances (cố định)
   d. *** MỚI *** Tính delivery_allowance:
      - Đếm shp_orders WHERE delivery_staff_id=emp_id AND status=5
        AND carrier_type='internal' AND month(document_date)=period_month
      - Lấy config hiệu lực → allowance_per_order
      - delivery_allowance = count × allowance_per_order (nếu count >= min_orders)
   e. *** MỚI *** Tính service_commission:
      - Lấy SUM(revenue_share) FROM sal_invoice_technical_staff
        WHERE staff_id=emp_id AND invoice_date in period
      - Lấy config hiệu lực theo role NV → commission_rate
      - service_commission = service_revenue × commission_rate
   f. gross_salary += delivery_allowance + service_commission
   g. Tính si_employee, si_employer
   h. Tính pit_amount theo biểu thuế TNCN
   i. net_salary = gross - si_employee - pit - salary_advances
   j. INSERT prl_payroll_records + prl_payroll_record_lines
3. Manager duyệt → is_approved = 1
4. Kế toán ghi sổ → PAYROLL_POSTED → ACC + FND
```

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SYS | `prl_employees.id` = `sys_profiles.id` (1:1, EMPLOYEE type) |
| FND | `prl_payroll_records.cash_payment_id` → `fnd_cash_payments.id` |
| ACC | Nhận PAYROLL_POSTED → journal Dr 641/642, Cr 334+3383+3335 |
| **SHP** | **`shp_orders.delivery_staff_id` → đếm chuyến giao → `delivery_order_count`** |
| **SAL** | **`sal_invoice_technical_staff.revenue_share` → `service_revenue`** |
