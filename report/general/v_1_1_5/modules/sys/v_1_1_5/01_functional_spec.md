# MODULE SYS — ĐẶC TẢ CHỨC NĂNG (Dữ liệu dùng chung)
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- Làm rõ ràng buộc cấu trúc chi nhánh phẳng: `sys_branches` không có `parent_id`, không hỗ trợ chi nhánh con
- Thêm quy tắc nghiệp vụ 4.6 về cấu trúc tổ chức phẳng

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Chi nhánh (Branch)** | Đơn vị kinh doanh độc lập của tổ chức; có kho, nhân viên, giao dịch riêng |
| **Tổ chức (Organization)** | Toàn bộ doanh nghiệp bao gồm tất cả chi nhánh |
| **Cấu trúc phẳng** | Tất cả chi nhánh đều nằm trực tiếp dưới tổ chức; không có chi nhánh cha-con |
| **Kho (Warehouse)** | Địa điểm lưu trữ vật lý hàng hóa; mỗi kho thuộc về **một** chi nhánh |
| **Profile** | Hồ sơ của một đối tượng trong hệ thống (khách hàng, nhà cung cấp, nhân viên, v.v.) |
| **entity_type** | Loại thực thể của profile: `individual` (cá nhân) hoặc `organization` (tổ chức/doanh nghiệp) |
| **type_code** | Mã vai trò của profile trong hệ thống: CUSTOMER, SUPPLIER, EMPLOYEE, CARRIER, OTHER |
| **Profile Group** | Nhóm để phân loại profile theo mục đích (ví dụ: nhóm khách VIP, nhóm NV kinh doanh) |
| **applies_to** | Xác định nhóm dùng cho đối tượng nào: CUSTOMER, SUPPLIER, EMPLOYEE, ALL |
| **Đánh số chứng từ** | Quy tắc tự động sinh mã số cho các chứng từ (hóa đơn, phiếu kho...) |
| **Điều khoản thanh toán** | Quy định thời hạn và phương thức thanh toán (ví dụ: NET30 = thanh toán trong 30 ngày) |

---

## II. TỔNG QUAN

Module SYS quản lý dữ liệu nền tảng dùng chung cho toàn hệ thống: tổ chức, chi nhánh, kho hàng, hồ sơ đối tượng (profile), ngân hàng, tiền tệ, điều khoản thanh toán và đánh số chứng từ.

**Quan hệ cấu trúc tổ chức (phẳng):**
```
Tổ chức (1) → Chi nhánh (*) → Kho (*)
                             → Profile (*)
```
Một tổ chức có thể có nhiều chi nhánh. **Chi nhánh KHÔNG có chi nhánh cha-con** — cấu trúc luôn phẳng (1 cấp). Mỗi chi nhánh có thể có nhiều kho. Mỗi kho thuộc về **đúng một** chi nhánh.

---

## III. DANH SÁCH TÍNH NĂNG

| # | Mã | Tính năng | Mô tả |
|---|-----|-----------|-------|
| 1 | SYS-BR-01 | Quản lý chi nhánh | CRUD chi nhánh, đặt chi nhánh mặc định |
| 2 | SYS-BR-02 | Xem danh sách kho theo chi nhánh | Lọc kho theo chi nhánh đang chọn |
| 3 | SYS-WH-01 | Quản lý kho | CRUD kho, gán chi nhánh cho kho |
| 4 | SYS-PR-01 | Quản lý Profile | CRUD hồ sơ đối tượng (KH/NCC/NV/VC) |
| 5 | SYS-PR-02 | Gán loại Profile | Gán/bỏ type_code (CUSTOMER/SUPPLIER/EMPLOYEE/CARRIER/OTHER) |
| 6 | SYS-PR-03 | Quản lý nhóm Profile | CRUD nhóm, gán `applies_to`, dùng trong báo giá/lương |
| 7 | SYS-PR-04 | Gán Profile vào nhóm | Thêm/xóa profile khỏi nhóm |
| 8 | SYS-BK-01 | Quản lý ngân hàng | Danh mục ngân hàng hệ thống |
| 9 | SYS-BK-02 | Quản lý tài khoản ngân hàng | Tài khoản NH của doanh nghiệp (theo chi nhánh) |
| 10 | SYS-PT-01 | Điều khoản thanh toán | CRUD payment terms |
| 11 | SYS-CU-01 | Tiền tệ | CRUD currencies, quản lý tỷ giá |
| 12 | SYS-DS-01 | Đánh số chứng từ | Cấu hình và sinh số tự động theo module+branch |
| 13 | SYS-IP-01 | Chính sách tồn kho | Cấu hình allow_negative_stock per chi nhánh |

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Chi nhánh và Kho

- Một tổ chức có một hoặc nhiều chi nhánh
- Chỉ **một** chi nhánh được đặt `is_default = 1`
- Mỗi chi nhánh có một hoặc nhiều kho
- Một kho **bắt buộc** thuộc về **một** chi nhánh duy nhất (`branch_id NOT NULL`)
- Không thể chuyển kho sang chi nhánh khác sau khi đã có giao dịch
- Khi xóa chi nhánh: phải kiểm tra không còn kho/giao dịch hoạt động

### 4.2 Profile

- Một profile có thể có **nhiều loại** cùng lúc (ví dụ: vừa là CUSTOMER vừa là SUPPLIER)
- `entity_type`: `individual` (cá nhân, không có mã số thuế bắt buộc) hoặc `organization` (cần mã số thuế)
- Khi tạo nhân viên (PRL): tự động tạo profile với `type_code = EMPLOYEE`
- Khi tạo user (USR): `profile_id` là **bắt buộc** (NOT NULL)
- Profile không được xóa cứng nếu đã có giao dịch liên quan; dùng `is_active = 0`
- Profile có thể thuộc về **nhiều nhóm** cùng lúc

### 4.3 Nhóm Profile (Profile Groups)

- Mỗi nhóm có trường `applies_to` xác định đối tượng áp dụng:
  - `CUSTOMER`: dùng trong bảng giá bán theo nhóm khách hàng
  - `SUPPLIER`: dùng trong phân loại nhà cung cấp
  - `EMPLOYEE`: dùng trong cấu trúc lương theo nhóm nhân viên
  - `ALL`: dùng được cho mọi loại profile
- Ví dụ nhóm: "Khách VIP" (CUSTOMER), "Nhân viên kinh doanh" (EMPLOYEE)

### 4.4 Đánh số chứng từ

- Format: `{prefix}{year}{sequence}` — ví dụ: `HD2026000001`
- Reset hàng năm nếu `reset_yearly = 1`
- Unique per `(document_type, branch_id)`
- Dùng `SELECT ... FOR UPDATE` khi sinh số để tránh trùng lặp concurrent

### 4.5 Chính sách tồn kho âm

- Cấu hình per chi nhánh: `allow_negative_stock TINYINT(1) DEFAULT 0`
- Khi `allow_negative = 0` (mặc định): hệ thống chặn xuất kho khi tồn < 0
- Khi `allow_negative = 1`: cho phép xuất kho, phát cảnh báo qua NTF module

### 4.6 Cấu trúc tổ chức phẳng (MỚI — v1.1.5)

- **Chi nhánh KHÔNG có cha-con**: bảng `sys_branches` không có trường `parent_id`
- Tất cả chi nhánh đều nằm trực tiếp dưới tổ chức — chỉ có **1 cấp**
- Không được tạo quan hệ chi nhánh cha-con thông qua bất kỳ cột nào
- Lý do: giữ đơn giản hóa báo cáo tổng hợp và phân quyền; hệ thống hiện tại không có use case cần cấu trúc cây chi nhánh
- Nếu nghiệp vụ cần phân nhóm chi nhánh (ví dụ: miền Bắc / miền Nam): dùng trường `region` hoặc nhóm profile riêng — không dùng parent_id

---

## V. QUERY THƯỜNG DÙNG

```sql
-- Lấy danh sách kho của một chi nhánh
SELECT w.* FROM inv_warehouses w
WHERE w.branch_id = :branch_id AND w.is_active = 1;

-- Lấy danh sách khách hàng theo nhóm
SELECT p.* FROM sys_profiles p
JOIN sys_profile_types pt ON pt.profile_id = p.id
JOIN sys_profile_group_members pgm ON pgm.profile_id = p.id
WHERE pt.type_code = 'CUSTOMER'
  AND pgm.group_id = :group_id
  AND p.is_active = 1;

-- Lấy nhóm profile dùng cho báo giá (nhóm khách hàng)
SELECT g.* FROM sys_profile_groups g
WHERE g.applies_to IN ('CUSTOMER', 'ALL') AND g.is_active = 1;

-- Lấy tất cả chi nhánh (cấu trúc phẳng — không cần đệ quy)
SELECT b.* FROM sys_branches b
WHERE b.is_active = 1
ORDER BY b.sort_order, b.name;
```

---

## VI. PHÂN QUYỀN MODULE SYS

| Action | Permission code |
|--------|----------------|
| Quản lý chi nhánh | `sys.branch.create`, `sys.branch.update`, `sys.branch.delete` |
| Quản lý kho | `sys.warehouse.create`, `sys.warehouse.update` |
| Quản lý profile | `sys.profile.create`, `sys.profile.update`, `sys.profile.delete` |
| Quản lý nhóm | `sys.profile_group.create`, `sys.profile_group.update` |
| Cấu hình hệ thống | `sys.config.update` |
| Xem danh mục | `sys.master_data.view` |
