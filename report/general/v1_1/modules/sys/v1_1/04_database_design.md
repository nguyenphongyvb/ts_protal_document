# MODULE SYS — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. DANH SÁCH BẢNG

| Bảng | Loại | Thay đổi từ v3 |
|------|------|----------------|
| `sys_branches` | Master | Đổi tên từ `branches` |
| `sys_profiles` | Master | Đổi tên + mở rộng từ `partners` |
| `sys_profile_types` | Pivot | **Mới** — thay thế `partner_type` |
| `sys_profile_groups` | Master | Đổi tên từ `partner_groups` |
| `sys_banks` | Master | Đổi tên từ `banks` |
| `sys_bank_accounts` | Master | Đổi tên từ `bank_accounts` |
| `sys_payment_terms` | Master | Đổi tên từ `payment_terms` |
| `sys_currencies` | Master | Đổi tên từ `currencies` |
| `sys_document_sequences` | Config | Đổi tên từ `system_document_sequences` |

---

## II. THIẾT KẾ CHI TIẾT

### `sys_branches`
```sql
CREATE TABLE sys_branches (
    id           CHAR(36)     NOT NULL,
    code         VARCHAR(20)  NOT NULL,
    name         VARCHAR(255) NOT NULL,
    address      VARCHAR(500) NULL,
    phone        VARCHAR(50)  NULL,
    email        VARCHAR(100) NULL,
    tax_code     VARCHAR(20)  NULL,
    is_default   TINYINT(1)   NOT NULL DEFAULT 0,
    sort_order   INT          NOT NULL DEFAULT 0,
    sync_status  VARCHAR(50)  NOT NULL DEFAULT 'local',
    deleted_at   DATETIME     NULL,
    created_by   CHAR(36)     NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by   CHAR(36)     NULL,
    updated_at   DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active    TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code),
    INDEX idx_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_profiles` *(thay thế partners — mở rộng)*
```sql
CREATE TABLE sys_profiles (
    id                   CHAR(36)      NOT NULL,
    code                 VARCHAR(25)   NOT NULL,
    name                 VARCHAR(255)  NOT NULL,
    entity_type          ENUM('individual','organization') NOT NULL DEFAULT 'individual',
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
    sync_status          VARCHAR(50)   NOT NULL DEFAULT 'local',
    deleted_at           DATETIME      NULL,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active            TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id),
    INDEX idx_name       (name),
    INDEX idx_tax_code   (tax_code),
    INDEX idx_branch     (branch_id),
    INDEX idx_updated_at (updated_at),
    CONSTRAINT fk_profile_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_profile_types` *(MỚI — thay partner_type)*
```sql
CREATE TABLE sys_profile_types (
    profile_id    CHAR(36)    NOT NULL,
    type_code     VARCHAR(20) NOT NULL
                  COMMENT 'CUSTOMER|SUPPLIER|EMPLOYEE|CARRIER|OTHER',
    assigned_by   CHAR(36)    NOT NULL,
    assigned_at   DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (profile_id, type_code),
    FOREIGN KEY (profile_id) REFERENCES sys_profiles(id) ON DELETE CASCADE,
    INDEX idx_type_code (type_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_profile_groups`
```sql
CREATE TABLE sys_profile_groups (
    id          CHAR(36)     NOT NULL,
    code        VARCHAR(20)  NOT NULL,
    name        VARCHAR(255) NOT NULL,
    description TEXT         NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_banks`
```sql
CREATE TABLE sys_banks (
    id         CHAR(36)     NOT NULL,
    code       VARCHAR(20)  NOT NULL,
    name       VARCHAR(255) NOT NULL,
    short_name VARCHAR(50)  NULL,
    swift_code VARCHAR(20)  NULL,
    is_active  TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_bank_accounts`
```sql
CREATE TABLE sys_bank_accounts (
    id               CHAR(36)      NOT NULL,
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
    PRIMARY KEY (id),
    FOREIGN KEY (bank_id)   REFERENCES sys_banks(id),
    FOREIGN KEY (branch_id) REFERENCES sys_branches(id),
    INDEX idx_branch (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_payment_terms`
```sql
CREATE TABLE sys_payment_terms (
    id               CHAR(36)     NOT NULL,
    code             VARCHAR(20)  NOT NULL,
    name             VARCHAR(255) NOT NULL,
    payment_due_days INT          NOT NULL DEFAULT 0,
    description      TEXT         NULL,
    is_active        TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_currencies`
```sql
CREATE TABLE sys_currencies (
    code          CHAR(3)       NOT NULL,
    name          VARCHAR(100)  NOT NULL,
    symbol        VARCHAR(10)   NULL,
    exchange_rate DECIMAL(18,6) NOT NULL DEFAULT 1,
    is_default    TINYINT(1)    NOT NULL DEFAULT 0,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_document_sequences`
```sql
CREATE TABLE sys_document_sequences (
    id             CHAR(36)     NOT NULL,
    document_type  VARCHAR(50)  NOT NULL,
    prefix         VARCHAR(20)  NOT NULL DEFAULT '',
    current_number INT UNSIGNED NOT NULL DEFAULT 0,
    reset_yearly   TINYINT(1)   NOT NULL DEFAULT 1,
    branch_id      CHAR(36)     NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_type_branch (document_type, branch_id),
    FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. SEED DATA

```sql
-- Chi nhánh đầu tiên
INSERT INTO sys_branches (id,code,name,is_default,created_by)
VALUES (UUID(),'CN_MAIN','Trụ sở chính',1,'<admin_id>');

-- Tiền tệ
INSERT INTO sys_currencies (code,name,symbol,exchange_rate,is_default) VALUES
('VND','Việt Nam Đồng','₫',1.000000,1),
('USD','US Dollar','$',25400.000000,0);

-- Điều khoản thanh toán
INSERT INTO sys_payment_terms (id,code,name,payment_due_days) VALUES
(UUID(),'CASH','Thanh toán ngay',0),
(UUID(),'NET15','Chậm 15 ngày',15),
(UUID(),'NET30','Chậm 30 ngày',30),
(UUID(),'NET60','Chậm 60 ngày',60);

-- Sequences mẫu
INSERT INTO sys_document_sequences (id,document_type,prefix,current_number,reset_yearly,branch_id) VALUES
(UUID(),'SALES_ORDER','DH',0,1,'<branch_id>'),
(UUID(),'SALES_INVOICE','HD',0,1,'<branch_id>'),
(UUID(),'PURCHASE_ORDER','DDH',0,1,'<branch_id>'),
(UUID(),'PURCHASE_INVOICE','HDM',0,1,'<branch_id>'),
(UUID(),'STOCK_RECEIPT','NK',0,1,'<branch_id>'),
(UUID(),'STOCK_ISSUE','XK',0,1,'<branch_id>'),
(UUID(),'CASH_RECEIPT','PT',0,1,'<branch_id>'),
(UUID(),'CASH_PAYMENT','PC',0,1,'<branch_id>'),
(UUID(),'SHIPPING_ORDER','SH',0,1,'<branch_id>'),
(UUID(),'PAYROLL','PL',0,1,'<branch_id>');
```

---

## IV. MIGRATION TỪ V3

```sql
-- 1. Đổi tên bảng
RENAME TABLE partners TO sys_profiles;

-- 2. Thêm cột entity_type
ALTER TABLE sys_profiles
  ADD COLUMN entity_type ENUM('individual','organization') NOT NULL DEFAULT 'individual'
  AFTER name;

-- 3. Tạo bảng sys_profile_types
CREATE TABLE sys_profile_types (...);  -- Xem trên

-- 4. Migrate dữ liệu loại cũ
INSERT INTO sys_profile_types (profile_id, type_code, assigned_by, assigned_at)
SELECT id,
  CASE partner_type
    WHEN 1 THEN 'CUSTOMER'
    WHEN 2 THEN 'SUPPLIER'
    WHEN 3 THEN 'EMPLOYEE'
    ELSE 'OTHER'
  END,
  created_by, created_at
FROM sys_profiles;

-- 5. Xóa cột cũ (sau khi verify)
ALTER TABLE sys_profiles DROP COLUMN partner_type;
```
