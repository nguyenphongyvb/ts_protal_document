# MODULE PUR — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. BIỂU ĐỒ QUAN HỆ

```
sys_profiles (SUPPLIER)
        │
        ├── pur_purchase_orders ──► pur_purchase_order_lines ──► inv_products
        │         │
        │         ▼
        ├── pur_purchase_invoices ──► pur_purchase_invoice_lines ──► inv_products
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

### PurchaseInvoice (pur_purchase_invoices)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số chứng từ nội bộ |
| supplier_invoice_number | VARCHAR(100) | Số hóa đơn của NCC |
| supplier_id | CHAR(36) | FK → sys_profiles (SUPPLIER) |
| subtotal | DECIMAL(18,4) | Tổng trước thuế |
| tax_amount | DECIMAL(18,4) | VAT đầu vào |
| total_amount | DECIMAL(18,4) | = subtotal + tax |
| is_posted | TINYINT(1) | Đã ghi sổ |
| status | TINYINT | 1=Nháp, 2=Đã duyệt, 3=Đã ghi sổ, 4=Hủy, 5=TT 1 phần, 6=Đã TT |

### SupplierPayable (pur_supplier_payables)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| invoice_id | CHAR(36) | FK → pur_purchase_invoices |
| original_amount | DECIMAL(18,4) | Tổng ban đầu |
| amount_paid | DECIMAL(18,4) | Đã thanh toán |
| amount_remaining | DECIMAL(18,4) | Còn phải trả |
| due_date | DATE | Ngày đến hạn |
| status | TINYINT | 1=Chưa TT, 2=TT 1 phần, 3=Đã TT, 4=Hủy |

### SupplierPayment (pur_supplier_payments)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| supplier_id | CHAR(36) | FK → sys_profiles |
| payment_method | TINYINT | 1=TM, 2=CK, 3=Séc |
| cash_payment_id | CHAR(36) NULL | FK → fnd_cash_payments |
| total_amount | DECIMAL(18,4) | Số tiền chi |

---

## III. LUỒNG TRẠNG THÁI

### Hóa đơn mua hàng

```
Nháp (1) → Đã duyệt (2) → Đã ghi sổ (3) ─────────────→ Hủy (4)
                                  │
                      ┌───────────┴────────────┐
                      │                        │
             TT 1 phần (5)              Đã TT đủ (6)
```

**Khi ghi sổ (PURCHASE_INVOICE_POSTED):**
1. Tạo `pur_supplier_payables`
2. INSERT `bus_event_queue {PURCHASE_INVOICE_POSTED}` (trong cùng TX)
3. [Async] INV: tạo `inv_stock_receipts` (nhập kho + tính giá bình quân)
4. [Async] ACC: journal Dr 156+1331 / Cr 331

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SYS | `supplier_id` → `sys_profiles` (type=SUPPLIER) |
| INV | `PURCHASE_INVOICE_POSTED` → INV tạo stock_receipt |
| FND | `cash_payment_id` → `fnd_cash_payments` |
| ACC | Nhận PURCHASE_INVOICE_POSTED → journal mua hàng |
| SHP | `shp_reconciliations.purchase_invoice_id` → `pur_purchase_invoices.id` |
