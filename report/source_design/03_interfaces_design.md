# THIẾT KẾ INTERFACES QUAN TRỌNG — TS PORTAL
**Phiên bản:** v1.1.5 | **Ngày:** 01/05/2026
**Tham khảo:** report/architecture/v1_1_2, report/general/v_1_1_5

---

## I. BACKEND INTERFACES (NestJS)

### 1.1 Cross-module Service Interfaces

```typescript
// ============================================================
// packages/shared-types/src/interfaces/backend.interfaces.ts
// ============================================================

/** Giao tiếp SAL → INV: kiểm tra và đặt chỗ tồn kho */
export interface IInventoryService {
  checkStock(warehouseId: string, productId: string, qty: number): Promise<boolean>;
  reserveStock(warehouseId: string, lines: ReserveLine[]): Promise<void>;
  releaseReservation(warehouseId: string, lines: ReserveLine[]): Promise<void>;
  getAverageCost(warehouseId: string, productId: string): Promise<number>;
  getOnHandQty(warehouseId: string, productId: string): Promise<number>;
}

/** Giao tiếp PRL → SHP: đếm số chuyến giao thành công */
export interface IShipOrderService {
  getDeliveredCountByStaff(staffId: string, period: Period): Promise<number>;
  getDeliveredOrdersByStaff(staffId: string, period: Period): Promise<ShipOrderSummary[]>;
}

/** Giao tiếp PRL → SAL: lấy doanh thu dịch vụ theo KTV */
export interface ISalService {
  getServiceRevenueByStaff(staffId: string, period: Period): Promise<ServiceRevenueResult[]>;
  getInvoice(id: string): Promise<SalesInvoice | null>;
}

/** Giao tiếp tất cả module → BUS: phát sự kiện (gọi trong cùng TX, truyền queryRunner) */
export interface IBusService {
  emit(
    eventCode: string,
    payload: Record<string, unknown>,
    queryRunner: QueryRunner,   // caller's TX — emit là một phần của TX nghiệp vụ
  ): Promise<void>;
  getSubscribers(eventCode: string): string[]; // tra BUS_SUBSCRIPTIONS registry
}

/** Giao tiếp tất cả module → SYS: tra cứu profile */
export interface IProfileService {
  findOne(id: string): Promise<Profile | null>;
  findByType(typeCode: ProfileTypeCode, filter?: ProfileFilter): Promise<Profile[]>;
  search(query: string, typeCode?: ProfileTypeCode): Promise<ProfileSearchResult[]>;
}

/** Giao tiếp SAL, PUR, SHP → FND: tạo phiếu thu/chi */
export interface IFundService {
  createReceipt(dto: CreateReceiptDto): Promise<string>;  // Trả về receipt ID
  createPayment(dto: CreatePaymentDto): Promise<string>;
  getBalance(branchId: string, fundType: 'cash' | 'bank', bankAccountId?: string): Promise<number>;
}

/** Giao tiếp tất cả module → USR: kiểm tra quyền */
export interface IPermissionService {
  getEffective(userId: string, branchId: string): Promise<Set<string>>;
  checkPermission(userId: string, branchId: string, perm: string): Promise<boolean>;
  getMyBranches(userId: string): Promise<Branch[]>;
}

/** Giao tiếp tất cả module → ACC: sinh bút toán từ event */
export interface IJournalService {
  // em: EntityManager từ caller's transaction — để markProcessed cùng TX với journal entry
  createFromEvent(eventCode: string, payload: Record<string, unknown>, em: EntityManager): Promise<string>;
  getAccountBalance(accountCode: string, period: Period, branchId: string): Promise<number>;
}

/** Giao tiếp SAL, PUR, ... → AUD: ghi audit queue */
export interface IAuditService {
  enqueue(dto: EnqueueAuditDto): Promise<void>;
}

/** Giao tiếp PUR → PRL: ghi nhận giao vận mua hàng nội bộ (v1.1.5) */
export interface IPrlDeliveryService {
  recordPurchaseDelivery(dto: PurchaseDeliveryDto): Promise<void>;
}
```

### 1.2 DTO Interfaces (Shared)

```typescript
// ============================================================
// packages/shared-types/src/dto/common.dto.ts
// ============================================================

/** Phân trang chuẩn */
export interface PageResult<T> {
  data: T[];
  meta: {
    total: number;
    page: number;
    limit: number;
    totalPages: number;
  };
}

/** Kỳ tính lương / báo cáo */
export interface Period {
  year: number;
  month: number;  // 1-12
}

/** Đặt chỗ tồn kho */
export interface ReserveLine {
  productId: string;
  qty: number;
}

/** BullMQ job options — mỗi dispatch job có attempts riêng */
export interface BullJobOptions {
  attempts?: number;         // Số lần retry tối đa (default: 5)
  backoffDelay?: number;     // Delay ban đầu (default: 2000ms, exponential)
}

/** Fan-out registry: event_code → danh sách target_module nhận dispatch job */
export const BUS_SUBSCRIPTIONS: Record<string, string[]> = {
  'SALE_CASH':                          ['acc'],
  'SALE_BANK':                          ['acc'],
  'SALE_CREDIT':                        ['acc'],
  'SALE_COST_OF_GOODS':                 ['inv', 'acc'],
  'SALE_SERVICE_CASH':                  ['acc'],
  'SALE_SERVICE_BANK':                  ['acc'],
  'SALE_SERVICE_CREDIT':                ['acc'],
  'SALE_RETURN_POSTED':                 ['inv', 'acc'],
  'PURCHASE_INVOICE_POSTED':            ['inv', 'acc', 'pur'],
  'PURCHASE_SHIPPING_EXPENSE':          ['acc'],
  'PURCHASE_INTERNAL_DELIVERY':         ['prl'],
  'PURCHASE_REQUEST_LINE_IN_PROGRESS':  ['ntf'],
  'PURCHASE_REQUEST_LINE_REVERTED':     ['ntf'],
  'STOCK_RECEIPT_CONFIRMED':            ['pur'],
  'SHIPMENT_DELIVERED_INTERNAL':        ['prl'],
  'COD_RECEIVED_INTERNAL':              ['acc'],
  'PAYROLL_POSTED':                     ['acc'],
  'PAYROLL_DELIVERY_ALLOW':             ['acc'],
  'PAYROLL_SERVICE_COMM':               ['acc'],
  'USER_LOGIN':                         ['aud'],
} as const;

/** Tạo phiếu thu FND */
export interface CreateReceiptDto {
  branchId: string;
  receiptType: 'cash' | 'bank';
  bankAccountId?: string;      // Bắt buộc khi receiptType = 'bank'
  amount: number;
  sourceType: string;          // 'SAL', 'SHP_COD', etc.
  sourceId: string;
  description: string;
  receiptDate: Date;
}

/** Tạo phiếu chi FND */
export interface CreatePaymentDto {
  branchId: string;
  paymentType: 'cash' | 'bank';
  bankAccountId?: string;
  amount: number;
  sourceType: string;
  sourceId: string;
  description: string;
  paymentDate: Date;
}

/** Ghi audit queue */
export interface EnqueueAuditDto {
  module: string;
  action: string;
  entityId: string;
  entityType: string;
  userId: string;
  branchId: string;
  before?: Record<string, unknown>;
  after?: Record<string, unknown>;
}

/** Kết quả tìm kiếm profile */
export interface ProfileSearchResult {
  id: string;
  full_name: string;
  tax_code?: string;
  phone?: string;
  types: ProfileTypeCode[];
}

/** Kết quả DT dịch vụ theo KTV */
export interface ServiceRevenueResult {
  staffId: string;
  invoiceId: string;
  role: 'main' | 'support';
  revenueShare: number;
  commissionRate: number;
}

/** Tóm tắt đơn giao hàng */
export interface ShipOrderSummary {
  orderId: string;
  deliveredAt: Date;
  codAmount: number;
}

/** Ghi nhận chuyến giao vận mua hàng nội bộ (v1.1.5) */
export interface PurchaseDeliveryDto {
  invoiceId: string;
  deliveryStaffId: string;  // sys_profiles.id (type_code=EMPLOYEE)
  deliveryDate: Date;
  shippingFee: number;
  branchId: string;
}

/** Dòng request line pending PO dùng khi tạo PO từ PUR-AGG (v1.1.5) */
export interface PendingRequestLineDto {
  requestLineId: string;
  orderedQty: number;       // ≤ pending_qty — validate inside transaction
  unitPrice: number;
  warehouseId: string;
}

export type ProfileTypeCode = 'CUSTOMER' | 'SUPPLIER' | 'EMPLOYEE' | 'CARRIER' | 'OTHER';
```

### 1.3 Entity Interfaces (Domain Objects)

```typescript
// ============================================================
// packages/shared-types/src/entities/
// ============================================================

// --- SYS ---
export interface Branch {
  id: string;
  name: string;
  code: string;
  parentId?: string;
  isActive: boolean;
}

export interface Profile {
  id: string;
  fullName: string;
  taxCode?: string;
  phone?: string;
  email?: string;
  address?: string;
  types: ProfileTypeCode[];
}

// --- USR ---
export interface User {
  id: string;
  username: string;
  profileId: string;
  isActive: boolean;
}

// --- SAL ---
export interface SalesInvoice {
  id: string;
  documentNumber: string;
  customerId: string;
  saleType: 'product' | 'service';
  deliveryType: 'at_place' | 'delivery';
  paymentMethod: 'cash' | 'bank' | 'credit';
  warehouseId?: string;
  salesStaffId?: string;
  technicalStaffId?: string;
  subtotal: number;
  taxAmount: number;
  discountAmount: number;
  totalAmount: number;
  isPosted: boolean;
  status: 1 | 2 | 3 | 4 | 5;
  branchId: string;
  lines: SalesInvoiceLine[];
  technicalStaff?: InvoiceTechnicalStaff[];
}

export interface SalesInvoiceLine {
  id: string;
  productId: string;
  qty: number;
  unitPrice: number;
  discountRate: number;
  taxRate: number;
  lineTotal: number;
}

export interface InvoiceTechnicalStaff {
  id: string;
  invoiceId: string;
  staffId: string;
  role: 'main' | 'support';
  commissionRate: number;    // 0.0 - 1.0
  revenueShare: number;      // totalAmount × commissionRate
  note?: string;
}

// --- PUR ---
export interface PurchaseInvoice {
  id: string;
  documentNumber: string;
  supplierId: string;
  purchaseOrderId?: string;
  shippingType: 'none' | 'internal' | 'external';  // v1.1.5
  shippingFee: number;
  shippingCostMethod?: 'into_stock' | 'expense';
  deliveryStaffId?: string;  // sys_profiles.id (type_code=EMPLOYEE) khi internal — v1.1.5
  carrierId?: string;        // shp_carriers.id khi external
  totalAmount: number;
  isPosted: boolean;
  branchId: string;
}

// --- SHP (delivery_staff_id → sys_profiles.id kể từ v1.1.5) ---
export interface ShipOrder {
  id: string;
  documentNumber: string;
  saleInvoiceId?: string;
  carrierType: 'external' | 'internal';
  carrierId?: string;           // NULL khi internal
  deliveryStaffId?: string;     // NULL khi external
  status: 1 | 2 | 3 | 4 | 5 | 6;
  codAmount: number;
  codReceiptId?: string;
  branchId: string;
}

// --- PRL ---
export interface PayrollRecord {
  id: string;
  runId: string;
  employeeId: string;
  basicSalary: number;
  workedDays: number;
  workingDays: number;
  fixedAllowances: number;
  deliveryOrderCount: number;   // Số chuyến giao thành công trong kỳ
  deliveryAllowance: number;    // deliveryOrderCount × allowance_per_order
  serviceRevenue: number;       // Tổng DT DV được phân bổ trong kỳ
  serviceCommission: number;    // serviceRevenue × commission_rate
  grossSalary: number;
  siEmployee: number;           // BHXH phần NV: 10.5%
  siEmployer: number;           // BHXH phần CT: 21.5%
  taxableIncome: number;
  tncnAmount: number;           // Thuế TNCN
  salaryAdvances: number;
  netSalary: number;
  status: 'draft' | 'approved' | 'posted';
}

// --- ACC ---
export interface Account {
  id: string;
  code: string;           // VD: '5113'
  name: string;
  accountLevel: 1 | 2 | 3 | 4;
  parentCode?: string;
  isCustomizable: boolean;
  accountType: 'asset' | 'liability' | 'equity' | 'revenue' | 'expense';
}

export interface JournalVoucher {
  id: string;
  documentNumber: string;
  sourceType: 1 | 2 | 3 | 4 | 5 | 6 | 7;  // 1=Manual,2=SAL,...
  sourceId?: string;
  totalDebit: number;
  totalCredit: number;
  isPosted: boolean;
  branchId: string;
  entries: JournalEntry[];
}

export interface JournalEntry {
  id: string;
  voucherId: string;
  accountCode: string;
  debitAmount: number;
  creditAmount: number;
  description: string;
}
```

---

## II. FRONTEND INTERFACES (React + TypeScript)

### 2.1 Store Interfaces

```typescript
// stores/auth.store.ts
export interface AuthState {
  user: User | null;
  accessToken: string | null;
  refreshToken: string | null;
  currentBranch: Branch | null;
  permissions: Set<string>;
}

export interface AuthActions {
  setTokens(tokens: { accessToken: string; refreshToken: string }): void;
  setUser(user: User): void;
  setCurrentBranch(branch: Branch): Promise<void>;  // Async: reload permissions
  setPermissions(perms: string[]): void;
  hasPermission(perm: string): boolean;
  logout(): void;
}

export type AuthStore = AuthState & AuthActions;

// stores/ui.store.ts
export interface UIState {
  sidebarCollapsed: boolean;
  themeMode: 'light' | 'dark';
}

export interface UIActions {
  toggleSidebar(): void;
  setSidebarCollapsed(v: boolean): void;
  setThemeMode(mode: 'light' | 'dark'): void;
}

export type UIStore = UIState & UIActions;
```

### 2.2 API Response Interfaces

```typescript
// lib/api/types.ts

export interface ApiResponse<T> {
  data: T;
  meta?: PaginationMeta;
}

export interface PaginationMeta {
  total: number;
  page: number;
  limit: number;
  totalPages: number;
}

export interface ApiError {
  statusCode: number;
  message: string;
  errors?: ValidationError[];
}

export interface ValidationError {
  field: string;
  message: string;
}
```

### 2.3 Component Props Interfaces

```typescript
// components/DataTable/types.ts
export interface DataTableProps<T> {
  queryKey: QueryKey;
  fetchFn: (params: TableParams) => Promise<PageResult<T>>;
  columns: ColumnDef<T>[];
  filters?: ReactNode;
  rowActions?: (record: T) => RowAction[];
  exportFilename?: string;
  initialPageSize?: number;
}

export interface RowAction {
  label: string;
  permission?: string;
  onClick: () => void;
  hidden?: boolean;
  danger?: boolean;
  icon?: ReactNode;
}

export interface TableParams {
  page: number;
  limit: number;
  sort?: string;
  order?: 'asc' | 'desc';
  [key: string]: unknown;  // Filter params
}

// components/PermissionGate/types.ts
export interface PermissionGateProps {
  permission: string;
  fallback?: ReactNode;
  children: ReactNode;
}

// components/ProfileSelect/types.ts
export interface ProfileSelectProps {
  value?: string;
  onChange?: (value: string, profile: ProfileSearchResult) => void;
  typeCode?: ProfileTypeCode;
  placeholder?: string;
  disabled?: boolean;
}

// components/MoneyInput/types.ts
export interface MoneyInputProps {
  value?: number;
  onChange?: (value: number | null) => void;
  min?: number;
  max?: number;
  disabled?: boolean;
  placeholder?: string;
}
```

### 2.4 Form Data Interfaces

```typescript
// modules/sal/invoices/types.ts
export interface InvoiceFormData {
  customer_id: string;
  sale_type: 'product' | 'service';
  delivery_type: 'at_place' | 'delivery';
  payment_method: 'cash' | 'bank' | 'credit';
  bank_account_id?: string;
  warehouse_id?: string;
  sales_staff_id?: string;
  technical_staff_id?: string;
  lines: InvoiceLineFormData[];
  note?: string;
}

export interface InvoiceLineFormData {
  product_id: string;
  qty: number;
  unit_price: number;
  discount_rate: number;
  tax_rate: number;
}

export interface TechnicalStaffFormData {
  staff_id: string;
  role: 'main' | 'support';
  commission_rate: number;
  note?: string;
}

// modules/pur/orders/types.ts
export interface PurchaseOrderFormData {
  supplier_id: string;
  shipping_type: 'none' | 'internal' | 'external';
  shipping_fee: number;
  delivery_staff_id?: string;  // sys_profiles.id (type_code=EMPLOYEE) — v1.1.5
  carrier_id?: string;
  lines: PurchaseOrderLineFormData[];
}

// modules/pur/orders/types.ts (PUR-AGG-02 — v1.1.5)
export interface PurchaseOrderFromItemsFormData {
  supplier_id: string;
  order_date: string;
  expected_delivery_date?: string;
  shipping_type: 'none' | 'internal' | 'external';
  shipping_fee: number;
  delivery_staff_id?: string;  // sys_profiles.id (type_code=EMPLOYEE)
  carrier_id?: string;
  note?: string;
  lines: PurchaseOrderLineFromItemsData[];
}

export interface PurchaseOrderLineFromItemsData {
  request_line_id?: string;   // null nếu là dòng thêm mới không từ yêu cầu
  product_id: string;
  unit_id: string;
  quantity: number;           // validate ≤ pending_qty nếu có request_line_id
  unit_price: number;
  tax_rate: number;
  warehouse_id: string;
}

// modules/prl/payroll/types.ts
export interface PayrollRunFormData {
  branch_id: string;
  year: number;
  month: number;
  period_start: Date;
  period_end: Date;
}

export interface PayrollRecordDisplay {
  employeeId: string;
  employeeName: string;
  workedDays: number;
  basicSalary: number;
  fixedAllowances: number;
  deliveryOrderCount: number;
  deliveryAllowance: number;
  serviceRevenue: number;
  serviceCommission: number;
  grossSalary: number;
  siEmployee: number;
  tncnAmount: number;
  salaryAdvances: number;
  netSalary: number;
  status: string;
}

// modules/shp/orders/types.ts
export interface ShipOrderFormData {
  sale_invoice_id?: string;
  carrier_type: 'external' | 'internal';
  carrier_id?: string;
  delivery_staff_id?: string;
  recipient_name: string;
  recipient_phone: string;
  delivery_address: string;
  cod_amount: number;
  items: ShipOrderItemFormData[];
}
```

### 2.5 Hook Return Types

```typescript
// Chuẩn hóa TanStack Query hooks

// List hook
export interface UseListResult<T> {
  data: PageResult<T> | undefined;
  isLoading: boolean;
  isError: boolean;
  error: ApiError | null;
  refetch: () => void;
}

// Detail hook
export interface UseDetailResult<T> {
  data: T | undefined;
  isLoading: boolean;
  isError: boolean;
  error: ApiError | null;
}

// Mutation hook
export interface UseMutationResult<TData, TVariables> {
  mutate: (variables: TVariables) => void;
  mutateAsync: (variables: TVariables) => Promise<TData>;
  isPending: boolean;
  isError: boolean;
  error: ApiError | null;
  reset: () => void;
}
```

---

## III. SHARED TYPES (Backend ↔ Frontend)

```typescript
// packages/shared-types/src/index.ts
// Dùng chung cho cả Backend (NestJS DTOs) và Frontend (Form schemas, API types)

// Enums dùng chung
export enum SaleType { PRODUCT = 'product', SERVICE = 'service' }
export enum DeliveryType { AT_PLACE = 'at_place', DELIVERY = 'delivery' }
export enum PaymentMethod { CASH = 'cash', BANK = 'bank', CREDIT = 'credit' }
export enum CarrierType { EXTERNAL = 'external', INTERNAL = 'internal' }
export enum ShippingType { NONE = 'none', INTERNAL = 'internal', EXTERNAL = 'external' }
export enum ShippingCostMethod { INTO_STOCK = 'into_stock', EXPENSE = 'expense' }
export enum TechnicalStaffRole { MAIN = 'main', SUPPORT = 'support' }

// Permission keys chuẩn hóa
export const PERMISSIONS = {
  SAL: {
    INVOICE: { READ: 'sal.invoice.read', CREATE: 'sal.invoice.create', UPDATE: 'sal.invoice.update', POST: 'sal.invoice.post', CANCEL: 'sal.invoice.cancel' },
    QUOTATION: { READ: 'sal.quotation.read', CREATE: 'sal.quotation.create' },
    RETURN: { READ: 'sal.return.read', CREATE: 'sal.return.create' },
    AR: { READ: 'sal.ar.read' },
    REPORT: { READ: 'sal.report.read' },
  },
  PUR: {
    REQUEST: { READ: 'pur.request.read', CREATE: 'pur.request.create' },
    PO: { READ: 'pur.po.read', CREATE: 'pur.po.create', UPDATE: 'pur.po.update' },
    INVOICE: { READ: 'pur.invoice.read', CREATE: 'pur.invoice.create', POST: 'pur.invoice.post' },
    AP: { READ: 'pur.ap.read' },
  },
  INV: {
    PRODUCT: { READ: 'inv.product.read', CREATE: 'inv.product.create', UPDATE: 'inv.product.update' },
    STOCK: { READ: 'inv.stock.read' },
    RECEIPT: { READ: 'inv.receipt.read', CREATE: 'inv.receipt.create' },
    ISSUE: { READ: 'inv.issue.read', CREATE: 'inv.issue.create' },
    TRANSFER: { READ: 'inv.transfer.read', CREATE: 'inv.transfer.create' },
    REPORT: { READ: 'inv.report.read' },
  },
  PRL: {
    EMPLOYEE: { READ: 'prl.employee.read', CREATE: 'prl.employee.create', UPDATE: 'prl.employee.update' },
    ATTENDANCE: { READ: 'prl.attendance.read', UPDATE: 'prl.attendance.update' },
    PAYROLL: { READ: 'prl.payroll.read', CREATE: 'prl.payroll.create', APPROVE: 'prl.payroll.approve', POST: 'prl.payroll.post' },
    CONFIG: { READ: 'prl.config.read', UPDATE: 'prl.config.update' },
    ADVANCE: { READ: 'prl.advance.read', CREATE: 'prl.advance.create' },
  },
  SHP: {
    ORDER: { READ: 'shp.order.read', CREATE: 'shp.order.create', UPDATE: 'shp.order.update' },
    COD: { UPDATE: 'shp.cod.update' },
    CARRIER: { READ: 'shp.carrier.read', CREATE: 'shp.carrier.create' },
    RETURN: { READ: 'shp.return.read' },
    RECONCILIATION: { READ: 'shp.reconciliation.read' },
  },
  FND: {
    CASH: { READ: 'fnd.cash.read' },
    BANK: { READ: 'fnd.bank.read' },
    RECEIPT: { READ: 'fnd.receipt.read', CREATE: 'fnd.receipt.create' },
    PAYMENT: { READ: 'fnd.payment.read', CREATE: 'fnd.payment.create' },
    REPORT: { READ: 'fnd.report.read' },
  },
  ACC: {
    COA: { READ: 'acc.coa.read', UPDATE: 'acc.coa.update' },
    VOUCHER: { READ: 'acc.voucher.read', CREATE: 'acc.voucher.create' },
    LEDGER: { READ: 'acc.ledger.read' },
    REPORT: { READ: 'acc.report.read' },
    CONFIG: { READ: 'acc.config.read', UPDATE: 'acc.config.update' },
  },
  AUD: {
    LOG: { READ: 'aud.log.read' },
  },
  SYS: {
    BRANCH: { READ: 'sys.branch.read', CREATE: 'sys.branch.create', UPDATE: 'sys.branch.update' },
    PROFILE: { READ: 'sys.profile.read', CREATE: 'sys.profile.create', UPDATE: 'sys.profile.update' },
    CONFIG: { READ: 'sys.config.read', UPDATE: 'sys.config.update' },
  },
  USR: {
    USER: { READ: 'usr.user.read', CREATE: 'usr.user.create', UPDATE: 'usr.user.update' },
    ROLE: { READ: 'usr.role.read', CREATE: 'usr.role.create', UPDATE: 'usr.role.update' },
    GROUP: { READ: 'usr.group.read', CREATE: 'usr.group.create' },
    AUDIT: { READ: 'usr.audit.read' },
  },
} as const;

// Event codes chuẩn hóa
export const BUS_EVENTS = {
  // Sales
  SALE_CASH: 'SALE_CASH',
  SALE_BANK: 'SALE_BANK',
  SALE_CREDIT: 'SALE_CREDIT',
  SALE_COST_OF_GOODS: 'SALE_COST_OF_GOODS',
  SALE_SERVICE_CASH: 'SALE_SERVICE_CASH',
  SALE_SERVICE_BANK: 'SALE_SERVICE_BANK',
  SALE_SERVICE_CREDIT: 'SALE_SERVICE_CREDIT',
  // Purchase
  PURCHASE_INVOICE_POSTED: 'PURCHASE_INVOICE_POSTED',
  PURCHASE_SHIPPING_INTO_STOCK_CREDIT: 'PURCHASE_SHIPPING_INTO_STOCK_CREDIT',
  PURCHASE_SHIPPING_INTO_STOCK_CASH: 'PURCHASE_SHIPPING_INTO_STOCK_CASH',
  PURCHASE_SHIPPING_INTO_STOCK_BANK: 'PURCHASE_SHIPPING_INTO_STOCK_BANK',
  PURCHASE_SHIPPING_EXPENSE_CREDIT: 'PURCHASE_SHIPPING_EXPENSE_CREDIT',
  PURCHASE_SHIPPING_EXPENSE_CASH: 'PURCHASE_SHIPPING_EXPENSE_CASH',
  PURCHASE_SHIPPING_EXPENSE_BANK: 'PURCHASE_SHIPPING_EXPENSE_BANK',
  PURCHASE_INTERNAL_DELIVERY: 'PURCHASE_INTERNAL_DELIVERY',               // v1.1.5 → PRL
  PURCHASE_REQUEST_LINE_IN_PROGRESS: 'PURCHASE_REQUEST_LINE_IN_PROGRESS', // v1.1.5 → NTF
  PURCHASE_REQUEST_LINE_REVERTED: 'PURCHASE_REQUEST_LINE_REVERTED',       // v1.1.5 → NTF
  // Sales return
  SALE_RETURN_POSTED: 'SALE_RETURN_POSTED',                               // v1.1.5 → INV, ACC
  // Inventory
  STOCK_RECEIPT_CONFIRMED: 'STOCK_RECEIPT_CONFIRMED',
  STOCK_ISSUE_CONFIRMED: 'STOCK_ISSUE_CONFIRMED',
  // Fund
  CASH_RECEIVED: 'CASH_RECEIVED',
  SUPPLIER_PAID: 'SUPPLIER_PAID',
  // Shipping
  SHIPMENT_DELIVERED_INTERNAL: 'SHIPMENT_DELIVERED_INTERNAL',
  COD_RECEIVED_INTERNAL: 'COD_RECEIVED_INTERNAL',
  SHIPMENT_RETURNED: 'SHIPMENT_RETURNED',
  // Payroll
  PAYROLL_POSTED: 'PAYROLL_POSTED',
  PAYROLL_DELIVERY_ALLOW: 'PAYROLL_DELIVERY_ALLOW',
  PAYROLL_SERVICE_COMM: 'PAYROLL_SERVICE_COMM',
  // Auth/Audit
  USER_LOGIN: 'USER_LOGIN',
} as const;

export type BusEventCode = typeof BUS_EVENTS[keyof typeof BUS_EVENTS];
```

---

## IV. KIẾN TRÚC GIAO TIẾP MODULE

```
┌─────────────────────────────────────────────────────────────────────┐
│                    INTER-MODULE COMMUNICATION                         │
│                                                                       │
│  Synchronous (DI injection qua interface):                            │
│  ┌─────┐ IInventoryService ┌─────┐                                   │
│  │ SAL │ ─────────────────►│ INV │  checkStock, reserveStock          │
│  └─────┘                   └─────┘                                   │
│  ┌─────┐ IShipOrderService ┌─────┐                                   │
│  │ PRL │ ─────────────────►│ SHP │  getDeliveredCountByStaff          │
│  └─────┘                   └─────┘                                   │
│  ┌─────┐ ISalService       ┌─────┐                                   │
│  │ PRL │ ─────────────────►│ SAL │  getServiceRevenueByStaff         │
│  └─────┘                   └─────┘                                   │
│                                                                       │
│  Asynchronous (BullMQ fan-out qua IBusService + BUS_SUBSCRIPTIONS):  │
│  emit() → INSERT bus_event_queue + N rows bus_event_dispatch_queue   │
│  Scheduler dispatch → queue.add(targetModule+'-events', jobId=dispatchId) │
│                                                                       │
│  SALE_SERVICE_CREDIT  → [acc-events]  ACC (Dr 131 / Cr 5113)        │
│  SALE_RETURN_POSTED   → [inv-events]  INV + [acc-events] ACC         │
│  PURCHASE_INVOICE_POSTED → [inv-events] INV                          │
│                          → [acc-events] ACC (Dr 156+1331 / Cr 331)  │
│                          → [pur-events] PUR (received_qty)           │
│  PURCHASE_INTERNAL_DELIVERY → [prl-events] PRL (delivery_count)     │
│  PURCHASE_REQUEST_LINE_* → [ntf-events] NTF                          │
│  SHIPMENT_DELIVERED_INTERNAL → [prl-events] PRL (count++)           │
│  COD_RECEIVED_INTERNAL → [acc-events] ACC (Dr 111 / Cr 131)        │
│  PAYROLL_DELIVERY_ALLOW → [acc-events] ACC (Dr 6422 / Cr 334)      │
│  PAYROLL_SERVICE_COMM → [acc-events] ACC (Dr 641 / Cr 334)         │
│                                                                       │
│  Handler pattern (mỗi module):                                        │
│  @Processor('acc-events') → BEGIN TX → SELECT FOR UPDATE (idempotency)│
│  → do work → INSERT bus_processed_events → UPDATE dispatch → COMMIT  │
└─────────────────────────────────────────────────────────────────────┘
```

---

## V. DATABASE TABLE INTERFACES

```typescript
// Mapping TypeScript → PostgreSQL tables (TypeORM Entity style)

// sys_branches (v1.1.5: flat — không có parent_id)
interface IBranch {
  id: string;             // UUID PK
  name: string;
  code: string;           // UNIQUE
  address?: string;
  tax_code?: string;
  is_active: boolean;
  created_at: Date;
  updated_at: Date;
}

// sal_sales_invoices
interface ISalesInvoice {
  id: string;
  document_number: string;
  branch_id: string;
  customer_id: string;             // FK sys_profiles
  quotation_id?: string;           // FK sal_quotations
  sale_type: 'product' | 'service';// CHECK
  delivery_type: 'at_place' | 'delivery';
  payment_method: 'cash' | 'bank' | 'credit';
  bank_account_id?: string;
  warehouse_id?: string;           // NOT NULL khi sale_type=product
  sales_staff_id?: string;
  technical_staff_id?: string;
  subtotal: number;                // DECIMAL(18,4)
  tax_amount: number;
  discount_amount: number;
  total_amount: number;
  is_posted: boolean;
  status: number;                  // TINYINT: 1-5
  note?: string;
  created_by: string;
  created_at: Date;
  updated_at: Date;
  deleted_at?: Date;               // Soft delete
}

// sal_invoice_technical_staff (MỚI v1.1.3)
interface IInvoiceTechnicalStaff {
  id: string;
  invoice_id: string;              // FK sal_sales_invoices
  staff_id: string;                // FK usr_users
  role: 'main' | 'support';
  commission_rate?: number;        // DECIMAL(5,4): 0-1
  revenue_share?: number;          // DECIMAL(18,4)
  note?: string;
  created_at: Date;
}

// shp_orders
interface IShipOrder {
  id: string;
  document_number: string;
  branch_id: string;
  sale_invoice_id?: string;
  carrier_type: 'external' | 'internal';  // CHECK
  carrier_id?: string;             // NOT NULL khi external, NULL khi internal
  delivery_staff_id?: string;      // NOT NULL khi internal, NULL khi external
  status: number;                  // 1-6
  cod_amount: number;
  cod_receipt_id?: string;         // FK fnd_cash_receipts — sau khi thu COD
  created_at: Date;
  updated_at: Date;
}

// inv_product_images (MỚI v1.1.5)
interface IProductImage {
  id: string;
  product_id: string;             // FK inv_products.id
  file_key: string;               // Key trong sys_file_storage_config
  display_order: number;          // Thứ tự hiển thị
  is_primary: boolean;            // Ảnh chính (DEFAULT FALSE)
  created_at: Date;
}

// prl_delivery_allowance_configs (MỚI v1.1.3)
interface IDeliveryAllowanceConfig {
  id: string;
  branch_id: string;
  allowance_per_order: number;     // VND per chuyến
  min_orders_per_month: number;    // Số chuyến tối thiểu để nhận phụ cấp
  effective_from: Date;
  effective_to?: Date;
  is_active: boolean;
  created_by: string;
  created_at: Date;
}

// prl_service_commission_configs (MỚI v1.1.3)
interface IServiceCommissionConfig {
  id: string;
  branch_id: string;
  role: 'main' | 'support';
  commission_rate: number;         // DECIMAL(5,4): 0-1, CHECK 0≤rate≤1
  effective_from: Date;
  effective_to?: Date;
  is_active: boolean;
  created_by: string;
  created_at: Date;
}

// prl_payroll_records
interface IPayrollRecord {
  id: string;
  run_id: string;                  // FK prl_payroll_runs
  employee_id: string;             // FK prl_employees
  basic_salary: number;
  worked_days: number;
  working_days: number;
  fixed_allowances: number;
  delivery_order_count: number;    // CHECK >= 0
  delivery_allowance: number;      // CHECK >= 0
  service_revenue: number;
  service_commission: number;      // CHECK >= 0
  gross_salary: number;
  si_base: number;
  si_employee: number;
  si_employer: number;
  taxable_income: number;
  tncn_amount: number;
  salary_advances: number;
  net_salary: number;
  status: 'draft' | 'approved' | 'posted';
  created_at: Date;
  updated_at: Date;
}

// pur_purchase_request_lines (cập nhật v1.1.5)
interface IPurchaseRequestLine {
  id: string;
  request_id: string;
  product_id: string;
  unit_id: string;
  quantity: number;
  quantity_approved: number;
  quantity_in_po: number;           // MỚI v1.1.5 — SL đã đưa vào PO, CHECK >= 0
  unit_price_estimate?: number;
  status: number;
  // computed: pending_qty = quantity_approved - quantity_in_po
}

// bus_event_queue — source record, append-only (fan-out fix)
// Tracking trạng thái từng subscriber nằm ở bus_event_dispatch_queue
interface IBusEvent {
  id: string;
  event_code: string;
  payload: Record<string, unknown>;  // JSONB
  source_module: string;
  created_at: Date;
  // Không có status/retry_count/worker_id — những field đó thuộc dispatch table
}

// bus_event_dispatch_queue — tracking per-subscriber (MỚI fan-out fix)
interface IBusEventDispatch {
  id: string;                        // UUID — dùng làm BullMQ jobId để dedup
  event_id: string;                  // FK bus_event_queue.id
  target_module: string;             // 'acc' | 'inv' | 'prl' | 'ntf' | 'pur'
  status: 'pending' | 'processing' | 'processed' | 'dead';
  worker_id?: string;                // instance ID của scheduler đang xử lý
  processing_started_at?: Date;      // để stale cleanup detect zombie (>10 phút)
  processed_at?: Date;
  retry_count: number;
  last_error?: string;               // lỗi cuối cùng khi status='dead'
  created_at: Date;
  // UNIQUE(event_id, target_module) — mỗi subscriber nhận đúng 1 lần
}

// bus_processed_events — idempotency guard trong handler (fan-out fix)
// UNIQUE(event_id, target_module) thay vì UNIQUE(job_id)
interface IBusProcessedEvent {
  id: string;
  event_id: string;                  // FK bus_event_queue.id
  target_module: string;             // 'acc' | 'inv' | 'prl' | ...
  processed_at: Date;
  // UNIQUE(event_id, target_module) — INSERT này atomic với handler work
}

// acc_event_mappings
interface IEventMapping {
  id: string;
  event_code: string;
  debit_account: string;           // TK Nợ
  credit_account: string;          // TK Có
  payment_method?: string;         // Phân biệt cash/bank/credit
  amount_formula: string;          // VD: 'payload.amount', 'payload.shippingFee'
  is_active: boolean;
}
```
