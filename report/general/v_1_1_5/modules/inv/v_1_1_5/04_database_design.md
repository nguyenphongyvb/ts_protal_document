# MODULE INV — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:** Thêm bảng `inv_product_images`

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1.3 |
|------|---------------------|
| `inv_products` | Không đổi |
| `inv_product_categories` | Không đổi |
| `inv_product_variants` | Không đổi |
| `inv_product_images` | **MỚI** — Ảnh sản phẩm (URL) |
| `inv_units_of_measure` | Không đổi |
| `inv_product_unit_conversions` | Không đổi |
| `inv_warehouses` | Không đổi |
| `inv_warehouse_inventory` | Không đổi |
| `inv_stock_receipts` | Không đổi |
| `inv_stock_receipt_lines` | Không đổi |
| `inv_stock_issues` | Không đổi |
| `inv_stock_issue_lines` | Không đổi |
| `inv_stock_transfers` | Không đổi |
| `inv_stock_transfer_lines` | Không đổi |
| `inv_price_lists` | Không đổi |
| `inv_price_list_items` | Không đổi |
| `inv_outsourcing_orders` | Không đổi |
| `inv_outsourcing_order_inputs` | Không đổi |
| `inv_outsourcing_order_outputs` | Không đổi |

> **Tham chiếu ngoài:** `sys_file_storage_config` (module SYS) — cấu hình storage API.

---

## II. THIẾT KẾ CHI TIẾT

### `inv_product_images` *(MỚI — v1.1.5)*
```sql
CREATE TABLE inv_product_images (
    id           CHAR(36)      NOT NULL,
    product_id   CHAR(36)      NOT NULL,
    image_url    VARCHAR(1000) NOT NULL
                 COMMENT 'URL public của ảnh trên storage; DB không lưu binary',
    storage_type ENUM('internal','external') NOT NULL DEFAULT 'external'
                 COMMENT 'internal=API nội bộ; external=dịch vụ ngoài (S3, Cloudinary...)',
    is_primary   TINYINT(1)    NOT NULL DEFAULT 0
                 COMMENT '1=Ảnh chính; tối đa 1 bản ghi is_primary=1 mỗi sản phẩm',
    sort_order   INT           NOT NULL DEFAULT 0
                 COMMENT 'Thứ tự hiển thị',
    created_by   CHAR(36)      NOT NULL,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_product    (product_id),
    INDEX idx_primary    (product_id, is_primary),
    INDEX idx_sort_order (product_id, sort_order),
    CONSTRAINT fk_pimg_product FOREIGN KEY (product_id)
        REFERENCES inv_products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

> **Ràng buộc ứng dụng (application-level):** Đảm bảo tối đa 1 bản ghi `is_primary=1`
> cho mỗi `product_id`. Dùng transaction khi đổi ảnh chính (UPDATE=0 trước, rồi =1).

### `inv_products` *(không đổi từ v1.1.2)*
```sql
CREATE TABLE inv_products (
    id               CHAR(36)      NOT NULL,
    code             VARCHAR(50)   NOT NULL,
    name             VARCHAR(255)  NOT NULL,
    category_id      CHAR(36)      NULL,
    product_type     TINYINT       NOT NULL DEFAULT 1
                     COMMENT '1=Hàng hóa, 2=Dịch vụ, 3=Nguyên liệu',
    base_unit_id     CHAR(36)      NOT NULL,
    retail_price     DECIMAL(18,4) NOT NULL DEFAULT 0,
    min_stock_qty    DECIMAL(18,4) NOT NULL DEFAULT 0,
    track_inventory  TINYINT(1)    NOT NULL DEFAULT 1,
    description      TEXT          NULL,
    barcode          VARCHAR(100)  NULL,
    branch_id        CHAR(36)      NOT NULL,
    is_active        TINYINT(1)    NOT NULL DEFAULT 1,
    deleted_at       DATETIME      NULL,
    created_by       CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by       CHAR(36)      NULL,
    updated_at       DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id),
    INDEX idx_category (category_id),
    INDEX idx_barcode  (barcode),
    CONSTRAINT fk_prod_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id),
    CONSTRAINT fk_prod_category FOREIGN KEY (category_id) REFERENCES inv_product_categories(id),
    CONSTRAINT fk_prod_unit     FOREIGN KEY (base_unit_id) REFERENCES inv_units_of_measure(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_product_categories` *(không đổi)*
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

### `inv_product_variants` *(không đổi)*
```sql
CREATE TABLE inv_product_variants (
    id         CHAR(36)     NOT NULL,
    product_id CHAR(36)     NOT NULL,
    code       VARCHAR(50)  NOT NULL,
    name       VARCHAR(255) NOT NULL,
    attributes TEXT         NULL COMMENT 'JSON: {"color":"Đỏ","size":"M"}',
    barcode    VARCHAR(100) NULL,
    is_active  TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_product (code, product_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_pv_product FOREIGN KEY (product_id) REFERENCES inv_products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_units_of_measure` *(không đổi)*
```sql
CREATE TABLE inv_units_of_measure (
    id        CHAR(36)     NOT NULL,
    code      VARCHAR(20)  NOT NULL,
    name      VARCHAR(100) NOT NULL,
    is_active TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_product_unit_conversions` *(không đổi)*
```sql
CREATE TABLE inv_product_unit_conversions (
    id                CHAR(36)      NOT NULL,
    product_id        CHAR(36)      NOT NULL,
    from_unit_id      CHAR(36)      NOT NULL,
    to_unit_id        CHAR(36)      NOT NULL,
    conversion_factor DECIMAL(18,6) NOT NULL DEFAULT 1
                      COMMENT '1 from_unit = conversion_factor × to_unit',
    PRIMARY KEY (id),
    UNIQUE KEY uk_product_units (product_id, from_unit_id, to_unit_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_puc_product   FOREIGN KEY (product_id)   REFERENCES inv_products(id) ON DELETE CASCADE,
    CONSTRAINT fk_puc_from_unit FOREIGN KEY (from_unit_id) REFERENCES inv_units_of_measure(id),
    CONSTRAINT fk_puc_to_unit   FOREIGN KEY (to_unit_id)   REFERENCES inv_units_of_measure(id),
    CONSTRAINT chk_puc_factor   CHECK (conversion_factor > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_warehouses` *(không đổi từ v1.1.2)*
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

### `inv_warehouse_inventory` *(không đổi)*
```sql
CREATE TABLE inv_warehouse_inventory (
    id                 CHAR(36)      NOT NULL,
    product_id         CHAR(36)      NOT NULL,
    variant_id         CHAR(36)      NULL,
    warehouse_id       CHAR(36)      NOT NULL,
    unit_id            CHAR(36)      NOT NULL,
    quantity_on_hand   DECIMAL(18,4) NOT NULL DEFAULT 0,
    quantity_reserved  DECIMAL(18,4) NOT NULL DEFAULT 0,
    average_cost_price DECIMAL(18,4) NOT NULL DEFAULT 0,
    min_quantity       DECIMAL(18,4) NOT NULL DEFAULT 0,
    max_quantity       DECIMAL(18,4) NOT NULL DEFAULT 0,
    last_updated       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_product_warehouse (product_id, warehouse_id, unit_id),
    INDEX idx_product   (product_id),
    INDEX idx_warehouse (warehouse_id),
    CONSTRAINT fk_wi_product   FOREIGN KEY (product_id)   REFERENCES inv_products(id),
    CONSTRAINT fk_wi_warehouse FOREIGN KEY (warehouse_id) REFERENCES inv_warehouses(id),
    CONSTRAINT chk_wi_qty      CHECK (quantity_on_hand >= -0.001)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_stock_receipts` *(không đổi từ v1.1.2)*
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
    supplier_id          CHAR(36)      NULL COMMENT 'FK → sys_profiles.id (SUPPLIER)',
    description          TEXT          NULL,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    status               TINYINT       NOT NULL DEFAULT 1
                         COMMENT '1=Nháp,2=Đã xác nhận,3=Đã đảo',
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
    INDEX idx_date      (document_date),
    INDEX idx_warehouse (warehouse_id),
    INDEX idx_source    (source_document_type, source_document_id),
    INDEX idx_status    (status),
    INDEX idx_reversal  (reversal_of_id),
    CONSTRAINT fk_sr_warehouse FOREIGN KEY (warehouse_id) REFERENCES inv_warehouses(id),
    CONSTRAINT fk_sr_branch    FOREIGN KEY (branch_id)    REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_stock_receipt_lines` *(không đổi)*
```sql
CREATE TABLE inv_stock_receipt_lines (
    id          CHAR(36)      NOT NULL,
    receipt_id  CHAR(36)      NOT NULL,
    line_number INT           NOT NULL DEFAULT 1,
    product_id  CHAR(36)      NOT NULL,
    variant_id  CHAR(36)      NULL,
    unit_id     CHAR(36)      NOT NULL,
    quantity    DECIMAL(18,4) NOT NULL,
    unit_price  DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    description VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_receipt_line (receipt_id, line_number),
    INDEX idx_receipt (receipt_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_srl_receipt FOREIGN KEY (receipt_id) REFERENCES inv_stock_receipts(id) ON DELETE CASCADE,
    CONSTRAINT chk_srl_qty    CHECK (quantity > 0),
    CONSTRAINT chk_srl_price  CHECK (unit_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_stock_issues` *(không đổi từ v1.1.2)*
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
    customer_id          CHAR(36)      NULL COMMENT 'FK → sys_profiles.id',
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
    CONSTRAINT fk_si_warehouse FOREIGN KEY (warehouse_id) REFERENCES inv_warehouses(id),
    CONSTRAINT fk_si_branch    FOREIGN KEY (branch_id)    REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_stock_issue_lines` *(không đổi)*
```sql
CREATE TABLE inv_stock_issue_lines (
    id          CHAR(36)      NOT NULL,
    issue_id    CHAR(36)      NOT NULL,
    line_number INT           NOT NULL DEFAULT 1,
    product_id  CHAR(36)      NOT NULL,
    variant_id  CHAR(36)      NULL,
    unit_id     CHAR(36)      NOT NULL,
    quantity    DECIMAL(18,4) NOT NULL,
    cost_price  DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Snapshot giá bình quân lúc xuất',
    amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    description VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_issue_line (issue_id, line_number),
    INDEX idx_issue   (issue_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_sil_issue FOREIGN KEY (issue_id) REFERENCES inv_stock_issues(id) ON DELETE CASCADE,
    CONSTRAINT chk_sil_qty  CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_stock_transfers` *(không đổi)*
```sql
CREATE TABLE inv_stock_transfers (
    id                CHAR(36)  NOT NULL,
    document_number   VARCHAR(50)   NOT NULL,
    document_date     DATE          NOT NULL,
    from_warehouse_id CHAR(36)      NOT NULL,
    to_warehouse_id   CHAR(36)      NOT NULL,
    description       TEXT          NULL,
    status            TINYINT       NOT NULL DEFAULT 1
                      COMMENT '1=Nháp,2=Đã xác nhận,3=Hủy',
    branch_id         CHAR(36)      NOT NULL,
    created_by        CHAR(36)      NOT NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by        CHAR(36)      NULL,
    updated_at        DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_from_wh (from_warehouse_id),
    INDEX idx_to_wh   (to_warehouse_id),
    INDEX idx_status  (status),
    CONSTRAINT fk_st_from_wh FOREIGN KEY (from_warehouse_id) REFERENCES inv_warehouses(id),
    CONSTRAINT fk_st_to_wh   FOREIGN KEY (to_warehouse_id)   REFERENCES inv_warehouses(id),
    CONSTRAINT fk_st_branch  FOREIGN KEY (branch_id)         REFERENCES sys_branches(id),
    CONSTRAINT chk_st_wh     CHECK (from_warehouse_id <> to_warehouse_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_stock_transfer_lines` *(không đổi từ v1.1)*
```sql
CREATE TABLE inv_stock_transfer_lines (
    id          CHAR(36)      NOT NULL,
    transfer_id CHAR(36)      NOT NULL,
    line_number INT           NOT NULL DEFAULT 1,
    product_id  CHAR(36)      NOT NULL,
    variant_id  CHAR(36)      NULL,
    unit_id     CHAR(36)      NOT NULL,
    quantity    DECIMAL(18,4) NOT NULL,
    cost_price  DECIMAL(18,4) NOT NULL DEFAULT 0,
    description VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_transfer_line (transfer_id, line_number),
    INDEX idx_transfer (transfer_id),
    INDEX idx_product  (product_id),
    CONSTRAINT fk_stl_transfer FOREIGN KEY (transfer_id) REFERENCES inv_stock_transfers(id) ON DELETE CASCADE,
    CONSTRAINT chk_stl_qty     CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_price_lists` *(không đổi từ v1.1.2)*
```sql
CREATE TABLE inv_price_lists (
    id            CHAR(36)      NOT NULL,
    code          VARCHAR(20)   NOT NULL,
    name          VARCHAR(255)  NOT NULL,
    currency_code CHAR(3)       NOT NULL DEFAULT 'VND',
    target_type   ENUM('general','customer_group','employee_group','branch')
                  NOT NULL DEFAULT 'general'
                  COMMENT 'general=áp dụng chung; *_group=theo nhóm; branch=theo chi nhánh',
    target_id     CHAR(36)      NULL
                  COMMENT 'NULL khi general; group_id khi *_group; branch_id khi branch',
    effective_from DATE         NULL,
    effective_to   DATE         NULL,
    description   TEXT          NULL,
    branch_id     CHAR(36)      NOT NULL,
    created_by    CHAR(36)      NOT NULL,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by    CHAR(36)      NULL,
    updated_at    DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id),
    INDEX idx_target (target_type, target_id),
    CONSTRAINT fk_pl_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_price_list_items` *(không đổi)*
```sql
CREATE TABLE inv_price_list_items (
    id            CHAR(36)      NOT NULL,
    price_list_id CHAR(36)      NOT NULL,
    product_id    CHAR(36)      NOT NULL,
    variant_id    CHAR(36)      NULL,
    unit_id       CHAR(36)      NOT NULL,
    price         DECIMAL(18,4) NOT NULL DEFAULT 0,
    min_quantity  DECIMAL(18,4) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_list_product_unit (price_list_id, product_id, unit_id),
    INDEX idx_price_list (price_list_id),
    INDEX idx_product    (product_id),
    CONSTRAINT fk_pli_list    FOREIGN KEY (price_list_id) REFERENCES inv_price_lists(id) ON DELETE CASCADE,
    CONSTRAINT fk_pli_product FOREIGN KEY (product_id)   REFERENCES inv_products(id),
    CONSTRAINT chk_pli_price  CHECK (price >= 0 AND min_quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_outsourcing_orders` *(không đổi từ v1.1.2)*
```sql
CREATE TABLE inv_outsourcing_orders (
    id              CHAR(36)  NOT NULL,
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

### `inv_outsourcing_order_inputs` *(không đổi từ v1.1.2)*
```sql
CREATE TABLE inv_outsourcing_order_inputs (
    id             CHAR(36)      NOT NULL,
    order_id       CHAR(36)      NOT NULL,
    line_number    INT           NOT NULL DEFAULT 1,
    product_id     CHAR(36)      NOT NULL,
    variant_id     CHAR(36)      NULL,
    unit_id        CHAR(36)      NOT NULL,
    quantity       DECIMAL(18,4) NOT NULL,
    cost_price     DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Snapshot giá bình quân lúc xuất',
    stock_issue_id CHAR(36)      NULL COMMENT 'FK → inv_stock_issues.id sau khi xác nhận',
    PRIMARY KEY (id),
    INDEX idx_order   (order_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_oci_order   FOREIGN KEY (order_id) REFERENCES inv_outsourcing_orders(id) ON DELETE CASCADE,
    CONSTRAINT chk_oci_qty    CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `inv_outsourcing_order_outputs` *(không đổi từ v1.1.2)*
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
                     COMMENT 'Giá vốn = Tổng NVL đầu vào / số lượng TP đầu ra',
    stock_receipt_id CHAR(36)      NULL COMMENT 'FK → inv_stock_receipts.id sau khi xác nhận',
    PRIMARY KEY (id),
    INDEX idx_order   (order_id),
    INDEX idx_product (product_id),
    CONSTRAINT fk_oco_output_order FOREIGN KEY (order_id) REFERENCES inv_outsourcing_orders(id) ON DELETE CASCADE,
    CONSTRAINT chk_oco_qty         CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. MIGRATION TỪ V1.1.3

```sql
-- Tạo bảng inv_product_images (mới hoàn toàn)
CREATE TABLE inv_product_images (
    id           CHAR(36)      NOT NULL,
    product_id   CHAR(36)      NOT NULL,
    image_url    VARCHAR(1000) NOT NULL,
    storage_type ENUM('internal','external') NOT NULL DEFAULT 'external',
    is_primary   TINYINT(1)    NOT NULL DEFAULT 0,
    sort_order   INT           NOT NULL DEFAULT 0,
    created_by   CHAR(36)      NOT NULL,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_product    (product_id),
    INDEX idx_primary    (product_id, is_primary),
    INDEX idx_sort_order (product_id, sort_order),
    CONSTRAINT fk_pimg_product FOREIGN KEY (product_id)
        REFERENCES inv_products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Đảm bảo sys_file_storage_config tồn tại (đã tạo trong SYS migration)
-- INSERT seed cấu hình storage nếu chưa có (xem module SYS)

-- Thêm quyền mới
INSERT INTO usr_permissions (id, code, module, description) VALUES
(UUID(), 'inv.product.update_image', 'INV', 'Cập nhật ảnh sản phẩm');
```

---

## IV. QUERY MẪU

### Lấy ảnh sản phẩm cho hiển thị danh sách

```sql
-- Ảnh chính cho nhiều sản phẩm (dùng trong listing page)
SELECT
  p.id, p.code, p.name,
  img.image_url AS primary_image_url
FROM inv_products p
LEFT JOIN inv_product_images img ON img.product_id = p.id AND img.is_primary = 1
WHERE p.branch_id = :branch_id
  AND p.is_active = 1
ORDER BY p.name;
```

### Lấy tất cả ảnh của 1 sản phẩm

```sql
SELECT id, image_url, storage_type, is_primary, sort_order
FROM inv_product_images
WHERE product_id = :product_id
ORDER BY is_primary DESC, sort_order ASC;
```

### Tồn kho hiện tại

```sql
SELECT
  p.code, p.name,
  w.name AS warehouse_name,
  wi.quantity_on_hand,
  wi.quantity_reserved,
  (wi.quantity_on_hand - wi.quantity_reserved) AS available_qty,
  wi.average_cost_price
FROM inv_warehouse_inventory wi
JOIN inv_products p   ON p.id = wi.product_id
JOIN inv_warehouses w ON w.id = wi.warehouse_id
WHERE w.branch_id = :branch_id
  AND wi.quantity_on_hand > 0
ORDER BY p.name, w.name;
```
