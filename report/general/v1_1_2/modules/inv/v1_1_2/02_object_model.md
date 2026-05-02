# MODULE INV — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. BIỂU ĐỒ QUAN HỆ

```
inv_product_categories ◄── inv_products ──► inv_units_of_measure
                               │
                    ┌──────────┼──────────────┐
                    │          │              │
         inv_product_variants  │   inv_product_unit_conversions
                               │
                    inv_warehouse_inventory
                    (product_id × warehouse_id)
                         │              │
              inv_stock_receipts    inv_stock_issues
              inv_stock_receipt_lines  inv_stock_issue_lines
                                        
              inv_stock_transfers
              inv_stock_transfer_lines

              inv_price_lists ──► inv_price_list_items ──► inv_products
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### Product (inv_products)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| code | VARCHAR(50) | Mã sản phẩm, unique per branch |
| product_type | TINYINT | 1=Hàng hóa, 2=Dịch vụ, 3=Nguyên liệu |
| base_unit_id | CHAR(36) | Đơn vị tính cơ bản |
| min_stock_qty | DECIMAL(18,4) | Tồn kho tối thiểu (cảnh báo) |
| track_inventory | TINYINT(1) | Có theo dõi tồn kho không |

### WarehouseInventory (inv_warehouse_inventory)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| product_id | CHAR(36) | FK → inv_products |
| warehouse_id | CHAR(36) | FK → inv_warehouses |
| quantity_on_hand | DECIMAL(18,4) | Tồn kho thực tế |
| quantity_reserved | DECIMAL(18,4) | Đã đặt chỗ (SO confirmed) |
| average_cost_price | DECIMAL(18,4) | Giá bình quân gia quyền |

**Tồn kho khả dụng** = `quantity_on_hand - quantity_reserved`

### StockReceipt (inv_stock_receipts)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| source_type | TINYINT | 1=Mua hàng, 2=Hoàn bán, 3=Điều chỉnh, 4=Chuyển kho, 5=Hoàn VC |
| source_id | CHAR(36) | ID chứng từ nguồn |
| receipt_type | TINYINT | 1=Nhập mua, 2=Hoàn bán, 3=Điều chỉnh tăng, 4=Chuyển kho đến, 5=Hoàn VC |
| status | TINYINT | 1=Nháp, 2=Đã duyệt, 3=Đã nhập kho, 4=Hủy |

### StockIssue (inv_stock_issues)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| source_type | TINYINT | 1=Bán hàng, 2=Trả mua, 3=Điều chỉnh, 4=Chuyển kho |
| status | TINYINT | 1=Nháp, 2=Đã duyệt, 3=Đã xuất kho, 4=Hủy |

---

## III. LUỒNG TRẠNG THÁI

### Phiếu nhập kho

```
Nháp (1) → Đã duyệt (2) → Đã nhập kho (3)
                   └─────────────────────→ Hủy (4)
```

Khi chuyển sang **Đã nhập kho**:
- `quantity_on_hand += line.quantity`
- Tính lại `average_cost_price`
- Phát sự kiện `STOCK_RECEIPT_CONFIRMED` → ACC journal

### Phiếu xuất kho

```
Nháp (1) → Đã duyệt (2) → Đã xuất kho (3)
                   └─────────────────────→ Hủy (4)
```

Khi chuyển sang **Đã xuất kho**:
- Kiểm tra `quantity_on_hand - quantity_reserved >= requested` (FOR UPDATE)
- `quantity_on_hand -= line.quantity`
- Snapshot `cost_price = average_cost_price` vào line
- Phát sự kiện `STOCK_ISSUE_CONFIRMED` → ACC journal

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| PUR | `inv_stock_receipts.source_id` → `pur_purchase_invoices.id` |
| SAL | `inv_stock_issues.source_id` → `sal_sales_invoices.id` |
| SAL | `sal_sales_returns.stock_receipt_id` → `inv_stock_receipts.id` |
| PUR | `pur_purchase_returns.stock_issue_id` → `inv_stock_issues.id` |
| SHP | `shp_return_shipments.stock_receipt_id` → `inv_stock_receipts.id` |
| ACC | Nhận sự kiện STOCK_RECEIPT/ISSUE_CONFIRMED → journal Dr/Cr 156 |
