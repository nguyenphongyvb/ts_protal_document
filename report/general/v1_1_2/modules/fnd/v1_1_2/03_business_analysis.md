# MODULE FND — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. PHÂN TÍCH NGHIỆP VỤ CHÍNH

### 1.1 Vai trò của FND trong hệ thống

```
FND là "két tiền" của hệ thống:
  - Mọi giao dịch thu tiền thực tế đều phải qua fnd_cash_receipts
  - Mọi giao dịch chi tiền thực tế đều phải qua fnd_cash_payments
  - Số dư fnd_fund_balances = thực tế tiền trong két/ngân hàng
  - Phải khớp với acc_general_ledger TK 111/112
```

### 1.2 Vấn đề phát hiện từ v3

| # | Vấn đề | Mức độ | Giải pháp v1.1 |
|---|--------|:------:|----------------|
| 1 | SAL thu tiền không tạo fnd_cash_receipts tự động | 🔴 | Thêm cash_receipt_id + auto-create |
| 2 | PUR thanh toán không liên kết fnd_cash_payments | 🔴 | Thêm cash_payment_id + auto-create |
| 3 | fnd_fund_balances không đồng bộ với GL TK 111 | 🔴 | View kiểm tra + batch reconciliation |
| 4 | Không có bảng tạm ứng/quyết toán | 🟡 | Thêm fnd_advance_settlements |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-FND-01: Thu tiền tự động từ SAL

```
Trigger: SAL tạo sal_customer_receipts (payment_method=1=TM)

Steps (trong cùng 1 transaction):
  1. INSERT fnd_cash_receipts {
       receipt_type=1, fund_type=1,
       amount = sal_receipt.total_amount,
       source_id = sal_receipt.id
     }
  2. UPDATE sal_customer_receipts.cash_receipt_id = new_fnd_receipt.id
  3. UPDATE fnd_fund_balances:
     total_receipts += amount
     closing_balance = opening + total_receipts - total_payments
  4. INSERT bus_event_queue {CASH_RECEIVED}
  5. INSERT aud_module_queue
```

### UC-FND-02: Chi tiền tự động từ PUR

```
Trigger: PUR tạo pur_supplier_payments (payment_method=1=TM)

Steps:
  1. Kiểm tra số dư: SELECT closing_balance FROM fnd_fund_balances FOR UPDATE
     IF closing_balance < amount THEN RAISE InsufficientFunds
  2. INSERT fnd_cash_payments {payment_type=1, amount}
  3. UPDATE pur_supplier_payments.cash_payment_id = new_fnd_payment.id
  4. UPDATE fnd_fund_balances:
     total_payments += amount
     closing_balance -= amount
  5. INSERT bus_event_queue {SUPPLIER_PAID}
```

### UC-FND-03: Quyết toán tạm ứng

```
Tình huống: NV tạm ứng 5,000,000đ, chi thực tế 4,200,000đ

Steps:
  1. Tạo tạm ứng: fnd_cash_payments (payment_type=3, amount=5,000,000)
  2. NV nộp chứng từ
  3. INSERT fnd_advance_settlements:
     advance_payment_id, actual_amount=4,200,000, settlement_date
  4. Nếu thực chi < tạm ứng (800,000 thừa):
     NV nộp lại → INSERT fnd_cash_receipts (receipt_type=3, amount=800,000)
  5. [ACC] Journal:
     Gốc tạm ứng: Dr 141, Cr 111
     Quyết toán: Dr 642 (chi phí), Dr 111 (hoàn), Cr 141
```

### UC-FND-04: Đối chiếu ngân hàng

```
Steps:
  1. Nhập sao kê ngân hàng (statement_balance)
  2. Đối chiếu từng giao dịch:
     - Khớp: đánh dấu is_matched=1
     - Trong sổ nhưng không trong sao kê: ghi chú chờ
     - Trong sao kê nhưng không trong sổ: tạo fnd_cash_receipts/payments điều chỉnh
  3. fnd_bank_reconciliations.difference = book_balance - statement_balance
  4. Khi difference = 0: status = 2 (Hoàn thành)
```

---

## III. KIỂM TRA RÀNG BUỘC QUỸ

```sql
-- Số dư quỹ TM cuối kỳ này?
SELECT branch_id, fiscal_year, fiscal_period, closing_balance
FROM fnd_fund_balances
WHERE fund_type = 1 AND fiscal_year = 2026 AND fiscal_period = 4;

-- Khớp với TK 111 trong GL không?
SELECT *
FROM v_fund_vs_accounting_check  -- View đã định nghĩa
WHERE ABS(difference) > 1000;
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Chi tiền khi số dư âm | 🔴 | SELECT FOR UPDATE kiểm tra trước khi chi |
| Số dư fnd và GL diverge | 🔴 | Batch reconciliation hàng ngày |
| Journal được tạo nhưng fnd_fund_balances không cập nhật | 🔴 | Cùng transaction |
| Tạm ứng không được quyết toán đúng hạn | 🟡 | Cảnh báo sau 30 ngày chưa quyết toán |
