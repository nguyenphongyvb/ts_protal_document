# MODULE BÁN HÀNG (SALES) — ĐẶC TẢ CHỨC NĂNG
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026  
**Tham khảo:** software_report_v3.md, database_report_v3.md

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

Module Bán hàng quản lý toàn bộ vòng đời của một giao dịch bán: từ đơn đặt hàng của khách → lập hóa đơn → xuất kho → thu tiền → theo dõi công nợ phải thu. Module là **nguồn kích hoạt** cho module Kho (xuất kho tự động), module Kế toán (bút toán tự động), module Vận chuyển (tạo đơn giao hàng), và module Quỹ (thu tiền).

### 1.2 Phạm vi

| Trong phạm vi | Ngoài phạm vi |
|---------------|---------------|
| Đặt hàng bán (Sales Order) | Báo giá (Quotation) |
| Hóa đơn bán hàng | Hợp đồng bán hàng |
| Trả hàng bán | Thương mại điện tử trực tiếp |
| Công nợ phải thu | CRM nâng cao |
| Thu tiền từ khách hàng | Loyalty points |
| Phiếu giao hàng (liên kết Shipping) | |
| Báo cáo bán hàng | |

### 1.3 Quan hệ với các module khác

```
SALES
    │
    ├── → KHO HÀNG: Xác nhận sales_invoice → tự tạo stock_issue → giảm tồn kho
    │
    ├── → KẾ TOÁN: Sinh journal_voucher khi xác nhận hóa đơn bán
    │               (Nợ 131/111/112 / Có 511 — doanh thu)
    │               (Nợ 632 / Có 156 — giá vốn)
    │
    ├── → QUỸ: Thu tiền từ KH → sinh cash_receipt → cập nhật fund_balance
    │
    ├── → SHIPPING: Tạo đơn vận chuyển từ sales_order hoặc sales_invoice
    │
    └── → DANH MỤC: Sử dụng partners (KH), products, warehouses, payment_terms
```

---

## 2. NGƯỜI DÙNG VÀ VAI TRÒ

| Vai trò | Chức năng được phép |
|---------|---------------------|
| **SALES_STAFF** | Tạo đơn hàng, tạo hóa đơn bán, thu tiền KH, xem công nợ |
| **BRANCH_MANAGER** | Duyệt hóa đơn, xem tất cả, điều chỉnh chiết khấu |
| **ACCOUNTANT** | Xem hóa đơn, duyệt bút toán, xem công nợ, tạo phiếu thu |
| **WAREHOUSE_STAFF** | Xác nhận phiếu xuất kho từ bán hàng |
| **SYSTEM_ADMIN** | Toàn quyền |
| **VIEWER** | Chỉ xem báo cáo bán hàng được phép |

---

## 3. CHỨC NĂNG CHI TIẾT

### 3.1 Đặt hàng bán (Sales Order)

**Mô tả:** Ghi nhận đơn hàng từ khách trước khi xuất hóa đơn chính thức. Đơn hàng không trực tiếp ảnh hưởng tới kho hay kế toán, nhưng có thể giữ chỗ tồn kho (`reserved`).

**Chức năng:**
- Chọn khách hàng, nhân viên bán hàng, kho xuất hàng
- Thêm dòng hàng: sản phẩm, số lượng, đơn vị, giá bán (tự gợi ý từ bảng giá)
- Chiết khấu theo dòng và tổng đơn hàng
- Thuế VAT theo từng dòng
- Thông tin giao hàng: địa chỉ, ngày dự kiến
- Ghi chú nội bộ, ghi chú cho khách
- Theo dõi trạng thái: Mới → Xác nhận → Đang giao → Hoàn thành / Hủy
- Chuyển đơn hàng sang hóa đơn (toàn bộ hoặc từng phần)
- Tạo đơn vận chuyển từ đơn hàng (liên kết module Shipping)
- In xác nhận đơn hàng gửi khách

**Trạng thái đơn hàng:**

| Status | Tên | Hành động cho phép |
|--------|-----|--------------------|
| 1 | Mới | Sửa, Xóa, Xác nhận, Hủy |
| 2 | Xác nhận | Tạo hóa đơn, Tạo vận chuyển, Hủy |
| 3 | Đang giao | Theo dõi giao hàng |
| 4 | Hoàn thành | Xem, In |
| 5 | Hủy | Xem |

---

### 3.2 Hóa đơn bán hàng (Sales Invoice)

**Mô tả:** Chứng từ bán hàng chính thức. Khi xác nhận: tự động xuất kho, sinh bút toán kế toán, tạo công nợ (nếu thanh toán chịu).

**Chức năng:**
- Tạo từ đơn hàng (import dòng hàng) hoặc tạo trực tiếp
- Thông tin hóa đơn GTGT: số hóa đơn, ký hiệu, ngày xuất
- Phương thức thanh toán: tiền mặt / chuyển khoản / ghi nợ KH
- Điều khoản thanh toán và ngày đến hạn
- Chiết khấu theo dòng và tổng hóa đơn
- Thuế VAT theo từng dòng hàng (0%, 5%, 8%, 10%)
- Theo dõi `amount_paid` và `amount_remaining`
- Thu tiền ngay trên hóa đơn (shortcut)
- In hóa đơn bán hàng, hóa đơn GTGT

**Trạng thái hóa đơn:**

| Status | Tên | Ý nghĩa |
|--------|-----|---------|
| 1 | Nháp | Chưa xác nhận |
| 2 | Đã xuất | Đã xuất kho, đã bút toán, chờ thanh toán |
| 3 | TT một phần | Đã nhận tiền một phần |
| 4 | Đã thanh toán đủ | Công nợ = 0 |
| 5 | Hủy | Đã đảo bút toán, nhập kho hoàn |

---

### 3.3 Trả hàng bán (Sales Return)

**Mô tả:** Xử lý khi khách hàng trả lại hàng đã mua.

**Chức năng:**
- Tham chiếu hóa đơn gốc
- Chọn phương thức xử lý: hoàn tiền mặt / trừ công nợ KH / đổi hàng
- Tự động nhập kho số lượng trả lại
- Đảo bút toán doanh thu và giá vốn
- Cập nhật `customer_receivables` (giảm nợ KH)

---

### 3.4 Công nợ khách hàng (Customer Receivables)

**Mô tả:** Theo dõi số tiền khách hàng còn nợ theo từng hóa đơn.

**Chức năng:**
- Sổ công nợ phải thu: danh sách KH + từng hóa đơn còn nợ
- Tuổi nợ (Aging): Chưa đến hạn / 1-30 / 31-60 / 61-90 / >90 ngày
- Cảnh báo vượt hạn mức tín dụng (`credit_limit`)
- Cảnh báo công nợ quá hạn (`due_date < today`)
- Xuất sao kê gửi khách hàng
- Nhắc nhở thanh toán tự động (email/SMS — mở rộng sau)

---

### 3.5 Thu tiền từ khách hàng (Customer Receipts)

**Mô tả:** Ghi nhận khoản tiền KH thanh toán, phân bổ vào các hóa đơn còn nợ.

**Chức năng:**
- Tạo phiếu thu: chọn KH, phương thức (tiền mặt / ngân hàng / thẻ)
- Phân bổ số tiền vào từng hóa đơn còn nợ
- Xử lý thu trước (advance receipt)
- Tự động cập nhật `amount_paid` / `amount_remaining` trên hóa đơn
- Sinh bút toán: Nợ 111/112 / Có 131
- Liên kết với module Quỹ: ghi nhận vào quỹ/ngân hàng

---

### 3.6 Báo cáo bán hàng

| Báo cáo | Mô tả |
|---------|-------|
| Doanh thu theo kỳ | Tổng doanh thu, chiết khấu, thuế, doanh thu thuần |
| Doanh thu theo sản phẩm | Sản phẩm bán chạy nhất, so sánh kỳ |
| Doanh thu theo khách hàng | KH đóng góp doanh thu lớn nhất |
| Doanh thu theo nhân viên | Hiệu quả bán hàng từng NVBH |
| Sổ công nợ phải thu | Danh sách nợ theo KH + tuổi nợ |
| Lịch sử đơn hàng | Trạng thái các đơn hàng theo ngày/KH |
| Phân tích lợi nhuận gộp | Doanh thu - Giá vốn theo SP / KH / kỳ |

---

## 4. QUY TRÌNH NGHIỆP VỤ

### 4.1 Luồng bán hàng đầy đủ (qua đơn hàng)

```
[SALES_STAFF] Tạo đơn hàng (sales_order)
        │
        ▼
[SALES_STAFF] Xác nhận đơn → reserved tăng trong warehouse_inventory
        │
        ▼
[SALES_STAFF] Tạo hóa đơn từ đơn hàng
        │
        ▼
[BRANCH_MANAGER] Duyệt hóa đơn (tuỳ cấu hình)
        │
        ▼
[Hệ thống] XÁC NHẬN hóa đơn → kích hoạt sự kiện:
    ├── Tạo stock_issue (xuất kho)
    │       └── Cập nhật warehouse_inventory (giảm quantity_on_hand, giảm reserved)
    ├── Tạo journal_voucher:
    │       ├── Nợ 131 / Có 511 (doanh thu — chịu)
    │       └── Nợ 632 / Có 156 (giá vốn)
    └── Tạo customer_receivables (nếu ghi nợ KH)
        │
        ▼
[SALES_STAFF / ACCOUNTANT] Tạo phiếu thu khi KH thanh toán
        │
        ▼
[Hệ thống] Phân bổ thanh toán → cập nhật customer_receivables
           Sinh bút toán: Nợ 111/112 / Có 131
```

### 4.2 Luồng bán hàng tiền mặt tại quầy

```
[SALES_STAFF] Tạo hóa đơn trực tiếp
        │   payment_method = tiền mặt
        ▼
[Hệ thống] XÁC NHẬN:
    ├── Tạo stock_issue (xuất kho)
    ├── Tạo cash_receipt → module Quỹ
    └── Bút toán: Nợ 111 / Có 511 + Nợ 632 / Có 156
    (KHÔNG tạo customer_receivables)
```

### 4.3 Luồng trả hàng bán

```
[SALES_STAFF] Tạo phiếu trả hàng (tham chiếu invoice)
        │
        ▼
[Hệ thống] XÁC NHẬN:
    ├── Tạo stock_receipt (nhập kho hoàn trả)
    ├── Cập nhật customer_receivables (giảm nợ)
    └── Đảo bút toán: Nợ 511 / Có 131 + Nợ 156 / Có 632
```

---

## 5. RÀNG BUỘC CHỨC NĂNG

### 5.1 Ràng buộc đơn hàng

| Ràng buộc | Mô tả |
|-----------|-------|
| Đơn hàng đã xác nhận | Không xóa được, chỉ hủy |
| Chuyển sang HĐ | Chỉ chuyển khi status ≥ 2 |
| Số lượng HĐ | Tổng số lượng chuyển sang HĐ ≤ số lượng đặt |
| Mã SO | Tự động, không trùng trong chi nhánh + năm |

### 5.2 Ràng buộc hóa đơn bán

| Ràng buộc | Mô tả |
|-----------|-------|
| Đã xác nhận | Không sửa số lượng / giá; chỉ được hủy |
| Khi hủy | Nhập kho hoàn + đảo bút toán + cập nhật receivables |
| Xuất kho | Không xuất quá tồn kho hiện có (kiểm tra trước khi xác nhận) |
| Số hóa đơn | Tự động, không trùng trong chi nhánh + năm |
| Giá bán | Không được thấp hơn giá vốn trừ khi được duyệt bởi Manager |

### 5.3 Ràng buộc thu tiền KH

| Ràng buộc | Mô tả |
|-----------|-------|
| Phân bổ | Tổng phân bổ ≤ amount của phiếu thu |
| Hạn mức tín dụng | Cảnh báo khi tổng nợ KH vượt `credit_limit` |
| Không thu âm | Số tiền phân bổ vào hóa đơn > 0 |

---

## 6. PHÂN TÍCH QUYỀN

### 6.1 Permission codes

```
sales.sales_order.view
sales.sales_order.create
sales.sales_order.edit
sales.sales_order.delete
sales.sales_order.approve
sales.sales_order.cancel
sales.sales_invoice.view
sales.sales_invoice.create
sales.sales_invoice.edit
sales.sales_invoice.approve
sales.sales_invoice.cancel
sales.sales_invoice.discount_override   -- Quyền điều chỉnh chiết khấu
sales.sales_return.view
sales.sales_return.create
sales.sales_return.approve
sales.customer_receivable.view
sales.customer_receipt.create
sales.customer_receipt.approve
sales.report.view
sales.report.export
```

### 6.2 Ma trận quyền

| Resource | Action | SALES_STAFF | BRANCH_MANAGER | ACCOUNTANT | WAREHOUSE | VIEWER |
|----------|--------|:-----------:|:--------------:|:----------:|:---------:|:------:|
| sales_order | view | ✓ | ✓ | ✓ | ✓ | ✓ |
| sales_order | create | ✓ | ✓ | — | — | — |
| sales_order | edit | ✓ | ✓ | — | — | — |
| sales_order | approve | ✓ | ✓ | — | — | — |
| sales_order | cancel | ✓ | ✓ | — | — | — |
| sales_invoice | view | ✓ | ✓ | ✓ | ✓ | ✓ |
| sales_invoice | create | ✓ | ✓ | — | — | — |
| sales_invoice | approve | — | ✓ | ✓ | — | — |
| sales_invoice | cancel | — | ✓ | — | — | — |
| sales_invoice | discount_override | — | ✓ | — | — | — |
| sales_return | create | ✓ | ✓ | — | — | — |
| sales_return | approve | — | ✓ | — | — | — |
| customer_receivable | view | ✓ | ✓ | ✓ | — | ✓ |
| customer_receipt | create | ✓ | ✓ | ✓ | — | — |
| customer_receipt | approve | — | ✓ | ✓ | — | — |
| report | view | ✓ | ✓ | ✓ | — | ✓ |

---

## 7. MÀN HÌNH GIAO DIỆN

| Màn hình | Mô tả |
|----------|-------|
| `/sales/orders` | Danh sách đơn hàng, lọc + tìm kiếm |
| `/sales/orders/new` | Form tạo đơn hàng mới |
| `/sales/orders/{id}` | Chi tiết đơn hàng, dòng hàng, lịch sử |
| `/sales/invoices` | Danh sách hóa đơn bán |
| `/sales/invoices/new` | Form tạo hóa đơn |
| `/sales/invoices/{id}` | Chi tiết hóa đơn, thanh toán |
| `/sales/returns` | Danh sách phiếu trả hàng |
| `/sales/returns/new` | Form tạo phiếu trả hàng |
| `/sales/receivables` | Sổ công nợ phải thu |
| `/sales/receipts` | Danh sách phiếu thu KH |
| `/sales/reports` | Tổng hợp báo cáo bán hàng |
