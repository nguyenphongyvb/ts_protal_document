# MODULE PRL — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:**
- `prl_payroll_records`: thêm `delivery_order_count`, `delivery_allowance`, `service_revenue`, `service_commission`
- Bảng mới: `prl_delivery_allowance_configs`, `prl_service_commission_configs`

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1.2 |
|------|-----------------|
| `prl_employees` | Không đổi |
| `prl_salary_structures` | Không đổi |
| `prl_salary_structure_items` | Không đổi |
| `prl_attendance_sheets` | Không đổi |
| `prl_attendance_records` | Không đổi |
| `prl_payroll_runs` | Không đổi |
| `prl_payroll_records` | **Cập nhật** — thêm 4 cột phụ cấp giao vận và hoa hồng KT |
| `prl_payroll_record_lines` | Không đổi |
| `prl_salary_advances` | Không đổi |
| `prl_employee_payables` | Không đổi |
| `prl_si_configs` | Không đổi |
| `prl_tax_brackets` | Không đổi |
| `prl_delivery_allowance_configs` | **MỚI** — Cấu hình phụ cấp giao vận |
| `prl_service_commission_configs` | **MỚI** — Cấu hình hoa hồng KT dịch vụ |

---

## II. THIẾT KẾ CHI TIẾT

### `prl_payroll_records` *(cập nhật — thêm 4 cột giao vận + dịch vụ)*
```sql
CREATE TABLE prl_payroll_records (
    id                  CHAR(36)      NOT NULL,
    run_id              CHAR(36)      NOT NULL,
    employee_id         CHAR(36)      NOT NULL,
    worked_days         DECIMAL(5,2)  NOT NULL DEFAULT 0,
    total_working_days  DECIMAL(5,2)  NOT NULL DEFAULT 26,
    basic_salary        DECIMAL(18,4) NOT NULL DEFAULT 0,
    gross_salary        DECIMAL(18,4) NOT NULL DEFAULT 0
                        COMMENT 'Tổng: basic×hệ số + phụ cấp cố định + delivery_allowance + service_commission',
    si_base_salary      DECIMAL(18,4) NOT NULL DEFAULT 0,
    si_employee         DECIMAL(18,4) NOT NULL DEFAULT 0,
    si_employer         DECIMAL(18,4) NOT NULL DEFAULT 0,
    taxable_income      DECIMAL(18,4) NOT NULL DEFAULT 0,
    tncn_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    salary_advance      DECIMAL(18,4) NOT NULL DEFAULT 0,
    -- === Phụ cấp giao vận (MỚI) ===
    delivery_order_count INT          NOT NULL DEFAULT 0
                        COMMENT 'Số chuyến giao thành công trong kỳ (từ shp_orders)',
    delivery_allowance  DECIMAL(18,4) NOT NULL DEFAULT 0
                        COMMENT 'Phụ cấp giao vận = delivery_order_count × allowance_per_order',
    -- === Hoa hồng kỹ thuật dịch vụ (MỚI) ===
    service_revenue     DECIMAL(18,4) NOT NULL DEFAULT 0
                        COMMENT 'Doanh thu dịch vụ phân bổ trong kỳ (từ sal_invoice_technical_staff)',
    service_commission  DECIMAL(18,4) NOT NULL DEFAULT 0
                        COMMENT 'Hoa hồng KT = service_revenue × commission_rate',
    -- ===
    net_salary          DECIMAL(18,4) NOT NULL DEFAULT 0
                        COMMENT 'Thực nhận = gross - si_employee - tncn - salary_advance',
    note                TEXT          NULL,
    branch_id           CHAR(36)      NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_run_employee (run_id, employee_id),
    FOREIGN KEY (run_id)      REFERENCES prl_payroll_runs(id),
    FOREIGN KEY (employee_id) REFERENCES prl_employees(id),
    INDEX idx_run      (run_id),
    INDEX idx_employee (employee_id),
    CONSTRAINT chk_prl_delivery_allowance CHECK (delivery_allowance >= 0),
    CONSTRAINT chk_prl_service_commission CHECK (service_commission >= 0),
    CONSTRAINT chk_prl_delivery_count     CHECK (delivery_order_count >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_delivery_allowance_configs` *(MỚI)*
```sql
CREATE TABLE prl_delivery_allowance_configs (
    id                   CHAR(36)      NOT NULL,
    allowance_per_order  DECIMAL(18,4) NOT NULL DEFAULT 0
                         COMMENT 'Số tiền phụ cấp mỗi chuyến giao thành công (VND)',
    min_orders_per_month INT           NOT NULL DEFAULT 0
                         COMMENT 'Số chuyến tối thiểu để được nhận phụ cấp (0=không yêu cầu)',
    effective_from       DATE          NOT NULL,
    effective_to         DATE          NULL COMMENT 'NULL = không hết hạn',
    description          VARCHAR(255)  NULL,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active            TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    INDEX idx_branch    (branch_id),
    INDEX idx_effective (effective_from, effective_to),
    CONSTRAINT fk_dac_branch   FOREIGN KEY (branch_id) REFERENCES sys_branches(id),
    CONSTRAINT chk_dac_amount  CHECK (allowance_per_order >= 0),
    CONSTRAINT chk_dac_min_ord CHECK (min_orders_per_month >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_service_commission_configs` *(MỚI)*
```sql
CREATE TABLE prl_service_commission_configs (
    id              CHAR(36)     NOT NULL,
    role            ENUM('main','support') NOT NULL
                    COMMENT 'main=KTV chính; support=KTV hỗ trợ',
    commission_rate DECIMAL(5,4) NOT NULL DEFAULT 0
                    COMMENT 'Tỷ lệ hoa hồng; 0.05=5% doanh thu phân bổ',
    effective_from  DATE         NOT NULL,
    effective_to    DATE         NULL COMMENT 'NULL = không hết hạn',
    description     VARCHAR(255) NULL,
    branch_id       CHAR(36)     NOT NULL,
    created_by      CHAR(36)     NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_role_branch_from (role, branch_id, effective_from),
    INDEX idx_branch    (branch_id),
    INDEX idx_effective (effective_from, effective_to),
    CONSTRAINT fk_scc_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id),
    CONSTRAINT chk_scc_rate  CHECK (commission_rate >= 0 AND commission_rate <= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. MIGRATION TỪ V1.1.2

```sql
-- 1. Thêm cột vào prl_payroll_records
ALTER TABLE prl_payroll_records
  ADD COLUMN delivery_order_count INT          NOT NULL DEFAULT 0
      COMMENT 'Số chuyến giao thành công trong kỳ'
      AFTER salary_advance,
  ADD COLUMN delivery_allowance   DECIMAL(18,4) NOT NULL DEFAULT 0
      COMMENT 'Phụ cấp giao vận'
      AFTER delivery_order_count,
  ADD COLUMN service_revenue      DECIMAL(18,4) NOT NULL DEFAULT 0
      COMMENT 'Doanh thu dịch vụ phân bổ trong kỳ'
      AFTER delivery_allowance,
  ADD COLUMN service_commission   DECIMAL(18,4) NOT NULL DEFAULT 0
      COMMENT 'Hoa hồng kỹ thuật dịch vụ'
      AFTER service_revenue;

-- 2. Tạo bảng cấu hình mới
CREATE TABLE prl_delivery_allowance_configs ( ... );  -- Xem mục II
CREATE TABLE prl_service_commission_configs ( ... );  -- Xem mục II

-- 3. Seed cấu hình mặc định (ví dụ)
INSERT INTO prl_delivery_allowance_configs
  (id, allowance_per_order, min_orders_per_month, effective_from, branch_id, created_by)
VALUES
  (UUID(), 30000, 0, '2026-04-01', '<branch_id>', '<admin_id>');
-- Phụ cấp 30,000đ/chuyến, không yêu cầu số chuyến tối thiểu

INSERT INTO prl_service_commission_configs
  (id, role, commission_rate, effective_from, branch_id, created_by)
VALUES
  (UUID(), 'main',    0.03, '2026-04-01', '<branch_id>', '<admin_id>'),
  (UUID(), 'support', 0.01, '2026-04-01', '<branch_id>', '<admin_id>');
-- KTV chính nhận 3%, KTV hỗ trợ nhận 1% doanh thu phân bổ

-- 4. Thêm permissions mới
INSERT INTO usr_permissions (id, code, module, description) VALUES
(UUID(), 'prl.delivery_allowance.manage', 'PRL', 'Cấu hình phụ cấp giao vận'),
(UUID(), 'prl.service_commission.manage', 'PRL', 'Cấu hình hoa hồng kỹ thuật dịch vụ');
```

---

## IV. QUERY MẪU

### Kiểm tra phụ cấp giao vận trước khi tính lương

```sql
-- Preview phụ cấp giao vận cho một NV trong tháng
SELECT
  u.full_name,
  COUNT(o.id)          AS delivery_count,
  c.allowance_per_order,
  c.min_orders_per_month,
  CASE WHEN COUNT(o.id) >= c.min_orders_per_month
       THEN COUNT(o.id) * c.allowance_per_order
       ELSE 0
  END                  AS expected_allowance
FROM shp_orders o
JOIN usr_users u ON u.id = o.delivery_staff_id
JOIN prl_delivery_allowance_configs c ON
  c.branch_id = o.branch_id
  AND c.effective_from <= LAST_DAY(CONCAT(:year, '-', :month, '-01'))
  AND (c.effective_to IS NULL OR c.effective_to >= CONCAT(:year, '-', :month, '-01'))
  AND c.is_active = 1
WHERE o.carrier_type = 'internal'
  AND o.status = 5
  AND YEAR(o.document_date)  = :year
  AND MONTH(o.document_date) = :month
  AND o.branch_id = :branch_id
GROUP BY o.delivery_staff_id, u.full_name, c.allowance_per_order, c.min_orders_per_month;
```

### Kiểm tra hoa hồng kỹ thuật dịch vụ

```sql
-- Preview hoa hồng KT dịch vụ cho NV trong tháng
SELECT
  u.full_name,
  its.role,
  SUM(its.revenue_share)      AS total_service_revenue,
  c.commission_rate,
  SUM(its.revenue_share) * c.commission_rate AS expected_commission
FROM sal_invoice_technical_staff its
JOIN sal_sales_invoices i ON i.id = its.invoice_id
JOIN usr_users u ON u.id = its.staff_id
JOIN prl_service_commission_configs c ON
  c.role = its.role
  AND c.branch_id = i.branch_id
  AND c.effective_from <= LAST_DAY(CONCAT(:year,'-',:month,'-01'))
  AND (c.effective_to IS NULL OR c.effective_to >= CONCAT(:year,'-',:month,'-01'))
  AND c.is_active = 1
WHERE i.sale_type = 'service'
  AND i.is_posted = 1
  AND YEAR(i.document_date)  = :year
  AND MONTH(i.document_date) = :month
  AND i.branch_id = :branch_id
GROUP BY its.staff_id, u.full_name, its.role, c.commission_rate
ORDER BY expected_commission DESC;
```
