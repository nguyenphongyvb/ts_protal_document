# MODULE KẾ TOÁN — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Module:** Accounting (acc_*)  
**Phiên bản:** v1.3  
**Ngày:** 19/04/2026  
**Prefix bảng:** `acc_`

> **Thay đổi v1.3 so với v1.2:**
> - `acc_opening_balances`: thêm cột `fiscal_year` và `source` — lưu theo năm, không phải một lần duy nhất. Bản ghi năm đầu nhập tay (`source='manual'`); bản ghi các năm sau tự sinh khi **khóa sổ** toàn bộ năm trước (`source='system'`).
> - `acc_periods`: thêm `locked_by` / `locked_at` để phân biệt đóng kỳ (closed) và khóa kỳ (locked).
> - Công thức on-the-fly: dùng bản ghi `acc_opening_balances` gần nhất (≤ năm target), SUM `acc_ledger` từ năm đó trở đi. Khi năm trước đã khóa → bản ghi ob mới tồn tại → tự động chỉ SUM trong năm hiện tại.
> - Bỏ quy tắc "không mở lại kỳ đã đóng nếu kỳ sau có phát sinh" — thiết kế on-the-fly xử lý tự nhiên.

---

## MỤC LỤC

1. [Tổng quan bảng](#1-tổng-quan-bảng)
2. [DDL chi tiết từng bảng](#2-ddl-chi-tiết-từng-bảng)
3. [Sơ đồ quan hệ (ERD)](#3-sơ-đồ-quan-hệ-erd)
4. [Ràng buộc & Index](#4-ràng-buộc--index)
5. [Đánh giá chuẩn hóa (Normal Form)](#5-đánh-giá-chuẩn-hóa-normal-form)
6. [Seed Data mẫu](#6-seed-data-mẫu)
7. [So sánh với thiết kế cũ](#7-so-sánh-với-thiết-kế-cũ)

---

## 1. TỔNG QUAN BẢNG

| # | Tên bảng | Loại | Mô tả | Dòng ước tính |
|---|---|---|---|---|
| 1 | `acc_account_types` | Danh mục | Loại tài khoản (Tài sản, Nợ...) | ~10 |
| 2 | `acc_accounts` | Danh mục | Hệ thống tài khoản | ~200–500 |
| 3 | `acc_transaction_types` | Danh mục | Loại nghiệp vụ | ~20–50 |
| 4 | `acc_transaction_type_accounts` | Cấu hình | Mapping NV ↔ TK Nợ/Có | ~100–200 |
| 5 | `acc_fiscal_years` | Danh mục | Năm tài chính | ~10 (theo năm) |
| 6 | `acc_periods` | Danh mục | Kỳ kế toán (tháng) | ~120 (10 năm) |
| 7 | `acc_opening_balances` | Dữ liệu | Số dư đầu năm — 1 bản ghi/TK/năm | ~200–500 TK × N năm |
| 8 | `acc_vouchers` | Giao dịch | Chứng từ kế toán | Nhiều (hàng nghìn/năm) |
| 9 | `acc_transactions` | Giao dịch | Dòng bút toán Nợ/Có | Nhiều (n × vouchers) |
| 10 | `acc_ledger` | Tổng hợp | Chỉ lưu phát sinh trong kỳ — opening/closing tính on-the-fly | ~200 TK × 12 kỳ = ~2.400/năm |

**Tổng: 10 bảng**

---

## 2. DDL CHI TIẾT TỪNG BẢNG

### 2.1 `acc_account_types` — Loại tài khoản

```sql
CREATE TABLE acc_account_types (
    id                  CHAR(36)     NOT NULL PRIMARY KEY,
    code                VARCHAR(10)  NOT NULL UNIQUE   COMMENT 'Mã loại: 1,2,3...9,0',
    name                VARCHAR(255) NOT NULL           COMMENT 'Tên loại TK',
    normal_balance      ENUM('debit','credit','both') NOT NULL DEFAULT 'debit'
                                                        COMMENT 'Tính chất số dư bình thường',
    account_range_from  VARCHAR(10)  NOT NULL           COMMENT 'Đầu dải số TK (VD: 100)',
    account_range_to    VARCHAR(10)  NOT NULL           COMMENT 'Cuối dải số TK (VD: 199)',
    sort_order          SMALLINT     NOT NULL DEFAULT 0,
    description         TEXT         NULL,
    is_system           TINYINT(1)   NOT NULL DEFAULT 1  COMMENT '1 = Không cho xóa',
    is_active           TINYINT(1)   NOT NULL DEFAULT 1,
    created_by          CHAR(36)     NOT NULL,
    created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.2 `acc_accounts` — Hệ thống tài khoản

```sql
CREATE TABLE acc_accounts (
    id                    CHAR(36)     NOT NULL PRIMARY KEY,
    account_number        VARCHAR(20)  NOT NULL UNIQUE,
    account_name          VARCHAR(255) NOT NULL,
    account_type_id       CHAR(36)     NOT NULL         COMMENT 'FK → acc_account_types',
    parent_account_number VARCHAR(20)  NULL             COMMENT 'Tự tham chiếu — TK cha',
    level                 TINYINT      NOT NULL DEFAULT 1 COMMENT '1=TK tổng hợp, 2=chi tiết cấp 1...',
    normal_balance        ENUM('debit','credit','both') NOT NULL,
    is_detail_account     TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1=Được hạch toán, 0=Chỉ nhóm',
    is_foreign_currency   TINYINT(1)   NOT NULL DEFAULT 0,
    description           TEXT         NULL,
    created_by            CHAR(36)     NOT NULL,
    created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by            CHAR(36)     NULL,
    updated_at            DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active             TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT fk_acc_account_type
        FOREIGN KEY (account_type_id) REFERENCES acc_account_types(id),
    CONSTRAINT fk_acc_account_parent
        FOREIGN KEY (parent_account_number) REFERENCES acc_accounts(account_number),
    INDEX idx_parent    (parent_account_number),
    INDEX idx_type      (account_type_id),
    INDEX idx_is_detail (is_detail_account)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.3 `acc_transaction_types` — Loại nghiệp vụ

```sql
CREATE TABLE acc_transaction_types (
    id              CHAR(36)     NOT NULL PRIMARY KEY,
    code            VARCHAR(50)  NOT NULL UNIQUE,
    name            VARCHAR(255) NOT NULL,
    module_source   VARCHAR(50)  NOT NULL DEFAULT 'accounting'
                                          COMMENT 'sales, purchase, fund, stock, accounting',
    document_type   VARCHAR(10)  NULL     COMMENT 'PT, PC, BT...',
    is_manual       TINYINT(1)   NOT NULL DEFAULT 0,
    is_system       TINYINT(1)   NOT NULL DEFAULT 0,
    description     TEXT         NULL,
    sort_order      SMALLINT     NOT NULL DEFAULT 0,
    created_by      CHAR(36)     NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by      CHAR(36)     NULL,
    updated_at      DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    INDEX idx_code          (code),
    INDEX idx_module_source (module_source)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.4 `acc_transaction_type_accounts` — Mapping nghiệp vụ ↔ Tài khoản

```sql
CREATE TABLE acc_transaction_type_accounts (
    id                   CHAR(36)     NOT NULL PRIMARY KEY,
    transaction_type_id  CHAR(36)     NOT NULL  COMMENT 'FK → acc_transaction_types',
    account_number       VARCHAR(20)  NOT NULL  COMMENT 'FK → acc_accounts',
    side                 ENUM('debit','credit') NOT NULL,
    is_default           TINYINT(1)   NOT NULL DEFAULT 0,
    sort_order           SMALLINT     NOT NULL DEFAULT 0,
    description          VARCHAR(255) NULL,
    CONSTRAINT fk_tta_type
        FOREIGN KEY (transaction_type_id) REFERENCES acc_transaction_types(id) ON DELETE CASCADE,
    CONSTRAINT fk_tta_account
        FOREIGN KEY (account_number) REFERENCES acc_accounts(account_number),
    UNIQUE KEY uk_tta (transaction_type_id, account_number, side),
    INDEX idx_type_side (transaction_type_id, side)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ràng buộc application: mỗi (transaction_type_id, side) phải có ít nhất 1 dòng
-- và đúng 1 dòng is_default = 1
```

---

### 2.5 `acc_fiscal_years` — Năm tài chính

```sql
CREATE TABLE acc_fiscal_years (
    id          CHAR(36)    NOT NULL PRIMARY KEY,
    year        SMALLINT    NOT NULL,
    start_date  DATE        NOT NULL,
    end_date    DATE        NOT NULL,
    status      ENUM('open','closed','locked') NOT NULL DEFAULT 'open',
    branch_id   CHAR(36)    NOT NULL,
    created_by  CHAR(36)    NOT NULL,
    created_at  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by  CHAR(36)    NULL,
    updated_at  DATETIME    NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_year_branch (year, branch_id),
    INDEX idx_branch (branch_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.6 `acc_periods` — Kỳ kế toán

> **v1.3:** Thêm `locked_by` / `locked_at` để phân biệt đóng kỳ (closed) và khóa kỳ (locked). Hai hành động này là riêng biệt và thủ công.

```sql
CREATE TABLE acc_periods (
    id             CHAR(36)    NOT NULL PRIMARY KEY,
    fiscal_year_id CHAR(36)    NOT NULL  COMMENT 'FK → acc_fiscal_years',
    fiscal_year    SMALLINT    NOT NULL  COMMENT 'Denormalized để query nhanh',
    fiscal_period  TINYINT     NOT NULL  COMMENT 'Tháng 1-12',
    start_date     DATE        NOT NULL,
    end_date       DATE        NOT NULL,
    status         ENUM('open','closed','locked') NOT NULL DEFAULT 'open',
    closed_by      CHAR(36)    NULL      COMMENT 'Người đóng kỳ (closed)',
    closed_at      DATETIME    NULL      COMMENT 'Thời điểm đóng kỳ',
    locked_by      CHAR(36)    NULL      COMMENT 'Người khóa kỳ (locked — vĩnh viễn)',
    locked_at      DATETIME    NULL      COMMENT 'Thời điểm khóa kỳ',
    branch_id      CHAR(36)    NOT NULL,
    created_by     CHAR(36)    NOT NULL,
    created_at     DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_period_year
        FOREIGN KEY (fiscal_year_id) REFERENCES acc_fiscal_years(id),
    UNIQUE KEY uk_period (fiscal_year, fiscal_period, branch_id),
    INDEX idx_branch_year (branch_id, fiscal_year),
    INDEX idx_status      (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Quy tắc trạng thái kỳ:**

| Trạng thái | Cho phép nhập chứng từ | Có thể chuyển về | Ghi chú |
|---|---|---|---|
| `open` | Có | — | Trạng thái mặc định |
| `closed` | Không (chỉ xem) | `open` (kế toán trưởng) | Có thể mở lại kể cả khi kỳ sau đã có phát sinh |
| `locked` | Không | **Không bao giờ** | Vĩnh viễn, sau kiểm toán/nộp thuế |

---

### 2.7 `acc_opening_balances` — Số dư đầu năm

> **v1.3 — Thay đổi quan trọng:**
> - Thêm `fiscal_year`: lưu 1 bản ghi/TK/năm (không phải 1 bản ghi/TK như v1.2).
> - Thêm `source`: `'manual'` = nhập tay năm đầu; `'system'` = tự sinh khi khóa sổ toàn bộ năm trước.
> - Bản ghi `source='system'` không được sửa trực tiếp — muốn thay đổi phải mở lại và lock lại năm trước.
> - Khi chưa có bản ghi năm Y (năm chưa khóa sổ), hệ thống tìm bản ghi gần nhất (MAX fiscal_year ≤ Y) và tính cross-year.

```sql
CREATE TABLE acc_opening_balances (
    id             CHAR(36)      NOT NULL PRIMARY KEY,
    fiscal_year    SMALLINT      NOT NULL  COMMENT 'Năm tài chính áp dụng (số dư tại đầu năm này)',
    account_number VARCHAR(20)   NOT NULL  COMMENT 'FK → acc_accounts',
    partner_id     CHAR(36)      NULL      COMMENT 'FK → partners (cho TK 131, 331...)',
    debit_amount   DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Số dư Nợ đầu năm',
    credit_amount  DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Số dư Có đầu năm',
    currency_code  CHAR(3)       NOT NULL DEFAULT 'VND',
    source         ENUM('manual','system') NOT NULL DEFAULT 'manual'
                                  COMMENT 'manual=nhập tay (năm đầu dùng PM), system=tự sinh khi lock năm trước',
    note           VARCHAR(500)  NULL,
    branch_id      CHAR(36)      NOT NULL,
    created_by     CHAR(36)      NOT NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by     CHAR(36)      NULL,
    updated_at     DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_opb_account
        FOREIGN KEY (account_number) REFERENCES acc_accounts(account_number),
    UNIQUE KEY uk_opening (fiscal_year, account_number, branch_id, partner_id),
    INDEX idx_account_year (account_number, branch_id, fiscal_year),
    INDEX idx_branch_year  (branch_id, fiscal_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.8 `acc_vouchers` — Chứng từ kế toán

```sql
CREATE TABLE acc_vouchers (
    id                   CHAR(36)      NOT NULL PRIMARY KEY,
    document_type        VARCHAR(10)   NOT NULL  COMMENT 'PT, PC, PNK, PXK, BT, KC, HDBT, HDMH',
    document_number      VARCHAR(50)   NOT NULL,
    document_date        DATE          NOT NULL,
    posting_date         DATE          NOT NULL,
    fiscal_year          SMALLINT      NOT NULL  COMMENT 'Denormalized',
    fiscal_period        TINYINT       NOT NULL  COMMENT 'Denormalized',
    description          VARCHAR(500)  NULL,
    total_amount         DECIMAL(18,4) NOT NULL DEFAULT 0,
    currency_code        CHAR(3)       NOT NULL DEFAULT 'VND',
    exchange_rate        DECIMAL(18,6) NOT NULL DEFAULT 1,
    status               ENUM('draft','posted','cancelled') NOT NULL DEFAULT 'draft',
    transaction_type_id  CHAR(36)      NULL      COMMENT 'FK → acc_transaction_types',
    source_document_id   CHAR(36)      NULL,
    source_document_type VARCHAR(50)   NULL,
    reverse_of_id        CHAR(36)      NULL      COMMENT 'FK tự tham chiếu — bút toán đảo',
    branch_id            CHAR(36)      NOT NULL,
    created_by           CHAR(36)      NOT NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by           CHAR(36)      NULL,
    updated_at           DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_voucher_type
        FOREIGN KEY (transaction_type_id) REFERENCES acc_transaction_types(id),
    CONSTRAINT fk_voucher_reverse
        FOREIGN KEY (reverse_of_id) REFERENCES acc_vouchers(id),
    UNIQUE KEY uk_document_number (document_number, document_type, fiscal_year, branch_id),
    INDEX idx_document_date    (document_date),
    INDEX idx_period           (fiscal_year, fiscal_period),
    INDEX idx_branch_period    (branch_id, fiscal_year, fiscal_period),
    INDEX idx_status           (status),
    INDEX idx_source           (source_document_type, source_document_id),
    INDEX idx_transaction_type (transaction_type_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.9 `acc_transactions` — Dòng bút toán Nợ/Có

```sql
CREATE TABLE acc_transactions (
    id              CHAR(36)      NOT NULL PRIMARY KEY,
    voucher_id      CHAR(36)      NOT NULL  COMMENT 'FK → acc_vouchers',
    line_number     SMALLINT      NOT NULL DEFAULT 1,
    account_number  VARCHAR(20)   NOT NULL  COMMENT 'FK → acc_accounts (phải là TK chi tiết)',
    partner_id      CHAR(36)      NULL,
    side            ENUM('debit','credit') NOT NULL,
    amount          DECIMAL(18,4) NOT NULL  COMMENT 'Luôn > 0',
    foreign_amount  DECIMAL(18,4) NOT NULL DEFAULT 0,
    description     VARCHAR(500)  NULL,
    ref_document_id CHAR(36)      NULL,
    CONSTRAINT fk_trans_voucher
        FOREIGN KEY (voucher_id) REFERENCES acc_vouchers(id) ON DELETE CASCADE,
    CONSTRAINT fk_trans_account
        FOREIGN KEY (account_number) REFERENCES acc_accounts(account_number),
    CONSTRAINT chk_trans_amount CHECK (amount > 0),
    INDEX idx_voucher      (voucher_id),
    INDEX idx_account      (account_number),
    INDEX idx_account_side (account_number, side),
    INDEX idx_partner      (partner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.10 `acc_ledger` — Sổ cái (Phát sinh theo kỳ)

> Chỉ lưu `period_debit` và `period_credit`. Số dư đầu/cuối kỳ tính on-the-fly tại application layer.

```sql
CREATE TABLE acc_ledger (
    id             CHAR(36)      NOT NULL PRIMARY KEY,
    fiscal_year    SMALLINT      NOT NULL  COMMENT 'Năm tài chính',
    fiscal_period  TINYINT       NOT NULL  COMMENT 'Tháng 1-12',
    account_number VARCHAR(20)   NOT NULL  COMMENT 'FK → acc_accounts',
    partner_id     CHAR(36)      NULL      COMMENT 'NULL = tổng hợp',
    period_debit   DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Phát sinh Nợ trong kỳ',
    period_credit  DECIMAL(18,4) NOT NULL DEFAULT 0  COMMENT 'Phát sinh Có trong kỳ',
    branch_id      CHAR(36)      NOT NULL,
    CONSTRAINT fk_ledger_account
        FOREIGN KEY (account_number) REFERENCES acc_accounts(account_number),
    UNIQUE KEY uk_ledger (fiscal_year, fiscal_period, account_number, branch_id, partner_id),
    INDEX idx_account_period (account_number, branch_id, fiscal_year, fiscal_period),
    INDEX idx_branch_period  (branch_id, fiscal_year, fiscal_period)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Công thức tính số dư (application layer):**

```sql
-- Bước 1: Tìm bản ghi acc_opening_balances gần nhất (Y_base)
-- Y_base = MAX(fiscal_year) trong acc_opening_balances WHERE fiscal_year <= :year

-- Bước 2: Tính Opening(X, B, Y, MM)
SELECT
    ob.debit_amount - ob.credit_amount
    + COALESCE(
        (SELECT SUM(l.period_debit - l.period_credit)
         FROM acc_ledger l
         WHERE l.account_number = ob.account_number
           AND l.branch_id      = ob.branch_id
           AND l.fiscal_year    >= ob.fiscal_year   -- từ năm ob trở đi (không tính lại năm ob)
           AND (l.fiscal_year < :year
                OR (l.fiscal_year = :year AND l.fiscal_period < :period))
        ), 0
    ) AS opening_balance
FROM acc_opening_balances ob
WHERE ob.account_number = :account_number
  AND ob.branch_id      = :branch_id
  AND ob.fiscal_year    = (
      SELECT MAX(fiscal_year)
      FROM acc_opening_balances
      WHERE account_number = :account_number
        AND branch_id      = :branch_id
        AND fiscal_year    <= :year
  );

-- Số dư cuối kỳ:
-- Closing(X, B, Y, MM) = Opening(...) + period_debit(Y, MM) - period_credit(Y, MM)

-- Khi sửa/xóa bút toán kỳ T: chỉ recalculate acc_ledger kỳ T.
-- Không propagate sang kỳ sau — các kỳ sau tự tính đúng qua công thức trên.

-- Đặc biệt: khi năm Y-1 đã khóa và ob(Y) đã được tạo tự động,
-- Y_base = Y → chỉ SUM ledger trong năm Y → không cross-year.
```

---

## 3. SƠ ĐỒ QUAN HỆ (ERD)

```
acc_account_types (1) ─── (N) acc_accounts ─── (tự tham chiếu parent)

acc_transaction_types (1) ─── (N) acc_transaction_type_accounts (N) ─── (1) acc_accounts

acc_fiscal_years (1) ─── (N) acc_periods

acc_accounts (1) ─── (N) acc_opening_balances  [1 dòng/TK/chi nhánh/năm]
acc_accounts (1) ─── (N) acc_transactions
acc_accounts (1) ─── (N) acc_ledger            [period_debit/credit theo tháng]

acc_transaction_types (1) ─── (N) acc_vouchers
acc_vouchers (1) ─── (N) acc_transactions       [aggregate root]
acc_vouchers (1) ─── (1) acc_vouchers           [reverse_of — tự tham chiếu]

acc_periods ── link qua (fiscal_year, fiscal_period) ── acc_vouchers
acc_periods ── link qua (fiscal_year, fiscal_period) ── acc_ledger

partners (1) ─── (N) acc_transactions
partners (1) ─── (N) acc_opening_balances
partners (1) ─── (N) acc_ledger

branches (1) ─── (N) acc_fiscal_years / acc_periods / acc_vouchers
branches (1) ─── (N) acc_ledger / acc_opening_balances

users (1) ─── (N) acc_vouchers [created_by]
users (1) ─── (1) acc_periods  [closed_by, locked_by]
```

**Luồng tính toán:**
```
acc_opening_balances (ob — theo năm)
        │
        │  Tìm bản ghi gần nhất: MAX(fiscal_year) ≤ target_year
        │
        ├──► Opening(T) = ob(Y_base) + SUM(ledger từ Y_base đến trước T)
        │
acc_ledger (period_debit/credit — theo tháng)
        │
        └──► Nguồn: acc_transactions → recalculate khi có thay đổi

Khóa sổ năm N → tạo ob(N+1) tự động (source='system')
        └──► Sau đó: Opening(tháng bất kỳ năm N+1)
             = ob(N+1) + SUM(ledger năm N+1 trước tháng đó) [chỉ trong năm]
```

---

## 4. RÀNG BUỘC & INDEX

### 4.1 Tổng hợp ràng buộc DB

| Bảng | Constraint | Loại | Mục đích |
|---|---|---|---|
| `acc_accounts` | UNIQUE (account_number) | UNIQUE KEY | Mã TK không trùng |
| `acc_accounts` | FK → acc_account_types | FK | Toàn vẹn loại TK |
| `acc_accounts` | FK self (parent_account_number) | FK | Toàn vẹn cây TK |
| `acc_transaction_type_accounts` | UNIQUE (type_id, account_number, side) | UNIQUE KEY | Không map trùng |
| `acc_transaction_type_accounts` | FK → acc_transaction_types CASCADE | FK | Xóa type → xóa mapping |
| `acc_fiscal_years` | UNIQUE (year, branch_id) | UNIQUE KEY | 1 năm/chi nhánh |
| `acc_periods` | UNIQUE (fiscal_year, fiscal_period, branch_id) | UNIQUE KEY | 1 kỳ/tháng/chi nhánh |
| `acc_opening_balances` | **UNIQUE (fiscal_year, account_number, branch_id, partner_id)** | UNIQUE KEY | 1 bản ghi/TK/năm |
| `acc_vouchers` | UNIQUE (document_number, document_type, fiscal_year, branch_id) | UNIQUE KEY | Số CT không trùng |
| `acc_transactions` | FK → acc_vouchers ON DELETE CASCADE | FK | Xóa CT → xóa dòng |
| `acc_transactions` | CHECK (amount > 0) | CHECK | Số tiền phải dương |
| `acc_ledger` | UNIQUE (fiscal_year, fiscal_period, account_number, branch_id, partner_id) | UNIQUE KEY | Dữ liệu duy nhất |

### 4.2 Index quan trọng cho hiệu năng

| Index | Bảng | Mục đích |
|---|---|---|
| `idx_account_year (account_number, branch_id, fiscal_year)` | acc_opening_balances | Tìm Y_base nhanh |
| `idx_account_period (account_number, branch_id, fiscal_year, fiscal_period)` | acc_ledger | SUM phát sinh cross-year / within-year |
| `idx_branch_period (branch_id, fiscal_year, fiscal_period)` | acc_ledger | Lấy sổ cái theo kỳ + chi nhánh |
| `idx_account_side (account_number, side)` | acc_transactions | SUM phát sinh → tính lại ledger |
| `idx_branch_period (branch_id, fiscal_year, fiscal_period)` | acc_vouchers | Lọc CT theo kỳ |
| `idx_source (source_document_type, source_document_id)` | acc_vouchers | Tra cứu CT từ module khác |

**Ước tính hiệu năng:**
```
Tính Opening 1 tài khoản (năm chưa lock):
  → SUM tối đa N×12 rows (N = số năm chưa lock, thường 1-2 năm) → nhanh

Tính Opening 1 tài khoản (năm đã lock + ob mới tồn tại):
  → SUM tối đa 12 rows (chỉ trong năm hiện tại) → rất nhanh

Báo cáo toàn bộ TK (CĐKT):
  → 1 query, scan ~2.400 rows (200 TK × 12 tháng) cho 1 năm → nhanh với index
```

---

## 5. ĐÁNH GIÁ CHUẨN HÓA (NORMAL FORM)

### 5.1 Chuẩn 1NF ✅
Tất cả bảng đạt: giá trị atomic, dòng duy nhất (UUID PK), không có repeating groups.

### 5.2 Chuẩn 2NF ✅
Tất cả bảng đạt: PK đơn (UUID), không có partial dependency.

Ngoại lệ có lý do: `acc_vouchers.(fiscal_year, fiscal_period)` denormalized từ `document_date` — chấp nhận vì hiệu năng query.

### 5.3 Chuẩn 3NF ✅ (phần lớn)

Ngoại lệ có lý do:

| Bảng | Vấn đề | Lý do chấp nhận |
|---|---|---|
| `acc_vouchers.fiscal_year` | Phụ thuộc bắc cầu qua document_date | Denormalize để query không cần JOIN periods |
| `acc_vouchers.fiscal_period` | Tương tự | Tương tự |
| `acc_periods.fiscal_year` | Phụ thuộc qua fiscal_year_id | Denormalize để UNIQUE KEY trực tiếp |

> **v1.3:** `acc_opening_balances` có `fiscal_year` — đây là khóa chức năng (part of UNIQUE KEY), không phải computed field. Không vi phạm normalization.

### 5.4 Chuẩn BCNF ✅ (phần lớn)

Ngoại lệ: `acc_vouchers.(fiscal_year, fiscal_period)` — performance denormalization có tài liệu.

### 5.5 Tổng kết

| Chuẩn | Kết quả | Ghi chú |
|---|---|---|
| 1NF | ✅ Tất cả | — |
| 2NF | ✅ Tất cả | — |
| 3NF | ⚠️ Phần lớn | Denormalized fields trong acc_vouchers, acc_periods |
| BCNF | ⚠️ Phần lớn | acc_vouchers.(fiscal_year, fiscal_period) |
| 4NF | ✅ Tất cả | Không có multi-valued dependency |

---

## 6. SEED DATA MẪU

### 6.1 acc_account_types

```sql
INSERT INTO acc_account_types (id, code, name, normal_balance, account_range_from, account_range_to, sort_order, is_system, created_by) VALUES
('uuid-at-1', '1', 'Tài sản ngắn hạn',      'debit',  '100', '199', 1,  1, 'system'),
('uuid-at-2', '2', 'Tài sản dài hạn',        'debit',  '200', '299', 2,  1, 'system'),
('uuid-at-3', '3', 'Nợ phải trả',            'credit', '300', '399', 3,  1, 'system'),
('uuid-at-4', '4', 'Vốn chủ sở hữu',        'credit', '400', '499', 4,  1, 'system'),
('uuid-at-5', '5', 'Doanh thu',              'credit', '500', '599', 5,  1, 'system'),
('uuid-at-6', '6', 'Chi phí SX kinh doanh', 'debit',  '600', '699', 6,  1, 'system'),
('uuid-at-7', '7', 'Thu nhập khác',          'credit', '700', '799', 7,  1, 'system'),
('uuid-at-8', '8', 'Chi phí khác',           'debit',  '800', '899', 8,  1, 'system'),
('uuid-at-9', '9', 'Xác định KQKD',         'both',   '900', '999', 9,  1, 'system'),
('uuid-at-0', '0', 'TK ngoài bảng CĐKT',    'debit',  '000', '099', 10, 1, 'system');
```

### 6.2 acc_accounts (TK quan trọng)

```sql
INSERT INTO acc_accounts (id, account_number, account_name, account_type_id, level, normal_balance, is_detail_account, created_by) VALUES
('uuid-acc-111',  '111',  'Tiền mặt',                   'uuid-at-1', 1, 'debit',  0, 'system'),
('uuid-acc-1111', '1111', 'Tiền mặt VNĐ',               'uuid-at-1', 2, 'debit',  1, 'system'),
('uuid-acc-1112', '1112', 'Tiền mặt ngoại tệ',          'uuid-at-1', 2, 'debit',  1, 'system'),
('uuid-acc-112',  '112',  'Tiền gửi ngân hàng',         'uuid-at-1', 1, 'debit',  0, 'system'),
('uuid-acc-1121', '1121', 'Tiền gửi VNĐ',               'uuid-at-1', 2, 'debit',  1, 'system'),
('uuid-acc-131',  '131',  'Phải thu KH',                'uuid-at-1', 1, 'debit',  0, 'system'),
('uuid-acc-1311', '1311', 'Phải thu KH (trong nước)',   'uuid-at-1', 2, 'debit',  1, 'system'),
('uuid-acc-133',  '133',  'Thuế GTGT được khấu trừ',   'uuid-at-1', 1, 'debit',  1, 'system'),
('uuid-acc-156',  '156',  'Hàng hóa',                   'uuid-at-1', 1, 'debit',  1, 'system'),
('uuid-acc-331',  '331',  'Phải trả người bán',         'uuid-at-3', 1, 'credit', 0, 'system'),
('uuid-acc-3311', '3311', 'Phải trả NCC (trong nước)',  'uuid-at-3', 2, 'credit', 1, 'system'),
('uuid-acc-333',  '333',  'Thuế và các khoản nộp NN',  'uuid-at-3', 1, 'credit', 1, 'system'),
('uuid-acc-411',  '411',  'Vốn đầu tư CSH',            'uuid-at-4', 1, 'credit', 1, 'system'),
('uuid-acc-421',  '421',  'Lợi nhuận sau thuế',         'uuid-at-4', 1, 'both',   0, 'system'),
('uuid-acc-4211', '4211', 'LNST chưa phân phối kỳ này','uuid-at-4', 2, 'credit', 1, 'system'),
('uuid-acc-511',  '511',  'Doanh thu bán hàng, CCDV',  'uuid-at-5', 1, 'credit', 1, 'system'),
('uuid-acc-515',  '515',  'DT hoạt động tài chính',    'uuid-at-5', 1, 'credit', 1, 'system'),
('uuid-acc-632',  '632',  'Giá vốn hàng bán',          'uuid-at-6', 1, 'debit',  1, 'system'),
('uuid-acc-641',  '641',  'Chi phí bán hàng',          'uuid-at-6', 1, 'debit',  1, 'system'),
('uuid-acc-642',  '642',  'Chi phí QLDN',              'uuid-at-6', 1, 'debit',  1, 'system'),
('uuid-acc-711',  '711',  'Thu nhập khác',             'uuid-at-7', 1, 'credit', 1, 'system'),
('uuid-acc-811',  '811',  'Chi phí khác',              'uuid-at-8', 1, 'debit',  1, 'system'),
('uuid-acc-911',  '911',  'Xác định KQKD',             'uuid-at-9', 1, 'both',   1, 'system');
```

### 6.3 acc_transaction_types

```sql
INSERT INTO acc_transaction_types (id, code, name, module_source, document_type, is_manual, is_system, created_by) VALUES
('uuid-tt-1',  'SALE_CASH',            'Bán hàng tiền mặt',      'sales',      'PT',   0, 1, 'system'),
('uuid-tt-2',  'SALE_BANK',            'Bán hàng chuyển khoản',  'sales',      'PT',   0, 1, 'system'),
('uuid-tt-3',  'SALE_CREDIT',          'Bán hàng ghi nợ KH',     'sales',      'HDBT', 0, 1, 'system'),
('uuid-tt-4',  'SALE_COST_OF_GOODS',   'Xuất kho giá vốn',       'sales',      'PXK',  0, 1, 'system'),
('uuid-tt-5',  'SALE_RETURN',          'KH trả hàng — DT',       'sales',      'PC',   0, 1, 'system'),
('uuid-tt-6',  'SALE_RETURN_STOCK',    'KH trả hàng — nhập kho', 'sales',      'PNK',  0, 1, 'system'),
('uuid-tt-7',  'PURCHASE_CASH',        'Mua hàng tiền mặt',      'purchase',   'PC',   0, 1, 'system'),
('uuid-tt-8',  'PURCHASE_BANK',        'Mua hàng chuyển khoản',  'purchase',   'PC',   0, 1, 'system'),
('uuid-tt-9',  'PURCHASE_CREDIT',      'Mua hàng ghi nợ NCC',    'purchase',   'HDMH', 0, 1, 'system'),
('uuid-tt-10', 'PURCHASE_RETURN',      'Trả hàng NCC',           'purchase',   'PT',   0, 1, 'system'),
('uuid-tt-11', 'CUSTOMER_PAYMENT',     'Thu tiền từ KH',         'fund',       'PT',   0, 1, 'system'),
('uuid-tt-12', 'SUPPLIER_PAYMENT',     'Thanh toán NCC',         'fund',       'PC',   0, 1, 'system'),
('uuid-tt-13', 'CASH_IN_OTHER',        'Thu nhập khác',          'fund',       'PT',   0, 1, 'system'),
('uuid-tt-14', 'CASH_OUT_OTHER',       'Chi phí khác',           'fund',       'PC',   0, 1, 'system'),
('uuid-tt-15', 'STOCK_ADJUSTMENT_IN',  'Điều chỉnh tăng kho',   'stock',      'PNK',  0, 1, 'system'),
('uuid-tt-16', 'STOCK_ADJUSTMENT_OUT', 'Điều chỉnh giảm kho',   'stock',      'PXK',  0, 1, 'system'),
('uuid-tt-17', 'MANUAL_ENTRY',         'Bút toán thủ công',      'accounting', 'BT',   1, 1, 'system'),
('uuid-tt-18', 'PERIOD_CLOSING',       'Kết chuyển cuối kỳ',    'accounting', 'KC',   0, 1, 'system');
```

---

## 7. SO SÁNH VỚI THIẾT KẾ CŨ

### So với v1.2

| Bảng / Điểm | v1.2 | v1.3 | Lý do thay đổi |
|---|---|---|---|
| `acc_opening_balances.fiscal_year` | Không có — 1 dòng/TK | **Có** — 1 dòng/TK/năm | Làm điểm neo năm → formula không phải cross-year toàn bộ |
| `acc_opening_balances.source` | Không có | **Có** (manual/system) | Phân biệt nhập tay vs tự sinh khi lock năm |
| `acc_opening_balances` UNIQUE KEY | `(account_number, branch_id, partner_id)` | **`(fiscal_year, account_number, branch_id, partner_id)`** | Cho phép nhiều bản ghi theo năm |
| `acc_periods.locked_by/at` | Không có | **Có** | Phân biệt closed và locked về người thực hiện |
| Công thức opening | `A_initial + SUM(toàn bộ lịch sử)` | **`ob(Y_base) + SUM(từ Y_base đến trước target)`** | Y_base = bản ghi ob gần nhất ≤ năm target |
| Khi lock năm N | Không có bước đặc biệt | **Tự tạo ob(N+1) với source='system'** | Từ đó query năm N+1 chỉ SUM trong năm |
| Quy tắc mở lại kỳ | "Không mở lại nếu kỳ sau có phát sinh" | **Có thể mở lại `closed`; `locked` không bao giờ mở** | On-the-fly xử lý tự nhiên, không cần quy tắc cứng |

### So với v1.0

| Bảng | v1.0 | v1.3 | Lý do |
|---|---|---|---|
| `acc_opening_balances` | Lưu theo `fiscal_year` — copy/propagate đầu mỗi năm | **Lưu theo `fiscal_year` — chỉ tạo khi lock năm trước** | Không copy mù quáng; giá trị ob mới = closing thực tế |
| `acc_ledger` | opening + period + closing (7 cột số) | **Chỉ period_debit/credit** | Loại bỏ propagation, sạch hơn về chuẩn hóa |
| Khi sửa bút toán kỳ T | Recalculate T + propagate T+1..N | **Chỉ recalculate kỳ T** | Kỳ sau tự tính đúng qua on-the-fly |
| Chuẩn hóa BCNF | ⚠️ Vi phạm (closing_* computed cache) | ✅ Đạt | Không còn cached computed |

### So với database_report_v3.md (gốc)

| Thành phần cũ | Thành phần mới | Thay đổi chính |
|---|---|---|
| `accounting_accounts` | `acc_accounts` + `acc_account_types` | Tách loại TK thành bảng riêng |
| `accounting_event_mappings` | `acc_transaction_types` + `acc_transaction_type_accounts` | 1 NV → nhiều TK lựa chọn |
| `journal_vouchers` | `acc_vouchers` | Thêm fiscal_year, fiscal_period, reverse_of_id |
| `journal_entries` | `acc_transactions` | side+amount thay vì debit_amount+credit_amount |
| `general_ledger` | `acc_ledger` | Bỏ opening/closing — chỉ period |
| `opening_balances` | `acc_opening_balances` | Có fiscal_year, có source (manual/system) |
| — | `acc_fiscal_years` | Mới |
| — | `acc_periods` | Mới (có closed_by/at và locked_by/at) |

---

*Module Kế toán — Thiết kế CSDL v1.3 — 19/04/2026*
