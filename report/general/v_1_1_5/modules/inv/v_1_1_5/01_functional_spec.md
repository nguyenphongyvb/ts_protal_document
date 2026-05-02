# MODULE INV — ĐẶC TẢ CHỨC NĂNG (Kho hàng)
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- Thêm quản lý ảnh sản phẩm: DB chỉ lưu URL; ảnh lưu qua API nội bộ hoặc dịch vụ bên ngoài
- Bảng mới: `inv_product_images`; cấu hình storage: `sys_file_storage_config` (module SYS)

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Phiếu nhập kho (Stock Receipt)** | Chứng từ ghi nhận hàng nhập vào kho; tăng tồn kho |
| **Phiếu xuất kho (Stock Issue)** | Chứng từ ghi nhận hàng xuất khỏi kho; giảm tồn kho |
| **Phiếu đảo (Reversal Document)** | Chứng từ hủy phiếu đã xác nhận; cộng ngược số lượng |
| **Tồn kho khả dụng** | `quantity_on_hand - quantity_reserved` |
| **Giá bình quân (Moving Weighted Average)** | Giá trung bình gia quyền cập nhật liên tục sau mỗi lần nhập |
| **Bảng giá (Price List)** | Giá bán áp dụng cho đối tượng hoặc nhóm đối tượng |
| **Ảnh sản phẩm** | Hình ảnh minh họa sản phẩm; lưu URL trong DB, file lưu trên storage |
| **storage_type** | `internal` = API lưu trữ nội bộ; `external` = dịch vụ bên ngoài (S3, Cloudinary...) |
| **sys_file_storage_config** | Bảng cấu hình endpoint/API key của storage service (module SYS) |

---

## II. TỔNG QUAN

Module INV quản lý sản phẩm, kho hàng và toàn bộ nghiệp vụ nhập-xuất-chuyển kho theo **bình quân gia quyền liên hoàn**.

**Điểm mới v1.1.5:**
- **Ảnh sản phẩm:**
  - Mỗi sản phẩm có thể có nhiều ảnh; 1 ảnh được đánh dấu là ảnh chính (`is_primary`)
  - DB chỉ lưu `image_url` — không lưu binary
  - Upload qua API (nội bộ hoặc dịch vụ ngoài), hệ thống nhận URL trả về rồi lưu
  - Cấu hình storage: `sys_file_storage_config` (endpoint, api_key, base_url)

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
| INV-P-06-A | Cập nhật ảnh sản phẩm | Upload ảnh, xóa ảnh, đặt ảnh chính (quyền: `inv.product.update_image`) |
| INV-P-06-B | Cập nhật toàn bộ sản phẩm | Giá, mô tả, danh mục (quyền: `inv.product.update_all`) |

### 3.2 Quản lý ảnh sản phẩm (MỚI — v1.1.5)

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-IMG-01 | Upload ảnh sản phẩm | Gửi file → storage API → nhận URL → INSERT inv_product_images |
| INV-IMG-02 | Đặt ảnh chính | Đánh dấu `is_primary=1` cho 1 ảnh; các ảnh khác = 0 |
| INV-IMG-03 | Xóa ảnh | Xóa bản ghi `inv_product_images`; gọi storage API để xóa file (tùy chọn) |
| INV-IMG-04 | Sắp xếp ảnh | Cập nhật `sort_order` |
| INV-IMG-05 | Xem ảnh sản phẩm | Lấy danh sách URL ảnh theo `sort_order` |

### 3.3 Bảng giá

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-PL-01 | Tạo bảng giá chung | Bảng giá mặc định toàn hệ thống |
| INV-PL-02 | Tạo bảng giá theo nhóm KH | `target_type=customer_group` |
| INV-PL-03 | Tạo bảng giá theo nhóm NV | `target_type=employee_group` |
| INV-PL-04 | Tạo bảng giá theo chi nhánh | `target_type=branch` |
| INV-PL-05 | Xem giá áp dụng | Tra cứu giá theo KH/NV và sản phẩm |

**Độ ưu tiên:** branch > employee_group > customer_group > general

### 3.4 Quản lý kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-W-01 | Quản lý kho | CRUD `inv_warehouses` (gán chi nhánh bắt buộc) |
| INV-W-02 | Xem tồn kho | Tồn kho theo kho / sản phẩm |
| INV-W-03 | Cảnh báo tồn kho | Dưới mức tối thiểu, tồn kho âm |

### 3.5 Nhập kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-R-01 | Tạo phiếu nhập | `inv_stock_receipts` + lines |
| INV-R-02 | Xác nhận nhập kho | Cập nhật tồn + tính giá bình quân |
| INV-R-03 | Hủy phiếu nhập (chưa XN) | Xóa khi còn status = Nháp |
| INV-R-04 | Hủy phiếu nhập (đã XN) | Tạo phiếu đảo → trừ ngược tồn kho |

### 3.6 Xuất kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-I-01 | Tạo phiếu xuất | `inv_stock_issues` + lines |
| INV-I-02 | Xác nhận xuất kho | Kiểm tra tồn, trừ tồn kho |
| INV-I-03 | Hủy phiếu xuất (chưa XN) | Xóa khi còn status = Nháp |
| INV-I-04 | Hủy phiếu xuất (đã XN) | Tạo phiếu đảo → cộng lại tồn kho |
| INV-I-05 | Xuất dùng nội bộ | `issue_type=5` — xuất tiêu hao nội bộ |

### 3.7 Gia công

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-OC-01 | Tạo phiếu gia công | `inv_outsourcing_orders` — gom NVL → TP |
| INV-OC-02 | Xác nhận gia công | Xuất kho NVL + nhập kho TP |
| INV-OC-03 | Hủy phiếu gia công | Chỉ khi chưa xác nhận |

### 3.8 Chuyển kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-T-01 | Tạo phiếu chuyển | `inv_stock_transfers` + lines |
| INV-T-02 | Xác nhận chuyển | Trừ kho nguồn + cộng kho đích |
| INV-T-03 | Hủy phiếu chuyển | Chỉ khi chưa XN |

### 3.9 Báo cáo kho

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| INV-RPT-01 | Tồn kho đầu/cuối kỳ | Số lượng + giá trị |
| INV-RPT-02 | Thẻ kho | Lịch sử nhập/xuất theo sản phẩm |
| INV-RPT-03 | Báo cáo chuyển kho | Thống kê theo kỳ |
| INV-RPT-04 | Sản phẩm tồn âm | Danh sách sản phẩm có tồn kho âm |

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Quản lý ảnh sản phẩm (v1.1.5)

```
Quy tắc lưu trữ:
  - DB chỉ lưu image_url (VARCHAR 1000) — không lưu binary/base64
  - Ảnh được lưu trên storage (nội bộ hoặc bên ngoài)
  - storage_type và endpoint lấy từ sys_file_storage_config (is_active=1)

Luồng upload:
  1. Client gửi file ảnh → hệ thống
  2. Hệ thống đọc sys_file_storage_config để biết dùng storage nào
  3. Gọi storage API (internal: /api/files/upload hoặc external: S3/Cloudinary...)
  4. Storage trả về URL public
  5. INSERT inv_product_images (product_id, image_url, storage_type, is_primary, sort_order)

Quy tắc ảnh chính:
  - Mỗi sản phẩm có đúng 0 hoặc 1 ảnh is_primary=1
  - Khi đặt ảnh X làm chính: UPDATE SET is_primary=0 WHERE product_id=X, rồi SET is_primary=1 cho ảnh đó
  - Ảnh đầu tiên upload tự động là ảnh chính
```

### 4.2 Hủy phiếu đã xác nhận — Cơ chế Reversal

```
Hủy phiếu nhập đã xác nhận:
  1. Tạo inv_stock_issues (reversal, issue_type=7) với source=reversal_of_receipt_id
  2. Cập nhật inv_warehouse_inventory (qty -= qty_gốc, recalc avg_cost)
  3. UPDATE inv_stock_receipts.cancellation_status = 'reversed'
  4. EMIT STOCK_RECEIPT_REVERSED → ACC đảo bút toán
```

### 4.3 Tồn kho âm

```
Trước khi xuất kho:
  1. Đọc sys_inventory_policy.allow_negative_stock của chi nhánh
  2. allow_negative=0: Chặn nếu available_qty < requested_qty
  3. allow_negative=1: Cho phép, phát NTF cảnh báo
```

### 4.4 Bảng giá theo nhóm

```
Độ ưu tiên tra cứu giá:
  1. branch (target_type=branch, target_id=current_branch_id)
  2. employee_group (nhóm NV hiện tại)
  3. customer_group (nhóm KH)
  4. general (mặc định)
  5. inv_products.retail_price (fallback)
```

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
