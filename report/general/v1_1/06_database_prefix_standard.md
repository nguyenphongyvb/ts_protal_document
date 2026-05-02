# CHUẨN HÓA PREFIX BẢNG CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026  
**Tham khảo:** soft_requirements.txt §II | database_report_v3.md

---

## I. YÊU CẦU

> Các bảng cơ sở dữ liệu phải có prefix.

---

## II. QUY TẮC PREFIX ĐỀ XUẤT

| Prefix | Module | Mô tả |
|--------|--------|-------|
| `sys_` | System/Shared | Bảng dùng chung toàn hệ thống |
| `acc_` | Accounting | Kế toán |
| `inv_` | Inventory | Kho hàng |
| `sal_` | Sales | Bán hàng |
| `pur_` | Purchase | Mua hàng |
| `fnd_` | Fund/Cash | Quỹ tiền |
| `prl_` | Payroll | Lương |
| `shp_` | Shipping | Vận chuyển |
| `usr_` | User/Auth | Người dùng & phân quyền |
| `aud_` | Audit | Nhật ký |
| `bus_` | Business Events | Hàng đợi sự kiện nghiệp vụ |
| `api_` | API/Integration | Tích hợp ngoài |

---

## III. BẢNG ĐỔI TÊN ĐẦY ĐỦ

### 3.1 Module SYS (Shared — Dùng chung)

| Tên cũ (v3) | Tên mới (v1.1) | Ghi chú |
|-------------|---------------|---------|
| `branches` | `sys_branches` | |
| `partners` | `sys_profiles` | Đổi tên + mở rộng (xem 01_profile_system_design.md) |
| `partner_groups` | `sys_profile_groups` | |
| `banks` | `sys_banks` | |
| `bank_accounts` | `sys_bank_accounts` | |
| `payment_terms` | `sys_payment_terms` | |
| `currencies` | `sys_currencies` | |
| *(mới)* | `sys_profile_types` | Bảng pivot nhiều loại partner |

### 3.2 Module ACC (Kế toán)

| Tên cũ (v3) | Tên mới (v1.1) | Ghi chú |
|-------------|---------------|---------|
| `accounting_accounts` | `acc_accounts` | Ngắn gọn hơn |
| `journal_vouchers` | `acc_journal_vouchers` | |
| `journal_entries` | `acc_journal_entries` | |
| `general_ledger` | `acc_general_ledger` | |
| `opening_balances` | `acc_opening_balances` | |
| `accounting_event_mappings` | `acc_event_mappings` | |

### 3.3 Module INV (Kho hàng)

| Tên cũ (v3) | Tên mới (v1.1) | Ghi chú |
|-------------|---------------|---------|
| `product_categories` | `inv_product_categories` | |
| `products` | `inv_products` | |
| `units_of_measure` | `inv_units_of_measure` | |
| `product_unit_conversions` | `inv_product_unit_conversions` | |
| `product_variants` | `inv_product_variants` | |
| `warehouses` | `inv_warehouses` | |
| `warehouse_inventory` | `inv_warehouse_inventory` | |
| `stock_receipts` | `inv_stock_receipts` | |
| `stock_receipt_lines` | `inv_stock_receipt_lines` | |
| `stock_issues` | `inv_stock_issues` | |
| `stock_issue_lines` | `inv_stock_issue_lines` | |
| `stock_transfers` | `inv_stock_transfers` | |
| *(mới)* | `inv_stock_transfer_lines` | Chi tiết chuyển kho |
| `price_lists` | `inv_price_lists` | |
| `price_list_items` | `inv_price_list_items` | |

### 3.4 Module SAL (Bán hàng)

| Tên cũ (v3) | Tên mới (v1.1) | Ghi chú |
|-------------|---------------|---------|
| `sales_orders` | `sal_sales_orders` | |
| `sales_order_lines` | `sal_sales_order_lines` | |
| `sales_invoices` | `sal_sales_invoices` | |
| `sales_invoice_lines` | `sal_sales_invoice_lines` | |
| `sales_returns` | `sal_sales_returns` | |
| `sales_return_lines` | `sal_sales_return_lines` | Cần bổ sung nếu chưa có |
| `customer_receivables` | `sal_customer_receivables` | |
| `customer_receipts` | `sal_customer_receipts` | |
| `customer_receipt_allocations` | `sal_customer_receipt_allocations` | |

### 3.5 Module PUR (Mua hàng)

| Tên cũ (v3) | Tên mới (v1.1) | Ghi chú |
|-------------|---------------|---------|
| `purchase_orders` | `pur_purchase_orders` | |
| `purchase_order_lines` | `pur_purchase_order_lines` | |
| `purchase_invoices` | `pur_purchase_invoices` | |
| `purchase_invoice_lines` | `pur_purchase_invoice_lines` | |
| `purchase_returns` | `pur_purchase_returns` | |
| `purchase_return_lines` | `pur_purchase_return_lines` | Cần bổ sung |
| `supplier_payables` | `pur_supplier_payables` | |
| `supplier_payments` | `pur_supplier_payments` | |
| `supplier_payment_allocations` | `pur_supplier_payment_allocations` | Cần bổ sung |

### 3.6 Module FND (Quỹ)

| Tên cũ (v3) | Tên mới (v1.1) | Ghi chú |
|-------------|---------------|---------|
| `cash_receipts` | `fnd_cash_receipts` | |
| `cash_payments` | `fnd_cash_payments` | |
| `fund_balances` | `fnd_fund_balances` | |
| `bank_reconciliations` | `fnd_bank_reconciliations` | |
| *(từ modules/cash)* | `fnd_advance_settlements` | Quyết toán tạm ứng |

### 3.7 Module PRL (Lương)

| Tên cũ (modules/payroll) | Tên mới (v1.1) | Ghi chú |
|--------------------------|---------------|---------|
| `employee_departments` | `prl_employee_departments` | |
| `employee_positions` | `prl_employee_positions` | |
| `employees` | `prl_employees` | |
| `employment_contracts` | `prl_employment_contracts` | |
| `contract_salary_items` | `prl_contract_salary_items` | |
| `payroll_salary_items` | `prl_salary_items` | |
| `payroll_si_configs` | `prl_si_configs` | |
| `attendance_sheets` | `prl_attendance_sheets` | |
| `attendance_records` | `prl_attendance_records` | |
| `payroll_runs` | `prl_payroll_runs` | |
| `payroll_records` | `prl_payroll_records` | |
| `payroll_record_lines` | `prl_payroll_record_lines` | |
| `salary_advances` | `prl_salary_advances` | |
| `employee_payables` | `prl_employee_payables` | |

### 3.8 Module SHP (Vận chuyển)

| Tên cũ (modules/shipping) | Tên mới (v1.1) | Ghi chú |
|---------------------------|---------------|---------|
| `shipping_carriers` | `shp_carriers` | |
| `shipping_carrier_fee_rules` | `shp_carrier_fee_rules` | |
| `shipping_orders` | `shp_orders` | |
| `shipping_order_items` | `shp_order_items` | |
| `shipping_tracking` | `shp_tracking` | |
| `return_shipments` | `shp_return_shipments` | |
| `shipping_costs` | `shp_costs` | |
| `shipping_reconciliations` | `shp_reconciliations` | |
| `shipping_reconciliation_lines` | `shp_reconciliation_lines` | |

### 3.9 Module USR (Người dùng & Phân quyền)

| Tên cũ (v3 / modules/user) | Tên mới (v1.1) | Ghi chú |
|----------------------------|---------------|---------|
| `users` | `usr_users` | |
| `roles` | `usr_roles` | |
| `permissions` | `usr_permissions` | |
| `user_org_roles` | `usr_user_org_roles` | |
| `user_branch_roles` | `usr_user_branch_roles` | |
| `user_branch_memberships` | `usr_user_branch_memberships` | |
| `role_permissions` | `usr_role_permissions` | |
| `user_sessions` | `usr_user_sessions` | |

### 3.10 Module AUD (Audit)

| Tên cũ (v3) | Tên mới (v1.1) | Ghi chú |
|-------------|---------------|---------|
| `audit_logs` | `aud_logs` | |
| `audit_field_changes` | `aud_field_changes` | |
| *(mới)* | `aud_module_queue` | Hàng đợi audit (xem 03_audit_log_module.md) |
| *(mới)* | `aud_scheduler_runs` | Lịch sử chạy scheduler |

### 3.11 Module BUS (Business Events — Mới)

| Bảng | Ghi chú |
|------|---------|
| `bus_event_queue` | Hàng đợi sự kiện nghiệp vụ cross-module |

### 3.12 Module API (Integration)

| Tên cũ (v3) | Tên mới (v1.1) | Ghi chú |
|-------------|---------------|---------|
| `api_clients` | `api_clients` | Giữ nguyên — prefix đã có |
| `api_tokens` | `api_tokens` | |
| `webhook_subscriptions` | `api_webhook_subscriptions` | Thêm prefix rõ hơn |
| `webhook_delivery_logs` | `api_webhook_delivery_logs` | |
| `price_books` | `api_price_books` | |
| `product_price_book_entries` | `api_price_book_entries` | |
| `sync_states` | `api_sync_states` | |
| `external_id_mappings` | `api_external_id_mappings` | |

### 3.13 Module SYS (System Config)

| Tên cũ (v3) | Tên mới (v1.1) | Ghi chú |
|-------------|---------------|---------|
| `system_document_sequences` | `sys_document_sequences` | |

---

## IV. THỐNG KÊ BẢNG SAU CẬP NHẬT

| Module | Prefix | Số bảng v3 | Số bảng v1.1 | Bảng mới |
|--------|--------|:----------:|:------------:|:--------:|
| System/Shared | `sys_` | 7 | 9 | +2 (sys_profile_types, sys_document_sequences di chuyển) |
| Accounting | `acc_` | 6 | 6 | 0 |
| Inventory | `inv_` | 12 | 13 | +1 (inv_stock_transfer_lines) |
| Sales | `sal_` | 8 | 9 | +1 (sal_sales_return_lines) |
| Purchase | `pur_` | 7 | 9 | +2 (pur_purchase_return_lines, pur_supplier_payment_allocations) |
| Fund | `fnd_` | 4 | 5 | +1 (fnd_advance_settlements) |
| Payroll | `prl_` | 0 (chưa trong v3) | 14 | +14 |
| Shipping | `shp_` | 0 (chưa trong v3) | 9 | +9 |
| User/Auth | `usr_` | 6 | 8 | +2 (usr_user_org_roles, usr_user_branch_memberships) |
| Audit | `aud_` | 2 | 4 | +2 (queue, scheduler_runs) |
| Business Events | `bus_` | 0 | 1 | +1 (bus_event_queue) |
| API/Integration | `api_` | 8 | 8 | 0 |
| **TỔNG** | | **61** | **95** | **+34** |

---

## V. QUY TẮC ĐẶT TÊN FIELD

| Loại field | Quy tắc | Ví dụ |
|------------|---------|-------|
| FK sang sys_profiles | `_id` suffix | `customer_id`, `supplier_id`, `profile_id` |
| FK sang inv_products | `product_id` | |
| FK sang sys_branches | `branch_id` | |
| Trạng thái | `status` TINYINT UNSIGNED hoặc ENUM | |
| Cờ boolean | `is_*` TINYINT(1) DEFAULT 0/1 | `is_active`, `is_posted` |
| Số tiền | DECIMAL(18,4) | |
| Mã tài liệu | `document_number VARCHAR(50)` | |
| Ngày tài liệu | `document_date DATE` | |

---

## VI. MIGRATION SCRIPT (Mẫu)

```sql
-- Đổi tên bảng (không thay đổi cấu trúc)
RENAME TABLE
    branches         TO sys_branches,
    partners         TO sys_profiles,
    partner_groups   TO sys_profile_groups,
    banks            TO sys_banks,
    bank_accounts    TO sys_bank_accounts,
    payment_terms    TO sys_payment_terms,
    currencies       TO sys_currencies,

    accounting_accounts       TO acc_accounts,
    journal_vouchers          TO acc_journal_vouchers,
    journal_entries           TO acc_journal_entries,
    general_ledger            TO acc_general_ledger,
    opening_balances          TO acc_opening_balances,
    accounting_event_mappings TO acc_event_mappings,

    product_categories         TO inv_product_categories,
    products                   TO inv_products,
    units_of_measure           TO inv_units_of_measure,
    product_unit_conversions   TO inv_product_unit_conversions,
    product_variants           TO inv_product_variants,
    warehouses                 TO inv_warehouses,
    warehouse_inventory        TO inv_warehouse_inventory,
    stock_receipts             TO inv_stock_receipts,
    stock_receipt_lines        TO inv_stock_receipt_lines,
    stock_issues               TO inv_stock_issues,
    stock_issue_lines          TO inv_stock_issue_lines,
    stock_transfers            TO inv_stock_transfers,
    price_lists                TO inv_price_lists,
    price_list_items           TO inv_price_list_items,

    sales_orders                  TO sal_sales_orders,
    sales_order_lines             TO sal_sales_order_lines,
    sales_invoices                TO sal_sales_invoices,
    sales_invoice_lines           TO sal_sales_invoice_lines,
    sales_returns                 TO sal_sales_returns,
    customer_receivables          TO sal_customer_receivables,
    customer_receipts             TO sal_customer_receipts,
    customer_receipt_allocations  TO sal_customer_receipt_allocations,

    purchase_orders      TO pur_purchase_orders,
    purchase_order_lines TO pur_purchase_order_lines,
    purchase_invoices    TO pur_purchase_invoices,
    purchase_invoice_lines TO pur_purchase_invoice_lines,
    purchase_returns     TO pur_purchase_returns,
    supplier_payables    TO pur_supplier_payables,
    supplier_payments    TO pur_supplier_payments,

    cash_receipts       TO fnd_cash_receipts,
    cash_payments       TO fnd_cash_payments,
    fund_balances       TO fnd_fund_balances,
    bank_reconciliations TO fnd_bank_reconciliations,

    users                    TO usr_users,
    roles                    TO usr_roles,
    permissions              TO usr_permissions,
    role_permissions         TO usr_role_permissions,
    user_sessions            TO usr_user_sessions,

    audit_logs         TO aud_logs,
    audit_field_changes TO aud_field_changes,

    system_document_sequences TO sys_document_sequences,
    api_clients               TO api_clients,
    api_tokens                TO api_tokens,
    webhook_subscriptions     TO api_webhook_subscriptions,
    webhook_delivery_logs     TO api_webhook_delivery_logs,
    price_books               TO api_price_books,
    product_price_book_entries TO api_price_book_entries,
    sync_states               TO api_sync_states,
    external_id_mappings      TO api_external_id_mappings;
```
