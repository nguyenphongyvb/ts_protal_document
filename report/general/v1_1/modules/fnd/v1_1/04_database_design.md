# MODULE FND — THIẾT KẾ CƠ SỞ DỮ LIỆU (Quỹ)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v3 |
|------|----------------|
| `fnd_cash_receipts` | Đổi tên từ `cash_receipts` |
| `fnd_cash_payments` | Đổi tên từ `cash_payments` |
| `fnd_fund_balances` | Đổi tên từ `fund_balances` |
| `fnd_bank_reconciliations` | Đổi tên từ `bank_reconciliations` |
| `fnd_advance_settlements` | **MỚI** — quyết toán tạm ứng |

---

## II. THIẾT KẾ CHI TIẾT

### `fnd_cash_receipts`
```sql
CREATE TABLE fnd_cash_receipts (
    id                   CHAR(36)      NOT NULL,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    receipt_type         TINYINT       NOT NULL DEFAULT 1
                         COMMENT '1=Thu từ KH,2=Thu nợ,3=Thu lãi,4=Thu khác,5=Chuyển quỹ,6=Hoàn tạm ứng',
    partner_id           CHAR(36)      NULL COMMENT 'FK → sys_profiles.id',
    amount               DECIMAL(18,4) NOT NULL,
    fund_type            TINYINT       NOT NULL DEFAULT 1
                         COMMENT '1=Tiền mặt,2=Ngân hàng',
    bank_account_id      CHAR(36)      NULL,
    accounting_account   VARCHAR(20)   NOT NULL DEFAULT '111',
    description          TEXT          NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL
                         COMMENT 'sal_customer_receipts|prl_payroll_records',
    is_posted            TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_document_date (document_date),
    INDEX idx_partner       (partner_id),
    INDEX idx_source        (source_document_type, source_document_id),
    CONSTRAINT fk_cr_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id),
    CONSTRAINT chk_cr_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `fnd_cash_payments`
```sql
CREATE TABLE fnd_cash_payments (
    id                   CHAR(36)      NOT NULL,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    payment_type         TINYINT       NOT NULL DEFAULT 1
                         COMMENT '1=Chi cho NCC,2=Chi lương,3=Chi tạm ứng,4=Chi khác,5=Chuyển quỹ,6=Chi phí VC,7=Hoàn tiền KH,8=Nộp thuế',
    partner_id           CHAR(36)      NULL COMMENT 'FK → sys_profiles.id',
    amount               DECIMAL(18,4) NOT NULL,
    fund_type            TINYINT       NOT NULL DEFAULT 1,
    bank_account_id      CHAR(36)      NULL,
    accounting_account   VARCHAR(20)   NOT NULL DEFAULT '111',
    description          TEXT          NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL
                         COMMENT 'pur_supplier_payments|prl_payroll_records|prl_salary_advances',
    is_posted            TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_document_date (document_date),
    INDEX idx_partner       (partner_id),
    INDEX idx_source        (source_document_type, source_document_id),
    CONSTRAINT fk_cp_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id),
    CONSTRAINT chk_cp_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `fnd_fund_balances`
```sql
CREATE TABLE fnd_fund_balances (
    id              CHAR(36)      NOT NULL,
    fiscal_year     SMALLINT      NOT NULL,
    fiscal_period   TINYINT       NOT NULL,
    fund_type       TINYINT       NOT NULL COMMENT '1=Tiền mặt,2=Ngân hàng',
    bank_account_id CHAR(36)      NULL,
    opening_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_received  DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_paid      DECIMAL(18,4) NOT NULL DEFAULT 0,
    closing_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id       CHAR(36)      NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_fund (fiscal_year, fiscal_period, fund_type, bank_account_id, branch_id),
    CONSTRAINT chk_fb_closing CHECK (
        ABS(closing_balance - (opening_balance + total_received - total_paid)) < 0.01
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `fnd_bank_reconciliations`
```sql
CREATE TABLE fnd_bank_reconciliations (
    id                CHAR(36)      NOT NULL,
    bank_account_id   CHAR(36)      NOT NULL,
    period_from       DATE          NOT NULL,
    period_to         DATE          NOT NULL,
    statement_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    book_balance      DECIMAL(18,4) NOT NULL DEFAULT 0,
    difference        DECIMAL(18,4) NOT NULL DEFAULT 0,
    status            TINYINT       NOT NULL DEFAULT 1
                      COMMENT '1=Nháp,2=Đã đối chiếu,3=Có chênh lệch',
    notes             TEXT          NULL,
    branch_id         CHAR(36)      NOT NULL,
    created_by        CHAR(36)      NOT NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by        CHAR(36)      NULL,
    updated_at        DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (bank_account_id) REFERENCES sys_bank_accounts(id),
    INDEX idx_bank_account  (bank_account_id),
    INDEX idx_period        (period_from, period_to)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `fnd_advance_settlements` *(MỚI)*
```sql
CREATE TABLE fnd_advance_settlements (
    id                  CHAR(36)      NOT NULL,
    document_number     VARCHAR(50)   NOT NULL,
    document_date       DATE          NOT NULL,
    employee_id         CHAR(36)      NOT NULL COMMENT 'FK → sys_profiles.id (EMPLOYEE)',
    advance_amount      DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Tổng tạm ứng',
    expense_amount      DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Chi phí thực tế',
    refund_amount       DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Hoàn trả (advance > expense)',
    additional_amount   DECIMAL(18,4) NOT NULL DEFAULT 0 COMMENT 'Cần trả thêm (expense > advance)',
    description         TEXT          NULL,
    status              TINYINT       NOT NULL DEFAULT 1
                        COMMENT '1=Nháp,2=Đã duyệt,3=Đã quyết toán',
    cash_receipt_id     CHAR(36)      NULL COMMENT 'Phiếu thu khi NV hoàn trả',
    cash_payment_id     CHAR(36)      NULL COMMENT 'Phiếu chi khi CT trả thêm',
    branch_id           CHAR(36)      NOT NULL,
    created_by          CHAR(36)      NOT NULL,
    created_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_employee (employee_id),
    CONSTRAINT fk_as_employee FOREIGN KEY (employee_id) REFERENCES sys_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. RÀNG BUỘC QUỸ ↔ KẾ TOÁN

```sql
-- Kiểm tra số dư quỹ khớp TK 111/112
CREATE VIEW v_fund_vs_gl AS
SELECT
    fb.branch_id,
    fb.fiscal_year,
    fb.fiscal_period,
    fb.fund_type,
    fb.closing_balance      AS fund_balance,
    (gl.closing_debit - gl.closing_credit) AS gl_balance,
    (fb.closing_balance - (gl.closing_debit - gl.closing_credit)) AS diff
FROM fnd_fund_balances fb
JOIN acc_general_ledger gl ON
    gl.fiscal_year   = fb.fiscal_year AND
    gl.fiscal_period = fb.fiscal_period AND
    gl.branch_id     = fb.branch_id AND
    gl.account_number = CASE fb.fund_type WHEN 1 THEN '111' WHEN 2 THEN '112' END AND
    gl.partner_id IS NULL;
```
