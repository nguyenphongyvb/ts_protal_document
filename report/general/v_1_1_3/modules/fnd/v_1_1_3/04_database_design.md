# MODULE FND — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** cash_receipts/payments thêm payment_method + bank_account_id; bỏ bank_reconciliations và advance_settlements

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1 |
|------|-----------------|
| `fnd_cash_receipts` | Thêm `payment_method`, `bank_account_id` |
| `fnd_cash_payments` | Thêm `payment_method`, `bank_account_id` |
| `fnd_fund_balances` | Thêm `fund_type` enum để phân biệt TM/NH |
| `fnd_bank_reconciliations` | **Bỏ** |
| `fnd_advance_settlements` | **Bỏ** |

> **Sau v1.1.2: Module FND chỉ có 3 bảng chính.**

---

## II. THIẾT KẾ CHI TIẾT

### `fnd_cash_receipts` *(cập nhật — thêm payment_method + bank)*
```sql
CREATE TABLE fnd_cash_receipts (
    id               CHAR(36)      NOT NULL,
    document_number  VARCHAR(50)   NOT NULL,
    document_date    DATE          NOT NULL,
    receipt_type     TINYINT       NOT NULL
                     COMMENT '1=Thu KH,2=Thu khác,3=Hoàn ứng NV',
    payment_method   ENUM('cash','bank') NOT NULL DEFAULT 'cash'
                     COMMENT 'cash=tiền mặt TK111; bank=ngân hàng TK112',
    bank_account_id  CHAR(36)      NULL
                     COMMENT 'FK → sys_bank_accounts.id (bắt buộc khi payment_method=bank)',
    amount           DECIMAL(18,4) NOT NULL,
    payer_id         CHAR(36)      NULL COMMENT 'FK → sys_profiles.id',
    payer_name       VARCHAR(255)  NULL,
    description      VARCHAR(500)  NULL,
    reference_number VARCHAR(100)  NULL COMMENT 'Số tham chiếu CK ngân hàng',
    is_posted        TINYINT(1)    NOT NULL DEFAULT 0,
    source_document_type VARCHAR(20) NULL
                     COMMENT 'sal_customer_receipts | manual',
    source_document_id   CHAR(36)  NULL,
    branch_id        CHAR(36)      NOT NULL,
    created_by       CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by       CHAR(36)      NULL,
    updated_at       DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_date    (document_date),
    INDEX idx_payer   (payer_id),
    INDEX idx_method  (payment_method),
    INDEX idx_source  (source_document_type, source_document_id),
    CONSTRAINT fk_cr_bank_account FOREIGN KEY (bank_account_id) REFERENCES sys_bank_accounts(id),
    CONSTRAINT fk_cr_branch       FOREIGN KEY (branch_id)       REFERENCES sys_branches(id),
    CONSTRAINT chk_cr_bank CHECK (
        payment_method = 'cash' OR bank_account_id IS NOT NULL
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `fnd_cash_payments` *(cập nhật — thêm payment_method + bank)*
```sql
CREATE TABLE fnd_cash_payments (
    id               CHAR(36)      NOT NULL,
    document_number  VARCHAR(50)   NOT NULL,
    document_date    DATE          NOT NULL,
    payment_type     TINYINT       NOT NULL
                     COMMENT '1=Thanh toán NCC,2=Trả lương,3=Chi phí khác',
    payment_method   ENUM('cash','bank') NOT NULL DEFAULT 'cash'
                     COMMENT 'cash=tiền mặt TK111; bank=ngân hàng TK112',
    bank_account_id  CHAR(36)      NULL
                     COMMENT 'FK → sys_bank_accounts.id (bắt buộc khi payment_method=bank)',
    amount           DECIMAL(18,4) NOT NULL,
    payee_id         CHAR(36)      NULL COMMENT 'FK → sys_profiles.id',
    payee_name       VARCHAR(255)  NULL,
    description      VARCHAR(500)  NULL,
    reference_number VARCHAR(100)  NULL COMMENT 'Số tham chiếu CK ngân hàng',
    is_posted        TINYINT(1)    NOT NULL DEFAULT 0,
    source_document_type VARCHAR(20) NULL
                     COMMENT 'pur_supplier_payments | prl_payroll_runs | manual',
    source_document_id   CHAR(36)  NULL,
    branch_id        CHAR(36)      NOT NULL,
    created_by       CHAR(36)      NOT NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by       CHAR(36)      NULL,
    updated_at       DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_date   (document_date),
    INDEX idx_payee  (payee_id),
    INDEX idx_method (payment_method),
    INDEX idx_source (source_document_type, source_document_id),
    CONSTRAINT fk_cp_bank_account FOREIGN KEY (bank_account_id) REFERENCES sys_bank_accounts(id),
    CONSTRAINT fk_cp_branch       FOREIGN KEY (branch_id)       REFERENCES sys_branches(id),
    CONSTRAINT chk_cp_bank CHECK (
        payment_method = 'cash' OR bank_account_id IS NOT NULL
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `fnd_fund_balances` *(cập nhật — thêm fund_type)*
```sql
CREATE TABLE fnd_fund_balances (
    id              CHAR(36)      NOT NULL,
    fiscal_year     SMALLINT      NOT NULL,
    fiscal_period   TINYINT       NOT NULL,
    fund_type       ENUM('cash','bank') NOT NULL DEFAULT 'cash'
                    COMMENT 'cash=TM TK111; bank=NH TK112',
    bank_account_id CHAR(36)      NULL
                    COMMENT 'NULL khi fund_type=cash; FK→sys_bank_accounts.id khi bank',
    opening_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_receipts  DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_payments  DECIMAL(18,4) NOT NULL DEFAULT 0,
    closing_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id       CHAR(36)      NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_balance (fiscal_year, fiscal_period, fund_type, bank_account_id, branch_id),
    INDEX idx_branch_period (branch_id, fiscal_year, fiscal_period),
    CONSTRAINT fk_fb_bank   FOREIGN KEY (bank_account_id) REFERENCES sys_bank_accounts(id),
    CONSTRAINT fk_fb_branch FOREIGN KEY (branch_id)       REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. VIEW ĐỐI CHIẾU QUỸ ↔ KẾ TOÁN

```sql
-- View kiểm tra số dư quỹ TM vs TK 111
CREATE OR REPLACE VIEW v_fund_vs_accounting_check AS
SELECT
    fb.branch_id,
    fb.fiscal_year,
    fb.fiscal_period,
    fb.fund_type,
    fb.closing_balance                         AS fund_balance,
    COALESCE(gl.closing_debit - gl.closing_credit, 0) AS gl_balance,
    fb.closing_balance - COALESCE(gl.closing_debit - gl.closing_credit, 0) AS diff
FROM fnd_fund_balances fb
LEFT JOIN acc_general_ledger gl ON
    gl.branch_id     = fb.branch_id
    AND gl.fiscal_year   = fb.fiscal_year
    AND gl.fiscal_period = fb.fiscal_period
    AND gl.account_number = CASE fb.fund_type WHEN 'cash' THEN '111' ELSE '112' END
WHERE fb.fund_type = 'cash';
```

---

## IV. MIGRATION TỪ V1.1

```sql
-- 1. Thêm cột payment_method + bank_account_id vào fnd_cash_receipts
ALTER TABLE fnd_cash_receipts
  ADD COLUMN payment_method  ENUM('cash','bank') NOT NULL DEFAULT 'cash' AFTER receipt_type,
  ADD COLUMN bank_account_id CHAR(36) NULL AFTER payment_method,
  ADD COLUMN reference_number VARCHAR(100) NULL,
  ADD INDEX idx_method (payment_method);

-- 2. Thêm cột tương tự vào fnd_cash_payments
ALTER TABLE fnd_cash_payments
  ADD COLUMN payment_method  ENUM('cash','bank') NOT NULL DEFAULT 'cash' AFTER payment_type,
  ADD COLUMN bank_account_id CHAR(36) NULL AFTER payment_method,
  ADD COLUMN reference_number VARCHAR(100) NULL,
  ADD INDEX idx_method (payment_method);

-- 3. Thêm fund_type + bank_account_id vào fnd_fund_balances
ALTER TABLE fnd_fund_balances
  ADD COLUMN fund_type       ENUM('cash','bank') NOT NULL DEFAULT 'cash',
  ADD COLUMN bank_account_id CHAR(36) NULL;

-- 4. Xóa bảng không còn dùng
DROP TABLE IF EXISTS fnd_bank_reconciliations;
DROP TABLE IF EXISTS fnd_advance_settlements;
```
