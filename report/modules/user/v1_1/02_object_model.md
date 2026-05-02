# MODULE NGƯỜI DÙNG — Mô hình Đối tượng (OOP)
**Phiên bản:** v1.3  
**Ngày:** 19/04/2026

---

## I. SƠ ĐỒ TỔNG THỂ

```
┌─────────────────────────────────────────────────────┐
│         ORGANIZATION (toàn tổ chức — implicit)       │
└──────────────────────┬──────────────────────────────┘
                        │ 1..N
              ┌─────────▼─────────┐
              │      Branch        │  (chi nhánh)
              └─────────┬─────────┘
                        │ N..N (qua user_branch_memberships)
              ┌─────────▼─────────┐
              │    User/Employee   │  (nhân viên)
              └─────────┬─────────┘
                        │
          ┌─────────────┼──────────────────┐
          │             │                  │
   UserOrgRole   UserBranchRole      UserSession
   (scope=org)   (scope=branch)      (ERP phiên)
          │             │
          └──── Role ───┘
                  │
           RolePermission
                  │
            Permission


ApiClient (external) ──── ApiToken
User 0..1 ──── Partner
```

---

## II. ĐỐI TƯỢNG CHI TIẾT

### 2.1 Branch (Chi nhánh)

**Mô tả:** Đơn vị hoạt động kinh doanh. Mỗi chi nhánh có kho, sổ sách, danh mục riêng. Đây là đơn vị phân quyền chính trong hệ thống.

**Thuộc tính:**

| Thuộc tính | Kiểu | Ràng buộc | Mô tả |
|---|---|---|---|
| id | UUID | PK | |
| code | VARCHAR(20) | UNIQUE, NOT NULL | Mã ngắn (VD: CN_HCM) |
| name | VARCHAR(255) | NOT NULL | Tên chi nhánh |
| address | VARCHAR(500) | NULL | Địa chỉ |
| phone | VARCHAR(50) | NULL | |
| email | VARCHAR(100) | NULL | |
| tax_code | VARCHAR(20) | NULL | MST (nếu chi nhánh có pháp nhân riêng) |
| is_default | TINYINT(1) | DEFAULT 0 | Chi nhánh mặc định toàn tổ chức |
| sort_order | INT | DEFAULT 0 | Thứ tự hiển thị |
| sync_status | VARCHAR(50) | DEFAULT 'local' | local \| synced \| removed |
| deleted_at | DATETIME | NULL | Soft delete cho API delta sync |
| created_by | UUID | NOT NULL | |
| created_at | DATETIME | NOT NULL | |
| updated_by | UUID | NULL | |
| updated_at | DATETIME | NULL | |
| is_active | TINYINT(1) | DEFAULT 1 | |

**Phương thức:**
- `getUsers()` → List\<User\>
- `getActiveUsers()` → List\<User\>
- `deactivate()` — kiểm tra không có giao dịch treo

**Quan hệ:**
- `Branch` N ↔ N `User` qua `UserBranchMembership`
- `Branch` N ↔ N `Role` qua `UserBranchRole`
- `Branch` 1 ↔ N `ApiClient` (NULL branch_id = org-level)

---

### 2.2 User / Employee (Nhân viên)

**Mô tả:** Tài khoản đăng nhập ERP nội bộ của nhân viên. Có thể thuộc nhiều chi nhánh với vai trò khác nhau.

**Thuộc tính:**

| Thuộc tính | Kiểu | Ràng buộc | Mô tả |
|---|---|---|---|
| id | UUID | PK | |
| username | VARCHAR(50) | UNIQUE, NOT NULL | Tên đăng nhập — không đổi sau khi tạo |
| password_hash | VARCHAR(255) | NOT NULL | bcrypt, cost ≥ 12 |
| full_name | VARCHAR(255) | NOT NULL | |
| email | VARCHAR(100) | UNIQUE, NULL | |
| phone | VARCHAR(20) | NULL | |
| avatar_url | VARCHAR(500) | NULL | |
| partner_id | UUID | FK→partners, NULL | Hồ sơ nhân viên trong danh mục đối tác |
| default_branch_id | UUID | FK→branches, NULL | Chi nhánh mặc định khi đăng nhập |
| last_login_at | DATETIME | NULL | |
| failed_login_attempts | TINYINT | DEFAULT 0 | Đếm số lần sai liên tiếp |
| locked_until | DATETIME | NULL | Khóa tạm — NULL hoặc thời điểm mở |
| is_system_admin | TINYINT(1) | DEFAULT 0 | Bypass hoàn toàn mọi kiểm tra quyền |
| created_by | UUID | NULL | NULL nếu là tài khoản seed đầu tiên |
| created_at | DATETIME | NOT NULL | |
| updated_by | UUID | NULL | |
| updated_at | DATETIME | NULL | |
| is_active | TINYINT(1) | DEFAULT 1 | |

**Phương thức:**
- `login(username, password)` → SessionToken | Error
- `logout(sessionId)`
- `changePassword(oldPwd, newPwd)`
- `resetPassword(newPwd)` *(admin call)*
- `getAccessibleBranches()` → List\<Branch\>
- `getEffectivePermissions(branchId)` → Set\<String\>
- `hasPermission(permCode, branchId)` → bool
- `switchBranch(branchId)`

**Quan hệ:**
- `User` N ↔ N `Branch` qua `UserBranchMembership`
- `User` N ↔ N `Role` (scope=org) qua `UserOrgRole`
- `User` N ↔ N `Role` (scope=branch) qua `UserBranchRole`
- `User` 1 ↔ N `UserSession`
- `User` 0..1 → `Partner`

---

### 2.3 UserBranchMembership (Tư cách thành viên Chi nhánh)

**Mô tả:** Xác định user có quyền truy cập (nhìn thấy) chi nhánh nào. Tách biệt với việc được gán role gì.

**Thuộc tính:**

| Thuộc tính | Kiểu | Mô tả |
|---|---|---|
| user_id | UUID | PK, FK→users |
| branch_id | UUID | PK, FK→branches |
| added_by | UUID | Người thêm (ORG_ADMIN hoặc BRANCH_MANAGER) |
| joined_at | DATETIME | Thời điểm được thêm |

**Lý do tách biệt membership và role:**
- Membership = user thấy chi nhánh khi đăng nhập / chọn context
- Role = user làm được gì trong chi nhánh đó
- User có thể là thành viên nhưng chỉ có VIEWER role → thấy nhưng không sửa được

---

### 2.4 Role (Vai trò)

**Thuộc tính:**

| Thuộc tính | Kiểu | Ràng buộc | Mô tả |
|---|---|---|---|
| id | UUID | PK | |
| code | VARCHAR(50) | UNIQUE, NOT NULL | Mã vai trò |
| name | VARCHAR(255) | NOT NULL | Tên hiển thị |
| description | TEXT | NULL | |
| scope | ENUM('org','branch') | NOT NULL | Phạm vi áp dụng |
| is_system | TINYINT(1) | DEFAULT 0 | Vai trò hệ thống — không xóa/sửa |
| created_by | UUID | NOT NULL | |
| created_at | DATETIME | NOT NULL | |
| updated_by | UUID | NULL | |
| updated_at | DATETIME | NULL | |
| is_active | TINYINT(1) | DEFAULT 1 | |

**Ý nghĩa `scope`:**
- `org`: ORG_ADMIN, ORG_VIEWER — gán 1 lần, có hiệu lực toàn tổ chức
- `branch`: tất cả role còn lại — gán tại từng chi nhánh cụ thể

**Phương thức:**
- `addPermission(permissionId)`
- `removePermission(permissionId)`
- `getPermissions()` → List\<Permission\>
- `clone(newCode, newName)` → Role

---

### 2.5 UserOrgRole (Gán role cấp Org)

**Mô tả:** User được gán role phạm vi toàn tổ chức. Người có role này tự động thấy và thao tác (theo quyền) trên TẤT CẢ chi nhánh.

| Thuộc tính | Kiểu | Mô tả |
|---|---|---|
| user_id | UUID | PK, FK→users |
| role_id | UUID | PK, FK→roles (scope='org') |
| granted_by | UUID | |
| granted_at | DATETIME | |

---

### 2.6 UserBranchRole (Gán role cấp Branch)

**Mô tả:** User được gán role tại một chi nhánh cụ thể.

| Thuộc tính | Kiểu | Mô tả |
|---|---|---|
| user_id | UUID | PK, FK→users |
| branch_id | UUID | PK, FK→branches |
| role_id | UUID | PK, FK→roles (scope='branch') |
| granted_by | UUID | |
| granted_at | DATETIME | |

---

### 2.7 Permission (Quyền hạn)

**Cấu trúc:** `{module}.{resource}.{action}`

| Thuộc tính | Kiểu | Mô tả |
|---|---|---|
| id | UUID | PK |
| module | VARCHAR(50) | Cấp 1: user, sales, inventory, api... |
| resource | VARCHAR(100) | Cấp 2: account, role, sales_invoice... |
| action | VARCHAR(20) | Cấp 3: view, create, edit, delete, approve |
| code | VARCHAR(200) | `{module}.{resource}.{action}` — UNIQUE |
| description | VARCHAR(255) | Mô tả |

---

### 2.8 RolePermission (Pivot)

| Thuộc tính | Kiểu |
|---|---|
| role_id | UUID, PK |
| permission_id | UUID, PK |

---

### 2.9 UserSession (Phiên ERP Internal)

**Mô tả:** Phiên đăng nhập của nhân viên vào ERP web app.

| Thuộc tính | Kiểu | Mô tả |
|---|---|---|
| id | UUID | PK |
| user_id | UUID | FK→users |
| token_hash | VARCHAR(255) | SHA-256 của JWT token (để revoke) |
| ip_address | VARCHAR(45) | IPv4 / IPv6 |
| user_agent | TEXT | Trình duyệt / thiết bị |
| current_branch_id | UUID | Chi nhánh đang làm việc trong phiên |
| created_at | DATETIME | |
| expires_at | DATETIME | |
| is_revoked | TINYINT(1) | DEFAULT 0 |

**Phương thức:**
- `isValid()` → bool: `is_revoked = 0 AND expires_at > NOW()`
- `revoke()`

---

### 2.10 ApiClient (External Integration Client)

**Mô tả:** Ứng dụng bên ngoài được cấp quyền truy cập External API. KHÔNG phải cho nhân viên nội bộ.

| Thuộc tính | Kiểu | Mô tả |
|---|---|---|
| id | UUID | PK |
| client_id | VARCHAR(100) | UNIQUE — OAuth2 client_id |
| client_secret | VARCHAR(255) | bcrypt hash của secret |
| name | VARCHAR(255) | Tên hệ thống (VD: Website TMĐT HCM) |
| branch_id | UUID | FK→branches, NULL = toàn tổ chức |
| scope | VARCHAR(500) | api.read, api.write, webhook.manage |
| description | VARCHAR(500) | Mô tả mục đích |
| is_active | TINYINT(1) | |
| created_by | UUID | ORG_ADMIN đã tạo |
| created_at | DATETIME | |
| updated_by | UUID | |
| updated_at | DATETIME | |

**Lưu ý `branch_id`:**
- `branch_id = NULL` → client truy cập dữ liệu tất cả chi nhánh (dùng khi website cần xem toàn bộ)
- `branch_id = <id>` → client chỉ lấy được data của chi nhánh đó

---

### 2.11 ApiToken (External Bearer Token)

| Thuộc tính | Kiểu | Mô tả |
|---|---|---|
| id | UUID | PK |
| client_id | UUID | FK→api_clients |
| token_hash | VARCHAR(255) | SHA-256 của raw token |
| scope | VARCHAR(500) | Scope được cấp |
| expires_at | DATETIME | |
| issued_at | DATETIME | |
| is_revoked | TINYINT(1) | |

---

### 2.12 Partner (Hồ sơ đối tác) — đối tượng liên quan

**Mô tả:** Thực thể nghiệp vụ (KH, NCC, nhân viên, đơn vị vận chuyển...). User nhân viên thường liên kết với `partner_type = 3` (Nhân viên).

- `Partner` tồn tại độc lập — không cần có User
- `User.partner_id` là FK tùy chọn (0..1)
- Vai trò của partner (KH/NCC/...) xét theo nghiệp vụ module, không ở module User

---

## III. LUỒNG TỔNG HỢP QUYỀN

```
getEffectivePermissions(userId, branchId):

  // Bypass hoàn toàn
  IF user.is_system_admin == 1:
    RETURN ALL_PERMISSIONS

  // Cấp Org — áp dụng cho tất cả branch
  orgRoles = SELECT role_id FROM user_org_roles WHERE user_id = userId
  orgPerms = SELECT DISTINCT p.code FROM permissions p
             JOIN role_permissions rp ON rp.permission_id = p.id
             WHERE rp.role_id IN orgRoles

  // Cấp Branch — chỉ branch cụ thể
  branchRoles = SELECT role_id FROM user_branch_roles
                WHERE user_id = userId AND branch_id = branchId
  branchPerms = SELECT DISTINCT p.code FROM permissions p
                JOIN role_permissions rp ON rp.permission_id = p.id
                WHERE rp.role_id IN branchRoles

  RETURN orgPerms UNION branchPerms


getAccessibleBranchIds(userId):
  IF user.is_system_admin == 1:
    RETURN SELECT id FROM branches WHERE is_active = 1

  // Có org role → xem tất cả
  IF EXISTS (SELECT 1 FROM user_org_roles WHERE user_id = userId):
    RETURN SELECT id FROM branches WHERE is_active = 1

  // Ngược lại: từ membership
  RETURN SELECT branch_id FROM user_branch_memberships WHERE user_id = userId
```

---

## IV. PHÂN BIỆT USER vs PARTNER

| Khái niệm | Bảng | Tồn tại độc lập? | Mô tả |
|---|---|---|---|
| User | `users` | Có | Tài khoản đăng nhập, authentication & authorization |
| Partner | `partners` | Có | Thực thể nghiệp vụ (KH, NCC, NV, vận chuyển) |
| Liên kết | `users.partner_id` | — | 1 user → 0..1 partner |

Nhân viên thường có cả User (đăng nhập được) và Partner (`partner_type=3`, để gắn vào chứng từ bán hàng, thanh toán...). Khách hàng/NCC chỉ có Partner, không có User.
