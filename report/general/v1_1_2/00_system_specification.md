# ĐẶC TẢ HỆ THỐNG TS PORTAL — TOÀN BỘ
**Phiên bản:** v1.1.2
**Ngày:** 20/04/2026
**Tài liệu:** Mô tả toàn diện kiến trúc, nghiệp vụ, dữ liệu và tích hợp

---

## MỤC LỤC

1. [Tổng quan hệ thống](#1-tổng-quan-hệ-thống)
2. [Kiến trúc module](#2-kiến-trúc-module)
3. [Hệ thống Profile](#3-hệ-thống-profile)
4. [Hệ thống phân quyền](#4-hệ-thống-phân-quyền)
5. [Các module nghiệp vụ](#5-các-module-nghiệp-vụ)
6. [Luồng sự kiện & Tự động hóa](#6-luồng-sự-kiện--tự-động-hóa)
7. [Module Notification (NTF)](#7-module-notification-ntf)
8. [Ràng buộc toàn vẹn dữ liệu](#8-ràng-buộc-toàn-vẹn-dữ-liệu)
9. [Kiến trúc database](#9-kiến-trúc-database)
10. [Audit & Monitoring](#10-audit--monitoring)
11. [API & Tích hợp ngoài](#11-api--tích-hợp-ngoài)
12. [Yêu cầu phi chức năng](#12-yêu-cầu-phi-chức-năng)

---

## 1. TỔNG QUAN HỆ THỐNG

### 1.1 Mục tiêu

TS Portal là hệ thống ERP cho doanh nghiệp vừa và nhỏ tại Việt Nam, hỗ trợ:
- Quản lý báo giá / bán hàng / mua hàng / kho / lương / vận chuyển
- Kế toán tự động theo Thông tư 200/2014 (Bộ Tài chính) và Nghị định 99
- Đa chi nhánh, đa kho, phân quyền linh hoạt theo vai trò và nhóm
- Hệ thống thông báo realtime dựa trên sự kiện nghiệp vụ
- Tích hợp API với hệ thống ngoài

### 1.2 Thông tin kỹ thuật

| Thông số | Giá trị |
|----------|---------|
| RDBMS | MySQL 8.x / MariaDB 10.x |
| Charset | utf8mb4 / utf8mb4_unicode_ci |
| Storage | InnoDB |
| PK | UUID CHAR(36) |
| Số bảng | ~107 (v1.1.2) |
| Môi trường | XAMPP / Linux |

### 1.3 Nguyên tắc thiết kế

1. **Tách biệt module**: Mỗi module chịu trách nhiệm cho domain riêng
2. **Profile thống nhất**: Mọi đối tượng (KH, NCC, NV, VC) đều từ `sys_profiles`
3. **Event-driven**: Sự kiện liên module qua `bus_event_queue` + Eventual Consistency
4. **Idempotency**: Xử lý event không trùng lặp qua `idempotency_key`
5. **Audit staged**: Log qua hàng đợi, không ảnh hưởng transaction chính
6. **Kế toán tự động**: Mọi nghiệp vụ sinh journal voucher qua event_mappings
7. **Soft delete**: `is_active=0` thay vì xóa cứng
8. **Config-driven notifications**: Thông báo cấu hình theo sự kiện, không hard-code

---

## 2. KIẾN TRÚC MODULE

### 2.1 Sơ đồ module v1.1.2

```
┌────────────────────────────────────────────────────────────────────────┐
│                          TS PORTAL v1.1.2                               │
├──────────┬─────────────┬────────────┬──────────┬──────────┬────────────┤
│  SYS     │     USR     │    BUS     │    AUD   │   API    │    NTF     │
│ (Shared) │  (User/Auth)│  (Events)  │  (Audit) │ (Integ.) │  (Notify)  │
├──────────┴─────────────┴────────────┴──────────┴──────────┴────────────┤
│                    ACC (Accounting — Kế toán)                           │
├────────────────────────────────────────────────────────────────────────┤
│  INV (Inventory)  │  SAL (Sales/Quotation) │  PUR (Purchase)           │
├───────────────────┴────────────────────────┴────────────────────────── ┤
│       FND (Fund/Cash+Bank)  │  PRL (Payroll)  │ SHP (Shipping)         │
└────────────────────────────┴─────────────────┴────────────────────────┘
```

### 2.2 Phụ thuộc module

```
SYS ← (tất cả module dùng sys_profiles, sys_branches, inv_warehouses)
USR ← (tất cả module kiểm tra quyền)
ACC ← SAL, PUR, FND, PRL, SHP, INV (sinh journal voucher)
INV ← SAL, PUR, SHP (tạo stock_issue / stock_receipt)
SAL → FND (customer_receipt → cash_receipt)
PUR → FND (supplier_payment → cash_payment)
PRL → FND (salary_payment → cash_payment)
SHP → SAL (shipping từ sal_quotations/sales_invoices)
SHP → INV (return_shipment → stock_receipt)
BUS ← (tất cả module phát sự kiện)
NTF ← BUS (subscribe các event để gửi thông báo)
AUD ← (tất cả module ghi audit)
```

---

## 3. HỆ THỐNG PROFILE

### 3.1 Cấu trúc tổ chức

```
Tổ chức
  └── Chi nhánh (sys_branches) — 1..*
        └── Kho (inv_warehouses) — 1..*
        └── Profile (sys_profiles) — 0..*
              └── Profile Types (sys_profile_types) — pivot
              └── Profile Groups (sys_profile_group_members) — pivot
```

### 3.2 Loại profile

| type_code | Mô tả | Module chính | Ứng dụng |
|-----------|-------|--------------|---------|
| `CUSTOMER` | Khách hàng | SAL | Hóa đơn bán, báo giá, công nợ KH |
| `SUPPLIER` | Nhà cung cấp | PUR | Hóa đơn mua, công nợ NCC |
| `EMPLOYEE` | Nhân viên | PRL, USR | Lương, tài khoản user |
| `CARRIER` | Đơn vị vận chuyển | SHP | Đơn giao hàng, phí VC |
| `OTHER` | Khác | FND | Thu/chi khác |

### 3.3 Nhóm Profile — ứng dụng

| applies_to | Dùng cho | Ví dụ |
|-----------|---------|-------|
| `CUSTOMER` | Bảng giá theo nhóm KH | Khách VIP, Khách lẻ, Khách sỉ |
| `SUPPLIER` | Phân loại NCC | NCC cấp A, NCC thứ cấp |
| `EMPLOYEE` | Cấu trúc lương theo nhóm NV | NV kinh doanh, NV hành chính |
| `ALL` | Phân loại chung | Nhóm nội bộ |

---

## 4. HỆ THỐNG PHÂN QUYỀN

### 4.1 Mô hình 3 cấp

```
Module → Feature → Action
Ví dụ: inv.product.update_image
```

### 4.2 Công thức quyền hiệu lực (v1.1.2)

```
Quyền hiệu lực = UNION(
    org_role_permissions       — role cấp toàn tổ chức
    branch_role_permissions    — role cấp chi nhánh hiện tại
    group_role_permissions     — role từ nhóm user
    custom_grant_permissions   — quyền gán riêng lẻ
) MINUS custom_deny_permissions
```

**Quy tắc ưu tiên:** Custom DENY > Custom GRANT > Role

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

---

## 5. CÁC MODULE NGHIỆP VỤ

### 5.1 SYS — Dữ liệu dùng chung

Quản lý: chi nhánh, kho (thuộc chi nhánh), profile, nhóm profile, ngân hàng, tiền tệ, chính sách tồn kho.

### 5.2 USR — Người dùng & Phân quyền

Quản lý: tài khoản, role, nhóm user (`usr_user_groups`), quyền tùy chỉnh (`usr_user_custom_permissions`), phiên đăng nhập.

### 5.3 ACC — Kế toán

Hệ thống TK 4 cấp theo Nghị định 99. Cấp 4 doanh nghiệp tự tạo. Thêm `acc_transaction_types` cho nhập thủ công. Event mappings phân biệt SALE_CASH / SALE_CREDIT / SALE_BANK.

### 5.4 INV — Kho hàng

Bảng giá theo nhóm (customer_group / employee_group / branch). Cơ chế reversal cho phiếu đã xác nhận. Chính sách tồn kho âm per chi nhánh. Xuất dùng nội bộ + gia công.

### 5.5 SAL — Bán hàng (Báo giá)

"Đơn bán hàng" → "Báo giá" (`sal_quotations`). Tự động hóa: TM → xuất kho + phiếu thu ngay lập tức. Báo cáo tách trả hàng/công nợ; thêm doanh thu theo NV; bỏ tuổi nợ.

### 5.6 PUR — Mua hàng

Quy trình PO hoàn toàn mới: Yêu cầu mua (`pur_purchase_requests`) → Tổng hợp → PO. Báo cáo chỉ giữ công nợ phải trả.

### 5.7 FND — Quỹ

Hỗ trợ cả tiền mặt (TK 111) và ngân hàng (TK 112). Bỏ workflow duyệt phiếu chi, bỏ tạm ứng riêng, bỏ đối chiếu ngân hàng.

### 5.8 PRL — Lương

"Hợp đồng lao động" → "Cấu trúc lương" (`prl_salary_structures`). Công thức đầy đủ: gross → BHXH/BHYT/BHTN → TNCN → net. Biểu thuế TNCN 7 bậc trong `prl_tax_brackets`.

### 5.9 SHP — Vận chuyển *(không thay đổi)*

Vận chuyển, tracking, hoàn hàng, đối soát phí VC.

### 5.10 AUD — Audit Log *(không thay đổi)*

Staged pattern: module → aud_module_queue → aud_logs.

### 5.11 BUS — Business Events *(cập nhật)*

Thêm `idempotency_key`, `next_retry_at`, `max_attempts`. Thêm `bus_processed_events` để tracking. Dead Letter Queue cho sự kiện thất bại vĩnh viễn.

### 5.12 NTF — Notifications *(MỚI)*

Config-driven. Trigger từ BUS events. Đa kênh: in-app, email, webhook. Recipient: role / group / user / dynamic.

---

## 6. LUỒNG SỰ KIỆN & TỰ ĐỘNG HÓA

### 6.1 Bán hàng tiền mặt (tự động hoàn toàn)

```
SAL: POST /invoices/:id/post (payment_method=cash)
  [Trong cùng 1 DB Transaction]:
    1. UPDATE sal_sales_invoices SET is_posted=1, status=PAID
    2. INSERT inv_stock_issues + UPDATE inv_warehouse_inventory
    3. INSERT fnd_cash_receipts (payment_method=cash)
    4. INSERT sal_customer_receipts (cash_receipt_id)
    5. INSERT bus_event_queue (SALE_CASH, idempotency_key=SHA256(...))
  COMMIT

[BUS Scheduler ~30s]:
    → ACC: INSERT acc_journal_vouchers (Dr 111, Cr 511; Dr 632, Cr 156)
    → NTF: INSERT ntf_notifications (nếu có config INVOICE_POSTED)
```

### 6.2 Bán hàng công nợ

```
SAL: ghi sổ hóa đơn công nợ
  [Trong cùng 1 TX]:
    1. UPDATE sal_sales_invoices SET is_posted=1
    2. INSERT sal_customer_receivables
    3. INSERT bus_event_queue (SALE_CREDIT)
  COMMIT

[BUS Scheduler]:
    → INV: INSERT inv_stock_issues (xuất kho)
    → ACC: Dr 131, Cr 511; Dr 632, Cr 156
    → NTF: Thông báo (nếu có config)
```

### 6.3 Mua hàng từ yêu cầu

```
NV: INSERT pur_purchase_requests + lines
QL: Xem tổng hợp → tạo PO từ requests
  INSERT pur_purchase_orders (created_from_requests=1)
  INSERT pur_purchase_order_sources (liên kết)
  UPDATE pur_purchase_request_lines.status = 'Đã thêm vào PO'

QL/KT: Ghi sổ hóa đơn mua
  → INV: nhập kho + giá bình quân
  → ACC: Dr 156, Cr 331/111/112
  → FND: phiếu chi (nếu TM hoặc CK)
```

### 6.4 Hủy hóa đơn đã ghi sổ

```
SAL: phát INVOICE_CANCELLED
[BUS Scheduler]:
  → INV: Tạo inv_stock_receipts (reversal_of_id = issue_id gốc)
         UPDATE inv_warehouse_inventory (qty += qty_gốc, recalc avg)
         UPDATE inv_stock_issues.cancellation_status = 'reversed'
  → ACC: Tạo chứng từ đảo
  → NTF: Thông báo hủy hóa đơn
```

---

## 7. MODULE NOTIFICATION (NTF)

### 7.1 Kiến trúc

```
BUS Event (done) → NTF Handler → ntf_configs lookup → Resolve recipients
  → ntf_notifications (in-app, đồng bộ)
  → ntf_delivery_logs (email/webhook, bất đồng bộ)
```

### 7.2 Events có thể cấu hình thông báo

| Event | Người nhận thường gặp |
|-------|---------------------|
| INVOICE_POSTED | BRANCH_MANAGER (nếu lớn), creator |
| PURCHASE_INVOICE_POSTED | ACCOUNTANT |
| STOCK_NEGATIVE | WAREHOUSE_STAFF, BRANCH_MANAGER |
| STOCK_BELOW_MIN | WAREHOUSE_STAFF |
| PAYROLL_POSTED | PAYROLL_STAFF, employees |
| INVOICE_CANCELLED | creator, BRANCH_MANAGER |
| SHIPMENT_RETURNED | WAREHOUSE_STAFF, SALES_STAFF |

---

## 8. RÀNG BUỘC TOÀN VẸN DỮ LIỆU

| Ràng buộc | Kiểm tra |
|-----------|---------|
| Quỹ TM = TK 111 | View v_fund_vs_accounting_check |
| Quỹ NH = TK 112 | View v_fund_vs_accounting_check |
| Công nợ KH = TK 131 | View v_receivable_vs_gl |
| Công nợ NCC = TK 331 | Batch job |
| Lương NV = TK 334 | Batch job |
| BHXH = TK 338 | Batch job |
| TNCN = TK 3335 | Batch job |
| Tồn kho ≥ 0 | DB CHECK (hoặc policy) + SELECT FOR UPDATE |
| Tồn kho = TK 156 | Batch job cuối kỳ |
| Hóa đơn total hợp lệ | DB CHECK |

---

## 9. KIẾN TRÚC DATABASE

### 9.1 Prefix chuẩn (v1.1.2)

| Prefix | Module | Số bảng |
|--------|--------|:-------:|
| `sys_` | Shared/Profile | 11 |
| `usr_` | User/Auth | 12 |
| `acc_` | Accounting | 8 |
| `inv_` | Inventory | 18 |
| `sal_` | Sales/Quotation | 9 |
| `pur_` | Purchase | 12 |
| `fnd_` | Fund/Cash+Bank | 3 |
| `prl_` | Payroll | 14 |
| `shp_` | Shipping | 9 |
| `aud_` | Audit | 4 |
| `bus_` | Business Events | 2 |
| `ntf_` | Notification | 4 |
| `api_` | API/Integration | 8 |
| **Tổng** | | **~114** |

### 9.2 Quy ước chung

- **PK**: `id CHAR(36) NOT NULL` — UUID v4
- **Audit columns**: `created_by`, `created_at`, `updated_by`, `updated_at`, `is_active`
- **Số tiền**: `DECIMAL(18,4)`
- **Số lượng**: `DECIMAL(18,4)`
- **Tỷ lệ**: `DECIMAL(10,6)` / `DECIMAL(5,4)`
- **FK**: Tên rõ nghĩa, không dùng số nguyên thay UUID
- **Soft delete**: `is_active=0` + `deleted_at`

---

## 10. AUDIT & MONITORING

### 10.1 Staged Audit Pattern *(không đổi từ v1.1)*

```
Module → aud_module_queue (pending) → [Scheduler 5 phút] → aud_logs
Retry: exponential backoff (1,2,4,8,16 phút)
```

### 10.2 BUS Monitoring (mới v1.1.2)

- Alert khi `status=pending > 100` rows
- Alert khi `status=dead > 0`
- Dashboard: throughput events/phút, latency trung bình

---

## 11. API & TÍCH HỢP NGOÀI *(không đổi từ v1.1)*

- JWT Bearer cho ERP internal; OAuth2 cho external
- Delta sync: `sync_status`, `deleted_at`, `INDEX idx_updated_at`
- Webhook outbound: `api_webhook_subscriptions`

---

## 12. YÊU CẦU PHI CHỨC NĂNG

| Hạng mục | Yêu cầu |
|----------|---------|
| API response | < 300ms cho 95% request |
| DB query thường | < 100ms |
| Report phức tạp | < 3 giây |
| BUS processing latency | < 60 giây (normal), < 5 phút (retry) |
| NTF in-app latency | < 60 giây |
| Password hash | bcrypt cost ≥ 12 |
| SQL injection | Prepared statements bắt buộc |
| Backup | Daily; RTO < 4h; RPO < 24h |
