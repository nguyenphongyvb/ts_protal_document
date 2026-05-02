# MODULE SAL — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:**
- `sal_sales_invoices`: thêm `sale_type`, `delivery_type`, `technical_staff_id`; `warehouse_id` thành NULL cho dịch vụ
- `sal_quotations`: thêm `sale_type`, `delivery_type`, `technical_staff_id`
- Bảng mới: `sal_invoice_technical_staff`

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1.2 |
|------|-----------------|
| `sal_quotations` | Thêm `sale_type`, `delivery_type`, `technical_staff_id` |
| `sal_quotation_lines` | Không đổi |
| `sal_sales_invoices` | Thêm `sale_type`, `delivery_type`, `technical_staff_id`; `warehouse_id` NULL |
| `sal_sales_invoice_lines` | Không đổi |
| `sal_invoice_technical_staff` | **MỚI** — KTV tham gia dịch vụ |
| `sal_sales_returns` | Không đổi |
| `sal_sales_return_lines` | Không đổi |
| `sal_customer_receivables` | Không đổi |
| `sal_customer_receipts` | Không đổi |
| `sal_customer_receipt_allocations` | Không đổi |

---

## II. THIẾT KẾ CHI TIẾT

### `sal_quotations` *(cập nhật — thêm sale_type, delivery_type, technical_staff_id)*
```sql
CREATE TABLE sal_quotations (
    id                CHAR(36)      NOT NULL,
    document_number   VARCHAR(50)   NOT NULL,
    document_date     DATE          NOT NULL,
    valid_until       DATE          NULL,
    customer_id       CHAR(36)      NOT NULL COMMENT 'FK → sys_profiles.id (CUSTOMER)',
    sale_type         ENUM('product','service') NOT NULL DEFAULT 'product'
                      COMMENT 'product=Thương mại (bán hàng hóa); service=Dịch vụ',
    delivery_type     ENUM('at_place','delivery') NOT NULL DEFAULT 'at_place'
                      COMMENT 'at_place=KH tự lấy tại chỗ; delivery=Giao đến địa chỉ KH',
    warehouse_id      CHAR(36)      NULL     COMMENT 'NULL khi sale_type=service',
    payment_terms_id  CHAR(36)      NULL,
    sales_staff_id    CHAR(36)      NULL     COMMENT 'FK → usr_users.id — NV kinh doanh',
    technical_staff_id CHAR(36)     NULL     COMMENT 'FK → usr_users.id — NV kỹ thuật chính (service)',
    price_list_id     CHAR(36)      NULL,
    subtotal          DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount        DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount   DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    note              TEXT          NULL,
    status            TINYINT       NOT NULL DEFAULT 1
                      COMMENT '1=Nháp,2=Đã xác nhận,3=Chuyển HĐ,4=Hủy',
    branch_id         CHAR(36)      NOT NULL,
    created_by        CHAR(36)      NOT NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by        CHAR(36)      NULL,
    updated_at        DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_customer        (customer_id),
    INDEX idx_sales_staff     (sales_staff_id),
    INDEX idx_technical_staff (technical_staff_id),
    INDEX idx_date            (document_date),
    INDEX idx_status          (status),
    INDEX idx_sale_type       (sale_type),
    CONSTRAINT fk_qt_customer FOREIGN KEY (customer_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_qt_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_sales_invoices` *(cập nhật — thêm sale_type, delivery_type, technical_staff_id; warehouse_id NULL)*
```sql
CREATE TABLE sal_sales_invoices (
    id                 CHAR(36)      NOT NULL,
    document_number    VARCHAR(50)   NOT NULL,
    document_date      DATE          NOT NULL,
    customer_id        CHAR(36)      NOT NULL,
    quotation_id       CHAR(36)      NULL     COMMENT 'FK → sal_quotations.id',
    sale_type          ENUM('product','service') NOT NULL DEFAULT 'product'
                       COMMENT 'product=Bán hàng hóa (xuất kho, TK 5111); service=Dịch vụ (không kho, TK 5113)',
    delivery_type      ENUM('at_place','delivery') NOT NULL DEFAULT 'at_place'
                       COMMENT 'at_place=Tại chỗ; delivery=Vận chuyển (liên kết SHP)',
    warehouse_id       CHAR(36)      NULL     COMMENT 'NULL khi sale_type=service; NOT NULL khi product',
    payment_method     ENUM('cash','bank','credit') NOT NULL DEFAULT 'credit',
    bank_account_id    CHAR(36)      NULL,
    payment_terms_id   CHAR(36)      NULL,
    sales_staff_id     CHAR(36)      NULL     COMMENT 'FK → usr_users.id — NV kinh doanh',
    technical_staff_id CHAR(36)      NULL     COMMENT 'FK → usr_users.id — NV kỹ thuật chính (chỉ service)',
    subtotal           DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount       DECIMAL(18,4) NOT NULL DEFAULT 0,
    status             TINYINT       NOT NULL DEFAULT 1
                       COMMENT '1=Nháp,2=Đã ghi sổ,3=Hủy,4=TT một phần,5=TT đủ',
    is_posted          TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id          CHAR(36)      NOT NULL,
    created_by         CHAR(36)      NOT NULL,
    created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by         CHAR(36)      NULL,
    updated_at         DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_customer        (customer_id),
    INDEX idx_sales_staff     (sales_staff_id),
    INDEX idx_technical_staff (technical_staff_id),
    INDEX idx_date            (document_date),
    INDEX idx_status          (status),
    INDEX idx_sale_type       (sale_type),
    INDEX idx_delivery_type   (delivery_type),
    CONSTRAINT fk_si_customer FOREIGN KEY (customer_id)   REFERENCES sys_profiles(id),
    CONSTRAINT fk_si_bank     FOREIGN KEY (bank_account_id) REFERENCES sys_bank_accounts(id),
    CONSTRAINT fk_si_branch   FOREIGN KEY (branch_id)     REFERENCES sys_branches(id),
    -- Ràng buộc: hàng hóa phải có kho; dịch vụ không cần kho
    CONSTRAINT chk_si_warehouse CHECK (
        (sale_type = 'product' AND warehouse_id IS NOT NULL)
        OR sale_type = 'service'
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_invoice_technical_staff` *(MỚI)*
```sql
CREATE TABLE sal_invoice_technical_staff (
    id              CHAR(36)      NOT NULL,
    invoice_id      CHAR(36)      NOT NULL COMMENT 'FK → sal_sales_invoices.id',
    staff_id        CHAR(36)      NOT NULL COMMENT 'FK → usr_users.id — NV kỹ thuật',
    role            ENUM('main','support') NOT NULL DEFAULT 'support'
                    COMMENT 'main=Kỹ thuật viên chính; support=Kỹ thuật viên hỗ trợ',
    commission_rate DECIMAL(5,4)  NULL DEFAULT 0
                    COMMENT 'Tỷ lệ hoa hồng; 0.10 = 10%; tổng các KTV/HĐ ≤ 1.0',
    revenue_share   DECIMAL(18,4) NULL DEFAULT 0
                    COMMENT 'Doanh thu phân bổ = invoice.total_amount × commission_rate',
    note            VARCHAR(255)  NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_invoice_staff (invoice_id, staff_id),
    INDEX idx_invoice (invoice_id),
    INDEX idx_staff   (staff_id),
    CONSTRAINT fk_its_invoice FOREIGN KEY (invoice_id) REFERENCES sal_sales_invoices(id) ON DELETE CASCADE,
    CONSTRAINT chk_its_rate   CHECK (commission_rate >= 0 AND commission_rate <= 1),
    CONSTRAINT chk_its_share  CHECK (revenue_share >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_sales_invoice_lines` *(không đổi)*
```sql
-- Tham chiếu v1.1.2 — không thay đổi
```

### `sal_customer_receipts`, `sal_customer_receivables` *(không đổi)*
```sql
-- Tham chiếu v1.1.2 — không thay đổi
```

---

## III. MIGRATION TỪ V1.1.2

```sql
-- 1. Thêm cột vào sal_quotations
ALTER TABLE sal_quotations
  ADD COLUMN sale_type          ENUM('product','service') NOT NULL DEFAULT 'product'
      COMMENT 'product=Thương mại; service=Dịch vụ'
      AFTER customer_id,
  ADD COLUMN delivery_type      ENUM('at_place','delivery') NOT NULL DEFAULT 'at_place'
      AFTER sale_type,
  ADD COLUMN technical_staff_id CHAR(36) NULL
      COMMENT 'FK → usr_users.id — NV kỹ thuật chính (service)'
      AFTER sales_staff_id,
  ADD INDEX idx_sale_type (sale_type);

-- 2. Thêm cột vào sal_sales_invoices
ALTER TABLE sal_sales_invoices
  ADD COLUMN sale_type          ENUM('product','service') NOT NULL DEFAULT 'product'
      AFTER quotation_id,
  ADD COLUMN delivery_type      ENUM('at_place','delivery') NOT NULL DEFAULT 'at_place'
      AFTER sale_type,
  ADD COLUMN technical_staff_id CHAR(36) NULL
      AFTER sales_staff_id,
  MODIFY COLUMN warehouse_id CHAR(36) NULL
      COMMENT 'NULL khi sale_type=service; NOT NULL khi product',
  ADD INDEX idx_sale_type     (sale_type),
  ADD INDEX idx_delivery_type (delivery_type),
  ADD INDEX idx_technical_staff (technical_staff_id);

-- 3. Tạo bảng sal_invoice_technical_staff
CREATE TABLE sal_invoice_technical_staff ( ... );  -- Xem định nghĩa ở mục II

-- 4. Migrate data: hóa đơn hiện có đều là hàng hóa, tại chỗ
UPDATE sal_sales_invoices SET sale_type='product', delivery_type='at_place'
WHERE sale_type IS NULL;

UPDATE sal_quotations SET sale_type='product', delivery_type='at_place'
WHERE sale_type IS NULL;
```

---

## IV. QUERY MẪU

### Báo cáo doanh thu phân tách thương mại / dịch vụ (SAL-RPT-01)

```sql
SELECT
  YEAR(i.document_date)  AS year,
  MONTH(i.document_date) AS month,
  i.sale_type,
  COUNT(*)               AS invoice_count,
  SUM(i.subtotal)        AS net_revenue,
  SUM(i.tax_amount)      AS vat,
  SUM(i.total_amount)    AS gross_revenue
FROM sal_sales_invoices i
WHERE i.branch_id = :branch_id
  AND i.is_posted = 1
  AND i.document_date BETWEEN :from AND :to
GROUP BY YEAR(i.document_date), MONTH(i.document_date), i.sale_type
ORDER BY year, month, i.sale_type;
```

### Doanh thu theo NV kinh doanh (SAL-RPT-05)

```sql
SELECT
  u.full_name            AS sales_staff_name,
  i.sale_type,
  COUNT(i.id)            AS invoice_count,
  SUM(i.total_amount)    AS total_revenue
FROM sal_sales_invoices i
JOIN usr_users u ON u.id = i.sales_staff_id
WHERE i.branch_id = :branch_id
  AND i.is_posted = 1
  AND i.document_date BETWEEN :from AND :to
GROUP BY i.sales_staff_id, u.full_name, i.sale_type
ORDER BY total_revenue DESC;
```

### Doanh thu dịch vụ theo NV kỹ thuật (SAL-RPT-06 — MỚI)

```sql
SELECT
  u.full_name             AS technician_name,
  its.role,
  COUNT(DISTINCT its.invoice_id) AS service_invoice_count,
  SUM(its.revenue_share)  AS allocated_service_revenue,
  AVG(its.commission_rate) * 100 AS avg_commission_pct
FROM sal_invoice_technical_staff its
JOIN sal_sales_invoices i ON i.id = its.invoice_id
JOIN usr_users u          ON u.id = its.staff_id
WHERE i.branch_id  = :branch_id
  AND i.is_posted  = 1
  AND i.sale_type  = 'service'
  AND i.document_date BETWEEN :from AND :to
GROUP BY its.staff_id, u.full_name, its.role
ORDER BY allocated_service_revenue DESC;
```

### Kiểm tra commission_rate không vượt 100% (trigger-level check)

```sql
-- Chạy khi INSERT/UPDATE sal_invoice_technical_staff
SELECT invoice_id, SUM(commission_rate) AS total_rate
FROM sal_invoice_technical_staff
WHERE invoice_id = :invoice_id
GROUP BY invoice_id
HAVING total_rate > 1.0;
-- Nếu có kết quả: cảnh báo hoặc từ chối (app level)
```
