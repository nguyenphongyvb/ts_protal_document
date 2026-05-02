# MODULE FND — ĐẶC TẢ CHỨC NĂNG (Quỹ tiền mặt & Ngân hàng)
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** Bỏ duyệt phiếu chi; thêm ngân hàng; bỏ tạm ứng; bỏ đối chiếu ngân hàng

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Phiếu thu (Cash Receipt)** | Chứng từ ghi nhận tiền vào quỹ hoặc tài khoản ngân hàng |
| **Phiếu chi (Cash Payment)** | Chứng từ ghi nhận tiền ra khỏi quỹ hoặc tài khoản ngân hàng |
| **Tiền mặt (Cash)** | Tiền mặt trong két, ghi vào TK 111 trong kế toán |
| **Ngân hàng (Bank)** | Tiền trong tài khoản ngân hàng doanh nghiệp, ghi vào TK 112 |
| **payment_method** | Phương thức: `cash` = tiền mặt; `bank` = chuyển khoản ngân hàng |
| **Số dư quỹ (Fund Balance)** | Tổng tiền hiện có trong quỹ TM hoặc TK NH tại một thời điểm |
| **Nguồn gốc phiếu** | Thông tin liên kết phiếu thu/chi với chứng từ gốc (hóa đơn bán/mua, lương...) |

---

## II. TỔNG QUAN

Module FND là đầu mối quản lý dòng tiền thực tế (tiền mặt và ngân hàng). **Số dư FND phải khớp với TK 111/112 trong kế toán.**

**Thay đổi v1.1.2:**
- ✅ Hỗ trợ cả **tiền mặt** và **ngân hàng** trong một phiếu thu/chi
- ❌ Bỏ workflow **phê duyệt phiếu chi** — ghi sổ trực tiếp
- ❌ Bỏ **tạm ứng** — tạm ứng được xử lý trong phiếu chi thông thường
- ❌ Bỏ **đối chiếu ngân hàng** — chỉ giữ báo cáo

---

## III. DANH SÁCH CHỨC NĂNG

### 3.1 Phiếu thu

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| FND-CR-01 | Tạo phiếu thu | Chọn `payment_method` (cash/bank) và tài khoản NH nếu bank |
| FND-CR-02 | Ghi sổ phiếu thu | Cập nhật số dư quỹ/NH; sinh journal |
| FND-CR-03 | Hủy phiếu thu | Đảo journal; trừ số dư |
| FND-CR-04 | Liên kết nguồn | Tự động từ SAL (thu KH), PRL (hoàn ứng NV) |

### 3.2 Phiếu chi

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| FND-CP-01 | Tạo phiếu chi | Chọn `payment_method` (cash/bank) và TK NH nếu bank |
| FND-CP-02 | Ghi sổ phiếu chi | Kiểm tra số dư đủ; cập nhật quỹ/NH; sinh journal |
| FND-CP-03 | Hủy phiếu chi | Đảo journal; hoàn số dư |

> **Bỏ FND-CP-04 (Phê duyệt phiếu chi):** Không cần workflow duyệt. Người tạo phiếu có quyền ghi sổ luôn.

### 3.3 Báo cáo quỹ

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| FND-RPT-01 | Sổ quỹ tiền mặt | Lịch sử thu/chi TM theo ngày |
| FND-RPT-02 | Sổ ngân hàng | Lịch sử thu/chi NH theo tài khoản |
| FND-RPT-03 | Tổng hợp thu/chi | Theo loại, theo tháng (cả TM + NH) |

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Phiếu thu/chi hỗ trợ tiền mặt và ngân hàng

```
Phiếu thu TM:
  → fnd_cash_receipts.payment_method = 'cash'
  → fnd_fund_balances.closing_balance += amount
  → ACC: Dr 111, Cr (nguồn)

Phiếu thu NH:
  → fnd_cash_receipts.payment_method = 'bank'
  → fnd_cash_receipts.bank_account_id = <account>
  → ACC: Dr 112, Cr (nguồn)

Phiếu chi TM:
  → fnd_cash_payments.payment_method = 'cash'
  → fnd_fund_balances.closing_balance -= amount (kiểm tra số dư)
  → ACC: Dr (mục đích), Cr 111

Phiếu chi NH:
  → fnd_cash_payments.payment_method = 'bank'
  → fnd_cash_payments.bank_account_id = <account>
  → ACC: Dr (mục đích), Cr 112
```

### 4.2 Kiểm tra số dư trước khi chi

```
Trước khi ghi sổ phiếu chi:
  IF payment_method = 'cash':
    SELECT closing_balance FROM fnd_fund_balances
    WHERE fund_type = 'cash' AND branch_id = :bid FOR UPDATE
    IF closing_balance < amount → RAISE InsufficientFunds
  
  IF payment_method = 'bank':
    Kiểm tra số dư TK ngân hàng (qua lịch sử giao dịch)
    Cảnh báo nếu không đủ nhưng không chặn (NH có thể thấu chi)
```

### 4.3 Nguồn gốc phiếu thu

| receipt_type | Mô tả | Sinh từ |
|:---:|-------|---------|
| 1 | Thu công nợ KH | SAL → sal_customer_receipts |
| 2 | Thu tiền khác | FND nhập tay |
| 3 | Thu từ PRL (hoàn ứng NV) | PRL → prl_advance_returns |

### 4.4 Nguồn gốc phiếu chi

| payment_type | Mô tả | Sinh từ |
|:---:|-------|---------|
| 1 | Thanh toán NCC | PUR → pur_supplier_payments |
| 2 | Trả lương | PRL → prl_payroll_runs |
| 3 | Chi phí khác | FND nhập tay |

> **Tạm ứng**: Không còn là chức năng riêng. Xử lý qua `payment_type = 3` (Chi phí khác) với ghi chú "Tạm ứng cho [tên NV]".

### 4.5 Ràng buộc quỹ ↔ kế toán

```
fnd_fund_balances.closing_balance (fund_type=cash) = TK 111 trong GL
fnd_fund_balances.closing_balance (fund_type=bank) = TK 112 trong GL
Kiểm tra qua: v_fund_vs_accounting_check (view đối chiếu)
```

---

## V. PHÂN QUYỀN MODULE FND

| Action | Permission code |
|--------|----------------|
| Xem phiếu thu | `fnd.cash_receipt.view` |
| Tạo phiếu thu | `fnd.cash_receipt.create` |
| Ghi sổ phiếu thu | `fnd.cash_receipt.approve` |
| Hủy phiếu thu | `fnd.cash_receipt.delete` |
| Xem phiếu chi | `fnd.cash_payment.view` |
| Tạo phiếu chi | `fnd.cash_payment.create` |
| Ghi sổ phiếu chi | `fnd.cash_payment.approve` |
| Hủy phiếu chi | `fnd.cash_payment.delete` |
| Xem báo cáo quỹ | `fnd.report.view` |
| Xuất báo cáo | `fnd.report.export` |
