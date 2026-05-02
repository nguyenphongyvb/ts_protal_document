# MODULE ACC — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:** Cập nhật EventMapping với sự kiện dịch vụ và phí VC mua hàng; bổ sung TK 5113 vào acc_accounts

---

## I. BIỂU ĐỒ QUAN HỆ

*(Không đổi từ v1.1.2)*

```
acc_accounts (hệ thống TK TT200, bổ sung TK 5113)
        │
        ├── acc_opening_balances
        └── acc_general_ledger
                    │
            acc_journal_vouchers
                    │
            acc_journal_entries (2+ dòng/bút toán)

bus_event_queue ──► acc_event_mappings ──► acc_journal_vouchers (tự động)
                    (bổ sung: SALE_SERVICE_*, PURCHASE_SHIPPING_*, PAYROLL_DELIVERY_ALLOW, ...)
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### Account (acc_accounts) *(không đổi cấu trúc, bổ sung seed)*

*(Xem v1.1.2 — cấu trúc bảng không thay đổi; TK 5113 cần seed nếu chưa có)*

### JournalVoucher (acc_journal_vouchers) *(không đổi)*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| source_type | TINYINT | 1=Thủ công, 2=SAL, 3=PUR, 4=FND, 5=PRL, 6=INV, 7=SHP |
| source_id | CHAR(36) NULL | ID chứng từ nguồn |
| total_debit | DECIMAL(18,4) | Tổng Nợ = Tổng Có |

### EventMapping (acc_event_mappings) *(cập nhật seed)*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| event_code | VARCHAR(100) | Tên sự kiện từ bus_event_queue |
| debit_account | VARCHAR(20) | TK Nợ |
| credit_account | VARCHAR(20) | TK Có |
| payment_method | VARCHAR(20) NULL | Phân biệt phương thức TT |
| amount_formula | VARCHAR(255) | Công thức lấy số tiền từ payload |

---

## III. BẢNG ÁNH XẠ SỰ KIỆN ĐẦY ĐỦ (v1.1.3)

| Event Code | Nợ (Dr) | Có (Cr) | Ghi chú |
|-----------|---------|---------|---------|
| **=== BÁN HÀNG THƯƠNG MẠI ===** | | | |
| SALE_CASH | 111 | 5111 | Bán hàng TM tiền mặt |
| SALE_BANK | 112 | 5111 | Bán hàng TM chuyển khoản |
| SALE_CREDIT | 131 | 5111 | Bán hàng TM công nợ |
| SALE_COST_OF_GOODS | 632 | 156 | Giá vốn hàng bán |
| SALE_RETURN_CASH | 5111 | 111 | Trả hàng TM — hoàn TM |
| SALE_RETURN_CREDIT | 5111 | 131 | Trả hàng TM — giảm nợ |
| **=== BÁN HÀNG DỊCH VỤ (MỚI) ===** | | | |
| SALE_SERVICE_CASH | 111 | **5113** | Bán dịch vụ tiền mặt |
| SALE_SERVICE_BANK | 112 | **5113** | Bán dịch vụ CK |
| SALE_SERVICE_CREDIT | 131 | **5113** | Bán dịch vụ công nợ |
| SALE_SERVICE_RETURN | **5113** | 131/111 | Trả dịch vụ |
| **=== MUA HÀNG ===** | | | |
| PURCHASE_CASH | 156 | 111 | Mua hàng TM |
| PURCHASE_BANK | 156 | 112 | Mua hàng CK |
| PURCHASE_CREDIT | 156 | 331 | Mua hàng công nợ |
| PURCHASE_VAT_INPUT | 1331 | 331 | Thuế GTGT đầu vào |
| PURCHASE_RETURN | 331 | 156 | Trả hàng mua |
| **=== PHÍ VC MUA HÀNG (MỚI) ===** | | | |
| PURCHASE_SHIPPING_INTO_STOCK | **156** | 331/111/112 | Phí VC cộng vào giá nhập kho |
| PURCHASE_SHIPPING_EXPENSE | **6411** | 331/111/112 | Phí VC vào chi phí phân phối |
| **=== THU / CHI QUỸ ===** | | | |
| CASH_RECEIPT_CUSTOMER_CASH | 111 | 131 | Thu tiền KH — TM |
| CASH_RECEIPT_CUSTOMER_BANK | 112 | 131 | Thu tiền KH — CK |
| CASH_PAYMENT_SUPPLIER_CASH | 331 | 111 | Chi NCC — TM |
| CASH_PAYMENT_SUPPLIER_BANK | 331 | 112 | Chi NCC — CK |
| **COD_RECEIVED_INTERNAL** | **111** | **131** | **MỚI — COD NV nội bộ nộp quỹ** |
| **=== LƯƠNG ===** | | | |
| PAYROLL_POST_SALES | 641 | 334 | Lương NVBH |
| PAYROLL_POST_ADMIN | 642 | 334 | Lương NVHC |
| PAYROLL_POST_LABOR | 622 | 334 | Lương CN trực tiếp |
| **PAYROLL_DELIVERY_ALLOW** | **6422** | **334** | **MỚI — Phụ cấp giao vận** |
| **PAYROLL_SERVICE_COMM** | **641** | **334** | **MỚI — Hoa hồng KT dịch vụ** |
| PAYROLL_SI_EMPLOYER | 641 | 3383 | BHXH phần CT |
| PAYROLL_TNCN | 334 | 3335 | Thuế TNCN khấu trừ |
| SALARY_PAYMENT_CASH | 334 | 111 | Chi lương TM |
| SALARY_PAYMENT_BANK | 334 | 112 | Chi lương CK |
| **=== VẬN CHUYỂN ===** | | | |
| SHIPPING_COST_CREDIT | 6411 | 331 | Phí VC bên ngoài — nợ |
| SHIPPING_COST_CASH | 6411 | 111 | Phí VC bên ngoài — TM |
| SHIPPING_COST_BANK | 6411 | 112 | Phí VC bên ngoài — CK |
| **=== KHO ===** | | | |
| STOCK_ISSUE_CONFIRMED | 632 | 156 | Xuất kho — giá vốn |
| STOCK_RECEIPT_CONFIRMED | 156 | 331/111 | Nhập kho mua |
| STOCK_ADJUSTMENT_UP | 156 | 711 | Tăng kho sau kiểm kê |
| STOCK_ADJUSTMENT_DOWN | 632 | 156 | Giảm kho sau kiểm kê |

---

## IV. QUAN HỆ VỚI MODULE KHÁC

*(Không đổi cấu trúc từ v1.1.2)*

| Module | Quan hệ |
|--------|---------|
| SAL | SALE_* → journal bán hàng TM (5111) hoặc DV (5113) |
| PUR | PURCHASE_* → journal mua hàng; PURCHASE_SHIPPING_* → phí VC |
| FND | CASH_RECEIPT/PAYMENT_* → journal thu/chi quỹ |
| INV | STOCK_ISSUE/RECEIPT_CONFIRMED → journal kho + giá vốn |
| PRL | PAYROLL_* → journal lương (bao gồm phụ cấp giao vận + hoa hồng KT) |
| SHP | COD_RECEIVED_INTERNAL → journal thu COD nội bộ |
| ACC | `acc_general_ledger` là nguồn báo cáo tài chính |
