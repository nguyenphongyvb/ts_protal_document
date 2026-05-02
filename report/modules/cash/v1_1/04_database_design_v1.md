# MODULE QUỸ — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. DANH SÁCH BẢNG MODULE CASH

| Bảng | Loại | Mô tả |
|------|------|-------|
| `cash_funds` | Master | Quỹ tiền mặt / tài khoản NH |
| `cash_receipts` | Transaction | Phiếu thu |
| `cash_receipt_lines` | Detail | Dòng chi tiết phiếu thu |
| `cash_payments` | Transaction | Phiếu chi |
| `cash_payment_lines` | Detail | Dòng chi tiết phiếu chi |
| `employee_advances` | Transaction | Tạm ứng nhân viên |
| `advance_settlement_lines` | Detail | Dòng quyết toán tạm ứng |
| `bank_statements` | Import | Sao kê ngân hàng |
| `bank_statement_lines` | Detail | Giao dịch từng dòng sao kê |
| `bank_reconciliations` | Transaction | Kỳ đối chiếu NH |
| `fund_balances` | Ledger | Số dư quỹ theo kỳ |

*Bảng từ v3 database đã có: `cash_receipts`, `cash_payments`, `fund_balances`, `bank_reconciliations` — mở rộng thêm.*

---

## 2. THIẾT KẾ CHI TIẾT

### 2.1 `cash_funds` — Quỹ tiền mặt / Tài khoản ngân hàng (MỚI)

```sql
CREATE TABLE cash_funds (
    id                  CHAR(36)      NOT NULL,
    code                VARCHAR(20)   NOT NULL,
    name                VARCHAR(255)  NOT NULL,
    fund_type           TINYINT UNSIGNED NOT NULL DEFAULT 1
                        COMMENT '1=Tiền mặt,2=Ngân hàng',
    accounting_account  VARCHAR(20)   NOT NULL DEFAULT '111'
                        COMMENT 'TK kế toán: 111, 1111, 112...',
    bank_account_id     CHAR(36)      NULL     COMMENT 'FK → bank_accounts nếu fund_type=2',
    opening_balance     DECIMAL(18,4) NOT NULL DEFAULT 0,
    current_balance     DECIMAL(18,4) NOT NULL DEFAULT 0,
    is_default          TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id           CHAR(36)      NOT NULL,
    created_by          CHAR(36)      NOT NULL,
    created_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by          CHAR(36)      NULL,
    updated_at          DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active           TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id),
    INDEX idx_branch (branch_id),
    CONSTRAINT fk_cf_bank_account FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id),
    CONSTRAINT fk_cf_branch       FOREIGN KEY (branch_id)       REFERENCES branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.2 `cash_receipts` — Phiếu thu (mở rộng từ v3)

```sql
CREATE TABLE cash_receipts (
    id                   CHAR(36)      NOT NULL,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    receipt_type         TINYINT UNSIGNED NOT NULL DEFAULT 1
                         COMMENT '1=Thu KH,2=Thu nợ cũ,3=Lãi NH,4=Thu khác,5=Nội bộ,6=Hoàn tạm ứng',
    fund_id              CHAR(36)      NOT NULL  COMMENT 'FK → cash_funds',
    partner_id           CHAR(36)      NULL,
    partner_type         TINYINT UNSIGNED NULL
                         COMMENT '1=Khách hàng,2=NCC,3=Nhân viên',
    amount               DECIMAL(18,4) NOT NULL,
    accounting_account   VARCHAR(20)   NOT NULL DEFAULT '131'
                         COMMENT 'TK đối ứng (131, 511, 711...)',
    description          TEXT          NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(50)   NULL,
    is_posted            TINYINT(1)    NOT NULL DEFAULT 0,
    is_reconciled        TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_fund          (fund_id),
    INDEX idx_partner       (partner_id),
    INDEX idx_document_date (document_date),
    INDEX idx_source        (source_document_type, source_document_id),
    INDEX idx_is_posted     (is_posted),
    INDEX idx_branch_date   (branch_id, document_date),
    CONSTRAINT fk_creceipt_fund   FOREIGN KEY (fund_id)   REFERENCES cash_funds(id),
    CONSTRAINT fk_creceipt_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
    CONSTRAINT chk_creceipt_amt   CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.3 `cash_receipt_lines` — Chi tiết phiếu thu (MỚI)

```sql
CREATE TABLE cash_receipt_lines (
    id                  CHAR(36)      NOT NULL,
    receipt_id          CHAR(36)      NOT NULL,
    line_number         INT UNSIGNED  NOT NULL DEFAULT 1,
    accounting_account  VARCHAR(20)   NOT NULL,
    partner_id          CHAR(36)      NULL,
    amount              DECIMAL(18,4) NOT NULL,
    description         VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    INDEX idx_receipt (receipt_id),
    CONSTRAINT fk_crl_receipt FOREIGN KEY (receipt_id) REFERENCES cash_receipts(id) ON DELETE CASCADE,
    CONSTRAINT chk_crl_amt    CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.4 `cash_payments` — Phiếu chi (mở rộng từ v3)

```sql
CREATE TABLE cash_payments (
    id                   CHAR(36)      NOT NULL,
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    payment_type         TINYINT UNSIGNED NOT NULL DEFAULT 1
                         COMMENT '1=Trả NCC,2=Chi phí,3=Lương,4=Tạm ứng,5=Nội bộ,6=Hoàn KH,7=Phí VC,8=Khác',
    fund_id              CHAR(36)      NOT NULL,
    partner_id           CHAR(36)      NULL,
    partner_type         TINYINT UNSIGNED NULL,
    amount               DECIMAL(18,4) NOT NULL,
    accounting_account   VARCHAR(20)   NOT NULL DEFAULT '331',
    description          TEXT          NULL,
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(50)   NULL,
    is_posted            TINYINT(1)    NOT NULL DEFAULT 0,
    is_reconciled        TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_fund          (fund_id),
    INDEX idx_partner       (partner_id),
    INDEX idx_document_date (document_date),
    INDEX idx_source        (source_document_type, source_document_id),
    INDEX idx_branch_date   (branch_id, document_date),
    CONSTRAINT fk_cpayment_fund   FOREIGN KEY (fund_id)   REFERENCES cash_funds(id),
    CONSTRAINT fk_cpayment_branch FOREIGN KEY (branch_id) REFERENCES branches(id),
    CONSTRAINT chk_cpayment_amt   CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.5 `employee_advances` — Tạm ứng nhân viên (MỚI)

```sql
CREATE TABLE employee_advances (
    id                    CHAR(36)      NOT NULL,
    document_number       VARCHAR(50)   NOT NULL,
    document_date         DATE          NOT NULL,
    employee_id           CHAR(36)      NOT NULL  COMMENT 'FK → partners (partner_type=3)',
    amount                DECIMAL(18,4) NOT NULL,
    purpose               TEXT          NOT NULL,
    expected_settle_date  DATE          NULL,
    cash_payment_id       CHAR(36)      NULL       COMMENT 'Phiếu chi tạm ứng',
    amount_settled        DECIMAL(18,4) NOT NULL DEFAULT 0,
    amount_remaining      DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                TINYINT UNSIGNED NOT NULL DEFAULT 1
                          COMMENT '1=Chờ duyệt,2=Đã ứng,3=Đã quyết toán,4=Từ chối',
    branch_id             CHAR(36)      NOT NULL,
    created_by            CHAR(36)      NOT NULL,
    created_at            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by            CHAR(36)      NULL,
    updated_at            DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_employee      (employee_id),
    INDEX idx_status        (status),
    INDEX idx_document_date (document_date),
    CONSTRAINT fk_ea_employee FOREIGN KEY (employee_id) REFERENCES partners(id),
    CONSTRAINT fk_ea_payment  FOREIGN KEY (cash_payment_id) REFERENCES cash_payments(id),
    CONSTRAINT chk_ea_amount  CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.6 `advance_settlement_lines` — Dòng quyết toán tạm ứng (MỚI)

```sql
CREATE TABLE advance_settlement_lines (
    id                  CHAR(36)      NOT NULL,
    advance_id          CHAR(36)      NOT NULL,
    settlement_date     DATE          NOT NULL,
    expense_account     VARCHAR(20)   NOT NULL COMMENT 'TK chi phí (641, 642, 6421...)',
    amount              DECIMAL(18,4) NOT NULL,
    description         VARCHAR(500)  NULL,
    receipt_document    VARCHAR(100)  NULL  COMMENT 'Số hóa đơn/biên lai chứng từ',
    PRIMARY KEY (id),
    INDEX idx_advance (advance_id),
    CONSTRAINT fk_asl_advance FOREIGN KEY (advance_id) REFERENCES employee_advances(id) ON DELETE CASCADE,
    CONSTRAINT chk_asl_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.7 `bank_statements` — Sao kê ngân hàng (MỚI)

```sql
CREATE TABLE bank_statements (
    id                CHAR(36)      NOT NULL,
    bank_account_id   CHAR(36)      NOT NULL,
    statement_date_from DATE        NOT NULL,
    statement_date_to   DATE        NOT NULL,
    opening_balance   DECIMAL(18,4) NOT NULL DEFAULT 0,
    closing_balance   DECIMAL(18,4) NOT NULL DEFAULT 0,
    import_date       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status            TINYINT UNSIGNED NOT NULL DEFAULT 1
                      COMMENT '1=Nhập,2=Đang đối chiếu,3=Đã đối chiếu',
    branch_id         CHAR(36)      NOT NULL,
    created_by        CHAR(36)      NOT NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_bank_account (bank_account_id),
    INDEX idx_period       (statement_date_from, statement_date_to),
    CONSTRAINT fk_bs_bank   FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id),
    CONSTRAINT fk_bs_branch FOREIGN KEY (branch_id)       REFERENCES branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.8 `bank_statement_lines` — Giao dịch sao kê (MỚI)

```sql
CREATE TABLE bank_statement_lines (
    id                      CHAR(36)      NOT NULL,
    statement_id            CHAR(36)      NOT NULL,
    transaction_date        DATE          NOT NULL,
    value_date              DATE          NULL,
    description             VARCHAR(500)  NULL,
    debit_amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    credit_amount           DECIMAL(18,4) NOT NULL DEFAULT 0,
    balance                 DECIMAL(18,4) NOT NULL DEFAULT 0,
    reference_number        VARCHAR(100)  NULL,
    match_status            TINYINT UNSIGNED NOT NULL DEFAULT 1
                            COMMENT '1=Chưa khớp,2=Đã khớp,3=Bỏ qua',
    matched_document_id     CHAR(36)      NULL,
    matched_document_type   VARCHAR(50)   NULL,
    PRIMARY KEY (id),
    INDEX idx_statement      (statement_id),
    INDEX idx_transaction_date (transaction_date),
    INDEX idx_match_status   (match_status),
    CONSTRAINT fk_bsl_statement FOREIGN KEY (statement_id) REFERENCES bank_statements(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.9 `fund_balances` — Số dư quỹ theo kỳ (mở rộng từ v3)

```sql
CREATE TABLE fund_balances (
    id              CHAR(36)      NOT NULL,
    fiscal_year     SMALLINT      NOT NULL,
    fiscal_period   TINYINT       NOT NULL,
    fund_id         CHAR(36)      NOT NULL,
    opening_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_received  DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_paid      DECIMAL(18,4) NOT NULL DEFAULT 0,
    closing_balance DECIMAL(18,4) NOT NULL DEFAULT 0,
    is_closed       TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id       CHAR(36)      NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_fund_period (fiscal_year, fiscal_period, fund_id, branch_id),
    INDEX idx_fund   (fund_id),
    INDEX idx_period (fiscal_year, fiscal_period),
    CONSTRAINT fk_fb_fund   FOREIGN KEY (fund_id)   REFERENCES cash_funds(id),
    CONSTRAINT fk_fb_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 3. SEED DATA

```sql
-- Quỹ mặc định cho chi nhánh
INSERT INTO cash_funds (id, code, name, fund_type, accounting_account, opening_balance, is_default, branch_id, created_by)
VALUES
  (UUID(), 'QTM', 'Quỹ tiền mặt', 1, '111', 0, 1, '<branch_id>', '<admin_id>');

-- Sequences
INSERT INTO system_document_sequences (id, document_type, prefix, current_number, reset_yearly, branch_id)
VALUES
  (UUID(), 'RC', 'RC', 0, 1, '<branch_id>'),
  (UUID(), 'PC', 'PC', 0, 1, '<branch_id>'),
  (UUID(), 'ADV', 'ADV', 0, 1, '<branch_id>');

-- Accounting event mappings cho Cash
INSERT INTO accounting_event_mappings (id, event_code, description, debit_account, credit_account)
VALUES
  (UUID(), 'EMPLOYEE_ADVANCE',     'Tạm ứng nhân viên',      '141', '111'),
  (UUID(), 'ADVANCE_SETTLEMENT',   'Quyết toán tạm ứng CP',  '641', '141'),
  (UUID(), 'ADVANCE_RETURN',       'Hoàn tạm ứng dư',        '111', '141'),
  (UUID(), 'BANK_INTEREST_INCOME', 'Lãi tiền gửi NH',        '112', '515'),
  (UUID(), 'INTER_FUND_TRANSFER',  'Chuyển quỹ nội bộ',      '112', '111');
```

---

## 4. ĐÁNH GIÁ CHUẨN HÓA

| Chuẩn | Đánh giá | Ghi chú |
|-------|---------|---------|
| 1NF | ✅ | Mọi cột nguyên tử |
| 2NF | ✅ | PK đơn (UUID) |
| 3NF | ✅ | `current_balance` trong cash_funds và `closing_balance` trong fund_balances là denorm có chủ đích (tránh SUM scan) |
| Toàn vẹn | ✅ | FK đầy đủ, amounts CHECK > 0 |
| Audit trail | ✅ | Phiếu thu/chi có created_by/at, is_posted lock |
| Bank reconciliation | ✅ | bank_statement_lines ghi matched_document để trace |
