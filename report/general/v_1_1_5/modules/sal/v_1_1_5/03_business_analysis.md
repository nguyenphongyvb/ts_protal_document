# MODULE SAL — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:** SAL-RT và SAL-AR được phân tích như 2 luồng nghiệp vụ độc lập; không có liên kết tự động giữa trả hàng và điều chỉnh công nợ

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
  - Tạo công nợ phải thu (nếu credit) → SAL-AR quản lý
  - Journal: Dr 131/111/112, Cr 5111; Dr 632, Cr 156

Giao hàng (shp_orders — khi delivery_type=delivery):
  - Tạo đơn vận chuyển sau ghi sổ

Thu tiền (sal_customer_receipts):
  - Phân bổ vào từng hóa đơn; cập nhật amount_paid → SAL-AR
```

### 1.2 Chu trình bán hàng DỊCH VỤ (sale_type = service)

```
Báo giá dịch vụ → Hóa đơn dịch vụ → Gắn KTV → Thu tiền

Hóa đơn dịch vụ (sal_sales_invoices, sale_type=service):
  - Khi ghi sổ: CHỈ hạch toán doanh thu; KHÔNG xuất kho
  - Journal: Dr 131/111/112, Cr 5113
  - Tạo công nợ (nếu credit) → SAL-AR quản lý
  - Gắn nhân viên kỹ thuật vào sal_invoice_technical_staff

Phân bổ doanh thu cho KTV:
  - revenue_share = total_amount × commission_rate
  - Dữ liệu này được PRL dùng để tính hoa hồng kỳ lương
```

### 1.3 Luồng SAL-RT (Trả hàng bán — ĐỘC LẬP)

```
Trả hàng THƯƠNG MẠI (sale_type=product):
  1. Tạo sal_sales_returns + sal_sales_return_lines
  2. [INV] INSERT inv_stock_receipts (nhập kho hàng trả)
  3. UPDATE sal_sales_returns.stock_receipt_id
  4. [ACC] Dr 5111, Cr 131; Dr 156, Cr 632 (đảo giá vốn)

Trả hàng DỊCH VỤ (sale_type=service):
  1. Tạo sal_sales_returns
  [KHÔNG tạo inv_stock_receipts]
  2. [ACC] Dr 5113, Cr 131/111/112

Điều chỉnh AR sau trả hàng (KHÔNG tự động):
  - Người dùng SAL-AR tạo bút toán điều chỉnh rõ ràng (SAL-AR-04)
  - Hoặc tạo phiếu hoàn tiền qua FND (SAL-CR-04 kiểu âm)
```

### 1.4 Luồng SAL-AR (Công nợ phải thu — ĐỘC LẬP)

```
Nguồn tạo công nợ:
  - Ghi sổ hóa đơn payment_method=credit → INSERT sal_customer_receivables

Nguồn giảm công nợ:
  - Thu tiền → sal_customer_receipt_allocations → UPDATE amount_paid
  - Bút toán điều chỉnh (SAL-AR-04) → điều chỉnh thủ công

Không nhận cập nhật tự động từ SAL-RT:
  - sal_sales_returns KHÔNG cập nhật sal_customer_receivables trực tiếp
  - Mỗi điều chỉnh AR phải có chứng từ đi kèm (auditability)
```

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
     a. INSERT sal_customer_receivables (nếu credit) → tạo công nợ trong SAL-AR
     b. INSERT bus_event_queue {SALE_CASH/BANK/CREDIT} → ACC: Dr 131/111/112, Cr 5111
     c. INSERT bus_event_queue {SALE_COST_OF_GOODS}    → ACC: Dr 632, Cr 156 (giá vốn)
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
     - Warehouse_id = NULL
     - Chọn technical_staff_id (NV kỹ thuật chính)
  2. Thêm sal_sales_invoice_lines (mô tả dịch vụ, đơn giá)
  3. Gắn NV kỹ thuật:
     INSERT sal_invoice_technical_staff:
       - role=main, staff_id=technical_staff_id, commission_rate=?
       - Thêm NV hỗ trợ (role=support) nếu có
     Kiểm tra: SUM(commission_rate) ≤ 1.0
  4. Ghi sổ (is_posted=1):
     a. INSERT sal_customer_receivables (nếu credit) → tạo công nợ trong SAL-AR
     b. INSERT bus_event_queue {SALE_SERVICE_CASH/BANK/CREDIT} → ACC: Dr 131/111/112, Cr 5113
     [KHÔNG INSERT inv_stock_issues]
  5. UPDATE sal_invoice_technical_staff.revenue_share = total_amount × commission_rate
```

### UC-SAL-03: Thu tiền khách hàng (SAL-CR)

```
Actor: Kế toán / Nhân viên thu ngân

Steps:
  1. Tạo sal_customer_receipts (customer_id, receipt_date, total_amount)
  2. INSERT sal_customer_receipt_allocations:
     - Phân bổ tiền vào từng sal_customer_receivables (FIFO theo due_date)
     - allocated_amount ≤ amount_remaining của mỗi receivable
  3. UPDATE sal_customer_receivables:
     - amount_paid += allocated_amount
     - amount_remaining = total_amount - amount_paid
     - status: 1→2 (một phần) hoặc 1/2→3 (đủ)
  4. Liên kết quỹ: INSERT fnd_cash_receipts (cash_receipt_id)
```

### UC-SAL-04: Tạo phiếu trả hàng (SAL-RT — Độc lập)

```
Actor: Nhân viên bán hàng (permission: sal.sales_return.create)

Trường hợp 1 — Hóa đơn THƯƠNG MẠI (sale_type=product):
  1. Tạo sal_sales_returns (invoice_id, return_date, reason)
  2. Thêm sal_sales_return_lines (product, qty, unit_price)
  3. BEGIN TX:
     a. [INV] INSERT inv_stock_receipts (nhập kho hàng trả)
     b. UPDATE sal_sales_returns.stock_receipt_id = :receipt_id
     c. INSERT bus_event_queue {SALE_RETURN_PRODUCT} → ACC: Dr 5111, Cr 131; Dr 156, Cr 632
  4. COMMIT
  5. [Thông báo cho SAL-AR] Tạo notification/task: "Có phiếu trả hàng #X cần điều chỉnh AR"

  Điều chỉnh AR (SAL-AR phụ trách — KHÔNG tự động):
  6. Nhân viên SAL-AR xem thông báo
  7. Tạo bút toán điều chỉnh qua SAL-AR-04 hoặc tạo phiếu hoàn tiền

Trường hợp 2 — Hóa đơn DỊCH VỤ (sale_type=service):
  1. Tạo sal_sales_returns (invoice_id, return_date, reason)
  [KHÔNG tạo inv_stock_receipts]
  2. INSERT bus_event_queue {SALE_RETURN_SERVICE} → ACC: Dr 5113, Cr 131/111/112
  3. [Thông báo cho SAL-AR] nếu cần điều chỉnh AR
```

### UC-SAL-05: Xem và quản lý công nợ (SAL-AR — Độc lập)

```
Actor: Kế toán (permission: sal.receivable.view)

Xem công nợ:
  SELECT
    cr.id, sp.name AS customer_name,
    cr.total_amount, cr.amount_paid, cr.amount_remaining,
    cr.due_date,
    DATEDIFF(CURDATE(), cr.due_date) AS overdue_days
  FROM sal_customer_receivables cr
  JOIN sys_profiles sp ON sp.id = cr.customer_id
  WHERE cr.branch_id = :branch_id
    AND cr.status != 4   -- Không hiển thị đã hủy
  ORDER BY cr.due_date ASC, cr.amount_remaining DESC

Điều chỉnh AR (permission: sal.receivable.adjust):
  - Nhập lý do và số tiền điều chỉnh
  - INSERT bus_event_queue {SAL_AR_ADJUSTED} → ACC: bút toán điều chỉnh
  - UPDATE sal_customer_receivables (amount_remaining)
```

### UC-SAL-06: Báo cáo doanh thu theo NV kỹ thuật (SAL-RPT-06)

```
Actor: Quản lý kinh doanh

Query:
  SELECT
    u.full_name AS technician_name, its.role,
    COUNT(DISTINCT its.invoice_id) AS service_invoice_count,
    SUM(its.revenue_share) AS allocated_service_revenue
  FROM sal_invoice_technical_staff its
  JOIN sal_sales_invoices i ON i.id = its.invoice_id
  JOIN usr_users u ON u.id = its.staff_id
  WHERE i.branch_id = :branch_id AND i.is_posted = 1
    AND i.sale_type = 'service'
    AND i.document_date BETWEEN :from AND :to
  GROUP BY its.staff_id, u.full_name, its.role
  ORDER BY allocated_service_revenue DESC
```

---

## III. SO SÁNH SAL-RT VÀ SAL-AR (v1.1.5)

| Tiêu chí | SAL-RT (Trả hàng bán) | SAL-AR (Công nợ phải thu) |
|----------|----------------------|--------------------------|
| Mục đích | Nhận hàng trả + hoàn tiền | Theo dõi & thu hồi nợ |
| Màn hình | Menu "Trả hàng" riêng | Menu "Công nợ KH" riêng |
| Quyền | `sal.sales_return.*` | `sal.receivable.*` |
| Tự động cập nhật nhau | **KHÔNG** | **KHÔNG** |
| Liên kết | Thông qua notification/task | Thông qua notification/task |
| Cập nhật AR | Không trực tiếp | Có (qua phiếu thu/bút toán) |

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| AR không được cập nhật sau trả hàng | 🔴 | Gửi notification cho nhân viên SAL-AR; dashboard hiển thị "Trả hàng chờ điều chỉnh AR" |
| Tổng commission_rate KTV vượt 100% | 🟡 | App warning; kiểm tra trước khi ghi sổ |
| Trả hàng dịch vụ tạo nhập kho | 🔴 | Validate sale_type trước INSERT inv_stock_receipts |
| Ghi sổ hóa đơn thương mại khi tồn kho không đủ | 🔴 | Kiểm tra tồn trước khi ghi sổ |
| Phân bổ thanh toán cho hóa đơn đã hủy | 🔴 | Kiểm tra status != Hủy trước khi phân bổ |
| Revenue_share sai do sửa total_amount sau ghi sổ | 🟡 | Hóa đơn không sửa sau ghi sổ; revenue_share đã cố định |
