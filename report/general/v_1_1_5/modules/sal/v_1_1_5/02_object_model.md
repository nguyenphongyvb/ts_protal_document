# MODULE SAL — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:** SAL-RT (SalesReturn) và SAL-AR (CustomerReceivable) được tách thành 2 nhóm đối tượng độc lập với quan hệ rõ ràng; không có liên kết trực tiếp từ SalesReturn sang CustomerReceivable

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
        │         └── sal_invoice_technical_staff ──► usr_users (KTV)
        │
        │   ═══════════════════════════════════════════════════════
        │   NHÓM SAL-AR (Công nợ phải thu — ĐỘC LẬP)
        │   ═══════════════════════════════════════════════════════
        ├── sal_customer_receivables ◄── (created when invoice posted, credit)
        │         │
        │         └── sal_customer_receipts ──► sal_customer_receipt_allocations
        │                   └──► fnd_cash_receipts (cash_receipt_id)
        │
        │   ═══════════════════════════════════════════════════════
        │   NHÓM SAL-RT (Trả hàng bán — ĐỘC LẬP)
        │   ═══════════════════════════════════════════════════════
        └── sal_sales_returns ──► sal_sales_return_lines
                  └──► inv_stock_receipts (stock_receipt_id)
                        [chỉ khi sale_type=product]

sal_sales_returns ──X──► sal_customer_receivables
  (KHÔNG liên kết trực tiếp — điều chỉnh AR qua chứng từ rõ ràng)
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### SalesInvoice (sal_sales_invoices)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số hóa đơn, unique per branch |
| customer_id | CHAR(36) | FK → sys_profiles (CUSTOMER) |
| quotation_id | CHAR(36) NULL | FK → sal_quotations.id |
| sale_type | ENUM('product','service') | Thương mại hay dịch vụ |
| delivery_type | ENUM('at_place','delivery') | Tại chỗ hay vận chuyển |
| payment_method | ENUM('cash','bank','credit') | Phương thức thanh toán |
| bank_account_id | CHAR(36) NULL | FK → sys_bank_accounts.id |
| warehouse_id | CHAR(36) NULL | FK → inv_warehouses (NULL khi service) |
| sales_staff_id | CHAR(36) NULL | NV kinh doanh |
| technical_staff_id | CHAR(36) NULL | NV kỹ thuật chính (chỉ service) |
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

### InvoiceTechnicalStaff (sal_invoice_technical_staff)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| invoice_id | CHAR(36) | FK → sal_sales_invoices.id |
| staff_id | CHAR(36) | FK → usr_users.id — NV kỹ thuật |
| role | ENUM('main','support') | Vai trò: chính hoặc hỗ trợ |
| commission_rate | DECIMAL(5,4) NULL | Tỷ lệ hoa hồng (0.1 = 10%) |
| revenue_share | DECIMAL(18,4) NULL | Doanh thu được phân bổ = total × commission_rate |
| note | VARCHAR(255) NULL | Ghi chú |

**Bất biến:** Tổng `commission_rate` các KTV của 1 hóa đơn ≤ 1.0 (100%)

### Quotation (sal_quotations)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| sale_type | ENUM('product','service') | Thương mại hay dịch vụ |
| delivery_type | ENUM('at_place','delivery') | Tại chỗ hay vận chuyển |
| sales_staff_id | CHAR(36) NULL | NV kinh doanh |
| technical_staff_id | CHAR(36) NULL | NV kỹ thuật chính (service) |
| valid_until | DATE NULL | Ngày hết hiệu lực |

---

## III. NHÓM ĐỐI TƯỢNG SAL-RT (Trả hàng bán — ĐỘC LẬP)

### SalesReturn (sal_sales_returns)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số phiếu trả hàng, unique per branch |
| customer_id | CHAR(36) | FK → sys_profiles (CUSTOMER) |
| invoice_id | CHAR(36) NULL | FK → sal_sales_invoices.id (hóa đơn gốc) |
| return_date | DATE | Ngày trả hàng |
| reason | TEXT NULL | Lý do trả hàng |
| total_amount | DECIMAL(18,4) | Tổng giá trị hàng trả |
| refund_method | ENUM('cash','bank','credit_note') | Phương thức hoàn tiền |
| stock_receipt_id | CHAR(36) NULL | FK → inv_stock_receipts.id (chỉ product) |
| status | TINYINT | 1=Nháp, 2=Đã xác nhận, 3=Hủy |
| branch_id | CHAR(36) | Chi nhánh |

**Ràng buộc:**
- Liên kết kho (`stock_receipt_id`) CHỈ tồn tại khi `sale_type=product` của hóa đơn gốc
- `sal_sales_returns` KHÔNG FK trực tiếp sang `sal_customer_receivables`
- Điều chỉnh số dư AR phải qua chứng từ rõ ràng (phiếu chi / bút toán)

---

## IV. NHÓM ĐỐI TƯỢNG SAL-AR (Công nợ phải thu — ĐỘC LẬP)

### CustomerReceivable (sal_customer_receivables)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| customer_id | CHAR(36) | FK → sys_profiles (CUSTOMER) |
| invoice_id | CHAR(36) | FK → sal_sales_invoices.id |
| total_amount | DECIMAL(18,4) | Tổng giá trị công nợ ban đầu |
| amount_paid | DECIMAL(18,4) | Đã thanh toán |
| amount_remaining | DECIMAL(18,4) | Còn nợ = total - paid |
| due_date | DATE NULL | Ngày đến hạn theo payment_terms |
| status | TINYINT | 1=Chưa TT, 2=TT một phần, 3=Đã TT, 4=Hủy |
| branch_id | CHAR(36) | Chi nhánh |

**Bất biến:** `amount_remaining = total_amount - amount_paid` (CHECK >= 0)

**Nguồn cập nhật hợp lệ:**
- Tạo: khi ghi sổ hóa đơn `payment_method=credit`
- Giảm: khi có `sal_customer_receipt_allocations` (phiếu thu tiền)
- Điều chỉnh: khi có `SAL-AR-04` (bút toán điều chỉnh rõ ràng)
- **KHÔNG cập nhật tự động từ `sal_sales_returns`**

### CustomerReceipt (sal_customer_receipts)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| customer_id | CHAR(36) | FK → sys_profiles (CUSTOMER) |
| receipt_date | DATE | Ngày thu |
| total_amount | DECIMAL(18,4) | Tổng tiền thu |
| payment_method | ENUM('cash','bank') | Phương thức |
| cash_receipt_id | CHAR(36) NULL | FK → fnd_cash_receipts.id |
| branch_id | CHAR(36) | Chi nhánh |

### CustomerReceiptAllocation (sal_customer_receipt_allocations)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| receipt_id | CHAR(36) | FK → sal_customer_receipts.id |
| receivable_id | CHAR(36) | FK → sal_customer_receivables.id |
| allocated_amount | DECIMAL(18,4) | Số tiền phân bổ cho công nợ này |

---

## V. LUỒNG TRẠNG THÁI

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
    │       ├── EMIT: SALE_CASH/BANK/CREDIT (→ ACC: TK 5111)
    │       ├── EMIT: SALE_COST_OF_GOODS    (→ ACC: Dr 632 Cr 156)
    │       └── [payment=credit] → INSERT sal_customer_receivables (SAL-AR)
    │
    └── [sale_type = service]
            ├── EMIT: SALE_SERVICE_CASH/BANK/CREDIT (→ ACC: TK 5113)
            └── [payment=credit] → INSERT sal_customer_receivables (SAL-AR)
```

### Phiếu trả hàng (SAL-RT — độc lập)

```
Nháp (1) → Đã xác nhận (2) ─→ [Nếu product: stock_receipt tạo]
                                [Hoàn tiền qua FND hoặc bút toán ACC]
         → Hủy (3)
```

### Công nợ phải thu (SAL-AR — độc lập)

```
Chưa TT (1) → TT một phần (2) → Đã TT (3)
            ↑                  ↑
      [sal_customer_receipt_allocations]
```

---

## VI. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SYS | `customer_id` → `sys_profiles` (type=CUSTOMER) |
| USR | `sales_staff_id`, `technical_staff_id` → `usr_users.id` |
| INV | `SALE_CREDIT` → INV tạo stock_issue **[chỉ khi product]**; `sal_sales_returns.stock_receipt_id` → inv_stock_receipts |
| FND | `cash_receipt_id` → `fnd_cash_receipts`; phiếu hoàn tiền qua FND |
| ACC | Nhận SALE_* → journal bán hàng (TK 5111 hoặc 5113 tùy sale_type) |
| SHP | `shp_orders.source_id` → `sal_sales_invoices.id` **[khi delivery_type=delivery]** |
| PRL | `sal_invoice_technical_staff.revenue_share` → PRL tính hoa hồng KTV |
