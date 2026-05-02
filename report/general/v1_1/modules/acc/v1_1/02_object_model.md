# MODULE ACC — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. BIỂU ĐỒ QUAN HỆ

```
acc_accounts (hệ thống TK TT200)
        │
        ├── acc_opening_balances (số dư đầu kỳ)
        │
        └── acc_general_ledger (sổ cái — tổng hợp theo kỳ)
                    │
                    │ (được sinh từ)
                    │
            acc_journal_vouchers
                    │
            acc_journal_entries (2+ dòng/bút toán)
                    │
                    ├── debit_account_id → acc_accounts
                    └── credit_account_id → acc_accounts

bus_event_queue ──► acc_event_mappings ──► acc_journal_vouchers (tự động)
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### Account (acc_accounts)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| account_number | VARCHAR(20) | Mã TK, ví dụ: 131, 156, 511 |
| account_name | VARCHAR(255) | Tên tài khoản |
| account_type | TINYINT | 1=Tài sản, 2=Nguồn vốn, 3=Doanh thu, 4=Chi phí, 5=Trung gian |
| parent_id | CHAR(36) NULL | TK cha (TK tổng hợp) |
| is_detail | TINYINT(1) | 1=TK chi tiết (có thể ghi bút toán) |
| normal_balance | TINYINT | 1=Nợ, 2=Có |

### JournalVoucher (acc_journal_vouchers)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số chứng từ kế toán |
| voucher_date | DATE | Ngày hạch toán |
| source_type | TINYINT | 1=Thủ công, 2=SAL, 3=PUR, 4=FND, 5=PRL, 6=INV, 7=SHP |
| source_id | CHAR(36) NULL | ID chứng từ nguồn |
| total_debit | DECIMAL(18,4) | Tổng Nợ (phải = total_credit) |
| total_credit | DECIMAL(18,4) | Tổng Có |
| is_posted | TINYINT(1) | Đã ghi sổ → không được sửa |
| is_reversed | TINYINT(1) | Đã đảo bút toán |

**Bất biến:** `total_debit = total_credit` (CHECK constraint)

### GeneralLedger (acc_general_ledger)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| account_number | VARCHAR(20) | Mã TK |
| fiscal_year | SMALLINT | Năm tài chính |
| fiscal_period | TINYINT | Tháng (1-12) |
| opening_debit | DECIMAL(18,4) | Số dư đầu kỳ Nợ |
| opening_credit | DECIMAL(18,4) | Số dư đầu kỳ Có |
| period_debit | DECIMAL(18,4) | Phát sinh Nợ trong kỳ |
| period_credit | DECIMAL(18,4) | Phát sinh Có trong kỳ |
| closing_debit | DECIMAL(18,4) | Số dư cuối kỳ Nợ |
| closing_credit | DECIMAL(18,4) | Số dư cuối kỳ Có |

### EventMapping (acc_event_mappings)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| event_code | VARCHAR(100) | Tên sự kiện từ bus_event_queue |
| debit_account | VARCHAR(20) | TK Nợ |
| credit_account | VARCHAR(20) | TK Có |
| amount_formula | VARCHAR(255) | Công thức lấy số tiền từ payload |
| sort_order | INT | Thứ tự dòng nếu có nhiều entry |
| conditions | TEXT | JSON — điều kiện áp dụng |

---

## III. LUỒNG XỬ LÝ SỰ KIỆN → JOURNAL

```
1. bus_event_queue (INVOICE_POSTED, payload: {invoice_id, total: 1000000, tax: 100000})
2. Scheduler ACC đọc event
3. Tra cứu acc_event_mappings WHERE event_code = 'INVOICE_POSTED'
4. Tìm thấy 2 dòng:
   - Dr 131: amount_formula = "payload.total_amount"
   - Cr 511: amount_formula = "payload.subtotal"
   - Cr 3331: amount_formula = "payload.tax_amount"
5. INSERT acc_journal_vouchers + acc_journal_entries
6. UPDATE acc_general_ledger (period_debit/credit += amount)
7. UPDATE bus_event_queue.status = 'processed'
```

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SAL | Nhận INVOICE_POSTED → Dr 131, Cr 511+3331 |
| PUR | Nhận PURCHASE_INVOICE_POSTED → Dr 156+1331, Cr 331 |
| FND | Nhận CASH_RECEIVED → Dr 111, Cr 131 |
| INV | Nhận STOCK_ISSUE_CONFIRMED → Dr 632, Cr 156 |
| PRL | Nhận PAYROLL_POSTED → Dr 642, Cr 334 |
| Tất cả | `acc_general_ledger` là nguồn dữ liệu báo cáo tài chính |
