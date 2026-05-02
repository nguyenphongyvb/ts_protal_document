# MODULE SYS — ĐẶC TẢ CHỨC NĂNG (Dữ liệu dùng chung)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. TỔNG QUAN

Module SYS quản lý dữ liệu nền tảng dùng chung cho toàn hệ thống: chi nhánh, hồ sơ đối tượng (profile), ngân hàng, tiền tệ, điều khoản thanh toán, đánh số chứng từ.

**Thay đổi quan trọng từ v3:** `partners` → `sys_profiles` + `sys_profile_types` để hỗ trợ đa loại (KH + NCC + NV + VC cùng lúc) và phân biệt cá nhân/tổ chức.

---

## II. DANH SÁCH TÍNH NĂNG

| # | Tính năng | Mô tả |
|---|-----------|-------|
| SYS-01 | Quản lý chi nhánh | CRUD chi nhánh, đặt mặc định |
| SYS-02 | Quản lý Profile | CRUD hồ sơ đối tượng đa loại |
| SYS-03 | Gán loại Profile | Gán CUSTOMER/SUPPLIER/EMPLOYEE/CARRIER/OTHER |
| SYS-04 | Nhóm Profile | Phân loại theo nhóm |
| SYS-05 | Quản lý ngân hàng | Danh mục ngân hàng, tài khoản NH công ty |
| SYS-06 | Điều khoản TT | CRUD payment terms |
| SYS-07 | Tiền tệ | CRUD currencies, tỷ giá |
| SYS-08 | Đánh số chứng từ | Tự động sinh số chứng từ theo module+branch |

---

## III. QUY TẮC NGHIỆP VỤ

### 3.1 Profile

- Một profile có thể có **nhiều loại** cùng lúc (CUSTOMER + SUPPLIER)
- `entity_type`: `individual` (cá nhân) hoặc `organization` (tổ chức/công ty)
- Khi tạo nhân viên (PRL): tự động tạo profile + gán type `EMPLOYEE`
- Khi tạo user (USR): `profile_id` là **bắt buộc** (NOT NULL)
- Profile không được xóa cứng nếu có giao dịch liên quan

### 3.2 Chi nhánh

- Chỉ 1 chi nhánh được đặt `is_default=1`
- Khi xóa chi nhánh: soft delete (`is_active=0`), không xóa cứng
- Mọi bảng giao dịch đều có `branch_id`

### 3.3 Đánh số chứng từ

- Format: `{prefix}{year}{sequence}` — ví dụ: `HD2026000001`
- Reset hàng năm nếu `reset_yearly=1`
- Unique per `(document_type, branch_id)`

---

## IV. QUERY THƯỜNG DÙNG

```sql
-- Lấy danh sách khách hàng
SELECT p.* FROM sys_profiles p
JOIN sys_profile_types pt ON pt.profile_id = p.id
WHERE pt.type_code = 'CUSTOMER' AND p.branch_id = :branch_id AND p.is_active = 1;

-- Lấy danh sách nhà cung cấp
SELECT p.* FROM sys_profiles p
JOIN sys_profile_types pt ON pt.profile_id = p.id
WHERE pt.type_code = 'SUPPLIER' AND p.branch_id = :branch_id AND p.is_active = 1;

-- Sinh số chứng từ tiếp theo
UPDATE sys_document_sequences
SET current_number = current_number + 1
WHERE document_type = :type AND branch_id = :branch_id;

SELECT CONCAT(prefix, YEAR(NOW()), LPAD(current_number, 6, '0')) AS next_number
FROM sys_document_sequences
WHERE document_type = :type AND branch_id = :branch_id;
```
