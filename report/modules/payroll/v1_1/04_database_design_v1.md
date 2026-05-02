# MODULE LƯƠNG — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. DANH SÁCH BẢNG MODULE PAYROLL

| Bảng | Loại | Mô tả |
|------|------|-------|
| `employee_departments` | Master | Phòng ban |
| `employee_positions` | Master | Chức vụ |
| `employees` | Master | Hồ sơ nhân viên (extend partners) |
| `employment_contracts` | Transaction | Hợp đồng lao động |
| `contract_salary_items` | Detail | Khoản lương trong HĐ |
| `payroll_salary_items` | Master | Danh mục khoản lương |
| `payroll_si_configs` | Config | Cấu hình tỷ lệ BHXH |
| `attendance_sheets` | Transaction | Bảng công theo kỳ |
| `attendance_records` | Detail | Công từng NV |
| `payroll_runs` | Transaction | Kỳ tính lương |
| `payroll_records` | Detail | Bảng lương từng NV |
| `payroll_record_lines` | Detail | Từng khoản lương |
| `salary_advances` | Transaction | Tạm ứng lương |
| `employee_payables` | Ledger | Công nợ lương NV |

---

## 2. THIẾT KẾ CHI TIẾT

### 2.1 `employee_departments` — Phòng ban

```sql
CREATE TABLE employee_departments (
    id          CHAR(36)     NOT NULL,
    code        VARCHAR(20)  NOT NULL,
    name        VARCHAR(255) NOT NULL,
    parent_id   CHAR(36)     NULL,
    branch_id   CHAR(36)     NOT NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id),
    CONSTRAINT fk_edept_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.2 `employee_positions` — Chức vụ

```sql
CREATE TABLE employee_positions (
    id          CHAR(36)     NOT NULL,
    code        VARCHAR(20)  NOT NULL,
    name        VARCHAR(255) NOT NULL,
    branch_id   CHAR(36)     NOT NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.3 `employees` — Hồ sơ nhân viên (extends partners)

```sql
CREATE TABLE employees (
    id                      CHAR(36)     NOT NULL  COMMENT 'PK = partners.id',
    date_of_birth           DATE         NULL,
    gender                  TINYINT UNSIGNED NULL   COMMENT '1=Nam,2=Nữ,3=Khác',
    id_card_number          VARCHAR(20)  NULL,
    id_card_date            DATE         NULL,
    id_card_place           VARCHAR(255) NULL,
    tax_code                VARCHAR(20)  NULL       COMMENT 'MSTCN',
    social_insurance_number VARCHAR(20)  NULL,
    department_id           CHAR(36)     NULL,
    position_id             CHAR(36)     NULL,
    hire_date               DATE         NULL,
    probation_end_date      DATE         NULL,
    termination_date        DATE         NULL,
    employment_status       TINYINT UNSIGNED NOT NULL DEFAULT 1
                            COMMENT '1=Đang làm,2=Nghỉ việc,3=Tạm nghỉ',
    salary_bank_account     VARCHAR(50)  NULL,
    salary_bank_id          CHAR(36)     NULL,
    num_dependents          TINYINT UNSIGNED NOT NULL DEFAULT 0,
    notes                   TEXT         NULL,
    PRIMARY KEY (id),
    INDEX idx_department (department_id),
    INDEX idx_status     (employment_status),
    CONSTRAINT fk_emp_partner   FOREIGN KEY (id)            REFERENCES partners(id),
    CONSTRAINT fk_emp_dept      FOREIGN KEY (department_id) REFERENCES employee_departments(id),
    CONSTRAINT fk_emp_position  FOREIGN KEY (position_id)   REFERENCES employee_positions(id),
    CONSTRAINT fk_emp_bank      FOREIGN KEY (salary_bank_id) REFERENCES banks(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.4 `payroll_salary_items` — Danh mục khoản lương

```sql
CREATE TABLE payroll_salary_items (
    id                  CHAR(36)      NOT NULL,
    code                VARCHAR(20)   NOT NULL UNIQUE,
    name                VARCHAR(255)  NOT NULL,
    item_type           TINYINT UNSIGNED NOT NULL DEFAULT 1
                        COMMENT '1=Thu nhập,2=Khấu trừ,3=Đóng góp CT',
    calculation_type    TINYINT UNSIGNED NOT NULL DEFAULT 1
                        COMMENT '1=Cố định,2=%lương CB,3=Công thức,4=Thủ công',
    formula             TEXT          NULL       COMMENT 'Công thức tính (nếu type=3)',
    rate                DECIMAL(10,6) NOT NULL DEFAULT 0 COMMENT 'Tỷ lệ nếu type=2',
    is_taxable          TINYINT(1)    NOT NULL DEFAULT 1,
    is_si_included      TINYINT(1)    NOT NULL DEFAULT 0,
    accounting_account  VARCHAR(20)   NULL,
    cost_center         VARCHAR(50)   NULL  COMMENT 'Trung tâm chi phí: SALES, ADMIN, LABOR',
    sort_order          INT           NOT NULL DEFAULT 0,
    is_active           TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.5 `payroll_si_configs` — Cấu hình BHXH/BHYT/BHTN

```sql
CREATE TABLE payroll_si_configs (
    id              CHAR(36)      NOT NULL,
    effective_date  DATE          NOT NULL,
    -- Tỷ lệ đóng (%)
    bhxh_ee_rate    DECIMAL(6,4)  NOT NULL DEFAULT 8.0000,
    bhyt_ee_rate    DECIMAL(6,4)  NOT NULL DEFAULT 1.5000,
    bhtn_ee_rate    DECIMAL(6,4)  NOT NULL DEFAULT 1.0000,
    bhxh_er_rate    DECIMAL(6,4)  NOT NULL DEFAULT 17.5000,
    bhyt_er_rate    DECIMAL(6,4)  NOT NULL DEFAULT 3.0000,
    bhtn_er_rate    DECIMAL(6,4)  NOT NULL DEFAULT 1.0000,
    -- Trần lương đóng BHXH
    si_salary_cap   DECIMAL(18,4) NOT NULL DEFAULT 46800000,
    -- Mức lương cơ sở
    base_salary_standard DECIMAL(18,4) NOT NULL DEFAULT 2340000,
    -- Giảm trừ gia cảnh
    personal_allowance   DECIMAL(18,4) NOT NULL DEFAULT 11000000,
    dependent_allowance  DECIMAL(18,4) NOT NULL DEFAULT 4400000,
    notes           TEXT          NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_effective_date (effective_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.6 `employment_contracts` — Hợp đồng lao động

```sql
CREATE TABLE employment_contracts (
    id                    CHAR(36)      NOT NULL,
    contract_number       VARCHAR(50)   NOT NULL,
    employee_id           CHAR(36)      NOT NULL,
    contract_type         TINYINT UNSIGNED NOT NULL DEFAULT 2
                          COMMENT '1=Thử việc,2=Xác định TH,3=Không xác định TH,4=Thời vụ',
    start_date            DATE          NOT NULL,
    end_date              DATE          NULL,
    base_salary           DECIMAL(18,4) NOT NULL DEFAULT 0,
    si_base_salary        DECIMAL(18,4) NOT NULL DEFAULT 0,
    probation_salary_rate DECIMAL(10,6) NOT NULL DEFAULT 1.0,
    position_id           CHAR(36)      NULL,
    department_id         CHAR(36)      NULL,
    is_current            TINYINT(1)    NOT NULL DEFAULT 1,
    notes                 TEXT          NULL,
    branch_id             CHAR(36)      NOT NULL,
    created_by            CHAR(36)      NOT NULL,
    created_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by            CHAR(36)      NULL,
    updated_at            DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_contract_number_branch (contract_number, branch_id),
    INDEX idx_employee (employee_id),
    INDEX idx_is_current (employee_id, is_current),
    CONSTRAINT fk_ec_employee   FOREIGN KEY (employee_id)   REFERENCES employees(id),
    CONSTRAINT fk_ec_position   FOREIGN KEY (position_id)   REFERENCES employee_positions(id),
    CONSTRAINT fk_ec_department FOREIGN KEY (department_id) REFERENCES employee_departments(id),
    CONSTRAINT chk_ec_salary    CHECK (base_salary >= 0 AND si_base_salary >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.7 `contract_salary_items` — Khoản lương trong HĐ

```sql
CREATE TABLE contract_salary_items (
    id               CHAR(36)      NOT NULL,
    contract_id      CHAR(36)      NOT NULL,
    salary_item_id   CHAR(36)      NOT NULL,
    amount           DECIMAL(18,4) NOT NULL DEFAULT 0,
    note             VARCHAR(255)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_contract_item (contract_id, salary_item_id),
    CONSTRAINT fk_csi_contract FOREIGN KEY (contract_id)    REFERENCES employment_contracts(id) ON DELETE CASCADE,
    CONSTRAINT fk_csi_item     FOREIGN KEY (salary_item_id) REFERENCES payroll_salary_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.8 `attendance_sheets` — Bảng công theo kỳ

```sql
CREATE TABLE attendance_sheets (
    id                 CHAR(36)      NOT NULL,
    period_year        SMALLINT      NOT NULL,
    period_month       TINYINT       NOT NULL,
    standard_days      DECIMAL(4,2)  NOT NULL DEFAULT 26,
    status             TINYINT UNSIGNED NOT NULL DEFAULT 1
                       COMMENT '1=Nhập liệu,2=Đã khóa',
    branch_id          CHAR(36)      NOT NULL,
    created_by         CHAR(36)      NOT NULL,
    created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by         CHAR(36)      NULL,
    updated_at         DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_period_branch (period_year, period_month, branch_id),
    CONSTRAINT fk_as_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.9 `attendance_records` — Công từng nhân viên

```sql
CREATE TABLE attendance_records (
    id                  CHAR(36)      NOT NULL,
    attendance_sheet_id CHAR(36)      NOT NULL,
    employee_id         CHAR(36)      NOT NULL,
    worked_days         DECIMAL(4,2)  NOT NULL DEFAULT 0,
    annual_leave_days   DECIMAL(4,2)  NOT NULL DEFAULT 0,
    sick_leave_days     DECIMAL(4,2)  NOT NULL DEFAULT 0,
    unpaid_leave_days   DECIMAL(4,2)  NOT NULL DEFAULT 0,
    ot_normal_hours     DECIMAL(6,2)  NOT NULL DEFAULT 0,
    ot_weekend_hours    DECIMAL(6,2)  NOT NULL DEFAULT 0,
    ot_holiday_hours    DECIMAL(6,2)  NOT NULL DEFAULT 0,
    note                TEXT          NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_sheet_employee (attendance_sheet_id, employee_id),
    INDEX idx_employee (employee_id),
    CONSTRAINT fk_ar_sheet    FOREIGN KEY (attendance_sheet_id) REFERENCES attendance_sheets(id),
    CONSTRAINT fk_ar_employee FOREIGN KEY (employee_id)         REFERENCES employees(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.10 `payroll_runs` — Kỳ tính lương

```sql
CREATE TABLE payroll_runs (
    id              CHAR(36)      NOT NULL,
    period_year     SMALLINT      NOT NULL,
    period_month    TINYINT       NOT NULL,
    description     VARCHAR(255)  NULL,
    total_gross     DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_net       DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_si_ee     DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_si_er     DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_pit       DECIMAL(18,4) NOT NULL DEFAULT 0,
    status          TINYINT UNSIGNED NOT NULL DEFAULT 1
                    COMMENT '1=Nháp,2=Đã duyệt,3=Đã chi lương,4=Hủy',
    approved_by     CHAR(36)      NULL,
    approved_at     DATETIME      NULL,
    is_posted       TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by      CHAR(36)      NULL,
    updated_at      DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_period_branch (period_year, period_month, branch_id),
    INDEX idx_branch_period (branch_id, period_year, period_month),
    CONSTRAINT fk_pr_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.11 `payroll_records` — Bảng lương từng NV

```sql
CREATE TABLE payroll_records (
    id                 CHAR(36)      NOT NULL,
    payroll_run_id     CHAR(36)      NOT NULL,
    employee_id        CHAR(36)      NOT NULL,
    contract_id        CHAR(36)      NULL,
    worked_days        DECIMAL(4,2)  NOT NULL DEFAULT 0,
    standard_days      DECIMAL(4,2)  NOT NULL DEFAULT 26,
    gross_salary       DECIMAL(18,4) NOT NULL DEFAULT 0,
    si_base            DECIMAL(18,4) NOT NULL DEFAULT 0,
    si_employee        DECIMAL(18,4) NOT NULL DEFAULT 0,
    si_employer        DECIMAL(18,4) NOT NULL DEFAULT 0,
    taxable_income     DECIMAL(18,4) NOT NULL DEFAULT 0,
    pit_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    advance_deducted   DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_deductions   DECIMAL(18,4) NOT NULL DEFAULT 0,
    net_salary         DECIMAL(18,4) NOT NULL DEFAULT 0,
    status             TINYINT UNSIGNED NOT NULL DEFAULT 1
                       COMMENT '1=Nháp,2=Đã duyệt,3=Đã trả,4=Hủy',
    payment_date       DATE          NULL,
    cash_payment_id    CHAR(36)      NULL,
    note               TEXT          NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_run_employee (payroll_run_id, employee_id),
    INDEX idx_employee (employee_id),
    CONSTRAINT fk_prec_run      FOREIGN KEY (payroll_run_id) REFERENCES payroll_runs(id),
    CONSTRAINT fk_prec_employee FOREIGN KEY (employee_id)    REFERENCES employees(id),
    CONSTRAINT chk_prec_net     CHECK (net_salary >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.12 `payroll_record_lines` — Từng khoản lương

```sql
CREATE TABLE payroll_record_lines (
    id             CHAR(36)         NOT NULL,
    record_id      CHAR(36)         NOT NULL,
    salary_item_id CHAR(36)         NOT NULL,
    item_name      VARCHAR(255)     NOT NULL COMMENT 'Snapshot tên khoản',
    item_type      TINYINT UNSIGNED NOT NULL,
    amount         DECIMAL(18,4)    NOT NULL DEFAULT 0,
    note           VARCHAR(255)     NULL,
    PRIMARY KEY (id),
    INDEX idx_record      (record_id),
    INDEX idx_salary_item (salary_item_id),
    CONSTRAINT fk_prl_record FOREIGN KEY (record_id) REFERENCES payroll_records(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.13 `salary_advances` — Tạm ứng lương

```sql
CREATE TABLE salary_advances (
    id                  CHAR(36)      NOT NULL,
    document_number     VARCHAR(50)   NOT NULL,
    document_date       DATE          NOT NULL,
    employee_id         CHAR(36)      NOT NULL,
    amount              DECIMAL(18,4) NOT NULL,
    purpose             TEXT          NULL,
    deduct_period_year  SMALLINT      NULL  COMMENT 'Trừ vào lương kỳ nào',
    deduct_period_month TINYINT       NULL,
    cash_payment_id     CHAR(36)      NULL,
    status              TINYINT UNSIGNED NOT NULL DEFAULT 1
                        COMMENT '1=Chờ duyệt,2=Đã chi,3=Đã trừ lương,4=Từ chối',
    branch_id           CHAR(36)      NOT NULL,
    created_by          CHAR(36)      NOT NULL,
    created_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by          CHAR(36)      NULL,
    updated_at          DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_employee      (employee_id),
    INDEX idx_deduct_period (deduct_period_year, deduct_period_month),
    INDEX idx_status        (status),
    CONSTRAINT fk_sa_employee FOREIGN KEY (employee_id)   REFERENCES employees(id),
    CONSTRAINT fk_sa_payment  FOREIGN KEY (cash_payment_id) REFERENCES cash_payments(id),
    CONSTRAINT chk_sa_amount  CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.14 `employee_payables` — Công nợ lương NV

```sql
CREATE TABLE employee_payables (
    id               CHAR(36)      NOT NULL,
    employee_id      CHAR(36)      NOT NULL,
    payroll_run_id   CHAR(36)      NOT NULL,
    period_year      SMALLINT      NOT NULL,
    period_month     TINYINT       NOT NULL,
    original_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_paid      DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining DECIMAL(18,4) NOT NULL DEFAULT 0,
    status           TINYINT UNSIGNED NOT NULL DEFAULT 1
                     COMMENT '1=Chưa trả,2=Trả 1 phần,3=Đã trả đủ',
    branch_id        CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_employee_run (employee_id, payroll_run_id),
    INDEX idx_employee (employee_id),
    INDEX idx_status   (status),
    CONSTRAINT fk_ep_employee FOREIGN KEY (employee_id)   REFERENCES employees(id),
    CONSTRAINT fk_ep_run      FOREIGN KEY (payroll_run_id) REFERENCES payroll_runs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 3. SEED DATA

```sql
-- Cấu hình BHXH/BHYT 2026
INSERT INTO payroll_si_configs (id, effective_date, bhxh_ee_rate, bhyt_ee_rate, bhtn_ee_rate,
    bhxh_er_rate, bhyt_er_rate, bhtn_er_rate, si_salary_cap,
    base_salary_standard, personal_allowance, dependent_allowance, created_by)
VALUES (UUID(), '2026-01-01', 8.0, 1.5, 1.0, 17.5, 3.0, 1.0, 46800000,
    2340000, 11000000, 4400000, '<admin_id>');

-- Khoản lương cơ bản
INSERT INTO payroll_salary_items (id, code, name, item_type, calculation_type, is_taxable, is_si_included, accounting_account, sort_order)
VALUES
  (UUID(), 'BASIC',    'Lương cơ bản',            1, 1, 1, 1, '641', 10),
  (UUID(), 'MEAL',     'Phụ cấp ăn',              1, 1, 0, 0, '641', 20),
  (UUID(), 'PHONE',    'Phụ cấp điện thoại',      1, 1, 0, 0, '641', 30),
  (UUID(), 'TRANSPORT','Phụ cấp xăng xe',          1, 1, 0, 0, '641', 40),
  (UUID(), 'OT',       'Làm thêm giờ',             1, 3, 1, 0, '641', 50),
  (UUID(), 'BONUS',    'Thưởng',                   1, 4, 1, 0, '641', 60),
  (UUID(), 'BHXH_EE',  'BHXH phần NV (8%)',       2, 2, 0, 0, '338', 110),
  (UUID(), 'BHYT_EE',  'BHYT phần NV (1.5%)',     2, 2, 0, 0, '338', 120),
  (UUID(), 'BHTN_EE',  'BHTN phần NV (1%)',       2, 2, 0, 0, '338', 130),
  (UUID(), 'PIT',      'Thuế TNCN',                2, 3, 0, 0, '333', 140),
  (UUID(), 'ADVANCE',  'Trừ tạm ứng',              2, 4, 0, 0, '334', 150),
  (UUID(), 'BHXH_ER',  'BHXH phần CT (17.5%)',    3, 2, 0, 0, '338', 210),
  (UUID(), 'BHYT_ER',  'BHYT phần CT (3%)',       3, 2, 0, 0, '338', 220),
  (UUID(), 'BHTN_ER',  'BHTN phần CT (1%)',       3, 2, 0, 0, '338', 230);

-- Mapping kế toán
INSERT INTO accounting_event_mappings (id, event_code, description, debit_account, credit_account)
VALUES
  (UUID(), 'PAYROLL_POST_SALES',   'Hạch toán lương NVBH',        '641', '334'),
  (UUID(), 'PAYROLL_POST_ADMIN',   'Hạch toán lương NVHC',        '642', '334'),
  (UUID(), 'PAYROLL_POST_LABOR',   'Hạch toán lương CNSXB',       '622', '334'),
  (UUID(), 'PAYROLL_POST_SI_ER',   'Hạch toán BHXH phần CT',      '641', '338'),
  (UUID(), 'SALARY_PAYMENT_CASH',  'Chi lương tiền mặt',           '334', '111'),
  (UUID(), 'SALARY_PAYMENT_BANK',  'Chi lương chuyển khoản',       '334', '112'),
  (UUID(), 'SALARY_ADVANCE_CASH',  'Tạm ứng lương tiền mặt',      '334', '111');

-- Sequence
INSERT INTO system_document_sequences (id, document_type, prefix, current_number, reset_yearly, branch_id)
VALUES
  (UUID(), 'SAL_ADV', 'TA', 0, 1, '<branch_id>'),
  (UUID(), 'PAYROLL',  'PL', 0, 1, '<branch_id>');
```

---

## 4. ĐÁNH GIÁ CHUẨN HÓA

| Chuẩn | Đánh giá | Ghi chú |
|-------|---------|---------|
| 1NF | ✅ | Mọi cột nguyên tử |
| 2NF | ✅ | PK đơn UUID trên tất cả bảng chính |
| 3NF | ✅ | `total_gross`, `total_net`... trong `payroll_runs` là denorm tổng hợp — tránh re-scan |
| employees extends partners | ✅ | Quan hệ 1:1 FK, không duplicate dữ liệu |
| Cấu hình tỷ lệ BHXH | ✅ | Tách bảng `payroll_si_configs` để thay đổi theo năm |
| Snapshot khoản lương | ✅ | `item_name` trong `payroll_record_lines` là snapshot phòng dữ liệu thay đổi sau |
