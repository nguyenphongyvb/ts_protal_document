# MODULE SYS — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. DANH SÁCH ĐỐI TƯỢNG

| Đối tượng | Bảng | Mô tả |
|-----------|------|-------|
| Branch | sys_branches | Chi nhánh |
| Profile | sys_profiles | Hồ sơ đối tượng (thay thế partners) |
| ProfileType | sys_profile_types | Loại của profile (pivot) |
| ProfileGroup | sys_profile_groups | Nhóm profile |
| Bank | sys_banks | Danh mục ngân hàng |
| BankAccount | sys_bank_accounts | Tài khoản NH công ty |
| PaymentTerm | sys_payment_terms | Điều khoản thanh toán |
| Currency | sys_currencies | Tiền tệ |
| DocumentSequence | sys_document_sequences | Đánh số chứng từ |

---

## II. MÔ HÌNH QUAN HỆ

```
Branch (1) ──────────── (*) Profile
                              │
                              ├── (*) ProfileType (CUSTOMER|SUPPLIER|EMPLOYEE|CARRIER|OTHER)
                              │
                              ├── (0..1) User (profile_id NOT NULL trong usr_users)
                              │
                              ├── (0..1) Employee (prl_employees.id = profile.id)
                              │
                              └── (0..1) ShippingCarrier (shp_carriers.profile_id)

Branch (1) ──── (*) BankAccount ──── (1) Bank
Branch (1) ──── (*) DocumentSequence
```

---

## III. THUỘC TÍNH QUAN TRỌNG

### Profile
- `entity_type`: ENUM('individual', 'organization')
- `name`: Tên đầy đủ (cá nhân: họ tên, tổ chức: tên công ty)
- `tax_code`: Mã số thuế (cá nhân: MSTCN, tổ chức: MST doanh nghiệp)
- `credit_limit`, `payment_due_days`: Hạn mức tín dụng

### ProfileType
- `type_code`: CUSTOMER | SUPPLIER | EMPLOYEE | CARRIER | OTHER
- Một profile có thể có nhiều bản ghi ProfileType

### DocumentSequence
- `prefix`: Ký tự đầu (HD, DH, NK, XK...)
- `current_number`: Số hiện tại (auto-increment)
- `reset_yearly`: Reset về 0 mỗi năm
