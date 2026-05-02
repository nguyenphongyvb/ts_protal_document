# API Report v1 — Đánh giá & Đề xuất API cho TS Portal

> **Tài liệu này phân tích:** API KiotViet mà Tuyết Sơn đang dùng → đánh giá mức độ phù hợp của hệ thống TS Portal dự kiến → đề xuất bổ sung/chỉnh sửa chi tiết.

---

## I. Tổng quan API KiotViet (Phân tích từ code Tuyết Sơn)

### 1.1. Kiến trúc xác thực

| Thông tin | Giá trị |
|---|---|
| Loại auth | OAuth2 — client_credentials grant |
| Token endpoint | `https://id.kiotviet.vn/connect/token` |
| Scope | `PublicApi.Access` |
| Token TTL | 86.400 giây (23h cache) |
| Header API | `Authorization: Bearer {token}` + `Retailer: {retailer_code}` |
| Base URL | `https://public.kiotapi.com` |

### 1.2. Danh sách Endpoints KiotViet (đang dùng)

#### Sản phẩm (`/products`)
| Method | Endpoint | Mục đích |
|---|---|---|
| GET | `/products?currentItem=0&pageSize=100&includeInventory=true&includePricebook=true` | Lấy danh sách toàn bộ |
| GET | `/products?lastModifiedFrom={datetime}&currentItem=0&pageSize=100` | Delta sync (thay đổi) |
| GET | `/products/{id}` | Chi tiết 1 sản phẩm theo ID |
| GET | `/products/code/{sku}` | Chi tiết 1 sản phẩm theo mã SKU |
| PUT | `/products/{id}` | Cập nhật sản phẩm (ảnh, mô tả, giá gốc) |
| POST | `/products` | Tạo mới sản phẩm |

#### Danh mục (`/categories`)
| Method | Endpoint | Mục đích |
|---|---|---|
| GET | `/categories?hierachicalData=true` | Lấy danh mục dạng cây phân cấp |
| GET | `/categories?lastModifiedFrom={datetime}&includeRemoveIds=true` | Delta sync |

#### Bảng giá (`/pricebooks`)
| Method | Endpoint | Mục đích |
|---|---|---|
| GET | `/pricebooks` | Lấy danh sách bảng giá |
| POST | `/pricebooks/detail` | Cập nhật entry trong bảng giá |

#### Webhook (`/webhooks`)
| Method | Endpoint | Mục đích |
|---|---|---|
| POST | `/webhooks` | Đăng ký webhook mới |
| GET | `/webhooks` | Lấy danh sách webhook đã đăng ký |

### 1.3. Định dạng Response chuẩn (Pagination)

```json
{
  "total": 500,
  "pageSize": 100,
  "currentItem": 0,
  "timestamp": "2024-01-15T10:30:00",
  "removedIds": [123, 456],
  "data": [ {...}, {...} ]
}
```

### 1.4. Webhook Events

KiotViet **push** sự kiện sang URL đã đăng ký theo format:

```json
{
  "Notifications": [{
    "Action": "product.update",
    "Data": [{ ...payload... }],
    "Attempt": 1
  }],
  "Retailer": "tuyet_son"
}
```

| Event | Fields chính |
|---|---|
| `branch.update` | Id, Name, Address, WardName, Location, ContactNumber, IsActive |
| `branch.delete` | Id |
| `product.update` | Id, Code, Name, FullName, CategoryId, CategoryName, BasePrice |
| `product.delete` | Id |
| `category.update` | categoryId, categoryName, hasChild, parentId |
| `category.delete` | categoryId |
| `pricebook.update` | id, name |
| `pricebook.delete` | id |
| `pricebookdetail.update` | PriceBookId, ProductId, Price |
| `pricebookdetail.delete` | PriceBookId, ProductId |
| `stock.update` | ProductId, ProductCode, ProductName, BranchId, BranchName, Cost, OnHand, Reserved, ActualReserved, MinQuantity, MaxQuantity, IsActive |

### 1.5. Cấu trúc dữ liệu Production của Tuyết Sơn (ho45932_home.sql)

Bảng chính lưu dữ liệu đồng bộ từ KiotViet:

| Bảng | Vai trò |
|---|---|
| `products` | Sản phẩm (id_kiotviet, code_kiotviet, id_master_product, id_master_unit, id_kiotviet_lv1/2/3) |
| `product_lv1s/lv2s/lv3s` | Danh mục 3 cấp (id_kiotviet) |
| `product_prices` | Giá theo bảng giá (id_kiotviet_product, id_kiotviet_book, price) |
| `product_inventories` | Tồn kho theo chi nhánh (branch_id, cost, on_hand, reserved, actual_reserved, min/max_quantity) |
| `product_units` | Đơn vị tính (conversion_value) |
| `price_books` | Danh mục bảng giá (id_kiotviet_book, book_description) |
| `custom_price` | Giá tùy chỉnh (price_type, price_value, price_unit, kiotviet_sync_status) |
| `stores` | Chi nhánh (id_kiotviet, name, address, phone, status) |
| `options` | Key-value lưu trạng thái sync (last_modify_datetime_*, webhook_register_*) |
| `kiot_sync_locks` | Lock đồng bộ (name, modifiedDate) |

---

## II. Đánh giá mức độ phù hợp của TS Portal

### 2.1. Bối cảnh mục tiêu

**Kịch bản đề xuất:** TS Portal sẽ trở thành **nguồn dữ liệu chủ** (source of truth), cung cấp API tương tự KiotViet để các hệ thống ngoài (website Tuyết Sơn, app mobile, marketplace integrations) kết nối vào.

### 2.2. Bảng đánh giá từng module

| Module | Bảng TS Portal dự kiến | Tương đương KiotViet | Độ phù hợp | Ghi chú |
|---|---|---|---|---|
| Sản phẩm | `products`, `product_categories`, `product_attributes` | `/products`, `/categories` | **75%** | Thiếu: barcode, slug, external_id, master/unit product |
| Danh mục | `product_categories` | `/categories` | **65%** | Thiếu: cây phân cấp 3 cấp tường minh, id_kiotviet |
| Bảng giá | ❌ Không có | `/pricebooks`, `/pricebooks/detail` | **0%** | Hoàn toàn thiếu |
| Tồn kho | `warehouse_inventory` | `stock.update` webhook | **60%** | Thiếu: reserved, actual_reserved, min/max_quantity |
| Chi nhánh | `branches` | `branch.update` webhook | **80%** | Thiếu: external_id mapping |
| Webhook | ❌ Không có | Toàn bộ webhook system | **0%** | Hoàn toàn thiếu |
| OAuth2 API | ❌ Không có | Token endpoint KiotViet | **0%** | Chỉ có RBAC nội bộ |
| Đơn vị tính | `units_of_measure` | `product_units` (conversion) | **40%** | Thiếu: master/unit hierarchy, conversion_value per product |
| Delta sync | ❌ Không có | `lastModifiedFrom` + `removedIds` | **0%** | Không có cơ chế track thay đổi |

### 2.3. Tổng đánh giá

**Mức độ phù hợp tổng thể: ~45%**

- Phần core dữ liệu (products, categories, inventory, branches) đã có nền tảng tốt nhưng thiếu các fields quan trọng.
- Phần **infrastructure API** (OAuth2, webhook, delta sync, pagination) **hoàn toàn thiếu** — đây là phần quan trọng nhất để cung cấp API theo chuẩn KiotViet.
- Phần **bảng giá** và **unit conversion** cũng thiếu hoàn toàn.

---

## III. Đề xuất chính cần bổ sung

### 3.1. Nhóm 1 — Infrastructure API (Ưu tiên cao nhất)

**A. OAuth2 Server (client_credentials)**
- Thêm 2 bảng: `api_clients` và `api_tokens`
- Thêm endpoint: `POST /oauth/token`
- Mục đích: hệ thống ngoài xác thực trước khi dùng API

**B. Webhook System (outbound)**
- Thêm 2 bảng: `webhook_subscriptions` và `webhook_delivery_logs`
- Cơ chế: khi dữ liệu thay đổi → fire event → gửi HTTP POST đến các URL đã đăng ký
- Thêm endpoints: `POST/GET/DELETE /api/v1/webhooks`

**C. Delta Sync Protocol**
- Thêm bảng: `sync_states` (track `last_synced_at` theo entity)
- Tất cả bảng chính thêm index trên `updated_at`
- Response API thêm: `timestamp`, `removedIds[]`

**D. Standard Pagination Response**
- Tất cả list API trả về format chuẩn: `{total, pageSize, currentItem, timestamp, removedIds, data}`

### 3.2. Nhóm 2 — Dữ liệu Bảng giá

**Thêm mới:**
- `price_books`: quản lý danh mục bảng giá
- `product_price_book_entries`: giá sản phẩm theo từng bảng giá

**API:**
- `GET /api/v1/pricebooks`
- `POST /api/v1/pricebooks/detail`

### 3.3. Nhóm 3 — Bổ sung trường dữ liệu thiếu

**Bảng `products`:** thêm `barcode`, `slug`, `kiotviet_external_id`, `sync_status`

**Bảng `warehouse_inventory`:** thêm `reserved`, `actual_reserved`, `min_quantity`, `max_quantity`

**Bảng `product_categories`:** thêm `parent_id` self-reference để hỗ trợ phân cấp nhiều cấp, thêm `kiotviet_external_id`

**Bảng `branches`:** thêm `kiotviet_external_id`

### 3.4. Nhóm 4 — Unit Conversion (Đơn vị tính chuyển đổi)

- Thêm bảng `product_unit_conversions`: liên kết sản phẩm master → sản phẩm đơn vị kèm `conversion_value`
- `products` thêm `master_product_id` (self-reference) và `master_unit_id`
- Công thức: cost_unit = (cost_master × base_ratio) / conv_ratio

### 3.5. Nhóm 5 — External ID Mapping (tùy chọn)

- Thêm bảng `external_id_mappings`: map `internal_id` ↔ `external_system` ↔ `external_id`
- Dùng khi cần đồng bộ 2 chiều với KiotViet hoặc marketplace khác

---

## IV. Chỉnh sửa chi tiết (đủ để cập nhật database_report_v2.md và software_report_v2.md)

### 4.1. Bảng mới cần thêm vào database_report_v2.md

#### `api_clients`
```sql
CREATE TABLE api_clients (
  id            CHAR(36) PRIMARY KEY,
  client_id     VARCHAR(100) NOT NULL UNIQUE,
  client_secret VARCHAR(255) NOT NULL,
  name          VARCHAR(255) NOT NULL,
  scope         VARCHAR(500) DEFAULT 'api.read',
  is_active     TINYINT(1) DEFAULT 1,
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

#### `api_tokens`
```sql
CREATE TABLE api_tokens (
  id           CHAR(36) PRIMARY KEY,
  client_id    CHAR(36) NOT NULL,
  token_hash   VARCHAR(255) NOT NULL UNIQUE,
  expires_at   DATETIME NOT NULL,
  created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (client_id) REFERENCES api_clients(id)
);
```

#### `webhook_subscriptions`
```sql
CREATE TABLE webhook_subscriptions (
  id           CHAR(36) PRIMARY KEY,
  client_id    CHAR(36) NOT NULL,
  event_type   VARCHAR(100) NOT NULL,  -- product.update, stock.update, ...
  url          VARCHAR(500) NOT NULL,
  is_active    TINYINT(1) DEFAULT 1,
  description  VARCHAR(255),
  secret_key   VARCHAR(255),           -- để verify payload
  created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (client_id) REFERENCES api_clients(id)
);
```

#### `webhook_delivery_logs`
```sql
CREATE TABLE webhook_delivery_logs (
  id               CHAR(36) PRIMARY KEY,
  subscription_id  CHAR(36) NOT NULL,
  event_type       VARCHAR(100) NOT NULL,
  payload          JSON NOT NULL,
  status           ENUM('pending','success','failed') DEFAULT 'pending',
  http_status      SMALLINT,
  attempts         TINYINT DEFAULT 0,
  last_attempt_at  DATETIME,
  created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (subscription_id) REFERENCES webhook_subscriptions(id)
);
```

#### `price_books`
```sql
CREATE TABLE price_books (
  id           CHAR(36) PRIMARY KEY,
  name         VARCHAR(255) NOT NULL,
  description  VARCHAR(500),
  is_active    TINYINT(1) DEFAULT 1,
  created_by   CHAR(36),
  created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_by   CHAR(36),
  updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

#### `product_price_book_entries`
```sql
CREATE TABLE product_price_book_entries (
  id            CHAR(36) PRIMARY KEY,
  product_id    CHAR(36) NOT NULL,
  price_book_id CHAR(36) NOT NULL,
  price         DECIMAL(19,4) NOT NULL,
  is_active     TINYINT(1) DEFAULT 1,
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_product_pricebook (product_id, price_book_id),
  FOREIGN KEY (product_id) REFERENCES products(id),
  FOREIGN KEY (price_book_id) REFERENCES price_books(id)
);
```

#### `product_unit_conversions`
```sql
CREATE TABLE product_unit_conversions (
  id                CHAR(36) PRIMARY KEY,
  master_product_id CHAR(36) NOT NULL,  -- sản phẩm gốc (đơn vị lớn)
  unit_product_id   CHAR(36) NOT NULL,  -- sản phẩm đơn vị nhỏ hơn
  unit_id           CHAR(36) NOT NULL,
  conversion_value  DECIMAL(19,4) NOT NULL,  -- 1 master = N units
  is_active         TINYINT(1) DEFAULT 1,
  created_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (master_product_id) REFERENCES products(id),
  FOREIGN KEY (unit_product_id) REFERENCES products(id),
  FOREIGN KEY (unit_id) REFERENCES units_of_measure(id)
);
```

#### `sync_states`
```sql
CREATE TABLE sync_states (
  id                    CHAR(36) PRIMARY KEY,
  entity_type           VARCHAR(100) NOT NULL UNIQUE,  -- 'products', 'categories', ...
  last_modified_from    DATETIME,                       -- dùng cho delta sync
  last_full_sync_at     DATETIME,
  updated_at            DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

#### `external_id_mappings`
```sql
CREATE TABLE external_id_mappings (
  id               CHAR(36) PRIMARY KEY,
  entity_type      VARCHAR(100) NOT NULL,  -- 'product', 'category', 'branch'
  internal_id      CHAR(36) NOT NULL,
  external_system  VARCHAR(100) NOT NULL,  -- 'kiotviet', 'sendo', 'tiktok'
  external_id      VARCHAR(100) NOT NULL,
  synced_at        DATETIME,
  UNIQUE KEY uq_mapping (entity_type, internal_id, external_system),
  INDEX idx_external (external_system, entity_type, external_id)
);
```

### 4.2. Trường cần thêm vào bảng hiện có

#### Bảng `products`
```sql
ALTER TABLE products ADD COLUMN barcode          VARCHAR(100)  AFTER document_number;
ALTER TABLE products ADD COLUMN slug             VARCHAR(512);
ALTER TABLE products ADD COLUMN master_product_id CHAR(36) DEFAULT NULL;  -- self-reference
ALTER TABLE products ADD COLUMN master_unit_id   CHAR(36) DEFAULT NULL;
ALTER TABLE products ADD COLUMN sync_status      VARCHAR(50) DEFAULT 'local';
ALTER TABLE products ADD INDEX idx_barcode (barcode);
ALTER TABLE products ADD INDEX idx_updated_at (updated_at);  -- cho delta sync
```

#### Bảng `product_categories`
```sql
ALTER TABLE product_categories ADD COLUMN parent_id CHAR(36) DEFAULT NULL;  -- self-reference
ALTER TABLE product_categories ADD COLUMN level      TINYINT DEFAULT 1;      -- 1, 2, 3
ALTER TABLE product_categories ADD COLUMN sync_status VARCHAR(50) DEFAULT 'local';
ALTER TABLE product_categories ADD INDEX idx_parent (parent_id);
ALTER TABLE product_categories ADD INDEX idx_updated_at (updated_at);
```

#### Bảng `warehouse_inventory`
```sql
ALTER TABLE warehouse_inventory ADD COLUMN reserved         DECIMAL(19,4) DEFAULT 0;
ALTER TABLE warehouse_inventory ADD COLUMN actual_reserved  DECIMAL(19,4) DEFAULT 0;
ALTER TABLE warehouse_inventory ADD COLUMN min_quantity     DECIMAL(19,4) DEFAULT 0;
ALTER TABLE warehouse_inventory ADD COLUMN max_quantity     DECIMAL(19,4) DEFAULT 0;
ALTER TABLE warehouse_inventory ADD INDEX idx_updated_at (updated_at);
```

#### Bảng `branches`
```sql
ALTER TABLE branches ADD COLUMN sync_status VARCHAR(50) DEFAULT 'local';
ALTER TABLE branches ADD INDEX idx_updated_at (updated_at);
```

#### Bảng `products`, `product_categories`, `branches` (chung — soft delete tracking)
Thêm `deleted_at DATETIME DEFAULT NULL` để hỗ trợ `removedIds` trong delta sync response.

### 4.3. API Endpoints cần implement (TS Portal làm provider)

#### Authentication
```
POST /api/oauth/token
  Body: client_id, client_secret, grant_type=client_credentials, scope
  Response: { access_token, token_type, expires_in }
```

#### Products
```
GET  /api/v1/products
     ?currentItem=0&pageSize=100
     &includeInventory=true&includePricebook=true
     &lastModifiedFrom=2024-01-01T00:00:00     (delta sync)

GET  /api/v1/products/{id}
GET  /api/v1/products/code/{barcode}
PUT  /api/v1/products/{id}
POST /api/v1/products
```

#### Categories
```
GET  /api/v1/categories
     ?hierachicalData=true
     &lastModifiedFrom=2024-01-01T00:00:00
     &includeRemoveIds=true
```

#### Price Books
```
GET  /api/v1/pricebooks
POST /api/v1/pricebooks/detail
     Body: { ProductId, PriceBookId, Price }
```

#### Branches
```
GET  /api/v1/branches
```

#### Inventory
```
GET  /api/v1/inventory
     ?branchId={id}&productId={id}&lastModifiedFrom=...
```

#### Webhooks
```
POST   /api/v1/webhooks        { EventType, Url, IsActive, Description }
GET    /api/v1/webhooks
DELETE /api/v1/webhooks/{id}
```

### 4.4. Webhook Payload Format (TS Portal phát đi)

```json
{
  "Notifications": [{
    "Action": "product.update",
    "Data": [{
      "Id": "uuid-...",
      "Code": "SP001",
      "Name": "Tên sản phẩm",
      "FullName": "Tên đầy đủ",
      "CategoryId": "uuid-...",
      "CategoryName": "Danh mục",
      "BasePrice": 150000
    }],
    "Attempt": 1
  }],
  "Retailer": "ts_portal"
}
```

### 4.5. Cơ chế kích hoạt Webhook

| Sự kiện | Trigger |
|---|---|
| `product.update` | Sau khi INSERT/UPDATE bảng `products` |
| `product.delete` | Sau khi soft-delete `products` |
| `category.update/delete` | Sau khi INSERT/UPDATE/delete `product_categories` |
| `pricebook.update/delete` | Sau khi thay đổi `price_books` |
| `pricebookdetail.update/delete` | Sau khi thay đổi `product_price_book_entries` |
| `stock.update` | Sau khi thay đổi `warehouse_inventory` |
| `branch.update/delete` | Sau khi thay đổi `branches` |

Triển khai: dùng **Laravel Observer** hoặc **DB trigger + Queue Job** → gọi `WebhookDispatcher` → gửi HTTP POST tới `webhook_subscriptions`, log vào `webhook_delivery_logs`.

---

## V. Tóm tắt những việc cần làm để cập nhật report/

### Cập nhật `database_report_v2.md`

- [ ] Thêm 8 bảng mới: `api_clients`, `api_tokens`, `webhook_subscriptions`, `webhook_delivery_logs`, `price_books`, `product_price_book_entries`, `product_unit_conversions`, `sync_states`, `external_id_mappings`
- [ ] Thêm trường vào `products`: `barcode`, `slug`, `master_product_id`, `master_unit_id`, `sync_status`, `deleted_at`
- [ ] Thêm trường vào `product_categories`: `parent_id`, `level`, `sync_status`, `deleted_at`
- [ ] Thêm trường vào `warehouse_inventory`: `reserved`, `actual_reserved`, `min_quantity`, `max_quantity`
- [ ] Thêm trường vào `branches`: `sync_status`, `deleted_at`
- [ ] Thêm `INDEX idx_updated_at` và `deleted_at` cho tất cả bảng chính (delta sync support)
- [ ] Cập nhật bảng tổng hợp từ 55 → 64 bảng
- [ ] Cập nhật module mapping: thêm module "API & Integration"

### Cập nhật `software_report_v2.md`

- [ ] Thêm **Module 8: API & Integration** với:
  - OAuth2 server (client_credentials)
  - API endpoint catalog (products, categories, pricebooks, inventory, branches, webhooks)
  - Webhook system (subscription, delivery, retry)
  - Delta sync protocol (lastModifiedFrom, removedIds, timestamp)
  - Rate limiting & throttling
- [ ] Cập nhật Section 3 (Sản phẩm): bổ sung bảng giá, unit conversion, barcode
- [ ] Cập nhật Section 4 (Kho): bổ sung reserved/actual_reserved, min/max quantity
- [ ] Cập nhật Section 13 (Technical): bổ sung OAuth2 server library, webhook queue, API versioning strategy
- [ ] Cập nhật Appendix A: danh sách 64 bảng

---

## VI. Thứ tự ưu tiên triển khai API

| Phase | Nội dung | Lý do |
|---|---|---|
| **Phase 1** | Thêm fields còn thiếu vào các bảng hiện có (barcode, reserved, parent_id...) + index `updated_at` | Không đổi schema lớn, cần cho delta sync |
| **Phase 2** | Thêm `price_books` + `product_price_book_entries` + API pricebook | Tuyết Sơn đang dùng nhiều bảng giá |
| **Phase 3** | OAuth2 server (`api_clients`, `api_tokens`, token endpoint) | Bắt buộc trước khi mở API ra ngoài |
| **Phase 4** | API endpoints (products, categories, inventory, branches) với delta sync | Core API |
| **Phase 5** | Webhook system (`webhook_subscriptions`, `webhook_delivery_logs`, dispatcher) | Real-time sync |
| **Phase 6** | `product_unit_conversions` + master/unit product logic | Nghiệp vụ phức tạp, để sau |
| **Phase 7** | `external_id_mappings` + bi-directional sync với KiotViet | Chỉ cần nếu chạy song song |
