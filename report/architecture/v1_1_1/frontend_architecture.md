# KIẾN TRÚC FRONTEND — TS PORTAL (Khối 2)
**Phiên bản:** v1.1.1 | **Ngày:** 21/04/2026
**Tham khảo:** report/general/v_1_1_3, requirements/architecture_v1.txt

---

## I. TỔNG QUAN

Frontend TS Portal là **hệ thống quản lý nội bộ** (Internal Management Portal), nơi người dùng thực hiện toàn bộ nghiệp vụ: bán hàng, mua hàng, kho, lương, kế toán, v.v.

Các đặc tính bắt buộc:
- **Permission-driven**: Mỗi user chỉ thấy những gì họ có quyền
- **Portal design**: Điều hướng theo module, sidebar, breadcrumb
- **Responsive**: Hoạt động tốt trên cả desktop và mobile
- **Multi-branch**: User có thể switch giữa các chi nhánh được gán

---

## II. NGUYÊN TẮC THIẾT KẾ

| # | Nguyên tắc | Mô tả |
|---|-----------|-------|
| 1 | **Permission-first** | Menu, route, button đều kiểm tra quyền trước khi render |
| 2 | **Module-based routing** | URL cấu trúc: `/{module}/{feature}/{action}` |
| 3 | **Lazy loading** | Mỗi module được load on-demand, giảm bundle ban đầu |
| 4 | **Centralized state** | State global: auth, permissions, current branch |
| 5 | **API-driven** | Mọi dữ liệu từ Internal API — không hard-code |
| 6 | **Mobile-first responsive** | Layout thích ứng từ 320px đến 2560px |
| 7 | **Consistent UX** | Design system chung cho tất cả module |

---

## III. KIẾN TRÚC TỔNG QUAN

```
┌─────────────────────────────────────────────────────────────────┐
│                     PRESENTATION LAYER                          │
│                                                                  │
│  ┌─────────────────────────────────────────────────────────┐    │
│  │                  SHELL / LAYOUT                          │    │
│  │  ┌──────────┐  ┌──────────────────────────────────────┐ │    │
│  │  │ Sidebar  │  │           Main Content               │ │    │
│  │  │  Nav     │  │  ┌────────────┐  ┌────────────────┐  │ │    │
│  │  │  (by     │  │  │ Breadcrumb │  │ Header Actions │  │ │    │
│  │  │  perms)  │  │  └────────────┘  └────────────────┘  │ │    │
│  │  │          │  │  ┌────────────────────────────────┐  │ │    │
│  │  │          │  │  │         Page Component          │  │ │    │
│  │  │          │  │  │  (Module Feature View)          │  │ │    │
│  │  └──────────┘  │  └────────────────────────────────┘  │ │    │
│  └─────────────────────────────────────────────────────────┘    │
└────────────────────────────┬────────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────────┐
│                     APPLICATION LAYER                            │
│  Router (permission guards) | State Management | Auth Service    │
│  Permission Service | API Client | Cache | i18n                  │
└────────────────────────────┬────────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────────┐
│                    MODULE PAGES LAYER                            │
│  SYS | USR | SAL | PUR | INV | FND | PRL | SHP | ACC | AUD     │
└────────────────────────────┬────────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────────┐
│                    SHARED COMPONENTS LAYER                       │
│  DataTable | Form | Modal | Filter | Charts | FileUpload         │
│  StatusBadge | PermissionGate | SearchInput | Pagination         │
└────────────────────────────┬────────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────────┐
│                     API CLIENT LAYER                             │
│  Axios instance | Auth interceptor | Error handler | Retry       │
│  → /api/internal/v1/...                                          │
└─────────────────────────────────────────────────────────────────┘
```

---

## IV. CÔNG NGHỆ ĐỀ XUẤT

### 4.1 Stack Frontend

| Thành phần | Công nghệ | Lý do |
|-----------|-----------|-------|
| Framework | **React 18** + TypeScript | Ecosystem lớn, type-safe, phù hợp SPA phức tạp |
| Build tool | **Vite** | Build nhanh, HMR tức thì |
| Routing | **React Router v6** | Nested routes, lazy loading, guards |
| State | **Zustand** | Nhẹ, đơn giản hơn Redux, đủ cho portal |
| Server state | **TanStack Query (React Query)** | Cache API, refetch, pagination tự động |
| UI Framework | **Ant Design 5** | Bộ component ERP/portal đầy đủ, hỗ trợ table, form, chart |
| Styling | **Tailwind CSS** + Ant Design token | Responsive, customizable |
| Form | **React Hook Form** + **Zod** | Validate client-side trước khi submit |
| Charts | **Recharts** hoặc **ECharts** | Dashboard, báo cáo doanh thu |
| Table | Ant Design Table | Sort, filter, pagination, virtualized |
| Icons | **Ant Design Icons** | Nhất quán với UI Framework |
| Date | **Day.js** | Nhẹ, hỗ trợ locale tiếng Việt |
| Export | **xlsx** + **jspdf** | Xuất Excel, PDF client-side |
| Mobile | **Responsive** (CSS) + **PWA** | Không cần native app riêng ban đầu |

### 4.2 Cấu trúc thư mục

```
src/
├── app/
│   ├── App.tsx               ← Root component, Router setup
│   ├── routes.tsx            ← Route definitions với lazy imports
│   └── store/                ← Zustand stores
│       ├── auth.store.ts     ← User, tokens, current branch
│       └── permission.store.ts ← effective_permissions cache
│
├── shared/
│   ├── components/           ← Shared UI components
│   │   ├── DataTable/
│   │   ├── PermissionGate/   ← Hide nếu không có quyền
│   │   ├── SearchInput/
│   │   ├── StatusBadge/
│   │   └── PageLayout/
│   ├── hooks/                ← usePermission, useBranch, useSearch
│   ├── api/                  ← Axios instance, interceptors
│   │   ├── client.ts
│   │   └── endpoints/        ← API endpoint constants
│   └── utils/                ← formatCurrency, formatDate, v.v.
│
└── modules/
    ├── auth/                 ← Login, logout, profile
    ├── dashboard/            ← Tổng quan, KPI cards
    ├── sys/                  ← SYS module pages
    ├── usr/                  ← USR module pages
    ├── sal/                  ← SAL module pages
    ├── pur/                  ← PUR module pages
    ├── inv/                  ← INV module pages
    ├── fnd/                  ← FND module pages
    ├── prl/                  ← PRL module pages
    ├── shp/                  ← SHP module pages
    ├── acc/                  ← ACC module pages
    └── aud/                  ← AUD module pages
```

---

## V. HỆ THỐNG PHÂN QUYỀN TRÊN FRONTEND

### 5.1 Mô hình quyền

Phân quyền 3 cấp: **Module → Feature → Action**

```typescript
// Ví dụ effective_permissions
{
  "sal.invoice.read": true,
  "sal.invoice.create": true,
  "sal.invoice.delete": false,   ← bị deny
  "prl.payroll.approve": false,  ← không có
  "acc.reports.read": true,
}
```

### 5.2 Route Guard

```typescript
// routes.tsx
const routes = [
  {
    path: '/sal/invoices',
    element: <PermissionRoute permission="sal.invoice.read"><InvoiceListPage /></PermissionRoute>,
    lazy: () => import('./modules/sal/InvoicePage'),
  },
  {
    path: '/prl/payroll',
    element: <PermissionRoute permission="prl.payroll.read"><PayrollPage /></PermissionRoute>,
  },
]

// PermissionRoute component
function PermissionRoute({ permission, children }) {
  const hasPermission = usePermission(permission);
  if (!hasPermission) return <Navigate to="/forbidden" />;
  return children;
}
```

### 5.3 Menu Navigation — Hiển thị theo quyền

```typescript
// Sidebar menu — tự động ẩn nếu không có quyền nào trong module
const menuItems = [
  {
    key: 'sal',
    label: 'Bán hàng',
    icon: <ShoppingCartOutlined />,
    permission: 'sal.*',   ← Hiển thị nếu có ít nhất 1 quyền sal.*
    children: [
      { key: 'sal-invoices', label: 'Hóa đơn', permission: 'sal.invoice.read', path: '/sal/invoices' },
      { key: 'sal-quotations', label: 'Báo giá', permission: 'sal.quotation.read', path: '/sal/quotations' },
      { key: 'sal-reports', label: 'Báo cáo', permission: 'sal.report.read', path: '/sal/reports' },
    ]
  },
  // ... các module khác
]
```

### 5.4 Component-level Permission Gate

```typescript
// Ẩn button nếu không có quyền tạo
<PermissionGate permission="sal.invoice.create">
  <Button type="primary" onClick={handleCreate}>Tạo hóa đơn</Button>
</PermissionGate>

// Ẩn cột "Thao tác" nếu không có quyền
<PermissionGate permission="sal.invoice.delete">
  <Button danger onClick={() => handleDelete(record.id)}>Xóa</Button>
</PermissionGate>
```

---

## VI. CÁC MÀN HÌNH CHÍNH

### 6.1 Dashboard (Tổng quan)

| Thành phần | Nội dung |
|-----------|---------|
| KPI Cards | Doanh thu hôm nay, tháng này; số đơn hàng; tồn kho thấp |
| Biểu đồ doanh thu | Line chart: 12 tháng gần nhất (TM + dịch vụ) |
| Top sản phẩm | Bar chart top 10 sản phẩm bán chạy |
| Công nợ sắp đến hạn | Table: AR + AP trong 7 ngày tới |
| Thông báo | Badge đếm thông báo chưa đọc |

### 6.2 Module SYS — Dữ liệu dùng chung

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh sách chi nhánh | /sys/branches | sys.branch.read |
| Quản lý Profile (KH/NCC/NV) | /sys/profiles | sys.profile.read |
| Chi tiết Profile | /sys/profiles/:id | sys.profile.read |
| Tạo/sửa Profile | /sys/profiles/:id/edit | sys.profile.create/update |
| Danh mục ngân hàng | /sys/banks | sys.bank.read |
| Điều khoản thanh toán | /sys/payment-terms | sys.config.read |

### 6.3 Module USR — Người dùng & Phân quyền

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh sách User | /usr/users | usr.user.read |
| Chi tiết User + Phân quyền | /usr/users/:id | usr.user.read |
| Quản lý vai trò | /usr/roles | usr.role.read |
| Cài đặt quyền cho Role | /usr/roles/:id/permissions | usr.role.update |
| Nhóm người dùng | /usr/groups | usr.group.read |
| Lịch sử đăng nhập | /usr/sessions | usr.audit.read |

### 6.4 Module SAL — Bán hàng

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh sách hóa đơn | /sal/invoices | sal.invoice.read |
| Tạo hóa đơn thương mại | /sal/invoices/new?type=product | sal.invoice.create |
| Tạo hóa đơn dịch vụ | /sal/invoices/new?type=service | sal.invoice.create |
| Chi tiết hóa đơn | /sal/invoices/:id | sal.invoice.read |
| Gắn KTV vào hóa đơn DV | /sal/invoices/:id (tab KTV) | sal.invoice.update |
| Danh sách báo giá | /sal/quotations | sal.quotation.read |
| Phiếu trả hàng | /sal/returns | sal.return.read |
| Công nợ phải thu | /sal/receivables | sal.ar.read |
| Báo cáo doanh thu | /sal/reports | sal.report.read |
| Báo cáo DT dịch vụ theo KTV | /sal/reports/service-by-staff | sal.report.read |

**Form hóa đơn (sale_type='service'):**
- Section chính: Thông tin KH, ngày lập, hạn thanh toán, phương thức TT
- Section dịch vụ: Danh sách dịch vụ + đơn giá + VAT
- Tab KTV: Chọn KTV chính + KTV hỗ trợ + commission_rate + revenue_share
- KHÔNG hiển thị trường kho hàng

### 6.5 Module PUR — Mua hàng

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Phiếu đề xuất nhập | /pur/requests | pur.request.read |
| Tổng hợp yêu cầu (QL) | /pur/requests/aggregate | pur.po.create |
| Danh sách PO | /pur/orders | pur.po.read |
| Tạo/sửa PO (có section vận chuyển) | /pur/orders/new | pur.po.create |
| Hóa đơn mua | /pur/invoices | pur.invoice.read |
| Khai báo phí VC | /pur/invoices/:id/shipping | pur.invoice.update |
| Thanh toán NCC | /pur/payments | pur.payment.read |
| Công nợ phải trả | /pur/payables | pur.ap.read |

**Form PO (section vận chuyển):**
```
Phương thức vận chuyển: [Không có] [Nội bộ] [Bên ngoài]
  → Nội bộ: Chọn nhân viên giao vận
  → Bên ngoài: Chọn nhà vận chuyển
Phí vận chuyển: [__________]
```

**Form hóa đơn mua (section phương án hạch toán phí VC):**
```
Phương án hạch toán phí VC: [Vào giá nhập kho (Dr 156)] [Vào chi phí (Dr 6411)]
```

### 6.6 Module INV — Kho hàng

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh mục sản phẩm | /inv/products | inv.product.read |
| Chi tiết tồn kho | /inv/inventory | inv.stock.read |
| Phiếu nhập kho | /inv/receipts | inv.receipt.read |
| Phiếu xuất kho | /inv/issues | inv.issue.read |
| Phiếu chuyển kho | /inv/transfers | inv.transfer.read |
| Bảng giá | /inv/pricelists | inv.pricelist.read |
| Báo cáo tồn kho | /inv/reports | inv.report.read |
| Thẻ kho | /inv/reports/card/:productId | inv.report.read |

### 6.7 Module FND — Quỹ & Ngân hàng

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Sổ quỹ tiền mặt | /fnd/cash | fnd.cash.read |
| Sổ tiền gửi NH | /fnd/bank | fnd.bank.read |
| Phiếu thu | /fnd/receipts | fnd.receipt.read |
| Phiếu chi | /fnd/payments | fnd.payment.read |
| Tổng hợp thu/chi | /fnd/reports | fnd.report.read |

### 6.8 Module PRL — Lương & Nhân sự

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh sách nhân viên | /prl/employees | prl.employee.read |
| Hồ sơ nhân viên | /prl/employees/:id | prl.employee.read |
| Bảng chấm công | /prl/attendance | prl.attendance.read |
| Kỳ tính lương | /prl/payroll/runs | prl.payroll.read |
| Tính lương (có preview phụ cấp + hoa hồng) | /prl/payroll/runs/new | prl.payroll.create |
| Bảng lương chi tiết | /prl/payroll/runs/:id | prl.payroll.read |
| Cấu hình phụ cấp giao vận | /prl/config/delivery-allowance | prl.config.update |
| Cấu hình hoa hồng KTV | /prl/config/service-commission | prl.config.update |
| Tạm ứng lương | /prl/advances | prl.advance.read |

**Form tính lương (có cột mới v1.1.3):**
| Nhân viên | Ngày công | Lương cơ bản | Phụ cấp cố định | Số chuyến giao | Phụ cấp giao vận | DT dịch vụ | Hoa hồng KTV | Gross | BHXH | TNCN | Net |
|-----------|-----------|------------|----------------|---------------|-----------------|-----------|-------------|-------|------|------|-----|

### 6.9 Module SHP — Vận chuyển

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh sách đơn vận chuyển | /shp/orders | shp.order.read |
| Tạo đơn bên ngoài | /shp/orders/new?type=external | shp.order.create |
| Tạo đơn nội bộ | /shp/orders/new?type=internal | shp.order.create |
| Chi tiết + Tracking | /shp/orders/:id | shp.order.read |
| Xác nhận giao thành công (nội bộ) | /shp/orders/:id (action button) | shp.order.update |
| Thu COD nội bộ | /shp/orders/:id/cod | shp.cod.update |
| Đơn vị vận chuyển | /shp/carriers | shp.carrier.read |
| Hoàn hàng | /shp/returns | shp.return.read |
| Đối soát phí | /shp/reconciliations | shp.reconciliation.read |

**Form tạo đơn vận chuyển:**
```
Loại vận chuyển: [Bên ngoài ▼]  [Nội bộ ▼]
  → Bên ngoài: Chọn nhà vận chuyển (GHTK, GHN...)
  → Nội bộ: Chọn nhân viên giao vận (dropdown từ usr_users)
```

### 6.10 Module ACC — Kế toán

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Hệ thống tài khoản | /acc/accounts | acc.coa.read |
| Bút toán thủ công | /acc/vouchers | acc.voucher.read |
| Sổ cái | /acc/ledger | acc.ledger.read |
| Bảng cân đối kế toán | /acc/reports/balance-sheet | acc.report.read |
| Báo cáo KQKD | /acc/reports/income | acc.report.read |
| Báo cáo DT TM vs DV (TK 5111 vs 5113) | /acc/reports/revenue-comparison | acc.report.read |
| Ánh xạ sự kiện | /acc/event-mappings | acc.config.read |

### 6.11 Module AUD — Nhật ký kiểm toán

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh sách nhật ký | /aud/logs | aud.log.read |
| Chi tiết thay đổi | /aud/logs/:id | aud.log.read |
| Lịch sử theo đối tượng | /aud/entity/:type/:id | aud.log.read |

---

## VII. LAYOUT & ĐIỀU HƯỚNG

### 7.1 Shell Layout

```
┌─────────────────────────────────────────────────────────────────┐
│  HEADER: Logo | Chi nhánh hiện tại ▼ | Thông báo 🔔 | Avatar  │
├────────────┬────────────────────────────────────────────────────┤
│            │  Breadcrumb: Bán hàng > Hóa đơn > Chi tiết         │
│  SIDEBAR   ├────────────────────────────────────────────────────┤
│            │                                                     │
│  Dashboard │              PAGE CONTENT                          │
│  ── Bán    │                                                     │
│     hàng   │  [DataTable / Form / Detail View]                  │
│  ── Mua    │                                                     │
│     hàng   │                                                     │
│  ── Kho    │                                                     │
│  ── Lương  │                                                     │
│  ── Kế     │                                                     │
│     toán   │                                                     │
│  ── Admin  │                                                     │
│            │                                                     │
└────────────┴────────────────────────────────────────────────────┘
```

### 7.2 Responsive Behavior

| Breakpoint | Layout |
|-----------|--------|
| ≥ 1280px (Desktop) | Sidebar mở, nội dung full width |
| 768–1279px (Tablet) | Sidebar thu gọn (icon only), nội dung chiếm toàn bộ |
| < 768px (Mobile) | Sidebar ẩn, mở bằng hamburger menu |

### 7.3 Switch Chi nhánh

- Header có dropdown "Chi nhánh hiện tại"
- Chỉ hiển thị các chi nhánh user được gán
- Khi switch: reset API cache, reload permissions cho branch mới
- `branch_id` được gửi theo mỗi API request (header: `X-Branch-ID`)

---

## VIII. COMPONENT DESIGN SYSTEM

### 8.1 Shared Components

| Component | Mô tả |
|-----------|-------|
| `<DataTable>` | Table với sort, filter, pagination, export, column toggle |
| `<PermissionGate>` | Wrap component — ẩn nếu không có quyền |
| `<PageLayout>` | Header + breadcrumb + action buttons |
| `<SearchInput>` | Debounce search với highlight kết quả |
| `<StatusBadge>` | Badge màu sắc theo status (Nháp/Ghi sổ/Đã hủy) |
| `<MoneyInput>` | Input số tiền với format VND |
| `<ProfileSelect>` | Dropdown tìm kiếm Profile (KH/NCC/NV) |
| `<ProductSelect>` | Dropdown tìm kiếm sản phẩm + tồn kho |
| `<BranchSelect>` | Dropdown chi nhánh (đã filter theo quyền) |
| `<FileUpload>` | Upload Excel import, PDF |
| `<ConfirmModal>` | Dialog xác nhận action quan trọng |

### 8.2 DataTable chuẩn

```typescript
<DataTable
  columns={columns}
  fetchFn={(params) => api.sal.invoices.list(params)}  // TanStack Query
  filters={<InvoiceFilters />}
  rowActions={[
    { label: 'Xem', permission: 'sal.invoice.read', onClick: handleView },
    { label: 'Ghi sổ', permission: 'sal.invoice.post', onClick: handlePost },
    { label: 'Hủy', permission: 'sal.invoice.cancel', danger: true, onClick: handleCancel },
  ]}
  exportConfig={{ filename: 'hoa-don-ban-hang', columns: exportColumns }}
/>
```

### 8.3 Form chuẩn

```typescript
// Form tạo hóa đơn — React Hook Form + Zod validation
const schema = z.object({
  customer_id: z.string().uuid('Vui lòng chọn khách hàng'),
  sale_type: z.enum(['product', 'service']),
  delivery_type: z.enum(['at_place', 'delivery']),
  warehouse_id: z.string().uuid().optional(),
  lines: z.array(InvoiceLineSchema).min(1, 'Cần ít nhất 1 dòng sản phẩm'),
}).refine(
  (data) => data.sale_type === 'service' || !!data.warehouse_id,
  { message: 'Bán hàng thương mại cần chọn kho', path: ['warehouse_id'] }
);
```

---

## IX. QUẢN LÝ STATE & API

### 9.1 Auth Store (Zustand)

```typescript
interface AuthStore {
  user: User | null;
  accessToken: string | null;
  currentBranch: Branch | null;
  permissions: Record<string, boolean>;
  login(credentials): Promise<void>;
  logout(): void;
  switchBranch(branch: Branch): void;
  hasPermission(permission: string): boolean;
}
```

### 9.2 API Client (Axios)

```typescript
const apiClient = axios.create({
  baseURL: '/api/internal/v1',
  timeout: 30_000,
});

// Interceptors
apiClient.interceptors.request.use((config) => {
  config.headers.Authorization = `Bearer ${getAccessToken()}`;
  config.headers['X-Branch-ID'] = getCurrentBranch()?.id;
  return config;
});

apiClient.interceptors.response.use(null, async (error) => {
  if (error.response?.status === 401) {
    await refreshToken();    // Tự động refresh
    return retry(error.config);
  }
  if (error.response?.status === 403) {
    showForbiddenNotification();
  }
  return Promise.reject(error);
});
```

### 9.3 Server State (TanStack Query)

```typescript
// Hook cho danh sách hóa đơn
export function useInvoices(params: InvoiceListParams) {
  return useQuery({
    queryKey: ['sal', 'invoices', params],
    queryFn: () => api.sal.invoices.list(params),
    staleTime: 30_000,       // 30 giây cache
    placeholderData: keepPreviousData,  // Giữ data cũ khi đổi trang
  });
}

// Hook mutation ghi sổ
export function usePostInvoice() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => api.sal.invoices.post(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['sal', 'invoices'] });
      message.success('Ghi sổ hóa đơn thành công');
    },
  });
}
```

---

## X. MOBILE & RESPONSIVE

### 10.1 Chiến lược

- **Responsive Web App (PWA)**: Một codebase, responsive cho mọi thiết bị
- Không phát triển native app riêng ở giai đoạn đầu
- PWA cho phép "Add to Home Screen" trên iOS/Android

### 10.2 Mobile-specific UX

| Tính năng | Mobile behavior |
|-----------|----------------|
| DataTable | Scroll ngang, sticky cột đầu |
| Form | Input full-width, label phía trên |
| Sidebar | Drawer từ trái, tap outside để đóng |
| Action buttons | Bottom sheet thay cho dropdown |
| Charts | Scroll ngang hoặc layout dọc |
| Export | Gửi file qua Share API của browser |

### 10.3 Performance

- **Code splitting**: Mỗi module page được lazy load riêng
- **Image optimization**: Lazy load, WebP format
- **API caching**: TanStack Query cache + staleTime
- **Virtualization**: Table lớn dùng virtual scroll (Ant Design Virtual Table)

---

## XI. CẤU TRÚC URL VÀ NAVIGATION

```
/                          → Dashboard
/login                     → Đăng nhập
/forbidden                 → Không có quyền

/sys/branches              → Quản lý chi nhánh
/sys/profiles              → Danh sách profile
/sys/profiles/:id          → Chi tiết profile

/usr/users                 → Danh sách user
/usr/roles                 → Danh sách vai trò
/usr/roles/:id/permissions → Phân quyền cho role

/sal/invoices              → Danh sách hóa đơn bán
/sal/invoices/new          → Tạo hóa đơn
/sal/invoices/:id          → Chi tiết hóa đơn
/sal/reports               → Báo cáo bán hàng

/pur/requests              → Phiếu đề xuất nhập
/pur/orders                → Đơn đặt hàng (PO)
/pur/invoices              → Hóa đơn mua

/inv/inventory             → Tồn kho
/inv/products              → Danh mục sản phẩm
/inv/receipts              → Phiếu nhập kho

/fnd/cash                  → Sổ quỹ tiền mặt
/fnd/bank                  → Sổ tiền gửi NH

/prl/employees             → Nhân viên
/prl/payroll/runs          → Kỳ tính lương
/prl/config                → Cấu hình lương

/shp/orders                → Đơn vận chuyển
/shp/carriers              → Nhà vận chuyển

/acc/ledger                → Sổ cái
/acc/reports               → Báo cáo kế toán

/aud/logs                  → Nhật ký kiểm toán

/usr/settings/profile      → Cài đặt tài khoản cá nhân
/usr/sessions              → Lịch sử đăng nhập
```

---

## XII. THÔNG BÁO REAL-TIME (NTF MODULE)

- **In-app notifications**: Polling mỗi 30 giây hoặc WebSocket (tùy infrastructure)
- Badge số trên icon thông báo ở header
- Notification dropdown: list 10 thông báo gần nhất
- Click → navigate đến entity liên quan

```typescript
// Polling thông báo
const { data: notifications } = useQuery({
  queryKey: ['ntf', 'unread'],
  queryFn: () => api.ntf.getUnread(),
  refetchInterval: 30_000,   // 30 giây
});
```

---

## XIII. QUỐC TẾ HÓA & ĐỊA PHƯƠNG HÓA

| Tiêu chí | Cấu hình |
|---------|---------|
| Ngôn ngữ | Tiếng Việt (mặc định); cấu trúc i18n cho multi-language sau |
| Tiền tệ | VND, format: `1.234.567 ₫` (dấu chấm ngàn, dấu phẩy thập phân) |
| Ngày tháng | DD/MM/YYYY (Việt Nam) |
| Thời gian | 24h format |
| Số | Format Việt: 1.234.567,89 |

---

## XIV. TỔNG HỢP CÁC TRANG THEO MODULE

| Module | Số trang | Ghi chú |
|--------|:-------:|---------|
| Dashboard | 1 | KPI + charts |
| SYS | ~6 | Branch, Profile, Bank, Config |
| USR | ~6 | Users, Roles, Groups, Permissions, Sessions |
| SAL | ~8 | Quotations, Invoices (TM+DV), Returns, AR, Reports |
| PUR | ~8 | Requests, Aggregate, PO, Invoices, Payments, AP |
| INV | ~8 | Products, Inventory, Receipts, Issues, Transfers, Pricelists |
| FND | ~5 | Cash, Bank, Receipts, Payments, Reports |
| PRL | ~8 | Employees, Attendance, Payroll, Config, Advances |
| SHP | ~7 | Orders (ext+internal), Tracking, Returns, Carriers, Reconciliation |
| ACC | ~7 | COA, Vouchers, Ledger, Reports (Balance/Income/Revenue) |
| AUD | ~3 | Logs, Detail, Entity history |
| Auth | ~3 | Login, Profile settings, Change password |
| **Tổng** | **~70** | |
