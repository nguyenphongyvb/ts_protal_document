# MODULE BÁN HÀNG — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. PHÂN TÍCH MỐI QUAN HỆ VỚI KẾ TOÁN

### 1.1 Bán hàng kích hoạt 2 sự kiện kế toán đồng thời

Khi xác nhận hóa đơn bán, hệ thống tạo **hai bút toán song song**:

**Bút toán 1 — Ghi nhận doanh thu:**

| payment_method | event_code | Nợ | Có | Ghi chú |
|----------------|-----------|:---:|:---:|---------|
| Ghi nợ KH | SALE_CREDIT | 131 | 511 | Tạo receivable |
| Tiền mặt | SALE_CASH | 111 | 511 | Không tạo receivable |
| Chuyển khoản | SALE_BANK | 112 | 511 | Không tạo receivable |

**Bút toán 2 — Ghi nhận giá vốn:**

| event_code | Nợ | Có | Ghi chú |
|-----------|:---:|:---:|---------|
| SALE_COST_OF_GOODS | 632 | 156 | Xuất kho hàng hóa |

**Bút toán 3 — Thu tiền (khi KH thanh toán sau):**

| event_code | Nợ | Có |
|-----------|:---:|:---:|
| CUSTOMER_PAYMENT_CASH | 111 | 131 |
| CUSTOMER_PAYMENT_BANK | 112 | 131 |

---

## 2. LOGIC TÍNH TOÁN

### 2.1 Tính tổng tiền hóa đơn bán

```
Với mỗi dòng hàng:
  base_amount       = quantity × unit_price
  discount_amount   = base_amount × discount_rate
  taxable_amount    = base_amount - discount_amount
  line_tax_amount   = taxable_amount × tax_rate
  line_amount       = taxable_amount + line_tax_amount

Hóa đơn:
  subtotal          = SUM(base_amount - discount_amount)
  discount_amount   = invoice_level_discount (nếu có)
  tax_amount        = SUM(line_tax_amount)
  total_amount      = subtotal - invoice_discount + tax_amount
  amount_remaining  = total_amount - amount_paid
```

### 2.2 Lấy giá vốn xuất kho

Khi xác nhận hóa đơn, mỗi dòng hàng ghi nhận:
```
sales_invoice_line.cost_price = warehouse_inventory.average_cost_price
    (tại thời điểm xuất, theo kho xuất và sản phẩm)

sales_invoice_line.cost_of_goods_amount = quantity × cost_price

Sau xuất:
  warehouse_inventory.quantity_on_hand -= quantity
  (average_cost_price không thay đổi khi xuất kho)
```

### 2.3 Lợi nhuận gộp trên hóa đơn

```
gross_revenue     = SUM(line.amount - line.tax_amount)  -- Doanh thu chưa thuế
cost_of_goods     = SUM(line.cost_of_goods_amount)
gross_profit      = gross_revenue - cost_of_goods
gross_margin_rate = gross_profit / gross_revenue × 100%
```

### 2.4 Tuổi nợ phải thu

```
days_outstanding = CURRENT_DATE - due_date (nếu > 0 là quá hạn)

Aging buckets:
  "Chưa đến hạn" : due_date >= today
  "1-30 ngày"    : 1 ≤ days_outstanding ≤ 30
  "31-60 ngày"   : 31 ≤ days_outstanding ≤ 60
  "61-90 ngày"   : 61 ≤ days_outstanding ≤ 90
  "> 90 ngày"    : days_outstanding > 90
```

### 2.5 Phân bổ thu tiền KH

Nguyên tắc: FIFO theo due_date (trả hóa đơn đến hạn sớm nhất trước)

```
remaining_receipt = customer_receipt.amount
sorted_receivables = CustomerReceivable
    WHERE customer_id = receipt.customer_id AND amount_remaining > 0
    ORDER BY due_date ASC

FOR receivable IN sorted_receivables:
    allocate = MIN(remaining_receipt, receivable.amount_remaining)
    receivable.amount_paid    += allocate
    receivable.amount_remaining -= allocate
    
    UPDATE sales_invoice: amount_paid += allocate, amount_remaining -= allocate
    UPDATE sales_invoice.status based on amount_remaining
    
    remaining_receipt -= allocate
    IF remaining_receipt == 0: BREAK

IF remaining_receipt > 0:
    -- Còn dư → ghi vào advance_receipts (thu trước)
```

### 2.6 Kiểm tra hạn mức tín dụng

```
credit_limit     = partner.credit_limit
current_debt     = SUM(customer_receivable.amount_remaining WHERE customer_id = X)
proposed_invoice = invoice.total_amount

IF payment_method = 3 (Ghi nợ) AND (current_debt + proposed_invoice) > credit_limit:
    → Cảnh báo (hoặc chặn tùy cấu hình)
```

---

## 3. PHÂN TÍCH NGHIỆP VỤ CHI TIẾT

### 3.1 Nghiệp vụ Bán hàng ghi nợ KH

```
BEGIN TRANSACTION
  1. Validate:
     - Tồn kho đủ (quantity_on_hand - reserved ≥ quantity)
     - KH không vượt hạn mức tín dụng (hoặc cảnh báo)
     - Dòng hàng hợp lệ (giá ≥ 0, SL > 0)
  2. Tạo stock_issue:
     - issue_type = 1 (Bán hàng)
     - Ghi cost_price = average_cost_price của từng sản phẩm
  3. Cập nhật warehouse_inventory:
     - quantity_on_hand -= quantity
     - reserved -= quantity (nếu có từ SO)
  4. Tạo journal_voucher #1 (Doanh thu):
     - Nợ 131 = total_amount
     - Có 511 = subtotal (không thuế)
     - Có 3331 = tax_amount (nếu có VAT)
  5. Tạo journal_voucher #2 (Giá vốn):
     - Nợ 632 = SUM(cost_of_goods_amount)
     - Có 156 = SUM(cost_of_goods_amount)
  6. Tạo customer_receivable:
     - original_amount = invoice.total_amount
     - due_date = tính theo payment_term
  7. Cập nhật sales_order_lines.quantity_delivered (nếu từ SO)
  8. Cập nhật invoice: status = 2, is_posted = 1
COMMIT
```

### 3.2 Nghiệp vụ Bán hàng tiền mặt tại quầy

```
BEGIN TRANSACTION
  1-3. Giống như trên (validate + xuất kho)
  4. Tạo journal_voucher #1:
     - Nợ 111 = total_amount
     - Có 511 = subtotal
  5. Tạo journal_voucher #2: giá vốn (giống như trên)
  6. Tạo cash_receipt → module Quỹ (NOT customer_receivable)
  7. Cập nhật fund_balance (TM)
COMMIT
```

---

## 4. RÀNG BUỘC NGHIỆP VỤ

### 4.1 Tính toàn vẹn số liệu

| Ràng buộc | Kiểm tra |
|-----------|---------|
| Cân bằng bút toán doanh thu | Nợ 131 = Có 511 + Có 3331 |
| Cân bằng bút toán giá vốn | Nợ 632 = Có 156 |
| Tổng tiền HĐ | subtotal - discount + tax = total |
| Công nợ nhất quán | receivable.amount_remaining = invoice.amount_remaining |
| Tồn kho không âm | quantity_on_hand ≥ 0 |

### 4.2 Xử lý hủy hóa đơn đã xác nhận

1. Tạo stock_receipt hoàn (nhập kho lại): quantity = - original_quantity
2. Cập nhật warehouse_inventory: +quantity
3. Tạo bút toán đảo: đảo chiều Nợ/Có cho cả 2 journal_vouchers
4. Xóa/hủy customer_receivable liên quan
5. Cập nhật sales_order_lines.quantity_delivered (-=)
6. invoice.status = 5 (Hủy)

---

## 5. CÁC TRƯỜNG HỢP KIỂM THỬ

### TC-SAL-001: Bán hàng cơ bản — tiền mặt

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Tạo HĐ: 2 sản phẩm, TM | HĐ nháp |
| 2 | Xác nhận | Status = 2; stock_issue tạo; 2 journal_vouchers tạo; cash_receipt tạo |
| 3 | Kiểm kho | quantity_on_hand giảm đúng số lượng |
| 4 | Kiểm kế toán | Nợ 111/Có 511 + Nợ 632/Có 156 |

### TC-SAL-002: Bán hàng ghi nợ KH + thu tiền sau

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Tạo HĐ ghi nợ 5,000,000 | — |
| 2 | Xác nhận | receivable.amount_remaining = 5,000,000 |
| 3 | Thu 3,000,000 | receipt phân bổ 3M; receivable.amount_remaining = 2,000,000; HĐ status = 3 |
| 4 | Thu 2,000,000 còn lại | receivable = 0; HĐ status = 4 |

### TC-SAL-003: Không cho phép bán quá tồn kho

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Tồn kho sản phẩm A = 10 | — |
| 2 | Tạo HĐ bán 15 cái A | Validation lỗi: "Không đủ tồn kho" |

### TC-SAL-004: Giá vốn tính đúng tại thời điểm xuất

| Lần nhập | SL | Giá | Tồn | Giá vốn BQ |
|----------|:--:|:---:|:---:|:----------:|
| Nhập 1 | 100 | 10,000 | 100 | 10,000 |
| Nhập 2 | 50 | 14,000 | 150 | 11,333 |
| Bán 30 | -30 | — | 120 | — |
| Giá vốn dòng bán = 30 × 11,333 = 340,000 VND |

### TC-SAL-005: Trả hàng bán — đảo bút toán

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | HĐ bán 100 cái, ghi nợ 10,000,000 | — |
| 2 | Trả 20 cái, phương thức trừ CN | stock_receipt +20; receivable giảm 2,000,000; bút toán đảo |

### TC-SAL-006: Vượt hạn mức tín dụng

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | KH có credit_limit = 10,000,000 | — |
| 2 | Nợ hiện tại = 8,000,000 | — |
| 3 | Tạo HĐ ghi nợ 3,000,000 | Cảnh báo: "Vượt hạn mức tín dụng" |

### TC-SAL-007: Hủy hóa đơn đã xác nhận

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | HĐ xác nhận, đã xuất 50 cái | — |
| 2 | Hủy HĐ | stock_receipt +50; journal đảo; receivable bị hủy |

### TC-SAL-008: Phân bổ thu tiền FIFO

| HĐ | Số tiền | Ngày đến hạn |
|----|---------|--------------|
| A | 3,000,000 | 01/05/2026 (sớm) |
| B | 5,000,000 | 15/05/2026 |
- Thu 4,000,000 → phân bổ: A = 3,000,000 (đủ), B = 1,000,000

### TC-SAL-009: Đơn hàng → nhiều hóa đơn

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | SO: 100 cái | — |
| 2 | HĐ1 từ SO: 60 cái | SO.quantity_delivered = 60 |
| 3 | HĐ2 từ SO: 40 cái | SO.quantity_delivered = 100; SO status = Hoàn thành |
| 4 | HĐ3 từ SO: 10 cái | Lỗi: vượt số lượng đặt |

### TC-SAL-010: Báo cáo lợi nhuận gộp

| Sản phẩm | Doanh thu | Giá vốn | Lợi nhuận gộp | Tỷ lệ |
|----------|-----------|---------|--------------|-------|
| A | 10,000,000 | 7,000,000 | 3,000,000 | 30% |
| B | 5,000,000 | 4,500,000 | 500,000 | 10% |

---

## 6. KPI BÁN HÀNG

| KPI | Công thức |
|-----|-----------|
| DSO (Days Sales Outstanding) | SUM(ngày thu - ngày HĐ) / số HĐ đã thu đủ |
| Tỷ lệ hóa đơn quá hạn | Số receivables quá hạn / tổng receivables × 100% |
| Gross margin | (Doanh thu - Giá vốn) / Doanh thu × 100% |
| Tỷ lệ trả hàng | Số phiếu trả hàng / tổng HĐ × 100% |
| Doanh thu bình quân/đơn | Tổng doanh thu / số hóa đơn |
| Tốc độ xử lý đơn hàng | Thời gian từ SO → HĐ xác nhận |
