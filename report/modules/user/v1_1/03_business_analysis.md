# MODULE NGƯỜI DÙNG — Phân tích Nghiệp vụ, Ràng buộc & Logic
**Phiên bản:** v1.3  
**Ngày:** 19/04/2026

---

## I. BẢNG PHÂN TÍCH NGHIỆP VỤ

| STT | Nghiệp vụ | Actor | Điều kiện tiên quyết | Kết quả |
|---|---|---|---|---|
| NV-01 | Đăng nhập ERP | User | Tài khoản tồn tại, active, không bị khóa tạm | Session token + danh sách branches |
| NV-02 | Đăng xuất | User | Có session hợp lệ | Session revoked |
| NV-03 | Chuyển chi nhánh làm việc | User | User là thành viên của branch | Context session cập nhật |
| NV-04 | Tạo tài khoản nhân viên | ORG_ADMIN, BRANCH_MANAGER | Username/email chưa tồn tại | User mới |
| NV-05 | Gán nhân viên vào chi nhánh | ORG_ADMIN, BRANCH_MANAGER | User + Branch tồn tại, active | UserBranchMembership mới |
| NV-06 | Gỡ nhân viên khỏi chi nhánh | ORG_ADMIN | Membership tồn tại | Membership bị xóa |
| NV-07 | Khóa / mở tài khoản | ORG_ADMIN | User tồn tại | is_active thay đổi |
| NV-08 | Đặt lại mật khẩu | ORG_ADMIN, BRANCH_MANAGER | User tồn tại | Mật khẩu mới |
| NV-09 | Đổi mật khẩu | User tự làm | Mật khẩu cũ đúng | Mật khẩu mới |
| NV-10 | Cập nhật hồ sơ cá nhân | User tự làm | Có session | Email, phone, avatar cập nhật |
| NV-11 | Tạo vai trò | ORG_ADMIN | Code chưa tồn tại | Role mới |
| NV-12 | Gán quyền vào vai trò | ORG_ADMIN | Role không phải system | RolePermission |
| NV-13 | Gán role cấp Org | ORG_ADMIN | User tồn tại, role scope='org' | UserOrgRole |
| NV-14 | Gán role cấp Branch | ORG_ADMIN, BRANCH_MANAGER | User là thành viên branch, role scope='branch' | UserBranchRole |
| NV-15 | Thu hồi role | ORG_ADMIN, BRANCH_MANAGER | Role assignment tồn tại | Bị xóa |
| NV-16 | Xem quyền hiệu lực | ORG_ADMIN, BRANCH_MANAGER | User tồn tại | Tập permission codes |
| NV-17 | Thu hồi session | ORG_ADMIN / User | Session tồn tại | is_revoked = 1 |
| NV-18 | Tạo external API client | ORG_ADMIN | Branch hợp lệ hoặc NULL | Client + secret (1 lần) |
| NV-19 | Cấp external API token | External system | client_id/secret hợp lệ, client active | Bearer token (24h) |
| NV-20 | Thu hồi external token/client | ORG_ADMIN | Tồn tại | is_revoked = 1 |
| NV-21 | Liên kết user → partner | ORG_ADMIN | Partner tồn tại, chưa liên kết user khác | partner_id cập nhật |

---

## II. RÀNG BUỘC NGHIỆP VỤ

### 2.1 Ràng buộc tài khoản

| Mã | Ràng buộc | Mức độ |
|---|---|---|
| BR-U01 | `username` duy nhất toàn hệ thống | HARD |
| BR-U02 | `username` không thay đổi sau khi tạo | HARD |
| BR-U03 | `email` duy nhất nếu có nhập | HARD |
| BR-U04 | Mật khẩu bcrypt, cost ≥ 12 | HARD |
| BR-U05 | Không xóa user đã có giao dịch/audit — chỉ khóa | HARD |
| BR-U06 | User bị khóa không đăng nhập được | HARD |
| BR-U07 | 5 lần đăng nhập sai → khóa tạm 30 phút | HARD |
| BR-U08 | Mật khẩu mới ≠ mật khẩu cũ | SOFT |
| BR-U09 | Mật khẩu ≥ 8 ký tự, có cả chữ hoa, chữ thường và số | SOFT |
| BR-U10 | ORG_ADMIN tự khóa mình → cảnh báo nếu là ORG_ADMIN duy nhất | HARD |

### 2.2 Ràng buộc chi nhánh & thành viên

| Mã | Ràng buộc | Mức độ |
|---|---|---|
| BR-B01 | User chỉ truy cập data trong các branch mình là thành viên | HARD |
| BR-B02 | User có org role (ORG_ADMIN/ORG_VIEWER) tự động xem tất cả branch | HARD |
| BR-B03 | Gán role branch cho user → user phải là thành viên của branch đó | HARD |
| BR-B04 | Gỡ membership branch → tự động thu hồi role trong branch đó | HARD |
| BR-B05 | Không xóa branch đã có dữ liệu giao dịch — chỉ khóa | HARD |
| BR-B06 | Branch bị khóa → user không làm việc được trong branch đó | HARD |

### 2.3 Ràng buộc vai trò & quyền

| Mã | Ràng buộc | Mức độ |
|---|---|---|
| BR-R01 | Vai trò `is_system = 1` không xóa, không sửa | HARD |
| BR-R02 | Vai trò đang gán cho user không xóa | HARD |
| BR-R03 | Permission code bất biến — không sửa/xóa runtime | HARD |
| BR-R04 | Role scope `org` chỉ gán ở cấp org (user_org_roles) | HARD |
| BR-R05 | Role scope `branch` chỉ gán tại branch cụ thể (user_branch_roles) | HARD |
| BR-R06 | BRANCH_MANAGER chỉ gán role trong branch mình quản lý | HARD |
| BR-R07 | Quyền hiệu lực = union org_perms + branch_perms | HARD |
| BR-R08 | Ít nhất 1 user có ORG_ADMIN role còn active | HARD |

### 2.4 Ràng buộc phiên đăng nhập

| Mã | Ràng buộc | Mức độ |
|---|---|---|
| BR-S01 | Session hết hạn (`expires_at < NOW()`) → không hợp lệ | HARD |
| BR-S02 | Session bị revoke (`is_revoked = 1`) → không hợp lệ | HARD |
| BR-S03 | TTL mặc định: 8 giờ | SOFT |
| BR-S04 | Đổi mật khẩu → revoke tất cả session hiện có | HARD |

### 2.5 Ràng buộc External API

| Mã | Ràng buộc | Mức độ |
|---|---|---|
| BR-A01 | `client_secret` hiển thị 1 lần, chỉ lưu bcrypt hash | HARD |
| BR-A02 | External token TTL = 86.400 giây (24h) | HARD |
| BR-A03 | Client bị deactivate → không cấp token mới | HARD |
| BR-A04 | Chỉ ORG_ADMIN tạo/thu hồi external client | HARD |
| BR-A05 | External API token KHÔNG dùng được cho ERP internal API | HARD |
| BR-A06 | Internal session token KHÔNG dùng được cho External API | HARD |

### 2.6 Ràng buộc User-Partner mapping

| Mã | Ràng buộc | Mức độ |
|---|---|---|
| BR-P01 | 1 user → tối đa 1 partner | HARD |
| BR-P02 | 1 partner tồn tại độc lập (không cần user) | HARD |
| BR-P03 | Xóa/deactivate partner → `users.partner_id` SET NULL | HARD |

---

## III. LOGIC TÍNH TOÁN

### 3.1 Effective Permissions (2 cấp)

```
FUNCTION getEffectivePermissions(userId, branchId):
  // Bypass hoàn toàn
  IF users[userId].is_system_admin == 1:
    RETURN ALL_PERMISSION_CODES

  // Cấp Org — áp dụng tất cả branch
  orgRoleIds = SELECT role_id FROM user_org_roles
               WHERE user_id = userId

  // Cấp Branch — chỉ branch này
  branchRoleIds = SELECT role_id FROM user_branch_roles
                  WHERE user_id = userId AND branch_id = branchId

  allRoleIds = orgRoleIds UNION branchRoleIds

  RETURN SELECT DISTINCT p.code
         FROM permissions p
         JOIN role_permissions rp ON rp.permission_id = p.id
         WHERE rp.role_id IN allRoleIds
```

---

### 3.2 Accessible Branches

```
FUNCTION getAccessibleBranchIds(userId):
  // Bypass toàn bộ
  IF users[userId].is_system_admin == 1:
    RETURN SELECT id FROM branches WHERE is_active = 1

  // Có org-level role → xem tất cả chi nhánh
  hasOrgRole = SELECT COUNT(*) FROM user_org_roles WHERE user_id = userId
  IF hasOrgRole > 0:
    RETURN SELECT id FROM branches WHERE is_active = 1

  // Ngược lại: chỉ branch có membership
  RETURN SELECT branch_id FROM user_branch_memberships
         WHERE user_id = userId
```

---

### 3.3 Logic khóa tài khoản tạm thời

```
FUNCTION checkLoginLock(user):
  IF user.locked_until IS NOT NULL AND locked_until > NOW():
    remaining = TIMESTAMPDIFF(SECOND, NOW(), locked_until)
    THROW AccountTemporarilyLocked(remaining_seconds)

FUNCTION recordLoginFailure(user):
  user.failed_login_attempts += 1
  IF user.failed_login_attempts >= 5:
    user.locked_until = NOW() + INTERVAL 30 MINUTE
  SAVE user

FUNCTION recordLoginSuccess(user):
  user.failed_login_attempts = 0
  user.locked_until = NULL
  user.last_login_at = NOW()
  SAVE user
```

---

### 3.4 Kiểm tra quyền (inline check)

```
FUNCTION hasPermission(userId, branchId, permissionCode):
  // Nhanh nhất: check is_system_admin trong JWT payload
  IF token.is_system_admin: RETURN true

  // Nếu là org role (ORG_ADMIN) → có thể bypass tiếp
  IF permissionCode thuộc nhóm "view" AND token.has_org_role: RETURN true

  effectivePerms = getEffectivePermissions(userId, branchId)
  // Cache theo (userId, branchId) với TTL 5 phút để tránh query liên tục
  RETURN permissionCode IN effectivePerms
```

---

### 3.5 Internal Session Token — JWT Payload

```json
{
  "sub": "user-uuid",
  "username": "nguyen.van.a",
  "full_name": "Nguyễn Văn A",
  "is_system_admin": false,
  "has_org_role": true,
  "branch_ids": ["b1-uuid", "b2-uuid"],
  "current_branch_id": "b1-uuid",
  "default_branch_id": "b1-uuid",
  "iat": 1713520000,
  "exp": 1713548800
}
```

**Lưu ý:** `branch_ids` trong JWT là snapshot lúc đăng nhập. Nếu admin thay đổi membership trong khi user đang đăng nhập → có thể lệch. Giải pháp: revoke session cũ khi thay đổi membership, hoặc re-validate mỗi request (có thể dùng short-lived JWT + refresh token pattern).

---

### 3.6 External API Token — Kiểm tra

```
FUNCTION validateExternalToken(bearerToken, requestedBranchCode):
  tokenHash = SHA256(bearerToken)

  record = SELECT t.*, c.branch_id AS client_branch_id, c.scope, c.is_active
           FROM api_tokens t
           JOIN api_clients c ON c.id = t.client_id
           WHERE t.token_hash = tokenHash
             AND t.is_revoked = 0
             AND t.expires_at > NOW()
             AND c.is_active = 1

  IF NOT record: THROW Unauthorized

  // Kiểm tra branch access
  IF record.client_branch_id IS NOT NULL:
    requestedBranch = SELECT id FROM branches WHERE code = requestedBranchCode
    IF record.client_branch_id != requestedBranch.id:
      THROW Forbidden("Client không có quyền truy cập chi nhánh này")

  RETURN {client_id, scope, branch_id: record.client_branch_id}
```

---

### 3.7 Gỡ membership → cascade thu hồi role

```
FUNCTION removeBranchMembership(userId, branchId, removedBy):
  // 1. Xóa membership
  DELETE FROM user_branch_memberships
  WHERE user_id = userId AND branch_id = branchId

  // 2. Thu hồi tất cả branch role trong branch đó
  DELETE FROM user_branch_roles
  WHERE user_id = userId AND branch_id = branchId

  // 3. Revoke session đang làm việc tại branch đó
  UPDATE user_sessions SET is_revoked = 1
  WHERE user_id = userId AND current_branch_id = branchId

  // 4. Ghi audit
  INSERT audit_logs(...)
```

---

## IV. PHÂN TÍCH TRƯỜNG HỢP ĐẶC BIỆT

### 4.1 Nhân viên làm nhiều chi nhánh

**Tình huống:** Nguyễn Văn A vừa bán hàng ở CN HCM (SALES_STAFF), vừa hỗ trợ quản lý kho ở CN HN (WAREHOUSE_STAFF).

**Giải pháp:**
- `user_branch_memberships`: `(A, HCM)` và `(A, HN)`
- `user_branch_roles`: `(A, HCM, SALES_STAFF)` và `(A, HN, WAREHOUSE_STAFF)`
- JWT khi đăng nhập: `branch_ids: [HCM_id, HN_id]`
- UI cho phép A chọn đang làm việc ở chi nhánh nào
- Khi A ở context HCM → quyền SALES_STAFF; khi ở HN → quyền WAREHOUSE_STAFF

### 4.2 Giám đốc/Kế toán trưởng xem tất cả chi nhánh

**Tình huống:** Giám đốc Lê Văn B cần xem báo cáo tổng hợp của tất cả chi nhánh.

**Giải pháp:**
- Gán `UserOrgRole`: `(B, ORG_VIEWER)`
- `getAccessibleBranchIds(B)` → tất cả chi nhánh active
- Giao diện báo cáo cho phép chọn "Tất cả chi nhánh" hoặc từng chi nhánh
- B chỉ có quyền view (ORG_VIEWER permissions) — không sửa dữ liệu

### 4.3 Website TMĐT lấy dữ liệu sản phẩm tất cả chi nhánh

**Tình huống:** Website cần xem tồn kho của tất cả chi nhánh để hiển thị "còn hàng".

**Giải pháp:**
- ORG_ADMIN tạo `api_clients` với `branch_id = NULL`, `scope = api.read`
- External API trả về dữ liệu tổng hợp tất cả chi nhánh
- Header `X-Branch` là tùy chọn — nếu không truyền → trả tất cả branch client được phép

### 4.4 Website TMĐT chỉ bán hàng 1 chi nhánh

**Tình huống:** Website riêng của chi nhánh HCM, chỉ cần dữ liệu HCM.

**Giải pháp:**
- Tạo `api_clients` với `branch_id = HCM_id`, `scope = api.read`
- External API tự lọc `WHERE branch_id = HCM_id`
- Ngay cả khi client không truyền `X-Branch` → vẫn chỉ trả data HCM

### 4.5 Nhân viên mới chưa có chi nhánh

**Tình huống:** Admin tạo tài khoản cho nhân viên mới nhưng chưa phân công chi nhánh.

**Giải pháp:**
- User được tạo nhưng `user_branch_memberships` rỗng
- User đăng nhập được → `branch_ids: []` trong JWT
- UI hiển thị thông báo "Chưa được gán chi nhánh, liên hệ quản trị viên"
- User không truy cập được dữ liệu nghiệp vụ nào

---

## V. SỰ KIỆN AUDIT CẦN GHI

| Sự kiện | Ghi field_changes? | Ghi chú |
|---|---|---|
| Tạo user | Không | Dữ liệu mới |
| Sửa user | Có | full_name, email, phone, default_branch |
| Khóa/mở user | Có | is_active: 1→0 hoặc 0→1 |
| Đặt lại mật khẩu | Không | Không ghi hash |
| Đổi mật khẩu | Không | Không ghi hash |
| Gán vào chi nhánh | Không | Ghi user_id + branch_id |
| Gỡ khỏi chi nhánh | Không | Ghi user_id + branch_id |
| Đăng nhập thành công | Không | Action + IP + user_agent |
| Đăng nhập thất bại | Không | Action + IP + lý do |
| Đăng xuất | Không | Action + session_id |
| Thu hồi session | Không | session_id |
| Gán role org | Không | user_id + role_id |
| Gán role branch | Không | user_id + branch_id + role_id |
| Thu hồi role | Không | user_id + role_id |
| Sửa role (thêm/bớt permission) | Có | permission được thêm/xóa |
| Tạo external client | Không | Không ghi secret |
| Deactivate external client | Không | client_id |
