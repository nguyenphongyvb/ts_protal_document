# MODULE ACC — ĐẶC TẢ CHỨC NĂNG (Kế toán)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. TỔNG QUAN

Module ACC quản lý toàn bộ hệ thống kế toán theo chuẩn **TT200/2014** của Bộ Tài chính Việt Nam. Dữ liệu được sinh tự động từ các sự kiện nghiệp vụ qua `bus_event_queue` và `acc_event_mappings`, giảm thiểu nhập liệu thủ công.

---

## II. DANH SÁCH CHỨC NĂNG

### 2.1 Hệ thống tài khoản

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-COA-01 | Quản lý tài khoản | CRUD `acc_accounts` — hệ thống tài khoản TT200 |
| ACC-COA-02 | Nhập số dư đầu kỳ | `acc_opening_balances` theo kỳ kế toán |
| ACC-COA-03 | Xem số dư tài khoản | Số dư đầu kỳ + phát sinh + cuối kỳ |

### 2.2 Bút toán kế toán

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-JV-01 | Tạo bút toán thủ công | `acc_journal_vouchers` + `acc_journal_entries` |
| ACC-JV-02 | Ghi sổ bút toán | Kiểm tra cân bằng Dr = Cr, cập nhật GL |
| ACC-JV-03 | Hủy bút toán | Tạo bút toán đảo |
| ACC-JV-04 | Xem lịch sử bút toán | Theo tài khoản / kỳ / nguồn |

### 2.3 Sổ cái

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-GL-01 | Xem sổ cái | `acc_general_ledger` theo tài khoản + kỳ |
| ACC-GL-02 | Cân đối kế toán | Bảng tổng hợp số dư tất cả tài khoản |
| ACC-GL-03 | Đối chiếu GL | So sánh phân hệ (AR/AP/Kho) với GL |

### 2.4 Ánh xạ sự kiện tự động

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-EM-01 | Quản lý ánh xạ | CRUD `acc_event_mappings` |
| ACC-EM-02 | Xem lịch sử xử lý | Bút toán nào được tạo từ sự kiện nào |

### 2.5 Báo cáo tài chính

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-RPT-01 | Bảng cân đối kế toán | Tài sản / Nguồn vốn tại thời điểm |
| ACC-RPT-02 | Báo cáo KQKD | Doanh thu / Chi phí / Lợi nhuận |
| ACC-RPT-03 | Báo cáo lưu chuyển tiền tệ | Dòng tiền hoạt động/đầu tư/tài chính |
| ACC-RPT-04 | Bảng cân đối phát sinh | Tổng phát sinh Nợ/Có theo tài khoản |
| ACC-RPT-05 | Nhật ký chứng từ | Liệt kê bút toán theo ngày |

---

## III. QUY TẮC NGHIỆP VỤ

### 3.1 Xử lý sự kiện tự động

```
bus_event_queue → Scheduler đọc → acc_event_mappings lookup → tạo acc_journal_vouchers

Cấu trúc acc_event_mappings:
  event_code         VARCHAR(100)  — ví dụ: INVOICE_POSTED
  debit_account      VARCHAR(10)   — TK Nợ
  credit_account     VARCHAR(10)   — TK Có
  amount_formula     VARCHAR(255)  — công thức tính số tiền
  conditions         TEXT          — JSON điều kiện áp dụng
```

### 3.2 Ánh xạ sự kiện tiêu biểu

| Sự kiện | Nợ | Có | Ghi chú |
|---------|----|----|---------|
| INVOICE_POSTED | 131 | 511, 3331 | Bán hàng |
| STOCK_ISSUE_CONFIRMED | 632 | 156 | Giá vốn |
| PURCHASE_INVOICE_POSTED | 156, 1331 | 331 | Mua hàng |
| STOCK_RECEIPT_CONFIRMED | 156 | 331/111 | Nhập kho |
| CASH_RECEIVED | 111 | 131 | Thu tiền KH |
| SUPPLIER_PAID | 331 | 111 | Trả tiền NCC |
| PAYROLL_POSTED | 334 | 111/112 | Trả lương |

### 3.3 Ràng buộc bút toán

- Mỗi bút toán phải cân bằng: `SUM(debit) = SUM(credit)`
- Bút toán đã ghi sổ không thể sửa — chỉ được đảo bút toán
- Không được ghi sổ vào kỳ đã đóng (`fiscal_period.is_closed = 1`)

### 3.4 Kỳ kế toán

- Năm tài chính: tháng 1 → tháng 12
- Đóng kỳ: kiểm tra số dư 0 trước khi đóng
- Kết chuyển cuối năm: Dr 911, Cr các TK chi phí; Dr các TK doanh thu, Cr 911

---

## IV. PHÂN QUYỀN MODULE ACC

| Action | Permission code |
|--------|----------------|
| Xem sổ cái | `acc.general_ledger.view` |
| Tạo bút toán | `acc.journal_voucher.create` |
| Ghi sổ bút toán | `acc.journal_voucher.approve` |
| Hủy bút toán | `acc.journal_voucher.delete` |
| Nhập số dư đầu kỳ | `acc.opening_balance.create` |
| Xem báo cáo TC | `acc.report.view` |
| Xuất báo cáo TC | `acc.report.export` |
| Quản lý ánh xạ | `acc.event_mapping.update` |
