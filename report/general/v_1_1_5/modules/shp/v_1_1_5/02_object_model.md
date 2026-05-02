# MODULE SHP — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:** `delivery_staff_id` đổi FK từ `usr_users.id` → `sys_profiles.id` (type_code=EMPLOYEE)

---

## I. BIỂU ĐỒ QUAN HỆ

```
sys_profiles (CARRIER, nullable)
        │
shp_carriers ──► shp_carrier_fee_rules
        │
        │                         sys_profiles (EMPLOYEE — delivery_staff)
        │                               │
        └── shp_orders ─────────────────┘ (delivery_staff_id → sys_profiles.id)
                 │       ──► shp_order_items ──► inv_products
                 │
                 ├── shp_tracking (lịch sử trạng thái)
                 │
                 ├── shp_costs (phí phát sinh — chỉ external)
                 │
                 ├── cod_receipt_id ──► fnd_cash_receipts (COD nội bộ)
                 │
                 └── shp_return_shipments ──► inv_stock_receipts

shp_reconciliations ──► shp_reconciliation_lines ──► shp_orders
                         [chỉ cho carrier_type=external]
shp_reconciliations.purchase_invoice_id → pur_purchase_invoices
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### Carrier (shp_carriers)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| code | VARCHAR(20) | GHN, GHTK, JT, NIBO... |
| profile_id | CHAR(36) NULL | FK → sys_profiles (CARRIER) |
| api_endpoint | VARCHAR(500) NULL | URL API tích hợp (NULL cho internal) |
| is_cod_supported | TINYINT(1) | Hỗ trợ COD |
| default_sla_days | TINYINT | SLA giao hàng mặc định |

### ShippingOrder (shp_orders) — *cập nhật v1.1.5*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| source_type | TINYINT | 1=SalesOrder, 2=SalesInvoice, 3=Thủ công |
| source_id | CHAR(36) NULL | ID chứng từ nguồn |
| carrier_type | ENUM('external','internal') | Loại hình vận chuyển |
| carrier_id | CHAR(36) NULL | FK → shp_carriers (NULL khi internal) |
| **delivery_staff_id** | CHAR(36) NULL | **FK → sys_profiles.id** (type_code=EMPLOYEE; bắt buộc khi internal) |
| tracking_number | VARCHAR(100) NULL | Mã vận đơn (NULL khi internal) |
| shipping_fee | DECIMAL(18,4) | Phí giao hàng (0 khi internal) |
| cod_amount | DECIMAL(18,4) | Tiền thu hộ COD |
| cod_receipt_id | CHAR(36) NULL | FK → fnd_cash_receipts (khi COD đã nộp) |
| fee_payer | TINYINT | 1=Công ty, 2=Khách hàng |
| status | TINYINT | 1-9 (xem luồng trạng thái) |

**Bất biến:**
- `carrier_type='external'` → `carrier_id NOT NULL`, `delivery_staff_id NULL`
- `carrier_type='internal'` → `delivery_staff_id NOT NULL` (sys_profiles.id), `carrier_id NULL`

### Tracking (shp_tracking)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| event_time | DATETIME | Thời điểm sự kiện |
| status | TINYINT | Trạng thái tại thời điểm |
| location | VARCHAR(255) NULL | Địa điểm |
| source | TINYINT | 1=Hệ thống, 2=NV, 3=API carrier |

### Reconciliation (shp_reconciliations) *(chỉ external)*

Liên kết `shp_orders` với hóa đơn phí VC từ carrier (`pur_purchase_invoices`).

---

## III. LUỒNG TRẠNG THÁI ĐƠN VẬN CHUYỂN

```
Mới (1) → Đóng gói (2) → Bàn giao (3) → Đang giao (4)
                                               │
                                     ┌─────────┴─────────┐
                                Thành công (5)      Thất bại (6)
                                     │                    │
                              [COD: nộp tiền]      Đang hoàn (7)
                                     │                    │
                              cod_receipt_id         Đã hoàn (8)
               Hủy (9) ─────── [từ status ≤ 3]
```

### Hành vi theo carrier_type

```
carrier_type = external:
  Status 3 (Bàn giao): bàn giao cho carrier thực tế
  Status 4-5: cập nhật qua API carrier hoặc thủ công
  Sau đối soát → tạo pur_purchase_invoices (phí VC)

carrier_type = internal:
  delivery_staff_id = sys_profiles.id (EMPLOYEE)
  Status 3 (Bàn giao): NV nhận đơn, xuất phát giao hàng
  Status 4-8: NV cập nhật thủ công
  Status 5 (Thành công): EMIT SHIPMENT_DELIVERED_INTERNAL → PRL
  COD: NV nộp tiền → INSERT fnd_cash_receipts, UPDATE cod_receipt_id
```

---

## IV. SỰ KIỆN BUS (SHP events)

| Event type | Phát sinh khi | Xử lý |
|-----------|--------------|-------|
| `SHIPMENT_RETURNED` | Đơn hoàn về kho | INV: nhập kho; SAL: hoàn tiền |
| `SHIPMENT_DELIVERED_INTERNAL` | Đơn nội bộ giao thành công | PRL: ghi nhận chuyến giao NV (delivery_staff_id=sys_profiles.id) |

---

## V. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SAL | `shp_orders.source_id` → `sal_sales_invoices.id` |
| SYS | `shp_carriers.profile_id` → `sys_profiles` (CARRIER); `delivery_staff_id` → `sys_profiles` (EMPLOYEE) |
| INV | `shp_return_shipments.stock_receipt_id` → `inv_stock_receipts.id` |
| PUR | `shp_reconciliations.purchase_invoice_id` → `pur_purchase_invoices.id` |
| FND | `shp_orders.cod_receipt_id` → `fnd_cash_receipts.id` |
| PRL | `SHIPMENT_DELIVERED_INTERNAL` → PRL tính phụ cấp giao vận |
