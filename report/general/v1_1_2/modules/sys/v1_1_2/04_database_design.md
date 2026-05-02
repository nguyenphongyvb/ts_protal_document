# MODULE SYS — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** profile_groups thêm `applies_to`; `sys_inventory_policy` mới; kho nay nằm trong INV nhưng có ràng buộc branch

---

## I. DANH SÁCH BẢNG

| Bảng | Loại | Thay đổi từ v1.1 |
|------|------|------------------|
| `sys_branches` | Master | Không đổi |
| `sys_profiles` | Master | Không đổi |
| `sys_profile_types` | Pivot | Không đổi |
| `sys_profile_groups` | Master | **Thêm** cột `applies_to` |
| `sys_profile_group_members` | Pivot | **Mới** — gán profile vào nhóm (nhiều-nhiều) |
| `sys_banks` | Master | Không đổi |
| `sys_bank_accounts` | Master | Không đổi |
| `sys_payment_terms` | Master | Không đổi |
| `sys_currencies` | Master | Không đổi |
| `sys_document_sequences` | Config | Không đổi |
| `sys_inventory_policy` | Config | **Mới** — chính sách tồn kho per chi nhánh |

> **Lưu ý:** Bảng `inv_warehouses` nằm trong module INV nhưng có `branch_id NOT NULL` FK → `sys_branches.id`.

---

## II. THIẾT KẾ CHI TIẾT

### `sys_branches` *(không đổi)*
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

### `sys_profile_groups` *(cập nhật — thêm applies_to)*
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

### `sys_profile_group_members` *(MỚI — quan hệ nhiều-nhiều)*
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

> **Lưu ý v1.1:** Trong v1.1 trường `group_id` nằm thẳng trong `sys_profiles` chỉ cho phép 1 nhóm. v1.1.2 chuyển sang bảng pivot để hỗ trợ nhiều nhóm cho 1 profile.
> Giữ lại `sys_profiles.group_id` như nhóm chính (primary group) để tương thích, tuy nhiên khuyến nghị dùng bảng pivot.

### `sys_inventory_policy` *(MỚI — cấu hình tồn kho âm)*
```sql
CREATE TABLE sys_inventory_policy (
    id                    CHAR(36)   NOT NULL,
    branch_id             CHAR(36)   NOT NULL,
    allow_negative_stock  TINYINT(1) NOT NULL DEFAULT 0
                          COMMENT '0=Chặn xuất kho khi tồn < 0; 1=Cho phép nhưng cảnh báo',
    warn_below_zero       TINYINT(1) NOT NULL DEFAULT 1
                          COMMENT 'Gửi notification khi tồn kho âm',
    warn_below_min        TINYINT(1) NOT NULL DEFAULT 1
                          COMMENT 'Gửi notification khi tồn dưới mức tối thiểu',
    updated_by            CHAR(36)   NULL,
    updated_at            DATETIME   NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_branch (branch_id),
    FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. MIGRATION TỪ V1.1

```sql
-- 1. Thêm cột applies_to vào sys_profile_groups
ALTER TABLE sys_profile_groups
  ADD COLUMN applies_to ENUM('CUSTOMER','SUPPLIER','EMPLOYEE','ALL')
    NOT NULL DEFAULT 'ALL' AFTER description;

-- 2. Tạo bảng sys_profile_group_members
CREATE TABLE sys_profile_group_members (...); -- xem trên

-- 3. Migrate dữ liệu group_id từ sys_profiles sang pivot
INSERT INTO sys_profile_group_members (group_id, profile_id, assigned_by, assigned_at)
SELECT group_id, id, created_by, created_at
FROM sys_profiles
WHERE group_id IS NOT NULL;

-- 4. Tạo bảng sys_inventory_policy
CREATE TABLE sys_inventory_policy (...); -- xem trên

-- 5. Seed policy cho mỗi chi nhánh
INSERT INTO sys_inventory_policy (id, branch_id, allow_negative_stock)
SELECT UUID(), id, 0 FROM sys_branches WHERE is_active = 1;
```

---

## IV. SEED DATA

```sql
-- Nhóm Profile mẫu
INSERT INTO sys_profile_groups (id, code, name, applies_to) VALUES
(UUID(), 'KH_VIP',   'Khách hàng VIP',       'CUSTOMER'),
(UUID(), 'KH_LE',    'Khách hàng lẻ',         'CUSTOMER'),
(UUID(), 'KH_SIU',   'Khách hàng sỉ',         'CUSTOMER'),
(UUID(), 'NCC_A',    'Nhà cung cấp cấp A',    'SUPPLIER'),
(UUID(), 'NV_KD',    'Nhân viên kinh doanh',  'EMPLOYEE'),
(UUID(), 'NV_HC',    'Nhân viên hành chính',  'EMPLOYEE');
```
