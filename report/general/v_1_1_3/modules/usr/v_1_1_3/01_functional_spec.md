# MODULE USR — ĐẶC TẢ CHỨC NĂNG (Người dùng & Phân quyền)
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** Nhóm user; quyền tùy chỉnh per-user; phạm vi theo danh sách branch; quyền đặc biệt sản phẩm

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **User** | Tài khoản đăng nhập hệ thống; bắt buộc liên kết với một Profile |
| **Role** | Tập hợp các quyền được đặt tên; có phạm vi `org` hoặc `branch` |
| **Permission** | Quyền thực hiện một thao tác cụ thể; cấu trúc `module.feature.action` |
| **Org Level** | Phạm vi toàn tổ chức — role được áp dụng cho tất cả chi nhánh |
| **Branch Level** | Phạm vi chi nhánh cụ thể — role chỉ có hiệu lực tại một chi nhánh |
| **User Group** | Nhóm user được gán chung một tập role; tiện quản lý nhiều user cùng loại |
| **Custom Permission** | Quyền được gán trực tiếp cho một user riêng lẻ (override role) |
| **is_system_admin** | Cờ bypass toàn bộ kiểm tra quyền; chỉ dành cho tài khoản quản trị hệ thống |
| **Branch Membership** | Liên kết user với chi nhánh — user chỉ thấy dữ liệu của chi nhánh mình thuộc |
| **Quyền hiệu lực** | Tập hợp cuối cùng sau UNION: org roles + branch roles + group roles + custom permissions |

---

## II. TỔNG QUAN

Module USR quản lý vòng đời người dùng, vai trò và phân quyền. Điểm mới trong v1.1.2:
- Hỗ trợ **nhóm user** (`usr_user_groups`) để phân quyền theo nhóm
- **Quyền tùy chỉnh** (`usr_user_custom_permissions`) per user
- Phân quyền theo **danh sách chi nhánh** (không chỉ 1 chi nhánh)
- **Quyền đặc biệt** cho sản phẩm: cập nhật ảnh hoặc cập nhật toàn bộ

---

## III. DANH SÁCH CHỨC NĂNG

### 3.1 Quản lý người dùng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-U-01 | Tạo người dùng | Tạo tài khoản, chọn/tạo profile liên kết |
| USR-U-02 | Cập nhật người dùng | Sửa thông tin, đổi mật khẩu, trạng thái |
| USR-U-03 | Vô hiệu hóa người dùng | Đặt `is_active=0`, thu hồi tất cả session |
| USR-U-04 | Khôi phục người dùng | Kích hoạt lại tài khoản |
| USR-U-05 | Gán chi nhánh | Gán user vào một hoặc nhiều chi nhánh |
| USR-U-06 | Đặt lại mật khẩu | Reset password với email xác nhận |

### 3.2 Quản lý vai trò

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-R-01 | Tạo vai trò | Tạo role với danh sách quyền, chọn scope (org/branch) |
| USR-R-02 | Cập nhật vai trò | Sửa tên, thêm/bỏ quyền |
| USR-R-03 | Xóa vai trò | Kiểm tra không còn user/nhóm gán trước khi xóa |
| USR-R-04 | Gán role cho user | Gán ở cấp org hoặc cấp branch |
| USR-R-05 | Thu hồi role | Xóa gán role khỏi user |

### 3.3 Nhóm người dùng *(MỚI)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-GRP-01 | Tạo nhóm user | `usr_user_groups` — đặt tên, mô tả |
| USR-GRP-02 | Thêm user vào nhóm | `usr_user_group_members` |
| USR-GRP-03 | Gán role cho nhóm | `usr_user_group_roles` — role áp dụng cho cả nhóm |
| USR-GRP-04 | Xem quyền hiệu lực của nhóm | Liệt kê toàn bộ permissions từ roles của nhóm |

### 3.4 Quyền tùy chỉnh per-user *(MỚI)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-CP-01 | Thêm quyền custom cho user | Grant quyền riêng lẻ cho user cụ thể |
| USR-CP-02 | Thu hồi quyền custom | Deny quyền (kể cả quyền đã có từ role) |
| USR-CP-03 | Xem quyền hiệu lực | Hiển thị quyền cuối cùng = roles + custom |

### 3.5 Quản lý quyền

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-P-01 | Xem danh sách quyền | Liệt kê theo module.feature.action |
| USR-P-02 | Kiểm tra quyền | Check quyền theo user + branch + resource |
| USR-P-03 | Seed quyền hệ thống | Script khởi tạo đầy đủ quyền |

### 3.6 Xác thực

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-A-01 | Đăng nhập | Username/password → JWT token |
| USR-A-02 | Đăng xuất | Thu hồi session/token |
| USR-A-03 | Làm mới token | Refresh token |
| USR-A-04 | Lịch sử đăng nhập | Xem các session gần đây |

---

## IV. MÔ HÌNH PHÂN QUYỀN (CẬP NHẬT v1.1.2)

### 4.1 Cấu trúc 3 cấp permission

```
Module → Feature → Action
Ví dụ: inv.product.update_image
```

### 4.2 Công thức quyền hiệu lực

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

**Quy tắc ưu tiên:**
- Custom DENY > Custom GRANT > Role
- Role ở cấp org áp dụng cho tất cả branch mà user thuộc về
- Role ở cấp branch chỉ có hiệu lực tại branch được chỉ định

### 4.3 Phạm vi theo danh sách chi nhánh

- Một user có thể được gán role branch cho **nhiều chi nhánh**
- Ví dụ: user A có `BRANCH_MANAGER` tại CN_HCM và CN_HN → quản lý cả 2 chi nhánh
- API trả về dữ liệu theo `branch_id` trong JWT (chi nhánh đang làm việc)

### 4.4 Quyền đặc biệt sản phẩm

| Permission code | Mô tả |
|----------------|-------|
| `inv.product.update_image` | Chỉ được upload/thay ảnh sản phẩm; không được sửa tên, giá, thông tin khác |
| `inv.product.update_all` | Cập nhật toàn bộ thông tin sản phẩm bao gồm giá, mô tả, danh mục |

> Mục đích: phân tách nhân viên nội dung (chỉ cần cập nhật ảnh) với quản lý kho (cập nhật đầy đủ).

---

## V. LUỒNG CHÍNH

### Luồng đăng nhập

```
1. POST /auth/login {username, password}
2. Kiểm tra usr_users.is_active = 1
3. Verify bcrypt(password, password_hash)
4. Load danh sách branch memberships
5. INSERT usr_user_sessions (token_hash, expires_at = now + 8h)
6. Ghi aud_module_queue (event=USER_LOGIN)
7. Trả về JWT {user_id, branch_ids[], default_branch_id} + refresh_token
```

### Luồng kiểm tra quyền (v1.1.2)

```sql
-- Lấy tất cả permissions hiệu lực của user tại branch
WITH all_permissions AS (
    -- 1. Org-level roles
    SELECT p.code, 'org_role' AS source, NULL AS effect
    FROM usr_user_org_roles uor
    JOIN usr_role_permissions rp ON rp.role_id = uor.role_id
    JOIN usr_permissions p ON p.id = rp.permission_id
    WHERE uor.user_id = :uid AND uor.is_active = 1

    UNION ALL

    -- 2. Branch-level roles
    SELECT p.code, 'branch_role', NULL
    FROM usr_user_branch_roles ubr
    JOIN usr_role_permissions rp ON rp.role_id = ubr.role_id
    JOIN usr_permissions p ON p.id = rp.permission_id
    WHERE ubr.user_id = :uid AND ubr.branch_id = :bid AND ubr.is_active = 1

    UNION ALL

    -- 3. Group roles
    SELECT p.code, 'group_role', NULL
    FROM usr_user_group_members ugm
    JOIN usr_user_group_roles ugr ON ugr.group_id = ugm.group_id
    JOIN usr_role_permissions rp ON rp.role_id = ugr.role_id
    JOIN usr_permissions p ON p.id = rp.permission_id
    WHERE ugm.user_id = :uid AND ugm.is_active = 1

    UNION ALL

    -- 4. Custom permissions (grant/deny)
    SELECT p.code, 'custom', ucp.effect
    FROM usr_user_custom_permissions ucp
    JOIN usr_permissions p ON p.id = ucp.permission_id
    WHERE ucp.user_id = :uid
      AND (ucp.branch_id IS NULL OR ucp.branch_id = :bid)
)
SELECT code FROM all_permissions
WHERE code = :permission_code
  AND code NOT IN (
      SELECT code FROM all_permissions WHERE effect = 'deny'
  )
LIMIT 1;
```

---

## VI. QUY TẮC NGHIỆP VỤ

### 6.1 Ràng buộc bắt buộc

- `usr_users.profile_id` NOT NULL — mọi user phải có profile
- Một email chỉ tương ứng với một user đang active
- User `is_active=0` không thể đăng nhập; mọi session bị thu hồi ngay
- Không thể xóa user có giao dịch; chỉ được vô hiệu hóa

### 6.2 Mật khẩu

- Bcrypt với cost factor ≥ 12
- Tối thiểu 8 ký tự, có chữ hoa + số + ký tự đặc biệt
- Không được đặt lại 5 mật khẩu đã dùng gần nhất

---

## VII. PHÂN QUYỀN MODULE USR

| Action | Permission code |
|--------|----------------|
| Xem danh sách user | `usr.user.view` |
| Tạo/sửa user | `usr.user.create`, `usr.user.update` |
| Vô hiệu hóa user | `usr.user.delete` |
| Quản lý role | `usr.role.create/update/delete` |
| Gán role | `usr.role_assignment.create` |
| Quản lý nhóm user | `usr.user_group.create/update/delete` |
| Thêm user vào nhóm | `usr.user_group.manage_members` |
| Quản lý quyền custom | `usr.custom_permission.manage` |
| Xem quyền | `usr.permission.view` |
