# MODULE PUR — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:** Thêm `shipping_type`, `shipping_fee`, `shipping_cost_method`, `delivery_staff_id`, `carrier_id` vào `pur_purchase_orders` và `pur_purchase_invoices`; cập nhật luồng sự kiện cho phí VC

---

## I. BIỂU ĐỒ QUAN HỆ

```
usr_users (requested_by)
        │
        ├── pur_purchase_requests ──► pur_purchase_request_lines ──► inv_products
        │         │                              │
        │         │                   pur_purchase_order_sources
        │         │                              │
sys_profiles (SUPPLIER)                          ▼
        │                         pur_purchase_order_lines
        ├── pur_purchase_orders ──────────────────┘
        │         │    (shipping_type, delivery_staff_id, carrier_id)
        │         │
        │         └──► usr_users (delivery_staff_id) [khi internal]
        │         └──► shp_carriers (carrier_id)     [khi external]
        │
        ├── pur_purchase_invoices ──► pur_purchase_invoice_lines ──► inv_products
        │         │    (shipping_type, shipping_fee,
        │         │     shipping_cost_method, delivery_staff_id)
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
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### PurchaseOrder (pur_purchase_orders) — *cập nhật*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số PO |
| supplier_id | CHAR(36) | FK → sys_profiles (SUPPLIER) |
| shipping_type | ENUM('none','internal','external') | **MỚI** — Phương thức vận chuyển |
| delivery_staff_id | CHAR(36) NULL | **MỚI** — FK → usr_users.id (NV nội bộ) |
| carrier_id | CHAR(36) NULL | **MỚI** — FK → shp_carriers.id (đơn vị ngoài) |
| shipping_fee | DECIMAL(18,4) | **MỚI** — Phí vận chuyển ước tính |
| subtotal / tax / total_amount | DECIMAL(18,4) | Tổng tiền hàng (chưa gồm VC riêng) |
| status | TINYINT | 1=Nháp, 2=Đã gửi NCC, 3=Đang nhận, 4=Hoàn thành, 5=Hủy |
| created_from_requests | TINYINT(1) | 1=Từ yêu cầu, 0=Trực tiếp |

### PurchaseInvoice (pur_purchase_invoices) — *cập nhật*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số chứng từ nội bộ |
| supplier_invoice_number | VARCHAR(100) | Số hóa đơn của NCC |
| purchase_order_id | CHAR(36) NULL | FK → pur_purchase_orders.id |
| payment_method | ENUM | cash / bank / credit |
| shipping_type | ENUM('none','internal','external') | **MỚI** |
| shipping_fee | DECIMAL(18,4) | **MỚI** — Phí VC thực tế (có thể khác PO) |
| shipping_cost_method | ENUM('into_stock','expense') | **MỚI** — Cách hạch toán phí VC |
| delivery_staff_id | CHAR(36) NULL | **MỚI** — FK → usr_users.id (khi internal) |
| carrier_id | CHAR(36) NULL | **MỚI** — FK → shp_carriers.id (khi external) |
| status | TINYINT | 1=Nháp, 2=Đã ghi sổ, 3=Hủy |
| payment_status | TINYINT | 1=Chưa TT, 2=TT một phần, 3=Đã TT đủ |

---

## III. LUỒNG TRẠNG THÁI

### Phiếu yêu cầu / Dòng yêu cầu *(không đổi từ v1.1.2)*

### PO (`pur_purchase_orders.status`)

```
Nháp (1) ──→ Đã gửi NCC (2) ──→ Đang nhận (3) ──→ Hoàn thành (4)
                  │                                         │
                  └─────────────────── Hủy (5) ◄───────────┘
```

### Hóa đơn mua (`pur_purchase_invoices.status`)

```
Nháp (1) ──→ Đã ghi sổ (2) ──→ Hủy (3)
```

**Khi ghi sổ (`PURCHASE_INVOICE_POSTED`):**

```
Trường hợp 1: shipping_type = none
  1. INSERT pur_supplier_payables (amount = total_amount)
  2. EMIT PURCHASE_CREDIT/CASH/BANK
     → ACC: Dr 156 (subtotal), Dr 1331 (tax), Cr 331/111/112
  3. [Async] INV: tạo inv_stock_receipts

Trường hợp 2: shipping_type != none, shipping_cost_method = into_stock
  1. INSERT pur_supplier_payables (amount = total_amount + shipping_fee)
  2. EMIT PURCHASE_CREDIT_WITH_SHIPPING
     → ACC: Dr 156 (subtotal + shipping_fee), Dr 1331, Cr 331
  3. [Async] INV: tạo inv_stock_receipts (cost includes shipping_fee)
  4. Nếu shipping_type=internal: PRL ghi nhận giao vận cho delivery_staff_id

Trường hợp 3: shipping_type != none, shipping_cost_method = expense
  1. INSERT pur_supplier_payables (amount = total_amount)
  2. EMIT PURCHASE_CREDIT + PURCHASE_SHIPPING_EXPENSE
     → ACC: Dr 156 (subtotal), Dr 1331, Cr 331
     → ACC: Dr 6411 (shipping_fee), Cr 331/111/112
  3. [Async] INV: tạo inv_stock_receipts (cost excludes shipping_fee)
```

---

## IV. SỰ KIỆN BUS (PUR events) — *cập nhật*

| Event type | Phát sinh khi | Xử lý |
|-----------|--------------|-------|
| `PURCHASE_INVOICE_POSTED` | Ghi sổ hóa đơn mua | INV: nhập kho; ACC: hạch toán |
| `PURCHASE_SHIPPING_EXPENSE` | **MỚI** Ghi sổ HĐ có phí VC riêng | ACC: Dr 6411, Cr 331/111/112 |
| `PURCHASE_INTERNAL_DELIVERY` | **MỚI** HĐ có shipping_type=internal | PRL: ghi nhận giao vận cho NV |
| `PURCHASE_REQUEST_LINE_IN_PROGRESS` | PO được lập từ dòng yêu cầu | NTF: thông báo NV |
| `PURCHASE_REQUEST_LINE_REVERTED` | PO bị hủy | NTF: thông báo NV |
| `STOCK_RECEIPT_CONFIRMED` | Phiếu nhập kho xác nhận | PUR: cập nhật received_quantity |

---

## V. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SYS | `supplier_id` → `sys_profiles` (type=SUPPLIER) |
| USR | `requested_by` → `usr_users`; `delivery_staff_id` → `usr_users` |
| INV | `PURCHASE_INVOICE_POSTED` → INV tạo stock_receipt |
| FND | `cash_payment_id` → `fnd_cash_payments` |
| ACC | Nhận `PURCHASE_INVOICE_POSTED`, `PURCHASE_SHIPPING_EXPENSE` → journal |
| SHP | `carrier_id` → `shp_carriers.id` (khi shipping_type=external) |
| PRL | `PURCHASE_INTERNAL_DELIVERY` → PRL ghi nhận phụ cấp giao vận |
| NTF | Nhận sự kiện PO → gửi thông báo NV |
