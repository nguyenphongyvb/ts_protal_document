# Tuyết Sơn Source Report v1 — Đánh giá & Đề xuất chỉnh sửa

> **Mục đích:** Phân tích source code tuyetson.vn hiện tại (Laravel/PHP), đánh giá mức độ ảnh hưởng khi chuyển từ KiotViet API sang TS Portal API, và đề xuất chi tiết cần chỉnh sửa.

---

## I. Tổng quan Source Code Tuyết Sơn

### 1.1. Kiến trúc tổng thể

```
references/app/
├── Api/KiotViet/           ← HTTP client gọi KiotViet API
├── Http/
│   ├── Controllers/
│   │   ├── API/            ← Nhận webhook từ KiotViet
│   │   ├── Admin/          ← Quản trị nội dung + ProductKiot
│   │   └── Front/          ← Trang web bán hàng
│   └── Middleware/
├── Models/                 ← Eloquent models
├── Services/
│   ├── KiotViet/           ← Logic sync sản phẩm/danh mục/bảng giá
│   └── Webhook/            ← Xử lý event webhook nhận vào
├── Jobs/KiotViet/          ← Queue jobs sync
└── Rules/Webhook/          ← Validation schema webhook

references/resources/views/
├── front/pages/            ← Giao diện website bán hàng
└── admin/pages/            ← Giao diện quản trị
```

### 1.2. Luồng dữ liệu hiện tại (KiotViet → Tuyết Sơn)

```
KiotViet ──push webhook──► KiotWebHookController
                               │
                               ▼
                         EventWebHookSContainerService
                               │
                ┌──────────────┼────────────────┐
                ▼              ▼                 ▼
     ProductUpdateService  StockUpdateService  PriceBookDetailUpdateService
                │
                ▼
     KiotVietSyncProductService  ◄── KiotProduct API (pull full data)
                │
                ▼
     DB: products, product_prices, product_inventories,
         product_units, product_attributes, product_images
```

**Luồng pull định kỳ (Cron/Job):**
```
SyncProductKiot Job ──► KiotVietSyncProductService::syncAll()
                            ├── getAllItems() (full sync)
                            └── getAllModifiedItems(lastModifiedFrom) (delta)
```

### 1.3. Cơ chế lưu trạng thái sync

Bảng `options` (key-value) lưu:
- `kiot_last_modify_datetime_category` — timestamp sync danh mục cuối
- `kiot_last_modify_datetime_product` — timestamp sync sản phẩm cuối
- `kiot_webhook_register_{type}` — đánh dấu đã đăng ký webhook loại nào

### 1.4. Mapping field quan trọng (hiện tại)

| Field trong DB Tuyết Sơn | Nguồn từ KiotViet |
|---|---|
| `products.id_kiotviet` | KiotViet `Id` |
| `products.code_kiotviet` | KiotViet `Code` |
| `products.id_kiotviet_lv1/2/3` | KiotViet category hierarchy |
| `product_prices.id_kiotviet_product` | KiotViet product `Id` |
| `product_prices.id_kiotviet_book` | KiotViet pricebook `id` |
| `product_inventories.id_kiotviet_product` | KiotViet product `Id` |
| `product_inventories.branch_id` | KiotViet `BranchId` |
| `stores.id_kiotviet` | KiotViet branch `Id` |
| `products.update_kiotviet` | Trạng thái: `new`, `update`, `outofdate` |
| `options.kiot_last_modify_*` | Timestamp delta sync |

---

## II. Đánh giá mức độ thay đổi khi chuyển sang TS Portal API

### 2.1. Phân loại ảnh hưởng

| Lớp | Độ ảnh hưởng | Ghi chú |
|---|---|---|
| **Authentication** (`Api/KiotViet/KiotGeneral.php`) | 🔴 Cao | Đổi token endpoint, header `Retailer` → `X-Tenant` |
| **API Client classes** (`Api/KiotViet/*.php`) | 🔴 Cao | Đổi base URL, field names |
| **Sync Services** (`Services/KiotViet/`) | 🟠 Trung bình-cao | Đổi field mapping |
| **Webhook validation** (`Rules/Webhook/`) | 🟠 Trung bình-cao | Đổi tên fields |
| **Webhook event services** (`Services/Webhook/`) | 🟠 Trung bình | Đổi field names trong `$data` |
| **Models** (`Models/`) | 🟡 Trung bình | Đổi tên foreign keys |
| **DB schema** (`ho45932_home.sql`) | 🟡 Trung bình | Migration rename columns |
| **Admin controllers** (`Controllers/Admin/`) | 🟡 Trung bình | Đổi tên columns trong queries |
| **Front controllers** (`Controllers/Front/`) | 🟢 Thấp | Chủ yếu đọc dữ liệu, ít thay đổi |
| **Views** (`resources/views/`) | 🟢 Thấp | Blade templates dùng tên biến từ controller |
| **Jobs** (`Jobs/KiotViet/`) | 🟡 Trung bình | Đổi tên service methods |

---

## III. Chỉnh sửa chi tiết từng lớp

### 3.1. Authentication Layer

**File:** `app/Api/KiotViet/KiotGeneral.php`

**Thay đổi:**
```php
// TRƯỚC (KiotViet)
private function getToken() {
    $response = Http::post('https://id.kiotviet.vn/connect/token', [
        'client_id' => config('kiotviet.client_id'),
        'client_secret' => config('kiotviet.client_secret'),
        'grant_type' => 'client_credentials',
        'scopes' => 'PublicApi.Access',
    ]);
    $this->headers['Retailer'] = config('kiotviet.retailer');
}

// SAU (TS Portal)
private function getToken() {
    $response = Http::post(config('tsportal.token_url'), [  // e.g. https://api.tsportal.vn/api/oauth/token
        'client_id' => config('tsportal.client_id'),
        'client_secret' => config('tsportal.client_secret'),
        'grant_type' => 'client_credentials',
        'scope' => 'api.read',
    ]);
    $this->headers['X-Tenant'] = config('tsportal.tenant_code');
}
```

**File config mới** (`.env` + `config/tsportal.php`):
```
TSPORTAL_BASE_URL=https://api.tsportal.vn
TSPORTAL_TOKEN_URL=https://api.tsportal.vn/api/oauth/token
TSPORTAL_CLIENT_ID=your_client_id
TSPORTAL_CLIENT_SECRET=your_client_secret
TSPORTAL_TENANT_CODE=tuyet_son
```

### 3.2. API Client Classes

**File:** `app/Api/KiotViet/KiotProduct.php`

```php
// TRƯỚC
protected $baseUrl = 'https://public.kiotapi.com/products';
$params = ['currentItem' => $currentItem, 'pageSize' => $pageSize, 'includeInventory' => 'true'];
$modifiedParams = ['lastModifiedFrom' => $time, ...];

// SAU
protected $baseUrl = config('tsportal.base_url') . '/api/v1/products';
$params = ['offset' => $currentItem, 'page_size' => $pageSize, 'include_inventory' => 'true'];
$modifiedParams = ['modified_after' => $time, ...];
```

**File:** `app/Api/KiotViet/KiotProductCategory.php`

```php
// TRƯỚC
$params = ['hierachicalData' => 'true'];
$modifiedParams = ['lastModifiedFrom' => $time, 'includeRemoveIds' => 'true'];

// SAU
$params = ['hierarchical' => 'true'];
$modifiedParams = ['modified_after' => $time, 'include_removed_ids' => 'true'];
```

**File:** `app/Api/KiotViet/KiotPriceBookManages.php`

```php
// TRƯỚC
protected $baseUrl = 'https://public.kiotapi.com/pricebooks';

// SAU
protected $baseUrl = config('tsportal.base_url') . '/api/v1/price-books';
```

**File:** `app/Api/KiotViet/KiotWebHook.php`

```php
// TRƯỚC
protected $baseUrl = 'https://public.kiotapi.com/webhooks';
$data = ['Type' => $type, 'Url' => $url, 'IsActive' => true, 'Description' => '...'];

// SAU
protected $baseUrl = config('tsportal.base_url') . '/api/v1/webhooks';
$data = ['event_type' => $type, 'url' => $url, 'is_active' => true, 'description' => '...'];
```

### 3.3. Webhook Validation

**File:** `app/Rules/Webhook/KiotIncomingWebhookValidation.php`

Cần cập nhật schema validation cho tất cả event types từ PascalCase/camelCase → snake_case:

```php
// TRƯỚC
'product.update' => [
    'Id' => 'required|integer',
    'Code' => 'required|string',
    'Name' => 'required|string',
    'FullName' => 'nullable|string',
    'CategoryId' => 'required|integer',
    'CategoryName' => 'nullable|string',
    'BasePrice' => 'required|numeric',
],
'stock.update' => [
    'ProductId' => 'required|integer',
    'BranchId' => 'required|integer',
    'OnHand' => 'required|numeric',
    'Reserved' => 'nullable|numeric',
    'ActualReserved' => 'nullable|numeric',
    'Cost' => 'required|numeric',
],
'branch.update' => [
    'Id' => 'required|integer',
    'Name' => 'required|string',
    'Address' => 'nullable|string',
    'ContactNumber' => 'nullable|string',
    'IsActive' => 'required|boolean',
],
'pricebookdetail.update' => [
    'PriceBookId' => 'required|integer',
    'ProductId' => 'required|integer',
    'Price' => 'required|numeric',
],

// SAU
'product.update' => [
    'id' => 'required|uuid',
    'code' => 'required|string',
    'name' => 'required|string',
    'full_name' => 'nullable|string',
    'category_id' => 'required|uuid',
    'category_name' => 'nullable|string',
    'base_price' => 'required|numeric',
    'updated_at' => 'required|date',
],
'stock.update' => [
    'product_id' => 'required|uuid',
    'branch_id' => 'required|uuid',
    'on_hand' => 'required|numeric',
    'reserved' => 'nullable|numeric',
    'actual_reserved' => 'nullable|numeric',
    'cost' => 'required|numeric',
    'updated_at' => 'required|date',
],
'branch.update' => [
    'id' => 'required|uuid',
    'name' => 'required|string',
    'address' => 'nullable|string',
    'phone' => 'nullable|string',
    'is_active' => 'required|boolean',
    'updated_at' => 'required|date',
],
'price_book_entry.update' => [    // tên event đổi từ pricebookdetail.update
    'price_book_id' => 'required|uuid',
    'product_id' => 'required|uuid',
    'price' => 'required|numeric',
    'updated_at' => 'required|date',
],
```

**Webhook payload wrapper** cũng thay đổi:

```php
// TRƯỚC: nhận $json['Notifications'][0]['Data'][0]
$this->data = $json['Notifications'][0]['Data'][0] ?? [];

// SAU: nhận $json['data']
$this->data = $json['data'] ?? [];
// Thêm xử lý event_time
$this->eventTime = $json['event_time'] ?? null;
$this->eventId = $json['event_id'] ?? null;
```

### 3.4. Webhook Event Services

**File:** `app/Services/Webhook/EventUpdate/KiotVietStockUpdateService.php`

```php
// TRƯỚC
$inventory->id_kiotviet_product = $data['ProductId'];
$inventory->branch_id = $data['BranchId'];
$inventory->branch_name = $data['BranchName'];
$inventory->cost = $data['Cost'];
$inventory->on_hand = $data['OnHand'];
$inventory->reserved = $data['Reserved'];
$inventory->actual_reserved = $data['ActualReserved'];

// SAU
$inventory->product_id = $data['product_id'];      // đổi FK
$inventory->branch_id = $data['branch_id'];
$inventory->branch_name = $data['branch_name'];
$inventory->cost = $data['cost'];
$inventory->on_hand = $data['on_hand'];
$inventory->reserved = $data['reserved'];
$inventory->actual_reserved = $data['actual_reserved'];
```

**File:** `app/Services/Webhook/EventUpdate/KiotVietBranchUpdateService.php`

```php
// TRƯỚC
$store->id_kiotviet = $datas['Id'];
$store->name = $datas['Name'];
$store->address = $datas['Address'] . " " . $datas['WardName'] . ", " . $datas['Location'];
$store->phone = $datas['ContactNumber'];
$store->status = $datas['IsActive'];

// SAU
$store->external_id = $datas['id'];        // hoặc dùng external_id_mappings
$store->name = $datas['name'];
$store->address = $datas['address'];
$store->phone = $datas['phone'];
$store->is_active = $datas['is_active'];
```

**File:** `app/Services/Webhook/EventUpdate/KiotVietPriceBookDetailUpdateService.php`

```php
// TRƯỚC
$model->id_kiotviet_product = $data['ProductId'];
$model->id_kiotviet_book = $data['PriceBookId'];
$model->price = $data['Price'];

// SAU
$model->product_id = $data['product_id'];
$model->price_book_id = $data['price_book_id'];
$model->price = $data['price'];
```

### 3.5. Sync Services

**File:** `app/Services/KiotViet/KiotVietSyncProductService.php`

Thay thế tất cả mapping field:

```php
// TRƯỚC: syncProductInfo()
$product->id_kiotviet = $item['id'];
$product->code_kiotviet = $item['code'];
$product->title = $item['name'];
$product->full_title = $item['full_name'];
$product->id_kiotviet_lv3 = $item['categoryId'];

// SAU
$product->external_id = $item['id'];         // hoặc lưu vào external_id_mappings
$product->code = $item['code'];              // đổi tên field
$product->title = $item['name'];
$product->full_title = $item['full_name'];
$product->category_id = $this->resolveCategoryId($item['category_id']); // lookup UUID từ external_id
```

**File:** `app/Services/KiotViet/KiotVietSyncCategoryService.php`

```php
// TRƯỚC
$productLv1->id_kiotviet = $lv1Category['categoryId'];
$productLv1->title = $lv1Category['categoryName'];

// SAU — category phẳng với parent_id
$category->external_id = $category_data['id'];
$category->name = $category_data['name'];
$category->parent_id = $category_data['parent_id'];  // null nếu cấp 1
$category->level = $category_data['level'];
```

**File:** `app/Services/KiotViet/KiotVietgetPriceBookService.php`

```php
// TRƯỚC
$productPriceBookModel->id_kiotviet_book = $data->id;
$productPriceBookModel->book_description = $data->name;

// SAU
$priceBook->external_id = $data->id;
$priceBook->name = $data->name;
```

### 3.6. Database Schema — Migration cần tạo

Cần viết Laravel migrations để đổi tên column, thêm column:

```php
// Migration 1: products table
Schema::table('products', function (Blueprint $table) {
    $table->renameColumn('id_kiotviet', 'external_id');
    $table->renameColumn('code_kiotviet', 'code');
    $table->renameColumn('update_kiotviet', 'sync_status');
    $table->dropColumn(['id_kiotviet_lv1', 'id_kiotviet_lv2', 'id_kiotviet_lv3']);
    $table->uuid('category_id')->nullable()->after('full_title');  // FK mới
    $table->uuid('master_product_id')->nullable();
    $table->string('deleted_at')->nullable();
    $table->index('updated_at');
});

// Migration 2: product_prices table → product_price_book_entries
Schema::rename('product_prices', 'product_price_book_entries');
Schema::table('product_price_book_entries', function (Blueprint $table) {
    $table->renameColumn('id_kiotviet_product', 'product_id');
    $table->renameColumn('id_kiotviet_book', 'price_book_id');
    $table->renameColumn('update_kiotviet', 'sync_status');
});

// Migration 3: product_inventories table
Schema::table('product_inventories', function (Blueprint $table) {
    $table->renameColumn('id_kiotviet_product', 'product_id');
    $table->renameColumn('update_kiotviet', 'sync_status');
    $table->decimal('actual_reserved', 19, 4)->default(0)->change();
    $table->decimal('min_quantity', 19, 4)->default(0)->change();
    $table->decimal('max_quantity', 19, 4)->default(0)->change();
    $table->index('updated_at');
});

// Migration 4: stores → branches (rename table & columns)
Schema::rename('stores', 'branches');  // hoặc tạo bảng mới
Schema::table('branches', function (Blueprint $table) {
    $table->renameColumn('id_kiotviet', 'external_id');
    $table->renameColumn('status', 'is_active');
    $table->string('code', 50)->nullable()->after('id');
    $table->string('deleted_at')->nullable();
});

// Migration 5: price_books table
Schema::table('price_books', function (Blueprint $table) {
    $table->renameColumn('id_kiotviet_book', 'external_id');
    $table->renameColumn('book_description', 'name');
    $table->renameColumn('status', 'is_active');
});

// Migration 6: product_lv1s/lv2s/lv3s → product_categories (gộp thành 1 bảng)
// Tạo bảng product_categories mới với parent_id, level
// Migrate data từ 3 bảng cũ vào
// Cập nhật FK trên products

// Migration 7: options table — giữ nguyên, thêm key mới
// thay 'kiot_last_modify_datetime_*' bằng sync_states table
```

### 3.7. Model cần cập nhật

**`app/Models/ProductModel.php`**
```php
// TRƯỚC
function prices() {
    return $this->hasMany(ProductPriceModel::class, "id_kiotviet_product", "id_kiotviet");
}
function activeInvetories() {
    return $this->hasMany(ProductInventoryModel::class, "id_kiotviet_product", "id_kiotviet");
}

// SAU
function priceBookEntries() {   // rename + đổi FK
    return $this->hasMany(ProductPriceBookEntryModel::class, "product_id", "id");
}
function inventories() {
    return $this->hasMany(ProductInventoryModel::class, "product_id", "id");
}
function category() {
    return $this->belongsTo(ProductCategoryModel::class, "category_id", "id");
}
```

**`app/Models/ProductInventoryModel.php`**
```php
// TRƯỚC: protected $table = "product_inventories";
// Đổi FK: id_kiotviet_product → product_id
// Đổi filter: where("update_kiotviet", "!=", "outofdate") → where("sync_status", "!=", "removed")
```

### 3.8. Admin Controllers

**`app/Http/Controllers/Admin/ProductKiot/AdminProductController.php`**

```php
// TRƯỚC
$this->groupcolumnArray = [
    'lv1' => 'id_kiotviet_lv1',
    'lv2' => 'id_kiotviet_lv2',
    'lv3' => 'id_kiotviet_lv3',
];
$this->validRequest = ['code_kiotviet' => 'required|max:50', ...];

// SAU
$this->groupcolumnArray = ['category' => 'category_id'];
$this->validRequest = ['code' => 'required|max:50', ...];
```

### 3.9. Webhook Controller — không thay đổi cấu trúc

`KiotWebHookController.php` giữ nguyên cấu trúc nhưng:
- Tên routes endpoint thay đổi (cập nhật trong `routes/api.php`)
- Event name `pricebookdetail.update` → `price_book_entry.update`

---

## IV. Danh sách file cần chỉnh sửa (checklist)

### 4.1. Config & Environment

- [ ] Tạo `config/tsportal.php` — cấu hình base URL, client credentials, tenant
- [ ] Cập nhật `.env` — thêm TSPORTAL_* keys
- [ ] Cập nhật `config/kiotviet.php` → `config/tsportal.php` (hoặc đổi tên)

### 4.2. API Client Layer (app/Api/KiotViet/)

- [ ] `KiotGeneral.php` — đổi token endpoint, header `X-Tenant`
- [ ] `KiotProduct.php` — đổi base URL, params (`offset`, `page_size`, `modified_after`, `include_inventory`)
- [ ] `KiotProductCategory.php` — đổi params (`hierarchical`, `include_removed_ids`)
- [ ] `KiotPriceBook.php` — đổi base URL, field names
- [ ] `KiotPriceBookManages.php` — đổi base URL
- [ ] `KiotWebHook.php` — đổi base URL, payload fields (`event_type`, `url`, `is_active`)

### 4.3. Webhook Validation (app/Rules/Webhook/)

- [ ] `KiotIncomingWebhookValidation.php` — đổi tất cả field names sang snake_case, thêm `event_time`, `event_id`; đổi event name `pricebookdetail.update` → `price_book_entry.update`

### 4.4. Webhook Event Services (app/Services/Webhook/)

- [ ] `EventUpdate/KiotVietStockUpdateService.php` — đổi field mapping
- [ ] `EventUpdate/KiotVietBranchUpdateService.php` — đổi field mapping
- [ ] `EventUpdate/KiotVietPriceBookDetailUpdateService.php` — đổi field mapping
- [ ] `EventUpdate/KiotVietProductUpdateService.php` — đổi field mapping
- [ ] `EventUpdate/KiotVietCategoryUpdateService.php` — đổi field mapping
- [ ] `EventUpdate/KiotVietPriceBookUpdateService.php` — đổi field mapping
- [ ] `EventWebHookSContainerService.php` — đổi event name method `priceBookDetailUpdateService` → `priceBookEntryUpdateService`

### 4.5. Sync Services (app/Services/KiotViet/)

- [ ] `KiotVietSyncProductService.php` — đổi toàn bộ field mapping; thay `id_kiotviet_*` bằng `external_id` + `external_id_mappings`
- [ ] `KiotVietSyncCategoryService.php` — gộp 3 cấp (lv1/2/3) → 1 bảng phẳng với `parent_id`
- [ ] `KiotVietgetPriceBookService.php` — đổi field mapping
- [ ] `KiotVietStockService.php` — đổi field mapping
- [ ] `KiotVietWebHookService.php` — đổi event names

### 4.6. Models (app/Models/)

- [ ] `ProductModel.php` — đổi relationship FKs, thêm `category()` relation
- [ ] `ProductInventoryModel.php` — đổi FK `id_kiotviet_product` → `product_id`
- [ ] `ProductPriceModel.php` → đổi thành `ProductPriceBookEntryModel.php`
- [ ] `ProductLv1Model.php`, `ProductLv2Model.php`, `ProductLv3Model.php` → gộp thành `ProductCategoryModel.php`
- [ ] `StoreModel.php` → cân nhắc đổi thành `BranchModel.php`

### 4.7. Database Migrations

- [ ] Migration đổi tên columns trên `products`
- [ ] Migration đổi tên/gộp bảng `product_lv1s/2s/3s` → `product_categories`
- [ ] Migration đổi tên `product_prices` → `product_price_book_entries`
- [ ] Migration đổi tên columns `product_inventories`
- [ ] Migration đổi tên `stores` → `branches`
- [ ] Migration thêm `sync_states` table (thay `options`)
- [ ] Migration thêm `external_id_mappings` table
- [ ] Migration thêm `api_clients`, `api_tokens` tables (nếu Tuyết Sơn cũng tự làm OAuth2 client)

### 4.8. Admin Controllers

- [ ] `AdminProductController.php` — đổi `id_kiotviet_lv1/2/3` → `category_id`
- [ ] `AdminProductLv1/2/3Controller.php` → gộp thành `AdminCategoryController.php`
- [ ] `AdminPriceBookOrderController.php` — đổi field names

### 4.9. Routes

- [ ] `routes/api.php` — cập nhật webhook route names theo event mới

---

## V. Thứ tự triển khai (ưu tiên không làm gián đoạn)

| Bước | Công việc | Rủi ro |
|---|---|---|
| **1** | Tạo config/tsportal.php, thêm .env keys | Thấp |
| **2** | Tạo database migrations (chạy trên staging trước) | Cao — backup DB |
| **3** | Cập nhật API Client classes | Thấp (chưa deploy) |
| **4** | Cập nhật Webhook validation + event services | Trung bình — test kỹ |
| **5** | Cập nhật Sync services | Cao — test full sync |
| **6** | Cập nhật Models | Trung bình |
| **7** | Cập nhật Admin controllers | Thấp |
| **8** | Chạy sync lại toàn bộ từ TS Portal | Cao — cần TS Portal live |
| **9** | Re-register webhooks với TS Portal | Trung bình |
