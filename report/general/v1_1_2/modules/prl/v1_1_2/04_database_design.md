# MODULE PRL — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** Đổi tên prl_employment_contracts → prl_salary_structures; thêm tncn_amount vào payroll_records

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1 |
|------|-----------------|
| `prl_employees` | Thêm `num_dependents` cho tính TNCN |
| `prl_salary_structures` | **Đổi tên từ** `prl_employment_contracts` |
| `prl_salary_structure_items` | **Đổi tên từ** `prl_contract_salary_items` |
| `prl_attendance_sheets` | Không đổi |
| `prl_attendance_records` | Không đổi |
| `prl_payroll_runs` | Không đổi |
| `prl_payroll_records` | Thêm `tncn_amount`, `taxable_income`, `si_employer_amount` |
| `prl_payroll_record_lines` | Không đổi |
| `prl_salary_advances` | Không đổi |
| `prl_employee_payables` | Không đổi |
| `prl_si_configs` | Không đổi |
| `prl_tax_brackets` | **Mới** — bảng thuế TNCN lũy tiến |

---

## II. THIẾT KẾ CHI TIẾT

### `prl_employees` *(cập nhật — thêm num_dependents)*
```sql
CREATE TABLE prl_employees (
    id                CHAR(36)      NOT NULL COMMENT 'Trùng với sys_profiles.id (1:1)',
    employee_code     VARCHAR(20)   NOT NULL,
    department_id     CHAR(36)      NULL,
    position_id       CHAR(36)      NULL,
    hire_date         DATE          NOT NULL,
    termination_date  DATE          NULL,
    num_dependents    TINYINT       NOT NULL DEFAULT 0
                      COMMENT 'Số người phụ thuộc được đăng ký giảm trừ TNCN',
    personal_tax_code VARCHAR(20)   NULL COMMENT 'Mã số thuế cá nhân',
    bank_account_number VARCHAR(50) NULL,
    bank_name         VARCHAR(255)  NULL,
    branch_id         CHAR(36)      NOT NULL,
    created_by        CHAR(36)      NOT NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by        CHAR(36)      NULL,
    updated_at        DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active         TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (employee_code),
    INDEX idx_branch (branch_id),
    CONSTRAINT fk_emp_profile FOREIGN KEY (id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_emp_branch  FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_salary_structures` *(đổi tên từ prl_employment_contracts)*
```sql
CREATE TABLE prl_salary_structures (
    id              CHAR(36)      NOT NULL,
    employee_id     CHAR(36)      NOT NULL,
    structure_code  VARCHAR(20)   NOT NULL,
    basic_salary    DECIMAL(18,4) NOT NULL,
    si_base_salary  DECIMAL(18,4) NOT NULL DEFAULT 0
                    COMMENT 'Lương đóng BHXH; thường = basic_salary',
    effective_from  DATE          NOT NULL,
    effective_to    DATE          NULL COMMENT 'NULL = không hết hạn',
    contract_type   VARCHAR(50)   NULL COMMENT 'Loại hình làm việc: FULL_TIME, PART_TIME, PROBATION',
    description     TEXT          NULL,
    is_active       TINYINT(1)    NOT NULL DEFAULT 1,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (structure_code),
    INDEX idx_employee (employee_id),
    INDEX idx_effective (effective_from, effective_to),
    CONSTRAINT fk_ss_employee FOREIGN KEY (employee_id) REFERENCES prl_employees(id),
    CONSTRAINT fk_ss_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_payroll_records` *(cập nhật — thêm TNCN)*
```sql
CREATE TABLE prl_payroll_records (
    id                CHAR(36)      NOT NULL,
    run_id            CHAR(36)      NOT NULL,
    employee_id       CHAR(36)      NOT NULL,
    worked_days       DECIMAL(5,2)  NOT NULL DEFAULT 0,
    total_working_days DECIMAL(5,2) NOT NULL DEFAULT 26,
    basic_salary      DECIMAL(18,4) NOT NULL DEFAULT 0,
    gross_salary      DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Lương gộp = basic × hệ số + phụ cấp - khấu trừ',
    si_base_salary    DECIMAL(18,4) NOT NULL DEFAULT 0,
    si_employee       DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'BHXH NV đóng (10.5%)',
    si_employer       DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'BHXH CT đóng (21.5%)',
    taxable_income    DECIMAL(18,4) NOT NULL DEFAULT 0
                      COMMENT 'Thu nhập chịu thuế = gross - si_employee - khấu trừ gia cảnh',
    tncn_amount       DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Thuế TNCN phải khấu trừ',
    salary_advance    DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Tạm ứng đã nhận trong kỳ',
    net_salary        DECIMAL(18,4) NOT NULL DEFAULT 0
                      COMMENT 'Lương thực nhận = gross - si_employee - tncn - salary_advance',
    note              TEXT          NULL,
    branch_id         CHAR(36)      NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_run_employee (run_id, employee_id),
    FOREIGN KEY (run_id)      REFERENCES prl_payroll_runs(id),
    FOREIGN KEY (employee_id) REFERENCES prl_employees(id),
    INDEX idx_run      (run_id),
    INDEX idx_employee (employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `prl_tax_brackets` *(MỚI — bảng thuế TNCN lũy tiến)*
```sql
CREATE TABLE prl_tax_brackets (
    id           CHAR(36)      NOT NULL,
    bracket_no   TINYINT       NOT NULL COMMENT 'Bậc 1-7',
    income_from  DECIMAL(18,4) NOT NULL COMMENT 'Thu nhập từ (VND/tháng)',
    income_to    DECIMAL(18,4) NULL     COMMENT 'Thu nhập đến (NULL = không giới hạn)',
    tax_rate     DECIMAL(5,4)  NOT NULL COMMENT 'Tỷ lệ thuế (0.05 = 5%)',
    effective_from DATE        NOT NULL DEFAULT '2020-01-01',
    is_active    TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_bracket (bracket_no, effective_from),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed biểu thuế TNCN 2024 (lũy tiến 7 bậc theo Thông tư 111/2013)
INSERT INTO prl_tax_brackets (id, bracket_no, income_from, income_to, tax_rate, effective_from) VALUES
(UUID(), 1,            0,   5000000, 0.05, '2020-01-01'),
(UUID(), 2,      5000000,  10000000, 0.10, '2020-01-01'),
(UUID(), 3,     10000000,  18000000, 0.15, '2020-01-01'),
(UUID(), 4,     18000000,  32000000, 0.20, '2020-01-01'),
(UUID(), 5,     32000000,  52000000, 0.25, '2020-01-01'),
(UUID(), 6,     52000000,  80000000, 0.30, '2020-01-01'),
(UUID(), 7,     80000000,        NULL, 0.35, '2020-01-01');
```

---

## III. CÔNG THỨC TNCN TRONG CODE

```sql
-- Function tính TNCN theo biểu lũy tiến
-- taxable = thu nhập chịu thuế (sau khấu trừ gia cảnh)
-- Trả về tổng thuế phải nộp

DELIMITER //
CREATE FUNCTION fn_calculate_pit(taxable DECIMAL(18,4))
RETURNS DECIMAL(18,4) DETERMINISTIC
BEGIN
    DECLARE pit DECIMAL(18,4) DEFAULT 0;
    DECLARE prev_limit DECIMAL(18,4) DEFAULT 0;
    DECLARE curr_limit DECIMAL(18,4);
    DECLARE rate DECIMAL(5,4);
    DECLARE cur CURSOR FOR
        SELECT income_to, tax_rate FROM prl_tax_brackets
        WHERE is_active = 1 ORDER BY bracket_no ASC;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;
    -- ... (logic lũy tiến)
    -- Thực hiện trong application code (PHP/JS) sẽ rõ ràng hơn
    RETURN pit;
END //
DELIMITER ;
```

---

## IV. MIGRATION TỪ V1.1

```sql
-- 1. Đổi tên bảng
RENAME TABLE prl_employment_contracts TO prl_salary_structures;
RENAME TABLE prl_contract_salary_items TO prl_salary_structure_items;

-- 2. Cập nhật prl_salary_structures
ALTER TABLE prl_salary_structures
  ADD COLUMN si_base_salary DECIMAL(18,4) NOT NULL DEFAULT 0 AFTER basic_salary,
  ADD COLUMN contract_type  VARCHAR(50) NULL;

-- 3. Thêm num_dependents vào prl_employees
ALTER TABLE prl_employees
  ADD COLUMN num_dependents    TINYINT NOT NULL DEFAULT 0,
  ADD COLUMN personal_tax_code VARCHAR(20) NULL;

-- 4. Thêm cột TNCN vào prl_payroll_records
ALTER TABLE prl_payroll_records
  ADD COLUMN si_employer    DECIMAL(18,4) NOT NULL DEFAULT 0,
  ADD COLUMN taxable_income DECIMAL(18,4) NOT NULL DEFAULT 0,
  ADD COLUMN tncn_amount    DECIMAL(18,4) NOT NULL DEFAULT 0;

-- 5. Tạo bảng biểu thuế và seed data
CREATE TABLE prl_tax_brackets (...);
INSERT INTO prl_tax_brackets ...;
```
