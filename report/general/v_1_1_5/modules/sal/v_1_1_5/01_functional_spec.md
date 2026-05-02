# MODULE SAL — ĐẶC TẢ CHỨC NĂNG (Bán hàng)
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- SAL-RT (Trả hàng bán) và SAL-AR (Công nợ phải thu) tách thành 2 chức năng hoàn toàn độc lập

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Báo giá (Quotation)** | Chứng từ đề nghị giá gửi cho khách hàng; chưa tạo nghĩa vụ pháp lý |
| **Hóa đơn bán (Sales Invoice)** | Chứng từ bán hàng chính thức; sau ghi sổ tạo công nợ và xuất kho (nếu là hàng hóa) |
| **Bán hàng thương mại** | Bán hàng hóa vật chất (sản phẩm); khi ghi sổ kích hoạt xuất kho; giá vốn (632/156) |
| **Bán hàng dịch vụ** | Cung cấp dịch vụ (không có hàng hóa vật chất); **không xuất kho**; doanh thu TK 5113 |
| **Nhân viên kinh doanh (Sales Staff)** | NV chịu trách nhiệm thương lượng, ký kết hợp đồng bán hàng; gắn với `sales_staff_id` |
| **Nhân viên kỹ thuật (Technical Staff)** | NV tham gia thực hiện dịch vụ; chỉ áp dụng khi `sale_type = service` |
| **Bán tại chỗ (At-Place)** | Khách hàng tự nhận hàng tại cơ sở; không tạo đơn vận chuyển |
| **Bán qua vận chuyển (Delivery)** | Hàng được giao đến địa chỉ KH; liên kết với module SHP |
| **Ghi sổ hóa đơn (Post Invoice)** | Chốt hóa đơn; kích hoạt xuất kho (thương mại) hoặc chỉ hạch toán (dịch vụ) + công nợ |
| **Trả hàng bán (Sales Return)** | Nghiệp vụ nhận lại hàng đã bán; hoàn tiền hoặc giảm công nợ; độc lập với AR |
| **Công nợ phải thu (Accounts Receivable)** | Số tiền KH còn nợ từ hóa đơn bán chịu; theo dõi và thu hồi; độc lập với SAL-RT |

---

## II. TỔNG QUAN

Module SAL quản lý chu trình bán hàng đầy đủ: Báo giá → Hóa đơn bán → Thu tiền.

**Điểm mới v1.1.5:**
- **SAL-RT (Trả hàng bán)** và **SAL-AR (Công nợ phải thu)** được thiết kế và vận hành như 2 chức năng hoàn toàn độc lập:
  - Mỗi chức năng có quyền truy cập riêng, màn hình riêng, luồng nghiệp vụ riêng
  - Người dùng chỉ có quyền SAL-RT không nhìn thấy SAL-AR và ngược lại
  - Không có luồng tự động nào liên kết trực tiếp SAL-RT với SAL-AR; việc điều chỉnh AR sau trả hàng phải thực hiện qua chứng từ thu tiền hoặc bút toán điều chỉnh rõ ràng

---

## III. PHÂN LOẠI BÁN HÀNG

### 3.1 Ma trận phân loại

| sale_type | delivery_type | Nghiệp vụ kho | Vận chuyển | TK doanh thu |
|-----------|--------------|:-------------:|:----------:|:------------:|
| product | at_place | Xuất kho | Không | 5111 |
| product | delivery | Xuất kho | Có (SHP) | 5111 |
| service | at_place | Không xuất | Không | 5113 |
| service | delivery | Không xuất | Có (SHP — tùy) | 5113 |

### 3.2 Nhân viên tham gia

| sale_type | NV kinh doanh | NV kỹ thuật |
|-----------|:-------------:|:-----------:|
| product | Bắt buộc | Không có |
| service | Bắt buộc | Có (1 hoặc nhiều) |

---

## IV. DANH SÁCH CHỨC NĂNG

### 4.1 Báo giá

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-QT-01 | Tạo báo giá | `sal_quotations` + `sal_quotation_lines`; chọn `sale_type` |
| SAL-QT-02 | Cập nhật báo giá | Chỉ khi status = Nháp |
| SAL-QT-03 | Xác nhận báo giá | Đặt trước hàng (chỉ khi sale_type=product) |
| SAL-QT-04 | Hủy báo giá | Giải phóng reservation |
| SAL-QT-05 | Chuyển báo giá → Hóa đơn | Tạo hóa đơn từ báo giá đã xác nhận |

### 4.2 Hóa đơn bán hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-INV-01 | Tạo hóa đơn | `sal_sales_invoices`; bắt buộc chọn `sale_type`, `delivery_type` |
| SAL-INV-02 | Gắn NV kỹ thuật | Chỉ khi `sale_type=service`; thêm vào `sal_invoice_technical_staff` |
| SAL-INV-03 | Cập nhật hóa đơn | Chỉ khi chưa ghi sổ |
| SAL-INV-04 | Ghi sổ hóa đơn | Luồng phân nhánh theo `sale_type` + `payment_method` |
| SAL-INV-05 | Hủy hóa đơn | Tạo bút toán đảo + rollback kho (nếu product) |
| SAL-INV-06 | In hóa đơn | Xuất PDF |

### 4.3 Thu tiền khách hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-CR-01 | Tạo phiếu thu | `sal_customer_receipts` + phân bổ |
| SAL-CR-02 | Phân bổ công nợ | Gán tiền vào từng hóa đơn (FIFO) |
| SAL-CR-03 | Liên kết quỹ | `cash_receipt_id` → `fnd_cash_receipts` |
| SAL-CR-04 | Hủy phiếu thu | Hoàn lại công nợ + hủy journal |

### 4.4 Trả hàng bán *(Chức năng độc lập — v1.1.5)*

> **Độc lập hoàn toàn với SAL-AR.** SAL-RT quản lý luồng nhận hàng trả + hoàn tiền. Việc điều chỉnh số dư AR (nếu cần) thực hiện qua phiếu thu tiền hoặc bút toán — không tự động từ SAL-RT.

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-RT-01 | Tạo phiếu trả hàng | `sal_sales_returns`; chỉ nhập kho khi `sale_type=product` |
| SAL-RT-02 | Xác nhận nhập kho | Liên kết `stock_receipt_id` (chỉ hàng hóa vật chất) |
| SAL-RT-03 | Hoàn tiền / giảm công nợ | Tùy phương thức: phiếu chi hoặc bút toán điều chỉnh AR rõ ràng |
| SAL-RT-04 | Hủy phiếu trả hàng | Chỉ khi chưa xác nhận; rollback nhập kho nếu có |
| SAL-RT-05 | Xem lịch sử trả hàng | Danh sách theo KH, thời gian, sản phẩm |

### 4.5 Công nợ phải thu *(Chức năng độc lập — v1.1.5)*

> **Độc lập hoàn toàn với SAL-RT.** SAL-AR theo dõi và quản lý số dư nợ từ các hóa đơn bán chịu. Không tự động biết về phiếu trả hàng; chỉ cập nhật khi có phiếu thu tiền hoặc bút toán điều chỉnh rõ ràng.

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-AR-01 | Xem công nợ | Danh sách + tổng theo KH; lọc theo tuổi nợ |
| SAL-AR-02 | Xuất sao kê | Excel/PDF chi tiết theo KH và kỳ |
| SAL-AR-03 | Cảnh báo quá hạn | Danh sách công nợ quá hạn theo payment_terms |
| SAL-AR-04 | Điều chỉnh công nợ | Bút toán điều chỉnh AR (không tự động từ trả hàng) |

### 4.6 Báo cáo bán hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-RPT-01 | Doanh thu theo kỳ | Tổng hợp tháng/quý/năm; phân tách thương mại vs dịch vụ |
| SAL-RPT-02 | Top khách hàng | Xếp hạng theo doanh số |
| SAL-RPT-03 | Doanh thu theo sản phẩm/dịch vụ | Số lượng + doanh số |
| SAL-RPT-04 | Trả hàng theo kỳ | Tổng giá trị + số lượng trả |
| SAL-RPT-05 | Doanh thu theo NV kinh doanh | Doanh thu từng `sales_staff_id` trong kỳ |
| SAL-RPT-06 | Doanh thu dịch vụ theo NV kỹ thuật | Doanh thu phân bổ từ `sal_invoice_technical_staff` |

---

## V. QUY TẮC NGHIỆP VỤ

### 5.1 Luồng ghi sổ hóa đơn (phân nhánh đầy đủ)

**Hóa đơn THƯƠNG MẠI (sale_type = product), phương thức CÔNG NỢ:**
```
Ghi sổ → tự động:
  1. INSERT sal_customer_receivables
  2. INSERT bus_event_queue (SALE_CREDIT)   → ACC: Dr 131, Cr 5111
  3. INSERT bus_event_queue (SALE_CREDIT)   → INV: xuất kho (inv_stock_issues)
  4. INSERT bus_event_queue (SALE_COST)     → ACC: Dr 632, Cr 156
```

**Hóa đơn THƯƠNG MẠI (sale_type = product), phương thức TIỀN MẶT:**
```
Ghi sổ → tự động trong 1 transaction:
  1. INSERT inv_stock_issues                (phiếu xuất kho)
  2. UPDATE inv_warehouse_inventory         (trừ tồn kho)
  3. INSERT fnd_cash_receipts               (phiếu thu quỹ)
  4. INSERT sal_customer_receipts
  5. INSERT bus_event_queue (SALE_CASH)     → ACC: Dr 111, Cr 5111
  6. INSERT bus_event_queue (SALE_COST)     → ACC: Dr 632, Cr 156
  7. sal_sales_invoices.status = PAID
```

**Hóa đơn THƯƠNG MẠI (sale_type = product), phương thức NGÂN HÀNG:**
```
Ghi sổ → tự động:
  1. INSERT inv_stock_issues
  2. INSERT fnd_cash_receipts (bank)
  3. INSERT bus_event_queue (SALE_BANK)     → ACC: Dr 112, Cr 5111
  4. INSERT bus_event_queue (SALE_COST)     → ACC: Dr 632, Cr 156
  5. sal_sales_invoices.status = PAID
```

**Hóa đơn DỊCH VỤ (sale_type = service), phương thức CÔNG NỢ:**
```
Ghi sổ → tự động:
  1. INSERT sal_customer_receivables
  2. INSERT bus_event_queue (SALE_SERVICE_CREDIT) → ACC: Dr 131, Cr 5113
  [KHÔNG INSERT inv_stock_issues — dịch vụ không xuất kho]
  [KHÔNG INSERT SALE_COST — không có giá vốn hàng hóa]
```

**Hóa đơn DỊCH VỤ (sale_type = service), phương thức TIỀN MẶT:**
```
Ghi sổ → tự động:
  1. INSERT fnd_cash_receipts
  2. INSERT sal_customer_receipts
  3. INSERT bus_event_queue (SALE_SERVICE_CASH) → ACC: Dr 111, Cr 5113
  4. sal_sales_invoices.status = PAID
```

**Hóa đơn DỊCH VỤ (sale_type = service), phương thức NGÂN HÀNG:**
```
Ghi sổ → tự động:
  1. INSERT fnd_cash_receipts (bank)
  2. INSERT sal_customer_receipts
  3. INSERT bus_event_queue (SALE_SERVICE_BANK) → ACC: Dr 112, Cr 5113
  4. sal_sales_invoices.status = PAID
```

### 5.2 Quy tắc nhân viên kỹ thuật

- `technical_staff_id` (NV chính): chỉ có giá trị khi `sale_type = service`
- `sal_invoice_technical_staff`: danh sách tất cả KTV tham gia (kể cả KTV chính)
- Một hóa đơn dịch vụ có thể có nhiều KTV; tổng `commission_rate` ≤ 100% (cảnh báo nếu vượt)
- `revenue_share` = `total_amount × commission_rate` — dùng cho báo cáo PRL

### 5.3 Quy tắc vận chuyển

- `delivery_type = at_place`: không tự động tạo đơn SHP; khách tự nhận
- `delivery_type = delivery`: sau khi ghi sổ hóa đơn, hệ thống đề xuất tạo đơn SHP
- Đơn SHP liên kết `source_type=2, source_id=invoice_id`

### 5.4 Trạng thái hóa đơn

```
Nháp (1) → Đã ghi sổ (2) ────── → Đã thanh toán đủ (5)
                         └──────── → Thanh toán một phần (4)
                         └──────── → Hủy (3)
```

### 5.5 Quy tắc SAL-RT (Trả hàng bán — Độc lập)

```
Luồng SAL-RT hoàn toàn tách biệt với SAL-AR:

  Khi tạo phiếu trả hàng:
    - Chỉ tạo sal_sales_returns + sal_sales_return_lines
    - Nếu sale_type=product: tạo inv_stock_receipts (nhập kho hàng trả)
    - Nếu sale_type=service: không tạo inv_stock_receipts

  Khi hoàn tiền / điều chỉnh AR:
    - Phải tạo chứng từ rõ ràng: phiếu chi (FND) hoặc bút toán điều chỉnh (ACC)
    - KHÔNG tự động cập nhật sal_customer_receivables từ SAL-RT
    - Nhân viên phụ trách SAL-AR sẽ thực hiện điều chỉnh AR khi nhận thông báo
```

### 5.6 Quy tắc SAL-AR (Công nợ phải thu — Độc lập)

```
SAL-AR chỉ thay đổi khi có:
  1. Phiếu thu tiền (sal_customer_receipts) → cập nhật amount_paid, amount_remaining
  2. Bút toán điều chỉnh rõ ràng (SAL-AR-04)

SAL-AR không nhận cập nhật tự động từ:
  - sal_sales_returns (SAL-RT)
  - Bất kỳ sự kiện nào không tạo ra chứng từ thu tiền

amount_remaining = total_amount - amount_paid (CHECK >= 0)
```

### 5.7 Ràng buộc

- Không sửa/hủy hóa đơn đã ghi sổ — phải tạo phiếu trả hàng
- `amount_remaining` của công nợ không âm (CHECK constraint)
- Hóa đơn dịch vụ (`sale_type=service`) không được có `sal_invoice_lines` liên kết sản phẩm kho
- Hóa đơn thương mại (`sale_type=product`) bắt buộc có `warehouse_id`
- Nhân viên kỹ thuật chỉ được gắn vào hóa đơn `sale_type=service`

---

## VI. PHÂN QUYỀN MODULE SAL

| Action | Permission code |
|--------|----------------|
| Xem báo giá | `sal.quotation.view` |
| Tạo/sửa báo giá | `sal.quotation.create/update` |
| Xem hóa đơn | `sal.sales_invoice.view` |
| Tạo hóa đơn | `sal.sales_invoice.create` |
| Ghi sổ hóa đơn | `sal.sales_invoice.approve` |
| Hủy hóa đơn | `sal.sales_invoice.delete` |
| Gắn NV kỹ thuật | `sal.sales_invoice.assign_technical_staff` |
| Thu tiền | `sal.customer_receipt.create` |
| Xem trả hàng | `sal.sales_return.view` |
| Tạo phiếu trả hàng | `sal.sales_return.create` |
| Xác nhận trả hàng | `sal.sales_return.approve` |
| Xem công nợ | `sal.receivable.view` |
| Điều chỉnh công nợ | `sal.receivable.adjust` |
| Xuất báo cáo | `sal.report.export` |
