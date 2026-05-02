# THIẾT KẾ SOURCE CODE BACKEND — TS PORTAL
**Phiên bản:** v1.1.5 | **Ngày:** 01/05/2026
**Tham khảo:** report/architecture/v1_1_2, report/general/v_1_1_5
**Stack:** Node.js 22 LTS | NestJS | TypeScript | PostgreSQL 16 | TypeORM | BullMQ + Redis

---

## I. CẤU TRÚC THƯ MỤC

```
ts_portal_backend/
├── src/
│   ├── main.ts
│   ├── app.module.ts
│   ├── common/
│   │   ├── guards/
│   │   │   ├── jwt-auth.guard.ts
│   │   │   ├── permission.guard.ts
│   │   │   └── api-key.guard.ts
│   │   ├── interceptors/
│   │   │   ├── audit.interceptor.ts
│   │   │   └── response.interceptor.ts
│   │   ├── filters/
│   │   │   └── http-exception.filter.ts
│   │   ├── decorators/
│   │   │   ├── require-permission.decorator.ts
│   │   │   └── public.decorator.ts
│   │   └── pipes/
│   │       └── validation.pipe.ts
│   ├── config/
│   │   ├── typeorm.config.ts
│   │   ├── redis.config.ts
│   │   ├── bull.config.ts
│   │   └── jwt.config.ts
│   ├── migrations/
│   │   └── *.ts
│   └── modules/
│       ├── sys/          (System Data)
│       ├── usr/          (User & Permissions)
│       ├── acc/          (Accounting)
│       ├── inv/          (Inventory)
│       ├── sal/          (Sales)
│       ├── pur/          (Purchase)
│       ├── fnd/          (Fund & Bank)
│       ├── prl/          (Payroll & HR)
│       ├── shp/          (Shipping)
│       ├── aud/          (Audit)
│       ├── bus/          (Business Event Queue)
│       ├── ntf/          (Notification)
│       └── api/          (External API)
├── test/
├── .env.example
├── package.json
├── tsconfig.json
└── nest-cli.json
```

---

## II. CẤU TRÚC MỘT MODULE (CHUẨN)

Mỗi module theo cấu trúc thống nhất:

```
modules/{module}/
├── controllers/
│   └── {feature}.controller.ts     ← @Controller, @Get/@Post/@Patch
├── services/
│   └── {feature}.service.ts        ← Business logic
├── repositories/
│   └── {entity}.repository.ts      ← TypeORM Repository extends
├── entities/
│   └── {entity}.entity.ts          ← @Entity TypeORM
├── dto/
│   ├── create-{entity}.dto.ts      ← class-validator
│   ├── update-{entity}.dto.ts
│   └── filter-{entity}.dto.ts
├── events/
│   ├── emitters/
│   │   └── {module}.emitter.ts     ← Gọi BusService.emit()
│   └── handlers/
│       └── {event}.handler.ts      ← @Process('EVENT_CODE') on @Processor('{module}-events')
├── interfaces/
│   └── {module}.interface.ts       ← IXxxService — public contract
└── {module}.module.ts
```

---

## III. MODULE COMMON (Dùng chung)

### 3.1 File: `src/main.ts`

| Hàm | Mô tả |
|-----|-------|
| `bootstrap()` | Khởi động NestJS app, cấu hình ValidationPipe, Helmet, Swagger, CORS, prefix `/api` |

### 3.2 File: `src/app.module.ts`

| Hàm/Provider | Mô tả |
|-------------|-------|
| `AppModule` | Root module, import tất cả 13 module nghiệp vụ + Infrastructure modules |

### 3.3 Guards

#### `jwt-auth.guard.ts`

| Hàm | Mô tả |
|-----|-------|
| `canActivate(context)` | Verify JWT Bearer token, gắn `user` vào request |

#### `permission.guard.ts`

| Hàm | Mô tả |
|-----|-------|
| `canActivate(context)` | Đọc metadata `@RequirePermission`, kiểm tra effective_permissions của user+branch |

#### `api-key.guard.ts`

| Hàm | Mô tả |
|-----|-------|
| `canActivate(context)` | Xác thực API Key hoặc OAuth2 token từ `api_clients`, kiểm tra IP whitelist |

### 3.4 Interceptors

#### `audit.interceptor.ts`

| Hàm | Mô tả |
|-----|-------|
| `intercept(context, next)` | Sau khi handler thành công, INSERT vào `aud_module_queue` cùng QueryRunner TX |

#### `response.interceptor.ts`

| Hàm | Mô tả |
|-----|-------|
| `intercept(context, next)` | Wrap response thành `{ data, meta }` chuẩn; xử lý pagination |

### 3.5 Filters

#### `http-exception.filter.ts`

| Hàm | Mô tả |
|-----|-------|
| `catch(exception, host)` | Chuẩn hóa error response: `{ statusCode, message, errors[] }` |

### 3.6 Decorators

| Decorator | Mô tả |
|-----------|-------|
| `@RequirePermission(perm)` | Metadata decorator gắn permission string vào handler |
| `@Public()` | Bỏ qua JwtAuthGuard |

---

## IV. MODULE SYS — DỮ LIỆU DÙNG CHUNG

### Entities

| Entity | Bảng | Mô tả |
|--------|------|-------|
| `Branch` | `sys_branches` | Chi nhánh (flat — không có parent_id từ v1.1.5) |
| `Profile` | `sys_profiles` | KH / NCC / NV / VC — dùng chung |
| `ProfileType` | `sys_profile_types` | Gán loại: CUSTOMER/SUPPLIER/EMPLOYEE |
| `ProfileGroup` | `sys_profile_groups` | Nhóm profile |
| `Bank` | `sys_banks` | Danh mục ngân hàng |
| `BankAccount` | `sys_bank_accounts` | TK ngân hàng của công ty |
| `PaymentTerm` | `sys_payment_terms` | Điều khoản thanh toán |
| `Currency` | `sys_currencies` | Tiền tệ + tỷ giá |
| `DocumentSequence` | `sys_document_sequences` | Số chứng từ tự động per branch per year |
| `InventoryPolicy` | `sys_inventory_policy` | Cho phép tồn kho âm per branch |

### Services

#### `BranchService`

| Hàm | Mô tả |
|-----|-------|
| `create(dto)` | Tạo chi nhánh mới |
| `update(id, dto)` | Cập nhật thông tin chi nhánh |
| `deactivate(id)` | Vô hiệu hóa — kiểm tra không còn giao dịch mở |
| `findAll(filter)` | Danh sách + phân trang |
| `findOne(id)` | Chi tiết chi nhánh |

#### `ProfileService`

| Hàm | Mô tả |
|-----|-------|
| `create(dto)` | Tạo profile + gán loại |
| `update(id, dto)` | Cập nhật thông tin profile |
| `addType(id, typeCode)` | Gán loại CUSTOMER/SUPPLIER/EMPLOYEE cho profile |
| `search(query, typeCode)` | Tìm kiếm theo tên, MST, SĐT + lọc theo loại (PostgreSQL trigram) |
| `merge(sourceId, targetId)` | Gộp 2 profile trùng lặp |
| `importBatch(rows)` | Nhập hàng loạt từ Excel |

#### `DocumentSequenceService`

| Hàm | Mô tả |
|-----|-------|
| `nextNumber(branchId, prefix, year)` | Sinh số chứng từ kế tiếp (atomic, dùng FOR UPDATE) |

### Interfaces

```typescript
export interface IProfileService {
  search(query: string, typeCode?: string): Promise<ProfileSearchResult[]>;
  findOne(id: string): Promise<Profile>;
}
```

---

## V. MODULE USR — NGƯỜI DÙNG & PHÂN QUYỀN

### Entities

| Entity | Bảng | Mô tả |
|--------|------|-------|
| `User` | `usr_users` | Tài khoản người dùng — 1:1 sys_profiles |
| `Role` | `usr_roles` | Vai trò |
| `Permission` | `usr_permissions` | Module.Feature.Action |
| `RolePermission` | `usr_role_permissions` | Gán quyền cho role |
| `UserOrgRole` | `usr_user_org_roles` | Gán role mức tổ chức |
| `UserBranchRole` | `usr_user_branch_roles` | Gán role mức chi nhánh |
| `UserBranchMembership` | `usr_user_branch_memberships` | User thuộc chi nhánh nào |
| `UserSession` | `usr_user_sessions` | Session/Refresh token |
| `UserGroup` | `usr_user_groups` | Nhóm người dùng |
| `UserGroupMember` | `usr_user_group_members` | Thành viên nhóm |
| `UserGroupRole` | `usr_user_group_roles` | Role của nhóm |
| `UserCustomPermission` | `usr_user_custom_permissions` | Quyền tùy chỉnh grant/deny |

### Services

#### `AuthService`

| Hàm | Mô tả |
|-----|-------|
| `validateUser(username, password)` | Xác thực credentials, trả User object |
| `issueTokens(user, branchId)` | Sinh access token (15 phút) + refresh token (7 ngày) |
| `refreshToken(token)` | Làm mới access token, rotation refresh token |
| `revokeSession(sessionId)` | Thu hồi session |
| `switchBranch(userId, branchId)` | Đổi chi nhánh → issue JWT mới |

#### `PermissionService`

| Hàm | Mô tả |
|-----|-------|
| `getEffective(userId, branchId)` | Tính effective permissions: `(org ∪ branch ∪ group ∪ grant) \ deny` |
| `checkPermission(userId, branchId, permission)` | Kiểm tra 1 permission cụ thể |
| `getMyBranches(userId)` | Danh sách chi nhánh user có quyền truy cập |

#### `UserService`

| Hàm | Mô tả |
|-----|-------|
| `create(dto)` | Tạo tài khoản + liên kết profile |
| `update(id, dto)` | Cập nhật thông tin |
| `deactivate(id)` | Vô hiệu hóa + thu hồi sessions |
| `assignRole(userId, roleId, scope, branchId?)` | Gán role org hoặc branch |
| `setCustomPermission(userId, permission, type)` | Grant/Deny quyền đặc biệt |

### Interfaces

```typescript
export interface IPermissionService {
  getEffective(userId: string, branchId: string): Promise<Set<string>>;
  checkPermission(userId: string, branchId: string, perm: string): Promise<boolean>;
}
```

---

## VI. MODULE ACC — KẾ TOÁN

### Entities

| Entity | Bảng | Mô tả |
|--------|------|-------|
| `Account` | `acc_accounts` | Hệ thống tài khoản TT200 (4 cấp), bao gồm TK 5113 |
| `JournalVoucher` | `acc_journal_vouchers` | Chứng từ bút toán |
| `JournalEntry` | `acc_journal_entries` | Dòng bút toán (Dr hoặc Cr) |
| `GeneralLedger` | `acc_general_ledger` | Sổ cái — cập nhật sau mỗi bút toán |
| `OpeningBalance` | `acc_opening_balances` | Số dư đầu kỳ |
| `EventMapping` | `acc_event_mappings` | Ánh xạ event_code → Dr/Cr accounts |
| `TransactionType` | `acc_transaction_types` | Loại giao dịch thủ công |
| `TransactionTypeAccount` | `acc_transaction_type_accounts` | Template TK Nợ/Có theo loại |

### Services

#### `JournalService`

| Hàm | Mô tả |
|-----|-------|
| `createFromEvent(eventCode, payload)` | Tra `acc_event_mappings` → sinh `acc_journal_vouchers` + `acc_journal_entries` tự động |
| `createManual(dto)` | Tạo bút toán thủ công |
| `post(voucherId)` | Ghi sổ bút toán: validate Dr=Cr, cập nhật `acc_general_ledger` |
| `cancel(voucherId)` | Tạo bút toán đảo |
| `getLedger(accountCode, fromDate, toDate, branchId)` | Xem sổ cái theo TK + kỳ |

#### `ReportService`

| Hàm | Mô tả |
|-----|-------|
| `getBalanceSheet(period, branchId)` | Bảng cân đối kế toán |
| `getIncomeStatement(period, branchId)` | Báo cáo KQKD (TK 5111 + 5113) |
| `getRevenueComparison(period, branchId)` | So sánh DT thương mại (5111) vs dịch vụ (5113) |
| `getTrialBalance(period, branchId)` | Bảng cân đối phát sinh |

#### `AccEventHandler` (BullMQ @Processor)

| Hàm | Mô tả |
|-----|-------|
| `handleSaleEvents(job)` | Process `SALE_CASH/BANK/CREDIT` → Dr 111/112/131, Cr 5111 |
| `handleSaleServiceEvents(job)` | Process `SALE_SERVICE_*` → Dr 111/112/131, Cr 5113 |
| `handlePurchaseShipping(job)` | Process `PURCHASE_SHIPPING_INTO_STOCK_*` (Dr 156) / `PURCHASE_SHIPPING_EXPENSE_*` (Dr 6411) |
| `handleCodReceived(job)` | Process `COD_RECEIVED_INTERNAL` → Dr 111, Cr 131 |
| `handlePayrollEvents(job)` | Process `PAYROLL_POSTED`, `PAYROLL_DELIVERY_ALLOW` (Dr 6422/Cr 334), `PAYROLL_SERVICE_COMM` (Dr 641/Cr 334) |

### Interfaces

```typescript
export interface IJournalService {
  createFromEvent(eventCode: string, payload: Record<string, unknown>): Promise<string>;
}
```

---

## VII. MODULE INV — KHO HÀNG

### Entities

| Entity | Bảng | Mô tả |
|--------|------|-------|
| `ProductCategory` | `inv_product_categories` | Danh mục sản phẩm |
| `Product` | `inv_products` | Sản phẩm (hàng hóa/dịch vụ/nguyên liệu) |
| `UnitOfMeasure` | `inv_units_of_measure` | Đơn vị tính |
| `ProductUnitConversion` | `inv_product_unit_conversions` | Hệ số quy đổi |
| `ProductVariant` | `inv_product_variants` | Biến thể (màu/kích cỡ) |
| `Warehouse` | `inv_warehouses` | Kho hàng thuộc chi nhánh |
| `WarehouseInventory` | `inv_warehouse_inventory` | Tồn kho (product × warehouse) |
| `StockReceipt` | `inv_stock_receipts` | Phiếu nhập kho |
| `StockReceiptLine` | `inv_stock_receipt_lines` | Dòng phiếu nhập |
| `StockIssue` | `inv_stock_issues` | Phiếu xuất kho |
| `StockIssueLine` | `inv_stock_issue_lines` | Dòng phiếu xuất |
| `StockTransfer` | `inv_stock_transfers` | Phiếu chuyển kho |
| `StockTransferLine` | `inv_stock_transfer_lines` | Dòng chuyển kho |
| `PriceList` | `inv_price_lists` | Bảng giá |
| `PriceListItem` | `inv_price_list_items` | Giá từng sản phẩm theo bảng giá |
| `ProductImage` | `inv_product_images` | Ảnh sản phẩm (nhiều ảnh per SP, FK → sys_file_storage_config) *(v1.1.5)* |

### Services

#### `StockService`

| Hàm | Mô tả |
|-----|-------|
| `checkStock(warehouseId, productId, qty)` | Kiểm tra tồn kho khả dụng |
| `reserveStock(warehouseId, lines[])` | Đặt chỗ tồn kho khi tạo báo giá |
| `releaseReservation(warehouseId, lines[])` | Giải phóng reservation khi hủy báo giá |
| `getInventory(warehouseId?, productId?)` | Xem tồn kho theo bộ lọc |

#### `StockReceiptService`

| Hàm | Mô tả |
|-----|-------|
| `create(dto)` | Tạo phiếu nhập kho (Nháp) |
| `approve(id)` | Duyệt phiếu nhập |
| `confirm(id)` | Xác nhận nhập kho: cộng `quantity_on_hand`, tính lại `average_cost_price` (bình quân gia quyền liên hoàn) |
| `cancel(id)` | Hủy phiếu (reversal nếu đã xác nhận) |

#### `StockIssueService`

| Hàm | Mô tả |
|-----|-------|
| `create(dto)` | Tạo phiếu xuất kho (Nháp) |
| `approve(id)` | Duyệt — kiểm tra tồn kho đủ (FOR UPDATE) |
| `confirm(id)` | Xác nhận xuất kho: trừ `quantity_on_hand`, snapshot `cost_price = average_cost_price` |
| `cancel(id)` | Hủy phiếu (reversal nếu đã xác nhận) |

#### `InvEventHandler` (BullMQ @Processor)

| Hàm | Mô tả |
|-----|-------|
| `handleSaleCostOfGoods(job)` | Process `SALE_COST_OF_GOODS` → tạo `inv_stock_issues` |
| `handlePurchaseInvoice(job)` | Process `PURCHASE_INVOICE_POSTED` → tạo `inv_stock_receipts` (bao gồm shipping_cost nếu `into_stock`) |
| `handleSaleReturn(job)` | Process `SALE_RETURN_POSTED` → tạo `inv_stock_receipts` (nhập lại hàng trả) |

### Interfaces

```typescript
export interface IInventoryService {
  checkStock(warehouseId: string, productId: string, qty: number): Promise<boolean>;
  reserveStock(warehouseId: string, lines: ReserveLine[]): Promise<void>;
  getAverageCost(warehouseId: string, productId: string): Promise<number>;
}
```

---

## VIII. MODULE SAL — BÁN HÀNG

### Entities

| Entity | Bảng | Mô tả |
|--------|------|-------|
| `Quotation` | `sal_quotations` | Báo giá — có sale_type, delivery_type |
| `QuotationLine` | `sal_quotation_lines` | Dòng báo giá |
| `SalesInvoice` | `sal_sales_invoices` | Hóa đơn bán hàng — sale_type: product/service |
| `SalesInvoiceLine` | `sal_sales_invoice_lines` | Dòng hóa đơn |
| `InvoiceTechnicalStaff` | `sal_invoice_technical_staff` | KTV cho hóa đơn dịch vụ (role: main/support) |
| `SalesReturn` | `sal_sales_returns` | Phiếu trả hàng |
| `SalesReturnLine` | `sal_sales_return_lines` | Dòng phiếu trả hàng |
| `CustomerReceivable` | `sal_customer_receivables` | Công nợ phải thu |
| `CustomerReceipt` | `sal_customer_receipts` | Phiếu thu |
| `CustomerReceiptAllocation` | `sal_customer_receipt_allocations` | Phân bổ tiền vào hóa đơn |

### Services

#### `InvoiceService`

| Hàm | Mô tả |
|-----|-------|
| `create(dto)` | Tạo hóa đơn (validate sale_type vs warehouse_id; service → bắt buộc ≥ 1 KTV) |
| `assignTechnicalStaff(invoiceId, staffList[])` | Gắn KTV vào hóa đơn dịch vụ (role + commission_rate) |
| `post(id)` | Ghi sổ: phân nhánh theo `sale_type` — emit đúng event code; validate tổng commission_rate ≤ 1 |
| `postProduct(invoice)` | Ghi sổ hàng hóa: emit `SALE_CASH/BANK/CREDIT` + `SALE_COST_OF_GOODS` |
| `postService(invoice)` | Ghi sổ dịch vụ: emit `SALE_SERVICE_CASH/BANK/CREDIT` (KHÔNG emit kho) |
| `cancel(id, reason)` | Hủy hóa đơn (rollback kho nếu product; đảo bút toán) |
| `list(filter)` | Danh sách hóa đơn với filter + pagination |
| `getDetail(id)` | Chi tiết hóa đơn + KTV |

#### `QuotationService`

| Hàm | Mô tả |
|-----|-------|
| `create(dto)` | Tạo báo giá |
| `confirm(id)` | Xác nhận → đặt chỗ tồn kho |
| `cancel(id)` | Hủy → giải phóng reservation |
| `convertToInvoice(id)` | Chuyển báo giá thành hóa đơn |

#### `ReceivableService`

| Hàm | Mô tả |
|-----|-------|
| `getByCustomer(customerId, branchId)` | Xem công nợ theo khách hàng |
| `createReceipt(dto)` | Tạo phiếu thu + phân bổ theo FIFO |
| `exportStatement(customerId, period)` | Xuất sao kê Excel/PDF |

#### `SalReportService`

| Hàm | Mô tả |
|-----|-------|
| `getRevenueSummary(period, branchId)` | Doanh thu theo kỳ (phân biệt 5111 / 5113) |
| `getServiceRevenueByStaff(period, branchId)` | Doanh thu dịch vụ theo KTV (từ `sal_invoice_technical_staff`) |
| `getTopCustomers(period, branchId)` | Top khách hàng theo doanh số |

### Interfaces

```typescript
export interface ISalService {
  getInvoice(id: string): Promise<SalesInvoice>;
  getServiceRevenueByStaff(staffId: string, period: Period): Promise<number>;
}
```

---

## IX. MODULE PUR — MUA HÀNG

### Entities

| Entity | Bảng | Mô tả |
|--------|------|-------|
| `PurchaseRequest` | `pur_purchase_requests` | Phiếu đề xuất nhập |
| `PurchaseRequestLine` | `pur_purchase_request_lines` | Dòng đề xuất |
| `PurchaseRequestLine` | `pur_purchase_request_lines` | Dòng đề xuất — có `quantity_in_po` *(v1.1.5)* |
| `PurchaseOrder` | `pur_purchase_orders` | Đơn đặt hàng — shipping_type, `delivery_staff_id→sys_profiles` *(v1.1.5)* |
| `PurchaseOrderLine` | `pur_purchase_order_lines` | Dòng PO |
| `PurchaseOrderSource` | `pur_purchase_order_sources` | Liên kết PO ↔ request lines |
| `PurchaseInvoice` | `pur_purchase_invoices` | Hóa đơn mua — shipping_cost_method, `delivery_staff_id→sys_profiles` *(v1.1.5)* |
| `AggregatedRequestItems` | `pur_aggregated_request_items` (VIEW) | VIEW tổng hợp pending cho dashboard — KHÔNG dùng cho màn hình lập PO *(v1.1.5)* |
| `PurchaseInvoiceLine` | `pur_purchase_invoice_lines` | Dòng hóa đơn mua |
| `PurchaseReturn` | `pur_purchase_returns` | Phiếu trả hàng mua |
| `PurchaseReturnLine` | `pur_purchase_return_lines` | Dòng trả hàng |
| `SupplierPayable` | `pur_supplier_payables` | Công nợ phải trả |
| `SupplierPayment` | `pur_supplier_payments` | Phiếu thanh toán NCC |
| `SupplierPaymentAllocation` | `pur_supplier_payment_allocations` | Phân bổ thanh toán |

### Services

#### `AggregatedRequestService` *(v1.1.5)*

| Hàm | Mô tả |
|-----|-------|
| `getPendingItems(filter)` | Query `pur_purchase_request_lines` JOIN requests/products/units WHERE pending_qty > 0 AND request.status IN (2,3); trả về danh sách phẳng từng dòng |
| `createPOFromSelectedItems(dto)` | Transaction: validate ordered_qty ≤ pending_qty (FOR UPDATE) → INSERT PO + lines + sources → UPDATE quantity_in_po → emit PURCHASE_REQUEST_LINE_IN_PROGRESS |

#### `PurchaseOrderService`

| Hàm | Mô tả |
|-----|-------|
| `create(dto)` | Tạo PO (validate shipping_type vs carrier/staff fields; delivery_staff_id→sys_profiles EMPLOYEE) |
| `update(id, dto)` | Cập nhật PO (chỉ khi chưa gửi) |
| `send(id)` | Gửi PO cho NCC → status = Đã gửi |
| `cancel(id)` | **[1 TX atomic]** UPDATE PO status=Hủy → giảm `quantity_in_po` trên request lines liên kết → INSERT `bus_event_dispatch_queue` (PURCHASE_REQUEST_LINE_REVERTED → NTF) — tất cả trong cùng 1 transaction |
| `convertToInvoice(id)` | Chuyển PO → hóa đơn mua |

#### `PurchaseInvoiceService`

| Hàm | Mô tả |
|-----|-------|
| `create(dto)` | Tạo hóa đơn mua |
| `setShippingMethod(id, method, fee)` | Khai báo phương án hạch toán phí VC: `into_stock` / `expense` |
| `post(id)` | Ghi sổ: emit `PURCHASE_INVOICE_POSTED`; nếu phí VC → emit `PURCHASE_SHIPPING_*`; nếu shipping_type=internal → emit `PURCHASE_INTERNAL_DELIVERY` (payload: invoice_id, delivery_staff_id từ sys_profiles) *(v1.1.5)* |
| `cancel(id)` | Hủy hóa đơn (reversal kho + đảo bút toán, bao gồm đảo phí VC) |

#### `PayableService`

| Hàm | Mô tả |
|-----|-------|
| `getBySupplier(supplierId, branchId)` | Xem công nợ theo NCC |
| `createPayment(dto)` | Tạo phiếu thanh toán + phân bổ |
| `exportStatement(supplierId, period)` | Xuất sao kê AP |

---

## X. MODULE FND — QUỸ & NGÂN HÀNG

### Entities

| Entity | Bảng | Mô tả |
|--------|------|-------|
| `CashReceipt` | `fnd_cash_receipts` | Phiếu thu (TM hoặc NH) |
| `CashPayment` | `fnd_cash_payments` | Phiếu chi |
| `FundBalance` | `fnd_fund_balances` | Số dư quỹ TM / TK NH hiện tại |

### Services

#### `CashReceiptService`

| Hàm | Mô tả |
|-----|-------|
| `create(dto)` | Tạo phiếu thu |
| `post(id)` | Ghi sổ: cập nhật `fund_balances`, emit `CASH_RECEIVED` |
| `createFromCod(shpOrderId, amount)` | Tạo phiếu thu COD nội bộ (từ SHP) |
| `cancel(id)` | Đảo journal, hoàn số dư |

#### `CashPaymentService`

| Hàm | Mô tả |
|-----|-------|
| `create(dto)` | Tạo phiếu chi |
| `post(id)` | Ghi sổ: kiểm tra số dư đủ, cập nhật `fund_balances` |
| `cancel(id)` | Đảo journal, hoàn số dư |

#### `FndReportService`

| Hàm | Mô tả |
|-----|-------|
| `getCashBook(branchId, fromDate, toDate)` | Sổ quỹ tiền mặt theo ngày |
| `getBankBook(bankAccountId, fromDate, toDate)` | Sổ tiền gửi ngân hàng |
| `getCashFlowForecast(branchId, days)` | Dự báo dòng tiền từ công nợ đến hạn |

---

## XI. MODULE PRL — LƯƠNG & NHÂN SỰ

### Entities

| Entity | Bảng | Mô tả |
|--------|------|-------|
| `Department` | `prl_employee_departments` | Phòng ban |
| `Position` | `prl_employee_positions` | Chức vụ |
| `Employee` | `prl_employees` | Hồ sơ nhân viên — 1:1 sys_profiles |
| `SalaryStructure` | `prl_salary_structures` | Cấu trúc lương |
| `SalaryStructureItem` | `prl_salary_structure_items` | Khoản lương trong cấu trúc |
| `SalaryItem` | `prl_salary_items` | Danh mục khoản lương |
| `SIConfig` | `prl_si_configs` | Tỷ lệ BHXH (NV: 10.5%, CT: 21.5%) |
| `TaxBracket` | `prl_tax_brackets` | Biểu thuế TNCN 7 bậc |
| `AttendanceSheet` | `prl_attendance_sheets` | Bảng chấm công tháng |
| `AttendanceRecord` | `prl_attendance_records` | Ngày công từng nhân viên |
| `PayrollRun` | `prl_payroll_runs` | Kỳ tính lương |
| `PayrollRecord` | `prl_payroll_records` | Bảng lương từng NV (có delivery_allowance, service_commission, delivery_order_count) |
| `PayrollRecordLine` | `prl_payroll_record_lines` | Chi tiết từng khoản lương |
| `SalaryAdvance` | `prl_salary_advances` | Tạm ứng lương |
| `EmployeePayable` | `prl_employee_payables` | Công nợ lương phải trả NV |
| `DeliveryAllowanceConfig` | `prl_delivery_allowance_configs` | Phụ cấp giao vận: VND/chuyến, số chuyến tối thiểu |
| `ServiceCommissionConfig` | `prl_service_commission_configs` | Hoa hồng KTV: tỷ lệ theo role main/support |

### Services

#### `PayrollRunService`

| Hàm | Mô tả |
|-----|-------|
| `create(dto)` | Tạo kỳ tính lương |
| `aggregateDeliveryAllowance(runId)` | Query `shp_orders` WHERE carrier_type='internal', status=5, MONTH=kỳ → `delivery_order_count` × `allowance_per_order` |
| `aggregateServiceCommission(runId)` | Query `sal_invoice_technical_staff` WHERE is_posted=1, MONTH=kỳ → `revenue_share` × `commission_rate` |
| `calculate(runId)` | Tính lương: gross = basic × (worked/working) + fixed + delivery_allowance + service_commission |
| `calculateSocialInsurance(record)` | Tính BHXH: MIN(si_base, 20×min_wage) × 10.5% (NV) / 21.5% (CT) |
| `calculateTax(record)` | Tính TNCN theo biểu thuế lũy tiến 7 bậc |
| `previewDeliveryAllowance(staffId, period)` | Xem trước số chuyến + phụ cấp dự kiến |
| `previewServiceCommission(staffId, period)` | Xem trước DT dịch vụ + hoa hồng dự kiến |
| `approve(runId)` | Phê duyệt bảng lương |
| `post(runId)` | Ghi sổ: emit `PAYROLL_POSTED` + `PAYROLL_DELIVERY_ALLOW` + `PAYROLL_SERVICE_COMM` |

#### `PrlEventHandler` (BullMQ @Processor)

| Hàm | Mô tả |
|-----|-------|
| `handleShipmentDelivered(job)` | Process `SHIPMENT_DELIVERED_INTERNAL` → cộng delivery_order_count cho NV trong kỳ |
| `handlePurchaseInternalDelivery(job)` | Process `PURCHASE_INTERNAL_DELIVERY` → ghi nhận chuyến giao vận cho delivery_staff (sys_profiles.id) trong tháng có hóa đơn mua *(v1.1.5)* |

#### `ConfigService`

| Hàm | Mô tả |
|-----|-------|
| `saveDeliveryAllowanceConfig(dto)` | Lưu cấu hình phụ cấp giao vận (effective_from) |
| `saveServiceCommissionConfig(dto)` | Lưu cấu hình hoa hồng KTV (main/support rate, effective_from) |
| `saveSIConfig(dto)` | Lưu tỷ lệ BHXH (NV/CT, effective_from) — thay vì hardcode 10.5%/21.5% *(v1.1.5)* |
| `saveTaxBrackets(dto[])` | Cập nhật biểu thuế TNCN 7 bậc lũy tiến *(v1.1.5)* |
| `getActiveConfig(branchId, date)` | Lấy cấu hình đang áp dụng tại ngày nhất định |

---

## XII. MODULE SHP — VẬN CHUYỂN

### Entities

| Entity | Bảng | Mô tả |
|--------|------|-------|
| `Carrier` | `shp_carriers` | Đơn vị vận chuyển bên ngoài |
| `CarrierFeeRule` | `shp_carrier_fee_rules` | Bảng phí tự động |
| `ShipOrder` | `shp_orders` | Đơn vận chuyển — carrier_type: external/internal |
| `ShipOrderItem` | `shp_order_items` | Dòng hàng trong đơn |
| `Tracking` | `shp_tracking` | Lịch sử trạng thái (timeline) |
| `ReturnShipment` | `shp_return_shipments` | Phiếu hoàn hàng |
| `ShipCost` | `shp_costs` | Chi phí vận chuyển |
| `Reconciliation` | `shp_reconciliations` | Đối soát phí (chỉ external) |
| `ReconciliationLine` | `shp_reconciliation_lines` | Dòng đối soát |

### Services

#### `ShipOrderService`

| Hàm | Mô tả |
|-----|-------|
| `createExternal(dto)` | Tạo đơn VC bên ngoài (carrier_id required, delivery_staff_id NULL) |
| `createInternal(dto)` | Tạo đơn giao nội bộ (delivery_staff_id required, carrier_id NULL) |
| `update(id, dto)` | Cập nhật đơn (chỉ khi status ≤ 3) |
| `cancel(id, reason)` | Hủy đơn |
| `confirmDeliveredInternal(id)` | Xác nhận giao thành công nội bộ: status=5 → emit `SHIPMENT_DELIVERED_INTERNAL` |
| `receiveCod(id, amount)` | Thu COD nội bộ: INSERT `fnd_cash_receipts` + UPDATE `cod_receipt_id` + emit `COD_RECEIVED_INTERNAL` |
| `syncTrackingFromCarrier(id)` | Đồng bộ trạng thái từ carrier API (chỉ external) |
| `list(filter)` | Danh sách đơn VC với filter |

### Interfaces

```typescript
export interface IShipOrderService {
  getDeliveredCountByStaff(staffId: string, period: Period): Promise<number>;
}
```

---

## XIII. MODULE AUD — NHẬT KÝ KIỂM TOÁN

### Entities

| Entity | Bảng | Mô tả |
|--------|------|-------|
| `AuditLog` | `aud_logs` | Nhật ký kiểm toán |
| `AuditFieldChange` | `aud_field_changes` | Before/After từng field thay đổi |
| `AuditModuleQueue` | `aud_module_queue` | Queue staging — ghi trong TX nghiệp vụ |
| `AuditSchedulerRun` | `aud_scheduler_runs` | Lịch sử chạy scheduler |

### Services

#### `AuditService`

| Hàm | Mô tả |
|-----|-------|
| `enqueue(dto)` | INSERT vào `aud_module_queue` trong cùng TX nghiệp vụ (staged pattern) |
| `processQueue()` | @Cron mỗi 5 phút: đọc pending queue → INSERT `aud_logs` + `aud_field_changes` |
| `search(filter)` | Tìm kiếm nhật ký theo user/module/action/thời gian |
| `getEntityHistory(entityType, entityId)` | Toàn bộ thay đổi của 1 record |

---

## XIV. MODULE BUS — BUSINESS EVENT QUEUE

### Entities

| Entity | Bảng | Mô tả |
|--------|------|-------|
| `EventQueue` | `bus_event_queue` | Source record — append-only (event_code, JSONB payload, source_module) |
| `EventDispatch` | `bus_event_dispatch_queue` | Tracking per-subscriber: target_module, status, worker_id, processing_started_at, retry_count, last_error *(fan-out)* |
| `ProcessedEvent` | `bus_processed_events` | Idempotency: UNIQUE(event_id, target_module) — thay vì UNIQUE jobId |

### Services

#### `BusService`

| Hàm | Mô tả |
|-----|-------|
| `emit(eventCode, payload, queryRunner)` | Trong cùng TX nghiệp vụ: INSERT `bus_event_queue` (source) + INSERT N rows `bus_event_dispatch_queue` (1 per subscriber theo `BUS_SUBSCRIPTIONS` registry) |
| `dispatch()` | @Cron 30s, non-stacking: `SELECT bus_event_dispatch_queue FOR UPDATE SKIP LOCKED` → set worker_id + processing_started_at → `queue.add(targetModule+'-events', {eventId,dispatchId,...}, {jobId:dispatchId})` |
| `markProcessed(dispatchId, em)` | Trong cùng TX với handler work: INSERT `bus_processed_events`(event_id, target_module) + UPDATE `bus_event_dispatch_queue` status='processed' |
| `markDead(dispatchId, error)` | Sau 5 lần retry: UPDATE `bus_event_dispatch_queue` status='dead', last_error=... |
| `cleanupStaleLocks()` | @Cron 5 phút: Acquire Redis NX lock 'bus:cleanup:lock' (TTL 270s) → reset `bus_event_dispatch_queue` rows stuck >10 phút → release lock |
| `getSubscribers(eventCode)` | Tra `BUS_SUBSCRIPTIONS` registry trong code → trả về `string[]` target modules |

---

## XV. MODULE NTF — THÔNG BÁO

### Entities

| Entity | Bảng | Mô tả |
|--------|------|-------|
| `NtfConfig` | `ntf_configs` | Cấu hình thông báo theo event_type |
| `RecipientRule` | `ntf_recipient_rules` | Quy tắc người nhận (role/group/user/dynamic) |
| `Notification` | `ntf_notifications` | Thông báo in-app |
| `DeliveryLog` | `ntf_delivery_logs` | Log gửi thông báo (email/webhook) |

### Services

#### `NtfService`

| Hàm | Mô tả |
|-----|-------|
| `send(eventType, payload)` | Tra cấu hình → render template → gửi đa kênh (in-app/email/webhook) |
| `getUnread(userId)` | Lấy thông báo chưa đọc |
| `markRead(notificationId)` | Đánh dấu đã đọc |
| `retryFailed()` | @Cron: retry các delivery_logs thất bại |

---

## XVI. MODULE API — TÍCH HỢP NGOÀI

### Entities

| Entity | Bảng | Mô tả |
|--------|------|-------|
| `ApiClient` | `api_clients` | Client bên ngoài — scopes, IP whitelist, rate limit |
| `ApiToken` | `api_tokens` | OAuth2 access token |
| `WebhookSubscription` | `api_webhook_subscriptions` | Đăng ký webhook |
| `WebhookDeliveryLog` | `api_webhook_delivery_logs` | Lịch sử gửi webhook |
| `PriceBook` | `api_price_books` | Bảng giá Public API |
| `PriceBookEntry` | `api_price_book_entries` | Giá từng sản phẩm |
| `SyncState` | `api_sync_states` | Trạng thái đồng bộ incremental |
| `ExternalIdMapping` | `api_external_id_mappings` | Mapping ID hệ thống ngoài ↔ ID nội bộ |

### Services

#### `OAuth2Service`

| Hàm | Mô tả |
|-----|-------|
| `issueToken(clientId, secret, scope[])` | OAuth2 Client Credentials flow |
| `refreshToken(token)` | Làm mới token |
| `revokeToken(token)` | Thu hồi token |
| `introspect(token)` | Kiểm tra validity + scope |

#### `PublicResourceService`

| Hàm | Mô tả |
|-----|-------|
| `getProducts(filter)` | Danh sách sản phẩm (Public API) |
| `getCustomers(filter)` | Danh sách KH theo scope |
| `getSalesOrders(filter)` | Danh sách đơn hàng |
| `deltaSync(resource, since)` | Incremental sync từ `since` timestamp |

#### `WebhookService`

| Hàm | Mô tả |
|-----|-------|
| `subscribe(dto)` | Đăng ký webhook endpoint |
| `push(eventType, payload)` | Gửi webhook đến subscribers |
| `retryFailed()` | @Cron: retry webhook thất bại |

---

## XVII. INTERFACES QUAN TRỌNG

### Cross-module Interfaces

```typescript
// Module INV xuất ra cho SAL, PUR
export interface IInventoryService {
  checkStock(warehouseId: string, productId: string, qty: number): Promise<boolean>;
  reserveStock(warehouseId: string, lines: ReserveLine[]): Promise<void>;
  releaseReservation(warehouseId: string, lines: ReserveLine[]): Promise<void>;
  getAverageCost(warehouseId: string, productId: string): Promise<number>;
}

// Module SYS xuất ra cho tất cả module
export interface IProfileService {
  findOne(id: string): Promise<Profile>;
  search(query: string, typeCode?: string): Promise<ProfileSearchResult[]>;
}

// Module SHP xuất ra cho PRL
export interface IShipOrderService {
  getDeliveredCountByStaff(staffId: string, period: Period): Promise<number>;
}

// Module SAL xuất ra cho PRL
export interface ISalService {
  getServiceRevenueByStaff(staffId: string, period: Period): Promise<ServiceRevenueResult[]>;
}

// Module BUS — dùng bởi mọi module
export interface IBusService {
  emit(eventCode: string, payload: Record<string, unknown>, options?: EmitOptions): Promise<void>;
}

// Module USR xuất ra cho mọi module
export interface IPermissionService {
  getEffective(userId: string, branchId: string): Promise<Set<string>>;
  getMyBranches(userId: string): Promise<Branch[]>;
}

// Module FND xuất ra cho SAL, PUR, SHP
export interface IFundService {
  createReceipt(dto: CreateReceiptDto): Promise<string>;
  createPayment(dto: CreatePaymentDto): Promise<string>;
  getBalance(branchId: string, fundType: 'cash' | 'bank'): Promise<number>;
}
```

### DTO Interfaces chuẩn hóa

```typescript
// Pagination response chuẩn
export interface PageResult<T> {
  data: T[];
  meta: { total: number; page: number; limit: number; totalPages: number };
}

// Period (dùng cho báo cáo, tính lương)
export interface Period {
  year: number;
  month: number;
}

// ReserveLine (INV reserve stock)
export interface ReserveLine {
  productId: string;
  qty: number;
}
```

---

## XVIII. EVENT CODES ĐẦY ĐỦ (v1.1.5)

| Event Code | Module nguồn | Module xử lý | Bút toán |
|-----------|-------------|-------------|---------|
| `SALE_CASH` | SAL | ACC | Dr 111 / Cr 5111 |
| `SALE_BANK` | SAL | ACC | Dr 112 / Cr 5111 |
| `SALE_CREDIT` | SAL | ACC | Dr 131 / Cr 5111 |
| `SALE_COST_OF_GOODS` | SAL | INV, ACC | Dr 632 / Cr 156 |
| `SALE_SERVICE_CASH` | SAL | ACC | Dr 111 / Cr **5113** |
| `SALE_SERVICE_BANK` | SAL | ACC | Dr 112 / Cr **5113** |
| `SALE_SERVICE_CREDIT` | SAL | ACC | Dr 131 / Cr **5113** |
| `SALE_RETURN_POSTED` *(v1.1.5)* | SAL | INV, ACC | INV nhập lại kho; ACC đảo bút toán |
| `PURCHASE_INVOICE_POSTED` | PUR | INV, ACC | Dr 156+1331 / Cr 331 |
| `PURCHASE_SHIPPING_INTO_STOCK_*` | PUR | ACC | Dr **156** / Cr 331/111/112 |
| `PURCHASE_SHIPPING_EXPENSE_*` | PUR | ACC | Dr **6411** / Cr 331/111/112 |
| `PURCHASE_INTERNAL_DELIVERY` *(v1.1.5)* | PUR | PRL | — (ghi nhận chuyến cho delivery_staff) |
| `PURCHASE_REQUEST_LINE_IN_PROGRESS` *(v1.1.5)* | PUR | NTF | — thông báo NV yêu cầu đang xử lý |
| `PURCHASE_REQUEST_LINE_REVERTED` *(v1.1.5)* | PUR | NTF | — thông báo NV yêu cầu bị hoàn lại |
| `STOCK_RECEIPT_CONFIRMED` | INV | ACC, PUR | Dr 156 / Cr 331; PUR cập nhật received_quantity |
| `STOCK_ISSUE_CONFIRMED` | INV | ACC | Dr 632 / Cr 156 |
| `CASH_RECEIVED` | FND | ACC | Dr 111/112 / Cr 131 |
| `SUPPLIER_PAID` | FND | ACC | Dr 331 / Cr 111/112 |
| `SHIPMENT_DELIVERED_INTERNAL` | SHP | PRL | — (cộng delivery_count) |
| `COD_RECEIVED_INTERNAL` | SHP | ACC | Dr **111** / Cr 131 |
| `PAYROLL_POSTED` | PRL | ACC | Dr 641/6422 / Cr 334+3383+3335 |
| `PAYROLL_DELIVERY_ALLOW` | PRL | ACC | Dr **6422** / Cr 334 |
| `PAYROLL_SERVICE_COMM` | PRL | ACC | Dr **641** / Cr 334 |
| `SHIPMENT_RETURNED` | SHP | INV, SAL | — |
| `USER_LOGIN` | USR | AUD | — |

---

## XIX. CHECK CONSTRAINTS DB

```sql
-- sal_sales_invoices
CHECK (sale_type IN ('product','service'))
CHECK ((sale_type = 'product' AND warehouse_id IS NOT NULL) OR sale_type = 'service')

-- shp_orders
CHECK (
  (carrier_type = 'external' AND carrier_id IS NOT NULL AND delivery_staff_id IS NULL) OR
  (carrier_type = 'internal' AND delivery_staff_id IS NOT NULL AND carrier_id IS NULL)
)

-- pur_purchase_orders
-- delivery_staff_id → sys_profiles.id (type_code=EMPLOYEE) kể từ v1.1.5
CHECK (
  (shipping_type = 'none'     AND delivery_staff_id IS NULL AND carrier_id IS NULL) OR
  (shipping_type = 'internal' AND delivery_staff_id IS NOT NULL AND carrier_id IS NULL) OR
  (shipping_type = 'external' AND carrier_id IS NOT NULL AND delivery_staff_id IS NULL)
)

-- pur_purchase_request_lines (v1.1.5)
CHECK (quantity_in_po >= 0)
CHECK (quantity_in_po <= quantity_approved)

-- prl_payroll_records
CHECK (delivery_allowance >= 0)
CHECK (service_commission >= 0)
CHECK (delivery_order_count >= 0)

-- prl_service_commission_configs
CHECK (commission_rate >= 0 AND commission_rate <= 1)
```

---

## XX. CẤU TRÚC MIGRATION CHUẨN

```
migrations/
├── 0001-CreateSysModuleTables.ts
├── 0002-CreateUsrModuleTables.ts
├── 0003-CreateAccModuleTables.ts
├── 0004-SeedAccounts.ts                  ← Seed TK TT200 bao gồm 5113
├── 0005-SeedEventMappings.ts             ← Seed 30+ event mappings v1.1.3
├── 0006-CreateInvModuleTables.ts
├── 0007-CreateSalModuleTables.ts         ← Bao gồm sal_invoice_technical_staff
├── 0008-CreatePurModuleTables.ts         ← Bao gồm shipping_* columns
├── 0009-CreateFndModuleTables.ts
├── 0010-CreatePrlModuleTables.ts         ← Bao gồm 2 bảng config mới
├── 0011-CreateShpModuleTables.ts         ← Bao gồm carrier_type, delivery_staff_id
├── 0012-CreateAudModuleTables.ts
├── 0013-CreateBusModuleTables.ts
├── 0014-CreateNtfModuleTables.ts
├── 0015-CreateApiModuleTables.ts
├── 0016-AddPayrollProcedures.ts          ← PL/pgSQL: fn_post_payroll, fn_progressive_tax
├── 0017-AddInventoryProcedures.ts        ← PL/pgSQL: fn_update_avg_cost
├── 0018-SeedDefaultData.ts               ← DeliveryAllowanceConfig, ServiceCommissionConfig
├── 0019-V115-AddProductImages.ts         ← inv_product_images + sys_file_storage_config *(v1.1.5)*
├── 0020-V115-FlattenBranches.ts          ← DROP COLUMN parent_id FROM sys_branches *(v1.1.5)*
├── 0021-V115-PurQuantityInPO.ts          ← ADD COLUMN quantity_in_po TO pur_purchase_request_lines *(v1.1.5)*
├── 0022-V115-PurDeliveryStaff.ts         ← ALTER FK delivery_staff_id → sys_profiles (PO + Invoice) *(v1.1.5)*
├── 0023-V115-SeedSIAndTaxBrackets.ts     ← Seed prl_si_configs + prl_tax_brackets mặc định *(v1.1.5)*
└── 0024-V115b-BusDispatchQueue.ts        ← CREATE bus_event_dispatch_queue (fan-out) + ALTER bus_processed_events UNIQUE(event_id,target_module) + SIMPLIFY bus_event_queue (remove status/retry_count) *(fan-out fix)*
```
