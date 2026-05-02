# MODULE FND — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. BIỂU ĐỒ QUAN HỆ

```
fnd_fund_balances (số dư quỹ theo kỳ)
        │
        ├── fnd_cash_receipts ◄── sal_customer_receipts (cash_receipt_id)
        │
        ├── fnd_cash_payments ◄── pur_supplier_payments (cash_payment_id)
        │                    ◄── prl_payroll_records (cash_payment_id)
        │
        ├── fnd_advance_settlements ──► fnd_cash_payments (advance)
        │
        └── fnd_bank_reconciliations (đối chiếu ngân hàng)
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### CashReceipt (fnd_cash_receipts)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số phiếu thu |
| receipt_date | DATE | Ngày thu |
| fund_type | TINYINT | 1=Tiền mặt (111), 2=Ngân hàng (112) |
| receipt_type | TINYINT | 1=Thu công nợ KH, 2=Thu khác, 3=Hoàn tạm ứng |
| amount | DECIMAL(18,4) | Số tiền thu |
| source_id | CHAR(36) NULL | ID phiếu thu SAL nếu liên kết |
| is_posted | TINYINT(1) | Đã ghi sổ |

### CashPayment (fnd_cash_payments)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số phiếu chi |
| payment_date | DATE | Ngày chi |
| fund_type | TINYINT | 1=TM, 2=NH |
| payment_type | TINYINT | 1=TT NCC, 2=Trả lương, 3=Tạm ứng, 4=Chi khác |
| amount | DECIMAL(18,4) | Số tiền chi |
| is_posted | TINYINT(1) | Đã ghi sổ |

### FundBalance (fnd_fund_balances)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| fiscal_year | SMALLINT | Năm |
| fiscal_period | TINYINT | Tháng |
| fund_type | TINYINT | 1=TM, 2=NH |
| opening_balance | DECIMAL(18,4) | Số dư đầu kỳ |
| total_receipts | DECIMAL(18,4) | Tổng thu trong kỳ |
| total_payments | DECIMAL(18,4) | Tổng chi trong kỳ |
| closing_balance | DECIMAL(18,4) | = opening + receipts - payments |

**Ràng buộc:** `closing_balance` phải khớp với `acc_general_ledger` TK 111/112

### BankReconciliation (fnd_bank_reconciliations)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| bank_account_id | CHAR(36) | TK ngân hàng công ty |
| period_from | DATE | Từ ngày |
| period_to | DATE | Đến ngày |
| book_balance | DECIMAL(18,4) | Số dư sổ sách |
| statement_balance | DECIMAL(18,4) | Số dư sao kê NH |
| difference | DECIMAL(18,4) | Chênh lệch |
| status | TINYINT | 1=Nháp, 2=Hoàn thành, 3=Hủy |

---

## III. LUỒNG TRẠNG THÁI

### Phiếu thu tiền mặt

```
Nháp → Đã ghi sổ → (không thể hủy sau ghi sổ, phải tạo phiếu chi đảo)
```

**Khi ghi sổ phiếu thu TM:**
- `fnd_fund_balances.total_receipts += amount`
- `fnd_fund_balances.closing_balance += amount`
- INSERT `bus_event_queue {CASH_RECEIVED}` → ACC: Dr 111, Cr 131

### Kiểm tra số dư trước khi chi

```
SELECT closing_balance FROM fnd_fund_balances
WHERE branch_id=:bid AND fund_type=:type AND fiscal_year=:y AND fiscal_period=:m
FOR UPDATE
→ IF closing_balance < amount THEN RAISE InsufficientFunds
```

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SAL | `sal_customer_receipts.cash_receipt_id` → `fnd_cash_receipts.id` |
| PUR | `pur_supplier_payments.cash_payment_id` → `fnd_cash_payments.id` |
| PRL | `prl_payroll_records.cash_payment_id` → `fnd_cash_payments.id` |
| ACC | Nhận CASH_RECEIVED/SUPPLIER_PAID → journal Dr/Cr 111 |
| ACC | `fnd_fund_balances` được đối chiếu với GL TK 111/112 hàng kỳ |
