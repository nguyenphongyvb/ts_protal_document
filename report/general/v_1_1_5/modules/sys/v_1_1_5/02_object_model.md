# MODULE SYS — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:** Làm rõ `sys_branches` không có `parent_id` (cấu trúc phẳng)

---

## I. DANH SÁCH ĐỐI TƯỢNG

| Đối tượng | Bảng | Mô tả |
|-----------|------|-------|
| Branch | sys_branches | Chi nhánh (cấu trúc phẳng — không có cha-con) |
| Profile | sys_profiles | Hồ sơ đối tượng |
| ProfileType | sys_profile_types | Loại của profile (pivot) |
| ProfileGroup | sys_profile_groups | Nhóm profile |
| ProfileGroupMember | sys_profile_group_members | Gán profile vào nhóm (nhiều-nhiều) |
| Bank | sys_banks | Danh mục ngân hàng |
| BankAccount | sys_bank_accounts | Tài khoản NH công ty |
| PaymentTerm | sys_payment_terms | Điều khoản thanh toán |
| Currency | sys_currencies | Tiền tệ |
| DocumentSequence | sys_document_sequences | Đánh số chứng từ |
| InventoryPolicy | sys_inventory_policy | Chính sách tồn kho per chi nhánh |

---

## II. MÔ HÌNH QUAN HỆ

```
Tổ chức
   │ 1:N (phẳng — không có cây chi nhánh)
sys_branches  ←──────────────────────────────────────
   │ 1:N                                             │
   ├── inv_warehouses (branch_id NOT NULL)           │
   │                                                 │
   ├── sys_bank_accounts (branch_id)                 │
   │                                                 │
   └── sys_document_sequences (branch_id)            │
                                                     │
sys_profiles (branch_id hoặc toàn tổ chức)          │
      │                                              │
      ├── (*) ProfileType (CUSTOMER|SUPPLIER|EMPLOYEE|CARRIER|OTHER)
      │
      ├── (0..1) User (profile_id NOT NULL trong usr_users)
      │
      ├── (0..1) Employee (prl_employees.id = profile.id)
      │
      └── (0..1) ShippingCarrier (shp_carriers.profile_id)

sys_profile_groups ←──── sys_profile_group_members ────► sys_profiles
  (applies_to: CUSTOMER/SUPPLIER/EMPLOYEE/ALL)
```

**Lưu ý cấu trúc chi nhánh:**
- `sys_branches` KHÔNG có cột `parent_id`
- Tất cả chi nhánh nằm ở cùng 1 cấp, trực tiếp dưới tổ chức
- Không hỗ trợ chi nhánh con hay cây phân cấp

---

## III. THUỘC TÍNH QUAN TRỌNG

### Branch (sys_branches)
- `code`: Mã chi nhánh (UNIQUE)
- `name`: Tên chi nhánh
- `is_default`: Chi nhánh mặc định (chỉ 1 bản ghi = 1)
- `sort_order`: Thứ tự hiển thị
- **Không có `parent_id`** — cấu trúc phẳng

### Profile (sys_profiles)
- `entity_type`: ENUM('individual', 'organization')
- `name`: Tên đầy đủ (cá nhân: họ tên, tổ chức: tên công ty)
- `tax_code`: Mã số thuế
- `credit_limit`, `payment_due_days`: Hạn mức tín dụng

### ProfileType (sys_profile_types)
- `type_code`: CUSTOMER | SUPPLIER | EMPLOYEE | CARRIER | OTHER
- Một profile có thể có nhiều bản ghi ProfileType

### ProfileGroup (sys_profile_groups)
- `applies_to`: ENUM('CUSTOMER','SUPPLIER','EMPLOYEE','ALL')
- Dùng `sys_profile_group_members` (pivot) để gán nhiều nhóm cho 1 profile

### DocumentSequence (sys_document_sequences)
- `prefix`: Ký tự đầu (HD, DH, NK, XK...)
- `current_number`: Số hiện tại (auto-increment)
- `reset_yearly`: Reset về 0 mỗi năm

### InventoryPolicy (sys_inventory_policy)
- `allow_negative_stock`: 0=Chặn xuất kho âm; 1=Cho phép nhưng cảnh báo
- `warn_below_zero`, `warn_below_min`: Cấu hình cảnh báo NTF

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| INV | `inv_warehouses.branch_id` → `sys_branches.id` |
| PRL | `prl_employees.id` = `sys_profiles.id` (1:1, EMPLOYEE) |
| SHP | `shp_orders.delivery_staff_id` → `sys_profiles.id` (EMPLOYEE) |
| USR | `usr_users.profile_id` → `sys_profiles.id` (NOT NULL) |
| SAL | `sal_sales_invoices.customer_id` → `sys_profiles.id` (CUSTOMER) |
| PUR | `pur_purchase_orders.supplier_id` → `sys_profiles.id` (SUPPLIER) |
