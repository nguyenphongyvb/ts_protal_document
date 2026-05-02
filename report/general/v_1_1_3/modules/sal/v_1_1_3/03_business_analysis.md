# MODULE SAL — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:** Phân tích chi tiết 2 chu trình (thương mại / dịch vụ); use cases mới cho NV kỹ thuật; báo cáo doanh số NV kỹ thuật

---

## I. PHÂN TÍCH CÁC NGHIỆP VỤ CHÍNH

### 1.1 Chu trình bán hàng THƯƠNG MẠI (sale_type = product)

```
Báo giá → Hóa đơn → Giao hàng (tùy) → Thu tiền

Báo giá (sal_quotations, sale_type=product):
  - Đặt trước hàng: quantity_reserved += qty (nếu xác nhận báo giá)
  - Không ghi sổ kế toán

Hóa đơn (sal_sales_invoices, sale_type=product):
  - Khi ghi sổ: giảm tồn kho thực tế + ghi giá vốn
  - Tạo công nợ phải thu (nếu credit)
  - Journal: Dr 131/111/112, Cr 5111; Dr 632, Cr 156

Giao hàng (shp_orders — khi delivery_type=delivery):
  - Tạo đơn vận chuyển sau ghi sổ

Thu tiền (sal_customer_receipts):
  - Phân bổ vào từng hóa đơn; cập nhật amount_paid
```

### 1.2 Chu trình bán hàng DỊCH VỤ (sale_type = service)

```
Báo giá dịch vụ → Hóa đơn dịch vụ → Gắn KTV → Thu tiền

Báo giá dịch vụ (sal_quotations, sale_type=service):
  - KHÔNG đặt trước hàng (không liên quan kho)
  - Có thể gắn technical_staff_id dự kiến

Hóa đơn dịch vụ (sal_sales_invoices, sale_type=service):
  - Khi ghi sổ: CHỈ hạch toán doanh thu; KHÔNG xuất kho
  - Journal: Dr 131/111/112, Cr 5113
  - Gắn nhân viên kỹ thuật vào sal_invoice_technical_staff

Phân bổ doanh thu cho KTV:
  - revenue_share = total_amount × commission_rate
  - Dữ liệu này được PRL dùng để tính hoa hồng kỳ lương
```

### 1.3 Điểm cải tiến từ v1.1.2 → v1.1.3

| # | Vấn đề trong v1.1.2 | Mức độ | Giải pháp v1.1.3 |
|---|---------------------|:------:|------------------|
| 1 | Không phân biệt bán hàng hóa vs dịch vụ; luôn xuất kho | 🔴 | Thêm `sale_type`; chỉ xuất kho khi `product` |
| 2 | Hạch toán dịch vụ vào TK 511 (hàng hóa) — sai TK | 🔴 | Event riêng `SALE_SERVICE_*` → TK 5113 |
| 3 | Không có NV kỹ thuật tham gia giao dịch dịch vụ | 🟡 | Thêm `technical_staff_id` + bảng `sal_invoice_technical_staff` |
| 4 | Không thống kê doanh số NV kỹ thuật | 🟡 | SAL-RPT-06 + `revenue_share` trong `sal_invoice_technical_staff` |
| 5 | Không phân biệt tại chỗ vs vận chuyển | 🟡 | Thêm `delivery_type`; chỉ liên kết SHP khi `delivery` |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-SAL-01: Tạo và ghi sổ hóa đơn thương mại

```
Actor: Nhân viên bán hàng
sale_type = product

Steps:
  1. Tạo sal_sales_invoices (sale_type=product, status=1)
     - Bắt buộc: warehouse_id, sales_staff_id
     - Chọn delivery_type (at_place hoặc delivery)
  2. Thêm sal_sales_invoice_lines (các sản phẩm)
  3. Ghi sổ (is_posted=1):
     a. INSERT sal_customer_receivables (nếu credit)
     b. INSERT bus_event_queue {SALE_CASH/BANK/CREDIT}
        → ACC: Dr 131/111/112, Cr 5111
     c. INSERT bus_event_queue {SALE_COST_OF_GOODS}
        → ACC: Dr 632, Cr 156 (giá vốn)
     d. [Async] INV: INSERT inv_stock_issues
  4. Nếu delivery_type=delivery: hệ thống đề xuất tạo đơn SHP
```

### UC-SAL-02: Tạo và ghi sổ hóa đơn dịch vụ

```
Actor: Nhân viên kinh doanh
sale_type = service

Steps:
  1. Tạo sal_sales_invoices (sale_type=service, status=1)
     - Bắt buộc: sales_staff_id
     - Warehouse_id = NULL (dịch vụ không cần kho)
     - Chọn technical_staff_id (NV kỹ thuật chính)
  2. Thêm sal_sales_invoice_lines (mô tả dịch vụ, đơn giá)
  3. Gắn NV kỹ thuật:
     INSERT sal_invoice_technical_staff:
       - role=main, staff_id=technical_staff_id, commission_rate=?
       - Thêm NV hỗ trợ (role=support) nếu có
     Kiểm tra: SUM(commission_rate) ≤ 1.0
  4. Ghi sổ (is_posted=1):
     a. INSERT sal_customer_receivables (nếu credit)
     b. INSERT bus_event_queue {SALE_SERVICE_CASH/BANK/CREDIT}
        → ACC: Dr 131/111/112, Cr 5113
     [KHÔNG INSERT inv_stock_issues — không có hàng hóa vật chất]
  5. Tính revenue_share:
     UPDATE sal_invoice_technical_staff
     SET revenue_share = invoice.total_amount × commission_rate
     WHERE invoice_id = :id
```

### UC-SAL-03: Thu tiền khách hàng

*(Không thay đổi từ v1.1.2 — áp dụng cho cả product và service)*

### UC-SAL-04: Xử lý trả hàng

```
Actor: Nhân viên bán hàng

Trường hợp 1 — Hóa đơn THƯƠNG MẠI (sale_type=product):
  1. Tạo sal_sales_returns (reason, return_date)
  2. Thêm sal_sales_return_lines (product, qty, unit_price)
  3. [INV] INSERT inv_stock_receipts (nhập kho hàng trả)
  4. UPDATE sal_sales_returns.stock_receipt_id
  5. [ACC] Dr 5111, Cr 131; Dr 156, Cr 632 (đảo giá vốn)

Trường hợp 2 — Hóa đơn DỊCH VỤ (sale_type=service):
  1. Tạo sal_sales_returns (reason, return_date)
  [KHÔNG tạo inv_stock_receipts — không có hàng để nhận lại]
  2. Hoàn tiền hoặc giảm công nợ
  3. [ACC] Dr 5113, Cr 131/111/112
```

### UC-SAL-05: Báo cáo doanh thu theo NV kỹ thuật (MỚI)

```
Actor: Quản lý kinh doanh / Kế toán

Query:
  SELECT
    u.full_name AS technician_name,
    SUM(its.revenue_share) AS total_service_revenue,
    COUNT(DISTINCT its.invoice_id) AS invoice_count,
    SUM(CASE WHEN i.payment_method='cash' THEN its.revenue_share ELSE 0 END) AS cash_revenue,
    SUM(CASE WHEN i.payment_method='credit' THEN its.revenue_share ELSE 0 END) AS credit_revenue
  FROM sal_invoice_technical_staff its
  JOIN sal_sales_invoices i ON i.id = its.invoice_id
  JOIN usr_users u ON u.id = its.staff_id
  WHERE i.sale_type = 'service'
    AND i.is_posted = 1
    AND i.branch_id = :branch_id
    AND i.document_date BETWEEN :from AND :to
  GROUP BY its.staff_id, u.full_name
  ORDER BY total_service_revenue DESC;
```

---

## III. CÔNG THỨC KIỂM TRA CÔNG NỢ

```sql
-- Công nợ KH khớp TK 131? (giữ nguyên — áp dụng cả product và service)
SELECT
  cr.branch_id,
  SUM(cr.amount_remaining) AS book_receivable,
  gl.closing_debit - gl.closing_credit AS gl_balance_131,
  SUM(cr.amount_remaining) - (gl.closing_debit - gl.closing_credit) AS diff
FROM sal_customer_receivables cr
JOIN acc_general_ledger gl ON
  gl.branch_id = cr.branch_id AND gl.account_number = '131'
  AND gl.fiscal_year = YEAR(NOW()) AND gl.fiscal_period = MONTH(NOW())
WHERE cr.status NOT IN (3)
GROUP BY cr.branch_id
HAVING ABS(diff) > 0.01;

-- Doanh thu dịch vụ khớp TK 5113?
SELECT
  i.branch_id,
  SUM(i.subtotal) AS book_service_revenue,
  gl.closing_credit - gl.opening_credit AS gl_5113,
  SUM(i.subtotal) - (gl.closing_credit - gl.opening_credit) AS diff
FROM sal_sales_invoices i
JOIN acc_general_ledger gl ON
  gl.branch_id = i.branch_id AND gl.account_number = '5113'
  AND gl.fiscal_year = YEAR(NOW()) AND gl.fiscal_period = MONTH(NOW())
WHERE i.sale_type = 'service'
  AND i.is_posted = 1
  AND YEAR(i.document_date) = YEAR(NOW())
  AND MONTH(i.document_date) = MONTH(NOW())
GROUP BY i.branch_id
HAVING ABS(diff) > 0.01;
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Ghi sổ hóa đơn thương mại khi tồn kho không đủ | 🔴 | Kiểm tra tồn trước khi ghi sổ; INV handler lock row |
| Hóa đơn dịch vụ nhưng vẫn tạo xuất kho | 🔴 | Kiểm tra sale_type trước EMIT event; constraint app layer |
| Tổng commission_rate KTV vượt 100% | 🟡 | App warning; CHECK constraint tại trigger |
| Revenue_share sai do sửa total_amount sau ghi sổ | 🟡 | Hóa đơn không sửa sau ghi sổ → revenue_share đã fix |
| NV kỹ thuật được gắn vào hóa đơn thương mại | 🟡 | Validate sale_type=service trước INSERT technical_staff |
| Trả hàng dịch vụ tạo nhập kho | 🟡 | Validate sale_type trước INSERT inv_stock_receipts |
| Phân bổ thanh toán cho hóa đơn đã hủy | 🔴 | Kiểm tra status != Hủy trước khi phân bổ |
