# KIỂM TRA RÀNG BUỘC & TOÀN VẸN DỮ LIỆU
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026  
**Tham khảo:** soft_requirements.txt §II | database_report_v3.md

---

## I. YÊU CẦU

> Kiểm tra và đảm bảo các ràng buộc như: quỹ phải khớp với tài khoản kế toán, công nợ, kho cũng thế

---

## II. RÀNG BUỘC QUỸ ↔ KẾ TOÁN

### 2.1 Nguyên tắc

```
Số dư Quỹ tiền mặt   = Số dư TK 111 (Tiền mặt) trong General Ledger
Số dư Ngân hàng      = Số dư TK 112 (Tiền gửi) trong General Ledger
```

### 2.2 Kiểm tra hiện tại

| Bảng | TK liên kết | Ràng buộc hiện có |
|------|-------------|-------------------|
| `fnd_cash_receipts` | TK 111 Dr | `accounting_account` field — nhưng chỉ là chuỗi, không FK |
| `fnd_cash_payments` | TK 111 Cr | Tương tự |
| `fnd_fund_balances` | TK 111/112 | Không liên kết GL trực tiếp |
| `fnd_bank_reconciliations` | TK 112 | `book_balance` vs `statement_balance` |

### 2.3 Vấn đề phát hiện

**Vấn đề 1:** `fnd_fund_balances` không tự động đồng bộ với `acc_general_ledger`.
- `fund_balances.closing_balance` được tính từ receipts/payments
- `general_ledger` balance cho TK 111 được tính từ journal_entries
- Hai nguồn có thể diverge nếu có journal được tạo thủ công cho TK 111

**Vấn đề 2:** Không có trigger hoặc constraint kiểm tra tổng tiền.

### 2.4 Giải pháp đề xuất

```sql
-- View kiểm tra chênh lệch Quỹ ↔ Kế toán (chạy định kỳ)
CREATE VIEW v_fund_vs_accounting_check AS
SELECT
    fb.branch_id,
    fb.fiscal_year,
    fb.fiscal_period,
    fb.fund_type,
    fb.closing_balance        AS fund_closing_balance,
    gl.closing_debit - gl.closing_credit AS gl_balance,
    (fb.closing_balance - (gl.closing_debit - gl.closing_credit)) AS difference
FROM fnd_fund_balances fb
JOIN acc_general_ledger gl ON
    gl.fiscal_year   = fb.fiscal_year  AND
    gl.fiscal_period = fb.fiscal_period AND
    gl.branch_id     = fb.branch_id    AND
    gl.account_number = CASE fb.fund_type WHEN 1 THEN '111' WHEN 2 THEN '112' END
    AND gl.partner_id IS NULL
WHERE ABS(fb.closing_balance - (gl.closing_debit - gl.closing_credit)) > 0.001;
```

**Quy tắc business:**
- `cash_receipts.is_posted = 1` → `journal_voucher` phải tồn tại và hợp lệ
- Nếu chênh lệch > 0 → alert, cần điều tra

---

## III. RÀNG BUỘC CÔNG NỢ PHẢI THU ↔ KẾ TOÁN

### 3.1 Nguyên tắc

```
Tổng công nợ phải thu khách hàng  = Số dư TK 131 (Phải thu KH) trong General Ledger
Tổng công nợ phải trả nhà cung cấp = Số dư TK 331 (Phải trả NCC) trong General Ledger
```

### 3.2 Kiểm tra bảng hiện tại

| Bảng | TK kế toán | Ràng buộc |
|------|-----------|-----------|
| `sal_customer_receivables` | TK 131 | Không có ràng buộc với GL |
| `pur_supplier_payables` | TK 331 | Không có ràng buộc với GL |

### 3.3 Công thức kiểm tra

```sql
-- Kiểm tra công nợ KH vs TK 131
SELECT
    cr.branch_id,
    SUM(cr.amount_remaining) AS receivable_book,
    gl.closing_debit - gl.closing_credit AS gl_balance_131,
    SUM(cr.amount_remaining) - (gl.closing_debit - gl.closing_credit) AS diff
FROM sal_customer_receivables cr
JOIN acc_general_ledger gl ON
    gl.branch_id     = cr.branch_id AND
    gl.account_number = '131' AND
    gl.fiscal_year   = YEAR(NOW()) AND
    gl.fiscal_period = MONTH(NOW())
WHERE cr.status NOT IN (3) -- Không tính đã tất toán
GROUP BY cr.branch_id;

-- Kiểm tra công nợ NCC vs TK 331
SELECT
    sp.branch_id,
    SUM(sp.amount_remaining) AS payable_book,
    gl.closing_credit - gl.closing_debit AS gl_balance_331,
    SUM(sp.amount_remaining) - (gl.closing_credit - gl.closing_debit) AS diff
FROM pur_supplier_payables sp
JOIN acc_general_ledger gl ON
    gl.branch_id      = sp.branch_id AND
    gl.account_number = '331' AND
    gl.fiscal_year    = YEAR(NOW()) AND
    gl.fiscal_period  = MONTH(NOW())
WHERE sp.status NOT IN (3)
GROUP BY sp.branch_id;
```

### 3.4 Ràng buộc cần thêm vào quy trình

```
Khi tạo sales_invoice.is_posted:
  → Phải tạo customer_receivable
  → Phải tạo journal_voucher Dr 131, Cr 511/331

Khi tạo customer_receipt:
  → Phải tạo customer_receipt_allocation
  → Phải update customer_receivable.amount_paid, amount_remaining
  → Phải tạo journal_voucher Dr 111/112, Cr 131

Bất biến:
  customer_receivable.amount_remaining =
    original_amount - SUM(customer_receipt_allocations.amount WHERE invoice_id = this)
```

---

## IV. RÀNG BUỘC LƯƠNG ↔ KẾ TOÁN

### 4.1 Nguyên tắc

```
Tổng lương phải trả NV = Số dư TK 334 (Phải trả NLD) trong General Ledger
```

### 4.2 Công thức kiểm tra

```sql
-- Kiểm tra công nợ lương vs TK 334
SELECT
    ep.branch_id,
    SUM(ep.amount_remaining) AS payable_book,
    gl.closing_credit - gl.closing_debit AS gl_balance_334,
    SUM(ep.amount_remaining) - (gl.closing_credit - gl.closing_debit) AS diff
FROM prl_employee_payables ep
JOIN acc_general_ledger gl ON
    gl.branch_id      = ep.branch_id AND
    gl.account_number = '334' AND
    gl.fiscal_year    = ep.period_year AND
    gl.fiscal_period  = ep.period_month
WHERE ep.status NOT IN (3)
GROUP BY ep.branch_id;
```

---

## V. RÀNG BUỘC KHO ↔ KẾ TOÁN

### 5.1 Nguyên tắc

```
Giá trị tồn kho = Số dư TK 156 (Hàng hóa) trong General Ledger
Tổng = SUM(warehouse_inventory.quantity_on_hand * average_cost_price)
```

### 5.2 Kiểm tra

```sql
-- Giá trị tồn kho theo warehouse_inventory
SELECT
    wi.warehouse_id,
    w.branch_id,
    SUM(wi.quantity_on_hand * wi.average_cost_price) AS inventory_value
FROM inv_warehouse_inventory wi
JOIN inv_warehouses w ON w.id = wi.warehouse_id
GROUP BY wi.warehouse_id, w.branch_id;

-- Số dư TK 156 trong GL
SELECT
    gl.branch_id,
    gl.closing_debit - gl.closing_credit AS gl_balance_156
FROM acc_general_ledger gl
WHERE gl.account_number = '156'
  AND gl.fiscal_year   = YEAR(NOW())
  AND gl.fiscal_period = MONTH(NOW());
```

### 5.3 Bất biến khi nhập/xuất kho

```
Nhập kho (stock_receipt):
  quantity_on_hand += quantity
  average_cost_price = (old_qty * old_price + new_qty * new_price) / (old_qty + new_qty)
  Journal: Dr 156, Cr 331 (mua nợ) hoặc Cr 111 (mua tiền mặt)

Xuất kho (stock_issue):
  quantity_on_hand -= quantity
  cost_price = average_cost_price (tại thời điểm xuất — snapshot)
  Journal: Dr 632, Cr 156

Điều chỉnh kho (adjustment):
  Nếu tăng: Dr 156, Cr 711 (thu nhập khác)
  Nếu giảm: Dr 632 hoặc Dr 811, Cr 156
```

---

## VI. RÀNG BUỘC BHXH ↔ KẾ TOÁN

### 6.1 Nguyên tắc

```
TK 338 (BHXH phải nộp) = Tổng BHXH NV đang khấu trừ + BHXH CT chưa nộp
```

### 6.2 Công thức kiểm tra

```sql
-- Tổng BHXH trong kỳ lương chưa nộp
SELECT
    pr.branch_id,
    SUM(pr.si_employee + pr.si_employer) AS total_si
FROM prl_payroll_records pr
JOIN prl_payroll_runs run ON run.id = pr.payroll_run_id
WHERE run.is_posted = 1
  AND run.period_year = YEAR(NOW())
  AND run.period_month <= MONTH(NOW());
-- So sánh với GL TK 338
```

---

## VII. RÀNG BUỘC THUẾ ↔ KẾ TOÁN

### 7.1 Thuế GTGT (VAT)

```
TK 33311 (Thuế GTGT đầu ra) = SUM(sales_invoice_lines.tax_amount)
TK 1331  (Thuế GTGT đầu vào) = SUM(purchase_invoice_lines.tax_amount)
```

### 7.2 Thuế TNCN

```
TK 3335 (Thuế TNCN phải nộp) = SUM(payroll_records.pit_amount)
```

---

## VIII. TỔNG HỢP CHECK CONSTRAINT CẦN THÊM

### 8.1 Constraint tại DB level (CHECK)

```sql
-- Công nợ không âm
ALTER TABLE sal_customer_receivables
  ADD CONSTRAINT chk_receivable_positive
  CHECK (amount_remaining >= 0 AND amount_paid >= 0);

ALTER TABLE pur_supplier_payables
  ADD CONSTRAINT chk_payable_positive
  CHECK (amount_remaining >= 0 AND amount_paid >= 0);

-- amount_remaining = original - paid
-- (Không thể enforced bằng CHECK một cách dynamic → phải kiểm tra tại app layer)

-- Tồn kho không âm
ALTER TABLE inv_warehouse_inventory
  ADD CONSTRAINT chk_qty_positive
  CHECK (quantity_on_hand >= -0.001);  -- cho phép sai số nhỏ do DECIMAL

-- Sales invoice total = subtotal + tax - discount
ALTER TABLE sal_sales_invoices
  ADD CONSTRAINT chk_invoice_total
  CHECK (ABS(total_amount - (subtotal + tax_amount - discount_amount)) < 0.01);
```

### 8.2 Ràng buộc tại Application Layer

| Ràng buộc | Kiểm tra tại |
|-----------|--------------|
| Quỹ ≥ 0 trước khi chi | Service layer trước khi tạo cash_payment |
| Tồn kho ≥ 0 trước khi xuất | Service layer với SELECT FOR UPDATE |
| Công nợ khớp GL | Batch job kiểm tra định kỳ (monthly reconciliation) |
| Kho khớp GL | Batch job kiểm tra sau kỳ kế toán đóng |

### 8.3 Reconciliation Stored Procedure (chạy cuối tháng)

```sql
-- Gọi stored procedure kiểm tra toàn bộ ràng buộc
CALL sp_reconcile_all(p_fiscal_year, p_fiscal_period, p_branch_id);
-- Trả về danh sách chênh lệch nếu có
```

---

## IX. BẢNG TỔNG KẾT RÀNG BUỘC

| Ràng buộc | Bảng nguồn | TK kế toán | Phương thức kiểm tra | Tự động |
|-----------|------------|-----------|---------------------|:-------:|
| Quỹ TM = TK 111 | fund_balances | 111 | View + Batch job | ⚠️ Batch |
| Quỹ NH = TK 112 | fund_balances + bank_recon | 112 | View + Bank reconciliation | ⚠️ Manual |
| Công nợ KH = TK 131 | customer_receivables | 131 | View + Batch job | ⚠️ Batch |
| Công nợ NCC = TK 331 | supplier_payables | 331 | View + Batch job | ⚠️ Batch |
| Lương NV = TK 334 | employee_payables | 334 | View + Batch job | ⚠️ Batch |
| Tồn kho = TK 156 | warehouse_inventory | 156 | View + Batch job | ⚠️ Batch |
| BHXH = TK 338 | payroll_records | 338 | View + Batch job | ⚠️ Batch |
| VAT đầu ra = TK 33311 | sales_invoice_lines | 33311 | View | ⚠️ Batch |
| VAT đầu vào = TK 1331 | purchase_invoice_lines | 1331 | View | ⚠️ Batch |
| Tổng hóa đơn hợp lệ | sales_invoices | - | CHECK constraint | ✅ DB level |
| Tồn kho ≥ 0 | warehouse_inventory | - | CHECK + App | ✅ DB + App |
| Công nợ ≥ 0 | receivables/payables | - | CHECK constraint | ✅ DB level |
