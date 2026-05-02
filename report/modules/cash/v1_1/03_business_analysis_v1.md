# MODULE QUỸ — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. MỐI QUAN HỆ GIỮA QUỸ VÀ KẾ TOÁN

### 1.1 Quỹ luôn liên quan trực tiếp đến kế toán

Mọi phiếu thu/chi đều sinh bút toán. Đây là module **đồng bộ hoàn toàn** với sổ cái kế toán (general_ledger).

### 1.2 Bảng ánh xạ sự kiện → bút toán

| Nghiệp vụ | event_code | Nợ | Có | Ghi chú |
|-----------|-----------|:---:|:---:|---------|
| Thu từ KH (TM) | CUSTOMER_RECEIPT_CASH | 111 | 131 | Xóa nợ KH |
| Thu từ KH (NH) | CUSTOMER_RECEIPT_BANK | 112 | 131 | |
| Thu bán hàng TM (tức thì) | SALE_CASH | 111 | 511 | Không qua 131 |
| Thu lãi NH | BANK_INTEREST_INCOME | 112 | 515 | |
| Thu khác | OTHER_INCOME | 111/112 | 711 | |
| Chi cho NCC (TM) | SUPPLIER_PAYMENT_CASH | 331 | 111 | |
| Chi cho NCC (NH) | SUPPLIER_PAYMENT_BANK | 331 | 112 | |
| Chi phí hoạt động (TM) | OPERATING_EXPENSE_CASH | 641/642/... | 111 | |
| Tạm ứng NV | EMPLOYEE_ADVANCE | 141 | 111 | |
| Quyết toán tạm ứng | ADVANCE_SETTLEMENT | chi phí | 141 | |
| Hoàn tạm ứng dư | ADVANCE_RETURN | 111 | 141 | |
| Chi lương (TM) | PAYROLL_PAYMENT | 334 | 111 | |

---

## 2. LOGIC TÍNH TOÁN

### 2.1 Cập nhật số dư quỹ (Running Balance)

```
Khi tạo CashReceipt (đã hạch toán):
  fund_balance.total_received += receipt.amount
  cash_fund.current_balance   += receipt.amount

Khi tạo CashPayment (đã hạch toán):
  fund_balance.total_paid    += payment.amount
  cash_fund.current_balance  -= payment.amount

Số dư cuối = Số dư đầu + Tổng thu - Tổng chi

Closing_balance = opening_balance + total_received - total_paid
```

### 2.2 Tính số dư cuối kỳ

```
FundBalance per period (fiscal_year, fiscal_period, fund_id):
  opening_balance = closing_balance của kỳ trước
                    (hoặc CashFund.opening_balance nếu kỳ đầu tiên)
  
  total_received = SUM(cash_receipt.amount)
                   WHERE fund_id = X
                   AND YEAR(document_date) = fiscal_year
                   AND MONTH(document_date) = fiscal_period
                   AND is_posted = 1
  
  total_paid = SUM(cash_payment.amount) (same filter)
  
  closing_balance = opening_balance + total_received - total_paid
```

### 2.3 Đối chiếu ngân hàng — thuật toán matching

```
Input: bank_statement (sao kê NH), period [from, to], bank_account_id

Algorithm:
  FOR each bank_statement_line:
    candidates = cash_receipts ∪ cash_payments
                 WHERE bank_account_id = X
                 AND document_date = line.transaction_date
                 AND ABS(amount - line.credit_amount OR line.debit_amount) < 1000
                 AND match_status = 'unmatched'
    
    IF candidates.count == 1:
      auto_match(line, candidates[0])  -- Tự động khớp
    ELIF candidates.count > 1:
      suggest_matches(line, candidates)  -- Gợi ý, người dùng chọn
    ELSE:
      mark_unmatched(line)  -- Cần xử lý thủ công
```

### 2.4 Quyết toán tạm ứng

```
Advance: amount = 5,000,000
Actual expenses: 4,200,000 (hóa đơn mua văn phòng phẩm)

return_amount     = advance.amount - total_expenses = 800,000 (hoàn lại)
additional_amount = 0

Bút toán:
  Nợ chi phí 641: 4,200,000
  Nợ 111: 800,000  (nhận lại tiền thừa)
  Có 141: 5,000,000

Nếu total_expenses > advance.amount (chi nhiều hơn tạm ứng):
  additional_amount = total_expenses - advance.amount
  Bút toán:
    Nợ chi phí 641: total_expenses
    Có 141: advance.amount
    Có 111: additional_amount (chi thêm cho NV)
```

### 2.5 Dự báo dòng tiền

```
Dòng tiền dự kiến vào (30 ngày tới):
  = SUM(customer_receivable.amount_remaining WHERE due_date BETWEEN today AND today+30)

Dòng tiền dự kiến ra (30 ngày tới):
  = SUM(supplier_payable.amount_remaining WHERE due_date BETWEEN today AND today+30)
  + SUM(payroll phải trả trong 30 ngày)
  + Chi phí hoạt động ước tính (dựa trên kỳ trước)

Net cash flow = Vào - Ra
```

---

## 3. RÀNG BUỘC NGHIỆP VỤ

### 3.1 Kiểm tra số dư quỹ trước khi chi

```
available_balance = cash_fund.current_balance

IF payment.amount > available_balance:
  IF enforce_balance_check = TRUE:
    → Lỗi: "Số dư quỹ không đủ"
  ELSE:
    → Cảnh báo: "Số dư quỹ sẽ âm sau khi chi"
```

### 3.2 Đảm bảo tính nhất quán fund_balance

Fund balance phải luôn bằng tổng các phiếu thu/chi đã hạch toán:
```
Assertion: 
  closing_balance = opening_balance
    + SUM(cash_receipt.amount WHERE is_posted=1, period)
    - SUM(cash_payment.amount WHERE is_posted=1, period)
```

---

## 4. CÁC TRƯỜNG HỢP KIỂM THỬ

### TC-CASH-001: Phiếu thu từ KH — xác nhận và hạch toán

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Bán hàng ghi nợ KH 10,000,000 | receivable = 10M |
| 2 | KH trả TM 10,000,000 | Tạo cash_receipt 10M |
| 3 | Hạch toán | Bút toán Nợ 111/Có 131 = 10M; fund_balance tăng 10M |

### TC-CASH-002: Phiếu chi tiền mặt — kiểm tra số dư

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Số dư quỹ TM = 5,000,000 | — |
| 2 | Tạo phiếu chi 3,000,000 | Thành công; số dư còn 2,000,000 |
| 3 | Tạo phiếu chi 3,000,000 | Cảnh báo: "Số dư không đủ" |

### TC-CASH-003: Tạm ứng và quyết toán

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Tạm ứng NV 5,000,000 | cash_payment 5M; bút toán Nợ 141/Có 111 |
| 2 | Quyết toán 4,200,000 | return_amount = 800,000 |
| 3 | NV hoàn lại 800,000 | cash_receipt 800K; bút toán Nợ 111/Có 141 |
| 4 | Bút toán chi phí | Nợ 641/Có 141 = 4,200,000 |

### TC-CASH-004: Đối chiếu ngân hàng — tự động khớp

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Import sao kê 50 giao dịch | — |
| 2 | Tự động khớp | 42/50 khớp tự động |
| 3 | 8 dòng chưa khớp | Hiển thị để xử lý thủ công |
| 4 | Xác nhận đối chiếu | status = 2; các phiếu được lock |

### TC-CASH-005: Số dư quỹ theo kỳ

| Tháng | Đầu kỳ | Thu | Chi | Cuối kỳ |
|-------|--------|-----|-----|---------|
| T1 | 10,000,000 | 50,000,000 | 45,000,000 | 15,000,000 |
| T2 | 15,000,000 (= T1 cuối) | 60,000,000 | 55,000,000 | 20,000,000 |

### TC-CASH-006: Chuyển quỹ nội bộ

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Chuyển 2,000,000 từ quỹ TM → tài khoản NH | cash_payment(quỹ TM) + cash_receipt(NH) |
| 2 | Kiểm tra số dư | Quỹ TM -2M; NH +2M; Tổng không đổi |
| 3 | Bút toán | Nợ 112/Có 111 = 2,000,000 |
