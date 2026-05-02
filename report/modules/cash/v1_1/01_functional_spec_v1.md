# MODULE QUỸ (CASH) — ĐẶC TẢ CHỨC NĂNG
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## MỤC LỤC

1. [Tổng quan module](#1-tổng-quan-module)
2. [Người dùng và vai trò](#2-người-dùng-và-vai-trò)
3. [Chức năng chi tiết](#3-chức-năng-chi-tiết)
4. [Quy trình nghiệp vụ](#4-quy-trình-nghiệp-vụ)
5. [Ràng buộc chức năng](#5-ràng-buộc-chức-năng)
6. [Phân tích quyền](#6-phân-tích-quyền)
7. [Màn hình giao diện](#7-màn-hình-giao-diện)

---

## 1. TỔNG QUAN MODULE

### 1.1 Mục tiêu

Module Quỹ quản lý toàn bộ dòng tiền thực tế của doanh nghiệp qua hai kênh: **tiền mặt (quỹ)** và **ngân hàng (tài khoản NH)**. Mọi thu chi tiền đều được ghi nhận tại đây, sinh bút toán kế toán tự động, và cập nhật số dư theo thời gian thực.

Module Quỹ là **trung tâm thanh toán** — nhận sự kiện từ module Bán hàng (phiếu thu KH), Mua hàng (phiếu chi NCC), Nhân sự (chi lương, tạm ứng), và Vận chuyển (phí VC), đồng thời cũng cho phép thu chi độc lập (thu khác, chi phí hoạt động).

### 1.2 Phạm vi

| Trong phạm vi | Ngoài phạm vi |
|---------------|---------------|
| Phiếu thu tiền mặt / ngân hàng | Internet banking / chuyển tiền trực tiếp |
| Phiếu chi tiền mặt / ngân hàng | Ví điện tử (Momo, ZaloPay) |
| Sổ quỹ tiền mặt | Đầu tư tài chính |
| Sổ ngân hàng | Vay vốn, tín dụng |
| Tạm ứng nhân viên | Thanh toán LC, tín dụng thư |
| Đối chiếu ngân hàng | |
| Báo cáo dòng tiền | |

### 1.3 Quan hệ với các module khác

```
CASH MODULE
    │
    ├── ← BÁN HÀNG: Customer receipt → cash_receipt (phiếu thu tiền từ KH)
    ├── ← MUA HÀNG: Supplier payment → cash_payment (phiếu chi trả NCC)
    ├── ← NHÂN SỰ: Payroll payment → cash_payment (chi lương)
    │              Advance → cash_payment (tạm ứng NV)
    ├── ← VẬN CHUYỂN: Phí VC → cash_payment
    │
    ├── → KẾ TOÁN: Mọi phiếu thu/chi sinh journal_voucher tự động
    │               (TK 111 tiền mặt, TK 112 ngân hàng)
    │
    └── Tự: Thu/chi thuần túy không từ module khác (thu lãi NH, chi VP phẩm...)
```

---

## 2. NGƯỜI DÙNG VÀ VAI TRÒ

| Vai trò | Chức năng được phép |
|---------|---------------------|
| **ACCOUNTANT** | Tạo phiếu thu/chi, xem sổ quỹ, đối chiếu ngân hàng |
| **BRANCH_MANAGER** | Duyệt phiếu thu/chi, xem báo cáo |
| **SALES_STAFF** | Tạo phiếu thu từ KH (qua module Sales) |
| **PURCHASE_STAFF** | Tạo phiếu chi cho NCC (qua module Purchase) |
| **CASHIER** (vai trò mới) | Thủ quỹ: ghi nhận thu chi tiền mặt hàng ngày |
| **SYSTEM_ADMIN** | Toàn quyền, cấu hình quỹ/tài khoản NH |
| **VIEWER** | Chỉ xem báo cáo quỹ được phép |

---

## 3. CHỨC NĂNG CHI TIẾT

### 3.1 Quản lý Quỹ tiền mặt (Cash Fund)

**Mô tả:** Một chi nhánh có thể có một hoặc nhiều quỹ tiền mặt (VD: quỹ chính, quỹ phụ, két tiền tại quầy).

**Chức năng:**
- Tạo/sửa quỹ tiền mặt, gắn tài khoản kế toán (TK 111x)
- Xem số dư hiện tại của từng quỹ
- Xem số dư tổng hợp tất cả quỹ
- Chuyển tiền giữa quỹ (inter-fund transfer)

---

### 3.2 Phiếu thu (Cash Receipt)

**Mô tả:** Ghi nhận mọi khoản tiền vào — từ khách hàng, từ các nguồn khác, từ ngân hàng.

**Loại thu:**
- `1` — Thu từ khách hàng (liên kết sales_invoice)
- `2` — Thu nợ cũ (không theo HĐ cụ thể)
- `3` — Thu lãi tiền gửi ngân hàng
- `4` — Thu nhập khác (tiền thuê, thanh lý tài sản...)
- `5` — Thu nội bộ (chuyển quỹ vào)
- `6` — Nhận tạm ứng hoàn lại

**Chức năng:**
- Tạo phiếu thu, chọn loại quỹ (tiền mặt / ngân hàng)
- Liên kết với chứng từ gốc (HĐ bán, phiếu thu KH...)
- Chọn tài khoản kế toán đối ứng
- Sinh bút toán tự động
- In phiếu thu

---

### 3.3 Phiếu chi (Cash Payment)

**Mô tả:** Ghi nhận mọi khoản tiền ra.

**Loại chi:**
- `1` — Thanh toán nhà cung cấp (liên kết purchase_invoice)
- `2` — Chi phí hoạt động (điện nước, VP phẩm...)
- `3` — Chi lương nhân viên
- `4` — Tạm ứng nhân viên
- `5` — Chi nội bộ (chuyển quỹ ra)
- `6` — Hoàn tiền khách hàng
- `7` — Chi phí vận chuyển
- `8` — Chi phí khác

**Chức năng:**
- Tạo phiếu chi, chọn loại quỹ
- Liên kết với chứng từ gốc (HĐ mua, phiếu lương...)
- Chọn tài khoản kế toán đối ứng
- Sinh bút toán tự động
- In phiếu chi

---

### 3.4 Tạm ứng nhân viên (Employee Advance)

**Mô tả:** Quản lý tiền tạm ứng cho nhân viên đi công tác hoặc mua hàng thay công ty.

**Chức năng:**
- Tạo phiếu tạm ứng: chọn nhân viên, số tiền, mục đích
- Theo dõi trạng thái: Đã tạm ứng / Đã hoàn ứng / Còn nợ
- Quyết toán tạm ứng: hoàn lại hoặc trừ vào lương
- Xem công nợ tạm ứng theo nhân viên
- Hạch toán: Nợ 141 (Tạm ứng) / Có 111 (khi cho ứng)
- Hạch toán: Nợ chi phí / Có 141 (khi quyết toán)

---

### 3.5 Sổ quỹ và Sổ ngân hàng

**Chức năng:**
- Xem sổ tiền mặt: liệt kê thu chi theo ngày, số dư đầu/cuối ngày
- Xem sổ ngân hàng: phát sinh và số dư từng tài khoản NH
- Lọc theo kỳ, theo quỹ/tài khoản NH
- In sổ quỹ

---

### 3.6 Đối chiếu ngân hàng (Bank Reconciliation)

**Mô tả:** Đối chiếu sao kê ngân hàng với số liệu trên hệ thống.

**Chức năng:**
- Import sao kê ngân hàng (CSV, Excel, hoặc kết nối Open Banking API)
- Tự động khớp các giao dịch theo số tiền + ngày
- Người dùng xử lý các giao dịch chưa khớp:
  - Tạo phiếu thu/chi mới cho khoản chưa có trong hệ thống
  - Đánh dấu đã đối chiếu
- Xác nhận đối chiếu, ghi nhận số dư chênh lệch

---

### 3.7 Số dư quỹ theo kỳ

**Chức năng:**
- Tự động cập nhật số dư quỹ / tài khoản NH khi có thu chi
- Xem số dư đầu kỳ, phát sinh trong kỳ, số dư cuối kỳ
- Khai báo số dư đầu kỳ (khi bắt đầu dùng phần mềm)
- Đóng kỳ quỹ: khóa không cho sửa phiếu thu chi của kỳ cũ

---

### 3.8 Báo cáo quỹ

| Báo cáo | Mô tả |
|---------|-------|
| Sổ tiền mặt | Thu, chi, tồn theo ngày, theo quỹ |
| Sổ ngân hàng | Phát sinh và số dư từng TK NH |
| Tổng hợp thu chi | Thu chi tất cả quỹ theo kỳ |
| Báo cáo dòng tiền | Thu từ đâu, chi cho gì |
| Tạm ứng nhân viên | Danh sách NV còn tạm ứng chưa quyết toán |
| Dự báo dòng tiền | Ước tính thu (từ CN phải thu) và chi (đến hạn thanh toán NCC) |

---

## 4. QUY TRÌNH NGHIỆP VỤ

### 4.1 Luồng phiếu thu từ bán hàng

```
[SALES] Xác nhận HĐ bán, phương thức = tiền mặt
        │
        ▼
[Hệ thống] Tự tạo cash_receipt (receipt_type = 1)
        │
        ▼
[ACCOUNTANT / Hệ thống] Hạch toán: Nợ 111 / Có 511
        │
        ▼
[Hệ thống] Cập nhật fund_balance (TM tăng)
```

### 4.2 Luồng phiếu thu độc lập

```
[ACCOUNTANT] Tạo phiếu thu thủ công (thu khác)
        │   Chọn loại thu, tài khoản đối ứng
        ▼
[BRANCH_MANAGER] Duyệt (nếu vượt threshold)
        │
        ▼
[Hệ thống] Sinh journal_voucher: Nợ 111/112 / Có TK đối ứng
           Cập nhật fund_balance
```

### 4.3 Luồng tạm ứng nhân viên

```
[NV] Yêu cầu tạm ứng
        │
        ▼
[MANAGER] Duyệt tạm ứng
        │
        ▼
[ACCOUNTANT] Tạo phiếu chi tạm ứng
        │
        ▼
[Hệ thống] Bút toán: Nợ 141 / Có 111
           Cập nhật employee_advance.status = Đã ứng
        │
        ▼
[NV] Quyết toán tạm ứng (sau công tác/mua hàng)
        │
        ▼
[Hệ thống] Bút toán: Nợ chi phí (6421/...) / Có 141
           Nếu còn dư: thu lại hoặc trừ lương
```

### 4.4 Luồng đối chiếu ngân hàng

```
[ACCOUNTANT] Import sao kê ngân hàng
        │
        ▼
[Hệ thống] Tự động khớp giao dịch
        │
        ▼
[ACCOUNTANT] Xử lý giao dịch chưa khớp
        │   - Tạo phiếu thu/chi mới
        │   - Hoặc đánh dấu bỏ qua (chênh lệch được chấp nhận)
        ▼
[ACCOUNTANT] Xác nhận đối chiếu
        │
        ▼
[Hệ thống] Ghi nhận bank_reconciliation.status = Đã đối chiếu
```

---

## 5. RÀNG BUỘC CHỨC NĂNG

| Ràng buộc | Mô tả |
|-----------|-------|
| Số dư quỹ không âm | Không cho chi nếu số dư quỹ < số tiền chi (cảnh báo hoặc chặn) |
| Phiếu đã hạch toán | Không sửa phiếu đã is_posted = 1 |
| Phiếu đã đối chiếu NH | Không sửa phiếu đã đánh dấu reconciled |
| Số tiền | Phải > 0 |
| Loại quỹ vs tài khoản KT | Quỹ TM → TK 111x; Tài khoản NH → TK 112x |
| Quyết toán tạm ứng | Tổng chi phí quyết toán ≤ số tiền tạm ứng + tolerance |
| Kỳ đã đóng | Không tạo/sửa phiếu thuộc kỳ đã đóng |

---

## 6. PHÂN TÍCH QUYỀN

```
cash.cash_receipt.view
cash.cash_receipt.create
cash.cash_receipt.edit
cash.cash_receipt.delete
cash.cash_receipt.approve
cash.cash_payment.view
cash.cash_payment.create
cash.cash_payment.edit
cash.cash_payment.delete
cash.cash_payment.approve
cash.employee_advance.view
cash.employee_advance.create
cash.employee_advance.approve
cash.employee_advance.settle
cash.bank_reconciliation.view
cash.bank_reconciliation.manage
cash.fund_balance.view
cash.period_close.manage
cash.report.view
cash.report.export
```

### Ma trận quyền

| Resource | Action | ACCOUNTANT | CASHIER | MANAGER | SALES | PURCHASE |
|----------|--------|:----------:|:-------:|:-------:|:-----:|:--------:|
| cash_receipt | create | ✓ | ✓ | ✓ | ✓* | — |
| cash_receipt | approve | ✓ | — | ✓ | — | — |
| cash_payment | create | ✓ | ✓ | ✓ | — | ✓* |
| cash_payment | approve | ✓ | — | ✓ | — | — |
| employee_advance | create | ✓ | — | ✓ | — | — |
| employee_advance | approve | — | — | ✓ | — | — |
| bank_reconciliation | manage | ✓ | — | ✓ | — | — |
| period_close | manage | ✓ | — | ✓ | — | — |
| report | view | ✓ | — | ✓ | — | — |

*Chỉ tạo phiếu từ module của mình (sales/purchase), không tạo phiếu độc lập

---

## 7. MÀN HÌNH GIAO DIỆN

| Màn hình | Mô tả |
|----------|-------|
| `/cash/receipts` | Danh sách phiếu thu |
| `/cash/receipts/new` | Tạo phiếu thu |
| `/cash/payments` | Danh sách phiếu chi |
| `/cash/payments/new` | Tạo phiếu chi |
| `/cash/advances` | Tạm ứng nhân viên |
| `/cash/fund-book` | Sổ quỹ tiền mặt |
| `/cash/bank-book` | Sổ ngân hàng |
| `/cash/reconciliation` | Đối chiếu ngân hàng |
| `/cash/balances` | Số dư quỹ tổng hợp |
| `/cash/reports` | Báo cáo dòng tiền |
