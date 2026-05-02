# MODULE FND — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi

---

## I. VAI TRÒ CỦA FND TRONG HỆ THỐNG

```
FND là "két tiền" của hệ thống:
  - Mọi giao dịch thu tiền thực tế đều phải qua fnd_cash_receipts
  - Mọi giao dịch chi tiền thực tế đều phải qua fnd_cash_payments
  - Số dư fnd_fund_balances = thực tế tiền trong két/ngân hàng
  - Phải khớp với acc_general_ledger TK 111/112
```

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-FND-01: Thu tiền tự động từ SAL

```
Trigger: SAL tạo sal_customer_receipts (thu tiền KH)

Steps (trong cùng 1 transaction):
  1. INSERT fnd_cash_receipts {
       receipt_type=1,                     -- Thu công nợ KH
       payment_method=sal_receipt.payment_method,
       bank_account_id=sal_receipt.bank_account_id,
       amount = sal_receipt.total_amount,
       payer_id = sal_receipt.customer_id,
       source_document_type = 'sal_customer_receipts',
       source_document_id = sal_receipt.id
     }
  2. UPDATE fnd_fund_balances:
     total_receipts += amount
     closing_balance = opening + total_receipts - total_payments
  3. INSERT bus_event_queue {CASH_RECEIVED} -- ACC ghi journal Dr 111/112 Cr 131
  4. INSERT aud_module_queue
```

### UC-FND-02: Chi tiền tự động từ PUR

```
Trigger: PUR tạo pur_supplier_payments (thanh toán NCC)

Steps:
  1. Kiểm tra số dư:
     SELECT closing_balance FROM fnd_fund_balances FOR UPDATE
     IF payment_method='cash' AND closing_balance < amount THEN RAISE InsufficientFunds
  2. INSERT fnd_cash_payments {
       payment_type=1,                     -- Thanh toán NCC
       payment_method=pur_payment.payment_method,
       bank_account_id=pur_payment.bank_account_id,
       amount, payee_id=supplier_id,
       source_document_type='pur_supplier_payments',
       source_document_id=pur_payment.id
     }
  3. UPDATE fnd_fund_balances:
     total_payments += amount
     closing_balance -= amount
  4. INSERT bus_event_queue {CASH_PAID} -- ACC ghi journal Dr 331 Cr 111/112
```

### UC-FND-03: Chi lương từ PRL

```
Trigger: PRL xác nhận prl_payroll_runs (SALARY_PAYMENT)

Steps:
  1. Kiểm tra số dư quỹ
  2. INSERT fnd_cash_payments {
       payment_type=2,  -- Trả lương
       payment_method=prl_run.payment_method,
       amount=prl_run.total_net,
       source_document_type='prl_payroll_runs',
       source_document_id=prl_run.id
     }
  3. UPDATE prl_payroll_runs.cash_payment_id = new_fnd_payment.id
  4. UPDATE fnd_fund_balances
  5. INSERT bus_event_queue {SALARY_PAYMENT_CASH/SALARY_PAYMENT_BANK}
```

### UC-FND-04: Phiếu thu/chi thủ công

```
Actor: Kế toán quỹ
Steps:
  1. Chọn loại: thu hoặc chi
  2. Chọn payment_method: cash hoặc bank
     - Nếu bank: chọn sys_bank_accounts.id
  3. Nhập amount, payer/payee_id (chọn từ sys_profiles), description
  4. Ghi sổ → cập nhật fnd_fund_balances
  5. INSERT bus_event_queue → ACC sinh journal
```

---

## III. KIỂM TRA RÀNG BUỘC QUỸ

```sql
-- Số dư quỹ TM theo chi nhánh
SELECT
  branch_id,
  fiscal_year,
  fiscal_period,
  fund_type,
  opening_balance,
  total_receipts,
  total_payments,
  closing_balance
FROM fnd_fund_balances
WHERE fund_type = 'cash'
  AND fiscal_year = 2026
  AND fiscal_period = 4
ORDER BY branch_id;

-- Khớp với TK 111/112 trong GL
SELECT *
FROM v_fund_vs_accounting_check
WHERE ABS(diff) > 1000;
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Chi tiền khi số dư âm | 🔴 | SELECT FOR UPDATE kiểm tra trước khi chi TM |
| Số dư fnd và GL diverge | 🔴 | View đối chiếu hàng ngày; alert khi diff > 0 |
| Journal được tạo nhưng fnd_fund_balances không cập nhật | 🔴 | Cùng transaction |
| Phiếu thu NH tạo mà quên chỉ định bank_account_id | 🔴 | CHECK constraint trong DB |
| Payment_method=bank nhưng bus_event_queue gửi CASH_RECEIVED (TK111) | 🔴 | Handler phân biệt payment_method; CASH_RECEIVED_BANK → TK 112 |
