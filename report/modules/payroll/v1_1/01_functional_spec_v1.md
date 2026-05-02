# MODULE LƯƠNG (PAYROLL) — ĐẶC TẢ CHỨC NĂNG
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## MỤC LỤC

1. [Tổng quan module](#1-tổng-quan-module)
2. [Người dùng và vai trò](#2-người-dùng-và-vai-trò)
3. [Chức năng chi tiết](#3-chức-năng-chi-tiết)
4. [Quy trình nghiệp vụ](#4-quy-trình-nghiệp-vụ)
5. [Ràng buộc chức năng](#5-ràng-buộc-chức-năng)
6. [Phân tích quyền](#6-phân-tích-quyền)
7. [Màn hình giao diện](#7-màn-hình-giao-diện)

---

## 1. TỔNG QUAN MODULE

### 1.1 Mục tiêu

Module Lương quản lý toàn bộ quy trình tính lương, chi trả lương cho nhân viên: từ khai báo hợp đồng lao động, cấu hình các khoản lương/phụ cấp/khấu trừ, tổng hợp công, tính lương theo kỳ, duyệt bảng lương, đến chi trả lương và theo dõi công nợ lương. Module có tích hợp chặt với **module Quỹ** (chi lương) và **module Kế toán** (bút toán lương).

### 1.2 Phạm vi

| Trong phạm vi | Ngoài phạm vi |
|---------------|---------------|
| Hồ sơ nhân viên (cơ bản) | HRM đầy đủ (tuyển dụng, đào tạo) |
| Hợp đồng lao động | Chấm công tự động (máy quét) |
| Bảng công / Tổng hợp công | Quản lý KPI nâng cao |
| Tính lương theo kỳ | Cổ phần / ESOP |
| Các khoản phụ cấp, khấu trừ | Bảo hiểm nhân thọ |
| BHXH, BHYT, BHTN | Thuế TNCN phức tạp (quyết toán) |
| Thuế TNCN tạm tính | |
| Tạm ứng lương | |
| Chi trả lương | |
| Công nợ lương nhân viên | |
| Báo cáo lương | |

### 1.3 Quan hệ với các module khác

```
PAYROLL
    │
    ├── ← DANH MỤC: Sử dụng partners (nhân viên, partner_type=3), branches
    │
    ├── → QUỸ: Chi lương → cash_payment (phiếu chi)
    │           Tạm ứng lương → employee_advance
    │
    ├── → KẾ TOÁN: Bảng lương sinh journal_voucher tự động:
    │               (Nợ 334 Phải trả NV / Có 111/112 — khi trả lương)
    │               (Nợ 622/641/642 / Có 334 — khi lập bảng lương)
    │
    └── → BẢNG CÔNG: Tổng hợp công để tính lương (có thể từ module riêng hoặc nhập tay)
```

---

## 2. NGƯỜI DÙNG VÀ VAI TRÒ

| Vai trò | Chức năng được phép |
|---------|---------------------|
| **HR_STAFF** (vai trò mới) | Quản lý hồ sơ NV, nhập công, lập bảng lương |
| **ACCOUNTANT** | Duyệt bảng lương, hạch toán, chi lương |
| **BRANCH_MANAGER** | Duyệt bảng lương, xem báo cáo |
| **EMPLOYEE** | Xem phiếu lương của bản thân |
| **SYSTEM_ADMIN** | Toàn quyền, cấu hình khoản lương |

---

## 3. CHỨC NĂNG CHI TIẾT

### 3.1 Hồ sơ nhân viên (Employee Profile)

**Mô tả:** Thông tin cơ bản của nhân viên, mở rộng từ bảng `partners` (partner_type=3).

**Chức năng:**
- Thêm/sửa thông tin nhân viên: họ tên, ngày sinh, CMND/CCCD, địa chỉ
- Thông tin công việc: chức vụ, phòng ban, chi nhánh, ngày vào làm
- Thông tin ngân hàng: tài khoản nhận lương
- Mã số thuế cá nhân (MSTCN), số sổ BHXH
- Người phụ thuộc (giảm trừ gia cảnh)
- Trạng thái: Đang làm / Nghỉ việc / Tạm nghỉ

---

### 3.2 Hợp đồng lao động (Employment Contract)

**Mô tả:** Ghi nhận điều khoản hợp đồng ảnh hưởng đến tính lương.

**Chức năng:**
- Loại hợp đồng: Thử việc / Xác định thời hạn / Không xác định thời hạn / Thời vụ
- Lương cơ bản (base salary)
- Hệ số lương, mức đóng BHXH
- Phụ cấp cố định: ăn, xăng, điện thoại, nhà ở...
- Khấu trừ cố định: đồng phục, ...
- Ngày bắt đầu / kết thúc hợp đồng
- Lịch sử hợp đồng (khi tăng lương, thay đổi chức vụ)

---

### 3.3 Cấu hình khoản lương (Salary Items)

**Mô tả:** Danh mục các khoản thu nhập và khấu trừ dùng chung.

**Loại khoản:**
- `INCOME` — Khoản thu nhập (lương CB, phụ cấp, thưởng, OT...)
- `DEDUCTION` — Khoản khấu trừ (BHXH NV, BHYT NV, thuế TNCN, khấu trừ kỷ luật...)
- `COMPANY_CONTRIBUTION` — Đóng góp của công ty (BHXH CT, BHYT CT, BHTN CT)

**Thuộc tính của khoản lương:**
- Tính vào thu nhập chịu thuế không?
- Tính vào lương đóng BHXH không?
- Tài khoản kế toán (622/641/642 cho chi phí; 334 cho phải trả NV)

---

### 3.4 Bảng công (Attendance Sheet)

**Mô tả:** Ghi nhận số ngày/giờ công của từng nhân viên trong kỳ.

**Chức năng:**
- Nhập bảng công thủ công hoặc import từ CSV
- Các loại công: Công chuẩn / Nghỉ phép / Nghỉ bệnh / Vắng mặt / Ngày lễ / OT ngày thường / OT ngày nghỉ / OT ngày lễ
- Số công chuẩn của kỳ (thường = 26 hoặc 22 ngày)
- Khóa bảng công sau khi tính lương

---

### 3.5 Tính lương theo kỳ (Payroll Run)

**Mô tả:** Tổng hợp và tính lương cho tất cả nhân viên trong một kỳ.

**Chức năng:**
- Chọn kỳ lương (tháng/năm), chi nhánh
- Tự động tính cho tất cả NV đang làm việc
- Tính từng khoản: lương cơ bản, phụ cấp, thưởng, OT, khấu trừ, BHXH, thuế TNCN
- Xem chi tiết từng NV trước khi duyệt
- Điều chỉnh thủ công (nếu cần)
- Xuất bảng lương ra Excel
- Duyệt bảng lương → khóa lại

---

### 3.6 Tạm ứng lương (Salary Advance)

**Mô tả:** Nhân viên có thể ứng trước một phần lương trong kỳ.

**Chức năng:**
- Tạo phiếu tạm ứng: chọn NV, số tiền, ngày tạm ứng
- Phê duyệt tạm ứng
- Chi tạm ứng qua quỹ tiền mặt hoặc chuyển khoản
- Tự động trừ vào lương kỳ tiếp theo
- Xem công nợ tạm ứng của từng NV

---

### 3.7 Chi lương (Payroll Payment)

**Mô tả:** Thực hiện chi trả lương cho nhân viên sau khi bảng lương được duyệt.

**Chức năng:**
- Chọn phương thức chi: tiền mặt / chuyển khoản từng NV
- Lập danh sách chuyển khoản (ủy nhiệm chi)
- Ghi nhận phiếu chi lương
- Hạch toán: Nợ 334 / Có 111 hoặc 112
- Cập nhật trạng thái đã thanh toán trên từng dòng bảng lương

---

### 3.8 Công nợ lương nhân viên (Employee Payable)

**Mô tả:** Theo dõi số tiền công ty còn nợ nhân viên (lương đã tính nhưng chưa trả).

**Chức năng:**
- Sổ công nợ lương: danh sách NV + số lương còn nợ
- Lịch sử trả lương từng NV
- Tạm ứng đã trừ, còn lại phải trả

---

### 3.9 Báo cáo lương

| Báo cáo | Mô tả |
|---------|-------|
| Bảng lương tổng hợp | Tổng hợp tất cả NV theo kỳ |
| Chi tiết lương từng NV | Từng khoản thu nhập và khấu trừ |
| Báo cáo BHXH | Danh sách đóng BHXH/BHYT/BHTN theo tháng |
| Quyết toán thuế TNCN | Tổng thu nhập, thuế đã khấu trừ trong năm |
| Chi phí nhân sự | Tổng chi phí lương theo bộ phận/tháng |
| Biến động lương | Tăng/giảm lương so với kỳ trước |

---

## 4. QUY TRÌNH NGHIỆP VỤ

### 4.1 Luồng tính và chi lương đầy đủ

```
Đầu tháng: [HR_STAFF] Nhập/xác nhận bảng công
        │
        ▼
[HR_STAFF] Khởi tạo kỳ tính lương (payroll_run)
        │
        ▼
[Hệ thống] Tự động tính lương cho tất cả NV:
    ├── Lương cơ bản × (ngày công / ngày chuẩn)
    ├── Phụ cấp cố định (từ hợp đồng)
    ├── Thưởng, OT
    ├── Trừ tạm ứng đã nhận trong kỳ
    ├── Trừ BHXH/BHYT/BHTN phần NV
    └── Trừ thuế TNCN tạm tính
        │
        ▼
[BRANCH_MANAGER] Xem xét, điều chỉnh, Duyệt bảng lương
        │
        ▼
[ACCOUNTANT] Hạch toán bảng lương:
    Nợ 622/641/642: Tổng chi phí lương
    Có 334: Phải trả NV (net salary)
    Có 338: BHXH/BHYT/BHTN phần CT
    Có 333: Thuế TNCN phải nộp
        │
        ▼
[ACCOUNTANT] Chi lương:
    Tạo cash_payment cho từng NV (hoặc hàng loạt)
    Bút toán: Nợ 334 / Có 111/112
```

### 4.2 Luồng tạm ứng lương

```
[NV] Yêu cầu tạm ứng lương
        │
        ▼
[MANAGER] Duyệt tạm ứng
        │
        ▼
[ACCOUNTANT] Tạo phiếu chi tạm ứng
    Bút toán: Nợ 334 / Có 111
        │
        ▼
[Hệ thống] Ghi nhận salary_advance
    → Tự động trừ vào bảng lương kỳ tiếp
```

---

## 5. RÀNG BUỘC CHỨC NĂNG

| Ràng buộc | Mô tả |
|-----------|-------|
| Bảng lương đã duyệt | Không sửa; chỉ mở lại với quyền Manager |
| Kỳ lương | Không tạo 2 payroll_run cho cùng kỳ + chi nhánh |
| Tạm ứng | Không vượt 50% lương cơ bản (cấu hình được) |
| Bảng công | Tổng ngày công ≤ số ngày trong tháng |
| Lương net | Lương net = Tổng thu nhập - Tổng khấu trừ; phải ≥ 0 |
| BHXH | Mức đóng phải theo quy định hiện hành (cấu hình được) |
| Thuế TNCN | Tính theo biểu thuế lũy tiến từng phần |

---

## 6. PHÂN TÍCH QUYỀN

```
payroll.employee.view
payroll.employee.create
payroll.employee.edit
payroll.contract.view
payroll.contract.manage
payroll.salary_item.manage
payroll.attendance.view
payroll.attendance.input
payroll.payroll_run.view
payroll.payroll_run.create
payroll.payroll_run.approve
payroll.payroll_run.reopen
payroll.salary_advance.view
payroll.salary_advance.create
payroll.salary_advance.approve
payroll.payroll_payment.create
payroll.payroll_payment.approve
payroll.report.view
payroll.report.export
payroll.own_payslip.view   -- NV xem phiếu lương của bản thân
```

---

## 7. MÀN HÌNH GIAO DIỆN

| Màn hình | Mô tả |
|----------|-------|
| `/payroll/employees` | Danh sách nhân viên |
| `/payroll/employees/{id}` | Hồ sơ nhân viên, lịch sử hợp đồng |
| `/payroll/contracts/new` | Tạo hợp đồng lao động |
| `/payroll/salary-items` | Cấu hình khoản lương |
| `/payroll/attendance` | Nhập và xem bảng công |
| `/payroll/runs` | Danh sách kỳ tính lương |
| `/payroll/runs/new` | Tạo kỳ tính lương mới |
| `/payroll/runs/{id}` | Chi tiết bảng lương, từng NV |
| `/payroll/advances` | Tạm ứng lương |
| `/payroll/payments` | Chi lương |
| `/payroll/payables` | Công nợ lương nhân viên |
| `/payroll/reports` | Báo cáo lương |
| `/payroll/my-payslip` | NV xem phiếu lương của mình |
