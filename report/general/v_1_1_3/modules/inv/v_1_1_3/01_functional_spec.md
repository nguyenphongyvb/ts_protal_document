# MODULE INV — ĐẶC TẢ CHỨC NĂNG (Kho hàng)
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** Bảng giá theo nhóm; hủy phiếu đã xác nhận; chính sách tồn kho âm; thêm nguồn xuất dùng/gia công

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Phiếu nhập kho (Stock Receipt)** | Chứng từ ghi nhận hàng hóa nhập vào kho; làm tăng tồn kho |
| **Phiếu xuất kho (Stock Issue)** | Chứng từ ghi nhận hàng hóa xuất ra khỏi kho; làm giảm tồn kho |
| **Phiếu đảo (Reversal Document)** | Chứng từ tạo ra để hủy một phiếu đã xác nhận; cộng ngược số lượng về kho |
| **Tồn kho khả dụng (Available Qty)** | `quantity_on_hand - quantity_reserved` — số lượng thực có thể xuất |
| **Tồn kho đặt trước (Reserved Qty)** | Số lượng đã cam kết cho đơn hàng nhưng chưa xuất kho vật lý |
| **Giá bình quân (Moving Weighted Average)** | Phương pháp định giá hàng tồn kho: giá trung bình gia quyền cập nhật liên tục sau mỗi lần nhập |
| **Bảng giá (Price List)** | Tập hợp giá bán áp dụng cho một đối tượng hoặc nhóm đối tượng |
| **Bảng giá chung (General Price List)** | Bảng giá mặc định áp dụng khi không có bảng giá riêng nào phù hợp |
| **Bảng giá theo nhóm** | Bảng giá áp dụng riêng cho nhóm KH, nhóm NV, hoặc chi nhánh cụ thể |
| **Xuất dùng (Consumption)** | Xuất kho để dùng nội bộ (văn phòng phẩm, tiêu hao vật tư...) — không liên quan doanh thu |
| **Xuất gia công (Outsourcing Issue)** | Xuất nguyên vật liệu để gia công thành sản phẩm khác — không có chi phí phát sinh thêm |
| **Phiếu gia công (Outsourcing Order)** | Chứng từ gom N sản phẩm đầu vào → M sản phẩm đầu ra |
| **Chính sách tồn kho âm** | Quy định có cho phép tồn kho xuống dưới 0 hay không (cấu hình per chi nhánh) |

---

## II. TỔNG QUAN

Module INV quản lý sản phẩm, kho hàng và toàn bộ nghiệp vụ nhập-xuất-chuyển kho theo phương pháp **bình quân gia quyền liên hoàn**. Điểm mới v1.1.2:

1. **Bảng giá theo nhóm**: bảng giá được cấu hình theo nhóm KH / nhóm NV / chi nhánh (tạo trong SYS)
2. **Hủy phiếu đã xác nhận**: cơ chế reversal thay vì hard-cancel để đảm bảo tính toàn vẹn
3. **Chính sách tồn kho âm**: cấu hình per chi nhánh — chặn hoặc cảnh báo
4. **Nguồn xuất mới**: Xuất dùng nội bộ + Xuất gia công (không kèm chi phí)

---

## III. DANH SÁCH CHỨC NĂNG

### 3.1 Danh mục sản phẩm

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-P-01 | Quản lý danh mục | CRUD `inv_product_categories` |
| INV-P-02 | Quản lý sản phẩm | CRUD `inv_products` |
| INV-P-03 | Quản lý đơn vị tính | CRUD + hệ số quy đổi |
| INV-P-04 | Quản lý biến thể | Màu sắc/kích cỡ `inv_product_variants` |
| INV-P-05 | Import hàng loạt | Excel → danh sách sản phẩm |
| INV-P-06-A | Cập nhật ảnh sản phẩm | Chỉ upload/thay ảnh (quyền: `inv.product.update_image`) |
| INV-P-06-B | Cập nhật toàn bộ sản phẩm | Giá, mô tả, danh mục (quyền: `inv.product.update_all`) |

### 3.2 Bảng giá *(cập nhật)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-PL-01 | Tạo bảng giá chung | Bảng giá mặc định toàn hệ thống |
| INV-PL-02 | Tạo bảng giá theo nhóm KH | Gán `target_type=customer_group`, `target_id=group_id` |
| INV-PL-03 | Tạo bảng giá theo nhóm NV | Gán `target_type=employee_group`, dùng cho báo giá nội bộ |
| INV-PL-04 | Tạo bảng giá theo chi nhánh | Gán `target_type=branch`, `target_id=branch_id` |
| INV-PL-05 | Xem giá áp dụng | Tra cứu giá theo KH/NV và sản phẩm |

**Độ ưu tiên bảng giá:** branch > employee_group > customer_group > general

### 3.3 Quản lý kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-W-01 | Quản lý kho | CRUD `inv_warehouses` (gán chi nhánh bắt buộc) |
| INV-W-02 | Xem tồn kho | Tồn kho theo kho / sản phẩm |
| INV-W-03 | Cảnh báo tồn kho | Dưới mức tối thiểu, tồn kho âm |

### 3.4 Nhập kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-R-01 | Tạo phiếu nhập | `inv_stock_receipts` + lines |
| INV-R-02 | Xác nhận nhập kho | Cập nhật tồn + tính giá bình quân |
| INV-R-03 | Hủy phiếu nhập (chưa XN) | Xóa khi còn status = Nháp |
| INV-R-04 | Hủy phiếu nhập (đã XN) | Tạo phiếu đảo → trừ ngược tồn kho |

### 3.5 Xuất kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-I-01 | Tạo phiếu xuất | `inv_stock_issues` + lines |
| INV-I-02 | Xác nhận xuất kho | Kiểm tra tồn, trừ tồn kho |
| INV-I-03 | Hủy phiếu xuất (chưa XN) | Xóa khi còn status = Nháp |
| INV-I-04 | Hủy phiếu xuất (đã XN) | Tạo phiếu đảo → cộng lại tồn kho |
| INV-I-05 | Xuất dùng nội bộ | `issue_type=5` — xuất tiêu hao nội bộ |

### 3.6 Gia công

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-OC-01 | Tạo phiếu gia công | `inv_outsourcing_orders` — gom NVL → TP |
| INV-OC-02 | Xác nhận gia công | Xuất kho NVL đầu vào + nhập kho TP đầu ra |
| INV-OC-03 | Hủy phiếu gia công | Chỉ khi chưa xác nhận |

### 3.7 Chuyển kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-T-01 | Tạo phiếu chuyển | `inv_stock_transfers` + lines |
| INV-T-02 | Xác nhận chuyển | Trừ kho nguồn + cộng kho đích |
| INV-T-03 | Hủy phiếu chuyển | Chỉ khi chưa XN; sau XN tạo phiếu chuyển ngược |

### 3.8 Báo cáo kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-RPT-01 | Tồn kho đầu/cuối kỳ | Số lượng + giá trị |
| INV-RPT-02 | Thẻ kho | Lịch sử nhập/xuất theo sản phẩm |
| INV-RPT-03 | Báo cáo chuyển kho | Thống kê theo kỳ |
| INV-RPT-04 | Sản phẩm tồn âm | Danh sách sản phẩm có tồn kho âm |

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Hủy phiếu đã xác nhận — Cơ chế Reversal

```
Khi cần hủy phiếu nhập đã xác nhận:
  1. Tạo inv_stock_issues (reversal) với source=reversal_of_receipt_id
     quantity = -quantity_gốc (hoặc tạo phiếu issue bình thường, trừ ngược)
  2. Cập nhật inv_warehouse_inventory (qty -= qty_gốc, recalc avg_cost)
  3. Cập nhật inv_stock_receipts.cancellation_status = 'reversed'
  4. Phát sự kiện STOCK_RECEIPT_REVERSED → ACC đảo bút toán

Khi cần hủy phiếu xuất đã xác nhận:
  1. Tạo inv_stock_receipts (reversal) với source=reversal_of_issue_id
  2. Cập nhật inv_warehouse_inventory (qty += qty_gốc, recalc avg_cost)
  3. Cập nhật inv_stock_issues.cancellation_status = 'reversed'
  4. Phát sự kiện STOCK_ISSUE_REVERSED → ACC đảo bút toán
```

**Lưu ý quan trọng:** Không được hard-delete hoặc hard-cancel phiếu đã xác nhận. Luôn tạo chứng từ đảo để đảm bảo tính toàn vẹn sổ kế toán.

### 4.2 Tồn kho âm — Negative Inventory Policy

```
Trước khi xuất kho:
  1. Đọc sys_inventory_policy.allow_negative_stock của chi nhánh
  2. Nếu allow_negative = 0:
     → Kiểm tra available_qty = qty_on_hand - reserved >= requested_qty
     → Nếu không đủ: CHẶN, trả lỗi "Tồn kho không đủ"
  3. Nếu allow_negative = 1:
     → Cho phép xuất, qty_on_hand có thể xuống âm
     → Phát NTF thông báo "Tồn kho âm: [sản phẩm] tại [kho]"
```

**Giải quyết vấn đề đặt hàng khó khăn:**
- Cho phép tạo đơn hàng (SAL) bất kể tồn kho có đủ hay không
- `quantity_reserved` tăng khi xác nhận đơn — theo dõi cam kết
- Khi xuất kho thực tế: kiểm tra `available_qty` (hoặc theo policy)
- Báo cáo INV-RPT-04 cho thấy danh sách tồn âm để nhân viên kho biết cần nhập thêm

### 4.3 Bảng giá theo nhóm

```
Khi tra cứu giá bán cho KH X, sản phẩm Y:
  1. Tìm bảng giá branch (target_type=branch, target_id=branch_id hiện tại) → ưu tiên nhất
  2. Nếu không có → tìm bảng giá nhóm NV (target_type=employee_group, group_id của NV hiện tại)
  3. Nếu không có → tìm bảng giá nhóm KH (target_type=customer_group, group_id của KH X)
  4. Nếu không có → lấy bảng giá chung (target_type=general)
  5. Nếu không có → lấy inv_products.retail_price
```

### 4.4 Gia công (Outsourcing)

```
Phiếu gia công gom: [A: 10 cái, B: 5 cái] → [C: 2 cái]
Khi xác nhận:
  1. Xuất kho A: 10 cái (issue_type=6, source=outsourcing_order_id)
  2. Xuất kho B: 5 cái (issue_type=6, source=outsourcing_order_id)
  3. Nhập kho C: 2 cái (receipt_type=7, source=outsourcing_order_id)
     avg_cost(C) = (avg_cost(A)*10 + avg_cost(B)*5) / 2
```

### 4.5 Nguồn phiếu nhập/xuất (cập nhật)

| receipt_type | Mô tả |
|:---:|-------|
| 1 | Mua hàng từ `pur_purchase_invoices` |
| 2 | Hoàn hàng bán từ `sal_sales_returns` |
| 3 | Điều chỉnh thủ công |
| 4 | Chuyển kho từ `inv_stock_transfers` |
| 5 | Hoàn vận chuyển từ `shp_return_shipments` |
| 6 | Sản xuất / gia công nhập thành phẩm |

| issue_type | Mô tả |
|:---:|-------|
| 1 | Bán hàng từ `sal_sales_invoices` |
| 2 | Trả hàng mua từ `pur_purchase_returns` |
| 3 | Chuyển kho |
| 4 | Điều chỉnh thủ công |
| 5 | Xuất dùng nội bộ (consumption) |
| 6 | Xuất gia công (outsourcing) |

---

## V. PHÂN QUYỀN MODULE INV

| Action | Permission code |
|--------|----------------|
| Xem sản phẩm | `inv.product.view` |
| Tạo sản phẩm | `inv.product.create` |
| Cập nhật ảnh | `inv.product.update_image` |
| Cập nhật toàn bộ | `inv.product.update_all` |
| Xóa sản phẩm | `inv.product.delete` |
| Xem tồn kho | `inv.inventory.view` |
| Nhập kho | `inv.stock_receipt.create/approve` |
| Xuất kho | `inv.stock_issue.create/approve` |
| Chuyển kho | `inv.stock_transfer.create/approve` |
| Gia công | `inv.outsourcing.create/approve` |
| Quản lý bảng giá | `inv.price_list.manage` |
| Xuất báo cáo | `inv.report.export` |
