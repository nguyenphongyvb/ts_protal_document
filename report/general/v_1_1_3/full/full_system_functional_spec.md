# TS PORTAL — ĐẶC TẢ CHỨC NĂNG TOÀN HỆ THỐNG (v1.1.3)
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026 | **Chuẩn kế toán:** TT200/2014
**Thay đổi từ v1.1.2:** Phân loại bán hàng dịch vụ (TK 5113); phí vận chuyển mua hàng (2 phương án hạch toán); giao vận nội bộ + COD nội bộ; phụ cấp giao vận và hoa hồng kỹ thuật viên dịch vụ

---

## MỤC LỤC

| # | Module | Mã | Tổng chức năng |
|---|--------|-----|:--------------:|
| 1 | [SYS — Dữ liệu dùng chung](#module-sys) | `sys_` | 18 |
| 2 | [USR — Người dùng & Phân quyền](#module-usr) | `usr_` | 24 |
| 3 | [ACC — Kế toán](#module-acc) | `acc_` | 20 |
| 4 | [INV — Kho hàng](#module-inv) | `inv_` | 24 |
| 5 | [SAL — Bán hàng](#module-sal) | `sal_` | 27 |
| 6 | [PUR — Mua hàng](#module-pur) | `pur_` | 29 |
| 7 | [FND — Quỹ tiền mặt & Ngân hàng](#module-fnd) | `fnd_` | 11 |
| 8 | [PRL — Lương & Nhân sự](#module-prl) | `prl_` | 28 |
| 9 | [SHP — Vận chuyển](#module-shp) | `shp_` | 22 |
| 10 | [AUD — Nhật ký kiểm toán](#module-aud) | `aud_` | 8 |
| 11 | [BUS — Business Event Queue](#module-bus) | `bus_` | 6 |
| 12 | [NTF — Thông báo](#module-ntf) | `ntf_` | 8 |
| 13 | [API — Tích hợp ngoài](#module-api) | `api_` | 22 |
| | **TỔNG** | | **~247** |

---

## GIẢI THÍCH THUẬT NGỮ

### Thuật ngữ nghiệp vụ chung

| Thuật ngữ | Viết tắt | Giải thích |
|-----------|----------|-----------|
| **Khách hàng** | KH | Tổ chức hoặc cá nhân mua hàng/dịch vụ. Trong DB: `sys_profiles` với `type_code=CUSTOMER` |
| **Nhà cung cấp** | NCC | Tổ chức hoặc cá nhân bán hàng cho doanh nghiệp. Trong DB: `sys_profiles` với `type_code=SUPPLIER` |
| **Nhân viên** | NV | Người lao động thuộc doanh nghiệp. Trong DB: `sys_profiles` với `type_code=EMPLOYEE` |
| **Nhà vận chuyển** | VC / Carrier | Đơn vị vận chuyển bên ngoài (GHTK, GHN...). Trong DB: `shp_carriers` |
| **Kỹ thuật viên** | KTV | Nhân viên thực hiện dịch vụ kỹ thuật tại chỗ cho khách hàng |
| **Chi nhánh** | CN | Đơn vị kinh doanh có địa điểm riêng. Mọi giao dịch đều thuộc một chi nhánh |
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

### Thuật ngữ phân loại bán hàng (MỚI từ v1.1.3)

| Thuật ngữ | Giá trị DB | Giải thích |
|-----------|-----------|-----------|
| **Bán hàng thương mại** | `sale_type = 'product'` | Bán hàng hóa vật lý, có xuất kho, hạch toán vào TK 5111 |
| **Bán hàng dịch vụ** | `sale_type = 'service'` | Cung cấp dịch vụ, không xuất kho, hạch toán vào TK 5113 |
| **Giao hàng tận nơi** | `delivery_type = 'delivery'` | Hàng được chuyển đến địa chỉ khách hàng qua SHP |
| **Bán tại chỗ** | `delivery_type = 'at_place'` | Khách hàng nhận hàng trực tiếp tại cửa hàng/chi nhánh |
| **Kỹ thuật viên chính** | `role = 'main'` | KTV thực hiện phần chính của dịch vụ, nhận tỷ lệ hoa hồng cao hơn |
| **Kỹ thuật viên hỗ trợ** | `role = 'support'` | KTV hỗ trợ, nhận tỷ lệ hoa hồng thấp hơn |
| **Phân bổ doanh thu** | `revenue_share` | Phần doanh thu dịch vụ được tính cho từng KTV để tính hoa hồng |

### Thuật ngữ vận chuyển & mua hàng (MỚI từ v1.1.3)

| Thuật ngữ | Giá trị DB | Giải thích |
|-----------|-----------|-----------|
| **Vận chuyển bên ngoài** | `carrier_type = 'external'` | Đơn giao hàng do đơn vị vận chuyển (GHTK, GHN...) thực hiện |
| **Giao vận nội bộ** | `carrier_type = 'internal'` | Đơn giao hàng do nhân viên giao vận nội bộ của doanh nghiệp thực hiện |
| **Nhân viên giao vận** | `delivery_staff_id` | Nhân viên nội bộ được giao thực hiện giao hàng (liên kết `usr_users`) |
| **Không có vận chuyển** | `shipping_type = 'none'` | Đơn mua hàng không phát sinh phí vận chuyển |
| **VC vào giá nhập kho** | `shipping_cost_method = 'into_stock'` | Phí VC mua hàng được cộng vào giá nhập kho hàng hóa — Dr 156 |
| **VC vào chi phí** | `shipping_cost_method = 'expense'` | Phí VC mua hàng được ghi vào chi phí phân phối — Dr 6411 |
| **Phụ cấp giao vận** | `delivery_allowance` | Khoản thưởng thêm cho NV giao vận nội bộ, tính theo số chuyến giao thành công |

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
| **3383** | BHXH phải nộp | Nợ phải trả | Tổng BHXH NV + CT phải nộp cho cơ quan BHXH |
| **511** | Doanh thu bán hàng | Thu nhập | TK tổng hợp |
| **5111** | Doanh thu bán hàng hóa | Thu nhập | Doanh thu từ bán hàng thương mại |
| **5113** | Doanh thu cung cấp dịch vụ | Thu nhập | **MỚI v1.1.3** — Doanh thu từ bán dịch vụ |
| **632** | Giá vốn hàng bán | Chi phí | Phát sinh khi xuất kho bán |
| **641** | Chi phí bán hàng | Chi phí | Lương NVBH, hoa hồng KT dịch vụ |
| **6411** | Chi phí phân phối | Chi phí | Phí vận chuyển mua hàng (khi vào chi phí) |
| **6422** | Phụ cấp giao vận | Chi phí | **MỚI v1.1.3** — Phụ cấp NV giao hàng nội bộ |
| **711** | Thu nhập khác | Thu nhập | Phát sinh khi điều chỉnh tăng kho |
| **911** | Xác định kết quả kinh doanh | — | TK kết chuyển cuối kỳ |

### Thuật ngữ kỹ thuật hệ thống

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Event-driven** | Kiến trúc giao tiếp qua sự kiện: module A chỉ INSERT event vào `bus_event_queue`, không gọi trực tiếp module B |
| **At-least-once delivery** | Đảm bảo mỗi event được xử lý ít nhất 1 lần — handler phải idempotent để không tạo dữ liệu trùng |
| **Idempotency** | Tính chất: xử lý cùng 1 event nhiều lần cho cùng kết quả như xử lý 1 lần. Thực hiện qua `bus_processed_events` UNIQUE |
| **Dead Letter Queue** | Hàng đợi chứa event thất bại sau N lần retry — cần xử lý thủ công bởi admin |
| **Staged Audit** | Pattern ghi audit 2 bước: ghi `aud_module_queue` trong TX nghiệp vụ → scheduler async ghi `aud_logs` |
| **Profile-centric** | Mọi đối tác (KH/NCC/NV/VC) đều là `sys_profiles` với `type_code` tương ứng — dùng chung 1 bảng |
| **Soft delete** | Không xóa vật lý, dùng `is_active=0` + `deleted_at` để giữ lịch sử và hỗ trợ delta sync |
| **CHECK CONSTRAINT** | Ràng buộc DB đảm bảo tính toàn vẹn dữ liệu ở tầng thấp nhất (VD: carrier_type='internal' → delivery_staff_id NOT NULL) |
| **BHXH** | Bảo hiểm xã hội — NV đóng 10.5%, DN đóng 21.5% trên lương đóng BHXH |
| **TNCN** | Thuế thu nhập cá nhân — khấu trừ tại nguồn theo biểu thuế lũy tiến 7 bậc (5%→35%) |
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
│            MySQL 8.0 │ 110 bảng │ 13 prefix groups               │
└──────────────────────────────────────────────────────────────────┘
```

### Nguyên tắc cốt lõi

1. **Profile-centric**: Mọi đối tác (KH/NCC/NV/VC) đều là `sys_profiles` + `sys_profile_types`
2. **Event-driven**: Module giao tiếp qua `bus_event_queue` — decoupled, async, at-least-once
3. **Staged Audit**: Ghi `aud_module_queue` trong TX → scheduler async → `aud_logs`
4. **Multi-branch**: Mọi bảng giao dịch đều có `branch_id`
5. **Accounting TT200**: Sổ cái kép, tự động sinh từ sự kiện qua `acc_event_mappings`
6. **Soft delete**: `is_active=0` + `deleted_at` cho API delta sync
7. **Config-driven notifications**: NTF nhận sự kiện BUS → gửi thông báo đa kênh theo cấu hình
8. **Sale type routing** *(v1.1.3)*: `sale_type` quyết định event code và TK kế toán — `product` → 5111, `service` → 5113

---

<a name="module-sys"></a>
## MODULE SYS — DỮ LIỆU DÙNG CHUNG

> **Mục đích:** Quản lý dữ liệu nền tảng toàn hệ thống: chi nhánh, kho, hồ sơ đối tượng đa loại, ngân hàng, điều khoản, tiền tệ, chuỗi số chứng từ, chính sách tồn kho.

### Danh sách chức năng

#### SYS-BR — Quản lý chi nhánh & Kho

| Mã | Chức năng | Mô tả | Bảng |
|----|-----------|-------|------|
| SYS-BR-01 | Tạo chi nhánh | Trụ sở, chi nhánh, kho | `sys_branches` |
| SYS-BR-02 | Cập nhật chi nhánh | Thông tin, địa chỉ, MST | `sys_branches` |
| SYS-BR-03 | Vô hiệu hóa chi nhánh | Kiểm tra không còn GD đang mở | `sys_branches` |
| SYS-BR-04 | Phân cấp chi nhánh | Chi nhánh con của chi nhánh cha | `sys_branches.parent_id` |
| SYS-WH-01 | Quản lý kho | Kho thuộc một chi nhánh duy nhất | `inv_warehouses` |
| SYS-IP-01 | Cấu hình chính sách tồn kho | Cho phép tồn kho âm per branch | `sys_inventory_policy` |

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

---

<a name="module-usr"></a>
## MODULE USR — NGƯỜI DÙNG & PHÂN QUYỀN

> **Mục đích:** Quản lý tài khoản, vai trò, nhóm người dùng, phân quyền 3 cấp và xác thực. Mỗi user bắt buộc liên kết với `sys_profiles`.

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
| USR-R-01 | Tạo vai trò | Role với danh sách quyền |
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
| USR-CP-01 | Cấp quyền đặc biệt | `usr_user_custom_permissions` (grant/deny) |
| USR-CP-02 | Thu hồi quyền đặc biệt | Xóa bản ghi custom permission |
| USR-CP-03 | Quyền tạm thời | Có `expires_at` |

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

### Mô hình phân quyền 3 cấp

```
effective_permissions = (org_roles + branch_roles + group_roles + custom_grant) MINUS custom_deny
```

---

<a name="module-acc"></a>
## MODULE ACC — KẾ TOÁN

> **Mục đích:** Kế toán kép theo TT200/2014. Bút toán được sinh tự động từ sự kiện nghiệp vụ qua `acc_event_mappings`. Từ v1.1.3: phân biệt TK 5111 (hàng hóa) và TK 5113 (dịch vụ).

### Danh sách chức năng

#### ACC-COA — Hệ thống tài khoản

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-COA-01 | Quản lý tài khoản | CRUD `acc_accounts` — 4 cấp, TK cấp 4 tùy chỉnh; bổ sung TK 5113 |
| ACC-COA-02 | Nhập số dư đầu kỳ | `acc_opening_balances` |
| ACC-COA-03 | Xem số dư | Đầu kỳ + phát sinh + cuối kỳ |
| ACC-COA-04 | Tạo TK cấp 4 tùy chỉnh | `is_customizable=1`, `account_level=4` |

#### ACC-JV — Bút toán

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-JV-01 | Tạo bút toán thủ công | `acc_journal_vouchers` + `acc_journal_entries` |
| ACC-JV-02 | Ghi sổ bút toán | Kiểm tra Dr=Cr, cập nhật GL |
| ACC-JV-03 | Hủy bút toán | Tạo bút toán đảo |
| ACC-JV-04 | Xem lịch sử | Theo TK / kỳ / nguồn |
| ACC-TT-01 | Loại giao dịch thủ công | `acc_transaction_types` + template TK |
| ACC-TT-02 | Tạo bút toán từ loại | Điền sẵn TK Nợ/Có theo template |

#### ACC-GL — Sổ cái & Báo cáo

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-GL-01 | Xem sổ cái | `acc_general_ledger` theo TK + kỳ |
| ACC-GL-02 | Cân đối kế toán | Tổng hợp số dư tất cả TK |
| ACC-GL-03 | Đối chiếu GL | So sánh phân hệ AR/AP/kho với GL; thêm TK 5113 ↔ SAL |
| ACC-EM-01 | Quản lý ánh xạ sự kiện | CRUD `acc_event_mappings` (theo event + payment_method) |
| ACC-RPT-01 | Bảng cân đối kế toán | Tài sản / Nguồn vốn |
| ACC-RPT-02 | Báo cáo KQKD | Doanh thu (5111+5113) / Chi phí / Lợi nhuận |
| ACC-RPT-03 | Lưu chuyển tiền tệ | Dòng tiền hoạt động/đầu tư/tài chính |
| ACC-RPT-04 | Bảng cân đối phát sinh | Tổng Nợ/Có theo TK |
| ACC-RPT-05 | Nhật ký chứng từ | Theo ngày |
| ACC-RPT-06 | Đối chiếu doanh thu TM vs DV | So sánh TK 5111 và 5113 theo kỳ |

### Ánh xạ sự kiện → bút toán (v1.1.3)

| Event Code | Payment | Nợ (Dr) | Có (Cr) | Ghi chú |
|-----------|---------|---------|---------|---------|
| `SALE_CASH` | cash | 111 | 5111 | Bán hàng TM |
| `SALE_BANK` | bank | 112 | 5111 | Bán hàng CK |
| `SALE_CREDIT` | credit | 131 | 5111 | Bán hàng nợ |
| `SALE_COST_OF_GOODS` | — | 632 | 156 | Giá vốn |
| `SALE_SERVICE_CASH` | cash | 111 | **5113** | **MỚI** Dịch vụ TM |
| `SALE_SERVICE_BANK` | bank | 112 | **5113** | **MỚI** Dịch vụ CK |
| `SALE_SERVICE_CREDIT` | credit | 131 | **5113** | **MỚI** Dịch vụ nợ |
| `PURCHASE_INVOICE_POSTED` | credit | 156, 1331 | 331 | Mua hàng nợ |
| `PURCHASE_SHIPPING_INTO_STOCK_*` | * | **156** | 331/111/112 | **MỚI** Phí VC vào kho |
| `PURCHASE_SHIPPING_EXPENSE_*` | * | **6411** | 331/111/112 | **MỚI** Phí VC vào CP |
| `COD_RECEIVED_INTERNAL` | — | **111** | **131** | **MỚI** COD nội bộ |
| `PAYROLL_POSTED` | — | 641, 6422 | 334, 3383, 3335 | Lương |
| `PAYROLL_DELIVERY_ALLOW` | — | **6422** | 334 | **MỚI** Phụ cấp giao vận |
| `PAYROLL_SERVICE_COMM` | — | **641** | 334 | **MỚI** Hoa hồng KT DV |
| `STOCK_ISSUE_CONFIRMED` | — | 632 | 156 | Giá vốn |
| `CASH_RECEIVED` | — | 111/112 | 131 | Thu tiền KH |
| `SUPPLIER_PAID` | — | 331 | 111/112 | Trả NCC |

---

<a name="module-inv"></a>
## MODULE INV — KHO HÀNG

> **Mục đích:** Quản lý danh mục sản phẩm, tồn kho thực tế, nhập-xuất-chuyển kho. Tính giá theo phương pháp **bình quân gia quyền liên hoàn**. Lưu ý: hóa đơn `sale_type='service'` không phát sinh xuất kho.

*(Không thay đổi chức năng từ v1.1.2)*

### Danh sách chức năng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-P-01 | Danh mục sản phẩm | CRUD `inv_product_categories` |
| INV-P-02 | Quản lý sản phẩm | CRUD `inv_products` |
| INV-P-03 | Đơn vị tính | CRUD + hệ số quy đổi |
| INV-P-04 | Biến thể sản phẩm | Màu/kích cỡ |
| INV-P-05 | Import sản phẩm | Hàng loạt từ Excel |
| INV-P-06 | Bảng giá | CRUD; target_type: nhóm KH / nhóm NV / chi nhánh |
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
| INV-RPT-03 | Báo cáo chuyển kho | Thống kê theo kỳ |
| INV-OUT-01 | Quản lý gia công | `inv_outsourcing_orders` — chuyển đổi vật liệu |

---

<a name="module-sal"></a>
## MODULE SAL — BÁN HÀNG

> **Mục đích:** Chu trình bán hàng đầy đủ: báo giá → hóa đơn → giao hàng → thu tiền → trả hàng. Từ v1.1.3 phân biệt **bán hàng thương mại** (`sale_type='product'`) và **bán hàng dịch vụ** (`sale_type='service'`). Hóa đơn dịch vụ gắn KTV và không xuất kho.

### Danh sách chức năng

#### SAL-QT — Báo giá

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-QT-01 | Tạo báo giá | `sal_quotations` + lines |
| SAL-QT-02 | Cập nhật báo giá | Chỉ khi status=Nháp |
| SAL-QT-03 | Xác nhận báo giá | Đặt trước hàng (`quantity_reserved += qty`) |
| SAL-QT-04 | Hủy báo giá | Giải phóng reservation |
| SAL-QT-05 | Chuyển sang hóa đơn | Tạo invoice từ báo giá |

#### SAL-INV — Hóa đơn bán hàng *(cập nhật v1.1.3)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-INV-01 | Tạo hóa đơn thương mại | `sal_sales_invoices` (`sale_type='product'`) |
| SAL-INV-02 | **Tạo hóa đơn dịch vụ** | `sale_type='service'`; chọn KTV chính + KTV hỗ trợ |
| SAL-INV-03 | **Gắn kỹ thuật viên** | `sal_invoice_technical_staff`; role main/support + commission_rate |
| SAL-INV-04 | Cập nhật hóa đơn | Chỉ khi chưa ghi sổ |
| SAL-INV-05 | Ghi sổ hóa đơn | Route theo `sale_type`: emit đúng event |
| SAL-INV-06 | Ghi sổ TM tự động | Nếu TM: xuất kho + phiếu thu trong 1 TX (chỉ áp dụng hàng hóa) |
| SAL-INV-07 | Hủy hóa đơn | Rollback kho (hàng hóa) / đảo bút toán (dịch vụ) |
| SAL-INV-08 | In hóa đơn | Xuất PDF |

#### SAL-CR — Thu tiền

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-CR-01 | Tạo phiếu thu | `sal_customer_receipts` |
| SAL-CR-02 | Phân bổ công nợ | Allocations theo hóa đơn (FIFO) |
| SAL-CR-03 | Liên kết quỹ | `cash_receipt_id` → `fnd_cash_receipts` |
| SAL-CR-04 | Hủy phiếu thu | Hoàn công nợ + hủy journal |

#### SAL-RT — Trả hàng & Công nợ

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-RT-01 | Tạo phiếu trả hàng | `sal_sales_returns` + lines |
| SAL-RT-02 | Xác nhận nhập kho hoàn | Chỉ khi hàng hóa — `stock_receipt_id` → INV |
| SAL-RT-03 | Hoàn tiền dịch vụ | Phiếu chi / giảm công nợ (không nhập kho) |
| SAL-AR-01 | Xem công nợ phải thu | Danh sách + tổng theo KH |
| SAL-AR-02 | Xuất sao kê công nợ | Excel/PDF |

#### SAL-RPT — Báo cáo *(cập nhật v1.1.3)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-RPT-01 | Doanh thu theo kỳ | Tháng/quý/năm |
| SAL-RPT-02 | Top khách hàng | Xếp hạng theo doanh số |
| SAL-RPT-03 | Doanh thu theo sản phẩm | Số lượng + giá trị (hàng hóa) |
| SAL-RPT-04 | Doanh thu theo nhân viên bán hàng | Xếp hạng `sales_staff_id` |
| SAL-RPT-05 | Trả hàng theo kỳ | Tách riêng khỏi công nợ |
| SAL-RPT-06 | **Doanh thu dịch vụ theo KTV** | Phân tích `sal_invoice_technical_staff` theo tháng |

### Quy tắc phân loại hóa đơn

```
sale_type = 'product':
  - Bắt buộc warehouse_id
  - Ghi sổ → emit SALE_CASH/BANK/CREDIT → ACC (Dr TK tiền / Cr 5111)
  - Đồng thời emit SALE_COST_OF_GOODS → INV + ACC (Dr 632 / Cr 156)

sale_type = 'service':
  - warehouse_id = NULL (không xuất kho)
  - Bắt buộc có ít nhất 1 KTV trong sal_invoice_technical_staff
  - Ghi sổ → emit SALE_SERVICE_CASH/BANK/CREDIT → ACC (Dr TK tiền / Cr 5113)
  - KHÔNG emit SALE_COST_OF_GOODS
```

---

<a name="module-pur"></a>
## MODULE PUR — MUA HÀNG

> **Mục đích:** Chu trình mua hàng: nhân viên đề xuất → quản lý lập PO → nhận hóa đơn → nhập kho → thanh toán → trả hàng. Từ v1.1.3 bổ sung khai báo **phí vận chuyển mua hàng** với 2 phương án hạch toán.

### Danh sách chức năng

#### PUR-REQ — Phiếu đề xuất nhập

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-REQ-01 | Tạo phiếu đề xuất nhập | `pur_purchase_requests` + lines |
| PUR-REQ-02 | Cập nhật yêu cầu | Sửa khi còn Nháp |
| PUR-REQ-03 | Gửi yêu cầu cho quản lý | status → 2 (Đã gửi QL) |
| PUR-REQ-04 | Hủy yêu cầu | Khi không còn cần mua |
| PUR-REQ-05 | Xem trạng thái yêu cầu | NV xem phiếu của mình |

#### PUR-AGG — Tổng hợp yêu cầu

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-AGG-01 | Xem danh sách phiếu yêu cầu | Mỗi dòng là một phiếu; QL thấy toàn bộ NV |
| PUR-AGG-02 | Xem chi tiết phiếu | Click vào phiếu → xem từng dòng sản phẩm |
| PUR-AGG-03 | Lọc / tìm kiếm phiếu | Theo NV, trạng thái, ngày, sản phẩm |
| PUR-AGG-04 | Tạo PO từ danh sách yêu cầu | Chọn phiếu/dòng → Click "Lập PO" |

#### PUR-PO — Đơn đặt hàng *(cập nhật v1.1.3)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-PO-01 | Xem PO | Danh sách + chi tiết PO |
| PUR-PO-02 | Chỉnh sửa PO | Thêm/xóa/sửa SL, giá |
| PUR-PO-03 | **Chọn phương thức vận chuyển** | Chọn `shipping_type`: none/internal/external + `shipping_fee` |
| PUR-PO-04 | Tạo PO trực tiếp | Không qua yêu cầu |
| PUR-PO-05 | Gửi PO cho NCC | status → Đã gửi; print/export |
| PUR-PO-06 | Hủy PO | Hoàn trạng thái dòng yêu cầu |
| PUR-PO-07 | Chuyển PO → Hóa đơn mua | Tạo `pur_purchase_invoices` |

#### PUR-INV — Hóa đơn mua *(cập nhật v1.1.3)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-INV-01 | Tạo hóa đơn | `pur_purchase_invoices` + lines |
| PUR-INV-02 | **Khai báo phương án hạch toán phí VC** | `shipping_cost_method`: into_stock / expense |
| PUR-INV-03 | Ghi sổ hóa đơn | Nhập kho + hạch toán; emit thêm PURCHASE_SHIPPING_* nếu có phí VC |
| PUR-INV-04 | Ghi sổ TM tự động | Nếu TM: nhập kho + phiếu chi trong 1 TX |
| PUR-INV-05 | Hủy hóa đơn | Reversal kho + đảo bút toán (kể cả đảo phí VC) |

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

#### PUR-AP — Công nợ phải trả

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-AP-01 | Xem công nợ | Danh sách + tổng theo NCC |
| PUR-AP-02 | Xuất sao kê công nợ | Excel/PDF |

#### PUR-RPT — Báo cáo *(mới v1.1.3)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-RPT-01 | Mua hàng theo kỳ | Tổng giá trị mua theo tháng/quý |
| PUR-RPT-02 | **Thống kê theo phương thức vận chuyển** | Phân tích `shipping_type`, tổng `shipping_fee` theo kỳ |

### Phương án hạch toán phí VC mua hàng

```
shipping_cost_method = 'into_stock':
  → emit PURCHASE_SHIPPING_INTO_STOCK_{CREDIT/CASH/BANK}
  → ACC: Dr 156, Cr 331/111/112
  → Phí VC cộng vào giá trị nhập kho; ảnh hưởng avg_cost

shipping_cost_method = 'expense':
  → emit PURCHASE_SHIPPING_EXPENSE_{CREDIT/CASH/BANK}
  → ACC: Dr 6411, Cr 331/111/112
  → Phí VC ghi vào chi phí phân phối; không ảnh hưởng giá kho
```

---

<a name="module-fnd"></a>
## MODULE FND — QUỸ TIỀN MẶT & NGÂN HÀNG

> **Mục đích:** Quản lý két tiền và tài khoản ngân hàng. Mọi thu/chi tiền thực tế đều qua FND. Từ v1.1.3 nhận thêm phiếu thu COD nội bộ từ SHP.

*(Không thay đổi chức năng từ v1.1.2)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| FND-CR-01 | Tạo phiếu thu | `fnd_cash_receipts` (cash/bank) |
| FND-CR-02 | Ghi sổ phiếu thu | Cập nhật `fund_balances`, journal |
| FND-CR-03 | Hủy phiếu thu | Đảo journal |
| FND-CR-04 | Tự động từ SAL | Khi SAL thu tiền (`cash_receipt_id`) |
| FND-CR-05 | **Tự động từ SHP (COD nội bộ)** | Khi NV nộp tiền COD — `cod_receipt_id` |
| FND-CP-01 | Tạo phiếu chi | `fnd_cash_payments` (cash/bank) |
| FND-CP-02 | Ghi sổ phiếu chi | Kiểm tra số dư đủ |
| FND-CP-03 | Hủy phiếu chi | Đảo journal, hoàn số dư |
| FND-RPT-01 | Sổ quỹ tiền mặt | Thu/chi theo ngày |
| FND-RPT-02 | Sổ tiền gửi ngân hàng | Thu/chi theo TK ngân hàng |
| FND-RPT-03 | Tổng hợp thu/chi | Theo loại, theo tháng |
| FND-RPT-04 | Dự báo dòng tiền | Công nợ sắp đến hạn |

---

<a name="module-prl"></a>
## MODULE PRL — LƯƠNG & NHÂN SỰ

> **Mục đích:** Hồ sơ nhân viên, cấu trúc lương, chấm công, tính lương, BHXH và TNCN. Từ v1.1.3 tích hợp **phụ cấp giao vận** (từ dữ liệu SHP) và **hoa hồng kỹ thuật viên dịch vụ** (từ dữ liệu SAL).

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

#### PRL-PR — Tính lương *(cập nhật v1.1.3)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-PR-01 | Tạo kỳ tính lương | `prl_payroll_runs` |
| PRL-PR-02 | **Tổng hợp phụ cấp giao vận** | Query `shp_orders` → `delivery_order_count` × `allowance_per_order` |
| PRL-PR-03 | **Tổng hợp hoa hồng KTV dịch vụ** | Query `sal_invoice_technical_staff` → `service_revenue` × `commission_rate` |
| PRL-PR-04 | Tính lương tự động | Gross = basic × hệ số + phụ cấp cố định + delivery_allowance + service_commission |
| PRL-PR-05 | Xem trước phụ cấp giao vận | Preview delivery_order_count + expected_allowance trước khi tính lương |
| PRL-PR-06 | Xem trước hoa hồng KTV | Preview service_revenue + expected_commission |
| PRL-PR-07 | Phê duyệt lương | Workflow |
| PRL-PR-08 | Ghi sổ lương | `PAYROLL_POSTED` + `PAYROLL_DELIVERY_ALLOW` + `PAYROLL_SERVICE_COMM` |
| PRL-PR-09 | Xuất bảng lương | Excel/PDF — hiển thị đầy đủ phụ cấp + hoa hồng |

#### PRL-CFG — Cấu hình phụ cấp *(MỚI v1.1.3)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-CFG-01 | Cấu hình phụ cấp giao vận | `prl_delivery_allowance_configs`: allowance_per_order, min_orders |
| PRL-CFG-02 | Cấu hình hoa hồng KTV dịch vụ | `prl_service_commission_configs`: commission_rate per role (main/support) |
| PRL-CFG-03 | Lịch sử cấu hình | Xem cấu hình đã áp dụng theo `effective_from`/`effective_to` |

#### PRL-SI — BHXH & Thuế TNCN

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-SI-01 | Cấu hình tỷ lệ BHXH | `prl_si_configs` |
| PRL-SI-02 | Tính BHXH tự động | NV 10.5%, CT 21.5% |
| PRL-SI-03 | Bảng thuế TNCN | `prl_tax_brackets` — 7 bậc lũy tiến |
| PRL-SI-04 | Tính TNCN tự động | `taxable_income`, `tncn_amount` |
| PRL-ADV-01 | Tạm ứng lương | `prl_salary_advances` |
| PRL-ADV-02 | Phê duyệt tạm ứng | Workflow |
| PRL-ADV-03 | Trừ tạm ứng | Tự động vào kỳ lương |

### Công thức tính lương (v1.1.3)

```
delivery_allowance  = IF(delivery_order_count >= min_orders, delivery_order_count × allowance_per_order, 0)
service_commission  = SUM(revenue_share FROM sal_invoice_technical_staff) × commission_rate

gross        = basic_salary × (worked_days / working_days) + fixed_allowances
             + delivery_allowance + service_commission
si_employee  = MIN(si_base, 20×min_wage) × 10.5%
si_employer  = MIN(si_base, 20×min_wage) × 21.5%
taxable      = gross - si_employee - khấu_trừ_gia_cảnh - giảm_trừ_người_phụ_thuộc
tncn         = fn_progressive_tax(taxable)  -- 7 bậc: 5%→35%
net          = gross - si_employee - tncn - salary_advances
```

---

<a name="module-shp"></a>
## MODULE SHP — VẬN CHUYỂN

> **Mục đích:** Quản lý đơn giao hàng, tracking, hoàn hàng và đối soát phí. Từ v1.1.3 hỗ trợ **giao vận nội bộ** (nhân viên giao hàng) song song với đơn vị vận chuyển bên ngoài. Xử lý **COD nội bộ**: NV nộp tiền mặt vào quỹ khi thu hộ.

### Danh sách chức năng

#### SHP-CAR — Đơn vị vận chuyển

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-CAR-01 | Tạo đơn vị VC | `shp_carriers` (external) |
| SHP-CAR-02 | Cập nhật | API key, URL tracking, SLA |
| SHP-CAR-03 | Bảng phí | `shp_carrier_fee_rules` |
| SHP-CAR-04 | Vô hiệu hóa | Không tạo đơn mới |

#### SHP-ORD — Đơn vận chuyển *(cập nhật v1.1.3)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-ORD-01 | Tạo đơn vận chuyển bên ngoài | `shp_orders` với `carrier_type='external'`, chọn `carrier_id` |
| SHP-ORD-02 | **Tạo đơn giao nội bộ** | `carrier_type='internal'`, chọn `delivery_staff_id` (nhân viên giao vận) |
| SHP-ORD-03 | Cập nhật đơn | Chỉ khi status ≤ 3 |
| SHP-ORD-04 | Hủy đơn | Ghi lý do |
| SHP-ORD-05 | Tính phí tự động | Lookup fee_rules (chỉ cho external) |
| SHP-ORD-06 | In nhãn | PDF |

#### SHP-TRK — Tracking & COD nội bộ *(cập nhật v1.1.3)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-TRK-01 | Cập nhật trạng thái thủ công | NV cập nhật — áp dụng cả external và internal |
| SHP-TRK-02 | Đồng bộ carrier API | Webhook/polling (chỉ external) |
| SHP-TRK-03 | Xem lịch sử tracking | Timeline |
| SHP-TRK-04 | Cảnh báo trễ SLA | Quá SLA chưa giao thành công |
| SHP-TRK-05 | **Xác nhận giao thành công (nội bộ)** | NV cập nhật `status=5`; hệ thống ghi nhận chuyến cho PRL |
| SHP-TRK-06 | **Thu COD nội bộ** | NV nộp tiền mặt COD vào quỹ → tạo `fnd_cash_receipts` + emit `COD_RECEIVED_INTERNAL` |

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
  → Đơn vị vận chuyển (GHTK, GHN...)

carrier_type = 'internal':
  delivery_staff_id IS NOT NULL AND carrier_id IS NULL
  → Nhân viên giao vận nội bộ
  → Khi giao thành công: emit SHIPMENT_DELIVERED_INTERNAL → PRL đếm chuyến
  → Khi COD: tạo fnd_cash_receipts → emit COD_RECEIVED_INTERNAL → ACC
```

---

<a name="module-aud"></a>
## MODULE AUD — NHẬT KÝ KIỂM TOÁN

> **Mục đích:** Ghi lại toàn bộ thay đổi dữ liệu quan trọng. Dùng **Staged Audit Pattern** để không làm thất bại giao dịch nghiệp vụ.

*(Không thay đổi từ v1.1.2)*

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

> **Mục đích:** Hàng đợi sự kiện đảm bảo giao tiếp **at-least-once** giữa các module. Module nguồn chỉ INSERT event, không gọi trực tiếp module đích.

*(Không thay đổi cấu trúc từ v1.1.2; bổ sung event mới)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| BUS-PUB-01 | Publish event | INSERT `bus_event_queue` trong TX nghiệp vụ |
| BUS-PUB-02 | Transactional guarantee | TX rollback → event không tồn tại |
| BUS-CON-01 | Dispatch đến handler | Scheduler 30 giây |
| BUS-CON-02 | Đánh dấu hoàn thành | status = 'processed' |
| BUS-CON-03 | Retry thất bại | Exponential backoff, tối đa 5 lần → 'dead' |
| BUS-MON-01 | Giám sát queue | Dashboard pending/failed/dead |

### Danh sách sự kiện (v1.1.3)

| Event Code | Nguồn | Handlers | Ghi chú |
|-----------|-------|---------|---------|
| `SALE_CASH` / `SALE_BANK` / `SALE_CREDIT` | SAL | ACC | Bán hàng thương mại |
| `SALE_SERVICE_CASH/BANK/CREDIT` | SAL | ACC | **MỚI** Bán dịch vụ → TK 5113 |
| `SALE_COST_OF_GOODS` | SAL | INV, ACC | Giá vốn hàng bán |
| `INVOICE_CANCELLED` | SAL | INV, ACC | Hủy hóa đơn |
| `PURCHASE_INVOICE_POSTED` | PUR | INV, ACC | Ghi sổ mua hàng |
| `PURCHASE_SHIPPING_INTO_STOCK_*` | PUR | ACC | **MỚI** Phí VC vào kho |
| `PURCHASE_SHIPPING_EXPENSE_*` | PUR | ACC | **MỚI** Phí VC vào chi phí |
| `PURCHASE_REQUEST_LINE_IN_PROGRESS` | PUR | NTF | Thông báo NV |
| `PURCHASE_REQUEST_LINE_REVERTED` | PUR | NTF | Thông báo NV |
| `STOCK_RECEIPT_CONFIRMED` | INV | ACC, PUR | Nhập kho xác nhận |
| `STOCK_ISSUE_CONFIRMED` | INV | ACC | Xuất kho xác nhận |
| `CASH_RECEIVED` | FND | ACC | Thu tiền |
| `SUPPLIER_PAID` | FND | ACC | Trả NCC |
| `PAYROLL_POSTED` | PRL | ACC | Ghi sổ lương |
| `PAYROLL_DELIVERY_ALLOW` | PRL | ACC | **MỚI** Phụ cấp giao vận → TK 6422 |
| `PAYROLL_SERVICE_COMM` | PRL | ACC | **MỚI** Hoa hồng KT DV → TK 641 |
| `SHIPMENT_RETURNED` | SHP | INV, SAL | Hoàn hàng |
| `SHIPMENT_DELIVERED_INTERNAL` | SHP | PRL | **MỚI** Giao thành công (nội bộ) |
| `COD_RECEIVED_INTERNAL` | SHP | ACC | **MỚI** COD NV nội bộ nộp quỹ |
| `USER_LOGIN` | USR | AUD | Đăng nhập |

---

<a name="module-ntf"></a>
## MODULE NTF — THÔNG BÁO

> **Mục đích:** Gửi thông báo config-driven đến người dùng khi các sự kiện nghiệp vụ xảy ra. Đa kênh: in-app, email, webhook.

*(Không thay đổi chức năng từ v1.1.2)*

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

*(Không thay đổi từ v1.1.2)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| API-CL-01~05 | Quản lý API client | Tạo, scope, whitelist IP, rate limit, vô hiệu hóa |
| API-AUTH-01~04 | Xác thực OAuth2 | Token, refresh, revoke, introspect |
| API-RSC-01~06 | REST Resources | products, customers, sales-orders, inventory, shipping |
| API-WH-01~04 | Webhooks | Đăng ký, push, lịch sử, retry |
| API-PB-01~02 | Bảng giá | CRUD + bulk update |
| API-SYNC-01~03 | Incremental sync | Delta sync, ID mapping, sync state |

---

## PHỤ LỤC A — BẢNG DỮ LIỆU (110 bảng)

| Prefix | Module | Bảng | Thay đổi v1.1.3 |
|--------|--------|------|----------------|
| `sys_` | System | sys_branches, sys_profiles, sys_profile_types, sys_profile_groups, sys_profile_group_members, sys_banks, sys_bank_accounts, sys_payment_terms, sys_currencies, sys_document_sequences, sys_inventory_policy | Không đổi |
| `usr_` | User | usr_users, usr_roles, usr_permissions, usr_user_org_roles, usr_user_branch_roles, usr_user_branch_memberships, usr_role_permissions, usr_user_sessions, usr_user_groups, usr_user_group_members, usr_user_group_roles, usr_user_custom_permissions | Không đổi |
| `acc_` | Accounting | acc_accounts, acc_journal_vouchers, acc_journal_entries, acc_general_ledger, acc_opening_balances, acc_event_mappings, acc_transaction_types, acc_transaction_type_accounts | Thêm seed TK 5113 + 7 event mới |
| `inv_` | Inventory | inv_product_categories, inv_products, inv_units_of_measure, inv_product_unit_conversions, inv_product_variants, inv_warehouses, inv_warehouse_inventory, inv_stock_receipts, inv_stock_receipt_lines, inv_stock_issues, inv_stock_issue_lines, inv_stock_transfers, inv_stock_transfer_lines, inv_price_lists, inv_price_list_items, inv_outsourcing_orders, inv_outsourcing_order_inputs, inv_outsourcing_order_outputs | Không đổi |
| `sal_` | Sales | sal_quotations, sal_quotation_lines, sal_sales_invoices, sal_sales_invoice_lines, **sal_invoice_technical_staff**, sal_sales_returns, sal_sales_return_lines, sal_customer_receivables, sal_customer_receipts, sal_customer_receipt_allocations | **+1 bảng mới** |
| `pur_` | Purchase | pur_purchase_requests, pur_purchase_request_lines, pur_purchase_orders, pur_purchase_order_lines, pur_purchase_order_sources, pur_purchase_invoices, pur_purchase_invoice_lines, pur_purchase_returns, pur_purchase_return_lines, pur_supplier_payables, pur_supplier_payments, pur_supplier_payment_allocations | Thêm cột shipping_* |
| `fnd_` | Fund | fnd_cash_receipts, fnd_cash_payments, fnd_fund_balances | Không đổi |
| `prl_` | Payroll | prl_employee_departments, prl_employee_positions, prl_employees, prl_salary_structures, prl_salary_structure_items, prl_salary_items, prl_si_configs, prl_tax_brackets, prl_attendance_sheets, prl_attendance_records, prl_payroll_runs, prl_payroll_records, prl_payroll_record_lines, prl_salary_advances, prl_employee_payables, **prl_delivery_allowance_configs**, **prl_service_commission_configs** | **+2 bảng mới** |
| `shp_` | Shipping | shp_carriers, shp_carrier_fee_rules, shp_orders, shp_order_items, shp_tracking, shp_return_shipments, shp_costs, shp_reconciliations, shp_reconciliation_lines | Thêm cột carrier_type, delivery_staff_id, cod_receipt_id |
| `aud_` | Audit | aud_logs, aud_field_changes, aud_module_queue, aud_scheduler_runs | Không đổi |
| `bus_` | Bus | bus_event_queue, bus_processed_events | Không đổi |
| `ntf_` | Notification | ntf_configs, ntf_recipient_rules, ntf_notifications, ntf_delivery_logs | Không đổi |
| `api_` | API | api_clients, api_tokens, api_webhook_subscriptions, api_webhook_delivery_logs, api_price_books, api_price_book_entries, api_sync_states, api_external_id_mappings | Không đổi |

---

## PHỤ LỤC B — LUỒNG NGHIỆP VỤ LIÊN MODULE (v1.1.3)

### B.1 Bán hàng thương mại → Kho → Kế toán (không đổi)

```
[SAL] Ghi sổ hóa đơn (sale_type='product')
  → emit SALE_CREDIT (hoặc CASH/BANK)
  → emit SALE_COST_OF_GOODS

[ACC] SALE_CREDIT → Journal Dr 131 / Cr 5111 / Cr 3331
[INV] SALE_COST_OF_GOODS → INSERT inv_stock_issues; UPDATE qty
[ACC] STOCK_ISSUE_CONFIRMED → Journal Dr 632 / Cr 156
```

### B.2 Bán hàng dịch vụ → Kế toán (MỚI v1.1.3)

```
[SAL] Tạo hóa đơn (sale_type='service')
  → Gắn KTV vào sal_invoice_technical_staff
  → Ghi sổ → emit SALE_SERVICE_CREDIT (hoặc CASH/BANK)
  [KHÔNG emit SALE_COST_OF_GOODS]

[ACC] SALE_SERVICE_CREDIT → Journal Dr 131 / Cr 5113 / Cr 3331

[Cuối tháng] PRL tổng hợp:
  → Query sal_invoice_technical_staff WHERE invoice.is_posted=1, MONTH=kỳ
  → Tính service_commission = revenue_share × commission_rate
  → Gộp vào gross_salary
  → Ghi sổ lương → emit PAYROLL_SERVICE_COMM
  → ACC: Journal Dr 641 / Cr 334
```

### B.3 Mua hàng có phí vận chuyển → Kế toán (MỚI v1.1.3)

```
[PUR] Ghi sổ hóa đơn mua (shipping_cost_method='into_stock', shipping_fee>0)
  → emit PURCHASE_INVOICE_POSTED
  → emit PURCHASE_SHIPPING_INTO_STOCK_CREDIT

[INV] PURCHASE_INVOICE_POSTED → INSERT inv_stock_receipts (qty, avg_cost += shipping_fee/qty)
[ACC] PURCHASE_INVOICE_POSTED → Journal Dr 156 + Dr 1331 / Cr 331
[ACC] PURCHASE_SHIPPING_INTO_STOCK_CREDIT → Journal Dr 156 / Cr 331
```

### B.4 Giao vận nội bộ + COD (MỚI v1.1.3)

```
[SHP] Tạo đơn nội bộ (carrier_type='internal', delivery_staff_id=X)
[NV] Giao thành công → SHP-TRK-05:
  → shp_orders.status = 5
  → emit SHIPMENT_DELIVERED_INTERNAL

[PRL] SHIPMENT_DELIVERED_INTERNAL:
  → Cộng vào bộ đếm delivery_order_count của NV X trong kỳ
  (Áp dụng khi tính lương cuối tháng)

[NV] Thu COD từ KH → SHP-TRK-06:
  → INSERT fnd_cash_receipts (cod_amount)
  → shp_orders.cod_receipt_id = receipt_id
  → emit COD_RECEIVED_INTERNAL

[ACC] COD_RECEIVED_INTERNAL → Journal Dr 111 / Cr 131
```

### B.5 Tính lương NV giao vận (MỚI v1.1.3)

```
[Cuối tháng] PRL-PR-02: Tổng hợp phụ cấp giao vận
  → Query: COUNT(shp_orders) WHERE carrier_type='internal', delivery_staff_id=NV, status=5, MONTH=kỳ
  → delivery_order_count = N chuyến
  → delivery_allowance = N × allowance_per_order (nếu N >= min_orders)

PRL-PR-04: Tính lương
  → gross_salary += delivery_allowance

PRL-PR-08: Ghi sổ lương
  → emit PAYROLL_POSTED (lương cơ bản)
  → emit PAYROLL_DELIVERY_ALLOW (phụ cấp giao vận riêng)
  → ACC: Journal Dr 6422 / Cr 334
```

### B.6 Mua hàng qua phiếu yêu cầu → Kho → Kế toán (v1.1.2, không đổi)

```
[NV] Tạo & Gửi phiếu → [QL] Lập PO → [PUR] Ghi sổ hóa đơn
  → emit PURCHASE_INVOICE_POSTED
  → [INV] Nhập kho; [ACC] Journal Dr 156 / Cr 331
  → [PUR] Cập nhật received_quantity
  → [NTF] Thông báo NV kết quả
```

---

## PHỤ LỤC C — RÀNG BUỘC DỮ LIỆU (v1.1.3)

### C.1 Ràng buộc kế toán (kiểm tra định kỳ)

| Ràng buộc | Nguồn | TK GL |
|-----------|-------|-------|
| Quỹ TM = TK 111 | fnd_fund_balances (cash) | 111 |
| Quỹ NH = TK 112 | fnd_fund_balances (bank) | 112 |
| Công nợ KH = TK 131 | sal_customer_receivables | 131 |
| Công nợ NCC = TK 331 | pur_supplier_payables | 331 |
| Lương NV = TK 334 | prl_employee_payables | 334 |
| Tồn kho = TK 156 | inv_warehouse_inventory | 156 |
| **DT dịch vụ = TK 5113** | **sal_sales_invoices (service, posted)** | **5113** |

### C.2 Ràng buộc tại DB (CHECK CONSTRAINTS)

```sql
-- sal_sales_invoices (v1.1.3)
CHECK (sale_type IN ('product','service'))
CHECK ((sale_type = 'product' AND warehouse_id IS NOT NULL) OR sale_type = 'service')

-- shp_orders (v1.1.3)
CHECK (
  (carrier_type = 'external' AND carrier_id IS NOT NULL AND delivery_staff_id IS NULL) OR
  (carrier_type = 'internal' AND delivery_staff_id IS NOT NULL AND carrier_id IS NULL)
)

-- pur_purchase_orders (v1.1.3)
CHECK (
  (shipping_type = 'none'     AND delivery_staff_id IS NULL AND carrier_id IS NULL) OR
  (shipping_type = 'internal' AND delivery_staff_id IS NOT NULL AND carrier_id IS NULL) OR
  (shipping_type = 'external' AND carrier_id IS NOT NULL AND delivery_staff_id IS NULL)
)

-- prl_payroll_records (v1.1.3)
CHECK (delivery_allowance >= 0)
CHECK (service_commission >= 0)
CHECK (delivery_order_count >= 0)

-- prl_service_commission_configs
CHECK (commission_rate >= 0 AND commission_rate <= 1)

-- Hóa đơn: kiểm tra cân đối
CHECK (ABS(total_amount - (subtotal + tax_amount - discount_amount)) < 0.01)

-- Tồn kho (không âm trừ khi allow_negative_stock=1)
CHECK (quantity_on_hand >= -0.001)
```

---

## PHỤ LỤC D — SEED DATA & KHỞI TẠO HỆ THỐNG

### D.1 Thứ tự tạo bảng (dependency order)

```
1. sys_branches, sys_currencies, sys_payment_terms, sys_banks
2. sys_profiles, sys_profile_types, sys_profile_groups, sys_bank_accounts, sys_inventory_policy
3. usr_users, usr_roles, usr_permissions, usr_role_permissions, usr_user_groups
4. usr_user_org_roles, usr_user_branch_roles, usr_user_custom_permissions
5. acc_accounts (bao gồm TK 5113), acc_event_mappings (bao gồm 7 event mới), acc_transaction_types
6. inv_product_categories, inv_products, inv_units_of_measure, inv_warehouses
7. prl_employee_departments, prl_employee_positions, prl_employees, prl_si_configs, prl_tax_brackets
8. prl_delivery_allowance_configs, prl_service_commission_configs  ← MỚI v1.1.3
9. shp_carriers, shp_carrier_fee_rules
10. ntf_configs, ntf_recipient_rules
11. api_clients
```

### D.2 Biểu thuế TNCN (prl_tax_brackets)

| Bậc | Thu nhập từ | Thu nhập đến | Thuế suất |
|-----|------------|-------------|----------|
| 1 | 0 | 5.000.000 | 5% |
| 2 | 5.000.001 | 10.000.000 | 10% |
| 3 | 10.000.001 | 18.000.000 | 15% |
| 4 | 18.000.001 | 32.000.000 | 20% |
| 5 | 32.000.001 | 52.000.000 | 25% |
| 6 | 52.000.001 | 80.000.000 | 30% |
| 7 | 80.000.001 | Không giới hạn | 35% |

### D.3 Seed cấu hình PRL mặc định (v1.1.3)

```sql
-- Phụ cấp giao vận: 30,000đ/chuyến, không yêu cầu số chuyến tối thiểu
INSERT INTO prl_delivery_allowance_configs
  (id, allowance_per_order, min_orders_per_month, effective_from, branch_id, created_by)
VALUES (UUID(), 30000, 0, '2026-04-01', '<branch_id>', '<admin_id>');

-- Hoa hồng KTV dịch vụ: KTV chính 3%, KTV hỗ trợ 1%
INSERT INTO prl_service_commission_configs
  (id, role, commission_rate, effective_from, branch_id, created_by)
VALUES
  (UUID(), 'main',    0.03, '2026-04-01', '<branch_id>', '<admin_id>'),
  (UUID(), 'support', 0.01, '2026-04-01', '<branch_id>', '<admin_id>');
```

### D.4 Seed NTF mặc định (v1.1.3 bổ sung)

```sql
-- COD nội bộ thu thành công → thông báo kế toán
INSERT INTO ntf_configs (event_type, title_template, body_template, channels)
VALUES (
  'COD_RECEIVED_INTERNAL',
  'COD nội bộ đã thu — đơn {{order_document_number}}',
  'NV {{delivery_staff_name}} đã nộp COD {{cod_amount}} vào quỹ cho đơn {{order_document_number}}.',
  '["in_app"]'
);
```
