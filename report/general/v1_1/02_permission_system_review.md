# KIỂM TRA & TỔNG HỢP HỆ THỐNG PHÂN QUYỀN
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026  
**Tham khảo:** modules/user/v1_1 | soft_requirements.txt §II

---

## I. YÊU CẦU

> Kiểm tra tổng hợp quyền của các module theo ba cấp: **module → feature → action**

---

## II. THIẾT KẾ HIỆN TẠI

### 2.1 Cấu trúc quyền

```
permissions.code = "{module}.{resource}.{action}"
Ví dụ: "sales.invoice.approve"
```

**Ba cấp hiện tại:**
- Cấp 1 — **module**: `sales`, `purchase`, `stock`, `cash`, `payroll`, `shipping`, `user`, `api`
- Cấp 2 — **resource** (= feature): `order`, `invoice`, `return`, `receivable`, `receipt`...
- Cấp 3 — **action**: `view`, `create`, `edit`, `delete`, `approve`, `post`, `cancel`, `export`

Thiết kế này **khớp với yêu cầu** module→feature→action. Thuật ngữ `resource` trong DB = `feature` theo yêu cầu.

### 2.2 Mô hình gán quyền (2 cấp)

```
user_org_roles  (scope=org)   → roles → role_permissions → permissions
user_branch_roles (scope=branch) → roles → role_permissions → permissions
```

**Query quyền hiệu lực:**
```sql
SELECT DISTINCT p.code
FROM permissions p
JOIN role_permissions rp ON rp.permission_id = p.id
WHERE rp.role_id IN (
    SELECT role_id FROM usr_user_org_roles    WHERE user_id = :uid
    UNION
    SELECT role_id FROM usr_user_branch_roles WHERE user_id = :uid AND branch_id = :bid
);
```

---

## III. MA TRẬN QUYỀN ĐẦY ĐỦ THEO MODULE

### 3.1 Module SALES (Bán hàng)

| Feature | view | create | edit | delete | approve | post | cancel | export |
|---------|:----:|:------:|:----:|:------:|:-------:|:----:|:------:|:------:|
| sales.order | ✓ | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ |
| sales.invoice | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ | ✓ |
| sales.return | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ | ✓ |
| sales.receivable | ✓ | - | - | - | - | - | - | ✓ |
| sales.receipt | ✓ | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ |
| sales.price_list | ✓ | ✓ | ✓ | ✓ | - | - | - | ✓ |
| sales.report | ✓ | - | - | - | - | - | - | ✓ |

### 3.2 Module PURCHASE (Mua hàng)

| Feature | view | create | edit | delete | approve | post | cancel | export |
|---------|:----:|:------:|:----:|:------:|:-------:|:----:|:------:|:------:|
| purchase.order | ✓ | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ |
| purchase.invoice | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ | ✓ |
| purchase.return | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ | ✓ |
| purchase.payable | ✓ | - | - | - | - | - | - | ✓ |
| purchase.payment | ✓ | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ |
| purchase.report | ✓ | - | - | - | - | - | - | ✓ |

### 3.3 Module STOCK (Kho hàng)

| Feature | view | create | edit | delete | approve | post | cancel | export |
|---------|:----:|:------:|:----:|:------:|:-------:|:----:|:------:|:------:|
| stock.product | ✓ | ✓ | ✓ | ✓ | - | - | - | ✓ |
| stock.warehouse | ✓ | ✓ | ✓ | ✓ | - | - | - | - |
| stock.receipt | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ | ✓ |
| stock.issue | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ | ✓ |
| stock.transfer | ✓ | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ |
| stock.adjustment | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | - | ✓ |
| stock.inventory_report | ✓ | - | - | - | - | - | - | ✓ |
| stock.price_list | ✓ | ✓ | ✓ | ✓ | - | - | - | ✓ |

### 3.4 Module CASH/FUND (Quỹ)

| Feature | view | create | edit | delete | approve | post | cancel | export |
|---------|:----:|:------:|:----:|:------:|:-------:|:----:|:------:|:------:|
| cash.receipt | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| cash.payment | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| cash.advance | ✓ | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ |
| cash.bank_reconciliation | ✓ | ✓ | ✓ | - | ✓ | - | - | ✓ |
| cash.fund_balance | ✓ | - | - | - | - | - | - | ✓ |
| cash.report | ✓ | - | - | - | - | - | - | ✓ |

### 3.5 Module PAYROLL (Lương)

| Feature | view | create | edit | delete | approve | post | cancel | export |
|---------|:----:|:------:|:----:|:------:|:-------:|:----:|:------:|:------:|
| payroll.employee | ✓ | ✓ | ✓ | ✓ | - | - | - | ✓ |
| payroll.contract | ✓ | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ |
| payroll.attendance | ✓ | ✓ | ✓ | - | ✓ | - | - | ✓ |
| payroll.run | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| payroll.advance | ✓ | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ |
| payroll.report | ✓ | - | - | - | - | - | - | ✓ |
| payroll.si_config | ✓ | ✓ | ✓ | - | - | - | - | - |

### 3.6 Module SHIPPING (Vận chuyển)

| Feature | view | create | edit | delete | approve | post | cancel | export |
|---------|:----:|:------:|:----:|:------:|:-------:|:----:|:------:|:------:|
| shipping.carrier | ✓ | ✓ | ✓ | ✓ | - | - | - | - |
| shipping.order | ✓ | ✓ | ✓ | ✓ | - | - | ✓ | ✓ |
| shipping.return | ✓ | ✓ | ✓ | ✓ | ✓ | - | ✓ | ✓ |
| shipping.reconciliation | ✓ | ✓ | ✓ | - | ✓ | ✓ | ✓ | ✓ |
| shipping.report | ✓ | - | - | - | - | - | - | ✓ |

### 3.7 Module ACCOUNTING (Kế toán)

| Feature | view | create | edit | delete | approve | post | cancel | export |
|---------|:----:|:------:|:----:|:------:|:-------:|:----:|:------:|:------:|
| accounting.account | ✓ | ✓ | ✓ | ✓ | - | - | - | ✓ |
| accounting.journal | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| accounting.ledger | ✓ | - | - | - | - | - | - | ✓ |
| accounting.opening_balance | ✓ | ✓ | ✓ | - | ✓ | - | - | - |
| accounting.report | ✓ | - | - | - | - | - | - | ✓ |
| accounting.period_close | ✓ | - | - | - | ✓ | - | - | - |

### 3.8 Module USER (Người dùng)

| Feature | view | create | edit | delete | manage | reset_pwd | export |
|---------|:----:|:------:|:----:|:------:|:------:|:---------:|:------:|
| user.account | ✓ | ✓ | ✓ | - | - | ✓ | ✓ |
| user.role | ✓ | ✓ | ✓ | ✓ | ✓ | - | - |
| user.permission | ✓ | - | - | - | ✓ | - | - |
| user.session | ✓ | - | - | ✓ | - | - | - |
| user.profile | ✓ | - | ✓ | - | - | - | - |
| user.branch | ✓ | ✓ | ✓ | - | - | - | - |

### 3.9 Module AUDIT (Nhật ký)

| Feature | view | export | purge |
|---------|:----:|:------:|:-----:|
| audit.log | ✓ | ✓ | - |
| audit.field_change | ✓ | ✓ | - |
| audit.purge | - | - | ✓ |

---

## IV. PHÂN QUYỀN THEO ROLE

### 4.1 Bảng role hiệu lực

| Role | Modules được phép |
|------|-------------------|
| `ORG_ADMIN` | Tất cả — full access |
| `BRANCH_MANAGER` | Tất cả module của branch — full access |
| `ACCOUNTANT` | accounting (full), cash (full), sales.receivable, purchase.payable, payroll.report |
| `WAREHOUSE_STAFF` | stock (full), sales.invoice.view, purchase.invoice.view |
| `SALES_STAFF` | sales (full trừ post/cancel), stock.product.view, stock.inventory_report.view |
| `PURCHASE_STAFF` | purchase (full trừ post), stock.receipt.create, stock.product.view |
| `PAYROLL_STAFF` | payroll (full trừ si_config), user.account.view |
| `SHIPPING_STAFF` | shipping (full trừ reconciliation.approve) |
| `ORG_VIEWER` | *.report.view + *.ledger.view tất cả module |
| `VIEWER` | *.report.view trong branch |

### 4.2 Gợi ý seed SQL cho tất cả permissions

```sql
-- Module SALES
INSERT INTO usr_permissions (id, module, resource, action, code, description) VALUES
(UUID(),'sales','order','view',    'sales.order.view',     'Xem đơn bán hàng'),
(UUID(),'sales','order','create',  'sales.order.create',   'Tạo đơn bán hàng'),
(UUID(),'sales','order','edit',    'sales.order.edit',     'Sửa đơn bán hàng'),
(UUID(),'sales','order','cancel',  'sales.order.cancel',   'Hủy đơn bán hàng'),
(UUID(),'sales','order','approve', 'sales.order.approve',  'Duyệt đơn bán hàng'),
(UUID(),'sales','invoice','view',  'sales.invoice.view',   'Xem hóa đơn bán'),
(UUID(),'sales','invoice','create','sales.invoice.create', 'Tạo hóa đơn bán'),
(UUID(),'sales','invoice','edit',  'sales.invoice.edit',   'Sửa hóa đơn bán'),
(UUID(),'sales','invoice','post',  'sales.invoice.post',   'Hạch toán hóa đơn bán'),
(UUID(),'sales','invoice','cancel','sales.invoice.cancel', 'Hủy hóa đơn bán'),
(UUID(),'sales','invoice','export','sales.invoice.export', 'Xuất hóa đơn bán'),
(UUID(),'sales','receipt','view',  'sales.receipt.view',   'Xem phiếu thu'),
(UUID(),'sales','receipt','create','sales.receipt.create', 'Tạo phiếu thu'),
(UUID(),'sales','receipt','approve','sales.receipt.approve','Duyệt phiếu thu'),
(UUID(),'sales','receivable','view','sales.receivable.view','Xem công nợ phải thu'),
(UUID(),'sales','report','view',   'sales.report.view',    'Xem báo cáo bán hàng');
-- [Tương tự cho purchase, stock, cash, payroll, shipping, accounting, user, audit]
```

---

## V. CÁC VẤN ĐỀ CẦN BỔ SUNG

### 5.1 Thiếu permission cho module ACCOUNTING

Module kế toán hiện tại chưa có seed permissions trong modules/accounts. Cần bổ sung:
- `accounting.account.*` — quản lý hệ thống tài khoản
- `accounting.journal.*` — quản lý chứng từ kế toán
- `accounting.period_close.*` — khóa kỳ kế toán

### 5.2 Thiếu action `export` ở nhiều feature

Action `export` (xuất Excel/PDF) cần được xác định rõ vì đây là quyền nhạy cảm (dữ liệu công nợ, lương...).

### 5.3 Cần thêm action `approve` cho payroll.run

Hiện tại `payroll_runs.status` có trạng thái `Đã duyệt` nhưng chưa có permission `payroll.run.approve`.

### 5.4 Thiếu action `purge` cho audit

Audit log cần quyền xóa/lưu trữ log cũ (purge) chỉ dành cho system admin.

---

## VI. KIỂM TRA TÍNH NHẤT QUÁN

| Kiểm tra | Kết quả |
|----------|---------|
| permissions.code là `{module}.{resource}.{action}` | ✅ Nhất quán |
| 3 cấp module→feature→action đủ | ✅ Đủ |
| is_system_admin bypass toàn bộ kiểm tra | ✅ Có cơ chế |
| Org role tự động có quyền tất cả branch | ✅ Qua UNION query |
| Branch role chỉ trong branch đó | ✅ user_branch_roles |
| Missing: ACCOUNTING permissions seed | ❌ Cần bổ sung |
| Missing: export action nhiều module | ❌ Cần bổ sung |
| Missing: purge action cho audit | ❌ Cần bổ sung |
