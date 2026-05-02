# MODULE VẬN CHUYỂN (SHIPPING) — ĐẶC TẢ CHỨC NĂNG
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

Module Vận chuyển quản lý quá trình giao hàng từ kho đến khách: từ khi tạo đơn vận chuyển, giao cho đơn vị vận chuyển (shipper/đơn vị VC), theo dõi trạng thái giao hàng, xác nhận giao thành công, xử lý hàng hoàn về, và đối soát chi phí vận chuyển.

Module được **kích hoạt từ module Bán hàng** (khi đơn hàng hoặc hóa đơn xác nhận cần giao hàng), và **kết nối kế toán** thông qua chi phí vận chuyển (phí giao hàng là chi phí bán hàng).

### 1.2 Phạm vi

| Trong phạm vi | Ngoài phạm vi |
|---------------|---------------|
| Tạo và quản lý đơn vận chuyển | Quản lý xe tải / phương tiện |
| Quản lý đơn vị vận chuyển | Route optimization |
| Theo dõi trạng thái giao hàng | GPS tracking realtime |
| Xử lý hàng hoàn về | Kho vận (3PL) đầy đủ |
| Đối soát phí vận chuyển | Bảo hiểm hàng hóa |
| Chi phí vận chuyển → kế toán | |

### 1.3 Quan hệ với các module khác

```
SHIPPING
    │
    ├── ← BÁN HÀNG: sales_order/sales_invoice kích hoạt tạo shipping_order
    │
    ├── → KHO HÀNG: Giao thành công → xác nhận xuất kho (hoặc đã xuất khi confirm HĐ)
    │               Hàng hoàn về → tạo stock_receipt (nhập kho hoàn)
    │
    ├── → KẾ TOÁN: Phí vận chuyển sinh bút toán chi phí
    │               (Nợ 6411 Chi phí bán hàng / Có 111 hoặc 331)
    │
    └── → QUỸ: Phí vận chuyển thanh toán tiền mặt → cash_payment
```

---

## 2. NGƯỜI DÙNG VÀ VAI TRÒ

| Vai trò | Chức năng được phép |
|---------|---------------------|
| **SALES_STAFF** | Tạo đơn vận chuyển, in vận đơn, theo dõi trạng thái |
| **WAREHOUSE_STAFF** | Chuẩn bị hàng, đóng gói, bàn giao shipper, xử lý hoàn |
| **BRANCH_MANAGER** | Duyệt đơn VC, xem báo cáo, đối soát phí |
| **ACCOUNTANT** | Xem và duyệt chi phí vận chuyển, đối soát hóa đơn VC |
| **SYSTEM_ADMIN** | Toàn quyền, cấu hình đơn vị vận chuyển |
| **VIEWER** | Chỉ xem báo cáo |

---

## 3. CHỨC NĂNG CHI TIẾT

### 3.1 Quản lý Đơn vị vận chuyển (Shipping Carrier)

**Mô tả:** Danh mục các đơn vị vận chuyển mà công ty hợp tác (GHN, GHTK, VNPost, Grab Express, J&T, hoặc shipper nội bộ).

**Chức năng:**
- Thêm/sửa/ẩn đơn vị vận chuyển
- Thông tin: tên, mã, liên hệ, tích hợp API (nếu có)
- Cấu hình biểu phí mặc định theo tuyến đường / trọng lượng
- Đặt carrier mặc định cho chi nhánh

---

### 3.2 Đơn vận chuyển (Shipping Order)

**Mô tả:** Chứng từ theo dõi một lô hàng được giao đến khách. Một đơn hàng bán có thể tạo nhiều đơn vận chuyển (giao nhiều lần).

**Chức năng:**
- Tạo đơn vận chuyển từ:
  - Sales Order (khi xác nhận đơn hàng)
  - Sales Invoice (khi xác nhận hóa đơn)
  - Thủ công (không liên kết SO/SI)
- Thông tin giao hàng: địa chỉ nhận, người nhận, SĐT
- Chọn đơn vị vận chuyển
- Nhập thông tin kiện hàng: trọng lượng, kích thước, số lượng kiện
- Tính phí vận chuyển (tự động theo biểu phí hoặc nhập tay)
- In vận đơn / tem dán kiện hàng
- Nhập mã vận đơn (tracking number) từ đơn vị VC
- Theo dõi trạng thái: Mới → Đã đóng gói → Đã bàn giao → Đang giao → Giao thành công / Giao thất bại / Hoàn hàng

**Trạng thái đơn vận chuyển:**

| Status | Tên | Mô tả |
|--------|-----|-------|
| 1 | Mới | Vừa tạo, chưa chuẩn bị hàng |
| 2 | Đã đóng gói | Kho đã chuẩn bị xong |
| 3 | Đã bàn giao | Đã bàn giao cho shipper/đơn vị VC |
| 4 | Đang giao | Shipper đang giao đến KH |
| 5 | Giao thành công | KH đã nhận, xác nhận giao hàng |
| 6 | Giao thất bại | Giao không được, cần xử lý |
| 7 | Hoàn hàng | Hàng đang hoàn về kho |
| 8 | Đã hoàn kho | Hàng đã về kho |
| 9 | Hủy | Hủy đơn vận chuyển |

---

### 3.3 Theo dõi lịch sử vận chuyển (Tracking)

**Mô tả:** Ghi lại từng thay đổi trạng thái của đơn vận chuyển.

**Chức năng:**
- Tự động ghi log khi trạng thái thay đổi (hệ thống hoặc nhân viên)
- Nhập tracking update thủ công (nếu đơn vị VC không có API)
- Tích hợp webhook từ đơn vị VC để cập nhật tự động (mở rộng sau)
- Hiển thị timeline tracking cho nhân viên và khách hàng

---

### 3.4 Xử lý hàng hoàn (Return Shipment)

**Mô tả:** Khi hàng không giao được hoặc KH từ chối, hàng sẽ hoàn về kho.

**Chức năng:**
- Ghi nhận đơn hoàn hàng
- Xác nhận nhận hàng về kho → tạo stock_receipt (nhập kho hoàn)
- Liên kết với sales_return (nếu KH hủy đơn hàng)
- Ghi nhận lý do hoàn: sai địa chỉ / KH từ chối / hàng hỏng...
- Theo dõi chi phí hoàn hàng (phí hoàn của đơn vị VC)

---

### 3.5 Chi phí vận chuyển (Shipping Cost)

**Mô tả:** Ghi nhận và quản lý chi phí phát sinh từ vận chuyển.

**Chức năng:**
- Chi phí giao hàng cho KH: ai chịu (công ty hoặc KH)?
- Nếu KH chịu phí: cộng vào hóa đơn bán hoặc thu riêng
- Nếu công ty chịu: ghi nhận là chi phí bán hàng
- Phí hoàn hàng (do công ty chịu)
- Đối soát hóa đơn phí vận chuyển từ đơn vị VC theo kỳ

---

### 3.6 Đối soát vận chuyển (Shipping Reconciliation)

**Mô tả:** Đối chiếu danh sách đơn giao với hóa đơn từ đơn vị VC cuối tháng.

**Chức năng:**
- Import bảng kê phí từ đơn vị VC (CSV/Excel)
- So sánh tự động với danh sách shipping_orders trong kỳ
- Đánh dấu chênh lệch: thiếu / thừa / sai phí
- Tạo hóa đơn mua phí vận chuyển (purchase_invoice) khi đối soát xong

---

### 3.7 Báo cáo vận chuyển

| Báo cáo | Mô tả |
|---------|-------|
| Tổng hợp vận chuyển theo kỳ | Số đơn, tỷ lệ giao thành công, hoàn hàng |
| Chi phí vận chuyển | Phí theo đơn vị VC, theo kỳ, theo tuyến |
| Đơn giao chậm | Các đơn vượt SLA giao hàng |
| Tỷ lệ hoàn hàng | Phân tích lý do hoàn |
| Hiệu suất đơn vị VC | So sánh tỷ lệ thành công, thời gian giao |

---

## 4. QUY TRÌNH NGHIỆP VỤ

### 4.1 Luồng giao hàng từ đơn bán

```
[SALES] Xác nhận sales_invoice
        │
        ▼
[Hệ thống / SALES_STAFF] Tạo shipping_order
        │   (địa chỉ, đơn vị VC, trọng lượng)
        ▼
[WAREHOUSE_STAFF] Chuẩn bị hàng, đóng gói
        │   status → 2 (Đã đóng gói)
        ▼
[WAREHOUSE_STAFF] Bàn giao cho shipper
        │   Nhập tracking number
        │   status → 3 (Đã bàn giao)
        ▼
[Đơn vị VC / Cập nhật thủ công] Đang giao
        │   status → 4
        ▼
[Đơn vị VC / Xác nhận] Giao thành công
        │   status → 5
        ▼
[Hệ thống] Cập nhật sales_order.status → Hoàn thành
           (Hóa đơn đã xuất kho từ bước confirm HĐ, không xuất lại)
```

### 4.2 Luồng hoàn hàng

```
Giao thất bại → status → 7 (Đang hoàn)
        │
        ▼
[WAREHOUSE_STAFF] Xác nhận nhận hàng hoàn
        │   status → 8 (Đã hoàn kho)
        ▼
[Hệ thống] Tạo stock_receipt (nhập kho hoàn)
           Liên kết với sales_return (nếu KH hủy)
           Ghi nhận phí hoàn hàng
```

### 4.3 Luồng chi phí vận chuyển

```
Shipping order được xác nhận
        │
        ▼
Ghi nhận shipping_cost:
    - Phí giao hàng: X đồng
    - Ai chịu: công ty hoặc KH
        │
        ▼
Nếu công ty chịu:
    Bút toán: Nợ 6411 (CPBH) / Có 331 (nợ đơn vị VC)
    
Nếu KH chịu:
    Cộng vào hóa đơn hoặc tạo khoản thu riêng
        │
        ▼
Cuối kỳ: Đối soát bảng kê phí từ đơn vị VC
    → Tạo purchase_invoice phí vận chuyển
```

---

## 5. RÀNG BUỘC CHỨC NĂNG

| Ràng buộc | Mô tả |
|-----------|-------|
| Một SO → nhiều shipping_orders | Cho phép giao nhiều lần |
| Hủy shipping | Chỉ hủy khi status ≤ 3 (chưa bàn giao thực tế) |
| Tracking number | Bắt buộc nhập khi status = 3 (bàn giao) |
| Phí vận chuyển | ≥ 0; cảnh báo nếu = 0 |
| Hoàn hàng | Phải tạo stock_receipt khi xác nhận nhận hàng về |
| Địa chỉ giao | Bắt buộc có địa chỉ, tên người nhận, SĐT |

---

## 6. PHÂN TÍCH QUYỀN

```
shipping.carrier.view
shipping.carrier.create
shipping.carrier.edit
shipping.shipping_order.view
shipping.shipping_order.create
shipping.shipping_order.edit
shipping.shipping_order.cancel
shipping.shipping_order.pack         -- Đóng gói
shipping.shipping_order.handover     -- Bàn giao shipper
shipping.shipping_order.confirm_delivery  -- Xác nhận giao thành công
shipping.return_shipment.view
shipping.return_shipment.create
shipping.return_shipment.confirm
shipping.shipping_cost.view
shipping.reconciliation.manage
shipping.report.view
```

### Ma trận quyền

| Resource | Action | SALES | WAREHOUSE | MANAGER | ACCOUNTANT | VIEWER |
|----------|--------|:-----:|:---------:|:-------:|:----------:|:------:|
| carrier | manage | — | — | ✓ | — | — |
| shipping_order | create | ✓ | ✓ | ✓ | — | — |
| shipping_order | pack | — | ✓ | ✓ | — | — |
| shipping_order | handover | — | ✓ | ✓ | — | — |
| shipping_order | confirm_delivery | — | ✓ | ✓ | — | — |
| return_shipment | create | ✓ | ✓ | ✓ | — | — |
| return_shipment | confirm | — | ✓ | ✓ | — | — |
| shipping_cost | view | — | — | ✓ | ✓ | — |
| reconciliation | manage | — | — | ✓ | ✓ | — |
| report | view | ✓ | ✓ | ✓ | ✓ | ✓ |

---

## 7. MÀN HÌNH GIAO DIỆN

| Màn hình | Mô tả |
|----------|-------|
| `/shipping/orders` | Danh sách đơn vận chuyển, lọc theo trạng thái |
| `/shipping/orders/new` | Tạo đơn vận chuyển |
| `/shipping/orders/{id}` | Chi tiết + tracking timeline |
| `/shipping/returns` | Danh sách đơn hoàn hàng |
| `/shipping/carriers` | Quản lý đơn vị vận chuyển |
| `/shipping/costs` | Quản lý chi phí vận chuyển |
| `/shipping/reconciliation` | Đối soát bảng kê phí |
| `/shipping/reports` | Báo cáo vận chuyển |
