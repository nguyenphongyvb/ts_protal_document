# MODULE KẾ TOÁN — THIẾT KẾ LỚP ĐỐI TƯỢNG
**Module:** Accounting (acc_*)  
**Phiên bản:** v1.3  
**Ngày:** 19/04/2026

> **Thay đổi v1.3 so với v1.2:**
> - `OpeningBalance`: thêm `fiscal_year`, `source` — lưu theo năm.
> - `AccountingPeriod`: thêm `locked_by`, `locked_at`; cập nhật phương thức trạng thái.
> - `Ledger`: **sửa lỗi v1.2** — bỏ `opening_debit/credit`, `closing_debit/credit` (các trường này đã bị loại từ v1.2 nhưng chưa cập nhật object model).
> - `LedgerCalculator`: cập nhật công thức on-the-fly dùng bản ghi ob gần nhất.
> - `PeriodClosingService`: thêm `lockPeriod()`, `createNextYearOpeningBalances()`.

---

## MỤC LỤC

1. [Danh sách đối tượng](#1-danh-sách-đối-tượng)
2. [Chi tiết từng lớp](#2-chi-tiết-từng-lớp)
3. [Mối quan hệ giữa các lớp](#3-mối-quan-hệ-giữa-các-lớp)
4. [Sơ đồ lớp (Class Diagram)](#4-sơ-đồ-lớp-class-diagram)
5. [Service Layer](#5-service-layer)
6. [Events & Observers](#6-events--observers)

---

## 1. DANH SÁCH ĐỐI TƯỢNG

| # | Tên lớp | Loại | Mô tả |
|---|---|---|---|
| 1 | `AccountType` | Entity / Danh mục | Loại tài khoản (Tài sản, Nợ...) |
| 2 | `Account` | Entity / Danh mục | Tài khoản kế toán cụ thể |
| 3 | `TransactionType` | Entity / Danh mục | Loại nghiệp vụ kế toán |
| 4 | `TransactionTypeAccount` | Entity / Cấu hình | Mapping nghiệp vụ ↔ TK (Nợ/Có) |
| 5 | `FiscalYear` | Entity / Danh mục | Năm tài chính |
| 6 | `AccountingPeriod` | Entity / Danh mục | Kỳ kế toán (tháng) |
| 7 | `OpeningBalance` | Entity | Số dư đầu năm (theo năm) |
| 8 | `Voucher` | Entity / Aggregate Root | Chứng từ kế toán |
| 9 | `Transaction` | Entity / Value Object | Dòng bút toán Nợ/Có |
| 10 | `Ledger` | Entity | Sổ cái (phát sinh tổng hợp theo kỳ) |
| 11 | `AccountingService` | Service | Xử lý nghiệp vụ kế toán |
| 12 | `LedgerCalculator` | Service | Tính toán và cập nhật sổ cái |
| 13 | `PeriodClosingService` | Service | Đóng kỳ, khóa kỳ, kết chuyển |
| 14 | `VoucherFactory` | Factory | Tạo chứng từ từ sự kiện nghiệp vụ |
| 15 | `AccountingObserver` | Observer | Lắng nghe sự kiện từ module khác |

---

## 2. CHI TIẾT TỪNG LỚP

### 2.1 AccountType — Loại tài khoản

```
Class: AccountType
Bảng DB: acc_account_types

Thuộc tính:
  + id: string (UUID)
  + code: string              -- Mã loại (1, 2, 3... hoặc 'ASSET', 'LIABILITY'...)
  + name: string              -- Tên (Tài sản ngắn hạn, Nợ phải trả...)
  + normal_balance: enum      -- 'debit' | 'credit' | 'both'
  + account_range_from: string-- Đầu dải số TK (VD: '100')
  + account_range_to: string  -- Cuối dải số TK (VD: '199')
  + sort_order: int
  + description: string
  + is_system: bool           -- true = không xóa được
  + is_active: bool

Phương thức:
  + isDebitNormal(): bool     -- Trả về true nếu loại này có số dư bình thường là Nợ
  + getAccounts(): Account[]  -- Lấy danh sách TK thuộc loại này
```

---

### 2.2 Account — Tài khoản kế toán

```
Class: Account
Bảng DB: acc_accounts

Thuộc tính:
  + id: string (UUID)
  + account_number: string    -- Số tài khoản (VD: '111', '1111')
  + account_name: string      -- Tên tài khoản
  + account_type_id: string   -- FK → AccountType
  + parent_account_number: string -- FK tự tham chiếu → Account.account_number
  + level: int                -- Cấp độ (1=tổng hợp, 2=chi tiết cấp 1, ...)
  + is_detail_account: bool   -- true = có thể hạch toán trực tiếp
  + is_foreign_currency: bool -- true = theo dõi ngoại tệ
  + normal_balance: enum      -- 'debit' | 'credit' | 'both'
  + description: string
  + is_active: bool
  + created_by, created_at, updated_by, updated_at

Quan hệ:
  + accountType: AccountType (N:1)
  + parent: Account (N:1, tự tham chiếu)
  + children: Account[] (1:N, tự tham chiếu)
  + transactions: Transaction[] (1:N)
  + ledgerEntries: Ledger[] (1:N)

Phương thức:
  + isDetailAccount(): bool
  + hasTransactions(): bool       -- Kiểm tra đã có phát sinh chưa
  + getBalance(year, period, branchId): LedgerBalance  -- Tính on-the-fly
  + getChildren(): Account[]      -- Lấy TK con (đệ quy)
  + canBeDeactivated(): bool      -- false nếu đã có phát sinh
  + validateAccountNumber(): bool -- Số TK phải bắt đầu bằng số TK cha
```

---

### 2.3 TransactionType — Loại nghiệp vụ

```
Class: TransactionType
Bảng DB: acc_transaction_types

Thuộc tính:
  + id: string (UUID)
  + code: string              -- Mã nghiệp vụ (VD: 'SALE_CASH', 'PURCHASE_CREDIT')
  + name: string              -- Tên nghiệp vụ
  + module_source: string     -- Module sinh ra NV (sales, purchase, fund, stock, accounting)
  + document_type: string     -- Loại chứng từ liên quan (PT, PC, BT...)
  + is_manual: bool           -- true = cho phép tạo thủ công
  + is_system: bool           -- true = không xóa
  + description: string
  + is_active: bool

Quan hệ:
  + accountMappings: TransactionTypeAccount[] (1:N)

Phương thức:
  + getDefaultDebitAccount(): Account
  + getDefaultCreditAccount(): Account
  + getAllowedDebitAccounts(): Account[]
  + getAllowedCreditAccounts(): Account[]
  + hasValidMapping(): bool   -- Cả 2 bên Nợ/Có đều có ít nhất 1 TK
```

---

### 2.4 TransactionTypeAccount — Mapping nghiệp vụ ↔ Tài khoản

```
Class: TransactionTypeAccount
Bảng DB: acc_transaction_type_accounts

Thuộc tính:
  + id: string (UUID)
  + transaction_type_id: string  -- FK → TransactionType
  + account_number: string       -- FK → Account
  + side: enum                   -- 'debit' | 'credit'
  + is_default: bool             -- true = TK mặc định khi tạo chứng từ
  + sort_order: int
  + description: string

Quan hệ:
  + transactionType: TransactionType (N:1)
  + account: Account (N:1)

Ràng buộc:
  + UNIQUE (transaction_type_id, account_number, side)
  + Mỗi (transaction_type_id, side) phải có ít nhất 1 bản ghi
  + Chỉ 1 bản ghi is_default = true cho mỗi (transaction_type_id, side)
```

---

### 2.5 FiscalYear — Năm tài chính

```
Class: FiscalYear
Bảng DB: acc_fiscal_years

Thuộc tính:
  + id: string (UUID)
  + year: int                 -- Năm (VD: 2026)
  + start_date: date          -- Ngày đầu năm TC (VD: 2026-01-01)
  + end_date: date            -- Ngày cuối năm TC (VD: 2026-12-31)
  + status: enum              -- 'open' | 'closed' | 'locked'
  + branch_id: string
  + created_by, created_at

Quan hệ:
  + periods: AccountingPeriod[] (1:N)

Phương thức:
  + isOpen(): bool
  + isClosed(): bool
  + isLocked(): bool
  + getPeriod(month): AccountingPeriod
  + canClose(): bool          -- Tất cả periods đã closed
  + canLock(): bool           -- Tất cả periods đã locked
  + allPeriodsLocked(): bool  -- Kiểm tra 12 kỳ đều locked
```

---

### 2.6 AccountingPeriod — Kỳ kế toán

```
Class: AccountingPeriod
Bảng DB: acc_periods

Thuộc tính:
  + id: string (UUID)
  + fiscal_year_id: string    -- FK → FiscalYear
  + fiscal_year: int          -- Năm (denormalized để query nhanh)
  + fiscal_period: int        -- Tháng (1-12)
  + start_date: date
  + end_date: date
  + status: enum              -- 'open' | 'closed' | 'locked'
  + closed_by: string         -- FK → User (người đóng kỳ)
  + closed_at: datetime
  + locked_by: string         -- FK → User (người khóa kỳ — vĩnh viễn)
  + locked_at: datetime
  + branch_id: string

Quan hệ:
  + fiscalYear: FiscalYear (N:1)
  + ledgerEntries: Ledger[] (1:N)
  + vouchers: Voucher[] (1:N, qua document_date)

Phương thức:
  + isOpen(): bool
  + isClosed(): bool
  + isLocked(): bool
  + canAcceptVouchers(): bool         -- true nếu không phải locked
  + canClose(): bool                  -- true nếu status = open
  + canReopen(): bool                 -- true nếu status = closed (NOT locked)
  + canLock(): bool                   -- true nếu status = closed
  + getPreviousPeriod(): AccountingPeriod
  + getNextPeriod(): AccountingPeriod
  + hasUnpostedVouchers(): bool
  + isBalanced(): bool                -- Tổng Nợ = Tổng Có trong kỳ
```

---

### 2.7 OpeningBalance — Số dư đầu năm

```
Class: OpeningBalance
Bảng DB: acc_opening_balances

Thuộc tính:
  + id: string (UUID)
  + fiscal_year: int          -- Năm tài chính áp dụng (đầu năm này)
  + account_number: string    -- FK → Account
  + partner_id: string        -- NULL hoặc FK → Partner (cho TK 131, 331)
  + debit_amount: decimal     -- Số dư Nợ đầu năm
  + credit_amount: decimal    -- Số dư Có đầu năm
  + source: enum              -- 'manual' | 'system'
  + note: string
  + branch_id: string
  + created_by, created_at

Ràng buộc:
  + UNIQUE (fiscal_year, account_number, branch_id, partner_id)
  + source='system' → không sửa/xóa trực tiếp

Phương thức:
  + getNetBalance(): decimal          -- debit_amount - credit_amount
  + isManual(): bool                  -- source = 'manual'
  + isSystemGenerated(): bool         -- source = 'system'
  + canEdit(): bool                   -- chỉ khi isManual()
  + getTotalDebit(year, branchId): decimal   -- Tổng Nợ tất cả TK cùng năm
  + getTotalCredit(year, branchId): decimal
```

---

### 2.8 Voucher — Chứng từ kế toán (Aggregate Root)

```
Class: Voucher
Bảng DB: acc_vouchers

Thuộc tính:
  + id: string (UUID)
  + document_type: string     -- PT, PC, PNK, PXK, BT, KC, HDBT, HDMH
  + document_number: string   -- Số chứng từ (auto-generate)
  + document_date: date       -- Ngày chứng từ
  + posting_date: date        -- Ngày ghi sổ
  + fiscal_year: int          -- Năm tài chính
  + fiscal_period: int        -- Kỳ kế toán (tháng)
  + description: string
  + total_amount: decimal     -- Tổng tiền (= tổng Nợ = tổng Có)
  + currency_code: string     -- Mã tiền tệ
  + exchange_rate: decimal
  + status: enum              -- 'draft' | 'posted' | 'cancelled'
  + source_document_id: string -- FK → tài liệu nguồn
  + source_document_type: string
  + transaction_type_id: string -- FK → TransactionType
  + reverse_of_id: string     -- FK → Voucher gốc (nếu là bút toán đảo)
  + branch_id: string
  + created_by, created_at, updated_by, updated_at

Quan hệ:
  + transactions: Transaction[] (1:N, aggregate)
  + transactionType: TransactionType (N:1)
  + period: AccountingPeriod (N:1, qua fiscal_year+fiscal_period)
  + reverseOf: Voucher (N:1, tự tham chiếu)

Phương thức:
  + addTransaction(account, side, amount, partner): Transaction
  + removeTransaction(transactionId): void
  + getTotalDebit(): decimal
  + getTotalCredit(): decimal
  + isBalanced(): bool        -- getTotalDebit() == getTotalCredit()
  + post(): void              -- Ghi sổ (status → posted)
  + cancel(): Voucher         -- Tạo và trả về bút toán đảo
  + isDraft(): bool
  + isPosted(): bool
  + isCancelled(): bool
  + canEdit(): bool           -- isDraft() && period.canAcceptVouchers()
  + canPost(): bool           -- isDraft() && isBalanced() && period.canAcceptVouchers()
  + canCancel(): bool         -- isPosted() && period.canAcceptVouchers()
```

---

### 2.9 Transaction — Dòng bút toán

```
Class: Transaction
Bảng DB: acc_transactions

Thuộc tính:
  + id: string (UUID)
  + voucher_id: string        -- FK → Voucher
  + line_number: int          -- Thứ tự dòng trong chứng từ
  + account_number: string    -- FK → Account (phải là TK chi tiết)
  + partner_id: string        -- NULL hoặc FK → Partner
  + side: enum                -- 'debit' | 'credit'
  + amount: decimal           -- Số tiền (luôn dương)
  + foreign_amount: decimal   -- Số tiền ngoại tệ (nếu có)
  + description: string
  + ref_document_id: string   -- Tham chiếu chứng từ liên quan

Quan hệ:
  + voucher: Voucher (N:1)
  + account: Account (N:1)
  + partner: Partner (N:1, optional)

Ràng buộc:
  + amount > 0
  + account phải là TK chi tiết
  + account phải active

Phương thức:
  + isDebit(): bool
  + isCredit(): bool
  + getEffectiveAmount(): decimal   -- Dương nếu Nợ (với TK Nợ), âm nếu ngược chiều
```

---

### 2.10 Ledger — Sổ cái (Phát sinh theo kỳ)

```
Class: Ledger
Bảng DB: acc_ledger

Thuộc tính:
  + id: string (UUID)
  + fiscal_year: int
  + fiscal_period: int        -- 1-12
  + account_number: string    -- FK → Account
  + partner_id: string        -- NULL hoặc FK → Partner
  + period_debit: decimal     -- Phát sinh Nợ trong kỳ
  + period_credit: decimal    -- Phát sinh Có trong kỳ
  + branch_id: string

  -- KHÔNG có: opening_debit, opening_credit, closing_debit, closing_credit
  -- Tất cả tính on-the-fly qua LedgerCalculator.getOpeningBalance()

Quan hệ:
  + account: Account (N:1)
  + period: AccountingPeriod (N:1)

Phương thức:
  + recalculateFromTransactions(): void   -- Tính lại period_debit/credit từ acc_transactions
  + getNetMovement(): decimal             -- period_debit - period_credit
```

---

## 3. MỐI QUAN HỆ GIỮA CÁC LỚP

| Quan hệ | Loại | Mô tả |
|---|---|---|
| AccountType → Account | 1:N | Một loại TK có nhiều TK con |
| Account → Account (parent) | N:1 tự tham chiếu | Cây phân cấp TK |
| TransactionType → TransactionTypeAccount | 1:N | Một NV có nhiều TK được phép |
| Account → TransactionTypeAccount | 1:N | Một TK xuất hiện trong nhiều mapping |
| FiscalYear → AccountingPeriod | 1:N | Một năm có 12 kỳ |
| Account → OpeningBalance | 1:N | Một TK có nhiều bản ghi ob (theo năm) |
| Voucher → Transaction | 1:N (aggregate) | Một chứng từ có nhiều dòng bút toán |
| TransactionType → Voucher | 1:N | Nhiều chứng từ cùng loại NV |
| AccountingPeriod → Ledger | 1:N | Một kỳ có nhiều dòng sổ cái (theo TK) |
| Account → Ledger | 1:N | Một TK có nhiều dòng sổ cái (theo kỳ) |
| Account → Transaction | 1:N | Một TK có nhiều dòng bút toán |
| Voucher → Voucher (reverseOf) | N:1 tự tham chiếu | Bút toán đảo tham chiếu chứng từ gốc |
| Partner → Transaction | 1:N | Đối tượng KH/NCC trong bút toán |
| Partner → OpeningBalance | 1:N | Số dư đầu năm theo đối tượng |

---

## 4. SƠ ĐỒ LỚP (CLASS DIAGRAM)

```
┌─────────────────┐        ┌──────────────────────┐
│  AccountType    │ 1    N │  Account              │
│─────────────────│◄───────│──────────────────────│
│ +id             │        │ +id                   │
│ +code           │        │ +account_number       │
│ +name           │        │ +account_name         │
│ +normal_balance │        │ +account_type_id      │
│ +is_system      │        │ +parent_account_number│◄──┐
└─────────────────┘        │ +level                │   │ (tự tham chiếu)
                           │ +is_detail_account    │───┘
                           │ +is_active            │
                           └──────────┬────────────┘
                                      │ 1:N
                    ┌─────────────────┤
                    │                 │
          ┌─────────▼──────┐  ┌──────▼──────────────────────┐
          │ OpeningBalance │  │  TransactionTypeAccount      │
          │────────────────│  │──────────────────────────────│
          │ +fiscal_year   │  │ +transaction_type_id         │
          │ +account_number│  │ +account_number              │
          │ +debit_amount  │  │ +side (debit|credit)         │
          │ +credit_amount │  │ +is_default                  │
          │ +source        │  └──────────┬───────────────────┘
          └────────────────┘             │ N:1
                                ┌────────▼───────────┐
                                │  TransactionType    │
                                │────────────────────│
                                │ +id                │
                                │ +code              │
                                │ +name              │
                                │ +module_source     │
                                │ +is_manual         │
                                └─────────┬──────────┘
                                          │ 1:N
                                ┌─────────▼──────────────────────┐
                                │  Voucher (Aggregate Root)       │
                                │────────────────────────────────│
                                │ +id                             │
                                │ +document_type                  │
                                │ +document_number                │
                                │ +document_date                  │
                                │ +fiscal_year                    │
                                │ +fiscal_period                  │
                                │ +status (draft|posted|cancelled)│
                                │ +total_amount                   │
                                │ +reverse_of_id ◄──────────┐    │
                                │ +source_document_id        │    │
                                └─────────┬──────────────────┘◄──┘
                                          │ 1:N (aggregate)
                                ┌─────────▼──────────┐
                                │  Transaction       │
                                │────────────────────│
                                │ +id                │
                                │ +voucher_id        │
                                │ +account_number    │
                                │ +partner_id        │
                                │ +side              │
                                │ +amount            │
                                └────────────────────┘

┌─────────────────┐  1:N  ┌───────────────────────────┐
│  FiscalYear     │───────►  AccountingPeriod          │
│─────────────────│       │───────────────────────────│
│ +year           │       │ +fiscal_year               │
│ +start_date     │       │ +fiscal_period             │
│ +status         │       │ +status (open|closed|locked│
└─────────────────┘       │ +closed_by / closed_at     │
                          │ +locked_by / locked_at     │
                          └────────┬──────────────────┘
                                   │ 1:N
                          ┌────────▼──────────┐
                          │  Ledger           │
                          │───────────────────│
                          │ +fiscal_year      │
                          │ +fiscal_period    │
                          │ +account_number   │
                          │ +period_debit     │  ← CHỈ period
                          │ +period_credit    │  ← CHỈ period
                          └───────────────────┘
                          (opening/closing tính on-the-fly)
```

---

## 5. SERVICE LAYER

### 5.1 AccountingService

```
Class: AccountingService

Phương thức chính:
  + postVoucher(voucherId): void
    - Validate voucher ở trạng thái draft
    - Validate isBalanced()
    - Validate period.canAcceptVouchers()
    - BEGIN TRANSACTION
        voucher.status = 'posted'
        LedgerCalculator.updatePeriod(period, transactions)
        AuditLog.record('post', voucher)
      COMMIT

  + cancelVoucher(voucherId, reason): Voucher
    - Validate voucher.isPosted()
    - Validate period.canAcceptVouchers()
    - BEGIN TRANSACTION
        reverseVoucher = VoucherFactory.createReverse(voucher)
        reverseVoucher.post()
        voucher.status = 'cancelled'
        AuditLog.record('cancel', voucher)
      COMMIT
    - return reverseVoucher

  + createFromBusinessEvent(eventCode, sourceDocId, sourceDocType, entries): Voucher
    - transactionType = TransactionType.findByCode(eventCode)
    - Validate transactionType.hasValidMapping()
    - voucher = VoucherFactory.createAuto(transactionType, sourceDocId, entries)
    - postVoucher(voucher.id)
    - return voucher

  + recalculateLedger(accountNumber, fiscalYear, fiscalPeriod, branchId): void
    - SUM posted transactions trong kỳ → period_debit, period_credit
    - UPDATE acc_ledger (period_debit, period_credit) cho kỳ T
    - KHÔNG propagate — các kỳ sau tự tính on-the-fly
```

### 5.2 LedgerCalculator

```
Class: LedgerCalculator

Phương thức:
  + updatePeriod(period, newTransactions): void
    - Tăng period_debit / period_credit trong acc_ledger
    - KHÔNG tính lại closing (tính on-the-fly khi cần)

  + recalculateFromScratch(accountNumber, year, period, branchId): void
    - SUM all posted transactions trong kỳ → period_debit, period_credit
    - UPDATE acc_ledger

  + getOpeningBalance(accountNumber, branchId, year, period): decimal
    - Y_base = MAX(fiscal_year) trong acc_opening_balances
               WHERE account_number = X AND branch_id = B AND fiscal_year <= year
    - ob_net  = debit_amount - credit_amount WHERE fiscal_year = Y_base
    - ledger_sum = SUM(period_debit - period_credit) FROM acc_ledger
                   WHERE account_number = X AND branch_id = B
                     AND fiscal_year >= Y_base
                     AND (fiscal_year < year
                          OR (fiscal_year = year AND fiscal_period < period))
    - return ob_net + ledger_sum

  + getClosingBalance(accountNumber, branchId, year, period): decimal
    - opening = getOpeningBalance(accountNumber, branchId, year, period)
    - ledger  = acc_ledger WHERE account = X AND branch = B
                           AND fiscal_year = year AND fiscal_period = period
    - return opening + ledger.period_debit - ledger.period_credit

  + getBalance(accountNumber, branchId, year, period): LedgerBalance
    - Trả về {opening, period_debit, period_credit, closing}
    - Tất cả tính on-the-fly
```

### 5.3 PeriodClosingService

```
Class: PeriodClosingService

Phương thức:
  + closePeriod(periodId, userId): void
    - Validate: period.status = 'open'
    - Validate: không có voucher nháp trong kỳ
    - Validate: isBalanced()
    - BEGIN TRANSACTION
        period.status    = 'closed'
        period.closed_by = userId
        period.closed_at = NOW()
        AuditLog.record('close', period)
      COMMIT

  + reopenPeriod(periodId, userId): void
    - Validate: period.status = 'closed' (NOT locked)
    - BEGIN TRANSACTION
        period.status    = 'open'
        period.closed_by = NULL
        period.closed_at = NULL
        AuditLog.record('reopen', period)
      COMMIT

  + lockPeriod(periodId, userId): void
    - Validate: period.status = 'closed'
    - BEGIN TRANSACTION
        period.status    = 'locked'
        period.locked_by = userId
        period.locked_at = NOW()
        AuditLog.record('lock', period)
      COMMIT
    - IF period.fiscal_period == 12:
        checkAndLockFiscalYear(period.fiscal_year, period.branch_id)

  + checkAndLockFiscalYear(fiscalYear, branchId): void
    - Kiểm tra tất cả 12 kỳ đều locked
    - IF tất cả locked:
        fiscalYearRecord.status = 'locked'
        createNextYearOpeningBalances(fiscalYear, branchId)

  + createNextYearOpeningBalances(lockedYear, branchId): void
    - Với mỗi tài khoản có ob(lockedYear) hoặc có phát sinh trong năm lockedYear:
        closing = LedgerCalculator.getClosingBalance(account, branch, lockedYear, 12)
        INSERT acc_opening_balances:
          fiscal_year   = lockedYear + 1
          account_number = account
          debit_amount  = MAX(closing, 0) nếu TK Nợ bình thường
          credit_amount = MAX(-closing, 0) nếu TK Có bình thường
          source        = 'system'
          created_by    = 'system'
    - AuditLog.record('auto_create', 'acc_opening_balance', year=lockedYear+1)

  + executeYearEndClosing(fiscalYearId, userId): void
    - Kết chuyển tất cả TK 5xx, 7xx sang 911 (Nợ DT, Có 911)
    - Kết chuyển tất cả TK 6xx, 8xx sang 911 (Nợ 911, Có CP)
    - Tính KQKD = 911: lãi → Nợ 911/Có 4211; lỗ → Nợ 4212/Có 911
    - Post bút toán KC vào tháng 12
```

### 5.4 VoucherFactory

```
Class: VoucherFactory

Phương thức:
  + createAuto(transactionType, sourceDocId, lineItems): Voucher
    - Tự động lấy TK mặc định từ mapping
    - Tạo voucher header (status = draft)
    - Tạo các Transaction theo lineItems
    - return voucher (chưa post)

  + createManual(transactionTypeCode, date, period, entries): Voucher
    - Tạo voucher với type = MANUAL_ENTRY
    - entries: [{account_number, side, amount, partner_id, description}]
    - return voucher (status = draft)

  + createReverse(originalVoucher): Voucher
    - Tạo voucher mới với reverse_of_id = originalVoucher.id
    - Hoán vị debit ↔ credit của từng Transaction
    - description = 'Đảo bút toán ' + originalVoucher.document_number
    - return reverseVoucher (status = draft, cần post riêng)
```

---

## 6. EVENTS & OBSERVERS

### 6.1 Các sự kiện từ module khác

| Event | Module phát | Dữ liệu kèm |
|---|---|---|
| `SalesInvoicePosted` | Sales | invoice_id, lines[], payment_method |
| `SalesReturnPosted` | Sales | return_id, invoice_id |
| `PurchaseInvoicePosted` | Purchase | invoice_id, lines[], payment_method |
| `PurchaseReturnPosted` | Purchase | return_id, invoice_id |
| `StockReceiptPosted` | Inventory | receipt_id, lines[] |
| `StockIssuePosted` | Inventory | issue_id, lines[] |
| `CashReceiptPosted` | Fund | receipt_id, amount, account |
| `CashPaymentPosted` | Fund | payment_id, amount, account |
| `StockAdjustmentPosted` | Inventory | adjustment_id, type (in/out) |

### 6.2 AccountingObserver

```
Class: AccountingObserver

Xử lý:
  + onSalesInvoicePosted(event):
    - Xác định transaction_type theo payment_method:
        cash → SALE_CASH
        bank → SALE_BANK
        credit → SALE_CREDIT
    - AccountingService.createFromBusinessEvent(type, invoice_id, ...)
    - Thêm SALE_COST_OF_GOODS cho phần giá vốn

  + onPurchaseInvoicePosted(event):
    - Tương tự cho PURCHASE_CASH / PURCHASE_BANK / PURCHASE_CREDIT

  + onCashReceiptPosted(event):
    - Xác định type: CUSTOMER_PAYMENT hoặc CASH_IN_OTHER
    - AccountingService.createFromBusinessEvent(...)

  + onStockAdjustmentPosted(event):
    - type = STOCK_ADJUSTMENT_IN hoặc STOCK_ADJUSTMENT_OUT
```

---

*Module Kế toán — Thiết kế lớp đối tượng v1.3 — 19/04/2026*
