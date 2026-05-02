# KIẾN TRÚC FRONTEND — TS PORTAL (Khối 2)
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Cập nhật từ v1.1.2:** Stack React + Vite; v1.1.5 — PUR-AGG flat list items + form PO đầy đủ, INV ảnh sản phẩm, SAL RT/AR hoàn toàn độc lập, PRL cấu hình BHXH + biểu thuế TNCN, SYS chi nhánh phẳng
**Tham khảo:** report/general/v_1_1_5, requirements/architecture_v1.txt

---

## I. TỔNG QUAN

Frontend TS Portal là **hệ thống quản lý nội bộ** (Internal Management Portal), nơi người dùng thực hiện toàn bộ nghiệp vụ: bán hàng, mua hàng, kho, lương, kế toán, v.v.

Các đặc tính bắt buộc:
- **Permission-driven**: Mỗi user chỉ thấy những gì họ có quyền
- **Portal design**: Điều hướng theo module, sidebar, breadcrumb
- **Responsive**: Hoạt động tốt trên cả desktop và mobile
- **Multi-branch**: User có thể switch giữa các chi nhánh được gán

**Stack đã xác định:**
| Thành phần | Công nghệ |
|-----------|-----------|
| Framework | React 18 + TypeScript |
| Build tool | Vite 5 |
| Routing | React Router v6 |
| UI Framework | Ant Design 5 |
| State | Zustand |
| Server state | TanStack Query v5 |
| Form | React Hook Form + Zod |
| Styling | Tailwind CSS + Ant Design tokens |
| Charts | ECharts (via echarts-for-react) |
| HTTP | Axios |

---

## II. NGUYÊN TẮC THIẾT KẾ

| # | Nguyên tắc | Mô tả |
|---|-----------|-------|
| 1 | **Permission-first** | Menu, route, button đều kiểm tra quyền trước khi render |
| 2 | **Module-based routing** | URL cấu trúc: `/{module}/{feature}/{action}` |
| 3 | **Lazy loading** | Mỗi module được load on-demand — Vite tự tách chunk |
| 4 | **Centralized state** | State global tối thiểu: auth, permissions, current branch |
| 5 | **Server state first** | TanStack Query quản lý mọi dữ liệu từ API — không duplicate vào Zustand |
| 6 | **Mobile-first responsive** | Layout thích ứng từ 320px đến 2560px |
| 7 | **Type-safe end-to-end** | Shared types với backend NestJS qua monorepo hoặc generated types |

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
│  React Router v6 (permission guards) | Zustand (auth/branch)    │
│  TanStack Query (server state) | i18n (tiếng Việt)              │
└────────────────────────────┬────────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────────┐
│                    MODULE PAGES LAYER                            │
│  SYS | USR | SAL | PUR | INV | FND | PRL | SHP | ACC | AUD     │
│  (lazy loaded — mỗi module là 1 chunk riêng)                    │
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
│  Axios instance | JWT interceptor | Retry | Error handler        │
│  → /api/internal/v1/... (NestJS backend)                        │
└─────────────────────────────────────────────────────────────────┘
```

---

## IV. STACK CÔNG NGHỆ CHI TIẾT

### 4.1 React 18 + Vite 5

**Vite** chỉ là build tool — thay thế Webpack/CRA. Không ảnh hưởng runtime hay độ phức tạp của app.

```typescript
// vite.config.ts
import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
  plugins: [react()],
  resolve: { alias: { '@': '/src' } },
  build: {
    rollupOptions: {
      output: {
        manualChunks: {
          vendor: ['react', 'react-dom', 'react-router-dom'],
          antd: ['antd', '@ant-design/icons'],
          query: ['@tanstack/react-query'],
          charts: ['echarts', 'echarts-for-react'],
        },
      },
    },
  },
  server: {
    proxy: {
      '/api': 'http://localhost:3000',  // proxy đến NestJS dev server
    },
  },
});
```

### 4.2 Ant Design 5 — UI Framework

Chọn vì bộ component ERP/portal đầy đủ nhất hiện tại: Table, Form, DatePicker, Select, Modal, Drawer, Tabs, Steps, v.v.

```typescript
// main.tsx — cấu hình Ant Design theme
import { ConfigProvider } from 'antd';
import viVN from 'antd/locale/vi_VN';

<ConfigProvider
  locale={viVN}
  theme={{
    token: {
      colorPrimary: '#1677ff',
      borderRadius: 6,
      fontFamily: 'Inter, -apple-system, sans-serif',
    },
  }}
>
  <App />
</ConfigProvider>
```

### 4.3 TanStack Query v5 — Server State

Mọi dữ liệu từ API đều qua TanStack Query — không lưu server data vào Zustand:

```typescript
// hooks/sal/useInvoices.ts
export function useInvoices(params: InvoiceListParams) {
  return useQuery({
    queryKey: ['sal', 'invoices', params],
    queryFn: () => api.sal.invoices.list(params),
    staleTime: 30_000,
    placeholderData: keepPreviousData,
  });
}

export function usePostInvoice() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => api.sal.invoices.post(id),
    onSuccess: (_, id) => {
      queryClient.invalidateQueries({ queryKey: ['sal', 'invoices'] });
      queryClient.invalidateQueries({ queryKey: ['sal', 'invoices', id] });
      message.success('Ghi sổ hóa đơn thành công');
    },
    onError: (error) => {
      message.error(getErrorMessage(error));
    },
  });
}
```

### 4.4 Zustand — Global State (tối thiểu)

Chỉ dùng cho state thực sự global và persistent:

```typescript
// stores/auth.store.ts
interface AuthStore {
  user: User | null;
  accessToken: string | null;
  refreshToken: string | null;
  currentBranch: Branch | null;
  permissions: Set<string>;
  // Actions
  setTokens(tokens: Tokens): void;
  setCurrentBranch(branch: Branch): void;
  setPermissions(perms: string[]): void;
  hasPermission(permission: string): boolean;
  logout(): void;
}

export const useAuthStore = create<AuthStore>()(
  persist(
    (set, get) => ({
      user: null,
      accessToken: null,
      currentBranch: null,
      permissions: new Set(),
      hasPermission: (perm) => get().permissions.has(perm),
      setCurrentBranch: async (branch) => {
        set({ currentBranch: branch });
        // Reload permissions cho branch mới
        const perms = await api.usr.getMyPermissions(branch.id);
        set({ permissions: new Set(perms) });
        queryClient.clear();  // Reset cache khi đổi branch
      },
      logout: () => set({ user: null, accessToken: null, currentBranch: null }),
    }),
    { name: 'auth-store', partialize: (s) => ({ refreshToken: s.refreshToken }) }
  )
);
```

### 4.5 React Hook Form + Zod — Form & Validation

```typescript
// modules/sal/components/InvoiceForm.tsx
const schema = z.object({
  customer_id: z.string().uuid('Vui lòng chọn khách hàng'),
  sale_type: z.enum(['product', 'service']),
  delivery_type: z.enum(['at_place', 'delivery']),
  warehouse_id: z.string().uuid().optional(),
  payment_method: z.enum(['cash', 'bank', 'credit']),
  lines: z.array(z.object({
    product_id: z.string().uuid(),
    qty: z.number().positive('Số lượng phải > 0'),
    unit_price: z.number().nonnegative(),
  })).min(1, 'Cần ít nhất 1 dòng'),
}).refine(
  (d) => d.sale_type === 'service' || !!d.warehouse_id,
  { message: 'Bán hàng thương mại cần chọn kho', path: ['warehouse_id'] }
);

const { control, handleSubmit, watch } = useForm<InvoiceFormData>({
  resolver: zodResolver(schema),
  defaultValues: { sale_type: 'product', delivery_type: 'at_place' },
});

const saleType = watch('sale_type');  // Reactive — ẩn/hiện warehouse field
```

### 4.6 ECharts — Charts

```typescript
// Dashboard doanh thu theo tháng
<ReactECharts
  option={{
    xAxis: { type: 'category', data: months },
    yAxis: { type: 'value', axisLabel: { formatter: (v) => formatVND(v) } },
    series: [
      { name: 'Hàng hóa (5111)', type: 'bar', data: productRevenue, stack: 'total' },
      { name: 'Dịch vụ (5113)', type: 'bar', data: serviceRevenue, stack: 'total' },
    ],
    tooltip: { trigger: 'axis', formatter: formatTooltipVND },
  }}
  style={{ height: 300 }}
/>
```

---

## V. CẤU TRÚC DỰ ÁN

```
ts_portal_frontend/
├── public/
│   └── favicon.ico
├── src/
│   ├── main.tsx                  ← Entry point, ConfigProvider setup
│   ├── App.tsx                   ← Root component, Router, QueryClient
│   │
│   ├── config/
│   │   └── routes.tsx            ← Route definitions + lazy imports
│   │
│   ├── stores/                   ← Zustand (global state only)
│   │   ├── auth.store.ts         ← user, tokens, currentBranch, permissions
│   │   └── ui.store.ts           ← sidebar collapsed, theme
│   │
│   ├── lib/
│   │   ├── api/
│   │   │   ├── client.ts         ← Axios instance + interceptors
│   │   │   └── modules/          ← API functions per module
│   │   │       ├── sal.api.ts
│   │   │       ├── pur.api.ts
│   │   │       └── ...
│   │   ├── hooks/                ← Shared hooks
│   │   │   ├── usePermission.ts
│   │   │   ├── useBranch.ts
│   │   │   └── useSearch.ts
│   │   └── utils/
│   │       ├── currency.ts       ← formatVND, parseVND
│   │       ├── date.ts           ← formatDate (DD/MM/YYYY), dayjs config
│   │       └── error.ts          ← getErrorMessage from axios error
│   │
│   ├── components/               ← Shared UI components
│   │   ├── DataTable/
│   │   │   └── index.tsx         ← Ant Design Table wrapper
│   │   ├── PermissionGate/
│   │   │   └── index.tsx         ← Ẩn children nếu không có quyền
│   │   ├── PageLayout/
│   │   │   └── index.tsx         ← Header + Breadcrumb + Content
│   │   ├── SearchInput/
│   │   ├── StatusBadge/
│   │   ├── MoneyInput/           ← Input với format VND
│   │   ├── ProfileSelect/        ← Async search KH/NCC/NV
│   │   ├── ProductSelect/        ← Async search sản phẩm + tồn kho
│   │   └── ConfirmModal/
│   │
│   └── modules/                  ← Module pages (lazy loaded)
│       ├── auth/
│       │   ├── LoginPage.tsx
│       │   └── hooks/useLogin.ts
│       ├── dashboard/
│       │   └── DashboardPage.tsx
│       ├── sys/
│       │   ├── branches/
│       │   ├── profiles/
│       │   └── sys.routes.tsx
│       ├── usr/
│       ├── sal/
│       │   ├── invoices/
│       │   │   ├── InvoiceListPage.tsx
│       │   │   ├── InvoiceDetailPage.tsx
│       │   │   ├── InvoiceForm.tsx
│       │   │   └── TechnicalStaffTab.tsx   ← Tab KTV cho dịch vụ
│       │   ├── quotations/
│       │   ├── reports/
│       │   └── sal.routes.tsx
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

## VI. HỆ THỐNG PHÂN QUYỀN TRÊN FRONTEND

### 6.1 Mô hình quyền

Phân quyền 3 cấp: **Module → Feature → Action**

```typescript
// Ví dụ effective_permissions (Set<string>)
permissions = new Set([
  'sal.invoice.read',
  'sal.invoice.create',
  'sal.invoice.post',
  'sal.quotation.read',
  'acc.report.read',
  // 'prl.payroll.approve' — không có → không hiển thị
])
```

### 6.2 Route Guard

```typescript
// config/routes.tsx
const router = createBrowserRouter([
  {
    path: '/',
    element: <AppShell />,      ← Layout với Sidebar + Header
    children: [
      { index: true, element: <DashboardPage /> },

      // SAL routes — lazy loaded
      {
        path: 'sal',
        children: [
          {
            path: 'invoices',
            element: (
              <PermissionRoute permission="sal.invoice.read">
                <Suspense fallback={<PageSkeleton />}>
                  <InvoiceListPage />
                </Suspense>
              </PermissionRoute>
            ),
          },
          {
            path: 'invoices/new',
            element: (
              <PermissionRoute permission="sal.invoice.create">
                <Suspense fallback={<PageSkeleton />}>
                  <InvoiceFormPage />
                </Suspense>
              </PermissionRoute>
            ),
          },
        ],
      },
      // ...
    ],
  },
  { path: '/login', element: <LoginPage /> },
  { path: '/forbidden', element: <ForbiddenPage /> },
]);

// PermissionRoute
function PermissionRoute({ permission, children }: { permission: string; children: ReactNode }) {
  const hasPermission = useAuthStore((s) => s.hasPermission(permission));
  if (!hasPermission) return <Navigate to="/forbidden" replace />;
  return <>{children}</>;
}
```

### 6.3 Sidebar Menu — Render theo quyền

```typescript
// components/Sidebar/menuConfig.ts
export const menuConfig: MenuItem[] = [
  {
    key: 'dashboard', label: 'Tổng quan', icon: <DashboardOutlined />, path: '/',
    // Không yêu cầu quyền cụ thể — ai cũng thấy
  },
  {
    key: 'sal', label: 'Bán hàng', icon: <ShoppingCartOutlined />,
    anyPermission: ['sal.invoice.read', 'sal.quotation.read', 'sal.report.read'],
    children: [
      { key: 'sal-invoices',   label: 'Hóa đơn',  path: '/sal/invoices',   permission: 'sal.invoice.read' },
      { key: 'sal-quotations', label: 'Báo giá',  path: '/sal/quotations', permission: 'sal.quotation.read' },
      { key: 'sal-returns',    label: 'Trả hàng', path: '/sal/returns',    permission: 'sal.return.read' },
      { key: 'sal-ar',         label: 'Công nợ',  path: '/sal/receivables',permission: 'sal.ar.read' },
      { key: 'sal-reports',    label: 'Báo cáo',  path: '/sal/reports',    permission: 'sal.report.read' },
    ],
  },
  {
    key: 'pur', label: 'Mua hàng', icon: <ImportOutlined />,
    anyPermission: ['pur.request.read', 'pur.po.read', 'pur.invoice.read'],
    children: [ /* ... */ ],
  },
  // ... các module khác
];

// Render: tự động ẩn item/group nếu không có quyền
function FilteredMenu({ items }: { items: MenuItem[] }) {
  const hasPermission = useAuthStore((s) => s.hasPermission);
  return items
    .filter(item =>
      !item.permission || hasPermission(item.permission) ||
      item.anyPermission?.some(p => hasPermission(p))
    )
    .map(item => /* render AntD Menu.Item */);
}
```

### 6.4 Component-level Permission Gate

```typescript
// Nút tạo hóa đơn — chỉ hiển thị nếu có quyền create
<PermissionGate permission="sal.invoice.create">
  <Button type="primary" icon={<PlusOutlined />} onClick={handleCreate}>
    Tạo hóa đơn
  </Button>
</PermissionGate>

// Nút ghi sổ trong DataTable actions
<PermissionGate permission="sal.invoice.post">
  <Tooltip title="Ghi sổ">
    <Button size="small" onClick={() => postInvoice(record.id)}>
      Ghi sổ
    </Button>
  </Tooltip>
</PermissionGate>
```

---

## VII. API CLIENT

### 7.1 Axios Instance

```typescript
// lib/api/client.ts
export const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? '/api/internal/v1',
  timeout: 30_000,
  headers: { 'Content-Type': 'application/json' },
});

// Request interceptor — đính kèm token + branch
apiClient.interceptors.request.use((config) => {
  const { accessToken, currentBranch } = useAuthStore.getState();
  if (accessToken) config.headers.Authorization = `Bearer ${accessToken}`;
  if (currentBranch) config.headers['X-Branch-ID'] = currentBranch.id;
  return config;
});

// Response interceptor — tự động refresh token
apiClient.interceptors.response.use(
  (res) => res.data,
  async (error: AxiosError) => {
    if (error.response?.status === 401 && !error.config?._retry) {
      error.config._retry = true;
      const newToken = await refreshAccessToken();
      error.config.headers.Authorization = `Bearer ${newToken}`;
      return apiClient(error.config);
    }
    if (error.response?.status === 403) {
      notification.error({ message: 'Bạn không có quyền thực hiện thao tác này' });
    }
    return Promise.reject(normalizeError(error));
  }
);
```

### 7.2 API Functions per Module

```typescript
// lib/api/modules/sal.api.ts
export const salApi = {
  invoices: {
    list: (params: InvoiceListParams) =>
      apiClient.get<PageResult<Invoice>>('/sal/invoices', { params }),
    get: (id: string) =>
      apiClient.get<Invoice>(`/sal/invoices/${id}`),
    create: (dto: CreateInvoiceDto) =>
      apiClient.post<Invoice>('/sal/invoices', dto),
    update: (id: string, dto: UpdateInvoiceDto) =>
      apiClient.patch<Invoice>(`/sal/invoices/${id}`, dto),
    post: (id: string) =>
      apiClient.post<Invoice>(`/sal/invoices/${id}/post`),
    cancel: (id: string, reason: string) =>
      apiClient.post(`/sal/invoices/${id}/cancel`, { reason }),
  },
  technicalStaff: {
    list: (invoiceId: string) =>
      apiClient.get(`/sal/invoices/${invoiceId}/technical-staff`),
    assign: (invoiceId: string, dto: AssignStaffDto) =>
      apiClient.post(`/sal/invoices/${invoiceId}/technical-staff`, dto),
  },
};
```

---

## VIII. CÁC MÀN HÌNH CHÍNH

### 8.1 Dashboard

| Thành phần | Nội dung |
|-----------|---------|
| KPI Cards | Doanh thu hôm nay / tháng này (TM + DV); Số đơn; Tồn kho thấp |
| Biểu đồ doanh thu | Bar chart stacked: 12 tháng gần nhất (TK 5111 + TK 5113) |
| Top sản phẩm | Horizontal bar chart top 10 |
| Công nợ sắp đến hạn | Table AR + AP trong 7 ngày tới |
| Thông báo gần đây | List 5 thông báo mới nhất |

### 8.2 Module SYS

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh sách chi nhánh | /sys/branches | sys.branch.read |
| Quản lý Profile (KH/NCC/NV) | /sys/profiles | sys.profile.read |
| Chi tiết / Tạo / Sửa Profile | /sys/profiles/:id | sys.profile.read/create/update |
| Danh mục ngân hàng | /sys/banks | sys.bank.read |
| Điều khoản thanh toán | /sys/payment-terms | sys.config.read |

### 8.3 Module USR

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh sách User | /usr/users | usr.user.read |
| Chi tiết User + Phân quyền hiệu lực | /usr/users/:id | usr.user.read |
| Quản lý vai trò | /usr/roles | usr.role.read |
| Cài đặt quyền cho Role | /usr/roles/:id/permissions | usr.role.update |
| Nhóm người dùng | /usr/groups | usr.group.read |
| Lịch sử đăng nhập | /usr/sessions | usr.audit.read |

### 8.4 Module SAL — Bán hàng

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh sách hóa đơn | /sal/invoices | sal.invoice.read |
| Tạo hóa đơn | /sal/invoices/new | sal.invoice.create |
| Chi tiết hóa đơn | /sal/invoices/:id | sal.invoice.read |
| Danh sách báo giá | /sal/quotations | sal.quotation.read |
| **Phiếu trả hàng (SAL-RT)** | /sal/returns | sal.return.read |
| **Điều chỉnh công nợ (SAL-AR)** | /sal/ar-adjustments | sal.ar.create |
| Công nợ phải thu | /sal/receivables | sal.ar.read |
| Phiếu thu tiền KH | /sal/receipts | sal.receipt.read |
| Báo cáo doanh thu | /sal/reports | sal.report.read |
| Báo cáo DT dịch vụ theo KTV | /sal/reports/service-by-staff | sal.report.read |

> **v1.1.5:** SAL-RT (trả hàng) và SAL-AR (điều chỉnh công nợ) là 2 nhóm chức năng **hoàn toàn độc lập** — SAL-AR có thể điều chỉnh công nợ trực tiếp mà không cần tạo phiếu trả hàng.

**Form hóa đơn — logic hiển thị động:**
```typescript
// Khi sale_type thay đổi → tự động ẩn/hiện field
const saleType = watch('sale_type');
<Form.Item label="Kho hàng" hidden={saleType === 'service'}>
  <WarehouseSelect />
</Form.Item>
<Tabs hidden={saleType === 'product'}>
  <Tabs.TabPane tab="Kỹ thuật viên" key="ktv">
    <TechnicalStaffTab />   {/* Chọn KTV main + support + commission_rate */}
  </Tabs.TabPane>
</Tabs>
```

### 8.5 Module PUR — Mua hàng

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Phiếu đề xuất nhập | /pur/requests | pur.request.read |
| **Items yêu cầu chờ PO (flat list)** | /pur/requests/pending-items | pur.aggregated_request.view |
| Danh sách PO | /pur/orders | pur.po.read |
| Tạo / Sửa PO | /pur/orders/new | pur.po.create |
| Hóa đơn mua | /pur/invoices | pur.invoice.read |
| Thanh toán NCC | /pur/payments | pur.payment.read |
| Công nợ phải trả | /pur/payables | pur.ap.read |

**Màn hình `/pur/requests/pending-items` (PUR-AGG-01, v1.1.5):**
```
Bảng flat list có checkbox — mỗi hàng = 1 dòng pur_purchase_request_lines còn pending:

☐ | Tên SP | ĐVT | SL chờ PO | Giá ước tính | Số phiếu YC | Ngày YC | NV lập

→ Lọc theo: tên SP, khoảng ngày, số phiếu YC
→ Sắp xếp mặc định: ngày YC cũ nhất lên đầu
→ Tick chọn N dòng → [Lập PO] → mở form PO (PUR-AGG-02)
```

**Form PO từ items đã chọn (PUR-AGG-02):**
```typescript
// Form PO được mở bằng Drawer hoặc Page mới
// Section "Thông tin PO"
<Form.Item label="Nhà cung cấp" required>
  <ProfileSelect typeCode="SUPPLIER" />
</Form.Item>
<Form.Item label="Phương thức vận chuyển">
  <Radio.Group>
    <Radio value="none">Không có</Radio>
    <Radio value="internal">Nội bộ</Radio>   {/* → sys_profiles (EMPLOYEE) */}
    <Radio value="external">Bên ngoài</Radio> {/* → shp_carriers */}
  </Radio.Group>
</Form.Item>

// Section "Dòng sản phẩm" — điền sẵn từ items đã tick
// Mỗi dòng hiển thị "Từ phiếu YC: PR001" để quản lý biết gốc nguồn
// Cho phép: sửa SL (validate ≤ pending_qty), sửa đơn giá, xóa dòng, thêm dòng mới
```

**Form hóa đơn mua — Section hạch toán phí VC:**
```
Phương án hạch toán phí vận chuyển:
  ○ Vào giá nhập kho (Dr 156)
  ○ Vào chi phí phân phối (Dr 6411)
```

### 8.6 Module INV — Kho hàng

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh mục sản phẩm | /inv/products | inv.product.read |
| Chi tiết sản phẩm | /inv/products/:id | inv.product.read |
| **Ảnh sản phẩm** | /inv/products/:id/images | inv.product.update |
| Tồn kho theo kho / SP | /inv/inventory | inv.stock.read |
| Phiếu nhập kho | /inv/receipts | inv.receipt.read |
| Phiếu xuất kho | /inv/issues | inv.issue.read |
| Phiếu chuyển kho | /inv/transfers | inv.transfer.read |
| Bảng giá | /inv/pricelists | inv.pricelist.read |
| Báo cáo tồn kho | /inv/reports | inv.report.read |

> **v1.1.5:** Tab "Ảnh sản phẩm" trong chi tiết sản phẩm — upload/xóa ảnh, đặt ảnh đại diện. Lưu trữ qua `sys_file_storage_config` (local path hoặc S3-compatible).

### 8.7 Module FND — Quỹ & Ngân hàng

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Sổ quỹ tiền mặt | /fnd/cash | fnd.cash.read |
| Sổ tiền gửi NH | /fnd/bank | fnd.bank.read |
| Phiếu thu | /fnd/receipts | fnd.receipt.read |
| Phiếu chi | /fnd/payments | fnd.payment.read |
| Tổng hợp thu/chi | /fnd/reports | fnd.report.read |

### 8.8 Module PRL — Lương & Nhân sự

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh sách nhân viên | /prl/employees | prl.employee.read |
| Hồ sơ nhân viên | /prl/employees/:id | prl.employee.read |
| Bảng chấm công | /prl/attendance | prl.attendance.read |
| Kỳ tính lương | /prl/payroll/runs | prl.payroll.read |
| Tạo kỳ lương (preview + tính) | /prl/payroll/runs/new | prl.payroll.create |
| Chi tiết bảng lương | /prl/payroll/runs/:id | prl.payroll.read |
| Cấu hình phụ cấp giao vận | /prl/config/delivery-allowance | prl.config.update |
| Cấu hình hoa hồng KTV | /prl/config/service-commission | prl.config.update |
| **Cấu hình tỷ lệ BHXH** | /prl/config/si-rates | prl.config.update |
| **Biểu thuế TNCN** | /prl/config/tax-brackets | prl.config.update |
| Tạm ứng lương | /prl/advances | prl.advance.read |

> **v1.1.5:** Tỷ lệ BHXH/BHYT/BHTN (cả phần NLĐ và NSDLĐ) được lưu vào `prl_si_configs` và cấu hình qua UI — không còn hardcode. Biểu thuế TNCN lưu vào `prl_tax_brackets` (7 bậc lũy tiến), có thể cập nhật khi pháp luật thay đổi.

**Bảng lương — cột hiển thị (v1.1.5):**
```
Nhân viên | Ngày công | Lương CB | PC cố định | Số chuyến | PC giao vận | DT DV | HH KTV | Gross | BHXH (NLĐ) | TNCN | Net | Trạng thái
```

### 8.9 Module SHP — Vận chuyển

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh sách đơn VC | /shp/orders | shp.order.read |
| Tạo đơn VC | /shp/orders/new | shp.order.create |
| Chi tiết + Tracking timeline | /shp/orders/:id | shp.order.read |
| Xác nhận giao thành công (nội bộ) | Button trên /shp/orders/:id | shp.order.update |
| Thu COD nội bộ | Modal trên /shp/orders/:id | shp.cod.update |
| Đơn vị vận chuyển | /shp/carriers | shp.carrier.read |
| Hoàn hàng | /shp/returns | shp.return.read |
| Đối soát phí | /shp/reconciliations | shp.reconciliation.read |

**Form tạo đơn VC — chọn loại:**
```typescript
// Ant Design Radio.Group
<Form.Item label="Loại vận chuyển">
  <Radio.Group value={carrierType} onChange={setCarrierType}>
    <Radio value="external">Bên ngoài (GHTK, GHN...)</Radio>
    <Radio value="internal">Nội bộ (nhân viên giao vận)</Radio>
  </Radio.Group>
</Form.Item>
{carrierType === 'external' && <CarrierSelect />}
{carrierType === 'internal' && <DeliveryStaffSelect />}
```

### 8.10 Module ACC — Kế toán

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Hệ thống tài khoản (có TK 5113) | /acc/accounts | acc.coa.read |
| Bút toán thủ công | /acc/vouchers | acc.voucher.read |
| Sổ cái | /acc/ledger | acc.ledger.read |
| Bảng cân đối kế toán | /acc/reports/balance-sheet | acc.report.read |
| Báo cáo KQKD (5111+5113) | /acc/reports/income | acc.report.read |
| So sánh DT TM vs DV | /acc/reports/revenue-comparison | acc.report.read |
| Ánh xạ sự kiện | /acc/event-mappings | acc.config.read |

### 8.11 Module AUD

| Màn hình | URL | Quyền |
|---------|-----|-------|
| Danh sách nhật ký | /aud/logs | aud.log.read |
| Chi tiết thay đổi (before/after) | /aud/logs/:id | aud.log.read |
| Lịch sử theo đối tượng | /aud/entity/:type/:id | aud.log.read |

---

## IX. LAYOUT & RESPONSIVE

### 9.1 Shell Layout

```
┌─────────────────────────────────────────────────────────────────┐
│  HEADER: Logo | [Chi nhánh: HCM ▼] | 🔔3 | Avatar ▼           │
├────────────┬────────────────────────────────────────────────────┤
│            │  Bán hàng > Hóa đơn > Tạo mới                     │
│  SIDEBAR   ├────────────────────────────────────────────────────┤
│  240px     │                                                     │
│            │                 PAGE CONTENT                        │
│ Dashboard  │                                                     │
│ ─ Bán hàng │  Ant Design Card + Table / Form / Detail           │
│   Hóa đơn  │                                                     │
│   Báo giá  │                                                     │
│ ─ Mua hàng │                                                     │
│ ─ Kho      │                                                     │
│ ─ Lương    │                                                     │
│ ─ Vận ch.  │                                                     │
│ ─ Kế toán  │                                                     │
│ ─ Admin    │                                                     │
│            │                                                     │
└────────────┴────────────────────────────────────────────────────┘
```

### 9.2 Responsive Behavior

| Breakpoint | Layout | Sidebar |
|-----------|--------|---------|
| ≥ 1280px (Desktop) | Full layout | Mở cố định (240px) |
| 768–1279px (Tablet) | Content chiếm full | Thu gọn (icon only, 64px) |
| < 768px (Mobile) | Content full width | Ẩn — mở bằng hamburger (Drawer) |

```typescript
// useResponsive hook
const { isMobile, isTablet } = useBreakpoint();
// Ant Design Grid hệ thống xs/sm/md/lg/xl breakpoints
```

### 9.3 Switch Chi nhánh

```typescript
// Header — BranchSwitcher component
function BranchSwitcher() {
  const { currentBranch, setCurrentBranch } = useAuthStore();
  const { data: branches } = useQuery({
    queryKey: ['my-branches'],
    queryFn: () => api.usr.getMyBranches(),
  });

  return (
    <Select value={currentBranch?.id} onChange={(id) => {
      const branch = branches?.find(b => b.id === id);
      if (branch) setCurrentBranch(branch);  // Reload permissions + clear cache
    }}>
      {branches?.map(b => <Select.Option key={b.id}>{b.name}</Select.Option>)}
    </Select>
  );
}
```

---

## X. COMPONENT DESIGN SYSTEM

### 10.1 Shared Components

| Component | Mô tả |
|-----------|-------|
| `<DataTable>` | Ant Design Table wrapper — sort, filter, pagination, export, row actions filtered by permission |
| `<PermissionGate>` | Ẩn children nếu `hasPermission(permission)` = false |
| `<PageLayout>` | PageHeader (Ant Design) + breadcrumb + right-side action buttons |
| `<SearchInput>` | Input debounce 300ms + highlight |
| `<StatusBadge>` | Ant Design Badge/Tag với màu theo status |
| `<MoneyInput>` | InputNumber với formatter VND: `1.234.567` |
| `<ProfileSelect>` | Ant Design Select + async search `/sys/profiles` |
| `<ProductSelect>` | Ant Design Select + async search `/inv/products` + badge tồn kho |
| `<BranchSelect>` | Ant Design Select chỉ hiển thị branches user có quyền |
| `<FileUpload>` | Ant Design Upload + progress + validate file type |
| `<ConfirmModal>` | Ant Design Modal.confirm wrapper với loading state |
| `<ExportButton>` | Trigger export Excel/PDF từ DataTable |

### 10.2 DataTable chuẩn

```typescript
<DataTable<Invoice>
  queryKey={['sal', 'invoices']}
  fetchFn={(params) => salApi.invoices.list(params)}
  columns={invoiceColumns}
  filters={<InvoiceFilters />}
  rowActions={(record) => [
    { label: 'Xem', permission: 'sal.invoice.read',   onClick: () => navigate(`/sal/invoices/${record.id}`) },
    { label: 'Ghi sổ', permission: 'sal.invoice.post', hidden: record.status !== 'draft', onClick: () => postMutation.mutate(record.id) },
    { label: 'Hủy', permission: 'sal.invoice.cancel', danger: true, onClick: () => showCancelModal(record) },
  ]}
  exportFilename="hoa-don-ban-hang"
/>
```

---

## XI. THÔNG BÁO (NTF MODULE)

```typescript
// Polling thông báo mỗi 30 giây
const { data } = useQuery({
  queryKey: ['ntf', 'unread'],
  queryFn: () => api.ntf.getUnread(),
  refetchInterval: 30_000,
  select: (data) => ({ count: data.total, items: data.items.slice(0, 10) }),
});

// Header badge
<Badge count={data?.count} overflowCount={99}>
  <BellOutlined style={{ fontSize: 18 }} />
</Badge>

// Dropdown notification list
<NotificationDropdown items={data?.items} onRead={markAsRead} />
```

---

## XII. PERFORMANCE

| Chiến lược | Cách thực hiện |
|-----------|---------------|
| Code splitting | `React.lazy()` + `Suspense` cho mỗi module page |
| Vendor chunking | `vite.config.ts` manualChunks — tách antd, echarts riêng |
| API caching | TanStack Query `staleTime` — giảm re-fetch |
| Virtual scroll | Ant Design `Table` với `virtual` prop khi > 1000 rows |
| Image lazy load | `loading="lazy"` + WebP format |
| Bundle analysis | `rollup-plugin-visualizer` — kiểm tra chunk size |

---

## XIII. QUỐC TẾ HÓA

| Tiêu chí | Cấu hình |
|---------|---------|
| Ngôn ngữ | Tiếng Việt (`vi_VN` Ant Design locale) |
| Tiền tệ | VND: `1.234.567 ₫` |
| Ngày tháng | DD/MM/YYYY (Day.js locale `vi`) |
| Thời gian | 24h |
| Số | Dấu chấm ngàn, dấu phẩy thập phân |

---

## XIV. TỔNG HỢP

| Module | Số trang | Ghi chú |
|--------|:-------:|---------|
| Dashboard | 1 | KPI + ECharts |
| SYS | ~6 | Chi nhánh phẳng (không parent_id) |
| USR | ~6 | |
| SAL | ~9 | Form DV + tab KTV; SAL-RT + SAL-AR độc lập *(v1.1.5)* |
| PUR | ~9 | Flat list items yêu cầu + form PO *(v1.1.5)*; phí VC + hạch toán |
| INV | ~9 | Tab ảnh sản phẩm *(v1.1.5)* |
| FND | ~5 | |
| PRL | ~11 | Bảng lương; 4 màn cấu hình (giao vận, KTV, BHXH, thuế TNCN) *(v1.1.5)* |
| SHP | ~7 | Form nội bộ + COD; delivery_staff_id → sys_profiles |
| ACC | ~7 | TK 5113 + báo cáo so sánh |
| AUD | ~3 | |
| Auth | ~3 | |
| **Tổng** | **~75** | |

**Type sharing với Backend NestJS:**
```
Monorepo (Turborepo) hoặc package npm nội bộ:
packages/
  shared-types/
    src/
      sal.types.ts     ← Invoice, CreateInvoiceDto, v.v.
      pur.types.ts
      prl.types.ts
      ...
Backend (NestJS) import → dùng làm DTO types
Frontend (React) import → dùng trong API calls và form schemas
```
