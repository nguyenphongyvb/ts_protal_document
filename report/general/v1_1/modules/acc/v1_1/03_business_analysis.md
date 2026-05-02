# MODULE ACC — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. PHÂN TÍCH MÔ HÌNH KẾ TOÁN

### 1.1 Chuẩn kế toán áp dụng

Hệ thống tài khoản theo **Thông tư 200/2014/TT-BTC** — dành cho doanh nghiệp vừa và nhỏ Việt Nam.

### 1.2 Nguyên tắc ghi nhận tự động

```
Nguyên tắc: Kế toán không nhập liệu thủ công cho nghiệp vụ thông thường.
Tất cả bút toán được sinh từ sự kiện nghiệp vụ qua acc_event_mappings.
Kế toán chỉ can thiệp khi:
  - Điều chỉnh cuối kỳ
  - Kết chuyển
  - Sửa sai
```

### 1.3 Vấn đề phát hiện từ v3

| # | Vấn đề | Mức độ | Giải pháp v1.1 |
|---|--------|:------:|----------------|
| 1 | Không có bus_event_queue — không đảm bảo cross-module | 🔴 | Tạo bus_event_queue |
| 2 | Thiếu cơ chế ràng buộc quỹ↔GL, AR↔GL, kho↔GL | 🔴 | Views + batch reconciliation |
| 3 | Không có rollback journal khi hủy hóa đơn | 🔴 | INVOICE_CANCELLED event → reverse journal |
| 4 | Thiếu seed permissions cho module ACC | 🟡 | Bổ sung đầy đủ |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-ACC-01: Xử lý sự kiện INVOICE_POSTED

```
Trigger: bus_event_queue {INVOICE_POSTED, invoice_id, payload}

Handler ACC:
  1. Kiểm tra idempotency:
     IF EXISTS(SELECT 1 FROM acc_journal_vouchers
               WHERE source_type=2 AND source_id=:invoice_id AND is_posted=1)
     THEN RETURN

  2. Tra acc_event_mappings WHERE event_code='INVOICE_POSTED'
  3. Tính số tiền từ payload
  4. INSERT acc_journal_vouchers
  5. INSERT acc_journal_entries:
     Dr 131: total_amount
     Cr 511: subtotal
     Cr 3331: tax_amount
  6. Ghi sổ (is_posted=1):
     UPDATE acc_general_ledger:
       TK 131: period_debit += total_amount, closing_debit += total_amount
       TK 511: period_credit += subtotal, closing_credit += subtotal
       TK 3331: period_credit += tax_amount, closing_credit += tax_amount
  7. UPDATE bus_event_queue.status = 'processed'
```

### UC-ACC-02: Đóng kỳ kế toán

```
Tiền đề: Tất cả sự kiện trong kỳ đã xử lý (bus_event_queue.status=processed)
Steps:
  1. Chạy sp_reconcile_all(fiscal_year, fiscal_period, branch_id)
  2. Kiểm tra chênh lệch quỹ, AR, AP, kho → nếu > ngưỡng: cảnh báo
  3. Kết chuyển doanh thu/chi phí:
     Dr 511, Cr 911  (kết chuyển doanh thu)
     Dr 911, Cr 632  (kết chuyển giá vốn)
     Dr 911, Cr 641/642  (kết chuyển chi phí)
  4. Đánh dấu kỳ is_closed=1
  5. Không cho phép ghi bút toán mới vào kỳ đã đóng
```

### UC-ACC-03: Tạo bút toán thủ công

```
Actor: Kế toán trưởng
Steps:
  1. INSERT acc_journal_vouchers (source_type=1=Thủ công)
  2. INSERT acc_journal_entries (nhiều dòng Nợ/Có)
  3. Kiểm tra: SUM(debit) = SUM(credit) — nếu không: từ chối
  4. Duyệt → is_posted=1
  5. UPDATE acc_general_ledger
```

---

## III. BẢNG ÁNH XẠ SỰ KIỆN ĐẦY ĐỦ

| Event Code | Nợ (Dr) | Có (Cr) | Ghi chú |
|-----------|---------|---------|---------|
| INVOICE_POSTED | 131 (total) | 511 (subtotal), 3331 (tax) | Bán hàng |
| INVOICE_CANCELLED | 511, 3331 | 131 | Đảo bút toán |
| PURCHASE_INVOICE_POSTED | 156 (subtotal), 1331 (tax) | 331 (total) | Mua hàng |
| STOCK_ISSUE_CONFIRMED | 632 | 156 | Giá vốn |
| STOCK_RECEIPT_CONFIRMED | 156 | 331/111 | Nhập kho |
| CASH_RECEIVED | 111/112 | 131 | Thu tiền KH |
| SUPPLIER_PAID | 331 | 111/112 | Trả NCC |
| PAYROLL_POSTED | 6421 (gross), 6422 (BHXH CT) | 334 (net+si_emp), 3383 (BHXH CT), 3335 (PIT) | Lương |
| SALARY_PAID | 334 | 111/112 | Trả lương |

---

## IV. KIỂM TRA RÀNG BUỘC KẾ TOÁN

### 4.1 Views kiểm tra

```sql
-- Quỹ TM ↔ TK 111
CREATE VIEW v_fund_check AS
SELECT fb.branch_id, fb.closing_balance AS fund,
  gl.closing_debit - gl.closing_credit AS gl_111,
  fb.closing_balance - (gl.closing_debit - gl.closing_credit) AS diff
FROM fnd_fund_balances fb
JOIN acc_general_ledger gl ON
  gl.branch_id=fb.branch_id AND gl.account_number='111'
  AND gl.fiscal_year=fb.fiscal_year AND gl.fiscal_period=fb.fiscal_period
WHERE fb.fund_type=1;
```

### 4.2 Ngưỡng chênh lệch chấp nhận được

| Khoản mục | Ngưỡng cảnh báo |
|-----------|----------------|
| Quỹ TM | > 1,000đ |
| Công nợ KH (TK 131) | > 10,000đ |
| Công nợ NCC (TK 331) | > 10,000đ |
| Tồn kho (TK 156) | > 50,000đ |
| Lương NV (TK 334) | > 10,000đ |

---

## V. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Journal không cân bằng Dr≠Cr | 🔴 | CHECK constraint tại DB + app validation |
| Ghi bút toán vào kỳ đã đóng | 🔴 | Kiểm tra fiscal_period.is_closed trước khi ghi |
| Sự kiện xử lý 2 lần → journal trùng | 🔴 | Idempotency check source_type+source_id |
| GL không đồng bộ khi DB crash giữa chừng | 🟡 | Transaction bao quanh toàn bộ INSERT journal + UPDATE GL |
