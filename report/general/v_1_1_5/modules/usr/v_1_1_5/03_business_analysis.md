# MODULE USR — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi

---

## I. PHÂN TÍCH MÔ HÌNH PHÂN QUYỀN

### 1.1 Mô hình 3 cấp permission

```
Cấp 1 — Module:   sal, pur, inv, fnd, prl, shp, acc, usr, aud, ntf, api
Cấp 2 — Feature:  sales_order, sales_invoice, product, payroll_run...
Cấp 3 — Action:   view, create, update, delete, approve, export, purge
```

### 1.2 Luồng gán quyền đa cấp

```
Cách 1 — Role trực tiếp:
  user → usr_user_org_roles → usr_roles → usr_role_permissions → usr_permissions

Cách 2 — Role qua nhóm:
  user → usr_user_group_members → usr_user_groups
       → usr_user_group_roles → usr_roles → usr_permissions

Cách 3 — Custom permission:
  user → usr_user_custom_permissions (effect=grant) → usr_permissions
  user → usr_user_custom_permissions (effect=deny)  → [chặn permission dù từ role]
```

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-USR-01: Tạo user mới

```
Actor: Quản trị hệ thống
Steps:
  1. Chọn hoặc tạo sys_profiles (entity_type=individual)
  2. INSERT usr_users {
       username, email,
       password_hash = bcrypt(password, cost=12),
       profile_id = profile.id  -- NOT NULL
     }
  3. INSERT usr_user_branch_memberships (gán vào chi nhánh)
  4. Gán role cấp org hoặc cấp branch
  5. INSERT aud_module_queue {CREATE, usr_users, user_id}
```

### UC-USR-02: Kiểm tra quyền truy cập

```
Actor: Middleware (mỗi API request)
Input: user_id, branch_id, permission_code (ví dụ: "sal.sales_invoice.approve")

Kiểm tra is_system_admin trước:
  IF usr_users.is_system_admin = 1 → ALLOW (bypass)

Query UNION đầy đủ:
  WITH all_permissions AS (
    SELECT p.code, NULL AS effect
    FROM usr_user_org_roles uor
    JOIN usr_role_permissions rp ON rp.role_id = uor.role_id
    JOIN usr_permissions p ON p.id = rp.permission_id
    WHERE uor.user_id = :uid AND uor.is_active = 1
    UNION ALL
    SELECT p.code, NULL
    FROM usr_user_branch_roles ubr
    JOIN usr_role_permissions rp ON rp.role_id = ubr.role_id
    JOIN usr_permissions p ON p.id = rp.permission_id
    WHERE ubr.user_id = :uid AND ubr.branch_id = :bid AND ubr.is_active = 1
    UNION ALL
    SELECT p.code, NULL
    FROM usr_user_group_members ugm
    JOIN usr_user_group_roles ugr ON ugr.group_id = ugm.group_id
    JOIN usr_role_permissions rp ON rp.role_id = ugr.role_id
    JOIN usr_permissions p ON p.id = rp.permission_id
    WHERE ugm.user_id = :uid AND ugm.is_active = 1
    UNION ALL
    SELECT p.code, ucp.effect
    FROM usr_user_custom_permissions ucp
    JOIN usr_permissions p ON p.id = ucp.permission_id
    WHERE ucp.user_id = :uid
      AND (ucp.branch_id IS NULL OR ucp.branch_id = :bid)
      AND (ucp.expires_at IS NULL OR ucp.expires_at > NOW())
  )
  SELECT code FROM all_permissions
  WHERE code = :permission_code
    AND code NOT IN (SELECT code FROM all_permissions WHERE effect = 'deny')
  LIMIT 1

Nếu không có kết quả → 403 Forbidden
```

### UC-USR-03: Vô hiệu hóa user

```
Steps:
  1. UPDATE usr_users SET is_active = 0
  2. UPDATE usr_user_sessions SET revoked_at = NOW()
     WHERE user_id = :uid AND revoked_at IS NULL
  3. Xóa Redis cache permissions của user
  4. INSERT aud_module_queue {DELETE, usr_users, user_id}
```

### UC-USR-04: Quản lý nhóm user

```
Actor: Quản trị hệ thống
Steps tạo nhóm:
  1. INSERT usr_user_groups {code, name}
  2. INSERT usr_user_group_roles {group_id, role_id, branch_id=NULL (org-level)}
  3. INSERT usr_user_group_members {group_id, user_id} cho từng thành viên

Kết quả: Tất cả user trong nhóm đều được hưởng role của nhóm
```

### UC-USR-05: Gán quyền custom cho user

```
Actor: Quản trị hệ thống
Tình huống: User A cần quyền inv.product.update_image dù không có role đó

Steps:
  1. INSERT usr_user_custom_permissions {
       user_id = A,
       permission_id = <id của inv.product.update_image>,
       effect = 'grant',
       reason = 'Phụ trách cập nhật hình ảnh sản phẩm',
       expires_at = '2026-12-31'  -- hết hạn cuối năm
     }

Tình huống ngược: User B có role nhưng cần chặn 1 quyền cụ thể:
  INSERT usr_user_custom_permissions {
    user_id = B,
    permission_id = <id của inv.product.delete>,
    effect = 'deny',
    reason = 'Không cho phép xóa sản phẩm'
  }
```

---

## III. SEED PERMISSIONS ĐẦY ĐỦ

### Ma trận quyền theo module

| Module | view | create | update | delete | approve | export | purge |
|--------|:----:|:------:|:------:|:------:|:-------:|:------:|:-----:|
| sal.sales_order | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | |
| sal.sales_invoice | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | |
| sal.sales_return | ✅ | ✅ | ✅ | | ✅ | ✅ | |
| sal.customer_receipt | ✅ | ✅ | ✅ | ✅ | | ✅ | |
| sal.receivable | ✅ | | | | | ✅ | |
| pur.purchase_request | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | |
| pur.purchase_order | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | |
| pur.purchase_invoice | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | |
| inv.product | ✅ | ✅ | ✅ | ✅ | | ✅ | |
| inv.product_image | ✅ | ✅ | | ✅ | | | |
| inv.stock_receipt | ✅ | ✅ | | | ✅ | ✅ | |
| inv.stock_issue | ✅ | ✅ | | | ✅ | ✅ | |
| fnd.cash_receipt | ✅ | ✅ | | | ✅ | ✅ | |
| fnd.cash_payment | ✅ | ✅ | | | ✅ | ✅ | |
| prl.employee | ✅ | ✅ | ✅ | ✅ | | ✅ | |
| prl.payroll_run | ✅ | ✅ | | | ✅ | ✅ | |
| shp.shipping_order | ✅ | ✅ | ✅ | | ✅ | ✅ | |
| acc.journal_voucher | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | |
| acc.general_ledger | ✅ | | | | | ✅ | |
| acc.report | ✅ | | | | | ✅ | |
| usr.user | ✅ | ✅ | ✅ | ✅ | | | |
| usr.role | ✅ | ✅ | ✅ | ✅ | | | |
| usr.user_group | ✅ | ✅ | ✅ | ✅ | | | |
| ntf.config | ✅ | ✅ | ✅ | ✅ | | | |
| aud.log | ✅ | | | | | ✅ | ✅ |
| api.client | ✅ | ✅ | ✅ | ✅ | | | |

### Quyền đặc biệt sản phẩm

| Permission code | Mô tả |
|----------------|-------|
| `inv.product.update_image` | Chỉ upload/thay ảnh sản phẩm; không sửa tên, giá, thông tin khác |
| `inv.product.update_all` | Cập nhật toàn bộ thông tin sản phẩm bao gồm giá, mô tả, danh mục |

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Brute force đăng nhập | 🔴 | Rate limit: 5 lần sai → khóa 15 phút |
| JWT bị đánh cắp | 🔴 | Short TTL (1h) + refresh token rotation |
| Permission cache stale | 🟡 | Invalidate cache khi thay đổi role/permission |
| Admin vô hiệu hóa chính mình | 🟡 | Không thể deactivate last active admin |
| Custom permission expires_at bị bỏ qua | 🟡 | Query luôn kiểm tra `expires_at > NOW()` |
| Vòng lặp: user thuộc nhiều nhóm có cùng role | 🟢 | UNION loại bỏ trùng; không ảnh hưởng logic |
