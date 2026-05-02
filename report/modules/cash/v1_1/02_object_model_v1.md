# MODULE QUỸ — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. DANH SÁCH ĐỐI TƯỢNG

| Đối tượng | Loại | Mô tả |
|-----------|------|-------|
| CashFund | Master | Quỹ tiền mặt của chi nhánh |
| CashReceipt | Aggregate Root | Phiếu thu |
| CashReceiptLine | Entity | Dòng chi tiết phiếu thu (nếu nhiều tài khoản) |
| CashPayment | Aggregate Root | Phiếu chi |
| CashPaymentLine | Entity | Dòng chi tiết phiếu chi |
| EmployeeAdvance | Aggregate Root | Tạm ứng nhân viên |
| AdvanceSettlement | Entity | Quyết toán tạm ứng |
| BankStatement | Aggregate Root | Sao kê ngân hàng nhập vào |
| BankStatementLine | Entity | Dòng giao dịch sao kê |
| BankReconciliation | Aggregate Root | Kỳ đối chiếu ngân hàng |
| FundBalance | Entity | Số dư quỹ theo kỳ |

---

## 2. CHI TIẾT TỪNG ĐỐI TƯỢNG

### 2.1 CashFund

```
CashFund
├── id: UUID
├── code: string(20)
├── name: string(255)              -- "Quỹ tiền mặt chính", "Két quầy 1"
├── fund_type: enum {1=Tiền mặt, 2=Ngân hàng}
├── accounting_account: string(20) -- 111 / 1111 / 1112 / 112
├── bank_account_id: UUID (nullable, nếu fund_type = 2)
├── opening_balance: decimal(18,4)
├── current_balance: decimal(18,4) -- Số dư hiện tại (denorm)
├── branch_id: UUID
├── is_active: bool
└── is_default: bool               -- Quỹ mặc định khi tạo phiếu
```

---

### 2.2 CashReceipt

```
CashReceipt
├── id: UUID
├── document_number: string        -- RC-YYYY-NNNNN
├── document_date: date
├── receipt_type: enum {1..6}
├── fund_id: UUID → CashFund
├── partner_id: UUID → Partner (nullable)
├── partner_type: enum {1=KH, 2=NCC, 3=NV}
├── amount: decimal(18,4)
├── accounting_account: string(20) -- TK đối ứng (511, 131, 711...)
├── description: text
├── source_document_id: UUID (nullable)
├── source_document_type: string   -- 'sales_invoice', 'sales_return'...
├── is_posted: bool
├── branch_id: UUID
├── created_by / created_at
└── lines: CashReceiptLine[] (optional cho multi-line)
```

**Phương thức:**
- `post()` → sinh journal_voucher: Nợ 111/112 / Có accounting_account
- `cancel()` → đảo bút toán, cập nhật fund_balance
- `validateFund()` → kiểm tra fund_id active và đúng loại

---

### 2.3 CashReceiptLine

Dùng khi một phiếu thu liên kết nhiều tài khoản hoặc đối tượng:

```
CashReceiptLine
├── id: UUID
├── receipt_id: UUID → CashReceipt
├── line_number: int
├── accounting_account: string(20)
├── partner_id: UUID (nullable)
├── amount: decimal(18,4)
└── description: string
```

---

### 2.4 CashPayment

```
CashPayment
├── id: UUID
├── document_number: string        -- PC-YYYY-NNNNN
├── document_date: date
├── payment_type: enum {1..8}
├── fund_id: UUID → CashFund
├── partner_id: UUID → Partner (nullable)
├── partner_type: enum {1=KH, 2=NCC, 3=NV}
├── amount: decimal(18,4)
├── accounting_account: string(20) -- TK đối ứng (331, 622, 641...)
├── description: text
├── source_document_id: UUID (nullable)
├── source_document_type: string
├── is_posted: bool
├── branch_id: UUID
├── created_by / created_at
└── lines: CashPaymentLine[] (optional)
```

**Phương thức:**
- `post()` → sinh journal_voucher: Nợ accounting_account / Có 111/112
- `checkBalance()` → kiểm tra số dư quỹ ≥ amount trước khi chi

---

### 2.5 EmployeeAdvance

```
EmployeeAdvance
├── id: UUID
├── document_number: string        -- ADV-YYYY-NNNNN
├── document_date: date
├── employee_id: UUID → Partner (partner_type = 3)
├── amount: decimal(18,4)
├── purpose: text                  -- Mục đích tạm ứng
├── expected_settle_date: date     -- Ngày dự kiến quyết toán
├── cash_payment_id: UUID → CashPayment (phiếu chi tạm ứng)
├── amount_settled: decimal(18,4)  -- Đã quyết toán
├── amount_remaining: decimal(18,4)
├── status: enum {1=Chờ duyệt, 2=Đã ứng, 3=Đã quyết toán, 4=Từ chối}
├── branch_id: UUID
└── settlements: AdvanceSettlement[]
```

---

### 2.6 AdvanceSettlement

```
AdvanceSettlement
├── id: UUID
├── advance_id: UUID → EmployeeAdvance
├── settlement_date: date
├── total_expenses: decimal(18,4)  -- Tổng chi phí thực tế
├── return_amount: decimal(18,4)   -- Hoàn lại (nếu chi ít hơn)
├── additional_amount: decimal(18,4) -- Trả thêm (nếu chi nhiều hơn)
├── description: text
├── cash_receipt_id: UUID (nullable) -- Phiếu thu tiền hoàn lại
├── cash_payment_id: UUID (nullable) -- Phiếu chi tiền thêm
└── expense_lines: AdvanceExpenseLine[]
```

---

### 2.7 BankStatement

```
BankStatement
├── id: UUID
├── bank_account_id: UUID → BankAccount
├── statement_date_from: date
├── statement_date_to: date
├── opening_balance: decimal(18,4)
├── closing_balance: decimal(18,4)
├── import_date: datetime
├── status: enum {1=Nhập, 2=Đang đối chiếu, 3=Đã đối chiếu}
├── branch_id: UUID
├── created_by / created_at
└── lines: BankStatementLine[]
```

---

### 2.8 BankStatementLine

```
BankStatementLine
├── id: UUID
├── statement_id: UUID → BankStatement
├── transaction_date: date
├── value_date: date (nullable)
├── description: string
├── debit_amount: decimal(18,4)    -- Tiền ra
├── credit_amount: decimal(18,4)   -- Tiền vào
├── balance: decimal(18,4)
├── reference_number: string       -- Số tham chiếu giao dịch NH
├── match_status: enum {1=Chưa khớp, 2=Đã khớp, 3=Bỏ qua}
├── matched_document_id: UUID (nullable)
└── matched_document_type: string (nullable)
```

---

### 2.9 FundBalance

```
FundBalance
├── id: UUID
├── fiscal_year: int
├── fiscal_period: int  (1-12)
├── fund_id: UUID → CashFund
├── opening_balance: decimal(18,4)
├── total_received: decimal(18,4)
├── total_paid: decimal(18,4)
├── closing_balance: decimal(18,4)
├── is_closed: bool
└── branch_id: UUID
```

---

## 3. SƠ ĐỒ QUAN HỆ

```
CashFund ──1:N── CashReceipt ──1:N── CashReceiptLine
               │
               └──1:N── CashPayment ──1:N── CashPaymentLine
                              │
                              └──1:1── EmployeeAdvance ──1:N── AdvanceSettlement

BankAccount ──1:N── BankStatement ──1:N── BankStatementLine
                                             │ (matched_document)
                                             └──N:1── CashReceipt / CashPayment

CashFund ──1:N── FundBalance (theo kỳ)

CashReceipt / CashPayment ──1:1── JournalVoucher (module Kế toán)

-- Liên kết từ các module khác:
SalesInvoice (payment=TM) → CashReceipt.source_document
PurchaseInvoice (payment=TM) → CashPayment.source_document
CustomerReceipt → CashReceipt
SupplierPayment → CashPayment
```

---

## 4. SỰ KIỆN (DOMAIN EVENTS)

| Sự kiện | Kích hoạt khi | Xử lý |
|---------|---------------|-------|
| `CashReceiptPosted` | Hạch toán phiếu thu | Sinh JournalVoucher, Cập nhật FundBalance |
| `CashPaymentPosted` | Hạch toán phiếu chi | Sinh JournalVoucher, Cập nhật FundBalance |
| `EmployeeAdvanceIssued` | Tạm ứng được duyệt + chi | Sinh CashPayment, JournalVoucher(Nợ 141/Có 111) |
| `AdvanceSettled` | Quyết toán tạm ứng | Sinh bút toán chi phí(Nợ X/Có 141) |
| `BankReconciliationConfirmed` | Hoàn tất đối chiếu NH | Lock phiếu thu/chi đã khớp |
| `FundPeriodClosed` | Đóng kỳ quỹ | Lock FundBalance, không cho sửa phiếu cũ |
