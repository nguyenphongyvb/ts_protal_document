# ĐẶC TẢ HỆ THỐNG TS PORTAL — TOÀN BỘ
**Phiên bản:** v1.1  
**Ngày:** 20/04/2026  
**Tài liệu:** Mô tả toàn diện kiến trúc, nghiệp vụ, dữ liệu và tích hợp

---

## MỤC LỤC

1. [Tổng quan hệ thống](#1-tổng-quan-hệ-thống)
2. [Kiến trúc module](#2-kiến-trúc-module)
3. [Hệ thống Profile](#3-hệ-thống-profile)
4. [Hệ thống phân quyền](#4-hệ-thống-phân-quyền)
5. [Các module nghiệp vụ](#5-các-module-nghiệp-vụ)
6. [Luồng sự kiện liên module](#6-luồng-sự-kiện-liên-module)
7. [Ràng buộc toàn vẹn dữ liệu](#7-ràng-buộc-toàn-vẹn-dữ-liệu)
8. [Kiến trúc database](#8-kiến-trúc-database)
9. [Audit & Monitoring](#9-audit--monitoring)
10. [API & Tích hợp ngoài](#10-api--tích-hợp-ngoài)
11. [Yêu cầu phi chức năng](#11-yêu-cầu-phi-chức-năng)

---

## 1. TỔNG QUAN HỆ THỐNG

### 1.1 Mục tiêu

TS Portal là hệ thống ERP cho doanh nghiệp vừa và nhỏ tại Việt Nam, hỗ trợ:
- Quản lý bán hàng / mua hàng / kho / lương / vận chuyển
- Kế toán tự động theo Thông tư 200/2014 (Bộ Tài chính)
- Đa chi nhánh, phân quyền theo vai trò
- Tích hợp API với hệ thống ngoài (KiotViet, sàn thương mại điện tử...)

### 1.2 Thông tin kỹ thuật

| Thông số | Giá trị |
|----------|---------|
| RDBMS | MySQL 8.x / MariaDB 10.x |
| Charset | utf8mb4 / utf8mb4_unicode_ci |
| Storage | InnoDB |
| PK | UUID CHAR(36) |
| Số bảng | ~95 (v1.1) |
| Môi trường | XAMPP / Linux |

### 1.3 Nguyên tắc thiết kế

1. **Tách biệt module**: mỗi module chịu trách nhiệm cho domain riêng
2. **Profile thống nhất**: mọi đối tượng (KH, NCC, NV, VC) đều từ `sys_profiles`
3. **Event-driven**: sự kiện liên module qua `bus_event_queue`
4. **Audit staged**: log qua hàng đợi, không ảnh hưởng transaction chính
5. **Kế toán tự động**: mọi nghiệp vụ đều sinh journal voucher
6. **Soft delete**: `is_active=0` thay vì xóa cứng

---

## 2. KIẾN TRÚC MODULE

### 2.1 Sơ đồ module

```
┌────────────────────────────────────────────────────────────────────────┐
│                            TS PORTAL v1.1                               │
├──────────┬─────────────┬────────────┬──────────┬──────────┬────────────┤
│  SYS     │     USR     │    BUS     │    AUD   │   API    │            │
│ (Shared) │  (User/Auth)│  (Events)  │  (Audit) │ (Integ.) │            │
├──────────┴─────────────┴────────────┴──────────┴──────────┤            │
│               ACC (Accounting — Kế toán)                   │            │
├────────────────────────────────────────────────────────────┤            │
│  INV (Inventory)  │  SAL (Sales)  │  PUR (Purchase)        │            │
├───────────────────┴───────────────┴────────────────────────┤            │
│         FND (Fund/Cash)  │  PRL (Payroll)  │ SHP (Shipping) │           │
└──────────────────────────┴─────────────────┴───────────────┴───────────┘
```

### 2.2 Phụ thuộc module

```
SYS ← (tất cả module dùng sys_profiles, sys_branches)
USR ← (tất cả module kiểm tra quyền)
ACC ← SAL, PUR, FND, PRL, SHP, INV (sinh journal voucher)
INV ← SAL, PUR, SHP (tạo stock_issue / stock_receipt)
SAL → FND (customer_receipt tạo cash_receipt)
PUR → FND (supplier_payment tạo cash_payment)
PRL → FND (salary_payment tạo cash_payment)
SHP → SAL (shipping từ sales_order/invoice)
SHP → INV (return_shipment tạo stock_receipt)
BUS ← (tất cả module phát sự kiện)
AUD ← (tất cả module ghi audit)
```

---

## 3. HỆ THỐNG PROFILE

### 3.1 Khái niệm

Mọi đối tượng trong hệ thống (khách hàng, nhà cung cấp, nhân viên, đơn vị vận chuyển) đều là **Profile** (`sys_profiles`). Một profile có thể đồng thời là nhiều loại.

### 3.2 Loại profile

| type_code | Mô tả | Module chính |
|-----------|-------|--------------|
| `CUSTOMER` | Khách hàng | SAL |
| `SUPPLIER` | Nhà cung cấp | PUR |
| `EMPLOYEE` | Nhân viên | PRL, USR |
| `CARRIER` | Đơn vị vận chuyển | SHP |
| `OTHER` | Đối tượng khác | FND |

### 3.3 Quy tắc

- Một **User** bắt buộc thuộc về 1 Profile (`usr_users.profile_id NOT NULL`)
- Một **Employee** (`prl_employees.id = sys_profiles.id`) mở rộng Profile
- Một Profile có thể là **individual** (cá nhân) hoặc **organization** (tổ chức)
- Module **Sales** lấy danh sách từ profiles có type `CUSTOMER`
- Module **Purchase** lấy danh sách từ profiles có type `SUPPLIER`
- Module **Payroll** lấy từ profiles có type `EMPLOYEE`

---

## 4. HỆ THỐNG PHÂN QUYỀN

### 4.1 Mô hình 3 cấp

```
Module → Feature → Action
Ví dụ: sales.invoice.approve
```

### 4.2 Hai cấp phạm vi

```
Org Level:    user_org_roles    → roles(scope=org)    → permissions
Branch Level: user_branch_roles → roles(scope=branch) → permissions
Quyền hiệu lực = UNION(org permissions, branch permissions)
```

### 4.3 Roles hệ thống

| Role | Scope | Mô tả |
|------|-------|-------|
| `ORG_ADMIN` | org | Quản trị toàn tổ chức |
| `ORG_VIEWER` | org | Xem báo cáo toàn tổ chức |
| `BRANCH_MANAGER` | branch | Quản lý chi nhánh |
| `ACCOUNTANT` | branch | Kế toán viên |
| `WAREHOUSE_STAFF` | branch | Thủ kho |
| `SALES_STAFF` | branch | Nhân viên bán hàng |
| `PURCHASE_STAFF` | branch | Nhân viên mua hàng |
| `PAYROLL_STAFF` | branch | Kế toán lương |
| `SHIPPING_STAFF` | branch | Nhân viên vận chuyển |
| `VIEWER` | branch | Xem báo cáo |

### 4.4 is_system_admin

User có `is_system_admin=1` bypass toàn bộ kiểm tra quyền.

---

## 5. CÁC MODULE NGHIỆP VỤ

### 5.1 Module SYS — Dữ liệu dùng chung

**Phạm vi:** Quản lý chi nhánh, profile đối tượng, ngân hàng, tiền tệ, điều khoản thanh toán.

**Bảng chính:**
- `sys_branches` — Chi nhánh
- `sys_profiles` — Hồ sơ đối tượng (KH/NCC/NV/VC)
- `sys_profile_types` — Loại profile (pivot)
- `sys_profile_groups` — Nhóm profile
- `sys_banks`, `sys_bank_accounts` — Ngân hàng
- `sys_payment_terms` — Điều khoản TT
- `sys_currencies` — Tiền tệ
- `sys_document_sequences` — Đánh số chứng từ

### 5.2 Module USR — Người dùng & Phân quyền

**Phạm vi:** Quản lý tài khoản, role, permission, phiên đăng nhập, OAuth2.

**Bảng chính:**
- `usr_users`, `usr_roles`, `usr_permissions`
- `usr_user_org_roles`, `usr_user_branch_roles`
- `usr_user_branch_memberships`, `usr_role_permissions`
- `usr_user_sessions`

### 5.3 Module ACC — Kế toán

**Phạm vi:** Hệ thống tài khoản (TT200), chứng từ kế toán, sổ cái, số dư đầu kỳ.

**Nguyên tắc:** Mọi nghiệp vụ (bán/mua/thu/chi/lương) đều sinh `acc_journal_vouchers` tự động qua `acc_event_mappings`.

**Bảng chính:**
- `acc_accounts` — Hệ thống tài khoản (TT200)
- `acc_journal_vouchers`, `acc_journal_entries`
- `acc_general_ledger` — Sổ cái theo kỳ
- `acc_opening_balances` — Số dư đầu kỳ
- `acc_event_mappings` — Map sự kiện → tài khoản

**Ánh xạ sự kiện → tài khoản (chính):**

| event_code | Nợ | Có | Module phát |
|------------|----|----|-------------|
| SALE_CREDIT | 131 | 511 | SAL |
| SALE_CASH | 111 | 511 | SAL |
| SALE_COST_OF_GOODS | 632 | 156 | INV |
| SALE_RETURN | 511 | 131 | SAL |
| PURCHASE_CREDIT | 156 | 331 | PUR |
| PURCHASE_CASH | 156 | 111 | PUR |
| PURCHASE_RETURN | 331 | 156 | PUR |
| CASH_RECEIPT_CUSTOMER | 111 | 131 | FND |
| CASH_PAYMENT_SUPPLIER | 331 | 111 | FND |
| PAYROLL_POST_SALES | 641 | 334 | PRL |
| SALARY_PAYMENT_CASH | 334 | 111 | PRL |
| SHIPPING_COST_CREDIT | 641 | 331 | SHP |

### 5.4 Module INV — Kho hàng

**Phạm vi:** Danh mục sản phẩm, biến thể, kho hàng, nhập/xuất/chuyển/điều chỉnh kho, bảng giá nội bộ.

**Phương pháp tính giá:** Bình quân gia quyền di động (Moving Weighted Average).

**Bảng chính:**
- `inv_products`, `inv_product_categories`, `inv_product_variants`
- `inv_warehouses`, `inv_warehouse_inventory`
- `inv_stock_receipts`, `inv_stock_receipt_lines`
- `inv_stock_issues`, `inv_stock_issue_lines`
- `inv_stock_transfers`, `inv_stock_transfer_lines`
- `inv_price_lists`, `inv_price_list_items`

**Công thức giá bình quân:**
```
new_avg_cost = (old_qty × old_avg + new_qty × new_price) / (old_qty + new_qty)
```

**Đồng thời:** `reserved` mechanism + `SELECT FOR UPDATE` tránh xuất quá tồn.

### 5.5 Module SAL — Bán hàng

**Phạm vi:** Đơn đặt hàng, hóa đơn bán, trả hàng, công nợ phải thu, phiếu thu.

**Luồng chính:**
```
Sales Order → Sales Invoice (post) → {
    INV: Stock Issue
    ACC: Journal Voucher (Dr 131, Cr 511 + Dr 632, Cr 156)
    SAL: Customer Receivable
}
```

**Bảng chính:**
- `sal_sales_orders`, `sal_sales_order_lines`
- `sal_sales_invoices`, `sal_sales_invoice_lines`
- `sal_sales_returns`, `sal_sales_return_lines`
- `sal_customer_receivables`
- `sal_customer_receipts`, `sal_customer_receipt_allocations`

### 5.6 Module PUR — Mua hàng

**Phạm vi:** Đặt hàng mua, hóa đơn mua, trả hàng, công nợ phải trả, phiếu chi.

**Luồng chính:**
```
Purchase Order → Purchase Invoice (post) → {
    INV: Stock Receipt (update avg_cost)
    ACC: Journal Voucher (Dr 156, Cr 331)
    PUR: Supplier Payable
}
```

**Bảng chính:**
- `pur_purchase_orders`, `pur_purchase_order_lines`
- `pur_purchase_invoices`, `pur_purchase_invoice_lines`
- `pur_purchase_returns`, `pur_purchase_return_lines`
- `pur_supplier_payables`
- `pur_supplier_payments`, `pur_supplier_payment_allocations`

### 5.7 Module FND — Quỹ

**Phạm vi:** Phiếu thu/chi tiền mặt/ngân hàng, tạm ứng, đối chiếu ngân hàng, số dư quỹ.

**Bảng chính:**
- `fnd_cash_receipts`, `fnd_cash_payments`
- `fnd_fund_balances` — Số dư quỹ theo kỳ
- `fnd_bank_reconciliations`
- `fnd_advance_settlements` — Quyết toán tạm ứng

**Liên kết:** `sal_customer_receipts.cash_receipt_id → fnd_cash_receipts.id` và `pur_supplier_payments.cash_payment_id → fnd_cash_payments.id`

### 5.8 Module PRL — Lương

**Phạm vi:** Hồ sơ nhân viên, hợp đồng, bảng công, tính lương (BHXH/BHYT/BHTN/TNCN), tạm ứng lương.

**Luồng chính:**
```
Attendance Sheet (bảng công) →
Payroll Run (kỳ lương) → {
    PRL: Employee Payable
    FND: Cash Payment (chi lương)
    ACC: Journal Voucher (Dr 641, Cr 334 → Dr 334, Cr 111)
}
```

**Bảng chính:**
- `prl_employees` (extends `sys_profiles`)
- `prl_employment_contracts`, `prl_contract_salary_items`
- `prl_attendance_sheets`, `prl_attendance_records`
- `prl_payroll_runs`, `prl_payroll_records`, `prl_payroll_record_lines`
- `prl_salary_advances`, `prl_employee_payables`

### 5.9 Module SHP — Vận chuyển

**Phạm vi:** Đơn vị vận chuyển, đơn giao hàng, tracking, hoàn hàng, đối soát phí.

**Luồng chính:**
```
Sales Order/Invoice → Shipping Order → {
    [Giao thành công] → update SAL status
    [Hoàn hàng]      → Return Shipment → INV: Stock Receipt → SAL: Sales Return
    [Đối soát phí]   → Shipping Reconciliation → PUR: Purchase Invoice (phí VC)
}
```

**Bảng chính:**
- `shp_carriers` (liên kết `sys_profiles.profile_id`)
- `shp_orders`, `shp_order_items`
- `shp_tracking`, `shp_return_shipments`
- `shp_costs`, `shp_reconciliations`, `shp_reconciliation_lines`

### 5.10 Module AUD — Audit Log

**Phạm vi:** Ghi nhật ký mọi hành động người dùng theo cơ chế 2 giai đoạn.

**Pattern:**
```
Module → aud_module_queue (pending) → [Scheduler 5min] → aud_logs (permanent)
```

**Bảng chính:**
- `aud_module_queue` — Hàng đợi tạm (trạng thái pending/sent/failed)
- `aud_logs` — Log chính thức (append-only)
- `aud_field_changes` — Chi tiết thay đổi từng field
- `aud_scheduler_runs` — Lịch sử chạy scheduler

### 5.11 Module BUS — Business Events

**Phạm vi:** Hàng đợi sự kiện liên module, đảm bảo cross-module events đều xảy ra.

**Bảng chính:**
- `bus_event_queue` — Hàng đợi sự kiện (INVOICE_POSTED, STOCK_ISSUED...)

---

## 6. LUỒNG SỰ KIỆN LIÊN MODULE

### 6.1 Hóa đơn bán được post

```
SAL: UPDATE sal_sales_invoices SET is_posted=1
    → INSERT bus_event_queue (INVOICE_POSTED, sales, invoice_id)
    → INSERT sal_customer_receivables
  
[Scheduler processes INVOICE_POSTED]:
    → INV: INSERT inv_stock_issues (source=sales_invoice)
           UPDATE inv_warehouse_inventory (qty -= quantity)
    → ACC: INSERT acc_journal_vouchers + acc_journal_entries
           (Dr 131 Cr 511) + (Dr 632 Cr 156)
```

### 6.2 Thu tiền khách hàng

```
SAL: INSERT sal_customer_receipts
FND: INSERT fnd_cash_receipts (cash_receipt_id liên kết)
    → UPDATE sal_customer_receipt_allocations
    → UPDATE sal_customer_receivables.amount_paid / amount_remaining
    → ACC: Journal (Dr 111 Cr 131)
```

### 6.3 Hóa đơn mua được post

```
PUR: UPDATE pur_purchase_invoices SET is_posted=1
    → INSERT bus_event_queue (PURCHASE_INVOICE_POSTED)
    → INSERT pur_supplier_payables

[Scheduler processes]:
    → INV: INSERT inv_stock_receipts
           UPDATE inv_warehouse_inventory (qty += qty, recalc avg_cost)
    → ACC: Journal (Dr 156 Cr 331)
```

### 6.4 Giao hàng hoàn

```
SHP: INSERT shp_return_shipments
    → INSERT bus_event_queue (SHIPMENT_RETURNED)

[Scheduler processes]:
    → INV: INSERT inv_stock_receipts (hàng hoàn về kho)
    → SAL: INSERT sal_sales_returns (nếu cần hoàn tiền KH)
    → ACC: Đảo bút toán
```

---

## 7. RÀNG BUỘC TOÀN VẸN DỮ LIỆU

### 7.1 Ràng buộc bắt buộc

| Ràng buộc | Kiểm tra tại |
|-----------|-------------|
| Quỹ TM = TK 111 | Batch job cuối tháng |
| Công nợ KH = TK 131 | Batch job + View |
| Công nợ NCC = TK 331 | Batch job + View |
| Lương NV = TK 334 | Batch job + View |
| Tồn kho ≥ 0 | DB CHECK + SELECT FOR UPDATE |
| Hóa đơn total hợp lệ | DB CHECK |
| Tồn kho = TK 156 | Batch job cuối kỳ |

### 7.2 Stored Procedure kiểm tra

```sql
CALL sp_reconcile_all(fiscal_year, fiscal_period, branch_id);
-- Trả về danh sách chênh lệch nếu có
```

---

## 8. KIẾN TRÚC DATABASE

### 8.1 Prefix chuẩn

| Prefix | Module | Số bảng |
|--------|--------|:-------:|
| `sys_` | Shared/Profile | 9 |
| `usr_` | User/Auth | 8 |
| `acc_` | Accounting | 6 |
| `inv_` | Inventory | 13 |
| `sal_` | Sales | 9 |
| `pur_` | Purchase | 9 |
| `fnd_` | Fund/Cash | 5 |
| `prl_` | Payroll | 14 |
| `shp_` | Shipping | 9 |
| `aud_` | Audit | 4 |
| `bus_` | Business Events | 1 |
| `api_` | API/Integration | 8 |
| **Tổng** | | **95** |

### 8.2 Quy ước chung

- **PK**: `id CHAR(36) NOT NULL` — UUID v4
- **Audit columns** (bảng chính): `created_by`, `created_at`, `updated_by`, `updated_at`, `is_active`
- **Số tiền**: `DECIMAL(18,4)`
- **Số lượng**: `DECIMAL(18,4)`
- **Tỷ lệ**: `DECIMAL(10,6)`
- **FK**: Tên rõ nghĩa (`customer_id`, `profile_id`, `branch_id`)
- **Delta sync**: bảng expose API thêm `sync_status`, `deleted_at`, `INDEX idx_updated_at`

### 8.3 Sơ đồ quan hệ tổng quát

```
sys_branches ─────────────────────────────────── (branch_id FK trên tất cả bảng giao dịch)
sys_profiles ─── sys_profile_types (pivot loại)
    │
    ├── usr_users.profile_id
    ├── prl_employees.id (extends)
    └── shp_carriers.profile_id (optional)

acc_accounts ← acc_journal_entries.account_number
acc_journal_vouchers ← acc_journal_entries ← acc_event_mappings (config)

inv_products ← inv_warehouse_inventory ← inv_stock_receipts/issues
sal_sales_invoices → inv_stock_issues (source_document)
pur_purchase_invoices → inv_stock_receipts (source_document)

sal_customer_receivables → sal_customer_receipt_allocations ← sal_customer_receipts
                                                                    └── fnd_cash_receipts
pur_supplier_payables → pur_supplier_payment_allocations ← pur_supplier_payments
                                                                └── fnd_cash_payments

shp_orders → (source: sal_sales_orders/sal_sales_invoices)
shp_return_shipments → inv_stock_receipts (hàng hoàn)

bus_event_queue ← [SAL, PUR, INV, SHP, PRL] (phát sự kiện)
aud_module_queue ← [tất cả module] (ghi audit)
aud_logs ← aud_module_queue (scheduler ghi)
```

---

## 9. AUDIT & MONITORING

### 9.1 Staged Audit Pattern

```
Giai đoạn 1 (trong TX): Module → aud_module_queue (status=pending)
Giai đoạn 2 (scheduler mỗi 5 phút): queue → aud_logs + aud_field_changes
Xác nhận: aud_module_queue.sent_at, audit_log_id, status=sent
Retry: exponential backoff (1,2,4,8,16 phút)
```

### 9.2 Actions được audit

Tất cả actions: `create`, `update`, `delete`, `approve`, `post`, `cancel`, `login`, `logout`

### 9.3 Retention

- `aud_module_queue` (sent): giữ 30 ngày, sau đó purge
- `aud_logs`: giữ 2 năm, sau đó archive
- `aud_field_changes`: cùng với `aud_logs`

---

## 10. API & TÍCH HỢP NGOÀI

### 10.1 Authentication

- **ERP Internal**: JWT Bearer token, verify qua `usr_user_sessions.token_hash`
- **External API**: OAuth2 Client Credentials, verify qua `api_clients` + `api_tokens`

### 10.2 Delta Sync

- Bảng expose API có `sync_status`, `deleted_at`, `INDEX idx_updated_at`
- `api_sync_states` lưu `last_modified_from` cho mỗi entity
- `api_external_id_mappings` map UUID nội bộ ↔ ID ngoài (KiotViet, Sendo...)

### 10.3 Webhook Outbound

- `api_webhook_subscriptions` — đăng ký URL nhận event
- `api_webhook_delivery_logs` — lịch sử gửi + retry
- Events: `product.update`, `stock.update`, `branch.update`, `price_book.update`...

---

## 11. YÊU CẦU PHI CHỨC NĂNG

### 11.1 Hiệu năng

| Tải | Yêu cầu |
|-----|---------|
| API response time | < 300ms cho 95% request |
| DB query thông thường | < 100ms |
| Report phức tạp | < 3 giây |
| Webhook delivery | Trong vòng 60 giây |

### 11.2 Concurrency — Tồn kho

```
1. reserved += quantity (ngay khi tạo order)
2. SELECT FOR UPDATE khi xuất kho thực tế
3. CHECK CONSTRAINT quantity_on_hand >= 0
4. UNIQUE KEY trên (product_id, warehouse_id, unit_id, variant_id)
```

### 11.3 Bảo mật

- Password hash: bcrypt cost >= 12
- Token hash: SHA-256
- API secret: bcrypt hash
- Webhook HMAC-SHA256
- Rate limiting tại API layer
- SQL injection: prepared statements bắt buộc

### 11.4 Data Integrity

- Mọi bảng giao dịch có `branch_id` bắt buộc
- FK với ON DELETE CASCADE cho detail records
- FK với ON DELETE RESTRICT cho master records
- Không hard delete — dùng `is_active=0` + `deleted_at`

### 11.5 Backup & Recovery

- Backup hàng ngày (mysqldump / XtraBackup)
- Point-in-time recovery qua binary log
- RTO < 4 giờ, RPO < 24 giờ
