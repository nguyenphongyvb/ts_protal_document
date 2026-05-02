# MODULE KHO HÀNG — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Module:** Inventory (Kho hàng)  
**Phiên bản:** v1.1  
**Ngày lập:** 19/04/2026  
**Tham khảo:** database_report_v3.md (61 bảng), KiotViet API

---

## MỤC LỤC

1. [Tổng quan bảng biểu](#1-tổng-quan-bảng-biểu)
2. [Bảng danh mục](#2-bảng-danh-mục)
3. [Bảng sản phẩm](#3-bảng-sản-phẩm)
4. [Bảng kho & tồn kho](#4-bảng-kho--tồn-kho)
5. [Bảng giao dịch kho](#5-bảng-giao-dịch-kho)
6. [Bảng giá](#6-bảng-giá)
7. [Sơ đồ quan hệ (ERD)](#7-sơ-đồ-quan-hệ-erd)
8. [Index & Hiệu năng](#8-index--hiệu-năng)
9. [Dữ liệu mồi (Seed Data)](#9-dữ-liệu-mồi-seed-data)
10. [Đánh giá chuẩn hóa (Normal Form)](#10-đánh-giá-chuẩn-hóa-normal-form)
11. [Các bảng mới so với database_report_v3](#11-các-bảng-mới-so-với-database_report_v3)

---

## 1. TỔNG QUAN BẢNG BIỂU

### 1.1 Danh sách bảng module Kho

| # | Tên bảng | Trạng thái | Mô tả |
|---|---|---|---|
| 1 | `product_categories` | Đã có (v3) | Nhóm hàng hóa cây phân cấp |
| 2 | `product_attributes` | **Mới (v1.1)** | Danh sách thuộc tính chuẩn |
| 3 | `product_attribute_values` | **Mới (v1.1)** | Giá trị của thuộc tính |
| 4 | `units_of_measure` | Đã có (v3) | Đơn vị tính |
| 5 | `products` | Đã có, mở rộng | Sản phẩm master & SKU con |
| 6 | `product_variants` | Đã có (v3) | Biến thể theo thuộc tính |
| 7 | `product_unit_conversions` | Đã có (v3) | Quy đổi đơn vị tính |
| 8 | `product_images` | **Mới (v1.1)** | Ảnh sản phẩm theo đơn vị/biến thể |
| 9 | `warehouses` | Đã có (v3) | Kho hàng (1+ kho / chi nhánh) |
| 10 | `warehouse_inventory` | Đã có (v3) | Tồn kho theo kho + đơn vị |
| 11 | `stock_receipts` | Đã có (v3) | Phiếu nhập kho (header) |
| 12 | `stock_receipt_lines` | Đã có (v3) | Chi tiết phiếu nhập |
| 13 | `stock_issues` | Đã có (v3) | Phiếu xuất kho (header) |
| 14 | `stock_issue_lines` | Đã có (v3) | Chi tiết phiếu xuất |
| 15 | `stock_transfers` | Đã có, mở rộng | Phiếu chuyển kho |
| 16 | `stock_transfer_lines` | **Mới (v1.1)** | Chi tiết phiếu chuyển kho |
| 17 | `stock_adjustments` | **Mới (v1.1)** | Phiếu kiểm kê / điều chỉnh |
| 18 | `stock_adjustment_lines` | **Mới (v1.1)** | Chi tiết kiểm kê |
| 19 | `price_lists` | Đã có (v3) | Bảng giá nội bộ ERP |
| 20 | `price_list_items` | Đã có (v3) | Chi tiết bảng giá nội bộ |
| 21 | `price_books` | Đã có (v3, API) | Bảng giá API |
| 22 | `product_price_book_entries` | Đã có (v3, API) | Giá theo bảng giá API |

**Tổng:** 22 bảng (16 kế thừa, 6 mới thêm trong v1.1)

---

## 2. BẢNG DANH MỤC

### 2.1 `product_categories` — Nhóm hàng hóa *(Giữ nguyên v3, tham khảo)*

Đã định nghĩa đầy đủ trong `database_report_v3.md §5.1`. Không thay đổi.

---

### 2.2 `product_attributes` — Thuộc tính sản phẩm *(Mới)*

```sql
CREATE TABLE product_attributes (
    id          CHAR(36)     PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE   COMMENT 'VD: Màu sắc, Kích cỡ, Phiên bản',
    description VARCHAR(255) NULL,
    sort_order  INT          NOT NULL DEFAULT 0,
    created_by  CHAR(36)     NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by  CHAR(36)     NULL,
    updated_at  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1
);
```

---

### 2.3 `product_attribute_values` — Giá trị thuộc tính *(Mới)*

```sql
CREATE TABLE product_attribute_values (
    id           CHAR(36)     PRIMARY KEY,
    attribute_id CHAR(36)     NOT NULL,
    value        VARCHAR(100) NOT NULL  COMMENT 'VD: Đỏ, XL, 128GB',
    sort_order   INT          NOT NULL DEFAULT 0,
    is_active    TINYINT(1)   NOT NULL DEFAULT 1,
    FOREIGN KEY (attribute_id) REFERENCES product_attributes(id) ON DELETE CASCADE,
    UNIQUE KEY uk_attr_value (attribute_id, value),
    INDEX idx_attribute (attribute_id)
);
```

---

### 2.4 `units_of_measure` — Đơn vị tính *(Giữ nguyên v3)*

Đã định nghĩa trong `database_report_v3.md §5.3`. Không thay đổi.

---

## 3. BẢNG SẢN PHẨM

### 3.1 `products` — Sản phẩm *(Kế thừa v3, thêm trường)*

```sql
CREATE TABLE products (
    id                     CHAR(36)      PRIMARY KEY,
    code                   VARCHAR(25)   NOT NULL UNIQUE,
    name                   VARCHAR(255)  NOT NULL,
    full_name              VARCHAR(512)  NULL        COMMENT 'Tên đầy đủ cho API/website',
    product_type           TINYINT       NOT NULL DEFAULT 1
                                         COMMENT '1=Hàng hóa, 2=NVL, 3=TP, 4=Dịch vụ',
    category_id            CHAR(36)      NULL,
    base_unit_id           CHAR(36)      NOT NULL,
    description            TEXT          NULL,
    barcode                VARCHAR(100)  NULL,
    slug                   VARCHAR(512)  NULL UNIQUE COMMENT 'URL-friendly, tự sinh từ name',

    -- Master/SKU hierarchy
    master_product_id      CHAR(36)      NULL  COMMENT 'NULL=Master; UUID=SKU con',
    has_variants           TINYINT(1)    NOT NULL DEFAULT 0,
    allow_backorder        TINYINT(1)    NOT NULL DEFAULT 0
                                         COMMENT '1=Cho phép bán khi hết hàng',

    -- Giá
    default_purchase_price DECIMAL(18,4) NOT NULL DEFAULT 0,
    base_price             DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Giá gốc cho API',
    retail_price           DECIMAL(18,4) NOT NULL DEFAULT 0,
    wholesale_price        DECIMAL(18,4) NOT NULL DEFAULT 0,

    -- Tồn kho
    minimum_stock_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    maximum_stock_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,

    -- Theo dõi lô/serial
    track_serial_number    TINYINT(1)    NOT NULL DEFAULT 0,
    track_lot_number       TINYINT(1)    NOT NULL DEFAULT 0,

    -- Tài khoản kế toán
    inventory_account      VARCHAR(20)   NULL DEFAULT '156',
    cost_of_goods_account  VARCHAR(20)   NULL DEFAULT '632',
    revenue_account        VARCHAR(20)   NULL DEFAULT '511',

    -- API sync (v3)
    sync_status            VARCHAR(50)   NOT NULL DEFAULT 'local'
                                         COMMENT 'local|synced|removed',
    deleted_at             DATETIME      NULL,

    -- Audit
    branch_id              CHAR(36)      NOT NULL,
    created_by             CHAR(36)      NOT NULL,
    created_at             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by             CHAR(36)      NULL,
    updated_at             DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active              TINYINT(1)    NOT NULL DEFAULT 1,

    FOREIGN KEY (category_id)       REFERENCES product_categories(id),
    FOREIGN KEY (base_unit_id)      REFERENCES units_of_measure(id),
    FOREIGN KEY (master_product_id) REFERENCES products(id) ON DELETE RESTRICT,
    FOREIGN KEY (branch_id)         REFERENCES branches(id),

    INDEX idx_code             (code),
    INDEX idx_barcode          (barcode),
    INDEX idx_category         (category_id),
    INDEX idx_master_product   (master_product_id),
    INDEX idx_updated_at       (updated_at),
    INDEX idx_branch           (branch_id),

    CONSTRAINT chk_prices_non_negative
        CHECK (default_purchase_price >= 0
           AND retail_price >= 0
           AND wholesale_price >= 0
           AND base_price >= 0)
);
```

**Ghi chú thiết kế:**
- Bảng `products` dùng chung cho cả Master và SKU con (`master_product_id` phân biệt)
- Cách này tránh phức tạp khi join và cho phép tồn kho/giá riêng từng SKU
- `allow_backorder`: cho phép đặt đơn khi hết hàng (backorder), cấu hình per-sản phẩm

---

### 3.2 `product_variants` — Biến thể *(Kế thừa v3, cải tiến)*

```sql
CREATE TABLE product_variants (
    id               CHAR(36)      PRIMARY KEY,
    product_id       CHAR(36)      NOT NULL  COMMENT 'FK → products (master)',
    sku              VARCHAR(50)   NULL       COMMENT 'Barcode riêng của biến thể',
    -- Tối đa 3 thuộc tính per variant (EAV đơn giản)
    attribute1_name  VARCHAR(100)  NULL,
    attribute1_value VARCHAR(100)  NULL,
    attribute2_name  VARCHAR(100)  NULL,
    attribute2_value VARCHAR(100)  NULL,
    attribute3_name  VARCHAR(100)  NULL,
    attribute3_value VARCHAR(100)  NULL,
    sale_price       DECIMAL(18,4) NOT NULL DEFAULT 0,
    sort_order       INT           NOT NULL DEFAULT 0,
    is_active        TINYINT(1)    NOT NULL DEFAULT 1,

    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product (product_id),
    INDEX idx_sku     (sku)
);
```

---

### 3.3 `product_unit_conversions` — Quy đổi đơn vị *(Giữ nguyên v3)*

```sql
CREATE TABLE product_unit_conversions (
    id              CHAR(36)      PRIMARY KEY,
    product_id      CHAR(36)      NOT NULL,
    unit_id         CHAR(36)      NOT NULL,
    conversion_rate DECIMAL(18,6) NOT NULL
                    COMMENT '1 đơn vị này = N đơn vị cơ bản. VD: 1 thùng = 24 cái → 24',
    sale_price      DECIMAL(18,4) NOT NULL DEFAULT 0,
    purchase_price  DECIMAL(18,4) NOT NULL DEFAULT 0,
    is_default      TINYINT(1)    NOT NULL DEFAULT 0,
    sort_order      INT           NOT NULL DEFAULT 0,

    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id)    REFERENCES units_of_measure(id),
    UNIQUE KEY uk_product_unit (product_id, unit_id),
    INDEX idx_product (product_id),

    CONSTRAINT chk_conversion_rate_positive CHECK (conversion_rate > 0)
);
```

---

### 3.4 `product_images` — Ảnh sản phẩm *(Mới)*

```sql
CREATE TABLE product_images (
    id         CHAR(36)     PRIMARY KEY,
    product_id CHAR(36)     NOT NULL  COMMENT 'FK → products (master hoặc SKU con)',
    unit_id    CHAR(36)     NULL      COMMENT 'NULL = ảnh master; UUID = ảnh riêng cho SKU đơn vị',
    variant_id CHAR(36)     NULL      COMMENT 'NULL = chung; UUID = ảnh riêng cho variant',
    url        VARCHAR(500) NOT NULL  COMMENT 'Path tương đối hoặc URL tuyệt đối',
    alt_text   VARCHAR(255) NULL,
    is_default TINYINT(1)   NOT NULL DEFAULT 0,
    sort_order INT          NOT NULL DEFAULT 0,
    created_by CHAR(36)     NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id)    REFERENCES units_of_measure(id),
    FOREIGN KEY (variant_id) REFERENCES product_variants(id),
    INDEX idx_product (product_id),
    INDEX idx_unit    (unit_id),
    INDEX idx_variant (variant_id)
);
```

---

## 4. BẢNG KHO & TỒN KHO

### 4.1 `warehouses` — Kho hàng *(Giữ nguyên v3)*

```sql
CREATE TABLE warehouses (
    id                CHAR(36)     PRIMARY KEY,
    code              VARCHAR(20)  NOT NULL,
    name              VARCHAR(255) NOT NULL,
    address           VARCHAR(500) NULL,
    inventory_account VARCHAR(20)  NULL DEFAULT '156',
    branch_id         CHAR(36)     NOT NULL,
    description       TEXT         NULL,
    created_by        CHAR(36)     NOT NULL,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by        CHAR(36)     NULL,
    updated_at        DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active         TINYINT(1)   NOT NULL DEFAULT 1,

    FOREIGN KEY (branch_id) REFERENCES branches(id),
    UNIQUE KEY uk_code_branch (code, branch_id),
    INDEX idx_branch (branch_id)
);
```

---

### 4.2 `warehouse_inventory` — Tồn kho *(Kế thừa v3, thêm version lock)*

```sql
CREATE TABLE warehouse_inventory (
    id                  CHAR(36)      PRIMARY KEY,
    product_id          CHAR(36)      NOT NULL,
    variant_id          CHAR(36)      NULL,
    warehouse_id        CHAR(36)      NOT NULL,
    unit_id             CHAR(36)      NOT NULL,

    -- Tồn kho
    quantity_on_hand    DECIMAL(18,4) NOT NULL DEFAULT 0,
    average_cost_price  DECIMAL(18,4) NOT NULL DEFAULT 0,

    -- Reserved (đặt giữ hàng)
    reserved            DECIMAL(18,4) NOT NULL DEFAULT 0
                        COMMENT 'Đang giữ cho đơn hàng đã xác nhận',
    actual_reserved     DECIMAL(18,4) NOT NULL DEFAULT 0
                        COMMENT 'Đã thực sự giữ vật lý',

    -- Ngưỡng cảnh báo
    min_quantity        DECIMAL(18,4) NOT NULL DEFAULT 0,
    max_quantity        DECIMAL(18,4) NOT NULL DEFAULT 0,

    -- Optimistic locking
    version             INT           NOT NULL DEFAULT 0
                        COMMENT 'Tăng 1 sau mỗi UPDATE — dùng cho optimistic lock',

    -- Audit
    last_updated        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
    updated_at          DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (product_id)   REFERENCES products(id),
    FOREIGN KEY (variant_id)   REFERENCES product_variants(id),
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (unit_id)      REFERENCES units_of_measure(id),

    UNIQUE KEY uk_product_warehouse (product_id, warehouse_id, unit_id, variant_id),
    INDEX idx_product    (product_id),
    INDEX idx_warehouse  (warehouse_id),
    INDEX idx_updated_at (updated_at),

    CONSTRAINT chk_on_hand_non_negative  CHECK (quantity_on_hand >= 0),
    CONSTRAINT chk_reserved_non_negative CHECK (reserved >= 0),
    CONSTRAINT chk_reserved_lte_on_hand  CHECK (reserved <= quantity_on_hand)
);
```

**Ghi chú thiết kế:**
- `version` phục vụ Optimistic Locking: `UPDATE ... WHERE id=? AND version=?` — nếu 0 rows affected thì retry
- `CHECK (reserved <= quantity_on_hand)` ngăn reserved vượt thực tế
- Column `variant_id` nullable: NULL = sản phẩm không có variant

---

## 5. BẢNG GIAO DỊCH KHO

### 5.1 `stock_receipts` — Phiếu nhập kho *(Kế thừa v3)*

```sql
CREATE TABLE stock_receipts (
    id                   CHAR(36)      PRIMARY KEY,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    receipt_type         TINYINT       NOT NULL
                         COMMENT '1=Mua hàng, 2=TH bán, 3=Chuyển kho đến, 4=Điều chỉnh tăng',
    warehouse_id         CHAR(36)      NOT NULL,
    source_document_id   CHAR(36)      NULL  COMMENT 'ID phiếu gốc (purchase_invoice, sales_return...)',
    source_document_type VARCHAR(20)   NULL  COMMENT 'purchase_invoice|sales_return|stock_transfer',
    supplier_id          CHAR(36)      NULL,
    description          TEXT          NULL,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    status               TINYINT       NOT NULL DEFAULT 1
                         COMMENT '1=Nháp, 2=Xác nhận, 5=Hủy',
    is_posted            TINYINT(1)    NOT NULL DEFAULT 0
                         COMMENT '1=Đã sinh bút toán kế toán',
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (branch_id)    REFERENCES branches(id),

    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_document_date   (document_date),
    INDEX idx_warehouse       (warehouse_id),
    INDEX idx_status          (status),
    INDEX idx_source_document (source_document_id, source_document_type)
);
```

---

### 5.2 `stock_receipt_lines` — Chi tiết phiếu nhập *(Kế thừa v3)*

```sql
CREATE TABLE stock_receipt_lines (
    id            CHAR(36)      PRIMARY KEY,
    receipt_id    CHAR(36)      NOT NULL,
    line_number   INT           NOT NULL DEFAULT 1,
    product_id    CHAR(36)      NOT NULL,
    variant_id    CHAR(36)      NULL,
    unit_id       CHAR(36)      NOT NULL,
    quantity      DECIMAL(18,4) NOT NULL,
    unit_price    DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount        DECIMAL(18,4) NOT NULL DEFAULT 0
                  COMMENT 'quantity × unit_price',
    lot_number    VARCHAR(50)   NULL,
    serial_number VARCHAR(100)  NULL,
    expiry_date   DATE          NULL,
    description   VARCHAR(500)  NULL,

    FOREIGN KEY (receipt_id) REFERENCES stock_receipts(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (unit_id)    REFERENCES units_of_measure(id),

    INDEX idx_receipt (receipt_id),
    INDEX idx_product (product_id),

    CONSTRAINT chk_receipt_qty_positive CHECK (quantity > 0),
    CONSTRAINT chk_receipt_price_nn     CHECK (unit_price >= 0)
);
```

---

### 5.3 `stock_issues` — Phiếu xuất kho *(Kế thừa v3)*

```sql
CREATE TABLE stock_issues (
    id                   CHAR(36)      PRIMARY KEY,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    issue_type           TINYINT       NOT NULL
                         COMMENT '1=Bán hàng, 2=TH mua, 3=Chuyển kho đi, 4=Điều chỉnh giảm, 5=Xuất hủy',
    warehouse_id         CHAR(36)      NOT NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL  COMMENT 'sales_invoice|purchase_return|stock_transfer',
    customer_id          CHAR(36)      NULL,
    description          TEXT          NULL,
    total_quantity       DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Tổng doanh thu',
    total_cogs           DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Tổng giá vốn',
    status               TINYINT       NOT NULL DEFAULT 1
                         COMMENT '1=Nháp, 2=Xác nhận, 5=Hủy',
    is_posted            TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (branch_id)    REFERENCES branches(id),

    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_document_date   (document_date),
    INDEX idx_warehouse       (warehouse_id),
    INDEX idx_status          (status),
    INDEX idx_source_document (source_document_id, source_document_type)
);
```

---

### 5.4 `stock_issue_lines` — Chi tiết phiếu xuất *(Kế thừa v3)*

```sql
CREATE TABLE stock_issue_lines (
    id                   CHAR(36)      PRIMARY KEY,
    issue_id             CHAR(36)      NOT NULL,
    line_number          INT           NOT NULL DEFAULT 1,
    product_id           CHAR(36)      NOT NULL,
    variant_id           CHAR(36)      NULL,
    unit_id              CHAR(36)      NOT NULL,
    quantity             DECIMAL(18,4) NOT NULL,
    sale_price           DECIMAL(18,4) NOT NULL DEFAULT 0,
    cost_price           DECIMAL(18,4) NOT NULL DEFAULT 0
                         COMMENT 'Snapshot average_cost_price tại thời điểm xuất',
    sale_amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    cost_of_goods_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    lot_number           VARCHAR(50)   NULL,
    serial_number        VARCHAR(100)  NULL,
    description          VARCHAR(500)  NULL,

    FOREIGN KEY (issue_id)   REFERENCES stock_issues(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (unit_id)    REFERENCES units_of_measure(id),

    INDEX idx_issue   (issue_id),
    INDEX idx_product (product_id),

    CONSTRAINT chk_issue_qty_positive CHECK (quantity > 0)
);
```

---

### 5.5 `stock_transfers` — Phiếu chuyển kho *(Kế thừa v3, mở rộng)*

```sql
CREATE TABLE stock_transfers (
    id                CHAR(36)     PRIMARY KEY,
    document_number   VARCHAR(50)  NOT NULL,
    document_date     DATE         NOT NULL,
    from_warehouse_id CHAR(36)     NOT NULL,
    to_warehouse_id   CHAR(36)     NOT NULL,
    description       TEXT         NULL,
    status            TINYINT      NOT NULL DEFAULT 1
                      COMMENT '1=Nháp, 2=Xác nhận, 5=Hủy',
    -- Tham chiếu phiếu xuất/nhập được tạo khi xác nhận
    stock_issue_id    CHAR(36)     NULL  COMMENT 'FK → stock_issues (kho xuất)',
    stock_receipt_id  CHAR(36)     NULL  COMMENT 'FK → stock_receipts (kho nhập)',
    branch_id         CHAR(36)     NOT NULL,
    created_by        CHAR(36)     NOT NULL,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by        CHAR(36)     NULL,
    updated_at        DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (from_warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (to_warehouse_id)   REFERENCES warehouses(id),
    FOREIGN KEY (stock_issue_id)    REFERENCES stock_issues(id),
    FOREIGN KEY (stock_receipt_id)  REFERENCES stock_receipts(id),
    FOREIGN KEY (branch_id)         REFERENCES branches(id),

    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_from_warehouse (from_warehouse_id),
    INDEX idx_to_warehouse   (to_warehouse_id),
    INDEX idx_document_date  (document_date),

    CONSTRAINT chk_transfer_different_warehouses
        CHECK (from_warehouse_id <> to_warehouse_id)
);
```

---

### 5.6 `stock_transfer_lines` — Chi tiết phiếu chuyển kho *(Mới)*

```sql
CREATE TABLE stock_transfer_lines (
    id          CHAR(36)      PRIMARY KEY,
    transfer_id CHAR(36)      NOT NULL,
    line_number INT           NOT NULL DEFAULT 1,
    product_id  CHAR(36)      NOT NULL,
    variant_id  CHAR(36)      NULL,
    unit_id     CHAR(36)      NOT NULL,
    quantity    DECIMAL(18,4) NOT NULL,
    description VARCHAR(500)  NULL,

    FOREIGN KEY (transfer_id) REFERENCES stock_transfers(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id)  REFERENCES products(id),
    FOREIGN KEY (unit_id)     REFERENCES units_of_measure(id),

    INDEX idx_transfer (transfer_id),
    INDEX idx_product  (product_id),

    CONSTRAINT chk_transfer_qty_positive CHECK (quantity > 0)
);
```

---

### 5.7 `stock_adjustments` — Phiếu kiểm kê / Điều chỉnh *(Mới)*

```sql
CREATE TABLE stock_adjustments (
    id              CHAR(36)     PRIMARY KEY,
    document_number VARCHAR(50)  NOT NULL,
    document_date   DATE         NOT NULL,
    warehouse_id    CHAR(36)     NOT NULL,
    description     TEXT         NULL,
    status          TINYINT      NOT NULL DEFAULT 1
                    COMMENT '1=Đang kiểm kê, 2=Đã duyệt, 5=Hủy',
    approved_by     CHAR(36)     NULL,
    approved_at     DATETIME     NULL,
    -- Tham chiếu phiếu nhập/xuất điều chỉnh (tạo khi duyệt)
    stock_receipt_id CHAR(36)    NULL,
    stock_issue_id   CHAR(36)    NULL,
    branch_id       CHAR(36)     NOT NULL,
    created_by      CHAR(36)     NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by      CHAR(36)     NULL,
    updated_at      DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (warehouse_id)    REFERENCES warehouses(id),
    FOREIGN KEY (branch_id)       REFERENCES branches(id),
    FOREIGN KEY (stock_receipt_id) REFERENCES stock_receipts(id),
    FOREIGN KEY (stock_issue_id)   REFERENCES stock_issues(id),

    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_warehouse    (warehouse_id),
    INDEX idx_document_date (document_date),
    INDEX idx_status       (status)
);
```

---

### 5.8 `stock_adjustment_lines` — Chi tiết kiểm kê *(Mới)*

```sql
CREATE TABLE stock_adjustment_lines (
    id              CHAR(36)      PRIMARY KEY,
    adjustment_id   CHAR(36)      NOT NULL,
    line_number     INT           NOT NULL DEFAULT 1,
    product_id      CHAR(36)      NOT NULL,
    variant_id      CHAR(36)      NULL,
    unit_id         CHAR(36)      NOT NULL,
    system_quantity DECIMAL(18,4) NOT NULL DEFAULT 0
                    COMMENT 'Số lượng theo hệ thống tại thời điểm tạo phiếu kiểm kê',
    actual_quantity DECIMAL(18,4) NOT NULL DEFAULT 0
                    COMMENT 'Số lượng thực tế đếm được',
    difference      DECIMAL(18,4) GENERATED ALWAYS AS (actual_quantity - system_quantity) STORED
                    COMMENT 'actual - system; dương = thừa, âm = thiếu',
    cost_price      DECIMAL(18,4) NOT NULL DEFAULT 0
                    COMMENT 'Giá vốn để tính bút toán điều chỉnh',
    description     VARCHAR(500)  NULL,

    FOREIGN KEY (adjustment_id) REFERENCES stock_adjustments(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id)    REFERENCES products(id),
    FOREIGN KEY (unit_id)       REFERENCES units_of_measure(id),

    INDEX idx_adjustment (adjustment_id),
    INDEX idx_product    (product_id)
);
```

**Ghi chú:** `difference` là **generated column** — tự tính từ `actual - system`, không cần ứng dụng tự tính.

---

## 6. BẢNG GIÁ

### 6.1 `price_lists` & `price_list_items` *(Giữ nguyên v3)*

Đã định nghĩa trong `database_report_v3.md §5.13-5.14`.

### 6.2 `price_books` & `product_price_book_entries` *(Giữ nguyên v3)*

Đã định nghĩa trong `database_report_v3.md §11.5-11.6`.

---

## 7. SƠ ĐỒ QUAN HỆ (ERD)

```
branches (1) ──────────────────────────────────────────────── (N) warehouses
                                                                        │
              product_categories (self-ref parent_id)                  │ (1)
                      │ (1)                                             │
                      │                                                 ▼
              products (master) ─── (N) products (SKU con)     warehouse_inventory
                  │                       │                        product_id FK ──► products
                  │ (1)                   │ (1)                    warehouse_id FK ─► warehouses
                  ├──(N) product_variants │                        unit_id FK ──────► units_of_measure
                  ├──(N) product_unit_conversions ──► units_of_measure
                  ├──(N) product_images
                  ├──(N) price_list_items ──► price_lists
                  └──(N) product_price_book_entries ──► price_books

product_attributes (1) ──── (N) product_attribute_values

stock_transfers (1)
    ├── from_warehouse_id ──► warehouses
    ├── to_warehouse_id ────► warehouses
    ├── (N) stock_transfer_lines ──► products
    ├── stock_issue_id ─────► stock_issues    [tạo khi confirm]
    └── stock_receipt_id ───► stock_receipts  [tạo khi confirm]

stock_receipts (1) ──── (N) stock_receipt_lines ──► products
stock_issues   (1) ──── (N) stock_issue_lines   ──► products

stock_adjustments (1)
    ├── warehouse_id ─────► warehouses
    ├── (N) stock_adjustment_lines ──► products
    ├── stock_receipt_id ──► stock_receipts [nếu có thừa]
    └── stock_issue_id ───► stock_issues    [nếu có thiếu]

stock_receipts/issues ──source_document_id──► purchase_invoices | sales_invoices | ...
                       ──journal_vouchers.source_document_id (kế toán)
```

---

## 8. INDEX & HIỆU NĂNG

### 8.1 Chiến lược index

| Bảng | Index | Lý do |
|---|---|---|
| `products` | `(code)` UNIQUE | Lookup nhanh theo mã |
| `products` | `(barcode)` | Quét barcode |
| `products` | `(master_product_id)` | Lấy danh sách SKU của 1 master |
| `products` | `(category_id)` | Lọc theo nhóm hàng |
| `products` | `(updated_at)` | Delta sync API |
| `warehouse_inventory` | `(product_id, warehouse_id, unit_id, variant_id)` UNIQUE | Row lock chính xác |
| `warehouse_inventory` | `(warehouse_id)` | Dashboard tồn kho theo kho |
| `warehouse_inventory` | `(updated_at)` | Webhook stock.update |
| `stock_receipts` | `(document_date, warehouse_id)` composite | Báo cáo nhập kho theo kỳ |
| `stock_receipts` | `(source_document_id, source_document_type)` | Truy ngược từ mua hàng/bán hàng |
| `stock_issues` | `(document_date, warehouse_id)` composite | Báo cáo xuất kho theo kỳ |
| `stock_adjustment_lines` | `(adjustment_id)` | Chi tiết kiểm kê |
| `product_variants` | `(product_id)` | Lấy biến thể của sản phẩm |
| `product_attribute_values` | `(attribute_id)` | Lấy giá trị của thuộc tính |

### 8.2 Index cần tránh

| Không nên index | Lý do |
|---|---|
| `warehouse_inventory.quantity_on_hand` | Không dùng trong WHERE, chỉ SELECT |
| `products.description` | TEXT field, dùng FULLTEXT nếu cần tìm kiếm |
| `stock_receipt_lines.lot_number` | Ít query, thêm khi có nhu cầu thực tế |

### 8.3 Query mẫu hiệu năng cao

```sql
-- Tồn kho available của sản phẩm tại kho (sử dụng UNIQUE index):
SELECT quantity_on_hand - reserved AS available, average_cost_price
  FROM warehouse_inventory
 WHERE product_id = ?
   AND warehouse_id = ?
   AND unit_id = ?
   AND variant_id IS NULL;

-- Danh sách hàng dưới mức tối thiểu (sử dụng index warehouse):
SELECT wi.*, p.code, p.name
  FROM warehouse_inventory wi
  JOIN products p ON p.id = wi.product_id
 WHERE wi.warehouse_id = ?
   AND wi.quantity_on_hand < wi.min_quantity
   AND wi.min_quantity > 0;

-- Delta sync sản phẩm thay đổi sau mốc thời gian (sử dụng idx_updated_at):
SELECT id, code, name, updated_at, deleted_at
  FROM products
 WHERE updated_at > ?
    OR deleted_at > ?
 ORDER BY updated_at ASC
 LIMIT 100;
```

---

## 9. DỮ LIỆU MỒI (SEED DATA)

```sql
-- Thuộc tính sản phẩm
INSERT INTO product_attributes (id, name, sort_order, created_by) VALUES
(UUID(), 'Màu sắc',  1, 'system'),
(UUID(), 'Kích cỡ',  2, 'system'),
(UUID(), 'Phiên bản',3, 'system');

-- Giá trị thuộc tính Màu sắc
INSERT INTO product_attribute_values (id, attribute_id, value, sort_order)
SELECT UUID(), id, val, idx FROM product_attributes,
(SELECT 1 idx,'Đỏ' val    UNION SELECT 2,'Xanh dương'
 UNION SELECT 3,'Xanh lá' UNION SELECT 4,'Vàng'
 UNION SELECT 5,'Trắng'   UNION SELECT 6,'Đen') v
WHERE name = 'Màu sắc';

-- Giá trị thuộc tính Kích cỡ
INSERT INTO product_attribute_values (id, attribute_id, value, sort_order)
SELECT UUID(), id, val, idx FROM product_attributes,
(SELECT 1 idx,'XS' val UNION SELECT 2,'S'
 UNION SELECT 3,'M'   UNION SELECT 4,'L'
 UNION SELECT 5,'XL'  UNION SELECT 6,'XXL') v
WHERE name = 'Kích cỡ';

-- Giá trị Phiên bản
INSERT INTO product_attribute_values (id, attribute_id, value, sort_order)
SELECT UUID(), id, val, idx FROM product_attributes,
(SELECT 1 idx,'64GB'  val UNION SELECT 2,'128GB'
 UNION SELECT 3,'256GB'  UNION SELECT 4,'512GB') v
WHERE name = 'Phiên bản';

-- Đơn vị tính (nếu chưa có từ seed v3)
INSERT IGNORE INTO units_of_measure (id, name, is_active) VALUES
(UUID(),'Cái',1),(UUID(),'Chiếc',1),(UUID(),'Hộp',1),
(UUID(),'Thùng',1),(UUID(),'Kg',1),(UUID(),'Lít',1),
(UUID(),'Bộ',1),(UUID(),'Cuộn',1),(UUID(),'Tờ',1),
(UUID(),'Chai',1),(UUID(),'Túi',1),(UUID(),'Gói',1);

-- Accounting event mappings cho module kho
INSERT INTO accounting_event_mappings
    (id, event_code, description, debit_account, credit_account) VALUES
(UUID(),'STOCK_RECEIPT_PURCHASE',  'Nhập kho từ mua hàng',        '156','331'),
(UUID(),'STOCK_RECEIPT_RETURN',    'Nhập kho từ trả hàng bán',    '156','131'),
(UUID(),'STOCK_RECEIPT_ADJUSTMENT','Điều chỉnh tăng tồn kho',     '156','711'),
(UUID(),'STOCK_ISSUE_SALE_COGS',   'Xuất kho bán hàng - giá vốn', '632','156'),
(UUID(),'STOCK_ISSUE_RETURN',      'Xuất kho trả nhà cung cấp',   '331','156'),
(UUID(),'STOCK_ISSUE_ADJUSTMENT',  'Điều chỉnh giảm tồn kho',     '811','156'),
(UUID(),'STOCK_ISSUE_DISPOSAL',    'Xuất hủy hàng hỏng/hết hạn',  '811','156');

-- Cấu hình số hiệu chứng từ kho (sẽ cần branch_id thực tế)
-- INSERT INTO system_document_sequences (id, document_type, prefix, reset_yearly, branch_id)
-- VALUES (UUID(), 'STOCK_RECEIPT', 'NK', 1, '{branch_id}'),
--        (UUID(), 'STOCK_ISSUE',   'XK', 1, '{branch_id}'),
--        (UUID(), 'STOCK_TRANSFER','CK', 1, '{branch_id}'),
--        (UUID(), 'STOCK_ADJUST',  'KK', 1, '{branch_id}');

-- Permissions cho module kho
INSERT INTO permissions (id, module, resource, action, code, description) VALUES
(UUID(),'inventory','category',    'view',   'inventory.category.view',   'Xem nhóm hàng'),
(UUID(),'inventory','category',    'create', 'inventory.category.create', 'Tạo nhóm hàng'),
(UUID(),'inventory','category',    'update', 'inventory.category.update', 'Sửa nhóm hàng'),
(UUID(),'inventory','category',    'delete', 'inventory.category.delete', 'Xóa/Ẩn nhóm hàng'),
(UUID(),'inventory','attribute',   'manage', 'inventory.attribute.manage','Quản lý thuộc tính'),
(UUID(),'inventory','unit',        'manage', 'inventory.unit.manage',     'Quản lý đơn vị tính'),
(UUID(),'inventory','product',     'view',   'inventory.product.view',    'Xem sản phẩm'),
(UUID(),'inventory','product',     'create', 'inventory.product.create',  'Tạo sản phẩm'),
(UUID(),'inventory','product',     'update', 'inventory.product.update',  'Sửa sản phẩm'),
(UUID(),'inventory','product',     'delete', 'inventory.product.delete',  'Ẩn sản phẩm'),
(UUID(),'inventory','price',       'manage', 'inventory.price.manage',    'Quản lý bảng giá'),
(UUID(),'inventory','warehouse',   'view',   'inventory.warehouse.view',  'Xem kho'),
(UUID(),'inventory','warehouse',   'manage', 'inventory.warehouse.manage','Tạo/Sửa kho'),
(UUID(),'inventory','stock',       'view',   'inventory.stock.view',      'Xem tồn kho'),
(UUID(),'inventory','receipt',     'view',   'inventory.receipt.view',    'Xem phiếu nhập'),
(UUID(),'inventory','receipt',     'create', 'inventory.receipt.create',  'Tạo phiếu nhập'),
(UUID(),'inventory','receipt',     'confirm','inventory.receipt.confirm', 'Xác nhận phiếu nhập'),
(UUID(),'inventory','receipt',     'cancel', 'inventory.receipt.cancel',  'Hủy phiếu nhập'),
(UUID(),'inventory','issue',       'view',   'inventory.issue.view',      'Xem phiếu xuất'),
(UUID(),'inventory','issue',       'create', 'inventory.issue.create',    'Tạo phiếu xuất'),
(UUID(),'inventory','issue',       'confirm','inventory.issue.confirm',   'Xác nhận phiếu xuất'),
(UUID(),'inventory','issue',       'cancel', 'inventory.issue.cancel',    'Hủy phiếu xuất'),
(UUID(),'inventory','transfer',    'create', 'inventory.transfer.create', 'Tạo phiếu chuyển kho'),
(UUID(),'inventory','transfer',    'confirm','inventory.transfer.confirm','Xác nhận chuyển kho'),
(UUID(),'inventory','adjustment',  'create', 'inventory.adjustment.create','Tạo phiếu điều chỉnh'),
(UUID(),'inventory','adjustment',  'confirm','inventory.adjustment.confirm','Duyệt điều chỉnh'),
(UUID(),'inventory','report',      'view',   'inventory.report.view',     'Xem báo cáo kho');
```

---

## 10. ĐÁNH GIÁ CHUẨN HÓA (NORMAL FORM)

### 10.1 Kiểm tra 1NF (First Normal Form)

| Bảng | Đánh giá | Ghi chú |
|---|---|---|
| `products` | ✅ 1NF | Mỗi cell là atomic value |
| `product_variants` | ⚠️ 1NF (partial) | `attribute1/2/3_name/value` — semi-denormalized cho đơn giản. Đạt 1NF vì là 3 cột riêng, không phải mảng. |
| `stock_adjustment_lines` | ✅ 1NF | `difference` là generated column, tính từ 2 cột — không vi phạm 1NF |
| Các bảng còn lại | ✅ 1NF | Không có multi-value hay repeating group |

### 10.2 Kiểm tra 2NF (Second Normal Form)

Áp dụng cho bảng có composite key:

| Bảng | Composite Key | Đánh giá |
|---|---|---|
| `product_unit_conversions` | `(product_id, unit_id)` UNIQUE | ✅ 2NF — `conversion_rate`, `sale_price` phụ thuộc đầy đủ vào cả 2 cột |
| `warehouse_inventory` | `(product_id, warehouse_id, unit_id, variant_id)` UNIQUE | ✅ 2NF — `quantity_on_hand`, `average_cost_price` phụ thuộc cả 4 cột |
| `product_price_book_entries` | `(product_id, price_book_id)` UNIQUE | ✅ 2NF — `price` phụ thuộc cả 2 |

### 10.3 Kiểm tra 3NF (Third Normal Form)

| Bảng | Vấn đề tiềm ẩn | Đánh giá |
|---|---|---|
| `stock_issue_lines` | `cost_price` là snapshot từ `warehouse_inventory` | ✅ 3NF — đây là denormalized có chủ đích (historical cost), không phải transitive dependency |
| `stock_adjustment_lines` | `system_quantity` là snapshot tồn kho lúc tạo phiếu | ✅ Denormalized có chủ đích (audit trail) |
| `products` | `inventory_account`, `cost_of_goods_account` có thể tách ra | ✅ Chấp nhận giữ trong products để đơn giản — FK mềm trỏ `accounting_accounts.account_number` |
| `product_variants` | `attribute1/2/3_name` có thể lặp lại tên attribute | ⚠️ Vi phạm 3NF nhẹ — `attribute_name` phụ thuộc `attribute_id`, không phải `variant_id`. Chấp nhận vì đơn giản hóa query. |

### 10.4 Quyết định Denormalize có chủ đích

| Denormalization | Lý do chấp nhận |
|---|---|
| `stock_issue_lines.cost_price` snapshot | Cần lưu giá vốn lịch sử — nếu average_cost thay đổi sau, báo cáo cũ vẫn chính xác |
| `stock_adjustment_lines.system_quantity` snapshot | Audit trail — phải biết tồn kho hệ thống lúc kiểm kê là bao nhiêu |
| `product_variants.attribute1/2/3_name` | Đơn giản hóa query — tránh join phức tạp với EAV tables khi chỉ cần hiển thị |
| `journal_vouchers.document_number` trên bảng giao dịch | Tránh join khi tra cứu nhanh |

### 10.5 Tổng kết đánh giá

| Tiêu chí | Đánh giá |
|---|---|
| 1NF | ✅ Đạt toàn bộ |
| 2NF | ✅ Đạt — không có partial dependency trên composite key |
| 3NF | ✅ Đạt phần lớn — 2 trường hợp denormalize có chủ đích, đã ghi chú rõ |
| BCNF | ⚠️ product_variants vi phạm nhẹ — chấp nhận để đơn giản hóa |
| Referential Integrity | ✅ FK đầy đủ với ON DELETE phù hợp |
| Concurrency Safety | ✅ CHECK CONSTRAINT + UNIQUE KEY + version column |

---

## 11. CÁC BẢNG MỚI SO VỚI DATABASE_REPORT_V3

| Bảng mới | Lý do thêm |
|---|---|
| `product_attributes` | Yêu cầu: "phải có danh sách thuộc tính được tạo sẵn" |
| `product_attribute_values` | Giá trị chuẩn cho mỗi thuộc tính |
| `product_images` | Yêu cầu: "mỗi unit khác nhau sẽ có ảnh khác nhau" |
| `stock_transfer_lines` | v3 thiếu bảng chi tiết cho stock_transfers |
| `stock_adjustments` | v3 chưa có bảng kiểm kê riêng (chỉ dùng phiếu nhập/xuất type=4) |
| `stock_adjustment_lines` | Chi tiết kiểm kê với `system_quantity` vs `actual_quantity` |

### Cột mới thêm vào bảng hiện có

| Bảng | Cột thêm | Lý do |
|---|---|---|
| `products` | `allow_backorder` | Cho phép bán âm kho per-product |
| `warehouse_inventory` | `version` | Optimistic locking cho concurrent update |
| `stock_receipts` | `is_posted`, UNIQUE on doc_number+branch | Track bút toán, ngăn trùng số phiếu |
| `stock_issues` | `total_cogs`, `is_posted` | Theo dõi tổng giá vốn, track bút toán |
| `stock_transfers` | `stock_issue_id`, `stock_receipt_id`, branch_id, updated_at | Tham chiếu 2 phiếu được tạo |
