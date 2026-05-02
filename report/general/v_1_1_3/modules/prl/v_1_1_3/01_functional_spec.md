# MODULE PRL — ĐẶC TẢ CHỨC NĂNG (Lương & Nhân sự)
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:** Thêm phụ cấp giao vận nội bộ (liên kết SHP); thêm hoa hồng nhân viên kỹ thuật dịch vụ (liên kết SAL); cấu hình riêng cho từng loại

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Cấu trúc lương (Salary Structure)** | Quy định tổng thể về lương cơ bản, phụ cấp và khấu trừ của một NV |
| **Lương cơ bản (Basic Salary)** | Mức lương thỏa thuận cố định hàng tháng |
| **Phụ cấp giao vận (Delivery Allowance)** | **MỚI** — Khoản thưởng/phụ cấp cho NV giao vận nội bộ dựa trên số chuyến giao thành công |
| **Hoa hồng kỹ thuật dịch vụ (Service Commission)** | **MỚI** — Khoản hoa hồng cho NV kỹ thuật tham gia bán/thực hiện dịch vụ; tính theo doanh thu phân bổ |
| **BHXH (Social Insurance)** | Bảo hiểm xã hội; NV đóng 10.5%, công ty đóng 21.5% |
| **TNCN (Personal Income Tax — PIT)** | Thuế thu nhập cá nhân; tính theo biểu lũy tiến 7 bậc |
| **Lương net** | Tiền thực nhận = gross - BHXH NV - TNCN - Tạm ứng |
| **Kỳ lương (Payroll Run)** | Chu kỳ tính lương hàng tháng |

---

## II. TỔNG QUAN

Module PRL quản lý hồ sơ nhân viên, cấu trúc lương, chấm công, tính lương và bảo hiểm.

**Điểm mới v1.1.3:**
- **Phụ cấp giao vận nội bộ:**
  - Nguồn: `shp_orders` (`carrier_type=internal`, `status=5`, `delivery_staff_id`)
  - Tính tự động theo cấu hình `prl_delivery_allowance_configs` (phụ cấp/chuyến)
  - Cộng vào `gross_salary` khi tính lương
- **Hoa hồng kỹ thuật dịch vụ:**
  - Nguồn: `sal_invoice_technical_staff` (`revenue_share` theo tháng)
  - Tính theo cấu hình `prl_service_commission_configs` (% doanh thu hoặc cố định)
  - Cộng vào `gross_salary` khi tính lương
- **Cập nhật công thức lương gross:** Cộng thêm `delivery_allowance` + `service_commission`

---

## III. DANH SÁCH CHỨC NĂNG

### 3.1 Quản lý nhân viên *(không đổi)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-EMP-01 | Tạo hồ sơ nhân viên | `prl_employees` + liên kết `sys_profiles` |
| PRL-EMP-02 | Cập nhật hồ sơ | Thông tin cá nhân, NH, người phụ thuộc |
| PRL-EMP-03 | Nghỉ việc | Đặt `termination_date` |
| PRL-EMP-04 | Quản lý phụ thuộc | Người phụ thuộc tính khấu trừ TNCN |
| PRL-EMP-05 | Phòng ban / Chức vụ | CRUD phòng ban, chức vụ |

### 3.2 Cấu trúc lương *(không đổi)*

*(Xem v1.1.2)*

### 3.3 Chấm công *(không đổi)*

*(Xem v1.1.2)*

### 3.4 Cấu hình phụ cấp giao vận *(MỚI)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-DA-01 | Tạo cấu hình phụ cấp giao vận | `prl_delivery_allowance_configs` — phụ cấp/chuyến + điều kiện |
| PRL-DA-02 | Cập nhật cấu hình | Tạo phiên bản mới (effective_from mới) |
| PRL-DA-03 | Xem lịch sử giao vận NV | Số chuyến giao theo tháng từ SHP |

### 3.5 Cấu hình hoa hồng kỹ thuật dịch vụ *(MỚI)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-SC-01 | Tạo cấu hình hoa hồng | `prl_service_commission_configs` — % theo vai trò |
| PRL-SC-02 | Xem doanh thu dịch vụ NV | Doanh thu phân bổ theo tháng từ SAL |

### 3.6 Tính lương *(cập nhật)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-PR-01 | Tạo kỳ tính lương | `prl_payroll_runs` |
| PRL-PR-02 | Tính lương tự động | **Cập nhật:** Bao gồm delivery_allowance + service_commission |
| PRL-PR-03 | Phê duyệt lương | Workflow duyệt |
| PRL-PR-04 | Ghi sổ lương | PAYROLL_POSTED → journal + FND |
| PRL-PR-05 | Xuất bảng lương | Excel/PDF (có cột phụ cấp giao vận và hoa hồng KT) |

### 3.7 Bảo hiểm xã hội *(không đổi)*

### 3.8 Tạm ứng lương *(không đổi)*

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Công thức tính lương gross (cập nhật v1.1.3)

```
Tính lương gross:
  gross_salary = basic_salary × (worked_days / total_working_days)
               + SUM(allowances từ salary_structure_items)
               + delivery_allowance          ← MỚI (NV giao vận)
               + service_commission          ← MỚI (NV kỹ thuật dịch vụ)
               - SUM(deductions)

Phụ cấp giao vận (delivery_allowance):
  delivery_order_count = số chuyến giao THÀNH CÔNG (status=5)
                         trong tháng từ shp_orders WHERE delivery_staff_id = NV
  delivery_allowance = delivery_order_count × config.allowance_per_order

Hoa hồng kỹ thuật dịch vụ (service_commission):
  service_revenue = SUM(revenue_share) từ sal_invoice_technical_staff
                    WHERE staff_id = NV AND invoice.document_date in period
  service_commission = service_revenue × config.commission_rate
                       [Hoặc cố định theo thỏa thuận trong sal_invoice_technical_staff.commission_rate]

(Phần còn lại: BHXH, TNCN, net — không đổi từ v1.1.2)
```

### 4.2 Cấu hình phụ cấp giao vận

- `prl_delivery_allowance_configs`:
  - `allowance_per_order`: Số tiền phụ cấp/chuyến giao thành công
  - `min_orders_per_month`: Số chuyến tối thiểu để áp dụng phụ cấp (0 = không yêu cầu)
  - `effective_from / effective_to`: Thời gian hiệu lực
- Áp dụng chính sách đúng với kỳ lương đang tính

### 4.3 Cấu hình hoa hồng kỹ thuật dịch vụ

- `prl_service_commission_configs`:
  - `role`: Áp dụng cho vai trò nào (main/support)
  - `commission_rate`: % doanh thu phân bổ chuyển thành hoa hồng lương
  - Hoặc: Hoa hồng đã được chốt trong `sal_invoice_technical_staff.revenue_share` → lấy trực tiếp không tính lại

### 4.4 Sự kiện PAYROLL_POSTED (cập nhật)

```
[PRL Module]:
  prl_payroll_runs.is_posted = 1
  INSERT prl_employee_payables (mỗi NV)
  INSERT bus_event_queue {PAYROLL_POSTED}

[ACC Handler]:
  Dr 641 (gross - delivery_allowance - service_commission)  — Lương kinh doanh
  Dr 641/642 (delivery_allowance)                           — Phụ cấp giao vận
  Dr 641 (service_commission)                               — Hoa hồng KT dịch vụ
  Dr 641/642 (si_employer)                                  — BHXH công ty
  Cr 334 (net + si_employee + pit)
  Cr 3383 (si_employer + si_employee)
  Cr 3335 (pit_amount)
```

### 4.5 Ràng buộc

- Không sửa bảng lương đã ghi sổ
- `delivery_allowance` phải khớp với số chuyến giao trong SHP (idempotency)
- `service_commission` phải khớp với `revenue_share` trong SAL
- Nhân viên vừa giao vận vừa kỹ thuật: cả 2 khoản đều được tính

---

## V. PHÂN QUYỀN MODULE PRL

| Action | Permission code |
|--------|----------------|
| Xem nhân viên | `prl.employee.view` |
| Tạo/sửa nhân viên | `prl.employee.create/update` |
| Quản lý cấu trúc lương | `prl.salary_structure.create/update` |
| **Cấu hình phụ cấp giao vận** | **`prl.delivery_allowance.manage`** |
| **Cấu hình hoa hồng KT** | **`prl.service_commission.manage`** |
| Nhập chấm công | `prl.attendance.create` |
| Duyệt chấm công | `prl.attendance.approve` |
| Tính lương | `prl.payroll_run.create` |
| Phê duyệt lương | `prl.payroll_run.approve` |
| Ghi sổ lương | `prl.payroll_run.post` |
| Xuất bảng lương | `prl.report.export` |
