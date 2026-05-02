# BÁO CÁO THIẾT KẾ CƠ SỞ DỮ LIỆU - TS PORTAL
**Phiên bản:** v1.0  
**Ngày lập:** 17/04/2026  
**Tham khảo:** misats.sql (MISA - Thiết Bị 2023, ~680 bảng)  
**Mục đích:** Mô tả cấu trúc database dự kiến cho hệ thống TS Portal

---

## MỤC LỤC

1. [Tổng quan kiến trúc](#1-tổng-quan-kiến-trúc)
2. [Quy ước thiết kế](#2-quy-ước-thiết-kế)
3. [Module Danh mục dùng chung](#3-module-danh-mục-dùng-chung)
4. [Module Kế toán](#4-module-kế-toán)
5. [Module Kho hàng](#5-module-kho-hàng)
6. [Module Bán hàng](#6-module-bán-hàng)
7. [Module Mua hàng](#7-module-mua-hàng)
8. [Module Quỹ](#8-module-quỹ)
9. [Module Người dùng & Phân quyền](#9-module-người-dùng--phân-quyền)
10. [Module Audit Log](#10-module-audit-log)
11. [Quan hệ giữa các module](#11-quan-hệ-giữa-các-module)
12. [Index & Hiệu năng](#12-index--hiệu-năng)
13. [Dữ liệu mồi (Seed Data)](#13-dữ-liệu-mồi-seed-data)

---

## 1. TỔNG QUAN KIẾN TRÚC

### 1.1 Thông tin kỹ thuật

| Thông số | Giá trị |
|----------|---------|
| RDBMS | MySQL 8.x / MariaDB 10.x (XAMPP) |
| Character set | utf8mb4 |
| Collation | utf8mb4_unicode_ci |
| Engine | InnoDB |
| Tham khảo từ | Microsoft SQL Server (MISA) |

### 1.2 Sơ đồ module tổng thể

```
┌─────────────────────────────────────────────────────────┐
│                    TS PORTAL DATABASE                    │
├──────────┬──────────┬──────────┬──────────┬─────────────┤
│  Danh    │  Kế      │  Kho     │  Bán     │   Mua       │
│  mục     │  toán    │  hàng    │  hàng    │   hàng      │
│  chung   │          │          │          │             │
├──────────┴──────────┴──────────┴──────────┴─────────────┤
│           Quỹ tiền mặt / Ngân hàng                      │
├─────────────────────────────────────────────────────────┤
│           Người dùng / Phân quyền / Audit               │
└─────────────────────────────────────────────────────────┘
```

### 1.3 Prefix bảng theo module

| Prefix | Module |
|--------|--------|
| (không prefix) | Danh mục dùng chung |
| `ac_` | Accounting - Kế toán |
| `in_` | Inventory - Kho hàng |
| `sa_` | Sales - Bán hàng |
| `pu_` | Purchase - Mua hàng |
| `ca_` | Cash - Tiền mặt |
| `ba_` | Bank - Ngân hàng |
| `usr_` | User - Người dùng |
| `log_` | Audit Log |
| `sys_` | System - Cấu hình hệ thống |

---

## 2. QUY ƯỚC THIẾT KẾ

### 2.1 Khóa chính
- Tất cả bảng chính dùng `id CHAR(36)` (UUID v4) làm khóa chính
- Bảng danh mục nhỏ có thể dùng `id INT UNSIGNED AUTO_INCREMENT`

### 2.2 Cột audit bắt buộc
Mọi bảng chính đều có:

```sql
created_by   VARCHAR(36)  NOT NULL,   -- UserID người tạo
created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
modified_by  VARCHAR(36)  NULL,
modified_at  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
is_inactive  TINYINT(1)   NOT NULL DEFAULT 0  -- soft delete
```

### 2.3 Cột đa chi nhánh
Bảng giao dịch có thêm:
```sql
branch_id    CHAR(36)     NOT NULL,   -- FK → branches.id
```

### 2.4 Kiểu dữ liệu chuẩn

| Dùng cho | Kiểu |
|----------|------|
| ID / FK | `CHAR(36)` (UUID) |
| Tên ngắn (mã) | `VARCHAR(25)` |
| Tên dài | `VARCHAR(255)` |
| Số tiền / giá | `DECIMAL(18,4)` |
| Số lượng | `DECIMAL(18,4)` |
| Tỷ lệ / % | `DECIMAL(10,6)` |
| Ngày | `DATE` |
| Ngày giờ | `DATETIME` |
| Trạng thái | `TINYINT(1)` |
| Enum nhỏ | `TINYINT UNSIGNED` |
| Ghi chú dài | `TEXT` |

---

## 3. MODULE DANH MỤC DÙNG CHUNG

### 3.1 Bảng `branches` — Chi nhánh

```sql
CREATE TABLE branches (
    id           CHAR(36)     PRIMARY KEY,
    code         VARCHAR(20)  NOT NULL UNIQUE,
    name         VARCHAR(255) NOT NULL,
    address      VARCHAR(500) NULL,
    phone        VARCHAR(50)  NULL,
    email        VARCHAR(100) NULL,
    tax_code     VARCHAR(20)  NULL,
    is_default   TINYINT(1)   NOT NULL DEFAULT 0,
    sort_order   INT          NOT NULL DEFAULT 0,
    -- audit
    created_by   VARCHAR(36)  NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modified_by  VARCHAR(36)  NULL,
    modified_at  DATETIME     NULL,
    is_inactive  TINYINT(1)   NOT NULL DEFAULT 0
);
```

### 3.2 Bảng `account_objects` — Đối tượng kế toán (KH / NCC / NV)

```sql
CREATE TABLE account_objects (
    id                   CHAR(36)      PRIMARY KEY,
    code                 VARCHAR(25)   NOT NULL,
    name                 VARCHAR(255)  NOT NULL,
    object_type          TINYINT       NOT NULL COMMENT '1=Khách hàng, 2=NCC, 3=Nhân viên, 4=Khác',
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
    bank_account         VARCHAR(50)   NULL,
    bank_name            VARCHAR(255)  NULL,
    bank_branch          VARCHAR(255)  NULL,
    due_days             INT           NOT NULL DEFAULT 0   COMMENT 'Số ngày công nợ',
    credit_limit         DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Hạn mức tín dụng',
    opening_debit        DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Dư nợ đầu kỳ',
    opening_credit       DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Dư có đầu kỳ',
    group_id             CHAR(36)      NULL,
    branch_id            CHAR(36)      NOT NULL,
    -- audit
    created_by           VARCHAR(36)   NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modified_by          VARCHAR(36)   NULL,
    modified_at          DATETIME      NULL,
    is_inactive          TINYINT(1)    NOT NULL DEFAULT 0,
    INDEX idx_code (code),
    INDEX idx_type (object_type),
    INDEX idx_branch (branch_id)
);
```

### 3.3 Bảng `account_object_groups` — Nhóm đối tượng

```sql
CREATE TABLE account_object_groups (
    id          CHAR(36)     PRIMARY KEY,
    code        VARCHAR(20)  NOT NULL UNIQUE,
    name        VARCHAR(255) NOT NULL,
    object_type TINYINT      NOT NULL,
    description TEXT         NULL,
    created_by  VARCHAR(36)  NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_inactive TINYINT(1)   NOT NULL DEFAULT 0
);
```

### 3.4 Bảng `banks` — Ngân hàng

```sql
CREATE TABLE banks (
    id          CHAR(36)     PRIMARY KEY,
    code        VARCHAR(20)  NOT NULL UNIQUE,
    name        VARCHAR(255) NOT NULL,
    short_name  VARCHAR(50)  NULL,
    swift_code  VARCHAR(20)  NULL,
    is_inactive TINYINT(1)   NOT NULL DEFAULT 0
);
```

### 3.5 Bảng `bank_accounts` — Tài khoản ngân hàng

```sql
CREATE TABLE bank_accounts (
    id             CHAR(36)      PRIMARY KEY,
    account_number VARCHAR(50)   NOT NULL,
    account_holder VARCHAR(255)  NOT NULL,
    bank_id        CHAR(36)      NOT NULL,
    bank_branch    VARCHAR(255)  NULL,
    currency       CHAR(3)       NOT NULL DEFAULT 'VND',
    opening_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id      CHAR(36)      NOT NULL,
    is_default     TINYINT(1)    NOT NULL DEFAULT 0,
    description    TEXT          NULL,
    created_by     VARCHAR(36)   NOT NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_inactive    TINYINT(1)    NOT NULL DEFAULT 0,
    FOREIGN KEY (bank_id) REFERENCES banks(id)
);
```

### 3.6 Bảng `payment_terms` — Điều khoản thanh toán

```sql
CREATE TABLE payment_terms (
    id          CHAR(36)     PRIMARY KEY,
    code        VARCHAR(20)  NOT NULL UNIQUE,
    name        VARCHAR(255) NOT NULL,
    due_days    INT          NOT NULL DEFAULT 0,
    description TEXT         NULL,
    is_inactive TINYINT(1)   NOT NULL DEFAULT 0
);
```

### 3.7 Bảng `currencies` — Tiền tệ

```sql
CREATE TABLE currencies (
    code         CHAR(3)       PRIMARY KEY COMMENT 'VND, USD, EUR...',
    name         VARCHAR(100)  NOT NULL,
    symbol       VARCHAR(10)   NULL,
    exchange_rate DECIMAL(18,6) NOT NULL DEFAULT 1,
    is_default   TINYINT(1)    NOT NULL DEFAULT 0,
    is_inactive  TINYINT(1)    NOT NULL DEFAULT 0
);
```

---

## 4. MODULE KẾ TOÁN

### 4.1 Bảng `ac_accounts` — Hệ thống tài khoản

```sql
CREATE TABLE ac_accounts (
    id              CHAR(36)     PRIMARY KEY,
    account_number  VARCHAR(20)  NOT NULL UNIQUE  COMMENT 'Số TK: 111, 131, 511...',
    account_name    VARCHAR(255) NOT NULL,
    parent_number   VARCHAR(20)  NULL             COMMENT 'TK cha',
    account_type    TINYINT      NOT NULL          COMMENT '1=Tài sản, 2=Nợ phải trả, 3=Vốn, 4=Doanh thu, 5=Chi phí',
    is_detail       TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1=TK chi tiết, 0=TK tổng hợp',
    is_foreign_currency TINYINT(1) NOT NULL DEFAULT 0,
    description     TEXT         NULL,
    created_by      VARCHAR(36)  NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_inactive     TINYINT(1)   NOT NULL DEFAULT 0,
    INDEX idx_parent (parent_number)
);
```

**Dữ liệu mẫu tài khoản kế toán:**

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
| 642 | Chi phí quản lý | Chi phí |

### 4.2 Bảng `ac_vouchers` — Chứng từ kế toán

```sql
CREATE TABLE ac_vouchers (
    id              CHAR(36)      PRIMARY KEY,
    ref_type        VARCHAR(20)   NOT NULL  COMMENT 'Loại CT: GL=Bút toán, CA=Thu/chi, BA=NH...',
    ref_no          VARCHAR(50)   NOT NULL  COMMENT 'Số chứng từ',
    ref_date        DATE          NOT NULL  COMMENT 'Ngày chứng từ',
    posted_date     DATE          NOT NULL  COMMENT 'Ngày hạch toán',
    description     VARCHAR(500)  NULL,
    total_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    currency        CHAR(3)       NOT NULL DEFAULT 'VND',
    exchange_rate   DECIMAL(18,6) NOT NULL DEFAULT 1,
    status          TINYINT       NOT NULL DEFAULT 1 COMMENT '1=Chưa duyệt, 2=Đã duyệt, 3=Hủy',
    source_ref_id   CHAR(36)      NULL     COMMENT 'FK đến chứng từ gốc (hóa đơn, phiếu xuất...)',
    source_ref_type VARCHAR(20)   NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      VARCHAR(36)   NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modified_by     VARCHAR(36)   NULL,
    modified_at     DATETIME      NULL,
    is_inactive     TINYINT(1)    NOT NULL DEFAULT 0,
    INDEX idx_ref_no (ref_no),
    INDEX idx_ref_date (ref_date),
    INDEX idx_branch_date (branch_id, ref_date),
    INDEX idx_status (status)
);
```

### 4.3 Bảng `ac_voucher_details` — Chi tiết bút toán

```sql
CREATE TABLE ac_voucher_details (
    id                CHAR(36)      PRIMARY KEY,
    voucher_id        CHAR(36)      NOT NULL,
    line_no           INT           NOT NULL DEFAULT 1,
    account_number    VARCHAR(20)   NOT NULL  COMMENT 'Tài khoản nợ hoặc có',
    corresponding_account VARCHAR(20) NULL    COMMENT 'Tài khoản đối ứng',
    debit_amount      DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Số tiền Nợ',
    credit_amount     DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Số tiền Có',
    object_id         CHAR(36)      NULL     COMMENT 'Đối tượng KT (KH/NCC)',
    description       VARCHAR(500)  NULL,
    FOREIGN KEY (voucher_id) REFERENCES ac_vouchers(id) ON DELETE CASCADE,
    INDEX idx_voucher (voucher_id),
    INDEX idx_account (account_number)
);
```

### 4.4 Bảng `ac_general_ledger` — Sổ cái

```sql
CREATE TABLE ac_general_ledger (
    id              CHAR(36)      PRIMARY KEY,
    fiscal_year     SMALLINT      NOT NULL,
    period          TINYINT       NOT NULL  COMMENT 'Tháng 1-12',
    account_number  VARCHAR(20)   NOT NULL,
    object_id       CHAR(36)      NULL,
    opening_debit   DECIMAL(18,4) NOT NULL DEFAULT 0,
    opening_credit  DECIMAL(18,4) NOT NULL DEFAULT 0,
    period_debit    DECIMAL(18,4) NOT NULL DEFAULT 0,
    period_credit   DECIMAL(18,4) NOT NULL DEFAULT 0,
    closing_debit   DECIMAL(18,4) NOT NULL DEFAULT 0,
    closing_credit  DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id       CHAR(36)      NOT NULL,
    UNIQUE KEY uk_ledger (fiscal_year, period, account_number, branch_id, object_id),
    INDEX idx_account_period (account_number, fiscal_year, period)
);
```

### 4.5 Bảng `ac_opening_balances` — Số dư đầu kỳ

```sql
CREATE TABLE ac_opening_balances (
    id             CHAR(36)      PRIMARY KEY,
    fiscal_year    SMALLINT      NOT NULL,
    account_number VARCHAR(20)   NOT NULL,
    object_id      CHAR(36)      NULL,
    debit_amount   DECIMAL(18,4) NOT NULL DEFAULT 0,
    credit_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id      CHAR(36)      NOT NULL,
    created_by     VARCHAR(36)   NOT NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_opening (fiscal_year, account_number, branch_id, object_id)
);
```

### 4.6 Mapping nghiệp vụ → tài khoản

Bảng `ac_account_mappings` lưu cấu hình tự động sinh bút toán:

```sql
CREATE TABLE ac_account_mappings (
    id              CHAR(36)     PRIMARY KEY,
    event_type      VARCHAR(50)  NOT NULL  COMMENT 'Loại nghiệp vụ: SALE_INVOICE, PURCHASE_INVOICE...',
    description     VARCHAR(255) NOT NULL,
    debit_account   VARCHAR(20)  NOT NULL,
    credit_account  VARCHAR(20)  NOT NULL,
    is_active       TINYINT(1)   NOT NULL DEFAULT 1
);
```

**Dữ liệu cấu hình mapping:**

| event_type | Mô tả | Nợ | Có |
|-----------|-------|-----|-----|
| SALE_CASH | Bán hàng thu tiền mặt | 111 | 511 |
| SALE_BANK | Bán hàng chuyển khoản | 112 | 511 |
| SALE_CREDIT | Bán hàng ghi nợ KH | 131 | 511 |
| SALE_COGS | Xuất kho giá vốn | 632 | 156 |
| SALE_RETURN | Trả hàng bán | 511 | 131 |
| PURCHASE_CASH | Mua hàng trả tiền mặt | 156 | 111 |
| PURCHASE_BANK | Mua hàng chuyển khoản | 156 | 112 |
| PURCHASE_CREDIT | Mua hàng ghi nợ NCC | 156 | 331 |
| PURCHASE_RETURN | Trả hàng mua | 331 | 156 |
| RECEIPT_CUSTOMER | Thu tiền từ KH | 111/112 | 131 |
| PAYMENT_SUPPLIER | Trả tiền NCC | 331 | 111/112 |

---

## 5. MODULE KHO HÀNG

### 5.1 Bảng `in_item_categories` — Nhóm hàng hóa

```sql
CREATE TABLE in_item_categories (
    id          CHAR(36)     PRIMARY KEY,
    code        VARCHAR(20)  NOT NULL UNIQUE,
    name        VARCHAR(255) NOT NULL,
    parent_id   CHAR(36)     NULL     COMMENT 'Nhóm cha (cây phân cấp)',
    level       TINYINT      NOT NULL DEFAULT 1,
    description TEXT         NULL,
    created_by  VARCHAR(36)  NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_inactive TINYINT(1)   NOT NULL DEFAULT 0,
    INDEX idx_parent (parent_id)
);
```

### 5.2 Bảng `in_items` — Danh mục hàng hóa (Master)

```sql
CREATE TABLE in_items (
    id                  CHAR(36)      PRIMARY KEY,
    code                VARCHAR(25)   NOT NULL UNIQUE,
    name                VARCHAR(255)  NOT NULL,
    item_type           TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Hàng hóa, 2=NVL, 3=Thành phẩm, 4=Dịch vụ',
    category_id         CHAR(36)      NULL,
    base_unit_id        CHAR(36)      NOT NULL  COMMENT 'Đơn vị tính chính',
    description         TEXT          NULL,
    barcode             VARCHAR(100)  NULL,
    -- Giá
    purchase_price      DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Giá mua',
    sale_price_1        DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Giá bán lẻ',
    sale_price_2        DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Giá bán buôn',
    -- Tồn kho
    min_stock_qty       DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Tồn kho tối thiểu',
    max_stock_qty       DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Tồn kho tối đa',
    -- Cấu hình
    is_follow_serial    TINYINT(1)    NOT NULL DEFAULT 0  COMMENT 'Theo dõi theo serial',
    is_follow_lot       TINYINT(1)    NOT NULL DEFAULT 0  COMMENT 'Theo dõi theo lô',
    has_variants        TINYINT(1)    NOT NULL DEFAULT 0  COMMENT 'Có thuộc tính (size/màu)',
    -- Tài khoản kế toán
    inventory_account   VARCHAR(20)   NULL DEFAULT '156',
    cogs_account        VARCHAR(20)   NULL DEFAULT '632',
    sale_account        VARCHAR(20)   NULL DEFAULT '511',
    -- audit
    branch_id           CHAR(36)      NOT NULL,
    created_by          VARCHAR(36)   NOT NULL,
    created_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modified_by         VARCHAR(36)   NULL,
    modified_at         DATETIME      NULL,
    is_inactive         TINYINT(1)    NOT NULL DEFAULT 0,
    FOREIGN KEY (category_id) REFERENCES in_item_categories(id),
    INDEX idx_code (code),
    INDEX idx_category (category_id)
);
```

### 5.3 Bảng `in_units` — Đơn vị tính

```sql
CREATE TABLE in_units (
    id          CHAR(36)     PRIMARY KEY,
    name        VARCHAR(50)  NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    is_inactive TINYINT(1)   NOT NULL DEFAULT 0
);
```

### 5.4 Bảng `in_item_unit_converts` — Quy đổi đơn vị

```sql
CREATE TABLE in_item_unit_converts (
    id            CHAR(36)      PRIMARY KEY,
    item_id       CHAR(36)      NOT NULL,
    unit_id       CHAR(36)      NOT NULL,
    convert_rate  DECIMAL(18,6) NOT NULL  COMMENT 'Số lượng đơn vị chính / 1 đơn vị này',
    sale_price    DECIMAL(18,4) NOT NULL DEFAULT 0,
    purchase_price DECIMAL(18,4) NOT NULL DEFAULT 0,
    is_default    TINYINT(1)    NOT NULL DEFAULT 0,
    sort_order    INT           NOT NULL DEFAULT 0,
    FOREIGN KEY (item_id) REFERENCES in_items(id),
    FOREIGN KEY (unit_id) REFERENCES in_units(id),
    UNIQUE KEY uk_item_unit (item_id, unit_id),
    INDEX idx_item (item_id)
);
```

### 5.5 Bảng `in_item_variants` — Thuộc tính sản phẩm (size, màu...)

```sql
CREATE TABLE in_item_variants (
    id          CHAR(36)     PRIMARY KEY,
    item_id     CHAR(36)     NOT NULL,
    sku         VARCHAR(50)  NULL  COMMENT 'Mã SKU riêng của variant',
    attr1_name  VARCHAR(50)  NULL  COMMENT 'VD: Màu sắc',
    attr1_value VARCHAR(100) NULL  COMMENT 'VD: Đỏ',
    attr2_name  VARCHAR(50)  NULL  COMMENT 'VD: Kích cỡ',
    attr2_value VARCHAR(100) NULL  COMMENT 'VD: XL',
    attr3_name  VARCHAR(50)  NULL,
    attr3_value VARCHAR(100) NULL,
    sale_price  DECIMAL(18,4) NOT NULL DEFAULT 0,
    is_inactive TINYINT(1)   NOT NULL DEFAULT 0,
    FOREIGN KEY (item_id) REFERENCES in_items(id),
    INDEX idx_item (item_id)
);
```

### 5.6 Bảng `in_stocks` — Kho hàng

```sql
CREATE TABLE in_stocks (
    id              CHAR(36)     PRIMARY KEY,
    code            VARCHAR(20)  NOT NULL,
    name            VARCHAR(255) NOT NULL,
    address         VARCHAR(500) NULL,
    inventory_account VARCHAR(20) NULL DEFAULT '156',
    branch_id       CHAR(36)     NOT NULL,
    description     TEXT         NULL,
    created_by      VARCHAR(36)  NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_inactive     TINYINT(1)   NOT NULL DEFAULT 0,
    UNIQUE KEY uk_code_branch (code, branch_id),
    INDEX idx_branch (branch_id)
);
```

### 5.7 Bảng `in_stock_balances` — Tồn kho theo kho

```sql
CREATE TABLE in_stock_balances (
    id              CHAR(36)      PRIMARY KEY,
    item_id         CHAR(36)      NOT NULL,
    variant_id      CHAR(36)      NULL,
    stock_id        CHAR(36)      NOT NULL,
    unit_id         CHAR(36)      NOT NULL,
    qty_on_hand     DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Số lượng tồn',
    avg_cost_price  DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Giá vốn bình quân',
    last_updated    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_item_stock_unit (item_id, stock_id, unit_id, variant_id),
    INDEX idx_item (item_id),
    INDEX idx_stock (stock_id)
);
```

### 5.8 Bảng `in_inwards` — Phiếu nhập kho

```sql
CREATE TABLE in_inwards (
    id              CHAR(36)      PRIMARY KEY,
    ref_no          VARCHAR(50)   NOT NULL,
    ref_date        DATE          NOT NULL,
    inward_type     TINYINT       NOT NULL  COMMENT '1=Mua hàng, 2=Trả hàng bán, 3=Chuyển kho, 4=Điều chỉnh, 5=Sản xuất',
    stock_id        CHAR(36)      NOT NULL,
    source_ref_id   CHAR(36)      NULL      COMMENT 'ID hóa đơn mua / phiếu bán trả',
    source_ref_type VARCHAR(20)   NULL,
    supplier_id     CHAR(36)      NULL,
    description     TEXT          NULL,
    total_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Nháp, 2=Đã nhập, 3=Hủy',
    branch_id       CHAR(36)      NOT NULL,
    created_by      VARCHAR(36)   NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modified_by     VARCHAR(36)   NULL,
    modified_at     DATETIME      NULL,
    INDEX idx_ref_no (ref_no),
    INDEX idx_ref_date (ref_date),
    INDEX idx_stock (stock_id),
    INDEX idx_status (status)
);
```

### 5.9 Bảng `in_inward_details` — Chi tiết phiếu nhập kho

```sql
CREATE TABLE in_inward_details (
    id              CHAR(36)      PRIMARY KEY,
    inward_id       CHAR(36)      NOT NULL,
    line_no         INT           NOT NULL DEFAULT 1,
    item_id         CHAR(36)      NOT NULL,
    variant_id      CHAR(36)      NULL,
    unit_id         CHAR(36)      NOT NULL,
    qty             DECIMAL(18,4) NOT NULL,
    unit_price      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    lot_no          VARCHAR(50)   NULL,
    serial_no       VARCHAR(100)  NULL,
    expired_date    DATE          NULL,
    description     VARCHAR(500)  NULL,
    FOREIGN KEY (inward_id) REFERENCES in_inwards(id) ON DELETE CASCADE,
    INDEX idx_inward (inward_id),
    INDEX idx_item (item_id)
);
```

### 5.10 Bảng `in_outwards` — Phiếu xuất kho

```sql
CREATE TABLE in_outwards (
    id              CHAR(36)      PRIMARY KEY,
    ref_no          VARCHAR(50)   NOT NULL,
    ref_date        DATE          NOT NULL,
    outward_type    TINYINT       NOT NULL  COMMENT '1=Bán hàng, 2=Trả hàng mua, 3=Chuyển kho, 4=Điều chỉnh, 5=Xuất hủy',
    stock_id        CHAR(36)      NOT NULL,
    source_ref_id   CHAR(36)      NULL,
    source_ref_type VARCHAR(20)   NULL,
    customer_id     CHAR(36)      NULL,
    description     TEXT          NULL,
    total_qty       DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT       NOT NULL DEFAULT 1,
    branch_id       CHAR(36)      NOT NULL,
    created_by      VARCHAR(36)   NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modified_by     VARCHAR(36)   NULL,
    modified_at     DATETIME      NULL,
    INDEX idx_ref_date (ref_date),
    INDEX idx_stock (stock_id),
    INDEX idx_status (status)
);
```

### 5.11 Bảng `in_outward_details` — Chi tiết phiếu xuất kho

```sql
CREATE TABLE in_outward_details (
    id              CHAR(36)      PRIMARY KEY,
    outward_id      CHAR(36)      NOT NULL,
    line_no         INT           NOT NULL DEFAULT 1,
    item_id         CHAR(36)      NOT NULL,
    variant_id      CHAR(36)      NULL,
    unit_id         CHAR(36)      NOT NULL,
    qty             DECIMAL(18,4) NOT NULL,
    unit_price      DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Giá bán',
    cost_price      DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Giá vốn',
    amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    cogs_amount     DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Thành tiền giá vốn',
    lot_no          VARCHAR(50)   NULL,
    serial_no       VARCHAR(100)  NULL,
    description     VARCHAR(500)  NULL,
    FOREIGN KEY (outward_id) REFERENCES in_outwards(id) ON DELETE CASCADE,
    INDEX idx_outward (outward_id),
    INDEX idx_item (item_id)
);
```

### 5.12 Bảng `in_transfers` — Phiếu chuyển kho

```sql
CREATE TABLE in_transfers (
    id              CHAR(36)      PRIMARY KEY,
    ref_no          VARCHAR(50)   NOT NULL,
    ref_date        DATE          NOT NULL,
    from_stock_id   CHAR(36)      NOT NULL  COMMENT 'Kho xuất',
    to_stock_id     CHAR(36)      NOT NULL  COMMENT 'Kho nhập',
    description     TEXT          NULL,
    status          TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Nháp, 2=Hoàn thành, 3=Hủy',
    branch_id       CHAR(36)      NOT NULL,
    created_by      VARCHAR(36)   NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

### 5.13 Bảng `in_price_lists` — Sổ giá bán

```sql
CREATE TABLE in_price_lists (
    id          CHAR(36)     PRIMARY KEY,
    code        VARCHAR(20)  NOT NULL UNIQUE,
    name        VARCHAR(255) NOT NULL,
    currency    CHAR(3)      NOT NULL DEFAULT 'VND',
    start_date  DATE         NULL,
    end_date    DATE         NULL,
    description TEXT         NULL,
    branch_id   CHAR(36)     NOT NULL,
    is_default  TINYINT(1)   NOT NULL DEFAULT 0,
    is_inactive TINYINT(1)   NOT NULL DEFAULT 0,
    created_by  VARCHAR(36)  NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

### 5.14 Bảng `in_price_list_details` — Chi tiết bảng giá

```sql
CREATE TABLE in_price_list_details (
    id            CHAR(36)      PRIMARY KEY,
    price_list_id CHAR(36)      NOT NULL,
    item_id       CHAR(36)      NOT NULL,
    unit_id       CHAR(36)      NOT NULL,
    sale_price    DECIMAL(18,4) NOT NULL DEFAULT 0,
    min_qty       DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Số lượng tối thiểu để áp giá',
    FOREIGN KEY (price_list_id) REFERENCES in_price_lists(id) ON DELETE CASCADE,
    UNIQUE KEY uk_pricelist_item_unit (price_list_id, item_id, unit_id),
    INDEX idx_item (item_id)
);
```

---

## 6. MODULE BÁN HÀNG

### 6.1 Bảng `sa_orders` — Đơn đặt hàng (Sales Order)

```sql
CREATE TABLE sa_orders (
    id              CHAR(36)      PRIMARY KEY,
    ref_no          VARCHAR(50)   NOT NULL,
    ref_date        DATE          NOT NULL,
    customer_id     CHAR(36)      NOT NULL,
    salesperson_id  CHAR(36)      NULL,
    stock_id        CHAR(36)      NULL,
    payment_term_id CHAR(36)      NULL,
    delivery_date   DATE          NULL,
    delivery_address VARCHAR(500) NULL,
    description     TEXT          NULL,
    sub_total       DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Mới, 2=Đã xác nhận, 3=Đang giao, 4=Hoàn thành, 5=Hủy',
    branch_id       CHAR(36)      NOT NULL,
    created_by      VARCHAR(36)   NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modified_by     VARCHAR(36)   NULL,
    modified_at     DATETIME      NULL,
    INDEX idx_ref_no (ref_no),
    INDEX idx_ref_date (ref_date),
    INDEX idx_customer (customer_id),
    INDEX idx_status (status)
);
```

### 6.2 Bảng `sa_order_details` — Chi tiết đơn hàng

```sql
CREATE TABLE sa_order_details (
    id              CHAR(36)      PRIMARY KEY,
    order_id        CHAR(36)      NOT NULL,
    line_no         INT           NOT NULL DEFAULT 1,
    item_id         CHAR(36)      NOT NULL,
    variant_id      CHAR(36)      NULL,
    unit_id         CHAR(36)      NOT NULL,
    qty             DECIMAL(18,4) NOT NULL,
    unit_price      DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_rate   DECIMAL(10,6) NOT NULL DEFAULT 0  COMMENT 'Tỷ lệ CK %',
    discount_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate        DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    qty_delivered   DECIMAL(18,4) NOT NULL DEFAULT 0,
    description     VARCHAR(500)  NULL,
    FOREIGN KEY (order_id) REFERENCES sa_orders(id) ON DELETE CASCADE,
    INDEX idx_order (order_id),
    INDEX idx_item (item_id)
);
```

### 6.3 Bảng `sa_invoices` — Hóa đơn bán hàng

```sql
CREATE TABLE sa_invoices (
    id               CHAR(36)      PRIMARY KEY,
    ref_no           VARCHAR(50)   NOT NULL,
    ref_date         DATE          NOT NULL,
    invoice_no       VARCHAR(50)   NULL      COMMENT 'Số hóa đơn GTGT',
    invoice_date     DATE          NULL,
    invoice_series   VARCHAR(20)   NULL      COMMENT 'Ký hiệu HĐ',
    customer_id      CHAR(36)      NOT NULL,
    order_id         CHAR(36)      NULL      COMMENT 'FK đến đơn hàng',
    stock_id         CHAR(36)      NULL,
    salesperson_id   CHAR(36)      NULL,
    payment_term_id  CHAR(36)      NULL,
    payment_method   TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Tiền mặt, 2=Chuyển khoản, 3=Công nợ',
    due_date         DATE          NULL,
    -- Tiền
    sub_total        DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount       DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
    paid_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    remaining_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    -- Trạng thái
    status           TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Nháp, 2=Đã xuất, 3=Đã TT một phần, 4=Đã TT, 5=Hủy',
    is_posted        TINYINT(1)    NOT NULL DEFAULT 0  COMMENT 'Đã hạch toán kế toán',
    description      TEXT          NULL,
    branch_id        CHAR(36)      NOT NULL,
    created_by       VARCHAR(36)   NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modified_by      VARCHAR(36)   NULL,
    modified_at      DATETIME      NULL,
    INDEX idx_ref_no (ref_no),
    INDEX idx_ref_date (ref_date),
    INDEX idx_customer (customer_id),
    INDEX idx_status (status),
    INDEX idx_due_date (due_date)
);
```

### 6.4 Bảng `sa_invoice_details` — Chi tiết hóa đơn bán hàng

```sql
CREATE TABLE sa_invoice_details (
    id              CHAR(36)      PRIMARY KEY,
    invoice_id      CHAR(36)      NOT NULL,
    line_no         INT           NOT NULL DEFAULT 1,
    item_id         CHAR(36)      NOT NULL,
    variant_id      CHAR(36)      NULL,
    unit_id         CHAR(36)      NOT NULL,
    qty             DECIMAL(18,4) NOT NULL,
    unit_price      DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_rate   DECIMAL(10,6) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate        DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    cost_price      DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Giá vốn tại thời điểm xuất',
    cogs_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
    description     VARCHAR(500)  NULL,
    FOREIGN KEY (invoice_id) REFERENCES sa_invoices(id) ON DELETE CASCADE,
    INDEX idx_invoice (invoice_id),
    INDEX idx_item (item_id)
);
```

### 6.5 Bảng `sa_returns` — Phiếu trả hàng bán

```sql
CREATE TABLE sa_returns (
    id              CHAR(36)      PRIMARY KEY,
    ref_no          VARCHAR(50)   NOT NULL,
    ref_date        DATE          NOT NULL,
    invoice_id      CHAR(36)      NULL  COMMENT 'HĐ gốc',
    customer_id     CHAR(36)      NOT NULL,
    stock_id        CHAR(36)      NOT NULL,
    return_method   TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Hoàn tiền, 2=Đổi hàng, 3=Trừ công nợ',
    total_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT       NOT NULL DEFAULT 1,
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      VARCHAR(36)   NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

### 6.6 Bảng `sa_customer_debts` — Công nợ khách hàng

```sql
CREATE TABLE sa_customer_debts (
    id              CHAR(36)      PRIMARY KEY,
    customer_id     CHAR(36)      NOT NULL,
    invoice_id      CHAR(36)      NOT NULL,
    invoice_date    DATE          NOT NULL,
    due_date        DATE          NULL,
    original_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    paid_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
    remaining_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Chưa TT, 2=TT một phần, 3=Đã TT',
    branch_id       CHAR(36)      NOT NULL,
    FOREIGN KEY (customer_id) REFERENCES account_objects(id),
    FOREIGN KEY (invoice_id) REFERENCES sa_invoices(id),
    INDEX idx_customer (customer_id),
    INDEX idx_due_date (due_date),
    INDEX idx_status (status)
);
```

### 6.7 Bảng `sa_payments` — Thanh toán từ khách hàng

```sql
CREATE TABLE sa_payments (
    id              CHAR(36)      PRIMARY KEY,
    ref_no          VARCHAR(50)   NOT NULL,
    ref_date        DATE          NOT NULL,
    customer_id     CHAR(36)      NOT NULL,
    payment_method  TINYINT       NOT NULL DEFAULT 1  COMMENT '1=TM, 2=NH, 3=Thẻ',
    amount          DECIMAL(18,4) NOT NULL,
    bank_account_id CHAR(36)      NULL,
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      VARCHAR(36)   NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

### 6.8 Bảng `sa_payment_details` — Chi tiết thanh toán (đối chiếu HĐ)

```sql
CREATE TABLE sa_payment_details (
    id          CHAR(36)      PRIMARY KEY,
    payment_id  CHAR(36)      NOT NULL,
    invoice_id  CHAR(36)      NOT NULL,
    amount      DECIMAL(18,4) NOT NULL,
    FOREIGN KEY (payment_id) REFERENCES sa_payments(id) ON DELETE CASCADE,
    FOREIGN KEY (invoice_id) REFERENCES sa_invoices(id)
);
```

---

## 7. MODULE MUA HÀNG

### 7.1 Bảng `pu_orders` — Đơn đặt hàng mua (PO)

```sql
CREATE TABLE pu_orders (
    id              CHAR(36)      PRIMARY KEY,
    ref_no          VARCHAR(50)   NOT NULL,
    ref_date        DATE          NOT NULL,
    supplier_id     CHAR(36)      NOT NULL,
    stock_id        CHAR(36)      NULL,
    payment_term_id CHAR(36)      NULL,
    expected_date   DATE          NULL,
    description     TEXT          NULL,
    sub_total       DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Mới, 2=Đã gửi NCC, 3=NCC xác nhận, 4=Hoàn thành, 5=Hủy',
    branch_id       CHAR(36)      NOT NULL,
    created_by      VARCHAR(36)   NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modified_by     VARCHAR(36)   NULL,
    modified_at     DATETIME      NULL,
    INDEX idx_ref_date (ref_date),
    INDEX idx_supplier (supplier_id),
    INDEX idx_status (status)
);
```

### 7.2 Bảng `pu_order_details` — Chi tiết đơn mua hàng

```sql
CREATE TABLE pu_order_details (
    id              CHAR(36)      PRIMARY KEY,
    order_id        CHAR(36)      NOT NULL,
    line_no         INT           NOT NULL DEFAULT 1,
    item_id         CHAR(36)      NOT NULL,
    unit_id         CHAR(36)      NOT NULL,
    qty             DECIMAL(18,4) NOT NULL,
    unit_price      DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate        DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    qty_received    DECIMAL(18,4) NOT NULL DEFAULT 0,
    description     VARCHAR(500)  NULL,
    FOREIGN KEY (order_id) REFERENCES pu_orders(id) ON DELETE CASCADE,
    INDEX idx_order (order_id)
);
```

### 7.3 Bảng `pu_invoices` — Hóa đơn mua hàng

```sql
CREATE TABLE pu_invoices (
    id               CHAR(36)      PRIMARY KEY,
    ref_no           VARCHAR(50)   NOT NULL,
    ref_date         DATE          NOT NULL,
    invoice_no       VARCHAR(50)   NULL  COMMENT 'Số HĐ của NCC',
    invoice_date     DATE          NULL,
    supplier_id      CHAR(36)      NOT NULL,
    order_id         CHAR(36)      NULL,
    stock_id         CHAR(36)      NULL,
    payment_term_id  CHAR(36)      NULL,
    payment_method   TINYINT       NOT NULL DEFAULT 3,
    due_date         DATE          NULL,
    sub_total        DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount       DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount     DECIMAL(18,4) NOT NULL DEFAULT 0,
    paid_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    remaining_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    status           TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Nháp, 2=Đã nhận, 3=TT một phần, 4=Đã TT, 5=Hủy',
    is_posted        TINYINT(1)    NOT NULL DEFAULT 0,
    description      TEXT          NULL,
    branch_id        CHAR(36)      NOT NULL,
    created_by       VARCHAR(36)   NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modified_by      VARCHAR(36)   NULL,
    modified_at      DATETIME      NULL,
    INDEX idx_ref_no (ref_no),
    INDEX idx_ref_date (ref_date),
    INDEX idx_supplier (supplier_id),
    INDEX idx_status (status)
);
```

### 7.4 Bảng `pu_invoice_details` — Chi tiết hóa đơn mua hàng

```sql
CREATE TABLE pu_invoice_details (
    id              CHAR(36)      PRIMARY KEY,
    invoice_id      CHAR(36)      NOT NULL,
    line_no         INT           NOT NULL DEFAULT 1,
    item_id         CHAR(36)      NOT NULL,
    unit_id         CHAR(36)      NOT NULL,
    qty             DECIMAL(18,4) NOT NULL,
    unit_price      DECIMAL(18,4) NOT NULL DEFAULT 0,
    discount_rate   DECIMAL(10,6) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_rate        DECIMAL(10,6) NOT NULL DEFAULT 0,
    tax_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    description     VARCHAR(500)  NULL,
    FOREIGN KEY (invoice_id) REFERENCES pu_invoices(id) ON DELETE CASCADE,
    INDEX idx_invoice (invoice_id),
    INDEX idx_item (item_id)
);
```

### 7.5 Bảng `pu_returns` — Phiếu trả hàng mua

```sql
CREATE TABLE pu_returns (
    id              CHAR(36)      PRIMARY KEY,
    ref_no          VARCHAR(50)   NOT NULL,
    ref_date        DATE          NOT NULL,
    invoice_id      CHAR(36)      NULL,
    supplier_id     CHAR(36)      NOT NULL,
    stock_id        CHAR(36)      NOT NULL,
    return_method   TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Hoàn tiền, 2=Trừ công nợ',
    total_amount    DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT       NOT NULL DEFAULT 1,
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      VARCHAR(36)   NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

### 7.6 Bảng `pu_supplier_debts` — Công nợ nhà cung cấp

```sql
CREATE TABLE pu_supplier_debts (
    id               CHAR(36)      PRIMARY KEY,
    supplier_id      CHAR(36)      NOT NULL,
    invoice_id       CHAR(36)      NOT NULL,
    invoice_date     DATE          NOT NULL,
    due_date         DATE          NULL,
    original_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    paid_amount      DECIMAL(18,4) NOT NULL DEFAULT 0,
    remaining_amount DECIMAL(18,4) NOT NULL DEFAULT 0,
    status           TINYINT       NOT NULL DEFAULT 1,
    branch_id        CHAR(36)      NOT NULL,
    INDEX idx_supplier (supplier_id),
    INDEX idx_due_date (due_date),
    INDEX idx_status (status)
);
```

### 7.7 Bảng `pu_payments` — Thanh toán cho nhà cung cấp

```sql
CREATE TABLE pu_payments (
    id              CHAR(36)      PRIMARY KEY,
    ref_no          VARCHAR(50)   NOT NULL,
    ref_date        DATE          NOT NULL,
    supplier_id     CHAR(36)      NOT NULL,
    payment_method  TINYINT       NOT NULL DEFAULT 2,
    amount          DECIMAL(18,4) NOT NULL,
    bank_account_id CHAR(36)      NULL,
    description     TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      VARCHAR(36)   NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

---

## 8. MODULE QUỸ

### 8.1 Bảng `ca_receipts` — Phiếu thu

```sql
CREATE TABLE ca_receipts (
    id              CHAR(36)      PRIMARY KEY,
    ref_no          VARCHAR(50)   NOT NULL,
    ref_date        DATE          NOT NULL,
    receipt_type    TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Thu KH, 2=Thu khác',
    object_id       CHAR(36)      NULL  COMMENT 'KH / nhân viên...',
    object_type     TINYINT       NULL,
    amount          DECIMAL(18,4) NOT NULL,
    fund_type       TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Tiền mặt, 2=Ngân hàng',
    bank_account_id CHAR(36)      NULL,
    account_number  VARCHAR(20)   NOT NULL DEFAULT '111',
    description     TEXT          NULL,
    source_ref_id   CHAR(36)      NULL,
    source_ref_type VARCHAR(20)   NULL,
    is_posted       TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id       CHAR(36)      NOT NULL,
    created_by      VARCHAR(36)   NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ref_date (ref_date),
    INDEX idx_object (object_id),
    INDEX idx_fund_type (fund_type)
);
```

### 8.2 Bảng `ca_payments` — Phiếu chi

```sql
CREATE TABLE ca_payments (
    id              CHAR(36)      PRIMARY KEY,
    ref_no          VARCHAR(50)   NOT NULL,
    ref_date        DATE          NOT NULL,
    payment_type    TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Trả NCC, 2=Chi khác, 3=Tạm ứng',
    object_id       CHAR(36)      NULL,
    object_type     TINYINT       NULL,
    amount          DECIMAL(18,4) NOT NULL,
    fund_type       TINYINT       NOT NULL DEFAULT 1,
    bank_account_id CHAR(36)      NULL,
    account_number  VARCHAR(20)   NOT NULL DEFAULT '111',
    description     TEXT          NULL,
    source_ref_id   CHAR(36)      NULL,
    source_ref_type VARCHAR(20)   NULL,
    is_posted       TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id       CHAR(36)      NOT NULL,
    created_by      VARCHAR(36)   NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ref_date (ref_date),
    INDEX idx_object (object_id)
);
```

### 8.3 Bảng `ca_fund_balances` — Số dư quỹ

```sql
CREATE TABLE ca_fund_balances (
    id              CHAR(36)      PRIMARY KEY,
    fiscal_year     SMALLINT      NOT NULL,
    period          TINYINT       NOT NULL,
    fund_type       TINYINT       NOT NULL  COMMENT '1=Tiền mặt, 2=Ngân hàng',
    bank_account_id CHAR(36)      NULL,
    opening_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_receipt   DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_payment   DECIMAL(18,4) NOT NULL DEFAULT 0,
    closing_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id       CHAR(36)      NOT NULL,
    UNIQUE KEY uk_fund (fiscal_year, period, fund_type, bank_account_id, branch_id)
);
```

### 8.4 Bảng `ba_reconciles` — Đối chiếu ngân hàng

```sql
CREATE TABLE ba_reconciles (
    id                CHAR(36)      PRIMARY KEY,
    bank_account_id   CHAR(36)      NOT NULL,
    period_from       DATE          NOT NULL,
    period_to         DATE          NOT NULL,
    statement_balance DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Số dư sao kê',
    book_balance      DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Số dư sổ sách',
    difference        DECIMAL(18,4) NOT NULL DEFAULT 0,
    status            TINYINT       NOT NULL DEFAULT 1  COMMENT '1=Chưa đối chiếu, 2=Đã đối chiếu',
    branch_id         CHAR(36)      NOT NULL,
    created_by        VARCHAR(36)   NOT NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

---

## 9. MODULE NGƯỜI DÙNG & PHÂN QUYỀN

### 9.1 Bảng `usr_users` — Tài khoản người dùng

```sql
CREATE TABLE usr_users (
    id            CHAR(36)     PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name     VARCHAR(255) NOT NULL,
    email         VARCHAR(100) NULL UNIQUE,
    phone         VARCHAR(20)  NULL,
    avatar        VARCHAR(500) NULL,
    employee_id   CHAR(36)     NULL  COMMENT 'Liên kết nhân viên',
    branch_id     CHAR(36)     NULL  COMMENT 'Chi nhánh mặc định',
    last_login    DATETIME     NULL,
    is_system     TINYINT(1)   NOT NULL DEFAULT 0  COMMENT 'Tài khoản hệ thống',
    created_by    VARCHAR(36)  NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modified_by   VARCHAR(36)  NULL,
    modified_at   DATETIME     NULL,
    is_inactive   TINYINT(1)   NOT NULL DEFAULT 0,
    INDEX idx_username (username),
    INDEX idx_email (email)
);
```

### 9.2 Bảng `usr_roles` — Vai trò

```sql
CREATE TABLE usr_roles (
    id          CHAR(36)     PRIMARY KEY,
    code        VARCHAR(50)  NOT NULL UNIQUE,
    name        VARCHAR(255) NOT NULL,
    description TEXT         NULL,
    is_system   TINYINT(1)   NOT NULL DEFAULT 0,
    created_by  VARCHAR(36)  NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_inactive TINYINT(1)   NOT NULL DEFAULT 0
);
```

**Vai trò mặc định:**
- `ADMIN` — Quản trị viên hệ thống
- `ACCOUNTANT` — Kế toán
- `WAREHOUSE` — Thủ kho
- `SALES` — Nhân viên bán hàng
- `PURCHASE` — Nhân viên mua hàng
- `MANAGER` — Quản lý

### 9.3 Bảng `usr_permissions` — Danh sách quyền

```sql
CREATE TABLE usr_permissions (
    id          CHAR(36)     PRIMARY KEY,
    module      VARCHAR(50)  NOT NULL  COMMENT 'accounting, inventory, sales, purchase, fund...',
    resource    VARCHAR(100) NOT NULL  COMMENT 'invoice, order, inward...',
    action      VARCHAR(20)  NOT NULL  COMMENT 'view, create, edit, delete, approve, export',
    code        VARCHAR(150) NOT NULL  UNIQUE  COMMENT 'VD: sales.invoice.create',
    description VARCHAR(255) NOT NULL,
    UNIQUE KEY uk_permission (module, resource, action)
);
```

### 9.4 Bảng `usr_user_roles` — Gán người dùng vào vai trò

```sql
CREATE TABLE usr_user_roles (
    user_id     CHAR(36)     NOT NULL,
    role_id     CHAR(36)     NOT NULL,
    branch_id   CHAR(36)     NULL  COMMENT 'NULL = áp dụng tất cả chi nhánh',
    granted_by  CHAR(36)     NOT NULL,
    granted_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, role_id, branch_id),
    FOREIGN KEY (user_id) REFERENCES usr_users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES usr_roles(id)
);
```

### 9.5 Bảng `usr_role_permissions` — Gán quyền cho vai trò

```sql
CREATE TABLE usr_role_permissions (
    role_id       CHAR(36) NOT NULL,
    permission_id CHAR(36) NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES usr_roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES usr_permissions(id)
);
```

### 9.6 Bảng `usr_sessions` — Phiên đăng nhập

```sql
CREATE TABLE usr_sessions (
    id          CHAR(36)     PRIMARY KEY,
    user_id     CHAR(36)     NOT NULL,
    token       VARCHAR(500) NOT NULL,
    ip_address  VARCHAR(45)  NULL,
    user_agent  TEXT         NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at  DATETIME     NOT NULL,
    is_revoked  TINYINT(1)   NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES usr_users(id),
    INDEX idx_user (user_id),
    INDEX idx_token (token(100)),
    INDEX idx_expires (expires_at)
);
```

---

## 10. MODULE AUDIT LOG

### 10.1 Bảng `log_activities` — Nhật ký hoạt động

```sql
CREATE TABLE log_activities (
    id           CHAR(36)     PRIMARY KEY,
    user_id      CHAR(36)     NOT NULL,
    username     VARCHAR(50)  NOT NULL,
    module       VARCHAR(50)  NOT NULL,
    action       VARCHAR(20)  NOT NULL  COMMENT 'create, update, delete, view, approve, cancel, post',
    entity_type  VARCHAR(100) NOT NULL  COMMENT 'Tên bảng / đối tượng',
    entity_id    CHAR(36)     NULL,
    entity_code  VARCHAR(100) NULL      COMMENT 'Mã chứng từ / mã hàng...',
    description  VARCHAR(500) NULL,
    ip_address   VARCHAR(45)  NULL,
    user_agent   TEXT         NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    branch_id    CHAR(36)     NULL,
    INDEX idx_user (user_id),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_created (created_at),
    INDEX idx_module (module)
);
```

### 10.2 Bảng `log_field_changes` — Thay đổi chi tiết theo trường

```sql
CREATE TABLE log_field_changes (
    id           CHAR(36)     PRIMARY KEY,
    activity_id  CHAR(36)     NOT NULL,
    entity_type  VARCHAR(100) NOT NULL,
    entity_id    CHAR(36)     NOT NULL,
    field_name   VARCHAR(100) NOT NULL,
    old_value    TEXT         NULL,
    new_value    TEXT         NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (activity_id) REFERENCES log_activities(id) ON DELETE CASCADE,
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_activity (activity_id)
);
```

### 10.3 Bảng `sys_auto_numbers` — Tự động đánh số chứng từ

```sql
CREATE TABLE sys_auto_numbers (
    id           CHAR(36)     PRIMARY KEY,
    doc_type     VARCHAR(50)  NOT NULL  COMMENT 'SALE_INV, PU_INV, IN_INWARD...',
    prefix       VARCHAR(20)  NOT NULL  DEFAULT '',
    current_no   INT UNSIGNED NOT NULL  DEFAULT 0,
    year_reset   TINYINT(1)   NOT NULL  DEFAULT 1  COMMENT 'Reset mỗi năm',
    branch_id    CHAR(36)     NOT NULL,
    UNIQUE KEY uk_doctype_branch (doc_type, branch_id)
);
```

---

## 11. QUAN HỆ GIỮA CÁC MODULE

```
account_objects ──────────────────────────────────────────────┐
   ├──(customer_id)── sa_invoices ──(item_id)── in_items      │
   │                       └──── sa_payments                   │
   │                       └──── sa_customer_debts             │
   │                       └──── in_outwards (xuất kho bán)    │
   │                                                           │
   ├──(supplier_id)── pu_invoices ──(item_id)── in_items      │
   │                       └──── pu_payments                   │
   │                       └──── pu_supplier_debts             │
   │                       └──── in_inwards (nhập kho mua)     │
   │                                                           │
   └──(object_id)──── ca_receipts / ca_payments               │
                          └──── ac_vouchers (bút toán)         │
                                                               │
branches ──(branch_id)── [tất cả các bảng giao dịch] ────────┘
   └── in_stocks ──(stock_id)── in_inwards / in_outwards
                           └── in_stock_balances ── in_items

usr_users ──(created_by)── [tất cả bảng có audit]
   ├── usr_user_roles ── usr_roles
   │                         └── usr_role_permissions ── usr_permissions
   └── usr_sessions

log_activities ──(user_id)── usr_users
   └── log_field_changes
```

---

## 12. INDEX & HIỆU NĂNG

### Chiến lược index

| Cột thường query | Index |
|-----------------|-------|
| `ref_date` trên bảng giao dịch | INDEX riêng |
| `customer_id`, `supplier_id` | INDEX riêng |
| `status` | INDEX riêng (low cardinality, cân nhắc) |
| `branch_id` + `ref_date` | Composite INDEX |
| `item_id` trên các bảng detail | INDEX riêng |
| `created_at` trên log tables | INDEX riêng |
| Cột sort thường dùng | Thêm vào composite |

### Phân vùng (Partitioning) — áp dụng khi dữ liệu lớn

```sql
-- Phân vùng bảng log theo năm
ALTER TABLE log_activities
PARTITION BY RANGE (YEAR(created_at)) (
    PARTITION p2024 VALUES LESS THAN (2025),
    PARTITION p2025 VALUES LESS THAN (2026),
    PARTITION p2026 VALUES LESS THAN (2027),
    PARTITION pmax  VALUES LESS THAN MAXVALUE
);
```

---

## 13. DỮ LIỆU MỒI (SEED DATA)

### Tài khoản hệ thống

```sql
INSERT INTO usr_users (id, username, password_hash, full_name, is_system)
VALUES (UUID(), 'admin', '<bcrypt_hash>', 'Quản trị viên', 1);
```

### Đơn vị tính mặc định

```sql
INSERT INTO in_units (id, name) VALUES
(UUID(), 'Cái'), (UUID(), 'Chiếc'), (UUID(), 'Hộp'),
(UUID(), 'Thùng'), (UUID(), 'Kg'), (UUID(), 'Lít'),
(UUID(), 'Bộ'), (UUID(), 'Cuộn'), (UUID(), 'Tờ');
```

### Điều khoản thanh toán

```sql
INSERT INTO payment_terms (id, code, name, due_days) VALUES
(UUID(), 'CASH', 'Thanh toán ngay', 0),
(UUID(), 'NET15', 'Net 15 ngày', 15),
(UUID(), 'NET30', 'Net 30 ngày', 30),
(UUID(), 'NET60', 'Net 60 ngày', 60);
```

### Tiền tệ

```sql
INSERT INTO currencies (code, name, symbol, exchange_rate, is_default) VALUES
('VND', 'Việt Nam Đồng', '₫', 1.000000, 1),
('USD', 'US Dollar', '$', 25400.000000, 0);
```

---

## PHỤ LỤC: TỔNG SỐ BẢNG DỰ KIẾN

| Module | Số bảng |
|--------|---------|
| Danh mục chung | 7 |
| Kế toán | 5 |
| Kho hàng | 12 |
| Bán hàng | 8 |
| Mua hàng | 7 |
| Quỹ | 4 |
| Người dùng & Phân quyền | 6 |
| Audit Log & Cấu hình | 3 |
| **Tổng cộng** | **52** |

---

*Tài liệu này mô tả cấu trúc database dự kiến cho TS Portal v1.0. Tham khảo từ MISA Thiết Bị 2023 (~680 bảng) và điều chỉnh cho phù hợp với MySQL/MariaDB trên môi trường XAMPP.*
