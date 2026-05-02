# MODULE PUR — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- `pur_purchase_orders.delivery_staff_id`: FK → `sys_profiles(id)` (thay vì `usr_users`)
- `pur_purchase_invoices.delivery_staff_id`: FK → `sys_profiles(id)`
- `pur_purchase_request_lines`: thêm cột `quantity_in_po`
- Thêm view `pur_aggregated_request_items`

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1.3 |
|------|---------------------|
| `pur_purchase_requests` | Không đổi |
| `pur_purchase_request_lines` | **Cập nhật** — thêm `quantity_in_po` |
| `pur_purchase_order_sources` | Không đổi |
| `pur_purchase_orders` | **Cập nhật** — `delivery_staff_id` FK → `sys_profiles` |
| `pur_purchase_order_lines` | Không đổi |
| `pur_purchase_invoices` | **Cập nhật** — `delivery_staff_id` FK → `sys_profiles` |
| `pur_purchase_invoice_lines` | Không đổi |
| `pur_purchase_returns` | Không đổi |
| `pur_purchase_return_lines` | Không đổi |
| `pur_supplier_payables` | Không đổi |
| `pur_supplier_payments` | Không đổi |
| `pur_supplier_payment_allocations` | Không đổi |
| `pur_aggregated_request_items` | **MỚI** — View |

---

## II. THIẾT KẾ CHI TIẾT

### `pur_purchase_requests`
```sql
CREATE TABLE pur_purchase_requests (
    id              CHAR(36)     NOT NULL,
    document_number VARCHAR(50)  NOT NULL,
    document_date   DATE         NOT NULL,
    requested_by    CHAR(36)     NOT NULL COMMENT 'FK → usr_users.id — NV lập phiếu',
    description     TEXT         NULL,
    status          TINYINT      NOT NULL DEFAULT 1
                    COMMENT '1=Nháp, 2=Đã gửi QL, 3=Đang xử lý, 4=Đã có PO, 5=Đã nhận hàng, 6=Hủy',
    branch_id       CHAR(36)     NOT NULL,
    created_by      CHAR(36)     NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by      CHAR(36)     NULL,
    updated_at      DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_status    (status),
    INDEX idx_requester (requested_by),
    INDEX idx_date      (document_date),
    CONSTRAINT fk_pr_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_request_lines` *(cập nhật — thêm quantity_in_po)*
```sql
CREATE TABLE pur_purchase_request_lines (
    id                  CHAR(36)      NOT NULL,
    request_id          CHAR(36)      NOT NULL,
    product_id          CHAR(36)      NOT NULL,
    unit_id             CHAR(36)      NOT NULL,
    quantity            DECIMAL(18,4) NOT NULL DEFAULT 0,
    quantity_approved   DECIMAL(18,4) NOT NULL DEFAULT 0,
    quantity_in_po      DECIMAL(18,4) NOT NULL DEFAULT 0
                        COMMENT 'Số lượng đã được đưa vào PO; tăng khi tạo PO, giảm khi hủy PO',
    unit_price_estimate DECIMAL(18,4) NOT NULL DEFAULT 0,
    notes               TEXT          NULL,
    status              TINYINT       NOT NULL DEFAULT 1
                        COMMENT '1=Chờ, 2=Đang xử lý, 3=Hoàn thành, 4=Hủy',
    created_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_request  (request_id),
    INDEX idx_product  (product_id),
    FOREIGN KEY (request_id) REFERENCES pur_purchase_requests(id),
    FOREIGN KEY (product_id) REFERENCES inv_products(id),
    CONSTRAINT chk_prl_qty_in_po CHECK (quantity_in_po >= 0 AND quantity_in_po <= quantity_approved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_order_sources`
```sql
CREATE TABLE pur_purchase_order_sources (
    id              CHAR(36)  NOT NULL,
    order_id        CHAR(36)  NOT NULL,
    request_id      CHAR(36)  NOT NULL,
    request_line_id CHAR(36)  NOT NULL,
    order_line_id   CHAR(36)  NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_order_request_line (order_id, request_line_id),
    FOREIGN KEY (order_id)        REFERENCES pur_purchase_orders(id),
    FOREIGN KEY (request_id)      REFERENCES pur_purchase_requests(id),
    FOREIGN KEY (request_line_id) REFERENCES pur_purchase_request_lines(id),
    FOREIGN KEY (order_line_id)   REFERENCES pur_purchase_order_lines(id),
    INDEX idx_order   (order_id),
    INDEX idx_request (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_orders` *(cập nhật — delivery_staff_id FK → sys_profiles)*
```sql
CREATE TABLE pur_purchase_orders (
    id                     CHAR(36)      NOT NULL,
    document_number        VARCHAR(50)   NOT NULL,
    document_date          DATE          NOT NULL,
    supplier_id            CHAR(36)      NOT NULL COMMENT 'FK → sys_profiles.id (SUPPLIER)',
    payment_terms_id       CHAR(36)      NULL,
    expected_delivery_date DATE          NULL,
    shipping_type          ENUM('none','internal','external') NOT NULL DEFAULT 'none',
    shipping_fee           DECIMAL(18,4) NOT NULL DEFAULT 0,
    delivery_staff_id      CHAR(36)      NULL
                           COMMENT 'FK → sys_profiles.id (type_code=EMPLOYEE; khi shipping_type=internal)',
    carrier_id             CHAR(36)      NULL
                           COMMENT 'FK → shp_carriers.id (khi shipping_type=external)',
    description            TEXT          NULL,
    subtotal               DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount             DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount           DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                 TINYINT       NOT NULL DEFAULT 1,
    created_from_requests  TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id              CHAR(36)      NOT NULL,
    created_by             CHAR(36)      NOT NULL,
    created_at             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by             CHAR(36)      NULL,
    updated_at             DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_supplier       (supplier_id),
    INDEX idx_status         (status),
    INDEX idx_shipping_type  (shipping_type),
    INDEX idx_delivery_staff (delivery_staff_id),
    CONSTRAINT fk_po_supplier       FOREIGN KEY (supplier_id)       REFERENCES sys_profiles(id),
    CONSTRAINT fk_po_delivery_staff FOREIGN KEY (delivery_staff_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_po_branch         FOREIGN KEY (branch_id)         REFERENCES sys_branches(id),
    CONSTRAINT chk_po_shipping CHECK (
        (shipping_type = 'none'     AND delivery_staff_id IS NULL AND carrier_id IS NULL) OR
        (shipping_type = 'internal' AND delivery_staff_id IS NOT NULL AND carrier_id IS NULL) OR
        (shipping_type = 'external' AND carrier_id IS NOT NULL AND delivery_staff_id IS NULL)
    ),
    CONSTRAINT chk_po_shipping_fee CHECK (shipping_fee >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_order_lines`
```sql
CREATE TABLE pur_purchase_order_lines (
    id                CHAR(36)      NOT NULL,
    order_id          CHAR(36)      NOT NULL,
    line_number       INT           NOT NULL DEFAULT 1,
    product_id        CHAR(36)      NOT NULL,
    variant_id        CHAR(36)      NULL,
    unit_id           CHAR(36)      NOT NULL,
    ordered_quantity  DECIMAL(18,4) NOT NULL,
    received_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    unit_price        DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate          DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount        DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    warehouse_id      CHAR(36)      NOT NULL,
    request_line_id   CHAR(36)      NULL COMMENT 'FK → pur_purchase_request_lines.id (nếu từ yêu cầu)',
    PRIMARY KEY (id),
    FOREIGN KEY (order_id) REFERENCES pur_purchase_orders(id) ON DELETE CASCADE,
    INDEX idx_order        (order_id),
    INDEX idx_product      (product_id),
    INDEX idx_request_line (request_line_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_invoices` *(cập nhật — delivery_staff_id FK → sys_profiles)*
```sql
CREATE TABLE pur_purchase_invoices (
    id                       CHAR(36)      NOT NULL,
    document_number          VARCHAR(50)   NOT NULL,
    document_date            DATE          NOT NULL,
    supplier_id              CHAR(36)      NOT NULL,
    purchase_order_id        CHAR(36)      NULL,
    supplier_invoice_number  VARCHAR(100)  NULL,
    payment_method           ENUM('cash','bank','credit') NOT NULL DEFAULT 'credit',
    bank_account_id          CHAR(36)      NULL,
    payment_terms_id         CHAR(36)      NULL,
    shipping_type            ENUM('none','internal','external') NOT NULL DEFAULT 'none',
    shipping_fee             DECIMAL(18,4) NOT NULL DEFAULT 0,
    shipping_cost_method     ENUM('into_stock','expense') NOT NULL DEFAULT 'into_stock',
    shipping_payment_method  ENUM('cash','bank','credit') NULL,
    delivery_staff_id        CHAR(36)      NULL
                             COMMENT 'FK → sys_profiles.id (type_code=EMPLOYEE; khi internal)',
    carrier_id               CHAR(36)      NULL
                             COMMENT 'FK → shp_carriers.id (khi external)',
    subtotal                 DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount               DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount             DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                   TINYINT       NOT NULL DEFAULT 1,
    payment_status           TINYINT       NOT NULL DEFAULT 1,
    is_posted                TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id                CHAR(36)      NOT NULL,
    created_by               CHAR(36)      NOT NULL,
    created_at               DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by               CHAR(36)      NULL,
    updated_at               DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_supplier        (supplier_id),
    INDEX idx_status          (status),
    INDEX idx_shipping_type   (shipping_type),
    INDEX idx_delivery_staff  (delivery_staff_id),
    CONSTRAINT fk_pi_supplier        FOREIGN KEY (supplier_id)       REFERENCES sys_profiles(id),
    CONSTRAINT fk_pi_delivery_staff  FOREIGN KEY (delivery_staff_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_pi_branch          FOREIGN KEY (branch_id)         REFERENCES sys_branches(id),
    CONSTRAINT chk_pi_shipping_fee   CHECK (shipping_fee >= 0)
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

### `pur_purchase_returns`
```sql
CREATE TABLE pur_purchase_returns (
    id              CHAR(36)      NOT NULL,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    invoice_id      CHAR(36)      NULL,
    supplier_id     CHAR(36)      NOT NULL,
    warehouse_id    CHAR(36)      NOT NULL,
    return_method   TINYINT       NOT NULL DEFAULT 1
                    COMMENT '1=Giảm công nợ,2=Hoàn tiền',
    total_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT       NOT NULL DEFAULT 1,
    stock_issue_id  CHAR(36)      NULL
                    COMMENT 'FK → inv_stock_issues.id — phiếu xuất kho hàng trả',
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_supplier (supplier_id),
    CONSTRAINT fk_pret_supplier FOREIGN KEY (supplier_id) REFERENCES sys_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_return_lines`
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

### `pur_supplier_payments`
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

### `pur_supplier_payment_allocations`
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

### `pur_aggregated_request_items` *(MỚI — VIEW)*
```sql
CREATE OR REPLACE VIEW pur_aggregated_request_items AS
SELECT
    prl.product_id,
    p.code                                                    AS product_code,
    p.name                                                    AS product_name,
    prl.unit_id,
    u.name                                                    AS unit_name,
    SUM(prl.quantity)                                         AS total_qty_requested,
    SUM(prl.quantity_approved)                                AS total_qty_approved,
    SUM(prl.quantity_approved - COALESCE(prl.quantity_in_po, 0)) AS pending_qty,
    COUNT(DISTINCT prl.request_id)                            AS request_count,
    GROUP_CONCAT(
        DISTINCT pr.document_number
        ORDER BY pr.document_date
        SEPARATOR ', '
    )                                                         AS from_requests,
    MIN(pr.document_date)                                     AS earliest_request_date,
    pr.branch_id
FROM pur_purchase_request_lines prl
JOIN pur_purchase_requests pr   ON pr.id  = prl.request_id
JOIN inv_products p             ON p.id   = prl.product_id
JOIN inv_units_of_measure u     ON u.id   = prl.unit_id
WHERE pr.status IN (2, 3)           -- Đã duyệt hoặc Đang xử lý
  AND prl.quantity_in_po < prl.quantity_approved
  AND pr.is_active = 1
  AND p.is_active = 1
GROUP BY
    prl.product_id,
    p.code,
    p.name,
    prl.unit_id,
    u.name,
    pr.branch_id
HAVING pending_qty > 0;
```

---

## III. MIGRATION TỪ V1.1.3

```sql
-- 1. Thêm quantity_in_po vào pur_purchase_request_lines
ALTER TABLE pur_purchase_request_lines
  ADD COLUMN quantity_in_po DECIMAL(18,4) NOT NULL DEFAULT 0
      COMMENT 'Số lượng đã được đưa vào PO'
      AFTER quantity_approved;

-- 2. Đổi FK delivery_staff_id từ usr_users sang sys_profiles (pur_purchase_orders)
ALTER TABLE pur_purchase_orders
  DROP FOREIGN KEY IF EXISTS fk_po_delivery_staff;
ALTER TABLE pur_purchase_orders
  ADD CONSTRAINT fk_po_delivery_staff
      FOREIGN KEY (delivery_staff_id) REFERENCES sys_profiles(id);
ALTER TABLE pur_purchase_orders
  MODIFY COLUMN delivery_staff_id CHAR(36) NULL
      COMMENT 'FK → sys_profiles.id (type_code=EMPLOYEE; khi shipping_type=internal)';

-- 3. Đổi FK delivery_staff_id (pur_purchase_invoices)
ALTER TABLE pur_purchase_invoices
  DROP FOREIGN KEY IF EXISTS fk_pi_delivery_staff;
ALTER TABLE pur_purchase_invoices
  ADD CONSTRAINT fk_pi_delivery_staff
      FOREIGN KEY (delivery_staff_id) REFERENCES sys_profiles(id);

-- 4. Tạo view
CREATE OR REPLACE VIEW pur_aggregated_request_items AS ...;  -- xem trên

-- 5. Migrate delivery_staff_id data nếu cần
-- (Nếu hệ thống dùng cùng UUID cho user và profile, không cần migrate)
-- Nếu khác UUID:
UPDATE pur_purchase_orders po
JOIN usr_users u ON u.id = po.delivery_staff_id
SET po.delivery_staff_id = u.profile_id
WHERE po.delivery_staff_id IS NOT NULL;

UPDATE pur_purchase_invoices pi
JOIN usr_users u ON u.id = pi.delivery_staff_id
SET pi.delivery_staff_id = u.profile_id
WHERE pi.delivery_staff_id IS NOT NULL;

-- 6. Thêm permissions mới
INSERT INTO usr_permissions (id, code, module, description) VALUES
(UUID(), 'pur.aggregated_request.view',       'PUR', 'Xem bảng tổng hợp items yêu cầu'),
(UUID(), 'pur.purchase_order.create_from_agg','PUR', 'Lập PO từ bảng tổng hợp items');
```

---

## IV. QUERY MẪU

### Theo dõi NV giao vận nội bộ mua hàng (v1.1.5)

```sql
-- Dùng sys_profiles thay vì usr_users
SELECT
  sp.name              AS delivery_staff_name,
  COUNT(pi.id)         AS delivery_trips,
  SUM(pi.total_amount) AS total_goods_value,
  SUM(pi.shipping_fee) AS total_shipping_fee
FROM pur_purchase_invoices pi
JOIN sys_profiles sp ON sp.id = pi.delivery_staff_id
WHERE pi.shipping_type = 'internal'
  AND pi.is_posted = 1
  AND pi.branch_id = :branch_id
  AND YEAR(pi.document_date)  = :year
  AND MONTH(pi.document_date) = :month
GROUP BY pi.delivery_staff_id, sp.name
ORDER BY delivery_trips DESC;
```

### Xem bảng tổng hợp yêu cầu

```sql
SELECT
  product_code, product_name, unit_name,
  pending_qty, request_count, from_requests,
  earliest_request_date,
  DATEDIFF(CURDATE(), earliest_request_date) AS days_waiting
FROM pur_aggregated_request_items
WHERE branch_id = :branch_id
ORDER BY days_waiting DESC, pending_qty DESC;
```
