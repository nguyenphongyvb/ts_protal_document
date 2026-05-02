# MODULE NGƯỜI DÙNG — Chức năng, Quy trình & Phân quyền
**Phiên bản:** v1.3  
**Ngày:** 19/04/2026  
**Tham khảo:** software_report_v3.md §2, §8 | database_report_v3.md §9 | api_report_v2.md §I

---

## I. MÔ HÌNH TỔ CHỨC

### 1.1 Phân cấp

```
Organization (toàn tổ chức — 1 duy nhất, không cần bảng riêng)
  └── Branch (chi nhánh — nhiều)
        └── User/Employee (nhân viên — thuộc 1 hoặc nhiều chi nhánh)
```

**Giải thích:**
- **Organization**: cấp toàn tổ chức. Không có bảng riêng — dùng cấu hình hệ thống (`system_config`). Quyền org-level được mô hình hoá bằng role có `scope = 'org'`.
- **Branch**: đơn vị hoạt động độc lập (kho, danh mục, sổ sách riêng). Đây là đơn vị phân quyền chính.
- **Employee/User**: nhân viên nội bộ. Có thể thuộc nhiều chi nhánh với vai trò khác nhau.

### 1.2 Quy tắc hiển thị dữ liệu

| Loại user | Xem dữ liệu |
|---|---|
| `is_system_admin = 1` | Toàn bộ tất cả chi nhánh (bypass hoàn toàn) |
| Có role scope `org` (ORG_ADMIN, ORG_VIEWER) | Tất cả chi nhánh trong tổ chức |
| Có role scope `branch` | Chỉ các chi nhánh được gán cụ thể |
| Thuộc nhiều chi nhánh | Union dữ liệu của các chi nhánh đó |

---

## II. PHẠM VI MODULE

| Trong phạm vi | Ngoài phạm vi |
|---|---|
| Quản lý tài khoản nhân viên nội bộ | SSO / LDAP / OAuth xã hội |
| Phân quyền vai trò theo org / branch | 2FA (đề xuất phase 2) |
| Quản lý phiên đăng nhập ERP (internal) | Quản lý khách hàng / đối tác |
| Xác thực API external (OAuth2) | Quản lý nhân sự / lương |
| Mapping user ↔ profile (partner) | Workflow phê duyệt phức tạp |

---

## III. CHỨC NĂNG CHI TIẾT

### 3.1 Quản lý tài khoản (Account Management)

**Mô tả:** ORG_ADMIN hoặc BRANCH_MANAGER quản lý vòng đời tài khoản nhân viên.

**Chức năng:**
- Tạo / sửa / khóa tài khoản
- Đặt lại mật khẩu (admin, không cần mật khẩu cũ)
- Gán nhân viên vào chi nhánh (`user_branch_memberships`)
- Gán chi nhánh mặc định (`default_branch_id`)
- Liên kết với hồ sơ đối tác (`partner_id` — tùy chọn, thường là partner_type=3 nhân viên)
- Xem lịch sử đăng nhập, phiên đang hoạt động

**Ràng buộc:**
- `username` duy nhất toàn hệ thống, không đổi sau khi tạo
- `email` duy nhất nếu có nhập
- Mật khẩu bcrypt (cost ≥ 12)
- Không xóa user đã có audit log — chỉ khóa (`is_active = 0`)
- Sau 5 lần đăng nhập sai → khóa tạm 30 phút
- ORG_ADMIN tự khóa mình → cảnh báo nếu là ORG_ADMIN duy nhất còn active

---

### 3.2 Hồ sơ cá nhân (Self-service)

**Chức năng:**
- Đổi mật khẩu (cần mật khẩu cũ đúng)
- Cập nhật email, phone, avatar
- Xem lịch sử đăng nhập của bản thân
- Thu hồi phiên của bản thân (logout thiết bị khác)
- Chọn chi nhánh làm việc hiện tại (context switch)

---

### 3.3 Quản lý vai trò (Role Management)

**Chức năng:**
- Tạo / sửa vai trò tùy chỉnh (trong phạm vi quyền của mình)
- Gán permissions vào vai trò
- Vai trò hệ thống (`is_system = 1`): không xóa, không sửa
- Clone vai trò để tạo vai trò tương tự

**Vai trò hệ thống:**

| Mã | Scope | Mô tả |
|---|---|---|
| ORG_ADMIN | org | Quản trị toàn tổ chức, xem tất cả chi nhánh |
| ORG_VIEWER | org | Chỉ xem toàn tổ chức (không chỉnh sửa) |
| BRANCH_MANAGER | branch | Quản lý chi nhánh được gán |
| ACCOUNTANT | branch | Kế toán, quỹ, báo cáo trong chi nhánh |
| WAREHOUSE_STAFF | branch | Quản lý kho trong chi nhánh |
| SALES_STAFF | branch | Bán hàng trong chi nhánh |
| PURCHASE_STAFF | branch | Mua hàng trong chi nhánh |
| VIEWER | branch | Chỉ xem báo cáo trong chi nhánh |

---

### 3.4 Phân quyền nhân viên (Role Assignment)

**Mô hình 2 cấp:**

```
Cấp 1 — Org scope:
  user_org_roles: user_id + role_id (ORG_ADMIN, ORG_VIEWER)
  → quyền áp dụng TẤT CẢ chi nhánh

Cấp 2 — Branch scope:
  user_branch_roles: user_id + branch_id + role_id
  → quyền chỉ trong chi nhánh đó
```

**Quyền hiệu lực = union của cả 2 cấp tại branch đang làm việc.**

**Ràng buộc:**
- Role scope `org` chỉ được gán ở cấp org
- Role scope `branch` chỉ được gán tại branch cụ thể
- ORG_ADMIN quản lý tất cả role assignment
- BRANCH_MANAGER chỉ gán role scope `branch` trong chi nhánh mình quản lý

---

### 3.5 Quản lý phiên ERP (Internal Session)

**Mô tả:** Phiên đăng nhập web ERP nội bộ.

**Chức năng:**
- Đăng nhập → JWT session token (8 giờ TTL)
- Đăng xuất → revoke token
- Xem / thu hồi phiên cụ thể
- Context switch: chọn chi nhánh làm việc

**Ràng buộc:**
- Phiên hết hạn → không hợp lệ
- Phiên bị revoke → không hợp lệ
- Tối đa 5 phiên đồng thời / user (đề xuất)

---

### 3.6 Quản lý API External (OAuth2)

**Mô tả:** Cấp quyền truy cập cho **hệ thống ngoài** (e-commerce, POS, app mobile...) qua OAuth2 client_credentials. Đây là bộ API **tách biệt** với ERP internal API.

**Chức năng:**
- Đăng ký external client (tên, scope, chi nhánh áp dụng)
- Sinh `client_id` / `client_secret`
- Bật / tắt client
- Thu hồi token
- Xem lịch sử gọi API, webhook delivery log

**Scope:**

| Scope | Quyền |
|---|---|
| `api.read` | Đọc sản phẩm, tồn kho, bảng giá, chi nhánh |
| `api.write` | Tạo/cập nhật qua External API |
| `webhook.manage` | Quản lý đăng ký webhook |

**Ràng buộc:**
- `client_secret` hiển thị 1 lần khi tạo
- Token TTL: 86.400 giây (24h)
- Chỉ ORG_ADMIN mới cấp/thu hồi external client
- `branch_id = NULL` trong api_clients → client truy cập tất cả chi nhánh (org-level)
- `branch_id = <id>` → client chỉ truy cập chi nhánh đó

---

## IV. HAI BỘ API — PHÂN BIỆT RÕ

### 4.1 Bộ 1 — Internal ERP API

| Thuộc tính | Giá trị |
|---|---|
| **Mục đích** | Phục vụ ERP web frontend (SPA/SSR nội bộ) |
| **Đối tượng** | Nhân viên đăng nhập vào hệ thống |
| **Xác thực** | Session token (JWT) từ `POST /api/auth/login` |
| **Header** | `Authorization: Bearer {session_token}` |
| **Context** | `X-Branch: {branch_id}` (chi nhánh đang làm việc) |
| **Phạm vi** | Toàn bộ nghiệp vụ ERP (kế toán, kho, bán, mua, quỹ...) |
| **URL prefix** | `/api/erp/v1/...` |
| **Quản lý session** | Bảng `user_sessions` |

```
POST /api/auth/login
  Body: {username, password}
  ← {session_token, user_info, branches[]}

GET /api/erp/v1/sales/invoices
  Header: Authorization: Bearer {session_token}
  Header: X-Branch: {branch_id}
```

---

### 4.2 Bộ 2 — External Integration API

| Thuộc tính | Giá trị |
|---|---|
| **Mục đích** | Cho hệ thống ngoài (e-commerce, POS, marketplace) tích hợp |
| **Đối tượng** | Ứng dụng bên thứ ba (machine-to-machine) |
| **Xác thực** | OAuth2 client_credentials → Bearer token |
| **Token endpoint** | `POST /api/oauth/token` |
| **Header** | `Authorization: Bearer {access_token}`, `X-Branch: {branch_code}` |
| **Phạm vi** | Sản phẩm, tồn kho, bảng giá, chi nhánh (theo scope) |
| **URL prefix** | `/api/ext/v1/...` |
| **Quản lý** | Bảng `api_clients` + `api_tokens` |

```
POST /api/oauth/token
  Body: {client_id, client_secret, grant_type=client_credentials, scope=api.read}
  ← {access_token, token_type, expires_in}

GET /api/ext/v1/products
  Header: Authorization: Bearer {access_token}
  Header: X-Branch: cn_hcm
```

---

## V. QUY TRÌNH CHỨC NĂNG

### 5.1 Quy trình đăng nhập ERP

```
[User nhập username + password]
         │
         ▼
[Kiểm tra: username tồn tại? is_active=1? không bị khóa tạm?]
         │ OK
         ▼
[Xác thực bcrypt(password, hash)]
         │ MATCH
         ▼
[Lấy danh sách chi nhánh user được truy cập]
  getAccessibleBranches(user_id)
         │
         ▼
[Tạo JWT session token]
  payload: {user_id, is_system_admin, branch_ids[], default_branch_id, exp}
         │
         ▼
[Ghi user_sessions, cập nhật last_login_at, reset failed_attempts]
         │
         ▼
[Ghi audit log: user.login.success]
         │
         ▼
[Trả về: session_token + user_info + branches[]]
```

---

### 5.2 Quy trình kiểm tra quyền (2 cấp)

```
[Request: session_token + X-Branch: branch_id]
         │
         ▼
[Validate JWT → user_id, is_system_admin]  ──INVALID──► [401]
         │VALID
         ▼
[is_system_admin = 1?]  ──YES──► [ALLOW]
         │NO
         ▼
[User có ORG_ADMIN / ORG_VIEWER role?]
  SELECT FROM user_org_roles
  ──YES (ORG_ADMIN)──► [ALLOW đọc + ghi tất cả]
  ──YES (ORG_VIEWER)──► [Chỉ ALLOW action=view]
         │ Không có org role
         ▼
[Kiểm tra user thuộc branch_id trong X-Branch?]
  user_branch_memberships  ──NO──► [403]
         │YES
         ▼
[Tổng hợp quyền: org_perms UNION branch_perms]
         │
         ▼
[Permission code yêu cầu có trong tập?]
  ──NO──► [403]    ──YES──► [ALLOW]
```

---

### 5.3 Quy trình cấp External API token

```
[External app gọi POST /api/oauth/token]
         │
         ▼
[Tìm api_clients theo client_id, is_active=1]  ──NOT FOUND──► [401]
         │FOUND
         ▼
[bcrypt.verify(client_secret, stored_hash)]  ──FAIL──► [401]
         │OK
         ▼
[Validate requested scope ⊆ client.scope]  ──EXCEED──► [403]
         │OK
         ▼
[Sinh raw token (32 bytes random hex)]
[Lưu SHA-256(token) vào api_tokens, TTL 24h]
         │
         ▼
[Trả về: {access_token, token_type, expires_in}]
```

---

## VI. PHÂN TÍCH QUYỀN MODULE

### 6.1 Danh sách permissions module User

```
-- Quản lý tài khoản
user.account.view
user.account.create
user.account.edit
user.account.deactivate
user.account.reset_password
user.account.assign_branch

-- Vai trò & Quyền
user.role.view
user.role.manage
user.permission.view

-- Phiên đăng nhập
user.session.view_all
user.session.revoke
user.profile.edit_own

-- External API
api.client.view
api.client.manage
api.webhook.view
api.webhook.manage
api.webhook_log.view
```

### 6.2 Ma trận quyền theo vai trò

| Permission | ORG_ADMIN | ORG_VIEWER | BRANCH_MANAGER | ACCOUNTANT | SALES | WAREHOUSE | PURCHASE | VIEWER |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| user.account.view | ✓ | ✓ | ✓ (branch) | — | — | — | — | — |
| user.account.create | ✓ | — | ✓ (branch) | — | — | — | — | — |
| user.account.edit | ✓ | — | ✓ (branch) | — | — | — | — | — |
| user.account.deactivate | ✓ | — | — | — | — | — | — | — |
| user.account.reset_password | ✓ | — | ✓ (branch) | — | — | — | — | — |
| user.account.assign_branch | ✓ | — | — | — | — | — | — | — |
| user.role.view | ✓ | ✓ | ✓ | — | — | — | — | — |
| user.role.manage | ✓ | — | — | — | — | — | — | — |
| user.session.view_all | ✓ | — | ✓ | — | — | — | — | — |
| user.session.revoke | ✓ | — | ✓ | — | — | — | — | — |
| user.profile.edit_own | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| api.client.manage | ✓ | — | — | — | — | — | — | — |
| api.webhook.manage | ✓ | — | ✓ | — | — | — | — | — |
| api.webhook_log.view | ✓ | ✓ | ✓ | — | — | — | — | — |

### 6.3 Ánh xạ sang Audit Log

| Action | module | action | resource_type |
|---|---|---|---|
| Tạo user | user | create | user_account |
| Sửa user | user | edit | user_account |
| Khóa user | user | deactivate | user_account |
| Đặt lại mật khẩu | user | reset_password | user_account |
| Gán user vào branch | user | assign_branch | user_branch |
| Đăng nhập thành công | user | login_success | user_session |
| Đăng nhập thất bại | user | login_failed | user_account |
| Đăng xuất | user | logout | user_session |
| Thu hồi session | user | revoke_session | user_session |
| Gán role org | user | assign_role | user_org_role |
| Gán role branch | user | assign_role | user_branch_role |
| Thu hồi role | user | revoke_role | user_org_role / user_branch_role |
| Tạo external client | api | create | api_client |
| Thu hồi external client | api | deactivate | api_client |
