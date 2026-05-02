# MODULE ACC — ĐẶC TẢ CHỨC NĂNG (Kế toán)
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- PAYROLL_POSTED: tách `delivery_allowance` và `service_commission` thành **2 dòng Dr 641 riêng biệt** trong bút toán lương; mỗi dòng có `description` định danh rõ ràng thay vì gộp vào một dòng Dr 641 chung

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **TK 5111** | Doanh thu bán hàng hóa (thương mại) |
| **TK 5113** | Doanh thu cung cấp dịch vụ — theo TT200/2014 |
| **Phí VC vào kho (into_stock)** | Phí vận chuyển mua hàng được cộng vào giá nhập kho (Dr 156) |
| **Phí VC vào chi phí (expense)** | Phí vận chuyển mua hàng được ghi vào chi phí phân phối (Dr 6411) |
| **Dòng bút toán riêng biệt** | Mỗi thành phần lương (cơ bản, phụ cấp, hoa hồng) tạo 1 dòng `acc_journal_entries` riêng với `description` mô tả rõ nguồn gốc |

---

## II. TỔNG QUAN

Module ACC quản lý kế toán theo **TT200/2014**.

**Điểm mới v1.1.5:**
- **PAYROLL_POSTED — tách dòng bút toán lương:**
  - `delivery_allowance` → **1 dòng Dr 641 riêng** (description = "Phụ cấp giao vận"), không gộp vào lương cơ bản
  - `service_commission` → **1 dòng Dr 641 riêng** (description = "Hoa hồng KTV dịch vụ"), không gộp vào lương cơ bản
  - Lý do: tách biệt để dễ đối chiếu với PRL, báo cáo chi phí nhân sự, và audit từng loại khoản chi

---

## III. DANH SÁCH CHỨC NĂNG

### 3.1 Hệ thống tài khoản

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-COA-01 | Xem hệ thống tài khoản | Cây 4 cấp; bao gồm TK 5111, 5113, 6411, 6422 |
| ACC-COA-02 | Tạo tài khoản cấp 4 | TK tùy chỉnh dưới cấp 3 |
| ACC-COA-03 | Nhập số dư đầu kỳ | `acc_opening_balances` |
| ACC-COA-04 | Xem số dư tài khoản | Đầu kỳ + phát sinh + cuối kỳ |

### 3.2 Bút toán kế toán

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-JV-01 | Xem bút toán | Danh sách theo kỳ/module/loại |
| ACC-JV-02 | Tạo bút toán thủ công | Dùng acc_transaction_types để template |
| ACC-JV-03 | Ghi sổ bút toán | Cập nhật acc_general_ledger |
| ACC-JV-04 | Hủy bút toán | Tạo bút toán đảo |

### 3.3 Sổ cái

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-GL-01 | Xem sổ cái | Theo TK, theo kỳ, theo chi nhánh |
| ACC-GL-02 | Đối chiếu số dư | Kiểm tra khớp AR, AP, kho, quỹ |

### 3.4 Báo cáo tài chính

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| ACC-RPT-01 | Bảng cân đối kế toán | B01 |
| ACC-RPT-02 | Kết quả hoạt động kinh doanh | B02 |
| ACC-RPT-03 | Báo cáo lưu chuyển tiền tệ | B03 |
| ACC-RPT-04 | Đóng kỳ kế toán | Kết chuyển TK doanh thu/chi phí → 911 |

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Phân cấp tài khoản 4 cấp

```
Cấp 1: Nhóm tài khoản (1, 2, 3, 4, 5, 6, 7, 8, 9)
Cấp 2: TK tổng hợp (111, 112, 131, 156, 331, 334, 511...)
Cấp 3: TK chi tiết (5111, 5113, 6411, 6422...)
Cấp 4: TK tùy chỉnh (do doanh nghiệp tự thêm)
```

### 4.2 Ánh xạ sự kiện đầy đủ

```
Sự kiện bán hàng THƯƠNG MẠI:
  SALE_CASH          → Dr 111  Cr 5111
  SALE_BANK          → Dr 112  Cr 5111
  SALE_CREDIT        → Dr 131  Cr 5111
  SALE_COST_OF_GOODS → Dr 632  Cr 156
  SALE_RETURN_CASH   → Dr 5111 Cr 111
  SALE_RETURN_CREDIT → Dr 5111 Cr 131

Sự kiện bán hàng DỊCH VỤ:
  SALE_SERVICE_CASH   → Dr 111  Cr 5113
  SALE_SERVICE_BANK   → Dr 112  Cr 5113
  SALE_SERVICE_CREDIT → Dr 131  Cr 5113
  SALE_SERVICE_RETURN → Dr 5113 Cr 131/111

Sự kiện mua hàng:
  PURCHASE_CASH    → Dr 156  Cr 111
  PURCHASE_BANK    → Dr 156  Cr 112
  PURCHASE_CREDIT  → Dr 156  Cr 331
  PURCHASE_VAT_INPUT → Dr 1331 Cr 331
  PURCHASE_RETURN  → Dr 331  Cr 156
  PURCHASE_SHIPPING_INTO_STOCK → Dr 156  Cr 331/111/112
  PURCHASE_SHIPPING_EXPENSE    → Dr 6411 Cr 331/111/112

Sự kiện lương (cập nhật v1.1.5 — dòng tách biệt):
  PAYROLL_POSTED → Tạo bút toán với CÁC DÒNG RIÊNG:
    Dr 641 (lương cơ bản NVBH/NVKT)     — dòng 1
    Dr 641 (delivery_allowance)           — dòng 2 (TÁCH RIÊNG — v1.1.5)
    Dr 641 (service_commission)           — dòng 3 (TÁCH RIÊNG — v1.1.5)
    Dr 641 (BHXH phần CT)                 — dòng 4
    Dr 642 (lương HC/Quản lý)             — dòng 5
    Dr 622 (lương CN trực tiếp)           — dòng 6
    Dr 6422 (phụ cấp giao vận NV VC)     — dòng 7
    Cr 334  (tổng phải trả NLĐ)
    Cr 3383 (BHXH phải nộp)
    Cr 3335 (Thuế TNCN phải nộp)

  SALARY_PAYMENT_CASH → Dr 334 Cr 111
  SALARY_PAYMENT_BANK → Dr 334 Cr 112

Sự kiện vận chuyển:
  SHIPPING_COST_CREDIT → Dr 6411 Cr 331
  SHIPPING_COST_CASH   → Dr 6411 Cr 111
  COD_RECEIVED_INTERNAL → Dr 111 Cr 131

Sự kiện kho:
  STOCK_RECEIPT_CONFIRMED → Dr 156 Cr 331/111
  STOCK_ISSUE_CONFIRMED   → Dr 632 Cr 156
  STOCK_RECEIPT_REVERSED  → Đảo Dr/Cr
  STOCK_ADJUSTMENT_UP     → Dr 156 Cr 711
  STOCK_ADJUSTMENT_DOWN   → Dr 632 Cr 156

Sự kiện quỹ:
  CASH_RECEIVED → Dr 111/112 Cr 131
  CASH_PAID     → Dr 331 Cr 111/112
```

### 4.3 Quy tắc PAYROLL_POSTED — Tách dòng (v1.1.5)

```
Payload PAYROLL_POSTED {
  run_id, branch_id,
  basic_salary_sales,         ← Lương cơ bản NVBH + NVKT
  delivery_allowance,         ← Phụ cấp giao vận (riêng biệt)
  service_commission,         ← Hoa hồng KTV dịch vụ (riêng biệt)
  basic_salary_admin,         ← Lương HC
  basic_salary_labor,         ← Lương CN
  delivery_allowance_6422,    ← Phụ cấp giao vận loại 6422
  si_employer,                ← BHXH phần CT
  total_net,                  ← Tổng thực nhận NLĐ
  si_employee,                ← BHXH phần NLĐ
  tncn                        ← Thuế TNCN
}

Handler tạo acc_journal_vouchers với các acc_journal_entries:
  Row 1: Dr 641 = basic_salary_sales;     description = 'Lương cơ bản NVBH/NVKT'
  Row 2: Dr 641 = delivery_allowance;     description = 'Phụ cấp giao vận'
  Row 3: Dr 641 = service_commission;     description = 'Hoa hồng KTV dịch vụ'
  Row 4: Dr 641 = si_employer;            description = 'BHXH phần công ty'
  Row 5: Dr 642 = basic_salary_admin;     description = 'Lương NVHC/Quản lý'
  Row 6: Dr 622 = basic_salary_labor;     description = 'Lương CN trực tiếp'
  Row 7: Dr 6422 = delivery_allowance_6422; description = 'Phụ cấp giao vận NV nội bộ'
  Row 8: Cr 334 = total_net + si_employee + tncn
  Row 9: Cr 3383 = si_employer + si_employee
  Row 10: Cr 3335 = tncn

Kiểm tra cân bằng:
  SUM(Dr) = basic_salary_sales + delivery_allowance + service_commission
          + si_employer + basic_salary_admin + basic_salary_labor
          + delivery_allowance_6422
  SUM(Cr) = (total_net + si_employee + tncn) + (si_employer + si_employee) + tncn

KHÔNG gộp Row 1 + Row 2 + Row 3 vào một dòng Dr 641 duy nhất.
```

### 4.4 Đóng kỳ kế toán — kết chuyển

```
Kết chuyển doanh thu:
  Dr 5111, Cr 911   (doanh thu hàng hóa)
  Dr 5113, Cr 911   (doanh thu dịch vụ)

Kết chuyển chi phí:
  Dr 911, Cr 632    (giá vốn hàng bán)
  Dr 911, Cr 641    (chi phí bán hàng — tổng)
  Dr 911, Cr 642    (chi phí quản lý)
  Dr 911, Cr 6411   (chi phí VC)
  Dr 911, Cr 6422   (phụ cấp giao vận)
  Dr 911, Cr 622    (chi phí nhân công)
```

---

## V. PHÂN QUYỀN MODULE ACC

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
