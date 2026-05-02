# MODULE PRL — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:** Phân tích nghiệp vụ phụ cấp giao vận và hoa hồng KT dịch vụ; use cases tính lương mở rộng; liên kết dữ liệu từ SHP và SAL

---

## I. PHÂN TÍCH CÁC NGHIỆP VỤ CHÍNH

### 1.1 Chu trình lương hàng tháng (cập nhật)

```
1. Tạo kỳ lương (payroll_runs)
2. Nhập/Import bảng chấm công
3. Phê duyệt chấm công
4. Tính lương tự động:
   - Lấy dữ liệu cơ bản (lương, công, BHXH) — như v1.1.2
   *** MỚI ***
   - Đọc số chuyến giao thành công từ SHP → delivery_allowance
   - Đọc doanh thu dịch vụ phân bổ từ SAL → service_commission
   - Cộng vào gross_salary
5. Manager duyệt bảng lương
6. Kế toán ghi sổ → PAYROLL_POSTED → ACC + FND
```

### 1.2 Điểm cải tiến từ v1.1.2 → v1.1.3

| # | Vấn đề trong v1.1.2 | Mức độ | Giải pháp v1.1.3 |
|---|---------------------|:------:|------------------|
| 1 | Không tính phụ cấp cho NV giao vận nội bộ | 🔴 | Liên kết shp_orders; cấu hình allowance_per_order |
| 2 | Không có hoa hồng KT dịch vụ | 🔴 | Liên kết sal_invoice_technical_staff; cấu hình commission_rate |
| 3 | Bảng lương không phân biệt từng nguồn thu nhập | 🟡 | Thêm cột riêng: delivery_allowance, service_commission |
| 4 | Hạch toán lương không phân tách giao vận vs dịch vụ | 🟡 | Cập nhật event ACC riêng cho từng khoản |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-PRL-01: Tính lương tự động (cập nhật v1.1.3)

```
Input: payroll_run_id, period_year, period_month, branch_id

Với mỗi nhân viên:

  [BƯỚC A — Cơ bản (không đổi từ v1.1.2)]
  1. Lấy cấu trúc lương hiệu lực
  2. Lấy ngày công từ attendance
  3. Tính gross cơ bản: basic × (worked/total) + allowances_fixed
  4. Tính BHXH, TNCN, net cơ bản

  [BƯỚC B — Phụ cấp giao vận (MỚI)]
  5. Kiểm tra NV có phân công giao vận không:
     SELECT COUNT(*) AS delivery_count
     FROM shp_orders
     WHERE delivery_staff_id = :emp_id
       AND carrier_type = 'internal'
       AND status = 5            -- Giao thành công
       AND YEAR(document_date)  = :year
       AND MONTH(document_date) = :month

  6. Lấy cấu hình phụ cấp hiệu lực:
     SELECT allowance_per_order, min_orders_per_month
     FROM prl_delivery_allowance_configs
     WHERE branch_id = :branch_id
       AND effective_from <= :period_last_day
       AND (effective_to IS NULL OR effective_to >= :period_first_day)
     ORDER BY effective_from DESC LIMIT 1

  7. Tính:
     IF delivery_count >= min_orders_per_month:
       delivery_allowance = delivery_count × allowance_per_order
     ELSE:
       delivery_allowance = 0

  [BƯỚC C — Hoa hồng kỹ thuật dịch vụ (MỚI)]
  8. Lấy doanh thu dịch vụ phân bổ trong kỳ:
     SELECT SUM(its.revenue_share) AS service_revenue,
            GROUP_CONCAT(DISTINCT its.role) AS roles
     FROM sal_invoice_technical_staff its
     JOIN sal_sales_invoices i ON i.id = its.invoice_id
     WHERE its.staff_id = :emp_id
       AND i.sale_type = 'service'
       AND i.is_posted = 1
       AND YEAR(i.document_date)  = :year
       AND MONTH(i.document_date) = :month

  9. Lấy cấu hình hoa hồng theo role:
     SELECT commission_rate FROM prl_service_commission_configs
     WHERE role = :emp_role       -- main hoặc support
       AND branch_id = :branch_id
       AND effective_from <= :period_last_day
       AND (effective_to IS NULL OR effective_to >= :period_first_day)
     ORDER BY effective_from DESC LIMIT 1

  10. Tính:
      service_commission = service_revenue × commission_rate

  [BƯỚC D — Tổng hợp]
  11. gross_salary = gross_basic + delivery_allowance + service_commission
  12. Tính lại BHXH (trên si_base_salary — không thay đổi)
  13. Tính lại TNCN (taxable_income = gross_salary - si_employee - khấu trừ GC)
  14. net_salary = gross_salary - si_employee - tncn - salary_advance

  15. INSERT prl_payroll_records {
        ...,
        delivery_order_count = :delivery_count,
        delivery_allowance   = :delivery_allowance,
        service_revenue      = :service_revenue,
        service_commission   = :service_commission,
        gross_salary         = :gross_salary_updated
      }
```

### UC-PRL-02: Ghi sổ lương (PAYROLL_POSTED) — cập nhật

```
Steps (trong cùng 1 transaction):
  1. prl_payroll_runs.is_posted = 1
  2. INSERT prl_employee_payables (1 bản / nhân viên)
  3. INSERT bus_event_queue {PAYROLL_POSTED, payroll_run_id}

  [ACC Handler]:
  4. INSERT acc_journal_vouchers
     Dr 641: SUM(gross_salary - delivery_allowance - service_commission) — Lương KD/HC
     Dr 641: SUM(delivery_allowance)    — Phụ cấp giao vận (NV giao hàng)
     Dr 641: SUM(service_commission)    — Hoa hồng KT dịch vụ
     Dr 641: SUM(si_employer)           — BHXH phần CT
     Cr 334: SUM(net_salary + si_employee + tncn_amount)
     Cr 3383: SUM(si_employer + si_employee)
     Cr 3335: SUM(tncn_amount)

  [FND Handler]:
  5. INSERT fnd_cash_payments (amount=SUM(net_salary))
```

### UC-PRL-03: Xem thống kê phụ cấp giao vận (MỚI)

```sql
-- Xem số chuyến và phụ cấp giao vận trong kỳ
SELECT
  pr.employee_id,
  u.full_name,
  pr.delivery_order_count,
  pr.delivery_allowance,
  pr.service_revenue,
  pr.service_commission,
  pr.gross_salary,
  pr.net_salary
FROM prl_payroll_records pr
JOIN prl_employees pe ON pe.id = pr.employee_id
JOIN sys_profiles u ON u.id = pe.id
WHERE pr.run_id = :payroll_run_id
  AND (pr.delivery_order_count > 0 OR pr.service_commission > 0)
ORDER BY pr.delivery_allowance DESC;
```

---

## III. KIỂM TRA RÀNG BUỘC LƯƠNG ↔ KẾ TOÁN

*(Không đổi từ v1.1.2 — xem v1.1.2/03_business_analysis.md)*

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Tính phụ cấp 2 lần cho cùng chuyến giao | 🔴 | Tính từ shp_orders với điều kiện duy nhất (delivery_staff_id + month); lưu kết quả vào payroll_records để tránh re-calc |
| Doanh thu dịch vụ chưa ghi sổ vẫn được tính hoa hồng | 🔴 | Chỉ lấy `is_posted=1` từ sal_sales_invoices |
| NV vừa giao vận vừa là KTV dịch vụ — cả 2 khoản đều tính | 🟢 | Đúng thiết kế; không xung đột |
| Tỷ lệ BHXH thay đổi theo luật | 🟡 | prl_si_configs có effective_from/to |
| Phụ cấp giao vận thay đổi giữa kỳ | 🟡 | Cấu hình có effective_from/to; dùng config đúng ngày cuối kỳ |
| NV nghỉ việc giữa kỳ — vẫn có chuyến giao và dịch vụ | 🟡 | Tính đến ngày termination_date; lấy dữ liệu trong khoảng làm việc thực tế |
