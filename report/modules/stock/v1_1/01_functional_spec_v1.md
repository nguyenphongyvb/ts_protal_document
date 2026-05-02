# MODULE KHO HÀNG — ĐẶC TẢ CHỨC NĂNG
**Module:** Inventory (Kho hàng)  
**Phiên bản:** v1.1  
**Ngày lập:** 19/04/2026  
**Tham khảo:** software_report_v3.md, database_report_v3.md, KiotViet API

---

## MỤC LỤC

1. [Tổng quan module](#1-tổng-quan-module)
2. [Danh sách chức năng](#2-danh-sách-chức-năng)
3. [Mô tả chi tiết chức năng](#3-mô-tả-chi-tiết-chức-năng)
4. [Quy trình nghiệp vụ](#4-quy-trình-nghiệp-vụ)
5. [Ràng buộc chức năng](#5-ràng-buộc-chức-năng)
6. [Phân tích quyền (Permission)](#6-phân-tích-quyền-permission)
7. [Tích hợp với module khác](#7-tích-hợp-với-module-khác)
8. [Các trường hợp kiểm thử](#8-các-trường-hợp-kiểm-thử)

---

## 1. TỔNG QUAN MODULE

### 1.1 Mục tiêu

Module Kho hàng quản lý toàn bộ vòng đời hàng hóa: từ danh mục sản phẩm đa thuộc tính, đa đơn vị → nhập kho → xuất kho → chuyển kho → kiểm kê → tính giá vốn bình quân gia quyền theo thời gian thực.

Thiết kế theo mô hình **master product + child SKU**: mỗi tổ hợp (đơn vị tính × thuộc tính) là một SKU riêng có mã, ảnh, giá và tồn kho độc lập — tương đồng cấu trúc KiotViet.

### 1.2 Phạm vi

| Trong phạm vi | Ngoài phạm vi |
|---------------|---------------|
| Danh mục sản phẩm master + SKU con | Quản lý sản xuất (MRP/BOM) |
| Thuộc tính & Đơn vị tính | Serial number tracking phức tạp |
| Nhập / Xuất / Chuyển kho | Kho ngoại quan |
| Kiểm kê & Điều chỉnh tồn kho | Quản lý lô phức tạp (FIFO/LIFO) |
| Bảng giá nội bộ & API | Đấu giá / Giá động |
| Tích hợp kế toán tự động | Kế toán quản trị chi tiết |
| Cảnh báo tồn kho | Dự báo nhu cầu (forecasting) |

### 1.3 Kiến trúc sản phẩm

```
MASTER PRODUCT (products.master_product_id = NULL)
    │
    ├── SKU theo đơn vị (products.master_product_id = master.id)
    │       Cái ─── ảnh riêng, giá riêng, tồn kho riêng
    │       Hộp ─── ảnh riêng, giá riêng, tồn kho riêng
    │       Thùng ── ảnh riêng, giá riêng, tồn kho riêng
    │
    ├── Biến thể theo thuộc tính (product_variants)
    │       Đỏ-S, Đỏ-M, Xanh-S, Xanh-M
    │
    └── Quy đổi đơn vị (product_unit_conversions)
            1 Hộp = 12 Cái, 1 Thùng = 24 Cái
```

---

## 2. DANH SÁCH CHỨC NĂNG

| Mã chức năng | Tên chức năng | Nhóm | Ưu tiên |
|---|---|---|:---:|
| INV-01 | Quản lý nhóm hàng (danh mục cây) | Danh mục | Cao |
| INV-02 | Quản lý thuộc tính sản phẩm | Danh mục | Cao |
| INV-03 | Quản lý đơn vị tính | Danh mục | Cao |
| INV-04 | Quản lý sản phẩm master | Sản phẩm | Cao |
| INV-05 | Quản lý SKU con (đơn vị / biến thể) | Sản phẩm | Cao |
| INV-06 | Quản lý ảnh sản phẩm theo đơn vị | Sản phẩm | Trung bình |
| INV-07 | Bảng giá nội bộ | Giá | Cao |
| INV-08 | Bảng giá API (Price Books) | Giá | Trung bình |
| INV-09 | Quản lý kho (warehouse) | Kho | Cao |
| INV-10 | Xem tồn kho hiện tại | Kho | Cao |
| INV-11 | Phiếu nhập kho | Giao dịch | Cao |
| INV-12 | Phiếu xuất kho | Giao dịch | Cao |
| INV-13 | Phiếu chuyển kho | Giao dịch | Cao |
| INV-14 | Kiểm kê & Điều chỉnh tồn kho | Giao dịch | Cao |
| INV-15 | Cảnh báo tồn kho | Báo cáo | Trung bình |
| INV-16 | Báo cáo nhật ký nhập xuất | Báo cáo | Cao |
| INV-17 | Báo cáo tồn kho & giá vốn | Báo cáo | Cao |

---

## 3. MÔ TẢ CHI TIẾT CHỨC NĂNG

### INV-01: Quản lý nhóm hàng

**Mô tả:** Cây danh mục hàng hóa nhiều cấp (không giới hạn cấp). Mỗi chi nhánh dùng chung danh mục.

**Chức năng:**
- Xem cây danh mục (Cha → Con → Cháu...)
- Thêm / Sửa / Ẩn nhóm hàng
- Kéo thả để thay đổi thứ tự / cấp trong cây
- Tìm kiếm nhóm hàng theo tên / mã

**Quy tắc:**
- Nhóm đã có sản phẩm → không xóa cứng, chỉ ẩn
- Khi ẩn nhóm cha: tự động ẩn tất cả nhóm con
- Mã nhóm (`code`) không được trùng toàn hệ thống

---

### INV-02: Quản lý thuộc tính sản phẩm

**Mô tả:** Danh sách thuộc tính chuẩn được tạo sẵn (Màu sắc, Kích cỡ, Phiên bản...). Mỗi thuộc tính có tập giá trị mặc định có thể chỉnh sửa.

**Chức năng:**
- Thêm / Sửa / Xóa thuộc tính (tên, mô tả)
- Thêm / Sửa giá trị cho mỗi thuộc tính (VD: Màu sắc → Đỏ, Xanh, Vàng)
- Khi tạo sản phẩm: chọn thuộc tính áp dụng và giá trị tương ứng
- Tổ hợp thuộc tính → tự động sinh danh sách biến thể (variants)

**Seed data mặc định:**

| Thuộc tính | Giá trị ví dụ |
|---|---|
| Màu sắc | Đỏ, Xanh, Vàng, Trắng, Đen |
| Kích cỡ | XS, S, M, L, XL, XXL |
| Phiên bản | 64GB, 128GB, 256GB |

---

### INV-03: Quản lý đơn vị tính

**Mô tả:** Danh sách đơn vị tính chuẩn của hệ thống. Mỗi sản phẩm có một đơn vị tính cơ bản và nhiều đơn vị tính quy đổi.

**Chức năng:**
- Thêm / Sửa / Ẩn đơn vị tính
- Khi áp dụng cho sản phẩm: nhập tỷ lệ quy đổi, giá mua, giá bán riêng

**Seed data mặc định:** Cái, Chiếc, Hộp, Thùng, Kg, Lít, Bộ, Cuộn, Tờ, Chai, Túi, Gói

---

### INV-04: Quản lý sản phẩm master

**Mô tả:** Sản phẩm gốc — định nghĩa danh mục, thuộc tính, đơn vị tính. Không mang tồn kho trực tiếp mà được phân bổ qua SKU con.

**Chức năng:**
- Tạo sản phẩm master: mã, tên, nhóm hàng, loại, mô tả
- Tab **Đơn vị:** chọn đơn vị cơ bản, thêm đơn vị phụ với tỷ lệ quy đổi
- Tab **Thuộc tính:** chọn thuộc tính áp dụng, nhập giá trị — hệ thống tự sinh tổ hợp biến thể
- Tab **Giá:** giá mua mặc định, giá bán lẻ, giá bán buôn
- Tab **Kho:** tồn tối thiểu, tối đa; cấu hình serial/lô
- Tab **Kế toán:** TK hàng tồn (156), TK giá vốn (632), TK doanh thu (511)
- Tab **Ảnh:** ảnh chính và ảnh theo từng đơn vị / biến thể
- Khi lưu: tự động tạo bản ghi SKU con cho mỗi đơn vị tính (và mỗi tổ hợp biến thể)

---

### INV-05: Quản lý SKU con

**Mô tả:** Mỗi SKU con = 1 tổ hợp (đơn vị tính × tổ hợp thuộc tính). Có mã riêng, ảnh riêng, giá riêng và tồn kho riêng.

**Chức năng:**
- Xem danh sách SKU của sản phẩm master
- Sửa giá, ảnh, barcode riêng cho từng SKU
- Kích hoạt / ẩn từng SKU
- Xem tồn kho theo SKU theo kho

**Quy tắc sinh mã SKU:**
```
SKU = {master_code}-{unit_code}-{attr1_value}-{attr2_value}
VD: SP001-HOI-DO-M
```

---

### INV-06: Quản lý ảnh sản phẩm

**Mô tả:** Mỗi đơn vị tính khác nhau có thể có bộ ảnh riêng. Hỗ trợ nhiều ảnh, đặt ảnh mặc định.

**Chức năng:**
- Upload / Xóa ảnh cho product master
- Upload / Xóa ảnh riêng cho từng SKU (đơn vị / biến thể)
- Đặt ảnh đại diện (thumbnail)
- Thứ tự ảnh (sort_order)

---

### INV-09: Quản lý kho

**Mô tả:** Mỗi chi nhánh có thể có nhiều kho vật lý. Mặc định mỗi chi nhánh có 1 kho chính.

**Chức năng:**
- Tạo / Sửa / Ẩn kho
- Gắn kho với chi nhánh
- Cấu hình TK hàng tồn kho kế toán mặc định (mặc định: 156)
- Xem tổng quan tồn kho của kho

---

### INV-10: Xem tồn kho

**Mô tả:** Dashboard tồn kho theo thời gian thực.

**Chức năng:**
- Lọc theo kho, nhóm hàng, sản phẩm
- Xem tồn theo SKU / biến thể
- Hiển thị: `quantity_on_hand`, `reserved` (đang giữ), `available` = on_hand − reserved
- Cảnh báo màu: Đỏ = dưới min, Vàng = gần min, Xanh = bình thường

---

### INV-11: Phiếu nhập kho

**Mô tả:** Ghi nhận hàng vào kho từ nhiều nguồn.

| Loại nhập | Nguồn kích hoạt |
|---|---|
| Mua hàng (1) | Xác nhận purchase_invoice |
| Trả hàng bán (2) | Xác nhận sales_return |
| Chuyển kho đến (3) | Xác nhận stock_transfer |
| Điều chỉnh tăng (4) | Kiểm kê thủ công |

**Trạng thái:** Nháp (1) → Đã xác nhận (2) → Hủy (5)

---

### INV-12: Phiếu xuất kho

**Mô tả:** Ghi nhận hàng ra khỏi kho từ nhiều nguồn.

| Loại xuất | Nguồn kích hoạt |
|---|---|
| Bán hàng (1) | Xác nhận sales_invoice |
| Trả hàng mua (2) | Xác nhận purchase_return |
| Chuyển kho đi (3) | Xác nhận stock_transfer |
| Điều chỉnh giảm (4) | Kiểm kê thủ công |
| Xuất hủy (5) | Hàng hỏng, hết hạn |

---

### INV-13: Phiếu chuyển kho

**Mô tả:** Điều chuyển hàng giữa 2 kho trong cùng công ty.

**Quy trình:**
1. Tạo phiếu chuyển: kho nguồn, kho đích, danh sách hàng
2. Xác nhận → Hệ thống tự tạo phiếu xuất (kho nguồn) + phiếu nhập (kho đích)
3. Cập nhật tồn kho 2 kho đồng thời (trong 1 transaction)

---

### INV-14: Kiểm kê & Điều chỉnh tồn kho

**Mô tả:** Đối chiếu tồn kho thực tế với số liệu hệ thống.

**Quy trình:**
1. Chọn kho → Xuất danh sách tồn hiện tại (system_quantity)
2. Nhập số lượng thực đếm (actual_quantity)
3. Hệ thống tính chênh lệch (difference = actual − system)
4. Xác nhận → Tự tạo phiếu nhập (chênh lệch dương) hoặc phiếu xuất (chênh lệch âm) loại điều chỉnh
5. Sinh bút toán kế toán điều chỉnh

---

## 4. QUY TRÌNH NGHIỆP VỤ

### 4.1 Quy trình tạo sản phẩm

```
[Tạo Product Master]
        │
        ├── Gán nhóm hàng (category_id)
        ├── Chọn đơn vị cơ bản (base_unit_id)
        ├── Thêm đơn vị phụ → product_unit_conversions
        ├── Chọn thuộc tính áp dụng
        │       └── Hệ thống tạo Cartesian product → danh sách variants
        │
        ▼
[Hệ thống sinh SKU con]
        │
        ├── Với mỗi đơn vị tính: tạo products record (master_product_id = master.id)
        ├── Với mỗi variant: tạo product_variants record
        │
        ▼
[Người dùng hoàn thiện SKU]
        │
        ├── Nhập giá riêng, barcode, ảnh cho từng SKU
        └── Kích hoạt SKU cần dùng
```

### 4.2 Quy trình nhập kho từ mua hàng

```
[Purchase Invoice xác nhận]
        │
        ▼
[Tự tạo stock_receipt (type=1, status=1)]
        │
        ▼
[Thủ kho kiểm tra → xác nhận phiếu nhập]
        │
        ▼
[BEGIN TRANSACTION]
        ├── UPDATE warehouse_inventory: +quantity_on_hand
        ├── Tính lại average_cost_price (bình quân gia quyền)
        ├── INSERT journal_voucher + journal_entries (Nợ 156 / Có 331)
        └── Fire webhook: stock.update
[COMMIT]
```

### 4.3 Quy trình xuất kho từ bán hàng (có kiểm tra tồn đồng thời)

```
[Sales Invoice xác nhận]
        │
        ▼
[BEGIN TRANSACTION với SELECT ... FOR UPDATE]
        │
        ├── Kiểm tra: available = quantity_on_hand − reserved ≥ quantity_ordered
        │       Không đủ → ROLLBACK, báo lỗi "Không đủ hàng"
        │
        ├── UPDATE warehouse_inventory:
        │       quantity_on_hand -= quantity
        │       reserved -= reserved_qty (nếu có)
        │
        ├── INSERT stock_issue + stock_issue_lines
        ├── INSERT journal_voucher (Nợ 632 / Có 156)
        └── Fire webhook: stock.update
[COMMIT]
```

### 4.4 Quy trình kiểm kê kho

```
[Chọn kho → Snapshot tồn kho]
        │
        ▼
[Nhân viên đếm thực tế (offline)]
        │
        ▼
[Nhập số lượng thực → Hệ thống tính chênh lệch]
        │
        ▼
[Phê duyệt điều chỉnh]
        │
        ├── difference > 0: tạo stock_receipt (type=4)
        ├── difference < 0: tạo stock_issue (type=4)
        └── difference = 0: không tạo phiếu
        │
        ▼
[Sinh bút toán kế toán]
        ├── Tăng tồn: Nợ 156 / Có 711 (Thu nhập khác)
        └── Giảm tồn: Nợ 811 (Chi phí khác) / Có 156
```

---

## 5. RÀNG BUỘC CHỨC NĂNG

### 5.1 Ràng buộc sản phẩm

| Ràng buộc | Mô tả |
|---|---|
| Mã sản phẩm unique | Không trùng trong toàn hệ thống (kể cả SKU con) |
| Không xóa nếu có phát sinh | Sản phẩm đã nhập/xuất kho → chỉ ẩn |
| Đơn vị cơ bản bất biến | Sau khi có tồn kho, không đổi đơn vị cơ bản |
| Conversion rate > 0 | Tỷ lệ quy đổi phải là số dương |
| Giá ≥ 0 | Giá mua, giá bán không âm |
| SKU = unique trong master | Mỗi tổ hợp (unit × attribute combo) chỉ tồn tại 1 lần |

### 5.2 Ràng buộc tồn kho (Concurrency Control)

**Vấn đề:** Hai đơn bán cùng lúc có thể cùng đọc tồn kho đủ, nhưng sau khi cả 2 trừ thì thành âm.

**Giải pháp áp dụng:**

| Cơ chế | Mô tả | Áp dụng khi |
|---|---|---|
| **SELECT ... FOR UPDATE** | Row-level lock khi đọc warehouse_inventory | Khi xác nhận phiếu xuất |
| **Reserved mechanism** | Khi tạo đơn hàng: tăng `reserved`; khi xuất kho: giảm `reserved` và `quantity_on_hand` | Từ lúc tạo đơn đến lúc giao hàng |
| **CHECK CONSTRAINT** | `quantity_on_hand >= 0` — DBMS chặn tại tầng DB | Toàn hệ thống |
| **Optimistic locking** | Trường `version` trên warehouse_inventory; UPDATE chỉ thành công nếu version khớp | Hệ thống phân tán sau này |

**Luồng Reserved:**
```
Tạo Sales Order (xác nhận) → reserved += ordered_qty
Hủy Sales Order            → reserved -= ordered_qty
Xuất kho (xác nhận)        → reserved -= qty, quantity_on_hand -= qty
```

**Available = quantity_on_hand − reserved**  
Hiển thị "có thể bán" cho nhân viên và API.

### 5.3 Ràng buộc giao dịch kho

| Ràng buộc | Mô tả |
|---|---|
| Phiếu đã xác nhận không sửa | status = 2: chỉ được hủy, không sửa dòng |
| Số lượng xuất ≤ available | Kiểm tra trước khi xác nhận phiếu xuất |
| Chuyển kho phải 2 kho khác nhau | from_warehouse_id ≠ to_warehouse_id |
| Phiếu điều chỉnh phải có phê duyệt | Cần quyền WAREHOUSE_MANAGER mới xác nhận |
| Số hiệu phiếu unique | Theo loại phiếu + chi nhánh + năm |

### 5.4 Ràng buộc kế toán

- Mọi phiếu nhập/xuất xác nhận đều **bắt buộc** sinh bút toán kế toán
- Khi hủy phiếu đã xác nhận: sinh bút toán đảo ngược
- TK hàng tồn kho lấy từ `products.inventory_account` (mặc định: 156)

---

## 6. PHÂN TÍCH QUYỀN (PERMISSION)

### 6.1 Cấu trúc phân quyền 3 cấp

```
MODULE → RESOURCE → ACTION
inventory.products.view
inventory.products.create
inventory.products.update
inventory.products.delete
inventory.stock.receipt.create
...
```

### 6.2 Bảng phân quyền chi tiết

| Permission Code | Mô tả | ADMIN | MANAGER | WAREHOUSE | SALES | PURCHASE | ACCOUNTANT | VIEWER |
|---|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| `inventory.category.view` | Xem nhóm hàng | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `inventory.category.create` | Tạo nhóm hàng | ✓ | ✓ | ✓ | — | — | — | — |
| `inventory.category.update` | Sửa nhóm hàng | ✓ | ✓ | ✓ | — | — | — | — |
| `inventory.category.delete` | Xóa/Ẩn nhóm hàng | ✓ | ✓ | — | — | — | — | — |
| `inventory.attribute.manage` | Quản lý thuộc tính | ✓ | ✓ | — | — | — | — | — |
| `inventory.unit.manage` | Quản lý đơn vị tính | ✓ | ✓ | — | — | — | — | — |
| `inventory.product.view` | Xem sản phẩm | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `inventory.product.create` | Tạo sản phẩm | ✓ | ✓ | ✓ | — | — | — | — |
| `inventory.product.update` | Sửa sản phẩm | ✓ | ✓ | ✓ | — | — | — | — |
| `inventory.product.delete` | Ẩn sản phẩm | ✓ | ✓ | — | — | — | — | — |
| `inventory.price.manage` | Quản lý bảng giá | ✓ | ✓ | — | — | — | — | — |
| `inventory.warehouse.view` | Xem kho | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `inventory.warehouse.manage` | Tạo/Sửa kho | ✓ | ✓ | — | — | — | — | — |
| `inventory.stock.view` | Xem tồn kho | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `inventory.receipt.view` | Xem phiếu nhập | ✓ | ✓ | ✓ | — | ✓ | ✓ | ✓ |
| `inventory.receipt.create` | Tạo phiếu nhập | ✓ | ✓ | ✓ | — | ✓ | — | — |
| `inventory.receipt.confirm` | Xác nhận phiếu nhập | ✓ | ✓ | ✓ | — | — | — | — |
| `inventory.receipt.cancel` | Hủy phiếu nhập | ✓ | ✓ | — | — | — | — | — |
| `inventory.issue.view` | Xem phiếu xuất | ✓ | ✓ | ✓ | ✓ | — | ✓ | ✓ |
| `inventory.issue.create` | Tạo phiếu xuất | ✓ | ✓ | ✓ | ✓ | — | — | — |
| `inventory.issue.confirm` | Xác nhận phiếu xuất | ✓ | ✓ | ✓ | — | — | — | — |
| `inventory.issue.cancel` | Hủy phiếu xuất | ✓ | ✓ | — | — | — | — | — |
| `inventory.transfer.create` | Tạo phiếu chuyển kho | ✓ | ✓ | ✓ | — | — | — | — |
| `inventory.transfer.confirm` | Xác nhận chuyển kho | ✓ | ✓ | ✓ | — | — | — | — |
| `inventory.adjustment.create` | Tạo phiếu điều chỉnh | ✓ | ✓ | ✓ | — | — | — | — |
| `inventory.adjustment.confirm` | Duyệt điều chỉnh | ✓ | ✓ | — | — | — | — | — |
| `inventory.report.view` | Xem báo cáo kho | ✓ | ✓ | ✓ | — | — | ✓ | ✓ |

### 6.3 Tích hợp Audit Log

Mọi hành động từ cấp `create` trở lên đều được ghi vào `audit_logs`:
- `module = 'inventory'`
- `resource_type` = tên đối tượng (product, stock_receipt, warehouse_inventory...)
- `action` = create | update | confirm | cancel | delete
- `resource_id` = UUID bản ghi bị tác động
- Field-level changes ghi vào `audit_field_changes`

---

## 7. TÍCH HỢP VỚI MODULE KHÁC

### 7.1 → Module Kế toán

| Sự kiện kho | Event Code | Bút toán |
|---|---|---|
| Xác nhận phiếu nhập (mua hàng) | PURCHASE_RECEIPT | Nợ 156 / Có 331 |
| Xác nhận phiếu nhập (điều chỉnh tăng) | STOCK_ADJ_INCREASE | Nợ 156 / Có 711 |
| Xác nhận phiếu xuất (bán hàng - giá vốn) | SALE_COST_OF_GOODS | Nợ 632 / Có 156 |
| Xác nhận phiếu xuất (điều chỉnh giảm) | STOCK_ADJ_DECREASE | Nợ 811 / Có 156 |
| Chuyển kho | STOCK_TRANSFER | Nợ 156(kho B) / Có 156(kho A) |

Cơ chế: Kho module gọi `AccountingService.postEvent(event_code, amount, branch_id, source_document_id)` → Service tra `accounting_event_mappings` → tạo journal_voucher + journal_entries.

### 7.2 → Module Bán hàng

- Khi tạo Sales Order: kho **tăng** `reserved`
- Khi xác nhận Sales Invoice: kho **giảm** `quantity_on_hand` và `reserved`
- Khi hủy Sales Invoice: kho **hoàn** `quantity_on_hand`, sinh phiếu nhập hoàn

### 7.3 → Module Mua hàng

- Khi xác nhận Purchase Invoice: kho **tăng** `quantity_on_hand` (phiếu nhập type=1)
- Khi tạo Purchase Return: kho **giảm** `quantity_on_hand` (phiếu xuất type=2)

### 7.4 → Module API & Tích hợp

- Sau mỗi thay đổi `warehouse_inventory`: fire webhook `stock.update`
- Sau mỗi thay đổi `products`: fire webhook `product.update`
- Sau mỗi soft-delete sản phẩm: fire webhook `product.delete`

---

## 8. CÁC TRƯỜNG HỢP KIỂM THỬ

### TC-INV-01: Tạo sản phẩm master với biến thể

| # | Mô tả | Input | Expected |
|---|---|---|---|
| 1 | Tạo SP có 2 màu × 3 size | 2 màu, 3 size | 6 variants tự tạo |
| 2 | Tạo SP với 2 đơn vị tính | Cái + Hộp (1 hộp = 12 cái) | 2 SKU con, conversion_rate = 12 |
| 3 | Mã trùng | Nhập mã đã tồn tại | Error: "Mã đã tồn tại" |
| 4 | Conversion rate = 0 | rate = 0 | Error: "Tỷ lệ phải > 0" |

### TC-INV-02: Nhập kho

| # | Mô tả | Input | Expected |
|---|---|---|---|
| 1 | Nhập kho bình thường | Số lượng 100, giá 50,000 | quantity_on_hand += 100, avg_cost cập nhật |
| 2 | Nhập kho lần 2 | Thêm 50, giá 60,000 | avg_cost = (100×50k + 50×60k) / 150 |
| 3 | Xác nhận phiếu đã xác nhận | status = 2 | Error: "Phiếu đã xác nhận" |
| 4 | Sinh bút toán | Nhập kho 1M | journal_voucher Nợ 156 / Có 331 = 1M |

### TC-INV-03: Xuất kho - Kiểm soát đồng thời

| # | Mô tả | Input | Expected |
|---|---|---|---|
| 1 | Xuất đủ hàng | on_hand=100, xuất 80 | Thành công, on_hand=20 |
| 2 | Xuất vượt tồn | on_hand=10, xuất 15 | Error: "Không đủ hàng" |
| 3 | Hai đơn đồng thời | on_hand=10, đơn A=8, đơn B=8 | 1 thành công, 1 lỗi |
| 4 | Có reserved | on_hand=10, reserved=5, xuất 6 | Error: available=5 < 6 |

### TC-INV-04: Chuyển kho

| # | Mô tả | Input | Expected |
|---|---|---|---|
| 1 | Chuyển bình thường | Kho A→B, 20 cái | A: -20, B: +20 |
| 2 | Chuyển cùng kho | from=to | Error: "Không chuyển cùng kho" |
| 3 | Số lượng chuyển > tồn A | transfer > on_hand(A) | Error: "Kho nguồn không đủ" |
| 4 | Tính giá vốn chuyển kho | avg_cost A = 50k | Giá vốn nhập kho B = 50k |

### TC-INV-05: Kiểm kê

| # | Mô tả | Input | Expected |
|---|---|---|---|
| 1 | Thừa kho | system=100, actual=110 | Tạo phiếu nhập điều chỉnh +10 |
| 2 | Thiếu kho | system=100, actual=95 | Tạo phiếu xuất điều chỉnh -5 |
| 3 | Khớp | system=100, actual=100 | Không tạo phiếu |
| 4 | Bút toán điều chỉnh | Tăng 5, giá vốn 50k | Nợ 156 / Có 711: 250k |

### TC-INV-06: Phân quyền

| # | Mô tả | User | Expected |
|---|---|---|---|
| 1 | SALES_STAFF tạo phiếu xuất thủ công | SALES | Bị chặn (thiếu quyền confirm) |
| 2 | WAREHOUSE xác nhận phiếu điều chỉnh | WAREHOUSE_STAFF | Bị chặn (cần MANAGER) |
| 3 | VIEWER xem báo cáo | VIEWER | Cho phép |
| 4 | ACCOUNTANT xác nhận phiếu nhập | ACCOUNTANT | Bị chặn |
