# MODULE SYS — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:** Bổ sung phân tích và use case về cấu trúc chi nhánh phẳng

---

## I. PHÂN TÍCH YÊU CẦU

### 1.1 Yêu cầu cốt lõi

> "User phải thuộc về một profile; profile có thể là cá nhân/tổ chức và giữ nhiều loại partner"

**Giải pháp:** `sys_profiles` + `entity_type ENUM('individual','organization')` + `sys_profile_types` pivot.

### 1.2 Cấu trúc chi nhánh phẳng (v1.1.5)

**Yêu cầu:** Chi nhánh thuộc về tổ chức trực tiếp; không có chi nhánh con.

**Phân tích:**
- Hệ thống phục vụ doanh nghiệp vừa và nhỏ với cấu trúc đơn giản
- Không có nhu cầu cây phân cấp chi nhánh (ví dụ: khu vực → chi nhánh)
- `sys_branches` không có `parent_id` — thiết kế có chủ ý, không phải thiếu sót
- Nếu cần phân nhóm chi nhánh theo vùng/miền: dùng trường `region` thêm vào `sys_branches` (plain column, không phải FK self-reference)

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
Result: Nhân viên có thể đăng nhập hệ thống và nhận lương.
        Profile ID dùng làm delivery_staff_id trong SHP/PRL/PUR.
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

### UC-SYS-05: Tạo chi nhánh mới (cấu trúc phẳng)

```
Actor: Quản trị hệ thống (permission: sys.branch.create)
Steps:
  1. INSERT sys_branches (code, name, address, ...) — KHÔNG có parent_id
  2. INSERT sys_inventory_policy (branch_id=new_branch.id, allow_negative_stock=0)
  3. INSERT sys_document_sequences cho các loại chứng từ cần thiết
  4. Gán nhân viên và kho cho chi nhánh mới

Validate:
  - code phải unique
  - Chỉ 1 chi nhánh is_default=1 tại mọi thời điểm
  - KHÔNG nhận tham số parent_id — hệ thống từ chối nếu có

Result: Chi nhánh nằm ngang hàng với tất cả chi nhánh khác
```

---

## III. CÁC ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Race condition khi sinh số chứng từ | 🔴 | SELECT FOR UPDATE + transaction |
| Profile bị xóa nhưng có giao dịch liên kết | 🔴 | Soft delete, kiểm tra FK trước khi delete |
| Yêu cầu cấu trúc cây chi nhánh về sau | 🟡 | Rõ ràng ghi nhận thiết kế phẳng; nếu cần thêm vùng dùng `region` column |
| Merge profile trùng lặp mất dữ liệu | 🟡 | Log lịch sử merge, cập nhật tất cả FK |
| Thay đổi entity_type sau khi có giao dịch | 🟡 | Disable chỉnh sửa sau khi có GD đầu tiên |

---

## IV. MIGRATION TỪ V1.1.3

Không có thay đổi schema trong v1.1.5 cho module SYS.

Nếu môi trường cũ (trước v1.1) có cột `parent_id` trong bảng chi nhánh:
```sql
-- Xóa cột parent_id nếu tồn tại (và không có FK references đến nó)
ALTER TABLE sys_branches DROP COLUMN IF EXISTS parent_id;
```
