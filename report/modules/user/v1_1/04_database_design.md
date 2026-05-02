# MODULE NGƯỜI DÙNG — Thiết kế Cơ sở Dữ liệu
**Phiên bản:** v1.3  
**Ngày:** 19/04/2026  
**Tham khảo:** database_report_v3.md §9, §2 | MySQL 8.x / MariaDB 10.x

---

## I. DANH SÁCH BẢNG MODULE USER (v1.3)

| Bảng | Loại | Mô tả | So với v3 hiện tại |
|---|---|---|---|
| `branches` | Chính | Chi nhánh — đơn vị phân quyền chính | Đã có — giữ nguyên |
| `users` | Chính | Tài khoản nhân viên nội bộ | Đã có — giữ nguyên |
| `user_branch_memberships` | Pivot | Nhân viên thuộc chi nhánh nào | **Mới** |
| `roles` | Chính | Định nghĩa vai trò | Đã có — thêm cột `scope` |
| `permissions` | Master | Danh mục quyền (seed, bất biến) | Đã có — giữ nguyên |
| `user_org_roles` | Pivot | Gán role cấp toàn tổ chức | **Mới** (thay thế user_roles cũ) |
| `user_branch_roles` | Pivot | Gán role tại chi nhánh cụ thể | **Mới** (thay thế user_roles cũ) |
| `role_permissions` | Pivot | Gán permission vào role | Đã có — giữ nguyên |
| `user_sessions` | Log | Phiên ERP internal | Đã có — thêm `current_branch_id` |
| `api_clients` | Chính | External OAuth2 client | Đã có — thêm `branch_id`, `description` |
| `api_tokens` | Log | External Bearer token | Đã có — giữ nguyên |

> **Lưu ý:** Bảng `user_roles` trong database_report_v3.md §9 được **thay thế** bởi `user_org_roles` + `user_branch_roles` để phân tách rõ 2 cấp phạm vi.

---

## II. THIẾT KẾ CHI TIẾT

### 2.1 `branches` — Chi nhánh *(giữ nguyên từ database_report_v3.md §3.1)*

```sql
CREATE TABLE branches (
    id           CHAR(36)     NOT NULL,
    code         VARCHAR(20)  NOT NULL UNIQUE,
    name         VARCHAR(255) NOT NULL,
    address      VARCHAR(500) NULL,
    phone        VARCHAR(50)  NULL,
    email        VARCHAR(100) NULL,
    tax_code     VARCHAR(20)  NULL,
    is_default   TINYINT(1)   NOT NULL DEFAULT 0,
    sort_order   INT          NOT NULL DEFAULT 0,
    -- API sync
    sync_status  VARCHAR(50)  NOT NULL DEFAULT 'local',
    deleted_at   DATETIME     NULL,
    -- audit
    created_by   CHAR(36)     NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by   CHAR(36)     NULL,
    updated_at   DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active    TINYINT(1)   NOT NULL DEFAULT 1,

    PRIMARY KEY (id),
    INDEX idx_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.2 `users` — Tài khoản nhân viên

```sql
CREATE TABLE users (
    id                    CHAR(36)     NOT NULL,
    username              VARCHAR(50)  NOT NULL,
    password_hash         VARCHAR(255) NOT NULL         COMMENT 'bcrypt, cost>=12',
    full_name             VARCHAR(255) NOT NULL,
    email                 VARCHAR(100) NULL,
    phone                 VARCHAR(20)  NULL,
    avatar_url            VARCHAR(500) NULL,
    partner_id            CHAR(36)     NULL             COMMENT 'FK→partners.id (thường partner_type=3)',
    default_branch_id     CHAR(36)     NULL             COMMENT 'FK→branches.id — chi nhánh mặc định',
    last_login_at         DATETIME     NULL,
    failed_login_attempts TINYINT      NOT NULL DEFAULT 0,
    locked_until          DATETIME     NULL             COMMENT 'Khóa tạm — NULL hoặc thời điểm mở khóa',
    is_system_admin       TINYINT(1)   NOT NULL DEFAULT 0  COMMENT '1=bypass toàn bộ kiểm tra quyền',
    created_by            CHAR(36)     NULL             COMMENT 'NULL với tài khoản seed đầu tiên',
    created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by            CHAR(36)     NULL,
    updated_at            DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active             TINYINT(1)   NOT NULL DEFAULT 1,

    PRIMARY KEY (id),
    UNIQUE KEY uq_username (username),
    UNIQUE KEY uq_email    (email),
    FOREIGN KEY fk_user_branch (default_branch_id) REFERENCES branches(id) ON DELETE SET NULL,
    INDEX idx_partner (partner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.3 `user_branch_memberships` — Tư cách thành viên chi nhánh

```sql
CREATE TABLE user_branch_memberships (
    user_id    CHAR(36)  NOT NULL,
    branch_id  CHAR(36)  NOT NULL,
    added_by   CHAR(36)  NOT NULL,
    joined_at  DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id, branch_id),
    FOREIGN KEY (user_id)  REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
    INDEX idx_branch (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.4 `roles` — Vai trò *(thêm cột `scope`)*

```sql
CREATE TABLE roles (
    id          CHAR(36)              NOT NULL,
    code        VARCHAR(50)           NOT NULL,
    name        VARCHAR(255)          NOT NULL,
    description TEXT                  NULL,
    scope       ENUM('org','branch')  NOT NULL DEFAULT 'branch'
                COMMENT 'org=áp dụng toàn tổ chức, branch=tại chi nhánh cụ thể',
    is_system   TINYINT(1)            NOT NULL DEFAULT 0,
    created_by  CHAR(36)              NOT NULL,
    created_at  DATETIME              NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by  CHAR(36)              NULL,
    updated_at  DATETIME              NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active   TINYINT(1)            NOT NULL DEFAULT 1,

    PRIMARY KEY (id),
    UNIQUE KEY uq_code (code),
    INDEX idx_scope (scope)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.5 `permissions` — Danh mục quyền *(giữ nguyên)*

```sql
CREATE TABLE permissions (
    id          CHAR(36)     NOT NULL,
    module      VARCHAR(50)  NOT NULL,
    resource    VARCHAR(100) NOT NULL,
    action      VARCHAR(20)  NOT NULL,
    code        VARCHAR(200) NOT NULL    COMMENT '{module}.{resource}.{action}',
    description VARCHAR(255) NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_code                   (code),
    UNIQUE KEY uq_module_resource_action (module, resource, action),
    INDEX idx_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.6 `user_org_roles` — Gán role cấp tổ chức

```sql
CREATE TABLE user_org_roles (
    user_id    CHAR(36)  NOT NULL,
    role_id    CHAR(36)  NOT NULL    COMMENT 'Chỉ role có scope=org',
    granted_by CHAR(36)  NOT NULL,
    granted_at DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id),
    INDEX idx_role (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.7 `user_branch_roles` — Gán role tại chi nhánh

```sql
CREATE TABLE user_branch_roles (
    user_id    CHAR(36)  NOT NULL,
    branch_id  CHAR(36)  NOT NULL,
    role_id    CHAR(36)  NOT NULL    COMMENT 'Chỉ role có scope=branch',
    granted_by CHAR(36)  NOT NULL,
    granted_at DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id, branch_id, role_id),
    FOREIGN KEY (user_id)   REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id)   REFERENCES roles(id),
    INDEX idx_branch_user (branch_id, user_id),
    INDEX idx_role        (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.8 `role_permissions` — Gán permission vào role *(giữ nguyên)*

```sql
CREATE TABLE role_permissions (
    role_id       CHAR(36) NOT NULL,
    permission_id CHAR(36) NOT NULL,

    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id)       REFERENCES roles(id)       ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.9 `user_sessions` — Phiên ERP Internal *(thêm `current_branch_id`)*

```sql
CREATE TABLE user_sessions (
    id                 CHAR(36)     NOT NULL,
    user_id            CHAR(36)     NOT NULL,
    token_hash         VARCHAR(255) NOT NULL    COMMENT 'SHA-256 của JWT — dùng để revoke',
    ip_address         VARCHAR(45)  NULL,
    user_agent         TEXT         NULL,
    current_branch_id  CHAR(36)     NULL        COMMENT 'Chi nhánh đang làm việc trong phiên này',
    created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at         DATETIME     NOT NULL,
    is_revoked         TINYINT(1)   NOT NULL DEFAULT 0,

    PRIMARY KEY (id),
    UNIQUE KEY uq_token_hash (token_hash),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user        (user_id),
    INDEX idx_expires     (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.10 `api_clients` — External OAuth2 Client *(thêm `branch_id`, `description`)*

```sql
CREATE TABLE api_clients (
    id            CHAR(36)     NOT NULL,
    client_id     VARCHAR(100) NOT NULL    COMMENT 'OAuth2 client_id — do hệ thống sinh',
    client_secret VARCHAR(255) NOT NULL    COMMENT 'bcrypt hash của secret gốc',
    name          VARCHAR(255) NOT NULL    COMMENT 'Tên hệ thống tích hợp',
    branch_id     CHAR(36)     NULL        COMMENT 'NULL=truy cập tất cả branch; có id=chỉ branch đó',
    scope         VARCHAR(500) NOT NULL DEFAULT 'api.read',
    description   VARCHAR(500) NULL,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_by    CHAR(36)     NOT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by    CHAR(36)     NULL,
    updated_at    DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_client_id (client_id),
    FOREIGN KEY fk_client_branch (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
    INDEX idx_branch (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.11 `api_tokens` — External Bearer Token *(giữ nguyên)*

```sql
CREATE TABLE api_tokens (
    id         CHAR(36)     NOT NULL,
    client_id  CHAR(36)     NOT NULL,
    token_hash VARCHAR(255) NOT NULL    COMMENT 'SHA-256 của raw token',
    scope      VARCHAR(500) NOT NULL,
    expires_at DATETIME     NOT NULL,
    issued_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_revoked TINYINT(1)   NOT NULL DEFAULT 0,

    PRIMARY KEY (id),
    UNIQUE KEY uq_token_hash (token_hash),
    FOREIGN KEY (client_id) REFERENCES api_clients(id) ON DELETE CASCADE,
    INDEX idx_client  (client_id),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. SƠ ĐỒ QUAN HỆ

```
branches ◄──────────────────────────────────────────────────┐
    │                                                         │
    │ (branch_id)           (branch_id)         (branch_id)  │
    │                                                         │
users ──── user_branch_memberships ──────────────────────────┘
    │
    ├── user_org_roles    ──► roles (scope='org')
    │                              │
    ├── user_branch_roles ──► roles (scope='branch') + branches
    │                              │
    │                        role_permissions
    │                              │
    ├── user_sessions          permissions
    │   (current_branch_id)
    │
    └── partner_id ──► partners (module shared)

api_clients (branch_id nullable) ──── api_tokens
```

---

## IV. ĐÁNH GIÁ CHUẨN HÓA

| Bảng | Chuẩn | Nhận xét |
|---|---|---|
| `branches` | 3NF | Chuẩn — đã thiết kế từ v3 |
| `users` | 3NF | `default_branch_id` là convenience field, không vi phạm |
| `user_branch_memberships` | 3NF | Pivot đơn giản |
| `roles` | 3NF | Cột `scope` ENUM — hợp lý, không vi phạm |
| `permissions` | 3NF | `code` là derived từ module+resource+action — trade-off hiệu năng |
| `user_org_roles` | 3NF | Pivot 2 cột |
| `user_branch_roles` | 3NF | Composite PK 3 cột |
| `role_permissions` | 3NF | Pivot thuần |
| `user_sessions` | 3NF | `current_branch_id` là session state, không vi phạm |
| `api_clients` | 3NF | `scope` string — trade-off chấp nhận được (scope set nhỏ) |
| `api_tokens` | 3NF | Chuẩn |

**Tổng thể:** Tất cả bảng đạt chuẩn 3NF.

---

## V. INDEX CHIẾN LƯỢC

| Index | Bảng | Cột | Mục đích |
|---|---|---|---|
| PK | branches | id | Lookup |
| uq_code | branches | code | Tra cứu theo mã chi nhánh |
| idx_updated_at | branches | updated_at | Delta sync API |
| uq_username | users | username | Đăng nhập |
| uq_email | users | email | Kiểm tra trùng |
| PK | user_branch_memberships | (user_id, branch_id) | Kiểm tra membership nhanh O(1) |
| idx_branch | user_branch_memberships | branch_id | Lấy tất cả user của branch |
| uq_code | roles | code | Lookup theo mã role |
| idx_scope | roles | scope | Lọc role theo scope |
| PK | user_org_roles | (user_id, role_id) | Kiểm tra org role |
| idx_role | user_org_roles | role_id | Lấy user có role này |
| PK | user_branch_roles | (user_id, branch_id, role_id) | Lookup |
| idx_branch_user | user_branch_roles | (branch_id, user_id) | Lấy role của user trong branch |
| uq_token_hash | user_sessions | token_hash | Xác thực ERP token O(1) |
| idx_user | user_sessions | user_id | Lấy sessions của user |
| idx_expires | user_sessions | expires_at | Dọn session hết hạn |
| uq_client_id | api_clients | client_id | OAuth2 lookup |
| idx_branch | api_clients | branch_id | Lấy clients của branch |
| uq_token_hash | api_tokens | token_hash | Xác thực external token O(1) |
| idx_expires | api_tokens | expires_at | Dọn token hết hạn |

---

## VI. SEED DATA

```sql
-- Chi nhánh đầu tiên
INSERT INTO branches (id, code, name, is_default, created_by)
VALUES (UUID(), 'CN_MAIN', 'Trụ sở chính', 1, (SELECT id FROM users WHERE username='admin'));

-- Vai trò hệ thống
INSERT INTO roles (id, code, name, scope, is_system, created_by) VALUES
(UUID(), 'ORG_ADMIN',       'Quản trị tổ chức',    'org',    1, '...admin_id...'),
(UUID(), 'ORG_VIEWER',      'Xem toàn tổ chức',    'org',    1, '...admin_id...'),
(UUID(), 'BRANCH_MANAGER',  'Quản lý chi nhánh',   'branch', 1, '...admin_id...'),
(UUID(), 'ACCOUNTANT',      'Kế toán viên',        'branch', 1, '...admin_id...'),
(UUID(), 'WAREHOUSE_STAFF', 'Thủ kho',             'branch', 1, '...admin_id...'),
(UUID(), 'SALES_STAFF',     'Nhân viên bán hàng',  'branch', 1, '...admin_id...'),
(UUID(), 'PURCHASE_STAFF',  'Nhân viên mua hàng',  'branch', 1, '...admin_id...'),
(UUID(), 'VIEWER',          'Xem báo cáo',         'branch', 1, '...admin_id...');

-- Tài khoản admin đầu tiên
INSERT INTO users (id, username, password_hash, full_name, is_system_admin, created_by)
VALUES (UUID(), 'admin', '$2b$12$...', 'System Administrator', 1, NULL);

-- Gán admin vào chi nhánh
INSERT INTO user_branch_memberships (user_id, branch_id, added_by)
VALUES (...admin_id..., ...branch_id..., ...admin_id...);

-- Gán ORG_ADMIN role cho admin
INSERT INTO user_org_roles (user_id, role_id, granted_by)
VALUES (...admin_id..., ...org_admin_role_id..., ...admin_id...);

-- Permissions module User
INSERT INTO permissions (id, module, resource, action, code, description) VALUES
(UUID(), 'user', 'account',    'view',           'user.account.view',           'Xem danh sách nhân viên'),
(UUID(), 'user', 'account',    'create',         'user.account.create',         'Tạo tài khoản mới'),
(UUID(), 'user', 'account',    'edit',           'user.account.edit',           'Sửa thông tin tài khoản'),
(UUID(), 'user', 'account',    'deactivate',     'user.account.deactivate',     'Khóa/mở tài khoản'),
(UUID(), 'user', 'account',    'reset_password', 'user.account.reset_password', 'Đặt lại mật khẩu'),
(UUID(), 'user', 'account',    'assign_branch',  'user.account.assign_branch',  'Gán nhân viên vào chi nhánh'),
(UUID(), 'user', 'role',       'view',           'user.role.view',              'Xem danh sách vai trò'),
(UUID(), 'user', 'role',       'manage',         'user.role.manage',            'Tạo/sửa vai trò'),
(UUID(), 'user', 'permission', 'view',           'user.permission.view',        'Xem danh sách quyền'),
(UUID(), 'user', 'session',    'view_all',       'user.session.view_all',       'Xem tất cả phiên đăng nhập'),
(UUID(), 'user', 'session',    'revoke',         'user.session.revoke',         'Thu hồi phiên'),
(UUID(), 'user', 'profile',    'edit_own',       'user.profile.edit_own',       'Sửa hồ sơ cá nhân'),
(UUID(), 'api',  'client',     'view',           'api.client.view',             'Xem API clients'),
(UUID(), 'api',  'client',     'manage',         'api.client.manage',           'Quản lý API clients'),
(UUID(), 'api',  'webhook',    'view',           'api.webhook.view',            'Xem webhooks'),
(UUID(), 'api',  'webhook',    'manage',         'api.webhook.manage',          'Quản lý webhooks'),
(UUID(), 'api',  'webhook_log','view',           'api.webhook_log.view',        'Xem lịch sử webhook');
```

---

## VII. QUERY THƯỜNG DÙNG

### 7.1 Quyền hiệu lực của user tại branch

```sql
SELECT DISTINCT p.code
FROM permissions p
JOIN role_permissions rp ON rp.permission_id = p.id
WHERE rp.role_id IN (
    -- Cấp Org
    SELECT role_id FROM user_org_roles WHERE user_id = :user_id
    UNION
    -- Cấp Branch
    SELECT role_id FROM user_branch_roles
    WHERE user_id = :user_id AND branch_id = :branch_id
)
ORDER BY p.code;
```

### 7.2 Danh sách branch user được xem

```sql
-- Nếu user không có org role
SELECT b.id, b.code, b.name
FROM branches b
JOIN user_branch_memberships ubm ON ubm.branch_id = b.id
WHERE ubm.user_id = :user_id AND b.is_active = 1
ORDER BY b.sort_order;

-- Nếu user có org role (query riêng, dùng sau khi biết has_org_role từ JWT)
SELECT id, code, name FROM branches WHERE is_active = 1 ORDER BY sort_order;
```

### 7.3 Kiểm tra user có thuộc branch không

```sql
SELECT EXISTS (
    -- Từ membership trực tiếp
    SELECT 1 FROM user_branch_memberships
    WHERE user_id = :user_id AND branch_id = :branch_id

    UNION

    -- Hoặc có org role (xem được tất cả)
    SELECT 1 FROM user_org_roles WHERE user_id = :user_id
) AS has_access;
```

### 7.4 Dọn session và token hết hạn

```sql
-- Session ERP (chạy hàng giờ)
UPDATE user_sessions
SET is_revoked = 1
WHERE expires_at < NOW() AND is_revoked = 0;

-- External token (giữ 7 ngày rồi xóa)
DELETE FROM api_tokens
WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY);
```

### 7.5 Revoke tất cả session khi đổi mật khẩu

```sql
UPDATE user_sessions
SET is_revoked = 1
WHERE user_id = :user_id AND is_revoked = 0;
```
