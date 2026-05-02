# MODULE SAL — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** sal_sales_orders → sal_quotations; thêm payment_method, sales_staff_id; cập nhật báo cáo

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1 |
|------|-----------------|
| `sal_quotations` | **Đổi tên từ** `sal_sales_orders` |
| `sal_quotation_lines` | **Đổi tên từ** `sal_sales_order_lines` |
| `sal_sales_invoices` | Thêm `payment_method`, `bank_account_id`, `sales_staff_id` |
| `sal_sales_invoice_lines` | Không đổi |
| `sal_sales_returns` | Không đổi |
| `sal_sales_return_lines` | Không đổi |
| `sal_customer_receivables` | Không đổi |
| `sal_customer_receipts` | Thêm `payment_method`, `bank_account_id` |
| `sal_customer_receipt_allocations` | Không đổi |

---

## II. THIẾT KẾ CHI TIẾT

### `sal_quotations` *(đổi tên từ sal_sales_orders)*
```sql
CREATE TABLE sal_quotations (
    id                CHAR(36)      NOT NULL,
    document_number   VARCHAR(50)   NOT NULL,
    document_date     DATE          NOT NULL,
    valid_until       DATE          NULL COMMENT 'Báo giá có hiệu lực đến ngày',
    customer_id       CHAR(36)      NOT NULL COMMENT 'FK → sys_profiles.id (CUSTOMER)',
    warehouse_id      CHAR(36)      NOT NULL,
    payment_terms_id  CHAR(36)      NULL,
    sales_staff_id    CHAR(36)      NULL COMMENT 'FK → usr_users.id — NV bán hàng',
    price_list_id     CHAR(36)      NULL COMMENT 'FK → inv_price_lists.id',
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
    INDEX idx_customer    (customer_id),
    INDEX idx_staff       (sales_staff_id),
    INDEX idx_date        (document_date),
    INDEX idx_status      (status),
    CONSTRAINT fk_qt_customer FOREIGN KEY (customer_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_qt_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_sales_invoices` *(cập nhật — thêm payment_method, staff)*
```sql
CREATE TABLE sal_sales_invoices (
    id               CHAR(36)      NOT NULL,
    document_number  VARCHAR(50)   NOT NULL,
    document_date    DATE          NOT NULL,
    customer_id      CHAR(36)      NOT NULL,
    quotation_id     CHAR(36)      NULL COMMENT 'FK → sal_quotations.id (nếu từ báo giá)',
    warehouse_id     CHAR(36)      NOT NULL,
    payment_method   ENUM('cash','bank','credit') NOT NULL DEFAULT 'credit',
    bank_account_id  CHAR(36)      NULL COMMENT 'FK → sys_bank_accounts.id (khi bank)',
    payment_terms_id CHAR(36)      NULL,
    sales_staff_id   CHAR(36)      NULL COMMENT 'FK → usr_users.id — NV bán hàng',
    subtotal         DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount       DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
    status           TINYINT       NOT NULL DEFAULT 1
                     COMMENT '1=Nháp,2=Đã ghi sổ,3=Hủy,4=TT một phần,5=TT đủ',
    is_posted        TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id        CHAR(36)      NOT NULL,
    created_by       CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by       CHAR(36)      NULL,
    updated_at       DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_customer (customer_id),
    INDEX idx_staff    (sales_staff_id),
    INDEX idx_date     (document_date),
    INDEX idx_status   (status),
    INDEX idx_posted   (is_posted),
    CONSTRAINT fk_si_customer FOREIGN KEY (customer_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_si_bank     FOREIGN KEY (bank_account_id) REFERENCES sys_bank_accounts(id),
    CONSTRAINT fk_si_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_customer_receipts` *(cập nhật — thêm payment_method)*
```sql
CREATE TABLE sal_customer_receipts (
    id               CHAR(36)      NOT NULL,
    document_number  VARCHAR(50)   NOT NULL,
    document_date    DATE          NOT NULL,
    customer_id      CHAR(36)      NOT NULL,
    payment_method   ENUM('cash','bank','credit') NOT NULL DEFAULT 'cash',
    bank_account_id  CHAR(36)      NULL,
    amount           DECIMAL(18,4) NOT NULL,
    cash_receipt_id  CHAR(36)      NULL COMMENT 'FK → fnd_cash_receipts.id',
    note             TEXT          NULL,
    branch_id        CHAR(36)      NOT NULL,
    created_by       CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_customer (customer_id),
    INDEX idx_date     (document_date),
    CONSTRAINT fk_cr_customer FOREIGN KEY (customer_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_cr_fnd      FOREIGN KEY (cash_receipt_id) REFERENCES fnd_cash_receipts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. MIGRATION TỪ V1.1

```sql
-- 1. Đổi tên bảng
RENAME TABLE sal_sales_orders TO sal_quotations;
RENAME TABLE sal_sales_order_lines TO sal_quotation_lines;

-- 2. Thêm cột vào sal_quotations
ALTER TABLE sal_quotations
  ADD COLUMN valid_until    DATE    NULL AFTER document_date,
  ADD COLUMN sales_staff_id CHAR(36) NULL,
  ADD COLUMN price_list_id  CHAR(36) NULL,
  ADD INDEX idx_staff (sales_staff_id);

-- 3. Thêm cột vào sal_sales_invoices
ALTER TABLE sal_sales_invoices
  ADD COLUMN payment_method  ENUM('cash','bank','credit') NOT NULL DEFAULT 'credit',
  ADD COLUMN bank_account_id CHAR(36) NULL,
  ADD COLUMN sales_staff_id  CHAR(36) NULL,
  ADD COLUMN quotation_id    CHAR(36) NULL,
  ADD INDEX idx_staff (sales_staff_id);

-- 4. Thêm payment_method vào sal_customer_receipts
ALTER TABLE sal_customer_receipts
  ADD COLUMN payment_method  ENUM('cash','bank','credit') NOT NULL DEFAULT 'cash',
  ADD COLUMN bank_account_id CHAR(36) NULL;

-- 5. Cập nhật document_sequences
UPDATE sys_document_sequences
SET document_type = 'QUOTATION', prefix = 'BG'
WHERE document_type = 'SALES_ORDER';
```
