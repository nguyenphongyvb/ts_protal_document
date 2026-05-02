# MODULE SAL — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:** Thêm `sale_type`, `delivery_type`, `technical_staff_id` vào các đối tượng chính; bảng mới `sal_invoice_technical_staff`; cập nhật luồng sự kiện phân nhánh dịch vụ/thương mại

---

## I. BIỂU ĐỒ QUAN HỆ

```
sys_profiles (CUSTOMER)
        │
        ├── sal_quotations ──► sal_quotation_lines ──► inv_products
        │         │  (sale_type, delivery_type)
        │         ▼
        ├── sal_sales_invoices ──► sal_sales_invoice_lines ──► inv_products
        │         │  (sale_type, delivery_type,
        │         │   sales_staff_id, technical_staff_id)
        │         │
        │         ├── sal_invoice_technical_staff ──► usr_users (KTV)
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
                        [chỉ khi sale_type=product]

usr_users ──► sal_invoice_technical_staff ◄── sal_sales_invoices
              (staff_id, commission_rate, revenue_share)
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### SalesInvoice (sal_sales_invoices) — *cập nhật*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số hóa đơn, unique per branch |
| customer_id | CHAR(36) | FK → sys_profiles (CUSTOMER) |
| quotation_id | CHAR(36) NULL | FK → sal_quotations.id |
| sale_type | ENUM('product','service') | **MỚI** — Thương mại hay dịch vụ |
| delivery_type | ENUM('at_place','delivery') | **MỚI** — Tại chỗ hay vận chuyển |
| payment_method | ENUM('cash','bank','credit') | Phương thức thanh toán |
| bank_account_id | CHAR(36) NULL | FK → sys_bank_accounts.id |
| warehouse_id | CHAR(36) NULL | FK → inv_warehouses (NULL khi service) |
| sales_staff_id | CHAR(36) NULL | NV kinh doanh |
| technical_staff_id | CHAR(36) NULL | **MỚI** — NV kỹ thuật chính (service) |
| subtotal | DECIMAL(18,4) | Trước thuế + giảm giá |
| tax_amount | DECIMAL(18,4) | Tổng VAT |
| discount_amount | DECIMAL(18,4) | Chiết khấu |
| total_amount | DECIMAL(18,4) | = subtotal + tax - discount |
| is_posted | TINYINT(1) | Đã ghi sổ |
| status | TINYINT | 1=Nháp, 2=Đã ghi sổ, 3=Hủy, 4=TT một phần, 5=Đã TT |

**Bất biến:** `total_amount = subtotal + tax_amount - discount_amount`

**Ràng buộc:**
- `sale_type='product'` → `warehouse_id` NOT NULL
- `sale_type='service'` → `warehouse_id` NULL; `technical_staff_id` có thể có giá trị

### InvoiceTechnicalStaff (sal_invoice_technical_staff) — *MỚI*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| invoice_id | CHAR(36) | FK → sal_sales_invoices.id |
| staff_id | CHAR(36) | FK → usr_users.id — NV kỹ thuật |
| role | ENUM('main','support') | Vai trò: chính hoặc hỗ trợ |
| commission_rate | DECIMAL(5,4) NULL | Tỷ lệ hoa hồng (0.1 = 10%) |
| revenue_share | DECIMAL(18,4) NULL | Doanh thu được phân bổ = total × commission_rate |
| note | VARCHAR(255) NULL | Ghi chú |

**Bất biến:** Tổng `commission_rate` các KTV của 1 hóa đơn ≤ 1.0 (100%)

### Quotation (sal_quotations) — *cập nhật*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| sale_type | ENUM('product','service') | **MỚI** |
| delivery_type | ENUM('at_place','delivery') | **MỚI** |
| sales_staff_id | CHAR(36) NULL | NV kinh doanh |
| technical_staff_id | CHAR(36) NULL | **MỚI** — NV kỹ thuật chính (service) |
| valid_until | DATE NULL | Ngày hết hiệu lực |

### CustomerReceivable (sal_customer_receivables)

*(Không thay đổi từ v1.1.2)*

### CustomerReceipt (sal_customer_receipts)

*(Không thay đổi từ v1.1.2)*

---

## III. LUỒNG TRẠNG THÁI

### Hóa đơn bán hàng

```
Nháp (1) → Đã ghi sổ (2) ─────────────→ Hủy (3)
                    │
        ┌───────────┴────────────┐
        │                        │
TT một phần (4)           Đã TT đủ (5)
```

### Khi ghi sổ — Phân nhánh theo sale_type

```
is_posted = 1
    │
    ├── [sale_type = product]
    │       │
    │       ├── EMIT: SALE_CASH/BANK/CREDIT (→ ACC: TK 5111)
    │       ├── EMIT: SALE_COST_OF_GOODS    (→ ACC: Dr 632 Cr 156)
    │       └── [payment=cash/bank] → INSERT inv_stock_issues (đồng bộ)
    │           [payment=credit]    → EMIT sự kiện INV (async)
    │
    └── [sale_type = service]
            │
            ├── EMIT: SALE_SERVICE_CASH/BANK/CREDIT (→ ACC: TK 5113)
            └── [KHÔNG emit kho — dịch vụ không có hàng hóa vật chất]
```

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SYS | `customer_id` → `sys_profiles` (type=CUSTOMER) |
| USR | `sales_staff_id`, `technical_staff_id` → `usr_users.id` |
| INV | `SALE_CREDIT` → INV tạo stock_issue **[chỉ khi product]** |
| FND | `cash_receipt_id` → `fnd_cash_receipts` |
| ACC | Nhận SALE_* → journal bán hàng (TK 5111 hoặc 5113 tùy sale_type) |
| SHP | `shp_orders.source_id` → `sal_sales_invoices.id` **[khi delivery_type=delivery]** |
| PRL | `sal_invoice_technical_staff.revenue_share` → PRL tính hoa hồng KTV |
