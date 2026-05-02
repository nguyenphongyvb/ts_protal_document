# MODULE SAL — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. BIỂU ĐỒ QUAN HỆ

```
sys_profiles (CUSTOMER)
        │
        ├── sal_sales_orders ──► sal_sales_order_lines ──► inv_products
        │         │
        │         ▼
        ├── sal_sales_invoices ──► sal_sales_invoice_lines ──► inv_products
        │         │
        │    sal_customer_receivables
        │         │
        │    sal_customer_receipts ──► sal_customer_receipt_allocations
        │         │
        │         └──► fnd_cash_receipts (cash_receipt_id)
        │
        └── sal_sales_returns ──► sal_sales_return_lines
                  │
                  └──► inv_stock_receipts (stock_receipt_id)
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### SalesInvoice (sal_sales_invoices)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số hóa đơn, unique per branch |
| customer_id | CHAR(36) | FK → sys_profiles (CUSTOMER) |
| subtotal | DECIMAL(18,4) | Trước thuế + giảm giá |
| tax_amount | DECIMAL(18,4) | Tổng VAT |
| discount_amount | DECIMAL(18,4) | Chiết khấu |
| total_amount | DECIMAL(18,4) | = subtotal + tax - discount |
| is_posted | TINYINT(1) | Đã ghi sổ |
| status | TINYINT | 1=Nháp, 2=Đã duyệt, 3=Đã ghi sổ, 4=Hủy, 5=Thanh toán 1 phần, 6=Đã thanh toán |

**Bất biến:** `total_amount = subtotal + tax_amount - discount_amount` (CHECK constraint)

### CustomerReceivable (sal_customer_receivables)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| invoice_id | CHAR(36) | FK → sal_sales_invoices |
| original_amount | DECIMAL(18,4) | Tổng ban đầu |
| amount_paid | DECIMAL(18,4) | Đã thanh toán |
| amount_remaining | DECIMAL(18,4) | Còn lại = original - paid |
| due_date | DATE | Ngày đến hạn |
| status | TINYINT | 1=Chưa TT, 2=TT 1 phần, 3=Đã TT, 4=Hủy |

**Bất biến:** `amount_remaining = original_amount - amount_paid` (app layer)

### CustomerReceipt (sal_customer_receipts)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| customer_id | CHAR(36) | FK → sys_profiles |
| payment_method | TINYINT | 1=TM, 2=CK, 3=Séc |
| cash_receipt_id | CHAR(36) NULL | FK → fnd_cash_receipts (khi TM) |
| total_amount | DECIMAL(18,4) | Số tiền nhận |

---

## III. LUỒNG TRẠNG THÁI

### Hóa đơn bán hàng

```
Nháp (1) → Đã duyệt (2) → Đã ghi sổ (3) ─────────────→ Hủy (4)
                                  │
                      ┌───────────┴────────────┐
                      │                        │
             TT 1 phần (5)              Đã TT đủ (6)
```

**Khi ghi sổ (is_posted = 1 → INVOICE_POSTED):**
1. Tạo `sal_customer_receivables`
2. INSERT `bus_event_queue {INVOICE_POSTED}` (trong cùng TX)
3. [Async] INV: tạo `inv_stock_issues`
4. [Async] ACC: tạo journal Dr 131 / Cr 511+3331

**Khi hủy hóa đơn đã ghi sổ:**
1. Chỉ tạo phiếu trả hàng, không hủy trực tiếp
2. Hoặc: tạo bút toán đảo + rollback stock

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SYS | `customer_id` → `sys_profiles` (type=CUSTOMER) |
| INV | `INVOICE_POSTED` → INV tạo stock_issue |
| FND | `cash_receipt_id` → `fnd_cash_receipts` (khi thu TM/CK) |
| ACC | Nhận INVOICE_POSTED → journal bán hàng |
| SHP | `shp_orders.source_id` → `sal_sales_invoices.id` |
