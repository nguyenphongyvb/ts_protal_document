# MODULE SYS — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:** Xác nhận rõ ràng `sys_branches` không có `parent_id` (cấu trúc phẳng)

---

## I. DANH SÁCH BẢNG

| Bảng | Loại | Ghi chú |
|------|------|---------|
| `sys_branches` | Master | Không có `parent_id` — cấu trúc phẳng |
| `sys_profiles` | Master | Không đổi |
| `sys_profile_types` | Pivot | Không đổi |
| `sys_profile_groups` | Master | Có cột `applies_to` |
| `sys_profile_group_members` | Pivot | Quan hệ nhiều-nhiều profile ↔ nhóm |
| `sys_banks` | Master | Không đổi |
| `sys_bank_accounts` | Master | Không đổi |
| `sys_payment_terms` | Master | Không đổi |
| `sys_currencies` | Master | Không đổi |
| `sys_document_sequences` | Config | Không đổi |
| `sys_inventory_policy` | Config | Chính sách tồn kho per chi nhánh |
| `sys_file_storage_config` | Config | **MỚI** — Cấu hình lưu trữ file/ảnh (xem module INV) |

> **Lưu ý:** Bảng `inv_warehouses` nằm trong module INV nhưng có `branch_id NOT NULL` FK → `sys_branches.id`.

---

## II. THIẾT KẾ CHI TIẾT

### `sys_branches` *(cấu trúc phẳng — không có parent_id)*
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
    -- KHÔNG có parent_id — cấu trúc tổ chức phẳng (1 cấp)
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code),
    INDEX idx_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

> **Ràng buộc thiết kế:** `sys_branches` cố ý không có `parent_id`. Không hỗ trợ cây chi nhánh.
> Mọi chi nhánh đều ngang cấp nhau. Không tạo FK self-reference cho bảng này.

### `sys_profiles` *(không đổi)*
```sql
CREATE TABLE sys_profiles (
    id           CHAR(36)     NOT NULL,
    code         VARCHAR(50)  NULL,
    entity_type  ENUM('individual','organization') NOT NULL DEFAULT 'organization',
    name         VARCHAR(255) NOT NULL,
    tax_code     VARCHAR(20)  NULL,
    phone        VARCHAR(50)  NULL,
    email        VARCHAR(100) NULL,
    address      VARCHAR(500) NULL,
    credit_limit      DECIMAL(18,4) NOT NULL DEFAULT 0,
    payment_due_days  INT          NOT NULL DEFAULT 0,
    group_id     CHAR(36)     NULL COMMENT 'Nhóm chính (legacy); dùng sys_profile_group_members cho đa nhóm',
    is_active    TINYINT(1)   NOT NULL DEFAULT 1,
    deleted_at   DATETIME     NULL,
    created_by   CHAR(36)     NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by   CHAR(36)     NULL,
    updated_at   DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_name (name),
    INDEX idx_tax_code (tax_code),
    INDEX idx_group (group_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_profile_types` *(không đổi)*
```sql
CREATE TABLE sys_profile_types (
    id          CHAR(36)     NOT NULL,
    profile_id  CHAR(36)     NOT NULL,
    type_code   ENUM('CUSTOMER','SUPPLIER','EMPLOYEE','CARRIER','OTHER') NOT NULL,
    branch_id   CHAR(36)     NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_profile_type (profile_id, type_code),
    FOREIGN KEY (profile_id) REFERENCES sys_profiles(id) ON DELETE CASCADE,
    INDEX idx_type_code (type_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_profile_groups` *(không đổi từ v1.1.2)*
```sql
CREATE TABLE sys_profile_groups (
    id          CHAR(36)     NOT NULL,
    code        VARCHAR(20)  NOT NULL,
    name        VARCHAR(255) NOT NULL,
    description TEXT         NULL,
    applies_to  ENUM('CUSTOMER','SUPPLIER','EMPLOYEE','ALL')
                NOT NULL DEFAULT 'ALL'
                COMMENT 'CUSTOMER=dùng cho bảng giá bán; EMPLOYEE=dùng cho cấu trúc lương; ALL=dùng chung',
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code),
    INDEX idx_applies_to (applies_to)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_profile_group_members` *(không đổi từ v1.1.2)*
```sql
CREATE TABLE sys_profile_group_members (
    group_id    CHAR(36)  NOT NULL,
    profile_id  CHAR(36)  NOT NULL,
    assigned_by CHAR(36)  NOT NULL,
    assigned_at DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (group_id, profile_id),
    FOREIGN KEY (group_id)   REFERENCES sys_profile_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (profile_id) REFERENCES sys_profiles(id) ON DELETE CASCADE,
    INDEX idx_profile (profile_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_inventory_policy` *(không đổi từ v1.1.2)*
```sql
CREATE TABLE sys_inventory_policy (
    id                    CHAR(36)   NOT NULL,
    branch_id             CHAR(36)   NOT NULL,
    allow_negative_stock  TINYINT(1) NOT NULL DEFAULT 0
                          COMMENT '0=Chặn xuất kho khi tồn < 0; 1=Cho phép nhưng cảnh báo',
    warn_below_zero       TINYINT(1) NOT NULL DEFAULT 1,
    warn_below_min        TINYINT(1) NOT NULL DEFAULT 1,
    updated_by            CHAR(36)   NULL,
    updated_at            DATETIME   NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_branch (branch_id),
    FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_file_storage_config` *(MỚI — v1.1.5, dùng bởi module INV)*
```sql
CREATE TABLE sys_file_storage_config (
    id            CHAR(36)     NOT NULL,
    storage_type  ENUM('internal','external') NOT NULL
                  COMMENT 'internal=API nội bộ; external=dịch vụ bên ngoài (S3, Cloudinary...)',
    api_endpoint  VARCHAR(500) NULL  COMMENT 'URL endpoint của storage API',
    api_key       VARCHAR(255) NULL  COMMENT 'API key (lưu encrypted)',
    base_url      VARCHAR(500) NULL  COMMENT 'Base URL public để hiển thị ảnh',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    branch_id     CHAR(36)     NULL  COMMENT 'NULL = cấu hình toàn tổ chức',
    updated_by    CHAR(36)     NULL,
    updated_at    DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_storage_type (storage_type),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_banks` *(không đổi)*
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

### `sys_bank_accounts` *(không đổi)*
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
    INDEX idx_branch (branch_id),
    CONSTRAINT fk_ba_bank   FOREIGN KEY (bank_id)   REFERENCES sys_banks(id),
    CONSTRAINT fk_ba_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `sys_payment_terms` *(không đổi)*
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

### `sys_currencies` *(không đổi)*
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

### `sys_document_sequences` *(không đổi)*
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
    CONSTRAINT fk_ds_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. SEED DATA

```sql
-- Chi nhánh mặc định
INSERT INTO sys_branches (id, code, name, is_default, sort_order, created_by, created_at) VALUES
(UUID(), 'HO', 'Hội sở chính', 1, 1, 'system', NOW());

-- Nhóm Profile mẫu
INSERT INTO sys_profile_groups (id, code, name, applies_to) VALUES
(UUID(), 'KH_VIP',   'Khách hàng VIP',       'CUSTOMER'),
(UUID(), 'KH_LE',    'Khách hàng lẻ',         'CUSTOMER'),
(UUID(), 'KH_SI',    'Khách hàng sỉ',         'CUSTOMER'),
(UUID(), 'NCC_A',    'Nhà cung cấp cấp A',    'SUPPLIER'),
(UUID(), 'NV_KD',    'Nhân viên kinh doanh',  'EMPLOYEE'),
(UUID(), 'NV_HC',    'Nhân viên hành chính',  'EMPLOYEE');

-- Cấu hình lưu trữ file mặc định (external)
INSERT INTO sys_file_storage_config (id, storage_type, base_url, is_active) VALUES
(UUID(), 'external', 'https://files.example.com', 1);
```

---

## IV. MIGRATION TỪ V1.1.3

Không có thay đổi schema trong v1.1.5 cho các bảng SYS hiện có.

```sql
-- Thêm bảng sys_file_storage_config (mới trong v1.1.5)
CREATE TABLE sys_file_storage_config (...); -- xem trên

-- Nếu môi trường cũ có parent_id trong sys_branches (trước v1.1):
ALTER TABLE sys_branches DROP COLUMN IF EXISTS parent_id;
```
