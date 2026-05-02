# MODULE PRL — THIẾT KẾ CƠ SỞ DỮ LIỆU (Lương)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ module/payroll v1.1 |
|------|--------------------------------|
| `prl_employee_departments` | Đổi tên |
| `prl_employee_positions` | Đổi tên |
| `prl_employees` | Đổi tên + `id` liên kết `sys_profiles.id` |
| `prl_employment_contracts` | Đổi tên |
| `prl_contract_salary_items` | Đổi tên |
| `prl_salary_items` | Đổi tên từ `payroll_salary_items` |
| `prl_si_configs` | Đổi tên từ `payroll_si_configs` |
| `prl_attendance_sheets` | Đổi tên |
| `prl_attendance_records` | Đổi tên |
| `prl_payroll_runs` | Đổi tên |
| `prl_payroll_records` | Đổi tên + thêm `cash_payment_id` |
| `prl_payroll_record_lines` | Đổi tên |
| `prl_salary_advances` | Đổi tên |
| `prl_employee_payables` | Đổi tên |

---

## II. QUAN HỆ VỚI PROFILE

```
sys_profiles (entity_type=individual, type_code=EMPLOYEE)
    └── prl_employees.id = sys_profiles.id  (1:1 extends)

Khi tạo nhân viên:
  1. INSERT sys_profiles (entity_type='individual', ...)
  2. INSERT sys_profile_types (type_code='EMPLOYEE')
  3. INSERT prl_employees (id = profile.id, ...)
```

---

## III. THIẾT KẾ CHI TIẾT

### `prl_employee_departments`
```sql
CREATE TABLE prl_employee_departments (
    id        CHAR(36)     NOT NULL,
    code      VARCHAR(20)  NOT NULL,
    name      VARCHAR(255) NOT NULL,
    parent_id CHAR(36)     NULL,
    branch_id CHAR(36)     NOT NULL,
    is_active TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id),
    CONSTRAINT fk_edept_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_employee_positions`
```sql
CREATE TABLE prl_employee_positions (
    id        CHAR(36)     NOT NULL,
    code      VARCHAR(20)  NOT NULL,
    name      VARCHAR(255) NOT NULL,
    branch_id CHAR(36)     NOT NULL,
    is_active TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_employees` *(extends sys_profiles)*
```sql
CREATE TABLE prl_employees (
    id                      CHAR(36)         NOT NULL COMMENT 'PK = sys_profiles.id',
    date_of_birth           DATE             NULL,
    gender                  TINYINT UNSIGNED NULL    COMMENT '1=Nam,2=Nữ,3=Khác',
    id_card_number          VARCHAR(20)      NULL,
    id_card_date            DATE             NULL,
    id_card_place           VARCHAR(255)     NULL,
    tax_code                VARCHAR(20)      NULL,
    social_insurance_number VARCHAR(20)      NULL,
    department_id           CHAR(36)         NULL,
    position_id             CHAR(36)         NULL,
    hire_date               DATE             NULL,
    probation_end_date      DATE             NULL,
    termination_date        DATE             NULL,
    employment_status       TINYINT UNSIGNED NOT NULL DEFAULT 1
                            COMMENT '1=Đang làm,2=Nghỉ việc,3=Tạm nghỉ',
    salary_bank_account     VARCHAR(50)      NULL,
    salary_bank_id          CHAR(36)         NULL,
    num_dependents          TINYINT UNSIGNED NOT NULL DEFAULT 0,
    notes                   TEXT             NULL,
    PRIMARY KEY (id),
    INDEX idx_department (department_id),
    INDEX idx_status     (employment_status),
    CONSTRAINT fk_emp_profile   FOREIGN KEY (id)            REFERENCES sys_profiles(id),
    CONSTRAINT fk_emp_dept      FOREIGN KEY (department_id) REFERENCES prl_employee_departments(id),
    CONSTRAINT fk_emp_position  FOREIGN KEY (position_id)   REFERENCES prl_employee_positions(id),
    CONSTRAINT fk_emp_bank      FOREIGN KEY (salary_bank_id) REFERENCES sys_banks(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_salary_items`
```sql
CREATE TABLE prl_salary_items (
    id                  CHAR(36)         NOT NULL,
    code                VARCHAR(20)      NOT NULL,
    name                VARCHAR(255)     NOT NULL,
    item_type           TINYINT UNSIGNED NOT NULL DEFAULT 1
                        COMMENT '1=Thu nhập,2=Khấu trừ,3=Đóng góp CT',
    calculation_type    TINYINT UNSIGNED NOT NULL DEFAULT 1
                        COMMENT '1=Cố định,2=%lương CB,3=Công thức,4=Thủ công',
    formula             TEXT             NULL,
    rate                DECIMAL(10,6)    NOT NULL DEFAULT 0,
    is_taxable          TINYINT(1)       NOT NULL DEFAULT 1,
    is_si_included      TINYINT(1)       NOT NULL DEFAULT 0,
    accounting_account  VARCHAR(20)      NULL,
    sort_order          INT              NOT NULL DEFAULT 0,
    is_active           TINYINT(1)       NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_si_configs`
```sql
CREATE TABLE prl_si_configs (
    id                   CHAR(36)      NOT NULL,
    effective_date       DATE          NOT NULL,
    bhxh_ee_rate         DECIMAL(6,4)  NOT NULL DEFAULT 8.0000,
    bhyt_ee_rate         DECIMAL(6,4)  NOT NULL DEFAULT 1.5000,
    bhtn_ee_rate         DECIMAL(6,4)  NOT NULL DEFAULT 1.0000,
    bhxh_er_rate         DECIMAL(6,4)  NOT NULL DEFAULT 17.5000,
    bhyt_er_rate         DECIMAL(6,4)  NOT NULL DEFAULT 3.0000,
    bhtn_er_rate         DECIMAL(6,4)  NOT NULL DEFAULT 1.0000,
    si_salary_cap        DECIMAL(18,4) NOT NULL DEFAULT 46800000,
    base_salary_standard DECIMAL(18,4) NOT NULL DEFAULT 2340000,
    personal_allowance   DECIMAL(18,4) NOT NULL DEFAULT 11000000,
    dependent_allowance  DECIMAL(18,4) NOT NULL DEFAULT 4400000,
    notes                TEXT          NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_effective_date (effective_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_attendance_sheets`
```sql
CREATE TABLE prl_attendance_sheets (
    id             CHAR(36)         NOT NULL,
    period_year    SMALLINT         NOT NULL,
    period_month   TINYINT          NOT NULL,
    standard_days  DECIMAL(4,2)     NOT NULL DEFAULT 26,
    status         TINYINT UNSIGNED NOT NULL DEFAULT 1
                   COMMENT '1=Nhập liệu,2=Đã khóa',
    branch_id      CHAR(36)         NOT NULL,
    created_by     CHAR(36)         NOT NULL,
    created_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by     CHAR(36)         NULL,
    updated_at     DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_period_branch (period_year, period_month, branch_id),
    CONSTRAINT fk_as_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_attendance_records`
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
    CONSTRAINT fk_ar_employee FOREIGN KEY (employee_id) REFERENCES prl_employees(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_payroll_runs`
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

### `prl_payroll_records` *(thêm cash_payment_id)*
```sql
CREATE TABLE prl_payroll_records (
    id               CHAR(36)         NOT NULL,
    payroll_run_id   CHAR(36)         NOT NULL,
    employee_id      CHAR(36)         NOT NULL,
    contract_id      CHAR(36)         NULL,
    worked_days      DECIMAL(4,2)     NOT NULL DEFAULT 0,
    standard_days    DECIMAL(4,2)     NOT NULL DEFAULT 26,
    gross_salary     DECIMAL(18,4)    NOT NULL DEFAULT 0,
    si_base          DECIMAL(18,4)    NOT NULL DEFAULT 0,
    si_employee      DECIMAL(18,4)    NOT NULL DEFAULT 0,
    si_employer      DECIMAL(18,4)    NOT NULL DEFAULT 0,
    taxable_income   DECIMAL(18,4)    NOT NULL DEFAULT 0,
    pit_amount       DECIMAL(18,4)    NOT NULL DEFAULT 0,
    advance_deducted DECIMAL(18,4)    NOT NULL DEFAULT 0,
    total_deductions DECIMAL(18,4)    NOT NULL DEFAULT 0,
    net_salary       DECIMAL(18,4)    NOT NULL DEFAULT 0,
    status           TINYINT UNSIGNED NOT NULL DEFAULT 1
                     COMMENT '1=Nháp,2=Đã duyệt,3=Đã trả,4=Hủy',
    payment_date     DATE             NULL,
    cash_payment_id  CHAR(36)         NULL
                     COMMENT 'FK → fnd_cash_payments.id',
    note             TEXT             NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_run_employee (payroll_run_id, employee_id),
    INDEX idx_employee (employee_id),
    CONSTRAINT fk_prec_run      FOREIGN KEY (payroll_run_id) REFERENCES prl_payroll_runs(id),
    CONSTRAINT fk_prec_employee FOREIGN KEY (employee_id)    REFERENCES prl_employees(id),
    CONSTRAINT chk_prec_net     CHECK (net_salary >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_payroll_record_lines`
```sql
CREATE TABLE prl_payroll_record_lines (
    id             CHAR(36)         NOT NULL,
    record_id      CHAR(36)         NOT NULL,
    salary_item_id CHAR(36)         NOT NULL,
    item_name      VARCHAR(255)     NOT NULL COMMENT 'Snapshot tên khoản',
    item_type      TINYINT UNSIGNED NOT NULL,
    amount         DECIMAL(18,4)    NOT NULL DEFAULT 0,
    note           VARCHAR(255)     NULL,
    PRIMARY KEY (id),
    INDEX idx_record (record_id),
    CONSTRAINT fk_prl_record FOREIGN KEY (record_id) REFERENCES prl_payroll_records(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_salary_advances`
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

### `prl_employee_payables`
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
                     COMMENT '1=Chưa trả,2=Trả 1 phần,3=Đã trả đủ',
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

### `prl_employment_contracts`
```sql
CREATE TABLE prl_employment_contracts (
    id                    CHAR(36)         NOT NULL,
    contract_number       VARCHAR(50)      NOT NULL,
    employee_id           CHAR(36)         NOT NULL,
    contract_type         TINYINT UNSIGNED NOT NULL DEFAULT 2
                          COMMENT '1=Thử việc,2=Xác định TH,3=Không xác định TH,4=Thời vụ',
    start_date            DATE             NOT NULL,
    end_date              DATE             NULL,
    base_salary           DECIMAL(18,4)    NOT NULL DEFAULT 0,
    si_base_salary        DECIMAL(18,4)    NOT NULL DEFAULT 0,
    probation_salary_rate DECIMAL(10,6)    NOT NULL DEFAULT 1.0,
    position_id           CHAR(36)         NULL,
    department_id         CHAR(36)         NULL,
    is_current            TINYINT(1)       NOT NULL DEFAULT 1,
    notes                 TEXT             NULL,
    branch_id             CHAR(36)         NOT NULL,
    created_by            CHAR(36)         NOT NULL,
    created_at            DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by            CHAR(36)         NULL,
    updated_at            DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_contract_branch (contract_number, branch_id),
    INDEX idx_employee (employee_id),
    CONSTRAINT fk_ec_employee FOREIGN KEY (employee_id) REFERENCES prl_employees(id),
    CONSTRAINT chk_ec_salary  CHECK (base_salary >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_contract_salary_items`
```sql
CREATE TABLE prl_contract_salary_items (
    id             CHAR(36)      NOT NULL,
    contract_id    CHAR(36)      NOT NULL,
    salary_item_id CHAR(36)      NOT NULL,
    amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    note           VARCHAR(255)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_contract_item (contract_id, salary_item_id),
    CONSTRAINT fk_csi_contract FOREIGN KEY (contract_id)    REFERENCES prl_employment_contracts(id) ON DELETE CASCADE,
    CONSTRAINT fk_csi_item     FOREIGN KEY (salary_item_id) REFERENCES prl_salary_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
