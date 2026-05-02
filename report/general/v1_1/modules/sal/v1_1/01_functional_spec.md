# MODULE SAL — ĐẶC TẢ CHỨC NĂNG (Bán hàng)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. TỔNG QUAN

Module SAL quản lý toàn bộ chu trình bán hàng: từ đơn đặt hàng, xuất hóa đơn, thu tiền đến xử lý trả hàng. Khách hàng được lấy từ `sys_profiles` với `type_code = CUSTOMER`.

---

## II. DANH SÁCH CHỨC NĂNG

### 2.1 Đơn bán hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-SO-01 | Tạo đơn bán hàng | `sal_sales_orders` + `sal_sales_order_lines` |
| SAL-SO-02 | Cập nhật đơn | Chỉ khi status=Nháp |
| SAL-SO-03 | Xác nhận đơn | Đặt trước hàng (`quantity_reserved += qty`) |
| SAL-SO-04 | Hủy đơn | Giải phóng reservation |
| SAL-SO-05 | Chuyển đổi sang hóa đơn | Tạo hóa đơn từ đơn đặt hàng |

### 2.2 Hóa đơn bán hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-INV-01 | Tạo hóa đơn | `sal_sales_invoices` + `sal_sales_invoice_lines` |
| SAL-INV-02 | Cập nhật hóa đơn | Chỉ khi chưa ghi sổ |
| SAL-INV-03 | Ghi sổ hóa đơn | Kích hoạt sự kiện INVOICE_POSTED |
| SAL-INV-04 | Hủy hóa đơn | Tạo sự kiện INVOICE_CANCELLED, rollback kho |
| SAL-INV-05 | In hóa đơn | Xuất PDF |

### 2.3 Thu tiền khách hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-CR-01 | Tạo phiếu thu | `sal_customer_receipts` + phân bổ công nợ |
| SAL-CR-02 | Phân bổ công nợ | `sal_customer_receipt_allocations` theo hóa đơn |
| SAL-CR-03 | Liên kết quỹ | `cash_receipt_id` → `fnd_cash_receipts` |
| SAL-CR-04 | Hủy phiếu thu | Hoàn lại công nợ + hủy journal |

### 2.4 Trả hàng bán

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-RT-01 | Tạo phiếu trả hàng | `sal_sales_returns` + `sal_sales_return_lines` |
| SAL-RT-02 | Xác nhận nhập kho | Liên kết `stock_receipt_id` → `inv_stock_receipts` |
| SAL-RT-03 | Hoàn tiền | Tạo phiếu chi / giảm công nợ |

### 2.5 Công nợ phải thu

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-AR-01 | Xem công nợ | Danh sách + tổng theo khách hàng |
| SAL-AR-02 | Báo cáo tuổi nợ | Phân loại theo thời hạn quá hạn |
| SAL-AR-03 | Xuất sao kê | Excel/PDF chi tiết giao dịch |

### 2.6 Báo cáo bán hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-RPT-01 | Doanh thu theo kỳ | Tổng hợp theo tháng/quý/năm |
| SAL-RPT-02 | Top khách hàng | Xếp hạng theo doanh số |
| SAL-RPT-03 | Doanh thu theo sản phẩm | Số lượng + doanh số |

---

## III. QUY TẮC NGHIỆP VỤ

### 3.1 Trạng thái hóa đơn

```
Nháp (1) → Đã duyệt (2) → Đã ghi sổ (3) → Hủy (4)
                                 ↓
                     Đã thanh toán một phần (5)
                                 ↓
                       Đã thanh toán đủ (6)
```

### 3.2 Sự kiện khi ghi sổ hóa đơn (INVOICE_POSTED)

```
[SAL Module]:
  sal_sales_invoices.is_posted = 1
  INSERT sal_customer_receivables
  INSERT bus_event_queue {INVOICE_POSTED, invoice_id}

[INV Handler — async]:
  INSERT inv_stock_issues (source_type=2, source_id=invoice_id)
  UPDATE inv_warehouse_inventory (quantity_on_hand -= qty)

[ACC Handler — async]:
  INSERT acc_journal_vouchers
  Entries: Dr 131 (công nợ KH), Cr 511 (doanh thu), Cr 3331 (VAT)
```

### 3.3 Công thức tổng hóa đơn

```
total_amount = subtotal + tax_amount - discount_amount
subtotal     = SUM(lines.quantity * lines.unit_price)
tax_amount   = SUM(lines.tax_amount)
```

### 3.4 Phân bổ thanh toán (FIFO)

Khi khách hàng thanh toán, tự động phân bổ vào hóa đơn cũ nhất trước (theo `document_date ASC`).

### 3.5 Ràng buộc

- Không thể sửa/hủy hóa đơn đã ghi sổ — phải tạo phiếu trả hàng
- `amount_remaining` của công nợ không được âm (CHECK constraint)
- Khách hàng phải có `type_code = CUSTOMER` trong `sys_profile_types`

---

## IV. PHÂN QUYỀN MODULE SAL

| Action | Permission code |
|--------|----------------|
| Xem đơn hàng | `sal.sales_order.view` |
| Tạo/sửa đơn hàng | `sal.sales_order.create/update` |
| Xem hóa đơn | `sal.sales_invoice.view` |
| Tạo hóa đơn | `sal.sales_invoice.create` |
| Ghi sổ hóa đơn | `sal.sales_invoice.approve` |
| Hủy hóa đơn | `sal.sales_invoice.delete` |
| Thu tiền | `sal.customer_receipt.create` |
| Trả hàng | `sal.sales_return.create` |
| Xem công nợ | `sal.receivable.view` |
| Xuất báo cáo | `sal.report.export` |
