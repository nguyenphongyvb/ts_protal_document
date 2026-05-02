# MODULE KHO HÀNG — MÔ HÌNH ĐỐI TƯỢNG
**Module:** Inventory (Kho hàng)  
**Phiên bản:** v1.1  
**Ngày lập:** 19/04/2026  

---

## MỤC LỤC

1. [Sơ đồ lớp đối tượng tổng quan](#1-sơ-đồ-lớp-đối-tượng-tổng-quan)
2. [Mô tả chi tiết từng đối tượng](#2-mô-tả-chi-tiết-từng-đối-tượng)
3. [Quan hệ giữa các đối tượng](#3-quan-hệ-giữa-các-đối-tượng)
4. [Các Service (Domain Service)](#4-các-service-domain-service)
5. [Sơ đồ tuần tự chính](#5-sơ-đồ-tuần-tự-chính)

---

## 1. SƠ ĐỒ LỚP ĐỐI TƯỢNG TỔNG QUAN

```
┌─────────────────────────────────────────────────────────────────┐
│                         DANH MỤC                                 │
├──────────────────┬──────────────────┬───────────────────────────┤
│  ProductCategory │  ProductAttribute │    UnitOfMeasure           │
│  ─────────────── │  ─────────────── │    ──────────────          │
│  + id            │  + id            │    + id                    │
│  + code          │  + name          │    + name                  │
│  + name          │  + description   │    + description           │
│  + parent_id     │  ─────────────── │    + is_active             │
│  + level         │  + getValues()   │    ──────────────          │
│  + is_active     │                  │    + getProducts()         │
│  ─────────────── │  ┌───────────────┤                            │
│  + getChildren() │  │AttributeValue │                            │
│  + getProducts() │  │─────────────  │                            │
│                  │  │+ id           │                            │
│                  │  │+ attribute_id │                            │
│                  │  │+ value        │                            │
└──────────────────┴──┴───────────────┴────────────────────────────┘

┌───────────────────────────────────────────────────────────────────┐
│                         SẢN PHẨM                                  │
├──────────────────────┬───────────────────────┬────────────────────┤
│  Product (Master/SKU)│  ProductVariant        │  ProductImage      │
│  ─────────────────── │  ──────────────────── │  ─────────────     │
│  + id                │  + id                  │  + id              │
│  + code              │  + product_id          │  + product_id      │
│  + name              │  + sku                 │  + unit_id (null=  │
│  + product_type      │  + attribute_combos[]  │    master)         │
│  + category_id       │  + sale_price          │  + url             │
│  + base_unit_id      │  + is_active           │  + is_default      │
│  + master_product_id │  ──────────────────── │  + sort_order      │
│  + has_variants      │  + getInventory()      │                    │
│  + track_serial      │                        │                    │
│  + track_lot         │                        │                    │
│  + inventory_account │                        │                    │
│  + cost_of_goods_acc │                        │                    │
│  + revenue_account   │                        │                    │
│  ─────────────────── │                        │                    │
│  + isMaster()        │                        │                    │
│  + getSkus()         │                        │                    │
│  + getVariants()     │                        │                    │
│  + getUnitConversions│                        │                    │
│  + getInventory()    │                        │                    │
├──────────────────────┴───────────────────────┴────────────────────┤
│  ProductUnitConversion                                             │
│  ─────────────────────                                            │
│  + id                                                             │
│  + product_id                                                     │
│  + unit_id                                                        │
│  + conversion_rate   (1 unit này = N đơn vị cơ bản)              │
│  + sale_price                                                     │
│  + purchase_price                                                 │
│  + is_default                                                     │
└───────────────────────────────────────────────────────────────────┘

┌───────────────────────────────────────────────────────────────────┐
│                           GIÁ                                     │
├──────────────────────────┬────────────────────────────────────────┤
│  PriceList (Nội bộ ERP)  │  PriceBook (API)                       │
│  ──────────────────────  │  ────────────────                      │
│  + id                    │  + id                                  │
│  + code                  │  + name                                │
│  + name                  │  + is_default                          │
│  + start_date            │  + is_active                           │
│  + end_date              │  ────────────────                      │
│  + is_default            │  + getEntries()                        │
│  ──────────────────────  │                                        │
│  + getActivePrice(       │  PriceBookEntry                        │
│      product, unit, qty) │  ────────────────                      │
│                          │  + product_id                          │
│  PriceListItem           │  + price_book_id                       │
│  ──────────────────────  │  + price                               │
│  + price_list_id         │                                        │
│  + product_id            │                                        │
│  + unit_id               │                                        │
│  + sale_price            │                                        │
│  + minimum_quantity      │                                        │
└──────────────────────────┴────────────────────────────────────────┘

┌───────────────────────────────────────────────────────────────────┐
│                            KHO                                    │
├──────────────────────┬────────────────────────────────────────────┤
│  Warehouse           │  WarehouseInventory                        │
│  ─────────────────── │  ───────────────────                       │
│  + id                │  + id                                      │
│  + code              │  + product_id                              │
│  + name              │  + variant_id                              │
│  + branch_id         │  + warehouse_id                            │
│  + inventory_account │  + unit_id                                 │
│  + is_active         │  + quantity_on_hand                        │
│  ─────────────────── │  + reserved                                │
│  + getInventory()    │  + actual_reserved                         │
│  + getTotalValue()   │  + average_cost_price                      │
│                      │  + min_quantity                            │
│                      │  + max_quantity                            │
│                      │  ───────────────────                       │
│                      │  + available()    → on_hand - reserved     │
│                      │  + isBelowMin()                            │
│                      │  + isAboveMax()                            │
│                      │  + lock()         → SELECT FOR UPDATE      │
└──────────────────────┴────────────────────────────────────────────┘

┌───────────────────────────────────────────────────────────────────┐
│                       GIAO DỊCH KHO                               │
├──────────────────────────────────────────────────────────────────┤
│  StockTransaction (Abstract)                                      │
│  ─────────────────────────                                        │
│  + id                                                             │
│  + document_number                                                │
│  + document_date                                                  │
│  + warehouse_id                                                   │
│  + status          (1=Nháp, 2=Xác nhận, 5=Hủy)                  │
│  + branch_id                                                      │
│  + description                                                    │
│  + created_by                                                     │
│  + created_at                                                     │
│  ─────────────────────────                                        │
│  + confirm()       → abstract                                     │
│  + cancel()        → abstract                                     │
│  + postToLedger()  → gọi AccountingService                        │
│  + fireWebhook()   → gọi WebhookService                          │
├──────────────────────────────────────────────────────────────────┤
│  StockReceipt extends StockTransaction                            │
│  ─────────────────────────────────────                           │
│  + receipt_type    (1=Mua, 2=TH bán, 3=Chuyển đến, 4=Điều chỉnh)│
│  + supplier_id                                                    │
│  + source_document_id                                             │
│  + total_amount                                                   │
│  + lines[]         → StockReceiptLine[]                           │
│  ─────────────────────────────────────                           │
│  + confirm()       → tăng quantity_on_hand, tính avg_cost        │
│  + cancel()        → giảm quantity_on_hand, đảo bút toán         │
├──────────────────────────────────────────────────────────────────┤
│  StockIssue extends StockTransaction                              │
│  ────────────────────────────────                                │
│  + issue_type      (1=Bán, 2=TH mua, 3=Chuyển đi, 4=Điều chỉnh)│
│  + customer_id                                                    │
│  + source_document_id                                             │
│  + total_quantity                                                 │
│  + total_amount                                                   │
│  + lines[]         → StockIssueLine[]                             │
│  ────────────────────────────────                                │
│  + confirm()       → kiểm tra available, giảm on_hand            │
│  + cancel()        → tăng quantity_on_hand, đảo bút toán         │
├──────────────────────────────────────────────────────────────────┤
│  StockTransfer extends StockTransaction                           │
│  ────────────────────────────────────                            │
│  + from_warehouse_id                                              │
│  + to_warehouse_id                                                │
│  + lines[]                                                        │
│  ────────────────────────────────────                            │
│  + confirm()       → tạo StockIssue (kho nguồn) +               │
│                       StockReceipt (kho đích) trong 1 transaction│
├──────────────────────────────────────────────────────────────────┤
│  StockAdjustment (Kiểm kê)                                       │
│  ─────────────────────────                                       │
│  + warehouse_id                                                   │
│  + adjustment_date                                                │
│  + status          (1=Đang kiểm, 2=Duyệt, 5=Hủy)                │
│  + lines[]         → StockAdjustmentLine[]                       │
│  ─────────────────────────                                       │
│  + approve()       → tạo receipt/issue cho từng dòng chênh lệch  │
└──────────────────────────────────────────────────────────────────┘
```

---

## 2. MÔ TẢ CHI TIẾT TỪNG ĐỐI TƯỢNG

### 2.1 ProductCategory — Nhóm hàng hóa

**Thuộc tính chính:**

| Thuộc tính | Kiểu | Mô tả |
|---|---|---|
| id | CHAR(36) | UUID |
| code | VARCHAR(20) | Mã nhóm, unique |
| name | VARCHAR(255) | Tên nhóm |
| parent_id | CHAR(36) | FK tự trỏ (cây phân cấp) |
| level | TINYINT | Cấp độ trong cây (1,2,3...) |
| sync_status | VARCHAR(50) | local/synced/removed |
| deleted_at | DATETIME | Soft-delete cho delta sync |

**Phương thức:**
- `getChildren()` → danh sách nhóm con
- `getAncestors()` → breadcrumb path từ gốc
- `getProducts(includeChildren)` → sản phẩm trong nhóm (kể cả nhóm con nếu flag = true)

---

### 2.2 ProductAttribute — Thuộc tính sản phẩm *(Bảng mới)*

**Thuộc tính:**

| Thuộc tính | Kiểu | Mô tả |
|---|---|---|
| id | CHAR(36) | UUID |
| name | VARCHAR(100) | Tên thuộc tính (VD: Màu sắc) |
| sort_order | INT | Thứ tự hiển thị |
| is_active | TINYINT(1) | Trạng thái |

**Liên kết:** 1 → nhiều `ProductAttributeValue`

---

### 2.3 ProductAttributeValue — Giá trị thuộc tính *(Bảng mới)*

| Thuộc tính | Kiểu | Mô tả |
|---|---|---|
| id | CHAR(36) | UUID |
| attribute_id | CHAR(36) | FK → product_attributes |
| value | VARCHAR(100) | Giá trị (VD: Đỏ) |
| sort_order | INT | Thứ tự |

---

### 2.4 UnitOfMeasure — Đơn vị tính

**Thuộc tính:** id, name (unique), description, is_active

**Liên kết:** 1 → nhiều `ProductUnitConversion`

---

### 2.5 Product — Sản phẩm (Master và SKU con)

Bảng `products` đóng vai trò kép:
- **Master product** (`master_product_id = NULL`): định nghĩa hàng hóa chung
- **SKU product** (`master_product_id ≠ NULL`): thực thể cụ thể có thể mua/bán/tồn kho

**Thuộc tính mở rộng quan trọng:**

| Thuộc tính | Mô tả |
|---|---|
| `master_product_id` | NULL = master; UUID = SKU con |
| `base_unit_id` | Đơn vị tính cơ bản (bất biến sau khi có tồn kho) |
| `has_variants` | 1 = sản phẩm có biến thể |
| `track_serial_number` | Theo dõi serial number |
| `track_lot_number` | Theo dõi lô / HSD |
| `inventory_account` | TK hàng tồn kho (mặc định: 156) |
| `slug` | URL-friendly, phục vụ API/website |

**Phương thức domain:**
- `isMaster()` → true nếu `master_product_id == null`
- `getSkus()` → danh sách SKU con theo đơn vị
- `getVariants()` → danh sách variant
- `getAvailableQuantity(warehouse_id)` → `on_hand - reserved`
- `generateSkuCode(unit_code, attr_values[])` → tạo mã SKU chuẩn

---

### 2.6 ProductVariant — Biến thể sản phẩm

Mô hình EAV đơn giản: lưu tối đa 3 cặp (attribute_name, attribute_value).

**Thực tế sử dụng:**
- Tạo từ Cartesian product của các `AttributeValue` được chọn
- Mỗi variant có `sku` (barcode), `sale_price` riêng
- Tồn kho variant: `warehouse_inventory.variant_id`

---

### 2.7 WarehouseInventory — Tồn kho theo kho

**Đây là đối tượng quan trọng nhất cho concurrency control.**

**Thuộc tính:**

| Thuộc tính | Mô tả |
|---|---|
| `quantity_on_hand` | Số lượng vật lý trong kho |
| `reserved` | Đã giữ cho đơn hàng xác nhận (chưa xuất) |
| `actual_reserved` | Đã thực sự giữ vật lý |
| `average_cost_price` | Giá vốn bình quân gia quyền |
| `min_quantity` | Ngưỡng cảnh báo thiếu hàng |
| `max_quantity` | Ngưỡng cảnh báo dư hàng |

**Tính toán:**
- `available = quantity_on_hand - reserved` (số có thể bán thêm)
- `inTransit = reserved - actual_reserved` (đang chờ xuất kho)

**Unique key:** `(product_id, warehouse_id, unit_id, variant_id)`

---

### 2.8 StockReceipt — Phiếu nhập kho

**Trạng thái FSM:**
```
Nháp (1) ──confirm()──► Xác nhận (2)
Nháp (1) ──cancel()───► Hủy (5)
Xác nhận (2) ──cancel()──► [Tạo phiếu đảo ngược mới]
```

**StockReceiptLine:**
- product_id, variant_id, unit_id
- quantity, unit_price, amount
- lot_number, serial_number, expiry_date

---

### 2.9 StockIssue — Phiếu xuất kho

**Trạng thái FSM:** Tương tự StockReceipt

**StockIssueLine** có thêm:
- `cost_price` = average_cost_price tại thời điểm xuất
- `cost_of_goods_amount` = cost_price × quantity
- `sale_price`, `sale_amount`

---

### 2.10 StockTransfer — Phiếu chuyển kho

Kết hợp 1 StockIssue + 1 StockReceipt, thực thi trong 1 transaction DB.

---

### 2.11 StockAdjustment — Phiếu kiểm kê / Điều chỉnh

**StockAdjustmentLine:**

| Thuộc tính | Mô tả |
|---|---|
| product_id | Sản phẩm kiểm kê |
| system_quantity | Số lượng theo hệ thống tại thời điểm tạo phiếu |
| actual_quantity | Số lượng thực tế đếm được |
| difference | actual - system |
| cost_price | Giá vốn để tính bút toán |

---

### 2.12 ProductImage — Ảnh sản phẩm *(Bảng mới)*

| Thuộc tính | Mô tả |
|---|---|
| id | UUID |
| product_id | FK → products (master hoặc SKU) |
| unit_id | NULL = ảnh master; UUID = ảnh riêng cho SKU đơn vị |
| variant_id | NULL = chung; UUID = ảnh riêng cho variant |
| url | Đường dẫn ảnh |
| is_default | Ảnh đại diện |
| sort_order | Thứ tự |

---

## 3. QUAN HỆ GIỮA CÁC ĐỐI TƯỢNG

```
ProductCategory (self-ref: parent_id)
    │ 1..*
    ▼
Product (Master) ──has_variants──► ProductVariant (0..*)
    │ 1..*                               │
    ├──► ProductUnitConversion           │ stored_in
    │       └── UnitOfMeasure            ▼
    │                               WarehouseInventory
    ├──► ProductImage                    │ per
    │       (per unit / variant)         ▼
    │                               Warehouse ──belongs_to──► Branch
    ├──► PriceListItem
    │       └── PriceList
    │
    ├──► PriceBookEntry
    │       └── PriceBook
    │
    └── master_product_id (self-ref)
            ▼
        Product (SKU con)
            │
            ├──► StockReceiptLine ──parent──► StockReceipt
            ├──► StockIssueLine   ──parent──► StockIssue
            └──► StockAdjustmentLine ─parent─► StockAdjustment

StockTransfer ──creates──► StockIssue (kho nguồn)
              └──creates──► StockReceipt (kho đích)

StockReceipt/Issue ──triggers──► journal_vouchers (Kế toán)
                   └──triggers──► webhook_delivery_logs (API)
```

### Multiplicity tóm tắt

| Quan hệ | Cardinality |
|---|---|
| Branch → Warehouse | 1 : N |
| Warehouse → WarehouseInventory | 1 : N |
| Product (Master) → Product (SKU) | 1 : N |
| Product → ProductVariant | 1 : N |
| Product → ProductUnitConversion | 1 : N |
| Product → ProductImage | 1 : N |
| ProductAttribute → ProductAttributeValue | 1 : N |
| WarehouseInventory → Product | N : 1 |
| WarehouseInventory → Warehouse | N : 1 |
| StockReceipt → StockReceiptLine | 1 : N |
| StockIssue → StockIssueLine | 1 : N |
| StockTransfer → StockIssue | 1 : 1 |
| StockTransfer → StockReceipt | 1 : 1 |
| StockAdjustment → StockAdjustmentLine | 1 : N |

---

## 4. CÁC SERVICE (DOMAIN SERVICE)

### 4.1 ProductService

```
ProductService
├── createMaster(data)           → Tạo product master
├── generateSkus(masterId)       → Sinh SKU con từ units × variants
├── updatePrice(productId, ...)  → Cập nhật giá
├── deactivate(productId)        → Ẩn sản phẩm (kiểm tra không có tồn kho)
└── search(filters)              → Tìm kiếm sản phẩm
```

### 4.2 InventoryService

```
InventoryService
├── getAvailable(productId, warehouseId)       → available quantity
├── reserveStock(productId, warehouseId, qty)  → tăng reserved (SELECT FOR UPDATE)
├── releaseReserve(productId, warehouseId, qty)→ giảm reserved
├── decreaseStock(productId, warehouseId, qty, costPrice) → xuất kho
├── increaseStock(productId, warehouseId, qty, unitPrice) → nhập kho
├── recalcAverageCost(productId, warehouseId)  → tính lại avg_cost
└── checkMinMax(warehouseId)                   → danh sách cảnh báo
```

### 4.3 StockDocumentService

```
StockDocumentService
├── createReceipt(type, warehouseId, lines[])  → Tạo phiếu nhập
├── confirmReceipt(receiptId)                  → Xác nhận nhập (transaction)
├── createIssue(type, warehouseId, lines[])    → Tạo phiếu xuất
├── confirmIssue(issueId)                      → Xác nhận xuất (transaction + lock)
├── createTransfer(from, to, lines[])          → Tạo phiếu chuyển
├── confirmTransfer(transferId)                → Xác nhận chuyển (2-leg transaction)
├── startAdjustment(warehouseId)               → Bắt đầu kiểm kê
└── approveAdjustment(adjustmentId)            → Duyệt kiểm kê
```

### 4.4 PricingService

```
PricingService
├── getActivePrice(productId, unitId, qty, date, branchId) → giá tốt nhất
├── updatePriceBook(priceBookId, entries[])                → cập nhật bảng giá API
└── getPriceBookForApi(priceBookId)                        → dữ liệu cho API
```

### 4.5 AccountingBridgeService

```
AccountingBridgeService
├── postStockReceipt(receiptId)    → Nợ 156 / Có 331 hoặc Có 711
├── postStockIssue(issueId)        → Nợ 632 / Có 156
├── postAdjustment(adjustmentId)   → Nợ/Có tuỳ chiều
└── reverseEntry(journalVoucherId) → Đảo bút toán khi hủy
```

---

## 5. SƠ ĐỒ TUẦN TỰ CHÍNH

### 5.1 Xác nhận phiếu xuất kho (có kiểm soát đồng thời)

```
User          StockDocumentService    InventoryService     AccountingBridgeService
 │                    │                      │                        │
 │──confirmIssue(id)──►                      │                        │
 │                    │──BEGIN TRANSACTION───►                        │
 │                    │──getInventory(FOR UPDATE)──►                  │
 │                    │                      │──return lock────────── │
 │                    │──checkAvailable()────►                        │
 │                    │                      │──available ≥ qty?──────│
 │                    │      [Không đủ]       │                        │
 │◄───────────────────│──ROLLBACK, throw Error│                        │
 │                    │      [Đủ hàng]        │                        │
 │                    │──updateInventory()───►│                        │
 │                    │  (on_hand -= qty)     │                        │
 │                    │  (reserved -= res_qty)│                        │
 │                    │──updateIssue(status=2)│                        │
 │                    │──COMMIT───────────────►                        │
 │                    │──postStockIssue()──────────────────────────────►
 │                    │──fireWebhook(stock.update)                     │
 │◄──success──────────│                      │                        │
```

### 5.2 Tạo sản phẩm có biến thể

```
User           ProductService          DB
 │                   │                  │
 │──createMaster(data)►                 │
 │                   │──INSERT products (master)──►
 │                   │◄──master.id─────────────────
 │──addUnits(units[])►                  │
 │                   │──INSERT product_unit_conversions (x N units)──►
 │──addAttributes(attrs[])►             │
 │                   │──generateCartesianProduct(attrs[])
 │                   │──INSERT product_variants (x M combos)──►
 │──generateSkus()───►                  │
 │                   │  for each unit × variant combo:
 │                   │──INSERT products (SKU, master_product_id=master.id)──►
 │◄──success + sku_list─│               │
```
