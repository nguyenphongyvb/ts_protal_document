# MODULE USR — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v3 |
|------|----------------|
| `usr_users` | Đổi tên + `partner_id` → `profile_id NOT NULL` |
| `usr_roles` | Đổi tên + thêm `scope` ENUM |
| `usr_permissions` | Đổi tên |
| `usr_role_permissions` | Đổi tên |
| `usr_user_org_roles` | **Mới** (tách từ user_roles) |
| `usr_user_branch_roles` | **Mới** (tách từ user_roles) |
| `usr_user_branch_memberships` | **Mới** |
| `usr_user_sessions` | Đổi tên + thêm `token_hash`, `current_branch_id` |

---

## II. THIẾT KẾ CHI TIẾT

### `usr_users`
```sql
CREATE TABLE usr_users (
    id                    CHAR(36)     NOT NULL,
    username              VARCHAR(50)  NOT NULL,
    password_hash         VARCHAR(255) NOT NULL,
    full_name             VARCHAR(255) NOT NULL,
    email                 VARCHAR(100) NULL,
    phone                 VARCHAR(20)  NULL,
    avatar_url            VARCHAR(500) NULL,
    profile_id            CHAR(36)     NOT NULL COMMENT 'FK → sys_profiles.id — BẮT BUỘC',
    default_branch_id     CHAR(36)     NULL,
    last_login_at         DATETIME     NULL,
    failed_login_attempts TINYINT      NOT NULL DEFAULT 0,
    locked_until          DATETIME     NULL,
    is_system_admin       TINYINT(1)   NOT NULL DEFAULT 0,
    created_by            CHAR(36)     NULL,
    created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by            CHAR(36)     NULL,
    updated_at            DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active             TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_username (username),
    UNIQUE KEY uk_email    (email),
    INDEX idx_profile (profile_id),
    CONSTRAINT fk_user_profile FOREIGN KEY (profile_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_user_branch  FOREIGN KEY (default_branch_id) REFERENCES sys_branches(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_roles`
```sql
CREATE TABLE usr_roles (
    id          CHAR(36)              NOT NULL,
    code        VARCHAR(50)           NOT NULL,
    name        VARCHAR(255)          NOT NULL,
    description TEXT                  NULL,
    scope       ENUM('org','branch')  NOT NULL DEFAULT 'branch',
    is_system   TINYINT(1)            NOT NULL DEFAULT 0,
    created_by  CHAR(36)              NOT NULL,
    created_at  DATETIME              NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by  CHAR(36)              NULL,
    updated_at  DATETIME              NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active   TINYINT(1)            NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code),
    INDEX idx_scope (scope)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_permissions`
```sql
CREATE TABLE usr_permissions (
    id          CHAR(36)     NOT NULL,
    module      VARCHAR(50)  NOT NULL,
    resource    VARCHAR(100) NOT NULL  COMMENT 'Feature trong module',
    action      VARCHAR(20)  NOT NULL,
    code        VARCHAR(200) NOT NULL  COMMENT '{module}.{resource}.{action}',
    description VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code),
    UNIQUE KEY uk_module_resource_action (module, resource, action),
    INDEX idx_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_role_permissions`
```sql
CREATE TABLE usr_role_permissions (
    role_id       CHAR(36) NOT NULL,
    permission_id CHAR(36) NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id)       REFERENCES usr_roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES usr_permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_org_roles`
```sql
CREATE TABLE usr_user_org_roles (
    user_id    CHAR(36)  NOT NULL,
    role_id    CHAR(36)  NOT NULL COMMENT 'Chỉ roles scope=org',
    granted_by CHAR(36)  NOT NULL,
    granted_at DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES usr_users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES usr_roles(id),
    INDEX idx_role (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_branch_roles`
```sql
CREATE TABLE usr_user_branch_roles (
    user_id    CHAR(36) NOT NULL,
    branch_id  CHAR(36) NOT NULL,
    role_id    CHAR(36) NOT NULL COMMENT 'Chỉ roles scope=branch',
    granted_by CHAR(36) NOT NULL,
    granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, branch_id, role_id),
    FOREIGN KEY (user_id)   REFERENCES usr_users(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES sys_branches(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id)   REFERENCES usr_roles(id),
    INDEX idx_branch_user (branch_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_branch_memberships`
```sql
CREATE TABLE usr_user_branch_memberships (
    user_id    CHAR(36) NOT NULL,
    branch_id  CHAR(36) NOT NULL,
    added_by   CHAR(36) NOT NULL,
    joined_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, branch_id),
    FOREIGN KEY (user_id)   REFERENCES usr_users(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES sys_branches(id) ON DELETE CASCADE,
    INDEX idx_branch (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `usr_user_sessions`
```sql
CREATE TABLE usr_user_sessions (
    id                CHAR(36)     NOT NULL,
    user_id           CHAR(36)     NOT NULL,
    token_hash        VARCHAR(255) NOT NULL COMMENT 'SHA-256 của JWT',
    ip_address        VARCHAR(45)  NULL,
    user_agent        TEXT         NULL,
    current_branch_id CHAR(36)     NULL,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at        DATETIME     NOT NULL,
    is_revoked        TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uk_token_hash (token_hash),
    FOREIGN KEY (user_id) REFERENCES usr_users(id) ON DELETE CASCADE,
    INDEX idx_user    (user_id),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. QUERY QUYỀN HIỆU LỰC

```sql
SELECT DISTINCT p.code
FROM usr_permissions p
JOIN usr_role_permissions rp ON rp.permission_id = p.id
WHERE rp.role_id IN (
    SELECT role_id FROM usr_user_org_roles    WHERE user_id = :uid
    UNION
    SELECT role_id FROM usr_user_branch_roles WHERE user_id = :uid AND branch_id = :bid
)
ORDER BY p.code;
```

---

## IV. SEED DATA

```sql
-- Roles hệ thống
INSERT INTO usr_roles (id,code,name,scope,is_system,created_by) VALUES
(UUID(),'ORG_ADMIN',      'Quản trị tổ chức',     'org',    1,'<admin_id>'),
(UUID(),'ORG_VIEWER',     'Xem toàn tổ chức',     'org',    1,'<admin_id>'),
(UUID(),'BRANCH_MANAGER', 'Quản lý chi nhánh',    'branch', 1,'<admin_id>'),
(UUID(),'ACCOUNTANT',     'Kế toán viên',          'branch', 1,'<admin_id>'),
(UUID(),'WAREHOUSE_STAFF','Thủ kho',               'branch', 1,'<admin_id>'),
(UUID(),'SALES_STAFF',    'Nhân viên bán hàng',   'branch', 1,'<admin_id>'),
(UUID(),'PURCHASE_STAFF', 'Nhân viên mua hàng',   'branch', 1,'<admin_id>'),
(UUID(),'PAYROLL_STAFF',  'Kế toán lương',         'branch', 1,'<admin_id>'),
(UUID(),'SHIPPING_STAFF', 'Nhân viên vận chuyển', 'branch', 1,'<admin_id>'),
(UUID(),'VIEWER',         'Xem báo cáo',           'branch', 1,'<admin_id>');

-- Admin profile + user
INSERT INTO sys_profiles (id,code,name,entity_type,branch_id,created_by)
VALUES ('<profile_id>','ADMIN','System Administrator','individual','<branch_id>','<admin_id>');

INSERT INTO sys_profile_types (profile_id,type_code,assigned_by)
VALUES ('<profile_id>','EMPLOYEE','<admin_id>');

INSERT INTO usr_users (id,username,password_hash,full_name,profile_id,is_system_admin,created_by)
VALUES ('<admin_id>','admin','<bcrypt>','System Administrator','<profile_id>',1,NULL);
```
