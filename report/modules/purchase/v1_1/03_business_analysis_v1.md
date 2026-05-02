# MODULE MUA HÀNG — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. PHÂN TÍCH MỐI QUAN HỆ VỚI KẾ TOÁN

### 1.1 Câu hỏi trọng tâm: Mua hàng có liên quan đến kế toán không?

**Trả lời: CÓ — thông qua kiến trúc event-driven.**

Mua hàng là **nguồn kích hoạt sự kiện** (event source), không trực tiếp thao tác vào sổ kế toán. Khi một hóa đơn mua được xác nhận, hệ thống phát sinh:

1. **Sự kiện kho**: Tăng số lượng hàng tồn kho, cập nhật giá vốn bình quân
2. **Sự kiện kế toán**: Tạo `journal_voucher` + `journal_entries` theo bảng `accounting_event_mappings`
3. **Sự kiện công nợ**: Tạo `supplier_payables` nếu chưa thanh toán ngay

### 1.2 Bảng ánh xạ sự kiện → bút toán

| Nghiệp vụ | event_code | Nợ | Có | Ghi chú |
|-----------|-----------|:---:|:---:|---------|
| Mua hàng, ghi nợ NCC | PURCHASE_CREDIT | 156 | 331 | Tạo payable |
| Mua hàng, trả tiền mặt | PURCHASE_CASH | 156 | 111 | Giảm quỹ TM |
| Mua hàng, chuyển khoản | PURCHASE_BANK | 156 | 112 | Giảm TK NH |
| Thuế VAT đầu vào | PURCHASE_TAX_INPUT | 1331 | 331 | Nếu KT thuế |
| Trả hàng mua (công nợ) | PURCHASE_RETURN | 331 | 156 | Giảm payable |
| Trả hàng mua (tiền mặt) | PURCHASE_RETURN_CASH | 111 | 156 | Tăng quỹ TM |
| Thanh toán NCC (TM) | SUPPLIER_PAYMENT_CASH | 331 | 111 | Giảm payable |
| Thanh toán NCC (NH) | SUPPLIER_PAYMENT_BANK | 331 | 112 | Giảm payable |

---

## 2. LOGIC TÍNH TOÁN

### 2.1 Tính tổng tiền hóa đơn

```
Với mỗi dòng hàng:
  line.amount = line.quantity × line.unit_price
  line.discount_amount = line.amount × line.discount_rate
  line.tax_amount = (line.amount - line.discount_amount) × line.tax_rate
  line.net_amount = line.amount - line.discount_amount + line.tax_amount

Hóa đơn:
  subtotal = SUM(line.amount) - SUM(line.discount_amount)
  tax_amount = SUM(line.tax_amount)
  total_amount = subtotal + tax_amount
  amount_remaining = total_amount - amount_paid
```

### 2.2 Tính giá vốn bình quân (Average Cost Price)

Phương pháp: **Bình quân gia quyền di động** (Moving Weighted Average)

```
Khi nhập kho:
  existing_qty = warehouse_inventory.quantity_on_hand  (trước khi nhập)
  existing_cost = warehouse_inventory.average_cost_price
  new_qty = stock_receipt_line.quantity
  new_cost = purchase_invoice_line.unit_price

  new_average_cost = (existing_qty × existing_cost + new_qty × new_cost)
                     / (existing_qty + new_qty)

  warehouse_inventory.quantity_on_hand += new_qty
  warehouse_inventory.average_cost_price = new_average_cost
```

**Lưu ý:** Nếu `existing_qty = 0` (hết hàng), `new_average_cost = new_cost`.

### 2.3 Tính tuổi nợ (Aging)

```
Ngày hôm nay: today = CURRENT_DATE

Với mỗi supplier_payable:
  days_overdue = today - due_date  (nếu > 0 là quá hạn)

  Nhóm tuổi nợ:
    - "Chưa đến hạn"  : due_date >= today
    - "1-30 ngày"     : 1 ≤ days_overdue ≤ 30
    - "31-60 ngày"    : 31 ≤ days_overdue ≤ 60
    - "61-90 ngày"    : 61 ≤ days_overdue ≤ 90
    - "> 90 ngày"     : days_overdue > 90
```

### 2.4 Tính ngày đến hạn (Due Date)

```
due_date = document_date + payment_term.payment_due_days

Ví dụ: Hóa đơn ngày 01/04/2026, Net 30 → due_date = 01/05/2026
```

### 2.5 Phân bổ thanh toán (Payment Allocation)

```
Nguyên tắc: FIFO theo due_date (ưu tiên trả hóa đơn đến hạn sớm nhất)

remaining_payment = supplier_payment.amount

Với mỗi supplier_payable (sắp xếp theo due_date ASC):
  allocate = MIN(remaining_payment, payable.amount_remaining)
  payable.amount_paid += allocate
  payable.amount_remaining -= allocate
  
  IF payable.amount_remaining == 0:
    payable.status = 3  (Đã trả đủ)
  ELSE:
    payable.status = 2  (Trả 1 phần)
  
  remaining_payment -= allocate
  IF remaining_payment == 0: break
```

---

## 3. PHÂN TÍCH NGHIỆP VỤ CHI TIẾT

### 3.1 Nghiệp vụ Mua hàng ghi nợ NCC

**Điều kiện tiên quyết:**
- Nhà cung cấp đã có trong danh mục (`partners`, `partner_type = 2`)
- Sản phẩm có trong hệ thống
- Kho nhận hàng đang hoạt động

**Các bước xử lý khi xác nhận hóa đơn (PURCHASE_CREDIT):**

```
BEGIN TRANSACTION
  1. Validate hóa đơn (tổng tiền, dòng hàng, số HĐ NCC không trùng)
  2. Tạo stock_receipt:
     - receipt_type = 1 (Mua hàng)
     - source_document_id = invoice.id
     - Với mỗi dòng: tạo stock_receipt_line
  3. Cập nhật warehouse_inventory:
     - Tăng quantity_on_hand
     - Cập nhật average_cost_price (bình quân gia quyền)
  4. Tạo journal_voucher:
     - document_type = 'PI'
     - Dòng bút toán: Nợ 156 / Có 331 (theo tax config)
     - Dòng bút toán thuế: Nợ 1331 / Có 331 (nếu có thuế)
  5. Tạo supplier_payable:
     - original_amount = invoice.total_amount
     - amount_remaining = invoice.total_amount
     - due_date = invoice.due_date
  6. Cập nhật purchase_invoice: status = 2, is_posted = 1
  7. Cập nhật purchase_order_lines: quantity_received += qty
COMMIT
```

### 3.2 Nghiệp vụ Trả hàng mua — Trừ công nợ

```
BEGIN TRANSACTION
  1. Tạo stock_issue:
     - issue_type = 2 (Trả hàng mua)
     - Với mỗi dòng: tạo stock_issue_line với cost_price = average_cost_price
  2. Cập nhật warehouse_inventory: giảm quantity_on_hand
  3. Đảo bút toán: Nợ 331 / Có 156 (amount = return.total_amount)
  4. Cập nhật supplier_payable:
     - Tìm payable của hóa đơn gốc
     - Giảm amount_remaining
  5. Cập nhật purchase_return: status = 2
COMMIT
```

---

## 4. RÀNG BUỘC NGHIỆP VỤ (BUSINESS CONSTRAINTS)

### 4.1 Tính toàn vẹn số liệu

| Ràng buộc | Công thức kiểm tra |
|-----------|-------------------|
| Cân bằng bút toán | SUM(debit) = SUM(credit) trong cùng journal_voucher |
| Tổng hóa đơn | total_amount = subtotal + tax_amount |
| Công nợ nhất quán | SUM(supplier_payable.amount_remaining) = SUM(purchase_invoice.amount_remaining) theo NCC |
| Tồn kho không âm | quantity_on_hand ≥ 0 sau mọi giao dịch |
| Phân bổ thanh toán | SUM(allocation.amount) ≤ payment.amount |

### 4.2 Quy tắc số tài khoản

Bảng `accounting_event_mappings` cấu hình các cặp Nợ/Có. Hệ thống tra bảng này khi sinh bút toán — không hardcode trong code xử lý nghiệp vụ.

### 4.3 Xử lý hủy hóa đơn đã xác nhận

Hóa đơn đã xác nhận (status ≥ 2) không được sửa. Khi hủy:
1. Tạo bút toán đảo (reverse journal entry)
2. Tạo phiếu xuất kho hoàn (nếu đã nhập kho)
3. Xóa/đánh dấu hủy `supplier_payable` liên quan
4. Cập nhật `purchase_order_lines.quantity_received` (trừ về)

---

## 5. CÁC TRƯỜNG HỢP KIỂM THỬ (TEST CASES)

### TC-PUR-001: Tạo PO cơ bản

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Tạo PO với 2 dòng hàng, NCC hợp lệ | PO được tạo, status = 1 |
| 2 | Gửi NCC | Status → 2 |
| 3 | NCC xác nhận | Status → 3 |

### TC-PUR-002: Xác nhận hóa đơn mua ghi nợ NCC

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Tạo hóa đơn từ PO | HĐ status = 1 |
| 2 | Xác nhận hóa đơn | Status = 2 |
| 3 | Kiểm tra kho | stock_receipt được tạo, tồn kho tăng |
| 4 | Kiểm tra kế toán | journal_voucher được tạo: Nợ 156 / Có 331 |
| 5 | Kiểm tra công nợ | supplier_payable được tạo đúng amount |

### TC-PUR-003: Mua hàng tiền mặt

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Tạo HĐ, payment_method = tiền mặt | — |
| 2 | Xác nhận | Bút toán Nợ 156 / Có 111; KHÔNG tạo payable |
| 3 | Kiểm tra quỹ | cash_payment được tạo, fund_balance giảm |

### TC-PUR-004: Thanh toán một phần công nợ NCC

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Có hóa đơn 10,000,000 VND chưa trả | payable.amount_remaining = 10,000,000 |
| 2 | Tạo phiếu chi 6,000,000 VND | payment.amount = 6,000,000 |
| 3 | Phân bổ vào hóa đơn | payable.amount_paid = 6,000,000, remaining = 4,000,000, status = 2 |
| 4 | Kiểm tra bút toán | Nợ 331 / Có 111 = 6,000,000 |

### TC-PUR-005: Trả hàng mua — trừ công nợ

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Hóa đơn mua 100 cái, giá 50,000/cái | — |
| 2 | Trả 10 cái (hàng lỗi) | — |
| 3 | Xác nhận trả hàng | stock_issue: -10 cái; payable giảm 500,000; bút toán Nợ 331/Có 156 |

### TC-PUR-006: Không được nhận quá số lượng đặt

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | PO đặt 50 cái | — |
| 2 | Tạo HĐ nhận 60 cái | Cảnh báo / lỗi validation |

### TC-PUR-007: Giá vốn bình quân sau nhập nhiều lần

| Lần nhập | Số lượng | Giá/cái | Tồn sau | Giá vốn BQ |
|----------|---------|---------|---------|------------|
| Đầu kỳ (0) | — | — | 0 | 0 |
| Nhập 1 | 100 | 10,000 | 100 | 10,000 |
| Nhập 2 | 50 | 12,000 | 150 | 10,667 (làm tròn) |
| Nhập 3 | 200 | 9,000 | 350 | 9,762 |

Công thức: (100×10000 + 50×12000 + 200×9000) / 350 = 3,400,000 / 350 ≈ 9,714

### TC-PUR-008: Số hóa đơn NCC không được trùng

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Xác nhận HĐ với supplier_invoice_number = "HD001" | Thành công |
| 2 | Xác nhận HĐ khác của cùng NCC, số "HD001" | Lỗi: "Số HĐ NCC đã tồn tại" |

### TC-PUR-009: Hủy hóa đơn đã xác nhận

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Xác nhận HĐ 50 cái → kho +50 | — |
| 2 | Hủy HĐ | Tạo phiếu xuất kho hoàn -50; đảo bút toán; payable bị hủy |

### TC-PUR-010: Cảnh báo quá hạn thanh toán

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | HĐ due_date = ngày hôm qua | Hiển thị cảnh báo màu đỏ trong sổ công nợ |
| 2 | due_date = hôm nay hoặc ngày mai | Hiển thị cảnh báo màu vàng |

---

## 6. CHỈ SỐ HIỆU SUẤT (KPI)

| KPI | Công thức |
|-----|-----------|
| Tỷ lệ PO đúng hạn | PO nhận đủ đúng expected_receipt_date / tổng PO |
| Số ngày thanh toán bình quân (DPO) | SUM(ngày trả - ngày hóa đơn) / số hóa đơn đã trả |
| Giá mua trung bình | SUM(amount) / SUM(quantity) theo sản phẩm + kỳ |
| Tỷ lệ hóa đơn có trả hàng | Số HĐ có purchase_return / tổng HĐ |
| Tỷ lệ thanh toán đúng hạn | Phiếu chi có document_date ≤ due_date / tổng phiếu chi |
