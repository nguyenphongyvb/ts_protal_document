# BÁO CÁO THIẾT KẾ CƠ SỞ DỮ LIỆU - TS PORTAL
**Phiên bản:** v3.0  
**Ngày lập:** 18/04/2026  
**Cập nhật từ v2:** Bổ sung module API & Integration — thêm 8 bảng mới, cập nhật 4 bảng hiện có để hỗ trợ delta sync, webhook outbound, OAuth2, và bảng giá API.

---

## MỤC LỤC

1. [Tổng quan kiến trúc](#1-tổng-quan-kiến-trúc)
2. [Quy ước thiết kế](#2-quy-ước-thiết-kế)
3. [Danh mục dùng chung](#3-danh-mục-dùng-chung)
4. [Kế toán (Accounting)](#4-kế-toán-accounting)
5. [Kho hàng (Inventory)](#5-kho-hàng-inventory)
6. [Bán hàng (Sales)](#6-bán-hàng-sales)
7. [Mua hàng (Purchase)](#7-mua-hàng-purchase)
8. [Quỹ (Fund)](#8-quỹ-fund)
9. [Người dùng & Phân quyền (User)](#9-người-dùng--phân-quyền-user)
10. [Nhật ký hệ thống (Audit)](#10-nhật-ký-hệ-thống-audit)
11. [API & Tích hợp (Integration)](#11-api--tích-hợp-integration)
12. [Sơ đồ quan hệ](#12-sơ-đồ-quan-hệ)
13. [Index & Hiệu năng](#13-index--hiệu-năng)
14. [Dữ liệu mồi (Seed Data)](#14-dữ-liệu-mồi-seed-data)
15. [Thay đổi so với v2](#15-thay-đổi-so-với-v2)

---

## 1. TỔNG QUAN KIẾN TRÚC

### 1.1 Thông tin kỹ thuật

| Thông số | Giá trị |
|----------|---------|
| RDBMS | MySQL 8.x / MariaDB 10.x (XAMPP) |
| Character set | utf8mb4 |
| Collation | utf8mb4_unicode_ci |
| Storage engine | InnoDB |
| Tham khảo từ | MISA SQL Server (~680 bảng) |

### 1.2 Sơ đồ module

```
┌────────────────────────────────────────────────────────────────────┐
│                         TS PORTAL DATABASE                          │
├──────────┬─────────────┬────────────┬──────────┬───────────────────┤
│  Shared  │  Accounting │ Inventory  │  Sales   │     Purchase      │
│  (Chung) │  (Kế toán)  │ (Kho hàng) │ (Bán HH) │    (Mua HH)       │
├──────────┴─────────────┴────────────┴──────────┴───────────────────┤
│                  Fund (Quỹ tiền mặt / Ngân hàng)                    │
├─────────────────────────────────────────────────────────────────────┤
│               User & Permission / Audit Log                         │
├─────────────────────────────────────────────────────────────────────┤
│          API & Integration (OAuth2 / Webhook / Sync / PriceBook)   │
└─────────────────────────────────────────────────────────────────────┘
```

### 1.3 Quy tắc đặt tên bảng (v3)

| Nhóm | Cách đặt tên | Ví dụ |
|------|-------------|-------|
| Shared | Tên mô tả rõ ràng | `branches`, `partners`, `banks` |
| Accounting | `journal_*`, `accounting_*` | `journal_vouchers`, `accounting_accounts` |
| Inventory | Tên đầy đủ theo nghiệp vụ | `products`, `warehouses`, `stock_receipts` |
| Sales | `sales_*` | `sales_orders`, `sales_invoices` |
| Purchase | `purchase_*` | `purchase_orders`, `purchase_invoices` |
| Fund | `cash_*`, `bank_*`, `fund_*` | `cash_receipts`, `bank_reconciliations` |
| User | Tên đơn giản | `users`, `roles`, `permissions` |
| Audit | `audit_*` | `audit_logs`, `audit_field_changes` |
| System | `system_*` | `system_document_sequences` |
| **API** | **`api_*`, `webhook_*`, `sync_*`, `external_*`** | **`api_clients`, `webhook_subscriptions`** |

---

## 2. QUY ƯỚC THIẾT KẾ

### 2.1 Khóa chính

- Tất cả bảng chính dùng `id CHAR(36)` kiểu UUID v4
- Bảng pivot (quan hệ nhiều-nhiều) dùng composite PRIMARY KEY

### 2.2 Cột audit bắt buộc trên mọi bảng chính

```sql
created_by   CHAR(36)    NOT NULL,
created_at   DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
updated_by   CHAR(36)    NULL,
updated_at   DATETIME    NULL ON UPDATE CURRENT_TIMESTAMP,
is_active    TINYINT(1)  NOT NULL DEFAULT 1
```

### 2.3 Cột delta sync (v3 — mới)

Các bảng expose ra API thêm:
```sql
deleted_at   DATETIME    NULL  COMMENT 'Thời điểm soft-delete, dùng cho removed_ids API',
INDEX idx_updated_at (updated_at)  -- bắt buộc cho modified_after query
```

### 2.4 Cột đa chi nhánh

```sql
branch_id    CHAR(36)    NOT NULL    -- FK → branches.id
```

### 2.5 Kiểu dữ liệu chuẩn

| Dùng cho | Kiểu dữ liệu |
|----------|--------------|
| Khóa chính / khóa ngoại | `CHAR(36)` — UUID |
| Mã ngắn (code) | `VARCHAR(25)` |
| Tên ngắn | `VARCHAR(255)` |
| Địa chỉ / mô tả dài | `VARCHAR(500)` |
| Ghi chú tự do | `TEXT` |
| Số tiền / giá | `DECIMAL(18,4)` |
| Số lượng | `DECIMAL(18,4)` |
| Tỷ lệ / phần trăm | `DECIMAL(10,6)` |
| Ngày | `DATE` |
| Ngày giờ | `DATETIME` |
| Cờ boolean | `TINYINT(1)` |
| Enum / loại nhỏ | `TINYINT UNSIGNED` |

### 2.6 Quy tắc đặt tên field

| v1 (cũ) | v2/v3 (mới) | Lý do |
|---------|-------------|-------|
| `ref_no` | `document_number` | Rõ nghĩa |
| `ref_date` | `document_date` | Rõ nghĩa |
| `qty` | `quantity` | Không viết tắt |
| `is_inactive` | `is_active` | Logic thuận (DEFAULT 1) |
| `modified_by/at` | `updated_by/at` | Phổ biến hơn |
| `id_kiotviet` | `external_id` (+ external_id_mappings) | Không mang thương hiệu |
| `update_kiotviet` | `sync_status` | Không mang thương hiệu |
| `kiotviet_sync_status` | `sync_status` | Không mang thương hiệu |

---

## 3. DANH MỤC DÙNG CHUNG

### 3.1 `branches` — Chi nhánh *(cập nhật v3: thêm sync_status, deleted_at)*

```sql
CREATE TABLE branches (
    id              CHAR(36)     PRIMARY KEY,
    code            VARCHAR(20)  NOT NULL UNIQUE,
    name            VARCHAR(255) NOT NULL,
    address         VARCHAR(500) NULL,
    phone           VARCHAR(50)  NULL,
    email           VARCHAR(100) NULL,
    tax_code        VARCHAR(20)  NULL,
    is_default      TINYINT(1)   NOT NULL DEFAULT 0,
    sort_order      INT          NOT NULL DEFAULT 0,
    -- API sync (v3)
    sync_status     VARCHAR(50)  NOT NULL DEFAULT 'local'  COMMENT 'local|synced|removed',
    deleted_at      DATETIME     NULL,
    -- audit
    created_by      CHAR(36)     NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by      CHAR(36)     NULL,
    updated_at      DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    INDEX idx_updated_at (updated_at)
);
```

---

### 3.2 `partners` — Đối tượng kế toán

```sql
CREATE TABLE partners (
    id                   CHAR(36)      PRIMARY KEY,
    code                 VARCHAR(25)   NOT NULL,
    name                 VARCHAR(255)  NOT NULL,
    partner_type         TINYINT       NOT NULL  COMMENT '1=KH, 2=NCC, 3=NV, 4=Khác',
    tax_code             VARCHAR(20)   NULL,
    address              VARCHAR(500)  NULL,
    province             VARCHAR(100)  NULL,
    district             VARCHAR(100)  NULL,
    ward                 VARCHAR(100)  NULL,
    phone                VARCHAR(50)   NULL,
    mobile               VARCHAR(50)   NULL,
    email                VARCHAR(100)  NULL,
    contact_name         VARCHAR(255)  NULL,
    contact_phone        VARCHAR(50)   NULL,
    bank_account_number  VARCHAR(50)   NULL,
    bank_name            VARCHAR(255)  NULL,
    bank_branch_name     VARCHAR(255)  NULL,
    payment_due_days     INT           NOT NULL DEFAULT 0,
    credit_limit         DECIMAL(18,4) NOT NULL DEFAULT 0,
    opening_debit        DECIMAL(18,4) NOT NULL DEFAULT 0,
    opening_credit       DECIMAL(18,4) NOT NULL DEFAULT 0,
    group_id             CHAR(36)      NULL,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active            TINYINT(1)    NOT NULL DEFAULT 1,
    INDEX idx_code   (code),
    INDEX idx_type   (partner_type),
    INDEX idx_branch (branch_id)
);
```

---

### 3.3 `partner_groups` — Nhóm đối tượng

```sql
CREATE TABLE partner_groups (
    id           CHAR(36)     PRIMARY KEY,
    code         VARCHAR(20)  NOT NULL UNIQUE,
    name         VARCHAR(255) NOT NULL,
    partner_type TINYINT      NOT NULL,
    description  TEXT         NULL,
    created_by   CHAR(36)     NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active    TINYINT(1)   NOT NULL DEFAULT 1
);
```

---

### 3.4 `banks` — Ngân hàng

```sql
CREATE TABLE banks (
    id         CHAR(36)     PRIMARY KEY,
    code       VARCHAR(20)  NOT NULL UNIQUE,
    name       VARCHAR(255) NOT NULL,
    short_name VARCHAR(50)  NULL,
    swift_code VARCHAR(20)  NULL,
    is_active  TINYINT(1)   NOT NULL DEFAULT 1
);
```

---

### 3.5 `bank_accounts` — Tài khoản ngân hàng công ty

```sql
CREATE TABLE bank_accounts (
    id               CHAR(36)      PRIMARY KEY,
    account_number   VARCHAR(50)   NOT NULL,
    account_holder   VARCHAR(255)  NOT NULL,
    bank_id          CHAR(36)      NOT NULL,
    bank_branch_name VARCHAR(255)  NULL,
    currency_code    CHAR(3)       NOT NULL DEFAULT 'VND',
    opening_balance  DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id        CHAR(36)      NOT NULL,
    is_default       TINYINT(1)    NOT NULL DEFAULT 0,
    description      TEXT          NULL,
    created_by       CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active        TINYINT(1)    NOT NULL DEFAULT 1,
    FOREIGN KEY (bank_id) REFERENCES banks(id),
    INDEX idx_branch (branch_id)
);
```

---

### 3.6 `payment_terms` — Điều khoản thanh toán

```sql
CREATE TABLE payment_terms (
    id               CHAR(36)     PRIMARY KEY,
    code             VARCHAR(20)  NOT NULL UNIQUE,
    name             VARCHAR(255) NOT NULL,
    payment_due_days INT          NOT NULL DEFAULT 0,
    description      TEXT         NULL,
    is_active        TINYINT(1)   NOT NULL DEFAULT 1
);
```

---

### 3.7 `currencies` — Tiền tệ

```sql
CREATE TABLE currencies (
    code          CHAR(3)       PRIMARY KEY,
    name          VARCHAR(100)  NOT NULL,
    symbol        VARCHAR(10)   NULL,
    exchange_rate DECIMAL(18,6) NOT NULL DEFAULT 1,
    is_default    TINYINT(1)    NOT NULL DEFAULT 0,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1
);
```

---

## 4. KẾ TOÁN (ACCOUNTING)

### 4.1 `accounting_accounts` — Hệ thống tài khoản

```sql
CREATE TABLE accounting_accounts (
    id                    CHAR(36)     PRIMARY KEY,
    account_number        VARCHAR(20)  NOT NULL UNIQUE,
    account_name          VARCHAR(255) NOT NULL,
    parent_account_number VARCHAR(20)  NULL,
    account_type          TINYINT      NOT NULL  COMMENT '1=Tài sản, 2=Nợ phải trả, 3=Vốn CSH, 4=Doanh thu, 5=Chi phí',
    is_detail_account     TINYINT(1)   NOT NULL DEFAULT 1,
    is_foreign_currency   TINYINT(1)   NOT NULL DEFAULT 0,
    description           TEXT         NULL,
    created_by            CHAR(36)     NOT NULL,
    created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active             TINYINT(1)   NOT NULL DEFAULT 1,
    INDEX idx_parent (parent_account_number)
);
```

---

### 4.2 `journal_vouchers` — Chứng từ kế toán

```sql
CREATE TABLE journal_vouchers (
    id                   CHAR(36)      PRIMARY KEY,
    document_type        VARCHAR(20)   NOT NULL,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    posting_date         DATE          NOT NULL,
    description          VARCHAR(500)  NULL,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    currency_code        CHAR(3)       NOT NULL DEFAULT 'VND',
    exchange_rate        DECIMAL(18,6) NOT NULL DEFAULT 1,
    status               TINYINT       NOT NULL DEFAULT 1,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active            TINYINT(1)    NOT NULL DEFAULT 1,
    INDEX idx_document_number (document_number),
    INDEX idx_document_date   (document_date),
    INDEX idx_branch_date     (branch_id, document_date),
    INDEX idx_status          (status)
);
```

---

### 4.3 `journal_entries` — Bút toán Nợ/Có

```sql
CREATE TABLE journal_entries (
    id                    CHAR(36)      PRIMARY KEY,
    voucher_id            CHAR(36)      NOT NULL,
    line_number           INT           NOT NULL DEFAULT 1,
    account_number        VARCHAR(20)   NOT NULL,
    corresponding_account VARCHAR(20)   NULL,
    debit_amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    credit_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    partner_id            CHAR(36)      NULL,
    description           VARCHAR(500)  NULL,
    FOREIGN KEY (voucher_id) REFERENCES journal_vouchers(id) ON DELETE CASCADE,
    INDEX idx_voucher (voucher_id),
    INDEX idx_account (account_number)
);
```

---

### 4.4 `general_ledger` — Sổ cái

```sql
CREATE TABLE general_ledger (
    id             CHAR(36)      PRIMARY KEY,
    fiscal_year    SMALLINT      NOT NULL,
    fiscal_period  TINYINT       NOT NULL,
    account_number VARCHAR(20)   NOT NULL,
    partner_id     CHAR(36)      NULL,
    opening_debit  DECIMAL(18,4) NOT NULL DEFAULT 0,
    opening_credit DECIMAL(18,4) NOT NULL DEFAULT 0,
    period_debit   DECIMAL(18,4) NOT NULL DEFAULT 0,
    period_credit  DECIMAL(18,4) NOT NULL DEFAULT 0,
    closing_debit  DECIMAL(18,4) NOT NULL DEFAULT 0,
    closing_credit DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id      CHAR(36)      NOT NULL,
    UNIQUE KEY uk_ledger (fiscal_year, fiscal_period, account_number, branch_id, partner_id),
    INDEX idx_account_period (account_number, fiscal_year, fiscal_period)
);
```

---

### 4.5 `opening_balances` — Số dư đầu kỳ

```sql
CREATE TABLE opening_balances (
    id             CHAR(36)      PRIMARY KEY,
    fiscal_year    SMALLINT      NOT NULL,
    account_number VARCHAR(20)   NOT NULL,
    partner_id     CHAR(36)      NULL,
    debit_amount   DECIMAL(18,4) NOT NULL DEFAULT 0,
    credit_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id      CHAR(36)      NOT NULL,
    created_by     CHAR(36)      NOT NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_opening (fiscal_year, account_number, branch_id, partner_id)
);
```

---

### 4.6 `accounting_event_mappings` — Cấu hình nghiệp vụ → Tài khoản

```sql
CREATE TABLE accounting_event_mappings (
    id             CHAR(36)     PRIMARY KEY,
    event_code     VARCHAR(50)  NOT NULL UNIQUE,
    description    VARCHAR(255) NOT NULL,
    debit_account  VARCHAR(20)  NOT NULL,
    credit_account VARCHAR(20)  NOT NULL,
    is_active      TINYINT(1)   NOT NULL DEFAULT 1
);
```

---

## 5. KHO HÀNG (INVENTORY)

### 5.1 `product_categories` — Nhóm hàng hóa *(cập nhật v3: thêm sync_status, deleted_at)*

```sql
CREATE TABLE product_categories (
    id          CHAR(36)     PRIMARY KEY,
    code        VARCHAR(20)  NOT NULL UNIQUE,
    name        VARCHAR(255) NOT NULL,
    parent_id   CHAR(36)     NULL      COMMENT 'Nhóm cha — hỗ trợ cây phân cấp nhiều cấp',
    level       TINYINT      NOT NULL DEFAULT 1,
    description TEXT         NULL,
    -- API sync (v3)
    sync_status VARCHAR(50)  NOT NULL DEFAULT 'local',
    deleted_at  DATETIME     NULL,
    -- audit
    created_by  CHAR(36)     NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by  CHAR(36)     NULL,
    updated_at  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    INDEX idx_parent     (parent_id),
    INDEX idx_updated_at (updated_at)
);
```

---

### 5.2 `products` — Danh mục hàng hóa *(cập nhật v3: thêm slug, master_product_id, sync_status, deleted_at)*

```sql
CREATE TABLE products (
    id                     CHAR(36)      PRIMARY KEY,
    code                   VARCHAR(25)   NOT NULL UNIQUE,
    name                   VARCHAR(255)  NOT NULL,
    full_name              VARCHAR(512)  NULL       COMMENT 'Tên đầy đủ — dùng cho API/website',
    product_type           TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Hàng hóa, 2=NVL, 3=TP, 4=Dịch vụ',
    category_id            CHAR(36)      NULL,
    base_unit_id           CHAR(36)      NOT NULL,
    description            TEXT          NULL,
    barcode                VARCHAR(100)  NULL,
    slug                   VARCHAR(512)  NULL       COMMENT 'URL-friendly name cho website',
    -- Giá
    default_purchase_price DECIMAL(18,4) NOT NULL DEFAULT 0,
    base_price             DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Giá bán gốc — dùng cho API',
    retail_price           DECIMAL(18,4) NOT NULL DEFAULT 0,
    wholesale_price        DECIMAL(18,4) NOT NULL DEFAULT 0,
    -- Tồn kho
    minimum_stock_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    maximum_stock_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    -- Unit product (v3)
    master_product_id      CHAR(36)      NULL       COMMENT 'Sản phẩm gốc nếu đây là đơn vị con',
    -- Cấu hình
    track_serial_number    TINYINT(1)    NOT NULL DEFAULT 0,
    track_lot_number       TINYINT(1)    NOT NULL DEFAULT 0,
    has_variants           TINYINT(1)    NOT NULL DEFAULT 0,
    -- Tài khoản kế toán
    inventory_account      VARCHAR(20)   NULL DEFAULT '156',
    cost_of_goods_account  VARCHAR(20)   NULL DEFAULT '632',
    revenue_account        VARCHAR(20)   NULL DEFAULT '511',
    -- API sync (v3)
    sync_status            VARCHAR(50)   NOT NULL DEFAULT 'local',
    deleted_at             DATETIME      NULL,
    -- audit
    branch_id              CHAR(36)      NOT NULL,
    created_by             CHAR(36)      NOT NULL,
    created_at             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by             CHAR(36)      NULL,
    updated_at             DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active              TINYINT(1)    NOT NULL DEFAULT 1,
    FOREIGN KEY (category_id) REFERENCES product_categories(id),
    INDEX idx_code       (code),
    INDEX idx_barcode    (barcode),
    INDEX idx_category   (category_id),
    INDEX idx_updated_at (updated_at)
);
```

---

### 5.3 `units_of_measure` — Đơn vị tính

```sql
CREATE TABLE units_of_measure (
    id          CHAR(36)     PRIMARY KEY,
    name        VARCHAR(50)  NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1
);
```

---

### 5.4 `product_unit_conversions` — Quy đổi đơn vị tính

```sql
CREATE TABLE product_unit_conversions (
    id              CHAR(36)      PRIMARY KEY,
    product_id      CHAR(36)      NOT NULL,
    unit_id         CHAR(36)      NOT NULL,
    conversion_rate DECIMAL(18,6) NOT NULL  COMMENT '1 đơn vị này = N đơn vị chính. VD: 1 thùng = 24 cái → 24',
    sale_price      DECIMAL(18,4) NOT NULL DEFAULT 0,
    purchase_price  DECIMAL(18,4) NOT NULL DEFAULT 0,
    is_default      TINYINT(1)    NOT NULL DEFAULT 0,
    sort_order      INT           NOT NULL DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id)    REFERENCES units_of_measure(id),
    UNIQUE KEY uk_product_unit (product_id, unit_id),
    INDEX idx_product (product_id)
);
```

---

### 5.5 `product_variants` — Biến thể sản phẩm

```sql
CREATE TABLE product_variants (
    id               CHAR(36)      PRIMARY KEY,
    product_id       CHAR(36)      NOT NULL,
    sku              VARCHAR(50)   NULL,
    attribute1_name  VARCHAR(50)   NULL,
    attribute1_value VARCHAR(100)  NULL,
    attribute2_name  VARCHAR(50)   NULL,
    attribute2_value VARCHAR(100)  NULL,
    attribute3_name  VARCHAR(50)   NULL,
    attribute3_value VARCHAR(100)  NULL,
    sale_price       DECIMAL(18,4) NOT NULL DEFAULT 0,
    is_active        TINYINT(1)    NOT NULL DEFAULT 1,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product (product_id)
);
```

---

### 5.6 `warehouses` — Kho hàng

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
    is_active         TINYINT(1)   NOT NULL DEFAULT 1,
    UNIQUE KEY uk_code_branch (code, branch_id),
    INDEX idx_branch (branch_id)
);
```

---

### 5.7 `warehouse_inventory` — Tồn kho theo kho *(cập nhật v3: thêm reserved, actual_reserved, min/max_quantity)*

```sql
CREATE TABLE warehouse_inventory (
    id                  CHAR(36)      PRIMARY KEY,
    product_id          CHAR(36)      NOT NULL,
    variant_id          CHAR(36)      NULL,
    warehouse_id        CHAR(36)      NOT NULL,
    unit_id             CHAR(36)      NOT NULL,
    quantity_on_hand    DECIMAL(18,4) NOT NULL DEFAULT 0,
    average_cost_price  DECIMAL(18,4) NOT NULL DEFAULT 0,
    -- API fields (v3) — khớp với webhook stock.update
    reserved            DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Đang giữ cho đơn hàng chờ',
    actual_reserved     DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Đã thực sự giữ',
    min_quantity        DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Tồn tối thiểu cảnh báo',
    max_quantity        DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Tồn tối đa',
    -- audit
    last_updated        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_at          DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_product_warehouse (product_id, warehouse_id, unit_id, variant_id),
    INDEX idx_product    (product_id),
    INDEX idx_warehouse  (warehouse_id),
    INDEX idx_updated_at (updated_at)
);
```

---

### 5.8 `stock_receipts` — Phiếu nhập kho

```sql
CREATE TABLE stock_receipts (
    id                   CHAR(36)      PRIMARY KEY,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    receipt_type         TINYINT       NOT NULL,
    warehouse_id         CHAR(36)      NOT NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL,
    supplier_id          CHAR(36)      NULL,
    description          TEXT          NULL,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    status               TINYINT       NOT NULL DEFAULT 1,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_document_number (document_number),
    INDEX idx_document_date   (document_date),
    INDEX idx_warehouse       (warehouse_id),
    INDEX idx_status          (status)
);
```

---

### 5.9 `stock_receipt_lines` — Chi tiết phiếu nhập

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
    amount        DECIMAL(18,4) NOT NULL DEFAULT 0,
    lot_number    VARCHAR(50)   NULL,
    serial_number VARCHAR(100)  NULL,
    expiry_date   DATE          NULL,
    description   VARCHAR(500)  NULL,
    FOREIGN KEY (receipt_id) REFERENCES stock_receipts(id) ON DELETE CASCADE,
    INDEX idx_receipt (receipt_id),
    INDEX idx_product (product_id)
);
```

---

### 5.10 `stock_issues` — Phiếu xuất kho

```sql
CREATE TABLE stock_issues (
    id                   CHAR(36)      PRIMARY KEY,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    issue_type           TINYINT       NOT NULL,
    warehouse_id         CHAR(36)      NOT NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL,
    customer_id          CHAR(36)      NULL,
    description          TEXT          NULL,
    total_quantity       DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    status               TINYINT       NOT NULL DEFAULT 1,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_document_date (document_date),
    INDEX idx_warehouse     (warehouse_id),
    INDEX idx_status        (status)
);
```

---

### 5.11 `stock_issue_lines` — Chi tiết phiếu xuất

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
    cost_price           DECIMAL(18,4) NOT NULL DEFAULT 0,
    sale_amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    cost_of_goods_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    lot_number           VARCHAR(50)   NULL,
    serial_number        VARCHAR(100)  NULL,
    description          VARCHAR(500)  NULL,
    FOREIGN KEY (issue_id) REFERENCES stock_issues(id) ON DELETE CASCADE,
    INDEX idx_issue   (issue_id),
    INDEX idx_product (product_id)
);
```

---

### 5.12 `stock_transfers` — Phiếu chuyển kho

```sql
CREATE TABLE stock_transfers (
    id                CHAR(36)  PRIMARY KEY,
    document_number   VARCHAR(50)  NOT NULL,
    document_date     DATE         NOT NULL,
    from_warehouse_id CHAR(36)     NOT NULL,
    to_warehouse_id   CHAR(36)     NOT NULL,
    description       TEXT         NULL,
    status            TINYINT      NOT NULL DEFAULT 1,
    branch_id         CHAR(36)     NOT NULL,
    created_by        CHAR(36)     NOT NULL,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (to_warehouse_id)   REFERENCES warehouses(id)
);
```

---

### 5.13 `price_lists` — Sổ giá bán (nội bộ ERP)

```sql
CREATE TABLE price_lists (
    id            CHAR(36)     PRIMARY KEY,
    code          VARCHAR(20)  NOT NULL UNIQUE,
    name          VARCHAR(255) NOT NULL,
    currency_code CHAR(3)      NOT NULL DEFAULT 'VND',
    start_date    DATE         NULL,
    end_date      DATE         NULL,
    description   TEXT         NULL,
    branch_id     CHAR(36)     NOT NULL,
    is_default    TINYINT(1)   NOT NULL DEFAULT 0,
    created_by    CHAR(36)     NOT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1
);
```

---

### 5.14 `price_list_items` — Chi tiết bảng giá nội bộ

```sql
CREATE TABLE price_list_items (
    id               CHAR(36)      PRIMARY KEY,
    price_list_id    CHAR(36)      NOT NULL,
    product_id       CHAR(36)      NOT NULL,
    unit_id          CHAR(36)      NOT NULL,
    sale_price       DECIMAL(18,4) NOT NULL DEFAULT 0,
    minimum_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    FOREIGN KEY (price_list_id) REFERENCES price_lists(id) ON DELETE CASCADE,
    UNIQUE KEY uk_pricelist_product_unit (price_list_id, product_id, unit_id),
    INDEX idx_product (product_id)
);
```

---

## 6. BÁN HÀNG (SALES)

### 6.1 `sales_orders` — Đơn đặt hàng

```sql
CREATE TABLE sales_orders (
    id                    CHAR(36)      PRIMARY KEY,
    document_number       VARCHAR(50)   NOT NULL,
    document_date         DATE          NOT NULL,
    customer_id           CHAR(36)      NOT NULL,
    salesperson_id        CHAR(36)      NULL,
    warehouse_id          CHAR(36)      NULL,
    payment_term_id       CHAR(36)      NULL,
    expected_delivery_date DATE         NULL,
    delivery_address      VARCHAR(500)  NULL,
    description           TEXT          NULL,
    subtotal              DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount       DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                TINYINT       NOT NULL DEFAULT 1,
    branch_id             CHAR(36)      NOT NULL,
    created_by            CHAR(36)      NOT NULL,
    created_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by            CHAR(36)      NULL,
    updated_at            DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_document_number (document_number),
    INDEX idx_document_date   (document_date),
    INDEX idx_customer        (customer_id),
    INDEX idx_status          (status)
);
```

---

### 6.2 `sales_order_lines` — Chi tiết đơn hàng

```sql
CREATE TABLE sales_order_lines (
    id                 CHAR(36)      PRIMARY KEY,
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
    FOREIGN KEY (order_id) REFERENCES sales_orders(id) ON DELETE CASCADE,
    INDEX idx_order   (order_id),
    INDEX idx_product (product_id)
);
```

---

### 6.3 `sales_invoices` — Hóa đơn bán hàng

```sql
CREATE TABLE sales_invoices (
    id                 CHAR(36)      PRIMARY KEY,
    document_number    VARCHAR(50)   NOT NULL,
    document_date      DATE          NOT NULL,
    vat_invoice_number VARCHAR(50)   NULL,
    vat_invoice_date   DATE          NULL,
    vat_invoice_series VARCHAR(20)   NULL,
    customer_id        CHAR(36)      NOT NULL,
    order_id           CHAR(36)      NULL,
    warehouse_id       CHAR(36)      NULL,
    salesperson_id     CHAR(36)      NULL,
    payment_term_id    CHAR(36)      NULL,
    payment_method     TINYINT       NOT NULL DEFAULT 1,
    due_date           DATE          NULL,
    subtotal           DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount       DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid        DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining   DECIMAL(18,4) NOT NULL DEFAULT 0,
    status             TINYINT       NOT NULL DEFAULT 1,
    is_posted          TINYINT(1)    NOT NULL DEFAULT 0,
    description        TEXT          NULL,
    branch_id          CHAR(36)      NOT NULL,
    created_by         CHAR(36)      NOT NULL,
    created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by         CHAR(36)      NULL,
    updated_at         DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_document_number (document_number),
    INDEX idx_document_date   (document_date),
    INDEX idx_customer        (customer_id),
    INDEX idx_status          (status),
    INDEX idx_due_date        (due_date)
);
```

---

### 6.4 `sales_invoice_lines` — Chi tiết hóa đơn bán

```sql
CREATE TABLE sales_invoice_lines (
    id                   CHAR(36)      PRIMARY KEY,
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
    cost_price           DECIMAL(18,4) NOT NULL DEFAULT 0,
    cost_of_goods_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    description          VARCHAR(500)  NULL,
    FOREIGN KEY (invoice_id) REFERENCES sales_invoices(id) ON DELETE CASCADE,
    INDEX idx_invoice (invoice_id),
    INDEX idx_product (product_id)
);
```

---

### 6.5 `sales_returns` — Phiếu trả hàng bán

```sql
CREATE TABLE sales_returns (
    id              CHAR(36)      PRIMARY KEY,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    invoice_id      CHAR(36)      NULL,
    customer_id     CHAR(36)      NOT NULL,
    warehouse_id    CHAR(36)      NOT NULL,
    return_method   TINYINT       NOT NULL DEFAULT 1,
    total_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT       NOT NULL DEFAULT 1,
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

---

### 6.6 `customer_receivables` — Công nợ phải thu

```sql
CREATE TABLE customer_receivables (
    id               CHAR(36)      PRIMARY KEY,
    customer_id      CHAR(36)      NOT NULL,
    invoice_id       CHAR(36)      NOT NULL,
    invoice_date     DATE          NOT NULL,
    due_date         DATE          NULL,
    original_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining DECIMAL(18,4) NOT NULL DEFAULT 0,
    status           TINYINT       NOT NULL DEFAULT 1,
    branch_id        CHAR(36)      NOT NULL,
    FOREIGN KEY (customer_id) REFERENCES partners(id),
    FOREIGN KEY (invoice_id)  REFERENCES sales_invoices(id),
    INDEX idx_customer (customer_id),
    INDEX idx_due_date (due_date),
    INDEX idx_status   (status)
);
```

---

### 6.7 `customer_receipts` — Phiếu thu từ khách hàng

```sql
CREATE TABLE customer_receipts (
    id              CHAR(36)      PRIMARY KEY,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    customer_id     CHAR(36)      NOT NULL,
    payment_method  TINYINT       NOT NULL DEFAULT 1,
    amount          DECIMAL(18,4) NOT NULL,
    bank_account_id CHAR(36)      NULL,
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

---

### 6.8 `customer_receipt_allocations` — Phân bổ thanh toán

```sql
CREATE TABLE customer_receipt_allocations (
    id         CHAR(36)      PRIMARY KEY,
    receipt_id CHAR(36)      NOT NULL,
    invoice_id CHAR(36)      NOT NULL,
    amount     DECIMAL(18,4) NOT NULL,
    FOREIGN KEY (receipt_id) REFERENCES customer_receipts(id) ON DELETE CASCADE,
    FOREIGN KEY (invoice_id) REFERENCES sales_invoices(id),
    INDEX idx_receipt (receipt_id),
    INDEX idx_invoice (invoice_id)
);
```

---

## 7. MUA HÀNG (PURCHASE)

### 7.1 `purchase_orders` — Đơn đặt hàng mua

```sql
CREATE TABLE purchase_orders (
    id                    CHAR(36)      PRIMARY KEY,
    document_number       VARCHAR(50)   NOT NULL,
    document_date         DATE          NOT NULL,
    supplier_id           CHAR(36)      NOT NULL,
    warehouse_id          CHAR(36)      NULL,
    payment_term_id       CHAR(36)      NULL,
    expected_receipt_date DATE          NULL,
    description           TEXT          NULL,
    subtotal              DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                TINYINT       NOT NULL DEFAULT 1,
    branch_id             CHAR(36)      NOT NULL,
    created_by            CHAR(36)      NOT NULL,
    created_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by            CHAR(36)      NULL,
    updated_at            DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_document_date (document_date),
    INDEX idx_supplier      (supplier_id),
    INDEX idx_status        (status)
);
```

---

### 7.2 `purchase_order_lines` — Chi tiết PO

```sql
CREATE TABLE purchase_order_lines (
    id                CHAR(36)      PRIMARY KEY,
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
    FOREIGN KEY (order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
    INDEX idx_order   (order_id),
    INDEX idx_product (product_id)
);
```

---

### 7.3 `purchase_invoices` — Hóa đơn mua hàng

```sql
CREATE TABLE purchase_invoices (
    id                      CHAR(36)      PRIMARY KEY,
    document_number         VARCHAR(50)   NOT NULL,
    document_date           DATE          NOT NULL,
    supplier_invoice_number VARCHAR(50)   NULL,
    supplier_invoice_date   DATE          NULL,
    supplier_id             CHAR(36)      NOT NULL,
    order_id                CHAR(36)      NULL,
    warehouse_id            CHAR(36)      NULL,
    payment_term_id         CHAR(36)      NULL,
    payment_method          TINYINT       NOT NULL DEFAULT 3,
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
    INDEX idx_document_number (document_number),
    INDEX idx_document_date   (document_date),
    INDEX idx_supplier        (supplier_id),
    INDEX idx_status          (status)
);
```

---

### 7.4 `purchase_invoice_lines` — Chi tiết hóa đơn mua

```sql
CREATE TABLE purchase_invoice_lines (
    id              CHAR(36)      PRIMARY KEY,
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
    FOREIGN KEY (invoice_id) REFERENCES purchase_invoices(id) ON DELETE CASCADE,
    INDEX idx_invoice (invoice_id),
    INDEX idx_product (product_id)
);
```

---

### 7.5 `purchase_returns` — Phiếu trả hàng mua

```sql
CREATE TABLE purchase_returns (
    id              CHAR(36)      PRIMARY KEY,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    invoice_id      CHAR(36)      NULL,
    supplier_id     CHAR(36)      NOT NULL,
    warehouse_id    CHAR(36)      NOT NULL,
    return_method   TINYINT       NOT NULL DEFAULT 1,
    total_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT       NOT NULL DEFAULT 1,
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

---

### 7.6 `supplier_payables` — Công nợ phải trả

```sql
CREATE TABLE supplier_payables (
    id               CHAR(36)      PRIMARY KEY,
    supplier_id      CHAR(36)      NOT NULL,
    invoice_id       CHAR(36)      NOT NULL,
    invoice_date     DATE          NOT NULL,
    due_date         DATE          NULL,
    original_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining DECIMAL(18,4) NOT NULL DEFAULT 0,
    status           TINYINT       NOT NULL DEFAULT 1,
    branch_id        CHAR(36)      NOT NULL,
    FOREIGN KEY (supplier_id) REFERENCES partners(id),
    FOREIGN KEY (invoice_id)  REFERENCES purchase_invoices(id),
    INDEX idx_supplier (supplier_id),
    INDEX idx_due_date (due_date),
    INDEX idx_status   (status)
);
```

---

### 7.7 `supplier_payments` — Phiếu chi cho NCC

```sql
CREATE TABLE supplier_payments (
    id              CHAR(36)      PRIMARY KEY,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    supplier_id     CHAR(36)      NOT NULL,
    payment_method  TINYINT       NOT NULL DEFAULT 2,
    amount          DECIMAL(18,4) NOT NULL,
    bank_account_id CHAR(36)      NULL,
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

---

## 8. QUỸ (FUND)

### 8.1 `cash_receipts` — Phiếu thu

```sql
CREATE TABLE cash_receipts (
    id                   CHAR(36)      PRIMARY KEY,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    receipt_type         TINYINT       NOT NULL DEFAULT 1,
    partner_id           CHAR(36)      NULL,
    partner_type         TINYINT       NULL,
    amount               DECIMAL(18,4) NOT NULL,
    fund_type            TINYINT       NOT NULL DEFAULT 1,
    bank_account_id      CHAR(36)      NULL,
    accounting_account   VARCHAR(20)   NOT NULL DEFAULT '111',
    description          TEXT          NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL,
    is_posted            TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_document_date (document_date),
    INDEX idx_partner       (partner_id)
);
```

---

### 8.2 `cash_payments` — Phiếu chi

```sql
CREATE TABLE cash_payments (
    id                   CHAR(36)      PRIMARY KEY,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    payment_type         TINYINT       NOT NULL DEFAULT 1,
    partner_id           CHAR(36)      NULL,
    partner_type         TINYINT       NULL,
    amount               DECIMAL(18,4) NOT NULL,
    fund_type            TINYINT       NOT NULL DEFAULT 1,
    bank_account_id      CHAR(36)      NULL,
    accounting_account   VARCHAR(20)   NOT NULL DEFAULT '111',
    description          TEXT          NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL,
    is_posted            TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_document_date (document_date),
    INDEX idx_partner       (partner_id)
);
```

---

### 8.3 `fund_balances` — Số dư quỹ theo kỳ

```sql
CREATE TABLE fund_balances (
    id              CHAR(36)      PRIMARY KEY,
    fiscal_year     SMALLINT      NOT NULL,
    fiscal_period   TINYINT       NOT NULL,
    fund_type       TINYINT       NOT NULL,
    bank_account_id CHAR(36)      NULL,
    opening_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_received  DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_paid      DECIMAL(18,4) NOT NULL DEFAULT 0,
    closing_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id       CHAR(36)      NOT NULL,
    UNIQUE KEY uk_fund (fiscal_year, fiscal_period, fund_type, bank_account_id, branch_id)
);
```

---

### 8.4 `bank_reconciliations` — Đối chiếu ngân hàng

```sql
CREATE TABLE bank_reconciliations (
    id                CHAR(36)      PRIMARY KEY,
    bank_account_id   CHAR(36)      NOT NULL,
    period_from       DATE          NOT NULL,
    period_to         DATE          NOT NULL,
    statement_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    book_balance      DECIMAL(18,4) NOT NULL DEFAULT 0,
    difference        DECIMAL(18,4) NOT NULL DEFAULT 0,
    status            TINYINT       NOT NULL DEFAULT 1,
    branch_id         CHAR(36)      NOT NULL,
    created_by        CHAR(36)      NOT NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id),
    INDEX idx_bank_account (bank_account_id)
);
```

---

## 9. NGƯỜI DÙNG & PHÂN QUYỀN (USER)

### 9.1 `users`

```sql
CREATE TABLE users (
    id                CHAR(36)     PRIMARY KEY,
    username          VARCHAR(50)  NOT NULL UNIQUE,
    password_hash     VARCHAR(255) NOT NULL,
    full_name         VARCHAR(255) NOT NULL,
    email             VARCHAR(100) NULL UNIQUE,
    phone             VARCHAR(20)  NULL,
    avatar_url        VARCHAR(500) NULL,
    employee_id       CHAR(36)     NULL,
    default_branch_id CHAR(36)     NULL,
    last_login_at     DATETIME     NULL,
    is_system_admin   TINYINT(1)   NOT NULL DEFAULT 0,
    created_by        CHAR(36)     NULL,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by        CHAR(36)     NULL,
    updated_at        DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active         TINYINT(1)   NOT NULL DEFAULT 1,
    INDEX idx_username (username),
    INDEX idx_email    (email)
);
```

---

### 9.2 `roles` / 9.3 `permissions` / 9.4 `user_roles` / 9.5 `role_permissions` / 9.6 `user_sessions`

*(Giữ nguyên từ v2 — không thay đổi)*

```sql
CREATE TABLE roles (
    id          CHAR(36)     PRIMARY KEY,
    code        VARCHAR(50)  NOT NULL UNIQUE,
    name        VARCHAR(255) NOT NULL,
    description TEXT         NULL,
    is_system   TINYINT(1)   NOT NULL DEFAULT 0,
    created_by  CHAR(36)     NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1
);

CREATE TABLE permissions (
    id          CHAR(36)     PRIMARY KEY,
    module      VARCHAR(50)  NOT NULL,
    resource    VARCHAR(100) NOT NULL,
    action      VARCHAR(20)  NOT NULL,
    code        VARCHAR(200) NOT NULL UNIQUE,
    description VARCHAR(255) NOT NULL,
    UNIQUE KEY uk_permission (module, resource, action)
);

CREATE TABLE user_roles (
    user_id    CHAR(36) NOT NULL,
    role_id    CHAR(36) NOT NULL,
    branch_id  CHAR(36) NULL,
    granted_by CHAR(36) NOT NULL,
    granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, role_id, branch_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

CREATE TABLE role_permissions (
    role_id       CHAR(36) NOT NULL,
    permission_id CHAR(36) NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id)       REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id)
);

CREATE TABLE user_sessions (
    id         CHAR(36)     PRIMARY KEY,
    user_id    CHAR(36)     NOT NULL,
    token      VARCHAR(500) NOT NULL,
    ip_address VARCHAR(45)  NULL,
    user_agent TEXT         NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME     NOT NULL,
    is_revoked TINYINT(1)   NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user    (user_id),
    INDEX idx_token   (token(100)),
    INDEX idx_expires (expires_at)
);
```

---

## 10. NHẬT KÝ HỆ THỐNG (AUDIT)

### 10.1 `audit_logs` / 10.2 `audit_field_changes` / 10.3 `system_document_sequences`

*(Giữ nguyên từ v2)*

```sql
CREATE TABLE audit_logs (
    id            CHAR(36)     PRIMARY KEY,
    user_id       CHAR(36)     NOT NULL,
    username      VARCHAR(50)  NOT NULL,
    module        VARCHAR(50)  NOT NULL,
    action        VARCHAR(20)  NOT NULL,
    resource_type VARCHAR(100) NOT NULL,
    resource_id   CHAR(36)     NULL,
    resource_code VARCHAR(100) NULL,
    description   VARCHAR(500) NULL,
    ip_address    VARCHAR(45)  NULL,
    user_agent    TEXT         NULL,
    branch_id     CHAR(36)     NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user          (user_id),
    INDEX idx_resource      (resource_type, resource_id),
    INDEX idx_created_at    (created_at),
    INDEX idx_module_action (module, action)
);

CREATE TABLE audit_field_changes (
    id            CHAR(36)     PRIMARY KEY,
    audit_log_id  CHAR(36)     NOT NULL,
    resource_type VARCHAR(100) NOT NULL,
    resource_id   CHAR(36)     NOT NULL,
    field_name    VARCHAR(100) NOT NULL,
    old_value     TEXT         NULL,
    new_value     TEXT         NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (audit_log_id) REFERENCES audit_logs(id) ON DELETE CASCADE,
    INDEX idx_resource  (resource_type, resource_id),
    INDEX idx_audit_log (audit_log_id)
);

CREATE TABLE system_document_sequences (
    id             CHAR(36)     PRIMARY KEY,
    document_type  VARCHAR(50)  NOT NULL,
    prefix         VARCHAR(20)  NOT NULL DEFAULT '',
    current_number INT UNSIGNED NOT NULL DEFAULT 0,
    reset_yearly   TINYINT(1)   NOT NULL DEFAULT 1,
    branch_id      CHAR(36)     NOT NULL,
    UNIQUE KEY uk_doctype_branch (document_type, branch_id)
);
```

---

## 11. API & TÍCH HỢP (INTEGRATION) — *Mới trong v3*

> Module này cung cấp hạ tầng cho: (1) Xác thực OAuth2 để hệ thống ngoài kết nối API, (2) Webhook outbound để push sự kiện realtime, (3) Bảng giá API đơn giản hóa (tách biệt với price_lists nội bộ), (4) Delta sync state tracking, (5) External ID mapping cho tích hợp hai chiều.

### 11.1 `api_clients` — OAuth2 Client đăng ký

```sql
CREATE TABLE api_clients (
    id            CHAR(36)     PRIMARY KEY,
    client_id     VARCHAR(100) NOT NULL UNIQUE  COMMENT 'Client ID do hệ thống cấp',
    client_secret VARCHAR(255) NOT NULL          COMMENT 'Bcrypt hash của secret',
    name          VARCHAR(255) NOT NULL          COMMENT 'Tên hệ thống tích hợp (VD: Website Tuyết Sơn)',
    scope         VARCHAR(500) NOT NULL DEFAULT 'api.read'  COMMENT 'Quyền: api.read, api.write, webhook.manage',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_by    CHAR(36)     NOT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by    CHAR(36)     NULL,
    updated_at    DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP
);
```

---

### 11.2 `api_tokens` — Bearer Token đang hoạt động

```sql
CREATE TABLE api_tokens (
    id         CHAR(36)     PRIMARY KEY,
    client_id  CHAR(36)     NOT NULL,
    token_hash VARCHAR(255) NOT NULL UNIQUE  COMMENT 'SHA-256 hash của token thực',
    scope      VARCHAR(500) NOT NULL,
    expires_at DATETIME     NOT NULL,
    issued_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_revoked TINYINT(1)   NOT NULL DEFAULT 0,
    FOREIGN KEY (client_id) REFERENCES api_clients(id) ON DELETE CASCADE,
    INDEX idx_client  (client_id),
    INDEX idx_expires (expires_at)
);
```

---

### 11.3 `webhook_subscriptions` — Đăng ký nhận webhook

```sql
CREATE TABLE webhook_subscriptions (
    id         CHAR(36)     PRIMARY KEY,
    client_id  CHAR(36)     NOT NULL,
    event_type VARCHAR(100) NOT NULL  COMMENT 'product.update, stock.update, branch.update, ...',
    url        VARCHAR(500) NOT NULL  COMMENT 'URL nhận POST khi có event',
    is_active  TINYINT(1)   NOT NULL DEFAULT 1,
    description VARCHAR(255) NULL,
    secret_key  VARCHAR(255) NULL     COMMENT 'Dùng để ký HMAC-SHA256 payload — bên nhận verify',
    created_at  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME    NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES api_clients(id) ON DELETE CASCADE,
    INDEX idx_client     (client_id),
    INDEX idx_event_type (event_type)
);
```

**Danh sách event_type hỗ trợ:**

| event_type | Khi nào fire |
|---|---|
| `product.update` | INSERT hoặc UPDATE `products` |
| `product.delete` | Soft-delete `products` |
| `category.update` | INSERT hoặc UPDATE `product_categories` |
| `category.delete` | Soft-delete `product_categories` |
| `price_book.update` | INSERT hoặc UPDATE `price_books` |
| `price_book.delete` | Soft-delete `price_books` |
| `price_book_entry.update` | INSERT hoặc UPDATE `product_price_book_entries` |
| `price_book_entry.delete` | DELETE `product_price_book_entries` |
| `stock.update` | UPDATE `warehouse_inventory` |
| `branch.update` | INSERT hoặc UPDATE `branches` |
| `branch.delete` | Soft-delete `branches` |

---

### 11.4 `webhook_delivery_logs` — Lịch sử gửi webhook

```sql
CREATE TABLE webhook_delivery_logs (
    id              CHAR(36)     PRIMARY KEY,
    subscription_id CHAR(36)     NOT NULL,
    event_id        CHAR(36)     NOT NULL  COMMENT 'UUID duy nhất cho mỗi sự kiện',
    event_type      VARCHAR(100) NOT NULL,
    payload         JSON         NOT NULL  COMMENT 'Payload đã gửi (theo format api_report_v2.md)',
    status          ENUM('pending','success','failed') NOT NULL DEFAULT 'pending',
    http_status     SMALLINT     NULL      COMMENT 'HTTP response code từ endpoint nhận',
    response_body   TEXT         NULL,
    attempts        TINYINT      NOT NULL DEFAULT 0,
    next_retry_at   DATETIME     NULL,
    last_attempt_at DATETIME     NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subscription_id) REFERENCES webhook_subscriptions(id),
    INDEX idx_subscription (subscription_id),
    INDEX idx_status       (status),
    INDEX idx_next_retry   (next_retry_at)
);
```

---

### 11.5 `price_books` — Bảng giá API (đơn giản hóa cho tích hợp ngoài)

> **Lưu ý:** Khác với `price_lists` (nội bộ ERP có date range, min quantity). `price_books` là cấu trúc đơn giản hóa phục vụ API — tương đương với KiotViet pricebooks.

```sql
CREATE TABLE price_books (
    id          CHAR(36)     PRIMARY KEY,
    name        VARCHAR(255) NOT NULL,
    description VARCHAR(500) NULL,
    is_default  TINYINT(1)   NOT NULL DEFAULT 0  COMMENT '1 = Bảng giá gốc (base price)',
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    deleted_at  DATETIME     NULL,
    created_by  CHAR(36)     NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by  CHAR(36)     NULL,
    updated_at  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_updated_at (updated_at)
);
```

**Seed data:**
```sql
INSERT INTO price_books (id, name, is_default) VALUES
(UUID(), 'Giá gốc',  1),  -- tương đương KiotViet priceBookId = 1000000
(UUID(), 'Giá lẻ',   0),
(UUID(), 'Giá buôn', 0);
```

---

### 11.6 `product_price_book_entries` — Giá sản phẩm theo bảng giá API

```sql
CREATE TABLE product_price_book_entries (
    id            CHAR(36)      PRIMARY KEY,
    product_id    CHAR(36)      NOT NULL,
    price_book_id CHAR(36)      NOT NULL,
    price         DECIMAL(18,4) NOT NULL,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_product_pricebook (product_id, price_book_id),
    FOREIGN KEY (product_id)    REFERENCES products(id),
    FOREIGN KEY (price_book_id) REFERENCES price_books(id),
    INDEX idx_product    (product_id),
    INDEX idx_updated_at (updated_at)
);
```

---

### 11.7 `sync_states` — Trạng thái Delta Sync

> Lưu `server_time` trả về sau mỗi lần sync để dùng làm `modified_after` cho lần tiếp theo.

```sql
CREATE TABLE sync_states (
    id                 CHAR(36)     PRIMARY KEY,
    entity_type        VARCHAR(100) NOT NULL UNIQUE  COMMENT 'products, product_categories, branches, ...',
    last_modified_from DATETIME     NULL              COMMENT 'Dùng làm ?modified_after cho lần sync tiếp',
    last_full_sync_at  DATETIME     NULL,
    record_count       INT          NULL              COMMENT 'Số record đã sync lần cuối',
    updated_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

**Seed data:**
```sql
INSERT INTO sync_states (id, entity_type) VALUES
(UUID(), 'products'),
(UUID(), 'product_categories'),
(UUID(), 'branches'),
(UUID(), 'price_books'),
(UUID(), 'warehouse_inventory');
```

---

### 11.8 `external_id_mappings` — Ánh xạ ID ngoài ↔ ID trong

> Dùng khi chạy đồng bộ 2 chiều với hệ thống ngoài (KiotViet, marketplace...). Mỗi entity nội bộ có thể map với nhiều hệ thống ngoài.

```sql
CREATE TABLE external_id_mappings (
    id              CHAR(36)     PRIMARY KEY,
    entity_type     VARCHAR(100) NOT NULL  COMMENT 'product, product_category, branch, price_book',
    internal_id     CHAR(36)     NOT NULL  COMMENT 'UUID trong TS Portal',
    external_system VARCHAR(100) NOT NULL  COMMENT 'kiotviet, sendo, tiktok, ...',
    external_id     VARCHAR(100) NOT NULL  COMMENT 'ID/mã trong hệ thống ngoài',
    synced_at       DATETIME     NULL,
    UNIQUE KEY uq_mapping (entity_type, internal_id, external_system),
    INDEX idx_external (external_system, entity_type, external_id)
);
```

---

## 12. SƠ ĐỒ QUAN HỆ

```
partners ──────────────────────────────────────────────────────┐
  ├──(customer_id)── sales_invoices ─────────────────────────  │
  │                    ├── sales_invoice_lines ── products       │
  │                    ├── customer_receipts                     │
  │                    └── customer_receivables                  │
  │                                                             │
  ├──(supplier_id)── purchase_invoices ──────────────────────  │
  │                    ├── purchase_invoice_lines ── products    │
  │                    └── supplier_payables                     │
  │                                                             │
  └──(partner_id)─── cash_receipts / cash_payments             │
                                                                │
branches ──(branch_id)── [tất cả bảng giao dịch] ─────────────┘
  └── warehouses ── warehouse_inventory ── products
                                          ├── product_categories (parent_id self-ref)
                                          ├── product_unit_conversions ── units_of_measure
                                          ├── product_variants
                                          └── product_price_book_entries ── price_books

api_clients ── api_tokens
           └── webhook_subscriptions ── webhook_delivery_logs

external_id_mappings ── [products, product_categories, branches, price_books]
sync_states ── [standalone, theo entity_type]
```

---

## 13. INDEX & HIỆU NĂNG

### Chiến lược index

| Cột | Lý do |
|-----|-------|
| `document_date` trên bảng giao dịch | Lọc theo ngày |
| `customer_id`, `supplier_id` | Công nợ, lịch sử giao dịch |
| `branch_id` + `document_date` | Composite — chi nhánh + kỳ |
| `product_id` trên `*_lines` | Join lịch sử mua/bán/tồn |
| `status` | Lọc theo trạng thái |
| **`updated_at` trên bảng expose API** | **`?modified_after` delta sync — BẮT BUỘC** |
| `due_date` trên công nợ | Cảnh báo quá hạn |
| `expires_at` trên `api_tokens` | Dọn token hết hạn |
| `status` + `next_retry_at` trên `webhook_delivery_logs` | Queue retry |

---

## 14. DỮ LIỆU MỒI (SEED DATA)

```sql
-- Users
INSERT INTO users (id, username, password_hash, full_name, is_system_admin)
VALUES (UUID(), 'admin', '<bcrypt_hash>', 'System Administrator', 1);

-- Units
INSERT INTO units_of_measure (id, name) VALUES
(UUID(),'Cái'),(UUID(),'Chiếc'),(UUID(),'Hộp'),
(UUID(),'Thùng'),(UUID(),'Kg'),(UUID(),'Lít'),
(UUID(),'Bộ'),(UUID(),'Cuộn'),(UUID(),'Tờ');

-- Payment terms
INSERT INTO payment_terms (id, code, name, payment_due_days) VALUES
(UUID(),'CASH','Thanh toán ngay',0),(UUID(),'NET15','Chậm 15 ngày',15),
(UUID(),'NET30','Chậm 30 ngày',30),(UUID(),'NET60','Chậm 60 ngày',60);

-- Currencies
INSERT INTO currencies (code, name, symbol, exchange_rate, is_default) VALUES
('VND','Việt Nam Đồng','₫',1.000000,1),
('USD','US Dollar','$',25400.000000,0);

-- Roles
INSERT INTO roles (id, code, name, is_system) VALUES
(UUID(),'SYSTEM_ADMIN','Quản trị hệ thống',1),
(UUID(),'ACCOUNTANT','Kế toán viên',1),
(UUID(),'WAREHOUSE_STAFF','Thủ kho',1),
(UUID(),'SALES_STAFF','Nhân viên bán hàng',1),
(UUID(),'PURCHASE_STAFF','Nhân viên mua hàng',1),
(UUID(),'BRANCH_MANAGER','Quản lý chi nhánh',1),
(UUID(),'VIEWER','Xem báo cáo',1);

-- Price books (API)
INSERT INTO price_books (id, name, is_default) VALUES
(UUID(),'Giá gốc',1),(UUID(),'Giá lẻ',0),(UUID(),'Giá buôn',0);

-- Sync states
INSERT INTO sync_states (id, entity_type) VALUES
(UUID(),'products'),(UUID(),'product_categories'),
(UUID(),'branches'),(UUID(),'price_books'),(UUID(),'warehouse_inventory');
```

---

## 15. THAY ĐỔI SO VỚI V2

### 15.1 Bảng mới thêm (8 bảng — module API & Integration)

| Bảng | Module | Mục đích |
|------|--------|---------|
| `api_clients` | API | OAuth2 client đăng ký |
| `api_tokens` | API | Bearer token active |
| `webhook_subscriptions` | API | URL nhận webhook event |
| `webhook_delivery_logs` | API | Lịch sử gửi + retry |
| `price_books` | API | Bảng giá đơn giản cho API |
| `product_price_book_entries` | API | Giá SP theo bảng giá API |
| `sync_states` | System | Trạng thái delta sync |
| `external_id_mappings` | System | Map ID ngoài ↔ ID trong |

### 15.2 Bảng cập nhật (4 bảng)

| Bảng | Thêm column | Lý do |
|------|-------------|-------|
| `branches` | `sync_status`, `deleted_at`, `INDEX idx_updated_at` | Delta sync API |
| `product_categories` | `sync_status`, `deleted_at`, `INDEX idx_updated_at` | Delta sync API |
| `products` | `full_name`, `slug`, `base_price`, `master_product_id`, `sync_status`, `deleted_at`, `INDEX idx_barcode`, `INDEX idx_updated_at` | API response + delta sync |
| `warehouse_inventory` | `reserved`, `actual_reserved`, `min_quantity`, `max_quantity`, `updated_at`, `INDEX idx_updated_at` | Webhook stock.update |

### 15.3 Quy ước mới

- `sync_status` thay thế `update_kiotviet` — giá trị: `local` / `synced` / `removed`
- `deleted_at` bổ sung cạnh `is_active` — phục vụ `removed_ids[]` trong delta sync response
- Mọi bảng expose qua API phải có `INDEX idx_updated_at (updated_at)`

---

## PHỤ LỤC: TỔNG SỐ BẢNG

| Module | Số bảng v2 | Số bảng v3 |
|--------|:----------:|:----------:|
| Danh mục dùng chung | 7 | 7 |
| Kế toán | 6 | 6 |
| Kho hàng | 12 | 12 |
| Bán hàng | 8 | 8 |
| Mua hàng | 7 | 7 |
| Quỹ | 4 | 4 |
| Người dùng & Phân quyền | 6 | 6 |
| Nhật ký & Cấu hình | 3 | 3 |
| **API & Integration (mới)** | **0** | **8** |
| **Tổng cộng** | **53** | **61** |

---

*TS Portal Database Report v3.0 — Cập nhật từ v2: bổ sung module API & Integration (8 bảng mới, 4 bảng cập nhật). Tham khảo: api_report_v2.md, MISA Thiết Bị 2023.*
