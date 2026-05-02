# MODULE PUR — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. PHÂN TÍCH CÁC NGHIỆP VỤ CHÍNH

### 1.1 Chu trình mua hàng đầy đủ

```
PO → Hóa đơn mua → Nhập kho → Thanh toán

Purchase Order (pur_purchase_orders):
  - Ghi nhận nhu cầu, gửi NCC
  - Không ghi sổ kế toán, không ảnh hưởng kho

Hóa đơn mua (pur_purchase_invoices):
  - Khi ghi sổ: nhập kho + tạo công nợ phải trả
  - Journal: Dr 156+1331, Cr 331

Thanh toán (pur_supplier_payments):
  - Phân bổ vào từng hóa đơn
  - Journal: Dr 331, Cr 111/112
```

### 1.2 Vấn đề phát hiện từ v3

| # | Vấn đề | Mức độ | Giải pháp v1.1 |
|---|--------|:------:|----------------|
| 1 | Thiếu liên kết `supplier_payments` ↔ `cash_payments` | 🔴 | Thêm `cash_payment_id` |
| 2 | Thiếu bảng `pur_supplier_payment_allocations` | 🔴 | Tạo bảng phân bổ |
| 3 | Thiếu bảng `pur_purchase_return_lines` | 🟡 | Tạo bảng mới |
| 4 | Thiếu `stock_issue_id` trong `purchase_returns` | 🟡 | Thêm cột liên kết |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-PUR-01: Ghi sổ hóa đơn mua

```
Steps:
  1. pur_purchase_invoices.is_posted = 1, status = 3
  2. INSERT pur_supplier_payables
  3. INSERT bus_event_queue {PURCHASE_INVOICE_POSTED}
  4. INSERT aud_module_queue

  [INV Handler — async]:
  5. INSERT inv_stock_receipts (source_type=1, source_id=invoice_id)
  6. INSERT inv_stock_receipt_lines
  7. UPDATE inv_warehouse_inventory:
     quantity_on_hand += qty
     average_cost_price = (old_qty*old_avg + new_qty*unit_price) / (old_qty+new_qty)
  8. INSERT bus_event_queue {STOCK_RECEIPT_CONFIRMED}

  [ACC Handler — async]:
  9. Journal: Dr 156 (subtotal), Dr 1331 (tax), Cr 331 (total)
```

### UC-PUR-02: Thanh toán nhà cung cấp

```
Steps:
  1. INSERT pur_supplier_payments (supplier_id, total_amount, payment_method)
  2. INSERT pur_supplier_payment_allocations (invoice_id, amount)
  3. UPDATE pur_supplier_payables:
     amount_paid += allocation.amount
     amount_remaining -= allocation.amount
  4. Nếu payment_method = TM:
     INSERT fnd_cash_payments
     UPDATE pur_supplier_payments.cash_payment_id
     INSERT bus_event_queue {SUPPLIER_PAID}
  5. [ACC]: Dr 331, Cr 111
```

### UC-PUR-03: Trả hàng mua

```
Steps:
  1. INSERT pur_purchase_returns + pur_purchase_return_lines
  2. [INV] INSERT inv_stock_issues (source_type=2, source_id=return_id)
  3. UPDATE pur_purchase_returns.stock_issue_id
  4. Giảm công nợ: pur_supplier_payables.amount_remaining -= return_amount
  5. [ACC] Journal đảo: Dr 331, Cr 156
```

---

## III. KIỂM TRA CÔNG NỢ PHẢI TRẢ

```sql
-- Công nợ NCC khớp TK 331?
SELECT
  sp.branch_id,
  SUM(sp.amount_remaining) AS book_payable,
  gl.closing_credit - gl.closing_debit AS gl_balance_331,
  SUM(sp.amount_remaining) - (gl.closing_credit - gl.closing_debit) AS diff
FROM pur_supplier_payables sp
JOIN acc_general_ledger gl ON
  gl.branch_id = sp.branch_id AND gl.account_number = '331'
  AND gl.fiscal_year = YEAR(NOW()) AND gl.fiscal_period = MONTH(NOW())
WHERE sp.status NOT IN (3)
GROUP BY sp.branch_id
HAVING ABS(diff) > 0.01;
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Nhập kho 2 lần cùng 1 hóa đơn | 🔴 | INV handler check source_id trước khi INSERT stock_receipt |
| Thanh toán vượt quá công nợ | 🔴 | CHECK amount_remaining >= 0 + app validation |
| Tỷ giá thay đổi giữa nhập kho và thanh toán | 🟡 | Ghi nhận tỷ giá tại thời điểm giao dịch, chênh lệch vào TK 635/515 |
