# Tuyết Sơn Migration Report v1 — Lấy dữ liệu từ KiotViet vào TS Portal

> **Mục đích:** Mô tả đầy đủ quy trình lấy toàn bộ dữ liệu từ KiotViet thông qua Public API và nhập vào cơ sở dữ liệu TS Portal (theo thiết kế database_report_v2.md).

---

## I. Tổng quan

### 1.1. Bối cảnh

Hiện tại Tuyết Sơn lưu toàn bộ dữ liệu kinh doanh trên KiotViet (sản phẩm, danh mục, bảng giá, tồn kho, chi nhánh). Khi chuyển sang TS Portal làm hệ thống chủ, cần:
1. Lấy toàn bộ dữ liệu từ KiotViet API về
2. Chuyển đổi từ schema KiotViet sang schema TS Portal
3. Import vào TS Portal database

### 1.2. Phạm vi dữ liệu cần lấy

| Đối tượng | KiotViet API | TS Portal Table |
|---|---|---|
| Chi nhánh | `GET /branches` *(nếu có)* hoặc từ inventory | `branches` |
| Danh mục sản phẩm | `GET /categories?hierachicalData=true` | `product_categories` |
| Bảng giá | `GET /pricebooks` | `price_books` |
| Sản phẩm | `GET /products?includeInventory=true&includePricebook=true` | `products` |
| Đơn vị tính | Trong data sản phẩm (`units[]`) | `units_of_measure` + `product_unit_conversions` |
| Thuộc tính sản phẩm | Trong data sản phẩm (`attributes[]`) | `product_attributes` + `product_attribute_values` |
| Tồn kho | Trong data sản phẩm (`inventories[]`) | `warehouse_inventory` |
| Giá theo bảng giá | Trong data sản phẩm (`priceBooks[]`) | `product_price_book_entries` |
| Ảnh sản phẩm | Trong data sản phẩm (`images[]`) | *(field `image_url` trong products)* |

**Không lấy từ KiotViet:**
- Phiếu bán hàng / hóa đơn → nhập từ MISA ERP hoặc nhập tay
- Đơn mua hàng → nhập từ MISA ERP
- Bút toán kế toán → nhập từ MISA ERP

### 1.3. Thứ tự import (phụ thuộc FK)

```
1. branches          (không phụ thuộc)
2. product_categories (không phụ thuộc, self-reference parent_id)
3. price_books       (không phụ thuộc)
4. units_of_measure  (không phụ thuộc)
5. products          (phụ thuộc: product_categories)
6. product_unit_conversions  (phụ thuộc: products, units_of_measure)
7. product_attributes        (phụ thuộc: products)
8. warehouse_inventory       (phụ thuộc: products, branches)
9. product_price_book_entries (phụ thuộc: products, price_books)
10. external_id_mappings      (phụ thuộc: tất cả)
```

---

## II. Chi tiết API KiotViet cần dùng

### 2.1. Lấy danh sách chi nhánh

Chi nhánh (branch) trong KiotViet không có endpoint riêng trong Public API — nhưng thông tin branch xuất hiện trong inventory response của sản phẩm (`inventories[].branchId`, `inventories[].branchName`).

**Cách xử lý:** Trong quá trình sync sản phẩm, collect tất cả `{branchId, branchName}` unique → tạo `branches` records.

**Bổ sung:** Dùng webhook `branch.update` đã đăng ký để lấy thêm thông tin (`Address`, `ContactNumber`).

### 2.2. Lấy danh mục

```http
GET https://public.kiotapi.com/categories?hierachicalData=true
Authorization: Bearer {token}
Retailer: {retailer}
```

**Response structure:**
```json
{
  "total": 50,
  "timestamp": "2024-01-15T10:30:00",
  "data": [
    {
      "categoryId": 101,
      "categoryName": "Điện tử",
      "hasChild": true,
      "children": [
        {
          "categoryId": 201,
          "categoryName": "Điện thoại",
          "parentId": 101,
          "hasChild": false,
          "children": []
        }
      ]
    }
  ]
}
```

**Xử lý:** Flatten cây phân cấp → insert vào `product_categories` với `parent_id`, `level`. Lưu mapping `categoryId` → UUID vào `external_id_mappings`.

### 2.3. Lấy bảng giá

```http
GET https://public.kiotapi.com/pricebooks
Authorization: Bearer {token}
Retailer: {retailer}
```

**Response:**
```json
{
  "data": [
    { "id": 2, "name": "Giá lẻ" },
    { "id": 3, "name": "Giá buôn" }
  ]
}
```

**Lưu ý:** PriceBook ID `1000000` là bảng giá gốc (base price). Lưu vào `price_books` với `name = "Giá gốc"`.

### 2.4. Lấy sản phẩm (quan trọng nhất)

```http
GET https://public.kiotapi.com/products
    ?currentItem=0
    &pageSize=100
    &includeInventory=true
    &includePricebook=true
Authorization: Bearer {token}
Retailer: {retailer}
```

**Response item đầy đủ:**
```json
{
  "id": 5001,
  "code": "SP001",
  "name": "Điện thoại ABC",
  "fullName": "Điện thoại ABC 128GB",
  "categoryId": 201,
  "categoryName": "Điện thoại",
  "basePrice": 5000000,
  "description": "Mô tả",
  "isActive": true,
  "images": [{ "url": "https://..." }],
  "unit": "Cái",
  "attributes": [
    { "attributeName": "Màu sắc", "attributeValue": "Đen" }
  ],
  "units": [
    {
      "id": 9001,
      "unitName": "Hộp",
      "conversionValue": 10,
      "price": 48000000,
      "isBaseUnit": false
    }
  ],
  "inventories": [
    {
      "branchId": 11354,
      "branchName": "Chi nhánh HN",
      "cost": 4200000,
      "onHand": 50,
      "reserved": 5,
      "actualReserved": 3,
      "minQuantity": 2,
      "maxQuantity": 200
    }
  ],
  "priceBooks": [
    { "priceBookId": 2, "priceBookName": "Giá lẻ", "price": 5200000 },
    { "priceBookId": 1000000, "priceBookName": "Giá gốc", "price": 5000000 }
  ]
}
```

---

## III. Mapping dữ liệu KiotViet → TS Portal

### 3.1. branches

| KiotViet | TS Portal `branches` |
|---|---|
| `inventories[].branchId` | `external_id` (lưu vào external_id_mappings) |
| `inventories[].branchName` | `name` |
| *(từ webhook branch.update)* `Address` | `address` |
| *(từ webhook branch.update)* `ContactNumber` | `phone` |
| *(generate)* | `id` UUID |
| *(default)* `1` | `is_active` |

### 3.2. product_categories

**Flatten cây phân cấp:**

| KiotViet | TS Portal `product_categories` |
|---|---|
| `categoryId` | `external_id` + `external_id_mappings` |
| `categoryName` | `name` |
| `parentId` (null nếu cấp 1) | `parent_id` (UUID của parent) |
| Cấp trong cây | `level` (1, 2, 3) |
| *(generate)* | `id` UUID |
| `1` | `is_active` |

**Logic xử lý:**
1. Insert tất cả cấp 1 trước (parent_id = NULL)
2. Insert cấp 2 (tra UUID của parent từ external_id_mappings)
3. Insert cấp 3

### 3.3. price_books

| KiotViet | TS Portal `price_books` |
|---|---|
| `id` (ví dụ: 2, 3) | `external_id` + `external_id_mappings` |
| `name` | `name` |
| *(special: id=1000000)* | `name = "Giá gốc"` |
| *(generate)* | `id` UUID |
| `1` | `is_active` |

### 3.4. products

| KiotViet | TS Portal `products` |
|---|---|
| `id` | `external_id` trong `external_id_mappings` |
| `code` | `product_code` |
| `name` | `product_name` |
| `fullName` | `full_name` |
| `categoryId` | `category_id` (UUID tra từ external_id_mappings) |
| `basePrice` | `base_price` |
| `description` | `description` |
| `isActive` | `is_active` |
| `images[0].url` | `image_url` |
| `unit` | `unit_id` (tra UUID từ units_of_measure) |
| *(generate)* | `id` UUID |
| *(default)* `barcode` | `barcode` (nếu có field riêng) |

### 3.5. units_of_measure

| KiotViet | TS Portal `units_of_measure` |
|---|---|
| `unit` (base unit name) | `name` |
| `units[].unitName` (sub units) | `name` |
| *(generate)* | `id` UUID |

**Logic:** Collect tất cả unique unit names từ tất cả sản phẩm → tạo `units_of_measure`. Lưu mapping `unitName` → UUID.

### 3.6. product_unit_conversions

| KiotViet | TS Portal `product_unit_conversions` |
|---|---|
| product `id` (sản phẩm gốc) | `master_product_id` (UUID) |
| `units[].id` (sản phẩm đơn vị) | `unit_product_id` (UUID, hoặc tạo mới) |
| `units[].unitName` | `unit_id` (tra từ units_of_measure) |
| `units[].conversionValue` | `conversion_value` |
| *(generate)* | `id` UUID |

### 3.7. product_attributes

| KiotViet | TS Portal `product_attributes` + `product_attribute_values` |
|---|---|
| `attributes[].attributeName` | `product_attributes.name` |
| `attributes[].attributeValue` | `product_attribute_values.value` |
| product UUID | `product_id` FK |

### 3.8. warehouse_inventory

| KiotViet | TS Portal `warehouse_inventory` |
|---|---|
| `inventories[].branchId` | `branch_id` (UUID tra từ external_id_mappings) |
| product UUID | `product_id` |
| `inventories[].cost` | `cost` |
| `inventories[].onHand` | `quantity_on_hand` |
| `inventories[].reserved` | `reserved` |
| `inventories[].actualReserved` | `actual_reserved` |
| `inventories[].minQuantity` | `min_quantity` |
| `inventories[].maxQuantity` | `max_quantity` |

### 3.9. product_price_book_entries

| KiotViet | TS Portal `product_price_book_entries` |
|---|---|
| `priceBooks[].priceBookId` | `price_book_id` (UUID tra từ external_id_mappings) |
| product UUID | `product_id` |
| `priceBooks[].price` | `price` |

---

## IV. Kế hoạch thực hiện — Step by Step

### Step 1: Chuẩn bị môi trường

```
1. Backup database TS Portal (nếu đã có dữ liệu)
2. Chạy migrations để tạo đủ bảng mới
   - price_books, product_unit_conversions
   - external_id_mappings, sync_states
   - Thêm các columns mới (barcode, slug, deleted_at, external_id...)
3. Tạo api_clients record trong TS Portal cho KiotViet sync
4. Chuẩn bị KiotViet credentials (client_id, client_secret, retailer)
```

### Step 2: Sync Chi nhánh (từ webhook data hoặc inventory)

```php
// Không có API riêng → lấy từ inventory khi sync sản phẩm
// Hoặc gọi KiotWebHookManagementController để trigger branch.update
// Kết quả: bảng branches có ít nhất MAIN_BRANCH_ID = 11354
```

### Step 3: Sync Danh mục

```php
$kiotCategory = new KiotProductCategory();
$result = $kiotCategory->getAllItems(0, 100);   // hierachicalData=true

// Flatten và insert theo thứ tự cấp 1 → 2 → 3
foreach ($result['data'] as $lv1) {
    $uuid1 = Uuid::uuid4();
    DB::table('product_categories')->insert([
        'id' => $uuid1,
        'name' => $lv1['categoryName'],
        'parent_id' => null,
        'level' => 1,
        'is_active' => 1,
        'created_at' => now(),
    ]);
    DB::table('external_id_mappings')->insert([
        'entity_type' => 'product_category',
        'internal_id' => $uuid1,
        'external_system' => 'kiotviet',
        'external_id' => $lv1['categoryId'],
        'synced_at' => now(),
    ]);
    // Lặp tương tự cho children lv2, lv3
}

// Lưu timestamp
DB::table('sync_states')->updateOrInsert(
    ['entity_type' => 'product_categories'],
    ['last_modified_from' => $result['timestamp']]
);
```

### Step 4: Sync Bảng giá

```php
$kiotPricebook = new KiotPriceBookManages();
$result = json_decode($kiotPricebook->getListPriceBook());

// Thêm bảng giá gốc
$defaultUuid = Uuid::uuid4();
DB::table('price_books')->insert(['id' => $defaultUuid, 'name' => 'Giá gốc', ...]);
DB::table('external_id_mappings')->insert([
    'entity_type' => 'price_book',
    'internal_id' => $defaultUuid,
    'external_system' => 'kiotviet',
    'external_id' => '1000000',  // KiotViet base price ID
]);

foreach ($result->data as $pb) {
    $uuid = Uuid::uuid4();
    DB::table('price_books')->insert(['id' => $uuid, 'name' => $pb->name, ...]);
    DB::table('external_id_mappings')->insert([
        'entity_type' => 'price_book',
        'internal_id' => $uuid,
        'external_system' => 'kiotviet',
        'external_id' => $pb->id,
    ]);
}
```

### Step 5: Sync Sản phẩm (phân trang)

```php
$kiotProduct = new KiotProduct();
$currentItem = 0;
$pageSize = 100;

do {
    $result = $kiotProduct->getItems($currentItem, $pageSize);
    // params: includeInventory=true, includePricebook=true
    
    foreach ($result['data'] as $item) {
        DB::transaction(function() use ($item) {
            // 5a. Tạo product record
            $productUuid = Uuid::uuid4();
            $categoryUuid = resolveExternalId('product_category', 'kiotviet', $item['categoryId']);
            
            DB::table('products')->insert([
                'id' => $productUuid,
                'product_code' => $item['code'],
                'product_name' => $item['name'],
                'full_name' => $item['fullName'] ?? $item['name'],
                'category_id' => $categoryUuid,
                'base_price' => $item['basePrice'],
                'description' => $item['description'] ?? null,
                'is_active' => $item['isActive'] ? 1 : 0,
                'image_url' => $item['images'][0]['url'] ?? null,
                'sync_status' => 'synced',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // 5b. External ID mapping
            DB::table('external_id_mappings')->insert([
                'entity_type' => 'product',
                'internal_id' => $productUuid,
                'external_system' => 'kiotviet',
                'external_id' => $item['id'],
                'synced_at' => now(),
            ]);
            
            // 5c. Units of measure
            $baseUnitUuid = resolveOrCreateUnit($item['unit']);
            if (!empty($item['units'])) {
                foreach ($item['units'] as $unit) {
                    $unitUuid = resolveOrCreateUnit($unit['unitName']);
                    // Tạo product_unit_conversions
                    DB::table('product_unit_conversions')->insert([
                        'id' => Uuid::uuid4(),
                        'master_product_id' => $productUuid,
                        'unit_id' => $unitUuid,
                        'conversion_value' => $unit['conversionValue'],
                    ]);
                }
            }
            
            // 5d. Attributes
            foreach ($item['attributes'] ?? [] as $attr) {
                $attrUuid = resolveOrCreateAttribute($productUuid, $attr['attributeName']);
                DB::table('product_attribute_values')->insert([
                    'id' => Uuid::uuid4(),
                    'attribute_id' => $attrUuid,
                    'value' => $attr['attributeValue'],
                ]);
            }
            
            // 5e. Inventory per branch
            foreach ($item['inventories'] ?? [] as $inv) {
                $branchUuid = resolveOrCreateBranch($inv['branchId'], $inv['branchName']);
                DB::table('warehouse_inventory')->insert([
                    'id' => Uuid::uuid4(),
                    'product_id' => $productUuid,
                    'branch_id' => $branchUuid,
                    'cost' => $inv['cost'],
                    'quantity_on_hand' => $inv['onHand'],
                    'reserved' => $inv['reserved'] ?? 0,
                    'actual_reserved' => $inv['actualReserved'] ?? 0,
                    'min_quantity' => $inv['minQuantity'] ?? 0,
                    'max_quantity' => $inv['maxQuantity'] ?? 0,
                ]);
            }
            
            // 5f. Price book entries
            foreach ($item['priceBooks'] ?? [] as $pb) {
                $priceBookUuid = resolveExternalId('price_book', 'kiotviet', $pb['priceBookId']);
                if ($priceBookUuid) {
                    DB::table('product_price_book_entries')->insert([
                        'id' => Uuid::uuid4(),
                        'product_id' => $productUuid,
                        'price_book_id' => $priceBookUuid,
                        'price' => $pb['price'],
                    ]);
                }
            }
        });
    }
    
    $currentItem += $pageSize;
    
} while ($currentItem < $result['total']);

// Lưu timestamp
DB::table('sync_states')->updateOrInsert(
    ['entity_type' => 'products'],
    ['last_modified_from' => $result['timestamp']]
);
```

### Step 6: Xác minh dữ liệu

```sql
-- Kiểm tra số lượng
SELECT COUNT(*) FROM products;              -- phải = KiotViet total
SELECT COUNT(*) FROM product_categories;   -- phải = KiotViet total categories
SELECT COUNT(*) FROM warehouse_inventory;  -- phải = products × branches có hàng
SELECT COUNT(*) FROM product_price_book_entries; -- phải = products × pricebooks
SELECT COUNT(*) FROM external_id_mappings; -- phải cover tất cả entities

-- Kiểm tra orphan records
SELECT COUNT(*) FROM products WHERE category_id NOT IN (SELECT id FROM product_categories);
SELECT COUNT(*) FROM warehouse_inventory WHERE product_id NOT IN (SELECT id FROM products);
SELECT COUNT(*) FROM warehouse_inventory WHERE branch_id NOT IN (SELECT id FROM branches);
```

---

## V. Helper Functions cần implement

```php
// Tìm UUID từ external ID
function resolveExternalId($entityType, $system, $externalId): ?string {
    return DB::table('external_id_mappings')
        ->where('entity_type', $entityType)
        ->where('external_system', $system)
        ->where('external_id', $externalId)
        ->value('internal_id');
}

// Tạo hoặc tìm unit of measure
function resolveOrCreateUnit($unitName): string {
    $existing = DB::table('units_of_measure')->where('name', $unitName)->value('id');
    if ($existing) return $existing;
    
    $uuid = Uuid::uuid4()->toString();
    DB::table('units_of_measure')->insert(['id' => $uuid, 'name' => $unitName, 'created_at' => now()]);
    return $uuid;
}

// Tạo hoặc tìm branch từ KiotViet ID
function resolveOrCreateBranch($kiotBranchId, $branchName): string {
    $existing = resolveExternalId('branch', 'kiotviet', $kiotBranchId);
    if ($existing) return $existing;
    
    $uuid = Uuid::uuid4()->toString();
    DB::table('branches')->insert(['id' => $uuid, 'name' => $branchName, 'is_active' => 1]);
    DB::table('external_id_mappings')->insert([
        'entity_type' => 'branch',
        'internal_id' => $uuid,
        'external_system' => 'kiotviet',
        'external_id' => $kiotBranchId,
        'synced_at' => now(),
    ]);
    return $uuid;
}
```

---

## VI. Xử lý dữ liệu đặc biệt

### 6.1. Sản phẩm có đơn vị tính phức hợp

KiotViet dùng mô hình "master product" + "unit products":
- Sản phẩm gốc: `id = 5001`, `unit = "Hộp"`
- Đơn vị nhỏ hơn: `id = 9001`, `unit = "Cái"`, `conversionValue = 10` (1 Hộp = 10 Cái)

**Xử lý trong TS Portal:**
- Tạo 1 `products` record cho sản phẩm gốc
- Tạo `product_unit_conversions` với `conversion_value = 10`
- Tồn kho và giá của đơn vị nhỏ tính theo công thức:
  - `cost_unit = cost_master / conversion_value`
  - `on_hand_unit = on_hand_master × conversion_value`

### 6.2. PriceBook ID = 1000000 (base price)

KiotViet dùng ID đặc biệt `1000000` cho giá gốc, không xuất hiện trong `GET /pricebooks`.
- Tạo `price_books` record với `name = "Giá gốc"`, `external_id = 1000000`
- Giá gốc cũng lưu trong `products.base_price`

### 6.3. Category không có `parentId` (KiotViet lv1)

Khi dùng `hierachicalData=true`, category cấp 1 không có field `parentId`. Khi dùng `lastModifiedFrom` (flat list), cấp 1 cũng không có `parentId`.
- Kiểm tra: nếu `parentId` không tồn tại trong data → `level = 1`, `parent_id = NULL`

### 6.4. Sản phẩm hết hàng / ngừng bán

- `isActive = false` → `products.is_active = 0`
- `onHand = 0` → ghi nhận `warehouse_inventory.quantity_on_hand = 0`, không xóa record
- `update_kiotviet = "outofdate"` → `sync_status = "removed"`

---

## VII. Tạo Laravel Artisan Command để chạy migration

```
php artisan make:command ImportKiotVietData

Cấu trúc command:
php artisan kiotviet:import --type=all
php artisan kiotviet:import --type=categories
php artisan kiotviet:import --type=pricebooks
php artisan kiotviet:import --type=products
php artisan kiotviet:import --type=products --batch=0    (từ vị trí nào)
php artisan kiotviet:import --type=verify               (kiểm tra counts)
```

### 7.1. Xử lý lỗi và retry

- Mỗi sản phẩm wrap trong `DB::transaction()` — lỗi 1 sản phẩm không làm hỏng cả batch
- Log sản phẩm lỗi vào file/bảng `import_errors`
- Sau khi hoàn tất, chạy lại command chỉ với sản phẩm lỗi
- Rate limit KiotViet: khoảng 200-500 req/phút → thêm `sleep(0.5)` giữa các page

### 7.2. Thời gian ước tính

| Đối tượng | Số lượng ước tính | Thời gian |
|---|---|---|
| Danh mục | ~100-200 | < 1 phút |
| Bảng giá | ~5-10 | < 1 phút |
| Sản phẩm | ~1.000-5.000 | 10-50 phút |
| Tổng | — | ~1 giờ |

---

## VIII. Checklist hoàn tất migration

- [ ] Backup database TS Portal trước khi chạy
- [ ] Chạy migrations mới (price_books, external_id_mappings, sync_states, ...)
- [ ] Cấu hình KiotViet credentials trong .env
- [ ] Chạy `php artisan kiotviet:import --type=categories`
- [ ] Kiểm tra `product_categories` count khớp với KiotViet
- [ ] Chạy `php artisan kiotviet:import --type=pricebooks`
- [ ] Chạy `php artisan kiotviet:import --type=products`
- [ ] Kiểm tra `products` count, `warehouse_inventory` count
- [ ] Kiểm tra orphan records (queries ở Section IV)
- [ ] Kiểm tra sản phẩm mẫu: truy vấn 5 sản phẩm bất kỳ, so sánh với KiotViet
- [ ] Chạy lại import cho các sản phẩm lỗi
- [ ] Cập nhật `sync_states` timestamps
- [ ] Đăng ký webhooks với TS Portal (sau khi TS Portal API sẵn sàng)
