# MODULE MUA HÀNG — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026  
**RDBMS:** MySQL 8.x / MariaDB 10.x

---

## 1. DANH SÁCH BẢNG MODULE PURCHASE

| Bảng | Loại | Mô tả |
|------|------|-------|
| `purchase_orders` | Transaction | Đơn đặt hàng mua |
| `purchase_order_lines` | Detail | Chi tiết PO |
| `purchase_invoices` | Transaction | Hóa đơn mua hàng |
| `purchase_invoice_lines` | Detail | Chi tiết hóa đơn mua |
| `purchase_returns` | Transaction | Phiếu trả hàng mua |
| `purchase_return_lines` | Detail | Chi tiết trả hàng mua |
| `supplier_payables` | Ledger | Công nợ phải trả NCC |
| `supplier_payments` | Transaction | Phiếu chi thanh toán NCC |
| `supplier_payment_allocations` | Pivot | Phân bổ thanh toán |

*Bảng phụ thuộc (shared): `partners`, `products`, `warehouses`, `units_of_measure`, `payment_terms`, `bank_accounts`, `branches`, `users`*

---

## 2. THIẾT KẾ CHI TIẾT

### 2.1 `purchase_orders` — Đơn đặt hàng mua

```sql
CREATE TABLE purchase_orders (
    id                    CHAR(36)      NOT NULL,
    document_number       VARCHAR(50)   NOT NULL,
    document_date         DATE          NOT NULL,
    supplier_id           CHAR(36)      NOT NULL  COMMENT 'FK → partners (partner_type=2)',
    warehouse_id          CHAR(36)      NULL       COMMENT 'FK → warehouses',
    payment_term_id       CHAR(36)      NULL       COMMENT 'FK → payment_terms',
    expected_receipt_date DATE          NULL,
    description           TEXT          NULL,
    subtotal              DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                TINYINT UNSIGNED NOT NULL DEFAULT 1
                          COMMENT '1=Mới,2=Đã gửi NCC,3=NCC xác nhận,4=Đang nhận,5=Hoàn thành,6=Hủy',
    cancel_reason         VARCHAR(500)  NULL,
    branch_id             CHAR(36)      NOT NULL,
    created_by            CHAR(36)      NOT NULL,
    created_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by            CHAR(36)      NULL,
    updated_at            DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active             TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_supplier     (supplier_id),
    INDEX idx_document_date (document_date),
    INDEX idx_status        (status),
    INDEX idx_branch_date   (branch_id, document_date),
    CONSTRAINT fk_po_supplier   FOREIGN KEY (supplier_id)     REFERENCES partners(id),
    CONSTRAINT fk_po_warehouse  FOREIGN KEY (warehouse_id)    REFERENCES warehouses(id),
    CONSTRAINT fk_po_payterm    FOREIGN KEY (payment_term_id) REFERENCES payment_terms(id),
    CONSTRAINT fk_po_branch     FOREIGN KEY (branch_id)       REFERENCES branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.2 `purchase_order_lines` — Chi tiết PO

```sql
CREATE TABLE purchase_order_lines (
    id                CHAR(36)      NOT NULL,
    order_id          CHAR(36)      NOT NULL,
    line_number       INT UNSIGNED  NOT NULL DEFAULT 1,
    product_id        CHAR(36)      NOT NULL,
    unit_id           CHAR(36)      NOT NULL,
    quantity          DECIMAL(18,4) NOT NULL,
    unit_price        DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_rate     DECIMAL(10,6) NOT NULL DEFAULT 0,
    discount_amount   DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate          DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount        DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount            DECIMAL(18,4) NOT NULL DEFAULT 0
                      COMMENT 'quantity × unit_price - discount + tax',
    quantity_received DECIMAL(18,4) NOT NULL DEFAULT 0,
    description       VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_order_line (order_id, line_number),
    INDEX idx_order   (order_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_pol_order   FOREIGN KEY (order_id)   REFERENCES purchase_orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_pol_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT fk_pol_unit    FOREIGN KEY (unit_id)    REFERENCES units_of_measure(id),
    CONSTRAINT chk_pol_qty    CHECK (quantity > 0),
    CONSTRAINT chk_pol_price  CHECK (unit_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.3 `purchase_invoices` — Hóa đơn mua hàng

```sql
CREATE TABLE purchase_invoices (
    id                      CHAR(36)      NOT NULL,
    document_number         VARCHAR(50)   NOT NULL,
    document_date           DATE          NOT NULL,
    supplier_invoice_number VARCHAR(50)   NULL       COMMENT 'Số HĐ của NCC (bắt buộc khi xác nhận)',
    supplier_invoice_date   DATE          NULL,
    supplier_invoice_series VARCHAR(20)   NULL       COMMENT 'Ký hiệu HĐ của NCC',
    supplier_id             CHAR(36)      NOT NULL,
    order_id                CHAR(36)      NULL       COMMENT 'FK → purchase_orders (nullable)',
    warehouse_id            CHAR(36)      NULL,
    payment_term_id         CHAR(36)      NULL,
    payment_method          TINYINT UNSIGNED NOT NULL DEFAULT 3
                            COMMENT '1=Tiền mặt,2=Chuyển khoản,3=Ghi nợ NCC',
    due_date                DATE          NULL,
    subtotal                DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount              DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid             DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining        DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                  TINYINT UNSIGNED NOT NULL DEFAULT 1
                            COMMENT '1=Nháp,2=Xác nhận,3=TT 1 phần,4=Đã TT đủ,5=Hủy',
    is_posted               TINYINT(1)    NOT NULL DEFAULT 0,
    cancel_reason           VARCHAR(500)  NULL,
    description             TEXT          NULL,
    branch_id               CHAR(36)      NOT NULL,
    created_by              CHAR(36)      NOT NULL,
    created_at              DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by              CHAR(36)      NULL,
    updated_at              DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active               TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    UNIQUE KEY uk_supplier_invoice  (supplier_id, supplier_invoice_number),
    INDEX idx_supplier      (supplier_id),
    INDEX idx_order         (order_id),
    INDEX idx_document_date (document_date),
    INDEX idx_status        (status),
    INDEX idx_due_date      (due_date),
    INDEX idx_branch_date   (branch_id, document_date),
    CONSTRAINT fk_pi_supplier  FOREIGN KEY (supplier_id)    REFERENCES partners(id),
    CONSTRAINT fk_pi_order     FOREIGN KEY (order_id)       REFERENCES purchase_orders(id),
    CONSTRAINT fk_pi_warehouse FOREIGN KEY (warehouse_id)   REFERENCES warehouses(id),
    CONSTRAINT fk_pi_branch    FOREIGN KEY (branch_id)      REFERENCES branches(id),
    CONSTRAINT chk_pi_amounts  CHECK (amount_paid >= 0 AND amount_remaining >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.4 `purchase_invoice_lines` — Chi tiết hóa đơn mua

```sql
CREATE TABLE purchase_invoice_lines (
    id              CHAR(36)      NOT NULL,
    invoice_id      CHAR(36)      NOT NULL,
    line_number     INT UNSIGNED  NOT NULL DEFAULT 1,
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
    UNIQUE KEY uk_invoice_line (invoice_id, line_number),
    INDEX idx_invoice (invoice_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_pil_invoice FOREIGN KEY (invoice_id) REFERENCES purchase_invoices(id) ON DELETE CASCADE,
    CONSTRAINT fk_pil_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT fk_pil_unit    FOREIGN KEY (unit_id)    REFERENCES units_of_measure(id),
    CONSTRAINT chk_pil_qty    CHECK (quantity > 0),
    CONSTRAINT chk_pil_price  CHECK (unit_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.5 `purchase_returns` — Phiếu trả hàng mua

```sql
CREATE TABLE purchase_returns (
    id              CHAR(36)      NOT NULL,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    invoice_id      CHAR(36)      NULL       COMMENT 'HĐ mua gốc (có thể null nếu trả không theo HĐ)',
    supplier_id     CHAR(36)      NOT NULL,
    warehouse_id    CHAR(36)      NOT NULL,
    return_method   TINYINT UNSIGNED NOT NULL DEFAULT 2
                    COMMENT '1=Hoàn tiền mặt,2=Trừ công nợ,3=Chuyển khoản,4=Đổi hàng',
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
    INDEX idx_supplier      (supplier_id),
    INDEX idx_invoice       (invoice_id),
    INDEX idx_document_date (document_date),
    INDEX idx_status        (status),
    CONSTRAINT fk_pret_invoice  FOREIGN KEY (invoice_id)  REFERENCES purchase_invoices(id),
    CONSTRAINT fk_pret_supplier FOREIGN KEY (supplier_id) REFERENCES partners(id),
    CONSTRAINT fk_pret_wh       FOREIGN KEY (warehouse_id) REFERENCES warehouses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.6 `purchase_return_lines` — Chi tiết trả hàng mua

```sql
CREATE TABLE purchase_return_lines (
    id            CHAR(36)      NOT NULL,
    return_id     CHAR(36)      NOT NULL,
    line_number   INT UNSIGNED  NOT NULL DEFAULT 1,
    product_id    CHAR(36)      NOT NULL,
    unit_id       CHAR(36)      NOT NULL,
    quantity      DECIMAL(18,4) NOT NULL,
    unit_price    DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount        DECIMAL(18,4) NOT NULL DEFAULT 0,
    description   VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    INDEX idx_return  (return_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_prl_return  FOREIGN KEY (return_id)  REFERENCES purchase_returns(id) ON DELETE CASCADE,
    CONSTRAINT fk_prl_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT chk_prl_qty    CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.7 `supplier_payables` — Công nợ phải trả NCC

```sql
CREATE TABLE supplier_payables (
    id               CHAR(36)      NOT NULL,
    supplier_id      CHAR(36)      NOT NULL,
    invoice_id       CHAR(36)      NOT NULL,
    invoice_date     DATE          NOT NULL,
    due_date         DATE          NULL,
    original_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining DECIMAL(18,4) NOT NULL DEFAULT 0,
    status           TINYINT UNSIGNED NOT NULL DEFAULT 1
                     COMMENT '1=Chưa trả,2=Trả 1 phần,3=Đã trả đủ,4=Quá hạn',
    branch_id        CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_invoice_payable (invoice_id),
    INDEX idx_supplier (supplier_id),
    INDEX idx_due_date (due_date),
    INDEX idx_status   (status),
    INDEX idx_branch   (branch_id),
    CONSTRAINT fk_sp_supplier FOREIGN KEY (supplier_id) REFERENCES partners(id),
    CONSTRAINT fk_sp_invoice  FOREIGN KEY (invoice_id)  REFERENCES purchase_invoices(id),
    CONSTRAINT chk_sp_amounts CHECK (amount_paid >= 0 AND amount_remaining >= 0
                                     AND original_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.8 `supplier_payments` — Phiếu chi thanh toán NCC

```sql
CREATE TABLE supplier_payments (
    id              CHAR(36)      NOT NULL,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    supplier_id     CHAR(36)      NOT NULL,
    payment_method  TINYINT UNSIGNED NOT NULL DEFAULT 2
                    COMMENT '1=Tiền mặt,2=Chuyển khoản',
    amount          DECIMAL(18,4) NOT NULL,
    bank_account_id CHAR(36)      NULL       COMMENT 'Bắt buộc nếu payment_method=2',
    description     TEXT          NULL,
    is_posted       TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by      CHAR(36)      NULL,
    updated_at      DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_supplier      (supplier_id),
    INDEX idx_document_date (document_date),
    INDEX idx_branch        (branch_id),
    CONSTRAINT fk_spm_supplier FOREIGN KEY (supplier_id)     REFERENCES partners(id),
    CONSTRAINT fk_spm_bank     FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id),
    CONSTRAINT chk_spm_amount  CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.9 `supplier_payment_allocations` — Phân bổ thanh toán

```sql
CREATE TABLE supplier_payment_allocations (
    id         CHAR(36)      NOT NULL,
    payment_id CHAR(36)      NOT NULL,
    invoice_id CHAR(36)      NOT NULL,
    amount     DECIMAL(18,4) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_payment_invoice (payment_id, invoice_id),
    INDEX idx_payment (payment_id),
    INDEX idx_invoice (invoice_id),
    CONSTRAINT fk_spa_payment FOREIGN KEY (payment_id) REFERENCES supplier_payments(id) ON DELETE CASCADE,
    CONSTRAINT fk_spa_invoice FOREIGN KEY (invoice_id) REFERENCES purchase_invoices(id),
    CONSTRAINT chk_spa_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 3. QUAN HỆ VÀ SƠ ĐỒ

```
partners (NCC)
  │
  ├─1:N─ purchase_orders ─1:N─ purchase_order_lines ─N:1─ products
  │             │
  │             └─N:1─ warehouses
  │
  ├─1:N─ purchase_invoices ─1:N─ purchase_invoice_lines ─N:1─ products
  │             │                  └─N:1─ units_of_measure
  │             │
  │             ├─N:1─ purchase_orders (order_id nullable)
  │             ├─1:1─ supplier_payables
  │             └─1:1─ stock_receipts (module kho)
  │
  ├─1:N─ purchase_returns ─1:N─ purchase_return_lines
  │             └─N:1─ purchase_invoices (nullable)
  │
  └─1:N─ supplier_payments ─1:N─ supplier_payment_allocations ─N:1─ purchase_invoices

supplier_payments → cash_payments (module Quỹ)
purchase_invoices → journal_vouchers (module Kế toán)
```

---

## 4. ĐÁNH GIÁ CHUẨN HÓA

### 4.1 Chuẩn 1NF (First Normal Form)
- Tất cả cột là nguyên tử (atomic) — không có nhóm lặp hay mảng
- Mỗi bảng có khóa chính rõ ràng (UUID)
- ✅ Đạt chuẩn 1NF

### 4.2 Chuẩn 2NF (Second Normal Form)
- Không dùng composite PK trên bảng chính → không có phụ thuộc bộ phận
- Bảng pivot (`supplier_payment_allocations`) dùng composite UNIQUE KEY, không phải PK
- ✅ Đạt chuẩn 2NF

### 4.3 Chuẩn 3NF (Third Normal Form)
- Không có phụ thuộc bắc cầu trong các bảng chính
- `amount_remaining = original_amount - amount_paid` — là computed value, có thể tính lại → đây là **denormalization có chủ đích** để tránh full-scan tính lại công nợ
- Ghi chú: `amount_remaining` phải được duy trì nhất quán qua trigger hoặc application logic
- ✅ Về cơ bản đạt 3NF với denormalization được chấp nhận vì lý do hiệu năng

### 4.4 Tính toàn vẹn dữ liệu

| Ràng buộc | Cơ chế |
|-----------|--------|
| Khóa ngoại | FOREIGN KEY với ON DELETE CASCADE (detail) hoặc RESTRICT (master) |
| Unique số chứng từ | UNIQUE KEY (document_number, branch_id) |
| Số HĐ NCC không trùng | UNIQUE KEY (supplier_id, supplier_invoice_number) |
| Số lượng dương | CHECK constraint |
| Giá không âm | CHECK constraint |
| Không xóa khi có phát sinh | Application logic (soft-delete via is_active) |

---

## 5. INDEX STRATEGY

| Index | Bảng | Cột | Lý do |
|-------|------|-----|-------|
| Lọc theo NCC | purchase_orders, purchase_invoices | supplier_id | Tra cứu lịch sử NCC |
| Lọc theo ngày | purchase_orders, purchase_invoices | document_date | Báo cáo kỳ |
| Lọc theo trạng thái | purchase_orders, purchase_invoices | status | Danh sách chờ xử lý |
| Công nợ đến hạn | supplier_payables | due_date | Alert quá hạn |
| Báo cáo chi nhánh | tất cả | (branch_id, document_date) | Composite index |
| Join detail → master | *_lines | invoice_id / order_id | JOIN hiệu quả |

---

## 6. SEED DATA

```sql
-- Sequence cho số chứng từ Purchase
INSERT INTO system_document_sequences (id, document_type, prefix, current_number, reset_yearly, branch_id)
VALUES
  (UUID(), 'PO', 'PO', 0, 1, '<branch_id>'),
  (UUID(), 'PI', 'PI', 0, 1, '<branch_id>'),
  (UUID(), 'PR', 'PR', 0, 1, '<branch_id>'),
  (UUID(), 'SP', 'SP', 0, 1, '<branch_id>');

-- Mapping sự kiện kế toán Purchase
INSERT INTO accounting_event_mappings (id, event_code, description, debit_account, credit_account)
VALUES
  (UUID(), 'PURCHASE_CREDIT', 'Mua hàng ghi nợ NCC',     '156', '331'),
  (UUID(), 'PURCHASE_CASH',   'Mua hàng tiền mặt',        '156', '111'),
  (UUID(), 'PURCHASE_BANK',   'Mua hàng chuyển khoản',    '156', '112'),
  (UUID(), 'PURCHASE_RETURN', 'Trả hàng mua (trừ CN)',     '331', '156'),
  (UUID(), 'PURCHASE_RETURN_CASH', 'Trả hàng mua (TM)',   '111', '156'),
  (UUID(), 'SUPPLIER_PAYMENT_CASH', 'Trả NCC tiền mặt',   '331', '111'),
  (UUID(), 'SUPPLIER_PAYMENT_BANK', 'Trả NCC chuyển khoản','331', '112');
```
