# MODULE SAL — ĐẶC TẢ CHỨC NĂNG (Bán hàng)
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** "Đơn bán" → "Báo giá"; tách báo cáo trả hàng/công nợ; thêm doanh thu theo NV; bỏ tuổi nợ

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Báo giá (Quotation)** | Chứng từ đề nghị giá gửi cho khách hàng; chưa tạo nghĩa vụ pháp lý; thay thế "đơn bán hàng" trong v1.1 |
| **Hóa đơn bán (Sales Invoice)** | Chứng từ bán hàng chính thức; sau khi ghi sổ sẽ tạo công nợ và phiếu xuất kho |
| **Hóa đơn đỏ (VAT Invoice)** | Hóa đơn GTGT theo quy định thuế; **không nằm trong phạm vi dự án** |
| **Ghi sổ hóa đơn (Post Invoice)** | Hành động chốt hóa đơn; sau đó không sửa được; kích hoạt xuất kho + hạch toán kế toán |
| **Công nợ phải thu (Receivable)** | Số tiền khách hàng còn nợ; tăng khi ghi sổ hóa đơn; giảm khi thu tiền |
| **Phân bổ thanh toán (Payment Allocation)** | Gán một phần tiền thu được vào một hoặc nhiều hóa đơn cụ thể |
| **Phiếu trả hàng (Sales Return)** | Chứng từ ghi nhận khách hàng trả hàng; giảm công nợ hoặc hoàn tiền |
| **Nhân viên bán hàng (Sales Staff)** | Nhân viên thực hiện giao dịch bán; dùng để thống kê doanh thu theo NV |
| **Tự động hóa quy trình** | Khi chuyển báo giá → hóa đơn và ghi sổ: hệ thống tự tạo phiếu xuất kho + phiếu thu (nếu TM) |

---

## II. TỔNG QUAN

Module SAL quản lý chu trình bán hàng: Báo giá → Hóa đơn bán → Thu tiền / Trả hàng. 

**Phạm vi của "bán hàng":** Chức năng bán hàng chỉ liên quan đến hóa đơn bán nội bộ của doanh nghiệp. Hóa đơn GTGT (hóa đơn đỏ) **không nằm trong phạm vi dự án** này.

**Điểm mới v1.1.2:**
- "Đơn bán hàng" đổi thành **"Báo giá"** (`sal_quotations`)
- Tự động hóa: Ghi sổ hóa đơn TM → tự tạo xuất kho + phiếu thu
- Báo cáo: tách riêng Trả hàng và Công nợ; thêm doanh thu theo nhân viên; bỏ báo cáo tuổi nợ

---

## III. DANH SÁCH CHỨC NĂNG

### 3.1 Báo giá *(đổi tên từ Đơn bán hàng)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-QT-01 | Tạo báo giá | `sal_quotations` + `sal_quotation_lines` |
| SAL-QT-02 | Cập nhật báo giá | Chỉ khi status = Nháp |
| SAL-QT-03 | Xác nhận báo giá | Đặt trước hàng (`quantity_reserved += qty`) |
| SAL-QT-04 | Hủy báo giá | Giải phóng reservation |
| SAL-QT-05 | Chuyển báo giá → Hóa đơn | Tạo hóa đơn từ báo giá đã xác nhận |

### 3.2 Hóa đơn bán hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-INV-01 | Tạo hóa đơn | `sal_sales_invoices` + `sal_sales_invoice_lines` |
| SAL-INV-02 | Cập nhật hóa đơn | Chỉ khi chưa ghi sổ |
| SAL-INV-03 | Ghi sổ hóa đơn | Kích hoạt INVOICE_POSTED → xuất kho + hạch toán |
| SAL-INV-04 | **Ghi sổ TM tự động** | Nếu payment_method=cash: tự tạo xuất kho + phiếu thu |
| SAL-INV-05 | Hủy hóa đơn | Tạo INVOICE_CANCELLED → reversal kho + đảo bút toán |
| SAL-INV-06 | In hóa đơn | Xuất PDF |

### 3.3 Thu tiền khách hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-CR-01 | Tạo phiếu thu | `sal_customer_receipts` + phân bổ |
| SAL-CR-02 | Phân bổ công nợ | Gán tiền vào từng hóa đơn |
| SAL-CR-03 | Liên kết quỹ | `cash_receipt_id` → `fnd_cash_receipts` |
| SAL-CR-04 | Hủy phiếu thu | Hoàn lại công nợ + hủy journal |

### 3.4 Trả hàng bán

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-RT-01 | Tạo phiếu trả hàng | `sal_sales_returns` + lines |
| SAL-RT-02 | Xác nhận nhập kho | Liên kết `stock_receipt_id` → `inv_stock_receipts` |
| SAL-RT-03 | Hoàn tiền / giảm công nợ | Tùy phương thức: tạo phiếu chi hoặc giảm AR |

### 3.5 Công nợ phải thu

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-AR-01 | Xem công nợ | Danh sách + tổng theo khách hàng |
| SAL-AR-02 | Xuất sao kê | Excel/PDF chi tiết |

> **Bỏ:** SAL-AR-02 (Báo cáo tuổi nợ) — không có trong v1.1.2

### 3.6 Báo cáo bán hàng *(cập nhật)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SAL-RPT-01 | Doanh thu theo kỳ | Tổng hợp tháng/quý/năm |
| SAL-RPT-02 | Top khách hàng | Xếp hạng theo doanh số |
| SAL-RPT-03 | Doanh thu theo sản phẩm | Số lượng + doanh số |
| SAL-RPT-04 | **Trả hàng theo kỳ** | Tổng giá trị + số lượng trả hàng (tách riêng) |
| SAL-RPT-05 | **Doanh thu theo nhân viên** | Doanh thu của từng NV bán hàng trong kỳ |

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Tự động hóa khi ghi sổ hóa đơn

**Hóa đơn bán hàng công nợ (payment_method = credit):**
```
Ghi sổ → tự động:
  1. INSERT sal_customer_receivables        (công nợ phải thu)
  2. INSERT bus_event_queue (SALE_CREDIT)   → INV: xuất kho
  3. INSERT bus_event_queue (SALE_CREDIT)   → ACC: Dr 131, Cr 511
```

**Hóa đơn bán hàng tiền mặt (payment_method = cash):**
```
Ghi sổ → tự động trong 1 transaction:
  1. INSERT inv_stock_issues                (phiếu xuất kho — ngay lập tức)
  2. UPDATE inv_warehouse_inventory         (trừ tồn kho)
  3. INSERT fnd_cash_receipts               (phiếu thu quỹ)
  4. INSERT sal_customer_receipts           (liên kết phiếu thu với hóa đơn)
  5. INSERT bus_event_queue (SALE_CASH)     → ACC: Dr 111, Cr 511
  6. sal_sales_invoices.status = PAID       (tự động đã thanh toán)
```

**Hóa đơn bán hàng ngân hàng (payment_method = bank):**
```
Ghi sổ → tự động:
  1. INSERT inv_stock_issues                (phiếu xuất kho)
  2. INSERT fnd_cash_receipts               (phiếu thu ngân hàng, bank_account_id)
  3. INSERT bus_event_queue (SALE_BANK)     → ACC: Dr 112, Cr 511
  4. sal_sales_invoices.status = PAID
```

### 4.2 Trạng thái hóa đơn bán

```
Nháp (1) → Đã ghi sổ (2) ────── → Đã thanh toán đủ (5)
                         └──────── → Thanh toán một phần (4)
                         └──────── → Hủy (3)
```

### 4.3 Phân bổ thanh toán (FIFO)

Khi thu tiền, tự động phân bổ vào hóa đơn cũ nhất trước (theo `document_date ASC`).

### 4.4 Ràng buộc

- Không sửa/hủy hóa đơn đã ghi sổ — phải tạo phiếu trả hàng
- `amount_remaining` của công nợ không âm (CHECK constraint)
- Khách hàng phải có `type_code = CUSTOMER` trong `sys_profile_types`
- Nhân viên bán hàng (`sales_staff_id`) phải là user có quyền `sal.sales_invoice.create`

---

## V. PHÂN QUYỀN MODULE SAL

| Action | Permission code |
|--------|----------------|
| Xem báo giá | `sal.quotation.view` |
| Tạo/sửa báo giá | `sal.quotation.create/update` |
| Xem hóa đơn | `sal.sales_invoice.view` |
| Tạo hóa đơn | `sal.sales_invoice.create` |
| Ghi sổ hóa đơn | `sal.sales_invoice.approve` |
| Hủy hóa đơn | `sal.sales_invoice.delete` |
| Thu tiền | `sal.customer_receipt.create` |
| Trả hàng | `sal.sales_return.create` |
| Xem công nợ | `sal.receivable.view` |
| Xuất báo cáo | `sal.report.export` |
