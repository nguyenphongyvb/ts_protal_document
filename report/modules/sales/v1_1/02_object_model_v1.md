# MODULE BÁN HÀNG — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. DANH SÁCH ĐỐI TƯỢNG

| Đối tượng | Loại | Mô tả |
|-----------|------|-------|
| SalesOrder | Aggregate Root | Đơn đặt hàng bán |
| SalesOrderLine | Entity | Dòng chi tiết đơn hàng |
| SalesInvoice | Aggregate Root | Hóa đơn bán hàng |
| SalesInvoiceLine | Entity | Dòng chi tiết hóa đơn |
| SalesReturn | Aggregate Root | Phiếu trả hàng bán |
| SalesReturnLine | Entity | Dòng chi tiết trả hàng |
| CustomerReceivable | Entity | Công nợ phải thu KH |
| CustomerReceipt | Aggregate Root | Phiếu thu từ KH |
| CustomerReceiptAllocation | Entity | Phân bổ thanh toán |
| Customer | Value Object (ref) | Tham chiếu từ partners |
| Salesperson | Value Object (ref) | Tham chiếu từ users/partners |
| PriceList | Service | Dịch vụ tra bảng giá |

---

## 2. CHI TIẾT TỪNG ĐỐI TƯỢNG

### 2.1 SalesOrder

```
SalesOrder
├── id: UUID
├── document_number: string         -- SO-YYYY-NNNNN
├── document_date: date
├── customer_id: UUID → Partner
├── salesperson_id: UUID → User (nullable)
├── warehouse_id: UUID → Warehouse (nullable)
├── payment_term_id: UUID → PaymentTerm (nullable)
├── expected_delivery_date: date (nullable)
├── delivery_address: string
├── customer_note: text             -- Ghi chú gửi khách
├── internal_note: text             -- Ghi chú nội bộ
├── subtotal: decimal(18,4)
├── discount_amount: decimal(18,4)
├── tax_amount: decimal(18,4)
├── total_amount: decimal(18,4)
├── status: enum {1,2,3,4,5}
├── branch_id: UUID
├── created_by / created_at
├── updated_by / updated_at
└── lines: SalesOrderLine[]
```

**Phương thức:**
- `confirm()` → status 1→2, cập nhật reserved trong warehouse_inventory
- `cancel(reason)` → status →5, giải phóng reserved
- `createInvoice(lines?)` → tạo SalesInvoice từ đơn hàng
- `calculateTotals()` → tính lại subtotal, discount, tax, total
- `getDeliveryProgress()` → tính % dòng hàng đã chuyển sang HĐ

---

### 2.2 SalesOrderLine

```
SalesOrderLine
├── id: UUID
├── order_id: UUID → SalesOrder
├── line_number: int
├── product_id: UUID → Product
├── variant_id: UUID → ProductVariant (nullable)
├── unit_id: UUID → UnitOfMeasure
├── quantity: decimal(18,4)
├── unit_price: decimal(18,4)         -- Giá bán
├── discount_rate: decimal(10,6)
├── discount_amount: decimal(18,4)
├── tax_rate: decimal(10,6)
├── tax_amount: decimal(18,4)
├── amount: decimal(18,4)
├── quantity_delivered: decimal(18,4) -- Đã chuyển sang HĐ
└── description: string
```

**Phương thức:**
- `calculateAmount()` → qty × price × (1 - discount_rate) + tax
- `getRemainingQuantity()` → quantity - quantity_delivered

---

### 2.3 SalesInvoice

```
SalesInvoice
├── id: UUID
├── document_number: string           -- SI-YYYY-NNNNN
├── document_date: date
├── vat_invoice_number: string        -- Số HĐ GTGT (nullable)
├── vat_invoice_date: date
├── vat_invoice_series: string        -- Ký hiệu HĐ
├── customer_id: UUID → Partner
├── order_id: UUID → SalesOrder (nullable)
├── warehouse_id: UUID → Warehouse
├── salesperson_id: UUID → User (nullable)
├── payment_term_id: UUID → PaymentTerm
├── payment_method: enum {1=TM, 2=CK, 3=Ghi nợ}
├── due_date: date
├── subtotal: decimal(18,4)
├── discount_amount: decimal(18,4)
├── tax_amount: decimal(18,4)
├── total_amount: decimal(18,4)
├── amount_paid: decimal(18,4)
├── amount_remaining: decimal(18,4)
├── status: enum {1,2,3,4,5}
├── is_posted: bool
├── branch_id: UUID
└── lines: SalesInvoiceLine[]
```

**Phương thức:**
- `confirm()` → kích hoạt: stock_issue + journal_voucher + customer_receivable
- `cancel()` → đảo ngược: stock_receipt_return + reverse_journal
- `calculateTotals()` → tính subtotal, tax, total, remaining
- `updatePaymentStatus()` → cập nhật status theo amount_remaining
- `generateJournalVouchers()` → tạo 2 bút toán: doanh thu + giá vốn
- `createStockIssue()` → tạo phiếu xuất kho
- `getGrossMargin()` → (total_amount - cost_of_goods) / total_amount

---

### 2.4 SalesInvoiceLine

```
SalesInvoiceLine
├── id: UUID
├── invoice_id: UUID → SalesInvoice
├── line_number: int
├── product_id: UUID → Product
├── variant_id: UUID (nullable)
├── unit_id: UUID
├── quantity: decimal(18,4)
├── unit_price: decimal(18,4)
├── discount_rate: decimal(10,6)
├── discount_amount: decimal(18,4)
├── tax_rate: decimal(10,6)
├── tax_amount: decimal(18,4)
├── amount: decimal(18,4)             -- Doanh thu dòng hàng
├── cost_price: decimal(18,4)         -- Giá vốn BQ tại thời điểm xuất
├── cost_of_goods_amount: decimal(18,4) -- = quantity × cost_price
└── description: string
```

---

### 2.5 SalesReturn

```
SalesReturn
├── id: UUID
├── document_number: string
├── document_date: date
├── invoice_id: UUID → SalesInvoice (nullable)
├── customer_id: UUID → Partner
├── warehouse_id: UUID → Warehouse
├── return_method: enum {1=Hoàn TM, 2=Trừ CN, 3=CK, 4=Đổi hàng}
├── total_amount: decimal(18,4)
├── status: enum {1=Nháp, 2=Xác nhận, 3=Hủy}
├── description: text
├── branch_id: UUID
└── lines: SalesReturnLine[]
```

---

### 2.6 CustomerReceivable

```
CustomerReceivable
├── id: UUID
├── customer_id: UUID → Partner
├── invoice_id: UUID → SalesInvoice
├── invoice_date: date
├── due_date: date
├── original_amount: decimal(18,4)
├── amount_paid: decimal(18,4)
├── amount_remaining: decimal(18,4)
├── status: enum {1=Chưa thu, 2=Thu 1 phần, 3=Đã thu đủ, 4=Quá hạn}
└── branch_id: UUID
```

**Phương thức:**
- `applyReceipt(amount)` → cập nhật amount_paid, amount_remaining, status
- `isOverdue()` → due_date < today AND amount_remaining > 0
- `getAgingBucket()` → nhóm tuổi nợ

---

### 2.7 CustomerReceipt

```
CustomerReceipt
├── id: UUID
├── document_number: string
├── document_date: date
├── customer_id: UUID → Partner
├── payment_method: enum {1=TM, 2=CK, 3=Thẻ}
├── amount: decimal(18,4)
├── bank_account_id: UUID (nullable)
├── description: text
├── is_posted: bool
├── branch_id: UUID
├── created_by / created_at
└── allocations: CustomerReceiptAllocation[]
```

---

### 2.8 CustomerReceiptAllocation

```
CustomerReceiptAllocation
├── id: UUID
├── receipt_id: UUID → CustomerReceipt
├── invoice_id: UUID → SalesInvoice
└── amount: decimal(18,4)
```

---

## 3. SƠ ĐỒ QUAN HỆ

```
Partner (KH)
    │1
    │
    ├──N── SalesOrder ──N── SalesOrderLine ──1── Product
    │          │                │
    │          │          unit_id → UnitOfMeasure
    │          │
    │          │(order_id nullable)
    │          │
    ├──N── SalesInvoice ──N── SalesInvoiceLine ──1── Product
    │          │
    │          ├──1── CustomerReceivable
    │          │           │
    │          │           └──N── CustomerReceiptAllocation ──N──1── CustomerReceipt
    │          │
    │          └──1── StockIssue (module Kho)
    │          └──2── JournalVouchers (module Kế toán): doanh thu + giá vốn
    │
    └──N── SalesReturn ──N── SalesReturnLine
               └──1── StockReceipt (module Kho)

CustomerReceipt → CashReceipt (module Quỹ)
SalesOrder → ShippingOrder (module Shipping)
```

---

## 4. DỊCH VỤ DOMAIN (DOMAIN SERVICES)

### 4.1 PricingService

```
PricingService.resolvePrice(
    customer_id, product_id, unit_id, quantity, date, branch_id
) → unit_price

Ưu tiên:
  1. Bảng giá riêng cho KH (customer-specific price)
  2. Bảng giá theo nhóm KH
  3. Bảng giá mặc định chi nhánh
  4. Giá bán lẻ mặc định từ products.retail_price
```

### 4.2 StockAvailabilityService

```
StockAvailabilityService.checkAvailability(
    product_id, warehouse_id, quantity
) → { available: bool, current_stock: decimal, reserved: decimal }

Công thức: available_qty = quantity_on_hand - reserved
```

### 4.3 CreditLimitService

```
CreditLimitService.checkCredit(customer_id, new_invoice_amount) → {
    credit_limit: decimal,
    current_outstanding: decimal,
    after_invoice: decimal,
    is_exceeded: bool
}
```

---

## 5. SỰ KIỆN (DOMAIN EVENTS)

| Sự kiện | Kích hoạt khi | Xử lý |
|---------|---------------|-------|
| `SalesOrderConfirmed` | Xác nhận đơn hàng | Cập nhật warehouse_inventory.reserved |
| `SalesOrderCancelled` | Hủy đơn đã xác nhận | Giải phóng reserved |
| `SalesInvoiceConfirmed` | Xác nhận hóa đơn | StockIssue, JournalVoucher(×2), CustomerReceivable |
| `SalesInvoiceCancelled` | Hủy hóa đơn đã xác nhận | Đảo StockIssue, Đảo JournalVouchers |
| `CustomerReceiptCreated` | Tạo phiếu thu | Phân bổ vào receivables, Tạo CashReceipt, Sinh bút toán |
| `SalesReturnConfirmed` | Xác nhận trả hàng | StockReceipt hoàn, Đảo bút toán, Cập nhật receivables |
| `ShippingOrderRequested` | Tạo vận chuyển từ SO | Gửi event đến module Shipping |
