# MODULE INV — THIẾT KẾ CƠ SỞ DỮ LIỆU (Kho hàng)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v3 |
|------|----------------|
| `inv_product_categories` | Đổi tên từ `product_categories` |
| `inv_products` | Đổi tên từ `products` |
| `inv_units_of_measure` | Đổi tên từ `units_of_measure` |
| `inv_product_unit_conversions` | Đổi tên từ `product_unit_conversions` |
| `inv_product_variants` | Đổi tên từ `product_variants` |
| `inv_warehouses` | Đổi tên từ `warehouses` |
| `inv_warehouse_inventory` | Đổi tên từ `warehouse_inventory` |
| `inv_stock_receipts` | Đổi tên từ `stock_receipts` |
| `inv_stock_receipt_lines` | Đổi tên từ `stock_receipt_lines` |
| `inv_stock_issues` | Đổi tên từ `stock_issues` |
| `inv_stock_issue_lines` | Đổi tên từ `stock_issue_lines` |
| `inv_stock_transfers` | Đổi tên từ `stock_transfers` |
| `inv_stock_transfer_lines` | **MỚI** — chi tiết chuyển kho |
| `inv_price_lists` | Đổi tên từ `price_lists` |
| `inv_price_list_items` | Đổi tên từ `price_list_items` |

---

## II. THIẾT KẾ CHI TIẾT

### `inv_product_categories`
```sql
CREATE TABLE inv_product_categories (
    id          CHAR(36)     NOT NULL,
    code        VARCHAR(20)  NOT NULL,
    name        VARCHAR(255) NOT NULL,
    parent_id   CHAR(36)     NULL,
    level       TINYINT      NOT NULL DEFAULT 1,
    description TEXT         NULL,
    sync_status VARCHAR(50)  NOT NULL DEFAULT 'local',
    deleted_at  DATETIME     NULL,
    created_by  CHAR(36)     NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by  CHAR(36)     NULL,
    updated_at  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code),
    INDEX idx_parent     (parent_id),
    INDEX idx_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_products`
```sql
CREATE TABLE inv_products (
    id                     CHAR(36)      NOT NULL,
    code                   VARCHAR(25)   NOT NULL,
    name                   VARCHAR(255)  NOT NULL,
    full_name              VARCHAR(512)  NULL,
    product_type           TINYINT       NOT NULL DEFAULT 1
                           COMMENT '1=Hàng hóa,2=NVL,3=TP,4=Dịch vụ',
    category_id            CHAR(36)      NULL,
    base_unit_id           CHAR(36)      NOT NULL,
    description            TEXT          NULL,
    barcode                VARCHAR(100)  NULL,
    slug                   VARCHAR(512)  NULL,
    default_purchase_price DECIMAL(18,4) NOT NULL DEFAULT 0,
    base_price             DECIMAL(18,4) NOT NULL DEFAULT 0,
    retail_price           DECIMAL(18,4) NOT NULL DEFAULT 0,
    wholesale_price        DECIMAL(18,4) NOT NULL DEFAULT 0,
    minimum_stock_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    maximum_stock_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    master_product_id      CHAR(36)      NULL,
    track_serial_number    TINYINT(1)    NOT NULL DEFAULT 0,
    track_lot_number       TINYINT(1)    NOT NULL DEFAULT 0,
    has_variants           TINYINT(1)    NOT NULL DEFAULT 0,
    inventory_account      VARCHAR(20)   NULL DEFAULT '156',
    cost_of_goods_account  VARCHAR(20)   NULL DEFAULT '632',
    revenue_account        VARCHAR(20)   NULL DEFAULT '511',
    sync_status            VARCHAR(50)   NOT NULL DEFAULT 'local',
    deleted_at             DATETIME      NULL,
    branch_id              CHAR(36)      NOT NULL,
    created_by             CHAR(36)      NOT NULL,
    created_at             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by             CHAR(36)      NULL,
    updated_at             DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active              TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code),
    INDEX idx_barcode    (barcode),
    INDEX idx_category   (category_id),
    INDEX idx_branch     (branch_id),
    INDEX idx_updated_at (updated_at),
    CONSTRAINT fk_prod_category FOREIGN KEY (category_id) REFERENCES inv_product_categories(id),
    CONSTRAINT fk_prod_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_warehouse_inventory`
```sql
CREATE TABLE inv_warehouse_inventory (
    id                  CHAR(36)      NOT NULL,
    product_id          CHAR(36)      NOT NULL,
    variant_id          CHAR(36)      NULL,
    warehouse_id        CHAR(36)      NOT NULL,
    unit_id             CHAR(36)      NOT NULL,
    quantity_on_hand    DECIMAL(18,4) NOT NULL DEFAULT 0,
    average_cost_price  DECIMAL(18,4) NOT NULL DEFAULT 0,
    reserved            DECIMAL(18,4) NOT NULL DEFAULT 0,
    actual_reserved     DECIMAL(18,4) NOT NULL DEFAULT 0,
    min_quantity        DECIMAL(18,4) NOT NULL DEFAULT 0,
    max_quantity        DECIMAL(18,4) NOT NULL DEFAULT 0,
    last_updated        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_at          DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_product_warehouse (product_id, warehouse_id, unit_id, variant_id),
    INDEX idx_product    (product_id),
    INDEX idx_warehouse  (warehouse_id),
    INDEX idx_updated_at (updated_at),
    CONSTRAINT fk_wi_product   FOREIGN KEY (product_id)   REFERENCES inv_products(id),
    CONSTRAINT fk_wi_warehouse FOREIGN KEY (warehouse_id) REFERENCES inv_warehouses(id),
    CONSTRAINT chk_wi_qty      CHECK (quantity_on_hand >= -0.001)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_stock_receipts`
```sql
CREATE TABLE inv_stock_receipts (
    id                   CHAR(36)      NOT NULL,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    receipt_type         TINYINT       NOT NULL
                         COMMENT '1=Mua hàng,2=Trả hàng bán,3=Sản xuất,4=Chuyển kho,5=Khác',
    warehouse_id         CHAR(36)      NOT NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL
                         COMMENT 'pur_purchase_invoices|sal_sales_returns|shp_return_shipments',
    supplier_id          CHAR(36)      NULL COMMENT 'FK → sys_profiles.id',
    description          TEXT          NULL,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    status               TINYINT       NOT NULL DEFAULT 1
                         COMMENT '1=Nháp,2=Đã xác nhận,3=Hủy',
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_document_date (document_date),
    INDEX idx_warehouse     (warehouse_id),
    INDEX idx_source        (source_document_type, source_document_id),
    INDEX idx_status        (status),
    CONSTRAINT fk_sr_warehouse FOREIGN KEY (warehouse_id) REFERENCES inv_warehouses(id),
    CONSTRAINT fk_sr_branch    FOREIGN KEY (branch_id)    REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_stock_issues`
```sql
CREATE TABLE inv_stock_issues (
    id                   CHAR(36)      NOT NULL,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    issue_type           TINYINT       NOT NULL
                         COMMENT '1=Bán hàng,2=Trả hàng mua,3=Chuyển kho,4=Sản xuất,5=Khác',
    warehouse_id         CHAR(36)      NOT NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL
                         COMMENT 'sal_sales_invoices|pur_purchase_returns',
    customer_id          CHAR(36)      NULL COMMENT 'FK → sys_profiles.id',
    description          TEXT          NULL,
    total_quantity       DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    status               TINYINT       NOT NULL DEFAULT 1,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_document_date (document_date),
    INDEX idx_warehouse     (warehouse_id),
    INDEX idx_source        (source_document_type, source_document_id),
    INDEX idx_status        (status),
    CONSTRAINT fk_si_warehouse FOREIGN KEY (warehouse_id) REFERENCES inv_warehouses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_stock_transfer_lines` *(MỚI)*
```sql
CREATE TABLE inv_stock_transfer_lines (
    id           CHAR(36)      NOT NULL,
    transfer_id  CHAR(36)      NOT NULL,
    line_number  INT           NOT NULL DEFAULT 1,
    product_id   CHAR(36)      NOT NULL,
    variant_id   CHAR(36)      NULL,
    unit_id      CHAR(36)      NOT NULL,
    quantity     DECIMAL(18,4) NOT NULL,
    cost_price   DECIMAL(18,4) NOT NULL DEFAULT 0,
    description  VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (transfer_id) REFERENCES inv_stock_transfers(id) ON DELETE CASCADE,
    INDEX idx_transfer (transfer_id),
    INDEX idx_product  (product_id),
    CONSTRAINT chk_stl_qty CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. CÔNG THỨC GIÁ BÌNH QUÂN

```sql
-- Khi nhập kho: cập nhật average_cost_price
UPDATE inv_warehouse_inventory
SET
  average_cost_price = (
    quantity_on_hand * average_cost_price + :new_qty * :new_price
  ) / (quantity_on_hand + :new_qty),
  quantity_on_hand = quantity_on_hand + :new_qty
WHERE product_id=:pid AND warehouse_id=:wid AND unit_id=:uid;

-- Khi xuất kho: giảm số lượng, giữ nguyên giá bình quân
UPDATE inv_warehouse_inventory
SET quantity_on_hand = quantity_on_hand - :qty
WHERE product_id=:pid AND warehouse_id=:wid AND unit_id=:uid;
-- Snapshot cost_price vào inv_stock_issue_lines.cost_price = current average_cost_price
```

---

## IV. CONCURRENCY CONTROL

```sql
-- Kiểm tra và đặt trước khi xuất kho
START TRANSACTION;
SELECT quantity_on_hand, average_cost_price
FROM inv_warehouse_inventory
WHERE product_id=:pid AND warehouse_id=:wid
FOR UPDATE;

-- Validate: quantity_on_hand - reserved >= :requested_qty
-- Nếu đủ: UPDATE, sau đó COMMIT
-- Nếu không đủ: ROLLBACK, trả lỗi insufficient stock
```
