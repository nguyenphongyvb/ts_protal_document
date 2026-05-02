# KIẾN TRÚC BACKEND — TS PORTAL (Khối 1)
**Phiên bản:** v1.1.1 | **Ngày:** 21/04/2026
**Tham khảo:** report/general/v_1_1_3, requirements/architecture_v1.txt

---

## I. TỔNG QUAN

Backend TS Portal là khối xử lý nghiệp vụ trung tâm, phục vụ đồng thời:
- **Internal API**: cho Frontend nội bộ (SPA/Portal)
- **Public API**: cho ứng dụng bên thứ ba (OAuth2, REST)

Hệ thống bao gồm 13 module nghiệp vụ, 110 bảng dữ liệu (MySQL 8.0), kiến trúc event-driven qua hàng đợi sự kiện, phân quyền 3 cấp (Module → Feature → Action), hỗ trợ multi-branch.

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
| 8 | **Soft-delete** | `is_active=0` + `deleted_at` — hỗ trợ delta sync và lịch sử |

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
│  Logger | Config | Cache (Redis) | Queue Client                  │
│  Audit Writer | Exception Handler | Response Formatter           │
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
│                    │ BUS  │  (Event Queue — giao tiếp module)   │
│                    └──────┘                                      │
└────────────────────────────┬────────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────────┐
│                      SEARCH LAYER                                │
│  Full-text search | Keyword mapping với trọng số                 │
│  Filter engine | Autocomplete | Relevance scoring                │
└────────────────────────────┬────────────────────────────────────┘
                             │
┌────────────────────────────▼────────────────────────────────────┐
│                    INFRASTRUCTURE LAYER                          │
│  ┌──────────────┐  ┌──────────┐  ┌───────────┐  ┌───────────┐  │
│  │  MySQL 8.0   │  │  Redis   │  │  Storage  │  │  Mailer   │  │
│  │  110 tables  │  │  Cache   │  │  Files    │  │  Email    │  │
│  │  Procedures  │  │  Queue   │  │  Exports  │  │  SMTP     │  │
│  └──────────────┘  └──────────┘  └───────────┘  └───────────┘  │
└─────────────────────────────────────────────────────────────────┘
```

---

## IV. CẤU TRÚC MỖI MODULE

Mỗi module là một khối độc lập hoàn chỉnh với cấu trúc nội tại sau:

```
modules/
└── sal/                          ← Ví dụ module SAL
    ├── router/
    │   └── sal.routes.ts         ← Định nghĩa endpoints, middleware chain
    ├── controller/
    │   ├── invoice.controller.ts ← Nhận request, validate, gọi service
    │   └── report.controller.ts
    ├── service/
    │   ├── invoice.service.ts    ← Business logic, orchestrate
    │   └── payroll-hook.service.ts
    ├── repository/
    │   ├── invoice.repo.ts       ← Query DB, không chứa business logic
    │   └── receivable.repo.ts
    ├── events/
    │   ├── emitters/
    │   │   └── sale.emitter.ts   ← Emit events vào bus_event_queue
    │   └── handlers/
    │       └── shipment.handler.ts ← Xử lý events từ module khác
    ├── interface/
    │   └── sal.interface.ts      ← Public interface cho module khác gọi
    ├── dto/
    │   └── create-invoice.dto.ts ← Data Transfer Objects + validation
    └── sal.module.ts             ← Module bootstrap, DI registration
```

### Nguyên tắc giao tiếp giữa modules

| Loại giao tiếp | Cơ chế | Khi nào dùng |
|---------------|--------|-------------|
| **Synchronous** | Gọi interface của module (dependency injection) | Khi cần kết quả ngay, cùng monolith |
| **Asynchronous** | Emit event vào `bus_event_queue` | Cross-module, decoupled, at-least-once |
| **Via API** | HTTP REST call | Khi module đã tách thành microservice |

```typescript
// Ví dụ: SAL gọi INV qua interface (synchronous)
interface IInventoryService {
  checkStock(warehouseId: string, productId: string, qty: number): Promise<boolean>;
  reserveStock(warehouseId: string, lines: ReserveLine[]): Promise<void>;
}

// Ví dụ: SAL emit event (asynchronous cross-module)
await this.bus.emit('SALE_SERVICE_CREDIT', {
  invoiceId, amount, customerId, branchId
});
// ACC handler sẽ nhận và xử lý → tạo bút toán Dr 131 / Cr 5113
```

---

## V. COMMON APPLICATION LAYER

### 5.1 Authentication & Session

```
POST /api/internal/v1/auth/login
  → Validate username/password
  → Issue JWT access_token (15 phút) + refresh_token (7 ngày)
  → INSERT usr_user_sessions

POST /api/internal/v1/auth/refresh
  → Validate refresh_token
  → Issue JWT access_token mới

POST /api/internal/v1/auth/logout
  → Revoke session (deleted_at)
```

JWT payload:
```json
{
  "sub": "user_id",
  "org_id": "organization_id",
  "branch_id": "current_branch_id",  ← có thể switch
  "roles": ["admin", "sales"],
  "iat": 1714000000,
  "exp": 1714000900
}
```

### 5.2 Permission Guard

Mô hình phân quyền 3 cấp: **Module → Feature → Action**

```
effective_permissions =
  (org_roles + branch_roles + group_roles + custom_grant) MINUS custom_deny
```

Kiểm tra quyền tại middleware trước khi vào controller:
```
GET /api/internal/v1/sal/invoices
  → Guard kiểm tra: permission = "sal.invoice.read"
  → Nếu không có quyền → 403 Forbidden

POST /api/internal/v1/sal/invoices
  → Guard kiểm tra: permission = "sal.invoice.create"
```

Quyền tạm thời hỗ trợ `expires_at` — tự động hết hạn.

### 5.3 Request Validation

- DTO (Data Transfer Object) với decorator-based validation
- Validate trước khi vào Service
- Trả về lỗi chuẩn hóa: `{ field, message, code }`

### 5.4 Audit Layer (Staged Pattern)

```
Business TX đang chạy:
  → Module ghi vào aud_module_queue (trong cùng transaction)
  → TX commit → nghiệp vụ an toàn dù audit có lỗi

Scheduler (mỗi 5 phút):
  → Đọc aud_module_queue chưa xử lý
  → Ghi vào aud_logs + aud_field_changes
  → Retry với exponential backoff: 2, 4, 8, 16, 32 phút
```

---

## VI. SEARCH LAYER

### 6.1 Yêu cầu

- Tìm kiếm theo **keyword** với mapping trọng số theo độ gần giống nhất
- **Filter** theo nhiều tiêu chí (branch, status, date range, v.v.)
- Áp dụng cho: Profiles, Products, Invoices, Orders, v.v.

### 6.2 Kiến trúc giải pháp

**Giai đoạn 1 — MySQL Fulltext (tức thì, đủ dùng ban đầu):**
```sql
-- Ví dụ: tìm profile
SELECT p.*, pt.type_code,
  MATCH(p.name, p.tax_code, p.phone) AGAINST ('keyword' IN BOOLEAN MODE) AS score
FROM sys_profiles p
JOIN sys_profile_types pt ON pt.profile_id = p.id
WHERE MATCH(p.name, p.tax_code, p.phone) AGAINST ('keyword' IN BOOLEAN MODE)
ORDER BY score DESC;
```

**Giai đoạn 2 — Elasticsearch (khi data lớn, cần fuzzy search):**
- Index: `profiles`, `products`, `invoices`, `orders`
- Trọng số field (ví dụ profiles):
  ```json
  {
    "name": { "boost": 3 },
    "tax_code": { "boost": 5 },
    "phone": { "boost": 4 },
    "address": { "boost": 1 }
  }
  ```
- Fuzzy matching: `fuzziness: "AUTO"` — cho phép sai chính tả
- Sync: MySQL → Elasticsearch qua BUS event hoặc CDC (Change Data Capture)

### 6.3 API Search chuẩn hóa

```
GET /api/internal/v1/search?module=profiles&q=keyword&type=CUSTOMER&branch_id=...
GET /api/internal/v1/search?module=products&q=keyword&category_id=...&min_stock=1
GET /api/internal/v1/search?module=invoices&q=keyword&status=posted&date_from=...
```

Response chuẩn:
```json
{
  "data": [...],
  "meta": { "total": 120, "page": 1, "limit": 20 },
  "highlights": { "name": ["<em>keyword</em> matched"] }
}
```

---

## VII. API GATEWAY — PHÂN TÁCH INTERNAL & PUBLIC

### 7.1 Internal API (`/api/internal/v1/`)

| Đặc điểm | Chi tiết |
|-----------|---------|
| Đối tượng | Frontend SPA nội bộ |
| Auth | JWT Bearer Token |
| Rate limit | 1000 req/phút/user |
| Scope | Tất cả endpoints nghiệp vụ |
| Format | JSON, pagination chuẩn |
| Versioning | URL path (`/v1/`, `/v2/`) |

Ví dụ endpoints:
```
GET    /api/internal/v1/sal/invoices
POST   /api/internal/v1/sal/invoices
PUT    /api/internal/v1/sal/invoices/:id
DELETE /api/internal/v1/sal/invoices/:id
POST   /api/internal/v1/sal/invoices/:id/post    ← Ghi sổ
POST   /api/internal/v1/sal/invoices/:id/cancel  ← Hủy
```

### 7.2 Public API (`/api/public/v1/`)

| Đặc điểm | Chi tiết |
|-----------|---------|
| Đối tượng | Ứng dụng bên thứ ba |
| Auth | OAuth2 (Client Credentials) hoặc API Key |
| Rate limit | Cấu hình per `api_clients` |
| Scope | Chỉ endpoints được mở public |
| Whitelist IP | `api_clients.ip_whitelist` |
| Versioning | URL path (`/v1/`) |

Ví dụ endpoints (module API):
```
GET  /api/public/v1/products
GET  /api/public/v1/customers
POST /api/public/v1/sales-orders
GET  /api/public/v1/inventory
GET  /api/public/v1/shipping/:tracking_number
```

Webhook push từ hệ thống ra ngoài:
```
POST {webhook_url}  ← khi có event: ORDER_CREATED, SHIPMENT_UPDATED, v.v.
```

---

## VIII. BUS EVENT QUEUE

### 8.1 Nguyên tắc

```
Module A (nguồn):
  → INSERT INTO bus_event_queue (event_code, payload, source_module) [trong cùng TX nghiệp vụ]
  → TX commit → event tồn tại chắc chắn

Scheduler (mỗi 30 giây):
  → SELECT events WHERE status='pending'
  → Dispatch đến handler của module đích
  → Cập nhật status='processed' (INSERT vào bus_processed_events)
  → Retry nếu lỗi: exponential backoff, tối đa 5 lần → status='dead'
```

### 8.2 Idempotency

Handler xử lý event phải idempotent:
```
BEFORE xử lý: kiểm tra bus_processed_events (source_type + source_id)
  → Nếu đã xử lý: bỏ qua (no-op)
  → Nếu chưa: xử lý + INSERT bus_processed_events
```

### 8.3 Danh sách event chính (v1.1.3)

| Event Code | Nguồn | Handler | Ghi chú |
|-----------|-------|---------|---------|
| `SALE_CASH/BANK/CREDIT` | SAL | ACC | TK 5111 |
| `SALE_SERVICE_CASH/BANK/CREDIT` | SAL | ACC | TK 5113 |
| `SALE_COST_OF_GOODS` | SAL | INV, ACC | Giá vốn + xuất kho |
| `PURCHASE_INVOICE_POSTED` | PUR | INV, ACC | Nhập kho + hạch toán |
| `PURCHASE_SHIPPING_INTO_STOCK_*` | PUR | ACC | Phí VC vào kho |
| `PURCHASE_SHIPPING_EXPENSE_*` | PUR | ACC | Phí VC vào chi phí |
| `SHIPMENT_DELIVERED_INTERNAL` | SHP | PRL | Đếm chuyến giao |
| `COD_RECEIVED_INTERNAL` | SHP | ACC | Dr 111 / Cr 131 |
| `PAYROLL_POSTED` | PRL | ACC | Ghi sổ lương |
| `PAYROLL_DELIVERY_ALLOW` | PRL | ACC | TK 6422 |
| `PAYROLL_SERVICE_COMM` | PRL | ACC | TK 641 |

---

## IX. DATABASE — PHÂN TÍCH VÀ QUYẾT ĐỊNH

### 9.1 Database First vs Migration

| Tiêu chí | Database First | Migration Tool |
|---------|---------------|----------------|
| Stored Procedures | Dễ dàng — viết trực tiếp | Khó — phải quản lý proc trong migration |
| Transactions phức tạp | Kiểm soát tốt ở DB level | Cần ORM transaction API |
| Version control schema | Khó theo dõi thay đổi | Tốt — mỗi migration là một commit |
| Team collaboration | Conflict thường xảy ra | Merge-friendly migration files |
| Rollback | Thủ công | Tự động (down migration) |

**Quyết định: Kết hợp Migration Tool + Stored Procedures có kiểm soát**

- Dùng **Migration Tool** cho schema DDL (CREATE TABLE, ALTER TABLE, INDEX)
- Dùng **Stored Procedures** cho logic phức tạp cần atomic transaction ở DB level (tính giá bình quân kho, ghi sổ lương, v.v.)
- Stored Procedures được quản lý trong migration files (tạo/cập nhật/xóa proc)
- Ưu điểm: vừa có version control, vừa có hiệu suất và tính nhất quán của stored procedure

### 9.2 Cấu hình MySQL

```sql
-- Bắt buộc
innodb_default_row_format = DYNAMIC
transaction_isolation = REPEATABLE-READ
sql_mode = STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION

-- Hiệu suất
innodb_buffer_pool_size = 70% RAM
query_cache_type = 0  -- Tắt (MySQL 8.0 đã remove)
slow_query_log = ON   -- Log query > 1s để phân tích

-- FULLTEXT (search)
ft_min_word_len = 2   -- Tìm từ 2 ký tự trở lên
```

### 9.3 Transactions

- **Short TX**: Giao dịch nghiệp vụ đơn lẻ (tạo hóa đơn + emit event)
- **Long TX tránh**: Không lock bảng quá lâu
- **Stored Procedure TX**: Cho các nghiệp vụ multi-table cần atomic (tính lương, ghi sổ)

```sql
-- Ví dụ SP cho ghi sổ lương
CREATE PROCEDURE sp_post_payroll(IN p_run_id CHAR(36))
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;
  START TRANSACTION;
    UPDATE prl_payroll_records SET status='posted' WHERE run_id = p_run_id;
    INSERT INTO bus_event_queue (...);
    INSERT INTO aud_module_queue (...);
  COMMIT;
END;
```

---

## X. CÔNG NGHỆ ĐỀ XUẤT

### 10.1 Phương án A — PHP / Laravel (Khuyến nghị nếu team PHP)

| Thành phần | Công nghệ | Lý do |
|-----------|-----------|-------|
| Runtime | PHP 8.3 | Mature, XAMPP-compatible |
| Framework | Laravel 11 | Module support, Eloquent ORM, Queue, Auth |
| Module | nwidart/laravel-modules | Modular monolith, dễ tách microservice |
| Queue | Laravel Queue + Redis | BUS event queue |
| Auth | Laravel Sanctum (JWT) | Internal API; Passport cho OAuth2 Public API |
| Cache | Redis | Session, cache, rate limit |
| Search | MySQL FULLTEXT → Elasticsearch | Giai đoạn 1 → Giai đoạn 2 |
| Export | Laravel Excel | Bảng lương, báo cáo |
| Email | Laravel Mail + SMTP | Thông báo, reset pass |
| Test | PHPUnit + Pest | Unit + Feature test |

```
Cấu trúc thư mục (Laravel Modules):
app/
Modules/
├── Sys/          ← SYS module
├── Usr/          ← USR module
├── Acc/          ← ACC module
├── Inv/          ← INV module
├── Sal/          ← SAL module
├── Pur/          ← PUR module
├── Fnd/          ← FND module
├── Prl/          ← PRL module
├── Shp/          ← SHP module
├── Aud/          ← AUD module
├── Bus/          ← BUS module
├── Ntf/          ← NTF module
└── Api/          ← API module
```

### 10.2 Phương án B — Node.js / NestJS (Khuyến nghị nếu team TypeScript)

| Thành phần | Công nghệ | Lý do |
|-----------|-----------|-------|
| Runtime | Node.js 22 LTS | TypeScript-native, async I/O tốt |
| Framework | NestJS | Module-based DI, decorator patterns |
| ORM | TypeORM / Prisma | MySQL support, migration tool tích hợp |
| Queue | BullMQ + Redis | BUS event queue |
| Auth | @nestjs/jwt + Passport | JWT + OAuth2 |
| Cache | Redis + cache-manager | |
| Search | MeiliSearch hoặc Elasticsearch | |
| Validation | class-validator | DTO validation |
| Test | Jest | Unit + E2E |

### 10.3 Khuyến nghị lựa chọn

Dựa trên môi trường XAMPP hiện tại và ký hiệu "ts_portal" (có thể là TypeScript):

- **Nếu team quen PHP**: Chọn Phương án A (Laravel) — triển khai ngay trên XAMPP, hệ sinh thái trưởng thành, nhiều package hỗ trợ kế toán/ERP
- **Nếu muốn TypeScript full-stack**: Chọn Phương án B (NestJS) — type safety cao, dễ share types với frontend TypeScript

---

## XI. TÍCH HỢP LAYER (Module Bootstrapper)

Một lớp chịu trách nhiệm đăng ký và kết nối các module:

```typescript
// bootstrap/app.module.ts
@Module({
  imports: [
    CommonModule,          // Auth, Config, Cache, Logger
    DatabaseModule,        // MySQL connection
    BusModule,             // Event queue
    SearchModule,          // Search engine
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
    NtfModule,
    ApiModule,
    // API routing
    InternalApiModule,     // /api/internal/v1/
    PublicApiModule,       // /api/public/v1/
  ],
})
export class AppModule {}
```

Khi cần tách module thành microservice: chỉ cần thay `import SalModule` thành `import SalApiClientModule` (gọi qua HTTP) — các module khác không cần thay đổi vì interface vẫn giữ nguyên.

---

## XII. BẢO MẬT

| Lớp | Biện pháp |
|-----|-----------|
| Transport | HTTPS (TLS 1.3) bắt buộc production |
| Auth | JWT ngắn hạn (15 phút) + Refresh token rotation |
| Authorization | Permission guard tại middleware; kiểm tra branch scope |
| Input | Validate tất cả input tại DTO layer; parameterized queries |
| Rate Limiting | Per-user (internal) / per-client (public) |
| IP Whitelist | Tùy chọn cho Public API clients |
| Audit | Mọi thay đổi dữ liệu quan trọng đều được ghi `aud_logs` |
| Secrets | Environment variables, không commit vào code |
| SQL Injection | ORM parameterized query; stored procedure input validation |

---

## XIII. SƠ ĐỒ MICROSERVICE (KHI MỞ RỘNG)

Hiện tại: **Modular Monolith** — dễ phát triển, debug, deploy.

Khi cần scale theo module:
```
[API Gateway / Nginx]
      │
      ├── [SAL Service]  ← sal_* tables
      ├── [INV Service]  ← inv_* tables
      ├── [PRL Service]  ← prl_* tables
      ├── [SHP Service]  ← shp_* tables
      └── [Core Service] ← sys_*, usr_*, acc_*, fnd_*, aud_*, bus_*, ntf_*, api_*

Giao tiếp: Redis pub/sub hoặc RabbitMQ thay cho bus_event_queue
Shared: Redis (cache/session), Elasticsearch (search)
```

Mỗi module đã có interface chuẩn → chuyển đổi từ monolith sang microservice mà không cần refactor business logic.
