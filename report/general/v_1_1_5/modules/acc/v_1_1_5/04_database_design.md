# MODULE ACC — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- `acc_journal_entries`: cột `description` (đã có) được dùng bắt buộc trong PAYROLL_POSTED handler để phân biệt các dòng Dr 641 tách biệt
- Không thay đổi cấu trúc bảng; chỉ thay đổi logic handler

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1.3 |
|------|---------------------|
| `acc_accounts` | Không đổi |
| `acc_journal_vouchers` | Không đổi |
| `acc_journal_entries` | Không đổi cấu trúc — `description` dùng bắt buộc cho PAYROLL |
| `acc_general_ledger` | Không đổi |
| `acc_opening_balances` | Không đổi |
| `acc_event_mappings` | Không đổi |
| `acc_transaction_types` | Không đổi |
| `acc_transaction_type_accounts` | Không đổi |

---

## II. THIẾT KẾ CHI TIẾT

### `acc_accounts`
```sql
CREATE TABLE acc_accounts (
    id                     CHAR(36)     NOT NULL,
    account_number         VARCHAR(20)  NOT NULL,
    account_name           VARCHAR(255) NOT NULL,
    parent_account_number  VARCHAR(20)  NULL,
    account_level          TINYINT      NOT NULL COMMENT '1=Nhóm,2=Tổng hợp,3=Chi tiết,4=Tùy chỉnh',
    account_type           TINYINT      NOT NULL
                           COMMENT '1=Tài sản,2=Nguồn vốn,3=Doanh thu,4=Chi phí,5=XĐKQKD',
    normal_balance         ENUM('debit','credit') NOT NULL,
    is_detail_account      TINYINT(1)   NOT NULL DEFAULT 1 COMMENT 'Được ghi chép trực tiếp',
    is_customizable        TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'TK do DN tự thêm (cấp 4)',
    is_active              TINYINT(1)   NOT NULL DEFAULT 1,
    created_by             CHAR(36)     NOT NULL,
    created_at             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_account_number (account_number),
    INDEX idx_parent (parent_account_number),
    INDEX idx_level  (account_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_journal_vouchers`
```sql
CREATE TABLE acc_journal_vouchers (
    id              CHAR(36)      NOT NULL,
    document_number VARCHAR(50)   NOT NULL,
    voucher_date    DATE          NOT NULL,
    description     VARCHAR(500)  NULL,
    source_type     TINYINT       NOT NULL
                    COMMENT '1=Thủ công,2=SAL,3=PUR,4=FND,5=PRL,6=INV,7=SHP',
    source_id       CHAR(36)      NULL,
    total_debit     DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_credit    DECIMAL(18,4) NOT NULL DEFAULT 0,
    is_posted       TINYINT(1)    NOT NULL DEFAULT 0,
    fiscal_year     SMALLINT      NOT NULL,
    fiscal_period   TINYINT       NOT NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_source (source_type, source_id),
    INDEX idx_period (fiscal_year, fiscal_period, branch_id),
    CONSTRAINT fk_jv_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id),
    CONSTRAINT chk_jv_balanced CHECK (total_debit = total_credit)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_journal_entries`
```sql
CREATE TABLE acc_journal_entries (
    id              CHAR(36)      NOT NULL,
    voucher_id      CHAR(36)      NOT NULL,
    line_number     INT           NOT NULL,
    debit_account   VARCHAR(20)   NULL COMMENT 'NULL nếu là dòng Cr thuần',
    credit_account  VARCHAR(20)   NULL COMMENT 'NULL nếu là dòng Dr thuần',
    amount          DECIMAL(18,4) NOT NULL,
    description     VARCHAR(500)  NULL
                    COMMENT 'Mô tả dòng bút toán; bắt buộc điền cho PAYROLL_POSTED để phân biệt Dr 641',
    partner_id      CHAR(36)      NULL COMMENT 'FK → sys_profiles.id (KH/NCC)',
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_voucher_line (voucher_id, line_number),
    INDEX idx_debit   (debit_account),
    INDEX idx_credit  (credit_account),
    INDEX idx_voucher (voucher_id),
    CONSTRAINT fk_je_voucher FOREIGN KEY (voucher_id) REFERENCES acc_journal_vouchers(id) ON DELETE CASCADE,
    CONSTRAINT chk_je_account CHECK (
        (debit_account IS NOT NULL AND credit_account IS NULL)
        OR (debit_account IS NULL AND credit_account IS NOT NULL)
        OR (debit_account IS NOT NULL AND credit_account IS NOT NULL)
    ),
    CONSTRAINT chk_je_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_general_ledger`
```sql
CREATE TABLE acc_general_ledger (
    id               CHAR(36)      NOT NULL,
    account_number   VARCHAR(20)   NOT NULL,
    fiscal_year      SMALLINT      NOT NULL,
    fiscal_period    TINYINT       NOT NULL,
    opening_debit    DECIMAL(18,4) NOT NULL DEFAULT 0,
    opening_credit   DECIMAL(18,4) NOT NULL DEFAULT 0,
    period_debit     DECIMAL(18,4) NOT NULL DEFAULT 0,
    period_credit    DECIMAL(18,4) NOT NULL DEFAULT 0,
    closing_debit    DECIMAL(18,4) GENERATED ALWAYS AS (opening_debit + period_debit) STORED,
    closing_credit   DECIMAL(18,4) GENERATED ALWAYS AS (opening_credit + period_credit) STORED,
    is_closed        TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id        CHAR(36)      NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_account_period (account_number, fiscal_year, fiscal_period, branch_id),
    INDEX idx_branch  (branch_id, fiscal_year, fiscal_period),
    CONSTRAINT fk_gl_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_event_mappings`
```sql
CREATE TABLE acc_event_mappings (
    id              CHAR(36)     NOT NULL,
    event_code      VARCHAR(100) NOT NULL,
    description     VARCHAR(255) NULL,
    debit_account   VARCHAR(20)  NOT NULL,
    credit_account  VARCHAR(20)  NOT NULL,
    payment_method  VARCHAR(20)  NULL COMMENT 'cash|bank|credit — NULL=áp dụng tất cả',
    amount_formula  VARCHAR(255) NOT NULL DEFAULT 'total_amount'
                    COMMENT 'Công thức lấy tiền từ payload: total_amount, subtotal, tax_amount...',
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    INDEX idx_event_code (event_code, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_opening_balances` *(không đổi)*
```sql
CREATE TABLE acc_opening_balances (
    id             CHAR(36)      NOT NULL,
    fiscal_year    SMALLINT      NOT NULL,
    account_number VARCHAR(20)   NOT NULL,
    partner_id     CHAR(36)      NULL     COMMENT 'FK → sys_profiles.id; NULL=tài khoản không theo dõi đối tượng',
    debit_amount   DECIMAL(18,4) NOT NULL DEFAULT 0,
    credit_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id      CHAR(36)      NOT NULL,
    created_by     CHAR(36)      NOT NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_opening (fiscal_year, account_number, branch_id, partner_id),
    INDEX idx_fiscal_year (fiscal_year, branch_id),
    CONSTRAINT fk_ob_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_transaction_types` *(không đổi từ v1.1.2)*
```sql
CREATE TABLE acc_transaction_types (
    id               CHAR(36)     NOT NULL,
    code             VARCHAR(50)  NOT NULL,
    name             VARCHAR(255) NOT NULL,
    description      TEXT         NULL,
    document_type    VARCHAR(20)  NOT NULL DEFAULT 'MANUAL'
                     COMMENT 'Loại chứng từ sinh ra: MANUAL, ADJUSTMENT...',
    requires_partner TINYINT(1)   NOT NULL DEFAULT 0
                     COMMENT '1=Bắt buộc chọn đối tác (KH/NCC)',
    is_active        TINYINT(1)   NOT NULL DEFAULT 1,
    created_by       CHAR(36)     NOT NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_transaction_type_accounts` *(không đổi từ v1.1.2)*
```sql
CREATE TABLE acc_transaction_type_accounts (
    id                     CHAR(36)     NOT NULL,
    transaction_type_id    CHAR(36)     NOT NULL,
    line_number            INT          NOT NULL DEFAULT 1,
    default_debit_account  VARCHAR(20)  NOT NULL COMMENT 'TK Nợ mặc định — kế toán có thể override khi nhập',
    default_credit_account VARCHAR(20)  NOT NULL COMMENT 'TK Có mặc định',
    description            VARCHAR(255) NULL     COMMENT 'Mô tả dòng bút toán này',
    is_required            TINYINT(1)   NOT NULL DEFAULT 1
                           COMMENT '1=Bắt buộc; 0=Tùy chọn',
    PRIMARY KEY (id),
    UNIQUE KEY uk_type_line (transaction_type_id, line_number),
    INDEX idx_type (transaction_type_id),
    CONSTRAINT fk_tta_type FOREIGN KEY (transaction_type_id)
        REFERENCES acc_transaction_types(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. SEED DATA — acc_event_mappings (v1.1.5 đầy đủ)

```sql
-- Bán hàng thương mại
INSERT INTO acc_event_mappings (id, event_code, description, debit_account, credit_account, payment_method, is_active) VALUES
(UUID(), 'SALE_CASH',          'Bán hàng TM — tiền mặt',    '111',  '5111', 'cash',   1),
(UUID(), 'SALE_BANK',          'Bán hàng TM — chuyển khoản','112',  '5111', 'bank',   1),
(UUID(), 'SALE_CREDIT',        'Bán hàng TM — công nợ',      '131',  '5111', 'credit', 1),
(UUID(), 'SALE_COST_OF_GOODS', 'Giá vốn hàng bán',           '632',  '156',  NULL,     1),
(UUID(), 'SALE_RETURN_CASH',   'Trả hàng TM — hoàn TM',      '5111', '111',  'cash',   1),
(UUID(), 'SALE_RETURN_CREDIT', 'Trả hàng TM — giảm nợ',      '5111', '131',  'credit', 1);

-- Bán hàng dịch vụ
INSERT INTO acc_event_mappings (id, event_code, description, debit_account, credit_account, payment_method, is_active) VALUES
(UUID(), 'SALE_SERVICE_CASH',   'Bán DV — tiền mặt',    '111',  '5113', 'cash',   1),
(UUID(), 'SALE_SERVICE_BANK',   'Bán DV — chuyển khoản','112',  '5113', 'bank',   1),
(UUID(), 'SALE_SERVICE_CREDIT', 'Bán DV — công nợ',      '131',  '5113', 'credit', 1),
(UUID(), 'SALE_SERVICE_RETURN', 'Trả DV — giảm nợ',      '5113', '131',  'credit', 1);

-- Mua hàng
INSERT INTO acc_event_mappings (id, event_code, description, debit_account, credit_account, payment_method, is_active) VALUES
(UUID(), 'PURCHASE_CASH',    'Mua hàng TM',   '156',  '111', 'cash',   1),
(UUID(), 'PURCHASE_BANK',    'Mua hàng CK',   '156',  '112', 'bank',   1),
(UUID(), 'PURCHASE_CREDIT',  'Mua hàng nợ',   '156',  '331', 'credit', 1),
(UUID(), 'PURCHASE_VAT_INPUT', 'GTGT đầu vào','1331', '331', NULL,     1),
(UUID(), 'PURCHASE_RETURN',  'Trả hàng mua',  '331',  '156', NULL,     1),
(UUID(), 'PURCHASE_SHIPPING_INTO_STOCK_CREDIT', 'Phí VC vào kho — nợ', '156', '331', 'credit', 1),
(UUID(), 'PURCHASE_SHIPPING_INTO_STOCK_CASH',   'Phí VC vào kho — TM', '156', '111', 'cash',   1),
(UUID(), 'PURCHASE_SHIPPING_EXPENSE_CREDIT',    'Phí VC chi phí — nợ', '6411','331', 'credit', 1),
(UUID(), 'PURCHASE_SHIPPING_EXPENSE_CASH',      'Phí VC chi phí — TM', '6411','111', 'cash',   1);

-- Quỹ
INSERT INTO acc_event_mappings (id, event_code, description, debit_account, credit_account, payment_method, is_active) VALUES
(UUID(), 'CASH_RECEIVED',          'Thu tiền KH TM',    '111', '131', 'cash',  1),
(UUID(), 'CASH_RECEIVED_BANK',     'Thu tiền KH CK',    '112', '131', 'bank',  1),
(UUID(), 'CASH_PAID',              'Thanh toán NCC TM', '331', '111', 'cash',  1),
(UUID(), 'CASH_PAID_BANK',         'Thanh toán NCC CK', '331', '112', 'bank',  1),
(UUID(), 'COD_RECEIVED_INTERNAL',  'COD nội bộ nộp quỹ','111', '131', NULL,   1);

-- Lương (PAYROLL_POSTED xử lý multi-line trong handler code, không dùng acc_event_mappings)
-- Vẫn seed cho SALARY_PAYMENT
INSERT INTO acc_event_mappings (id, event_code, description, debit_account, credit_account, payment_method, is_active) VALUES
(UUID(), 'SALARY_PAYMENT_CASH', 'Chi lương TM',  '334', '111', 'cash', 1),
(UUID(), 'SALARY_PAYMENT_BANK', 'Chi lương CK',  '334', '112', 'bank', 1);

-- Kho
INSERT INTO acc_event_mappings (id, event_code, description, debit_account, credit_account, payment_method, is_active) VALUES
(UUID(), 'STOCK_RECEIPT_CONFIRMED',  'Nhập kho',           '156', '331', NULL, 1),
(UUID(), 'STOCK_ISSUE_CONFIRMED',    'Giá vốn xuất kho',   '632', '156', NULL, 1),
(UUID(), 'STOCK_ADJUSTMENT_UP',      'Tăng kho kiểm kê',   '156', '711', NULL, 1),
(UUID(), 'STOCK_ADJUSTMENT_DOWN',    'Giảm kho kiểm kê',   '632', '156', NULL, 1);

-- Vận chuyển
INSERT INTO acc_event_mappings (id, event_code, description, debit_account, credit_account, payment_method, is_active) VALUES
(UUID(), 'SHIPPING_COST_CREDIT', 'Phí VC ngoài — nợ', '6411', '331', 'credit', 1),
(UUID(), 'SHIPPING_COST_CASH',   'Phí VC ngoài — TM', '6411', '111', 'cash',   1),
(UUID(), 'SHIPPING_COST_BANK',   'Phí VC ngoài — CK', '6411', '112', 'bank',   1);
```

---

## IV. MIGRATION TỪ V1.1.3

```sql
-- Không có thay đổi cấu trúc bảng từ v1.1.3.
-- Chỉ thay đổi logic handler cho PAYROLL_POSTED.
-- Hành động cần thực hiện:

-- 1. Cập nhật code handler PAYROLL_POSTED để tạo dòng riêng biệt (application code)
-- 2. Kiểm tra lại các bút toán lương đã tạo từ v1.1.3:
--    Các bút toán cũ có Dr 641 gộp vẫn hợp lệ về mặt kế toán
--    Chỉ các bút toán mới từ v1.1.5 trở đi mới tách thành dòng riêng

-- 3. Nếu cần re-process các bút toán lương cũ (tùy chọn):
SELECT jv.id, jv.source_id AS run_id
FROM acc_journal_vouchers jv
JOIN acc_journal_entries je ON je.voucher_id = jv.id
WHERE jv.source_type = 5  -- PRL
  AND je.debit_account = '641'
  AND (je.description IS NULL OR je.description NOT IN ('Phụ cấp giao vận', 'Hoa hồng KTV dịch vụ'))
  AND jv.voucher_date >= '2026-05-01';  -- Từ ngày áp dụng v1.1.5
```

---

## V. QUERY MẪU

### Phân tích chi phí lương theo loại (v1.1.5)

```sql
SELECT
    je.description      AS salary_type,
    je.debit_account    AS account,
    SUM(je.amount)      AS total_amount,
    MONTH(jv.voucher_date) AS month
FROM acc_journal_entries je
JOIN acc_journal_vouchers jv ON jv.id = je.voucher_id
WHERE jv.source_type = 5  -- PRL
  AND jv.fiscal_year = :year
  AND jv.branch_id = :branch_id
  AND je.debit_account IN ('641', '642', '622', '6422')
GROUP BY je.description, je.debit_account, MONTH(jv.voucher_date)
ORDER BY month, je.debit_account, je.description;
```

### Đối chiếu doanh thu thương mại vs dịch vụ

```sql
SELECT
  gl.branch_id,
  gl.account_number,
  CASE gl.account_number WHEN '5111' THEN 'Hàng hóa' WHEN '5113' THEN 'Dịch vụ' END AS revenue_type,
  gl.period_credit AS period_revenue
FROM acc_general_ledger gl
WHERE gl.account_number IN ('5111', '5113')
  AND gl.fiscal_year   = :year
  AND gl.fiscal_period = :month
ORDER BY gl.branch_id, gl.account_number;
```
