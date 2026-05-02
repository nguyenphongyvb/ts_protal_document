# MODULE MUA HÀNG (PURCHASE) — ĐẶC TẢ CHỨC NĂNG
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

Module Mua hàng quản lý toàn bộ vòng đời của một giao dịch mua: từ lập đơn đặt hàng gửi nhà cung cấp → nhận hàng và nhập kho → ghi nhận hóa đơn → thanh toán → theo dõi công nợ phải trả. Module là **nguồn kích hoạt** (event trigger) cho module Kho (nhập kho), module Kế toán (bút toán tự động), và module Quỹ (thanh toán).

### 1.2 Phạm vi

| Trong phạm vi | Ngoài phạm vi |
|---------------|---------------|
| Đặt hàng mua (PO) | Đề xuất mua hàng (Purchase Requisition) |
| Nhập kho từ mua hàng | Sản xuất / Gia công |
| Hóa đơn mua hàng | Hợp đồng mua hàng dài hạn |
| Trả hàng mua | Đấu thầu, chào giá |
| Công nợ phải trả NCC | Quản lý chuỗi cung ứng |
| Thanh toán NCC | Thanh toán LC, tín dụng thư |
| Báo cáo mua hàng | |

### 1.3 Quan hệ với các module khác

```
PURCHASE
    │
    ├── → KHO HÀNG: Xác nhận purchase_invoice → tự tạo stock_receipt → tăng tồn kho
    │
    ├── → KẾ TOÁN: Tự sinh journal_voucher khi xác nhận hóa đơn mua
    │               (Nợ 156 / Có 331 — mua chịu; Nợ 156 / Có 111 — mua tiền mặt)
    │
    ├── → QUỸ: Khi thanh toán NCC → sinh cash_payment → cập nhật fund_balance
    │
    └── → DANH MỤC: Sử dụng partners (NCC), products, warehouses, payment_terms
```

---

## 2. NGƯỜI DÙNG VÀ VAI TRÒ

| Vai trò | Chức năng được phép |
|---------|---------------------|
| **PURCHASE_STAFF** | Tạo PO, tạo hóa đơn mua, xem công nợ, tạo phiếu trả hàng |
| **BRANCH_MANAGER** | Duyệt PO, duyệt hóa đơn, xem tất cả báo cáo mua hàng |
| **ACCOUNTANT** | Xem hóa đơn, duyệt bút toán, xem công nợ, tạo phiếu chi NCC |
| **WAREHOUSE_STAFF** | Xác nhận phiếu nhập kho từ mua hàng |
| **SYSTEM_ADMIN** | Toàn quyền |
| **VIEWER** | Chỉ xem báo cáo mua hàng được phép |

---

## 3. CHỨC NĂNG CHI TIẾT

### 3.1 Quản lý Đặt hàng mua (Purchase Order — PO)

**Mô tả:** Lập và theo dõi đơn đặt hàng gửi nhà cung cấp. PO là chứng từ pháp lý thể hiện cam kết mua hàng trước khi nhận hàng thực tế.

**Chức năng:**
- Tạo mới PO: chọn nhà cung cấp, kho nhận, điều khoản thanh toán, ngày dự kiến nhận
- Thêm dòng hàng: sản phẩm, số lượng, đơn vị tính, đơn giá mua, thuế VAT đầu vào
- Chiết khấu theo dòng hàng
- Lưu nháp (Mới) → Gửi NCC → NCC xác nhận → Nhận hàng → Hoàn thành
- Tìm kiếm, lọc PO theo: ngày, NCC, trạng thái, kho
- In PO ra PDF gửi NCC
- Theo dõi tiến độ nhận hàng: số lượng đã nhận so với đặt
- Hủy PO (có ghi chú lý do)
- Chuyển PO thành hóa đơn mua

**Trạng thái PO:**

| Status | Tên | Hành động cho phép |
|--------|-----|--------------------|
| 1 | Mới (Draft) | Sửa, Xóa, Gửi NCC, Hủy |
| 2 | Đã gửi NCC | Sửa giới hạn, NCC xác nhận, Hủy |
| 3 | NCC xác nhận | Nhận hàng, Hủy |
| 4 | Đang nhận hàng | Nhận thêm, Tạo hóa đơn |
| 5 | Hoàn thành | Xem, In |
| 6 | Hủy | Xem |

---

### 3.2 Hóa đơn mua hàng (Purchase Invoice)

**Mô tả:** Chứng từ ghi nhận khoản mua hàng chính thức khi nhận được hàng và hóa đơn từ NCC. Xác nhận hóa đơn kích hoạt nhập kho và bút toán kế toán.

**Chức năng:**
- Tạo từ PO (import dòng hàng từ PO chưa nhận đủ)
- Tạo trực tiếp không qua PO
- Nhập thông tin hóa đơn NCC: số hóa đơn, ngày, ký hiệu
- Chọn phương thức thanh toán: tiền mặt / chuyển khoản / ghi nợ NCC
- Điều khoản thanh toán và ngày đến hạn
- Chiết khấu đầu vào theo dòng và tổng hóa đơn
- Thuế VAT đầu vào per dòng (0%, 5%, 8%, 10%)
- Xem trạng thái thanh toán: đã trả / còn nợ
- In hóa đơn mua hàng

**Trạng thái hóa đơn:**

| Status | Tên | Ý nghĩa |
|--------|-----|---------|
| 1 | Nháp | Chưa xác nhận, chưa vào kho |
| 2 | Đã xác nhận | Đã nhập kho, đã tạo bút toán, đang nợ NCC |
| 3 | Thanh toán một phần | Đã trả một phần |
| 4 | Đã thanh toán đủ | Công nợ = 0 |
| 5 | Hủy | Đã đảo bút toán, xuất kho hoàn |

---

### 3.3 Trả hàng mua (Purchase Return)

**Mô tả:** Gửi trả hàng cho NCC do hàng lỗi, sai quy cách, dư thừa.

**Chức năng:**
- Tham chiếu hóa đơn mua gốc
- Chọn sản phẩm và số lượng trả
- Phương thức hoàn: hoàn tiền mặt / hoàn chuyển khoản / trừ vào công nợ NCC
- Tự động xuất kho số lượng trả
- Đảo bút toán kế toán (Nợ 331 / Có 156)
- Cập nhật `supplier_payables` (giảm nợ NCC)

---

### 3.4 Công nợ nhà cung cấp (Supplier Payables)

**Mô tả:** Theo dõi số tiền công ty còn nợ nhà cung cấp theo từng hóa đơn.

**Chức năng:**
- Sổ công nợ phải trả: danh sách NCC + từng hóa đơn còn nợ
- Tuổi nợ (Aging): 0–30 / 31–60 / 61–90 / >90 ngày
- Cảnh báo đến hạn thanh toán (due_date trong vòng 3 ngày / đã quá hạn)
- Đối chiếu công nợ: xuất sao kê xác nhận với NCC
- Thanh toán từ sổ công nợ (shortcut tạo phiếu chi)

---

### 3.5 Thanh toán nhà cung cấp (Supplier Payment)

**Mô tả:** Ghi nhận khoản tiền đã trả cho NCC, phân bổ vào các hóa đơn còn nợ.

**Chức năng:**
- Tạo phiếu chi: chọn NCC, phương thức (tiền mặt / ngân hàng), số tiền
- Phân bổ số tiền vào từng hóa đơn còn nợ
- Xử lý trường hợp thanh toán trước (advance payment)
- Tự động cập nhật `amount_paid` và `amount_remaining` trên hóa đơn
- Sinh bút toán: Nợ 331 / Có 111 hoặc 112
- Liên kết với module Quỹ: ghi nhận chi tiền từ quỹ/ngân hàng

---

### 3.6 Báo cáo mua hàng

| Báo cáo | Mô tả |
|---------|-------|
| Tổng hợp mua hàng theo kỳ | Tổng mua, chiết khấu, thuế, thực trả |
| Mua hàng theo nhà cung cấp | NCC cung cấp nhiều nhất, so sánh kỳ |
| Mua hàng theo sản phẩm | Sản phẩm mua nhiều nhất, giá trung bình |
| Tiến độ thực hiện PO | PO nào đã nhận đủ, chưa nhận, quá hạn |
| Sổ công nợ phải trả | Danh sách nợ + tuổi nợ theo NCC |
| Lịch sử giá mua | Giá mua từng sản phẩm theo NCC theo thời gian |
| Phân tích chênh lệch giá | So sánh giá đặt PO vs giá thực nhận |

---

## 4. QUY TRÌNH NGHIỆP VỤ

### 4.1 Luồng mua hàng đầy đủ

```
[PURCHASE_STAFF] Tạo PO
        │
        ▼
[PURCHASE_STAFF] Gửi NCC / NCC xác nhận
        │
        ▼
[PURCHASE_STAFF] Tạo hóa đơn mua từ PO
        │
        ▼
[BRANCH_MANAGER] Duyệt hóa đơn (tùy cấu hình)
        │
        ▼
[Hệ thống] XÁC NHẬN hóa đơn → kích hoạt sự kiện:
    ├── Tạo stock_receipt (nhập kho)
    │       └── Cập nhật warehouse_inventory + average_cost_price
    ├── Tạo journal_voucher
    │       └── Nợ 156 / Có 331 (chịu) hoặc Nợ 156 / Có 111/112 (tiền mặt/CK)
    └── Tạo supplier_payables (nếu ghi nợ NCC)
        │
        ▼
[WAREHOUSE_STAFF] Xác nhận phiếu nhập kho
        │
        ▼
[ACCOUNTANT/PURCHASE_STAFF] Tạo phiếu chi NCC
        │
        ▼
[Hệ thống] Cập nhật supplier_payables (giảm amount_remaining)
           Sinh bút toán: Nợ 331 / Có 111 hoặc 112
```

### 4.2 Luồng mua hàng tiền mặt (không qua PO)

```
[PURCHASE_STAFF] Tạo hóa đơn mua trực tiếp
        │   payment_method = tiền mặt
        ▼
[Hệ thống] XÁC NHẬN:
    ├── Tạo stock_receipt (nhập kho)
    ├── Tạo cash_payment (phiếu chi tiền mặt) → liên kết module Quỹ
    └── Tạo journal_voucher: Nợ 156 / Có 111
```

### 4.3 Luồng trả hàng mua

```
[PURCHASE_STAFF] Tạo phiếu trả hàng (tham chiếu invoice)
        │
        ▼
[Hệ thống] XÁC NHẬN:
    ├── Tạo stock_issue (xuất kho hoàn trả)
    ├── Cập nhật supplier_payables (giảm nợ)
    └── Đảo bút toán: Nợ 331 / Có 156
```

---

## 5. RÀNG BUỘC CHỨC NĂNG

### 5.1 Ràng buộc PO

| Ràng buộc | Mô tả |
|-----------|-------|
| PO đã gửi NCC | Chỉ sửa được ghi chú và ngày dự kiến nhận |
| PO đã nhận hàng | Không hủy được, phải tạo phiếu trả hàng |
| Số lượng nhận | Không được nhận vượt quá số lượng đặt (cảnh báo hoặc chặn theo cấu hình) |
| Mã PO | Tự động, không trùng trong chi nhánh + năm tài chính |

### 5.2 Ràng buộc hóa đơn mua

| Ràng buộc | Mô tả |
|-----------|-------|
| Đã xác nhận | Không sửa số lượng / đơn giá; chỉ được hủy |
| Khi hủy | Phải đảo phiếu nhập kho (nếu đã nhập), đảo bút toán |
| Số hóa đơn NCC | Phải nhập khi xác nhận; không được trùng trong cùng NCC |
| Tổng tiền | subtotal + tax_amount - discount_amount = total_amount |
| Thanh toán | amount_paid ≤ total_amount; amount_remaining = total_amount - amount_paid |

### 5.3 Ràng buộc thanh toán NCC

| Ràng buộc | Mô tả |
|-----------|-------|
| Số tiền phân bổ | Tổng phân bổ ≤ amount của phiếu chi |
| Không trả âm | Số tiền phân bổ vào từng hóa đơn > 0 |
| Hóa đơn đã đủ | Không phân bổ thêm vào hóa đơn đã `status = 4` |

### 5.4 Ràng buộc dữ liệu

- `unit_price` ≥ 0; `quantity` > 0
- `tax_rate` ∈ {0, 0.05, 0.08, 0.10}
- `supplier_id` phải có `partner_type = 2` (Nhà cung cấp)
- `warehouse_id` phải thuộc `branch_id` của hóa đơn

---

## 6. PHÂN TÍCH QUYỀN

### 6.1 Cấu trúc quyền

Format: `purchase.<resource>.<action>`

### 6.2 Ma trận quyền chi tiết

| Resource | Action | PURCHASE_STAFF | BRANCH_MANAGER | ACCOUNTANT | WAREHOUSE | VIEWER |
|----------|--------|:--------------:|:--------------:|:----------:|:---------:|:------:|
| purchase_order | view | ✓ | ✓ | ✓ | ✓ | ✓ |
| purchase_order | create | ✓ | ✓ | — | — | — |
| purchase_order | edit | ✓ | ✓ | — | — | — |
| purchase_order | delete | — | ✓ | — | — | — |
| purchase_order | approve | — | ✓ | — | — | — |
| purchase_order | cancel | ✓ | ✓ | — | — | — |
| purchase_invoice | view | ✓ | ✓ | ✓ | ✓ | ✓ |
| purchase_invoice | create | ✓ | ✓ | — | — | — |
| purchase_invoice | edit | ✓ | ✓ | — | — | — |
| purchase_invoice | approve | — | ✓ | ✓ | — | — |
| purchase_invoice | cancel | — | ✓ | — | — | — |
| purchase_return | view | ✓ | ✓ | ✓ | ✓ | ✓ |
| purchase_return | create | ✓ | ✓ | — | — | — |
| purchase_return | approve | — | ✓ | — | — | — |
| supplier_payable | view | ✓ | ✓ | ✓ | — | ✓ |
| supplier_payment | create | ✓ | ✓ | ✓ | — | — |
| supplier_payment | approve | — | ✓ | ✓ | — | — |
| purchase_report | view | ✓ | ✓ | ✓ | — | ✓ |

### 6.3 Permission codes (dùng cho bảng `permissions`)

```
purchase.purchase_order.view
purchase.purchase_order.create
purchase.purchase_order.edit
purchase.purchase_order.delete
purchase.purchase_order.approve
purchase.purchase_order.cancel
purchase.purchase_invoice.view
purchase.purchase_invoice.create
purchase.purchase_invoice.edit
purchase.purchase_invoice.approve
purchase.purchase_invoice.cancel
purchase.purchase_return.view
purchase.purchase_return.create
purchase.purchase_return.approve
purchase.supplier_payable.view
purchase.supplier_payment.create
purchase.supplier_payment.approve
purchase.report.view
```

---

## 7. MÀN HÌNH GIAO DIỆN

### 7.1 Danh sách màn hình

| Màn hình | Mô tả |
|----------|-------|
| `/purchase/orders` | Danh sách PO, lọc + tìm kiếm |
| `/purchase/orders/new` | Form tạo PO mới |
| `/purchase/orders/{id}` | Chi tiết PO, dòng hàng, trạng thái |
| `/purchase/invoices` | Danh sách hóa đơn mua |
| `/purchase/invoices/new` | Form tạo hóa đơn (từ PO hoặc trực tiếp) |
| `/purchase/invoices/{id}` | Chi tiết hóa đơn, thanh toán |
| `/purchase/returns` | Danh sách phiếu trả hàng |
| `/purchase/returns/new` | Form tạo phiếu trả hàng |
| `/purchase/payables` | Sổ công nợ phải trả |
| `/purchase/payments` | Danh sách phiếu chi NCC |
| `/purchase/reports` | Tổng hợp báo cáo mua hàng |

### 7.2 Form tạo hóa đơn mua — các trường bắt buộc

| Trường | Bắt buộc | Ghi chú |
|--------|:--------:|---------|
| supplier_id | ✓ | Chọn từ danh sách NCC |
| document_date | ✓ | Ngày hóa đơn |
| warehouse_id | ✓ | Kho nhận hàng |
| payment_method | ✓ | TM / CK / Ghi nợ |
| Dòng hàng ≥ 1 | ✓ | product + quantity + unit_price |
| supplier_invoice_number | ✓ khi status=2 | Số HĐ của NCC |
