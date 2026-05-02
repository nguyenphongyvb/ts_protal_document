# MODULE VẬN CHUYỂN — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. DANH SÁCH ĐỐI TƯỢNG

| Đối tượng | Loại | Mô tả |
|-----------|------|-------|
| ShippingCarrier | Master | Đơn vị vận chuyển |
| ShippingCarrierFeeRule | Entity | Biểu phí theo tuyến/trọng lượng |
| ShippingOrder | Aggregate Root | Đơn vận chuyển |
| ShippingOrderItem | Entity | Kiện hàng trong đơn |
| ShippingTracking | Entity | Lịch sử tracking |
| ReturnShipment | Aggregate Root | Đơn hoàn hàng |
| ShippingCost | Entity | Chi phí vận chuyển per đơn |
| ShippingReconciliation | Aggregate Root | Đối soát phí theo kỳ |
| ShippingReconciliationLine | Entity | Dòng đối soát |

---

## 2. CHI TIẾT TỪNG ĐỐI TƯỢNG

### 2.1 ShippingCarrier

```
ShippingCarrier
├── id: UUID
├── code: string(20)              -- GHN, GHTK, VNPOST, ...
├── name: string(255)
├── contact_phone: string
├── contact_email: string
├── api_endpoint: string (nullable) -- URL API tích hợp
├── api_key: string (nullable, encrypted)
├── tracking_url_template: string   -- https://track.carrier.vn/{code}
├── is_cod_supported: bool          -- Hỗ trợ COD
├── default_sla_days: int           -- SLA giao hàng mặc định (ngày)
├── branch_id: UUID
├── is_active: bool
└── fee_rules: ShippingCarrierFeeRule[]
```

---

### 2.2 ShippingCarrierFeeRule

```
ShippingCarrierFeeRule
├── id: UUID
├── carrier_id: UUID → ShippingCarrier
├── from_province: string (nullable) -- Tỉnh gửi
├── to_province: string (nullable)   -- Tỉnh nhận
├── weight_from: decimal(10,3)       -- Kg từ
├── weight_to: decimal(10,3)         -- Kg đến
├── fee: decimal(18,4)               -- Phí vận chuyển
└── is_active: bool
```

---

### 2.3 ShippingOrder

```
ShippingOrder
├── id: UUID
├── document_number: string          -- SH-YYYY-NNNNN
├── document_date: date
├── source_type: enum {1=SO, 2=SI, 3=Manual}
├── source_id: UUID (nullable)       -- sales_order.id hoặc sales_invoice.id
├── customer_id: UUID → Partner
├── carrier_id: UUID → ShippingCarrier
├── tracking_number: string (nullable)
├── -- Địa chỉ giao hàng
├── recipient_name: string
├── recipient_phone: string
├── delivery_address: string
├── province: string
├── district: string
├── ward: string
├── -- Thông tin kiện hàng
├── total_weight: decimal(10,3)      -- Tổng trọng lượng (kg)
├── total_packages: int              -- Số kiện
├── declared_value: decimal(18,4)   -- Giá trị khai báo (cho bảo hiểm)
├── -- Chi phí
├── shipping_fee: decimal(18,4)      -- Phí vận chuyển
├── cod_amount: decimal(18,4)        -- Tiền COD cần thu (nếu COD)
├── fee_payer: enum {1=Công ty, 2=Khách hàng}
├── -- Trạng thái
├── status: enum {1..9}
├── estimated_delivery_date: date
├── actual_delivery_date: date (nullable)
├── failure_reason: string (nullable)
├── -- Meta
├── branch_id: UUID
├── created_by / created_at
├── updated_by / updated_at
├── items: ShippingOrderItem[]
└── tracking_history: ShippingTracking[]
```

**Phương thức:**
- `pack()` → status 1→2
- `handover(tracking_number)` → status 2→3, ghi tracking_number
- `markInTransit()` → status 3→4
- `confirmDelivery(date)` → status →5, ghi actual_delivery_date
- `markFailed(reason)` → status →6, ghi failure_reason
- `initiateReturn()` → status →7, tạo ReturnShipment
- `confirmReturnToWarehouse()` → status →8, tạo StockReceipt
- `cancel()` → status →9, chỉ khi ≤ 3
- `calculateFee()` → tra ShippingCarrierFeeRule theo tuyến + trọng lượng

---

### 2.4 ShippingOrderItem

```
ShippingOrderItem
├── id: UUID
├── shipping_order_id: UUID
├── product_id: UUID → Product
├── unit_id: UUID → UnitOfMeasure
├── quantity: decimal(18,4)
├── weight: decimal(10,3)       -- Trọng lượng per kiện (kg)
└── description: string
```

---

### 2.5 ShippingTracking

```
ShippingTracking
├── id: UUID
├── shipping_order_id: UUID
├── event_time: datetime
├── status: enum {các trạng thái}
├── location: string (nullable)
├── description: string
├── source: enum {1=Hệ thống, 2=Nhân viên, 3=API carrier}
└── created_by: UUID
```

---

### 2.6 ReturnShipment

```
ReturnShipment
├── id: UUID
├── document_number: string
├── document_date: date
├── shipping_order_id: UUID → ShippingOrder
├── return_reason: string
├── return_type: enum {1=KH từ chối, 2=Sai địa chỉ, 3=Hàng hỏng, 4=Khác}
├── return_fee: decimal(18,4)   -- Phí hoàn hàng
├── status: enum {1=Đang hoàn, 2=Đã nhận kho, 3=Hủy}
├── received_date: date (nullable)
├── branch_id: UUID
└── created_by / created_at
```

---

### 2.7 ShippingCost

```
ShippingCost
├── id: UUID
├── shipping_order_id: UUID → ShippingOrder
├── cost_type: enum {1=Phí giao, 2=Phí hoàn, 3=Phí đóng gói, 4=Khác}
├── amount: decimal(18,4)
├── fee_payer: enum {1=Công ty, 2=Khách hàng}
├── is_reconciled: bool
├── reconciliation_id: UUID (nullable)
└── notes: text
```

---

### 2.8 ShippingReconciliation

```
ShippingReconciliation
├── id: UUID
├── document_number: string
├── carrier_id: UUID → ShippingCarrier
├── period_from: date
├── period_to: date
├── total_amount_expected: decimal(18,4) -- Theo hệ thống
├── total_amount_carrier: decimal(18,4)  -- Theo hóa đơn carrier
├── difference: decimal(18,4)
├── status: enum {1=Nháp, 2=Đã đối soát, 3=Hủy}
├── purchase_invoice_id: UUID (nullable) -- HĐ mua phí VC
├── branch_id: UUID
├── created_by / created_at
└── lines: ShippingReconciliationLine[]
```

---

## 3. SƠ ĐỒ QUAN HỆ

```
SalesOrder / SalesInvoice
    │ (source_id)
    │
    └──1:N── ShippingOrder ──N── ShippingOrderItem ──1── Product
                │
                ├──1:N── ShippingTracking
                │
                ├──1:1── ReturnShipment
                │             └──1── StockReceipt (module Kho)
                │
                └──1:N── ShippingCost ──N:1── ShippingReconciliation
                                                    │
                                                    └──1── PurchaseInvoice (module Purchase)

ShippingCarrier ──1:N── ShippingCarrierFeeRule
ShippingCarrier ──1:N── ShippingOrder
ShippingCarrier ──1:N── ShippingReconciliation
```

---

## 4. SỰ KIỆN (DOMAIN EVENTS)

| Sự kiện | Kích hoạt khi | Xử lý |
|---------|---------------|-------|
| `ShippingOrderCreated` | Tạo đơn vận chuyển | Log tracking, cập nhật SO status |
| `ShippingOrderHandedOver` | Bàn giao shipper | Log tracking với tracking_number |
| `ShippingOrderDelivered` | Giao hàng thành công | Cập nhật SO status → Hoàn thành |
| `ShippingOrderFailed` | Giao thất bại | Cảnh báo SALES_STAFF |
| `ReturnShipmentConfirmed` | Nhận hàng hoàn về kho | Tạo StockReceipt |
| `ShippingCostPosted` | Hạch toán phí VC | Tạo JournalVoucher (Nợ 6411/Có 331) |
| `ReconciliationCompleted` | Đối soát xong | Tạo PurchaseInvoice phí VC |

---

## 5. SERVICE LAYER

### 5.1 ShippingFeeCalculator

```
ShippingFeeCalculator.calculate(
    carrier_id, from_province, to_province, weight, declared_value
) → estimated_fee

Logic:
  1. Tìm rule khớp: carrier_id + tuyến + weight range
  2. Nếu không có rule: dùng default_fee của carrier
  3. Áp dụng insurance fee nếu declared_value > threshold
```

### 5.2 TrackingIntegrationService

```
TrackingIntegrationService.pullStatus(shipping_order_id) → TrackingUpdate

- Gọi API của carrier nếu có api_endpoint
- Parse response, map sang status nội bộ
- Tạo ShippingTracking record
```
