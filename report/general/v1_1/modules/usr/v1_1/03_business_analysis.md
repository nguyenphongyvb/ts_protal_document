# MODULE USR — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. PHÂN TÍCH YÊU CẦU PHÂN QUYỀN

### 1.1 Mô hình 3 cấp

```
Cấp 1 — Module:   sal, pur, inv, fnd, prl, shp, acc, usr, aud
Cấp 2 — Feature:  sales_order, sales_invoice, product, payment...
Cấp 3 — Action:   view, create, update, delete, approve, export, purge
```

### 1.2 Vấn đề phát hiện từ v3

| # | Vấn đề | Mức độ | Giải pháp v1.1 |
|---|--------|:------:|----------------|
| 1 | Thiếu seed permissions cho module ACC | 🟡 | Bổ sung đầy đủ |
| 2 | Thiếu action `export` cho nhiều feature | 🟡 | Thêm permission `*.*.export` |
| 3 | Thiếu action `purge` cho audit log | 🟡 | Thêm `aud.log.purge` |
| 4 | Thiếu `payroll.run.approve` | 🟡 | Thêm permission |
| 5 | `usr_users.partner_id` (v3) → phải là `profile_id NOT NULL` | 🔴 | Migration đổi cột |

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
  3. Gán role cấp org hoặc cấp branch
  4. INSERT aud_module_queue {CREATE, usr_users, user_id}
```

### UC-USR-02: Kiểm tra quyền truy cập

```
Actor: Middleware (mỗi API request)
Input: user_id, branch_id, permission_code (ví dụ: "sal.sales_invoice.approve")

Query:
  SELECT 1 FROM (
    -- Quyền cấp org (áp dụng tất cả branch)
    SELECT p.code FROM usr_user_org_roles uor
    JOIN usr_role_permissions rp ON rp.role_id = uor.role_id
    JOIN usr_permissions p ON p.id = rp.permission_id
    WHERE uor.user_id = :uid AND uor.is_active = 1
    UNION
    -- Quyền cấp branch
    SELECT p.code FROM usr_user_branch_roles ubr
    JOIN usr_role_permissions rp ON rp.role_id = ubr.role_id
    JOIN usr_permissions p ON p.id = rp.permission_id
    WHERE ubr.user_id = :uid AND ubr.branch_id = :bid AND ubr.is_active = 1
  ) perms
  WHERE code = :permission_code

Nếu không có kết quả → 403 Forbidden
```

### UC-USR-03: Vô hiệu hóa user

```
Steps:
  1. UPDATE usr_users.is_active = 0
  2. UPDATE usr_user_sessions.revoked_at = NOW()
     WHERE user_id = :uid AND revoked_at IS NULL
  3. Xóa Redis cache permissions của user
  4. INSERT aud_module_queue {DELETE, usr_users, user_id}
```

---

## III. SEED PERMISSIONS ĐẦY ĐỦ

### Ma trận quyền theo module

| Module | view | create | update | delete | approve | export | purge |
|--------|:----:|:------:|:------:|:------:|:-------:|:------:|:-----:|
| sal.sales_order | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | |
| sal.sales_invoice | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | |
| sal.customer_receipt | ✅ | ✅ | ✅ | ✅ | | ✅ | |
| sal.receivable | ✅ | | | | | ✅ | |
| pur.purchase_order | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | |
| pur.purchase_invoice | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | |
| inv.product | ✅ | ✅ | ✅ | ✅ | | ✅ | |
| inv.stock_receipt | ✅ | ✅ | | | ✅ | ✅ | |
| inv.stock_issue | ✅ | ✅ | | | ✅ | ✅ | |
| fnd.cash_receipt | ✅ | ✅ | | | ✅ | ✅ | |
| fnd.cash_payment | ✅ | ✅ | | | ✅ | ✅ | |
| prl.employee | ✅ | ✅ | ✅ | ✅ | | ✅ | |
| prl.payroll_run | ✅ | ✅ | | | ✅ | ✅ | |
| acc.journal_voucher | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | |
| acc.general_ledger | ✅ | | | | | ✅ | |
| acc.report | ✅ | | | | | ✅ | |
| usr.user | ✅ | ✅ | ✅ | ✅ | | | |
| usr.role | ✅ | ✅ | ✅ | ✅ | | | |
| aud.log | ✅ | | | | | ✅ | ✅ |

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Brute force đăng nhập | 🔴 | Rate limit: 5 lần sai → khóa 15 phút |
| JWT bị đánh cắp | 🔴 | Short TTL (1h) + refresh token rotation |
| Permission cache stale | 🟡 | Invalidate cache khi thay đổi role/permission |
| Admin vô hiệu hóa chính mình | 🟡 | Không thể deactivate last active admin |
