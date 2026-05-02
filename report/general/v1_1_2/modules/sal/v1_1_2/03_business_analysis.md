# MODULE SAL — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. PHÂN TÍCH CÁC NGHIỆP VỤ CHÍNH

### 1.1 Chu trình bán hàng đầy đủ

```
Đơn đặt hàng → Hóa đơn → Giao hàng → Thu tiền

Đơn đặt hàng (sal_sales_orders):
  - Đặt trước hàng: quantity_reserved += qty
  - Không ghi sổ kế toán

Hóa đơn (sal_sales_invoices):
  - Khi ghi sổ: giải phóng reservation, giảm tồn kho thực tế
  - Tạo công nợ phải thu (customer_receivables)
  - Journal: Dr 131, Cr 511+3331

Thu tiền (sal_customer_receipts):
  - Phân bổ vào từng hóa đơn
  - Cập nhật amount_paid, amount_remaining
  - Journal: Dr 111/112, Cr 131
```

### 1.2 Vấn đề phát hiện từ v3

| # | Vấn đề | Mức độ | Giải pháp v1.1 |
|---|--------|:------:|----------------|
| 1 | Thiếu liên kết `customer_receipts` ↔ `cash_receipts` | 🔴 | Thêm `cash_receipt_id` vào `sal_customer_receipts` |
| 2 | Không có cơ chế rollback kho khi hủy invoice | 🔴 | INVOICE_CANCELLED event → INV rollback |
| 3 | Thiếu `stock_receipt_id` trong `sales_returns` | 🟡 | Thêm cột + liên kết `inv_stock_receipts` |
| 4 | Thiếu bảng `sal_sales_return_lines` | 🟡 | Tạo bảng mới |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-SAL-01: Tạo và ghi sổ hóa đơn bán hàng

```
Actor: Nhân viên bán hàng
Steps:
  1. Tạo sal_sales_invoices (status=1, is_posted=0)
  2. Thêm sal_sales_invoice_lines
  3. Duyệt (status=2)
  4. Ghi sổ (is_posted=1, status=3):
     a. INSERT sal_customer_receivables
     b. INSERT bus_event_queue {INVOICE_POSTED}
     c. INSERT aud_module_queue {APPROVE, sal_sales_invoices, invoice_id}
  5. [Async - INV Handler]:
     INSERT inv_stock_issues (source_type=1, source_id=invoice_id)
     UPDATE inv_warehouse_inventory (quantity_on_hand -= qty)
  6. [Async - ACC Handler]:
     INSERT acc_journal_vouchers
     Dr 131 (total_amount), Cr 511 (subtotal), Cr 3331 (tax_amount)
```

### UC-SAL-02: Thu tiền khách hàng

```
Actor: Kế toán
Steps:
  1. Tạo sal_customer_receipts (payment_method, total_amount)
  2. Phân bổ vào hóa đơn: INSERT sal_customer_receipt_allocations
     - Tự động FIFO theo document_date
  3. UPDATE sal_customer_receivables:
     amount_paid += allocation.amount
     amount_remaining -= allocation.amount
  4. Nếu payment_method = TM:
     INSERT fnd_cash_receipts
     UPDATE sal_customer_receipts.cash_receipt_id = new_receipt.id
     INSERT bus_event_queue {CASH_RECEIVED}
  5. Cập nhật sal_sales_invoices.status:
     → 5 (TT 1 phần) hoặc 6 (Đã TT)
```

### UC-SAL-03: Xử lý trả hàng

```
Actor: Nhân viên bán hàng
Steps:
  1. Tạo sal_sales_returns (reason, return_date)
  2. Thêm sal_sales_return_lines (product, qty, unit_price)
  3. [INV] INSERT inv_stock_receipts (source_type=2, source_id=return_id)
  4. UPDATE sal_sales_returns.stock_receipt_id
  5. Hoàn tiền:
     a. Giảm công nợ: customer_receivable.amount_remaining -= return_amount
     b. Hoặc: tạo phiếu chi fnd_cash_payments
  6. [ACC] Journal đảo: Dr 511, Cr 131 (hoặc Dr 131, Cr 111)
```

---

## III. CÔNG THỨC KIỂM TRA CÔNG NỢ

```sql
-- Công nợ KH khớp TK 131?
SELECT
  cr.branch_id,
  SUM(cr.amount_remaining) AS book_receivable,
  gl.closing_debit - gl.closing_credit AS gl_balance_131,
  SUM(cr.amount_remaining) - (gl.closing_debit - gl.closing_credit) AS diff
FROM sal_customer_receivables cr
JOIN acc_general_ledger gl ON
  gl.branch_id = cr.branch_id AND gl.account_number = '131'
  AND gl.fiscal_year = YEAR(NOW()) AND gl.fiscal_period = MONTH(NOW())
WHERE cr.status NOT IN (3)  -- Không tính đã tất toán
GROUP BY cr.branch_id
HAVING ABS(diff) > 0.01;
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Ghi sổ hóa đơn khi tồn kho không đủ | 🔴 | Kiểm tra trước khi emit event; INV handler lock row |
| Phân bổ thanh toán cho hóa đơn đã hủy | 🔴 | Kiểm tra status != Hủy trước khi phân bổ |
| Công nợ âm do thanh toán thừa | 🟡 | CHECK constraint amount_remaining >= 0 |
| Trùng lặp event INVOICE_POSTED | 🟡 | INV handler kiểm tra source_id trước khi INSERT |
