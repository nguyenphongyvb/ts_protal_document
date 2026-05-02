# MODULE SAL — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- Tổ chức lại danh sách bảng theo 2 nhóm độc lập: SAL-RT và SAL-AR
- Thêm ràng buộc rõ ràng: `sal_sales_returns` không FK trực tiếp vào `sal_customer_receivables`
- Thêm `sal_ar_adjustments` — chứng từ điều chỉnh AR độc lập

---

## I. DANH SÁCH BẢNG

| Nhóm | Bảng | Thay đổi từ v1.1.3 |
|------|------|---------------------|
| Báo giá | `sal_quotations` | Không đổi |
| Báo giá | `sal_quotation_lines` | Không đổi |
| Hóa đơn | `sal_sales_invoices` | Không đổi |
| Hóa đơn | `sal_sales_invoice_lines` | Không đổi |
| Hóa đơn | `sal_invoice_technical_staff` | Không đổi |
| **SAL-RT** | `sal_sales_returns` | Không đổi |
| **SAL-RT** | `sal_sales_return_lines` | Không đổi |
| **SAL-AR** | `sal_customer_receivables` | Không đổi |
| **SAL-AR** | `sal_customer_receipts` | Không đổi |
| **SAL-AR** | `sal_customer_receipt_allocations` | Không đổi |
| **SAL-AR** | `sal_ar_adjustments` | **MỚI** — Điều chỉnh AR độc lập |

---

## II. THIẾT KẾ CHI TIẾT

### `sal_quotations` *(không đổi từ v1.1.3)*
```sql
CREATE TABLE sal_quotations (
    id                CHAR(36)      NOT NULL,
    document_number   VARCHAR(50)   NOT NULL,
    document_date     DATE          NOT NULL,
    valid_until       DATE          NULL,
    customer_id       CHAR(36)      NOT NULL COMMENT 'FK → sys_profiles.id (CUSTOMER)',
    sale_type         ENUM('product','service') NOT NULL DEFAULT 'product'
                      COMMENT 'product=Thương mại; service=Dịch vụ',
    delivery_type     ENUM('at_place','delivery') NOT NULL DEFAULT 'at_place',
    warehouse_id      CHAR(36)      NULL     COMMENT 'NULL khi sale_type=service',
    payment_terms_id  CHAR(36)      NULL,
    sales_staff_id    CHAR(36)      NULL,
    technical_staff_id CHAR(36)     NULL,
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

### `sal_quotation_lines` *(không đổi từ v1.1.3)*
```sql
CREATE TABLE sal_quotation_lines (
    id              CHAR(36)      NOT NULL,
    quotation_id    CHAR(36)      NOT NULL,
    line_number     INT           NOT NULL DEFAULT 1,
    product_id      CHAR(36)      NULL     COMMENT 'NULL khi sale_type=service và không có service product',
    description     VARCHAR(255)  NULL,
    quantity        DECIMAL(18,4) NOT NULL DEFAULT 1,
    unit_id         CHAR(36)      NULL,
    unit_price      DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_rate   DECIMAL(5,4)  NOT NULL DEFAULT 0,
    discount_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate        DECIMAL(5,4)  NOT NULL DEFAULT 0,
    tax_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    note            VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_quotation_line (quotation_id, line_number),
    INDEX idx_quotation (quotation_id),
    INDEX idx_product   (product_id),
    CONSTRAINT fk_ql_quotation FOREIGN KEY (quotation_id) REFERENCES sal_quotations(id) ON DELETE CASCADE,
    CONSTRAINT chk_ql_qty      CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_sales_invoices` *(không đổi từ v1.1.3)*
```sql
CREATE TABLE sal_sales_invoices (
    id                 CHAR(36)      NOT NULL,
    document_number    VARCHAR(50)   NOT NULL,
    document_date      DATE          NOT NULL,
    customer_id        CHAR(36)      NOT NULL,
    quotation_id       CHAR(36)      NULL,
    sale_type          ENUM('product','service') NOT NULL DEFAULT 'product'
                       COMMENT 'product=Bán hàng hóa (xuất kho, TK 5111); service=Dịch vụ (TK 5113)',
    delivery_type      ENUM('at_place','delivery') NOT NULL DEFAULT 'at_place',
    warehouse_id       CHAR(36)      NULL     COMMENT 'NULL khi sale_type=service',
    payment_method     ENUM('cash','bank','credit') NOT NULL DEFAULT 'credit',
    bank_account_id    CHAR(36)      NULL,
    payment_terms_id   CHAR(36)      NULL,
    sales_staff_id     CHAR(36)      NULL,
    technical_staff_id CHAR(36)      NULL     COMMENT 'NV kỹ thuật chính (chỉ service)',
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
    CONSTRAINT fk_si_customer FOREIGN KEY (customer_id)     REFERENCES sys_profiles(id),
    CONSTRAINT fk_si_bank     FOREIGN KEY (bank_account_id) REFERENCES sys_bank_accounts(id),
    CONSTRAINT fk_si_branch   FOREIGN KEY (branch_id)       REFERENCES sys_branches(id),
    CONSTRAINT chk_si_warehouse CHECK (
        (sale_type = 'product' AND warehouse_id IS NOT NULL)
        OR sale_type = 'service'
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_sales_invoice_lines` *(không đổi từ v1.1.3)*
```sql
CREATE TABLE sal_sales_invoice_lines (
    id                   CHAR(36)      NOT NULL,
    invoice_id           CHAR(36)      NOT NULL,
    line_number          INT           NOT NULL DEFAULT 1,
    product_id           CHAR(36)      NOT NULL,
    variant_id           CHAR(36)      NULL,
    unit_id              CHAR(36)      NOT NULL,
    quantity             DECIMAL(18,4) NOT NULL,
    unit_price           DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_rate        DECIMAL(10,6) NOT NULL DEFAULT 0,
    discount_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate             DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount           DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount               DECIMAL(18,4) NOT NULL DEFAULT 0,
    cost_price           DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Snapshot avg_cost lúc xuất kho',
    cost_of_goods_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    description          VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_invoice_line (invoice_id, line_number),
    INDEX idx_invoice (invoice_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_sil_invoice FOREIGN KEY (invoice_id) REFERENCES sal_sales_invoices(id) ON DELETE CASCADE,
    CONSTRAINT chk_sil_qty    CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_invoice_technical_staff` *(không đổi từ v1.1.3)*
```sql
CREATE TABLE sal_invoice_technical_staff (
    id              CHAR(36)      NOT NULL,
    invoice_id      CHAR(36)      NOT NULL,
    staff_id        CHAR(36)      NOT NULL,
    role            ENUM('main','support') NOT NULL DEFAULT 'support',
    commission_rate DECIMAL(5,4)  NOT NULL DEFAULT 0
                    COMMENT '0.10 = 10%; tổng các KTV/HĐ ≤ 1.0',
    revenue_share   DECIMAL(18,4) NOT NULL DEFAULT 0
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

---

## III. NHÓM SAL-RT — BẢNG TRẢ HÀNG BÁN

### `sal_sales_returns` *(không đổi cấu trúc — chú thích độc lập làm rõ)*
```sql
CREATE TABLE sal_sales_returns (
    id               CHAR(36)      NOT NULL,
    document_number  VARCHAR(50)   NOT NULL,
    return_date      DATE          NOT NULL,
    customer_id      CHAR(36)      NOT NULL COMMENT 'FK → sys_profiles.id (CUSTOMER)',
    invoice_id       CHAR(36)      NULL     COMMENT 'FK → sal_sales_invoices.id (hóa đơn gốc)',
    reason           TEXT          NULL,
    total_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
    refund_method    ENUM('cash','bank','credit_note') NOT NULL DEFAULT 'credit_note',
    stock_receipt_id CHAR(36)      NULL
                     COMMENT 'FK → inv_stock_receipts.id; chỉ set khi sale_type=product',
    status           TINYINT       NOT NULL DEFAULT 1
                     COMMENT '1=Nháp,2=Đã xác nhận,3=Hủy',
    branch_id        CHAR(36)      NOT NULL,
    created_by       CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by       CHAR(36)      NULL,
    updated_at       DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_customer   (customer_id),
    INDEX idx_invoice    (invoice_id),
    INDEX idx_status     (status),
    INDEX idx_date       (return_date),
    CONSTRAINT fk_sr_customer FOREIGN KEY (customer_id)      REFERENCES sys_profiles(id),
    CONSTRAINT fk_sr_invoice  FOREIGN KEY (invoice_id)       REFERENCES sal_sales_invoices(id),
    CONSTRAINT fk_sr_receipt  FOREIGN KEY (stock_receipt_id) REFERENCES inv_stock_receipts(id),
    CONSTRAINT fk_sr_branch   FOREIGN KEY (branch_id)        REFERENCES sys_branches(id)
    -- KHÔNG có FK sang sal_customer_receivables — độc lập với SAL-AR
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_sales_return_lines` *(không đổi)*
```sql
CREATE TABLE sal_sales_return_lines (
    id              CHAR(36)      NOT NULL,
    return_id       CHAR(36)      NOT NULL,
    product_id      CHAR(36)      NULL     COMMENT 'NULL khi trả dịch vụ',
    description     VARCHAR(255)  NULL,
    quantity        DECIMAL(18,4) NOT NULL DEFAULT 0,
    unit_id         CHAR(36)      NULL,
    unit_price      DECIMAL(18,4) NOT NULL DEFAULT 0,
    line_total      DECIMAL(18,4) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    INDEX idx_return  (return_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_srl_return  FOREIGN KEY (return_id)  REFERENCES sal_sales_returns(id) ON DELETE CASCADE,
    CONSTRAINT fk_srl_product FOREIGN KEY (product_id) REFERENCES inv_products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## IV. NHÓM SAL-AR — BẢNG CÔNG NỢ PHẢI THU

### `sal_customer_receivables` *(không đổi cấu trúc)*
```sql
CREATE TABLE sal_customer_receivables (
    id               CHAR(36)      NOT NULL,
    customer_id      CHAR(36)      NOT NULL COMMENT 'FK → sys_profiles.id (CUSTOMER)',
    invoice_id       CHAR(36)      NOT NULL COMMENT 'FK → sal_sales_invoices.id',
    total_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining DECIMAL(18,4) NOT NULL DEFAULT 0,
    due_date         DATE          NULL,
    status           TINYINT       NOT NULL DEFAULT 1
                     COMMENT '1=Chưa TT,2=TT một phần,3=Đã TT,4=Hủy',
    branch_id        CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_invoice (invoice_id),
    INDEX idx_customer (customer_id),
    INDEX idx_status   (status),
    INDEX idx_due_date (due_date),
    CONSTRAINT fk_cr_customer FOREIGN KEY (customer_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_cr_invoice  FOREIGN KEY (invoice_id)  REFERENCES sal_sales_invoices(id),
    CONSTRAINT fk_cr_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id),
    CONSTRAINT chk_cr_remaining CHECK (amount_remaining >= 0)
    -- Chỉ được cập nhật qua phiếu thu tiền hoặc sal_ar_adjustments
    -- KHÔNG cập nhật tự động từ sal_sales_returns
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_customer_receipts` *(không đổi)*
```sql
CREATE TABLE sal_customer_receipts (
    id               CHAR(36)      NOT NULL,
    document_number  VARCHAR(50)   NOT NULL,
    receipt_date     DATE          NOT NULL,
    customer_id      CHAR(36)      NOT NULL,
    total_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
    payment_method   ENUM('cash','bank') NOT NULL DEFAULT 'cash',
    bank_account_id  CHAR(36)      NULL,
    cash_receipt_id  CHAR(36)      NULL     COMMENT 'FK → fnd_cash_receipts.id',
    note             TEXT          NULL,
    branch_id        CHAR(36)      NOT NULL,
    created_by       CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_customer (customer_id),
    INDEX idx_date     (receipt_date),
    CONSTRAINT fk_creceipt_customer FOREIGN KEY (customer_id)    REFERENCES sys_profiles(id),
    CONSTRAINT fk_creceipt_branch   FOREIGN KEY (branch_id)      REFERENCES sys_branches(id),
    CONSTRAINT fk_creceipt_fnd      FOREIGN KEY (cash_receipt_id) REFERENCES fnd_cash_receipts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_customer_receipt_allocations` *(không đổi)*
```sql
CREATE TABLE sal_customer_receipt_allocations (
    id               CHAR(36)      NOT NULL,
    receipt_id       CHAR(36)      NOT NULL COMMENT 'FK → sal_customer_receipts.id',
    receivable_id    CHAR(36)      NOT NULL COMMENT 'FK → sal_customer_receivables.id',
    allocated_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_receipt    (receipt_id),
    INDEX idx_receivable (receivable_id),
    CONSTRAINT fk_cra_receipt    FOREIGN KEY (receipt_id)    REFERENCES sal_customer_receipts(id),
    CONSTRAINT fk_cra_receivable FOREIGN KEY (receivable_id) REFERENCES sal_customer_receivables(id),
    CONSTRAINT chk_cra_amount    CHECK (allocated_amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_ar_adjustments` *(MỚI — v1.1.5)*
```sql
CREATE TABLE sal_ar_adjustments (
    id              CHAR(36)      NOT NULL,
    document_number VARCHAR(50)   NOT NULL,
    adjust_date     DATE          NOT NULL,
    receivable_id   CHAR(36)      NOT NULL COMMENT 'FK → sal_customer_receivables.id',
    customer_id     CHAR(36)      NOT NULL COMMENT 'Denormalized từ receivable',
    adjustment_type ENUM('increase','decrease') NOT NULL
                    COMMENT 'increase=tăng AR (ít dùng); decrease=giảm AR (sau trả hàng/chiết khấu)',
    amount          DECIMAL(18,4) NOT NULL
                    COMMENT 'Số tiền điều chỉnh (luôn dương; adjustment_type quyết định chiều)',
    reason          TEXT          NOT NULL COMMENT 'Lý do điều chỉnh',
    source_type     VARCHAR(50)   NULL
                    COMMENT 'Nguồn tham chiếu: sal_sales_return | manual | discount',
    source_id       CHAR(36)      NULL COMMENT 'ID của chứng từ nguồn',
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_receivable (receivable_id),
    INDEX idx_customer   (customer_id),
    INDEX idx_date       (adjust_date),
    CONSTRAINT fk_ara_receivable FOREIGN KEY (receivable_id) REFERENCES sal_customer_receivables(id),
    CONSTRAINT fk_ara_branch     FOREIGN KEY (branch_id)     REFERENCES sys_branches(id),
    CONSTRAINT chk_ara_amount    CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## V. MIGRATION TỪ V1.1.3

```sql
-- 1. Tạo bảng sal_ar_adjustments (mới hoàn toàn)
CREATE TABLE sal_ar_adjustments ( ... );  -- Xem định nghĩa trên

-- 2. Thêm quyền mới
INSERT INTO usr_permissions (id, code, module, description) VALUES
(UUID(), 'sal.sales_return.approve', 'SAL', 'Xác nhận phiếu trả hàng'),
(UUID(), 'sal.sales_return.view',    'SAL', 'Xem phiếu trả hàng'),
(UUID(), 'sal.receivable.adjust',    'SAL', 'Điều chỉnh công nợ phải thu');

-- 3. Không có thay đổi cấu trúc bảng khác từ v1.1.3
```

---

## VI. QUERY MẪU

### Báo cáo doanh thu phân tách thương mại / dịch vụ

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

### Công nợ quá hạn (SAL-AR)

```sql
SELECT
  sp.name              AS customer_name,
  cr.total_amount,
  cr.amount_remaining,
  cr.due_date,
  DATEDIFF(CURDATE(), cr.due_date) AS overdue_days
FROM sal_customer_receivables cr
JOIN sys_profiles sp ON sp.id = cr.customer_id
JOIN sal_sales_invoices i ON i.id = cr.invoice_id
WHERE cr.branch_id = :branch_id
  AND cr.status IN (1,2)
  AND cr.due_date < CURDATE()
ORDER BY overdue_days DESC, cr.amount_remaining DESC;
```

### Phiếu trả hàng chờ điều chỉnh AR (SAL-RT dashboard)

```sql
SELECT
  sr.document_number, sr.return_date,
  sp.name AS customer_name,
  sr.total_amount,
  si.document_number AS original_invoice,
  CASE si.sale_type WHEN 'product' THEN 'Trả hàng hóa' ELSE 'Trả dịch vụ' END AS return_type
FROM sal_sales_returns sr
JOIN sys_profiles sp      ON sp.id = sr.customer_id
JOIN sal_sales_invoices si ON si.id = sr.invoice_id
LEFT JOIN sal_ar_adjustments adj ON adj.source_id = sr.id AND adj.source_type = 'sal_sales_return'
WHERE sr.branch_id = :branch_id
  AND sr.status = 2          -- Đã xác nhận
  AND adj.id IS NULL         -- Chưa có điều chỉnh AR
ORDER BY sr.return_date;
```
