# MODULE USR — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. BIỂU ĐỒ QUAN HỆ

```
sys_profiles ──────────────────── usr_users
     │                                 │
     │ 1:1 (profile_id NOT NULL)       │
     └─────────────────────────────────┘
                                       │
                          ┌────────────┴────────────┐
                          │                         │
              usr_user_org_roles         usr_user_branch_roles
                    │                              │
                    └──────────┬───────────────────┘
                               │
                           usr_roles
                               │
                    usr_role_permissions
                               │
                        usr_permissions
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### User (usr_users)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| id | CHAR(36) | UUID |
| username | VARCHAR(100) | Duy nhất trong hệ thống |
| email | VARCHAR(255) | Duy nhất |
| profile_id | CHAR(36) NOT NULL | FK → sys_profiles |
| is_active | TINYINT(1) | 0=vô hiệu, 1=hoạt động |

**Trạng thái:** Active → Inactive (không thể xóa nếu có giao dịch)

### Role (usr_roles)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| id | CHAR(36) | UUID |
| name | VARCHAR(100) | Tên vai trò |
| description | TEXT | Mô tả |

**Phạm vi gán:** Org-level (UNION tất cả branch) hoặc Branch-level (chỉ 1 branch)

### Permission (usr_permissions)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| code | VARCHAR(100) | `module.feature.action` |
| module | VARCHAR(50) | sal, pur, inv, fnd... |
| feature | VARCHAR(50) | sales_order, invoice... |
| action | VARCHAR(50) | view, create, update, delete, approve, export, purge |

### Session (usr_user_sessions)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| token_hash | VARCHAR(255) | SHA-256 của JWT |
| expires_at | DATETIME | Thời hạn phiên |
| ip_address | VARCHAR(45) | IP đăng nhập |
| user_agent | TEXT | Browser/Client info |

---

## III. LUỒNG TRẠNG THÁI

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
              → Nếu miss cache: query DB UNION (org_roles + branch_roles)
```

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SYS | `profile_id` → `sys_profiles.id` (mỗi user có 1 profile) |
| AUD | Mọi action của user được ghi vào `aud_module_queue` |
| Tất cả module | `created_by`, `updated_by` đều là `usr_users.id` |
