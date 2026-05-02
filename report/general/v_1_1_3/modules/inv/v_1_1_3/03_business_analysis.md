# MODULE INV — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. PHÂN TÍCH NGHIỆP VỤ CHÍNH

### 1.1 Mô hình tính giá bình quân gia quyền

```
Mỗi khi nhập kho:
  new_avg = (old_qty * old_avg + batch_qty * batch_price) / (old_qty + batch_qty)

Ví dụ:
  Lần 1: nhập 100 sp × 10,000đ → avg = 10,000đ
  Lần 2: nhập 50 sp × 12,000đ → avg = (100×10,000 + 50×12,000) / 150 = 10,666đ
  Xuất 60 sp → cost = 60 × 10,666đ = 640,000đ
```

### 1.2 Kiểm soát đồng thời (Concurrency)

```
Vấn đề: 2 nhân viên cùng xuất 80 sp khi chỉ có 100 sp trong kho

Giải pháp SELECT FOR UPDATE:
  BEGIN TRANSACTION
  SELECT quantity_on_hand, quantity_reserved
  FROM inv_warehouse_inventory
  WHERE product_id=:pid AND warehouse_id=:wid
  FOR UPDATE  ← Lock row

  available = quantity_on_hand - quantity_reserved
  IF available < requested:
    RAISE InsufficientStock
  
  UPDATE quantity_on_hand -= requested
  COMMIT
```

### 1.3 Các nguồn phiếu nhập/xuất

| Loại | Nguồn | Ghi chú |
|------|-------|---------|
| Nhập mua | `pur_purchase_invoices` | Tự động qua bus event |
| Nhập hoàn bán | `sal_sales_returns` | Tự động qua bus event |
| Nhập điều chỉnh | Thủ công | Người dùng nhập |
| Nhập chuyển kho đến | `inv_stock_transfers` | Cùng lúc có xuất kho nguồn |
| Nhập hoàn VC | `shp_return_shipments` | Qua bus event SHIPMENT_RETURNED |
| Xuất bán | `sal_sales_invoices` | Tự động qua bus event |
| Xuất trả mua | `pur_purchase_returns` | Tự động qua bus event |
| Xuất điều chỉnh | Thủ công | |
| Xuất chuyển kho | `inv_stock_transfers` | |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-INV-01: Nhập kho từ sự kiện mua hàng

```
Trigger: bus_event_queue {PURCHASE_INVOICE_POSTED, invoice_id}

Handler INV:
  1. Kiểm tra idempotency:
     IF EXISTS(SELECT 1 FROM inv_stock_receipts WHERE source_type=1 AND source_id=:id)
     THEN RETURN
  2. INSERT inv_stock_receipts (source_type=1, source_id=invoice_id)
  3. INSERT inv_stock_receipt_lines (product_id, qty, unit_price)
  4. BEGIN TRANSACTION
     FOR EACH line:
       SELECT * FROM inv_warehouse_inventory WHERE ... FOR UPDATE
       IF NOT EXISTS: INSERT (qty=0, avg=0)
       new_avg = recalculate(old_qty, old_avg, line.qty, line.unit_price)
       UPDATE quantity_on_hand += line.qty
       UPDATE average_cost_price = new_avg
  5. INSERT bus_event_queue {STOCK_RECEIPT_CONFIRMED, receipt_id}
  6. COMMIT
```

### UC-INV-02: Chuyển kho nội bộ

```
Steps:
  1. INSERT inv_stock_transfers (from_warehouse_id, to_warehouse_id)
  2. INSERT inv_stock_transfer_lines
  3. Xác nhận chuyển (confirm):
     a. Kiểm tra tồn kho nguồn FOR UPDATE
     b. UPDATE inv_warehouse_inventory (kho nguồn): qty -= line.qty
     c. UPDATE inv_warehouse_inventory (kho đích): qty += line.qty, avg = from.avg
     d. inv_stock_transfers.status = 3 (Hoàn thành)
  4. [ACC] Journal: không có hạch toán (chuyển kho nội bộ)
```

### UC-INV-03: Cảnh báo tồn kho thấp

```
Định kỳ hàng giờ:
  SELECT p.*, wi.quantity_on_hand, wi.minimum_qty
  FROM inv_warehouse_inventory wi
  JOIN inv_products p ON p.id = wi.product_id
  WHERE wi.quantity_on_hand < p.min_stock_qty
    AND p.track_inventory = 1
  → INSERT notifications hoặc gửi email
```

---

## III. KIỂM TRA TỒN KHO ↔ KẾ TOÁN

```sql
-- Giá trị tồn kho vs TK 156
SELECT
  w.branch_id,
  SUM(wi.quantity_on_hand * wi.average_cost_price) AS inventory_value,
  gl.closing_debit - gl.closing_credit AS gl_balance_156,
  SUM(wi.quantity_on_hand * wi.average_cost_price)
    - (gl.closing_debit - gl.closing_credit) AS diff
FROM inv_warehouse_inventory wi
JOIN inv_warehouses w ON w.id = wi.warehouse_id
JOIN acc_general_ledger gl ON
  gl.branch_id = w.branch_id AND gl.account_number = '156'
  AND gl.fiscal_year = YEAR(NOW()) AND gl.fiscal_period = MONTH(NOW())
GROUP BY w.branch_id
HAVING ABS(diff) > 1000;
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Tồn kho âm do race condition | 🔴 | SELECT FOR UPDATE + CHECK constraint |
| Giá bình quân sai do nhập/xuất đồng thời | 🔴 | Lock row khi update |
| Nhập kho 2 lần cùng 1 chứng từ | 🔴 | Idempotency check source_type+source_id |
| Chênh lệch kho vs GL tích lũy theo thời gian | 🟡 | Batch reconciliation hàng tháng |
