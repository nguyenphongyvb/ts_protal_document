# MODULE INV — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** price_lists thêm target; stock_receipts/issues thêm reversal; bảng gia công mới

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1 |
|------|-----------------|
| `inv_products` | Không đổi |
| `inv_product_categories` | Không đổi |
| `inv_product_variants` | Không đổi |
| `inv_units_of_measure` | Không đổi |
| `inv_product_unit_conversions` | Không đổi |
| `inv_warehouses` | Thêm ràng buộc `branch_id NOT NULL` (đã có nhưng làm rõ) |
| `inv_warehouse_inventory` | Không đổi |
| `inv_stock_receipts` | Thêm `cancellation_status`, `reversal_of_id` |
| `inv_stock_receipt_lines` | Không đổi |
| `inv_stock_issues` | Thêm `cancellation_status`, `reversal_of_id` |
| `inv_stock_issue_lines` | Không đổi |
| `inv_stock_transfers` | Không đổi |
| `inv_stock_transfer_lines` | Không đổi (đã có từ v1.1) |
| `inv_price_lists` | Thêm `target_type`, `target_id` |
| `inv_price_list_items` | Không đổi |
| `inv_outsourcing_orders` | **Mới** — phiếu gia công |
| `inv_outsourcing_order_inputs` | **Mới** — NVL đầu vào |
| `inv_outsourcing_order_outputs` | **Mới** — TP đầu ra |

---

## II. THIẾT KẾ CHI TIẾT

### `inv_warehouses` *(ràng buộc branch_id rõ ràng)*
```sql
CREATE TABLE inv_warehouses (
    id          CHAR(36)     NOT NULL,
    code        VARCHAR(20)  NOT NULL,
    name        VARCHAR(255) NOT NULL,
    address     VARCHAR(500) NULL,
    branch_id   CHAR(36)     NOT NULL COMMENT 'Kho bắt buộc thuộc về 1 chi nhánh',
    description TEXT         NULL,
    created_by  CHAR(36)     NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by  CHAR(36)     NULL,
    updated_at  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id),
    INDEX idx_branch (branch_id),
    CONSTRAINT fk_wh_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_price_lists` *(cập nhật — thêm target)*
```sql
CREATE TABLE inv_price_lists (
    id           CHAR(36)      NOT NULL,
    code         VARCHAR(20)   NOT NULL,
    name         VARCHAR(255)  NOT NULL,
    currency_code CHAR(3)      NOT NULL DEFAULT 'VND',
    target_type  ENUM('general','customer_group','employee_group','branch')
                 NOT NULL DEFAULT 'general'
                 COMMENT 'general=áp dụng chung; *_group=theo nhóm; branch=theo chi nhánh',
    target_id    CHAR(36)      NULL
                 COMMENT 'NULL khi general; group_id khi *_group; branch_id khi branch',
    effective_from DATE         NULL,
    effective_to   DATE         NULL,
    description  TEXT          NULL,
    branch_id    CHAR(36)      NOT NULL,
    created_by   CHAR(36)      NOT NULL,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by   CHAR(36)      NULL,
    updated_at   DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active    TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id),
    INDEX idx_target (target_type, target_id),
    CONSTRAINT fk_pl_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_stock_receipts` *(cập nhật — thêm reversal)*
```sql
CREATE TABLE inv_stock_receipts (
    id                   CHAR(36)      NOT NULL,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    receipt_type         TINYINT       NOT NULL
                         COMMENT '1=Mua hàng,2=Hoàn bán,3=Điều chỉnh,4=Chuyển kho,5=Hoàn VC,6=Gia công,7=Đảo',
    warehouse_id         CHAR(36)      NOT NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL,
    supplier_id          CHAR(36)      NULL,
    description          TEXT          NULL,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    status               TINYINT       NOT NULL DEFAULT 1
                         COMMENT '1=Nháp,2=Đã xác nhận,3=Đã đảo (bị hủy bởi reversal)',
    cancellation_status  ENUM('none','reversed') NOT NULL DEFAULT 'none'
                         COMMENT 'none=bình thường; reversed=đã bị đảo bởi phiếu khác',
    reversal_of_id       CHAR(36)      NULL
                         COMMENT 'Nếu đây là phiếu đảo: trỏ đến phiếu gốc bị đảo',
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_date       (document_date),
    INDEX idx_warehouse  (warehouse_id),
    INDEX idx_source     (source_document_type, source_document_id),
    INDEX idx_status     (status),
    INDEX idx_reversal   (reversal_of_id),
    CONSTRAINT fk_sr_warehouse FOREIGN KEY (warehouse_id) REFERENCES inv_warehouses(id),
    CONSTRAINT fk_sr_branch    FOREIGN KEY (branch_id)    REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_stock_issues` *(cập nhật — thêm reversal)*
```sql
CREATE TABLE inv_stock_issues (
    id                   CHAR(36)      NOT NULL,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    issue_type           TINYINT       NOT NULL
                         COMMENT '1=Bán hàng,2=Trả hàng mua,3=Chuyển kho,4=Điều chỉnh,5=Xuất dùng,6=Xuất gia công,7=Đảo',
    warehouse_id         CHAR(36)      NOT NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL,
    customer_id          CHAR(36)      NULL,
    description          TEXT          NULL,
    total_quantity       DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    status               TINYINT       NOT NULL DEFAULT 1
                         COMMENT '1=Nháp,2=Đã xác nhận,3=Đã đảo',
    cancellation_status  ENUM('none','reversed') NOT NULL DEFAULT 'none',
    reversal_of_id       CHAR(36)      NULL
                         COMMENT 'Nếu là phiếu đảo: trỏ đến phiếu xuất gốc',
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_date      (document_date),
    INDEX idx_warehouse (warehouse_id),
    INDEX idx_source    (source_document_type, source_document_id),
    INDEX idx_status    (status),
    INDEX idx_reversal  (reversal_of_id),
    CONSTRAINT fk_si_warehouse FOREIGN KEY (warehouse_id) REFERENCES inv_warehouses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_outsourcing_orders` *(MỚI)*
```sql
CREATE TABLE inv_outsourcing_orders (
    id              CHAR(36)      NOT NULL,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    warehouse_id    CHAR(36)      NOT NULL COMMENT 'Kho thực hiện gia công',
    description     TEXT          NULL,
    status          TINYINT       NOT NULL DEFAULT 1
                    COMMENT '1=Nháp,2=Đã xác nhận (xuất NVL + nhập TP),3=Hủy',
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by      CHAR(36)      NULL,
    updated_at      DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    CONSTRAINT fk_oco_warehouse FOREIGN KEY (warehouse_id) REFERENCES inv_warehouses(id),
    CONSTRAINT fk_oco_branch    FOREIGN KEY (branch_id)    REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_outsourcing_order_inputs` *(MỚI — NVL đầu vào)*
```sql
CREATE TABLE inv_outsourcing_order_inputs (
    id              CHAR(36)      NOT NULL,
    order_id        CHAR(36)      NOT NULL,
    line_number     INT           NOT NULL DEFAULT 1,
    product_id      CHAR(36)      NOT NULL,
    variant_id      CHAR(36)      NULL,
    unit_id         CHAR(36)      NOT NULL,
    quantity        DECIMAL(18,4) NOT NULL,
    cost_price      DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Snapshot giá bình quân lúc xuất',
    stock_issue_id  CHAR(36)      NULL COMMENT 'FK → inv_stock_issues.id sau khi XN',
    PRIMARY KEY (id),
    FOREIGN KEY (order_id) REFERENCES inv_outsourcing_orders(id) ON DELETE CASCADE,
    INDEX idx_order   (order_id),
    INDEX idx_product (product_id),
    CONSTRAINT chk_oci_qty CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_outsourcing_order_outputs` *(MỚI — TP đầu ra)*
```sql
CREATE TABLE inv_outsourcing_order_outputs (
    id               CHAR(36)      NOT NULL,
    order_id         CHAR(36)      NOT NULL,
    line_number      INT           NOT NULL DEFAULT 1,
    product_id       CHAR(36)      NOT NULL,
    variant_id       CHAR(36)      NULL,
    unit_id          CHAR(36)      NOT NULL,
    quantity         DECIMAL(18,4) NOT NULL,
    computed_cost    DECIMAL(18,4) NOT NULL DEFAULT 0
                     COMMENT 'Giá vốn = Tổng giá trị NVL đầu vào / số lượng TP đầu ra',
    stock_receipt_id CHAR(36)      NULL COMMENT 'FK → inv_stock_receipts.id sau khi XN',
    PRIMARY KEY (id),
    FOREIGN KEY (order_id) REFERENCES inv_outsourcing_orders(id) ON DELETE CASCADE,
    INDEX idx_order   (order_id),
    INDEX idx_product (product_id),
    CONSTRAINT chk_oco_qty CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. CÔNG THỨC GIÁ BÌNH QUÂN KHI REVERSAL

```sql
-- Khi đảo phiếu nhập kho (hủy nhập):
-- Cần trừ ngược phần đã cộng vào giá bình quân
-- new_avg = (old_qty * old_avg - reversed_qty * reversed_price) / (old_qty - reversed_qty)
-- Nếu (old_qty - reversed_qty) <= 0: set avg = 0

UPDATE inv_warehouse_inventory
SET
  average_cost_price = CASE
    WHEN (quantity_on_hand - :rev_qty) > 0
    THEN (quantity_on_hand * average_cost_price - :rev_qty * :rev_price)
         / (quantity_on_hand - :rev_qty)
    ELSE 0
  END,
  quantity_on_hand = quantity_on_hand - :rev_qty
WHERE product_id = :pid AND warehouse_id = :wid AND unit_id = :uid;
```

---

## IV. MIGRATION TỪ V1.1

```sql
-- 1. Thêm cột vào inv_stock_receipts
ALTER TABLE inv_stock_receipts
  ADD COLUMN cancellation_status ENUM('none','reversed') NOT NULL DEFAULT 'none',
  ADD COLUMN reversal_of_id      CHAR(36) NULL,
  ADD INDEX  idx_reversal        (reversal_of_id);

-- 2. Thêm cột vào inv_stock_issues  
ALTER TABLE inv_stock_issues
  ADD COLUMN cancellation_status ENUM('none','reversed') NOT NULL DEFAULT 'none',
  ADD COLUMN reversal_of_id      CHAR(36) NULL,
  ADD INDEX  idx_reversal        (reversal_of_id);

-- 3. Thêm cột target vào inv_price_lists
ALTER TABLE inv_price_lists
  ADD COLUMN target_type ENUM('general','customer_group','employee_group','branch')
    NOT NULL DEFAULT 'general',
  ADD COLUMN target_id CHAR(36) NULL,
  ADD INDEX  idx_target (target_type, target_id);

-- 4. Tạo 3 bảng gia công
CREATE TABLE inv_outsourcing_orders (...);
CREATE TABLE inv_outsourcing_order_inputs (...);
CREATE TABLE inv_outsourcing_order_outputs (...);

-- 5. Đảm bảo branch_id NOT NULL trên inv_warehouses (kiểm tra dữ liệu trước)
-- ALTER TABLE inv_warehouses MODIFY COLUMN branch_id CHAR(36) NOT NULL;
```
