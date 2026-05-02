# API Report v2 — TS Portal API Specification

> **Cập nhật từ v1:** (1) Chuẩn hóa tên field sang snake_case không mang thương hiệu, khớp với database_report_v2.md. (2) Bổ sung timestamp đầy đủ để bên nhận xác định thứ tự response. (3) Làm rõ format request/response cho từng endpoint.

---

## I. Kiến trúc xác thực

### 1.1. OAuth2 — client_credentials

| Thông số | Giá trị |
|---|---|
| Token endpoint | `POST /api/oauth/token` |
| Grant type | `client_credentials` |
| Token TTL | 86.400 giây (24h) |
| Header API | `Authorization: Bearer {access_token}` |
| Tenant header | `X-Tenant: {tenant_code}` *(thay Retailer của KiotViet)* |

**Token Request:**
```http
POST /api/oauth/token
Content-Type: application/x-www-form-urlencoded

grant_type=client_credentials
&client_id={client_id}
&client_secret={client_secret}
&scope=api.read
```

**Token Response:**
```json
{
  "access_token": "eyJhbGci...",
  "token_type": "Bearer",
  "expires_in": 86400,
  "issued_at": "2024-01-15T10:00:00.000Z"
}
```

---

## II. Quy ước chung

### 2.1. Tên field — nguyên tắc

| Quy tắc | Mô tả |
|---|---|
| Format | `snake_case` toàn bộ |
| Không dùng tên thương hiệu | ❌ `id_kiotviet`, `kiotviet_sync_status` → ✅ `external_id`, `sync_status` |
| Timestamp bắt buộc | Mọi object đều có `created_at`, `updated_at` dạng ISO 8601 với timezone UTC |
| Sắp xếp theo thứ tự | Dùng `updated_at` để phân biệt response nào mới hơn |

### 2.2. Timestamp ISO 8601

Tất cả timestamp trả về theo format:
```
"2024-01-15T10:30:00.123Z"   ← ISO 8601, UTC, milliseconds
```

Bên nhận dùng `updated_at` để xác định thứ tự cập nhật — record có `updated_at` lớn hơn là record mới hơn.

### 2.3. Định dạng Response list (Pagination)

```json
{
  "total": 500,
  "page_size": 100,
  "offset": 0,
  "server_time": "2024-01-15T10:30:00.123Z",
  "removed_ids": ["uuid-1", "uuid-2"],
  "data": [ { ...item... }, { ...item... } ]
}
```

| Field | Ý nghĩa |
|---|---|
| `total` | Tổng số record thỏa điều kiện |
| `page_size` | Số record trong response này |
| `offset` | Vị trí bắt đầu (thay `currentItem`) |
| `server_time` | Thời điểm server xử lý — dùng làm `modified_after` cho lần sync tiếp theo |
| `removed_ids` | Danh sách ID đã bị xóa (soft delete) kể từ `modified_after` |
| `data` | Mảng dữ liệu |

### 2.4. Định dạng Response lỗi

```json
{
  "error": "validation_error",
  "message": "Mô tả lỗi",
  "details": { "field": "error detail" },
  "request_time": "2024-01-15T10:30:00.123Z"
}
```

---

## III. Endpoints — Sản phẩm (`/api/v1/products`)

### 3.1. GET /api/v1/products — Danh sách sản phẩm

**Query params:**

| Param | Kiểu | Mô tả |
|---|---|---|
| `offset` | int | Vị trí bắt đầu (default: 0) |
| `page_size` | int | Số record mỗi trang (max: 100, default: 20) |
| `modified_after` | datetime ISO | Lọc record thay đổi sau thời điểm này (delta sync) |
| `include_inventory` | bool | Bao gồm thông tin tồn kho |
| `include_price_books` | bool | Bao gồm bảng giá |

**Response item:**
```json
{
  "id": "uuid-...",
  "code": "SP001",
  "name": "Tên sản phẩm",
  "full_name": "Tên đầy đủ sản phẩm",
  "barcode": "893...",
  "description": "Mô tả ngắn",
  "brand": "Thương hiệu",
  "category_id": "uuid-...",
  "category_name": "Tên danh mục",
  "base_price": 150000,
  "is_active": true,
  "master_product_id": null,
  "master_unit_id": null,
  "slug": "ten-san-pham",
  "image_url": "https://...",
  "created_at": "2024-01-10T08:00:00.000Z",
  "updated_at": "2024-01-15T10:30:00.000Z",
  "inventory": [
    {
      "branch_id": "uuid-...",
      "branch_name": "Chi nhánh A",
      "cost": 120000,
      "on_hand": 50,
      "reserved": 5,
      "actual_reserved": 3,
      "min_quantity": 10,
      "max_quantity": 200,
      "updated_at": "2024-01-15T10:30:00.000Z"
    }
  ],
  "price_books": [
    {
      "price_book_id": "uuid-...",
      "price_book_name": "Giá lẻ",
      "price": 160000,
      "updated_at": "2024-01-14T09:00:00.000Z"
    }
  ]
}
```

### 3.2. GET /api/v1/products/{id} — Chi tiết sản phẩm

Response: object sản phẩm đầy đủ (giống item trong danh sách).

### 3.3. GET /api/v1/products/code/{code} — Tìm theo mã SKU/barcode

Response: object sản phẩm đầy đủ.

### 3.4. POST /api/v1/products — Tạo sản phẩm

```json
{
  "code": "SP001",
  "name": "Tên sản phẩm",
  "full_name": "Tên đầy đủ",
  "barcode": "893...",
  "category_id": "uuid-...",
  "base_price": 150000,
  "brand": "Thương hiệu",
  "description": "Mô tả",
  "is_active": true
}
```

### 3.5. PUT /api/v1/products/{id} — Cập nhật sản phẩm

Body: các field cần cập nhật (partial update).

---

## IV. Endpoints — Danh mục (`/api/v1/categories`)

### 4.1. GET /api/v1/categories — Danh sách danh mục

**Query params:**

| Param | Kiểu | Mô tả |
|---|---|---|
| `hierarchical` | bool | Trả về dạng cây (default: false) |
| `modified_after` | datetime ISO | Delta sync |
| `include_removed_ids` | bool | Bao gồm ID đã xóa |

**Response item (flat):**
```json
{
  "id": "uuid-...",
  "name": "Tên danh mục",
  "parent_id": "uuid-...",
  "level": 2,
  "has_children": true,
  "is_active": true,
  "created_at": "2024-01-10T08:00:00.000Z",
  "updated_at": "2024-01-15T10:30:00.000Z"
}
```

**Response item (hierarchical — khi `hierarchical=true`):**
```json
{
  "id": "uuid-...",
  "name": "Danh mục cấp 1",
  "parent_id": null,
  "level": 1,
  "has_children": true,
  "children": [
    {
      "id": "uuid-...",
      "name": "Danh mục cấp 2",
      "parent_id": "uuid-lv1",
      "level": 2,
      "has_children": true,
      "children": [ { ...level3... } ]
    }
  ],
  "updated_at": "2024-01-15T10:30:00.000Z"
}
```

---

## V. Endpoints — Bảng giá (`/api/v1/price-books`)

### 5.1. GET /api/v1/price-books — Danh sách bảng giá

**Response item:**
```json
{
  "id": "uuid-...",
  "name": "Giá lẻ",
  "description": "Bảng giá bán lẻ",
  "is_active": true,
  "created_at": "2024-01-10T08:00:00.000Z",
  "updated_at": "2024-01-15T10:30:00.000Z"
}
```

### 5.2. POST /api/v1/price-books/entries — Upsert giá trong bảng giá

```json
{
  "product_id": "uuid-...",
  "price_book_id": "uuid-...",
  "price": 160000
}
```

**Response:**
```json
{
  "id": "uuid-...",
  "product_id": "uuid-...",
  "price_book_id": "uuid-...",
  "price": 160000,
  "updated_at": "2024-01-15T10:30:00.123Z"
}
```

---

## VI. Endpoints — Chi nhánh (`/api/v1/branches`)

### 6.1. GET /api/v1/branches

**Response item:**
```json
{
  "id": "uuid-...",
  "code": "CN001",
  "name": "Chi nhánh Hà Nội",
  "address": "123 Đường ABC, Quận 1, TP.HCM",
  "phone": "0901234567",
  "is_active": true,
  "created_at": "2024-01-10T08:00:00.000Z",
  "updated_at": "2024-01-15T10:30:00.000Z"
}
```

---

## VII. Endpoints — Tồn kho (`/api/v1/inventory`)

### 7.1. GET /api/v1/inventory

**Query params:**

| Param | Kiểu | Mô tả |
|---|---|---|
| `branch_id` | uuid | Lọc theo chi nhánh |
| `product_id` | uuid | Lọc theo sản phẩm |
| `modified_after` | datetime ISO | Delta sync |
| `offset` | int | Phân trang |
| `page_size` | int | Số record/trang |

**Response item:**
```json
{
  "product_id": "uuid-...",
  "product_code": "SP001",
  "product_name": "Tên sản phẩm",
  "branch_id": "uuid-...",
  "branch_name": "Chi nhánh A",
  "cost": 120000,
  "on_hand": 50,
  "reserved": 5,
  "actual_reserved": 3,
  "min_quantity": 10,
  "max_quantity": 200,
  "is_active": true,
  "updated_at": "2024-01-15T10:30:00.000Z"
}
```

---

## VIII. Endpoints — Webhook (`/api/v1/webhooks`)

### 8.1. POST /api/v1/webhooks — Đăng ký webhook

```json
{
  "event_type": "product.update",
  "url": "https://example.com/webhook",
  "is_active": true,
  "description": "Nhận cập nhật sản phẩm"
}
```

**Response:**
```json
{
  "id": "uuid-...",
  "event_type": "product.update",
  "url": "https://example.com/webhook",
  "is_active": true,
  "secret_key": "whsec_...",
  "created_at": "2024-01-15T10:30:00.000Z"
}
```

### 8.2. GET /api/v1/webhooks — Danh sách webhook

### 8.3. DELETE /api/v1/webhooks/{id} — Xóa webhook

---

## IX. Webhook Outbound — Payload TS Portal phát đi

### 9.1. Format chuẩn

```json
{
  "event_id": "uuid-...",
  "event_type": "product.update",
  "event_time": "2024-01-15T10:30:00.123Z",
  "tenant": "ts_portal",
  "attempt": 1,
  "data": { ...payload... }
}
```

> **`event_time`** là thời điểm sự kiện xảy ra (không phải thời điểm gửi). Bên nhận dùng field này để sắp xếp thứ tự xử lý khi nhận nhiều events cùng lúc.

### 9.2. Payload từng loại event

#### `product.update`
```json
{
  "id": "uuid-...",
  "code": "SP001",
  "name": "Tên sản phẩm",
  "full_name": "Tên đầy đủ",
  "category_id": "uuid-...",
  "category_name": "Danh mục",
  "base_price": 150000,
  "is_active": true,
  "updated_at": "2024-01-15T10:30:00.123Z"
}
```

#### `product.delete`
```json
{ "id": "uuid-...", "deleted_at": "2024-01-15T10:30:00.123Z" }
```

#### `category.update`
```json
{
  "id": "uuid-...",
  "name": "Tên danh mục",
  "parent_id": "uuid-...",
  "level": 2,
  "has_children": false,
  "updated_at": "2024-01-15T10:30:00.123Z"
}
```

#### `category.delete`
```json
{ "id": "uuid-...", "deleted_at": "2024-01-15T10:30:00.123Z" }
```

#### `price_book.update`
```json
{
  "id": "uuid-...",
  "name": "Giá lẻ",
  "is_active": true,
  "updated_at": "2024-01-15T10:30:00.123Z"
}
```

#### `price_book.delete`
```json
{ "id": "uuid-...", "deleted_at": "2024-01-15T10:30:00.123Z" }
```

#### `price_book_entry.update`
```json
{
  "price_book_id": "uuid-...",
  "product_id": "uuid-...",
  "price": 160000,
  "updated_at": "2024-01-15T10:30:00.123Z"
}
```

#### `price_book_entry.delete`
```json
{
  "price_book_id": "uuid-...",
  "product_id": "uuid-...",
  "deleted_at": "2024-01-15T10:30:00.123Z"
}
```

#### `stock.update`
```json
{
  "product_id": "uuid-...",
  "product_code": "SP001",
  "product_name": "Tên sản phẩm",
  "branch_id": "uuid-...",
  "branch_name": "Chi nhánh A",
  "cost": 120000,
  "on_hand": 50,
  "reserved": 5,
  "actual_reserved": 3,
  "min_quantity": 10,
  "max_quantity": 200,
  "is_active": true,
  "updated_at": "2024-01-15T10:30:00.123Z"
}
```

#### `branch.update`
```json
{
  "id": "uuid-...",
  "code": "CN001",
  "name": "Chi nhánh A",
  "address": "123 Đường ABC",
  "phone": "0901234567",
  "is_active": true,
  "updated_at": "2024-01-15T10:30:00.123Z"
}
```

#### `branch.delete`
```json
{ "id": "uuid-...", "deleted_at": "2024-01-15T10:30:00.123Z" }
```

### 9.3. Bảng so sánh tên field KiotViet → TS Portal API

| KiotViet (v1) | TS Portal (v2) | Ghi chú |
|---|---|---|
| `Id` | `id` | UUID thay int |
| `Code` | `code` | |
| `Name` | `name` | |
| `FullName` | `full_name` | |
| `CategoryId` | `category_id` | |
| `CategoryName` | `category_name` | |
| `BasePrice` | `base_price` | |
| `IsActive` | `is_active` | bool thay int |
| `BranchId` | `branch_id` | UUID thay int |
| `BranchName` | `branch_name` | |
| `Cost` | `cost` | |
| `OnHand` | `on_hand` | |
| `Reserved` | `reserved` | |
| `ActualReserved` | `actual_reserved` | |
| `MinQuantity` | `min_quantity` | |
| `MaxQuantity` | `max_quantity` | |
| `PriceBookId` | `price_book_id` | |
| `ProductId` | `product_id` | |
| `Price` | `price` | |
| `currentItem` | `offset` | |
| `pageSize` | `page_size` | |
| `hierachicalData` | `hierarchical` | sửa lỗi typo |
| `includeRemoveIds` | `include_removed_ids` | |
| `lastModifiedFrom` | `modified_after` | rõ nghĩa hơn |
| `removedIds` | `removed_ids` | |
| `timestamp` (response) | `server_time` | rõ nghĩa hơn |
| `Retailer` (header) | `X-Tenant` (header) | không mang thương hiệu |
| `Notifications[].Action` | `event_type` | |
| `Notifications[].Data[]` | `data` | |
| `Notifications[].Attempt` | `attempt` | |
| *(thiếu)* | `event_id` | UUID cho mỗi event |
| *(thiếu)* | `event_time` | timestamp sự kiện (ISO 8601 UTC ms) |

---

## X. Danh sách bảng DB bổ sung (cho database_report_v2.md)

Xem chi tiết SQL ở api_report_v1.md (Section IV). Tóm tắt bảng mới:

| Bảng | Module | Mục đích |
|---|---|---|
| `api_clients` | API | OAuth2 client đăng ký |
| `api_tokens` | API | Bearer token active |
| `webhook_subscriptions` | API | URL đăng ký nhận event |
| `webhook_delivery_logs` | API | Lịch sử gửi webhook |
| `price_books` | Inventory | Danh mục bảng giá |
| `product_price_book_entries` | Inventory | Giá sản phẩm theo bảng |
| `product_unit_conversions` | Inventory | Quy đổi đơn vị tính |
| `sync_states` | System | Trạng thái delta sync |
| `external_id_mappings` | System | Map ID ngoài ↔ ID trong |

---

## XI. Thứ tự ưu tiên triển khai

| Phase | Nội dung |
|---|---|
| **1** | Thêm fields vào bảng hiện có (`barcode`, `reserved`, `parent_id`, `deleted_at`, index `updated_at`) |
| **2** | Bảng giá: `price_books` + `product_price_book_entries` + API endpoints |
| **3** | OAuth2: `api_clients` + `api_tokens` + `/api/oauth/token` |
| **4** | Core API (products, categories, inventory, branches) với delta sync |
| **5** | Webhook outbound: `webhook_subscriptions` + `webhook_delivery_logs` + dispatcher |
| **6** | Unit conversion: `product_unit_conversions` |
| **7** | External mapping: `external_id_mappings` |
