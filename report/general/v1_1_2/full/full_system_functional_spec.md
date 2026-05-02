# TS PORTAL — ĐẶC TẢ CHỨC NĂNG TOÀN HỆ THỐNG (v1.1.3)
**Phiên bản:** v1.1.3 | **Ngày:** 20/04/2026 | **Chuẩn kế toán:** TT200/2014
**Thay đổi từ v1.1.2:** Làm rõ quy trình Module PUR — luồng phiếu đề xuất nhập → PO; thêm trạng thái "Đang nhập hàng" và "Nhận thiếu"; thông báo sau lập PO; tích hợp Module NTF

---

## MỤC LỤC

| # | Module | Mã | Tổng chức năng |
|---|--------|-----|:--------------:|
| 1 | [SYS — Dữ liệu dùng chung](#module-sys) | `sys_` | 18 |
| 2 | [USR — Người dùng & Phân quyền](#module-usr) | `usr_` | 24 |
| 3 | [ACC — Kế toán](#module-acc) | `acc_` | 18 |
| 4 | [INV — Kho hàng](#module-inv) | `inv_` | 24 |
| 5 | [SAL — Bán hàng](#module-sal) | `sal_` | 23 |
| 6 | [PUR — Mua hàng](#module-pur) | `pur_` | 26 |
| 7 | [FND — Quỹ tiền mặt & Ngân hàng](#module-fnd) | `fnd_` | 11 |
| 8 | [PRL — Lương & Nhân sự](#module-prl) | `prl_` | 24 |
| 9 | [SHP — Vận chuyển](#module-shp) | `shp_` | 20 |
| 10 | [AUD — Nhật ký kiểm toán](#module-aud) | `aud_` | 8 |
| 11 | [BUS — Business Event Queue](#module-bus) | `bus_` | 6 |
| 12 | [NTF — Thông báo](#module-ntf) | `ntf_` | 8 |
| 13 | [API — Tích hợp ngoài](#module-api) | `api_` | 22 |
| | **TỔNG** | | **~232** |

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
│            MySQL 8.0 │ 107 bảng │ 13 prefix groups               │
└──────────────────────────────────────────────────────────────────┘
```

### Nguyên tắc cốt lõi

1. **Profile-centric**: Mọi đối tác (KH/NCC/NV/VC) đều là `sys_profiles` + `sys_profile_types`
2. **Event-driven**: Module giao tiếp qua `bus_event_queue` — decoupled, async, at-least-once
3. **Staged Audit**: Ghi `aud_module_queue` trong TX → scheduler async → `aud_logs` (không fail business TX)
4. **Multi-branch**: Mọi bảng giao dịch đều có `branch_id`
5. **Accounting TT200**: Sổ cái kép, tự động sinh từ sự kiện qua `acc_event_mappings`
6. **Soft delete**: `is_active=0` + `deleted_at` cho API delta sync
7. **Config-driven notifications**: NTF nhận sự kiện BUS → gửi thông báo đa kênh theo cấu hình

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

**entity_type vs type_code:**
- `entity_type`: cấu trúc pháp lý — `individual` hoặc `organization` (chỉ 1)
- `type_code`: vai trò nghiệp vụ — CUSTOMER, SUPPLIER, EMPLOYEE, CARRIER, OTHER (nhiều)

**Chuỗi số chứng từ (SELECT FOR UPDATE):**
```sql
UPDATE sys_document_sequences SET current_number = current_number + 1
WHERE document_type = :type AND branch_id = :bid;
-- Format: HD202600000X (prefix + year + sequence)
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
Cấp 1 — Module:  sal, pur, inv, fnd, prl, shp, acc, usr, aud, api, ntf
Cấp 2 — Feature: sales_order, sales_invoice, product, payment...
Cấp 3 — Action:  view, create, update, delete, approve, export, purge
```

**Kiểm tra quyền (UNION org + branch + group + custom):**
```
effective_permissions = (org_roles + branch_roles + group_roles + custom_grant) MINUS custom_deny
```

---

<a name="module-acc"></a>
## MODULE ACC — KẾ TOÁN

> **Mục đích:** Kế toán kép theo TT200/2014. Bút toán được sinh tự động từ sự kiện nghiệp vụ qua `acc_event_mappings`, kế toán viên chỉ nhập liệu cho các bút toán điều chỉnh.

### Danh sách chức năng

#### ACC-COA — Hệ thống tài khoản

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-COA-01 | Quản lý tài khoản | CRUD `acc_accounts` — 4 cấp, TK cấp 4 tùy chỉnh |
| ACC-COA-02 | Nhập số dư đầu kỳ | `acc_opening_balances` |
| ACC-COA-03 | Xem số dư | Đầu kỳ + phát sinh + cuối kỳ |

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
| ACC-GL-03 | Đối chiếu GL | So sánh phân hệ AR/AP/kho với GL |
| ACC-EM-01 | Quản lý ánh xạ sự kiện | CRUD `acc_event_mappings` (theo event + payment_method) |
| ACC-RPT-01 | Bảng cân đối kế toán | Tài sản / Nguồn vốn |
| ACC-RPT-02 | Báo cáo KQKD | Doanh thu / Chi phí / Lợi nhuận |
| ACC-RPT-03 | Lưu chuyển tiền tệ | Dòng tiền hoạt động/đầu tư/tài chính |
| ACC-RPT-04 | Bảng cân đối phát sinh | Tổng Nợ/Có theo TK |
| ACC-RPT-05 | Nhật ký chứng từ | Theo ngày |

### Ánh xạ sự kiện → bút toán

| Sự kiện | Payment method | Nợ (Dr) | Có (Cr) |
|---------|---------------|---------|---------|
| `INVOICE_POSTED` | credit | 131 | 511, 3331 |
| `INVOICE_POSTED` | cash | 111 | 511, 3331 |
| `INVOICE_POSTED` | bank | 112 | 511, 3331 |
| `PURCHASE_INVOICE_POSTED` | credit | 156, 1331 | 331 |
| `PURCHASE_INVOICE_POSTED` | cash | 156, 1331 | 111 |
| `PURCHASE_INVOICE_POSTED` | bank | 156, 1331 | 112 |
| `STOCK_ISSUE_CONFIRMED` | — | 632 | 156 |
| `CASH_RECEIVED` | — | 111/112 | 131 |
| `SUPPLIER_PAID` | — | 331 | 111/112 |
| `PAYROLL_POSTED` | — | 6421, 6422 | 334, 3383, 3335 |

---

<a name="module-inv"></a>
## MODULE INV — KHO HÀNG

> **Mục đích:** Quản lý danh mục sản phẩm, tồn kho thực tế, nhập-xuất-chuyển kho. Tính giá theo phương pháp **bình quân gia quyền liên hoàn**.

### Danh sách chức năng

#### INV-P — Sản phẩm

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-P-01 | Danh mục sản phẩm | CRUD `inv_product_categories` |
| INV-P-02 | Quản lý sản phẩm | CRUD `inv_products` |
| INV-P-03 | Đơn vị tính | CRUD + hệ số quy đổi |
| INV-P-04 | Biến thể sản phẩm | Màu/kích cỡ |
| INV-P-05 | Import sản phẩm | Hàng loạt từ Excel |
| INV-P-06 | Bảng giá | CRUD `inv_price_lists` + items; target_type: nhóm KH / nhóm NV / chi nhánh |

#### INV-W — Kho & Tồn kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-W-01 | Quản lý kho | CRUD `inv_warehouses` |
| INV-W-02 | Xem tồn kho | Theo kho / sản phẩm / thời điểm |
| INV-W-03 | Cảnh báo tồn kho thấp | Dưới `min_stock_qty` |

#### INV-R — Nhập kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-R-01 | Tạo phiếu nhập | `inv_stock_receipts` + lines |
| INV-R-02 | Duyệt phiếu nhập | status Chờ → Đã duyệt |
| INV-R-03 | Xác nhận nhập kho | Cộng tồn kho, tính giá bình quân |
| INV-R-04 | Hủy phiếu nhập | Tạo reversal nếu đã xác nhận |

#### INV-I — Xuất kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-I-01 | Tạo phiếu xuất | `inv_stock_issues` + lines (type: bán/trả NCC/nội bộ/gia công) |
| INV-I-02 | Duyệt phiếu xuất | Kiểm tra tồn kho đủ (theo `sys_inventory_policy`) |
| INV-I-03 | Xác nhận xuất kho | Trừ tồn kho, ghi giá vốn |
| INV-I-04 | Hủy phiếu xuất | Tạo reversal nếu đã xác nhận |

#### INV-T — Chuyển kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-T-01 | Tạo phiếu chuyển | `inv_stock_transfers` + lines |
| INV-T-02 | Xác nhận chuyển | Trừ kho nguồn + cộng kho đích |
| INV-T-03 | Hủy | Hoàn kho nguồn |

#### INV-RPT — Báo cáo kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-RPT-01 | Tồn kho đầu/cuối kỳ | Số lượng + giá trị |
| INV-RPT-02 | Thẻ kho | Lịch sử nhập/xuất theo SP |
| INV-RPT-03 | Báo cáo chuyển kho | Thống kê theo kỳ |

### Tính giá bình quân

```
new_avg = (old_qty × old_avg + batch_qty × batch_price) / (old_qty + batch_qty)
cost_price khi xuất = average_cost_price tại thời điểm xuất (snapshot)
```

### Nguồn phiếu nhập/xuất

| source_type | Nguồn |
|-------------|-------|
| 1 | Mua hàng (`pur_purchase_invoices`) |
| 2 | Hoàn bán hàng (`sal_sales_returns`) |
| 3 | Điều chỉnh (thủ công) |
| 4 | Chuyển kho (`inv_stock_transfers`) |
| 5 | Xuất dùng nội bộ (consumption) |
| 6 | Xuất gia công (outsourcing) |

---

<a name="module-sal"></a>
## MODULE SAL — BÁN HÀNG

> **Mục đích:** Chu trình bán hàng đầy đủ: báo giá → hóa đơn → giao hàng → thu tiền → trả hàng. Khách hàng từ `sys_profiles` (`type_code=CUSTOMER`).

### Danh sách chức năng

#### SAL-QT — Báo giá (đổi tên từ Đơn bán hàng)

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-QT-01 | Tạo báo giá | `sal_quotations` + lines |
| SAL-QT-02 | Cập nhật báo giá | Chỉ khi status=Nháp |
| SAL-QT-03 | Xác nhận báo giá | Đặt trước hàng (`quantity_reserved += qty`) |
| SAL-QT-04 | Hủy báo giá | Giải phóng reservation |
| SAL-QT-05 | Chuyển sang hóa đơn | Tạo invoice từ báo giá |

#### SAL-INV — Hóa đơn bán hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-INV-01 | Tạo hóa đơn | `sal_sales_invoices` + lines |
| SAL-INV-02 | Cập nhật hóa đơn | Chỉ khi chưa ghi sổ |
| SAL-INV-03 | Ghi sổ hóa đơn | Kích hoạt `INVOICE_POSTED` |
| SAL-INV-04 | **Ghi sổ TM tự động** | Nếu TM: xuất kho + phiếu thu trong 1 TX |
| SAL-INV-05 | Hủy hóa đơn | `INVOICE_CANCELLED`, rollback kho |
| SAL-INV-06 | In hóa đơn | Xuất PDF |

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
| SAL-RT-02 | Xác nhận nhập kho hoàn | `stock_receipt_id` → `inv_stock_receipts` |
| SAL-RT-03 | Hoàn tiền | Phiếu chi / giảm công nợ |
| SAL-AR-01 | Xem công nợ phải thu | Danh sách + tổng theo KH |
| SAL-AR-02 | Xuất sao kê công nợ | Excel/PDF |

#### SAL-RPT — Báo cáo

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-RPT-01 | Doanh thu theo kỳ | Tháng/quý/năm |
| SAL-RPT-02 | Top khách hàng | Xếp hạng theo doanh số |
| SAL-RPT-03 | Doanh thu theo sản phẩm | Số lượng + giá trị |
| SAL-RPT-04 | Doanh thu theo nhân viên | Xếp hạng theo sales_staff |

### Luồng ghi sổ hóa đơn

```
SAL ghi sổ (trong 1 TX):
  1. sal_sales_invoices.is_posted = 1
  2. INSERT sal_customer_receivables
  3. INSERT bus_event_queue {INVOICE_POSTED}

[INV Handler — async]:
  4. INSERT inv_stock_issues (source_type=1)
  5. UPDATE inv_warehouse_inventory (qty -= n)

[ACC Handler — async]:
  6. Journal Dr 131 / Cr 511 / Cr 3331
```

---

<a name="module-pur"></a>
## MODULE PUR — MUA HÀNG

> **Mục đích:** Chu trình mua hàng: nhân viên đề xuất nhập → quản lý lập PO → nhận hóa đơn → nhập kho → thanh toán → trả hàng. Nhà cung cấp từ `sys_profiles` (`type_code=SUPPLIER`).

### Danh sách chức năng

#### PUR-REQ — Phiếu đề xuất nhập *(MỚI từ v1.1.2)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-REQ-01 | Tạo phiếu đề xuất nhập | `pur_purchase_requests` + lines |
| PUR-REQ-02 | Cập nhật yêu cầu | Sửa khi còn Nháp |
| PUR-REQ-03 | Gửi yêu cầu cho quản lý | status → 2 (Đã gửi QL) |
| PUR-REQ-04 | Hủy yêu cầu | Khi không còn cần mua |
| PUR-REQ-05 | Xem trạng thái yêu cầu | NV xem phiếu của mình + trạng thái từng dòng |

#### PUR-AGG — Danh sách & Tổng hợp yêu cầu *(Cập nhật v1.1.3)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-AGG-01 | Xem danh sách phiếu yêu cầu | **Mỗi dòng là một phiếu** của một NV; QL thấy toàn bộ NV |
| PUR-AGG-02 | Xem chi tiết phiếu | Click vào phiếu → xem từng dòng sản phẩm |
| PUR-AGG-03 | Lọc / tìm kiếm phiếu | Theo NV, trạng thái, ngày, sản phẩm |
| PUR-AGG-04 | Tạo PO từ danh sách yêu cầu | Chọn phiếu/dòng → Click "Lập PO"; PO điền sẵn, có thể chỉnh |

#### PUR-PO — Đơn đặt hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-PO-01 | Xem PO | Danh sách + chi tiết PO |
| PUR-PO-02 | Chỉnh sửa PO | Thêm/xóa/sửa SL, giá |
| PUR-PO-03 | Tạo PO trực tiếp | Không qua yêu cầu (`created_from_requests=0`) |
| PUR-PO-04 | Gửi PO cho NCC | status → Đã gửi; print/export |
| PUR-PO-05 | Hủy PO | Hoàn trạng thái dòng yêu cầu về Đã gửi QL (2) |
| PUR-PO-06 | Chuyển PO → Hóa đơn mua | Tạo `pur_purchase_invoices` |

#### PUR-INV — Hóa đơn mua

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-INV-01 | Tạo hóa đơn | `pur_purchase_invoices` + lines |
| PUR-INV-02 | Ghi sổ hóa đơn | Kích hoạt: nhập kho + hạch toán |
| PUR-INV-03 | **Ghi sổ TM tự động** | Nếu TM: nhập kho + phiếu chi trong 1 TX |
| PUR-INV-04 | Hủy hóa đơn | Reversal kho + đảo bút toán |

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

### Luồng yêu cầu mua → PO (v1.1.3)

```
[NV] Tạo & Gửi phiếu đề xuất nhập
  → pur_purchase_requests.status = 2 (Đã gửi QL)

[QL] PUR-AGG-01: Xem danh sách phiếu (1 dòng = 1 phiếu)
  → Click xem chi tiết → chọn phiếu/dòng → "Lập PO"
  → Form PO điền sẵn; QL chỉnh thêm/xóa sản phẩm, SL, giá

[Hệ thống] Lưu PO (trong 1 TX):
  1. INSERT pur_purchase_orders (created_from_requests=1)
  2. INSERT pur_purchase_order_sources (liên kết order_lines ← request_lines)
  3. UPDATE pur_purchase_request_lines:
     status = 3 (Đang nhập hàng)
     ordered_quantity = SL trên PO line
  4. INSERT bus_event_queue {PURCHASE_REQUEST_LINE_IN_PROGRESS}

[NTF] Nhận PURCHASE_REQUEST_LINE_IN_PROGRESS:
  → Thông báo NV: "Yêu cầu đã được lập PO [số PO]
     - [Sản phẩm A]: đặt X / yêu cầu Y (ghi chú 'nhập một phần' nếu X<Y)"

[Sau nhập kho] STOCK_RECEIPT_CONFIRMED → [PUR Handler]:
  → UPDATE received_quantity += qty
  → IF received >= ordered → status = 4 (Đã nhận đủ)
  → IF 0 < received < ordered → status = 5 (Nhận thiếu)
```

### Trạng thái dòng yêu cầu

```
Chờ (1) → Đã gửi QL (2) → Đang nhập hàng (3) → Đã nhận đủ (4)
                │                    │
                │              Nhận thiếu (5)
                └──────────────────────────→ Hủy (6)
```

---

<a name="module-fnd"></a>
## MODULE FND — QUỸ TIỀN MẶT & NGÂN HÀNG

> **Mục đích:** Quản lý két tiền và tài khoản ngân hàng. Mọi thu/chi tiền thực tế đều qua FND. Số dư phải khớp với GL TK 111/112.

### Danh sách chức năng

#### FND-CR/CP — Thu chi

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| FND-CR-01 | Tạo phiếu thu | `fnd_cash_receipts` (cash/bank) |
| FND-CR-02 | Ghi sổ phiếu thu | Cập nhật `fund_balances`, journal |
| FND-CR-03 | Hủy phiếu thu | Đảo journal |
| FND-CR-04 | Tự động từ SAL | Khi SAL thu tiền (`cash_receipt_id`) |
| FND-CP-01 | Tạo phiếu chi | `fnd_cash_payments` (cash/bank) |
| FND-CP-02 | Ghi sổ phiếu chi | Kiểm tra số dư đủ |
| FND-CP-03 | Hủy phiếu chi | Đảo journal, hoàn số dư |

#### FND-RPT — Báo cáo

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| FND-RPT-01 | Sổ quỹ tiền mặt | Thu/chi theo ngày |
| FND-RPT-02 | Sổ tiền gửi ngân hàng | Thu/chi theo TK ngân hàng |
| FND-RPT-03 | Tổng hợp thu/chi | Theo loại, theo tháng |
| FND-RPT-04 | Dự báo dòng tiền | Công nợ sắp đến hạn |

### Ràng buộc quỹ

```
Trước khi chi:
  SELECT closing_balance FROM fnd_fund_balances FOR UPDATE
  IF closing_balance < amount THEN RAISE InsufficientFunds

Kiểm tra định kỳ:
  fnd_fund_balances (cash) ≈ acc_general_ledger TK 111
  fnd_fund_balances (bank) ≈ acc_general_ledger TK 112
```

---

<a name="module-prl"></a>
## MODULE PRL — LƯƠNG & NHÂN SỰ

> **Mục đích:** Hồ sơ nhân viên, cấu trúc lương, chấm công, tính lương, BHXH và thuế TNCN theo quy định Việt Nam. NV liên kết 1:1 với `sys_profiles` (`type_code=EMPLOYEE`).

### Danh sách chức năng

#### PRL-EMP — Nhân viên

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-EMP-01 | Tạo hồ sơ nhân viên | `prl_employees` + `sys_profiles` (1:1) |
| PRL-EMP-02 | Cập nhật hồ sơ | Thông tin, ngân hàng, thuế, số người phụ thuộc |
| PRL-EMP-03 | Nghỉ việc | `termination_date`, tính thanh toán cuối |
| PRL-EMP-04 | Phòng ban / chức vụ | CRUD departments, positions |

#### PRL-CT — Cấu trúc lương *(đổi tên từ Hợp đồng lao động)*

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

#### PRL-PR — Tính lương

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-PR-01 | Tạo kỳ tính lương | `prl_payroll_runs` |
| PRL-PR-02 | Tính lương tự động | Gross = basic × hệ số + phụ cấp; tính BHXH + TNCN |
| PRL-PR-03 | Phê duyệt lương | Workflow |
| PRL-PR-04 | Ghi sổ lương | `PAYROLL_POSTED` |
| PRL-PR-05 | Xuất bảng lương | Excel/PDF |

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

### Công thức tính lương

```
gross        = basic_salary × (worked_days / working_days) + allowances
si_employee  = MIN(si_base, 20×min_wage) × 10.5%
si_employer  = MIN(si_base, 20×min_wage) × 21.5%
taxable      = gross - si_employee - khấu_trừ_gia_cảnh - giảm_trừ_người_phụ_thuộc
tncn         = fn_progressive_tax(taxable)  -- 7 bậc: 5%→35%
net          = gross - si_employee - tncn - salary_advances
```

---

<a name="module-shp"></a>
## MODULE SHP — VẬN CHUYỂN

> **Mục đích:** Quản lý đơn giao hàng, tracking, hoàn hàng và đối soát phí với đơn vị vận chuyển.

### Danh sách chức năng

#### SHP-CAR — Đơn vị vận chuyển

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-CAR-01 | Tạo đơn vị VC | `shp_carriers` |
| SHP-CAR-02 | Cập nhật | API key, URL tracking, SLA |
| SHP-CAR-03 | Bảng phí | `shp_carrier_fee_rules` |
| SHP-CAR-04 | Vô hiệu hóa | Không tạo đơn mới |

#### SHP-ORD — Đơn vận chuyển

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-ORD-01 | Tạo đơn | `shp_orders` |
| SHP-ORD-02 | Cập nhật | Chỉ khi status ≤ 3 |
| SHP-ORD-03 | Hủy | Ghi lý do |
| SHP-ORD-04 | Tính phí tự động | Lookup fee_rules |
| SHP-ORD-05 | In nhãn | PDF |

#### SHP-TRK — Tracking & Hoàn hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-TRK-01 | Cập nhật trạng thái thủ công | NV cập nhật |
| SHP-TRK-02 | Đồng bộ carrier API | Webhook/polling |
| SHP-TRK-03 | Xem lịch sử tracking | Timeline |
| SHP-TRK-04 | Cảnh báo trễ SLA | Quá SLA chưa giao thành công |
| SHP-RET-01 | Tạo phiếu hoàn hàng | `shp_return_shipments` |
| SHP-RET-02 | Xác nhận nhận kho hoàn | `stock_receipt_id` → INV |
| SHP-RET-03 | Kích hoạt hoàn tiền | `SHIPMENT_RETURNED` → SAL |

#### SHP-REC — Đối soát phí

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-REC-01 | Tạo đối soát | `shp_reconciliations` |
| SHP-REC-02 | Import bảng kê | Upload CSV từ carrier |
| SHP-REC-03 | Đối chiếu tự động | Khớp `tracking_number` |
| SHP-REC-04 | Xử lý chênh lệch | Ghi nhận tranh chấp |
| SHP-REC-05 | Ghi nhận hóa đơn | `purchase_invoice_id` → PUR |

---

<a name="module-aud"></a>
## MODULE AUD — NHẬT KÝ KIỂM TOÁN

> **Mục đích:** Ghi lại toàn bộ thay đổi dữ liệu quan trọng. Dùng **Staged Audit Pattern** để đảm bảo audit không làm thất bại giao dịch nghiệp vụ.

### Danh sách chức năng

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

### Danh sách chức năng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| BUS-PUB-01 | Publish event | INSERT `bus_event_queue` trong TX nghiệp vụ |
| BUS-PUB-02 | Transactional guarantee | TX rollback → event không tồn tại |
| BUS-CON-01 | Dispatch đến handler | Scheduler 30 giây |
| BUS-CON-02 | Đánh dấu hoàn thành | status = 'processed' |
| BUS-CON-03 | Retry thất bại | Exponential backoff, tối đa 5 lần → 'dead' |
| BUS-MON-01 | Giám sát queue | Dashboard pending/failed/dead |

### Danh sách sự kiện

| Event Code | Nguồn | Handlers |
|-----------|-------|---------|
| `INVOICE_POSTED` | SAL | INV, ACC |
| `INVOICE_CANCELLED` | SAL | INV (rollback), ACC (reverse) |
| `PURCHASE_INVOICE_POSTED` | PUR | INV, ACC |
| `PURCHASE_REQUEST_LINE_IN_PROGRESS` | PUR | NTF |
| `PURCHASE_REQUEST_LINE_REVERTED` | PUR | NTF |
| `STOCK_RECEIPT_CONFIRMED` | INV | ACC, PUR |
| `STOCK_ISSUE_CONFIRMED` | INV | ACC |
| `CASH_RECEIVED` | FND | ACC |
| `SUPPLIER_PAID` | FND | ACC |
| `PAYROLL_POSTED` | PRL | ACC, FND |
| `SHIPMENT_RETURNED` | SHP | INV, SAL |
| `USER_LOGIN` | USR | AUD |

### Idempotency (bắt buộc mọi handler)

```
idempotency_key = SHA256(event_type + source_id)
bus_processed_events(idempotency_key, handler_module) — UNIQUE
→ Handler kiểm tra trước khi xử lý; bỏ qua nếu đã có record
```

---

<a name="module-ntf"></a>
## MODULE NTF — THÔNG BÁO

> **Mục đích:** Gửi thông báo config-driven đến người dùng khi các sự kiện nghiệp vụ xảy ra. Đa kênh: in-app, email, webhook. Không tự sinh event — chỉ phản ứng với BUS events.

### Danh sách chức năng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| NTF-CFG-01 | Tạo cấu hình thông báo | `ntf_configs`: event_type, template, channels, scope |
| NTF-CFG-02 | Cập nhật cấu hình | Thay đổi template, kênh, điều kiện |
| NTF-CFG-03 | Tắt/bật cấu hình | `is_active` flag |
| NTF-RCP-01 | Cấu hình người nhận | `ntf_recipient_rules`: role/group/user/dynamic |
| NTF-SND-01 | Gửi in-app | INSERT `ntf_notifications` |
| NTF-SND-02 | Gửi email | INSERT `ntf_delivery_logs` (channel=email) |
| NTF-SND-03 | Gửi webhook | INSERT `ntf_delivery_logs` (channel=webhook) |
| NTF-SND-04 | Retry gửi thất bại | Exponential backoff |

### Luồng xử lý

```
BUS event → [NTF Handler]:
  1. Tìm ntf_configs WHERE event_type = ? AND is_active = 1
  2. Với mỗi config: kiểm tra conditions (JSON) → bỏ qua nếu không khớp
  3. Tìm ntf_recipient_rules → resolve danh sách user_id
  4. Render title/body từ template + payload
  5. INSERT ntf_notifications (in-app)
  6. Với channel email/webhook: INSERT ntf_delivery_logs (status=pending)
  7. Scheduler gửi delivery_logs pending → retry nếu fail
```

### Loại người nhận

| recipient_type | Giải thích |
|---------------|-----------|
| `role` | Tất cả user có role này |
| `user_group` | Tất cả thành viên nhóm |
| `user` | User cụ thể (hard-coded) |
| `dynamic` | Trường từ payload (vd: `payload.requested_by`) |

---

<a name="module-api"></a>
## MODULE API — TÍCH HỢP NGOÀI

> **Mục đích:** REST API, OAuth2, Webhooks và đồng bộ dữ liệu cho hệ thống bên ngoài (sàn TMĐT, phần mềm kế toán, carrier API, mobile app).

### Danh sách chức năng

#### API-CL — Quản lý client

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| API-CL-01 | Tạo API client | `api_clients` |
| API-CL-02 | Cấu hình scope | Giới hạn quyền truy cập |
| API-CL-03 | Whitelist IP | Giới hạn IP gọi API |
| API-CL-04 | Rate limiting | Giới hạn request/phút |
| API-CL-05 | Vô hiệu hóa client | Thu hồi toàn bộ token |

#### API-AUTH — Xác thực OAuth2

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| API-AUTH-01 | Lấy access token | Client credentials → JWT (1h) |
| API-AUTH-02 | Làm mới token | Refresh token (30 ngày) |
| API-AUTH-03 | Thu hồi token | Revoke |
| API-AUTH-04 | Kiểm tra token | Introspect |

#### API-RSC — REST API Resources

| Mã | Endpoint | Mô tả |
|----|----------|-------|
| API-RSC-01 | GET /products | Sản phẩm (delta sync) |
| API-RSC-02 | GET /customers | Khách hàng từ `sys_profiles` |
| API-RSC-03 | POST /sales-orders | Tạo đơn từ sàn TMĐT |
| API-RSC-04 | GET /inventory | Tồn kho theo kho/SP |
| API-RSC-05 | GET /shipping-orders | Đơn vận chuyển |
| API-RSC-06 | PATCH /shipping-orders/{id}/status | Carrier cập nhật trạng thái |

#### API-WH — Webhooks & Sync

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| API-WH-01 | Đăng ký webhook | `api_webhook_subscriptions` |
| API-WH-02 | Push webhook | Tự động khi event xảy ra |
| API-WH-03 | Xem lịch sử | `api_webhook_delivery_logs` |
| API-WH-04 | Retry thủ công | Admin retry webhook failed |
| API-PB-01 | Bảng giá tích hợp | `api_price_books` + entries |
| API-PB-02 | Cập nhật giá hàng loạt | Bulk update |
| API-SYNC-01 | Incremental sync | Lấy thay đổi từ `last_synced_at` |
| API-SYNC-02 | Ánh xạ ID ngoài | `internal_id` ↔ `external_id` |
| API-SYNC-03 | Quản lý trạng thái sync | `api_sync_states` |

---

## PHỤ LỤC A — BẢNG DỮ LIỆU (107 bảng)

| Prefix | Module | Bảng |
|--------|--------|------|
| `sys_` | System | sys_branches, sys_profiles, sys_profile_types, sys_profile_groups, sys_profile_group_members, sys_banks, sys_bank_accounts, sys_payment_terms, sys_currencies, sys_document_sequences, sys_inventory_policy |
| `usr_` | User | usr_users, usr_roles, usr_permissions, usr_user_org_roles, usr_user_branch_roles, usr_user_branch_memberships, usr_role_permissions, usr_user_sessions, usr_user_groups, usr_user_group_members, usr_user_group_roles, usr_user_custom_permissions |
| `acc_` | Accounting | acc_accounts, acc_journal_vouchers, acc_journal_entries, acc_general_ledger, acc_opening_balances, acc_event_mappings, acc_transaction_types, acc_transaction_type_accounts |
| `inv_` | Inventory | inv_product_categories, inv_products, inv_units_of_measure, inv_product_unit_conversions, inv_product_variants, inv_warehouses, inv_warehouse_inventory, inv_stock_receipts, inv_stock_receipt_lines, inv_stock_issues, inv_stock_issue_lines, inv_stock_transfers, inv_stock_transfer_lines, inv_price_lists, inv_price_list_items, inv_outsourcing_orders, inv_outsourcing_order_inputs, inv_outsourcing_order_outputs |
| `sal_` | Sales | sal_quotations, sal_quotation_lines, sal_sales_invoices, sal_sales_invoice_lines, sal_sales_returns, sal_sales_return_lines, sal_customer_receivables, sal_customer_receipts, sal_customer_receipt_allocations |
| `pur_` | Purchase | pur_purchase_requests, pur_purchase_request_lines, pur_purchase_orders, pur_purchase_order_lines, pur_purchase_order_sources, pur_purchase_invoices, pur_purchase_invoice_lines, pur_purchase_returns, pur_purchase_return_lines, pur_supplier_payables, pur_supplier_payments, pur_supplier_payment_allocations |
| `fnd_` | Fund | fnd_cash_receipts, fnd_cash_payments, fnd_fund_balances |
| `prl_` | Payroll | prl_employee_departments, prl_employee_positions, prl_employees, prl_salary_structures, prl_salary_structure_items, prl_salary_items, prl_si_configs, prl_tax_brackets, prl_attendance_sheets, prl_attendance_records, prl_payroll_runs, prl_payroll_records, prl_payroll_record_lines, prl_salary_advances, prl_employee_payables |
| `shp_` | Shipping | shp_carriers, shp_carrier_fee_rules, shp_orders, shp_order_items, shp_tracking, shp_return_shipments, shp_costs, shp_reconciliations, shp_reconciliation_lines |
| `aud_` | Audit | aud_logs, aud_field_changes, aud_module_queue, aud_scheduler_runs |
| `bus_` | Bus | bus_event_queue, bus_processed_events |
| `ntf_` | Notification | ntf_configs, ntf_recipient_rules, ntf_notifications, ntf_delivery_logs |
| `api_` | API | api_clients, api_tokens, api_webhook_subscriptions, api_webhook_delivery_logs, api_price_books, api_price_book_entries, api_sync_states, api_external_id_mappings |

---

## PHỤ LỤC B — LUỒNG NGHIỆP VỤ LIÊN MODULE

### B.1 Bán hàng → Kho → Kế toán → Quỹ

```
[SAL] Ghi sổ hóa đơn
  → INSERT sal_customer_receivables
  → INSERT bus_event_queue {INVOICE_POSTED}

[INV] Nhận INVOICE_POSTED
  → INSERT inv_stock_issues (xuất kho)
  → UPDATE inv_warehouse_inventory (qty -= n)
  → INSERT bus_event_queue {STOCK_ISSUE_CONFIRMED}

[ACC] Nhận INVOICE_POSTED
  → Journal Dr 131 / Cr 511 / Cr 3331

[ACC] Nhận STOCK_ISSUE_CONFIRMED
  → Journal Dr 632 / Cr 156

[SAL] Thu tiền KH
  → INSERT fnd_cash_receipts (nếu TM)
  → INSERT bus_event_queue {CASH_RECEIVED}

[ACC] Nhận CASH_RECEIVED
  → Journal Dr 111 / Cr 131
```

### B.2 Mua hàng qua phiếu yêu cầu → Kho → Kế toán (v1.1.3)

```
[NV] Tạo & Gửi phiếu đề xuất nhập
  → pur_purchase_requests.status = 2

[QL] Lập PO từ danh sách phiếu (PUR-AGG-04)
  → INSERT pur_purchase_orders + sources
  → UPDATE request_lines.status = 3 (Đang nhập)
  → INSERT bus_event_queue {PURCHASE_REQUEST_LINE_IN_PROGRESS}

[NTF] Nhận PURCHASE_REQUEST_LINE_IN_PROGRESS
  → Thông báo NV lập phiếu + chi tiết SL đặt vs yêu cầu

[PUR] Ghi sổ hóa đơn mua
  → INSERT pur_supplier_payables
  → INSERT bus_event_queue {PURCHASE_INVOICE_POSTED}

[INV] Nhận PURCHASE_INVOICE_POSTED
  → INSERT inv_stock_receipts (nhập kho)
  → UPDATE inv_warehouse_inventory (qty += n, recalc avg)
  → INSERT bus_event_queue {STOCK_RECEIPT_CONFIRMED}

[ACC] Nhận PURCHASE_INVOICE_POSTED
  → Journal Dr 156 + Dr 1331 / Cr 331

[PUR] Nhận STOCK_RECEIPT_CONFIRMED
  → UPDATE request_lines.received_quantity += qty
  → IF received >= ordered → status = 4 (Đã nhận đủ)
  → IF 0 < received < ordered → status = 5 (Nhận thiếu)
```

### B.3 Mua hàng trực tiếp → Kho → Kế toán

```
[QL] Tạo PO trực tiếp (created_from_requests=0)
  → pur_purchase_orders.status = 1

[PUR] Ghi sổ hóa đơn mua → (như B.2 từ bước PUR ghi sổ)
  Không có bước cập nhật request_lines (vì không có request)
```

### B.4 Vận chuyển → Hoàn hàng → Kho → Bán hàng

```
[SHP] Đơn thất bại → Đang hoàn (status=7)
  → INSERT shp_return_shipments
  → INSERT bus_event_queue {SHIPMENT_RETURNED}

[INV] Nhận SHIPMENT_RETURNED
  → INSERT inv_stock_receipts (source_type=5)
  → UPDATE inv_warehouse_inventory (qty += n)

[SAL] Nhận SHIPMENT_RETURNED (nếu cần hoàn tiền)
  → INSERT sal_sales_returns
  → Giảm công nợ / tạo phiếu chi hoàn tiền
```

### B.5 Lương → Kế toán → Quỹ

```
[PRL] Ghi sổ lương
  → INSERT prl_employee_payables
  → INSERT bus_event_queue {PAYROLL_POSTED}

[ACC] Nhận PAYROLL_POSTED
  → Journal Dr 6421 + Dr 6422 / Cr 334 + Cr 3383 + Cr 3335

[FND] Nhận PAYROLL_POSTED
  → INSERT fnd_cash_payments (trả lương)
```

---

## PHỤ LỤC C — RÀNG BUỘC DỮ LIỆU

### C.1 Ràng buộc kế toán (kiểm tra định kỳ)

| Ràng buộc | Nguồn | TK GL | Phương thức |
|-----------|-------|-------|------------|
| Quỹ TM = TK 111 | fnd_fund_balances (cash) | 111 | View + Batch |
| Quỹ NH = TK 112 | fnd_fund_balances (bank) | 112 | View + Batch |
| Công nợ KH = TK 131 | sal_customer_receivables | 131 | View + Batch |
| Công nợ NCC = TK 331 | pur_supplier_payables | 331 | View + Batch |
| Lương NV = TK 334 | prl_employee_payables | 334 | View + Batch |
| Tồn kho = TK 156 | inv_warehouse_inventory | 156 | View + Batch |
| BHXH = TK 338 | prl_payroll_records | 338 | View + Batch |

### C.2 Ràng buộc tại DB (CHECK constraints)

```sql
-- Hóa đơn bán hàng
CHECK (ABS(total_amount - (subtotal + tax_amount - discount_amount)) < 0.01)

-- Tồn kho (không âm trừ khi allow_negative_stock=1)
CHECK (quantity_on_hand >= -0.001)

-- Công nợ không âm
CHECK (amount_remaining >= 0 AND amount_paid >= 0)

-- Phiếu yêu cầu mua: SL > 0; SL đặt/nhận >= 0
CHECK (requested_quantity > 0)
CHECK (ordered_quantity >= 0)
CHECK (received_quantity >= 0)
```

---

## PHỤ LỤC D — SEED DATA & KHỞI TẠO HỆ THỐNG

### D.1 Thứ tự tạo bảng (dependency order)

```
1. sys_branches, sys_currencies, sys_payment_terms, sys_banks
2. sys_profiles, sys_profile_types, sys_profile_groups, sys_bank_accounts, sys_inventory_policy
3. usr_users, usr_roles, usr_permissions, usr_role_permissions, usr_user_groups
4. usr_user_org_roles, usr_user_branch_roles, usr_user_custom_permissions
5. acc_accounts, acc_event_mappings, acc_transaction_types
6. inv_product_categories, inv_products, inv_units_of_measure, inv_warehouses
7. prl_employee_departments, prl_employee_positions, prl_employees, prl_si_configs, prl_tax_brackets
8. shp_carriers, shp_carrier_fee_rules
9. ntf_configs, ntf_recipient_rules
10. api_clients
```

### D.2 Biểu thuế TNCN (prl_tax_brackets)

| Bậc | Thu nhập từ | Thu nhập đến | Thuế suất |
|-----|------------|-------------|----------|
| 1 | 0 | 5,000,000 | 5% |
| 2 | 5,000,000 | 10,000,000 | 10% |
| 3 | 10,000,000 | 18,000,000 | 15% |
| 4 | 18,000,000 | 32,000,000 | 20% |
| 5 | 32,000,000 | 52,000,000 | 25% |
| 6 | 52,000,000 | 80,000,000 | 30% |
| 7 | 80,000,000 | Không giới hạn | 35% |

### D.3 Cấu hình NTF mặc định cho PUR

```sql
-- Lập PO từ yêu cầu → thông báo NV
INSERT INTO ntf_configs (event_type, title_template, body_template, channels)
VALUES (
  'PURCHASE_REQUEST_LINE_IN_PROGRESS',
  'Yêu cầu nhập hàng đã được lập PO',
  'Yêu cầu {{request_document_number}} đã được lập PO {{order_document_number}}. Chi tiết: {{line_details}}',
  '["in_app"]'
);

-- Hủy PO → hoàn yêu cầu
INSERT INTO ntf_configs (event_type, title_template, body_template, channels)
VALUES (
  'PURCHASE_REQUEST_LINE_REVERTED',
  'PO đã hủy — Yêu cầu đang chờ xử lý lại',
  'PO {{order_document_number}} đã bị hủy. Yêu cầu {{request_document_number}} đang chờ quản lý xử lý lại.',
  '["in_app"]'
);
```
