# MODULE PUR — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.3 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1.2:** Bổ sung `ordered_quantity`, `received_quantity` vào `pur_purchase_request_lines`; mở rộng giá trị status của `pur_purchase_request_lines` (thêm Đang nhập, Nhận thiếu); thêm sự kiện NTF trong bus_event_queue

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1.2 |
|------|------------------|
| `pur_purchase_requests` | Không đổi |
| `pur_purchase_request_lines` | **Cập nhật** — thêm `ordered_quantity`, `received_quantity`; mở rộng COMMENT của `status` |
| `pur_purchase_order_sources` | Không đổi |
| `pur_purchase_orders` | Không đổi |
| `pur_purchase_order_lines` | Không đổi |
| `pur_purchase_invoices` | Không đổi |
| `pur_purchase_invoice_lines` | Không đổi |
| `pur_purchase_returns` | Không đổi |
| `pur_purchase_return_lines` | Không đổi |
| `pur_supplier_payables` | Không đổi |
| `pur_supplier_payments` | Không đổi |
| `pur_supplier_payment_allocations` | Không đổi |

---

## II. THIẾT KẾ CHI TIẾT

### `pur_purchase_requests` *(không đổi)*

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

### `pur_purchase_request_lines` *(cập nhật — thêm ordered_quantity, received_quantity, mở rộng status)*

```sql
CREATE TABLE pur_purchase_request_lines (
    id                    CHAR(36)      NOT NULL,
    request_id            CHAR(36)      NOT NULL,
    line_number           INT           NOT NULL DEFAULT 1,
    product_id            CHAR(36)      NOT NULL,
    variant_id            CHAR(36)      NULL,
    unit_id               CHAR(36)      NOT NULL,
    requested_quantity    DECIMAL(18,4) NOT NULL              COMMENT 'SL NV yêu cầu',
    ordered_quantity      DECIMAL(18,4) NOT NULL DEFAULT 0    COMMENT 'SL đã đưa vào PO (quản lý có thể điều chỉnh)',
    received_quantity     DECIMAL(18,4) NOT NULL DEFAULT 0    COMMENT 'SL đã thực nhận (tích lũy từ phiếu nhập kho)',
    estimated_price       DECIMAL(18,4) NOT NULL DEFAULT 0    COMMENT 'Giá ước tính (tùy chọn)',
    suggested_supplier_id CHAR(36)      NULL                  COMMENT 'NCC gợi ý từ NV',
    warehouse_id          CHAR(36)      NOT NULL              COMMENT 'Kho cần nhập',
    note                  VARCHAR(500)  NULL,
    status                TINYINT       NOT NULL DEFAULT 1
                          COMMENT '1=Chờ, 2=Đã gửi QL, 3=Đang nhập hàng, 4=Đã nhận đủ, 5=Nhận thiếu, 6=Hủy',
    PRIMARY KEY (id),
    FOREIGN KEY (request_id) REFERENCES pur_purchase_requests(id) ON DELETE CASCADE,
    INDEX idx_request (request_id),
    INDEX idx_product (product_id),
    INDEX idx_status  (status),
    CONSTRAINT chk_prl_qty          CHECK (requested_quantity > 0),
    CONSTRAINT chk_prl_ordered_qty  CHECK (ordered_quantity >= 0),
    CONSTRAINT chk_prl_received_qty CHECK (received_quantity >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_order_sources` *(không đổi)*

```sql
CREATE TABLE pur_purchase_order_sources (
    id                  CHAR(36)  NOT NULL,
    order_id            CHAR(36)  NOT NULL,
    request_id          CHAR(36)  NOT NULL,
    request_line_id     CHAR(36)  NOT NULL,
    order_line_id       CHAR(36)  NOT NULL,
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

### `pur_purchase_orders` *(không đổi)*

```sql
CREATE TABLE pur_purchase_orders (
    id                     CHAR(36)      NOT NULL,
    document_number        VARCHAR(50)   NOT NULL,
    document_date          DATE          NOT NULL,
    supplier_id            CHAR(36)      NOT NULL COMMENT 'FK → sys_profiles.id (SUPPLIER)',
    payment_terms_id       CHAR(36)      NULL,
    expected_delivery_date DATE          NULL,
    description            TEXT          NULL,
    subtotal               DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount             DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount           DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                 TINYINT       NOT NULL DEFAULT 1
                           COMMENT '1=Nháp, 2=Đã gửi NCC, 3=Đang nhận, 4=Hoàn thành, 5=Hủy',
    created_from_requests  TINYINT(1)    NOT NULL DEFAULT 0
                           COMMENT '1=Tạo từ tổng hợp yêu cầu mua; 0=Tạo trực tiếp',
    branch_id              CHAR(36)      NOT NULL,
    created_by             CHAR(36)      NOT NULL,
    created_at             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by             CHAR(36)      NULL,
    updated_at             DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_supplier (supplier_id),
    INDEX idx_status   (status),
    CONSTRAINT fk_po_supplier FOREIGN KEY (supplier_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_po_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_order_lines` *(không đổi)*

```sql
CREATE TABLE pur_purchase_order_lines (
    id               CHAR(36)      NOT NULL,
    order_id         CHAR(36)      NOT NULL,
    line_number      INT           NOT NULL DEFAULT 1,
    product_id       CHAR(36)      NOT NULL,
    variant_id       CHAR(36)      NULL,
    unit_id          CHAR(36)      NOT NULL,
    ordered_quantity DECIMAL(18,4) NOT NULL,
    received_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    unit_price       DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate         DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount       DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
    warehouse_id     CHAR(36)      NOT NULL,
    request_line_id  CHAR(36)      NULL COMMENT 'FK → pur_purchase_request_lines.id (nếu từ yêu cầu)',
    PRIMARY KEY (id),
    FOREIGN KEY (order_id) REFERENCES pur_purchase_orders(id) ON DELETE CASCADE,
    INDEX idx_order        (order_id),
    INDEX idx_product      (product_id),
    INDEX idx_request_line (request_line_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_invoices` *(không đổi)*

```sql
CREATE TABLE pur_purchase_invoices (
    id                   CHAR(36)      NOT NULL,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    supplier_id          CHAR(36)      NOT NULL,
    purchase_order_id    CHAR(36)      NULL COMMENT 'FK → pur_purchase_orders.id',
    payment_method       ENUM('cash','bank','credit') NOT NULL DEFAULT 'credit',
    bank_account_id      CHAR(36)      NULL,
    payment_terms_id     CHAR(36)      NULL,
    subtotal             DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount           DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    status               TINYINT       NOT NULL DEFAULT 1
                         COMMENT '1=Nháp, 2=Đã ghi sổ, 3=Hủy',
    payment_status       TINYINT       NOT NULL DEFAULT 1
                         COMMENT '1=Chưa TT, 2=TT một phần, 3=Đã TT đủ',
    is_posted            TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_supplier (supplier_id),
    INDEX idx_status   (status),
    CONSTRAINT fk_pi_supplier FOREIGN KEY (supplier_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_pi_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. SỰ KIỆN BUS — CẬP NHẬT

Các sự kiện mới do module PUR phát sinh (thêm vào `ntf_configs`):

```sql
-- Cấu hình NTF cho sự kiện lập PO từ yêu cầu
INSERT INTO ntf_configs (id, event_type, title_template, body_template, channels, scope) VALUES
(UUID(),
 'PURCHASE_REQUEST_LINE_IN_PROGRESS',
 'Yêu cầu nhập hàng đã được lập PO',
 'Yêu cầu {{request_document_number}} của bạn đã được lập PO {{order_document_number}}. Chi tiết: {{line_details}}',
 '["in_app"]',
 'branch');

-- Cấu hình NTF khi PO bị hủy (hoàn yêu cầu)
INSERT INTO ntf_configs (id, event_type, title_template, body_template, channels, scope) VALUES
(UUID(),
 'PURCHASE_REQUEST_LINE_REVERTED',
 'PO đã hủy — Yêu cầu nhập hàng đang chờ xử lý lại',
 'PO {{order_document_number}} đã bị hủy. Yêu cầu {{request_document_number}} của bạn đang chờ quản lý xử lý lại.',
 '["in_app"]',
 'branch');

-- Recipient rule: gửi đến NV lập phiếu (dynamic)
INSERT INTO ntf_recipient_rules (id, config_id, recipient_type, recipient_value, branch_scope) VALUES
(UUID(), <config_id_IN_PROGRESS>, 'dynamic', 'payload.requested_by', 'event_branch'),
(UUID(), <config_id_REVERTED>,    'dynamic', 'payload.requested_by', 'event_branch');
```

---

## IV. MIGRATION TỪ V1.1.2

```sql
-- 1. Thêm cột ordered_quantity và received_quantity
ALTER TABLE pur_purchase_request_lines
  ADD COLUMN ordered_quantity  DECIMAL(18,4) NOT NULL DEFAULT 0
      COMMENT 'SL đã đưa vào PO (quản lý có thể điều chỉnh)'
      AFTER requested_quantity,
  ADD COLUMN received_quantity DECIMAL(18,4) NOT NULL DEFAULT 0
      COMMENT 'SL đã thực nhận (tích lũy từ phiếu nhập kho)'
      AFTER ordered_quantity;

-- 2. Cập nhật COMMENT cho cột status (mở rộng giá trị)
-- MySQL không thể ALTER chỉ COMMENT; thực hiện MODIFY COLUMN
ALTER TABLE pur_purchase_request_lines
  MODIFY COLUMN status TINYINT NOT NULL DEFAULT 1
      COMMENT '1=Chờ, 2=Đã gửi QL, 3=Đang nhập hàng, 4=Đã nhận đủ, 5=Nhận thiếu, 6=Hủy';

-- 3. Migration dữ liệu hiện có:
-- Dòng status=3 (cũ: Đã nhận hàng) → 4 (Đã nhận đủ), received_quantity = ordered_quantity = requested_quantity
UPDATE pur_purchase_request_lines
SET status = 4,
    ordered_quantity  = requested_quantity,
    received_quantity = requested_quantity
WHERE status = 3;

-- Dòng status=2 (Đã thêm vào PO → trong v1.1.2) → 3 (Đang nhập hàng)
-- Đồng thời set ordered_quantity từ PO line tương ứng
UPDATE pur_purchase_request_lines prl
JOIN pur_purchase_order_sources pos ON pos.request_line_id = prl.id
JOIN pur_purchase_order_lines pol ON pol.id = pos.order_line_id
SET prl.status = 3,
    prl.ordered_quantity = pol.ordered_quantity
WHERE prl.status = 2;

-- 4. Thêm document_sequence cho NTF events nếu chưa có
-- (xử lý trong ntf_configs seed — xem mục III)

-- 5. Thêm CHECK constraints mới
ALTER TABLE pur_purchase_request_lines
  ADD CONSTRAINT chk_prl_ordered_qty  CHECK (ordered_quantity >= 0),
  ADD CONSTRAINT chk_prl_received_qty CHECK (received_quantity >= 0);
```

---

## V. QUERY MẪU

### Màn hình PUR-AGG-01: Danh sách phiếu yêu cầu (quản lý)

```sql
SELECT
  pr.id,
  pr.document_number,
  pr.document_date,
  u.full_name        AS requested_by_name,
  pr.status          AS request_status,
  COUNT(prl.id)      AS total_lines,
  SUM(CASE WHEN prl.status = 2 THEN 1 ELSE 0 END) AS pending_lines,
  SUM(CASE WHEN prl.status = 3 THEN 1 ELSE 0 END) AS in_progress_lines,
  SUM(CASE WHEN prl.status IN (4,5) THEN 1 ELSE 0 END) AS received_lines
FROM pur_purchase_requests pr
JOIN usr_users u          ON u.id = pr.requested_by
JOIN pur_purchase_request_lines prl ON prl.request_id = pr.id
WHERE pr.branch_id = :branch_id
  AND pr.status IN (2, 3, 4)
GROUP BY pr.id, pr.document_number, pr.document_date, u.full_name, pr.status
ORDER BY pr.document_date DESC;
```

### Chi tiết phiếu yêu cầu (PUR-AGG-02)

```sql
SELECT
  prl.id,
  prl.line_number,
  p.product_name,
  u.unit_name,
  prl.requested_quantity,
  prl.ordered_quantity,
  prl.received_quantity,
  prl.estimated_price,
  sp.profile_name     AS suggested_supplier,
  w.warehouse_name    AS target_warehouse,
  prl.status          AS line_status,
  prl.note
FROM pur_purchase_request_lines prl
JOIN inv_products p   ON p.id = prl.product_id
JOIN sys_units u      ON u.id = prl.unit_id
LEFT JOIN sys_profiles sp ON sp.id = prl.suggested_supplier_id
JOIN inv_warehouses w ON w.id = prl.warehouse_id
WHERE prl.request_id = :request_id
ORDER BY prl.line_number;
```

### Theo dõi nhận hàng theo yêu cầu

```sql
SELECT
  pr.document_number AS request_no,
  u.full_name        AS requested_by,
  p.product_name,
  prl.requested_quantity,
  prl.ordered_quantity,
  prl.received_quantity,
  (prl.ordered_quantity - prl.received_quantity) AS remaining_quantity,
  CASE prl.status
    WHEN 1 THEN 'Chờ'
    WHEN 2 THEN 'Đã gửi QL'
    WHEN 3 THEN 'Đang nhập hàng'
    WHEN 4 THEN 'Đã nhận đủ'
    WHEN 5 THEN 'Nhận thiếu'
    WHEN 6 THEN 'Hủy'
  END AS status_label
FROM pur_purchase_request_lines prl
JOIN pur_purchase_requests pr ON pr.id = prl.request_id
JOIN usr_users u              ON u.id = pr.requested_by
JOIN inv_products p           ON p.id = prl.product_id
WHERE pr.branch_id = :branch_id
  AND prl.status IN (3, 5)  -- Đang nhập hoặc nhận thiếu
ORDER BY pr.document_date, prl.line_number;
```
