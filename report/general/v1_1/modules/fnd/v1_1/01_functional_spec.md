# MODULE FND — ĐẶC TẢ CHỨC NĂNG (Quỹ tiền mặt & Ngân hàng)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. TỔNG QUAN

Module FND quản lý quỹ tiền mặt và tài khoản ngân hàng. Là đầu mối của tất cả giao dịch thu/chi tiền thực tế, liên kết với module SAL (thu từ khách) và PUR (chi cho nhà cung cấp). Số dư quỹ phải khớp với TK 111/112 trong kế toán.

---

## II. DANH SÁCH CHỨC NĂNG

### 2.1 Thu tiền mặt

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| FND-CR-01 | Tạo phiếu thu | `fnd_cash_receipts` |
| FND-CR-02 | Ghi sổ phiếu thu | Cập nhật `fnd_fund_balances`, ghi journal |
| FND-CR-03 | Hủy phiếu thu | Đảo journal, trừ số dư quỹ |
| FND-CR-04 | Liên kết nguồn | Tự động khi SAL tạo phiếu thu (cash_receipt_id) |

### 2.2 Chi tiền mặt

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| FND-CP-01 | Tạo phiếu chi | `fnd_cash_payments` |
| FND-CP-02 | Ghi sổ phiếu chi | Kiểm tra số dư đủ, cập nhật quỹ |
| FND-CP-03 | Hủy phiếu chi | Đảo journal, hoàn số dư |
| FND-CP-04 | Phê duyệt phiếu chi | Workflow duyệt trước khi ghi sổ |

### 2.3 Tạm ứng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| FND-ADV-01 | Tạo tạm ứng | Phiếu chi tạm ứng cho nhân viên |
| FND-ADV-02 | Quyết toán tạm ứng | `fnd_advance_settlements` — đối chiếu hóa đơn |
| FND-ADV-03 | Hoàn tạm ứng thừa | Nhân viên nộp lại tiền dư |

### 2.4 Đối chiếu ngân hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| FND-BR-01 | Tạo đối chiếu | `fnd_bank_reconciliations` theo kỳ |
| FND-BR-02 | Khớp giao dịch | Đánh dấu từng giao dịch đã khớp |
| FND-BR-03 | Ghi chú chênh lệch | Ghi nhận các khoản chênh lệch chờ xử lý |

### 2.5 Báo cáo quỹ

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| FND-RPT-01 | Sổ quỹ tiền mặt | Lịch sử thu/chi theo ngày |
| FND-RPT-02 | Tổng hợp thu/chi | Theo loại, theo tháng |
| FND-RPT-03 | Dự báo dòng tiền | Tổng hợp công nợ sắp đến hạn |

---

## III. QUY TẮC NGHIỆP VỤ

### 3.1 Kiểm tra số dư trước khi chi

```
Trước khi ghi sổ fnd_cash_payments:
  SELECT closing_balance FROM fnd_fund_balances
  WHERE branch_id = :bid AND fund_type = :type
  AND fiscal_year = :year AND fiscal_period = :month
  FOR UPDATE

  IF closing_balance < payment.amount THEN RAISE InsufficientFunds
```

### 3.2 Ràng buộc quỹ ↔ kế toán

```
fnd_fund_balances.closing_balance (fund_type=1, TM)
  = acc_general_ledger.balance WHERE account = '111'

Kiểm tra định kỳ qua view v_fund_vs_accounting_check
```

### 3.3 Nguồn gốc phiếu thu/chi

| receipt_type | Mô tả |
|-------------|-------|
| 1 | Thu công nợ KH (SAL) |
| 2 | Thu khác |
| 3 | Hoàn ứng từ nhân viên |

| payment_type | Mô tả |
|-------------|-------|
| 1 | Thanh toán NCC (PUR) |
| 2 | Trả lương (PRL) |
| 3 | Tạm ứng |
| 4 | Chi khác |

### 3.4 Tự động tạo fnd_cash_receipts khi SAL thu tiền

```
SAL tạo sal_customer_receipts (payment_method=1=TM):
  → INSERT fnd_cash_receipts
  → UPDATE sal_customer_receipts.cash_receipt_id
  → INSERT bus_event_queue (CASH_RECEIVED)
  → ACC: Dr 111, Cr 131
```

---

## IV. PHÂN QUYỀN MODULE FND

| Action | Permission code |
|--------|----------------|
| Xem phiếu thu/chi | `fnd.cash_receipt.view`, `fnd.cash_payment.view` |
| Tạo phiếu thu | `fnd.cash_receipt.create` |
| Tạo phiếu chi | `fnd.cash_payment.create` |
| Duyệt phiếu chi | `fnd.cash_payment.approve` |
| Ghi sổ | `fnd.cash_receipt.approve`, `fnd.cash_payment.approve` |
| Đối chiếu ngân hàng | `fnd.bank_reconciliation.create` |
| Xem báo cáo quỹ | `fnd.report.view` |
| Xuất báo cáo | `fnd.report.export` |
