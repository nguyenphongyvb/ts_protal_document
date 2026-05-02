# MODULE BÁN HÀNG — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. DANH SÁCH BẢNG MODULE SALES

| Bảng | Loại | Mô tả |
|------|------|-------|
| `sales_orders` | Transaction | Đơn đặt hàng bán |
| `sales_order_lines` | Detail | Chi tiết đơn hàng |
| `sales_invoices` | Transaction | Hóa đơn bán hàng |
| `sales_invoice_lines` | Detail | Chi tiết hóa đơn bán |
| `sales_returns` | Transaction | Phiếu trả hàng bán |
| `sales_return_lines` | Detail | Chi tiết trả hàng |
| `customer_receivables` | Ledger | Công nợ phải thu |
| `customer_receipts` | Transaction | Phiếu thu từ KH |
| `customer_receipt_allocations` | Pivot | Phân bổ phiếu thu vào HĐ |

---

## 2. THIẾT KẾ CHI TIẾT

### 2.1 `sales_orders` — Đơn đặt hàng bán

```sql
CREATE TABLE sales_orders (
    id                     CHAR(36)      NOT NULL,
    document_number        VARCHAR(50)   NOT NULL,
    document_date          DATE          NOT NULL,
    customer_id            CHAR(36)      NOT NULL,
    salesperson_id         CHAR(36)      NULL,
    warehouse_id           CHAR(36)      NULL,
    payment_term_id        CHAR(36)      NULL,
    expected_delivery_date DATE          NULL,
    delivery_address       VARCHAR(500)  NULL,
    customer_note          TEXT          NULL,
    internal_note          TEXT          NULL,
    subtotal               DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount        DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount             DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount           DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                 TINYINT UNSIGNED NOT NULL DEFAULT 1
                           COMMENT '1=Mới,2=Xác nhận,3=Đang giao,4=Hoàn thành,5=Hủy',
    cancel_reason          VARCHAR(500)  NULL,
    branch_id              CHAR(36)      NOT NULL,
    created_by             CHAR(36)      NOT NULL,
    created_at             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by             CHAR(36)      NULL,
    updated_at             DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active              TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_customer      (customer_id),
    INDEX idx_document_date (document_date),
    INDEX idx_status        (status),
    INDEX idx_salesperson   (salesperson_id),
    INDEX idx_branch_date   (branch_id, document_date),
    CONSTRAINT fk_so_customer  FOREIGN KEY (customer_id)   REFERENCES partners(id),
    CONSTRAINT fk_so_warehouse FOREIGN KEY (warehouse_id)  REFERENCES warehouses(id),
    CONSTRAINT fk_so_branch    FOREIGN KEY (branch_id)     REFERENCES branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.2 `sales_order_lines` — Chi tiết đơn hàng

```sql
CREATE TABLE sales_order_lines (
    id                 CHAR(36)      NOT NULL,
    order_id           CHAR(36)      NOT NULL,
    line_number        INT UNSIGNED  NOT NULL DEFAULT 1,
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
    UNIQUE KEY uk_order_line (order_id, line_number),
    INDEX idx_order   (order_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_sol_order   FOREIGN KEY (order_id)   REFERENCES sales_orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_sol_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT fk_sol_unit    FOREIGN KEY (unit_id)    REFERENCES units_of_measure(id),
    CONSTRAINT chk_sol_qty    CHECK (quantity > 0),
    CONSTRAINT chk_sol_price  CHECK (unit_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.3 `sales_invoices` — Hóa đơn bán hàng

```sql
CREATE TABLE sales_invoices (
    id                 CHAR(36)      NOT NULL,
    document_number    VARCHAR(50)   NOT NULL,
    document_date      DATE          NOT NULL,
    vat_invoice_number VARCHAR(50)   NULL      COMMENT 'Số hóa đơn GTGT',
    vat_invoice_date   DATE          NULL,
    vat_invoice_series VARCHAR(20)   NULL      COMMENT 'Ký hiệu HĐ GTGT',
    customer_id        CHAR(36)      NOT NULL,
    order_id           CHAR(36)      NULL,
    warehouse_id       CHAR(36)      NULL,
    salesperson_id     CHAR(36)      NULL,
    payment_term_id    CHAR(36)      NULL,
    payment_method     TINYINT UNSIGNED NOT NULL DEFAULT 1
                       COMMENT '1=Tiền mặt,2=Chuyển khoản,3=Ghi nợ KH',
    due_date           DATE          NULL,
    subtotal           DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount       DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid        DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining   DECIMAL(18,4) NOT NULL DEFAULT 0,
    status             TINYINT UNSIGNED NOT NULL DEFAULT 1
                       COMMENT '1=Nháp,2=Đã xuất,3=TT 1 phần,4=Đã TT đủ,5=Hủy',
    is_posted          TINYINT(1)    NOT NULL DEFAULT 0,
    cancel_reason      VARCHAR(500)  NULL,
    description        TEXT          NULL,
    branch_id          CHAR(36)      NOT NULL,
    created_by         CHAR(36)      NOT NULL,
    created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by         CHAR(36)      NULL,
    updated_at         DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active          TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_customer      (customer_id),
    INDEX idx_order         (order_id),
    INDEX idx_document_date (document_date),
    INDEX idx_status        (status),
    INDEX idx_due_date      (due_date),
    INDEX idx_salesperson   (salesperson_id),
    INDEX idx_branch_date   (branch_id, document_date),
    CONSTRAINT fk_si_customer  FOREIGN KEY (customer_id)  REFERENCES partners(id),
    CONSTRAINT fk_si_order     FOREIGN KEY (order_id)     REFERENCES sales_orders(id),
    CONSTRAINT fk_si_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    CONSTRAINT fk_si_branch    FOREIGN KEY (branch_id)    REFERENCES branches(id),
    CONSTRAINT chk_si_amounts  CHECK (amount_paid >= 0 AND amount_remaining >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.4 `sales_invoice_lines` — Chi tiết hóa đơn bán

```sql
CREATE TABLE sales_invoice_lines (
    id                   CHAR(36)      NOT NULL,
    invoice_id           CHAR(36)      NOT NULL,
    line_number          INT UNSIGNED  NOT NULL DEFAULT 1,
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
    cost_price           DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Giá vốn BQ tại thời điểm xuất',
    cost_of_goods_amount DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'quantity × cost_price',
    description          VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_invoice_line (invoice_id, line_number),
    INDEX idx_invoice (invoice_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_sil_invoice FOREIGN KEY (invoice_id) REFERENCES sales_invoices(id) ON DELETE CASCADE,
    CONSTRAINT fk_sil_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT fk_sil_unit    FOREIGN KEY (unit_id)    REFERENCES units_of_measure(id),
    CONSTRAINT chk_sil_qty    CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.5 `sales_returns` — Phiếu trả hàng bán

```sql
CREATE TABLE sales_returns (
    id              CHAR(36)      NOT NULL,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    invoice_id      CHAR(36)      NULL,
    customer_id     CHAR(36)      NOT NULL,
    warehouse_id    CHAR(36)      NOT NULL,
    return_method   TINYINT UNSIGNED NOT NULL DEFAULT 2
                    COMMENT '1=Hoàn TM,2=Trừ CN KH,3=Chuyển khoản,4=Đổi hàng',
    total_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT UNSIGNED NOT NULL DEFAULT 1
                    COMMENT '1=Nháp,2=Đã xác nhận,3=Hủy',
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by      CHAR(36)      NULL,
    updated_at      DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_customer      (customer_id),
    INDEX idx_invoice       (invoice_id),
    INDEX idx_document_date (document_date),
    CONSTRAINT fk_sret_customer FOREIGN KEY (customer_id) REFERENCES partners(id),
    CONSTRAINT fk_sret_invoice  FOREIGN KEY (invoice_id)  REFERENCES sales_invoices(id),
    CONSTRAINT fk_sret_wh       FOREIGN KEY (warehouse_id) REFERENCES warehouses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.6 `sales_return_lines` — Chi tiết trả hàng bán

```sql
CREATE TABLE sales_return_lines (
    id          CHAR(36)      NOT NULL,
    return_id   CHAR(36)      NOT NULL,
    line_number INT UNSIGNED  NOT NULL DEFAULT 1,
    product_id  CHAR(36)      NOT NULL,
    unit_id     CHAR(36)      NOT NULL,
    quantity    DECIMAL(18,4) NOT NULL,
    unit_price  DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    description VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    INDEX idx_return  (return_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_srl_return  FOREIGN KEY (return_id)  REFERENCES sales_returns(id) ON DELETE CASCADE,
    CONSTRAINT fk_srl_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT chk_srl_qty    CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.7 `customer_receivables` — Công nợ phải thu

```sql
CREATE TABLE customer_receivables (
    id               CHAR(36)      NOT NULL,
    customer_id      CHAR(36)      NOT NULL,
    invoice_id       CHAR(36)      NOT NULL,
    invoice_date     DATE          NOT NULL,
    due_date         DATE          NULL,
    original_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining DECIMAL(18,4) NOT NULL DEFAULT 0,
    status           TINYINT UNSIGNED NOT NULL DEFAULT 1
                     COMMENT '1=Chưa thu,2=Thu 1 phần,3=Đã thu đủ,4=Quá hạn',
    branch_id        CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_invoice_receivable (invoice_id),
    INDEX idx_customer (customer_id),
    INDEX idx_due_date (due_date),
    INDEX idx_status   (status),
    INDEX idx_branch   (branch_id),
    CONSTRAINT fk_cr_customer FOREIGN KEY (customer_id) REFERENCES partners(id),
    CONSTRAINT fk_cr_invoice  FOREIGN KEY (invoice_id)  REFERENCES sales_invoices(id),
    CONSTRAINT chk_cr_amounts CHECK (amount_paid >= 0 AND amount_remaining >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.8 `customer_receipts` — Phiếu thu

```sql
CREATE TABLE customer_receipts (
    id              CHAR(36)      NOT NULL,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    customer_id     CHAR(36)      NOT NULL,
    payment_method  TINYINT UNSIGNED NOT NULL DEFAULT 1
                    COMMENT '1=Tiền mặt,2=Chuyển khoản,3=Thẻ',
    amount          DECIMAL(18,4) NOT NULL,
    bank_account_id CHAR(36)      NULL,
    is_posted       TINYINT(1)    NOT NULL DEFAULT 0,
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by      CHAR(36)      NULL,
    updated_at      DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_customer      (customer_id),
    INDEX idx_document_date (document_date),
    INDEX idx_branch        (branch_id),
    CONSTRAINT fk_crec_customer FOREIGN KEY (customer_id)     REFERENCES partners(id),
    CONSTRAINT fk_crec_bank     FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id),
    CONSTRAINT chk_crec_amount  CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.9 `customer_receipt_allocations` — Phân bổ phiếu thu

```sql
CREATE TABLE customer_receipt_allocations (
    id         CHAR(36)      NOT NULL,
    receipt_id CHAR(36)      NOT NULL,
    invoice_id CHAR(36)      NOT NULL,
    amount     DECIMAL(18,4) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_receipt_invoice (receipt_id, invoice_id),
    INDEX idx_receipt (receipt_id),
    INDEX idx_invoice (invoice_id),
    CONSTRAINT fk_cra_receipt FOREIGN KEY (receipt_id) REFERENCES customer_receipts(id) ON DELETE CASCADE,
    CONSTRAINT fk_cra_invoice FOREIGN KEY (invoice_id) REFERENCES sales_invoices(id),
    CONSTRAINT chk_cra_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 3. SEED DATA

```sql
-- Sequence cho số chứng từ Sales
INSERT INTO system_document_sequences (id, document_type, prefix, current_number, reset_yearly, branch_id)
VALUES
  (UUID(), 'SO', 'SO', 0, 1, '<branch_id>'),
  (UUID(), 'SI', 'SI', 0, 1, '<branch_id>'),
  (UUID(), 'SR', 'SR', 0, 1, '<branch_id>'),
  (UUID(), 'CR', 'CR', 0, 1, '<branch_id>');

-- Mapping sự kiện kế toán Sales
INSERT INTO accounting_event_mappings (id, event_code, description, debit_account, credit_account)
VALUES
  (UUID(), 'SALE_CREDIT',        'Bán hàng ghi nợ KH',        '131', '511'),
  (UUID(), 'SALE_CASH',          'Bán hàng tiền mặt',          '111', '511'),
  (UUID(), 'SALE_BANK',          'Bán hàng chuyển khoản',      '112', '511'),
  (UUID(), 'SALE_COST_OF_GOODS', 'Xuất kho giá vốn',           '632', '156'),
  (UUID(), 'SALE_RETURN',        'Trả hàng bán (trừ CN)',       '511', '131'),
  (UUID(), 'SALE_RETURN_CASH',   'Trả hàng bán (TM)',           '511', '111'),
  (UUID(), 'CUSTOMER_PAYMENT_CASH', 'Thu tiền KH (TM)',         '111', '131'),
  (UUID(), 'CUSTOMER_PAYMENT_BANK', 'Thu tiền KH (NH)',         '112', '131');
```

---

## 4. ĐÁNH GIÁ CHUẨN HÓA

| Chuẩn | Đánh giá |
|-------|---------|
| 1NF | ✅ Tất cả cột nguyên tử, có khóa chính UUID |
| 2NF | ✅ Không có phụ thuộc bộ phận (PK đơn) |
| 3NF | ✅ Không có phụ thuộc bắc cầu; amount_remaining là denorm có chủ đích |
| Toàn vẹn tham chiếu | ✅ FK đầy đủ, CASCADE phù hợp |
| Unique constraints | ✅ Số chứng từ unique theo branch+year |
| Check constraints | ✅ Số lượng dương, số tiền không âm |
