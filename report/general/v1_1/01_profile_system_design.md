# THIẾT KẾ HỆ THỐNG PROFILE (Hồ Sơ Đối Tượng)
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026  
**Tham khảo:** soft_requirements.txt §II | database_report_v3.md §3.2 | modules/user

---

## I. VẤN ĐỀ CỦA THIẾT KẾ HIỆN TẠI

### 1.1 Thiết kế cũ (`partners` trong v3)

```
partners.partner_type = TINYINT (1=KH, 2=NCC, 3=NV, 4=Khác)
employees.id → partners.id  (1:1 extends)
users.partner_id → partners.id
shipping_carriers (BẢNG RIÊNG — không liên kết partners)
```

**Vấn đề xác định:**

| # | Vấn đề | Yêu cầu vi phạm |
|---|--------|-----------------|
| 1 | `partner_type` là TINYINT đơn lẻ → một đối tượng chỉ có 1 loại | Yêu cầu: 1 profile có thể là nhiều loại (KH + NCC cùng lúc) |
| 2 | Không phân biệt cá nhân / tổ chức | Yêu cầu: profile là individual hoặc organization |
| 3 | `shipping_carriers` là bảng độc lập, không liên kết với profile | Yêu cầu: đơn vị vận chuyển cũng là partner |
| 4 | `users.partner_id` → `partners.id` (nullable, không bắt buộc) | Yêu cầu: mọi user phải thuộc về 1 profile |
| 5 | Module sale/purchase lấy danh sách theo `partner_type = 1 hoặc 2` → không linh hoạt | Yêu cầu: lấy từ profile theo nhiều loại |

---

## II. THIẾT KẾ MỚI — HỆ THỐNG PROFILE

### 2.1 Kiến trúc tổng quan

```
profiles (thay thế partners + mở rộng)
    │
    ├── profile_partner_types  (pivot — nhiều loại)
    │       profile_id  ←→  partner_type_code
    │
    ├── users.profile_id  (bắt buộc — mỗi user thuộc 1 profile)
    │
    ├── employees.id = profile_id  (extends — nhân viên là profile)
    │
    └── shipping_carriers.profile_id  (tham chiếu tới profile)
```

### 2.2 Bảng `sys_profiles` — Hồ sơ đối tượng

```sql
CREATE TABLE sys_profiles (
    id                   CHAR(36)      NOT NULL,
    code                 VARCHAR(25)   NOT NULL,
    name                 VARCHAR(255)  NOT NULL,
    -- Loại thực thể
    entity_type          ENUM('individual','organization') NOT NULL DEFAULT 'individual'
                         COMMENT 'individual=Cá nhân, organization=Tổ chức/Công ty',
    -- Thông tin pháp lý
    tax_code             VARCHAR(20)   NULL,
    -- Thông tin liên lạc
    address              VARCHAR(500)  NULL,
    province             VARCHAR(100)  NULL,
    district             VARCHAR(100)  NULL,
    ward                 VARCHAR(100)  NULL,
    phone                VARCHAR(50)   NULL,
    mobile               VARCHAR(50)   NULL,
    email                VARCHAR(100)  NULL,
    -- Người đại diện / liên hệ
    contact_name         VARCHAR(255)  NULL,
    contact_phone        VARCHAR(50)   NULL,
    -- Tài khoản ngân hàng
    bank_account_number  VARCHAR(50)   NULL,
    bank_name            VARCHAR(255)  NULL,
    bank_branch_name     VARCHAR(255)  NULL,
    -- Thông tin tín dụng
    payment_due_days     INT           NOT NULL DEFAULT 0,
    credit_limit         DECIMAL(18,4) NOT NULL DEFAULT 0,
    opening_debit        DECIMAL(18,4) NOT NULL DEFAULT 0,
    opening_credit       DECIMAL(18,4) NOT NULL DEFAULT 0,
    -- Nhóm
    group_id             CHAR(36)      NULL,
    -- API sync
    sync_status          VARCHAR(50)   NOT NULL DEFAULT 'local',
    deleted_at           DATETIME      NULL,
    -- Phạm vi
    branch_id            CHAR(36)      NOT NULL,
    -- Audit
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active            TINYINT(1)    NOT NULL DEFAULT 1,

    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id),
    INDEX idx_name       (name),
    INDEX idx_tax_code   (tax_code),
    INDEX idx_branch     (branch_id),
    INDEX idx_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2.3 Bảng `sys_profile_types` — Loại của profile (pivot nhiều-nhiều)

```sql
CREATE TABLE sys_profile_types (
    profile_id    CHAR(36)     NOT NULL,
    type_code     VARCHAR(20)  NOT NULL
                  COMMENT 'CUSTOMER=Khách hàng, SUPPLIER=Nhà cung cấp, EMPLOYEE=Nhân viên, CARRIER=Đơn vị VC, OTHER=Khác',
    assigned_by   CHAR(36)     NOT NULL,
    assigned_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (profile_id, type_code),
    FOREIGN KEY (profile_id) REFERENCES sys_profiles(id) ON DELETE CASCADE,
    INDEX idx_type_code (type_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Giá trị `type_code` hợp lệ:**

| type_code | Mô tả | Module sử dụng |
|-----------|-------|----------------|
| `CUSTOMER` | Khách hàng | sales, shipping |
| `SUPPLIER` | Nhà cung cấp | purchase |
| `EMPLOYEE` | Nhân viên | payroll, user |
| `CARRIER` | Đơn vị vận chuyển | shipping |
| `OTHER` | Khác | cash/fund |

### 2.4 Cập nhật bảng `usr_users` — Bắt buộc có profile

```sql
-- Thay đổi: partner_id → profile_id, NOT NULL
ALTER TABLE usr_users
    CHANGE COLUMN partner_id profile_id CHAR(36) NOT NULL
    COMMENT 'FK → sys_profiles.id — Mỗi user bắt buộc thuộc 1 profile';

-- Ràng buộc profile phải có type_code = EMPLOYEE (hoặc ít nhất là OTHER)
-- Kiểm tra tại application layer
```

### 2.5 Cập nhật `prl_employees` — Liên kết profile

```sql
-- employees.id = profile.id (1:1)
-- Không thay đổi cấu trúc — profile_id = employees.id
-- Đảm bảo khi tạo nhân viên: sys_profile_types được thêm EMPLOYEE
```

### 2.6 Cập nhật `shp_shipping_carriers` — Liên kết profile

```sql
-- Thêm cột profile_id (nullable — đơn vị VC có thể chưa có profile)
ALTER TABLE shp_shipping_carriers
    ADD COLUMN profile_id CHAR(36) NULL
    COMMENT 'FK → sys_profiles.id — Khi cần ghi công nợ / thanh toán phí VC';

-- Khi đơn vị VC có phí cần thanh toán → tạo profile + gán CARRIER type
```

---

## III. QUY TẮC NGHIỆP VỤ

### 3.1 Tạo user

```
1. Tạo hoặc chọn sys_profiles (entity_type=individual, type_code=EMPLOYEE)
2. Tạo usr_users với profile_id = profiles.id (NOT NULL)
3. Gán role cho user tại branch
```

### 3.2 Tạo khách hàng

```
1. Tạo sys_profiles (entity_type tùy)
2. Thêm sys_profile_types: (profile_id, 'CUSTOMER')
3. Module sales lấy danh sách: SELECT * FROM sys_profiles JOIN sys_profile_types WHERE type_code='CUSTOMER'
```

### 3.3 Đối tượng đa loại (vừa KH vừa NCC)

```sql
-- Một đơn vị có thể mua + bán cùng lúc:
INSERT INTO sys_profile_types VALUES (profile_id, 'CUSTOMER', ...);
INSERT INTO sys_profile_types VALUES (profile_id, 'SUPPLIER', ...);
```

### 3.4 Query lấy danh sách theo loại

```sql
-- Danh sách khách hàng (module Sales)
SELECT p.*
FROM sys_profiles p
JOIN sys_profile_types pt ON pt.profile_id = p.id
WHERE pt.type_code = 'CUSTOMER'
  AND p.branch_id = :branch_id
  AND p.is_active = 1;

-- Danh sách nhà cung cấp (module Purchase)
SELECT p.*
FROM sys_profiles p
JOIN sys_profile_types pt ON pt.profile_id = p.id
WHERE pt.type_code = 'SUPPLIER'
  AND p.branch_id = :branch_id
  AND p.is_active = 1;

-- Danh sách nhân viên (module Payroll)
SELECT p.*, e.*
FROM sys_profiles p
JOIN sys_profile_types pt ON pt.profile_id = p.id
JOIN prl_employees e ON e.id = p.id
WHERE pt.type_code = 'EMPLOYEE'
  AND p.branch_id = :branch_id;

-- Danh sách đơn vị vận chuyển (module Shipping)
SELECT p.*, sc.*
FROM sys_profiles p
JOIN sys_profile_types pt ON pt.profile_id = p.id
JOIN shp_shipping_carriers sc ON sc.profile_id = p.id
WHERE pt.type_code = 'CARRIER'
  AND p.branch_id = :branch_id;
```

---

## IV. SƠ ĐỒ QUAN HỆ

```
sys_profiles ◄──── sys_profile_types (type_code: CUSTOMER|SUPPLIER|EMPLOYEE|CARRIER|OTHER)
     │
     ├──(id=profile_id)── usr_users          [1:1 or 1:0]
     │
     ├──(id=employees.id)── prl_employees    [1:1 extends — EMPLOYEE type]
     │
     ├──(profile_id)── shp_shipping_carriers [1:1 optional — CARRIER type]
     │
     ├──(customer_id)── sal_sales_invoices   [1:N — CUSTOMER type]
     ├──(customer_id)── sal_customer_receivables
     │
     ├──(supplier_id)── pur_purchase_invoices [1:N — SUPPLIER type]
     ├──(supplier_id)── pur_supplier_payables
     │
     └──(partner_id)── fnd_cash_receipts / fnd_cash_payments
```

---

## V. MIGRATION TỪ V3

| Hành động | Chi tiết |
|-----------|---------|
| Rename `partners` → `sys_profiles` | Thêm cột `entity_type` |
| Tạo bảng `sys_profile_types` | Migrate từ `partners.partner_type` cũ |
| Migrate data | `partner_type=1 → CUSTOMER`, `=2 → SUPPLIER`, `=3 → EMPLOYEE`, `=4 → OTHER` |
| Cập nhật FK | Mọi bảng dùng `customer_id/supplier_id/partner_id` → `sys_profiles.id` |
| `users.partner_id` → `users.profile_id NOT NULL` | Bắt buộc |
| `shipping_carriers` thêm `profile_id` | Nullable |
| Tạo CARRIER profiles | Cho các đơn vị VC cần thanh toán |

---

## VI. LỢI ÍCH

1. **Linh hoạt loại**: một đối tượng có thể là KH + NCC + NV cùng lúc
2. **Nhất quán**: tất cả module đều query từ một nguồn dữ liệu profile
3. **Mở rộng**: thêm loại mới chỉ cần thêm type_code constant
4. **User truy vết**: mọi tài khoản đều có profile rõ ràng
