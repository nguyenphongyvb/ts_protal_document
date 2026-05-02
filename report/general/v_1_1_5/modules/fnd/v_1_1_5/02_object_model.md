# MODULE FND — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi

---

## I. BIỂU ĐỒ QUAN HỆ

```
fnd_fund_balances (số dư quỹ theo kỳ; tách biệt cash và bank)
        │
        ├── fnd_cash_receipts ◄── sal_customer_receipts (source_document_id)
        │         │ payment_method: cash|bank
        │         └── bank_account_id → sys_bank_accounts (khi bank)
        │
        └── fnd_cash_payments ◄── pur_supplier_payments (source_document_id)
                  │           ◄── prl_payroll_runs (source_document_id)
                  │ payment_method: cash|bank
                  └── bank_account_id → sys_bank_accounts (khi bank)

bus_event_queue:
  CASH_RECEIVED      ← fnd_cash_receipts (payment_method=cash)
  CASH_RECEIVED_BANK ← fnd_cash_receipts (payment_method=bank)
  CASH_PAID          ← fnd_cash_payments (payment_method=cash)
  CASH_PAID_BANK     ← fnd_cash_payments (payment_method=bank)
```

**Không còn:** `fnd_bank_reconciliations`, `fnd_advance_settlements` (đã bỏ từ v1.1.2)

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### CashReceipt (fnd_cash_receipts)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số phiếu thu |
| document_date | DATE | Ngày thu |
| receipt_type | TINYINT | 1=Thu công nợ KH, 2=Thu khác, 3=Hoàn ứng NV |
| payment_method | ENUM('cash','bank') | cash=TM TK111; bank=NH TK112 |
| bank_account_id | CHAR(36) NULL | FK → sys_bank_accounts (bắt buộc khi payment_method=bank) |
| amount | DECIMAL(18,4) | Số tiền thu |
| payer_id | CHAR(36) NULL | FK → sys_profiles.id |
| reference_number | VARCHAR(100) NULL | Số tham chiếu chuyển khoản |
| is_posted | TINYINT(1) | Đã ghi sổ |
| source_document_type | VARCHAR(20) NULL | sal_customer_receipts \| manual |
| source_document_id | CHAR(36) NULL | ID chứng từ nguồn |
| branch_id | CHAR(36) | Chi nhánh |

**Ràng buộc:** Khi `payment_method='bank'` → `bank_account_id IS NOT NULL`

### CashPayment (fnd_cash_payments)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số phiếu chi |
| document_date | DATE | Ngày chi |
| payment_type | TINYINT | 1=TT NCC, 2=Trả lương, 3=Chi phí khác |
| payment_method | ENUM('cash','bank') | cash=TM TK111; bank=NH TK112 |
| bank_account_id | CHAR(36) NULL | FK → sys_bank_accounts (bắt buộc khi payment_method=bank) |
| amount | DECIMAL(18,4) | Số tiền chi |
| payee_id | CHAR(36) NULL | FK → sys_profiles.id |
| reference_number | VARCHAR(100) NULL | Số tham chiếu chuyển khoản |
| is_posted | TINYINT(1) | Đã ghi sổ |
| source_document_type | VARCHAR(20) NULL | pur_supplier_payments \| prl_payroll_runs \| manual |
| source_document_id | CHAR(36) NULL | ID chứng từ nguồn |
| branch_id | CHAR(36) | Chi nhánh |

### FundBalance (fnd_fund_balances)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| fiscal_year | SMALLINT | Năm kế toán |
| fiscal_period | TINYINT | Tháng (1-12) |
| fund_type | ENUM('cash','bank') | cash=TM TK111; bank=NH TK112 |
| bank_account_id | CHAR(36) NULL | NULL khi fund_type=cash |
| opening_balance | DECIMAL(18,4) | Số dư đầu kỳ |
| total_receipts | DECIMAL(18,4) | Tổng thu trong kỳ |
| total_payments | DECIMAL(18,4) | Tổng chi trong kỳ |
| closing_balance | DECIMAL(18,4) | = opening + receipts - payments |
| branch_id | CHAR(36) | Chi nhánh |

**Ràng buộc:** `closing_balance` phải khớp với `acc_general_ledger` TK 111 (fund_type=cash) hoặc TK 112 (fund_type=bank)

---

## III. LUỒNG TRẠNG THÁI

### Phiếu thu

```
[Tạo nháp] → [Ghi sổ] (is_posted=1)
           ← [Hủy] (tạo phiếu chi đảo nếu đã ghi sổ)
```

**Khi ghi sổ phiếu thu:**
1. `fnd_fund_balances.total_receipts += amount`
2. `fnd_fund_balances.closing_balance = opening + total_receipts - total_payments`
3. INSERT `bus_event_queue {CASH_RECEIVED hoặc CASH_RECEIVED_BANK}` → ACC ghi journal

### Phiếu chi

```
[Tạo nháp] → [Kiểm tra số dư] → [Ghi sổ] (is_posted=1)
```

**Khi ghi sổ phiếu chi:**
1. SELECT FOR UPDATE `fnd_fund_balances` kiểm tra `closing_balance >= amount`
2. `fnd_fund_balances.total_payments += amount`
3. INSERT `bus_event_queue {CASH_PAID hoặc CASH_PAID_BANK}` → ACC ghi journal

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SAL | `sal_customer_receipts.source_document_id` → `fnd_cash_receipts.id` (khi thu tiền KH) |
| PUR | `pur_supplier_payments.source_document_id` → `fnd_cash_payments.id` |
| PRL | `prl_payroll_runs.cash_payment_id` → `fnd_cash_payments.id` |
| ACC | Nhận CASH_RECEIVED/CASH_PAID → journal Dr/Cr 111 hoặc 112 |
| ACC | `fnd_fund_balances` được đối chiếu với GL TK 111/112 hàng kỳ |
| SYS | `bank_account_id` → `sys_bank_accounts.id` |
