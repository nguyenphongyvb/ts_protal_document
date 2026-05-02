# MODULE USR — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi cấu trúc bảng

---

## I. DANH SÁCH BẢNG

| Bảng | Trạng thái |
|------|-----------|
| `usr_users` | Không đổi |
| `usr_roles` | Không đổi |
| `usr_permissions` | Không đổi cấu trúc |
| `usr_role_permissions` | Không đổi |
| `usr_user_org_roles` | Không đổi |
| `usr_user_branch_roles` | Không đổi |
| `usr_user_branch_memberships` | Không đổi |
| `usr_user_sessions` | Không đổi |
| `usr_user_groups` | Không đổi |
| `usr_user_group_members` | Không đổi |
| `usr_user_group_roles` | Không đổi |
| `usr_user_custom_permissions` | Không đổi |

---

## II. THIẾT KẾ CHI TIẾT

### `usr_users`
```sql
CREATE TABLE usr_users (
    id               CHAR(36)     NOT NULL,
    username         VARCHAR(100) NOT NULL,
    email            VARCHAR(100) NOT NULL,
    password_hash    VARCHAR(255) NOT NULL,
    profile_id       CHAR(36)     NOT NULL COMMENT 'FK → sys_profiles.id — bắt buộc',
    is_system_admin  TINYINT(1)   NOT NULL DEFAULT 0
                     COMMENT 'Bypass toàn bộ kiểm tra quyền; chỉ dành cho tài khoản quản trị',
    default_branch_id CHAR(36)    NULL COMMENT 'Chi nhánh mặc định khi đăng nhập',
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

### `usr_roles`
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

### `usr_permissions`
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

### `usr_role_permissions`
```sql
CREATE TABLE usr_role_permissions (
    id            CHAR(36)   NOT NULL,
    role_id       CHAR(36)   NOT NULL,
    permission_id CHAR(36)   NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_role_perm (role_id, permission_id),
    FOREIGN KEY (role_id)       REFERENCES usr_roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES usr_permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_org_roles`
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

### `usr_user_branch_roles`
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

### `usr_user_branch_memberships`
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

### `usr_user_groups`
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

### `usr_user_group_members`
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

### `usr_user_group_roles`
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
    FOREIGN KEY (group_id)  REFERENCES usr_user_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id)   REFERENCES usr_roles(id),
    FOREIGN KEY (branch_id) REFERENCES sys_branches(id),
    INDEX idx_group (group_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_custom_permissions`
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
    INDEX idx_user    (user_id),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_sessions`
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
    INDEX idx_token   (token_hash),
    INDEX idx_user    (user_id),
    INDEX idx_expires (expires_at),
    FOREIGN KEY (user_id) REFERENCES usr_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. SEED DATA — Permissions đầy đủ v1.1.5

```sql
-- USR module
INSERT INTO usr_permissions (id, code, module, feature, action) VALUES
(UUID(), 'usr.user.view',                    'usr', 'user',               'view'),
(UUID(), 'usr.user.create',                  'usr', 'user',               'create'),
(UUID(), 'usr.user.update',                  'usr', 'user',               'update'),
(UUID(), 'usr.user.delete',                  'usr', 'user',               'delete'),
(UUID(), 'usr.role.view',                    'usr', 'role',               'view'),
(UUID(), 'usr.role.create',                  'usr', 'role',               'create'),
(UUID(), 'usr.role.update',                  'usr', 'role',               'update'),
(UUID(), 'usr.role.delete',                  'usr', 'role',               'delete'),
(UUID(), 'usr.role_assignment.create',       'usr', 'role_assignment',    'create'),
(UUID(), 'usr.role_assignment.delete',       'usr', 'role_assignment',    'delete'),
(UUID(), 'usr.user_group.create',            'usr', 'user_group',         'create'),
(UUID(), 'usr.user_group.update',            'usr', 'user_group',         'update'),
(UUID(), 'usr.user_group.delete',            'usr', 'user_group',         'delete'),
(UUID(), 'usr.user_group.manage_members',    'usr', 'user_group',         'manage_members'),
(UUID(), 'usr.custom_permission.manage',     'usr', 'custom_permission',  'manage'),
(UUID(), 'usr.permission.view',              'usr', 'permission',         'view');

-- INV — quyền đặc biệt sản phẩm
INSERT INTO usr_permissions (id, code, module, feature, action, description) VALUES
(UUID(), 'inv.product.update_image', 'inv', 'product', 'update_image',
 'Chỉ cập nhật ảnh sản phẩm, không sửa thông tin khác'),
(UUID(), 'inv.product.update_all', 'inv', 'product', 'update_all',
 'Cập nhật toàn bộ thông tin sản phẩm (giá, mô tả, danh mục)');

-- SAL — trả hàng và công nợ
INSERT INTO usr_permissions (id, code, module, feature, action) VALUES
(UUID(), 'sal.sales_return.view',     'sal', 'sales_return',  'view'),
(UUID(), 'sal.sales_return.create',   'sal', 'sales_return',  'create'),
(UUID(), 'sal.sales_return.update',   'sal', 'sales_return',  'update'),
(UUID(), 'sal.sales_return.approve',  'sal', 'sales_return',  'approve'),
(UUID(), 'sal.sales_return.export',   'sal', 'sales_return',  'export'),
(UUID(), 'sal.receivable.view',       'sal', 'receivable',    'view'),
(UUID(), 'sal.receivable.adjust',     'sal', 'receivable',    'adjust'),
(UUID(), 'sal.receivable.export',     'sal', 'receivable',    'export');
```

---

## IV. KHÔNG CÓ MIGRATION TỪ V1.1.4

```sql
-- Không thay đổi cấu trúc bảng từ v1.1.4.
-- Không cần chạy migration DDL.
-- Chỉ cần seed thêm permissions mới nếu chưa có:

INSERT IGNORE INTO usr_permissions (id, code, module, feature, action) VALUES
(UUID(), 'sal.sales_return.approve', 'sal', 'sales_return', 'approve'),
(UUID(), 'sal.receivable.adjust',    'sal', 'receivable',   'adjust');
```
