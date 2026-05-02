# MODULE SAL — THIẾT KẾ CƠ SỞ DỮ LIỆU (Bán hàng)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v3 |
|------|----------------|
| `sal_sales_orders` | Đổi tên từ `sales_orders` |
| `sal_sales_order_lines` | Đổi tên từ `sales_order_lines` |
| `sal_sales_invoices` | Đổi tên từ `sales_invoices` |
| `sal_sales_invoice_lines` | Đổi tên từ `sales_invoice_lines` |
| `sal_sales_returns` | Đổi tên + thêm `stock_receipt_id` |
| `sal_sales_return_lines` | **MỚI** |
| `sal_customer_receivables` | Đổi tên từ `customer_receivables` |
| `sal_customer_receipts` | Đổi tên + thêm `cash_receipt_id` |
| `sal_customer_receipt_allocations` | Đổi tên từ `customer_receipt_allocations` |

---

## II. THIẾT KẾ CHI TIẾT

### `sal_sales_orders`
```sql
CREATE TABLE sal_sales_orders (
    id                     CHAR(36)      NOT NULL,
    document_number        VARCHAR(50)   NOT NULL,
    document_date          DATE          NOT NULL,
    customer_id            CHAR(36)      NOT NULL COMMENT 'FK → sys_profiles.id (type=CUSTOMER)',
    salesperson_id         CHAR(36)      NULL     COMMENT 'FK → sys_profiles.id (type=EMPLOYEE)',
    warehouse_id           CHAR(36)      NULL,
    payment_term_id        CHAR(36)      NULL,
    expected_delivery_date DATE          NULL,
    delivery_address       VARCHAR(500)  NULL,
    description            TEXT          NULL,
    subtotal               DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount        DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount             DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount           DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                 TINYINT       NOT NULL DEFAULT 1
                           COMMENT '1=Nháp,2=Xác nhận,3=Đang giao,4=Hoàn thành,5=Hủy',
    branch_id              CHAR(36)      NOT NULL,
    created_by             CHAR(36)      NOT NULL,
    created_at             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by             CHAR(36)      NULL,
    updated_at             DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_document_date (document_date),
    INDEX idx_customer      (customer_id),
    INDEX idx_status        (status),
    CONSTRAINT fk_so_customer FOREIGN KEY (customer_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_so_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id),
    CONSTRAINT chk_so_total   CHECK (total_amount = subtotal + tax_amount - discount_amount)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_sales_order_lines`
```sql
CREATE TABLE sal_sales_order_lines (
    id                 CHAR(36)      NOT NULL,
    order_id           CHAR(36)      NOT NULL,
    line_number        INT           NOT NULL DEFAULT 1,
    product_id         CHAR(36)      NOT NULL,
    variant_id         CHAR(36)      NULL,
    unit_id            CHAR(36)      NOT NULL,
    quantity           DECIMAL(18,4) NOT NULL,
    unit_price         DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_rate      DECIMAL(10,6) NOT NULL DEFAULT 0,
    discount_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate           DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount             DECIMAL(18,4) NOT NULL DEFAULT 0,
    quantity_delivered DECIMAL(18,4) NOT NULL DEFAULT 0,
    description        VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (order_id) REFERENCES sal_sales_orders(id) ON DELETE CASCADE,
    INDEX idx_order   (order_id),
    INDEX idx_product (product_id),
    CONSTRAINT chk_sol_qty CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_sales_invoices`
```sql
CREATE TABLE sal_sales_invoices (
    id                 CHAR(36)      NOT NULL,
    document_number    VARCHAR(50)   NOT NULL,
    document_date      DATE          NOT NULL,
    vat_invoice_number VARCHAR(50)   NULL,
    vat_invoice_date   DATE          NULL,
    vat_invoice_series VARCHAR(20)   NULL,
    customer_id        CHAR(36)      NOT NULL COMMENT 'FK → sys_profiles.id',
    order_id           CHAR(36)      NULL,
    warehouse_id       CHAR(36)      NULL,
    salesperson_id     CHAR(36)      NULL COMMENT 'FK → sys_profiles.id (EMPLOYEE)',
    payment_term_id    CHAR(36)      NULL,
    payment_method     TINYINT       NOT NULL DEFAULT 1
                       COMMENT '1=Tiền mặt,2=Chuyển khoản,3=Công nợ',
    due_date           DATE          NULL,
    subtotal           DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount       DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid        DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining   DECIMAL(18,4) NOT NULL DEFAULT 0,
    status             TINYINT       NOT NULL DEFAULT 1
                       COMMENT '1=Nháp,2=Xác nhận,3=Hủy',
    is_posted          TINYINT(1)    NOT NULL DEFAULT 0
                       COMMENT 'Đã hạch toán kế toán — kích hoạt BUS event',
    description        TEXT          NULL,
    branch_id          CHAR(36)      NOT NULL,
    created_by         CHAR(36)      NOT NULL,
    created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by         CHAR(36)      NULL,
    updated_at         DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_document_date (document_date),
    INDEX idx_customer      (customer_id),
    INDEX idx_status        (status),
    INDEX idx_due_date      (due_date),
    INDEX idx_is_posted     (is_posted),
    CONSTRAINT fk_si_customer FOREIGN KEY (customer_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_si_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id),
    CONSTRAINT chk_si_total   CHECK (ABS(total_amount - (subtotal + tax_amount - discount_amount)) < 0.01)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_sales_invoice_lines`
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
    cost_price           DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Snapshot avg_cost lúc xuất',
    cost_of_goods_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    description          VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (invoice_id) REFERENCES sal_sales_invoices(id) ON DELETE CASCADE,
    INDEX idx_invoice (invoice_id),
    INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_sales_returns` *(thêm stock_receipt_id)*
```sql
CREATE TABLE sal_sales_returns (
    id               CHAR(36)      NOT NULL,
    document_number  VARCHAR(50)   NOT NULL,
    document_date    DATE          NOT NULL,
    invoice_id       CHAR(36)      NULL,
    customer_id      CHAR(36)      NOT NULL,
    warehouse_id     CHAR(36)      NOT NULL,
    return_method    TINYINT       NOT NULL DEFAULT 1
                     COMMENT '1=Hoàn tiền,2=Ghi giảm công nợ,3=Đổi hàng',
    total_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
    status           TINYINT       NOT NULL DEFAULT 1,
    stock_receipt_id CHAR(36)      NULL
                     COMMENT 'FK → inv_stock_receipts.id — phiếu nhập kho hàng trả',
    description      TEXT          NULL,
    branch_id        CHAR(36)      NOT NULL,
    created_by       CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by       CHAR(36)      NULL,
    updated_at       DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_invoice  (invoice_id),
    INDEX idx_customer (customer_id),
    CONSTRAINT fk_sr_customer FOREIGN KEY (customer_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_sr_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_sales_return_lines` *(MỚI)*
```sql
CREATE TABLE sal_sales_return_lines (
    id                   CHAR(36)      NOT NULL,
    return_id            CHAR(36)      NOT NULL,
    line_number          INT           NOT NULL DEFAULT 1,
    product_id           CHAR(36)      NOT NULL,
    variant_id           CHAR(36)      NULL,
    unit_id              CHAR(36)      NOT NULL,
    quantity             DECIMAL(18,4) NOT NULL,
    unit_price           DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount               DECIMAL(18,4) NOT NULL DEFAULT 0,
    cost_price           DECIMAL(18,4) NOT NULL DEFAULT 0,
    cost_of_goods_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    description          VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (return_id) REFERENCES sal_sales_returns(id) ON DELETE CASCADE,
    INDEX idx_return  (return_id),
    INDEX idx_product (product_id),
    CONSTRAINT chk_srl_qty CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_customer_receivables`
```sql
CREATE TABLE sal_customer_receivables (
    id               CHAR(36)      NOT NULL,
    customer_id      CHAR(36)      NOT NULL,
    invoice_id       CHAR(36)      NOT NULL,
    invoice_date     DATE          NOT NULL,
    due_date         DATE          NULL,
    original_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining DECIMAL(18,4) NOT NULL DEFAULT 0,
    status           TINYINT       NOT NULL DEFAULT 1
                     COMMENT '1=Chưa thu,2=Thu 1 phần,3=Đã thu đủ,4=Hủy',
    branch_id        CHAR(36)      NOT NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (customer_id) REFERENCES sys_profiles(id),
    FOREIGN KEY (invoice_id)  REFERENCES sal_sales_invoices(id),
    INDEX idx_customer (customer_id),
    INDEX idx_due_date (due_date),
    INDEX idx_status   (status),
    CONSTRAINT chk_cr_amount CHECK (amount_remaining >= 0 AND amount_paid >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_customer_receipts` *(thêm cash_receipt_id)*
```sql
CREATE TABLE sal_customer_receipts (
    id              CHAR(36)      NOT NULL,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    customer_id     CHAR(36)      NOT NULL,
    payment_method  TINYINT       NOT NULL DEFAULT 1
                    COMMENT '1=Tiền mặt,2=Chuyển khoản',
    amount          DECIMAL(18,4) NOT NULL,
    bank_account_id CHAR(36)      NULL,
    cash_receipt_id CHAR(36)      NULL
                    COMMENT 'FK → fnd_cash_receipts.id — phiếu thu quỹ tương ứng',
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_customer      (customer_id),
    INDEX idx_document_date (document_date),
    CONSTRAINT fk_creceipt_customer FOREIGN KEY (customer_id) REFERENCES sys_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sal_customer_receipt_allocations`
```sql
CREATE TABLE sal_customer_receipt_allocations (
    id         CHAR(36)      NOT NULL,
    receipt_id CHAR(36)      NOT NULL,
    invoice_id CHAR(36)      NOT NULL,
    amount     DECIMAL(18,4) NOT NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (receipt_id) REFERENCES sal_customer_receipts(id) ON DELETE CASCADE,
    FOREIGN KEY (invoice_id) REFERENCES sal_sales_invoices(id),
    INDEX idx_receipt (receipt_id),
    INDEX idx_invoice (invoice_id),
    CONSTRAINT chk_cra_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. LUỒNG NGHIỆP VỤ

```
1. Tạo sal_sales_order (status=1)
2. Xác nhận order (status=2) → INV: reserved += qty
3. Tạo sal_sales_invoice từ order
4. Post invoice (is_posted=1):
   → INSERT bus_event_queue (SALES_INVOICE_POSTED)
   → INSERT sal_customer_receivables
   [BUS Handler INV]: INSERT inv_stock_issues → UPDATE inv_warehouse_inventory
   [BUS Handler ACC]: INSERT acc_journal_vouchers (Dr131 Cr511 + Dr632 Cr156)
5. Thu tiền:
   → INSERT sal_customer_receipts (+ cash_receipt_id → fnd_cash_receipts)
   → INSERT sal_customer_receipt_allocations
   → UPDATE sal_customer_receivables.amount_paid / amount_remaining
   [BUS Handler ACC]: Journal (Dr111 Cr131)
```

---

## IV. BẢNG TUỔI CÔNG NỢ (AGING)

```sql
SELECT
    customer_id,
    SUM(CASE WHEN DATEDIFF(NOW(), due_date) <= 30  THEN amount_remaining ELSE 0 END) AS aging_0_30,
    SUM(CASE WHEN DATEDIFF(NOW(), due_date) BETWEEN 31 AND 60 THEN amount_remaining ELSE 0 END) AS aging_31_60,
    SUM(CASE WHEN DATEDIFF(NOW(), due_date) BETWEEN 61 AND 90 THEN amount_remaining ELSE 0 END) AS aging_61_90,
    SUM(CASE WHEN DATEDIFF(NOW(), due_date) > 90   THEN amount_remaining ELSE 0 END) AS aging_over_90,
    SUM(amount_remaining) AS total_remaining
FROM sal_customer_receivables
WHERE status IN (1, 2) AND branch_id = :branch_id
GROUP BY customer_id;
```
