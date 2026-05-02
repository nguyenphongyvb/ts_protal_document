# MODULE USR — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** +3 bảng mới: usr_user_groups, usr_user_group_members, usr_user_group_roles, usr_user_custom_permissions

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1 |
|------|------------------|
| `usr_users` | Không đổi |
| `usr_roles` | Không đổi |
| `usr_permissions` | Thêm permissions mới cho product |
| `usr_role_permissions` | Không đổi |
| `usr_user_org_roles` | Không đổi |
| `usr_user_branch_roles` | Không đổi |
| `usr_user_branch_memberships` | Không đổi |
| `usr_user_sessions` | Không đổi |
| `usr_user_groups` | **Mới** |
| `usr_user_group_members` | **Mới** |
| `usr_user_group_roles` | **Mới** |
| `usr_user_custom_permissions` | **Mới** |

---

## II. THIẾT KẾ CHI TIẾT

### `usr_users` *(không đổi)*
```sql
CREATE TABLE usr_users (
    id               CHAR(36)     NOT NULL,
    username         VARCHAR(100) NOT NULL,
    email            VARCHAR(100) NOT NULL,
    password_hash    VARCHAR(255) NOT NULL,
    profile_id       CHAR(36)     NOT NULL COMMENT 'FK → sys_profiles.id — bắt buộc',
    is_system_admin  TINYINT(1)   NOT NULL DEFAULT 0,
    default_branch_id CHAR(36)    NULL,
    last_login_at    DATETIME     NULL,
    created_by       CHAR(36)     NOT NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by       CHAR(36)     NULL,
    updated_at       DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active        TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_username (username),
    UNIQUE KEY uk_email (email),
    INDEX idx_profile (profile_id),
    CONSTRAINT fk_user_profile FOREIGN KEY (profile_id) REFERENCES sys_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_roles` *(không đổi)*
```sql
CREATE TABLE usr_roles (
    id          CHAR(36)     NOT NULL,
    code        VARCHAR(50)  NOT NULL,
    name        VARCHAR(255) NOT NULL,
    scope       ENUM('org','branch') NOT NULL DEFAULT 'branch',
    description TEXT         NULL,
    is_system   TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Role hệ thống — không xóa được',
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_permissions` *(thêm records mới)*
```sql
CREATE TABLE usr_permissions (
    id          CHAR(36)     NOT NULL,
    code        VARCHAR(100) NOT NULL COMMENT 'Format: module.feature.action',
    module      VARCHAR(50)  NOT NULL,
    feature     VARCHAR(50)  NOT NULL,
    action      VARCHAR(50)  NOT NULL,
    description VARCHAR(500) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code),
    INDEX idx_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_org_roles` *(không đổi)*
```sql
CREATE TABLE usr_user_org_roles (
    id         CHAR(36)   NOT NULL,
    user_id    CHAR(36)   NOT NULL,
    role_id    CHAR(36)   NOT NULL,
    granted_by CHAR(36)   NOT NULL,
    granted_at DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_user_role (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES usr_users(id),
    FOREIGN KEY (role_id) REFERENCES usr_roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_branch_roles` *(không đổi)*
```sql
CREATE TABLE usr_user_branch_roles (
    id         CHAR(36)   NOT NULL,
    user_id    CHAR(36)   NOT NULL,
    branch_id  CHAR(36)   NOT NULL,
    role_id    CHAR(36)   NOT NULL,
    granted_by CHAR(36)   NOT NULL,
    granted_at DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_user_branch_role (user_id, branch_id, role_id),
    FOREIGN KEY (user_id)   REFERENCES usr_users(id),
    FOREIGN KEY (branch_id) REFERENCES sys_branches(id),
    FOREIGN KEY (role_id)   REFERENCES usr_roles(id),
    INDEX idx_branch (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_branch_memberships` *(không đổi)*
```sql
CREATE TABLE usr_user_branch_memberships (
    user_id    CHAR(36)   NOT NULL,
    branch_id  CHAR(36)   NOT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, branch_id),
    FOREIGN KEY (user_id)   REFERENCES usr_users(id),
    FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_groups` *(MỚI)*
```sql
CREATE TABLE usr_user_groups (
    id          CHAR(36)     NOT NULL,
    code        VARCHAR(50)  NOT NULL,
    name        VARCHAR(255) NOT NULL,
    description TEXT         NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_by  CHAR(36)     NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by  CHAR(36)     NULL,
    updated_at  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_group_members` *(MỚI)*
```sql
CREATE TABLE usr_user_group_members (
    group_id    CHAR(36)   NOT NULL,
    user_id     CHAR(36)   NOT NULL,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    added_by    CHAR(36)   NOT NULL,
    added_at    DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (group_id, user_id),
    FOREIGN KEY (group_id) REFERENCES usr_user_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES usr_users(id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_group_roles` *(MỚI)*
```sql
CREATE TABLE usr_user_group_roles (
    id         CHAR(36)   NOT NULL,
    group_id   CHAR(36)   NOT NULL,
    role_id    CHAR(36)   NOT NULL,
    branch_id  CHAR(36)   NULL COMMENT 'NULL = áp dụng org-level; NOT NULL = áp dụng branch-level',
    granted_by CHAR(36)   NOT NULL,
    granted_at DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_group_role_branch (group_id, role_id, branch_id),
    FOREIGN KEY (group_id) REFERENCES usr_user_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id)  REFERENCES usr_roles(id),
    FOREIGN KEY (branch_id) REFERENCES sys_branches(id),
    INDEX idx_group (group_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_custom_permissions` *(MỚI)*
```sql
CREATE TABLE usr_user_custom_permissions (
    id            CHAR(36)     NOT NULL,
    user_id       CHAR(36)     NOT NULL,
    permission_id CHAR(36)     NOT NULL,
    branch_id     CHAR(36)     NULL COMMENT 'NULL = áp dụng org-level',
    effect        ENUM('grant','deny') NOT NULL DEFAULT 'grant'
                  COMMENT 'grant=thêm quyền; deny=chặn quyền kể cả từ role',
    reason        VARCHAR(500) NULL COMMENT 'Lý do cấp/thu hồi quyền custom',
    granted_by    CHAR(36)     NOT NULL,
    granted_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at    DATETIME     NULL COMMENT 'NULL = không hết hạn',
    PRIMARY KEY (id),
    UNIQUE KEY uk_user_perm_branch (user_id, permission_id, branch_id, effect),
    FOREIGN KEY (user_id)       REFERENCES usr_users(id),
    FOREIGN KEY (permission_id) REFERENCES usr_permissions(id),
    FOREIGN KEY (branch_id)     REFERENCES sys_branches(id),
    INDEX idx_user (user_id),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_sessions` *(không đổi)*
```sql
CREATE TABLE usr_user_sessions (
    id           CHAR(36)     NOT NULL,
    user_id      CHAR(36)     NOT NULL,
    token_hash   VARCHAR(64)  NOT NULL COMMENT 'SHA-256 hash của JWT',
    refresh_hash VARCHAR(64)  NULL,
    ip_address   VARCHAR(45)  NULL,
    user_agent   VARCHAR(500) NULL,
    expires_at   DATETIME     NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revoked_at   DATETIME     NULL,
    PRIMARY KEY (id),
    INDEX idx_token  (token_hash),
    INDEX idx_user   (user_id),
    INDEX idx_expires (expires_at),
    FOREIGN KEY (user_id) REFERENCES usr_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. SEED DATA — Permissions mới v1.1.2

```sql
-- Quyền đặc biệt sản phẩm
INSERT INTO usr_permissions (id, code, module, feature, action, description) VALUES
(UUID(), 'inv.product.update_image', 'inv', 'product', 'update_image',
 'Chỉ cập nhật ảnh sản phẩm, không sửa thông tin khác'),
(UUID(), 'inv.product.update_all', 'inv', 'product', 'update_all',
 'Cập nhật toàn bộ thông tin sản phẩm (giá, mô tả, danh mục)');
```

---

## IV. MIGRATION TỪ V1.1

```sql
-- Tạo 4 bảng mới
CREATE TABLE usr_user_groups (...);
CREATE TABLE usr_user_group_members (...);
CREATE TABLE usr_user_group_roles (...);
CREATE TABLE usr_user_custom_permissions (...);

-- Seed permissions mới
INSERT INTO usr_permissions ...;
```
