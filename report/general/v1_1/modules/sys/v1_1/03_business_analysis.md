# MODULE SYS — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. PHÂN TÍCH YÊU CẦU

### 1.1 Yêu cầu từ soft_requirements.txt

> "User phải thuộc về một profile; profile có thể là cá nhân/tổ chức và giữ nhiều loại partner"

**Vấn đề v3 hiện tại:**
- `partners.partner_type TINYINT` — chỉ 1 loại / partner
- Không phân biệt cá nhân (individual) vs tổ chức (organization)
- `shipping_carriers` tách biệt, không liên kết `partners`

**Giải pháp v1.1:**
- `sys_profiles` + `entity_type ENUM('individual','organization')`
- `sys_profile_types` pivot: 1 profile → nhiều type_code
- `shp_carriers.profile_id` nullable → liên kết khi cần

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-SYS-01: Tạo khách hàng là cá nhân

```
Actor: Nhân viên bán hàng
Steps:
  1. Tạo sys_profiles (entity_type=individual, name="Nguyễn Văn A")
  2. INSERT sys_profile_types (type_code=CUSTOMER)
  3. Gán nhóm profile (nếu cần)
Result: Profile có thể được dùng trong sal_sales_invoices.customer_id
```

### UC-SYS-02: Đối tác vừa là KH vừa là NCC

```
Actor: Quản lý
Steps:
  1. Tạo sys_profiles (entity_type=organization, name="Công ty XYZ")
  2. INSERT sys_profile_types (type_code=CUSTOMER)
  3. INSERT sys_profile_types (type_code=SUPPLIER)
Result: Profile xuất hiện cả trong danh sách KH lẫn NCC
```

### UC-SYS-03: Tạo nhân viên

```
Actor: HR
Steps:
  1. Tạo sys_profiles (entity_type=individual)
  2. INSERT sys_profile_types (type_code=EMPLOYEE)
  3. INSERT prl_employees (id = profile.id) — 1:1 relationship
  4. INSERT usr_users (profile_id = profile.id) — nếu cần đăng nhập
Result: Nhân viên có thể đăng nhập hệ thống và nhận lương
```

### UC-SYS-04: Sinh số chứng từ tự động

```
Actor: Hệ thống (khi tạo hóa đơn)
Steps:
  1. BEGIN TRANSACTION
  2. SELECT current_number FROM sys_document_sequences
     WHERE document_type='INVOICE' AND branch_id=:bid FOR UPDATE
  3. next_number = current_number + 1
  4. UPDATE current_number = next_number
  5. COMMIT
  6. Return FORMAT('HD{year}{seq:6}', year=2026, seq=next_number)
Result: Số HD202600000X — unique per branch per year
```

---

## III. CÁC ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Race condition khi sinh số chứng từ | 🔴 | SELECT FOR UPDATE + transaction |
| Profile bị xóa nhưng có giao dịch liên kết | 🔴 | Soft delete, kiểm tra FK trước khi delete |
| Merge profile trùng lặp mất dữ liệu | 🟡 | Log lịch sử merge, cập nhật tất cả FK |
| Thay đổi entity_type sau khi có giao dịch | 🟡 | Disable chỉnh sửa sau khi có GD đầu tiên |

---

## IV. MIGRATION TỪ V3

```sql
-- Bước 1: Đổi tên bảng
RENAME TABLE partners TO sys_profiles;
RENAME TABLE partner_groups TO sys_profile_groups;

-- Bước 2: Thêm cột entity_type
ALTER TABLE sys_profiles
  ADD COLUMN entity_type ENUM('individual','organization') NOT NULL DEFAULT 'organization'
  AFTER name;

-- Bước 3: Tạo bảng pivot
CREATE TABLE sys_profile_types (...);

-- Bước 4: Migrate partner_type cũ sang sys_profile_types
INSERT INTO sys_profile_types (id, profile_id, type_code, branch_id, created_at)
SELECT UUID(), id,
  CASE partner_type
    WHEN 1 THEN 'CUSTOMER'
    WHEN 2 THEN 'SUPPLIER'
    WHEN 3 THEN 'EMPLOYEE'
    ELSE 'OTHER'
  END,
  branch_id, NOW()
FROM sys_profiles;

-- Bước 5: Xóa cột cũ
ALTER TABLE sys_profiles DROP COLUMN partner_type;
```
