# THIẾT KẾ SOURCE CODE FRONTEND — TS PORTAL
**Phiên bản:** v1.1.5 | **Ngày:** 01/05/2026
**Tham khảo:** report/architecture/v1_1_2, report/general/v_1_1_5
**Stack:** React 18 | TypeScript | Vite 5 | Ant Design 5 | Zustand | TanStack Query v5 | React Hook Form + Zod | ECharts

---

## I. CẤU TRÚC THƯ MỤC

```
ts_portal_frontend/
├── public/
│   └── favicon.ico
├── src/
│   ├── main.tsx                      ← Entry point, ConfigProvider (AntD locale vi_VN, theme)
│   ├── App.tsx                       ← Root component, RouterProvider, QueryClientProvider
│   │
│   ├── config/
│   │   └── routes.tsx                ← Route definitions, lazy imports, PermissionRoute
│   │
│   ├── stores/
│   │   ├── auth.store.ts             ← Zustand: user, tokens, currentBranch, permissions
│   │   └── ui.store.ts               ← Zustand: sidebar collapsed, theme mode
│   │
│   ├── lib/
│   │   ├── api/
│   │   │   ├── client.ts             ← Axios instance + interceptors (JWT, branch, retry 401)
│   │   │   └── modules/
│   │   │       ├── sys.api.ts        ← API functions module SYS
│   │   │       ├── usr.api.ts
│   │   │       ├── sal.api.ts
│   │   │       ├── pur.api.ts
│   │   │       ├── inv.api.ts
│   │   │       ├── fnd.api.ts
│   │   │       ├── prl.api.ts
│   │   │       ├── shp.api.ts
│   │   │       ├── acc.api.ts
│   │   │       ├── aud.api.ts
│   │   │       └── ntf.api.ts
│   │   ├── hooks/
│   │   │   ├── usePermission.ts      ← hasPermission(perm) từ Zustand store
│   │   │   ├── useBranch.ts          ← currentBranch, switchBranch
│   │   │   ├── useSearch.ts          ← debounced search hook
│   │   │   └── useBreakpoint.ts      ← isMobile, isTablet (Ant Design Grid)
│   │   └── utils/
│   │       ├── currency.ts           ← formatVND, parseVND
│   │       ├── date.ts               ← formatDate DD/MM/YYYY, dayjs config vi locale
│   │       └── error.ts              ← getErrorMessage từ AxiosError
│   │
│   ├── components/
│   │   ├── DataTable/
│   │   │   └── index.tsx             ← Ant Design Table wrapper
│   │   ├── PermissionGate/
│   │   │   └── index.tsx             ← Ẩn children nếu không có quyền
│   │   ├── PageLayout/
│   │   │   └── index.tsx             ← PageHeader + Breadcrumb + action buttons
│   │   ├── AppShell/
│   │   │   ├── index.tsx             ← Root layout: Header + Sidebar + Content
│   │   │   ├── Header.tsx            ← Logo, BranchSwitcher, Notification badge, Avatar
│   │   │   └── Sidebar.tsx           ← Filtered menu theo permissions
│   │   ├── SearchInput/
│   │   │   └── index.tsx             ← Input debounce 300ms + highlight
│   │   ├── StatusBadge/
│   │   │   └── index.tsx             ← Ant Design Tag/Badge theo status enum
│   │   ├── MoneyInput/
│   │   │   └── index.tsx             ← InputNumber với formatter VND (1.234.567)
│   │   ├── ProfileSelect/
│   │   │   └── index.tsx             ← Async Select tìm KH/NCC/NV
│   │   ├── ProductSelect/
│   │   │   └── index.tsx             ← Async Select tìm SP + badge tồn kho
│   │   ├── BranchSelect/
│   │   │   └── index.tsx             ← Select branches user có quyền
│   │   ├── FileUpload/
│   │   │   └── index.tsx             ← Ant Design Upload + progress + validate type
│   │   ├── ConfirmModal/
│   │   │   └── index.tsx             ← Modal.confirm wrapper với loading state
│   │   └── ExportButton/
│   │       └── index.tsx             ← Trigger export Excel/PDF từ DataTable
│   │
│   └── modules/
│       ├── auth/
│       ├── dashboard/
│       ├── sys/
│       ├── usr/
│       ├── sal/
│       ├── pur/
│       ├── inv/
│       ├── fnd/
│       ├── prl/
│       ├── shp/
│       ├── acc/
│       └── aud/
│
├── index.html
├── vite.config.ts
├── tsconfig.json
├── tailwind.config.ts
└── package.json
```

---

## II. STORES (ZUSTAND)

### 2.1 `stores/auth.store.ts`

**Mô tả:** State global về xác thực, chi nhánh hiện tại và permissions hiệu lực.

| State / Hàm | Kiểu | Mô tả |
|-------------|------|-------|
| `user` | `User \| null` | Thông tin người dùng đăng nhập |
| `accessToken` | `string \| null` | JWT access token |
| `refreshToken` | `string \| null` | JWT refresh token (persist vào localStorage) |
| `currentBranch` | `Branch \| null` | Chi nhánh đang làm việc |
| `permissions` | `Set<string>` | Effective permissions của user+branch |
| `setTokens(tokens)` | Action | Lưu access + refresh token sau login |
| `setCurrentBranch(branch)` | Action | Đổi chi nhánh → reload permissions → clear TanStack Query cache |
| `setPermissions(perms[])` | Action | Gán permissions (sau login hoặc switch branch) |
| `hasPermission(perm)` | Selector | Kiểm tra 1 permission cụ thể |
| `logout()` | Action | Clear toàn bộ state |

### 2.2 `stores/ui.store.ts`

**Mô tả:** State UI global.

| State / Hàm | Kiểu | Mô tả |
|-------------|------|-------|
| `sidebarCollapsed` | `boolean` | Sidebar thu gọn hay không |
| `themeMode` | `'light' \| 'dark'` | Chế độ giao diện |
| `toggleSidebar()` | Action | Bật/tắt sidebar |
| `setThemeMode(mode)` | Action | Chuyển theme |

---

## III. API CLIENT LAYER

### 3.1 `lib/api/client.ts`

**Mô tả:** Axios instance trung tâm.

| Hàm / Interceptor | Mô tả |
|------------------|-------|
| `apiClient` | Axios instance với baseURL = `VITE_API_URL ?? '/api/internal/v1'`, timeout 30s |
| Request interceptor | Đính kèm `Authorization: Bearer {accessToken}` và `X-Branch-ID: {branchId}` |
| Response interceptor (success) | Return `res.data` trực tiếp |
| Response interceptor (401) | Auto-retry với refresh token; nếu fail → logout |
| Response interceptor (403) | Show notification "Không có quyền" |
| `refreshAccessToken()` | Gọi `/auth/refresh`, cập nhật store, return token mới |
| `normalizeError(error)` | Chuẩn hóa AxiosError → `AppError { statusCode, message, errors[] }` |

### 3.2 API Functions theo module

Mỗi file `lib/api/modules/{module}.api.ts` export 1 object chứa tất cả API calls của module đó.

#### `sal.api.ts`

| Hàm | HTTP | Endpoint | Mô tả |
|-----|------|----------|-------|
| `invoices.list(params)` | GET | `/sal/invoices` | Danh sách hóa đơn (filter, paginate, sort) |
| `invoices.get(id)` | GET | `/sal/invoices/:id` | Chi tiết hóa đơn + KTV |
| `invoices.create(dto)` | POST | `/sal/invoices` | Tạo hóa đơn |
| `invoices.update(id, dto)` | PATCH | `/sal/invoices/:id` | Cập nhật (chỉ draft) |
| `invoices.post(id)` | POST | `/sal/invoices/:id/post` | Ghi sổ |
| `invoices.cancel(id, reason)` | POST | `/sal/invoices/:id/cancel` | Hủy |
| `technicalStaff.list(invoiceId)` | GET | `/sal/invoices/:id/technical-staff` | KTV của hóa đơn |
| `technicalStaff.assign(invoiceId, dto)` | POST | `/sal/invoices/:id/technical-staff` | Gắn KTV |
| `reports.getServiceByStaff(params)` | GET | `/sal/reports/service-by-staff` | DT dịch vụ theo KTV |

#### `pur.api.ts`

| Hàm | HTTP | Endpoint | Mô tả |
|-----|------|----------|-------|
| `requests.list(params)` | GET | `/pur/requests` | Danh sách phiếu yêu cầu |
| `requests.create(dto)` | POST | `/pur/requests` | Tạo phiếu yêu cầu |
| `pendingItems.list(params)` | GET | `/pur/requests/pending-items` | Danh sách phẳng request lines còn pending (filter: product, ngày, phiếu YC) *(v1.1.5)* |
| `orders.list(params)` | GET | `/pur/orders` | Danh sách PO |
| `orders.create(dto)` | POST | `/pur/orders` | Tạo PO thủ công |
| `orders.createFromPendingItems(dto)` | POST | `/pur/orders/from-pending-items` | Tạo PO từ items đã tick trong PUR-AGG-01 *(v1.1.5)* |
| `orders.send(id)` | POST | `/pur/orders/:id/send` | Gửi PO cho NCC |
| `invoices.list(params)` | GET | `/pur/invoices` | Danh sách hóa đơn mua |
| `invoices.post(id)` | POST | `/pur/invoices/:id/post` | Ghi sổ hóa đơn mua |

#### `shp.api.ts`

| Hàm | HTTP | Endpoint | Mô tả |
|-----|------|----------|-------|
| `orders.list(params)` | GET | `/shp/orders` | Danh sách đơn VC |
| `orders.create(dto)` | POST | `/shp/orders` | Tạo đơn VC (external hoặc internal) |
| `orders.confirmDelivered(id)` | POST | `/shp/orders/:id/confirm-delivered` | Xác nhận giao thành công nội bộ |
| `orders.receiveCod(id, dto)` | POST | `/shp/orders/:id/receive-cod` | Thu COD nội bộ |

#### `prl.api.ts`

| Hàm | HTTP | Endpoint | Mô tả |
|-----|------|----------|-------|
| `payrollRuns.list(params)` | GET | `/prl/payroll/runs` | Danh sách kỳ lương |
| `payrollRuns.create(dto)` | POST | `/prl/payroll/runs` | Tạo kỳ lương |
| `payrollRuns.calculate(id)` | POST | `/prl/payroll/runs/:id/calculate` | Tính lương |
| `payrollRuns.previewDelivery(id)` | GET | `/prl/payroll/runs/:id/preview-delivery` | Preview phụ cấp giao vận |
| `payrollRuns.post(id)` | POST | `/prl/payroll/runs/:id/post` | Ghi sổ lương |
| `config.getDeliveryAllowance(branchId)` | GET | `/prl/config/delivery-allowance` | Cấu hình phụ cấp giao vận |
| `config.saveDeliveryAllowance(dto)` | POST | `/prl/config/delivery-allowance` | Lưu cấu hình |
| `config.getServiceCommission(branchId)` | GET | `/prl/config/service-commission` | Cấu hình hoa hồng KTV |
| `config.saveServiceCommission(dto)` | POST | `/prl/config/service-commission` | Lưu cấu hình |
| `config.getSIConfig(branchId)` | GET | `/prl/config/si-config` | Cấu hình tỷ lệ BHXH *(v1.1.5)* |
| `config.saveSIConfig(dto)` | POST | `/prl/config/si-config` | Lưu tỷ lệ BHXH *(v1.1.5)* |
| `config.getTaxBrackets(branchId)` | GET | `/prl/config/tax-brackets` | Biểu thuế TNCN 7 bậc *(v1.1.5)* |
| `config.saveTaxBrackets(dto[])` | POST | `/prl/config/tax-brackets` | Cập nhật biểu thuế TNCN *(v1.1.5)* |

---

## IV. SHARED HOOKS

### 4.1 `lib/hooks/usePermission.ts`

| Hàm | Mô tả |
|-----|-------|
| `usePermission(perm)` | Trả về `boolean` — kiểm tra 1 permission từ Zustand store |
| `usePermissions(perms[])` | Trả về `Record<string, boolean>` — kiểm tra nhiều permissions |

### 4.2 `lib/hooks/useBranch.ts`

| Hàm | Mô tả |
|-----|-------|
| `useBranch()` | Trả về `{ currentBranch, switchBranch, branches }` |
| `switchBranch(branchId)` | Gọi API đổi branch → cập nhật store → clear cache |

### 4.3 `lib/hooks/useSearch.ts`

| Hàm | Mô tả |
|-----|-------|
| `useSearch(fetchFn, debounceMs?)` | Debounce input, gọi `fetchFn(query)`, trả về `{ results, isLoading, setQuery }` |

### 4.4 `lib/hooks/useBreakpoint.ts`

| Hàm | Mô tả |
|-----|-------|
| `useBreakpoint()` | Trả về `{ isMobile, isTablet, isDesktop }` dựa trên Ant Design Grid breakpoints |

---

## V. SHARED COMPONENTS

### 5.1 `components/DataTable`

**Mô tả:** Wrapper chuẩn cho Ant Design Table — tích hợp TanStack Query, permission-filtered row actions.

| Props / Hàm | Mô tả |
|-------------|-------|
| `queryKey` | TanStack Query key |
| `fetchFn(params)` | Hàm fetch data (nhận filter+pagination params) |
| `columns` | Ant Design ColumnDef |
| `filters` | ReactNode — filter form |
| `rowActions(record)` | Array `{ label, permission, onClick, hidden?, danger? }` |
| `exportFilename` | Tên file khi export |
| Tính năng | Pagination tự động, sort, filter, export Excel/PDF, row actions filtered by permission |

### 5.2 `components/PermissionGate`

**Mô tả:** Render children chỉ khi user có permission.

| Props | Mô tả |
|-------|-------|
| `permission` | String permission key (VD: `sal.invoice.create`) |
| `fallback?` | ReactNode thay thế khi không có quyền (mặc định: null) |
| `children` | ReactNode |

### 5.3 `components/AppShell`

**Mô tả:** Layout chính của toàn portal.

#### `AppShell/Header.tsx`

| Component / Hàm | Mô tả |
|----------------|-------|
| `BranchSwitcher` | Ant Design Select — danh sách branches → gọi `switchBranch` |
| `NotificationBell` | Badge với unread count, polling 30s, dropdown list |
| `UserMenu` | Avatar dropdown: thông tin, đổi mật khẩu, đăng xuất |

#### `AppShell/Sidebar.tsx`

| Hàm / Config | Mô tả |
|-------------|-------|
| `menuConfig` | Array cấu hình menu: key, label, icon, path, permission/anyPermission, children |
| `FilteredMenu` | Tự động ẩn menu item/group nếu user không có quyền |
| Responsive | Desktop: 240px cố định; Tablet: icon-only 64px; Mobile: Drawer |

### 5.4 `components/ProfileSelect`

| Props | Mô tả |
|-------|-------|
| `typeCode?` | Lọc theo CUSTOMER/SUPPLIER/EMPLOYEE |
| `value`, `onChange` | Controlled select |
| Tính năng | Async search `/sys/profiles`, debounce, hiển thị tên + MST |

### 5.5 `components/ProductSelect`

| Props | Mô tả |
|-------|-------|
| `warehouseId?` | Lọc tồn kho theo kho |
| `value`, `onChange` | Controlled |
| Tính năng | Async search `/inv/products`, badge tồn kho, hiển thị mã + tên |

### 5.6 `components/MoneyInput`

| Props | Mô tả |
|-------|-------|
| `value`, `onChange` | Controlled InputNumber |
| Tính năng | Formatter VND: `1.234.567`, parser loại dấu chấm, suffix `₫` |

---

## VI. MODULE PAGES

Mỗi module trong `src/modules/{module}/` theo cấu trúc:

```
modules/{module}/
├── {feature}/
│   ├── {Feature}ListPage.tsx         ← DataTable + filters + actions
│   ├── {Feature}DetailPage.tsx       ← Chi tiết + tabs
│   ├── {Feature}FormPage.tsx         ← Form tạo/sửa (React Hook Form + Zod)
│   └── components/                   ← Sub-components riêng của feature
├── hooks/
│   ├── use{Feature}s.ts              ← useQuery: danh sách
│   ├── use{Feature}.ts               ← useQuery: chi tiết
│   ├── useCreate{Feature}.ts         ← useMutation: tạo
│   └── usePost{Feature}.ts           ← useMutation: ghi sổ
└── {module}.routes.tsx               ← Route config cho module
```

### 6.1 Module AUTH

| File | Mô tả |
|------|-------|
| `auth/LoginPage.tsx` | Form login: username/password → gọi auth API → store tokens + permissions |
| `auth/hooks/useLogin.ts` | useMutation: gọi `/auth/login`, xử lý success/error |

### 6.2 Module DASHBOARD

| File | Mô tả |
|------|-------|
| `dashboard/DashboardPage.tsx` | KPI Cards (doanh thu hôm nay, đơn hàng, tồn thấp) + ECharts bar chart doanh thu 12 tháng (5111+5113 stacked) + Top sản phẩm + Công nợ sắp đến hạn + Thông báo gần đây |

### 6.3 Module SYS

| File | Mô tả |
|------|-------|
| `sys/branches/BranchListPage.tsx` | Danh sách chi nhánh |
| `sys/profiles/ProfileListPage.tsx` | Danh sách profile với filter loại (KH/NCC/NV) |
| `sys/profiles/ProfileDetailPage.tsx` | Chi tiết profile + tab các loại gán |
| `sys/profiles/ProfileFormPage.tsx` | Tạo/sửa profile |

### 6.4 Module USR

| File | Mô tả |
|------|-------|
| `usr/users/UserListPage.tsx` | Danh sách người dùng |
| `usr/users/UserDetailPage.tsx` | Chi tiết user + effective permissions hiệu lực |
| `usr/roles/RoleListPage.tsx` | Danh sách vai trò |
| `usr/roles/RolePermissionsPage.tsx` | Cấu hình quyền cho role (checklist 3 cấp) |
| `usr/groups/GroupListPage.tsx` | Nhóm người dùng |

### 6.5 Module SAL — Bán hàng (quan trọng)

| File | Mô tả |
|------|-------|
| `sal/invoices/InvoiceListPage.tsx` | DataTable hóa đơn + filter (loại, trạng thái, ngày, KH) |
| `sal/invoices/InvoiceFormPage.tsx` | Form tạo/sửa: sale_type toggle → ẩn/hiện warehouse / KTV tab |
| `sal/invoices/InvoiceDetailPage.tsx` | Chi tiết + dòng hàng + tab KTV (chỉ khi service) + actions |
| `sal/invoices/components/TechnicalStaffTab.tsx` | Tab chọn KTV main + support + commission_rate |
| `sal/quotations/QuotationListPage.tsx` | Danh sách báo giá |
| `sal/quotations/QuotationFormPage.tsx` | Form báo giá |
| `sal/returns/ReturnListPage.tsx` | Phiếu trả hàng |
| `sal/receivables/ReceivableListPage.tsx` | Công nợ phải thu |
| `sal/reports/ReportPage.tsx` | Báo cáo doanh thu (tabs: tổng hợp / theo KH / theo SP / DT dịch vụ KTV) |
| `sal/hooks/useInvoices.ts` | `useQuery(['sal','invoices',params])`, `staleTime: 30s` |
| `sal/hooks/usePostInvoice.ts` | `useMutation` → invalidate queries → message.success |

**Logic form InvoiceFormPage — quan trọng:**

```typescript
const saleType = watch('sale_type');

// Warehouse field — chỉ hiện khi bán hàng thương mại
<Form.Item hidden={saleType === 'service'}>
  <WarehouseSelect />
</Form.Item>

// Tab KTV — chỉ hiện khi bán dịch vụ
<Tabs hidden={saleType === 'product'}>
  <TabPane tab="Kỹ thuật viên" key="ktv">
    <TechnicalStaffTab />
  </TabPane>
</Tabs>
```

### 6.6 Module PUR — Mua hàng

| File | Mô tả |
|------|-------|
| `pur/requests/RequestListPage.tsx` | Phiếu đề xuất nhập |
| `pur/requests/RequestFormPage.tsx` | Tạo/sửa phiếu đề xuất |
| `pur/requests/PendingItemsPage.tsx` | **PUR-AGG-01** *(v1.1.5)*: Danh sách phẳng từng dòng request line còn pending — checkbox table, filter theo SP/ngày/số phiếu YC; mỗi hàng = 1 request line + số phiếu YC gốc |
| `pur/orders/OrderListPage.tsx` | Danh sách PO |
| `pur/orders/OrderFormPage.tsx` | Form tạo PO thủ công: section chọn phương thức VC (none/internal/external) |
| `pur/orders/OrderFormFromItemsPage.tsx` | **PUR-AGG-02** *(v1.1.5)*: Form lập PO từ items đã tick ở PUR-AGG-01; section Thông tin PO + section Dòng SP điền sẵn (sửa SL ≤ pending_qty, thêm/xóa dòng, chọn NCC) |
| `pur/orders/OrderDetailPage.tsx` | Chi tiết PO + dòng hàng + trạng thái |
| `pur/invoices/InvoiceListPage.tsx` | Hóa đơn mua |
| `pur/invoices/InvoiceFormPage.tsx` | Form hóa đơn mua: section "Phương án hạch toán phí VC" (into_stock / expense); chọn delivery_staff từ sys_profiles *(v1.1.5)* |
| `pur/payables/PayableListPage.tsx` | Công nợ phải trả |

**UI mockup — PendingItemsPage (PUR-AGG-01):**

```typescript
// Checkbox table — mỗi hàng = 1 pur_purchase_request_lines record
interface PendingItemRow {
  id: string;                // request_line_id
  product_name: string;
  unit_name: string;
  pending_qty: number;       // quantity_approved - quantity_in_po
  unit_price_estimate: number;
  request_no: string;        // document_number từ pur_purchase_requests
  request_date: string;
  requested_by_name: string;
}

// Khi nhấn "Lập PO": navigate to /pur/orders/from-items?lines=[...ids]
const handleCreatePO = () => {
  const ids = selectedRows.map(r => r.id);
  navigate(`/pur/orders/from-items?lines=${ids.join(',')}`);
};
```

### 6.7 Module INV — Kho hàng

| File | Mô tả |
|------|-------|
| `inv/products/ProductListPage.tsx` | Danh mục sản phẩm |
| `inv/products/ProductFormPage.tsx` | Tạo/sửa sản phẩm — có tab "Hình ảnh" để upload/sắp xếp ảnh sản phẩm *(v1.1.5)* |
| `inv/products/components/ProductImageTab.tsx` | Tab quản lý ảnh: upload nhiều ảnh, đặt ảnh chính, xóa *(v1.1.5)* |
| `inv/inventory/InventoryPage.tsx` | Tồn kho theo kho / sản phẩm — highlight tồn thấp |
| `inv/receipts/ReceiptListPage.tsx` | Phiếu nhập kho |
| `inv/issues/IssueListPage.tsx` | Phiếu xuất kho |
| `inv/transfers/TransferListPage.tsx` | Phiếu chuyển kho |
| `inv/pricelists/PriceListPage.tsx` | Bảng giá |
| `inv/reports/ReportPage.tsx` | Báo cáo tồn kho |

### 6.8 Module FND — Quỹ & Ngân hàng

| File | Mô tả |
|------|-------|
| `fnd/cash/CashBookPage.tsx` | Sổ quỹ tiền mặt |
| `fnd/bank/BankBookPage.tsx` | Sổ tiền gửi ngân hàng |
| `fnd/receipts/ReceiptListPage.tsx` | Phiếu thu |
| `fnd/payments/PaymentListPage.tsx` | Phiếu chi |
| `fnd/reports/CashFlowPage.tsx` | Tổng hợp thu/chi + dự báo dòng tiền |

### 6.9 Module PRL — Lương & Nhân sự (quan trọng)

| File | Mô tả |
|------|-------|
| `prl/employees/EmployeeListPage.tsx` | Danh sách nhân viên |
| `prl/employees/EmployeeDetailPage.tsx` | Hồ sơ nhân viên + hợp đồng + lịch sử lương |
| `prl/attendance/AttendanceSheetPage.tsx` | Bảng chấm công tháng |
| `prl/payroll/PayrollRunListPage.tsx` | Danh sách kỳ lương |
| `prl/payroll/PayrollRunFormPage.tsx` | Tạo kỳ lương → preview → tính → phê duyệt → ghi sổ |
| `prl/payroll/PayrollRunDetailPage.tsx` | Bảng lương: NV, Ngày công, Lương CB, PC cố định, Số chuyến, PC giao vận, DT DV, HH KTV, Gross, BHXH, TNCN, Net |
| `prl/payroll/components/DeliveryPreviewModal.tsx` | Modal xem trước phụ cấp giao vận (số chuyến × đơn giá) |
| `prl/payroll/components/CommissionPreviewModal.tsx` | Modal xem trước hoa hồng KTV (DT dịch vụ × tỷ lệ) |
| `prl/config/DeliveryAllowanceConfigPage.tsx` | Cấu hình phụ cấp giao vận (VND/chuyến, min chuyến) |
| `prl/config/ServiceCommissionConfigPage.tsx` | Cấu hình hoa hồng KTV (tỷ lệ main/support) |
| `prl/config/SIConfigPage.tsx` | Cấu hình tỷ lệ BHXH (NV/CT, effective_from) *(v1.1.5)* |
| `prl/config/TaxBracketConfigPage.tsx` | Cấu hình biểu thuế TNCN 7 bậc lũy tiến *(v1.1.5)* |
| `prl/advances/AdvanceListPage.tsx` | Tạm ứng lương |

### 6.10 Module SHP — Vận chuyển (quan trọng)

| File | Mô tả |
|------|-------|
| `shp/orders/OrderListPage.tsx` | Danh sách đơn VC + filter carrier_type |
| `shp/orders/OrderFormPage.tsx` | Form tạo đơn VC: Radio chọn external/internal → hiển thị CarrierSelect hoặc DeliveryStaffSelect |
| `shp/orders/OrderDetailPage.tsx` | Chi tiết + Tracking timeline + nút "Xác nhận giao" (internal) + nút "Thu COD" |
| `shp/orders/components/CodReceiveModal.tsx` | Modal thu COD: nhập số tiền → gọi API |
| `shp/carriers/CarrierListPage.tsx` | Danh sách đơn vị VC bên ngoài |
| `shp/returns/ReturnListPage.tsx` | Hoàn hàng |
| `shp/reconciliations/ReconciliationPage.tsx` | Đối soát phí (chỉ external) |

### 6.11 Module ACC — Kế toán

| File | Mô tả |
|------|-------|
| `acc/accounts/AccountListPage.tsx` | Hệ thống tài khoản (tree view, bao gồm TK 5113) |
| `acc/vouchers/VoucherListPage.tsx` | Bút toán thủ công |
| `acc/vouchers/VoucherFormPage.tsx` | Tạo bút toán: chọn loại giao dịch → điền sẵn TK Nợ/Có |
| `acc/ledger/LedgerPage.tsx` | Sổ cái: chọn TK + kỳ → bảng phát sinh |
| `acc/reports/BalanceSheetPage.tsx` | Bảng cân đối kế toán |
| `acc/reports/IncomePage.tsx` | Báo cáo KQKD (5111 + 5113 phân tách) |
| `acc/reports/RevenueComparisonPage.tsx` | So sánh DT thương mại (5111) vs dịch vụ (5113) |
| `acc/event-mappings/EventMappingPage.tsx` | Quản lý ánh xạ sự kiện |

### 6.12 Module AUD

| File | Mô tả |
|------|-------|
| `aud/logs/AuditLogListPage.tsx` | Danh sách nhật ký kiểm toán + filter |
| `aud/logs/AuditLogDetailPage.tsx` | Chi tiết: before/after từng field thay đổi |
| `aud/entity/EntityHistoryPage.tsx` | Lịch sử theo đối tượng cụ thể |

---

## VII. ROUTING (config/routes.tsx)

### Cấu trúc URL

```
/                         → Dashboard
/login                    → Trang đăng nhập
/forbidden                → Trang không có quyền

/sys/branches             → Quản lý chi nhánh
/sys/profiles             → Quản lý profile
/sys/profiles/:id         → Chi tiết profile

/usr/users                → Quản lý người dùng
/usr/roles                → Vai trò
/usr/groups               → Nhóm

/sal/invoices             → Danh sách hóa đơn bán
/sal/invoices/new         → Tạo hóa đơn
/sal/invoices/:id         → Chi tiết hóa đơn
/sal/quotations           → Báo giá
/sal/returns              → Trả hàng
/sal/receivables          → Công nợ phải thu
/sal/reports              → Báo cáo bán hàng

/pur/requests             → Phiếu đề xuất
/pur/requests/pending-items → Danh sách items yêu cầu chờ PO (PUR-AGG-01) *(v1.1.5)*
/pur/orders               → PO
/pur/orders/new           → Tạo PO thủ công
/pur/orders/from-items    → Tạo PO từ items đã chọn (PUR-AGG-02) *(v1.1.5)*
/pur/orders/:id           → Chi tiết PO
/pur/invoices             → Hóa đơn mua
/pur/payables             → Công nợ phải trả

/inv/products             → Sản phẩm
/inv/inventory            → Tồn kho
/inv/receipts             → Phiếu nhập
/inv/issues               → Phiếu xuất
/inv/transfers            → Chuyển kho
/inv/pricelists           → Bảng giá

/fnd/cash                 → Sổ quỹ TM
/fnd/bank                 → Sổ tiền gửi NH
/fnd/receipts             → Phiếu thu
/fnd/payments             → Phiếu chi

/prl/employees            → Nhân viên
/prl/attendance           → Chấm công
/prl/payroll/runs         → Kỳ lương
/prl/payroll/runs/new     → Tạo kỳ lương
/prl/payroll/runs/:id     → Chi tiết bảng lương
/prl/config/delivery-allowance  → Cấu hình PC giao vận
/prl/config/service-commission  → Cấu hình HH KTV
/prl/config/si-config           → Cấu hình tỷ lệ BHXH *(v1.1.5)*
/prl/config/tax-brackets        → Biểu thuế TNCN *(v1.1.5)*
/prl/advances             → Tạm ứng lương

/shp/orders               → Đơn vận chuyển
/shp/orders/new           → Tạo đơn VC
/shp/orders/:id           → Chi tiết + tracking
/shp/carriers             → Đơn vị VC
/shp/returns              → Hoàn hàng
/shp/reconciliations      → Đối soát phí

/acc/accounts             → Hệ thống tài khoản
/acc/vouchers             → Bút toán
/acc/ledger               → Sổ cái
/acc/reports/balance-sheet→ Bảng CĐKT
/acc/reports/income       → KQKD
/acc/reports/revenue-comparison → So sánh DT TM vs DV
/acc/event-mappings       → Ánh xạ sự kiện

/aud/logs                 → Nhật ký kiểm toán
/aud/logs/:id             → Chi tiết
/aud/entity/:type/:id     → Lịch sử đối tượng
```

### PermissionRoute Component

```typescript
function PermissionRoute({ permission, children }) {
  const hasPermission = useAuthStore(s => s.hasPermission(permission));
  if (!hasPermission) return <Navigate to="/forbidden" replace />;
  return <Suspense fallback={<PageSkeleton />}>{children}</Suspense>;
}
```

---

## VIII. TANSTACK QUERY — QUY ƯỚC QUERY KEYS

```typescript
// Cấu trúc: [module, resource, id?, params?]
['sal', 'invoices']                     // list
['sal', 'invoices', { page:1, status:'draft' }]  // list với filter
['sal', 'invoices', invoiceId]          // detail
['sal', 'invoices', invoiceId, 'technical-staff']  // sub-resource

['prl', 'payroll', 'runs']
['prl', 'payroll', 'runs', runId]
['prl', 'config', 'delivery-allowance', branchId]

['ntf', 'unread']                       // polling 30s
['my-branches']                         // branches của user
```

---

## IX. FORM VALIDATION — ZOD SCHEMAS

### InvoiceFormSchema

```typescript
const invoiceSchema = z.object({
  customer_id: z.string().uuid('Vui lòng chọn khách hàng'),
  sale_type: z.enum(['product', 'service']),
  delivery_type: z.enum(['at_place', 'delivery']),
  payment_method: z.enum(['cash', 'bank', 'credit']),
  warehouse_id: z.string().uuid().optional(),
  lines: z.array(z.object({
    product_id: z.string().uuid(),
    qty: z.number().positive('Số lượng phải > 0'),
    unit_price: z.number().nonneg(),
    discount: z.number().min(0).max(100).default(0),
  })).min(1, 'Cần ít nhất 1 dòng'),
}).refine(
  d => d.sale_type === 'service' || !!d.warehouse_id,
  { message: 'Bán hàng thương mại cần chọn kho', path: ['warehouse_id'] }
);
```

### PurchaseInvoiceFormSchema

```typescript
const purInvoiceSchema = z.object({
  supplier_id: z.string().uuid(),
  shipping_fee: z.number().nonneg().default(0),
  shipping_cost_method: z.enum(['into_stock', 'expense']).optional(),
  lines: z.array(/* ... */),
}).refine(
  d => d.shipping_fee === 0 || !!d.shipping_cost_method,
  { message: 'Vui lòng chọn phương án hạch toán phí vận chuyển', path: ['shipping_cost_method'] }
);
```

---

## X. RESPONSIVE LAYOUT

| Breakpoint | Sidebar | Layout |
|-----------|---------|--------|
| ≥ 1280px | Cố định 240px | Sidebar + content song song |
| 768–1279px | Icon only 64px | Auto-collapse khi resize |
| < 768px | Ẩn (Drawer) | Hamburger button trong header |

---

## XI. SIDEBAR MENU CONFIG

```typescript
// components/AppShell/menuConfig.ts
export const menuConfig: MenuItem[] = [
  { key: 'dashboard', label: 'Tổng quan', icon: <DashboardOutlined />, path: '/' },
  {
    key: 'sal', label: 'Bán hàng', icon: <ShoppingCartOutlined />,
    anyPermission: ['sal.invoice.read', 'sal.quotation.read', 'sal.report.read'],
    children: [
      { key: 'sal-invoices',    label: 'Hóa đơn',    path: '/sal/invoices',    permission: 'sal.invoice.read' },
      { key: 'sal-quotations',  label: 'Báo giá',    path: '/sal/quotations',  permission: 'sal.quotation.read' },
      { key: 'sal-returns',     label: 'Trả hàng',   path: '/sal/returns',     permission: 'sal.return.read' },
      { key: 'sal-ar',          label: 'Công nợ KH', path: '/sal/receivables', permission: 'sal.ar.read' },
      { key: 'sal-reports',     label: 'Báo cáo',    path: '/sal/reports',     permission: 'sal.report.read' },
    ],
  },
  {
    key: 'pur', label: 'Mua hàng', icon: <ImportOutlined />,
    anyPermission: ['pur.request.read', 'pur.po.read', 'pur.invoice.read'],
    children: [
      { key: 'pur-requests',      label: 'Đề xuất nhập',  path: '/pur/requests',              permission: 'pur.request.read' },
      { key: 'pur-pending-items', label: 'Items chờ đặt', path: '/pur/requests/pending-items', permission: 'pur.aggregated_request.view' },
      { key: 'pur-orders',        label: 'Đơn đặt hàng', path: '/pur/orders',                 permission: 'pur.po.read' },
      { key: 'pur-invoices',      label: 'Hóa đơn mua',  path: '/pur/invoices',               permission: 'pur.invoice.read' },
      { key: 'pur-ap',            label: 'Công nợ NCC',  path: '/pur/payables',               permission: 'pur.ap.read' },
    ],
  },
  {
    key: 'inv', label: 'Kho hàng', icon: <InboxOutlined />,
    anyPermission: ['inv.product.read', 'inv.stock.read'],
    children: [
      { key: 'inv-products',   label: 'Sản phẩm',   path: '/inv/products',   permission: 'inv.product.read' },
      { key: 'inv-inventory',  label: 'Tồn kho',     path: '/inv/inventory',  permission: 'inv.stock.read' },
      { key: 'inv-receipts',   label: 'Phiếu nhập',  path: '/inv/receipts',   permission: 'inv.receipt.read' },
      { key: 'inv-issues',     label: 'Phiếu xuất',  path: '/inv/issues',     permission: 'inv.issue.read' },
      { key: 'inv-transfers',  label: 'Chuyển kho',  path: '/inv/transfers',  permission: 'inv.transfer.read' },
    ],
  },
  {
    key: 'fnd', label: 'Quỹ & Ngân hàng', icon: <BankOutlined />,
    anyPermission: ['fnd.cash.read', 'fnd.bank.read'],
    children: [
      { key: 'fnd-cash',     label: 'Sổ quỹ TM',   path: '/fnd/cash',     permission: 'fnd.cash.read' },
      { key: 'fnd-bank',     label: 'Tiền gửi NH',  path: '/fnd/bank',     permission: 'fnd.bank.read' },
      { key: 'fnd-receipts', label: 'Phiếu thu',    path: '/fnd/receipts', permission: 'fnd.receipt.read' },
      { key: 'fnd-payments', label: 'Phiếu chi',    path: '/fnd/payments', permission: 'fnd.payment.read' },
    ],
  },
  {
    key: 'prl', label: 'Lương & Nhân sự', icon: <TeamOutlined />,
    anyPermission: ['prl.employee.read', 'prl.payroll.read'],
    children: [
      { key: 'prl-employees',   label: 'Nhân viên',         path: '/prl/employees',      permission: 'prl.employee.read' },
      { key: 'prl-attendance',  label: 'Chấm công',         path: '/prl/attendance',     permission: 'prl.attendance.read' },
      { key: 'prl-payroll',     label: 'Bảng lương',        path: '/prl/payroll/runs',   permission: 'prl.payroll.read' },
      { key: 'prl-advances',    label: 'Tạm ứng lương',     path: '/prl/advances',       permission: 'prl.advance.read' },
      { key: 'prl-cfg-del',     label: 'PC Giao vận',       path: '/prl/config/delivery-allowance', permission: 'prl.config.update' },
      { key: 'prl-cfg-svc',     label: 'HH Kỹ thuật viên', path: '/prl/config/service-commission', permission: 'prl.config.update' },
      { key: 'prl-cfg-si',      label: 'Tỷ lệ BHXH',       path: '/prl/config/si-config',          permission: 'prl.config.update' },
      { key: 'prl-cfg-tax',     label: 'Biểu thuế TNCN',   path: '/prl/config/tax-brackets',       permission: 'prl.config.update' },
    ],
  },
  {
    key: 'shp', label: 'Vận chuyển', icon: <CarOutlined />,
    anyPermission: ['shp.order.read', 'shp.carrier.read'],
    children: [
      { key: 'shp-orders',          label: 'Đơn vận chuyển',  path: '/shp/orders',          permission: 'shp.order.read' },
      { key: 'shp-carriers',        label: 'Đơn vị VC',       path: '/shp/carriers',        permission: 'shp.carrier.read' },
      { key: 'shp-returns',         label: 'Hoàn hàng',       path: '/shp/returns',         permission: 'shp.return.read' },
      { key: 'shp-reconciliations', label: 'Đối soát phí',    path: '/shp/reconciliations', permission: 'shp.reconciliation.read' },
    ],
  },
  {
    key: 'acc', label: 'Kế toán', icon: <AccountBookOutlined />,
    anyPermission: ['acc.coa.read', 'acc.report.read'],
    children: [
      { key: 'acc-accounts',    label: 'Hệ thống TK',    path: '/acc/accounts',            permission: 'acc.coa.read' },
      { key: 'acc-vouchers',    label: 'Bút toán',       path: '/acc/vouchers',            permission: 'acc.voucher.read' },
      { key: 'acc-ledger',      label: 'Sổ cái',         path: '/acc/ledger',              permission: 'acc.ledger.read' },
      { key: 'acc-bs',          label: 'Bảng CĐKT',      path: '/acc/reports/balance-sheet', permission: 'acc.report.read' },
      { key: 'acc-income',      label: 'KQKD',           path: '/acc/reports/income',      permission: 'acc.report.read' },
      { key: 'acc-rev-cmp',     label: 'TM vs DV',       path: '/acc/reports/revenue-comparison', permission: 'acc.report.read' },
      { key: 'acc-em',          label: 'Ánh xạ sự kiện', path: '/acc/event-mappings',      permission: 'acc.config.read' },
    ],
  },
  {
    key: 'aud', label: 'Nhật ký', icon: <AuditOutlined />,
    anyPermission: ['aud.log.read'],
    children: [
      { key: 'aud-logs', label: 'Nhật ký kiểm toán', path: '/aud/logs', permission: 'aud.log.read' },
    ],
  },
  {
    key: 'sys', label: 'Hệ thống', icon: <SettingOutlined />,
    anyPermission: ['sys.branch.read', 'sys.profile.read', 'usr.user.read'],
    children: [
      { key: 'sys-branches', label: 'Chi nhánh',    path: '/sys/branches', permission: 'sys.branch.read' },
      { key: 'sys-profiles', label: 'Danh mục đối tác', path: '/sys/profiles', permission: 'sys.profile.read' },
      { key: 'usr-users',    label: 'Người dùng',   path: '/usr/users',    permission: 'usr.user.read' },
      { key: 'usr-roles',    label: 'Vai trò',      path: '/usr/roles',    permission: 'usr.role.read' },
    ],
  },
];
```

---

## XII. TỔNG HỢP TRANG (~75 trang)

| Module | Số trang | Trang chính |
|--------|:-------:|-------------|
| Auth | 2 | Login, Forbidden |
| Dashboard | 1 | Dashboard |
| SYS | 5 | Branches, Profiles, ProfileDetail, ProfileForm, Banks |
| USR | 5 | Users, UserDetail, Roles, RolePermissions, Groups |
| SAL | 9 | InvoiceList, InvoiceForm, InvoiceDetail, QuotationList, QuotationForm, ReturnList, ReturnDetail, ReceivableList, Reports |
| PUR | 10 | RequestList, RequestForm, **PendingItemsPage**, OrderList, OrderForm, **OrderFormFromItems**, OrderDetail, InvoiceList, InvoiceForm, PayableList *(v1.1.5: +2)* |
| INV | 9 | ProductList, ProductForm (+ ImageTab), Inventory, ReceiptList, IssueList, TransferList, PriceList, Reports *(v1.1.5: +1 tab)* |
| FND | 5 | CashBook, BankBook, ReceiptList, PaymentList, CashFlow |
| PRL | 11 | EmployeeList, EmployeeDetail, AttendanceSheet, PayrollRunList, PayrollRunForm, PayrollRunDetail, DeliveryConfig, CommissionConfig, **SIConfig**, **TaxBracketConfig**, AdvanceList *(v1.1.5: +2)* |
| SHP | 7 | OrderList, OrderForm, OrderDetail, CarrierList, ReturnList, ReconciliationList |
| ACC | 8 | AccountList, VoucherList, VoucherForm, LedgerPage, BalanceSheet, Income, RevenueComparison, EventMappings |
| AUD | 3 | LogList, LogDetail, EntityHistory |
| **Tổng** | **~75** | |
