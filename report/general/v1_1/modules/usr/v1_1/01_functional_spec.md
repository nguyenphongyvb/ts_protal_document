# MODULE USR — ĐẶC TẢ CHỨC NĂNG (Người dùng & Phân quyền)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. TỔNG QUAN

Module USR quản lý toàn bộ vòng đời người dùng, vai trò và phân quyền truy cập trong hệ thống TS Portal. Mỗi người dùng bắt buộc liên kết với một `sys_profiles` (profile cá nhân hoặc tổ chức).

---

## II. DANH SÁCH CHỨC NĂNG

### 2.1 Quản lý người dùng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-U-01 | Tạo người dùng | Tạo tài khoản mới, chọn/tạo profile liên kết |
| USR-U-02 | Cập nhật người dùng | Sửa thông tin, đổi mật khẩu, trạng thái |
| USR-U-03 | Vô hiệu hóa người dùng | Đặt `is_active=0`, thu hồi tất cả session |
| USR-U-04 | Khôi phục người dùng | Kích hoạt lại tài khoản |
| USR-U-05 | Gán chi nhánh | Gán/xóa người dùng khỏi chi nhánh |
| USR-U-06 | Đặt lại mật khẩu | Reset password với email xác nhận |

### 2.2 Quản lý vai trò

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-R-01 | Tạo vai trò | Tạo role với danh sách quyền |
| USR-R-02 | Cập nhật vai trò | Sửa tên, thêm/bỏ quyền |
| USR-R-03 | Xóa vai trò | Kiểm tra không còn user gán trước khi xóa |
| USR-R-04 | Gán role cho user | Gán ở cấp org hoặc cấp branch |
| USR-R-05 | Thu hồi role | Xóa gán role khỏi user |

### 2.3 Quản lý quyền

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-P-01 | Xem danh sách quyền | Liệt kê theo module.feature.action |
| USR-P-02 | Kiểm tra quyền | Check quyền theo user + branch + resource |
| USR-P-03 | Seed quyền hệ thống | Script khởi tạo đầy đủ quyền theo spec |

### 2.4 Xác thực

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-A-01 | Đăng nhập | Username/password → JWT token |
| USR-A-02 | Đăng xuất | Thu hồi session/token |
| USR-A-03 | Làm mới token | Refresh token trước khi hết hạn |
| USR-A-04 | Lịch sử đăng nhập | Xem các session gần đây |

---

## III. QUY TẮC NGHIỆP VỤ

### 3.1 Phân quyền 3 cấp

```
Cấp 1 — Module:     sal, pur, inv, fnd, prl, shp, acc, usr, aud
Cấp 2 — Feature:    sales_order, sales_invoice, product, payment...
Cấp 3 — Action:     view, create, update, delete, approve, export, purge
```

**Kiểm tra quyền** (ưu tiên theo scope):
1. `usr_user_org_roles` scope=org → áp dụng tất cả branch
2. `usr_user_branch_roles` scope=branch → chỉ áp dụng branch đó
3. Kết hợp UNION — user có quyền nếu có trong bất kỳ role nào

### 3.2 Ràng buộc bắt buộc

- `usr_users.profile_id` **NOT NULL** — mọi user phải có profile
- Một email chỉ tương ứng với một user đang active
- User `is_active=0` không thể đăng nhập, mọi session bị thu hồi ngay
- Không thể xóa user có giao dịch; chỉ được vô hiệu hóa

### 3.3 Mật khẩu

- Bcrypt với cost factor ≥ 12
- Tối thiểu 8 ký tự, có chữ hoa + số + ký tự đặc biệt
- Lịch sử 5 mật khẩu gần nhất — không được đặt lại mật khẩu đã dùng

---

## IV. LUỒNG CHÍNH

### Luồng đăng nhập

```
1. POST /auth/login {username, password}
2. Kiểm tra usr_users.is_active = 1
3. Verify bcrypt(password, password_hash)
4. INSERT usr_user_sessions (token_hash, expires_at=+8h)
5. Ghi aud_module_queue (event=USER_LOGIN)
6. Trả về JWT + refresh_token
```

### Luồng kiểm tra quyền

```
1. Middleware trích xuất user_id + branch_id từ JWT
2. Query UNION:
   SELECT p.code FROM usr_user_org_roles uor
   JOIN usr_role_permissions rp ON rp.role_id = uor.role_id
   JOIN usr_permissions p ON p.id = rp.permission_id
   WHERE uor.user_id = :uid
   UNION
   SELECT p.code FROM usr_user_branch_roles ubr
   JOIN usr_role_permissions rp ON rp.role_id = ubr.role_id
   JOIN usr_permissions p ON p.id = rp.permission_id
   WHERE ubr.user_id = :uid AND ubr.branch_id = :bid
3. Kiểm tra permission_code IN (result set)
```

---

## V. PHÂN QUYỀN MODULE USR

| Action | Permission code |
|--------|----------------|
| Xem danh sách user | `usr.user.view` |
| Tạo/sửa user | `usr.user.create`, `usr.user.update` |
| Vô hiệu hóa user | `usr.user.delete` |
| Quản lý role | `usr.role.create`, `usr.role.update`, `usr.role.delete` |
| Gán role | `usr.role_assignment.create` |
| Xem quyền | `usr.permission.view` |
