# MODULE INV — ĐẶC TẢ CHỨC NĂNG (Kho hàng)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. TỔNG QUAN

Module INV quản lý danh mục sản phẩm, kho hàng, tồn kho thực tế và toàn bộ nghiệp vụ nhập–xuất–chuyển kho. Tồn kho được tính theo phương pháp **bình quân gia quyền liên hoàn (weighted average)**.

---

## II. DANH SÁCH CHỨC NĂNG

### 2.1 Danh mục sản phẩm

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-P-01 | Quản lý danh mục | CRUD `inv_product_categories` |
| INV-P-02 | Quản lý sản phẩm | CRUD `inv_products` |
| INV-P-03 | Quản lý đơn vị tính | CRUD `inv_units_of_measure` + hệ số quy đổi |
| INV-P-04 | Quản lý biến thể | Màu sắc/kích cỡ trong `inv_product_variants` |
| INV-P-05 | Nhập hàng loạt | Import Excel danh sách sản phẩm |
| INV-P-06 | Quản lý bảng giá | CRUD `inv_price_lists` + `inv_price_list_items` |

### 2.2 Quản lý kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-W-01 | Quản lý kho | CRUD `inv_warehouses` |
| INV-W-02 | Xem tồn kho | Tồn kho theo kho / sản phẩm / thời điểm |
| INV-W-03 | Cảnh báo tồn kho | Sản phẩm dưới mức tối thiểu (`min_stock_qty`) |

### 2.3 Nhập kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-R-01 | Tạo phiếu nhập | `inv_stock_receipts` + `inv_stock_receipt_lines` |
| INV-R-02 | Duyệt phiếu nhập | Chuyển status=Chờ → Đã duyệt |
| INV-R-03 | Xác nhận nhập kho | Cập nhật `inv_warehouse_inventory`, tính giá bình quân |
| INV-R-04 | Hủy phiếu nhập | Chỉ khi chưa xác nhận |

### 2.4 Xuất kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-I-01 | Tạo phiếu xuất | `inv_stock_issues` + `inv_stock_issue_lines` |
| INV-I-02 | Duyệt phiếu xuất | Kiểm tra tồn kho đủ trước khi duyệt |
| INV-I-03 | Xác nhận xuất kho | Trừ tồn kho, ghi giá vốn |
| INV-I-04 | Hủy phiếu xuất | Hoàn trả tồn kho nếu đã xác nhận |

### 2.5 Chuyển kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-T-01 | Tạo phiếu chuyển | `inv_stock_transfers` + `inv_stock_transfer_lines` |
| INV-T-02 | Xác nhận chuyển | Trừ kho nguồn + cộng kho đích |
| INV-T-03 | Hủy phiếu chuyển | Hoàn kho nguồn nếu chưa xác nhận kho đích |

### 2.6 Báo cáo kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-RPT-01 | Tồn kho đầu kỳ/cuối kỳ | Số lượng + giá trị |
| INV-RPT-02 | Thẻ kho | Lịch sử nhập/xuất theo sản phẩm |
| INV-RPT-03 | Báo cáo chuyển kho | Thống kê chuyển kho trong kỳ |

---

## III. QUY TẮC NGHIỆP VỤ

### 3.1 Tính giá bình quân

```
Khi nhập kho:
  new_avg = (old_qty * old_avg + new_qty * new_price) / (old_qty + new_qty)
  inv_warehouse_inventory.average_cost_price = new_avg

Khi xuất kho:
  cost_price = average_cost_price tại thời điểm xuất (snapshot vào stock_issue_lines)
```

### 3.2 Kiểm soát tồn kho âm

```
Trước khi xuất kho:
  SELECT quantity_on_hand - quantity_reserved
  FROM inv_warehouse_inventory
  WHERE product_id = :pid AND warehouse_id = :wid
  FOR UPDATE  -- Khóa row để tránh race condition

  IF available < requested THEN RAISE error
```

### 3.3 Nguồn phiếu nhập/xuất

| source_type | Mô tả | Nguồn |
|-------------|-------|-------|
| 1 | Mua hàng | `pur_purchase_invoices` |
| 2 | Hoàn bán hàng | `sal_sales_returns` |
| 3 | Điều chỉnh | Thủ công |
| 4 | Chuyển kho | `inv_stock_transfers` |
| 5 | Hoàn vận chuyển | `shp_return_shipments` |

### 3.4 Tích hợp kế toán

```
Nhập kho → bus_event_queue (STOCK_RECEIPT_CONFIRMED)
  → ACC: Dr 156, Cr 331/111 (tùy phương thức thanh toán)

Xuất kho → bus_event_queue (STOCK_ISSUE_CONFIRMED)
  → ACC: Dr 632, Cr 156
```

---

## IV. PHÂN QUYỀN MODULE INV

| Action | Permission code |
|--------|----------------|
| Xem sản phẩm | `inv.product.view` |
| CRUD sản phẩm | `inv.product.create/update/delete` |
| Xem tồn kho | `inv.inventory.view` |
| Nhập kho | `inv.stock_receipt.create/approve` |
| Xuất kho | `inv.stock_issue.create/approve` |
| Chuyển kho | `inv.stock_transfer.create/approve` |
| Xuất báo cáo | `inv.report.export` |
