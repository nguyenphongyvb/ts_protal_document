# MODULE INV — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:** Thêm `inv_product_images`; liên kết `sys_file_storage_config`

---

## I. BIỂU ĐỒ QUAN HỆ

```
inv_product_categories ◄── inv_products ──► inv_units_of_measure
                               │
              ┌────────────────┼──────────────────────┐
              │                │                      │
  inv_product_variants  inv_product_images      inv_product_unit_conversions
                         (image_url, storage_type,
                          is_primary, sort_order)
                               │
              sys_file_storage_config (storage API config — module SYS)

inv_warehouse_inventory (product_id × warehouse_id)
      │                  │
inv_stock_receipts    inv_stock_issues
inv_stock_receipt_lines  inv_stock_issue_lines

inv_stock_transfers ──► inv_stock_transfer_lines
inv_outsourcing_orders ──► inv_outsourcing_order_inputs
                       ──► inv_outsourcing_order_outputs

inv_price_lists ──► inv_price_list_items ──► inv_products
  (target_type: general|customer_group|employee_group|branch)
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### Product (inv_products)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| code | VARCHAR(50) | Mã sản phẩm |
| name | VARCHAR(255) | Tên sản phẩm |
| product_type | TINYINT | 1=Hàng hóa, 2=Dịch vụ, 3=Nguyên liệu |
| base_unit_id | CHAR(36) | Đơn vị tính cơ bản |
| retail_price | DECIMAL(18,4) | Giá bán lẻ mặc định |
| min_stock_qty | DECIMAL(18,4) | Tồn kho tối thiểu |
| track_inventory | TINYINT(1) | Có theo dõi tồn kho |

### ProductImage (inv_product_images) — *MỚI v1.1.5*

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| product_id | CHAR(36) | FK → inv_products.id |
| image_url | VARCHAR(1000) | URL public của ảnh trên storage |
| storage_type | ENUM('internal','external') | Loại storage đã dùng để upload |
| is_primary | TINYINT(1) | 1=Ảnh chính (tối đa 1 per sản phẩm) |
| sort_order | INT | Thứ tự hiển thị |

**Ràng buộc:** Mỗi sản phẩm có tối đa 1 bản ghi `is_primary=1`.

### WarehouseInventory (inv_warehouse_inventory)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| product_id + warehouse_id | PK | |
| quantity_on_hand | DECIMAL(18,4) | Tồn kho thực tế |
| quantity_reserved | DECIMAL(18,4) | Đã đặt chỗ |
| average_cost_price | DECIMAL(18,4) | Giá bình quân |

**Tồn kho khả dụng** = `quantity_on_hand - quantity_reserved`

### StockReceipt (inv_stock_receipts)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| receipt_type | TINYINT | 1=Mua, 2=Hoàn bán, 3=Điều chỉnh, 4=Chuyển kho, 5=Hoàn VC, 6=Gia công, 7=Đảo |
| status | TINYINT | 1=Nháp, 2=Đã xác nhận, 3=Đã đảo |
| cancellation_status | ENUM | none/reversed |
| reversal_of_id | CHAR(36) NULL | FK → phiếu gốc bị đảo |

### StockIssue (inv_stock_issues)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| issue_type | TINYINT | 1=Bán, 2=Trả mua, 3=Chuyển kho, 4=Điều chỉnh, 5=Xuất dùng, 6=Gia công, 7=Đảo |
| status | TINYINT | 1=Nháp, 2=Đã xác nhận, 3=Đã đảo |
| cancellation_status | ENUM | none/reversed |
| reversal_of_id | CHAR(36) NULL | FK → phiếu gốc bị đảo |

### PriceList (inv_price_lists)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| target_type | ENUM | general / customer_group / employee_group / branch |
| target_id | CHAR(36) NULL | group_id hoặc branch_id (NULL khi general) |
| effective_from / effective_to | DATE | Thời gian hiệu lực |

---

## III. LUỒNG TRẠNG THÁI

### Phiếu nhập kho
```
Nháp (1) → Đã xác nhận (2)
                    │
              [reversal] → Đã đảo (3)
```
Khi xác nhận: `qty += line.quantity`, tính lại `average_cost_price`, EMIT STOCK_RECEIPT_CONFIRMED

### Phiếu xuất kho
```
Nháp (1) → Đã xác nhận (2)
                    │
              [reversal] → Đã đảo (3)
```
Khi xác nhận: `qty -= line.quantity`, snapshot `cost_price`, EMIT STOCK_ISSUE_CONFIRMED

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SYS | `inv_warehouses.branch_id` → `sys_branches.id`; `sys_file_storage_config` (storage config cho ảnh) |
| PUR | `inv_stock_receipts.source_id` → `pur_purchase_invoices.id` |
| SAL | `inv_stock_issues.source_id` → `sal_sales_invoices.id` |
| SAL | `sal_sales_returns.stock_receipt_id` → `inv_stock_receipts.id` |
| PUR | `pur_purchase_returns.stock_issue_id` → `inv_stock_issues.id` |
| SHP | `shp_return_shipments.stock_receipt_id` → `inv_stock_receipts.id` |
| ACC | STOCK_RECEIPT/ISSUE_CONFIRMED → journal Dr/Cr 156 |
