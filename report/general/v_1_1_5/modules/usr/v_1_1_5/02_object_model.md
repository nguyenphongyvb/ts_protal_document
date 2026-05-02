# MODULE USR — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi

---

## I. BIỂU ĐỒ QUAN HỆ

```
sys_profiles ──────────────────── usr_users
     │                                 │
     │ 1:1 (profile_id NOT NULL)       │
     └─────────────────────────────────┘
                                       │
                          ┌────────────┴────────────────────────────┐
                          │                         │               │
              usr_user_org_roles         usr_user_branch_roles      │
                    │                              │                │
                    └──────────┬───────────────────┘               │
                               │                                   │
                           usr_roles                               │
                               │                      usr_user_groups
                    usr_role_permissions                    │
                               │              usr_user_group_members
                        usr_permissions              │
                                              usr_user_group_roles
                                                       │
                                                   usr_roles

usr_users ──► usr_user_custom_permissions ──► usr_permissions
usr_users ──► usr_user_branch_memberships ──► sys_branches
usr_users ──► usr_user_sessions
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### User (usr_users)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| id | CHAR(36) | UUID |
| username | VARCHAR(100) | Duy nhất trong hệ thống |
| email | VARCHAR(100) | Duy nhất |
| password_hash | VARCHAR(255) | Bcrypt cost ≥ 12 |
| profile_id | CHAR(36) NOT NULL | FK → sys_profiles; bắt buộc |
| is_system_admin | TINYINT(1) | Bypass toàn bộ kiểm tra quyền |
| default_branch_id | CHAR(36) NULL | Chi nhánh mặc định khi đăng nhập |
| last_login_at | DATETIME NULL | Thời điểm đăng nhập gần nhất |
| is_active | TINYINT(1) | 0=vô hiệu, 1=hoạt động |

**Trạng thái:** Active → Inactive (không thể xóa nếu có giao dịch)

### Role (usr_roles)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| id | CHAR(36) | UUID |
| code | VARCHAR(50) | Mã vai trò — duy nhất |
| name | VARCHAR(255) | Tên vai trò |
| scope | ENUM('org','branch') | Phạm vi: org=toàn tổ chức; branch=cụ thể chi nhánh |
| is_system | TINYINT(1) | Role hệ thống — không xóa được |

**Phạm vi gán:**
- Org-level (`usr_user_org_roles`): áp dụng cho tất cả branch mà user thuộc về
- Branch-level (`usr_user_branch_roles`): chỉ có hiệu lực tại branch được chỉ định

### Permission (usr_permissions)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| code | VARCHAR(100) | `module.feature.action` |
| module | VARCHAR(50) | sal, pur, inv, fnd, prl, shp, acc, usr, aud, ntf, api |
| feature | VARCHAR(50) | sales_order, product, payroll_run... |
| action | VARCHAR(50) | view, create, update, delete, approve, export, purge |

### UserGroup (usr_user_groups)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| id | CHAR(36) | UUID |
| code | VARCHAR(50) | Mã nhóm — duy nhất |
| name | VARCHAR(255) | Tên nhóm |
| description | TEXT NULL | Mô tả |
| is_active | TINYINT(1) | Đang hoạt động |

**Quan hệ:** Một nhóm → nhiều user (qua `usr_user_group_members`) → nhiều role (qua `usr_user_group_roles`)

### CustomPermission (usr_user_custom_permissions)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| user_id | CHAR(36) | FK → usr_users |
| permission_id | CHAR(36) | FK → usr_permissions |
| branch_id | CHAR(36) NULL | NULL = áp dụng org-level |
| effect | ENUM('grant','deny') | grant=thêm quyền; deny=chặn quyền kể cả từ role |
| reason | VARCHAR(500) NULL | Lý do cấp/thu hồi |
| expires_at | DATETIME NULL | NULL = không hết hạn |

### Session (usr_user_sessions)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| token_hash | VARCHAR(64) | SHA-256 của JWT |
| refresh_hash | VARCHAR(64) NULL | Hash của refresh token |
| expires_at | DATETIME | Thời hạn phiên (8 giờ) |
| ip_address | VARCHAR(45) NULL | IP đăng nhập |
| user_agent | VARCHAR(500) NULL | Browser/Client info |
| revoked_at | DATETIME NULL | Thời điểm thu hồi (nếu có) |

---

## III. CÔNG THỨC QUYỀN HIỆU LỰC

```
Quyền hiệu lực = UNION(
    org_role_permissions        -- qua usr_user_org_roles
    branch_role_permissions     -- qua usr_user_branch_roles (branch_id phù hợp)
    group_role_permissions      -- qua usr_user_groups → usr_user_group_roles
    custom_grant_permissions    -- qua usr_user_custom_permissions (effect=grant)
) MINUS (
    custom_deny_permissions     -- qua usr_user_custom_permissions (effect=deny)
)
```

**Ưu tiên:** Custom DENY > Custom GRANT > Role

---

## IV. LUỒNG TRẠNG THÁI

### Trạng thái User

```
[Tạo mới] → Active (is_active=1)
                  │
                  ▼
           Inactive (is_active=0) ← Thu hồi tất cả session
                  │
                  ▼
           Active (khôi phục)
```

### Luồng phân quyền

```
User đăng nhập → Lấy danh sách permission codes
              → Cache trong JWT claims (5 phút TTL)
              → Middleware kiểm tra permission_code IN claims
              → Nếu miss cache: query DB UNION (org + branch + group + custom)
```

---

## V. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SYS | `profile_id` → `sys_profiles.id` (mỗi user có 1 profile) |
| SYS | `default_branch_id`, `branch_id` → `sys_branches.id` |
| AUD | Mọi action của user được ghi vào `aud_module_queue` |
| Tất cả module | `created_by`, `updated_by` đều là `usr_users.id` |
