# KIẾN TRÚC BACKEND — TS PORTAL (Khối 1)
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Cập nhật từ v1.1.2:** Stack NestJS + PostgreSQL; v1.1.5 — BUS stale lock cleanup + non-stacking, `delivery_staff_id` → `sys_profiles.id`, INV product images, SAL RT/AR tách độc lập, PRL `si_configs` + `tax_brackets`, PUR-AGG flat list + form PO đầy đủ, SYS chi nhánh phẳng
**Tham khảo:** report/general/v_1_1_5, requirements/architecture_v1.txt

---

## I. TỔNG QUAN

Backend TS Portal là khối xử lý nghiệp vụ trung tâm, phục vụ đồng thời:
- **Internal API**: cho Frontend nội bộ (SPA/Portal)
- **Public API**: cho ứng dụng bên thứ ba (OAuth2, REST)

Hệ thống bao gồm 13 module nghiệp vụ, ~114 bảng dữ liệu (PostgreSQL 16), kiến trúc event-driven qua hàng đợi sự kiện, phân quyền 3 cấp (Module → Feature → Action), hỗ trợ multi-branch.

**Stack đã xác định:**
| Thành phần | Công nghệ |
|-----------|-----------|
| Runtime | Node.js 22 LTS |
| Framework | NestJS (TypeScript) |
| Database | PostgreSQL 16 |
| ORM | TypeORM |
| Queue | BullMQ + Redis |
| Cache | Redis |
| Search | PostgreSQL FTS → Elasticsearch |
| Auth | @nestjs/jwt + Passport |

---

## II. NGUYÊN TẮC THIẾT KẾ CỐT LÕI

| # | Nguyên tắc | Mô tả |
|---|-----------|-------|
| 1 | **Module-first** | Mỗi module là khối độc lập: Router → Controller → Service → Repository |
| 2 | **Interface-driven** | Các module chỉ giao tiếp qua interface định sẵn, không gọi trực tiếp internals |
| 3 | **Event-driven** | Cross-module communication qua `bus_event_queue` — at-least-once, idempotent |
| 4 | **Separation of concerns** | Internal API và Public API tách riêng hoàn toàn |
| 5 | **Microservice-ready** | Mỗi module có thể tách ra thành microservice độc lập khi cần |
| 6 | **Profile-centric** | KH/NCC/NV/VC đều là `sys_profiles` + `sys_profile_types` |
| 7 | **Accounting TT200** | Bút toán kép, sinh tự động từ event qua `acc_event_mappings` |
| 8 | **Soft-delete** | `is_active=false` + `deleted_at` — hỗ trợ delta sync và lịch sử |

---

## III. KIẾN TRÚC PHÂN TẦNG

```
┌─────────────────────────────────────────────────────────────────┐
│                        API GATEWAY LAYER                        │
│  ┌─────────────────────────┐  ┌──────────────────────────────┐  │
│  │    Internal API          │  │       Public API             │  │
│  │  /api/internal/v1/...    │  │  /api/public/v1/...          │  │
│  │  Auth: JWT (Bearer)      │  │  Auth: OAuth2 / API Key      │  │
│  │  Rate limit: per user    │  │  Rate limit: per client      │  │
│  │  Scope: toàn bộ modules  │  │  Scope: public endpoints     │  │
│  └─────────────┬───────────┘  └──────────────┬───────────────┘  │
└────────────────┼─────────────────────────────┼─────────────────┘
                 │                             │
┌────────────────▼─────────────────────────────▼─────────────────┐
│                    COMMON APPLICATION LAYER                      │
│  Auth Middleware | Permission Guard | Request Validator          │
│  Logger (Winston) | Config (@nestjs/config) | Cache (Redis)      │
│  Audit Writer | Exception Filter | Response Interceptor          │
└────────────────────────────┬────────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────────┐
│                       MODULE LAYER                               │
│                                                                  │
│  ┌──────┐ ┌──────┐ ┌──────┐ ┌──────┐ ┌──────┐ ┌──────┐        │
│  │ SYS  │ │ USR  │ │ ACC  │ │ INV  │ │ SAL  │ │ PUR  │        │
│  └──────┘ └──────┘ └──────┘ └──────┘ └──────┘ └──────┘        │
│  ┌──────┐ ┌──────┐ ┌──────┐ ┌──────┐ ┌──────┐ ┌──────┐        │
│  │ FND  │ │ PRL  │ │ SHP  │ │ AUD  │ │ NTF  │ │ API  │        │
│  └──────┘ └──────┘ └──────┘ └──────┘ └──────┘ └──────┘        │
│                    ┌──────┐                                      │
│                    │ BUS  │  (BullMQ + Redis — event queue)     │
│                    └──────┘                                      │
└────────────────────────────┬────────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────────┐
│                      SEARCH LAYER                                │
│  PostgreSQL FTS (giai đoạn 1) → Elasticsearch (giai đoạn 2)     │
│  Keyword mapping | Trọng số field | Filter | Fuzzy              │
└────────────────────────────┬────────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────────┐
│                    INFRASTRUCTURE LAYER                          │
│  ┌──────────────┐  ┌──────────┐  ┌───────────┐  ┌───────────┐  │
│  │ PostgreSQL16 │  │  Redis   │  │  Storage  │  │  Mailer   │  │
│  │  110 tables  │  │  Cache   │  │  Files    │  │  Nodemailer│  │
│  │  PL/pgSQL    │  │  BullMQ  │  │  Exports  │  │  SMTP     │  │
│  └──────────────┘  └──────────┘  └───────────┘  └───────────┘  │
└─────────────────────────────────────────────────────────────────┘
```

---

## IV. STACK CÔNG NGHỆ CHI TIẾT

### 4.1 NestJS — Framework

NestJS có module system map 1:1 với 13 module nghiệp vụ — mỗi `@Module()` là một module nghiệp vụ độc lập.

```typescript
// Ví dụ: sal.module.ts
@Module({
  imports: [
    TypeOrmModule.forFeature([SalesInvoice, SalesInvoiceLine, InvoiceTechnicalStaff]),
    BusModule,      // inject BusService để emit events
    CommonModule,   // inject AuthGuard, PermissionGuard
  ],
  controllers: [InvoiceController, QuotationController, SalReportController],
  providers: [
    InvoiceService,
    QuotationService,
    SalReportService,
    InvoiceRepository,
    ShipmentDeliveredHandler,   // handler nhận event từ SHP
  ],
  exports: [InvoiceService],    // interface mở ra cho module khác
})
export class SalModule {}
```

**Các NestJS package sử dụng:**

| Package | Mục đích |
|---------|---------|
| `@nestjs/core`, `@nestjs/common` | Core framework |
| `@nestjs/config` | Environment config, `.env` |
| `@nestjs/jwt` | JWT access/refresh token |
| `@nestjs/passport` | Auth strategies (Local, JWT, OAuth2) |
| `@nestjs/throttler` | Rate limiting |
| `@nestjs/schedule` | Cron jobs (BUS dispatcher, AUD scheduler) |
| `@nestjs/bull` | BullMQ integration cho BUS event queue |
| `@nestjs/cache-manager` | Redis cache |
| `@nestjs/swagger` | Tự động sinh API docs (Swagger UI) |
| `class-validator` + `class-transformer` | DTO validation |
| `winston` + `nest-winston` | Structured logging |

### 4.2 PostgreSQL 16 — Database

PostgreSQL được chọn vì ưu thế rõ ràng với dự án này:

| Tính năng | Lợi ích cho TS Portal |
|----------|----------------------|
| **JSONB** | Lưu `payload` của `bus_event_queue`, `aud_field_changes` hiệu quả, có thể index |
| **CHECK CONSTRAINT** mạnh | Enforce ràng buộc phức tạp: `carrier_type`, `sale_type`, `shipping_type` |
| **Window functions / CTE** | Báo cáo kế toán: bảng cân đối, KQKD, sổ cái tháng |
| **Full-text search tích hợp** | `tsvector` + `tsquery` + `pg_trgm` — không cần Elasticsearch ban đầu |
| **Stored procedures** PL/pgSQL | Atomic transactions phức tạp: ghi sổ lương, tính giá bình quân kho |
| **ACID** | Đảm bảo tính toàn vẹn cho nghiệp vụ tài chính |
| **UUID** native | `gen_random_uuid()` — không cần thư viện ngoài |

### 4.3 TypeORM — ORM

```typescript
// typeorm.config.ts
export const typeOrmConfig: TypeOrmModuleOptions = {
  type: 'postgres',
  host: process.env.DB_HOST,
  port: +process.env.DB_PORT,
  database: process.env.DB_NAME,
  username: process.env.DB_USER,
  password: process.env.DB_PASS,
  entities: [__dirname + '/**/*.entity{.ts,.js}'],
  migrations: [__dirname + '/migrations/*{.ts,.js}'],
  migrationsRun: false,       // Chạy migration thủ công, không auto
  synchronize: false,         // KHÔNG dùng synchronize ở production
  logging: process.env.NODE_ENV === 'development' ? 'all' : ['error'],
};
```

**Lý do chọn TypeORM thay Prisma:**
- TypeScript decorator style phù hợp với NestJS patterns
- Hỗ trợ PL/pgSQL stored procedure call trực tiếp qua `QueryRunner`
- Migration tool mạnh, dễ quản lý stored procedures trong migration files
- Repository pattern tự nhiên, dễ mock trong test

### 4.4 BullMQ + Redis — Event Queue

BullMQ là cơ chế dispatch — **mỗi module subscriber có queue riêng** (`acc-events`, `inv-events`, `prl-events`, `ntf-events`, `pur-events`). Scheduler đọc `bus_event_dispatch_queue` và fan-out vào đúng queue từng module.

**Fan-out: emit → 1 source record + N dispatch rows (1 per subscriber):**
```typescript
// bus.service.ts — emit (gọi trong cùng TX nghiệp vụ, caller truyền queryRunner)
async emit(eventCode: string, payload: object, queryRunner: QueryRunner): Promise<void> {
  const event = queryRunner.manager.create(BusEventQueue, {
    eventCode, payload, sourceModule: this.moduleId
  });
  await queryRunner.manager.save(event);

  const subscribers = BUS_SUBSCRIPTIONS[eventCode] ?? [];  // registry tĩnh trong code
  for (const targetModule of subscribers) {
    await queryRunner.manager.insert(BusEventDispatch, {
      eventId: event.id, targetModule, status: 'pending'
    });
  }
}
```

**Dispatch scheduler (@Cron 30s, non-stacking) — SELECT FOR UPDATE SKIP LOCKED:**
```typescript
async dispatch(): Promise<void> {
  if (this.dispatchRunning) return;
  this.dispatchRunning = true;
  try {
    const rows = await this.dispatchRepo.findPendingForUpdate(100);
    for (const d of rows) {
      await this.dispatchRepo.update(d.id, {
        status: 'processing', workerId: this.workerId, processingStartedAt: new Date()
      });
      const event = await this.eventRepo.findOneById(d.eventId);
      await this.moduleQueues[d.targetModule].add(event.eventCode,
        { ...event.payload, eventId: event.id, dispatchId: d.id },
        { jobId: d.id, attempts: 5, backoff: { type: 'exponential', delay: 2000 } }
      );
      // jobId = dispatchId → BullMQ dedup: cùng dispatchId không add 2 lần
    }
  } finally { this.dispatchRunning = false; }
}
```

**Handler pattern — idempotency + atomicity (tất cả trong 1 DB transaction):**
```typescript
@Processor('acc-events')          // ← queue riêng của module ACC
export class AccEventHandler {
  @Process('PURCHASE_INVOICE_POSTED')
  async handle(job: Job) {
    const { eventId, dispatchId, ...payload } = job.data;

    await this.dataSource.transaction(async (em) => {
      // 1. Idempotency: SELECT FOR UPDATE ngăn concurrent duplicate
      const done = await em.findOne(BusProcessedEvent,
        { where: { eventId, targetModule: 'acc' },
          lock: { mode: 'pessimistic_write' } });
      if (done) return;    // đã xử lý rồi (stale retry) → skip

      // 2. Làm công việc thực sự
      await this.journalService.createFromEvent('PURCHASE_INVOICE_POSTED', payload, em);

      // 3. Mark done — atomic với bước 2, không thể tách rời
      await em.insert(BusProcessedEvent, { eventId, targetModule: 'acc' });
      await em.update(BusEventDispatch, dispatchId,
        { status: 'processed', processedAt: new Date() });
    });
  }
}
```

**Lưu ý quan trọng:**
- `bus_event_queue`: source record, append-only — không có status/worker tracking
- `bus_event_dispatch_queue`: tracking per-subscriber (1 row per event×module)
- Idempotency key: `UNIQUE(event_id, target_module)` trên `bus_processed_events` — đúng kể cả khi stale cleanup tạo BullMQ job mới với jobId khác
- Fan-out: `PURCHASE_INVOICE_POSTED` tạo 3 dispatch rows → INV, ACC, PUR mỗi module nhận đúng 1 job trên queue riêng

---

## V. CẤU TRÚC MỖI MODULE

Mỗi NestJS module là một khối độc lập hoàn chỉnh:

```
src/modules/
└── sal/                              ← Module SAL
    ├── controllers/
    │   ├── invoice.controller.ts     ← @Controller('/sal/invoices')
    │   ├── quotation.controller.ts
    │   └── sal-report.controller.ts
    ├── services/
    │   ├── invoice.service.ts        ← Business logic
    │   ├── quotation.service.ts
    │   └── sal-report.service.ts
    ├── repositories/
    │   ├── invoice.repository.ts     ← TypeORM Repository extends
    │   └── receivable.repository.ts
    ├── entities/
    │   ├── sales-invoice.entity.ts   ← @Entity('sal_sales_invoices')
    │   ├── sales-invoice-line.entity.ts
    │   └── invoice-technical-staff.entity.ts
    ├── dto/
    │   ├── create-invoice.dto.ts     ← class-validator decorators
    │   ├── update-invoice.dto.ts
    │   └── invoice-filter.dto.ts
    ├── events/
    │   ├── emitters/
    │   │   └── sale.emitter.ts       ← emit via BusService
    │   └── handlers/
    │       └── shipment-delivered.handler.ts  ← @Process('SHIPMENT_DELIVERED_INTERNAL')
    ├── interfaces/
    │   └── sal.interface.ts          ← ISalService — public contract
    └── sal.module.ts
```

### Nguyên tắc giao tiếp giữa modules

| Loại | Cơ chế | Khi nào |
|------|--------|---------|
| **Synchronous** | Inject service qua DI (interface) | Cần kết quả ngay trong cùng request |
| **Asynchronous** | BullMQ job (emit → handler) | Cross-module, decoupled |
| **Via HTTP** | Axios/HttpModule | Khi đã tách microservice |

```typescript
// SAL gọi INV synchronous — kiểm tra tồn kho trước khi ghi sổ
export interface IInventoryService {
  checkStock(warehouseId: string, productId: string, qty: number): Promise<boolean>;
  reserveStock(warehouseId: string, lines: ReserveLine[]): Promise<void>;
}

// SAL emit async event → ACC xử lý bút toán
await this.busService.emit('SALE_SERVICE_CREDIT', {
  invoiceId, amount, customerId, branchId, saleType: 'service'
});
```

---

## VI. COMMON APPLICATION LAYER

### 6.1 Authentication & Session

```typescript
// POST /api/internal/v1/auth/login
@Post('login')
async login(@Body() dto: LoginDto) {
  const user = await this.authService.validateUser(dto.username, dto.password);
  const tokens = await this.authService.issueTokens(user);
  await this.sessionRepo.save({ userId: user.id, refreshToken: tokens.refreshToken });
  return tokens;
}
```

JWT payload:
```json
{
  "sub": "uuid-user-id",
  "org_id": "uuid-org-id",
  "branch_id": "uuid-branch-id",
  "iat": 1714000000,
  "exp": 1714000900
}
```

- **Access token**: 15 phút
- **Refresh token**: 7 ngày, rotation mỗi lần dùng
- **Branch switching**: Gọi `/auth/switch-branch` → issue JWT mới với `branch_id` mới

### 6.2 Permission Guard (NestJS)

```typescript
// permission.guard.ts
@Injectable()
export class PermissionGuard implements CanActivate {
  async canActivate(context: ExecutionContext): Promise<boolean> {
    const required = this.reflector.get<string>('permission', context.getHandler());
    if (!required) return true;

    const { user, headers } = context.switchToHttp().getRequest();
    const branchId = headers['x-branch-id'];

    const effective = await this.permissionService.getEffective(user.id, branchId);
    return effective.has(required);
  }
}

// Controller sử dụng
@Get()
@RequirePermission('sal.invoice.read')
async listInvoices() { ... }

@Post()
@RequirePermission('sal.invoice.create')
async createInvoice(@Body() dto: CreateInvoiceDto) { ... }
```

Công thức effective permissions:
```
effective = (org_roles ∪ branch_roles ∪ group_roles ∪ custom_grant) \ custom_deny
```

### 6.3 Request Validation (class-validator)

```typescript
// create-invoice.dto.ts
export class CreateInvoiceDto {
  @IsUUID() @IsNotEmpty()
  customer_id: string;

  @IsEnum(['product', 'service'])
  sale_type: 'product' | 'service';

  @IsEnum(['at_place', 'delivery'])
  delivery_type: 'at_place' | 'delivery';

  @IsUUID() @IsOptional()
  @ValidateIf((o) => o.sale_type === 'product')
  @IsNotEmpty({ message: 'Bán hàng thương mại cần chọn kho' })
  warehouse_id?: string;

  @IsArray() @ArrayMinSize(1) @ValidateNested({ each: true })
  @Type(() => InvoiceLineDto)
  lines: InvoiceLineDto[];
}
```

### 6.4 Audit Layer (Staged Pattern)

```typescript
// audit.interceptor.ts — ghi vào aud_module_queue trong cùng TX
@Injectable()
export class AuditInterceptor implements NestInterceptor {
  async intercept(context: ExecutionContext, next: CallHandler) {
    const result = await firstValueFrom(next.handle());
    // Ghi audit sau khi handler thành công — cùng QueryRunner transaction
    await this.auditService.enqueue({
      module: this.getModule(context),
      action: this.getAction(context),
      entityId: result?.id,
      userId: context.switchToHttp().getRequest().user.id,
    });
    return result;
  }
}

// Scheduler (mỗi 5 phút) — @nestjs/schedule
@Cron('0 */5 * * * *')
async processAuditQueue() {
  const items = await this.auditQueueRepo.findPending();
  for (const item of items) {
    await this.auditLogRepo.save(item.toAuditLog());
    await this.auditQueueRepo.markProcessed(item.id);
  }
}
```

---

## VII. DATABASE — POSTGRESQL 16

### 7.1 Migration Strategy

**Quyết định: TypeORM Migrations + PL/pgSQL Functions**

```
Migrations quản lý:
  ✓ DDL: CREATE TABLE, ALTER TABLE, CREATE INDEX
  ✓ PL/pgSQL functions/procedures (tạo/cập nhật/xóa trong migration file)
  ✓ Seed data: acc_accounts (TK 5113), acc_event_mappings
  ✗ Không dùng synchronize: false — production phải migrate thủ công
```

Quy trình migration:
```bash
# Tạo migration mới
npx typeorm migration:generate src/migrations/AddSaleType

# Chạy migration
npx typeorm migration:run

# Rollback
npx typeorm migration:revert
```

Stored procedure trong migration file:
```typescript
// 1714000001-AddPayrollProcedure.ts
export class AddPayrollProcedure1714000001 implements MigrationInterface {
  async up(queryRunner: QueryRunner): Promise<void> {
    await queryRunner.query(`
      CREATE OR REPLACE FUNCTION fn_post_payroll(p_run_id UUID)
      RETURNS VOID AS $$
      BEGIN
        UPDATE prl_payroll_records SET status = 'posted' WHERE run_id = p_run_id;
        INSERT INTO bus_event_queue (event_code, payload, source_module)
          VALUES ('PAYROLL_POSTED', jsonb_build_object('runId', p_run_id), 'PRL');
        INSERT INTO aud_module_queue (module, action, entity_id)
          VALUES ('PRL', 'PAYROLL_POST', p_run_id);
      END;
      $$ LANGUAGE plpgsql;
    `);
  }

  async down(queryRunner: QueryRunner): Promise<void> {
    await queryRunner.query(`DROP FUNCTION IF EXISTS fn_post_payroll(UUID)`);
  }
}
```

### 7.2 PostgreSQL Extensions

```sql
-- extensions cần bật khi setup DB
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";    -- gen_random_uuid()
CREATE EXTENSION IF NOT EXISTS "pg_trgm";      -- trigram search cho tiếng Việt
CREATE EXTENSION IF NOT EXISTS "unaccent";     -- bỏ dấu khi tìm kiếm
```

### 7.3 Cấu hình PostgreSQL

```
# postgresql.conf
max_connections = 200
shared_buffers = 25% RAM
effective_cache_size = 75% RAM
work_mem = 64MB
maintenance_work_mem = 256MB
wal_level = replica           -- hỗ trợ streaming replication
log_min_duration_statement = 1000  -- log query > 1 giây
```

### 7.4 CHECK CONSTRAINTS (PostgreSQL syntax)

```sql
-- sal_sales_invoices
ALTER TABLE sal_sales_invoices ADD CONSTRAINT chk_sale_type
  CHECK (sale_type IN ('product', 'service'));
ALTER TABLE sal_sales_invoices ADD CONSTRAINT chk_warehouse_required
  CHECK ((sale_type = 'product' AND warehouse_id IS NOT NULL) OR sale_type = 'service');

-- shp_orders
ALTER TABLE shp_orders ADD CONSTRAINT chk_carrier_type
  CHECK (
    (carrier_type = 'external' AND carrier_id IS NOT NULL AND delivery_staff_id IS NULL) OR
    (carrier_type = 'internal' AND delivery_staff_id IS NOT NULL AND carrier_id IS NULL)
  );

-- prl_payroll_records
ALTER TABLE prl_payroll_records ADD CONSTRAINT chk_allowances_positive
  CHECK (delivery_allowance >= 0 AND service_commission >= 0 AND delivery_order_count >= 0);
```

### 7.5 Full-text Search tích hợp PostgreSQL

PostgreSQL có FTS built-in — dùng ngay không cần Elasticsearch ban đầu:

```sql
-- Giai đoạn 1: PostgreSQL FTS + pg_trgm
-- Tìm profile với trigram (chịu được sai chính tả nhẹ, tiếng Việt)
SELECT p.*, similarity(p.full_name, 'keyword') AS score
FROM sys_profiles p
WHERE p.full_name % 'keyword'          -- trigram similarity
   OR p.tax_code ILIKE '%keyword%'
   OR p.phone ILIKE '%keyword%'
ORDER BY score DESC
LIMIT 20;

-- Index hỗ trợ
CREATE INDEX idx_profiles_trgm_name ON sys_profiles USING gin(full_name gin_trgm_ops);
CREATE INDEX idx_profiles_trgm_tax  ON sys_profiles USING gin(tax_code gin_trgm_ops);
```

```typescript
// Giai đoạn 2: Elasticsearch (khi data > 500k records)
// Sync: sau mỗi INSERT/UPDATE → emit event → Elasticsearch indexer handler
```

### 7.6 JSONB cho Event Payload

```sql
-- bus_event_queue: source record, append-only (không tracking status)
CREATE TABLE bus_event_queue (
  id            UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  event_code    VARCHAR(100) NOT NULL,
  payload       JSONB NOT NULL,          -- JSONB: có thể index, query trong JSON
  source_module VARCHAR(10) NOT NULL,
  created_at    TIMESTAMPTZ DEFAULT NOW()
);

-- bus_event_dispatch_queue: tracking per-subscriber (fan-out)
CREATE TABLE bus_event_dispatch_queue (
  id                    UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  event_id              UUID NOT NULL REFERENCES bus_event_queue(id),
  target_module         VARCHAR(10) NOT NULL,  -- 'acc','inv','prl','ntf','pur'
  status                VARCHAR(20) NOT NULL DEFAULT 'pending',
  worker_id             VARCHAR(100),
  processing_started_at TIMESTAMPTZ,
  processed_at          TIMESTAMPTZ,
  retry_count           SMALLINT NOT NULL DEFAULT 0,
  last_error            TEXT,
  created_at            TIMESTAMPTZ DEFAULT NOW(),
  UNIQUE (event_id, target_module)       -- mỗi subscriber nhận đúng 1 lần
);
CREATE INDEX idx_bus_dispatch_pending
  ON bus_event_dispatch_queue(status, created_at)
  WHERE status = 'pending';

-- Có thể query sâu vào payload
SELECT q.*, d.target_module, d.status AS dispatch_status
FROM bus_event_queue q
JOIN bus_event_dispatch_queue d ON d.event_id = q.id
WHERE q.payload->>'invoiceId' = 'uuid-123'
  AND q.event_code = 'PURCHASE_INVOICE_POSTED';
```

---

## VIII. SEARCH LAYER

### 8.1 Giai đoạn 1 — PostgreSQL FTS (mặc định)

Áp dụng cho tất cả module, không cần cài thêm:

| Module | Fields tìm kiếm | Weight |
|--------|----------------|--------|
| Profiles | tax_code | A (cao nhất) |
| Profiles | phone | B |
| Profiles | full_name | C |
| Profiles | address | D |
| Products | sku | A |
| Products | name | B |
| Products | description | D |
| Invoices | document_number | A |
| Invoices | customer name | B |

```typescript
// search.service.ts
async searchProfiles(query: SearchDto): Promise<SearchResult> {
  return this.dataSource.query(`
    SELECT p.id, p.full_name, p.tax_code, p.phone,
           similarity(p.full_name, $1) +
           similarity(p.tax_code, $1) * 1.5 +
           similarity(p.phone, $1) * 1.3 AS score
    FROM sys_profiles p
    WHERE p.full_name % $1 OR p.tax_code % $1 OR p.phone % $1
      AND p.is_active = true
    ORDER BY score DESC
    LIMIT $2 OFFSET $3
  `, [query.q, query.limit, query.offset]);
}
```

### 8.2 Giai đoạn 2 — Elasticsearch

Khi data lớn (> 500k profiles, > 1M invoices) hoặc cần fuzzy search tiếng Việt tốt hơn:

```typescript
// Trọng số field (Elasticsearch)
{
  "mappings": {
    "properties": {
      "tax_code":  { "type": "keyword", "boost": 5 },
      "phone":     { "type": "keyword", "boost": 4 },
      "full_name": { "type": "text", "analyzer": "vietnamese", "boost": 3 },
      "address":   { "type": "text", "analyzer": "vietnamese", "boost": 1 }
    }
  }
}
```

### 8.3 API Search chuẩn hóa

```
GET /api/internal/v1/search?module=profiles&q=keyword&type=CUSTOMER
GET /api/internal/v1/search?module=products&q=keyword&min_stock=1
GET /api/internal/v1/search?module=invoices&q=keyword&status=posted&date_from=2026-01-01
```

---

## IX. API GATEWAY — PHÂN TÁCH INTERNAL & PUBLIC

### 9.1 Internal API (`/api/internal/v1/`)

| Đặc điểm | Chi tiết |
|----------|---------|
| Đối tượng | Frontend SPA nội bộ |
| Auth | JWT Bearer Token |
| Rate limit | 1000 req/phút/user (`@nestjs/throttler`) |
| Header bắt buộc | `X-Branch-ID: uuid` |
| Format | JSON, pagination: `{ data, meta: { total, page, limit } }` |
| Versioning | URL path `/v1/` |
| Docs | Swagger UI tự động qua `@nestjs/swagger` |

```typescript
// Ví dụ endpoints SAL
GET    /api/internal/v1/sal/invoices          → list (filter, paginate, sort)
POST   /api/internal/v1/sal/invoices          → tạo mới
GET    /api/internal/v1/sal/invoices/:id      → chi tiết
PATCH  /api/internal/v1/sal/invoices/:id      → cập nhật (chỉ khi draft)
POST   /api/internal/v1/sal/invoices/:id/post    → ghi sổ
POST   /api/internal/v1/sal/invoices/:id/cancel  → hủy
```

### 9.2 Public API (`/api/public/v1/`)

| Đặc điểm | Chi tiết |
|----------|---------|
| Đối tượng | Ứng dụng bên thứ ba |
| Auth | OAuth2 Client Credentials hoặc API Key |
| Rate limit | Cấu hình per `api_clients` record |
| Whitelist IP | `api_clients.ip_whitelist` |
| Scope | Chỉ endpoints được chỉ định trong `api_clients.scopes` |

```typescript
// OAuth2 guard riêng cho Public API
@UseGuards(ApiKeyGuard)
@Controller('/api/public/v1')
export class PublicApiController {
  @Get('products')
  @ApiScope('products:read')
  async listProducts() { ... }
}
```

---

## X. BUS EVENT QUEUE

### 10.1 Flow *(cập nhật v1.1.5)*

```
1. Module nghiệp vụ emit event — Atomic transaction (ví dụ SAL ghi sổ):
   → Trong cùng PostgreSQL TX:
     UPDATE sal_sales_invoices SET status='posted'
     INSERT bus_event_queue (event_code='PURCHASE_INVOICE_POSTED', source_module='pur')
     INSERT bus_event_dispatch_queue (event_id, target_module='inv', status='pending')
     INSERT bus_event_dispatch_queue (event_id, target_module='acc', status='pending')
     INSERT bus_event_dispatch_queue (event_id, target_module='pur', status='pending')
     -- Số rows = số subscribers theo BUS_SUBSCRIPTIONS registry
   → TX COMMIT

2. Scheduler dispatch (@Cron 30 giây) — Non-stacking:
   → Nếu dispatch đang chạy → bỏ qua lần này
   → SELECT FROM bus_event_dispatch_queue WHERE status='pending'
       FOR UPDATE SKIP LOCKED LIMIT 100
   → Với mỗi row đã lock:
       UPDATE SET status='processing', worker_id=:id, processing_started_at=NOW()
       queue.add(targetModule + '-events',
         { eventId, dispatchId, ...payload },
         { jobId: dispatchId })
     ← BullMQ dedup bằng dispatchId; fan-out: mỗi module nhận job trên queue riêng

3. Stale lock cleanup (@Cron 5 phút) — Redis distributed lock:
   → Acquire Redis NX lock 'bus:cleanup:lock' (TTL 270s) → nếu fail: bỏ qua
   → SELECT FROM bus_event_dispatch_queue WHERE status='processing'
       AND processing_started_at < NOW() - INTERVAL '10 minutes'
   → UPDATE SET status='pending', worker_id=NULL, processing_started_at=NULL
   → Release lock

4. BullMQ Worker (ACC module, queue 'acc-events') — Idempotent + Atomic:
   → @Processor('acc-events') → @Process('PURCHASE_INVOICE_POSTED')
   → Bắt đầu DB transaction:
       SELECT FOR UPDATE trên bus_processed_events WHERE event_id=X AND target_module='acc'
       Nếu đã có record → RETURN (idempotent skip)
       Tạo bút toán Dr 156+1331 / Cr 331
       INSERT bus_processed_events (event_id, target_module='acc')   ← cùng TX
       UPDATE bus_event_dispatch_queue SET status='processed'        ← cùng TX
   → TX COMMIT

5. Nếu handler thất bại:
   → BullMQ retry tự động: exponential backoff, tối đa 5 lần
   → Sau 5 lần: UPDATE bus_event_dispatch_queue SET status='dead', last_error=...
   → Alert admin — dead dispatch cần replay thủ công

**Bảo đảm:**
   - Không mất event:  INSERT dispatch rows cùng TX với business operation
   - Fan-out đúng:     PURCHASE_INVOICE_POSTED → INV, ACC, PUR mỗi module 1 job riêng
   - Không xử lý 2 lần: UNIQUE(event_id, target_module) + SELECT FOR UPDATE trong handler
   - Không bị kẹt:    Stale cleanup + Redis distributed lock ngăn cleanup chạy đồng thời
   - Idempotency bền:  Key = (event_id, target_module), không phải jobId — đúng kể cả sau stale reset
```

### 10.2 Danh sách event chính (v1.1.5)

| Event Code | Nguồn | Handler | Bút toán / Tác động |
|-----------|-------|---------|---------------------|
| `SALE_CASH/BANK/CREDIT` | SAL | ACC | Dr 111/112/131, Cr 5111 |
| `SALE_SERVICE_CASH/BANK/CREDIT` | SAL | ACC | Dr 111/112/131, Cr 5113 |
| `SALE_COST_OF_GOODS` | SAL | INV, ACC | Dr 632, Cr 156 |
| `SALE_RETURN_POSTED` | SAL | INV, ACC | Đảo bút toán hóa đơn gốc |
| `PURCHASE_INVOICE_POSTED` | PUR | INV, ACC | Dr 156+1331, Cr 331 |
| `PURCHASE_SHIPPING_EXPENSE` | PUR | ACC | Dr 6411, Cr 331/111/112 |
| `PURCHASE_INTERNAL_DELIVERY` | PUR | PRL | Ghi nhận giao vận; `delivery_staff_id`→`sys_profiles.id` *(v1.1.5)* |
| `PURCHASE_REQUEST_LINE_IN_PROGRESS` | PUR | NTF | Thông báo NV đề xuất |
| `PURCHASE_REQUEST_LINE_REVERTED` | PUR | NTF | Thông báo NV khi PO hủy |
| `SHIPMENT_DELIVERED_INTERNAL` | SHP | SAL, PRL | Ghi nhận giao hàng; `delivery_staff_id`→`sys_profiles.id` *(v1.1.5)* |
| `COD_RECEIVED_INTERNAL` | SHP | ACC | Dr 111, Cr 131 |
| `STOCK_RECEIPT_CONFIRMED` | INV | PUR | Cập nhật received_quantity |
| `PAYROLL_POSTED` | PRL | ACC | Dr 641+6422, Cr 334+3383+3335; SI rates từ `prl_si_configs` *(v1.1.5)* |
| `PAYROLL_DELIVERY_ALLOW` | PRL | ACC | Dr 6422, Cr 334 |
| `PAYROLL_SERVICE_COMM` | PRL | ACC | Dr 641, Cr 334 |

---

## XI. TÍCH HỢP LAYER (Module Bootstrapper)

```typescript
// src/app.module.ts
@Module({
  imports: [
    // Infrastructure
    ConfigModule.forRoot({ isGlobal: true }),
    TypeOrmModule.forRootAsync({ useFactory: typeOrmConfig }),
    CacheModule.registerAsync({ useFactory: redisConfig, isGlobal: true }),
    BullModule.forRootAsync({ useFactory: bullConfig }),
    ScheduleModule.forRoot(),
    ThrottlerModule.forRoot({ ttl: 60, limit: 1000 }),

    // Common
    CommonModule,       // Auth, Permission, Audit interceptors
    SearchModule,       // SearchService dùng chung

    // Business modules
    SysModule,
    UsrModule,
    AccModule,
    InvModule,
    SalModule,
    PurModule,
    FndModule,
    PrlModule,
    ShpModule,
    AudModule,
    BusModule,
    NtfModule,
    ApiModule,
  ],
})
export class AppModule {}
```

---

## XII. BẢO MẬT

| Lớp | Biện pháp | NestJS tool |
|-----|-----------|------------|
| Transport | HTTPS (TLS 1.3) | Nginx reverse proxy |
| Auth | JWT 15 phút + Refresh rotation | `@nestjs/jwt` |
| Authorization | Permission guard + branch scope | Custom `CanActivate` |
| Input | DTO validation toàn bộ endpoint | `class-validator`, `ValidationPipe` |
| Rate Limiting | Per-user 1000 req/phút | `@nestjs/throttler` |
| SQL Injection | TypeORM parameterized query | TypeORM query builder |
| Secrets | `.env` + ConfigService, không commit | `@nestjs/config` |
| Audit | Mọi mutation quan trọng → `aud_logs` | `AuditInterceptor` |
| IP Whitelist | Public API clients | Custom guard đọc `api_clients` |
| Helmet | HTTP security headers | `helmet` package |

---

## XIII. SƠ ĐỒ MICROSERVICE (KHI MỞ RỘNG)

Hiện tại: **Modular Monolith** — một NestJS app, nhiều modules.

Khi cần scale:
```
[Nginx / API Gateway]
      │
      ├── [Core Service]    ← SYS, USR, ACC, FND, AUD, BUS, NTF, API
      │     PostgreSQL core schema
      │
      ├── [SAL + INV Service] ← sal_*, inv_* tables
      │     PostgreSQL sal/inv schema
      │
      ├── [PUR Service]      ← pur_* tables
      │
      ├── [PRL Service]      ← prl_* tables
      │
      └── [SHP Service]      ← shp_* tables

Giao tiếp: Redis pub/sub hoặc RabbitMQ thay BullMQ
Shared: PostgreSQL (có thể schema per service), Redis, Elasticsearch
```

Vì mỗi module đã có interface chuẩn, chuyển từ monolith sang microservice chỉ cần thay DI injection bằng HTTP client — business logic không đổi.

---

## XIV. CẤU TRÚC DỰ ÁN

```
ts_portal_backend/
├── src/
│   ├── app.module.ts
│   ├── main.ts                   ← Bootstrap NestJS app
│   ├── common/                   ← Auth, Guards, Interceptors, Pipes
│   │   ├── guards/
│   │   │   ├── jwt-auth.guard.ts
│   │   │   └── permission.guard.ts
│   │   ├── interceptors/
│   │   │   ├── audit.interceptor.ts
│   │   │   └── response.interceptor.ts
│   │   ├── filters/
│   │   │   └── http-exception.filter.ts
│   │   └── decorators/
│   │       └── require-permission.decorator.ts
│   ├── config/                   ← typeorm, redis, bull configs
│   ├── migrations/               ← TypeORM migration files
│   └── modules/
│       ├── sys/
│       ├── usr/
│       ├── acc/
│       ├── inv/
│       ├── sal/
│       ├── pur/
│       ├── fnd/
│       ├── prl/
│       ├── shp/
│       ├── aud/
│       ├── bus/
│       ├── ntf/
│       └── api/
├── test/                         ← Jest E2E tests
├── .env.example
├── package.json
├── tsconfig.json
└── nest-cli.json
```
