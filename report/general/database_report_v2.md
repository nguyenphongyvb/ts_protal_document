# BÁO CÁO THIẾT KẾ CƠ SỞ DỮ LIỆU - TS PORTAL
**Phiên bản:** v2.0  
**Ngày lập:** 17/04/2026  
**Cập nhật từ v1:** Đổi tên bảng và field sang dạng đầy đủ, dễ đọc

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
11. [Sơ đồ quan hệ](#11-sơ-đồ-quan-hệ)
12. [Index & Hiệu năng](#12-index--hiệu-năng)
13. [Dữ liệu mồi (Seed Data)](#13-dữ-liệu-mồi-seed-data)
14. [Thay đổi so với v1](#14-thay-đổi-so-với-v1)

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
┌──────────────────────────────────────────────────────────────┐
│                       TS PORTAL DATABASE                      │
├─────────────┬────────────┬────────────┬──────────┬───────────┤
│  Shared     │ Accounting │ Inventory  │  Sales   │ Purchase  │
│  (Chung)    │ (Kế toán)  │ (Kho hàng) │ (Bán HH) │ (Mua HH)  │
├─────────────┴────────────┴────────────┴──────────┴───────────┤
│                 Fund (Quỹ tiền mặt / Ngân hàng)               │
├──────────────────────────────────────────────────────────────┤
│              User & Permission / Audit Log                    │
└──────────────────────────────────────────────────────────────┘
```

### 1.3 Quy tắc đặt tên bảng (v2)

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

---

## 2. QUY ƯỚC THIẾT KẾ

### 2.1 Khóa chính

- Tất cả bảng chính dùng `id CHAR(36)` kiểu UUID v4
- Bảng pivot (quan hệ nhiều-nhiều) dùng composite PRIMARY KEY

### 2.2 Cột audit bắt buộc trên mọi bảng chính

```sql
created_by   CHAR(36)    NOT NULL,          -- ID người tạo
created_at   DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
updated_by   CHAR(36)    NULL,              -- ID người sửa lần cuối
updated_at   DATETIME    NULL ON UPDATE CURRENT_TIMESTAMP,
is_active    TINYINT(1)  NOT NULL DEFAULT 1 -- 1=Đang dùng, 0=Đã ẩn (soft delete)
```

> **Lý do đổi `is_inactive` → `is_active`:** Giá trị DEFAULT 1 (active) tự nhiên hơn, câu query `WHERE is_active = 1` dễ đọc hơn `WHERE is_inactive = 0`.

### 2.3 Cột đa chi nhánh

Mọi bảng giao dịch có thêm:
```sql
branch_id    CHAR(36)    NOT NULL    -- FK → branches.id
```

### 2.4 Kiểu dữ liệu chuẩn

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

### 2.5 Quy tắc đặt tên field (v2)

| v1 (cũ) | v2 (mới) | Lý do |
|---------|---------|-------|
| `ref_no` | `document_number` | Rõ nghĩa hơn |
| `ref_date` | `document_date` | Rõ nghĩa hơn |
| `ref_type` | `document_type` | Rõ nghĩa hơn |
| `source_ref_id` | `source_document_id` | Nhất quán |
| `source_ref_type` | `source_document_type` | Nhất quán |
| `qty` | `quantity` | Không viết tắt |
| `sub_total` | `subtotal` | Gọn hơn, chuẩn hơn |
| `paid_amount` | `amount_paid` | Nhất quán với `amount_*` |
| `remaining_amount` | `amount_remaining` | Nhất quán |
| `is_inactive` | `is_active` | Logic thuận (DEFAULT 1) |
| `modified_by` | `updated_by` | Phổ biến hơn |
| `modified_at` | `updated_at` | Phổ biến hơn |
| `object_id` | `partner_id` | Rõ đối tượng |
| `object_type` | `partner_type` | Rõ đối tượng |
| `cogs_amount` | `cost_of_goods_amount` | Không viết tắt |
| `is_follow_serial` | `track_serial_number` | Động từ rõ hơn |
| `is_follow_lot` | `track_lot_number` | Động từ rõ hơn |
| `qty_on_hand` | `quantity_on_hand` | Không viết tắt |
| `avg_cost_price` | `average_cost_price` | Không viết tắt |
| `convert_rate` | `conversion_rate` | Đủ nghĩa |
| `min_qty` | `minimum_quantity` | Không viết tắt |
| `doc_type` | `document_type` | Không viết tắt |
| `current_no` | `current_number` | Không viết tắt |
| `year_reset` | `reset_yearly` | Rõ nghĩa hơn |

---

## 3. DANH MỤC DÙNG CHUNG

### 3.1 `branches` — Chi nhánh

```sql
CREATE TABLE branches (
    id              CHAR(36)     PRIMARY KEY,
    code            VARCHAR(20)  NOT NULL UNIQUE,
    name            VARCHAR(255) NOT NULL,
    address         VARCHAR(500) NULL,
    phone           VARCHAR(50)  NULL,
    email           VARCHAR(100) NULL,
    tax_code        VARCHAR(20)  NULL       COMMENT 'Mã số thuế chi nhánh',
    is_default      TINYINT(1)   NOT NULL DEFAULT 0,
    sort_order      INT          NOT NULL DEFAULT 0,
    -- audit
    created_by      CHAR(36)     NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by      CHAR(36)     NULL,
    updated_at      DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active       TINYINT(1)   NOT NULL DEFAULT 1
);
```

---

### 3.2 `partners` — Đối tượng kế toán (Khách hàng / Nhà cung cấp / Nhân viên)

> Đổi tên từ `account_objects` → `partners` cho ngắn gọn và phổ biến hơn trong các hệ thống ERP quốc tế.

```sql
CREATE TABLE partners (
    id                   CHAR(36)      PRIMARY KEY,
    code                 VARCHAR(25)   NOT NULL,
    name                 VARCHAR(255)  NOT NULL,
    partner_type         TINYINT       NOT NULL  COMMENT '1=Khách hàng, 2=Nhà cung cấp, 3=Nhân viên, 4=Khác',
    tax_code             VARCHAR(20)   NULL,
    -- Địa chỉ
    address              VARCHAR(500)  NULL,
    province             VARCHAR(100)  NULL,
    district             VARCHAR(100)  NULL,
    ward                 VARCHAR(100)  NULL,
    -- Liên hệ
    phone                VARCHAR(50)   NULL,
    mobile               VARCHAR(50)   NULL,
    email                VARCHAR(100)  NULL,
    contact_name         VARCHAR(255)  NULL,
    contact_phone        VARCHAR(50)   NULL,
    -- Ngân hàng
    bank_account_number  VARCHAR(50)   NULL,
    bank_name            VARCHAR(255)  NULL,
    bank_branch_name     VARCHAR(255)  NULL,
    -- Công nợ
    payment_due_days     INT           NOT NULL DEFAULT 0   COMMENT 'Số ngày được nợ',
    credit_limit         DECIMAL(18,4) NOT NULL DEFAULT 0   COMMENT 'Hạn mức tín dụng',
    opening_debit        DECIMAL(18,4) NOT NULL DEFAULT 0   COMMENT 'Dư nợ đầu kỳ',
    opening_credit       DECIMAL(18,4) NOT NULL DEFAULT 0   COMMENT 'Dư có đầu kỳ',
    -- Phân nhóm
    group_id             CHAR(36)      NULL,
    branch_id            CHAR(36)      NOT NULL,
    -- audit
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active            TINYINT(1)    NOT NULL DEFAULT 1,
    INDEX idx_code        (code),
    INDEX idx_type        (partner_type),
    INDEX idx_branch      (branch_id)
);
```

---

### 3.3 `partner_groups` — Nhóm đối tượng

```sql
CREATE TABLE partner_groups (
    id           CHAR(36)     PRIMARY KEY,
    code         VARCHAR(20)  NOT NULL UNIQUE,
    name         VARCHAR(255) NOT NULL,
    partner_type TINYINT      NOT NULL  COMMENT '1=KH, 2=NCC, 3=NV',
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

### 3.5 `bank_accounts` — Tài khoản ngân hàng của công ty

```sql
CREATE TABLE bank_accounts (
    id              CHAR(36)      PRIMARY KEY,
    account_number  VARCHAR(50)   NOT NULL,
    account_holder  VARCHAR(255)  NOT NULL,
    bank_id         CHAR(36)      NOT NULL,
    bank_branch_name VARCHAR(255) NULL,
    currency_code   CHAR(3)       NOT NULL DEFAULT 'VND',
    opening_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id       CHAR(36)      NOT NULL,
    is_default      TINYINT(1)    NOT NULL DEFAULT 0,
    description     TEXT          NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active       TINYINT(1)    NOT NULL DEFAULT 1,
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
    payment_due_days INT          NOT NULL DEFAULT 0  COMMENT 'Số ngày đến hạn',
    description      TEXT         NULL,
    is_active        TINYINT(1)   NOT NULL DEFAULT 1
);
```

---

### 3.7 `currencies` — Tiền tệ

```sql
CREATE TABLE currencies (
    code          CHAR(3)       PRIMARY KEY  COMMENT 'VND, USD, EUR...',
    name          VARCHAR(100)  NOT NULL,
    symbol        VARCHAR(10)   NULL,
    exchange_rate DECIMAL(18,6) NOT NULL DEFAULT 1  COMMENT 'Tỷ giá so với VND',
    is_default    TINYINT(1)    NOT NULL DEFAULT 0,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1
);
```

---

## 4. KẾ TOÁN (ACCOUNTING)

### 4.1 `accounting_accounts` — Hệ thống tài khoản kế toán

```sql
CREATE TABLE accounting_accounts (
    id                    CHAR(36)     PRIMARY KEY,
    account_number        VARCHAR(20)  NOT NULL UNIQUE  COMMENT 'Số TK: 111, 131, 511...',
    account_name          VARCHAR(255) NOT NULL,
    parent_account_number VARCHAR(20)  NULL             COMMENT 'Số TK cha',
    account_type          TINYINT      NOT NULL          COMMENT '1=Tài sản, 2=Nợ phải trả, 3=Vốn CSH, 4=Doanh thu, 5=Chi phí',
    is_detail_account     TINYINT(1)   NOT NULL DEFAULT 1  COMMENT '1=TK chi tiết, 0=TK tổng hợp',
    is_foreign_currency   TINYINT(1)   NOT NULL DEFAULT 0,
    description           TEXT         NULL,
    created_by            CHAR(36)     NOT NULL,
    created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active             TINYINT(1)   NOT NULL DEFAULT 1,
    INDEX idx_parent (parent_account_number)
);
```

**Tài khoản mẫu:**

| Số TK | Tên tài khoản | Loại |
|-------|---------------|------|
| 111 | Tiền mặt | Tài sản |
| 112 | Tiền gửi ngân hàng | Tài sản |
| 131 | Phải thu khách hàng | Tài sản |
| 156 | Hàng hóa | Tài sản |
| 331 | Phải trả nhà cung cấp | Nợ phải trả |
| 511 | Doanh thu bán hàng | Doanh thu |
| 632 | Giá vốn hàng bán | Chi phí |
| 641 | Chi phí bán hàng | Chi phí |
| 642 | Chi phí quản lý doanh nghiệp | Chi phí |

---

### 4.2 `journal_vouchers` — Chứng từ kế toán

```sql
CREATE TABLE journal_vouchers (
    id                   CHAR(36)      PRIMARY KEY,
    document_type        VARCHAR(20)   NOT NULL  COMMENT 'GL=Bút toán chung, CA=Thu/Chi, BA=Ngân hàng',
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    posting_date         DATE          NOT NULL  COMMENT 'Ngày hạch toán',
    description          VARCHAR(500)  NULL,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    currency_code        CHAR(3)       NOT NULL DEFAULT 'VND',
    exchange_rate        DECIMAL(18,6) NOT NULL DEFAULT 1,
    status               TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Chưa duyệt, 2=Đã duyệt, 3=Hủy',
    source_document_id   CHAR(36)      NULL  COMMENT 'ID chứng từ gốc (hóa đơn, phiếu xuất...)',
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

### 4.3 `journal_entries` — Chi tiết bút toán (dòng Nợ / Có)

> Đổi tên từ `ac_voucher_details` → `journal_entries` cho đúng thuật ngữ kế toán quốc tế.

```sql
CREATE TABLE journal_entries (
    id                       CHAR(36)      PRIMARY KEY,
    voucher_id               CHAR(36)      NOT NULL,
    line_number              INT           NOT NULL DEFAULT 1,
    account_number           VARCHAR(20)   NOT NULL  COMMENT 'Tài khoản hạch toán',
    corresponding_account    VARCHAR(20)   NULL      COMMENT 'Tài khoản đối ứng',
    debit_amount             DECIMAL(18,4) NOT NULL DEFAULT 0,
    credit_amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    partner_id               CHAR(36)      NULL      COMMENT 'Đối tượng KT (KH/NCC/NV)',
    description              VARCHAR(500)  NULL,
    FOREIGN KEY (voucher_id) REFERENCES journal_vouchers(id) ON DELETE CASCADE,
    INDEX idx_voucher (voucher_id),
    INDEX idx_account (account_number)
);
```

---

### 4.4 `general_ledger` — Sổ cái

```sql
CREATE TABLE general_ledger (
    id                CHAR(36)      PRIMARY KEY,
    fiscal_year       SMALLINT      NOT NULL,
    fiscal_period     TINYINT       NOT NULL  COMMENT 'Tháng 1-12',
    account_number    VARCHAR(20)   NOT NULL,
    partner_id        CHAR(36)      NULL,
    opening_debit     DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Dư nợ đầu kỳ',
    opening_credit    DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Dư có đầu kỳ',
    period_debit      DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Phát sinh Nợ trong kỳ',
    period_credit     DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Phát sinh Có trong kỳ',
    closing_debit     DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Dư nợ cuối kỳ',
    closing_credit    DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Dư có cuối kỳ',
    branch_id         CHAR(36)      NOT NULL,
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

### 4.6 `accounting_event_mappings` — Cấu hình nghiệp vụ → Tài khoản Nợ/Có

```sql
CREATE TABLE accounting_event_mappings (
    id              CHAR(36)     PRIMARY KEY,
    event_code      VARCHAR(50)  NOT NULL UNIQUE  COMMENT 'Mã nghiệp vụ: SALE_CASH, PURCHASE_CREDIT...',
    description     VARCHAR(255) NOT NULL,
    debit_account   VARCHAR(20)  NOT NULL  COMMENT 'Tài khoản Nợ',
    credit_account  VARCHAR(20)  NOT NULL  COMMENT 'Tài khoản Có',
    is_active       TINYINT(1)   NOT NULL DEFAULT 1
);
```

**Dữ liệu cấu hình:**

| event_code | Mô tả | Tài khoản Nợ | Tài khoản Có |
|-----------|-------|:---:|:---:|
| SALE_CASH | Bán hàng thu tiền mặt | 111 | 511 |
| SALE_BANK | Bán hàng thu qua ngân hàng | 112 | 511 |
| SALE_CREDIT | Bán hàng ghi nợ khách hàng | 131 | 511 |
| SALE_COST_OF_GOODS | Xuất kho ghi nhận giá vốn | 632 | 156 |
| SALE_RETURN | Khách trả hàng | 511 | 131 |
| PURCHASE_CASH | Mua hàng trả tiền mặt | 156 | 111 |
| PURCHASE_BANK | Mua hàng chuyển khoản | 156 | 112 |
| PURCHASE_CREDIT | Mua hàng ghi nợ NCC | 156 | 331 |
| PURCHASE_RETURN | Trả hàng cho NCC | 331 | 156 |
| CUSTOMER_PAYMENT | Thu tiền từ khách hàng | 111 | 131 |
| SUPPLIER_PAYMENT | Thanh toán cho NCC | 331 | 111 |

---

## 5. KHO HÀNG (INVENTORY)

### 5.1 `product_categories` — Nhóm hàng hóa

```sql
CREATE TABLE product_categories (
    id          CHAR(36)     PRIMARY KEY,
    code        VARCHAR(20)  NOT NULL UNIQUE,
    name        VARCHAR(255) NOT NULL,
    parent_id   CHAR(36)     NULL      COMMENT 'Nhóm cha — hỗ trợ cây phân cấp',
    level       TINYINT      NOT NULL DEFAULT 1,
    description TEXT         NULL,
    created_by  CHAR(36)     NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    INDEX idx_parent (parent_id)
);
```

---

### 5.2 `products` — Danh mục hàng hóa

> Đổi từ `in_items` → `products` — ngắn gọn, phổ biến, dễ hiểu.

```sql
CREATE TABLE products (
    id                    CHAR(36)      PRIMARY KEY,
    code                  VARCHAR(25)   NOT NULL UNIQUE,
    name                  VARCHAR(255)  NOT NULL,
    product_type          TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Hàng hóa, 2=Nguyên vật liệu, 3=Thành phẩm, 4=Dịch vụ',
    category_id           CHAR(36)      NULL,
    base_unit_id          CHAR(36)      NOT NULL  COMMENT 'Đơn vị tính chính',
    description           TEXT          NULL,
    barcode               VARCHAR(100)  NULL,
    -- Giá mặc định
    default_purchase_price DECIMAL(18,4) NOT NULL DEFAULT 0,
    retail_price           DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Giá bán lẻ',
    wholesale_price        DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Giá bán buôn',
    -- Tồn kho
    minimum_stock_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    maximum_stock_quantity DECIMAL(18,4) NOT NULL DEFAULT 0,
    -- Cấu hình theo dõi
    track_serial_number    TINYINT(1)    NOT NULL DEFAULT 0,
    track_lot_number       TINYINT(1)    NOT NULL DEFAULT 0,
    has_variants           TINYINT(1)    NOT NULL DEFAULT 0  COMMENT 'Có biến thể (màu, size...)',
    -- Tài khoản kế toán liên kết
    inventory_account      VARCHAR(20)   NULL DEFAULT '156',
    cost_of_goods_account  VARCHAR(20)   NULL DEFAULT '632',
    revenue_account        VARCHAR(20)   NULL DEFAULT '511',
    -- audit
    branch_id             CHAR(36)      NOT NULL,
    created_by            CHAR(36)      NOT NULL,
    created_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by            CHAR(36)      NULL,
    updated_at            DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active             TINYINT(1)    NOT NULL DEFAULT 1,
    FOREIGN KEY (category_id) REFERENCES product_categories(id),
    INDEX idx_code     (code),
    INDEX idx_category (category_id)
);
```

---

### 5.3 `units_of_measure` — Đơn vị tính

> Đổi từ `in_units` → `units_of_measure` — đúng thuật ngữ ERP.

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

> Đổi từ `in_item_unit_converts` → `product_unit_conversions`.

```sql
CREATE TABLE product_unit_conversions (
    id               CHAR(36)      PRIMARY KEY,
    product_id       CHAR(36)      NOT NULL,
    unit_id          CHAR(36)      NOT NULL,
    conversion_rate  DECIMAL(18,6) NOT NULL  COMMENT 'Số lượng đơn vị chính / 1 đơn vị này. VD: 1 thùng = 24 cái → 24',
    sale_price       DECIMAL(18,4) NOT NULL DEFAULT 0,
    purchase_price   DECIMAL(18,4) NOT NULL DEFAULT 0,
    is_default       TINYINT(1)    NOT NULL DEFAULT 0,
    sort_order       INT           NOT NULL DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id)    REFERENCES units_of_measure(id),
    UNIQUE KEY uk_product_unit (product_id, unit_id),
    INDEX idx_product (product_id)
);
```

---

### 5.5 `product_variants` — Biến thể sản phẩm (màu sắc, kích cỡ...)

```sql
CREATE TABLE product_variants (
    id            CHAR(36)      PRIMARY KEY,
    product_id    CHAR(36)      NOT NULL,
    sku           VARCHAR(50)   NULL       COMMENT 'Mã SKU riêng của biến thể',
    attribute1_name  VARCHAR(50)  NULL     COMMENT 'VD: Màu sắc',
    attribute1_value VARCHAR(100) NULL     COMMENT 'VD: Đỏ',
    attribute2_name  VARCHAR(50)  NULL     COMMENT 'VD: Kích cỡ',
    attribute2_value VARCHAR(100) NULL     COMMENT 'VD: XL',
    attribute3_name  VARCHAR(50)  NULL,
    attribute3_value VARCHAR(100) NULL,
    sale_price    DECIMAL(18,4) NOT NULL DEFAULT 0,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product (product_id)
);
```

---

### 5.6 `warehouses` — Kho hàng

> Đổi từ `in_stocks` → `warehouses` — rõ nghĩa hơn.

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

### 5.7 `warehouse_inventory` — Tồn kho theo kho

> Đổi từ `in_stock_balances` → `warehouse_inventory`.

```sql
CREATE TABLE warehouse_inventory (
    id                  CHAR(36)      PRIMARY KEY,
    product_id          CHAR(36)      NOT NULL,
    variant_id          CHAR(36)      NULL,
    warehouse_id        CHAR(36)      NOT NULL,
    unit_id             CHAR(36)      NOT NULL,
    quantity_on_hand    DECIMAL(18,4) NOT NULL DEFAULT 0,
    average_cost_price  DECIMAL(18,4) NOT NULL DEFAULT 0,
    last_updated        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_product_warehouse (product_id, warehouse_id, unit_id, variant_id),
    INDEX idx_product   (product_id),
    INDEX idx_warehouse (warehouse_id)
);
```

---

### 5.8 `stock_receipts` — Phiếu nhập kho

> Đổi từ `in_inwards` → `stock_receipts`.

```sql
CREATE TABLE stock_receipts (
    id                   CHAR(36)      PRIMARY KEY,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    receipt_type         TINYINT       NOT NULL  COMMENT '1=Mua hàng, 2=Trả hàng bán, 3=Chuyển kho đến, 4=Điều chỉnh tăng, 5=Sản xuất',
    warehouse_id         CHAR(36)      NOT NULL,
    source_document_id   CHAR(36)      NULL      COMMENT 'ID hóa đơn mua / phiếu bán trả',
    source_document_type VARCHAR(20)   NULL,
    supplier_id          CHAR(36)      NULL,
    description          TEXT          NULL,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    status               TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Nháp, 2=Đã nhập, 3=Hủy',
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

### 5.9 `stock_receipt_lines` — Chi tiết phiếu nhập kho

> Đổi từ `in_inward_details` → `stock_receipt_lines`.

```sql
CREATE TABLE stock_receipt_lines (
    id              CHAR(36)      PRIMARY KEY,
    receipt_id      CHAR(36)      NOT NULL,
    line_number     INT           NOT NULL DEFAULT 1,
    product_id      CHAR(36)      NOT NULL,
    variant_id      CHAR(36)      NULL,
    unit_id         CHAR(36)      NOT NULL,
    quantity        DECIMAL(18,4) NOT NULL,
    unit_price      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    lot_number      VARCHAR(50)   NULL,
    serial_number   VARCHAR(100)  NULL,
    expiry_date     DATE          NULL,
    description     VARCHAR(500)  NULL,
    FOREIGN KEY (receipt_id) REFERENCES stock_receipts(id) ON DELETE CASCADE,
    INDEX idx_receipt (receipt_id),
    INDEX idx_product (product_id)
);
```

---

### 5.10 `stock_issues` — Phiếu xuất kho

> Đổi từ `in_outwards` → `stock_issues`.

```sql
CREATE TABLE stock_issues (
    id                   CHAR(36)      PRIMARY KEY,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    issue_type           TINYINT       NOT NULL  COMMENT '1=Bán hàng, 2=Trả hàng mua, 3=Chuyển kho đi, 4=Điều chỉnh giảm, 5=Xuất hủy',
    warehouse_id         CHAR(36)      NOT NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL,
    customer_id          CHAR(36)      NULL,
    description          TEXT          NULL,
    total_quantity       DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    status               TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Nháp, 2=Đã xuất, 3=Hủy',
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

### 5.11 `stock_issue_lines` — Chi tiết phiếu xuất kho

```sql
CREATE TABLE stock_issue_lines (
    id                    CHAR(36)      PRIMARY KEY,
    issue_id              CHAR(36)      NOT NULL,
    line_number           INT           NOT NULL DEFAULT 1,
    product_id            CHAR(36)      NOT NULL,
    variant_id            CHAR(36)      NULL,
    unit_id               CHAR(36)      NOT NULL,
    quantity              DECIMAL(18,4) NOT NULL,
    sale_price            DECIMAL(18,4) NOT NULL DEFAULT 0,
    cost_price            DECIMAL(18,4) NOT NULL DEFAULT 0   COMMENT 'Giá vốn tại thời điểm xuất',
    sale_amount           DECIMAL(18,4) NOT NULL DEFAULT 0,
    cost_of_goods_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    lot_number            VARCHAR(50)   NULL,
    serial_number         VARCHAR(100)  NULL,
    description           VARCHAR(500)  NULL,
    FOREIGN KEY (issue_id) REFERENCES stock_issues(id) ON DELETE CASCADE,
    INDEX idx_issue   (issue_id),
    INDEX idx_product (product_id)
);
```

---

### 5.12 `stock_transfers` — Phiếu chuyển kho

```sql
CREATE TABLE stock_transfers (
    id               CHAR(36)      PRIMARY KEY,
    document_number  VARCHAR(50)   NOT NULL,
    document_date    DATE          NOT NULL,
    from_warehouse_id CHAR(36)     NOT NULL  COMMENT 'Kho xuất',
    to_warehouse_id  CHAR(36)      NOT NULL  COMMENT 'Kho nhập',
    description      TEXT          NULL,
    status           TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Nháp, 2=Hoàn thành, 3=Hủy',
    branch_id        CHAR(36)      NOT NULL,
    created_by       CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (to_warehouse_id)   REFERENCES warehouses(id)
);
```

---

### 5.13 `price_lists` — Sổ giá bán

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

### 5.14 `price_list_items` — Chi tiết bảng giá

> Đổi từ `in_price_list_details` → `price_list_items`.

```sql
CREATE TABLE price_list_items (
    id               CHAR(36)      PRIMARY KEY,
    price_list_id    CHAR(36)      NOT NULL,
    product_id       CHAR(36)      NOT NULL,
    unit_id          CHAR(36)      NOT NULL,
    sale_price       DECIMAL(18,4) NOT NULL DEFAULT 0,
    minimum_quantity DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Số lượng tối thiểu để áp giá này',
    FOREIGN KEY (price_list_id) REFERENCES price_lists(id) ON DELETE CASCADE,
    UNIQUE KEY uk_pricelist_product_unit (price_list_id, product_id, unit_id),
    INDEX idx_product (product_id)
);
```

---

## 6. BÁN HÀNG (SALES)

### 6.1 `sales_orders` — Đơn đặt hàng từ khách

```sql
CREATE TABLE sales_orders (
    id               CHAR(36)      PRIMARY KEY,
    document_number  VARCHAR(50)   NOT NULL,
    document_date    DATE          NOT NULL,
    customer_id      CHAR(36)      NOT NULL,
    salesperson_id   CHAR(36)      NULL,
    warehouse_id     CHAR(36)      NULL,
    payment_term_id  CHAR(36)      NULL,
    expected_delivery_date DATE    NULL,
    delivery_address VARCHAR(500)  NULL,
    description      TEXT          NULL,
    subtotal         DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount       DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
    status           TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Mới, 2=Xác nhận, 3=Đang giao, 4=Hoàn thành, 5=Hủy',
    branch_id        CHAR(36)      NOT NULL,
    created_by       CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by       CHAR(36)      NULL,
    updated_at       DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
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
    id                CHAR(36)      PRIMARY KEY,
    order_id          CHAR(36)      NOT NULL,
    line_number       INT           NOT NULL DEFAULT 1,
    product_id        CHAR(36)      NOT NULL,
    variant_id        CHAR(36)      NULL,
    unit_id           CHAR(36)      NOT NULL,
    quantity          DECIMAL(18,4) NOT NULL,
    unit_price        DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_rate     DECIMAL(10,6) NOT NULL DEFAULT 0  COMMENT 'Tỷ lệ chiết khấu %',
    discount_amount   DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate          DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount        DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    quantity_delivered DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Số lượng đã giao',
    description       VARCHAR(500)  NULL,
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
    vat_invoice_number VARCHAR(50)   NULL  COMMENT 'Số hóa đơn GTGT',
    vat_invoice_date   DATE          NULL,
    vat_invoice_series VARCHAR(20)   NULL  COMMENT 'Ký hiệu mẫu số / ký hiệu HĐ',
    customer_id        CHAR(36)      NOT NULL,
    order_id           CHAR(36)      NULL,
    warehouse_id       CHAR(36)      NULL,
    salesperson_id     CHAR(36)      NULL,
    payment_term_id    CHAR(36)      NULL,
    payment_method     TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Tiền mặt, 2=Chuyển khoản, 3=Ghi nợ',
    due_date           DATE          NULL,
    -- Tổng tiền
    subtotal           DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount       DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid        DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining   DECIMAL(18,4) NOT NULL DEFAULT 0,
    -- Trạng thái
    status             TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Nháp, 2=Đã xuất, 3=Thanh toán một phần, 4=Đã thanh toán, 5=Hủy',
    is_posted          TINYINT(1)    NOT NULL DEFAULT 0  COMMENT 'Đã hạch toán kế toán',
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

### 6.4 `sales_invoice_lines` — Chi tiết hóa đơn bán hàng

```sql
CREATE TABLE sales_invoice_lines (
    id                    CHAR(36)      PRIMARY KEY,
    invoice_id            CHAR(36)      NOT NULL,
    line_number           INT           NOT NULL DEFAULT 1,
    product_id            CHAR(36)      NOT NULL,
    variant_id            CHAR(36)      NULL,
    unit_id               CHAR(36)      NOT NULL,
    quantity              DECIMAL(18,4) NOT NULL,
    unit_price            DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_rate         DECIMAL(10,6) NOT NULL DEFAULT 0,
    discount_amount       DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate              DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount                DECIMAL(18,4) NOT NULL DEFAULT 0,
    cost_price            DECIMAL(18,4) NOT NULL DEFAULT 0   COMMENT 'Giá vốn tại thời điểm xuất',
    cost_of_goods_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    description           VARCHAR(500)  NULL,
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
    invoice_id      CHAR(36)      NULL  COMMENT 'Hóa đơn gốc',
    customer_id     CHAR(36)      NOT NULL,
    warehouse_id    CHAR(36)      NOT NULL,
    return_method   TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Hoàn tiền, 2=Đổi hàng, 3=Trừ công nợ',
    total_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT       NOT NULL DEFAULT 1,
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

---

### 6.6 `customer_receivables` — Công nợ phải thu khách hàng

> Đổi từ `sa_customer_debts` → `customer_receivables` — đúng thuật ngữ kế toán.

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
    status           TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Chưa TT, 2=TT một phần, 3=Đã TT',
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

> Đổi từ `sa_payments` → `customer_receipts` để phân biệt rõ với phiếu chi.

```sql
CREATE TABLE customer_receipts (
    id              CHAR(36)      PRIMARY KEY,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    customer_id     CHAR(36)      NOT NULL,
    payment_method  TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Tiền mặt, 2=Ngân hàng, 3=Thẻ',
    amount          DECIMAL(18,4) NOT NULL,
    bank_account_id CHAR(36)      NULL,
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

---

### 6.8 `customer_receipt_allocations` — Phân bổ thanh toán vào từng hóa đơn

```sql
CREATE TABLE customer_receipt_allocations (
    id          CHAR(36)      PRIMARY KEY,
    receipt_id  CHAR(36)      NOT NULL,
    invoice_id  CHAR(36)      NOT NULL,
    amount      DECIMAL(18,4) NOT NULL,
    FOREIGN KEY (receipt_id) REFERENCES customer_receipts(id) ON DELETE CASCADE,
    FOREIGN KEY (invoice_id) REFERENCES sales_invoices(id),
    INDEX idx_receipt (receipt_id),
    INDEX idx_invoice (invoice_id)
);
```

---

## 7. MUA HÀNG (PURCHASE)

### 7.1 `purchase_orders` — Đơn đặt hàng mua (PO)

```sql
CREATE TABLE purchase_orders (
    id                    CHAR(36)      PRIMARY KEY,
    document_number       VARCHAR(50)   NOT NULL,
    document_date         DATE          NOT NULL,
    supplier_id           CHAR(36)      NOT NULL,
    warehouse_id          CHAR(36)      NULL,
    payment_term_id       CHAR(36)      NULL,
    expected_receipt_date DATE          NULL  COMMENT 'Ngày dự kiến nhận hàng',
    description           TEXT          NULL,
    subtotal              DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Mới, 2=Đã gửi NCC, 3=NCC xác nhận, 4=Hoàn thành, 5=Hủy',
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

### 7.2 `purchase_order_lines` — Chi tiết đơn mua hàng

```sql
CREATE TABLE purchase_order_lines (
    id                  CHAR(36)      PRIMARY KEY,
    order_id            CHAR(36)      NOT NULL,
    line_number         INT           NOT NULL DEFAULT 1,
    product_id          CHAR(36)      NOT NULL,
    unit_id             CHAR(36)      NOT NULL,
    quantity            DECIMAL(18,4) NOT NULL,
    unit_price          DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate            DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount              DECIMAL(18,4) NOT NULL DEFAULT 0,
    quantity_received   DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Số lượng đã nhận',
    description         VARCHAR(500)  NULL,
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
    supplier_invoice_number VARCHAR(50)   NULL  COMMENT 'Số hóa đơn của nhà cung cấp',
    supplier_invoice_date   DATE          NULL,
    supplier_id             CHAR(36)      NOT NULL,
    order_id                CHAR(36)      NULL,
    warehouse_id            CHAR(36)      NULL,
    payment_term_id         CHAR(36)      NULL,
    payment_method          TINYINT       NOT NULL DEFAULT 3  COMMENT '1=Tiền mặt, 2=Chuyển khoản, 3=Ghi nợ',
    due_date                DATE          NULL,
    subtotal                DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount              DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid             DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining        DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                  TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Nháp, 2=Đã nhận, 3=TT một phần, 4=Đã TT, 5=Hủy',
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

### 7.4 `purchase_invoice_lines` — Chi tiết hóa đơn mua hàng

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

### 7.5 `purchase_returns` — Phiếu trả hàng cho nhà cung cấp

```sql
CREATE TABLE purchase_returns (
    id              CHAR(36)      PRIMARY KEY,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    invoice_id      CHAR(36)      NULL  COMMENT 'Hóa đơn mua gốc',
    supplier_id     CHAR(36)      NOT NULL,
    warehouse_id    CHAR(36)      NOT NULL,
    return_method   TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Hoàn tiền, 2=Trừ công nợ',
    total_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT       NOT NULL DEFAULT 1,
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

---

### 7.6 `supplier_payables` — Công nợ phải trả nhà cung cấp

> Đổi từ `pu_supplier_debts` → `supplier_payables` — đúng thuật ngữ kế toán.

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
    status           TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Chưa TT, 2=TT một phần, 3=Đã TT',
    branch_id        CHAR(36)      NOT NULL,
    FOREIGN KEY (supplier_id) REFERENCES partners(id),
    FOREIGN KEY (invoice_id)  REFERENCES purchase_invoices(id),
    INDEX idx_supplier (supplier_id),
    INDEX idx_due_date (due_date),
    INDEX idx_status   (status)
);
```

---

### 7.7 `supplier_payments` — Phiếu chi thanh toán nhà cung cấp

```sql
CREATE TABLE supplier_payments (
    id              CHAR(36)      PRIMARY KEY,
    document_number VARCHAR(50)   NOT NULL,
    document_date   DATE          NOT NULL,
    supplier_id     CHAR(36)      NOT NULL,
    payment_method  TINYINT       NOT NULL DEFAULT 2  COMMENT '1=Tiền mặt, 2=Ngân hàng',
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

### 8.1 `cash_receipts` — Phiếu thu (tiền mặt / ngân hàng)

> Tách riêng `ca_receipts` thành `cash_receipts` — tên rõ hơn `ca_`.

```sql
CREATE TABLE cash_receipts (
    id                   CHAR(36)      PRIMARY KEY,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    receipt_type         TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Thu từ khách hàng, 2=Thu khác',
    partner_id           CHAR(36)      NULL,
    partner_type         TINYINT       NULL  COMMENT '1=KH, 2=NCC, 3=NV',
    amount               DECIMAL(18,4) NOT NULL,
    fund_type            TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Tiền mặt, 2=Ngân hàng',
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
    INDEX idx_partner       (partner_id),
    INDEX idx_fund_type     (fund_type)
);
```

---

### 8.2 `cash_payments` — Phiếu chi (tiền mặt / ngân hàng)

```sql
CREATE TABLE cash_payments (
    id                   CHAR(36)      PRIMARY KEY,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    payment_type         TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Trả NCC, 2=Chi phí khác, 3=Tạm ứng',
    partner_id           CHAR(36)      NULL,
    partner_type         TINYINT       NULL,
    amount               DECIMAL(18,4) NOT NULL,
    fund_type            TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Tiền mặt, 2=Ngân hàng',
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
    fiscal_period   TINYINT       NOT NULL  COMMENT 'Tháng 1-12',
    fund_type       TINYINT       NOT NULL  COMMENT '1=Tiền mặt, 2=Ngân hàng',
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

### 8.4 `bank_reconciliations` — Đối chiếu sao kê ngân hàng

> Đổi từ `ba_reconciles` → `bank_reconciliations`.

```sql
CREATE TABLE bank_reconciliations (
    id                CHAR(36)      PRIMARY KEY,
    bank_account_id   CHAR(36)      NOT NULL,
    period_from       DATE          NOT NULL,
    period_to         DATE          NOT NULL,
    statement_balance DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Số dư theo sao kê ngân hàng',
    book_balance      DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Số dư theo sổ sách',
    difference        DECIMAL(18,4) NOT NULL DEFAULT 0,
    status            TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Chưa đối chiếu, 2=Đã đối chiếu',
    branch_id         CHAR(36)      NOT NULL,
    created_by        CHAR(36)      NOT NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id),
    INDEX idx_bank_account (bank_account_id)
);
```

---

## 9. NGƯỜI DÙNG & PHÂN QUYỀN (USER)

### 9.1 `users` — Tài khoản người dùng

```sql
CREATE TABLE users (
    id              CHAR(36)     PRIMARY KEY,
    username        VARCHAR(50)  NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    full_name       VARCHAR(255) NOT NULL,
    email           VARCHAR(100) NULL UNIQUE,
    phone           VARCHAR(20)  NULL,
    avatar_url      VARCHAR(500) NULL,
    employee_id     CHAR(36)     NULL      COMMENT 'Liên kết hồ sơ nhân viên',
    default_branch_id CHAR(36)   NULL,
    last_login_at   DATETIME     NULL,
    is_system_admin TINYINT(1)   NOT NULL DEFAULT 0  COMMENT 'Tài khoản quản trị hệ thống',
    created_by      CHAR(36)     NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by      CHAR(36)     NULL,
    updated_at      DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    INDEX idx_username (username),
    INDEX idx_email    (email)
);
```

---

### 9.2 `roles` — Vai trò người dùng

```sql
CREATE TABLE roles (
    id          CHAR(36)     PRIMARY KEY,
    code        VARCHAR(50)  NOT NULL UNIQUE,
    name        VARCHAR(255) NOT NULL,
    description TEXT         NULL,
    is_system   TINYINT(1)   NOT NULL DEFAULT 0  COMMENT 'Vai trò hệ thống — không xóa được',
    created_by  CHAR(36)     NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1
);
```

**Vai trò mặc định:**

| code | Tên vai trò |
|------|-------------|
| `SYSTEM_ADMIN` | Quản trị hệ thống |
| `ACCOUNTANT` | Kế toán viên |
| `WAREHOUSE_STAFF` | Thủ kho |
| `SALES_STAFF` | Nhân viên bán hàng |
| `PURCHASE_STAFF` | Nhân viên mua hàng |
| `BRANCH_MANAGER` | Quản lý chi nhánh |
| `VIEWER` | Chỉ xem báo cáo |

---

### 9.3 `permissions` — Danh sách quyền

```sql
CREATE TABLE permissions (
    id          CHAR(36)     PRIMARY KEY,
    module      VARCHAR(50)  NOT NULL  COMMENT 'accounting, inventory, sales, purchase, fund, user',
    resource    VARCHAR(100) NOT NULL  COMMENT 'sales_invoice, purchase_order, stock_receipt...',
    action      VARCHAR(20)  NOT NULL  COMMENT 'view, create, edit, delete, approve, export, post',
    code        VARCHAR(200) NOT NULL UNIQUE  COMMENT 'VD: sales.sales_invoice.create',
    description VARCHAR(255) NOT NULL,
    UNIQUE KEY uk_permission (module, resource, action)
);
```

---

### 9.4 `user_roles` — Gán người dùng vào vai trò

```sql
CREATE TABLE user_roles (
    user_id     CHAR(36)  NOT NULL,
    role_id     CHAR(36)  NOT NULL,
    branch_id   CHAR(36)  NULL      COMMENT 'NULL = áp dụng cho tất cả chi nhánh',
    granted_by  CHAR(36)  NOT NULL,
    granted_at  DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, role_id, branch_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);
```

---

### 9.5 `role_permissions` — Gán quyền cho vai trò

```sql
CREATE TABLE role_permissions (
    role_id       CHAR(36) NOT NULL,
    permission_id CHAR(36) NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id)       REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id)
);
```

---

### 9.6 `user_sessions` — Phiên đăng nhập

```sql
CREATE TABLE user_sessions (
    id          CHAR(36)     PRIMARY KEY,
    user_id     CHAR(36)     NOT NULL,
    token       VARCHAR(500) NOT NULL,
    ip_address  VARCHAR(45)  NULL,
    user_agent  TEXT         NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at  DATETIME     NOT NULL,
    is_revoked  TINYINT(1)   NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user    (user_id),
    INDEX idx_token   (token(100)),
    INDEX idx_expires (expires_at)
);
```

---

## 10. NHẬT KÝ HỆ THỐNG (AUDIT)

### 10.1 `audit_logs` — Nhật ký hoạt động

```sql
CREATE TABLE audit_logs (
    id            CHAR(36)     PRIMARY KEY,
    user_id       CHAR(36)     NOT NULL,
    username      VARCHAR(50)  NOT NULL,
    module        VARCHAR(50)  NOT NULL,
    action        VARCHAR(20)  NOT NULL  COMMENT 'create, update, delete, view, approve, cancel, post',
    resource_type VARCHAR(100) NOT NULL  COMMENT 'Tên bảng: sales_invoices, products...',
    resource_id   CHAR(36)     NULL,
    resource_code VARCHAR(100) NULL      COMMENT 'Mã chứng từ, mã hàng...',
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
```

---

### 10.2 `audit_field_changes` — Chi tiết thay đổi từng trường

> Đổi từ `log_field_changes` → `audit_field_changes` — nhất quán với `audit_logs`.

```sql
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
    INDEX idx_resource    (resource_type, resource_id),
    INDEX idx_audit_log   (audit_log_id)
);
```

---

### 10.3 `system_document_sequences` — Đánh số chứng từ tự động

> Đổi từ `sys_auto_numbers` → `system_document_sequences`.

```sql
CREATE TABLE system_document_sequences (
    id              CHAR(36)       PRIMARY KEY,
    document_type   VARCHAR(50)    NOT NULL  COMMENT 'SALES_INVOICE, PURCHASE_ORDER, STOCK_RECEIPT...',
    prefix          VARCHAR(20)    NOT NULL DEFAULT '',
    current_number  INT UNSIGNED   NOT NULL DEFAULT 0,
    reset_yearly    TINYINT(1)     NOT NULL DEFAULT 1  COMMENT '1=Reset về 0 mỗi năm',
    branch_id       CHAR(36)       NOT NULL,
    UNIQUE KEY uk_doctype_branch (document_type, branch_id)
);
```

---

## 11. SƠ ĐỒ QUAN HỆ

```
partners ──────────────────────────────────────────────────────┐
  ├──(customer_id)── sales_invoices ────────────────────────   │
  │                    ├── sales_invoice_lines ── products      │
  │                    ├── customer_receipts                    │
  │                    │     └── customer_receipt_allocations   │
  │                    └── customer_receivables                 │
  │                                                            │
  ├──(supplier_id)── purchase_invoices ─────────────────────   │
  │                    ├── purchase_invoice_lines ── products   │
  │                    ├── supplier_payments                    │
  │                    └── supplier_payables                    │
  │                                                            │
  └──(partner_id)─── cash_receipts / cash_payments            │
                          └── journal_vouchers                  │
                                └── journal_entries             │
                                                               │
branches ──(branch_id)── [tất cả bảng giao dịch] ────────────┘
  └── warehouses ──(warehouse_id)── stock_receipts
                                └── stock_issues
                                └── warehouse_inventory ── products

users ──(created_by)── [tất cả bảng có audit columns]
  ├── user_roles ── roles ── role_permissions ── permissions
  └── user_sessions

audit_logs ──(user_id)── users
  └── audit_field_changes
```

---

## 12. INDEX & HIỆU NĂNG

### Chiến lược index

| Cột | Lý do cần index |
|-----|----------------|
| `document_date` trên bảng giao dịch | Lọc theo ngày — query phổ biến nhất |
| `customer_id`, `supplier_id` | Xem công nợ, lịch sử giao dịch |
| `branch_id` + `document_date` | Composite — lọc chi nhánh + kỳ |
| `product_id` trên các bảng `*_lines` | Join để xem lịch sử mua/bán/tồn |
| `status` | Lọc chứng từ theo trạng thái |
| `created_at` trên `audit_logs` | Tra cứu log theo thời gian |
| `due_date` trên công nợ | Cảnh báo quá hạn |

### Phân vùng dữ liệu (khi cần mở rộng)

```sql
-- Phân vùng audit_logs theo năm
ALTER TABLE audit_logs
PARTITION BY RANGE (YEAR(created_at)) (
    PARTITION p2024 VALUES LESS THAN (2025),
    PARTITION p2025 VALUES LESS THAN (2026),
    PARTITION p2026 VALUES LESS THAN (2027),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);
```

---

## 13. DỮ LIỆU MỒI (SEED DATA)

### Tài khoản admin mặc định

```sql
INSERT INTO users (id, username, password_hash, full_name, is_system_admin)
VALUES (UUID(), 'admin', '<bcrypt_hash>', 'System Administrator', 1);
```

### Đơn vị tính cơ bản

```sql
INSERT INTO units_of_measure (id, name) VALUES
(UUID(), 'Cái'),   (UUID(), 'Chiếc'), (UUID(), 'Hộp'),
(UUID(), 'Thùng'), (UUID(), 'Kg'),    (UUID(), 'Lít'),
(UUID(), 'Bộ'),    (UUID(), 'Cuộn'),  (UUID(), 'Tờ'),
(UUID(), 'Chai'),  (UUID(), 'Gói'),   (UUID(), 'Túi');
```

### Điều khoản thanh toán

```sql
INSERT INTO payment_terms (id, code, name, payment_due_days) VALUES
(UUID(), 'CASH',  'Thanh toán ngay',   0),
(UUID(), 'NET15', 'Chậm 15 ngày',     15),
(UUID(), 'NET30', 'Chậm 30 ngày',     30),
(UUID(), 'NET60', 'Chậm 60 ngày',     60),
(UUID(), 'NET90', 'Chậm 90 ngày',     90);
```

### Tiền tệ

```sql
INSERT INTO currencies (code, name, symbol, exchange_rate, is_default) VALUES
('VND', 'Việt Nam Đồng', '₫', 1.000000, 1),
('USD', 'US Dollar',     '$', 25400.000000, 0),
('EUR', 'Euro',          '€', 27500.000000, 0);
```

### Vai trò mặc định

```sql
INSERT INTO roles (id, code, name, is_system) VALUES
(UUID(), 'SYSTEM_ADMIN',    'Quản trị hệ thống',      1),
(UUID(), 'ACCOUNTANT',      'Kế toán viên',           1),
(UUID(), 'WAREHOUSE_STAFF', 'Thủ kho',                1),
(UUID(), 'SALES_STAFF',     'Nhân viên bán hàng',     1),
(UUID(), 'PURCHASE_STAFF',  'Nhân viên mua hàng',     1),
(UUID(), 'BRANCH_MANAGER',  'Quản lý chi nhánh',      1),
(UUID(), 'VIEWER',          'Xem báo cáo',            1);
```

---

## 14. THAY ĐỔI SO VỚI V1

### Tên bảng

| v1 | v2 | Lý do |
|----|-----|-------|
| `account_objects` | `partners` | Ngắn hơn, phổ biến trong ERP |
| `account_object_groups` | `partner_groups` | Nhất quán |
| `ac_accounts` | `accounting_accounts` | Đầy đủ, không dùng prefix tắt |
| `ac_vouchers` | `journal_vouchers` | Đúng thuật ngữ kế toán |
| `ac_voucher_details` | `journal_entries` | Đúng thuật ngữ kế toán |
| `ac_general_ledger` | `general_ledger` | Bỏ prefix `ac_` |
| `ac_opening_balances` | `opening_balances` | Bỏ prefix `ac_` |
| `ac_account_mappings` | `accounting_event_mappings` | Rõ hơn |
| `in_item_categories` | `product_categories` | Item → Product rõ hơn |
| `in_items` | `products` | Ngắn, phổ biến |
| `in_units` | `units_of_measure` | Đầy đủ, chuẩn ERP |
| `in_item_unit_converts` | `product_unit_conversions` | Rõ nghĩa |
| `in_item_variants` | `product_variants` | Nhất quán |
| `in_stocks` | `warehouses` | Rõ nghĩa hơn "stocks" |
| `in_stock_balances` | `warehouse_inventory` | Rõ ngữ cảnh |
| `in_inwards` | `stock_receipts` | Rõ hành động nhập kho |
| `in_inward_details` | `stock_receipt_lines` | Chuẩn pattern `*_lines` |
| `in_outwards` | `stock_issues` | Rõ hành động xuất kho |
| `in_outward_details` | `stock_issue_lines` | Chuẩn pattern `*_lines` |
| `in_transfers` | `stock_transfers` | Rõ nghĩa |
| `in_price_lists` | `price_lists` | Bỏ prefix `in_` |
| `in_price_list_details` | `price_list_items` | Chuẩn pattern `*_items` |
| `sa_orders` | `sales_orders` | Đầy đủ, không viết tắt |
| `sa_order_details` | `sales_order_lines` | Chuẩn pattern `*_lines` |
| `sa_invoices` | `sales_invoices` | Đầy đủ |
| `sa_invoice_details` | `sales_invoice_lines` | Chuẩn pattern |
| `sa_returns` | `sales_returns` | Đầy đủ |
| `sa_customer_debts` | `customer_receivables` | Đúng thuật ngữ kế toán |
| `sa_payments` | `customer_receipts` | Phân biệt rõ thu/chi |
| `sa_payment_details` | `customer_receipt_allocations` | Rõ chức năng |
| `pu_orders` | `purchase_orders` | Đầy đủ |
| `pu_order_details` | `purchase_order_lines` | Chuẩn pattern |
| `pu_invoices` | `purchase_invoices` | Đầy đủ |
| `pu_invoice_details` | `purchase_invoice_lines` | Chuẩn pattern |
| `pu_returns` | `purchase_returns` | Đầy đủ |
| `pu_supplier_debts` | `supplier_payables` | Đúng thuật ngữ kế toán |
| `pu_payments` | `supplier_payments` | Rõ nghĩa |
| `ca_receipts` | `cash_receipts` | Bỏ prefix `ca_` |
| `ca_payments` | `cash_payments` | Bỏ prefix `ca_` |
| `ca_fund_balances` | `fund_balances` | Bỏ prefix `ca_` |
| `ba_reconciles` | `bank_reconciliations` | Đầy đủ, không viết tắt |
| `usr_users` | `users` | Bỏ prefix thừa |
| `usr_roles` | `roles` | Bỏ prefix thừa |
| `usr_permissions` | `permissions` | Bỏ prefix thừa |
| `usr_user_roles` | `user_roles` | Bỏ prefix thừa |
| `usr_role_permissions` | `role_permissions` | Bỏ prefix thừa |
| `usr_sessions` | `user_sessions` | Bỏ prefix thừa |
| `log_activities` | `audit_logs` | Chuẩn hơn |
| `log_field_changes` | `audit_field_changes` | Nhất quán |
| `sys_auto_numbers` | `system_document_sequences` | Rõ nghĩa hơn |

---

## PHỤ LỤC: TỔNG SỐ BẢNG

| Module | Số bảng |
|--------|---------|
| Danh mục dùng chung | 7 |
| Kế toán | 6 |
| Kho hàng | 12 |
| Bán hàng | 8 |
| Mua hàng | 7 |
| Quỹ | 4 |
| Người dùng & Phân quyền | 6 |
| Nhật ký & Cấu hình | 3 |
| **Tổng cộng** | **53** |

---

*TS Portal Database Report v2.0 — Tham khảo MISA Thiết Bị 2023 (~680 bảng), điều chỉnh cho MySQL/MariaDB trên XAMPP.*
