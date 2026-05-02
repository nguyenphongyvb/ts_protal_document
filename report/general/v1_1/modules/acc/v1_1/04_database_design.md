# MODULE ACC — THIẾT KẾ CƠ SỞ DỮ LIỆU (Kế toán)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v3 |
|------|----------------|
| `acc_accounts` | Đổi tên từ `accounting_accounts` |
| `acc_journal_vouchers` | Đổi tên từ `journal_vouchers` |
| `acc_journal_entries` | Đổi tên từ `journal_entries` |
| `acc_general_ledger` | Đổi tên từ `general_ledger` |
| `acc_opening_balances` | Đổi tên từ `opening_balances` |
| `acc_event_mappings` | Đổi tên từ `accounting_event_mappings` |

---

## II. THIẾT KẾ CHI TIẾT

### `acc_accounts` — Hệ thống tài khoản (TT200/2014)
```sql
CREATE TABLE acc_accounts (
    id                    CHAR(36)     NOT NULL,
    account_number        VARCHAR(20)  NOT NULL,
    account_name          VARCHAR(255) NOT NULL,
    parent_account_number VARCHAR(20)  NULL,
    account_type          TINYINT      NOT NULL
                          COMMENT '1=Tài sản,2=Nợ phải trả,3=Vốn CSH,4=Doanh thu,5=Chi phí',
    is_detail_account     TINYINT(1)   NOT NULL DEFAULT 1,
    is_foreign_currency   TINYINT(1)   NOT NULL DEFAULT 0,
    description           TEXT         NULL,
    created_by            CHAR(36)     NOT NULL,
    created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active             TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_account_number (account_number),
    INDEX idx_parent (parent_account_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_journal_vouchers` — Chứng từ kế toán
```sql
CREATE TABLE acc_journal_vouchers (
    id                   CHAR(36)      NOT NULL,
    document_type        VARCHAR(20)   NOT NULL,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    posting_date         DATE          NOT NULL,
    description          VARCHAR(500)  NULL,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    currency_code        CHAR(3)       NOT NULL DEFAULT 'VND',
    exchange_rate        DECIMAL(18,6) NOT NULL DEFAULT 1,
    status               TINYINT       NOT NULL DEFAULT 1
                         COMMENT '1=Nháp,2=Đã hạch toán,3=Hủy',
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(20)   NULL,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active            TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    INDEX idx_document_number (document_number),
    INDEX idx_document_date   (document_date),
    INDEX idx_branch_date     (branch_id, document_date),
    INDEX idx_status          (status),
    INDEX idx_source          (source_document_type, source_document_id),
    CONSTRAINT fk_jv_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_journal_entries` — Bút toán Nợ/Có
```sql
CREATE TABLE acc_journal_entries (
    id                    CHAR(36)      NOT NULL,
    voucher_id            CHAR(36)      NOT NULL,
    line_number           INT           NOT NULL DEFAULT 1,
    account_number        VARCHAR(20)   NOT NULL,
    corresponding_account VARCHAR(20)   NULL,
    debit_amount          DECIMAL(18,4) NOT NULL DEFAULT 0,
    credit_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    partner_id            CHAR(36)      NULL COMMENT 'FK → sys_profiles.id',
    description           VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (voucher_id) REFERENCES acc_journal_vouchers(id) ON DELETE CASCADE,
    INDEX idx_voucher (voucher_id),
    INDEX idx_account (account_number),
    INDEX idx_partner (partner_id),
    CONSTRAINT chk_je_balance CHECK (
        (debit_amount >= 0 AND credit_amount = 0) OR
        (credit_amount >= 0 AND debit_amount = 0)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_general_ledger` — Sổ cái
```sql
CREATE TABLE acc_general_ledger (
    id             CHAR(36)      NOT NULL,
    fiscal_year    SMALLINT      NOT NULL,
    fiscal_period  TINYINT       NOT NULL,
    account_number VARCHAR(20)   NOT NULL,
    partner_id     CHAR(36)      NULL,
    opening_debit  DECIMAL(18,4) NOT NULL DEFAULT 0,
    opening_credit DECIMAL(18,4) NOT NULL DEFAULT 0,
    period_debit   DECIMAL(18,4) NOT NULL DEFAULT 0,
    period_credit  DECIMAL(18,4) NOT NULL DEFAULT 0,
    closing_debit  DECIMAL(18,4) NOT NULL DEFAULT 0,
    closing_credit DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id      CHAR(36)      NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_ledger (fiscal_year, fiscal_period, account_number, branch_id, partner_id),
    INDEX idx_account_period (account_number, fiscal_year, fiscal_period),
    INDEX idx_branch_period  (branch_id, fiscal_year, fiscal_period)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_opening_balances` — Số dư đầu kỳ
```sql
CREATE TABLE acc_opening_balances (
    id             CHAR(36)      NOT NULL,
    fiscal_year    SMALLINT      NOT NULL,
    account_number VARCHAR(20)   NOT NULL,
    partner_id     CHAR(36)      NULL,
    debit_amount   DECIMAL(18,4) NOT NULL DEFAULT 0,
    credit_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id      CHAR(36)      NOT NULL,
    created_by     CHAR(36)      NOT NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_opening (fiscal_year, account_number, branch_id, partner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_event_mappings` — Ánh xạ sự kiện → tài khoản
```sql
CREATE TABLE acc_event_mappings (
    id             CHAR(36)     NOT NULL,
    event_code     VARCHAR(50)  NOT NULL,
    description    VARCHAR(255) NOT NULL,
    debit_account  VARCHAR(20)  NOT NULL,
    credit_account VARCHAR(20)  NOT NULL,
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_event_code (event_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. SEED DATA — event_mappings

```sql
INSERT INTO acc_event_mappings (id, event_code, description, debit_account, credit_account) VALUES
-- Bán hàng
(UUID(),'SALE_CREDIT',           'Bán hàng chịu (nợ)',          '131','511'),
(UUID(),'SALE_CASH',             'Bán hàng thu tiền mặt',        '111','511'),
(UUID(),'SALE_BANK',             'Bán hàng chuyển khoản',        '112','511'),
(UUID(),'SALE_COST_OF_GOODS',    'Xuất kho giá vốn',             '632','156'),
(UUID(),'SALE_VAT_OUTPUT',       'Thuế GTGT đầu ra',             '511','33311'),
(UUID(),'SALE_RETURN',           'Trả hàng bán',                  '511','131'),
(UUID(),'SALE_RETURN_STOCK',     'Nhập kho hàng trả',            '156','632'),
-- Mua hàng
(UUID(),'PURCHASE_CREDIT',       'Mua hàng chịu',                '156','331'),
(UUID(),'PURCHASE_CASH',         'Mua hàng tiền mặt',            '156','111'),
(UUID(),'PURCHASE_VAT_INPUT',    'Thuế GTGT đầu vào',            '1331','331'),
(UUID(),'PURCHASE_RETURN',       'Trả hàng mua',                  '331','156'),
-- Thu/Chi quỹ
(UUID(),'CASH_RECEIPT_CUSTOMER', 'Thu tiền từ khách hàng',       '111','131'),
(UUID(),'CASH_RECEIPT_BANK',     'Thu từ ngân hàng',             '111','112'),
(UUID(),'CASH_PAYMENT_SUPPLIER', 'Chi tiền cho NCC',              '331','111'),
(UUID(),'CASH_PAYMENT_BANK',     'Nộp tiền vào ngân hàng',       '112','111'),
-- Lương
(UUID(),'PAYROLL_POST_SALES',    'Hạch toán lương NVBH',         '641','334'),
(UUID(),'PAYROLL_POST_ADMIN',    'Hạch toán lương NVHC',         '642','334'),
(UUID(),'PAYROLL_POST_LABOR',    'Hạch toán lương CN',           '622','334'),
(UUID(),'PAYROLL_POST_SI_ER',    'BHXH phần công ty',            '641','338'),
(UUID(),'SALARY_PAYMENT_CASH',   'Chi lương tiền mặt',           '334','111'),
(UUID(),'SALARY_PAYMENT_BANK',   'Chi lương chuyển khoản',       '334','112'),
(UUID(),'SALARY_ADVANCE_CASH',   'Tạm ứng lương',                '334','111'),
-- Vận chuyển
(UUID(),'SHIPPING_COST_CREDIT',  'Phí VC công ty chịu (nợ)',     '6411','331'),
(UUID(),'SHIPPING_COST_CASH',    'Phí VC công ty chịu (TM)',     '6411','111'),
(UUID(),'RETURN_SHIPPING_COST',  'Phí hoàn hàng',                '6411','331'),
-- Kho
(UUID(),'STOCK_ADJUSTMENT_UP',   'Tăng kho - kiểm kê',           '156','711'),
(UUID(),'STOCK_ADJUSTMENT_DOWN', 'Giảm kho - kiểm kê',           '632','156');
```

---

## IV. RÀNG BUỘC TOÀN VẸN

```sql
-- View kiểm tra công nợ KH vs TK 131
CREATE VIEW v_receivable_vs_gl AS
SELECT cr.branch_id,
    SUM(cr.amount_remaining) AS receivable_book,
    gl.closing_debit - gl.closing_credit AS gl_131
FROM sal_customer_receivables cr
JOIN acc_general_ledger gl ON gl.branch_id = cr.branch_id
    AND gl.account_number = '131'
    AND gl.fiscal_year = YEAR(NOW())
    AND gl.fiscal_period = MONTH(NOW())
WHERE cr.status < 3
GROUP BY cr.branch_id;
```
