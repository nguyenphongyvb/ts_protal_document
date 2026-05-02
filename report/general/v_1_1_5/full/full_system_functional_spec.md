# TS PORTAL — ĐẶC TẢ CHỨC NĂNG TOÀN HỆ THỐNG (v1.1.5)
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026 | **Chuẩn kế toán:** TT200/2014
**Thay đổi từ v1.1.3:**
1. **SHP/PRL/PUR**: `delivery_staff_id` FK → `sys_profiles.id` (thay vì `usr_users.id`)
2. **PRL**: Tỷ lệ BHXH cấu hình qua `prl_si_configs`; biểu thuế TNCN qua `prl_tax_brackets`
3. **SYS**: Cấu trúc chi nhánh phẳng — `sys_branches` không có `parent_id`
4. **INV**: Ảnh sản phẩm — bảng mới `inv_product_images`; cấu hình lưu trữ `sys_file_storage_config`
5. **SAL**: Trả hàng (SAL-RT) và Công nợ (SAL-AR) là 2 nhóm chức năng hoàn toàn độc lập
6. **BUS**: Giao dịch nguyên tử; `processing_started_at` + `worker_id`; dọn dẹp stale lock; bảo đảm non-stacking
7. **PUR**: PUR-AGG-01 danh sách phẳng từng dòng phiếu yêu cầu còn pending (mỗi hàng = 1 request line + số phiếu YC gốc); tick chọn → mở form lập PO đầy đủ; cột `quantity_in_po`; view `pur_aggregated_request_items` dùng cho báo cáo/dashboard

---

## MỤC LỤC

| # | Module | Mã | Tổng chức năng |
|---|--------|-----|:--------------:|
| 1 | [SYS — Dữ liệu dùng chung](#module-sys) | `sys_` | 19 |
| 2 | [USR — Người dùng & Phân quyền](#module-usr) | `usr_` | 24 |
| 3 | [ACC — Kế toán](#module-acc) | `acc_` | 20 |
| 4 | [INV — Kho hàng](#module-inv) | `inv_` | 26 |
| 5 | [SAL — Bán hàng](#module-sal) | `sal_` | 32 |
| 6 | [PUR — Mua hàng](#module-pur) | `pur_` | 30 |
| 7 | [FND — Quỹ tiền mặt & Ngân hàng](#module-fnd) | `fnd_` | 11 |
| 8 | [PRL — Lương & Nhân sự](#module-prl) | `prl_` | 28 |
| 9 | [SHP — Vận chuyển](#module-shp) | `shp_` | 22 |
| 10 | [AUD — Nhật ký kiểm toán](#module-aud) | `aud_` | 8 |
| 11 | [BUS — Business Event Queue](#module-bus) | `bus_` | 9 |
| 12 | [NTF — Thông báo](#module-ntf) | `ntf_` | 8 |
| 13 | [API — Tích hợp ngoài](#module-api) | `api_` | 22 |
| | **TỔNG** | | **~259** |

---

## GIẢI THÍCH THUẬT NGỮ

### Thuật ngữ nghiệp vụ chung

| Thuật ngữ | Viết tắt | Giải thích |
|-----------|----------|-----------|
| **Khách hàng** | KH | Tổ chức hoặc cá nhân mua hàng/dịch vụ. Trong DB: `sys_profiles` với `type_code=CUSTOMER` |
| **Nhà cung cấp** | NCC | Tổ chức hoặc cá nhân bán hàng cho doanh nghiệp. Trong DB: `sys_profiles` với `type_code=SUPPLIER` |
| **Nhân viên** | NV | Người lao động thuộc doanh nghiệp. Trong DB: `sys_profiles` với `type_code=EMPLOYEE` |
| **Nhân viên giao vận** | NV GV | Nhân viên nội bộ thực hiện giao hàng. FK `delivery_staff_id` → `sys_profiles.id` *(v1.1.5: thay vì usr_users.id)* |
| **Nhà vận chuyển** | VC / Carrier | Đơn vị vận chuyển bên ngoài (GHTK, GHN...). Trong DB: `shp_carriers` |
| **Kỹ thuật viên** | KTV | Nhân viên thực hiện dịch vụ kỹ thuật tại chỗ cho khách hàng |
| **Chi nhánh** | CN | Đơn vị kinh doanh có địa điểm riêng. Cấu trúc phẳng — không có `parent_id` *(v1.1.5)* |
| **Kỳ kế toán** | — | Tháng tài chính đang làm việc (fiscal_year + fiscal_period) |
| **Ghi sổ** | — | Hành động xác nhận chứng từ, sinh bút toán kế toán, không thể chỉnh sửa sau đó |
| **Hủy chứng từ** | — | Tạo chứng từ đảo (reversal) — không xóa chứng từ gốc |
| **Công nợ phải thu** | AR | Accounts Receivable — tiền khách hàng còn nợ |
| **Công nợ phải trả** | AP | Accounts Payable — tiền doanh nghiệp còn nợ nhà cung cấp |
| **Tồn kho** | — | Số lượng và giá trị hàng hóa trong kho tại thời điểm nhất định |
| **Giá vốn** | COGS | Cost of Goods Sold — giá nhập kho khi xuất bán |
| **Phiếu đề xuất nhập** | — | Yêu cầu mua hàng do nhân viên tạo, quản lý phê duyệt bằng cách lập PO |
| **Đơn đặt hàng** | PO | Purchase Order — đơn đặt hàng gửi nhà cung cấp |
| **COD** | — | Cash on Delivery — hình thức người nhận thanh toán tiền mặt khi nhận hàng |

### Thuật ngữ phân loại bán hàng

| Thuật ngữ | Giá trị DB | Giải thích |
|-----------|-----------|-----------|
| **Bán hàng thương mại** | `sale_type = 'product'` | Bán hàng hóa vật lý, có xuất kho, hạch toán vào TK 5111 |
| **Bán hàng dịch vụ** | `sale_type = 'service'` | Cung cấp dịch vụ, không xuất kho, hạch toán vào TK 5113 |
| **Giao hàng tận nơi** | `delivery_type = 'delivery'` | Hàng được chuyển đến địa chỉ KH qua SHP |
| **Bán tại chỗ** | `delivery_type = 'at_place'` | KH nhận hàng trực tiếp tại cửa hàng/chi nhánh |
| **Kỹ thuật viên chính** | `role = 'main'` | KTV thực hiện phần chính của dịch vụ, nhận tỷ lệ hoa hồng cao hơn |
| **Kỹ thuật viên hỗ trợ** | `role = 'support'` | KTV hỗ trợ, nhận tỷ lệ hoa hồng thấp hơn |
| **SAL-RT độc lập SAL-AR** | — | Phiếu trả hàng KHÔNG tự động điều chỉnh công nợ *(v1.1.5)* |

### Thuật ngữ vận chuyển & mua hàng

| Thuật ngữ | Giá trị DB | Giải thích |
|-----------|-----------|-----------|
| **Vận chuyển bên ngoài** | `carrier_type = 'external'` | Đơn giao hàng do đơn vị vận chuyển (GHTK, GHN...) thực hiện |
| **Giao vận nội bộ** | `carrier_type = 'internal'` | Đơn giao hàng do nhân viên giao vận nội bộ thực hiện |
| **delivery_staff_id** | FK → `sys_profiles.id` | Nhân viên nội bộ được giao thực hiện giao hàng *(v1.1.5: FK đến sys_profiles, không phải usr_users)* |
| **Phụ cấp giao vận** | `delivery_allowance` | Khoản thêm cho NV giao vận nội bộ, tính theo số chuyến giao thành công |
| **VC vào giá nhập kho** | `shipping_cost_method = 'into_stock'` | Phí VC mua hàng được cộng vào giá nhập kho — Dr 156 |
| **VC vào chi phí** | `shipping_cost_method = 'expense'` | Phí VC mua hàng được ghi vào chi phí phân phối — Dr 6411 |
| **quantity_in_po** | cột mới *(v1.1.5)* | Số lượng từ yêu cầu đã được đưa vào PO; tính từ view tổng hợp |

### Thuật ngữ kế toán — Hệ thống tài khoản TT200

| TK | Tên tài khoản | Loại | Ghi chú |
|----|--------------|------|---------|
| **111** | Tiền mặt | Tài sản | Theo dõi bằng `fnd_fund_balances` |
| **112** | Tiền gửi ngân hàng | Tài sản | Theo dõi bằng `fnd_fund_balances` |
| **131** | Phải thu của khách hàng | Tài sản | Theo dõi bằng `sal_customer_receivables` |
| **1331** | Thuế GTGT đầu vào | Tài sản | Phát sinh khi mua hàng có VAT |
| **156** | Hàng hóa | Tài sản | Giá trị kho theo dõi bằng `inv_warehouse_inventory` |
| **331** | Phải trả cho người bán | Nợ phải trả | Theo dõi bằng `pur_supplier_payables` |
| **33311** | Thuế GTGT đầu ra | Nợ phải trả | Phát sinh khi bán hàng có VAT |
| **334** | Phải trả người lao động | Nợ phải trả | Theo dõi bằng `prl_employee_payables` |
| **3335** | Thuế TNCN phải nộp | Nợ phải trả | Phát sinh khi quyết toán lương |
| **3383** | BHXH phải nộp | Nợ phải trả | Tổng BHXH NV + CT phải nộp |
| **5111** | Doanh thu bán hàng hóa | Thu nhập | Doanh thu từ bán hàng thương mại |
| **5113** | Doanh thu cung cấp dịch vụ | Thu nhập | Doanh thu từ bán dịch vụ theo TT200 |
| **632** | Giá vốn hàng bán | Chi phí | Phát sinh khi xuất kho bán |
| **641** | Chi phí bán hàng | Chi phí | Lương NVBH, hoa hồng KT dịch vụ, delivery_allowance |
| **6411** | Chi phí phân phối | Chi phí | Phí vận chuyển mua hàng (khi vào chi phí) |
| **6422** | Phụ cấp giao vận nội bộ | Chi phí | Phụ cấp NV giao hàng nội bộ |
| **711** | Thu nhập khác | Thu nhập | Phát sinh khi điều chỉnh tăng kho |
| **911** | Xác định kết quả kinh doanh | — | TK kết chuyển cuối kỳ |

### Thuật ngữ kỹ thuật hệ thống

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Event-driven** | Kiến trúc giao tiếp qua sự kiện: module A chỉ INSERT event vào `bus_event_queue`, không gọi trực tiếp module B |
| **At-least-once delivery** | Đảm bảo mỗi event được xử lý ít nhất 1 lần — handler phải idempotent |
| **Idempotency** | Xử lý cùng 1 event nhiều lần cho cùng kết quả. Thực hiện qua `bus_processed_events` UNIQUE |
| **Atomic handler** | Mỗi event handler dùng BEGIN/COMMIT/ROLLBACK riêng *(v1.1.5)* |
| **Non-stacking guarantee** | SELECT FOR UPDATE SKIP LOCKED đảm bảo 1 event chỉ có 1 worker xử lý *(v1.1.5)* |
| **Stale lock cleanup** | Event kẹt ở status=processing > 5 phút được reset về pending *(v1.1.5)* |
| **Dead Letter Queue** | Hàng đợi chứa event thất bại sau N lần retry — cần xử lý thủ công bởi admin |
| **Staged Audit** | Pattern ghi audit 2 bước: ghi `aud_module_queue` trong TX nghiệp vụ → scheduler async ghi `aud_logs` |
| **Profile-centric** | Mọi đối tác (KH/NCC/NV/VC) đều là `sys_profiles` với `type_code` tương ứng |
| **Soft delete** | Không xóa vật lý, dùng `is_active=0` + `deleted_at` để giữ lịch sử và hỗ trợ delta sync |
| **Flat branch structure** | `sys_branches` không có `parent_id` — cấu trúc chi nhánh phẳng *(v1.1.5)* |
| **BHXH** | Bảo hiểm xã hội — NV đóng 10.5%, DN đóng 21.5% trên lương đóng BHXH *(cấu hình qua prl_si_configs v1.1.5)* |
| **TNCN** | Thuế thu nhập cá nhân — khấu trừ tại nguồn theo biểu thuế lũy tiến 7 bậc *(cấu hình qua prl_tax_brackets v1.1.5)* |
| **TT200** | Thông tư 200/2014/TT-BTC của Bộ Tài chính — chế độ kế toán doanh nghiệp Việt Nam |

---

## KIẾN TRÚC TỔNG QUAN

```
┌──────────────────────────────────────────────────────────────────┐
│                        PRESENTATION LAYER                        │
│         Web App (React/Vue) │ Mobile App │ REST API              │
└──────────────────┬───────────────────────────────────────────────┘
                   │
┌──────────────────▼───────────────────────────────────────────────┐
│                      APPLICATION LAYER                            │
│  SYS │ USR │ SAL │ PUR │ INV │ FND │ PRL │ SHP │ ACC │ API      │
└──────────────────┬───────────────────────────────────────────────┘
                   │
┌──────────────────▼───────────────────────────────────────────────┐
│                   INFRASTRUCTURE / EVENT LAYER                    │
│    BUS (bus_event_queue) │ AUD (aud_module_queue) │ NTF          │
└──────────────────┬───────────────────────────────────────────────┘
                   │
┌──────────────────▼───────────────────────────────────────────────┐
│                        DATABASE LAYER                             │
│         MySQL 8.0 │ ~115 bảng │ 13 prefix groups                 │
└──────────────────────────────────────────────────────────────────┘
```

### Nguyên tắc cốt lõi

1. **Profile-centric**: Mọi đối tác (KH/NCC/NV/NV GV) đều là `sys_profiles` + `sys_profile_types`. `delivery_staff_id` → `sys_profiles.id` *(v1.1.5)*
2. **Event-driven**: Module giao tiếp qua `bus_event_queue` — decoupled, async, at-least-once
3. **Atomic handlers**: Mỗi BUS event handler dùng transaction riêng biệt *(v1.1.5)*
4. **Non-stacking**: SELECT FOR UPDATE SKIP LOCKED + stale lock cleanup sau 5 phút *(v1.1.5)*
5. **Staged Audit**: Ghi `aud_module_queue` trong TX → scheduler async → `aud_logs`
6. **Multi-branch flat**: Mọi bảng giao dịch đều có `branch_id`; `sys_branches` không có `parent_id` *(v1.1.5)*
7. **Accounting TT200**: Sổ cái kép, sinh tự động từ sự kiện qua `acc_event_mappings`
8. **Soft delete**: `is_active=0` + `deleted_at` cho API delta sync
9. **Config-driven**: BHXH/TNCN qua bảng config *(v1.1.5)*; NTF qua `ntf_configs`

---

<a name="module-sys"></a>
## MODULE SYS — DỮ LIỆU DÙNG CHUNG

> **Mục đích:** Quản lý dữ liệu nền tảng toàn hệ thống: chi nhánh, kho, hồ sơ đối tượng đa loại, ngân hàng, điều khoản, tiền tệ, chuỗi số chứng từ, chính sách tồn kho, cấu hình lưu trữ file.

### Danh sách chức năng

#### SYS-BR — Quản lý chi nhánh & Kho

| Mã | Chức năng | Mô tả | Bảng |
|----|-----------|-------|------|
| SYS-BR-01 | Tạo chi nhánh | Trụ sở, chi nhánh — cấu trúc phẳng, không có parent | `sys_branches` |
| SYS-BR-02 | Cập nhật chi nhánh | Thông tin, địa chỉ, MST | `sys_branches` |
| SYS-BR-03 | Vô hiệu hóa chi nhánh | Kiểm tra không còn GD đang mở | `sys_branches` |
| SYS-WH-01 | Quản lý kho | Kho thuộc một chi nhánh duy nhất | `inv_warehouses` |
| SYS-IP-01 | Cấu hình chính sách tồn kho | Cho phép tồn kho âm per branch | `sys_inventory_policy` |
| SYS-FS-01 | Cấu hình lưu trữ file | `sys_file_storage_config` — API nội bộ/ngoài để upload ảnh sản phẩm | `sys_file_storage_config` |

> **Lưu ý v1.1.5:** `sys_branches` không có cột `parent_id`. Không có cấu trúc phân cấp chi nhánh. Nếu cần phân nhóm, dùng `region` hoặc tag.

#### SYS-PRF — Quản lý Profile

| Mã | Chức năng | Mô tả | Bảng |
|----|-----------|-------|------|
| SYS-PRF-01 | Tạo profile | Cá nhân hoặc tổ chức | `sys_profiles` |
| SYS-PRF-02 | Gán loại profile | CUSTOMER/SUPPLIER/EMPLOYEE/CARRIER/OTHER | `sys_profile_types` |
| SYS-PRF-03 | Cập nhật profile | Thông tin liên hệ, địa chỉ, MST | `sys_profiles` |
| SYS-PRF-04 | Nhóm profile | Phân nhóm theo nghiệp vụ (applies_to) | `sys_profile_groups` |
| SYS-PRF-05 | Tìm kiếm profile | Theo loại, tên, MST, SĐT | Query JOIN `sys_profile_types` |
| SYS-PRF-06 | Merge profile | Gộp 2 profile trùng lặp | App layer |
| SYS-PRF-07 | Import profile | Nhập hàng loạt từ Excel | Batch INSERT |

#### SYS-BNK — Ngân hàng & Hỗ trợ

| Mã | Chức năng | Mô tả | Bảng |
|----|-----------|-------|------|
| SYS-BNK-01 | Danh mục ngân hàng | CRUD | `sys_banks` |
| SYS-BNK-02 | Tài khoản ngân hàng | TK công ty, liên kết profile | `sys_bank_accounts` |
| SYS-PT-01 | Điều khoản thanh toán | Net 30, COD, Ngay... | `sys_payment_terms` |
| SYS-CUR-01 | Tiền tệ & tỷ giá | VND, USD... | `sys_currencies` |
| SYS-SEQ-01 | Chuỗi số chứng từ | Tự động, unique per branch per year | `sys_document_sequences` |

### Quy tắc nghiệp vụ quan trọng

**Profile đa loại:**
```
Một profile có thể vừa là CUSTOMER vừa là SUPPLIER:
  sys_profiles (id=X)
  sys_profile_types (profile_id=X, type_code=CUSTOMER)
  sys_profile_types (profile_id=X, type_code=SUPPLIER)
```

**Nhân viên giao vận trong v1.1.5:**
```
delivery_staff_id → sys_profiles.id (type_code=EMPLOYEE)
KHÔNG phải → usr_users.id
Lý do: NV giao vận là đối tượng nhân sự, không nhất thiết có tài khoản đăng nhập hệ thống
```

---

<a name="module-usr"></a>
## MODULE USR — NGƯỜI DÙNG & PHÂN QUYỀN

> **Mục đích:** Quản lý tài khoản, vai trò, nhóm người dùng, phân quyền 3 cấp và xác thực. Mỗi user bắt buộc liên kết với `sys_profiles`.

*(Không thay đổi chức năng từ v1.1.4)*

### Danh sách chức năng

#### USR-U — Quản lý người dùng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-U-01 | Tạo người dùng | Tạo tài khoản + liên kết profile |
| USR-U-02 | Cập nhật người dùng | Sửa thông tin, đổi mật khẩu |
| USR-U-03 | Vô hiệu hóa | `is_active=0`, thu hồi toàn bộ session |
| USR-U-04 | Khôi phục | Kích hoạt lại tài khoản |
| USR-U-05 | Gán chi nhánh | Gán/xóa khỏi branch |
| USR-U-06 | Đặt lại mật khẩu | Reset qua email xác nhận |

#### USR-R — Quản lý vai trò

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-R-01 | Tạo vai trò | Role với danh sách quyền; scope org/branch |
| USR-R-02 | Cập nhật vai trò | Thêm/bỏ quyền |
| USR-R-03 | Xóa vai trò | Kiểm tra không còn user gán |
| USR-R-04 | Gán role cho user | Org-level hoặc Branch-level |
| USR-R-05 | Thu hồi role | Xóa gán |

#### USR-GRP — Nhóm người dùng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-GRP-01 | Tạo nhóm người dùng | `usr_user_groups` |
| USR-GRP-02 | Thêm/xóa thành viên | `usr_user_group_members` |
| USR-GRP-03 | Gán role cho nhóm | `usr_user_group_roles` (scope: org hoặc branch) |
| USR-GRP-04 | Xóa nhóm | Kiểm tra không còn thành viên |

#### USR-CP — Quyền tùy chỉnh

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-CP-01 | Cấp quyền đặc biệt | `usr_user_custom_permissions` (effect=grant; có thể có expires_at) |
| USR-CP-02 | Chặn quyền | effect=deny — chặn dù có từ role |
| USR-CP-03 | Thu hồi quyền đặc biệt | Xóa bản ghi custom permission |

#### USR-P — Quyền & Xác thực

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| USR-P-01 | Xem danh sách quyền | Theo module.feature.action |
| USR-P-02 | Kiểm tra quyền | Check real-time theo user+branch |
| USR-P-03 | Seed quyền hệ thống | Khởi tạo đầy đủ permissions |
| USR-A-01 | Đăng nhập | Username/password → JWT |
| USR-A-02 | Đăng xuất | Thu hồi session |
| USR-A-03 | Làm mới token | Refresh trước khi hết hạn |
| USR-A-04 | Lịch sử đăng nhập | Xem sessions gần đây |

### Mô hình phân quyền

```
effective_permissions =
  UNION(org_roles, branch_roles, group_roles, custom_grant)
  MINUS custom_deny

Ưu tiên: Custom DENY > Custom GRANT > Role
is_system_admin = 1: bypass toàn bộ kiểm tra
```

---

<a name="module-acc"></a>
## MODULE ACC — KẾ TOÁN

> **Mục đích:** Kế toán kép theo TT200/2014. Bút toán sinh tự động từ sự kiện nghiệp vụ qua `acc_event_mappings`. PAYROLL_POSTED tách thành các dòng Dr riêng biệt cho delivery_allowance và service_commission *(v1.1.5)*.

### Danh sách chức năng

#### ACC-COA — Hệ thống tài khoản

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-COA-01 | Quản lý tài khoản | CRUD `acc_accounts` — 4 cấp; TK 5113 có sẵn |
| ACC-COA-02 | Nhập số dư đầu kỳ | `acc_opening_balances` |
| ACC-COA-03 | Xem số dư | Đầu kỳ + phát sinh + cuối kỳ |
| ACC-COA-04 | Tạo TK cấp 4 tùy chỉnh | `is_customizable=1` |

#### ACC-JV — Bút toán

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-JV-01 | Tạo bút toán thủ công | `acc_journal_vouchers` + `acc_journal_entries` |
| ACC-JV-02 | Ghi sổ bút toán | Kiểm tra Dr=Cr, cập nhật GL |
| ACC-JV-03 | Hủy bút toán | Tạo bút toán đảo |
| ACC-JV-04 | Xem lịch sử | Theo TK / kỳ / nguồn |

#### ACC-GL — Sổ cái & Báo cáo

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-GL-01 | Xem sổ cái | `acc_general_ledger` theo TK + kỳ |
| ACC-GL-02 | Cân đối kế toán | Tổng hợp số dư tất cả TK |
| ACC-GL-03 | Đối chiếu GL | So sánh AR/AP/kho/quỹ với GL |
| ACC-EM-01 | Quản lý ánh xạ sự kiện | CRUD `acc_event_mappings` |
| ACC-RPT-01 | Bảng cân đối kế toán | Tài sản / Nguồn vốn |
| ACC-RPT-02 | Báo cáo KQKD | Doanh thu (5111+5113) / Chi phí / Lợi nhuận |
| ACC-RPT-03 | Lưu chuyển tiền tệ | Dòng tiền hoạt động/đầu tư/tài chính |
| ACC-RPT-04 | Đóng kỳ kế toán | Kết chuyển TK doanh thu/chi phí → 911 |
| ACC-RPT-05 | Phân tích chi phí lương | Tách biệt basic / delivery_allow / commission per dòng *(v1.1.5)* |
| ACC-RPT-06 | Đối chiếu doanh thu TM vs DV | So sánh TK 5111 và 5113 |

### Ánh xạ sự kiện PAYROLL_POSTED (v1.1.5 — tách dòng)

```
PAYROLL_POSTED → 1 acc_journal_vouchers + 10 acc_journal_entries:
  Row 1: Dr 641 = basic_salary_sales     description='Lương cơ bản NVBH/NVKT'
  Row 2: Dr 641 = delivery_allowance     description='Phụ cấp giao vận'      ← TÁCH RIÊNG
  Row 3: Dr 641 = service_commission     description='Hoa hồng KTV dịch vụ'  ← TÁCH RIÊNG
  Row 4: Dr 641 = si_employer            description='BHXH phần công ty'
  Row 5: Dr 642 = basic_salary_admin     description='Lương NVHC/Quản lý'
  Row 6: Dr 622 = basic_salary_labor     description='Lương CN trực tiếp'
  Row 7: Dr 6422= delivery_allow_6422    description='Phụ cấp giao vận NV nội bộ'
  Row 8: Cr 334 = total_net + si_employee + tncn
  Row 9: Cr 3383= si_employer + si_employee
  Row 10: Cr 3335= tncn
```

---

<a name="module-inv"></a>
## MODULE INV — KHO HÀNG

> **Mục đích:** Quản lý danh mục sản phẩm (với ảnh sản phẩm *(v1.1.5)*), tồn kho thực tế, nhập-xuất-chuyển kho. Tính giá theo phương pháp **bình quân gia quyền liên hoàn**. Hóa đơn `sale_type='service'` không phát sinh xuất kho.

### Danh sách chức năng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-P-01 | Danh mục sản phẩm | CRUD `inv_product_categories` |
| INV-P-02 | Quản lý sản phẩm | CRUD `inv_products` |
| INV-P-03 | Đơn vị tính | CRUD + hệ số quy đổi |
| INV-P-04 | Biến thể sản phẩm | Màu/kích cỡ |
| INV-P-05 | Import sản phẩm | Hàng loạt từ Excel |
| INV-P-06 | Bảng giá | CRUD; target_type: nhóm KH / nhóm NV / chi nhánh |
| **INV-P-07** | **Quản lý ảnh sản phẩm** | Upload ảnh vào `inv_product_images`; gọi API lưu trữ (nội bộ hoặc ngoài) *(v1.1.5)* |
| **INV-P-08** | **Đặt ảnh chính** | `is_primary=1` trên `inv_product_images` |
| **INV-P-09** | **Xóa ảnh** | Soft delete + gọi API xóa file lưu trữ *(v1.1.5)* |
| INV-W-01 | Quản lý kho | CRUD `inv_warehouses` |
| INV-W-02 | Xem tồn kho | Theo kho / sản phẩm / thời điểm |
| INV-W-03 | Cảnh báo tồn kho thấp | Dưới `min_stock_qty` |
| INV-R-01 | Tạo phiếu nhập | `inv_stock_receipts` + lines |
| INV-R-02 | Duyệt phiếu nhập | status Chờ → Đã duyệt |
| INV-R-03 | Xác nhận nhập kho | Cộng tồn kho, tính giá bình quân |
| INV-R-04 | Hủy phiếu nhập | Tạo reversal nếu đã xác nhận |
| INV-I-01 | Tạo phiếu xuất | `inv_stock_issues` + lines |
| INV-I-02 | Duyệt phiếu xuất | Kiểm tra tồn kho đủ |
| INV-I-03 | Xác nhận xuất kho | Trừ tồn kho, ghi giá vốn |
| INV-I-04 | Hủy phiếu xuất | Tạo reversal nếu đã xác nhận |
| INV-T-01 | Tạo phiếu chuyển kho | `inv_stock_transfers` |
| INV-T-02 | Xác nhận chuyển | Trừ kho nguồn + cộng kho đích |
| INV-T-03 | Hủy chuyển | Hoàn kho nguồn |
| INV-RPT-01 | Tồn kho đầu/cuối kỳ | Số lượng + giá trị |
| INV-RPT-02 | Thẻ kho | Lịch sử nhập/xuất theo SP |
| INV-OUT-01 | Quản lý gia công | `inv_outsourcing_orders` — chuyển đổi vật liệu |

### Quy tắc ảnh sản phẩm (v1.1.5)

```
Upload ảnh:
  1. Người dùng gọi INV-P-07 → gọi API lưu trữ (config từ sys_file_storage_config)
  2. API trả về URL/storage_path
  3. INSERT inv_product_images {product_id, url, storage_key, is_primary}
  4. Kiểm tra quyền: inv.product.update_image (upload ảnh) hoặc inv.product.update_all (toàn bộ)

Bảng inv_product_images:
  - Một sản phẩm có thể có nhiều ảnh
  - Chỉ 1 ảnh có is_primary=1 tại một thời điểm
  - Soft delete: is_active=0 + deleted_at
```

---

<a name="module-sal"></a>
## MODULE SAL — BÁN HÀNG

> **Mục đích:** Chu trình bán hàng đầy đủ: báo giá → hóa đơn → giao hàng → thu tiền. **SAL-RT (trả hàng) và SAL-AR (công nợ) là 2 nhóm chức năng hoàn toàn độc lập** *(v1.1.5)*: phiếu trả hàng KHÔNG tự động điều chỉnh công nợ; kế toán AR điều chỉnh thủ công qua SAL-AR.

### Danh sách chức năng

#### SAL-QT — Báo giá

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-QT-01 | Tạo báo giá | `sal_quotations` + lines |
| SAL-QT-02 | Cập nhật báo giá | Chỉ khi status=Nháp |
| SAL-QT-03 | Xác nhận báo giá | Đặt trước hàng |
| SAL-QT-04 | Hủy báo giá | Giải phóng reservation |
| SAL-QT-05 | Chuyển sang hóa đơn | Tạo invoice từ báo giá |

#### SAL-INV — Hóa đơn bán hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-INV-01 | Tạo hóa đơn thương mại | `sal_sales_invoices` (`sale_type='product'`) |
| SAL-INV-02 | Tạo hóa đơn dịch vụ | `sale_type='service'`; chọn KTV chính + KTV hỗ trợ |
| SAL-INV-03 | Gắn kỹ thuật viên | `sal_invoice_technical_staff`; role main/support + commission_rate |
| SAL-INV-04 | Cập nhật hóa đơn | Chỉ khi chưa ghi sổ |
| SAL-INV-05 | Ghi sổ hóa đơn | Route theo `sale_type`: emit đúng event |
| SAL-INV-06 | Ghi sổ TM tự động | Nếu TM: xuất kho + phiếu thu trong 1 TX (chỉ hàng hóa) |
| SAL-INV-07 | Hủy hóa đơn | Rollback kho (hàng hóa) / đảo bút toán (dịch vụ) |
| SAL-INV-08 | In hóa đơn | Xuất PDF |

#### SAL-CR — Thu tiền

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-CR-01 | Tạo phiếu thu | `sal_customer_receipts` |
| SAL-CR-02 | Phân bổ công nợ | Allocations theo hóa đơn (FIFO) |
| SAL-CR-03 | Liên kết quỹ | `cash_receipt_id` → `fnd_cash_receipts` |
| SAL-CR-04 | Hủy phiếu thu | Hoàn công nợ + hủy journal |

#### SAL-RT — Trả hàng *(Nhóm độc lập — v1.1.5)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-RT-01 | Tạo phiếu trả hàng | `sal_sales_returns` + lines; KHÔNG tự động điều chỉnh AR |
| SAL-RT-02 | Xác nhận nhập kho hoàn | Chỉ khi hàng hóa — `stock_receipt_id` → INV |
| SAL-RT-03 | Duyệt phiếu trả | Xác nhận trả hàng hợp lệ |
| SAL-RT-04 | Hủy phiếu trả | Hủy trước khi duyệt |
| SAL-RT-05 | Xem lịch sử trả hàng | Danh sách theo KH / hóa đơn gốc / kỳ |

> **Nguyên tắc độc lập v1.1.5:** Khi duyệt phiếu trả → chỉ gửi thông báo cho kế toán AR. Kế toán AR tự quyết định điều chỉnh công nợ qua SAL-AR-04.

#### SAL-AR — Công nợ phải thu *(Nhóm độc lập — v1.1.5)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-AR-01 | Xem công nợ phải thu | Danh sách + tổng theo KH |
| SAL-AR-02 | Xuất sao kê công nợ | Excel/PDF |
| SAL-AR-03 | Cảnh báo quá hạn | Danh sách KH có AR quá hạn N ngày |
| SAL-AR-04 | Điều chỉnh AR thủ công | Tạo `sal_ar_adjustments` — tăng hoặc giảm AR với lý do rõ ràng |

> **Nguyên tắc độc lập v1.1.5:** SAL-AR không có FK đến `sal_sales_returns`. AR chỉ thay đổi qua: (1) phiếu thu tiền SAL-CR, (2) điều chỉnh thủ công SAL-AR-04. Phiếu trả hàng tạo ra notification (không tạo ra adjustment tự động).

#### SAL-RPT — Báo cáo

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-RPT-01 | Doanh thu theo kỳ | Tháng/quý/năm |
| SAL-RPT-02 | Top khách hàng | Xếp hạng theo doanh số |
| SAL-RPT-03 | Doanh thu theo sản phẩm | Số lượng + giá trị (hàng hóa) |
| SAL-RPT-04 | Doanh thu theo nhân viên bán hàng | Xếp hạng `sales_staff_id` |
| SAL-RPT-05 | Báo cáo trả hàng | Danh sách phiếu trả theo kỳ (độc lập với AR) |
| SAL-RPT-06 | Doanh thu dịch vụ theo KTV | Phân tích `sal_invoice_technical_staff` theo tháng |
| SAL-RPT-07 | Dashboard AR pending | Phiếu trả hàng chờ điều chỉnh AR |

---

<a name="module-pur"></a>
## MODULE PUR — MUA HÀNG

> **Mục đích:** Chu trình mua hàng: nhân viên đề xuất → quản lý xem danh sách phẳng từng dòng items còn chờ PO → tick chọn → mở form lập PO → nhận hóa đơn → nhập kho → thanh toán → trả hàng. PUR-AGG-01 hiển thị mỗi hàng là 1 dòng phiếu yêu cầu cụ thể kèm số phiếu YC gốc, giúp quản lý nhóm và đặt hàng theo nhà cung cấp *(v1.1.5)*.

### Danh sách chức năng

#### PUR-REQ — Phiếu đề xuất nhập

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-REQ-01 | Tạo phiếu đề xuất nhập | `pur_purchase_requests` + lines |
| PUR-REQ-02 | Cập nhật yêu cầu | Sửa khi còn Nháp |
| PUR-REQ-03 | Gửi yêu cầu cho quản lý | status → Đã gửi QL |
| PUR-REQ-04 | Hủy yêu cầu | Khi không còn cần mua |
| PUR-REQ-05 | Xem trạng thái yêu cầu | NV xem phiếu của mình + quantity_in_po |

#### PUR-AGG — Danh sách items yêu cầu chờ đặt hàng *(cập nhật v1.1.5)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| **PUR-AGG-01** | **Xem danh sách items yêu cầu chờ PO** | Danh sách phẳng từng dòng `pur_purchase_request_lines` còn pending; mỗi hàng: tên SP, SL chờ PO, **số phiếu YC gốc**, ngày YC; có checkbox chọn *(v1.1.5)* |
| **PUR-AGG-02** | **Lập PO từ các items đã chọn** | Tick 1+ dòng → nhấn "Lập PO" → mở form PO (điều chỉnh SL, thêm/bớt dòng, chọn NCC, thiết lập VC) → xác nhận → tạo PO + cập nhật `quantity_in_po` *(v1.1.5)* |
| PUR-AGG-03 | Lọc / tìm kiếm | Theo tên SP, khoảng ngày YC, số phiếu YC |

> **PUR-AGG-01 v1.1.5:** Query trực tiếp `pur_purchase_request_lines` (không dùng aggregated view):
> - Mỗi hàng = 1 dòng request line + JOIN `pur_purchase_requests` để lấy số phiếu YC
> - `pending_qty` = `quantity_approved - quantity_in_po` tính per dòng
> - View `pur_aggregated_request_items` (group by product) chỉ dùng cho dashboard/báo cáo tổng quan

#### PUR-PO — Đơn đặt hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-PO-01 | Xem PO | Danh sách + chi tiết PO |
| PUR-PO-02 | Chỉnh sửa PO | Thêm/xóa/sửa SL, giá |
| PUR-PO-03 | Chọn phương thức vận chuyển | `shipping_type`: none/internal/external + `shipping_fee` |
| PUR-PO-04 | Tạo PO trực tiếp | Không qua yêu cầu |
| PUR-PO-05 | Gửi PO cho NCC | status → Đã gửi; print/export |
| PUR-PO-06 | Hủy PO | Hoàn trạng thái dòng yêu cầu; trừ quantity_in_po *(v1.1.5)* |
| PUR-PO-07 | Chuyển PO → Hóa đơn mua | Tạo `pur_purchase_invoices` |

#### PUR-INV — Hóa đơn mua

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-INV-01 | Tạo hóa đơn | `pur_purchase_invoices` + lines |
| PUR-INV-02 | Khai báo phương án hạch toán phí VC | `shipping_cost_method`: into_stock / expense |
| PUR-INV-03 | Ghi sổ hóa đơn | Nhập kho + hạch toán; emit PURCHASE_SHIPPING_* nếu có |
| PUR-INV-04 | Ghi sổ TM tự động | Nếu TM: nhập kho + phiếu chi trong 1 TX |
| PUR-INV-05 | Hủy hóa đơn | Reversal kho + đảo bút toán |

#### PUR-SP — Thanh toán & Trả hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-SP-01 | Tạo phiếu thanh toán | `pur_supplier_payments` + phân bổ công nợ |
| PUR-SP-02 | Phân bổ công nợ | Gán tiền vào từng hóa đơn |
| PUR-SP-03 | Liên kết quỹ | `cash_payment_id` → `fnd_cash_payments` |
| PUR-SP-04 | Hủy phiếu thanh toán | Hoàn lại công nợ |
| PUR-RT-01 | Tạo phiếu trả hàng | `pur_purchase_returns` + lines |
| PUR-RT-02 | Xác nhận xuất kho | `stock_issue_id` → `inv_stock_issues` |
| PUR-RT-03 | Ghi giảm công nợ | `amount_remaining` -= return_amount |
| PUR-AP-01 | Xem công nợ phải trả | Danh sách + tổng theo NCC |
| PUR-AP-02 | Xuất sao kê công nợ | Excel/PDF |

### Phương án hạch toán phí VC mua hàng

```
shipping_cost_method = 'into_stock':
  → emit PURCHASE_SHIPPING_INTO_STOCK_{CREDIT/CASH/BANK}
  → ACC: Dr 156, Cr 331/111/112 (phí VC cộng vào giá nhập kho)

shipping_cost_method = 'expense':
  → emit PURCHASE_SHIPPING_EXPENSE_{CREDIT/CASH/BANK}
  → ACC: Dr 6411, Cr 331/111/112 (phí VC vào chi phí phân phối)
```

---

<a name="module-fnd"></a>
## MODULE FND — QUỸ TIỀN MẶT & NGÂN HÀNG

> **Mục đích:** Quản lý két tiền và tài khoản ngân hàng. Mọi thu/chi tiền thực tế đều qua FND. Số dư FND phải khớp TK 111/112 trong GL.

*(Không thay đổi chức năng từ v1.1.4)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| FND-CR-01 | Tạo phiếu thu | `fnd_cash_receipts` (cash/bank) |
| FND-CR-02 | Ghi sổ phiếu thu | Cập nhật `fund_balances`, journal |
| FND-CR-03 | Hủy phiếu thu | Đảo journal |
| FND-CR-04 | Tự động từ SAL | Khi SAL thu tiền KH |
| FND-CR-05 | Tự động từ SHP (COD nội bộ) | Khi NV nộp tiền COD — `cod_receipt_id` |
| FND-CP-01 | Tạo phiếu chi | `fnd_cash_payments` (cash/bank) |
| FND-CP-02 | Ghi sổ phiếu chi | Kiểm tra số dư đủ |
| FND-CP-03 | Hủy phiếu chi | Đảo journal, hoàn số dư |
| FND-RPT-01 | Sổ quỹ tiền mặt | Thu/chi theo ngày |
| FND-RPT-02 | Sổ tiền gửi ngân hàng | Thu/chi theo TK ngân hàng |
| FND-RPT-03 | Tổng hợp thu/chi | Theo loại, theo tháng |

---

<a name="module-prl"></a>
## MODULE PRL — LƯƠNG & NHÂN SỰ

> **Mục đích:** Hồ sơ nhân viên, cấu trúc lương, chấm công, tính lương, BHXH và TNCN. Từ v1.1.5: tỷ lệ BHXH cấu hình qua `prl_si_configs`; biểu thuế TNCN qua `prl_tax_brackets` có seed defaults; `delivery_staff_id` trỏ về `sys_profiles`.

### Danh sách chức năng

#### PRL-EMP — Nhân viên

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-EMP-01 | Tạo hồ sơ nhân viên | `prl_employees` + `sys_profiles` (1:1) |
| PRL-EMP-02 | Cập nhật hồ sơ | Thông tin, ngân hàng, thuế, số người phụ thuộc |
| PRL-EMP-03 | Nghỉ việc | `termination_date`, tính thanh toán cuối |
| PRL-EMP-04 | Phòng ban / chức vụ | CRUD departments, positions |

#### PRL-CT — Cấu trúc lương

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-CT-01 | Tạo cấu trúc lương | `prl_salary_structures` |
| PRL-CT-02 | Thêm khoản lương | `prl_salary_structure_items` |
| PRL-CT-03 | Gia hạn cấu trúc | Cấu trúc mới liên kết cấu trúc cũ |
| PRL-CT-04 | Cảnh báo hết hạn | Thông báo trước 30 ngày |

#### PRL-ATT — Chấm công

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-ATT-01 | Tạo bảng chấm công | `prl_attendance_sheets` theo tháng |
| PRL-ATT-02 | Nhập chấm công | `prl_attendance_records` |
| PRL-ATT-03 | Import Excel | Nhập hàng loạt |
| PRL-ATT-04 | Phê duyệt bảng công | Duyệt trước khi tính lương |

#### PRL-SI — BHXH & Thuế TNCN *(cập nhật v1.1.5)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-SI-01 | Cấu hình tỷ lệ BHXH | `prl_si_configs` — tỷ lệ NV/DN; seed mặc định 10.5% / 21.5% |
| PRL-SI-02 | Tính BHXH tự động | Theo tỷ lệ từ `prl_si_configs` effective tại kỳ tính |
| PRL-SI-03 | Quản lý biểu thuế TNCN | `prl_tax_brackets` — 7 bậc lũy tiến; seed mặc định 5%→35% |
| PRL-SI-04 | Tính TNCN tự động | `taxable_income`, `tncn_amount` theo `prl_tax_brackets` |
| PRL-ADV-01 | Tạm ứng lương | `prl_salary_advances` |
| PRL-ADV-02 | Phê duyệt tạm ứng | Workflow |
| PRL-ADV-03 | Trừ tạm ứng | Tự động vào kỳ lương |

#### PRL-PR — Tính lương

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-PR-01 | Tạo kỳ tính lương | `prl_payroll_runs` |
| PRL-PR-02 | Tổng hợp phụ cấp giao vận | Query `shp_orders` (delivery_staff_id = sys_profiles FK) → delivery_allowance |
| PRL-PR-03 | Tổng hợp hoa hồng KTV dịch vụ | Query `sal_invoice_technical_staff` → service_commission |
| PRL-PR-04 | Tính lương tự động | Gross = basic × hệ số + phụ cấp + delivery_allowance + service_commission |
| PRL-PR-05 | Xem trước phụ cấp giao vận | Preview delivery_order_count + expected_allowance |
| PRL-PR-06 | Xem trước hoa hồng KTV | Preview service_revenue + expected_commission |
| PRL-PR-07 | Phê duyệt lương | Workflow |
| PRL-PR-08 | Ghi sổ lương | `PAYROLL_POSTED` — tách dòng Dr 641 cho từng thành phần *(v1.1.5)* |
| PRL-PR-09 | Xuất bảng lương | Excel/PDF — hiển thị đầy đủ phụ cấp + hoa hồng |

#### PRL-CFG — Cấu hình phụ cấp

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-CFG-01 | Cấu hình phụ cấp giao vận | `prl_delivery_allowance_configs`: allowance_per_order, min_orders |
| PRL-CFG-02 | Cấu hình hoa hồng KTV dịch vụ | `prl_service_commission_configs`: commission_rate per role (main/support) |
| PRL-CFG-03 | Lịch sử cấu hình | Xem cấu hình đã áp dụng theo effective_from/effective_to |

### Công thức tính lương (v1.1.5)

```
-- Tỷ lệ BHXH từ prl_si_configs (không hard-code)
si_rate_employee = prl_si_configs.rate_employee  -- mặc định 10.5%
si_rate_employer = prl_si_configs.rate_employer  -- mặc định 21.5%

delivery_allowance = IF(count >= min_orders, count × allowance_per_order, 0)
service_commission = SUM(revenue_share) × commission_rate

gross        = basic_salary × (worked_days / working_days) + fixed_allowances
             + delivery_allowance + service_commission
si_employee  = MIN(si_base, 20×min_wage) × si_rate_employee
si_employer  = MIN(si_base, 20×min_wage) × si_rate_employer
taxable      = gross - si_employee - khấu_trừ_gia_cảnh - giảm_trừ_người_phụ_thuộc
tncn         = fn_progressive_tax(taxable, prl_tax_brackets)  -- 7 bậc từ bảng config
net          = gross - si_employee - tncn - salary_advances
```

---

<a name="module-shp"></a>
## MODULE SHP — VẬN CHUYỂN

> **Mục đích:** Quản lý đơn giao hàng, tracking, hoàn hàng và đối soát phí. Hỗ trợ giao vận nội bộ (delivery_staff_id → `sys_profiles.id` *(v1.1.5)*) và đơn vị vận chuyển bên ngoài.

*(Không thay đổi chức năng từ v1.1.4)*

### Danh sách chức năng

#### SHP-CAR — Đơn vị vận chuyển

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-CAR-01 | Tạo đơn vị VC | `shp_carriers` (external) |
| SHP-CAR-02 | Cập nhật | API key, URL tracking, SLA |
| SHP-CAR-03 | Bảng phí | `shp_carrier_fee_rules` |
| SHP-CAR-04 | Vô hiệu hóa | Không tạo đơn mới |

#### SHP-ORD — Đơn vận chuyển

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-ORD-01 | Tạo đơn vận chuyển bên ngoài | `carrier_type='external'`, chọn `carrier_id` |
| SHP-ORD-02 | Tạo đơn giao nội bộ | `carrier_type='internal'`, chọn `delivery_staff_id` → `sys_profiles.id` *(v1.1.5)* |
| SHP-ORD-03 | Cập nhật đơn | Chỉ khi status ≤ 3 |
| SHP-ORD-04 | Hủy đơn | Ghi lý do |
| SHP-ORD-05 | Tính phí tự động | Lookup fee_rules (chỉ cho external) |
| SHP-ORD-06 | In nhãn | PDF |

#### SHP-TRK — Tracking & COD nội bộ

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-TRK-01 | Cập nhật trạng thái thủ công | NV cập nhật (cả external và internal) |
| SHP-TRK-02 | Đồng bộ carrier API | Webhook/polling (chỉ external) |
| SHP-TRK-03 | Xem lịch sử tracking | Timeline |
| SHP-TRK-04 | Cảnh báo trễ SLA | Quá SLA chưa giao thành công |
| SHP-TRK-05 | Xác nhận giao thành công (nội bộ) | NV cập nhật `status=5`; emit SHIPMENT_DELIVERED_INTERNAL → PRL đếm chuyến |
| SHP-TRK-06 | Thu COD nội bộ | NV nộp tiền mặt COD vào quỹ → emit COD_RECEIVED_INTERNAL → ACC |

#### SHP-RET — Hoàn hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-RET-01 | Tạo phiếu hoàn hàng | `shp_return_shipments` |
| SHP-RET-02 | Xác nhận nhận kho hoàn | `stock_receipt_id` → INV |
| SHP-RET-03 | Kích hoạt hoàn tiền | `SHIPMENT_RETURNED` → SAL |

#### SHP-REC — Đối soát phí

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-REC-01 | Tạo đối soát | `shp_reconciliations` (chỉ external carrier) |
| SHP-REC-02 | Import bảng kê | Upload CSV từ carrier |
| SHP-REC-03 | Đối chiếu tự động | Khớp `tracking_number` |
| SHP-REC-04 | Xử lý chênh lệch | Ghi nhận tranh chấp |
| SHP-REC-05 | Ghi nhận hóa đơn | `purchase_invoice_id` → PUR |

### Ràng buộc carrier_type (CHECK CONSTRAINT)

```
carrier_type = 'external':
  carrier_id IS NOT NULL AND delivery_staff_id IS NULL

carrier_type = 'internal':
  delivery_staff_id IS NOT NULL AND carrier_id IS NULL
  delivery_staff_id → sys_profiles.id (type_code=EMPLOYEE)  ← v1.1.5
```

---

<a name="module-aud"></a>
## MODULE AUD — NHẬT KÝ KIỂM TOÁN

> **Mục đích:** Ghi lại toàn bộ thay đổi dữ liệu quan trọng. Dùng **Staged Audit Pattern** để không làm thất bại giao dịch nghiệp vụ.

*(Không thay đổi từ v1.1.4)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| AUD-LOG-01 | Ghi audit tự động | Module ghi `aud_module_queue` trong TX |
| AUD-LOG-02 | Xử lý hàng đợi | Scheduler 5 phút → `aud_logs` |
| AUD-LOG-03 | Retry thất bại | Backoff: 2, 4, 8, 16, 32 phút |
| AUD-QRY-01 | Tìm kiếm nhật ký | Theo user/module/action/thời gian |
| AUD-QRY-02 | Xem chi tiết thay đổi | `aud_field_changes` — before/after |
| AUD-QRY-03 | Lịch sử đối tượng | Toàn bộ thay đổi của 1 record |
| AUD-QRY-04 | Xuất nhật ký | CSV/Excel |
| AUD-SCH-01 | Xem lịch sử scheduler | `aud_scheduler_runs` |

---

<a name="module-bus"></a>
## MODULE BUS — BUSINESS EVENT QUEUE

> **Mục đích:** Hàng đợi sự kiện đảm bảo giao tiếp **at-least-once** giữa các module. Từ v1.1.5: giao dịch nguyên tử per handler, non-stacking guarantee qua SKIP LOCKED, stale lock cleanup.

### Danh sách chức năng *(cập nhật v1.1.5)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| BUS-PUB-01 | Publish event | INSERT `bus_event_queue` trong TX nghiệp vụ |
| BUS-PUB-02 | Transactional guarantee | TX rollback → event không tồn tại |
| BUS-CON-01 | Dispatch đến handler | Scheduler 30 giây |
| BUS-CON-02 | Giao dịch nguyên tử per handler | Mỗi handler: BEGIN → xử lý → COMMIT/ROLLBACK *(v1.1.5)* |
| BUS-CON-03 | Non-stacking guarantee | SELECT FOR UPDATE SKIP LOCKED — 1 event chỉ có 1 worker *(v1.1.5)* |
| BUS-CON-04 | Đánh dấu hoàn thành | status = 'processed' |
| BUS-CON-05 | Retry thất bại | Exponential backoff, tối đa 10 lần → 'dead' |
| BUS-MON-01 | Giám sát queue | Dashboard pending/failed/dead |
| **BUS-CLN-01** | **Dọn dẹp stale lock** | Events kẹt ở status='processing' > 5 phút → reset về 'pending'; attempts KHÔNG tăng *(v1.1.5)* |

### Cơ chế scheduler v1.1.5

```
Mỗi 30 giây:
  1. Stale cleanup: UPDATE bus_event_queue SET status='pending',
     worker_id=NULL, processing_started_at=NULL
     WHERE status='processing' AND processing_started_at < NOW() - INTERVAL 5 MINUTE

  2. Pick batch: SELECT FOR UPDATE SKIP LOCKED (non-stacking guarantee)
     UPDATE SET status='processing', worker_id=hostname:PID, processing_started_at=NOW()

  3. Với mỗi event — handler riêng biệt:
     BEGIN TX (atomic)
       Check idempotency: bus_processed_events
       Execute handler logic
       INSERT bus_processed_events
     COMMIT TX

  4. UPDATE bus_event_queue SET status='processed' (thành công)
     hoặc SET status='pending/dead' + tăng attempts (thất bại)
```

### Danh sách sự kiện (v1.1.5)

| Event Code | Nguồn | Handlers | Ghi chú |
|-----------|-------|---------|---------|
| `SALE_CASH/BANK/CREDIT` | SAL | ACC | Bán hàng thương mại |
| `SALE_SERVICE_CASH/BANK/CREDIT` | SAL | ACC | Bán dịch vụ → TK 5113 |
| `SALE_COST_OF_GOODS` | SAL | INV, ACC | Giá vốn hàng bán |
| `SAL_RETURN_APPROVED` | SAL | NTF | Phiếu trả hàng đã duyệt → NTF gửi cho kế toán AR |
| `SAL_AR_ADJUSTED` | SAL | ACC | Điều chỉnh AR thủ công |
| `INVOICE_CANCELLED` | SAL | INV, ACC | Hủy hóa đơn |
| `PURCHASE_INVOICE_POSTED` | PUR | INV, ACC | Ghi sổ mua hàng |
| `PURCHASE_SHIPPING_INTO_STOCK_*` | PUR | ACC | Phí VC vào kho |
| `PURCHASE_SHIPPING_EXPENSE_*` | PUR | ACC | Phí VC vào chi phí |
| `STOCK_RECEIPT_CONFIRMED` | INV | ACC, PUR | Nhập kho xác nhận |
| `STOCK_ISSUE_CONFIRMED` | INV | ACC | Xuất kho xác nhận |
| `CASH_RECEIVED` / `CASH_RECEIVED_BANK` | FND | ACC | Thu tiền TM/NH |
| `CASH_PAID` / `CASH_PAID_BANK` | FND | ACC | Chi tiền TM/NH |
| `PAYROLL_POSTED` | PRL | ACC | Ghi sổ lương — tách dòng Dr 641 *(v1.1.5)* |
| `SALARY_PAYMENT_CASH/BANK` | FND | ACC | Chi lương thực tế |
| `SHIPMENT_RETURNED` | SHP | INV, SAL | Hoàn hàng |
| `SHIPMENT_DELIVERED_INTERNAL` | SHP | PRL | Giao thành công (nội bộ) → đếm chuyến cho PRL |
| `COD_RECEIVED_INTERNAL` | SHP | ACC | COD NV nội bộ nộp quỹ → Dr 111 Cr 131 |
| `USER_LOGIN` | USR | AUD | Đăng nhập |

---

<a name="module-ntf"></a>
## MODULE NTF — THÔNG BÁO

> **Mục đích:** Gửi thông báo config-driven đến người dùng khi các sự kiện nghiệp vụ xảy ra. Đa kênh: in-app, email, webhook.

*(Không thay đổi chức năng từ v1.1.4)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| NTF-CFG-01 | Tạo cấu hình thông báo | `ntf_configs`: event_type, template, channels |
| NTF-CFG-02 | Cập nhật cấu hình | Template, kênh, điều kiện |
| NTF-CFG-03 | Tắt/bật cấu hình | `is_active` flag |
| NTF-RCP-01 | Cấu hình người nhận | `ntf_recipient_rules`: role/group/user/dynamic |
| NTF-SND-01 | Gửi in-app | INSERT `ntf_notifications` |
| NTF-SND-02 | Gửi email | INSERT `ntf_delivery_logs` (channel=email) |
| NTF-SND-03 | Gửi webhook | INSERT `ntf_delivery_logs` (channel=webhook) |
| NTF-SND-04 | Retry gửi thất bại | Exponential backoff |

---

<a name="module-api"></a>
## MODULE API — TÍCH HỢP NGOÀI

> **Mục đích:** REST API, OAuth2, Webhooks và đồng bộ dữ liệu cho hệ thống bên ngoài.

*(Không thay đổi từ v1.1.4)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| API-CL-01~05 | Quản lý API client | Tạo, scope, whitelist IP, rate limit, vô hiệu hóa |
| API-AUTH-01~04 | Xác thực OAuth2 | Token, refresh, revoke, introspect |
| API-RSC-01~06 | REST Resources | products, customers, sales-orders, inventory, shipping |
| API-WH-01~04 | Webhooks | Đăng ký, push, lịch sử, retry |
| API-PB-01~02 | Bảng giá | CRUD + bulk update |
| API-SYNC-01~03 | Incremental sync | Delta sync, ID mapping, sync state |

---

## PHỤ LỤC A — BẢNG DỮ LIỆU (~115 bảng)

| Prefix | Module | Bảng | Thay đổi v1.1.5 |
|--------|--------|------|----------------|
| `sys_` | System | sys_branches, sys_profiles, sys_profile_types, sys_profile_groups, sys_profile_group_members, sys_banks, sys_bank_accounts, sys_payment_terms, sys_currencies, sys_document_sequences, sys_inventory_policy, **sys_file_storage_config** | **+1 bảng mới**; sys_branches bỏ parent_id |
| `usr_` | User | usr_users, usr_roles, usr_permissions, usr_user_org_roles, usr_user_branch_roles, usr_user_branch_memberships, usr_role_permissions, usr_user_sessions, usr_user_groups, usr_user_group_members, usr_user_group_roles, usr_user_custom_permissions | Không đổi cấu trúc |
| `acc_` | Accounting | acc_accounts, acc_journal_vouchers, acc_journal_entries, acc_general_ledger, acc_opening_balances, acc_event_mappings, acc_transaction_types, acc_transaction_type_accounts | Không đổi cấu trúc; description bắt buộc cho PAYROLL |
| `inv_` | Inventory | inv_product_categories, inv_products, inv_units_of_measure, inv_product_unit_conversions, inv_product_variants, inv_warehouses, inv_warehouse_inventory, inv_stock_receipts, inv_stock_receipt_lines, inv_stock_issues, inv_stock_issue_lines, inv_stock_transfers, inv_stock_transfer_lines, inv_price_lists, inv_price_list_items, inv_outsourcing_orders, inv_outsourcing_order_inputs, inv_outsourcing_order_outputs, **inv_product_images** | **+1 bảng mới** |
| `sal_` | Sales | sal_quotations, sal_quotation_lines, sal_sales_invoices, sal_sales_invoice_lines, sal_invoice_technical_staff, sal_sales_returns, sal_sales_return_lines, sal_customer_receivables, **sal_ar_adjustments**, sal_customer_receipts, sal_customer_receipt_allocations | **+1 bảng mới** |
| `pur_` | Purchase | pur_purchase_requests, pur_purchase_request_lines, pur_purchase_orders, pur_purchase_order_lines, pur_purchase_order_sources, pur_purchase_invoices, pur_purchase_invoice_lines, pur_purchase_returns, pur_purchase_return_lines, pur_supplier_payables, pur_supplier_payments, pur_supplier_payment_allocations | Thêm quantity_in_po; view pur_aggregated_request_items |
| `fnd_` | Fund | fnd_cash_receipts, fnd_cash_payments, fnd_fund_balances | Không đổi |
| `prl_` | Payroll | prl_employee_departments, prl_employee_positions, prl_employees, prl_salary_structures, prl_salary_structure_items, prl_salary_items, **prl_si_configs**, **prl_tax_brackets**, prl_attendance_sheets, prl_attendance_records, prl_payroll_runs, prl_payroll_records, prl_payroll_record_lines, prl_salary_advances, prl_employee_payables, prl_delivery_allowance_configs, prl_service_commission_configs | prl_si_configs và prl_tax_brackets có seed defaults |
| `shp_` | Shipping | shp_carriers, shp_carrier_fee_rules, shp_orders, shp_order_items, shp_tracking, shp_return_shipments, shp_costs, shp_reconciliations, shp_reconciliation_lines | delivery_staff_id → sys_profiles.id |
| `aud_` | Audit | aud_logs, aud_field_changes, aud_module_queue, aud_scheduler_runs | Không đổi |
| `bus_` | Bus | bus_event_queue, bus_processed_events | +processing_started_at, +worker_id; +2 indexes |
| `ntf_` | Notification | ntf_configs, ntf_recipient_rules, ntf_notifications, ntf_delivery_logs | Không đổi |
| `api_` | API | api_clients, api_tokens, api_webhook_subscriptions, api_webhook_delivery_logs, api_price_books, api_price_book_entries, api_sync_states, api_external_id_mappings | Không đổi |

---

## PHỤ LỤC B — LUỒNG NGHIỆP VỤ LIÊN MODULE (v1.1.5)

### B.1 Bán hàng thương mại → Kho → Kế toán

```
[SAL] Ghi sổ hóa đơn (sale_type='product')
  → emit SALE_CREDIT (hoặc CASH/BANK)
  → emit SALE_COST_OF_GOODS

[ACC] SALE_CREDIT → Journal Dr 131 / Cr 5111 / Cr 3331
[INV] SALE_COST_OF_GOODS → INSERT inv_stock_issues; UPDATE qty
[ACC] STOCK_ISSUE_CONFIRMED → Journal Dr 632 / Cr 156
```

### B.2 Bán hàng dịch vụ → Kế toán

```
[SAL] Tạo hóa đơn (sale_type='service')
  → Gắn KTV vào sal_invoice_technical_staff
  → Ghi sổ → emit SALE_SERVICE_CREDIT
  [KHÔNG emit SALE_COST_OF_GOODS]

[ACC] SALE_SERVICE_CREDIT → Journal Dr 131 / Cr 5113 / Cr 3331

[Cuối tháng] PRL tổng hợp service_commission
  → emit PAYROLL_POSTED → ACC: Journal Dr 641 (line riêng: 'Hoa hồng KTV dịch vụ') / Cr 334
```

### B.3 Trả hàng → Thông báo AR → Điều chỉnh thủ công (v1.1.5)

```
[SAL] SAL-RT-03: Duyệt phiếu trả hàng
  → emit SAL_RETURN_APPROVED

[NTF] SAL_RETURN_APPROVED → Tạo thông báo cho kế toán AR (role:ACCOUNTING)
  "Phiếu trả hàng {document_number} đã duyệt, cần điều chỉnh AR thủ công"

[Kế toán AR quyết định] SAL-AR-04: Tạo sal_ar_adjustments {
    receivable_id, adjustment_type='decrease',
    amount, reason='Trả hàng - phiếu RT-xxx',
    source_type='sal_sales_returns', source_id=return.id
  }
  → emit SAL_AR_ADJUSTED

[ACC] SAL_AR_ADJUSTED → Journal điều chỉnh AR (nếu cần)

Nguyên tắc: Phiếu trả hàng KHÔNG tự động ghi giảm AR.
```

### B.4 Giao vận nội bộ + COD (v1.1.5)

```
[SHP] Tạo đơn nội bộ (carrier_type='internal')
  delivery_staff_id = sys_profiles.id (type_code=EMPLOYEE)  ← v1.1.5

[NV] Giao thành công → SHP-TRK-05:
  → shp_orders.status = 5
  → emit SHIPMENT_DELIVERED_INTERNAL

[PRL] SHIPMENT_DELIVERED_INTERNAL:
  → Cộng vào delivery_order_count của NV (via sys_profiles)
  (Áp dụng khi tính lương cuối tháng)

[NV] Thu COD → SHP-TRK-06:
  → INSERT fnd_cash_receipts (cod_amount)
  → emit COD_RECEIVED_INTERNAL

[ACC] COD_RECEIVED_INTERNAL → Journal Dr 111 / Cr 131
```

### B.5 Tính lương NV giao vận (v1.1.5 — tỷ lệ từ config)

```
[Cuối tháng] PRL-PR-02:
  → Query shp_orders WHERE delivery_staff_id = emp.profile_id AND status=5
  → delivery_order_count = N chuyến
  → delivery_allowance = N × allowance_per_order (từ prl_delivery_allowance_configs)

PRL-PR-04: Tính lương
  → gross_salary += delivery_allowance

PRL-PR-08: Ghi sổ lương
  → emit PAYROLL_POSTED (payload gồm basic, delivery_allowance, service_commission, si_rates từ prl_si_configs)
  → ACC: INSERT Journal rows tách biệt per component
```

### B.6 PUR — Lập PO từ danh sách items yêu cầu (v1.1.5)

```
[NV] Tạo phiếu yêu cầu → PUR-REQ-03: Gửi QL

[QL] PUR-AGG-01: Xem danh sách phẳng các dòng items còn chờ PO
  → Query pur_purchase_request_lines JOIN pur_purchase_requests
  → Mỗi hàng: Tên SP | ĐVT | pending_qty | Số phiếu YC gốc | Ngày YC
  → Sắp xếp: ngày YC cũ nhất lên đầu

[QL] Tick chọn N dòng (thường cùng 1 NCC) → nhấn "Lập PO"
  → Mở form PO với N dòng điền sẵn; quản lý điều chỉnh SL, giá, chọn NCC,
    thiết lập vận chuyển; có thể thêm/bớt dòng

[QL] Xác nhận → BEGIN TX
  INSERT pur_purchase_orders (status=1)
  INSERT pur_purchase_order_lines (N dòng)
  INSERT pur_purchase_order_sources (liên kết request_line ↔ order_line)
  UPDATE pur_purchase_request_lines SET quantity_in_po += :ordered_qty
  Validate: ordered_qty ≤ pending_qty (check trong TX để tránh race condition)
COMMIT

→ Khi PO bị hủy: quantity_in_po -= qty (via pur_purchase_order_sources)
```

### B.7 Lương — PAYROLL_POSTED tách dòng Dr 641 (v1.1.5)

```
[PRL] Ghi sổ lương → emit PAYROLL_POSTED {
  run_id, branch_id,
  basic_salary_sales, delivery_allowance, service_commission,
  basic_salary_admin, basic_salary_labor, delivery_allowance_6422,
  si_employer (từ prl_si_configs), total_net, si_employee, tncn
}

[ACC] PAYROLL_POSTED handler:
  BEGIN TX
    Check idempotency (source_type=5, source_id=run_id)
    INSERT acc_journal_entries:
      Dr 641 'Lương cơ bản NVBH/NVKT'    = basic_salary_sales
      Dr 641 'Phụ cấp giao vận'           = delivery_allowance  ← TÁCH
      Dr 641 'Hoa hồng KTV dịch vụ'       = service_commission  ← TÁCH
      Dr 641 'BHXH phần công ty'           = si_employer
      Dr 642 'Lương NVHC/Quản lý'         = basic_salary_admin
      Dr 622 'Lương CN trực tiếp'         = basic_salary_labor
      Dr 6422 'Phụ cấp giao vận NV nội bộ'= delivery_allowance_6422
      Cr 334 = total_net + si_employee + tncn
      Cr 3383 = si_employer + si_employee
      Cr 3335 = tncn
    ASSERT SUM(Dr) = SUM(Cr)
  COMMIT TX
```

---

## PHỤ LỤC C — RÀNG BUỘC DỮ LIỆU (v1.1.5)

### C.1 Ràng buộc kế toán (kiểm tra định kỳ)

| Ràng buộc | Nguồn | TK GL |
|-----------|-------|-------|
| Quỹ TM = TK 111 | fnd_fund_balances (cash) | 111 |
| Quỹ NH = TK 112 | fnd_fund_balances (bank) | 112 |
| Công nợ KH = TK 131 | sal_customer_receivables | 131 |
| Công nợ NCC = TK 331 | pur_supplier_payables | 331 |
| Lương NV = TK 334 | prl_employee_payables | 334 |
| Tồn kho = TK 156 | inv_warehouse_inventory | 156 |
| DT dịch vụ = TK 5113 | sal_sales_invoices (service, posted) | 5113 |
| Dr 641 delivery_allow = PRL delivery_allowance | acc_journal_entries (description='Phụ cấp giao vận') | 641 |

### C.2 Ràng buộc tại DB (CHECK CONSTRAINTS) — v1.1.5

```sql
-- shp_orders (v1.1.5: delivery_staff_id → sys_profiles)
CHECK (
  (carrier_type = 'external' AND carrier_id IS NOT NULL AND delivery_staff_id IS NULL) OR
  (carrier_type = 'internal' AND delivery_staff_id IS NOT NULL AND carrier_id IS NULL)
)
-- delivery_staff_id là FK → sys_profiles.id (không phải usr_users.id)

-- sal_sales_invoices
CHECK (sale_type IN ('product','service'))
CHECK ((sale_type = 'product' AND warehouse_id IS NOT NULL) OR sale_type = 'service')

-- sal_ar_adjustments (MỚI v1.1.5)
CHECK (amount > 0)
CHECK (adjustment_type IN ('increase','decrease'))

-- acc_journal_entries
CHECK (amount > 0)
CHECK ((debit_account IS NOT NULL AND credit_account IS NULL) OR
       (debit_account IS NULL AND credit_account IS NOT NULL) OR
       (debit_account IS NOT NULL AND credit_account IS NOT NULL))

-- bus_event_queue (v1.1.5: stale lock invariant)
-- processing_started_at IS NOT NULL ↔ status = 'processing'
-- (enforced by application, not DB CHECK)

-- pur_purchase_request_lines (v1.1.5)
CHECK (quantity_in_po >= 0)
CHECK (quantity_in_po <= quantity_requested)
```

---

## PHỤ LỤC D — SEED DATA & KHỞI TẠO HỆ THỐNG (v1.1.5)

### D.1 Thứ tự tạo bảng (dependency order)

```
1. sys_branches (phẳng, không có parent_id), sys_currencies, sys_payment_terms, sys_banks
2. sys_profiles, sys_profile_types, sys_profile_groups, sys_bank_accounts
3. sys_inventory_policy, sys_file_storage_config  ← v1.1.5
4. usr_users, usr_roles, usr_permissions, usr_role_permissions, usr_user_groups
5. usr_user_org_roles, usr_user_branch_roles, usr_user_custom_permissions
6. acc_accounts (bao gồm TK 5113), acc_event_mappings, acc_transaction_types
7. inv_product_categories, inv_products, inv_units_of_measure, inv_warehouses
8. inv_product_images  ← v1.1.5
9. prl_employee_departments, prl_employee_positions, prl_employees
10. prl_si_configs (seed mặc định), prl_tax_brackets (seed 7 bậc)  ← v1.1.5
11. prl_delivery_allowance_configs, prl_service_commission_configs
12. shp_carriers, shp_carrier_fee_rules
13. ntf_configs, ntf_recipient_rules
14. api_clients
```

### D.2 Seed prl_si_configs (v1.1.5)

```sql
INSERT INTO prl_si_configs (id, rate_employee, rate_employer, effective_from, branch_id, created_by)
VALUES (UUID(), 0.105, 0.215, '2026-01-01', '<branch_id>', '<admin_id>');
-- rate_employee = 10.5%, rate_employer = 21.5%
```

### D.3 Seed prl_tax_brackets (v1.1.5)

```sql
INSERT INTO prl_tax_brackets (id, bracket_order, income_from, income_to, tax_rate, effective_from, created_by) VALUES
(UUID(), 1,        0,  5000000, 0.05, '2026-01-01', '<admin_id>'),
(UUID(), 2,  5000001, 10000000, 0.10, '2026-01-01', '<admin_id>'),
(UUID(), 3, 10000001, 18000000, 0.15, '2026-01-01', '<admin_id>'),
(UUID(), 4, 18000001, 32000000, 0.20, '2026-01-01', '<admin_id>'),
(UUID(), 5, 32000001, 52000000, 0.25, '2026-01-01', '<admin_id>'),
(UUID(), 6, 52000001, 80000000, 0.30, '2026-01-01', '<admin_id>'),
(UUID(), 7, 80000001,      NULL, 0.35, '2026-01-01', '<admin_id>');
```

### D.4 Biểu thuế TNCN — 7 bậc lũy tiến

| Bậc | Thu nhập từ | Thu nhập đến | Thuế suất |
|-----|------------|-------------|----------|
| 1 | 0 | 5.000.000 | 5% |
| 2 | 5.000.001 | 10.000.000 | 10% |
| 3 | 10.000.001 | 18.000.000 | 15% |
| 4 | 18.000.001 | 32.000.000 | 20% |
| 5 | 32.000.001 | 52.000.000 | 25% |
| 6 | 52.000.001 | 80.000.000 | 30% |
| 7 | 80.000.001 | Không giới hạn | 35% |

### D.5 Seed NTF mặc định cho v1.1.5

```sql
-- Phiếu trả hàng cần điều chỉnh AR
INSERT INTO ntf_configs (id, event_type, name, title_template, body_template, channels, scope, created_by) VALUES
(UUID(), 'SAL_RETURN_APPROVED',
 'Phiếu trả hàng cần điều chỉnh AR',
 'Phiếu trả {document_number} đã duyệt — kiểm tra AR',
 'Phiếu trả hàng {document_number} của KH {customer_name} đã được duyệt. Vui lòng xem xét điều chỉnh công nợ AR nếu cần.',
 '["in_app"]', 'branch', '<admin_id>');

INSERT INTO ntf_recipient_rules (id, config_id, recipient_type, recipient_value, branch_scope) VALUES
(UUID(), (SELECT id FROM ntf_configs WHERE event_type='SAL_RETURN_APPROVED' LIMIT 1),
 'role', 'ACCOUNTING', 'event_branch');
```
