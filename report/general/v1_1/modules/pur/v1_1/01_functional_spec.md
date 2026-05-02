# MODULE PUR — ĐẶC TẢ CHỨC NĂNG (Mua hàng)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. TỔNG QUAN

Module PUR quản lý toàn bộ chu trình mua hàng: từ đặt hàng nhà cung cấp, nhận hóa đơn, thanh toán đến xử lý trả hàng. Nhà cung cấp được lấy từ `sys_profiles` với `type_code = SUPPLIER`.

---

## II. DANH SÁCH CHỨC NĂNG

### 2.1 Đơn đặt hàng (PO)

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-PO-01 | Tạo đơn đặt hàng | `pur_purchase_orders` + lines |
| PUR-PO-02 | Gửi đơn cho NCC | Chuyển status=Đã gửi |
| PUR-PO-03 | Xác nhận PO | NCC xác nhận, có thể điều chỉnh số lượng |
| PUR-PO-04 | Hủy đơn | Ghi lý do hủy |
| PUR-PO-05 | Chuyển đổi sang hóa đơn | Tạo purchase_invoice từ PO đã nhận |

### 2.2 Hóa đơn mua hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-INV-01 | Tạo hóa đơn | `pur_purchase_invoices` + lines |
| PUR-INV-02 | Ghi sổ hóa đơn | Kích hoạt nhập kho + ghi journal |
| PUR-INV-03 | Hủy hóa đơn | Rollback kho + công nợ |
| PUR-INV-04 | Lưu hóa đơn VAT | Lưu số VAT, ngày ký hóa đơn điện tử |

### 2.3 Thanh toán nhà cung cấp

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-SP-01 | Tạo phiếu thanh toán | `pur_supplier_payments` |
| PUR-SP-02 | Phân bổ công nợ | `pur_supplier_payment_allocations` theo hóa đơn |
| PUR-SP-03 | Liên kết quỹ | `cash_payment_id` → `fnd_cash_payments` |
| PUR-SP-04 | Hủy phiếu thanh toán | Hoàn lại công nợ |

### 2.4 Trả hàng mua

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-RT-01 | Tạo phiếu trả hàng | `pur_purchase_returns` + lines |
| PUR-RT-02 | Xác nhận xuất kho | Liên kết `stock_issue_id` → `inv_stock_issues` |
| PUR-RT-03 | Ghi giảm công nợ | Giảm `pur_supplier_payables.amount_remaining` |

### 2.5 Công nợ phải trả

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-AP-01 | Xem công nợ | Danh sách + tổng theo nhà cung cấp |
| PUR-AP-02 | Báo cáo tuổi nợ | Hóa đơn quá hạn thanh toán |
| PUR-AP-03 | Lịch thanh toán | Dự báo dòng tiền theo payment_terms |

### 2.6 Báo cáo mua hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PUR-RPT-01 | Mua hàng theo kỳ | Tổng giá trị theo tháng/quý |
| PUR-RPT-02 | Top nhà cung cấp | Xếp hạng theo giá trị mua |
| PUR-RPT-03 | Hiệu quả mua hàng | So sánh giá mua theo thời gian |

---

## III. QUY TẮC NGHIỆP VỤ

### 3.1 Sự kiện khi ghi sổ hóa đơn mua (PURCHASE_INVOICE_POSTED)

```
[PUR Module]:
  pur_purchase_invoices.is_posted = 1
  INSERT pur_supplier_payables
  INSERT bus_event_queue {PURCHASE_INVOICE_POSTED, invoice_id}

[INV Handler — async]:
  INSERT inv_stock_receipts (source_type=1, source_id=invoice_id)
  UPDATE inv_warehouse_inventory (quantity_on_hand += qty, recalc avg_cost)

[ACC Handler — async]:
  INSERT acc_journal_vouchers
  Entries: Dr 156 (hàng hóa), Dr 1331 (VAT đầu vào), Cr 331 (NCC)
```

### 3.2 Trạng thái PO

```
Nháp (1) → Đã gửi (2) → Đã xác nhận (3) → Đang nhận (4) → Hoàn thành (5) → Hủy (6)
```

### 3.3 Ràng buộc

- Hóa đơn phải liên kết với NCC có `type_code = SUPPLIER`
- Số lượng nhập thực tế không vượt quá số lượng PO + 10% (tolerance)
- Không thể thanh toán quá số tiền công nợ còn lại

---

## IV. PHÂN QUYỀN MODULE PUR

| Action | Permission code |
|--------|----------------|
| Xem đơn đặt hàng | `pur.purchase_order.view` |
| Tạo/sửa đơn | `pur.purchase_order.create/update` |
| Ghi sổ hóa đơn | `pur.purchase_invoice.approve` |
| Hủy hóa đơn | `pur.purchase_invoice.delete` |
| Tạo thanh toán | `pur.supplier_payment.create` |
| Trả hàng | `pur.purchase_return.create` |
| Xem công nợ | `pur.payable.view` |
| Xuất báo cáo | `pur.report.export` |
