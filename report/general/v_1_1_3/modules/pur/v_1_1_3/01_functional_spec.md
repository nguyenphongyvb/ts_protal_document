# MODULE PUR — ĐẶC TẢ CHỨC NĂNG (Mua hàng)
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2 (bổ sung):** Phân loại mua hàng theo phương thức vận chuyển (không vận chuyển / nhân viên nội bộ / đơn vị ngoài); phí vận chuyển mua hàng; liên kết nhân viên giao vận

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Phiếu đề xuất nhập (Purchase Request)** | Nhân viên ghi lại nhu cầu nhập hàng trước khi lập PO |
| **Đơn đặt hàng mua (Purchase Order — PO)** | Chứng từ đặt hàng gửi nhà cung cấp |
| **Hóa đơn mua (Purchase Invoice)** | Chứng từ ghi nhận nợ phải trả NCC; ghi sổ → nhập kho + hạch toán |
| **Mua hàng không vận chuyển** | Doanh nghiệp tự đến nhận hàng tại NCC hoặc NCC giao đến không tính phí VC riêng |
| **Mua hàng vận chuyển nội bộ** | Nhân viên giao vận nội bộ của doanh nghiệp đến lấy hàng từ NCC về kho |
| **Mua hàng vận chuyển bên ngoài** | Thuê đơn vị vận chuyển bên ngoài để vận chuyển hàng từ NCC về kho |
| **Phí vận chuyển mua hàng** | Chi phí vận chuyển phát sinh khi nhận hàng từ NCC; có thể tính vào giá nhập kho hoặc hạch toán riêng |
| **Công nợ phải trả (Payable)** | Số tiền còn nợ NCC; tăng khi ghi sổ hóa đơn mua; giảm khi thanh toán |

---

## II. TỔNG QUAN

Module PUR quản lý chu trình mua hàng: Phiếu đề xuất → PO → Hóa đơn mua → Nhập kho → Thanh toán.

**Điểm mới v1.1.3:**
- **Phân loại vận chuyển mua hàng** (`shipping_type`):
  - `none`: Không vận chuyển (tự nhận hoặc NCC giao miễn phí)
  - `internal`: Nhân viên giao vận nội bộ (`delivery_staff_id` → usr_users)
  - `external`: Đơn vị vận chuyển thuê ngoài (`carrier_id` → shp_carriers)
- **Phí vận chuyển** (`shipping_fee`): Phí phát sinh khi nhận hàng có vận chuyển
- **Tùy chọn hạch toán phí VC:**
  - Tính vào giá nhập kho (Dr 156 cộng thêm phí VC)
  - Hạch toán riêng vào chi phí (Dr 6411)

---

## III. DANH SÁCH CHỨC NĂNG

### 3.1 Phiếu đề xuất nhập *(không đổi từ v1.1.3-PUR)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-REQ-01 | Tạo phiếu đề xuất nhập | `pur_purchase_requests` + lines |
| PUR-REQ-02 | Gửi lên quản lý | Chuyển status → Đã gửi QL |
| PUR-REQ-03 | Hủy phiếu | Chỉ khi chưa vào PO |

### 3.2 Đơn đặt hàng mua (PO)

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-PO-01 | Tạo PO (từ yêu cầu) | Gộp nhiều phiếu yêu cầu → 1 PO |
| PUR-PO-02 | Tạo PO trực tiếp | Không qua phiếu yêu cầu |
| PUR-PO-03 | Chọn phương thức vận chuyển | **MỚI** — `shipping_type` + `delivery_staff_id` / `carrier_id` |
| PUR-PO-04 | Gửi PO cho NCC | Chuyển status → Đã gửi NCC |
| PUR-PO-05 | Hủy PO | Hoàn trạng thái phiếu yêu cầu |

### 3.3 Hóa đơn mua

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-INV-01 | Tạo hóa đơn từ PO | Liên kết `purchase_order_id` |
| PUR-INV-02 | Khai báo phương thức vận chuyển | **MỚI** — Xác nhận hoặc cập nhật `shipping_type`, `shipping_fee` |
| PUR-INV-03 | Chọn cách hạch toán phí VC | **MỚI** — `shipping_cost_method`: into_stock / expense |
| PUR-INV-04 | Ghi sổ hóa đơn | Kích hoạt PURCHASE_INVOICE_POSTED → nhập kho + ACC |
| PUR-INV-05 | Hủy hóa đơn | Chỉ khi chưa ghi sổ |

### 3.4 Thanh toán NCC

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-PAY-01 | Tạo phiếu thanh toán | `pur_supplier_payments` + phân bổ |
| PUR-PAY-02 | Phân bổ công nợ | Gán vào từng hóa đơn mua |
| PUR-PAY-03 | Hủy thanh toán | Hoàn công nợ + đảo journal |

### 3.5 Trả hàng mua *(không đổi)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-RET-01 | Tạo phiếu trả hàng | `pur_purchase_returns` + lines |
| PUR-RET-02 | Xuất kho hàng trả | Liên kết `stock_issue_id` → `inv_stock_issues` |
| PUR-RET-03 | Giảm công nợ | Cập nhật `pur_supplier_payables` |

### 3.6 Báo cáo

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-RPT-01 | Công nợ phải trả | Tổng hợp theo NCC |
| PUR-RPT-02 | **Thống kê mua hàng theo vận chuyển** | **MỚI** — Số đơn, phí VC theo shipping_type |

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Phân loại vận chuyển mua hàng

| shipping_type | delivery_staff_id | carrier_id | Phí VC | Nhân viên phụ trách |
|:-------------:|:-----------------:|:----------:|:------:|:--------------------:|
| none | NULL | NULL | Không có | N/A |
| internal | Bắt buộc | NULL | Tùy | NV giao vận nội bộ |
| external | NULL | Bắt buộc | Có | Đơn vị VC thuê ngoài |

### 4.2 Cách hạch toán phí vận chuyển (`shipping_cost_method`)

**into_stock (tính vào giá nhập kho):**
```
Khi ghi sổ hóa đơn:
  Dr 156: subtotal + shipping_fee  (hàng hóa + phí VC)
  Dr 1331: tax_amount
  Cr 331: total_amount + shipping_fee
  (Phí VC được cộng vào giá nhập kho, tăng giá bình quân)
```

**expense (hạch toán riêng vào chi phí):**
```
Khi ghi sổ hóa đơn:
  Dr 156: subtotal                 (chỉ hàng hóa)
  Dr 1331: tax_amount
  Dr 6411: shipping_fee            (chi phí bán hàng — phân phối)
  Cr 331: total_amount + shipping_fee

Hoặc phí VC trả tiền mặt/CK riêng:
  Dr 6411: shipping_fee
  Cr 111/112: shipping_fee
```

### 4.3 Nhân viên giao vận nội bộ

- Khi `shipping_type = internal` và `delivery_staff_id` có giá trị:
  - PRL sẽ tính phụ cấp giao vận cho NV này trong kỳ lương
  - Không tạo `shp_orders` (SHP chỉ dành cho giao hàng bán ra, không phải nhận hàng mua vào)

### 4.4 Đơn vị vận chuyển bên ngoài

- Khi `shipping_type = external` và `carrier_id` có giá trị:
  - Phí VC có thể tính vào hóa đơn NCC hoặc lập hóa đơn riêng từ carrier
  - Nếu lập hóa đơn riêng từ carrier → dùng PUR module (NCC = carrier.profile_id)

---

## V. PHÂN QUYỀN MODULE PUR

| Action | Permission code |
|--------|----------------|
| Xem phiếu đề xuất | `pur.purchase_request.view` |
| Tạo phiếu đề xuất | `pur.purchase_request.create` |
| Xem tổng hợp đề xuất | `pur.purchase_request.view_all` |
| Tạo PO từ yêu cầu | `pur.purchase_order.create_from_request` |
| Tạo PO trực tiếp | `pur.purchase_order.create` |
| Ghi sổ hóa đơn mua | `pur.purchase_invoice.approve` |
| Thanh toán NCC | `pur.supplier_payment.create` |
| Xem công nợ NCC | `pur.payable.view` |
| Xuất báo cáo | `pur.report.export` |
