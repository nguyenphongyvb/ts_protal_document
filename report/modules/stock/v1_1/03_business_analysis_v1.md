# MODULE KHO HÀNG — PHÂN TÍCH NGHIỆP VỤ & RÀNG BUỘC
**Module:** Inventory (Kho hàng)  
**Phiên bản:** v1.1  
**Ngày lập:** 19/04/2026  

---

## MỤC LỤC

1. [Bảng phân tích nghiệp vụ](#1-bảng-phân-tích-nghiệp-vụ)
2. [Ràng buộc toàn vẹn dữ liệu](#2-ràng-buộc-toàn-vẹn-dữ-liệu)
3. [Logic tính toán](#3-logic-tính-toán)
4. [Xử lý đồng thời (Concurrency)](#4-xử-lý-đồng-thời-concurrency)
5. [Tích hợp kế toán](#5-tích-hợp-kế-toán)
6. [Quy tắc giá & bảng giá](#6-quy-tắc-giá--bảng-giá)
7. [Luồng nghiệp vụ đặc biệt](#7-luồng-nghiệp-vụ-đặc-biệt)

---

## 1. BẢNG PHÂN TÍCH NGHIỆP VỤ

### 1.1 Nghiệp vụ cốt lõi

| Nghiệp vụ | Mô tả | Điều kiện tiên quyết | Hậu điều kiện | Bảng DB liên quan |
|---|---|---|---|---|
| **Nhập kho** | Tăng tồn kho | Phiếu nhập ở trạng thái Nháp | on_hand tăng, avg_cost cập nhật, bút toán tạo | stock_receipts, warehouse_inventory, journal_vouchers |
| **Xuất kho** | Giảm tồn kho | available ≥ quantity xuất | on_hand giảm, giá vốn ghi nhận, bút toán tạo | stock_issues, warehouse_inventory, journal_vouchers |
| **Chuyển kho** | Điều chuyển hàng | Kho nguồn đủ hàng | Kho nguồn giảm, kho đích tăng (cùng avg_cost) | stock_transfers, warehouse_inventory |
| **Đặt giữ hàng** | Giữ tồn cho đơn hàng | Đơn hàng xác nhận | reserved tăng, available giảm | warehouse_inventory |
| **Kiểm kê** | Đối chiếu tồn thực tế | Không có phiếu kiểm kê chưa đóng cùng kho | Phiếu điều chỉnh tạo, tồn kho cập nhật | stock_adjustments, warehouse_inventory |
| **Tạo sản phẩm** | Thêm hàng hóa mới | Mã unique, đơn vị cơ bản có | SKU con tạo tự động | products, product_variants, product_unit_conversions |

### 1.2 Nguồn phát sinh phiếu nhập kho

| Nguồn | Loại (receipt_type) | Người tạo | Phê duyệt |
|---|:---:|---|---|
| Mua hàng (purchase_invoice xác nhận) | 1 | Hệ thống tự động | Thủ kho xác nhận |
| Trả hàng bán (sales_return xác nhận) | 2 | Hệ thống tự động | Thủ kho xác nhận |
| Chuyển kho đến | 3 | Hệ thống tự động | Thủ kho xác nhận |
| Điều chỉnh tăng (kiểm kê) | 4 | Thủ kho | Quản lý duyệt |

### 1.3 Nguồn phát sinh phiếu xuất kho

| Nguồn | Loại (issue_type) | Người tạo | Phê duyệt |
|---|:---:|---|---|
| Bán hàng (sales_invoice xác nhận) | 1 | Hệ thống tự động | Thủ kho xác nhận |
| Trả hàng mua (purchase_return xác nhận) | 2 | Hệ thống tự động | Thủ kho xác nhận |
| Chuyển kho đi | 3 | Hệ thống tự động | Thủ kho xác nhận |
| Điều chỉnh giảm (kiểm kê) | 4 | Thủ kho | Quản lý duyệt |
| Xuất hủy | 5 | Thủ kho | Quản lý duyệt |

---

## 2. RÀNG BUỘC TOÀN VẸN DỮ LIỆU

### 2.1 Ràng buộc tầng DB (CONSTRAINT)

```sql
-- Tồn kho không âm
ALTER TABLE warehouse_inventory
  ADD CONSTRAINT chk_quantity_non_negative 
  CHECK (quantity_on_hand >= 0);

ALTER TABLE warehouse_inventory
  ADD CONSTRAINT chk_reserved_non_negative 
  CHECK (reserved >= 0);

ALTER TABLE warehouse_inventory
  ADD CONSTRAINT chk_reserved_lte_on_hand 
  CHECK (reserved <= quantity_on_hand);

-- Conversion rate phải dương
ALTER TABLE product_unit_conversions
  ADD CONSTRAINT chk_conversion_rate_positive 
  CHECK (conversion_rate > 0);

-- Giá không âm
ALTER TABLE products
  ADD CONSTRAINT chk_prices_non_negative 
  CHECK (default_purchase_price >= 0 AND retail_price >= 0 AND wholesale_price >= 0);

-- Số lượng dòng phiếu phải dương
ALTER TABLE stock_receipt_lines
  ADD CONSTRAINT chk_receipt_qty_positive 
  CHECK (quantity > 0);

ALTER TABLE stock_issue_lines
  ADD CONSTRAINT chk_issue_qty_positive 
  CHECK (quantity > 0);

-- Unit price không âm
ALTER TABLE stock_receipt_lines
  ADD CONSTRAINT chk_receipt_price_non_negative 
  CHECK (unit_price >= 0);
```

### 2.2 Ràng buộc nghiệp vụ (Business Rules)

| # | Ràng buộc | Cấp kiểm tra | Thông báo lỗi |
|---|---|---|---|
| BR-01 | Mã sản phẩm phải unique toàn hệ thống | DB UNIQUE + App | "Mã sản phẩm đã tồn tại" |
| BR-02 | Không xóa sản phẩm đã có giao dịch | App service | "Sản phẩm đã có phát sinh, chỉ được ẩn" |
| BR-03 | available ≥ quantity khi xuất | App service (SELECT FOR UPDATE) | "Không đủ hàng trong kho" |
| BR-04 | Phiếu đã xác nhận không sửa | App service | "Phiếu đã xác nhận, không thể sửa" |
| BR-05 | Kho nguồn ≠ kho đích khi chuyển kho | DB CHECK + App | "Kho nguồn và kho đích phải khác nhau" |
| BR-06 | Số hiệu phiếu unique theo loại + chi nhánh + năm | DB UNIQUE + App | "Số phiếu đã tồn tại" |
| BR-07 | Đơn vị cơ bản không đổi khi đã có tồn kho | App service | "Không thể đổi đơn vị khi đã có tồn kho" |
| BR-08 | Tổng Nợ = Tổng Có trong bút toán | App service kế toán | "Bút toán mất cân đối" |
| BR-09 | Không được có 2 phiếu kiểm kê chưa đóng cùng kho | App service | "Đang có kiểm kê chưa hoàn thành" |
| BR-10 | SKU con phải thuộc về đúng master | App service | "SKU không thuộc sản phẩm này" |

---

## 3. LOGIC TÍNH TOÁN

### 3.1 Giá vốn bình quân gia quyền (Weighted Average Cost)

**Áp dụng:** Sau mỗi lần nhập kho, tính lại `average_cost_price` trên `warehouse_inventory`.

**Công thức:**

```
new_avg_cost = (current_qty × current_avg_cost + received_qty × received_unit_price)
               ─────────────────────────────────────────────────────────────────────
                                  (current_qty + received_qty)
```

**Ví dụ:**

| Lần | Số lượng | Đơn giá | Tồn tích lũy | Giá vốn BQ |
|---|---|---|---|---|
| Nhập 1 | 100 | 50,000 | 100 | 50,000 |
| Nhập 2 | 50 | 60,000 | 150 | (100×50k + 50×60k) / 150 = **53,333** |
| Nhập 3 | 30 | 45,000 | 180 | (150×53,333 + 30×45k) / 180 = **52,500** |

**Khi xuất kho:** Giá vốn xuất = `average_cost_price` tại thời điểm xuất (snapshot không thay đổi theo FIFO).

**Code pseudocode:**
```
function recalcAverageCost(productId, warehouseId, unitId, receivedQty, receivedPrice):
    LOCK warehouse_inventory WHERE product_id=productId AND warehouse_id=warehouseId
    currentQty  = inventory.quantity_on_hand
    currentCost = inventory.average_cost_price
    
    if (currentQty + receivedQty) = 0:
        newCost = receivedPrice
    else:
        newCost = (currentQty × currentCost + receivedQty × receivedPrice)
                  / (currentQty + receivedQty)
    
    UPDATE warehouse_inventory SET average_cost_price = newCost
```

### 3.2 Tính giá trị tồn kho

```
inventory_value = quantity_on_hand × average_cost_price
```

Dùng cho báo cáo "Giá trị tồn kho" và bảng CĐKT (TK 156).

### 3.3 Tính Available (Số lượng có thể bán)

```
available = quantity_on_hand - reserved
```

- **quantity_on_hand:** Số lượng vật lý thực tế trong kho
- **reserved:** Đã cam kết cho đơn hàng đã xác nhận nhưng chưa xuất kho
- **available:** Số lượng có thể nhận thêm đơn hàng mới

### 3.4 Cập nhật Reserved khi Sales Order

```
-- Khi xác nhận Sales Order:
UPDATE warehouse_inventory
SET reserved = reserved + ordered_qty
WHERE product_id = ? AND warehouse_id = ? AND unit_id = ?

-- Khi xuất kho cho Sales Invoice:
UPDATE warehouse_inventory
SET quantity_on_hand = quantity_on_hand - issued_qty,
    reserved         = reserved - reserved_qty
WHERE product_id = ? AND warehouse_id = ?

-- Khi hủy Sales Order:
UPDATE warehouse_inventory
SET reserved = reserved - ordered_qty
WHERE product_id = ? AND warehouse_id = ?
```

### 3.5 Quy đổi đơn vị tính

```
-- Quy về đơn vị cơ bản:
base_quantity = input_quantity × conversion_rate

-- Ví dụ: nhập 5 Thùng, 1 Thùng = 24 Cái
base_quantity = 5 × 24 = 120 Cái
```

> **Lưu ý:** `warehouse_inventory` lưu `unit_id` riêng. Với đơn vị khác đơn vị cơ bản, tạo bản ghi riêng trong `warehouse_inventory` với đúng `unit_id` đó.

### 3.6 Tính tổng tiền phiếu

```
-- Phiếu nhập:
line.amount = line.quantity × line.unit_price
receipt.total_amount = SUM(line.amount)

-- Phiếu xuất:
line.sale_amount          = line.quantity × line.sale_price
line.cost_of_goods_amount = line.quantity × line.cost_price
issue.total_amount        = SUM(line.sale_amount)

-- Giá vốn xuất kho (lấy từ warehouse_inventory tại thời điểm xuất):
line.cost_price = inventory.average_cost_price (snapshot)
```

### 3.7 Công thức cảnh báo tồn kho

```
Dưới mức tối thiểu : quantity_on_hand < min_quantity  → màu ĐỎ
Gần mức tối thiểu  : quantity_on_hand < min_quantity × 1.2 → màu VÀNG
Trên mức tối đa    : quantity_on_hand > max_quantity  → màu CAM
Bình thường        : otherwise → màu XANH
```

### 3.8 Tính chênh lệch kiểm kê

```
for each line in adjustment:
    difference = actual_quantity - system_quantity
    
    if difference > 0:
        create stock_receipt (type=4, qty=difference, cost_price=avg_cost)
    elif difference < 0:
        create stock_issue  (type=4, qty=abs(difference), cost_price=avg_cost)
    -- difference = 0: bỏ qua
```

---

## 4. XỬ LÝ ĐỒNG THỜI (CONCURRENCY)

### 4.1 Vấn đề Race Condition

**Tình huống:** Cùng lúc có 2 đơn hàng bán cho cùng 1 sản phẩm tại cùng 1 kho:

```
T1: Đơn A đọc on_hand=10, available=10, cần 8 → OK
T2: Đơn B đọc on_hand=10, available=10, cần 7 → OK
T1: Xuất 8 → on_hand=2
T2: Xuất 7 → on_hand=-5  ← VẤN ĐỀ!
```

### 4.2 Giải pháp: Optimistic + Pessimistic Locking

**Tầng 1: Reserved Mechanism (Optimistic)**

Khi xác nhận Sales Order → tăng `reserved` trước:
```
T1: reserved += 8 → reserved=8,  available=10-8=2
T2: reserved += 7 → available=2-7=-5 ← CHẶN ngay tại đây
```

**Tầng 2: SELECT FOR UPDATE (Pessimistic) khi xuất kho**

```sql
-- Trong transaction xác nhận phiếu xuất:
BEGIN;
SELECT quantity_on_hand, reserved, average_cost_price
  FROM warehouse_inventory
 WHERE product_id = ? AND warehouse_id = ? AND unit_id = ?
   FOR UPDATE;  -- Row-level lock

-- Kiểm tra lại availability
IF (quantity_on_hand - reserved) < required_qty THEN
    ROLLBACK;
    THROW 'Không đủ hàng';
END IF;

UPDATE warehouse_inventory
   SET quantity_on_hand = quantity_on_hand - required_qty,
       reserved         = GREATEST(0, reserved - reserved_qty)
 WHERE product_id = ? AND warehouse_id = ?;
COMMIT;
```

**Tầng 3: DB CHECK CONSTRAINT (Safety net)**

```sql
CHECK (quantity_on_hand >= 0)
```

Chặn ở tầng DB nếu cả 2 tầng trên bị bypass.

### 4.3 Chiến lược xử lý lỗi đồng thời

| Tình huống | Hành động |
|---|---|
| Sales Order: available < qty | Hiển thị cảnh báo, hỏi người dùng có tiếp tục không |
| Xuất kho: on_hand âm (DB reject) | ROLLBACK, thông báo "Tồn kho đã thay đổi, vui lòng kiểm tra lại" |
| Deadlock | Retry tự động tối đa 3 lần với delay exponential backoff |
| Timeout transaction | ROLLBACK, log error, thông báo người dùng |

### 4.4 Index hỗ trợ concurrency

```sql
-- Index quan trọng nhất để lock đúng row:
UNIQUE KEY uk_product_warehouse (product_id, warehouse_id, unit_id, variant_id)

-- Index hỗ trợ query nhanh:
INDEX idx_product   (product_id)
INDEX idx_warehouse (warehouse_id)
INDEX idx_updated_at (updated_at)  -- Cho webhook delta sync
```

---

## 5. TÍCH HỢP KẾ TOÁN

### 5.1 Bảng ánh xạ nghiệp vụ kho → Tài khoản

| Event Code | Mô tả nghiệp vụ | Nợ | Có |
|---|---|:---:|:---:|
| `STOCK_RECEIPT_PURCHASE` | Nhập kho từ mua hàng | 156 | 331 |
| `STOCK_RECEIPT_RETURN` | Nhập kho từ trả hàng bán | 156 | 131 |
| `STOCK_RECEIPT_ADJUSTMENT` | Điều chỉnh tăng (kiểm kê) | 156 | 711 |
| `STOCK_ISSUE_SALE_COGS` | Xuất kho bán hàng (giá vốn) | 632 | 156 |
| `STOCK_ISSUE_RETURN` | Xuất kho trả nhà cung cấp | 331 | 156 |
| `STOCK_ISSUE_ADJUSTMENT` | Điều chỉnh giảm (kiểm kê) | 811 | 156 |
| `STOCK_ISSUE_DISPOSAL` | Xuất hủy hàng hỏng | 811 | 156 |
| `STOCK_TRANSFER` | Chuyển kho nội bộ | 156(B) | 156(A) |

> Bảng trên được seed vào `accounting_event_mappings`.

### 5.2 Luồng sinh bút toán

```
StockDocumentService.confirmReceipt(id)
    │
    ├── [DB Transaction]
    │     ├── UPDATE warehouse_inventory
    │     ├── UPDATE stock_receipts.status = 2
    │     └── COMMIT
    │
    └── AccountingBridgeService.postStockReceipt(receiptId)
          │
          ├── Đọc event_code từ receipt_type
          ├── Lấy account_debit, account_credit từ accounting_event_mappings
          ├── INSERT journal_vouchers (source_document_id = receipt.id)
          └── INSERT journal_entries (debit_amount, credit_amount)
```

### 5.3 Đảo bút toán khi hủy

Khi hủy phiếu đã xác nhận:
1. Tạo journal_voucher mới với `document_type = 'REVERSAL'`
2. Swap Nợ/Có của bút toán gốc
3. Reference `source_document_id` trỏ về voucher gốc
4. Cập nhật warehouse_inventory ngược lại

### 5.4 Kiểm tra tài khoản kế toán

Trước khi tạo phiếu nhập/xuất, kiểm tra:
- `products.inventory_account` tồn tại trong `accounting_accounts` và `is_detail_account = 1`
- Nếu không tồn tại: cảnh báo và dùng TK mặc định (156)

---

## 6. QUY TẮC GIÁ & BẢNG GIÁ

### 6.1 Thứ tự ưu tiên áp dụng giá

Khi tạo hóa đơn, hệ thống tìm giá theo thứ tự ưu tiên giảm dần:

```
1. Giá trong bảng giá khách hàng cụ thể (nếu có)
2. Giá trong bảng giá mặc định của chi nhánh (xét date range + min_quantity)
3. Giá bán lẻ trong products.retail_price
```

### 6.2 Cảnh báo giá bán < giá vốn

```
IF invoice_line.unit_price < inventory.average_cost_price THEN
    Hiển thị cảnh báo: "Giá bán thấp hơn giá vốn, bạn có chắc chắn không?"
    [Không chặn, chỉ cảnh báo]
```

### 6.3 Bảng giá API vs Bảng giá nội bộ

| | price_lists | price_books |
|---|---|---|
| Mục đích | Nội bộ ERP, áp dụng khi bán hàng | Đơn giản cho API/website |
| Cấu trúc | date range, min_quantity | Flat price per product |
| Ai dùng | Sales invoice | Hệ thống bên ngoài qua API |
| Đồng bộ | Không | Webhook price_book.update |

---

## 7. LUỒNG NGHIỆP VỤ ĐẶC BIỆT

### 7.1 Hủy hóa đơn bán hàng sau khi đã xuất kho

```
Yêu cầu hủy sales_invoice (đã ở status=2)
        │
        ▼
Kiểm tra: Hóa đơn đã thu tiền một phần?
        │
        ├── Có → Yêu cầu hủy thanh toán trước
        ▼
Tạo stock_receipt (type=2, trả hàng bán) với cùng danh sách sản phẩm
        │
        ▼
Xác nhận stock_receipt → cập nhật on_hand tăng lại
        │
        ▼
Đảo bút toán doanh thu + giá vốn
        │
        ▼
Cập nhật sales_invoice.status = 5 (Hủy)
        │
        ▼
Giảm reserved (nếu có)
```

### 7.2 Sản phẩm hết tồn kho — Cho phép đặt hàng không?

Có 2 chính sách:
- **Strict mode** (mặc định): `available < qty → Chặn`, không cho đặt đơn
- **Allow negative** mode: Cho phép tồn âm (backorder), cần config per-product

Config: `products.allow_backorder TINYINT(1) DEFAULT 0`

### 7.3 Nhập kho với nhiều đơn vị tính

Khi nhập 1 phiếu có nhiều dòng với nhiều đơn vị:
```
Dòng 1: Sản phẩm A, đơn vị "Hộp", qty=10, đơn giá=120,000
Dòng 2: Sản phẩm A, đơn vị "Cái",  qty=5,  đơn giá=10,000

→ Cập nhật warehouse_inventory:
   row (product=A, unit=Hộp): on_hand += 10, recalc avg_cost
   row (product=A, unit=Cái):  on_hand += 5,  recalc avg_cost
```

### 7.4 Chuyển kho liên chi nhánh

Hiện tại scope v1.1: chuyển kho trong cùng 1 chi nhánh.

Nếu cần chuyển liên chi nhánh (future):
- Bên nguồn: xuất kho + tạo phiếu vận chuyển (transit)
- Bên đích: xác nhận nhận hàng + nhập kho
- Cần bảng `inter_branch_transfers` riêng

### 7.5 Serial Number & Lô hàng

Khi `products.track_serial_number = 1`:
- Mỗi dòng nhập kho phải có `serial_number` duy nhất trong kho
- Khi xuất: chọn đúng `serial_number` để xuất
- Không được xuất 2 lần cùng 1 serial

Khi `products.track_lot_number = 1`:
- Mỗi dòng nhập kho phải có `lot_number` và `expiry_date`
- Khi xuất: ưu tiên FEFO (First Expired First Out)
- Cảnh báo hàng sắp hết hạn: `expiry_date < today + 30 days`
