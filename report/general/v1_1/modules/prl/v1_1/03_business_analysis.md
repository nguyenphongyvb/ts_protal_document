# MODULE PRL — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. PHÂN TÍCH NGHIỆP VỤ CHÍNH

### 1.1 Chu trình lương hàng tháng

```
1. Tạo kỳ lương (payroll_runs)
2. Nhập/Import bảng chấm công
3. Phê duyệt chấm công
4. Tính lương tự động (payroll_records)
5. Manager duyệt bảng lương
6. Kế toán ghi sổ → PAYROLL_POSTED
7. [ACC] Journal lương
8. [FND] Tạo phiếu chi fnd_cash_payments
9. Cập nhật prl_employee_payables
```

### 1.2 Quy định BHXH Việt Nam (2026)

| Loại | NV đóng | Công ty đóng |
|------|:-------:|:-----------:|
| BHXH | 8% | 17.5% |
| BHYT | 1.5% | 3% |
| BHTN | 1% | 1% |
| **Tổng** | **10.5%** | **21.5%** |

Tối đa: 20 × lương tối thiểu vùng

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-PRL-01: Tính lương tự động

```
Input: payroll_run_id, danh sách nhân viên

Với mỗi nhân viên:
  1. Lấy hợp đồng đang hiệu lực tại thời điểm tính:
     SELECT * FROM prl_employment_contracts
     WHERE employee_id=:eid AND status=1
       AND start_date <= period_last_day
       AND (end_date IS NULL OR end_date >= period_first_day)

  2. Lấy công thực tế:
     SELECT worked_days, overtime_hours FROM prl_attendance_records
     WHERE attendance_sheet_id IN (SELECT id FROM prl_attendance_sheets
       WHERE employee_id=:eid AND period_year=:y AND period_month=:m)

  3. Tính gross:
     gross = basic_salary × (worked_days / working_days)
           + allowances (từ contract_salary_items)
           + overtime_pay

  4. Tính BHXH:
     si_base = MIN(si_base_salary, 20 × min_regional_wage)
     si_employee = si_base × 10.5%
     si_employer = si_base × 21.5%

  5. Tính PIT:
     taxable = gross - si_employee - personal_deduction - dependent_deduction
     pit = TaxTable(taxable)  -- biểu thuế lũy tiến

  6. Tính net:
     advance = SUM(salary_advances WHERE status=approved AND period=this)
     net = gross - si_employee - pit - advance

  7. INSERT prl_payroll_records + prl_payroll_record_lines
```

### UC-PRL-02: Ghi sổ lương (PAYROLL_POSTED)

```
Steps (trong cùng 1 transaction):
  1. prl_payroll_runs.is_posted = 1
  2. INSERT prl_employee_payables (1 bản ghi / nhân viên)
  3. INSERT bus_event_queue {PAYROLL_POSTED, payroll_run_id}

  [ACC Handler]:
  4. INSERT acc_journal_vouchers
     Dr 6421: SUM(gross_salary)           — Chi phí tiền lương
     Dr 6422: SUM(si_employer)            — Chi phí BHXH CT
     Cr 334:  SUM(net_salary + si_employee + pit)  — Phải trả NLD
     Cr 3383: SUM(si_employer + si_employee)       — BHXH phải nộp
     Cr 3335: SUM(pit_amount)             — Thuế TNCN phải nộp

  [FND Handler]:
  5. INSERT fnd_cash_payments (payment_type=2, amount=SUM(net_salary))
  6. UPDATE prl_payroll_records.cash_payment_id
```

### UC-PRL-03: Xử lý nhân viên nghỉ giữa kỳ

```
Nhân viên nghỉ ngày 15/4, kỳ lương 1-30/4:
  worked_days = 15
  gross = basic_salary × (15 / 22)  -- 22 ngày làm việc tháng 4
  Cộng thêm: trợ cấp thôi việc (nếu đủ điều kiện)
  Trừ: các khoản khấu trừ còn lại
```

---

## III. KIỂM TRA RÀNG BUỘC LƯƠNG ↔ KẾ TOÁN

```sql
-- Lương phải trả NV vs TK 334
SELECT
  ep.branch_id,
  SUM(ep.amount_remaining) AS payable_book,
  gl.closing_credit - gl.closing_debit AS gl_334,
  SUM(ep.amount_remaining) - (gl.closing_credit - gl.closing_debit) AS diff
FROM prl_employee_payables ep
JOIN acc_general_ledger gl ON
  gl.branch_id = ep.branch_id AND gl.account_number = '334'
  AND gl.fiscal_year = ep.period_year AND gl.fiscal_period = ep.period_month
WHERE ep.status NOT IN (3)
GROUP BY ep.branch_id;
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Tỷ lệ BHXH thay đổi theo luật | 🟡 | prl_si_configs có effective_from/to, hệ thống dùng config đúng kỳ |
| Tính lương 2 lần cùng kỳ | 🔴 | UNIQUE(employee_id, payroll_run_id) trong prl_payroll_records |
| PIT tính sai biểu thuế | 🟡 | Hàm tính PIT có unit test; lưu taxable_income để kiểm tra lại |
| Nhân viên nghỉ việc giữa kỳ bị bỏ sót | 🟡 | Hệ thống lấy NV theo HĐ hiệu lực tại từng ngày trong kỳ |
