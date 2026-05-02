# MODULE ACC — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** acc_accounts thêm account_level + is_customizable; thêm 2 bảng mới

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1 |
|------|-----------------|
| `acc_accounts` | Thêm `account_level`, `is_customizable` |
| `acc_journal_vouchers` | Không đổi |
| `acc_journal_entries` | Không đổi |
| `acc_general_ledger` | Không đổi |
| `acc_opening_balances` | Không đổi |
| `acc_event_mappings` | Thêm `payment_method` condition; cập nhật seed |
| `acc_transaction_types` | **Mới** — loại nghiệp vụ thủ công |
| `acc_transaction_type_accounts` | **Mới** — TK Nợ/Có mặc định cho từng loại |

---

## II. THIẾT KẾ CHI TIẾT

### `acc_accounts` *(cập nhật — thêm phân cấp)*
```sql
CREATE TABLE acc_accounts (
    id                    CHAR(36)     NOT NULL,
    account_number        VARCHAR(20)  NOT NULL,
    account_name          VARCHAR(255) NOT NULL,
    parent_account_number VARCHAR(20)  NULL,
    account_level         TINYINT      NOT NULL DEFAULT 2
                          COMMENT '1=Loại TK (1-9); 2=TK cấp 2 TT200; 3=TK cấp 3 TT200; 4=TK cấp 4 tùy chỉnh',
    account_type          TINYINT      NOT NULL
                          COMMENT '1=Tài sản, 2=Nợ phải trả, 3=Vốn CSH, 4=Doanh thu, 5=Chi phí',
    is_detail_account     TINYINT(1)   NOT NULL DEFAULT 1
                          COMMENT '1=Ghi sổ được; 0=Chỉ tổng hợp (cấp 1-2 thường = 0)',
    is_customizable       TINYINT(1)   NOT NULL DEFAULT 0
                          COMMENT '1=Doanh nghiệp tự tạo (cấp 4); 0=Chuẩn TT200',
    is_foreign_currency   TINYINT(1)   NOT NULL DEFAULT 0,
    description           TEXT         NULL,
    created_by            CHAR(36)     NOT NULL,
    created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active             TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_account_number (account_number),
    INDEX idx_parent (parent_account_number),
    INDEX idx_level  (account_level),
    CONSTRAINT chk_acc_level CHECK (account_level BETWEEN 1 AND 4),
    -- Cấp 4 phải có parent là cấp 3
    CONSTRAINT chk_customizable CHECK (
        is_customizable = 0 OR account_level = 4
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_event_mappings` *(cập nhật — thêm payment_method)*
```sql
CREATE TABLE acc_event_mappings (
    id              CHAR(36)     NOT NULL,
    event_code      VARCHAR(50)  NOT NULL,
    description     VARCHAR(255) NOT NULL,
    debit_account   VARCHAR(20)  NOT NULL,
    credit_account  VARCHAR(20)  NOT NULL,
    payment_method  VARCHAR(20)  NULL
                    COMMENT 'NULL=áp dụng cho mọi PG; cash/bank/credit để phân biệt',
    amount_formula  VARCHAR(255) NULL
                    COMMENT 'JSON: {"field":"total_amount","multiplier":1} hoặc cố định',
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_event_payment (event_code, payment_method),
    INDEX idx_event (event_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `acc_transaction_types` *(MỚI)*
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

### `acc_transaction_type_accounts` *(MỚI)*
```sql
CREATE TABLE acc_transaction_type_accounts (
    id                  CHAR(36)     NOT NULL,
    transaction_type_id CHAR(36)     NOT NULL,
    line_number         INT          NOT NULL DEFAULT 1,
    default_debit_account  VARCHAR(20) NOT NULL
                           COMMENT 'TK Nợ mặc định — kế toán có thể override khi nhập',
    default_credit_account VARCHAR(20) NOT NULL
                           COMMENT 'TK Có mặc định',
    description         VARCHAR(255) NULL
                         COMMENT 'Mô tả dòng bút toán này',
    is_required         TINYINT(1)   NOT NULL DEFAULT 1
                        COMMENT '1=Bắt buộc; 0=Tùy chọn',
    PRIMARY KEY (id),
    UNIQUE KEY uk_type_line (transaction_type_id, line_number),
    FOREIGN KEY (transaction_type_id) REFERENCES acc_transaction_types(id) ON DELETE CASCADE,
    INDEX idx_type (transaction_type_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. SEED DATA — event_mappings (cập nhật phân biệt phương thức TT)

```sql
-- Xóa seed cũ và thay bằng seed mới phân biệt payment_method
TRUNCATE acc_event_mappings;

INSERT INTO acc_event_mappings (id, event_code, description, debit_account, credit_account, payment_method) VALUES
-- === BÁN HÀNG ===
(UUID(),'SALE_CASH',             'Bán hàng thu tiền mặt',         '111',   '511',   'cash'),
(UUID(),'SALE_BANK',             'Bán hàng thu chuyển khoản',     '112',   '511',   'bank'),
(UUID(),'SALE_CREDIT',           'Bán hàng chịu (ghi công nợ)',   '131',   '511',   'credit'),
(UUID(),'SALE_VAT_OUTPUT',       'Thuế GTGT đầu ra',               '511',   '33311', NULL),
(UUID(),'SALE_COST_OF_GOODS',    'Xuất kho — ghi giá vốn',        '632',   '156',   NULL),
(UUID(),'SALE_RETURN_CASH',      'KH trả hàng — hoàn tiền mặt',   '511',   '111',   'cash'),
(UUID(),'SALE_RETURN_CREDIT',    'KH trả hàng — giảm công nợ',    '511',   '131',   'credit'),
(UUID(),'SALE_RETURN_STOCK',     'Nhập kho hàng KH trả',          '156',   '632',   NULL),

-- === MUA HÀNG ===
(UUID(),'PURCHASE_CASH',         'Mua hàng trả tiền mặt',         '156',   '111',   'cash'),
(UUID(),'PURCHASE_BANK',         'Mua hàng trả CK',               '156',   '112',   'bank'),
(UUID(),'PURCHASE_CREDIT',       'Mua hàng chịu (ghi công nợ)',   '156',   '331',   'credit'),
(UUID(),'PURCHASE_VAT_INPUT',    'Thuế GTGT đầu vào',              '1331',  '331',   NULL),
(UUID(),'PURCHASE_RETURN',       'Trả hàng mua — giảm công nợ',   '331',   '156',   NULL),

-- === THU / CHI QUỸ ===
(UUID(),'CASH_RECEIPT_CUSTOMER_CASH','Thu tiền KH — TM',          '111',   '131',   'cash'),
(UUID(),'CASH_RECEIPT_CUSTOMER_BANK','Thu tiền KH — CK',          '112',   '131',   'bank'),
(UUID(),'CASH_PAYMENT_SUPPLIER_CASH','Chi tiền NCC — TM',         '331',   '111',   'cash'),
(UUID(),'CASH_PAYMENT_SUPPLIER_BANK','Chi tiền NCC — CK',         '331',   '112',   'bank'),

-- === LƯƠNG ===
(UUID(),'PAYROLL_POST_SALES',    'Hạch toán lương NVBH',          '641',   '334',   NULL),
(UUID(),'PAYROLL_POST_ADMIN',    'Hạch toán lương NVHC',          '642',   '334',   NULL),
(UUID(),'PAYROLL_POST_LABOR',    'Hạch toán lương CN trực tiếp',  '622',   '334',   NULL),
(UUID(),'PAYROLL_SI_EMPLOYER',   'BHXH phần công ty đóng',        '641',   '3383',  NULL),
(UUID(),'PAYROLL_TNCN',          'Thuế TNCN khấu trừ',            '334',   '3335',  NULL),
(UUID(),'SALARY_PAYMENT_CASH',   'Chi lương tiền mặt',            '334',   '111',   'cash'),
(UUID(),'SALARY_PAYMENT_BANK',   'Chi lương chuyển khoản',        '334',   '112',   'bank'),

-- === VẬN CHUYỂN ===
(UUID(),'SHIPPING_COST_CREDIT',  'Phí VC — chịu công nợ',        '6411',  '331',   'credit'),
(UUID(),'SHIPPING_COST_CASH',    'Phí VC — trả tiền mặt',        '6411',  '111',   'cash'),
(UUID(),'SHIPPING_COST_BANK',    'Phí VC — trả CK',              '6411',  '112',   'bank'),

-- === KHO ===
(UUID(),'STOCK_ADJUSTMENT_UP',   'Tăng kho sau kiểm kê',         '156',   '711',   NULL),
(UUID(),'STOCK_ADJUSTMENT_DOWN', 'Giảm kho sau kiểm kê',         '632',   '156',   NULL);
```

---

## IV. SEED DATA — acc_transaction_types

```sql
INSERT INTO acc_transaction_types (id, code, name, requires_partner, created_by) VALUES
(UUID(), 'THU_KHAC',        'Thu tiền khác',              1, '<admin>'),
(UUID(), 'CHI_KHAC',        'Chi tiền khác',              0, '<admin>'),
(UUID(), 'DIEU_CHINH_KHO',  'Điều chỉnh kho thủ công',   0, '<admin>'),
(UUID(), 'CHI_PHI_VAN_PHONG','Chi phí văn phòng phẩm',   0, '<admin>'),
(UUID(), 'THU_LAI_TK_NH',   'Thu lãi tiết kiệm ngân hàng',1, '<admin>'),
(UUID(), 'KET_CHUYEN_LN',   'Kết chuyển lợi nhuận cuối năm',0,'<admin>');

-- Tài khoản mặc định cho từng loại
INSERT INTO acc_transaction_type_accounts (id, transaction_type_id, line_number, default_debit_account, default_credit_account, description) VALUES
(UUID(), (SELECT id FROM acc_transaction_types WHERE code='THU_KHAC'), 1, '111', '711', 'Thu tiền mặt — thu nhập khác'),
(UUID(), (SELECT id FROM acc_transaction_types WHERE code='CHI_KHAC'), 1, '811', '111', 'Chi tiền mặt — chi phí khác'),
(UUID(), (SELECT id FROM acc_transaction_types WHERE code='KET_CHUYEN_LN'), 1, '421', '911', 'Kết chuyển lợi nhuận sau thuế');
```

---

## V. MIGRATION TỪ V1.1

```sql
-- 1. Thêm cột vào acc_accounts
ALTER TABLE acc_accounts
  ADD COLUMN account_level    TINYINT    NOT NULL DEFAULT 2 AFTER account_number,
  ADD COLUMN is_customizable  TINYINT(1) NOT NULL DEFAULT 0 AFTER is_detail_account;

-- 2. Cập nhật level cho TK chuẩn hiện có
UPDATE acc_accounts SET account_level = 1
WHERE LENGTH(account_number) = 1;

UPDATE acc_accounts SET account_level = 2
WHERE LENGTH(account_number) = 3;

UPDATE acc_accounts SET account_level = 3
WHERE LENGTH(account_number) = 4;

-- 3. Thêm cột payment_method vào acc_event_mappings
ALTER TABLE acc_event_mappings
  ADD COLUMN payment_method VARCHAR(20) NULL AFTER credit_account,
  DROP INDEX uk_event_code,
  ADD UNIQUE KEY uk_event_payment (event_code, payment_method);

-- 4. Tạo 2 bảng mới
CREATE TABLE acc_transaction_types (...);
CREATE TABLE acc_transaction_type_accounts (...);
```
