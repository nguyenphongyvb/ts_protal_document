# MODULE PUR — THIẾT KẾ CƠ SỞ DỮ LIỆU (Mua hàng)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v3 |
|------|----------------|
| `pur_purchase_orders` | Đổi tên |
| `pur_purchase_order_lines` | Đổi tên |
| `pur_purchase_invoices` | Đổi tên |
| `pur_purchase_invoice_lines` | Đổi tên |
| `pur_purchase_returns` | Đổi tên + thêm `stock_issue_id` |
| `pur_purchase_return_lines` | **MỚI** |
| `pur_supplier_payables` | Đổi tên |
| `pur_supplier_payments` | Đổi tên + thêm `cash_payment_id` |
| `pur_supplier_payment_allocations` | **MỚI** |

---

## II. THIẾT KẾ CHI TIẾT

### `pur_purchase_orders`
```sql
CREATE TABLE pur_purchase_orders (
    id                    CHAR(36)      NOT NULL,
    document_number       VARCHAR(50)   NOT NULL,
    document_date         DATE          NOT NULL,
    supplier_id           CHAR(36)      NOT NULL COMMENT 'FK → sys_profiles.id (type=SUPPLIER)',
    warehouse_id          CHAR(36)      NULL,
    payment_term_id       CHAR(36)      NULL,
    expected_receipt_date DATE          NULL,
    description           TEXT          NULL,
    subtotal              DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                TINYINT       NOT NULL DEFAULT 1
                          COMMENT '1=Nháp,2=Xác nhận,3=Nhận 1 phần,4=Nhận đủ,5=Hủy',
    branch_id             CHAR(36)      NOT NULL,
    created_by            CHAR(36)      NOT NULL,
    created_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by            CHAR(36)      NULL,
    updated_at            DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_document_date (document_date),
    INDEX idx_supplier      (supplier_id),
    INDEX idx_status        (status),
    CONSTRAINT fk_po_supplier FOREIGN KEY (supplier_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_po_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_order_lines`
```sql
CREATE TABLE pur_purchase_order_lines (
    id                CHAR(36)      NOT NULL,
    order_id          CHAR(36)      NOT NULL,
    line_number       INT           NOT NULL DEFAULT 1,
    product_id        CHAR(36)      NOT NULL,
    unit_id           CHAR(36)      NOT NULL,
    quantity          DECIMAL(18,4) NOT NULL,
    unit_price        DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate          DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount        DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    quantity_received DECIMAL(18,4) NOT NULL DEFAULT 0,
    description       VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (order_id) REFERENCES pur_purchase_orders(id) ON DELETE CASCADE,
    INDEX idx_order   (order_id),
    INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_invoices`
```sql
CREATE TABLE pur_purchase_invoices (
    id                      CHAR(36)      NOT NULL,
    document_number         VARCHAR(50)   NOT NULL,
    document_date           DATE          NOT NULL,
    supplier_invoice_number VARCHAR(50)   NULL,
    supplier_invoice_date   DATE          NULL,
    supplier_id             CHAR(36)      NOT NULL,
    order_id                CHAR(36)      NULL,
    warehouse_id            CHAR(36)      NULL,
    payment_term_id         CHAR(36)      NULL,
    payment_method          TINYINT       NOT NULL DEFAULT 3
                            COMMENT '1=Tiền mặt,2=Chuyển khoản,3=Công nợ',
    due_date                DATE          NULL,
    subtotal                DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount              DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid             DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining        DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                  TINYINT       NOT NULL DEFAULT 1,
    is_posted               TINYINT(1)    NOT NULL DEFAULT 0,
    description             TEXT          NULL,
    branch_id               CHAR(36)      NOT NULL,
    created_by              CHAR(36)      NOT NULL,
    created_at              DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by              CHAR(36)      NULL,
    updated_at              DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    UNIQUE KEY uk_supplier_invoice (supplier_invoice_number, supplier_id),
    INDEX idx_document_date (document_date),
    INDEX idx_supplier      (supplier_id),
    INDEX idx_status        (status),
    CONSTRAINT fk_pi_supplier FOREIGN KEY (supplier_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_pi_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id),
    CONSTRAINT chk_pi_total   CHECK (ABS(total_amount - (subtotal + tax_amount - discount_amount)) < 0.01)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_invoice_lines`
```sql
CREATE TABLE pur_purchase_invoice_lines (
    id              CHAR(36)      NOT NULL,
    invoice_id      CHAR(36)      NOT NULL,
    line_number     INT           NOT NULL DEFAULT 1,
    product_id      CHAR(36)      NOT NULL,
    unit_id         CHAR(36)      NOT NULL,
    quantity        DECIMAL(18,4) NOT NULL,
    unit_price      DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_rate   DECIMAL(10,6) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate        DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    description     VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (invoice_id) REFERENCES pur_purchase_invoices(id) ON DELETE CASCADE,
    INDEX idx_invoice (invoice_id),
    INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_returns` *(thêm stock_issue_id)*
```sql
CREATE TABLE pur_purchase_returns (
    id               CHAR(36)      NOT NULL,
    document_number  VARCHAR(50)   NOT NULL,
    document_date    DATE          NOT NULL,
    invoice_id       CHAR(36)      NULL,
    supplier_id      CHAR(36)      NOT NULL,
    warehouse_id     CHAR(36)      NOT NULL,
    return_method    TINYINT       NOT NULL DEFAULT 1
                     COMMENT '1=Giảm công nợ,2=Hoàn tiền',
    total_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
    status           TINYINT       NOT NULL DEFAULT 1,
    stock_issue_id   CHAR(36)      NULL
                     COMMENT 'FK → inv_stock_issues.id — phiếu xuất kho hàng trả',
    description      TEXT          NULL,
    branch_id        CHAR(36)      NOT NULL,
    created_by       CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_supplier (supplier_id),
    CONSTRAINT fk_pret_supplier FOREIGN KEY (supplier_id) REFERENCES sys_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_return_lines` *(MỚI)*
```sql
CREATE TABLE pur_purchase_return_lines (
    id          CHAR(36)      NOT NULL,
    return_id   CHAR(36)      NOT NULL,
    line_number INT           NOT NULL DEFAULT 1,
    product_id  CHAR(36)      NOT NULL,
    unit_id     CHAR(36)      NOT NULL,
    quantity    DECIMAL(18,4) NOT NULL,
    unit_price  DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    description VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (return_id) REFERENCES pur_purchase_returns(id) ON DELETE CASCADE,
    INDEX idx_return  (return_id),
    INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_supplier_payables`
```sql
CREATE TABLE pur_supplier_payables (
    id               CHAR(36)      NOT NULL,
    supplier_id      CHAR(36)      NOT NULL,
    invoice_id       CHAR(36)      NOT NULL,
    invoice_date     DATE          NOT NULL,
    due_date         DATE          NULL,
    original_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining DECIMAL(18,4) NOT NULL DEFAULT 0,
    status           TINYINT       NOT NULL DEFAULT 1
                     COMMENT '1=Chưa trả,2=Trả 1 phần,3=Đã trả đủ,4=Hủy',
    branch_id        CHAR(36)      NOT NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (supplier_id) REFERENCES sys_profiles(id),
    FOREIGN KEY (invoice_id)  REFERENCES pur_purchase_invoices(id),
    INDEX idx_supplier (supplier_id),
    INDEX idx_due_date (due_date),
    INDEX idx_status   (status),
    CONSTRAINT chk_sp_amount CHECK (amount_remaining >= 0 AND amount_paid >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_supplier_payments` *(thêm cash_payment_id)*
```sql
CREATE TABLE pur_supplier_payments (
    id              CHAR(36)      NOT NULL,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    supplier_id     CHAR(36)      NOT NULL,
    payment_method  TINYINT       NOT NULL DEFAULT 2
                    COMMENT '1=Tiền mặt,2=Chuyển khoản',
    amount          DECIMAL(18,4) NOT NULL,
    bank_account_id CHAR(36)      NULL,
    cash_payment_id CHAR(36)      NULL
                    COMMENT 'FK → fnd_cash_payments.id — phiếu chi quỹ tương ứng',
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_supplier      (supplier_id),
    INDEX idx_document_date (document_date),
    CONSTRAINT fk_spay_supplier FOREIGN KEY (supplier_id) REFERENCES sys_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_supplier_payment_allocations` *(MỚI)*
```sql
CREATE TABLE pur_supplier_payment_allocations (
    id         CHAR(36)      NOT NULL,
    payment_id CHAR(36)      NOT NULL,
    invoice_id CHAR(36)      NOT NULL,
    amount     DECIMAL(18,4) NOT NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (payment_id) REFERENCES pur_supplier_payments(id) ON DELETE CASCADE,
    FOREIGN KEY (invoice_id) REFERENCES pur_purchase_invoices(id),
    INDEX idx_payment (payment_id),
    INDEX idx_invoice (invoice_id),
    CONSTRAINT chk_spa_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
