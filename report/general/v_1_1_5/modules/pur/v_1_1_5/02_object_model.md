# MODULE PUR — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- `delivery_staff_id` đổi FK từ `usr_users.id` → `sys_profiles.id` (type_code=EMPLOYEE)
- `pur_purchase_request_lines`: thêm cột `quantity_in_po`
- Thêm view `pur_aggregated_request_items`

---

## I. BIỂU ĐỒ QUAN HỆ

```
usr_users (requested_by)
        │
        ├── pur_purchase_requests ──► pur_purchase_request_lines ──► inv_products
        │         │                              │ (quantity_in_po — MỚI)
        │         │                   pur_purchase_order_sources
        │         │                              │
sys_profiles (SUPPLIER)                          ▼
        │                         pur_purchase_order_lines
        ├── pur_purchase_orders ──────────────────┘
        │         │    (shipping_type, delivery_staff_id→sys_profiles, carrier_id)
        │         │
        │         └──► sys_profiles (delivery_staff_id, type_code=EMPLOYEE) [khi internal]
        │         └──► shp_carriers (carrier_id)                             [khi external]
        │
        ├── pur_purchase_invoices ──► pur_purchase_invoice_lines ──► inv_products
        │         │    (shipping_type, shipping_fee,
        │         │     shipping_cost_method, delivery_staff_id→sys_profiles)
        │         │
        │    pur_supplier_payables
        │         │
        │    pur_supplier_payments ──► pur_supplier_payment_allocations
        │         │
        │         └──► fnd_cash_payments (cash_payment_id)
        │
        └── pur_purchase_returns ──► pur_purchase_return_lines
                  │
                  └──► inv_stock_issues (stock_issue_id)

--- View tổng hợp (MỚI) ---
pur_aggregated_request_items (VIEW)
  ← pur_purchase_request_lines (pending: quantity_in_po < quantity_approved)
  ← pur_purchase_requests (status IN 2,3)
  ← inv_products, inv_units_of_measure
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### PurchaseRequest (pur_purchase_requests) *(không đổi)*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số phiếu yêu cầu |
| requested_by | CHAR(36) | FK → usr_users.id |
| status | TINYINT | 1=Nháp, 2=Đã duyệt, 3=Đang xử lý, 4=Hoàn thành, 5=Hủy |

### PurchaseRequestLine (pur_purchase_request_lines) — *cập nhật v1.1.5*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| request_id | CHAR(36) | FK → pur_purchase_requests.id |
| product_id | CHAR(36) | FK → inv_products.id |
| unit_id | CHAR(36) | FK → inv_units_of_measure.id |
| quantity | DECIMAL(18,4) | Số lượng yêu cầu |
| quantity_approved | DECIMAL(18,4) | Số lượng đã duyệt |
| **quantity_in_po** | DECIMAL(18,4) | **MỚI** — Số lượng đã được đưa vào PO (mặc định 0) |
| unit_price_estimate | DECIMAL(18,4) | Giá ước tính (làm mặc định khi lập PO) |
| status | TINYINT | Trạng thái dòng |

**Computed:** `pending_qty = quantity_approved - quantity_in_po`

**Màn hình PUR-AGG-01** query trực tiếp bảng này (JOIN request + product + unit) để hiển thị danh sách phẳng từng dòng còn pending. Mỗi hàng = 1 request line + số phiếu YC gốc.

### PurchaseOrder (pur_purchase_orders) — *cập nhật v1.1.5*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số PO |
| supplier_id | CHAR(36) | FK → sys_profiles (SUPPLIER) |
| shipping_type | ENUM('none','internal','external') | Phương thức vận chuyển |
| **delivery_staff_id** | CHAR(36) NULL | **FK → sys_profiles.id** (type_code=EMPLOYEE) |
| carrier_id | CHAR(36) NULL | FK → shp_carriers.id (khi external) |
| shipping_fee | DECIMAL(18,4) | Phí vận chuyển ước tính |
| status | TINYINT | 1=Nháp, 2=Đã gửi NCC, 3=Đang nhận, 4=Hoàn thành, 5=Hủy |

### PurchaseInvoice (pur_purchase_invoices) — *cập nhật v1.1.5*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số chứng từ nội bộ |
| supplier_invoice_number | VARCHAR(100) | Số hóa đơn của NCC |
| purchase_order_id | CHAR(36) NULL | FK → pur_purchase_orders.id |
| shipping_type | ENUM('none','internal','external') | Phương thức vận chuyển |
| shipping_fee | DECIMAL(18,4) | Phí VC thực tế |
| shipping_cost_method | ENUM('into_stock','expense') | Cách hạch toán phí VC |
| **delivery_staff_id** | CHAR(36) NULL | **FK → sys_profiles.id** (type_code=EMPLOYEE) |
| carrier_id | CHAR(36) NULL | FK → shp_carriers.id |
| status | TINYINT | 1=Nháp, 2=Đã ghi sổ, 3=Hủy |

### AggregatedRequestItems (pur_aggregated_request_items — VIEW) — *MỚI v1.1.5*

> **Mục đích:** View tổng hợp cho dashboard / báo cáo — nhóm pending theo sản phẩm để thấy toàn cảnh. Màn hình lập PO (PUR-AGG-01/02) KHÔNG dùng view này — query trực tiếp `pur_purchase_request_lines` để giữ thông tin gốc từng phiếu yêu cầu.

| Cột | Mô tả |
|-----|-------|
| product_id / product_code / product_name | Sản phẩm |
| unit_id / unit_name | Đơn vị tính |
| total_qty_approved | Tổng SL đã duyệt (tất cả phiếu YC) |
| pending_qty | Tổng SL chờ PO = total_qty_approved - SUM(quantity_in_po) |
| request_count | Số phiếu yêu cầu đang có dòng pending |
| from_requests | Danh sách số phiếu (GROUP_CONCAT) |
| earliest_request_date | Ngày yêu cầu sớm nhất còn pending |
| branch_id | Chi nhánh |

---

## III. LUỒNG TRẠNG THÁI

### Phiếu yêu cầu (pur_purchase_requests.status)
```
Nháp (1) → Đã duyệt (2) → Đang xử lý (3) → Hoàn thành (4)
                  │                                   │
                  └──────────── Hủy (5) ◄─────────────┘
```

### PO (pur_purchase_orders.status)
```
Nháp (1) → Đã gửi NCC (2) → Đang nhận (3) → Hoàn thành (4)
                  │                                   │
                  └─────────── Hủy (5) ◄──────────────┘
Khi Hủy PO: giảm quantity_in_po trên các dòng yêu cầu liên quan
```

### Hóa đơn mua (pur_purchase_invoices.status)
```
Nháp (1) → Đã ghi sổ (2) → Hủy (3)
```

**Khi ghi sổ (PURCHASE_INVOICE_POSTED):**
```
shipping_type = none:
  Dr 156 (subtotal), Dr 1331 (tax), Cr 331/111/112

shipping_type != none, shipping_cost_method = into_stock:
  Dr 156 (subtotal + shipping_fee), Dr 1331, Cr 331
  Nếu internal: EMIT PURCHASE_INTERNAL_DELIVERY → PRL

shipping_type != none, shipping_cost_method = expense:
  Dr 156 (subtotal), Dr 1331, Cr 331
  Dr 6411 (shipping_fee), Cr 331/111/112
  Nếu internal: EMIT PURCHASE_INTERNAL_DELIVERY → PRL
```

---

## IV. SỰ KIỆN BUS (PUR events)

| Event type | Phát sinh khi | Xử lý |
|-----------|--------------|-------|
| `PURCHASE_INVOICE_POSTED` | Ghi sổ hóa đơn mua | INV: nhập kho; ACC: hạch toán |
| `PURCHASE_SHIPPING_EXPENSE` | Ghi sổ HĐ có phí VC riêng | ACC: Dr 6411, Cr 331/111/112 |
| `PURCHASE_INTERNAL_DELIVERY` | HĐ có shipping_type=internal | PRL: ghi nhận giao vận cho NV (delivery_staff_id=sys_profiles.id) |
| `PURCHASE_REQUEST_LINE_IN_PROGRESS` | PO được lập từ dòng yêu cầu | NTF: thông báo NV |
| `PURCHASE_REQUEST_LINE_REVERTED` | PO bị hủy | NTF: thông báo NV |
| `STOCK_RECEIPT_CONFIRMED` | Phiếu nhập kho xác nhận | PUR: cập nhật received_quantity |

---

## V. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SYS | `supplier_id` → `sys_profiles` (SUPPLIER); `delivery_staff_id` → `sys_profiles` (EMPLOYEE) |
| USR | `requested_by` → `usr_users` |
| INV | `PURCHASE_INVOICE_POSTED` → INV tạo stock_receipt |
| FND | `cash_payment_id` → `fnd_cash_payments` |
| ACC | Nhận `PURCHASE_INVOICE_POSTED`, `PURCHASE_SHIPPING_EXPENSE` → journal |
| SHP | `carrier_id` → `shp_carriers.id` (khi external) |
| PRL | `PURCHASE_INTERNAL_DELIVERY` → PRL ghi nhận phụ cấp giao vận |
| NTF | Nhận sự kiện PO → gửi thông báo NV |
