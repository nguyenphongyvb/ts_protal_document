# MODULE ACC — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:** UC-ACC-04 (PAYROLL_POSTED) — tạo dòng journal riêng biệt cho delivery_allowance và service_commission thay vì gộp chung

---

## I. PHÂN TÍCH MÔ HÌNH KẾ TOÁN

### 1.1 Chuẩn kế toán áp dụng

TT200/2014/TT-BTC — Chế độ kế toán doanh nghiệp Việt Nam

### 1.2 Vấn đề phát hiện → v1.1.5

| # | Vấn đề trong v1.1.3 | Mức độ | Giải pháp v1.1.5 |
|---|---------------------|:------:|------------------|
| 1 | Dr 641 của PAYROLL_POSTED gộp basic_salary + delivery_allowance + service_commission vào 1 hoặc 2 dòng → khó đối chiếu | 🟡 | Tách thành các dòng riêng biệt với `description` định danh từng loại |
| 2 | Báo cáo chi phí lương không thể phân biệt "lương cơ bản" vs "hoa hồng KTV" từ sổ cái | 🟡 | Description rõ ràng trên từng journal entry |
| 3 | PRL audit trail khó đối chiếu với journal | 🟡 | Mỗi dòng journal có description khớp với tên trường trong payload PRL |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-ACC-01: Xử lý SALE_SERVICE_CREDIT

```
Trigger: bus_event_queue {SALE_SERVICE_CREDIT, invoice_id}
  payload: {invoice_id, total_amount, subtotal, tax_amount, sale_type='service'}

Handler ACC (atomic transaction):
  BEGIN TX
    Idempotency check: IF EXISTS acc_journal_vouchers WHERE source_type=2 AND source_id=:invoice_id
      ROLLBACK; RETURN

    INSERT acc_journal_vouchers (source_type=2, source_id=invoice_id, voucher_date=TODAY)
    INSERT acc_journal_entries:
      Dr 131: total_amount
      Cr 5113: subtotal          ← TK dịch vụ (KHÔNG phải 5111)
      Cr 3331: tax_amount
    UPDATE acc_general_ledger TK 131, 5113, 3331
    INSERT bus_processed_events
  COMMIT TX
```

### UC-ACC-02: Xử lý PURCHASE_SHIPPING_EXPENSE

```
Trigger: bus_event_queue {PURCHASE_SHIPPING_EXPENSE, invoice_id}
  payload: {invoice_id, shipping_fee, shipping_payment_method}

Handler ACC (atomic transaction):
  BEGIN TX
    Tra acc_event_mappings WHERE event_code='PURCHASE_SHIPPING_EXPENSE'
      AND payment_method = payload.shipping_payment_method
    INSERT acc_journal_entries:
      Dr 6411: shipping_fee    ← Chi phí phân phối
      Cr 331/111/112: shipping_fee (tùy payment_method)
    UPDATE acc_general_ledger
    INSERT bus_processed_events
  COMMIT TX
```

### UC-ACC-03: Xử lý COD_RECEIVED_INTERNAL

```
Trigger: bus_event_queue {COD_RECEIVED_INTERNAL, order_id}
  payload: {order_id, cod_amount, customer_id}

Handler ACC (atomic transaction):
  BEGIN TX
    Idempotency check: source_type=7 (SHP) + source_id=order_id
    INSERT acc_journal_entries:
      Dr 111: cod_amount   ← Tiền mặt NV nộp COD vào quỹ
      Cr 131: cod_amount   ← Giảm công nợ KH
    UPDATE acc_general_ledger TK 111, 131
    INSERT bus_processed_events
  COMMIT TX
```

### UC-ACC-04: Xử lý PAYROLL_POSTED — Tách dòng (v1.1.5)

```
Trigger: bus_event_queue {PAYROLL_POSTED, run_id}
  payload: {
    run_id, branch_id,
    basic_salary_sales,      -- Lương cơ bản NVBH + NVKT
    delivery_allowance,      -- Phụ cấp giao vận (TÁCH RIÊNG)
    service_commission,      -- Hoa hồng KTV dịch vụ (TÁCH RIÊNG)
    basic_salary_admin,      -- Lương HC/Quản lý
    basic_salary_labor,      -- Lương CN
    delivery_allowance_6422, -- Phụ cấp giao vận NV nội bộ (TK 6422)
    si_employer,             -- BHXH phần công ty
    total_net,               -- Tổng thực nhận
    si_employee,             -- BHXH NLĐ
    tncn                     -- Thuế TNCN
  }

Handler ACC (atomic transaction):
  BEGIN TX
    Idempotency check: source_type=5 (PRL) + source_id=run_id

    INSERT acc_journal_vouchers (source_type=5, source_id=run_id)
    voucher_id = LAST_INSERT_ID()

    -- === Dr lines — TÁCH BIỆT TỪNG LOẠI (v1.1.5) ===
    INSERT acc_journal_entries (voucher_id, line=1, debit='641',
      amount=basic_salary_sales, description='Lương cơ bản NVBH/NVKT')
    INSERT acc_journal_entries (voucher_id, line=2, debit='641',
      amount=delivery_allowance, description='Phụ cấp giao vận')    -- TÁCH RIÊNG
    INSERT acc_journal_entries (voucher_id, line=3, debit='641',
      amount=service_commission, description='Hoa hồng KTV dịch vụ')-- TÁCH RIÊNG
    INSERT acc_journal_entries (voucher_id, line=4, debit='641',
      amount=si_employer, description='BHXH phần công ty')
    INSERT acc_journal_entries (voucher_id, line=5, debit='642',
      amount=basic_salary_admin, description='Lương NVHC/Quản lý')
    INSERT acc_journal_entries (voucher_id, line=6, debit='622',
      amount=basic_salary_labor, description='Lương CN trực tiếp')
    INSERT acc_journal_entries (voucher_id, line=7, debit='6422',
      amount=delivery_allowance_6422, description='Phụ cấp giao vận NV nội bộ')

    -- === Cr lines ===
    INSERT acc_journal_entries (voucher_id, line=8, credit='334',
      amount=total_net + si_employee + tncn, description='Phải trả NLĐ')
    INSERT acc_journal_entries (voucher_id, line=9, credit='3383',
      amount=si_employer + si_employee, description='BHXH phải nộp')
    INSERT acc_journal_entries (voucher_id, line=10, credit='3335',
      amount=tncn, description='Thuế TNCN phải nộp')

    -- Kiểm tra cân bằng (assertion)
    ASSERT SUM(debit lines) = SUM(credit lines)

    -- Update sổ cái
    UPDATE acc_general_ledger for each TK above

    INSERT bus_processed_events
  COMMIT TX
```

### UC-ACC-05: Đóng kỳ kế toán

```
Actor: Kế toán trưởng (permission: acc.fiscal_period.close)

Steps:
  1. Kiểm tra không còn bút toán pending
  2. Kết chuyển doanh thu:
     Dr 5111 Cr 911   (hàng hóa)
     Dr 5113 Cr 911   (dịch vụ)
  3. Kết chuyển giá vốn và chi phí:
     Dr 911 Cr 632
     Dr 911 Cr 641 (tổng các dòng 641)
     Dr 911 Cr 642
     Dr 911 Cr 6411
     Dr 911 Cr 6422
     Dr 911 Cr 622
  4. Kết chuyển lãi/lỗ:
     Dr 911 Cr 4212 (lãi) hoặc Dr 4212 Cr 911 (lỗ)
  5. Đóng kỳ: UPDATE acc_general_ledger.is_closed = 1
```

---

## III. KIỂM TRA RÀNG BUỘC KẾ TOÁN

### 3.1 Doanh thu dịch vụ ↔ TK 5113

```sql
SELECT
  i.branch_id,
  SUM(i.subtotal)                                     AS sal_service_revenue,
  gl.period_credit - gl.opening_credit                AS gl_5113_period,
  SUM(i.subtotal) - (gl.period_credit - gl.opening_credit) AS diff
FROM sal_sales_invoices i
JOIN acc_general_ledger gl ON
  gl.branch_id = i.branch_id AND gl.account_number = '5113'
  AND gl.fiscal_year = YEAR(NOW()) AND gl.fiscal_period = MONTH(NOW())
WHERE i.sale_type = 'service' AND i.is_posted = 1
  AND YEAR(i.document_date) = YEAR(NOW()) AND MONTH(i.document_date) = MONTH(NOW())
GROUP BY i.branch_id
HAVING ABS(diff) > 0.01;
```

### 3.2 Chi lương delivery_allowance ↔ Dr 641

```sql
-- Kiểm tra tổng delivery_allowance trong journal khớp với PRL
SELECT
  pr.branch_id,
  SUM(prd.delivery_allowance) AS prl_delivery_allowance,
  SUM(je.amount)              AS acc_641_delivery,
  SUM(prd.delivery_allowance) - SUM(je.amount) AS diff
FROM prl_payroll_runs pr
JOIN prl_payroll_run_details prd ON prd.run_id = pr.id
JOIN acc_journal_vouchers jv ON jv.source_type=5 AND jv.source_id = pr.id
JOIN acc_journal_entries je ON je.voucher_id = jv.id
  AND je.debit_account = '641'
  AND je.description = 'Phụ cấp giao vận'   -- Dòng tách biệt (v1.1.5)
WHERE YEAR(pr.pay_date) = YEAR(NOW()) AND MONTH(pr.pay_date) = MONTH(NOW())
GROUP BY pr.branch_id
HAVING ABS(diff) > 0.01;
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Hóa đơn dịch vụ emit SALE_CREDIT thay vì SALE_SERVICE_CREDIT | 🔴 | Kiểm tra sale_type trước EMIT; unit test dispatch logic |
| Dr 641 delivery_allowance và service_commission bị gộp lại | 🔴 | Handler phải INSERT từng dòng riêng; không dùng SUM gộp |
| description của journal entry không nhất quán | 🟡 | Dùng hằng số (constants) trong code; không hard-code string |
| TK 5113 chưa có → lỗi INSERT journal | 🔴 | Seed TK 5113 vào acc_accounts; kiểm tra khi migrate |
| PAYROLL_POSTED tạo journal 2 lần (duplicate) | 🔴 | Idempotency: check source_type=PRL + source_id=run_id |
