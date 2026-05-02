# MODULE PRL — ĐẶC TẢ CHỨC NĂNG (Lương & Nhân sự)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. TỔNG QUAN

Module PRL quản lý hồ sơ nhân viên, hợp đồng lao động, chấm công, tính lương và bảo hiểm xã hội theo quy định Việt Nam. Nhân viên liên kết với `sys_profiles` (1:1, `type_code = EMPLOYEE`).

---

## II. DANH SÁCH CHỨC NĂNG

### 2.1 Quản lý nhân viên

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-EMP-01 | Tạo hồ sơ nhân viên | `prl_employees` + tạo/liên kết `sys_profiles` |
| PRL-EMP-02 | Cập nhật hồ sơ | Thông tin cá nhân, ngân hàng, thuế |
| PRL-EMP-03 | Nghỉ việc | Đặt `termination_date`, tính thanh toán cuối |
| PRL-EMP-04 | Quản lý phòng ban / chức vụ | CRUD phòng ban, chức vụ |

### 2.2 Hợp đồng lao động

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-CT-01 | Tạo hợp đồng | `prl_employment_contracts` |
| PRL-CT-02 | Thêm khoản lương | `prl_contract_salary_items` |
| PRL-CT-03 | Gia hạn hợp đồng | Tạo hợp đồng mới liên kết hợp đồng cũ |
| PRL-CT-04 | Cảnh báo hết hạn | Thông báo trước 30 ngày |

### 2.3 Chấm công

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-ATT-01 | Tạo bảng chấm công | `prl_attendance_sheets` theo tháng |
| PRL-ATT-02 | Nhập chấm công | `prl_attendance_records` từng nhân viên/ngày |
| PRL-ATT-03 | Import Excel | Nhập hàng loạt từ file chấm công |
| PRL-ATT-04 | Phê duyệt bảng công | Duyệt trước khi tính lương |

### 2.4 Tính lương

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-PR-01 | Tạo kỳ tính lương | `prl_payroll_runs` |
| PRL-PR-02 | Tính lương tự động | Lương cơ bản × hệ số chấm công + phụ cấp |
| PRL-PR-03 | Phê duyệt lương | Workflow duyệt → `is_approved = 1` |
| PRL-PR-04 | Ghi sổ lương | Kích hoạt sự kiện PAYROLL_POSTED |
| PRL-PR-05 | Xuất bảng lương | Excel/PDF |

### 2.5 Bảo hiểm xã hội

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-SI-01 | Cấu hình tỷ lệ BHXH | `prl_si_configs` — tỷ lệ NV + CT |
| PRL-SI-02 | Tính BHXH tự động | Tính theo lương đóng BHXH × tỷ lệ |
| PRL-SI-03 | Báo cáo nộp BHXH | Danh sách đóng theo tháng |

### 2.6 Tạm ứng lương

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| PRL-ADV-01 | Tạo tạm ứng | `prl_salary_advances` |
| PRL-ADV-02 | Phê duyệt tạm ứng | Workflow duyệt |
| PRL-ADV-03 | Trừ tạm ứng | Tự động trừ vào lương kỳ tính |

---

## III. QUY TẮC NGHIỆP VỤ

### 3.1 Công thức tính lương

```
gross_salary = basic_salary × (worked_days / working_days)
             + SUM(allowances)
             - SUM(deductions)

si_employee  = si_base_salary × (si_rate_employee / 100)
si_employer  = si_base_salary × (si_rate_employer / 100)
pit_amount   = TaxTable(gross_salary - si_employee - personal_deduction - dependent_deduction)

net_salary   = gross_salary - si_employee - pit_amount - salary_advances
```

### 3.2 Sự kiện PAYROLL_POSTED

```
[PRL Module]:
  prl_payroll_runs.is_posted = 1
  INSERT prl_employee_payables (mỗi nhân viên)
  INSERT bus_event_queue {PAYROLL_POSTED, payroll_run_id}

[ACC Handler — async]:
  INSERT acc_journal_vouchers
  Entries:
    Dr 6421 (chi phí lương), Cr 334 (phải trả NLD)
    Dr 334,  Cr 111 (nếu trả ngay)
    Dr 642x (chi phí BHXH CT), Cr 3383 (BHXH phải nộp)
```

### 3.3 Ràng buộc

- Không thể sửa bảng lương đã ghi sổ — phải điều chỉnh kỳ tiếp theo
- `prl_employees.id` = `sys_profiles.id` (1:1)
- Tỷ lệ BHXH không được vượt giới hạn pháp lý: NV ≤ 10.5%, CT ≤ 21.5%
- Lương cơ sở không thấp hơn lương tối thiểu vùng

---

## IV. PHÂN QUYỀN MODULE PRL

| Action | Permission code |
|--------|----------------|
| Xem danh sách nhân viên | `prl.employee.view` |
| Tạo/sửa nhân viên | `prl.employee.create/update` |
| Quản lý hợp đồng | `prl.contract.create/update` |
| Nhập chấm công | `prl.attendance.create` |
| Duyệt chấm công | `prl.attendance.approve` |
| Tính lương | `prl.payroll_run.create` |
| Phê duyệt lương | `prl.payroll_run.approve` |
| Ghi sổ lương | `prl.payroll_run.approve` |
| Xuất báo cáo lương | `prl.report.export` |
