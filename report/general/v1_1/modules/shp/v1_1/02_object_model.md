# MODULE SHP — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. BIỂU ĐỒ QUAN HỆ

```
sys_profiles (CARRIER, nullable)
        │
shp_carriers ──► shp_carrier_fee_rules
        │
        └── shp_orders ──► shp_order_items ──► inv_products
                 │
                 ├── shp_tracking (lịch sử trạng thái)
                 │
                 ├── shp_costs (phí phát sinh)
                 │
                 └── shp_return_shipments ──► inv_stock_receipts
                             
shp_reconciliations ──► shp_reconciliation_lines ──► shp_orders
shp_reconciliations.purchase_invoice_id → pur_purchase_invoices
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### Carrier (shp_carriers)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| code | VARCHAR(20) | GHN, GHTK, JT... |
| profile_id | CHAR(36) NULL | FK → sys_profiles (khi cần TT phí) |
| api_endpoint | VARCHAR(500) NULL | URL API tích hợp |
| api_key | VARCHAR(500) NULL | Mã hóa |
| tracking_url_template | VARCHAR(500) NULL | Template với `{code}` |
| is_cod_supported | TINYINT(1) | Hỗ trợ COD |
| default_sla_days | TINYINT | SLA giao hàng mặc định |

### ShippingOrder (shp_orders)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| source_type | TINYINT | 1=SalesOrder, 2=SalesInvoice, 3=Thủ công |
| source_id | CHAR(36) NULL | ID chứng từ nguồn |
| tracking_number | VARCHAR(100) NULL | Mã vận đơn |
| status | TINYINT | 1-9 (xem luồng trạng thái) |
| shipping_fee | DECIMAL(18,4) | Phí giao hàng |
| cod_amount | DECIMAL(18,4) | Tiền thu hộ COD |
| fee_payer | TINYINT | 1=Công ty, 2=Khách hàng |

### Tracking (shp_tracking)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| event_time | DATETIME | Thời điểm sự kiện |
| status | TINYINT | Trạng thái tại thời điểm đó |
| location | VARCHAR(255) NULL | Địa điểm |
| source | TINYINT | 1=Hệ thống, 2=NV, 3=API carrier |

### Reconciliation (shp_reconciliations)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| period_from/to | DATE | Kỳ đối soát |
| total_amount_expected | DECIMAL(18,4) | Phí theo hệ thống |
| total_amount_carrier | DECIMAL(18,4) | Phí theo bảng kê carrier |
| difference | DECIMAL(18,4) | Chênh lệch |
| status | TINYINT | 1=Nháp, 2=Đã đối soát, 3=Hủy |
| purchase_invoice_id | CHAR(36) NULL | Hóa đơn phí VC sau đối soát |

---

## III. LUỒNG TRẠNG THÁI ĐƠN VẬN CHUYỂN

```
Mới (1)
    │
    ▼
Đóng gói (2)
    │
    ▼
Bàn giao (3)  ←── Sau đây không thể hủy
    │
    ▼
Đang giao (4)
    │
    ├──→ Thành công (5)
    │
    └──→ Thất bại (6) ──→ Đang hoàn (7) ──→ Đã hoàn (8)
                                │
                    INSERT shp_return_shipments
                    EMIT SHIPMENT_RETURNED
                    [INV] nhập kho hoàn
                    [SAL] hoàn tiền nếu cần

Hủy (9): có thể từ status 1, 2, 3
```

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SAL | `shp_orders.source_id` → `sal_sales_invoices.id` |
| SYS | `shp_carriers.profile_id` → `sys_profiles` (CARRIER) |
| INV | `shp_return_shipments.stock_receipt_id` → `inv_stock_receipts.id` |
| PUR | `shp_reconciliations.purchase_invoice_id` → `pur_purchase_invoices.id` |
| SAL | `SHIPMENT_RETURNED` → SAL tạo sales_return nếu cần hoàn tiền |
