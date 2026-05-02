# MODULE ACC — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:** Bổ sung `description` field trong JournalEntry để phân biệt các dòng Dr 641 tách biệt từ PAYROLL_POSTED

---

## I. BIỂU ĐỒ QUAN HỆ

```
acc_accounts (hệ thống TK TT200 — 5111, 5113, 641, 6411, 6422...)
        │
        ├── acc_opening_balances
        └── acc_general_ledger
                    │
            acc_journal_vouchers
                    │
            acc_journal_entries (2+ dòng/bút toán; có description riêng từng dòng)

bus_event_queue ──► acc_event_mappings ──► acc_journal_vouchers (tự động)

PAYROLL_POSTED handler (v1.1.5):
  payload → 1 acc_journal_vouchers với N acc_journal_entries riêng biệt:
    - Dr 641 (basic_salary)     description='Lương cơ bản NVBH/NVKT'
    - Dr 641 (delivery_allow)   description='Phụ cấp giao vận'          ← TÁCH
    - Dr 641 (service_comm)     description='Hoa hồng KTV dịch vụ'      ← TÁCH
    - Dr 641 (si_employer)      description='BHXH phần CT'
    - Dr 642 (admin)            description='Lương NVHC/Quản lý'
    - Dr 622 (labor)            description='Lương CN trực tiếp'
    - Dr 6422 (delivery_6422)   description='Phụ cấp giao vận (6422)'
    - Cr 334, Cr 3383, Cr 3335
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### Account (acc_accounts)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| account_number | VARCHAR(20) | Số hiệu TK (111, 5111, 5113...) |
| account_name | VARCHAR(255) | Tên TK |
| parent_account_number | VARCHAR(20) NULL | TK cấp cha |
| account_level | TINYINT | 1=Nhóm, 2=Tổng hợp, 3=Chi tiết, 4=Tùy chỉnh |
| account_type | TINYINT | 1=Tài sản, 2=Nguồn vốn, 3=Doanh thu, 4=Chi phí... |
| is_detail_account | TINYINT(1) | Có thể ghi chép trực tiếp (TK cấp cuối) |

### JournalVoucher (acc_journal_vouchers)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số phiếu kế toán |
| voucher_date | DATE | Ngày chứng từ |
| source_type | TINYINT | 1=Thủ công, 2=SAL, 3=PUR, 4=FND, 5=PRL, 6=INV, 7=SHP |
| source_id | CHAR(36) NULL | ID chứng từ nguồn (invoice, payroll_run...) |
| total_debit | DECIMAL(18,4) | Tổng Nợ (= Tổng Có) |
| is_posted | TINYINT(1) | Đã vào sổ cái |
| fiscal_year | SMALLINT | Năm kế toán |
| fiscal_period | TINYINT | Kỳ kế toán (1-12) |

### JournalEntry (acc_journal_entries)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| voucher_id | CHAR(36) | FK → acc_journal_vouchers.id |
| line_number | INT | Số thứ tự dòng trong bút toán |
| debit_account | VARCHAR(20) NULL | TK Nợ |
| credit_account | VARCHAR(20) NULL | TK Có |
| amount | DECIMAL(18,4) | Số tiền |
| **description** | VARCHAR(500) NULL | **Mô tả dòng** — dùng để phân biệt Dr 641 tách biệt |
| partner_id | CHAR(36) NULL | FK → sys_profiles.id (KH/NCC liên quan) |

**Bất biến trong 1 voucher:** `SUM(debit) = SUM(credit)`

**Quy tắc v1.1.5 cho PAYROLL:** mỗi thành phần lương (basic, delivery_allowance, service_commission) tạo 1 dòng `acc_journal_entries` riêng với `description` phân biệt. Không gộp các dòng Dr 641 thành một dòng.

### EventMapping (acc_event_mappings)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| event_code | VARCHAR(100) | Tên sự kiện từ bus_event_queue |
| description | VARCHAR(255) | Mô tả mapping |
| debit_account | VARCHAR(20) | TK Nợ |
| credit_account | VARCHAR(20) | TK Có |
| payment_method | VARCHAR(20) NULL | Phân biệt phương thức TT (cash/bank/credit) |
| amount_formula | VARCHAR(255) | Công thức lấy số tiền từ payload |
| is_active | TINYINT(1) | Đang dùng |

### GeneralLedger (acc_general_ledger)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| account_number | VARCHAR(20) | TK |
| fiscal_year | SMALLINT | Năm |
| fiscal_period | TINYINT | Kỳ (1-12) |
| opening_debit | DECIMAL(18,4) | Số dư Nợ đầu kỳ |
| opening_credit | DECIMAL(18,4) | Số dư Có đầu kỳ |
| period_debit | DECIMAL(18,4) | Phát sinh Nợ trong kỳ |
| period_credit | DECIMAL(18,4) | Phát sinh Có trong kỳ |
| closing_debit | DECIMAL(18,4) | Số dư Nợ cuối kỳ |
| closing_credit | DECIMAL(18,4) | Số dư Có cuối kỳ |
| branch_id | CHAR(36) | Chi nhánh |

---

## III. BẢNG ÁNH XẠ SỰ KIỆN ĐẦY ĐỦ (v1.1.5)

| Event Code | Nợ (Dr) | Có (Cr) | Ghi chú |
|-----------|---------|---------|---------|
| **=== BÁN HÀNG THƯƠNG MẠI ===** | | | |
| SALE_CASH | 111 | 5111 | |
| SALE_BANK | 112 | 5111 | |
| SALE_CREDIT | 131 | 5111 | |
| SALE_COST_OF_GOODS | 632 | 156 | Giá vốn hàng bán |
| SALE_RETURN_CASH | 5111 | 111 | |
| SALE_RETURN_CREDIT | 5111 | 131 | |
| **=== BÁN HÀNG DỊCH VỤ ===** | | | |
| SALE_SERVICE_CASH | 111 | 5113 | |
| SALE_SERVICE_BANK | 112 | 5113 | |
| SALE_SERVICE_CREDIT | 131 | 5113 | |
| SALE_SERVICE_RETURN | 5113 | 131/111 | |
| SAL_AR_ADJUSTED | Tùy | Tùy | Bút toán điều chỉnh AR |
| **=== MUA HÀNG ===** | | | |
| PURCHASE_CASH | 156 | 111 | |
| PURCHASE_BANK | 156 | 112 | |
| PURCHASE_CREDIT | 156 | 331 | |
| PURCHASE_VAT_INPUT | 1331 | 331 | |
| PURCHASE_RETURN | 331 | 156 | |
| PURCHASE_SHIPPING_INTO_STOCK | 156 | 331/111/112 | Phí VC vào giá nhập kho |
| PURCHASE_SHIPPING_EXPENSE | 6411 | 331/111/112 | Phí VC vào chi phí |
| **=== QUỸ ===** | | | |
| CASH_RECEIVED | 111/112 | 131 | Thu tiền KH |
| CASH_PAID | 331 | 111/112 | Thanh toán NCC |
| COD_RECEIVED_INTERNAL | 111 | 131 | COD NV nội bộ nộp quỹ |
| **=== LƯƠNG (v1.1.5 — TÁCH DÒNG) ===** | | | |
| PAYROLL_POSTED | 641 line1 | 334 | Lương cơ bản NVBH/NVKT |
| PAYROLL_POSTED | 641 line2 | 334 | **Phụ cấp giao vận (tách riêng)** |
| PAYROLL_POSTED | 641 line3 | 334 | **Hoa hồng KTV dịch vụ (tách riêng)** |
| PAYROLL_POSTED | 641 line4 | 3383 | BHXH phần CT |
| PAYROLL_POSTED | 642 | 334 | Lương HC |
| PAYROLL_POSTED | 622 | 334 | Lương CN |
| PAYROLL_POSTED | 6422 | 334 | Phụ cấp giao vận (6422) |
| SALARY_PAYMENT_CASH | 334 | 111 | Chi lương TM |
| SALARY_PAYMENT_BANK | 334 | 112 | Chi lương CK |
| **=== KHO ===** | | | |
| STOCK_RECEIPT_CONFIRMED | 156 | 331/111 | Nhập kho |
| STOCK_ISSUE_CONFIRMED | 632 | 156 | Giá vốn |
| STOCK_RECEIPT_REVERSED | Đảo | Đảo | Hủy nhập kho |
| STOCK_ADJUSTMENT_UP | 156 | 711 | Tăng kho sau kiểm kê |
| STOCK_ADJUSTMENT_DOWN | 632 | 156 | Giảm kho sau kiểm kê |
| **=== VẬN CHUYỂN ===** | | | |
| SHIPPING_COST_CREDIT | 6411 | 331 | Phí VC bên ngoài — nợ |
| SHIPPING_COST_CASH | 6411 | 111 | Phí VC bên ngoài — TM |
| SHIPPING_COST_BANK | 6411 | 112 | Phí VC bên ngoài — CK |

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SAL | SALE_* → journal bán hàng TM (5111) hoặc DV (5113) |
| PUR | PURCHASE_* → journal mua hàng; PURCHASE_SHIPPING_* → phí VC |
| FND | CASH_RECEIVED/PAID → journal thu/chi quỹ |
| INV | STOCK_ISSUE/RECEIPT_CONFIRMED → journal kho + giá vốn |
| PRL | PAYROLL_POSTED → journal lương với dòng tách biệt cho delivery_allowance và service_commission |
| SHP | COD_RECEIVED_INTERNAL → journal thu COD nội bộ |
| BUS | Nguồn events; ACC là handler đọc và xử lý |
