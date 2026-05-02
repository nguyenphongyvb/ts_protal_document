# MODULE ACC — ĐẶC TẢ CHỨC NĂNG (Kế toán)
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:** Bổ sung ánh xạ sự kiện bán hàng dịch vụ (TK 5113); hạch toán phí vận chuyển mua hàng (2 phương án); hạch toán phụ cấp giao vận và hoa hồng kỹ thuật dịch vụ; bổ sung TK 5113 vào hệ thống tài khoản

---

## I. THUẬT NGỮ

*(Không đổi từ v1.1.2 — xem thêm TK 5113)*

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **TK 5111** | Doanh thu bán hàng hóa (thương mại) |
| **TK 5113** | **MỚI (làm rõ)** Doanh thu cung cấp dịch vụ — theo TT200/2014 |
| **Phí VC vào kho (into_stock)** | Phí vận chuyển mua hàng được cộng vào giá nhập kho (Dr 156) |
| **Phí VC vào chi phí (expense)** | Phí vận chuyển mua hàng được ghi vào chi phí phân phối (Dr 6411) |

---

## II. TỔNG QUAN

Module ACC quản lý kế toán theo **TT200/2014**.

**Điểm mới v1.1.3:**
1. **Bán hàng dịch vụ (TK 5113):**
   - Event riêng: `SALE_SERVICE_CASH/BANK/CREDIT` → Dr TK tiền, Cr 5113
   - Không có bút toán giá vốn (không xuất kho)
2. **Phí vận chuyển mua hàng:**
   - `PURCHASE_SHIPPING_INTO_STOCK`: Phí VC cộng vào Dr 156 (giá nhập kho)
   - `PURCHASE_SHIPPING_EXPENSE`: Phí VC vào Dr 6411 (chi phí)
3. **Lương NV giao vận và KT dịch vụ:**
   - `PAYROLL_DELIVERY_ALLOWANCE`: Dr 6422, Cr 334 (phụ cấp giao vận)
   - `PAYROLL_SERVICE_COMMISSION`: Dr 6411, Cr 334 (hoa hồng KT dịch vụ)
4. **COD nội bộ:**
   - `COD_RECEIVED_INTERNAL`: Dr 111, Cr 131 (thu tiền COD qua NV giao vận nội bộ)

---

## III. DANH SÁCH CHỨC NĂNG

*(Tất cả chức năng từ v1.1.2 giữ nguyên; bổ sung phần ánh xạ sự kiện)*

### 3.1 Hệ thống tài khoản *(cập nhật)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-COA-01 | Xem hệ thống tài khoản | Cây 4 cấp; bổ sung TK 5113 trong danh sách |
| ACC-COA-02 | Tạo tài khoản cấp 4 | TK tùy chỉnh dưới cấp 3 |
| ACC-COA-03 | Nhập số dư đầu kỳ | `acc_opening_balances` |
| ACC-COA-04 | Xem số dư tài khoản | Đầu kỳ + phát sinh + cuối kỳ |

### 3.2 Bút toán kế toán *(không đổi)*

### 3.3 Loại nghiệp vụ thủ công *(không đổi từ v1.1.2)*

### 3.4 Sổ cái *(không đổi)*

### 3.5 Báo cáo tài chính *(không đổi)*

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Phân cấp tài khoản 4 cấp *(không đổi từ v1.1.2)*

### 4.2 Ánh xạ sự kiện mở rộng (v1.1.3)

```
Sự kiện bán hàng THƯƠNG MẠI (sale_type=product):
  SALE_CASH          → Dr 111  Cr 5111   (tiền mặt)
  SALE_BANK          → Dr 112  Cr 5111   (ngân hàng)
  SALE_CREDIT        → Dr 131  Cr 5111   (công nợ)
  SALE_COST_OF_GOODS → Dr 632  Cr 156    (giá vốn hàng bán)

Sự kiện bán hàng DỊCH VỤ (sale_type=service) — MỚI:
  SALE_SERVICE_CASH   → Dr 111  Cr 5113  (tiền mặt — dịch vụ)
  SALE_SERVICE_BANK   → Dr 112  Cr 5113  (ngân hàng — dịch vụ)
  SALE_SERVICE_CREDIT → Dr 131  Cr 5113  (công nợ — dịch vụ)
  [KHÔNG có SALE_COST_OF_GOODS cho dịch vụ]

Sự kiện mua hàng:
  PURCHASE_CASH    → Dr 156/1331  Cr 111  (tiền mặt)
  PURCHASE_BANK    → Dr 156/1331  Cr 112  (ngân hàng)
  PURCHASE_CREDIT  → Dr 156/1331  Cr 331  (công nợ)

Sự kiện phí VC mua hàng — MỚI:
  PURCHASE_SHIPPING_INTO_STOCK → Dr 156  Cr 331/111/112  (phí VC vào giá nhập kho)
  PURCHASE_SHIPPING_EXPENSE    → Dr 6411 Cr 331/111/112  (phí VC vào chi phí)

Sự kiện lương — cập nhật:
  PAYROLL_POST_SALES     → Dr 641  Cr 334   (lương NVBH + hoa hồng KT)
  PAYROLL_POST_ADMIN     → Dr 642  Cr 334   (lương HC)
  PAYROLL_POST_LABOR     → Dr 622  Cr 334   (lương CN trực tiếp)
  PAYROLL_DELIVERY_ALLOW → Dr 6422 Cr 334   (MỚI — phụ cấp giao vận)
  PAYROLL_SERVICE_COMM   → Dr 641  Cr 334   (MỚI — hoa hồng KT dịch vụ)
  PAYROLL_SI_EMPLOYER    → Dr 641  Cr 3383  (BHXH phần CT)
  PAYROLL_TNCN           → Dr 334  Cr 3335  (Thuế TNCN)
  SALARY_PAYMENT_CASH    → Dr 334  Cr 111
  SALARY_PAYMENT_BANK    → Dr 334  Cr 112

Sự kiện vận chuyển — cập nhật:
  SHIPPING_COST_CREDIT → Dr 6411 Cr 331  (phí VC bên ngoài — nợ)
  SHIPPING_COST_CASH   → Dr 6411 Cr 111  (phí VC bên ngoài — TM)
  COD_RECEIVED_INTERNAL → Dr 111 Cr 131  (MỚI — COD thu qua NV nội bộ)
```

### 4.3 Nghiệp vụ bổ sung cần theo dõi (v1.1.3)

**Doanh thu dịch vụ khớp TK 5113:**
- Kiểm tra định kỳ: tổng `sal_sales_invoices.total_amount` (sale_type=service, is_posted=1) = sổ cái TK 5113

**Phí VC mua hàng vào kho vs chi phí:**
- Khi `shipping_cost_method='into_stock'`: Phí VC được cộng vào Dr 156; tổng Dr 156 tăng thêm `shipping_fee`
- Khi `shipping_cost_method='expense'`: Phí VC vào Dr 6411; tổng Dr 6411 tăng

**Hoa hồng KT dịch vụ:**
- Một phần của Dr 641 là hoa hồng KTV (không phải lương cơ bản)
- Bút toán Dr 641 Cr 334 bao gồm cả lương + service_commission

---

## V. PHÂN QUYỀN MODULE ACC

*(Không đổi từ v1.1.2)*

| Action | Permission code |
|--------|----------------|
| Xem sổ cái | `acc.general_ledger.view` |
| Tạo chứng từ thủ công | `acc.journal_voucher.create` |
| Ghi sổ chứng từ | `acc.journal_voucher.approve` |
| Hủy chứng từ | `acc.journal_voucher.delete` |
| Nhập số dư đầu kỳ | `acc.opening_balance.create` |
| Quản lý loại nghiệp vụ | `acc.transaction_type.manage` |
| Tạo TK cấp 4 | `acc.chart_of_accounts.create` |
| Xem báo cáo TC | `acc.report.view` |
| Xuất báo cáo TC | `acc.report.export` |
| Quản lý ánh xạ sự kiện | `acc.event_mapping.update` |
| Đóng kỳ kế toán | `acc.fiscal_period.close` |
