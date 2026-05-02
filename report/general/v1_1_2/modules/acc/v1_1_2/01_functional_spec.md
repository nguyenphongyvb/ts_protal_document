# MODULE ACC — ĐẶC TẢ CHỨC NĂNG (Kế toán)
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** Phân cấp TK 4 cấp; acc_transaction_types; event_mappings phân biệt TM/nợ/CK

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Hệ thống tài khoản (Chart of Accounts)** | Danh mục tất cả tài khoản kế toán dùng để phân loại giao dịch theo TT200/2014 |
| **Tài khoản cấp 1** | Nhóm tài khoản lớn nhất (ví dụ: TK 1 — Tài sản ngắn hạn). Không ghi sổ trực tiếp |
| **Tài khoản cấp 2** | Tài khoản chi tiết hơn (ví dụ: TK 111 — Tiền mặt). Chuẩn TT200 |
| **Tài khoản cấp 3** | Tài khoản con của cấp 2 (ví dụ: TK 1561 — Hàng hóa). Chuẩn TT200 |
| **Tài khoản cấp 4** | Tài khoản chi tiết nhất; **doanh nghiệp tự định nghĩa** theo nhu cầu |
| **Bút toán (Journal Entry)** | Dòng Nợ hoặc Có trong một chứng từ kế toán; phải có tài khoản, số tiền và chiều |
| **Chứng từ kế toán (Journal Voucher)** | Tập hợp các bút toán cân bằng (tổng Nợ = tổng Có) |
| **Sổ cái (General Ledger)** | Tổng hợp số dư và phát sinh của từng tài khoản theo kỳ |
| **Ánh xạ sự kiện (Event Mapping)** | Quy tắc tự động: khi sự kiện X xảy ra → tạo bút toán Dr A, Cr B |
| **Nghiệp vụ thủ công (Manual Transaction)** | Bút toán nhập tay không đến từ luồng tự động; dùng cho các trường hợp ngoài ứng dụng |
| **Loại nghiệp vụ (Transaction Type)** | Template chứng từ thủ công với TK Nợ/Có mặc định (ví dụ: "Thu tiền khác") |
| **Kỳ kế toán (Fiscal Period)** | Tháng trong năm tài chính; sau khi đóng kỳ không được ghi sổ thêm |
| **Đóng kỳ** | Khóa kỳ kế toán khi đã đối chiếu xong; các kỳ đóng không cho phép sửa/thêm chứng từ |
| **Nghị định 99** | Nghị định số 99/2016/NĐ-CP — quy định về hệ thống tài khoản kế toán 4 cấp tại Việt Nam |

---

## II. TỔNG QUAN

Module ACC quản lý kế toán theo **TT200/2014**. Điểm mới v1.1.2:

1. **Phân cấp tài khoản 4 cấp** theo Nghị định 99: Cấp 4 do doanh nghiệp tự tạo
2. **acc_transaction_types**: Template nghiệp vụ thủ công cho các giao dịch ngoài luồng
3. **event_mappings**: Phân biệt rõ phương thức thanh toán (TM/Nợ/CK) để hạch toán đúng TK

---

## III. DANH SÁCH CHỨC NĂNG

### 3.1 Hệ thống tài khoản

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-COA-01 | Xem hệ thống tài khoản | Cây 4 cấp, phân loại theo type |
| ACC-COA-02 | Tạo tài khoản cấp 4 | Tạo TK chi tiết tùy chỉnh dưới TK cấp 3 |
| ACC-COA-03 | Nhập số dư đầu kỳ | `acc_opening_balances` theo kỳ kế toán |
| ACC-COA-04 | Xem số dư tài khoản | Đầu kỳ + phát sinh + cuối kỳ |

### 3.2 Bút toán kế toán

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-JV-01 | Tạo chứng từ thủ công | Chọn loại nghiệp vụ → điền thông tin → ghi sổ |
| ACC-JV-02 | Ghi sổ chứng từ | Kiểm tra Dr = Cr, cập nhật sổ cái |
| ACC-JV-03 | Hủy chứng từ | Tạo bút toán đảo (reversal voucher) |
| ACC-JV-04 | Xem lịch sử chứng từ | Theo tài khoản / kỳ / nguồn / loại |

### 3.3 Loại nghiệp vụ thủ công *(MỚI)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-TT-01 | Quản lý loại nghiệp vụ | CRUD `acc_transaction_types` |
| ACC-TT-02 | Cấu hình tài khoản | `acc_transaction_type_accounts` — TK mặc định cho từng loại |
| ACC-TT-03 | Tạo chứng từ từ mẫu | Chọn loại nghiệp vụ → prefill TK Nợ/Có |

### 3.4 Sổ cái

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-GL-01 | Xem sổ cái | Theo tài khoản + kỳ |
| ACC-GL-02 | Cân đối kế toán | Bảng tổng hợp số dư |
| ACC-GL-03 | Đối chiếu phân hệ | So sánh AR/AP/Kho với sổ cái |

### 3.5 Báo cáo tài chính

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-RPT-01 | Bảng CĐKT | Tài sản / Nguồn vốn tại thời điểm |
| ACC-RPT-02 | Báo cáo KQKD | Doanh thu / Chi phí / Lợi nhuận |
| ACC-RPT-03 | LCTT | Dòng tiền HĐ/ĐT/TC |
| ACC-RPT-04 | Bảng CĐPS | Tổng phát sinh Nợ/Có theo TK |
| ACC-RPT-05 | Nhật ký chứng từ | Liệt kê theo ngày |

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Phân cấp tài khoản 4 cấp (Nghị định 99)

```
Cấp 1:  1, 2, 3, 4, 5, 6, 7, 8, 9        — Loại TK tổng hợp; KHÔNG ghi sổ
Cấp 2:  11, 12, 13..., 111, 112, 131...   — TK tổng hợp TT200; KHÔNG ghi sổ
Cấp 3:  1111, 1112..., 1561, 1562...      — TK chi tiết TT200; CÓ THỂ ghi sổ
Cấp 4:  15611xx, 13100x...                — Doanh nghiệp tự tạo; GHI SỔ
```

**Quy tắc:**
- Chỉ tài khoản `is_detail_account = 1` mới được ghi vào bút toán
- Cấp 1–3: chuẩn TT200, không được sửa tên/số
- Cấp 4: doanh nghiệp tự tạo (`is_customizable = 1`); phải có parent là TK cấp 3
- Khi query phát sinh: tổng hợp từ cấp dưới lên trên (cấp 4 → 3 → 2 → 1)

**Ví dụ:**
```
156   (cấp 2) — Hàng hóa
  └── 1561 (cấp 3) — Hàng hóa [TT200]
        ├── 1561001 (cấp 4) — Sản phẩm A [doanh nghiệp tạo]
        └── 1561002 (cấp 4) — Sản phẩm B [doanh nghiệp tạo]
```

### 4.2 Loại nghiệp vụ thủ công

- `acc_transaction_types`: Danh mục các loại nghiệp vụ cần nhập thủ công
  - Ví dụ: "Thu tiền khác", "Chi phí văn phòng", "Điều chỉnh kho nội bộ"
- `acc_transaction_type_accounts`: TK Nợ/Có mặc định cho từng loại
  - Một loại có thể có nhiều cặp TK (nhiều dòng bút toán)
- Khi nhập thủ công: chọn loại → hệ thống prefill TK → kế toán kiểm tra → ghi sổ

### 4.3 Ánh xạ sự kiện — Phân biệt phương thức thanh toán

```
Sự kiện bán hàng (phân biệt):
  SALE_CASH          → Dr 111 (Tiền mặt)    Cr 511 (Doanh thu)
  SALE_BANK          → Dr 112 (TK ngân hàng) Cr 511 (Doanh thu)
  SALE_CREDIT        → Dr 131 (Phải thu KH)  Cr 511 (Doanh thu)

Sự kiện mua hàng (phân biệt):
  PURCHASE_CASH      → Dr 156 (Hàng hóa)    Cr 111 (Tiền mặt)
  PURCHASE_BANK      → Dr 156 (Hàng hóa)    Cr 112 (TK ngân hàng)
  PURCHASE_CREDIT    → Dr 156 (Hàng hóa)    Cr 331 (Phải trả NCC)
```

**Cơ chế xác định sự kiện:**
- Khi post hóa đơn bán: đọc `payment_method` của đơn hàng
  - `payment_method = 'cash'` → phát sự kiện `SALE_CASH`
  - `payment_method = 'bank'` → phát sự kiện `SALE_BANK`
  - `payment_method = 'credit'` → phát sự kiện `SALE_CREDIT`
- Tương tự cho hóa đơn mua

### 4.4 Ràng buộc chứng từ

- Mỗi chứng từ phải cân bằng: `SUM(debit_amount) = SUM(credit_amount)`
- Chứng từ đã ghi sổ không sửa được — tạo chứng từ đảo
- Không ghi sổ vào kỳ đã đóng
- Chứng từ tự động (từ BUS) có `source_document_type` và `source_document_id` liên kết nguồn

---

## V. PHÂN QUYỀN MODULE ACC

| Action | Permission code |
|--------|----------------|
| Xem sổ cái | `acc.general_ledger.view` |
| Tạo chứng từ thủ công | `acc.journal_voucher.create` |
| Ghi sổ chứng từ | `acc.journal_voucher.approve` |
| Hủy chứng từ | `acc.journal_voucher.delete` |
| Nhập số dư đầu kỳ | `acc.opening_balance.create` |
| Quản lý loại nghiệp vụ | `acc.transaction_type.manage` |
| Tạo TK cấp 4 | `acc.chart_of_accounts.create` |
| Xem báo cáo TC | `acc.report.view` |
| Xuất báo cáo TC | `acc.report.export` |
| Quản lý ánh xạ sự kiện | `acc.event_mapping.update` |
| Đóng kỳ kế toán | `acc.fiscal_period.close` |
