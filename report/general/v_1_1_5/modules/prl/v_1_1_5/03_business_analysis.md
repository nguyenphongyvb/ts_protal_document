# MODULE PRL — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- `delivery_staff_id` trong SHP = `sys_profiles.id`; PRL dùng `employee.profile_id` để join
- BHXH và TNCN đọc từ `prl_si_configs` / `prl_tax_brackets` — không hard-code tỷ lệ trong code

---

## I. PHÂN TÍCH CÁC NGHIỆP VỤ CHÍNH

### 1.1 Chu trình lương hàng tháng

```
1. Tạo kỳ lương (payroll_runs)
2. Nhập/Import bảng chấm công
3. Phê duyệt chấm công
4. Tính lương tự động:
   - Lấy dữ liệu cơ bản (lương, công)
   - Lấy tỷ lệ BHXH từ prl_si_configs (hiệu lực tại kỳ)
   - Lấy biểu thuế TNCN từ prl_tax_brackets (hiệu lực tại kỳ)
   - Đọc số chuyến giao từ shp_orders (delivery_staff_id=sys_profiles.id) → delivery_allowance
   - Đọc doanh thu dịch vụ từ sal_invoice_technical_staff → service_commission
   - Cộng vào gross_salary
5. Manager duyệt bảng lương
6. Kế toán ghi sổ → PAYROLL_POSTED → ACC + FND
```

### 1.2 Điểm cải tiến từ v1.1.3 → v1.1.5

| # | Thay đổi | Lý do |
|---|----------|-------|
| 1 | `delivery_staff_id` → `sys_profiles.id` | Nhất quán định danh nhân viên qua Profile, không qua user account |
| 2 | BHXH và TNCN lấy từ bảng cấu hình | Tỷ lệ có thể thay đổi theo luật; không hard-code trong code |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-PRL-01: Tính lương tự động (v1.1.5)

```
Input: payroll_run_id, period_year, period_month, branch_id

Với mỗi nhân viên (emp):

  [BƯỚC A — Cơ bản]
  1. Lấy cấu trúc lương hiệu lực của emp
  2. Lấy ngày công từ attendance đã duyệt
  3. Tính gross cơ bản: basic × (worked/total) + allowances_fixed

  [BƯỚC B — Phụ cấp giao vận]
  4. Đếm chuyến giao thành công:
     SELECT COUNT(*) AS delivery_count
     FROM shp_orders
     WHERE delivery_staff_id = emp.id   -- sys_profiles.id
       AND carrier_type = 'internal'
       AND status = 5
       AND YEAR(document_date)  = :year
       AND MONTH(document_date) = :month
       AND branch_id = :branch_id

  5. Lấy cấu hình phụ cấp hiệu lực:
     SELECT allowance_per_order, min_orders_per_month
     FROM prl_delivery_allowance_configs
     WHERE branch_id = :branch_id
       AND effective_from <= :period_last_day
       AND (effective_to IS NULL OR effective_to >= :period_first_day)
       AND is_active = 1
     ORDER BY effective_from DESC LIMIT 1

  6. delivery_allowance = (delivery_count >= min_orders)
                          ? delivery_count × allowance_per_order : 0

  [BƯỚC C — Hoa hồng kỹ thuật dịch vụ]
  7. Lấy doanh thu dịch vụ:
     SELECT SUM(its.revenue_share) AS service_revenue, its.role
     FROM sal_invoice_technical_staff its
     JOIN sal_sales_invoices i ON i.id = its.invoice_id
     WHERE its.staff_id = emp.id      -- sys_profiles.id
       AND i.sale_type = 'service'
       AND i.is_posted = 1
       AND YEAR(i.document_date)  = :year
       AND MONTH(i.document_date) = :month
     GROUP BY its.role

  8. Lấy tỷ lệ hoa hồng theo role:
     SELECT commission_rate FROM prl_service_commission_configs
     WHERE role = emp.role
       AND branch_id = :branch_id
       AND effective_from <= :period_last_day
       AND (effective_to IS NULL OR effective_to >= :period_first_day)
     ORDER BY effective_from DESC LIMIT 1

  9. service_commission = service_revenue × commission_rate

  [BƯỚC D — BHXH (từ prl_si_configs)]
  10. Lấy tỷ lệ BHXH hiệu lực:
      SELECT si_employee_rate, si_employer_rate, si_base_cap
      FROM prl_si_configs
      WHERE effective_from <= :period_last_day
        AND (effective_to IS NULL OR effective_to >= :period_first_day)
      ORDER BY effective_from DESC LIMIT 1

  11. si_base = MIN(emp.si_base_salary, COALESCE(si_base_cap, emp.si_base_salary))
      si_employee = si_base × si_employee_rate    -- mặc định 10.5%
      si_employer = si_base × si_employer_rate    -- mặc định 21.5%

  [BƯỚC E — TNCN (từ prl_tax_brackets)]
  12. taxable_income = gross_salary - si_employee
                     - personal_deduction (11,000,000/tháng)
                     - dependent_deduction (4,400,000/người)

  13. Lấy biểu thuế hiệu lực:
      SELECT bracket_level, income_from, income_to, tax_rate, progressive_deduction
      FROM prl_tax_brackets
      WHERE effective_from <= :period_last_day
        AND (effective_to IS NULL OR effective_to >= :period_first_day)
      ORDER BY bracket_level

  14. Tính tncn_amount theo biểu lũy tiến

  [BƯỚC F — Tổng hợp]
  15. gross_salary = gross_basic + delivery_allowance + service_commission
  16. net_salary = gross_salary - si_employee - tncn_amount - salary_advance
  17. INSERT prl_payroll_records {all fields}
```

### UC-PRL-02: Ghi sổ lương (PAYROLL_POSTED)

```
Steps (trong cùng 1 transaction — xem BUS module):
  1. prl_payroll_runs.is_posted = 1
  2. INSERT prl_employee_payables (1 bản / nhân viên)
  3. INSERT bus_event_queue {PAYROLL_POSTED, payroll_run_id}

  [ACC Handler]:
  4. INSERT acc_journal_vouchers
     Dr 641: SUM(gross - delivery_allowance - service_commission)  — Lương KD/HC
     Dr 641: SUM(delivery_allowance)    — Phụ cấp giao vận
     Dr 641: SUM(service_commission)    — Hoa hồng KT dịch vụ
     Dr 641: SUM(si_employer)           — BHXH phần CT
     Cr 334: SUM(net_salary + si_employee + tncn_amount)
     Cr 3383: SUM(si_employer + si_employee)
     Cr 3335: SUM(tncn_amount)

  [FND Handler]:
  5. INSERT fnd_cash_payments (amount=SUM(net_salary))
```

### UC-PRL-03: Xem thống kê phụ cấp giao vận và hoa hồng

```sql
SELECT
  pr.employee_id,
  sp.name AS full_name,
  pr.delivery_order_count,
  pr.delivery_allowance,
  pr.service_revenue,
  pr.service_commission,
  pr.gross_salary,
  pr.net_salary
FROM prl_payroll_records pr
JOIN prl_employees pe ON pe.id = pr.employee_id
JOIN sys_profiles sp ON sp.id = pe.id
WHERE pr.run_id = :payroll_run_id
  AND (pr.delivery_order_count > 0 OR pr.service_commission > 0)
ORDER BY pr.delivery_allowance DESC;
```

### UC-PRL-04: Tạo cấu hình BHXH mới (khi Nhà nước thay đổi tỷ lệ)

```
Actor: Quản trị (permission: prl.si_config.manage)

Steps:
  1. Xem cấu hình BHXH hiện hành
  2. INSERT prl_si_configs {
       si_employee_rate = :new_employee_rate,
       si_employer_rate = :new_employer_rate,
       effective_from   = :effective_date,
       effective_to     = NULL
     }
  3. [Tùy chọn] UPDATE cấu hình cũ: effective_to = :effective_date - 1 ngày

Kết quả: Từ kỳ lương bắt đầu sau effective_date, hệ thống tự dùng tỷ lệ mới
```

### UC-PRL-05: Tạo biểu thuế TNCN mới (khi Nhà nước thay đổi biểu thuế)

```
Actor: Quản trị (permission: prl.tax_bracket.manage)

Steps:
  1. INSERT prl_tax_brackets (7 bản ghi với effective_from = :new_date)
  2. Mỗi bản ghi: bracket_level, income_from, income_to, tax_rate, progressive_deduction

Kết quả: Từ kỳ lương sau effective_from, hệ thống tự dùng biểu thuế mới
```

---

## III. KIỂM TRA RÀNG BUỘC LƯƠNG ↔ KẾ TOÁN

```sql
-- Kiểm tra tổng lương bảng lương vs tổng nợ phải trả NV
SELECT
  pr.run_id,
  SUM(pr.net_salary)              AS total_net_payroll,
  SUM(ep.amount_remaining)        AS total_ep_remaining,
  SUM(pr.net_salary) - SUM(ep.amount_remaining) AS diff
FROM prl_payroll_records pr
JOIN prl_employee_payables ep ON ep.run_id = pr.run_id AND ep.employee_id = pr.employee_id
WHERE pr.run_id = :run_id
GROUP BY pr.run_id
HAVING ABS(diff) > 0.01;
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Tính phụ cấp 2 lần cùng chuyến giao | 🔴 | Kết quả lưu vào payroll_records; tính 1 lần rồi không re-calc |
| Doanh thu dịch vụ chưa ghi sổ vẫn tính hoa hồng | 🔴 | Chỉ lấy `is_posted=1` từ sal_sales_invoices |
| Không có cấu hình BHXH hiệu lực → tính sai | 🔴 | Kiểm tra trước khi tính; báo lỗi nếu không có config |
| Không có biểu thuế hiệu lực → tính sai | 🔴 | Kiểm tra trước; báo lỗi nếu thiếu prl_tax_brackets |
| delivery_staff_id trong SHP trỏ usr_users, PRL trỏ sys_profiles → không khớp | 🔴 | Đảm bảo SHP.delivery_staff_id = sys_profiles.id (v1.1.5) |
| Tỷ lệ BHXH thay đổi giữa kỳ | 🟡 | Dùng config tại ngày cuối kỳ (period_last_day) |
| NV nghỉ việc giữa kỳ có chuyến giao và dịch vụ | 🟡 | Lấy dữ liệu trong khoảng [hire..termination] ∩ [period_first..period_last] |
