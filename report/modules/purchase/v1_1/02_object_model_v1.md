# MODULE MUA HÀNG — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. DANH SÁCH ĐỐI TƯỢNG

| Đối tượng | Lớp | Mô tả |
|-----------|-----|-------|
| PurchaseOrder | Aggregate Root | Đơn đặt hàng mua |
| PurchaseOrderLine | Entity | Dòng chi tiết PO |
| PurchaseInvoice | Aggregate Root | Hóa đơn mua hàng |
| PurchaseInvoiceLine | Entity | Dòng chi tiết hóa đơn |
| PurchaseReturn | Aggregate Root | Phiếu trả hàng mua |
| PurchaseReturnLine | Entity | Dòng chi tiết trả hàng |
| SupplierPayable | Entity | Công nợ phải trả NCC |
| SupplierPayment | Aggregate Root | Phiếu chi thanh toán NCC |
| SupplierPaymentAllocation | Entity | Phân bổ thanh toán vào hóa đơn |
| Supplier | Value Object (ref) | Tham chiếu từ partners |
| Product | Value Object (ref) | Tham chiếu từ products |
| Warehouse | Value Object (ref) | Tham chiếu từ warehouses |

---

## 2. CHI TIẾT TỪNG ĐỐI TƯỢNG

### 2.1 PurchaseOrder

```
PurchaseOrder
├── id: UUID
├── document_number: string       -- Số PO tự động, format PO-YYYY-NNNNN
├── document_date: date
├── supplier_id: UUID → Partner
├── warehouse_id: UUID → Warehouse (nullable)
├── payment_term_id: UUID → PaymentTerm (nullable)
├── expected_receipt_date: date (nullable)
├── description: text
├── subtotal: decimal(18,4)       -- Tổng chưa thuế, chưa CK
├── tax_amount: decimal(18,4)
├── total_amount: decimal(18,4)   -- = subtotal + tax_amount
├── status: enum {1,2,3,4,5,6}
├── branch_id: UUID → Branch
├── created_by / created_at
├── updated_by / updated_at
├── is_active: bool
└── lines: PurchaseOrderLine[]
```

**Phương thức:**
- `confirm()` → status 1→2, validate dòng hàng
- `supplierConfirm()` → status 2→3
- `cancel(reason)` → status →6, chỉ khi chưa nhận hàng
- `calculateTotals()` → tính lại subtotal, tax_amount, total_amount
- `getReceivingProgress()` → % đã nhận theo số lượng

---

### 2.2 PurchaseOrderLine

```
PurchaseOrderLine
├── id: UUID
├── order_id: UUID → PurchaseOrder
├── line_number: int
├── product_id: UUID → Product
├── unit_id: UUID → UnitOfMeasure
├── quantity: decimal(18,4)          -- Số lượng đặt
├── unit_price: decimal(18,4)
├── tax_rate: decimal(10,6)
├── tax_amount: decimal(18,4)
├── amount: decimal(18,4)             -- = quantity × unit_price + tax_amount
├── quantity_received: decimal(18,4)  -- Theo dõi nhận hàng
└── description: string
```

**Phương thức:**
- `calculateAmount()` → quantity × unit_price × (1 + tax_rate)
- `getRemainingQuantity()` → quantity - quantity_received
- `isFullyReceived()` → quantity_received >= quantity

---

### 2.3 PurchaseInvoice

```
PurchaseInvoice
├── id: UUID
├── document_number: string           -- PI-YYYY-NNNNN
├── document_date: date
├── supplier_invoice_number: string   -- Số HĐ của NCC
├── supplier_invoice_date: date
├── supplier_id: UUID → Partner
├── order_id: UUID → PurchaseOrder (nullable)
├── warehouse_id: UUID → Warehouse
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
├── is_posted: bool                   -- Đã hạch toán kế toán
├── branch_id: UUID → Branch
├── created_by / created_at
├── updated_by / updated_at
└── lines: PurchaseInvoiceLine[]
```

**Phương thức:**
- `confirm()` → kích hoạt chuỗi sự kiện: nhập kho + bút toán + tạo payable
- `cancel()` → đảo ngược: xuất kho hoàn + đảo bút toán + cập nhật payable
- `calculateTotals()` → tính subtotal, tax, total, remaining
- `updatePaymentStatus()` → cập nhật status dựa trên amount_remaining
- `generateJournalVoucher()` → tạo chứng từ kế toán tự động
- `createStockReceipt()` → tạo phiếu nhập kho

---

### 2.4 PurchaseInvoiceLine

```
PurchaseInvoiceLine
├── id: UUID
├── invoice_id: UUID → PurchaseInvoice
├── line_number: int
├── product_id: UUID → Product
├── unit_id: UUID → UnitOfMeasure
├── quantity: decimal(18,4)
├── unit_price: decimal(18,4)
├── discount_rate: decimal(10,6)
├── discount_amount: decimal(18,4)
├── tax_rate: decimal(10,6)
├── tax_amount: decimal(18,4)
└── amount: decimal(18,4)
```

---

### 2.5 PurchaseReturn

```
PurchaseReturn
├── id: UUID
├── document_number: string       -- PR-YYYY-NNNNN
├── document_date: date
├── invoice_id: UUID → PurchaseInvoice (nullable)
├── supplier_id: UUID → Partner
├── warehouse_id: UUID → Warehouse
├── return_method: enum {1=Hoàn tiền, 2=Trừ công nợ, 3=Đổi hàng}
├── total_amount: decimal(18,4)
├── status: enum {1=Nháp, 2=Đã xác nhận, 3=Hủy}
├── description: text
├── branch_id: UUID
├── created_by / created_at
└── lines: PurchaseReturnLine[]
```

**Phương thức:**
- `confirm()` → tạo stock_issue (xuất kho hoàn), cập nhật payable, đảo bút toán

---

### 2.6 SupplierPayable

```
SupplierPayable
├── id: UUID
├── supplier_id: UUID → Partner
├── invoice_id: UUID → PurchaseInvoice
├── invoice_date: date
├── due_date: date
├── original_amount: decimal(18,4)
├── amount_paid: decimal(18,4)
├── amount_remaining: decimal(18,4)
├── status: enum {1=Chưa trả, 2=Trả 1 phần, 3=Đã trả đủ, 4=Quá hạn}
└── branch_id: UUID
```

**Phương thức:**
- `applyPayment(amount)` → cập nhật amount_paid, amount_remaining, status
- `isOverdue()` → due_date < today AND amount_remaining > 0
- `getAgingBucket()` → trả về nhóm tuổi nợ (0-30, 31-60, 61-90, >90)

---

### 2.7 SupplierPayment

```
SupplierPayment
├── id: UUID
├── document_number: string       -- SP-YYYY-NNNNN
├── document_date: date
├── supplier_id: UUID → Partner
├── payment_method: enum {1=TM, 2=CK}
├── amount: decimal(18,4)
├── bank_account_id: UUID (nullable)
├── description: text
├── branch_id: UUID
├── created_by / created_at
└── allocations: SupplierPaymentAllocation[]
```

---

### 2.8 SupplierPaymentAllocation

```
SupplierPaymentAllocation
├── id: UUID
├── payment_id: UUID → SupplierPayment
├── invoice_id: UUID → PurchaseInvoice
└── amount: decimal(18,4)
```

---

## 3. SƠ ĐỒ QUAN HỆ ĐỐI TƯỢNG

```
Partner (NCC)
    │1
    │
    ├───N── PurchaseOrder ──N── PurchaseOrderLine ──1── Product
    │           │
    │           │(order_id, nullable)
    │           │
    ├───N── PurchaseInvoice ──N── PurchaseInvoiceLine ──1── Product
    │           │                       │
    │           │                       └──1── UnitOfMeasure
    │           │
    │           ├──1── SupplierPayable
    │           │           │
    │           │           └──N── SupplierPaymentAllocation ──N──1── SupplierPayment
    │           │
    │           └──1── StockReceipt (module Kho)
    │
    └───N── PurchaseReturn ──N── PurchaseReturnLine
                │
                └──1── StockIssue (module Kho)

PurchaseInvoice ──1── JournalVoucher (module Kế toán)
SupplierPayment ──1── CashPayment (module Quỹ)
```

---

## 4. SỰ KIỆN (DOMAIN EVENTS)

| Sự kiện | Kích hoạt khi | Xử lý |
|---------|---------------|-------|
| `PurchaseInvoiceConfirmed` | Xác nhận hóa đơn mua | Tạo StockReceipt, JournalVoucher, SupplierPayable |
| `PurchaseInvoiceCancelled` | Hủy hóa đơn đã xác nhận | Đảo StockReceipt, Đảo JournalVoucher, Cập nhật SupplierPayable |
| `SupplierPaymentCreated` | Tạo phiếu chi NCC | Cập nhật SupplierPayable(s), Tạo CashPayment, Sinh bút toán |
| `PurchaseReturnConfirmed` | Xác nhận trả hàng mua | Tạo StockIssue, Cập nhật SupplierPayable, Đảo bút toán |
| `PurchaseOrderFullyReceived` | Nhận đủ hàng theo PO | Cập nhật PO status → Hoàn thành |

---

## 5. TRẠNG THÁI VÀ CHUYỂN TIẾP

### PurchaseOrder State Machine

```
[1-Mới] ──confirm()──► [2-Đã gửi NCC] ──supplierConfirm()──► [3-NCC xác nhận]
   │                         │                                       │
cancel()                  cancel()                             startReceiving()
   │                         │                                       │
[6-Hủy]                   [6-Hủy]                         [4-Đang nhận hàng]
                                                                     │
                                                              allReceived()
                                                                     │
                                                            [5-Hoàn thành]
```

### PurchaseInvoice State Machine

```
[1-Nháp] ──confirm()──► [2-Đã xác nhận] ──partialPay──► [3-TT 1 phần]
    │                          │                                │
  delete()                  cancel()                        fullPay()
    │                          │                                │
 [deleted]                  [5-Hủy]                   [4-Đã TT đủ]
```
