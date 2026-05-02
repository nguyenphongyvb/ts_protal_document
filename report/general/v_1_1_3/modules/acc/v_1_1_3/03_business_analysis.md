# MODULE ACC — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:** Phân tích use cases bán hàng dịch vụ; phí VC mua hàng; COD nội bộ; phụ cấp giao vận và hoa hồng KT dịch vụ

---

## I. PHÂN TÍCH MÔ HÌNH KẾ TOÁN

### 1.1 Chuẩn kế toán áp dụng *(không đổi)*

TT200/2014/TT-BTC

### 1.2 Nguyên tắc ghi nhận tự động *(không đổi)*

### 1.3 Vấn đề phát hiện / bổ sung từ v1.1.2 → v1.1.3

| # | Vấn đề | Mức độ | Giải pháp v1.1.3 |
|---|--------|:------:|------------------|
| 1 | Bán hàng dịch vụ hạch toán vào TK 511 chung — sai TK | 🔴 | Tách riêng: TK 5111 (hàng hóa), TK 5113 (dịch vụ) |
| 2 | Phí VC mua hàng không được hạch toán | 🟡 | 2 event mới: `PURCHASE_SHIPPING_INTO_STOCK`, `PURCHASE_SHIPPING_EXPENSE` |
| 3 | COD nội bộ không có bút toán | 🔴 | Event mới: `COD_RECEIVED_INTERNAL` → Dr 111, Cr 131 |
| 4 | Phụ cấp giao vận không có TK riêng | 🟡 | `PAYROLL_DELIVERY_ALLOW` → Dr 6422, Cr 334 |
| 5 | Hoa hồng KT dịch vụ không có TK riêng | 🟡 | `PAYROLL_SERVICE_COMM` → Dr 641, Cr 334 |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-ACC-01: Xử lý sự kiện SALE_SERVICE_CREDIT (MỚI)

```
Trigger: bus_event_queue {SALE_SERVICE_CREDIT, invoice_id, payload}
  payload: {invoice_id, total_amount, subtotal, tax_amount, sale_type='service'}

Handler ACC:
  1. Idempotency check:
     IF EXISTS(SELECT 1 FROM acc_journal_vouchers
               WHERE source_type=2 AND source_id=:invoice_id AND is_posted=1)
     THEN RETURN

  2. Tra acc_event_mappings WHERE event_code='SALE_SERVICE_CREDIT'
  3. INSERT acc_journal_vouchers (source_type=2, source_id=invoice_id)
  4. INSERT acc_journal_entries:
     Dr 131: total_amount
     Cr 5113: subtotal              ← Doanh thu DỊCH VỤ (không phải 5111)
     Cr 3331: tax_amount
  5. UPDATE acc_general_ledger:
     TK 131: period_debit += total_amount
     TK 5113: period_credit += subtotal
     TK 3331: period_credit += tax_amount
  6. UPDATE bus_event_queue.status = 'processed'

  [KHÔNG xử lý SALE_COST_OF_GOODS — dịch vụ không xuất kho]
```

### UC-ACC-02: Xử lý phí VC mua hàng vào chi phí (MỚI)

```
Trigger: bus_event_queue {PURCHASE_SHIPPING_EXPENSE, invoice_id, payload}
  payload: {invoice_id, shipping_fee, shipping_payment_method='credit'}

Handler ACC:
  1. Tra acc_event_mappings WHERE event_code='PURCHASE_SHIPPING_EXPENSE'
     AND payment_method = payload.shipping_payment_method
  2. INSERT acc_journal_entries:
     Dr 6411: shipping_fee   ← Chi phí phân phối (VC mua hàng về kho)
     Cr 331:  shipping_fee   ← Phải trả NCC (hoặc Cr 111/112 nếu trả riêng)
  3. UPDATE acc_general_ledger:
     TK 6411: period_debit  += shipping_fee
     TK 331:  period_credit += shipping_fee
```

### UC-ACC-03: Xử lý COD nội bộ (MỚI)

```
Trigger: bus_event_queue {COD_RECEIVED_INTERNAL, order_id, payload}
  payload: {order_id, cod_amount, receipt_id, customer_id}

Handler ACC:
  1. INSERT acc_journal_entries:
     Dr 111: cod_amount     ← Tiền mặt nhận từ NV nộp COD
     Cr 131: cod_amount     ← Giảm công nợ KH (đã thanh toán tiền mặt khi nhận hàng)
  2. UPDATE acc_general_ledger
  3. Liên kết: source_type=7 (SHP), source_id=order_id
```

### UC-ACC-04: Xử lý lương bao gồm phụ cấp giao vận và hoa hồng KT (cập nhật)

```
Trigger: bus_event_queue {PAYROLL_POSTED, payroll_run_id, payload}
  payload: {
    run_id,
    total_gross_salary,
    total_delivery_allowance,
    total_service_commission,
    total_si_employer,
    total_net,
    total_si_employee,
    total_tncn
  }

Handler ACC (tạo 1 chứng từ với nhiều dòng):
  INSERT acc_journal_entries:
    Dr 641: SUM(gross_salary - delivery_allowance - service_commission)
                              ← Lương KD/HC cơ bản
    Dr 6422: SUM(delivery_allowance)   ← Phụ cấp giao vận (NV giao hàng nội bộ)
    Dr 641:  SUM(service_commission)   ← Hoa hồng KT dịch vụ
    Dr 641:  SUM(si_employer)          ← BHXH phần CT
    Cr 334:  SUM(net + si_employee + tncn) ← Phải trả NLD
    Cr 3383: SUM(si_employer + si_employee)← BHXH phải nộp
    Cr 3335: SUM(tncn)                     ← Thuế TNCN phải nộp

Kiểm tra cân bằng: Dr 641 + Dr 6422 + Dr 641(SI) = Cr 334 + Cr 3383 + Cr 3335
```

### UC-ACC-05: Đóng kỳ kế toán (cập nhật — bổ sung kết chuyển TK 5113)

```
Kết chuyển doanh thu cuối kỳ:
  Dr 5111, Cr 911   (kết chuyển doanh thu hàng hóa)
  Dr 5113, Cr 911   (kết chuyển doanh thu dịch vụ) ← MỚI
  Dr 911, Cr 632    (kết chuyển giá vốn)
  Dr 911, Cr 641/642/622/6411 (kết chuyển chi phí)
```

---

## III. BẢNG ÁNH XẠ SỰ KIỆN ĐẦY ĐỦ

*(Xem mục III trong 02_object_model.md)*

---

## IV. KIỂM TRA RÀNG BUỘC KẾ TOÁN (cập nhật)

### 4.1 Doanh thu dịch vụ ↔ TK 5113

```sql
CREATE OR REPLACE VIEW v_service_revenue_check AS
SELECT
  i.branch_id,
  SUM(i.subtotal)                                     AS sal_service_revenue,
  gl.period_credit - gl.opening_credit                 AS gl_5113_period,
  SUM(i.subtotal) - (gl.period_credit - gl.opening_credit) AS diff
FROM sal_sales_invoices i
JOIN acc_general_ledger gl ON
  gl.branch_id = i.branch_id
  AND gl.account_number = '5113'
  AND gl.fiscal_year   = YEAR(NOW())
  AND gl.fiscal_period = MONTH(NOW())
WHERE i.sale_type  = 'service'
  AND i.is_posted  = 1
  AND YEAR(i.document_date)  = YEAR(NOW())
  AND MONTH(i.document_date) = MONTH(NOW())
GROUP BY i.branch_id, gl.period_credit, gl.opening_credit
HAVING ABS(diff) > 0.01;
```

### 4.2 Các ràng buộc khác *(không đổi từ v1.1.2)*

*(Quỹ TM ↔ TK 111; AR ↔ TK 131; AP ↔ TK 331; Kho ↔ TK 156; Lương ↔ TK 334)*

---

## V. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Hóa đơn dịch vụ gọi event SALE_CREDIT thay vì SALE_SERVICE_CREDIT | 🔴 | Kiểm tra sale_type trước khi EMIT; unit test cho dispatch logic |
| Phí VC into_stock không cộng vào avg_cost trong INV | 🔴 | INV handler đọc `shipping_cost_method` từ payload; cộng khi into_stock |
| COD nội bộ tạo journal 2 lần (duplicate event) | 🔴 | Idempotency: check source_type=SHP + source_id=order_id trước INSERT |
| TK 5113 chưa có trong system → lỗi khi INSERT journal | 🔴 | Seed TK 5113 vào acc_accounts khi migrate |
| Dr 641 và Dr 6422 không phân biệt trong báo cáo | 🟡 | Report chi tiết bằng cách filter source TK; đủ chi tiết ở event_mappings |
