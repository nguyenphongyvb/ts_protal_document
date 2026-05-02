# MODULE PRL — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- `prl_si_configs`: DDL đầy đủ + seed data (10.5% NV, 21.5% DN)
- `prl_tax_brackets`: DDL đầy đủ + seed data (7 bậc TT111/2013)
- Query mẫu cập nhật: join qua `sys_profiles` thay vì `usr_users`

---

## I. DANH SÁCH BẢNG

| Bảng | Ghi chú |
|------|---------|
| `prl_employees` | Không đổi |
| `prl_salary_structures` | Không đổi |
| `prl_salary_structure_items` | Không đổi |
| `prl_attendance_sheets` | Không đổi |
| `prl_attendance_records` | Không đổi |
| `prl_payroll_runs` | Không đổi |
| `prl_payroll_records` | Không đổi từ v1.1.3 |
| `prl_payroll_record_lines` | Không đổi |
| `prl_salary_advances` | Không đổi |
| `prl_employee_payables` | Không đổi |
| `prl_si_configs` | **DDL + seed data đầy đủ (v1.1.5)** |
| `prl_tax_brackets` | **DDL + seed data đầy đủ (v1.1.5)** |
| `prl_delivery_allowance_configs` | Không đổi từ v1.1.3 |
| `prl_service_commission_configs` | Không đổi từ v1.1.3 |

---

## II. THIẾT KẾ CHI TIẾT

### `prl_employees` *(không đổi từ v1.1.2)*
```sql
CREATE TABLE prl_employees (
    id                  CHAR(36)      NOT NULL COMMENT 'PK = sys_profiles.id (1:1 extends)',
    employee_code       VARCHAR(20)   NOT NULL,
    department_id       CHAR(36)      NULL,
    position_id         CHAR(36)      NULL,
    hire_date           DATE          NOT NULL,
    termination_date    DATE          NULL,
    num_dependents      TINYINT       NOT NULL DEFAULT 0
                        COMMENT 'Số người phụ thuộc đăng ký giảm trừ TNCN',
    personal_tax_code   VARCHAR(20)   NULL COMMENT 'Mã số thuế cá nhân',
    bank_account_number VARCHAR(50)   NULL,
    bank_name           VARCHAR(255)  NULL,
    branch_id           CHAR(36)      NOT NULL,
    created_by          CHAR(36)      NOT NULL,
    created_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by          CHAR(36)      NULL,
    updated_at          DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active           TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (employee_code),
    INDEX idx_branch (branch_id),
    CONSTRAINT fk_emp_profile FOREIGN KEY (id)         REFERENCES sys_profiles(id),
    CONSTRAINT fk_emp_branch  FOREIGN KEY (branch_id)  REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_salary_structures` *(không đổi từ v1.1.2)*
```sql
CREATE TABLE prl_salary_structures (
    id             CHAR(36)      NOT NULL,
    employee_id    CHAR(36)      NOT NULL,
    structure_code VARCHAR(20)   NOT NULL,
    basic_salary   DECIMAL(18,4) NOT NULL,
    si_base_salary DECIMAL(18,4) NOT NULL DEFAULT 0
                   COMMENT 'Lương đóng BHXH; thường = basic_salary',
    effective_from DATE          NOT NULL,
    effective_to   DATE          NULL COMMENT 'NULL = không hết hạn',
    contract_type  VARCHAR(50)   NULL
                   COMMENT 'Loại hình: FULL_TIME, PART_TIME, PROBATION',
    description    TEXT          NULL,
    is_active      TINYINT(1)    NOT NULL DEFAULT 1,
    branch_id      CHAR(36)      NOT NULL,
    created_by     CHAR(36)      NOT NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (structure_code),
    INDEX idx_employee  (employee_id),
    INDEX idx_effective (effective_from, effective_to),
    CONSTRAINT fk_ss_employee FOREIGN KEY (employee_id) REFERENCES prl_employees(id),
    CONSTRAINT fk_ss_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_salary_structure_items` *(không đổi từ v1.1.2)*
```sql
CREATE TABLE prl_salary_structure_items (
    id             CHAR(36)      NOT NULL,
    structure_id   CHAR(36)      NOT NULL,
    salary_item_id CHAR(36)      NOT NULL COMMENT 'ID khoản lương tham chiếu',
    amount         DECIMAL(18,4) NOT NULL DEFAULT 0
                   COMMENT 'Số tiền cố định hoặc hệ số tùy loại khoản',
    note           VARCHAR(255)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_structure_item (structure_id, salary_item_id),
    INDEX idx_structure (structure_id),
    CONSTRAINT fk_ssi_structure FOREIGN KEY (structure_id)
        REFERENCES prl_salary_structures(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_attendance_sheets` *(không đổi)*
```sql
CREATE TABLE prl_attendance_sheets (
    id            CHAR(36)         NOT NULL,
    period_year   SMALLINT         NOT NULL,
    period_month  TINYINT          NOT NULL,
    standard_days DECIMAL(4,2)     NOT NULL DEFAULT 26,
    status        TINYINT UNSIGNED NOT NULL DEFAULT 1
                  COMMENT '1=Nhập liệu,2=Đã khóa',
    branch_id     CHAR(36)         NOT NULL,
    created_by    CHAR(36)         NOT NULL,
    created_at    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by    CHAR(36)         NULL,
    updated_at    DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_period_branch (period_year, period_month, branch_id),
    CONSTRAINT fk_as_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_attendance_records` *(không đổi)*
```sql
CREATE TABLE prl_attendance_records (
    id                  CHAR(36)     NOT NULL,
    attendance_sheet_id CHAR(36)     NOT NULL,
    employee_id         CHAR(36)     NOT NULL,
    worked_days         DECIMAL(4,2) NOT NULL DEFAULT 0,
    annual_leave_days   DECIMAL(4,2) NOT NULL DEFAULT 0,
    sick_leave_days     DECIMAL(4,2) NOT NULL DEFAULT 0,
    unpaid_leave_days   DECIMAL(4,2) NOT NULL DEFAULT 0,
    ot_normal_hours     DECIMAL(6,2) NOT NULL DEFAULT 0,
    ot_weekend_hours    DECIMAL(6,2) NOT NULL DEFAULT 0,
    ot_holiday_hours    DECIMAL(6,2) NOT NULL DEFAULT 0,
    note                TEXT         NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_sheet_employee (attendance_sheet_id, employee_id),
    INDEX idx_employee (employee_id),
    CONSTRAINT fk_ar_sheet    FOREIGN KEY (attendance_sheet_id) REFERENCES prl_attendance_sheets(id),
    CONSTRAINT fk_ar_employee FOREIGN KEY (employee_id)         REFERENCES prl_employees(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_payroll_runs` *(không đổi)*
```sql
CREATE TABLE prl_payroll_runs (
    id           CHAR(36)         NOT NULL,
    period_year  SMALLINT         NOT NULL,
    period_month TINYINT          NOT NULL,
    description  VARCHAR(255)     NULL,
    total_gross  DECIMAL(18,4)    NOT NULL DEFAULT 0,
    total_net    DECIMAL(18,4)    NOT NULL DEFAULT 0,
    total_si_ee  DECIMAL(18,4)    NOT NULL DEFAULT 0,
    total_si_er  DECIMAL(18,4)    NOT NULL DEFAULT 0,
    total_pit    DECIMAL(18,4)    NOT NULL DEFAULT 0,
    status       TINYINT UNSIGNED NOT NULL DEFAULT 1
                 COMMENT '1=Nháp,2=Đã duyệt,3=Đã chi,4=Hủy',
    approved_by  CHAR(36)         NULL,
    approved_at  DATETIME         NULL,
    is_posted    TINYINT(1)       NOT NULL DEFAULT 0,
    branch_id    CHAR(36)         NOT NULL,
    created_by   CHAR(36)         NOT NULL,
    created_at   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by   CHAR(36)         NULL,
    updated_at   DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_period_branch (period_year, period_month, branch_id),
    CONSTRAINT fk_pr_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_payroll_record_lines` *(không đổi)*
```sql
CREATE TABLE prl_payroll_record_lines (
    id             CHAR(36)         NOT NULL,
    record_id      CHAR(36)         NOT NULL,
    salary_item_id CHAR(36)         NOT NULL,
    item_name      VARCHAR(255)     NOT NULL COMMENT 'Snapshot tên khoản lương',
    item_type      TINYINT UNSIGNED NOT NULL COMMENT '1=Thu nhập,2=Khấu trừ,3=Đóng góp CT',
    amount         DECIMAL(18,4)    NOT NULL DEFAULT 0,
    note           VARCHAR(255)     NULL,
    PRIMARY KEY (id),
    INDEX idx_record (record_id),
    CONSTRAINT fk_prl_record FOREIGN KEY (record_id) REFERENCES prl_payroll_records(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_salary_advances` *(không đổi)*
```sql
CREATE TABLE prl_salary_advances (
    id                  CHAR(36)         NOT NULL,
    document_number     VARCHAR(50)      NOT NULL,
    document_date       DATE             NOT NULL,
    employee_id         CHAR(36)         NOT NULL,
    amount              DECIMAL(18,4)    NOT NULL,
    purpose             TEXT             NULL,
    deduct_period_year  SMALLINT         NULL,
    deduct_period_month TINYINT          NULL,
    cash_payment_id     CHAR(36)         NULL COMMENT 'FK → fnd_cash_payments.id',
    status              TINYINT UNSIGNED NOT NULL DEFAULT 1
                        COMMENT '1=Chờ duyệt,2=Đã chi,3=Đã trừ lương,4=Từ chối',
    branch_id           CHAR(36)         NOT NULL,
    created_by          CHAR(36)         NOT NULL,
    created_at          DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by          CHAR(36)         NULL,
    updated_at          DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_employee (employee_id),
    INDEX idx_status   (status),
    CONSTRAINT fk_sa_employee FOREIGN KEY (employee_id) REFERENCES prl_employees(id),
    CONSTRAINT chk_sa_amount  CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_employee_payables` *(không đổi)*
```sql
CREATE TABLE prl_employee_payables (
    id               CHAR(36)         NOT NULL,
    employee_id      CHAR(36)         NOT NULL,
    payroll_run_id   CHAR(36)         NOT NULL,
    period_year      SMALLINT         NOT NULL,
    period_month     TINYINT          NOT NULL,
    original_amount  DECIMAL(18,4)    NOT NULL DEFAULT 0,
    amount_paid      DECIMAL(18,4)    NOT NULL DEFAULT 0,
    amount_remaining DECIMAL(18,4)    NOT NULL DEFAULT 0,
    status           TINYINT UNSIGNED NOT NULL DEFAULT 1
                     COMMENT '1=Chưa trả,2=Trả một phần,3=Đã trả đủ',
    branch_id        CHAR(36)         NOT NULL,
    created_at       DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_employee_run (employee_id, payroll_run_id),
    INDEX idx_employee (employee_id),
    INDEX idx_status   (status),
    CONSTRAINT fk_ep_employee FOREIGN KEY (employee_id)    REFERENCES prl_employees(id),
    CONSTRAINT fk_ep_run      FOREIGN KEY (payroll_run_id) REFERENCES prl_payroll_runs(id),
    CONSTRAINT chk_ep_amount  CHECK (amount_remaining >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_si_configs` *(DDL đầy đủ — v1.1.5)*
```sql
CREATE TABLE prl_si_configs (
    id                CHAR(36)      NOT NULL,
    si_employee_rate  DECIMAL(5,4)  NOT NULL DEFAULT 0.1050
                      COMMENT 'Tỷ lệ BHXH phần nhân viên (ví dụ: 0.1050 = 10.50%)',
    si_employer_rate  DECIMAL(5,4)  NOT NULL DEFAULT 0.2150
                      COMMENT 'Tỷ lệ BHXH phần công ty (ví dụ: 0.2150 = 21.50%)',
    si_base_cap       DECIMAL(18,4) NULL
                      COMMENT 'Trần lương tính BHXH/tháng (NULL = không giới hạn)',
    effective_from    DATE          NOT NULL,
    effective_to      DATE          NULL COMMENT 'NULL = không hết hạn',
    description       VARCHAR(255)  NULL,
    created_by        CHAR(36)      NOT NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_effective (effective_from, effective_to),
    CONSTRAINT chk_si_employee_rate CHECK (si_employee_rate >= 0 AND si_employee_rate <= 1),
    CONSTRAINT chk_si_employer_rate CHECK (si_employer_rate >= 0 AND si_employer_rate <= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Cấu hình tỷ lệ BHXH — thay đổi theo quy định pháp luật';
```

### `prl_tax_brackets` *(DDL đầy đủ — v1.1.5)*
```sql
CREATE TABLE prl_tax_brackets (
    id                    CHAR(36)      NOT NULL,
    bracket_level         TINYINT       NOT NULL COMMENT 'Bậc 1–7',
    income_from           DECIMAL(18,4) NOT NULL COMMENT 'Thu nhập tính thuế từ (VND/tháng)',
    income_to             DECIMAL(18,4) NULL     COMMENT 'Đến (NULL = không giới hạn, bậc cao nhất)',
    tax_rate              DECIMAL(5,4)  NOT NULL COMMENT '0.05=5%; 0.35=35%...',
    progressive_deduction DECIMAL(18,4) NOT NULL DEFAULT 0
                          COMMENT 'Số tiền trừ lũy tiến (công thức rút gọn) VND/tháng',
    effective_from        DATE          NOT NULL,
    effective_to          DATE          NULL COMMENT 'NULL = không hết hạn',
    created_by            CHAR(36)      NOT NULL,
    created_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_bracket_from (bracket_level, effective_from),
    INDEX idx_effective (effective_from, effective_to),
    CONSTRAINT chk_tax_rate     CHECK (tax_rate >= 0 AND tax_rate <= 1),
    CONSTRAINT chk_income_from  CHECK (income_from >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Biểu thuế TNCN lũy tiến — thay đổi theo quy định pháp luật';
```

### `prl_payroll_records` *(không đổi từ v1.1.3)*
```sql
CREATE TABLE prl_payroll_records (
    id                  CHAR(36)      NOT NULL,
    run_id              CHAR(36)      NOT NULL,
    employee_id         CHAR(36)      NOT NULL,
    worked_days         DECIMAL(5,2)  NOT NULL DEFAULT 0,
    total_working_days  DECIMAL(5,2)  NOT NULL DEFAULT 26,
    basic_salary        DECIMAL(18,4) NOT NULL DEFAULT 0,
    gross_salary        DECIMAL(18,4) NOT NULL DEFAULT 0,
    si_base_salary      DECIMAL(18,4) NOT NULL DEFAULT 0,
    si_employee         DECIMAL(18,4) NOT NULL DEFAULT 0,
    si_employer         DECIMAL(18,4) NOT NULL DEFAULT 0,
    taxable_income      DECIMAL(18,4) NOT NULL DEFAULT 0,
    tncn_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    salary_advance      DECIMAL(18,4) NOT NULL DEFAULT 0,
    delivery_order_count INT          NOT NULL DEFAULT 0,
    delivery_allowance  DECIMAL(18,4) NOT NULL DEFAULT 0,
    service_revenue     DECIMAL(18,4) NOT NULL DEFAULT 0,
    service_commission  DECIMAL(18,4) NOT NULL DEFAULT 0,
    net_salary          DECIMAL(18,4) NOT NULL DEFAULT 0,
    note                TEXT          NULL,
    branch_id           CHAR(36)      NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_run_employee (run_id, employee_id),
    FOREIGN KEY (run_id)      REFERENCES prl_payroll_runs(id),
    FOREIGN KEY (employee_id) REFERENCES prl_employees(id),
    INDEX idx_run      (run_id),
    INDEX idx_employee (employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_delivery_allowance_configs` *(không đổi từ v1.1.3)*
```sql
CREATE TABLE prl_delivery_allowance_configs (
    id                   CHAR(36)      NOT NULL,
    allowance_per_order  DECIMAL(18,4) NOT NULL DEFAULT 0,
    min_orders_per_month INT           NOT NULL DEFAULT 0,
    effective_from       DATE          NOT NULL,
    effective_to         DATE          NULL,
    description          VARCHAR(255)  NULL,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active            TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    INDEX idx_branch    (branch_id),
    INDEX idx_effective (effective_from, effective_to),
    CONSTRAINT fk_dac_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_service_commission_configs` *(không đổi từ v1.1.3)*
```sql
CREATE TABLE prl_service_commission_configs (
    id              CHAR(36)     NOT NULL,
    role            ENUM('main','support') NOT NULL,
    commission_rate DECIMAL(5,4) NOT NULL DEFAULT 0,
    effective_from  DATE         NOT NULL,
    effective_to    DATE         NULL,
    description     VARCHAR(255) NULL,
    branch_id       CHAR(36)     NOT NULL,
    created_by      CHAR(36)     NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_role_branch_from (role, branch_id, effective_from),
    INDEX idx_branch    (branch_id),
    INDEX idx_effective (effective_from, effective_to),
    CONSTRAINT fk_scc_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. SEED DATA

### BHXH — prl_si_configs (mặc định theo quy định hiện hành)

```sql
INSERT INTO prl_si_configs
  (id, si_employee_rate, si_employer_rate, si_base_cap, effective_from, description, created_by, created_at)
VALUES (
  UUID(),
  0.1050,   -- NV: 10.5% (BHXH 8% + BHYT 1.5% + BHTN 1%)
  0.2150,   -- DN: 21.5% (BHXH 17.5% + BHYT 3% + BHTN 1%)
  NULL,     -- Không giới hạn trần (hoặc set = 20 × lương cơ sở nếu cần)
  '2020-01-01',
  'Tỷ lệ BHXH theo NĐ 58/2020/NĐ-CP và NĐ 146/2018/NĐ-CP',
  'system',
  NOW()
);
```

### TNCN — prl_tax_brackets (7 bậc theo TT111/2013-BTC)

```sql
INSERT INTO prl_tax_brackets
  (id, bracket_level, income_from, income_to, tax_rate, progressive_deduction, effective_from, created_by, created_at)
VALUES
  -- Bậc 1: Thu nhập đến 5 triệu/tháng → 5%
  (UUID(), 1,         0,  5000000, 0.05,         0, '2013-01-01', 'system', NOW()),
  -- Bậc 2: 5–10 triệu → 10%
  (UUID(), 2,   5000000, 10000000, 0.10,    250000, '2013-01-01', 'system', NOW()),
  -- Bậc 3: 10–18 triệu → 15%
  (UUID(), 3,  10000000, 18000000, 0.15,    750000, '2013-01-01', 'system', NOW()),
  -- Bậc 4: 18–32 triệu → 20%
  (UUID(), 4,  18000000, 32000000, 0.20,   1650000, '2013-01-01', 'system', NOW()),
  -- Bậc 5: 32–52 triệu → 25%
  (UUID(), 5,  32000000, 52000000, 0.25,   3250000, '2013-01-01', 'system', NOW()),
  -- Bậc 6: 52–80 triệu → 30%
  (UUID(), 6,  52000000, 80000000, 0.30,   5850000, '2013-01-01', 'system', NOW()),
  -- Bậc 7: > 80 triệu → 35%
  (UUID(), 7,  80000000,      NULL, 0.35,   9850000, '2013-01-01', 'system', NOW());
```

> **Cách tính nhanh (công thức rút gọn):** `tncn = taxable_income × tax_rate - progressive_deduction`
> Ví dụ bậc 3: taxable = 15tr → tncn = 15,000,000 × 15% - 750,000 = 1,500,000đ

---

## IV. MIGRATION TỪ V1.1.3

```sql
-- prl_si_configs và prl_tax_brackets đã tồn tại từ v1.1.2.
-- Nếu chưa có seed data:
-- Chạy script INSERT ở mục III.

-- Nếu query tính lương dùng JOIN usr_users để lấy thông tin NV giao vận,
-- đổi sang JOIN sys_profiles:
-- Cũ: JOIN usr_users u ON u.id = o.delivery_staff_id
-- Mới: JOIN sys_profiles p ON p.id = o.delivery_staff_id
-- (không cần thay đổi schema, chỉ thay đổi logic tính lương)
```

---

## V. QUERY MẪU

### Preview phụ cấp giao vận (v1.1.5 — dùng sys_profiles)

```sql
SELECT
  sp.name                 AS staff_name,
  COUNT(o.id)             AS delivery_count,
  c.allowance_per_order,
  CASE WHEN COUNT(o.id) >= c.min_orders_per_month
       THEN COUNT(o.id) * c.allowance_per_order
       ELSE 0
  END                     AS expected_allowance
FROM shp_orders o
JOIN sys_profiles sp ON sp.id = o.delivery_staff_id
JOIN prl_delivery_allowance_configs c ON
  c.branch_id = o.branch_id
  AND c.effective_from <= LAST_DAY(CONCAT(:year,'-',:month,'-01'))
  AND (c.effective_to IS NULL OR c.effective_to >= CONCAT(:year,'-',:month,'-01'))
  AND c.is_active = 1
WHERE o.carrier_type = 'internal'
  AND o.status = 5
  AND YEAR(o.document_date)  = :year
  AND MONTH(o.document_date) = :month
  AND o.branch_id = :branch_id
GROUP BY o.delivery_staff_id, sp.name, c.allowance_per_order, c.min_orders_per_month;
```

### Kiểm tra tỷ lệ BHXH hiệu lực tại kỳ lương

```sql
SELECT si_employee_rate, si_employer_rate, si_base_cap, effective_from, effective_to
FROM prl_si_configs
WHERE effective_from <= LAST_DAY(CONCAT(:year,'-',:month,'-01'))
  AND (effective_to IS NULL OR effective_to >= CONCAT(:year,'-',:month,'-01'))
ORDER BY effective_from DESC
LIMIT 1;
```
