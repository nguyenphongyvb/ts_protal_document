# MODULE PUR — ĐẶC TẢ CHỨC NĂNG (Mua hàng)
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- `delivery_staff_id` đổi FK từ `usr_users.id` → `sys_profiles.id` (type_code=EMPLOYEE)
- Thêm PUR-AGG-01: Xem bảng tổng hợp items yêu cầu mua hàng (mỗi dòng sản phẩm, không phải mỗi phiếu)
- Thêm PUR-AGG-02: Lập PO từ các dòng đã chọn trong bảng tổng hợp
- Thêm cột `quantity_in_po` vào `pur_purchase_request_lines`
- Thêm view `pur_aggregated_request_items`

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Phiếu đề xuất nhập (Purchase Request)** | Nhân viên ghi lại nhu cầu nhập hàng trước khi lập PO |
| **Đơn đặt hàng mua (Purchase Order — PO)** | Chứng từ đặt hàng gửi nhà cung cấp |
| **Hóa đơn mua (Purchase Invoice)** | Chứng từ ghi nhận nợ phải trả NCC; ghi sổ → nhập kho + hạch toán |
| **Bảng tổng hợp yêu cầu (PUR-AGG)** | View tổng hợp các dòng sản phẩm từ nhiều phiếu yêu cầu chưa được đưa vào PO đủ |
| **quantity_in_po** | Số lượng đã được đưa vào PO cho dòng yêu cầu; dùng để tính số lượng còn chờ |
| **pending_qty** | Số lượng chưa có PO = quantity_approved - quantity_in_po |
| **Mua hàng không vận chuyển** | Tự đến nhận hoặc NCC giao miễn phí |
| **Mua hàng vận chuyển nội bộ** | NV giao vận nội bộ đến lấy hàng từ NCC |
| **Mua hàng vận chuyển bên ngoài** | Thuê đơn vị vận chuyển ngoài |
| **Công nợ phải trả (Payable)** | Số tiền còn nợ NCC |

---

## II. TỔNG QUAN

Module PUR quản lý chu trình mua hàng: Phiếu đề xuất → PO → Hóa đơn mua → Nhập kho → Thanh toán.

**Tính năng mới v1.1.5:**
- **Danh sách items yêu cầu (PUR-AGG-01):** Quản lý thấy **danh sách phẳng từng dòng** của các phiếu yêu cầu còn chờ đặt hàng — mỗi hàng là một dòng sản phẩm trong một phiếu yêu cầu cụ thể, hiển thị rõ số phiếu yêu cầu gốc, số lượng chờ PO. Dễ dàng tick chọn các items cùng nhà cung cấp
- **Lập PO từ danh sách items (PUR-AGG-02):** Tick chọn 1+ dòng → nhấn "Lập PO" → mở form lập PO với items đã điền sẵn; quản lý điều chỉnh số lượng, thêm/bớt dòng, chọn nhà cung cấp, thiết lập vận chuyển → xác nhận → hệ thống tạo PO và tự động cập nhật `quantity_in_po` trên các dòng yêu cầu gốc

---

## III. DANH SÁCH CHỨC NĂNG

### 3.1 Phiếu đề xuất nhập

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-REQ-01 | Tạo phiếu đề xuất nhập | `pur_purchase_requests` + lines |
| PUR-REQ-02 | Gửi lên quản lý | Chuyển status → Đã gửi QL |
| PUR-REQ-03 | Hủy phiếu | Chỉ khi chưa vào PO |

### 3.2 Danh sách items yêu cầu chờ đặt hàng (MỚI — v1.1.5)

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-AGG-01 | Xem danh sách items yêu cầu chờ PO | Danh sách phẳng từng dòng `pur_purchase_request_lines` còn pending (quantity_approved > quantity_in_po); mỗi hàng hiển thị tên SP, SL chờ PO, số phiếu yêu cầu gốc, ngày yêu cầu |
| PUR-AGG-02 | Lập PO từ các items đã chọn | Tick 1+ dòng → nhấn "Lập PO" → mở form PO (điều chỉnh SL, thêm/bớt dòng, chọn NCC, thiết lập VC...) → xác nhận → tạo PO + cập nhật quantity_in_po |

### 3.3 Đơn đặt hàng mua (PO)

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-PO-01 | Tạo PO (từ yêu cầu truyền thống) | Gộp nhiều phiếu yêu cầu → 1 PO |
| PUR-PO-02 | Tạo PO trực tiếp | Không qua phiếu yêu cầu |
| PUR-PO-03 | Chọn phương thức vận chuyển | `shipping_type` + `delivery_staff_id` (sys_profiles.id) / `carrier_id` |
| PUR-PO-04 | Gửi PO cho NCC | Chuyển status → Đã gửi NCC |
| PUR-PO-05 | Hủy PO | Hoàn trạng thái phiếu yêu cầu; giảm quantity_in_po |

### 3.4 Hóa đơn mua

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-INV-01 | Tạo hóa đơn từ PO | Liên kết `purchase_order_id` |
| PUR-INV-02 | Khai báo phương thức vận chuyển | Xác nhận/cập nhật `shipping_type`, `shipping_fee` |
| PUR-INV-03 | Chọn cách hạch toán phí VC | `shipping_cost_method`: into_stock / expense |
| PUR-INV-04 | Ghi sổ hóa đơn | Kích hoạt PURCHASE_INVOICE_POSTED → nhập kho + ACC |
| PUR-INV-05 | Hủy hóa đơn | Chỉ khi chưa ghi sổ |

### 3.5 Thanh toán NCC

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-PAY-01 | Tạo phiếu thanh toán | `pur_supplier_payments` + phân bổ |
| PUR-PAY-02 | Phân bổ công nợ | Gán vào từng hóa đơn mua |
| PUR-PAY-03 | Hủy thanh toán | Hoàn công nợ + đảo journal |

### 3.6 Trả hàng mua

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-RET-01 | Tạo phiếu trả hàng | `pur_purchase_returns` + lines |
| PUR-RET-02 | Xuất kho hàng trả | Liên kết `stock_issue_id` |
| PUR-RET-03 | Giảm công nợ | Cập nhật `pur_supplier_payables` |

### 3.7 Báo cáo

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-RPT-01 | Công nợ phải trả | Tổng hợp theo NCC |
| PUR-RPT-02 | Thống kê mua hàng theo vận chuyển | Số đơn, phí VC theo shipping_type |

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Danh sách items yêu cầu chờ đặt hàng — PUR-AGG (v1.1.5)

```
Nguồn dữ liệu màn hình PUR-AGG-01:
  SELECT prl.*, pr.document_number AS request_no, pr.document_date,
         p.name AS product_name, u.name AS unit_name,
         (prl.quantity_approved - prl.quantity_in_po) AS pending_qty
  FROM pur_purchase_request_lines prl
  JOIN pur_purchase_requests pr ON pr.id = prl.request_id
  JOIN inv_products p            ON p.id = prl.product_id
  JOIN inv_units_of_measure u    ON u.id = prl.unit_id
  WHERE pr.status IN (2, 3)                               -- Đã duyệt / Đang xử lý
    AND prl.quantity_in_po < prl.quantity_approved        -- Còn chờ PO
    AND pr.branch_id = :branch_id

  Hiển thị mỗi dòng: Tên SP | ĐVT | SL chờ PO | Số phiếu YC | Ngày YC | NV lập
  Sắp xếp mặc định: ngày yêu cầu tăng dần (cũ nhất lên đầu)

Khi lập PO từ danh sách items (PUR-AGG-02):
  1. User tick chọn N dòng (thường chung 1 nhà cung cấp)
  2. Nhấn "Lập PO" → mở form PO với N dòng đã điền sẵn:
       - product_id, unit_id lấy từ request line
       - quantity mặc định = pending_qty (cho phép điều chỉnh; không vượt pending_qty)
       - unit_price mặc định = unit_price_estimate (cho phép sửa)
     Form cho phép: thêm dòng mới, xóa dòng, chọn supplier_id, thiết lập shipping_type
  3. Xác nhận → BEGIN TRANSACTION:
       INSERT pur_purchase_orders (status=1=Nháp)
       INSERT pur_purchase_order_lines (N dòng)
       INSERT pur_purchase_order_sources (liên kết request_line ↔ order_line)
       UPDATE pur_purchase_request_lines
         SET quantity_in_po = quantity_in_po + :ordered_qty
         WHERE id IN (các request line được chọn)
     COMMIT
  4. Bảng danh sách tự làm mới; các dòng đã được đặt đủ biến mất

Ràng buộc:
  - ordered_qty (mỗi dòng) ≤ pending_qty tại thời điểm xác nhận
  - Phải chọn ít nhất 1 dòng; phải chọn nhà cung cấp trước khi xác nhận
  - Validate lại pending_qty lần cuối trong transaction (tránh race condition 2 user đặt cùng lúc)
```

### 4.2 Phân loại vận chuyển mua hàng

| shipping_type | delivery_staff_id | carrier_id | Nhân viên phụ trách |
|:-------------:|:-----------------:|:----------:|:--------------------:|
| none | NULL | NULL | N/A |
| internal | Bắt buộc (sys_profiles.id) | NULL | NV giao vận nội bộ |
| external | NULL | Bắt buộc | Đơn vị VC thuê ngoài |

### 4.3 Cách hạch toán phí vận chuyển (`shipping_cost_method`)

**into_stock (tính vào giá nhập kho):**
```
Dr 156: subtotal + shipping_fee
Dr 1331: tax_amount
Cr 331: total_amount + shipping_fee
```

**expense (hạch toán riêng vào chi phí):**
```
Dr 156: subtotal
Dr 1331: tax_amount
Dr 6411: shipping_fee
Cr 331: total_amount + shipping_fee  (hoặc Cr 111/112 nếu trả tiền mặt/CK)
```

### 4.4 delivery_staff_id — liên kết qua sys_profiles (v1.1.5)

```
delivery_staff_id → sys_profiles.id (type_code=EMPLOYEE)
Lý do: Nhất quán với SHP và PRL — định danh nhân viên qua Profile ID
Validate: sys_profile_types có (profile_id=:id, type_code='EMPLOYEE')
```

### 4.5 Liên kết PRL cho vận chuyển nội bộ mua hàng

```
PURCHASE_INTERNAL_DELIVERY event:
  payload: {invoice_id, delivery_staff_id (sys_profiles.id), delivery_date, shipping_fee}
  → [PRL] Ghi nhận chuyến giao vận cho NV trong tháng
```

---

## V. PHÂN QUYỀN MODULE PUR

| Action | Permission code |
|--------|----------------|
| Xem phiếu đề xuất | `pur.purchase_request.view` |
| Tạo phiếu đề xuất | `pur.purchase_request.create` |
| Xem tổng hợp đề xuất | `pur.purchase_request.view_all` |
| **Xem bảng tổng hợp items** | **`pur.aggregated_request.view`** |
| **Lập PO từ bảng tổng hợp** | **`pur.purchase_order.create_from_agg`** |
| Tạo PO từ yêu cầu | `pur.purchase_order.create_from_request` |
| Tạo PO trực tiếp | `pur.purchase_order.create` |
| Ghi sổ hóa đơn mua | `pur.purchase_invoice.approve` |
| Thanh toán NCC | `pur.supplier_payment.create` |
| Xem công nợ NCC | `pur.payable.view` |
| Xuất báo cáo | `pur.report.export` |
