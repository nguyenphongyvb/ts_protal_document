# MODULE KẾ TOÁN — PHÂN TÍCH NGHIỆP VỤ & RÀNG BUỘC
**Module:** Accounting (acc_*)  
**Phiên bản:** v1.3  
**Ngày:** 19/04/2026

> **Thay đổi v1.3 so với v1.2:**
> - `acc_opening_balances` có `fiscal_year` — lưu 1 bản ghi/TK/năm thay vì 1 bản ghi/TK. Bản ghi năm đầu nhập tay; bản ghi các năm sau tự sinh khi khóa sổ toàn bộ năm trước.
> - Công thức on-the-fly dùng bản ghi `ob` gần nhất (MAX fiscal_year ≤ target_year), SUM `acc_ledger` từ năm đó trở đi. Khi năm đã khóa và `ob` mới tồn tại → tự nhiên chỉ SUM trong năm.
> - Phân biệt rõ **đóng kỳ** (closed — thủ công, có thể mở lại) và **khóa kỳ** (locked — vĩnh viễn, sau kiểm toán). Chỉ khi toàn bộ kỳ năm N bị khóa → tạo `ob(N+1)` tự động.
> - Bỏ quy tắc cứng "không mở lại kỳ đã đóng nếu kỳ sau có phát sinh" — thiết kế on-the-fly xử lý tự nhiên.

---

## MỤC LỤC

1. [Bảng phân tích nghiệp vụ](#1-bảng-phân-tích-nghiệp-vụ)
2. [Quy tắc nghiệp vụ chi tiết](#2-quy-tắc-nghiệp-vụ-chi-tiết)
3. [Ràng buộc toàn vẹn dữ liệu](#3-ràng-buộc-toàn-vẹn-dữ-liệu)
4. [Phân tích kỳ kế toán & Tính nhất quán](#4-phân-tích-kỳ-kế-toán--tính-nhất-quán)
5. [Phân tích bảng giao dịch (Transactions vs Ledger)](#5-phân-tích-bảng-giao-dịch-transactions-vs-ledger)
6. [Ma trận nghiệp vụ ↔ Tài khoản mặc định](#6-ma-trận-nghiệp-vụ--tài-khoản-mặc-định)
7. [Phân tích ngoại lệ & Xử lý lỗi](#7-phân-tích-ngoại-lệ--xử-lý-lỗi)

---

## 1. BẢNG PHÂN TÍCH NGHIỆP VỤ

| # | Mã NV | Tên nghiệp vụ | Nguồn phát sinh | Nợ (chính) | Có (chính) | Tự động? | Ghi chú |
|---|---|---|---|---|---|---|---|
| 1 | SALE_CASH | Bán hàng tiền mặt | Sales Invoice (cash) | 111 | 511 | ✓ | |
| 2 | SALE_BANK | Bán hàng chuyển khoản | Sales Invoice (bank) | 112 | 511 | ✓ | |
| 3 | SALE_CREDIT | Bán hàng ghi nợ | Sales Invoice (credit) | 131 | 511 | ✓ | |
| 4 | SALE_COST_OF_GOODS | Giá vốn xuất kho | Sales Invoice (confirm) | 632 | 156 | ✓ | Đi kèm SALE_* |
| 5 | SALE_RETURN | KH trả hàng — doanh thu | Sales Return | 511 | 131 | ✓ | Đảo bút toán DT |
| 6 | SALE_RETURN_STOCK | KH trả hàng — nhập kho | Sales Return | 156 | 632 | ✓ | Đảo bút toán giá vốn |
| 7 | PURCHASE_CASH | Mua hàng tiền mặt | Purchase Invoice (cash) | 156 | 111 | ✓ | |
| 8 | PURCHASE_BANK | Mua hàng chuyển khoản | Purchase Invoice (bank) | 156 | 112 | ✓ | |
| 9 | PURCHASE_CREDIT | Mua hàng ghi nợ NCC | Purchase Invoice (credit) | 156 | 331 | ✓ | |
| 10 | PURCHASE_RETURN | Trả hàng cho NCC | Purchase Return | 331 | 156 | ✓ | |
| 11 | CUSTOMER_PAYMENT | Thu tiền từ KH | Cash Receipt (customer) | 111/112 | 131 | ✓ | |
| 12 | SUPPLIER_PAYMENT | Thanh toán NCC | Cash Payment (supplier) | 331 | 111/112 | ✓ | |
| 13 | CASH_IN_OTHER | Thu nhập khác | Cash Receipt (other) | 111/112 | 711 | ✓ | |
| 14 | CASH_OUT_OTHER | Chi phí khác | Cash Payment (other) | 641/642 | 111/112 | ✓ | |
| 15 | STOCK_ADJUSTMENT_IN | Tăng kho (kiểm kê) | Stock Adjustment | 156 | 711 | ✓ | |
| 16 | STOCK_ADJUSTMENT_OUT | Giảm kho (kiểm kê) | Stock Adjustment | 811 | 156 | ✓ | |
| 17 | MANUAL_ENTRY | Bút toán thủ công | Accountant | Tùy chọn | Tùy chọn | ✗ | Tự chọn TK |
| 18 | PERIOD_CLOSING | Kết chuyển cuối kỳ | Year-end Closing | 5xx/7xx | 911 → 421 | ✗ | Kế toán khởi tạo |

---

## 2. QUY TẮC NGHIỆP VỤ CHI TIẾT

### 2.1 Quy tắc về hệ thống tài khoản

| # | Quy tắc | Mức độ | Xử lý vi phạm |
|---|---|---|---|
| R-ACC-01 | Mã tài khoản là duy nhất trong toàn hệ thống | Bắt buộc | Từ chối lưu, báo lỗi |
| R-ACC-02 | Số TK con phải bắt đầu bằng số TK cha (VD: con của 131 → 1311, 1312...) | Bắt buộc | Cảnh báo khi nhập |
| R-ACC-03 | Chỉ TK chi tiết (`is_detail_account = 1`) mới được dùng trong bút toán | Bắt buộc | Từ chối lưu bút toán |
| R-ACC-04 | TK đã có phát sinh trong `acc_transactions` không được xóa | Bắt buộc | Chỉ cho phép ẩn |
| R-ACC-05 | TK tổng hợp chỉ dùng để nhóm, không hạch toán trực tiếp | Bắt buộc | — |
| R-ACC-06 | Tính chất số dư phải nhất quán với loại tài khoản | Gợi ý | Cảnh báo khi số dư trái chiều |

### 2.2 Quy tắc về loại nghiệp vụ & Mapping

| # | Quy tắc | Mức độ | Xử lý vi phạm |
|---|---|---|---|
| R-MAP-01 | Mỗi loại nghiệp vụ phải có ít nhất 1 TK phía Nợ | Bắt buộc | Từ chối lưu mapping thiếu |
| R-MAP-02 | Mỗi loại nghiệp vụ phải có ít nhất 1 TK phía Có | Bắt buộc | Từ chối lưu mapping thiếu |
| R-MAP-03 | Chỉ 1 TK mặc định cho mỗi bên Nợ/Có trong mỗi loại NV | Bắt buộc | Auto-clear mặc định cũ |
| R-MAP-04 | Mã loại nghiệp vụ không được thay đổi nếu đã có phát sinh | Bắt buộc | Từ chối sửa code |
| R-MAP-05 | TK trong mapping phải là TK chi tiết và đang active | Bắt buộc | Từ chối lưu |

### 2.3 Quy tắc về chứng từ & Bút toán

| # | Quy tắc | Mức độ | Xử lý vi phạm |
|---|---|---|---|
| R-VCH-01 | Tổng số tiền Nợ = Tổng số tiền Có trong một chứng từ | Bắt buộc | Không cho ghi sổ |
| R-VCH-02 | Mỗi chứng từ phải có ít nhất 1 dòng Nợ và 1 dòng Có | Bắt buộc | Từ chối lưu |
| R-VCH-03 | Số tiền mỗi dòng bút toán phải > 0 | Bắt buộc | Từ chối lưu |
| R-VCH-04 | Chứng từ đã ghi sổ không sửa trực tiếp | Bắt buộc | Hướng dẫn tạo bút toán đảo |
| R-VCH-05 | Chứng từ đã ghi sổ không xóa | Bắt buộc | Từ chối, chỉ cho hủy |
| R-VCH-06 | Bút toán hủy phải hoán vị chính xác Nợ ↔ Có của chứng từ gốc | Bắt buộc | — |
| R-VCH-07 | Số chứng từ là duy nhất trong (chi nhánh + năm + loại) | Bắt buộc | Tự sinh, không trùng |
| R-VCH-08 | Ngày chứng từ phải thuộc kỳ kế toán không bị khóa | Bắt buộc | Từ chối nếu kỳ `locked`; cảnh báo nếu `closed` |
| R-VCH-09 | TK trong bút toán phải là TK chi tiết và đang active | Bắt buộc | Từ chối lưu |
| R-VCH-10 | Tất cả dòng bút toán của một chứng từ phải ghi trong cùng DB transaction | Bắt buộc | Rollback khi có lỗi |

### 2.4 Quy tắc về kỳ kế toán

| # | Quy tắc | Mức độ | Xử lý vi phạm |
|---|---|---|---|
| R-PER-01 | Không tạo chứng từ mới trong kỳ `locked` | Bắt buộc | Từ chối |
| R-PER-02 | Kỳ `closed` chỉ được mở lại bởi người có quyền `acc.period.reopen` | Bắt buộc | Kiểm tra quyền |
| R-PER-03 | Trước khi đóng kỳ: không còn chứng từ nháp trong kỳ | Bắt buộc | Cảnh báo / Chặn |
| R-PER-04 | Trước khi đóng kỳ: tổng Nợ = tổng Có trong kỳ | Bắt buộc | Từ chối đóng nếu mất cân bằng |
| R-PER-05 | **Số dư đầu kỳ T tính on-the-fly:** tìm bản ghi `acc_opening_balances` gần nhất (MAX fiscal_year ≤ năm T), sau đó cộng SUM phát sinh `acc_ledger` từ năm đó tới trước kỳ T | Bắt buộc | Tính toán tự động |
| R-PER-06 | Kỳ `locked` không thể thao tác và **không thể mở lại** | Bắt buộc | Từ chối mọi thao tác |
| R-PER-07 | Kỳ `closed` có thể mở lại (`closed → open`) kể cả khi kỳ sau đã có phát sinh | Bắt buộc | Thiết kế on-the-fly xử lý tự nhiên |
| R-PER-08 | Khi **toàn bộ** kỳ năm N chuyển sang `locked` → hệ thống tự tạo `acc_opening_balances` năm N+1 với `source='system'` | Bắt buộc | Trigger sau khi lock kỳ cuối cùng |

### 2.5 Quy tắc về số dư đầu năm (acc_opening_balances)

| # | Quy tắc | Mức độ | Xử lý vi phạm |
|---|---|---|---|
| R-OPB-01 | Chỉ nhập `source='manual'` cho năm đầu tiên dùng phần mềm hoặc chi nhánh mới | Bắt buộc | Từ chối tạo manual nếu đã có ob(năm trước) |
| R-OPB-02 | Tổng Nợ tất cả TK ≈ Tổng Có khi hoàn tất nhập ob năm đầu | Khuyến nghị | Cảnh báo khi lưu |
| R-OPB-03 | TK 5xx, 6xx, 7xx, 8xx không có số dư đầu năm (TK kết quả, bắt đầu từ 0) | Bắt buộc | Cảnh báo |
| R-OPB-04 | Mỗi tài khoản chỉ có **một bản ghi duy nhất mỗi năm** — UNIQUE (fiscal_year, account_number, branch_id, partner_id) | Bắt buộc | UNIQUE KEY đảm bảo tại DB |
| R-OPB-05 | Bản ghi `source='manual'` có thể sửa; khi sửa → recalculate `acc_ledger` toàn bộ kỳ trong cùng năm đó | Bắt buộc | Hệ thống tự động |
| R-OPB-06 | Bản ghi `source='system'` **không được sửa trực tiếp** — muốn thay đổi phải mở lại và lock lại năm trước | Bắt buộc | Từ chối thao tác sửa |

---

## 3. RÀNG BUỘC TOÀN VẸN DỮ LIỆU

### 3.1 Ràng buộc DB Level

| Bảng | Ràng buộc | Loại |
|---|---|---|
| `acc_accounts` | UNIQUE (account_number) | UNIQUE KEY |
| `acc_accounts` | parent_account_number → acc_accounts.account_number | FK |
| `acc_transaction_type_accounts` | UNIQUE (transaction_type_id, account_number, side) | UNIQUE KEY |
| `acc_vouchers` | UNIQUE (document_number, document_type, fiscal_year, branch_id) | UNIQUE KEY |
| `acc_transactions` | voucher_id → acc_vouchers.id ON DELETE CASCADE | FK |
| `acc_transactions` | amount > 0 | CHECK |
| `acc_ledger` | UNIQUE (fiscal_year, fiscal_period, account_number, branch_id, partner_id) | UNIQUE KEY |
| `acc_opening_balances` | **UNIQUE (fiscal_year, account_number, branch_id, partner_id)** | UNIQUE KEY |
| `acc_periods` | UNIQUE (fiscal_year, fiscal_period, branch_id) | UNIQUE KEY |

### 3.2 Ràng buộc Application Level

| # | Ràng buộc | Khi nào kiểm tra |
|---|---|---|
| A-01 | SUM(debit_transactions) = SUM(credit_transactions) của một voucher | Trước khi post |
| A-02 | Voucher.status = draft trước khi cho phép sửa | Mỗi lần edit |
| A-03 | Period.status ≠ locked trước khi tạo/sửa/post voucher | Mỗi lần thao tác |
| A-04 | Account.is_detail_account = true cho mọi dòng transaction | Khi thêm dòng |
| A-05 | Account.is_active = true | Khi thêm dòng |
| A-06 | TransactionType có mapping hợp lệ trước khi dùng | Khi tạo voucher tự động |
| A-07 | Cập nhật acc_ledger trong cùng DB transaction với posting | Khi post |
| A-08 | Khi modify/delete transaction của kỳ T → **chỉ recalculate acc_ledger kỳ T** (không propagate sang kỳ sau) | Sau mỗi thay đổi |
| A-09 | Khi toàn bộ kỳ năm N chuyển sang locked → tạo acc_opening_balances(N+1) source='system' | Sau khi lock kỳ cuối |
| A-10 | Bản ghi acc_opening_balances source='system' không cho sửa/xóa trực tiếp | Mỗi lần edit |

### 3.3 Ràng buộc Business Logic Level

| # | Ràng buộc | Hệ quả |
|---|---|---|
| B-01 | TK 5xx, 6xx, 7xx, 8xx reset về 0 sau kết chuyển cuối năm (qua bút toán KC) | Bắt buộc kết chuyển trước khi khóa năm |
| B-02 | Số dư bình thường: TK 1xx, 6xx, 8xx → Nợ; TK 3xx, 4xx, 5xx, 7xx → Có | Cảnh báo khi số dư trái chiều |
| B-03 | TK lưỡng tính (911, 421...) có thể có số dư cả Nợ lẫn Có | Không cảnh báo |
| B-04 | Chứng từ tự động không cần duyệt thủ công (trực tiếp posted) | Sửa phải qua bút toán đảo |
| B-05 | Chứng từ thủ công cần tạo nháp, kiểm tra rồi mới ghi sổ | 2 bước: save → post |

---

## 4. PHÂN TÍCH KỲ KẾ TOÁN & TÍNH NHẤT QUÁN

### 4.1 Nguyên lý thiết kế (v1.3)

```
Thay vì lưu opening/closing trong acc_ledger (dễ mất nhất quán khi sửa lịch sử),
hệ thống lưu:
  - acc_opening_balances: số dư đầu mỗi NĂM — nhập tay lần đầu, tự sinh khi khóa sổ
  - acc_ledger: chỉ period_debit/credit — phát sinh từng tháng

Mọi giá trị opening/closing được tính on-the-fly khi cần,
dựa trên bản ghi acc_opening_balances GẦN NHẤT (≤ năm target).

Khi năm N chưa khóa → không có ob(N+1) → cross-year tự nhiên (chấp nhận được).
Khi năm N đã khóa → ob(N+1) tự sinh → query năm N+1 chỉ SUM trong năm (nhanh hơn).
```

### 4.2 Công thức tính số dư

```
Ký hiệu:
  Y_base = MAX(fiscal_year) trong acc_opening_balances của TK X, chi nhánh B
           WHERE fiscal_year <= Y
  ob     = acc_opening_balances WHERE fiscal_year = Y_base (bản ghi gần nhất)

─────────────────────────────────────────────────────
Số dư đầu tháng Y/MM của TK X, chi nhánh B:
─────────────────────────────────────────────────────
  Opening(X, B, Y, MM)
    = ob.debit_amount - ob.credit_amount
    + SUM(period_debit - period_credit) FROM acc_ledger
      WHERE account_number = X AND branch_id = B
        AND fiscal_year >= Y_base        -- từ năm ob trở đi (không tính lại năm ob)
        AND (fiscal_year < Y
             OR (fiscal_year = Y AND fiscal_period < MM))

─────────────────────────────────────────────────────
Số dư cuối tháng Y/MM:
─────────────────────────────────────────────────────
  Closing(X, B, Y, MM)
    = Opening(X, B, Y, MM)
    + period_debit(Y, MM) - period_credit(Y, MM)
```

**Ví dụ minh họa:**

```
Tình huống A: Năm 2024 chưa khóa, chỉ có ob(2023)
  Y_base = 2023, ob = số dư đầu 2023
  Opening(2025/03) = ob(2023)
                   + SUM(ledger 2023 tất cả tháng)
                   + SUM(ledger 2024 tất cả tháng)
                   + SUM(ledger 2025 tháng 1, 2)
  → Cross-year, vẫn đúng, hiệu năng ổn với index

Tình huống B: Năm 2024 đã khóa, ob(2025) đã tự sinh
  Y_base = 2025, ob = số dư đầu 2025 (= closing 2024)
  Opening(2025/03) = ob(2025)
                   + SUM(ledger 2025 tháng 1, 2)
  → Chỉ 2 rows SUM, rất nhanh
```

**Query thực tế — tính opening cho 1 tài khoản:**

```sql
SELECT
    ob.debit_amount - ob.credit_amount
    + COALESCE(
        (SELECT SUM(l.period_debit - l.period_credit)
         FROM acc_ledger l
         WHERE l.account_number = ob.account_number
           AND l.branch_id      = ob.branch_id
           AND l.fiscal_year    >= ob.fiscal_year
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
```

### 4.3 Báo cáo theo khoảng thời gian (tháng, quý, năm)

Vì acc_ledger lưu theo tháng, mọi khoảng thời gian chỉ cần cộng dồn các tháng liên quan:

```
Ví dụ: Báo cáo TK 131, Quý 1/2026 (tháng 1, 2, 3)

  Opening(Quý 1) = Opening(2026, tháng 1)  [dùng công thức 4.2]

  Period(Quý 1)  = SUM(period_debit)   WHERE fiscal_year=2026 AND fiscal_period IN (1,2,3)
                   SUM(period_credit)  WHERE fiscal_year=2026 AND fiscal_period IN (1,2,3)

  Closing(Quý 1) = Opening(Quý 1) + Period_debit - Period_credit

Không cần bảng riêng cho quý hay năm.
```

**Query toàn bộ tài khoản cho một kỳ (báo cáo CĐPS):**

```sql
SELECT
    a.account_number,
    a.account_name,
    ob.debit_amount - ob.credit_amount
    + COALESCE(prior.net, 0)                         AS opening_balance,
    COALESCE(cur.period_debit,  0)                   AS period_debit,
    COALESCE(cur.period_credit, 0)                   AS period_credit,
    ob.debit_amount - ob.credit_amount
    + COALESCE(prior.net, 0)
    + COALESCE(cur.period_debit,  0)
    - COALESCE(cur.period_credit, 0)                 AS closing_balance
FROM acc_accounts a
-- Tìm ob gần nhất của từng tài khoản
LEFT JOIN acc_opening_balances ob
    ON ob.account_number = a.account_number
    AND ob.branch_id     = :branch_id
    AND ob.fiscal_year   = (
        SELECT MAX(fiscal_year)
        FROM acc_opening_balances ob2
        WHERE ob2.account_number = a.account_number
          AND ob2.branch_id      = :branch_id
          AND ob2.fiscal_year    <= :year
    )
-- SUM ledger từ năm ob trở đi, trước kỳ target
LEFT JOIN (
    SELECT l.account_number,
           SUM(l.period_debit - l.period_credit) AS net
    FROM acc_ledger l
    JOIN acc_opening_balances ob3
        ON ob3.account_number = l.account_number
       AND ob3.branch_id      = l.branch_id
       AND ob3.fiscal_year    = (
               SELECT MAX(fiscal_year)
               FROM acc_opening_balances
               WHERE account_number = l.account_number
                 AND branch_id      = :branch_id
                 AND fiscal_year    <= :year
           )
    WHERE l.branch_id    = :branch_id
      AND l.fiscal_year  >= ob3.fiscal_year
      AND (l.fiscal_year < :year
           OR (l.fiscal_year = :year AND l.fiscal_period < :from_period))
    GROUP BY l.account_number
) prior ON prior.account_number = a.account_number
-- SUM ledger kỳ hiện tại
LEFT JOIN (
    SELECT account_number,
           SUM(period_debit)  AS period_debit,
           SUM(period_credit) AS period_credit
    FROM acc_ledger
    WHERE branch_id     = :branch_id
      AND fiscal_year   = :year
      AND fiscal_period BETWEEN :from_period AND :to_period
    GROUP BY account_number
) cur ON cur.account_number = a.account_number
WHERE a.is_active = 1
ORDER BY a.account_number;
```

> **Lưu ý thực tế:** Trong hầu hết trường hợp, tất cả tài khoản có Y_base giống nhau (cùng năm), nên query prior có thể đơn giản hóa thay vì dùng subquery lồng cho từng tài khoản.

### 4.4 Quy trình tính lại khi thay đổi nghiệp vụ

```
Kịch bản: Thêm / Sửa / Xóa bút toán thuộc kỳ T (fiscal_year=Y, fiscal_period=M)

Bước 1: Thực hiện thay đổi trong acc_transactions (trong DB transaction)

Bước 2: Recalculate acc_ledger của kỳ T:
  UPDATE acc_ledger SET
    period_debit  = (
        SELECT COALESCE(SUM(t.amount), 0)
        FROM acc_transactions t
        JOIN acc_vouchers v ON t.voucher_id = v.id
        WHERE v.fiscal_year   = Y
          AND v.fiscal_period = M
          AND t.account_number = acc_ledger.account_number
          AND t.side = 'debit'
          AND v.status = 'posted'
          AND v.branch_id = acc_ledger.branch_id
    ),
    period_credit = ( -- tương tự với side = 'credit' )
  WHERE fiscal_year = Y AND fiscal_period = M
    AND account_number = :account_number
    AND branch_id = :branch_id;

Bước 3: XONG. Không propagate sang kỳ T+1, T+2...
         Các kỳ sau tự tính đúng khi dùng công thức on-the-fly.

Bước 4: Commit DB transaction.
```

**So sánh với v1.0:**

| Tình huống | v1.0 (cũ) | v1.3 (mới) |
|---|---|---|
| Sửa bút toán kỳ tháng 3 | Recalculate tháng 3 + propagate tháng 4, 5...12 | **Chỉ recalculate tháng 3** |
| Sửa bút toán tháng 12 năm trước | Recalculate + propagate toàn bộ năm tiếp theo | **Chỉ recalculate tháng 12** |
| Sửa ob năm đầu (manual) | Propagate toàn bộ từ đầu | **Recalculate toàn bộ acc_ledger trong cùng năm đó** |

### 4.5 Quy trình đóng kỳ và khóa kỳ

```
─── ĐÓNG KỲ (closed) — Kế toán trưởng ───────────────────────────────
Điều kiện:
  - Không còn chứng từ nháp trong kỳ
  - Tổng Nợ = Tổng Có trong kỳ
Thực hiện:
  - acc_periods.status = 'closed'
  - acc_periods.closed_by = user_id, closed_at = NOW()
Cho phép:
  - Mở lại (closed → open) bất kỳ lúc nào, kể cả khi kỳ sau đã có phát sinh
  - Lý do được phép: thiết kế on-the-fly không bị ảnh hưởng bởi thứ tự kỳ

─── KHÓA KỲ (locked) — Admin / Kế toán trưởng ───────────────────────
Điều kiện:
  - Kỳ đang ở trạng thái closed
  - Đã hoàn thành kiểm toán / nộp thuế cho kỳ này
Thực hiện:
  - acc_periods.status = 'locked'
  - acc_periods.locked_by = user_id, locked_at = NOW()
KHÔNG cho phép:
  - Mở lại (locked là trạng thái vĩnh viễn)
Trigger khi lock kỳ cuối năm N (tháng 12):
  - Kiểm tra tất cả 12 kỳ của năm N đều locked
  - Nếu đúng → tạo acc_opening_balances cho năm N+1:
      source   = 'system'
      fiscal_year = N+1
      debit_amount  = Closing(TK, N, 12).net (nếu debit > 0)
      credit_amount = Closing(TK, N, 12).net (nếu credit > 0)
    cho từng tài khoản có phát sinh trong năm N hoặc có ob(N)
```

### 4.6 Kết thúc năm (Year-end Closing)

```
Quy trình cuối năm tài chính N:
  1. Kiểm tra: không còn chứng từ nháp trong năm
  2. Kiểm tra: tổng Nợ = tổng Có toàn năm
  3. Tạo bút toán kết chuyển (PERIOD_CLOSING) vào tháng 12:
       Nợ 511, 515, 711... — Có 911       (kết chuyển DT và thu nhập khác)
       Nợ 911 — Có 632, 641, 642, 811...  (kết chuyển chi phí)
       Nợ/Có 911 — Có/Nợ 4211            (kết chuyển lợi nhuận/lỗ)
  4. Post bút toán KC → tự cập nhật acc_ledger tháng 12
  5. Đóng tất cả kỳ: acc_periods.status = 'closed' cho 12 tháng
  6. Kế toán trưởng / Admin khóa từng kỳ: acc_periods.status = 'locked'
  7. Khi kỳ tháng 12 bị lock (kỳ cuối cùng của năm N):
       → acc_fiscal_years.status = 'locked'
       → Hệ thống tự tạo acc_opening_balances(N+1) source='system'
          cho mọi tài khoản: value = Closing(TK, N, 12)
       → Từ đây, query năm N+1 chỉ cần SUM acc_ledger trong năm N+1
  
Lưu ý:
  - Bước 5-7 là thủ công, không tự động
  - Nếu chưa khóa năm N → ob(N+1) chưa tồn tại → query tự cross-year (vẫn đúng)
  - TK 5xx, 6xx, 7xx, 8xx = 0 sau KC → ob(N+1) của các TK này = 0 (đúng)
  - TK bảng CĐKT (1xx, 2xx, 3xx, 4xx) mang số dư sang năm mới tự nhiên qua ob(N+1)
```

---

## 5. PHÂN TÍCH BẢNG GIAO DỊCH (TRANSACTIONS VS LEDGER)

### 5.1 Câu hỏi: Đã có Sổ cái rồi có cần bảng Transactions không?

**Trả lời: CÓ, nhất thiết phải có cả hai.**

| Bảng | Vai trò | Không thể thiếu vì |
|---|---|---|
| `acc_transactions` | **Nguồn sự thật** — mỗi dòng Nợ/Có của từng chứng từ | (1) Tra cứu chi tiết, (2) Là cơ sở để tính lại acc_ledger, (3) Audit trail |
| `acc_ledger` | **Cache tổng hợp theo tháng** — period_debit/credit | (1) Query hiệu năng cao, (2) Xuất báo cáo nhanh không cần SUM hàng triệu transactions |

```
acc_transactions = "Nguồn sự thật" (Source of Truth)
  - Ghi mỗi dòng Nợ/Có với đầy đủ thông tin
  - Là cơ sở để tính lại acc_ledger khi có thay đổi
  - Dùng cho: tra cứu chi tiết, audit, đảo bút toán

acc_ledger = "Cache phát sinh tháng" (Monthly Aggregate Cache)
  - SUM của transactions theo (account, month, branch)
  - CHỈ lưu period_debit và period_credit
  - Opening/closing tính on-the-fly từ acc_opening_balances + ledger
  - Dùng cho: báo cáo tài chính, sổ cái, CĐPS
```

### 5.2 Phân biệt rõ hai bảng

| Tiêu chí | acc_transactions | acc_ledger |
|---|---|---|
| Tần suất ghi | Mỗi lần có bút toán | Khi post hoặc recalculate |
| Số dòng | Nhiều (n dòng/chứng từ) | 1 dòng / (TK × tháng × chi nhánh) |
| Mục đích | Chi tiết giao dịch | Tổng hợp phát sinh tháng |
| Xóa được không | Không (chỉ đảo) | Recalculate lại |
| Lưu gì | Mọi thông tin bút toán | Chỉ period_debit, period_credit |
| Query chính | Tra cứu, audit | Báo cáo, sổ cái |

---

## 6. MA TRẬN NGHIỆP VỤ ↔ TÀI KHOẢN MẶC ĐỊNH

| Nghiệp vụ | TK Nợ (danh sách) | TK Nợ mặc định | TK Có (danh sách) | TK Có mặc định |
|---|---|---|---|---|
| SALE_CASH | 111, 112 | 111 | 511, 515 | 511 |
| SALE_BANK | 112, 111 | 112 | 511, 515 | 511 |
| SALE_CREDIT | 131 | 131 | 511 | 511 |
| SALE_COST_OF_GOODS | 632 | 632 | 156, 155, 152 | 156 |
| SALE_RETURN | 511 | 511 | 131 | 131 |
| SALE_RETURN_STOCK | 156, 155, 152 | 156 | 632 | 632 |
| PURCHASE_CASH | 156, 152, 153 | 156 | 111, 112 | 111 |
| PURCHASE_BANK | 156, 152, 153 | 156 | 112, 111 | 112 |
| PURCHASE_CREDIT | 156, 152, 153 | 156 | 331 | 331 |
| PURCHASE_RETURN | 331 | 331 | 156, 152, 153 | 156 |
| CUSTOMER_PAYMENT | 111, 112 | 111 | 131 | 131 |
| SUPPLIER_PAYMENT | 331 | 331 | 111, 112 | 111 |
| CASH_IN_OTHER | 111, 112 | 111 | 711, 515 | 711 |
| CASH_OUT_OTHER | 641, 642, 811 | 642 | 111, 112 | 111 |
| STOCK_ADJUSTMENT_IN | 156, 155, 152 | 156 | 711 | 711 |
| STOCK_ADJUSTMENT_OUT | 811 | 811 | 156, 155, 152 | 156 |
| MANUAL_ENTRY | (tất cả TK chi tiết) | — | (tất cả TK chi tiết) | — |
| PERIOD_CLOSING | 511, 515, 711 + 911 | — | 911 + 4211/4212 | — |

---

## 7. PHÂN TÍCH NGOẠI LỆ & XỬ LÝ LỖI

### 7.1 Ngoại lệ trong luồng bình thường

| Tình huống | Nguyên nhân | Xử lý |
|---|---|---|
| Voucher mất cân bằng khi post | Tổng Nợ ≠ Tổng Có | Báo lỗi: "Chênh lệch: X VNĐ", từ chối post |
| TK không tồn tại | Mã TK sai hoặc đã ẩn | Báo lỗi, không cho lưu |
| TK là TK tổng hợp | is_detail_account = 0 | Báo lỗi: "TK X là TK tổng hợp, không hạch toán được" |
| Kỳ đã khóa (locked) | period.status = locked | Từ chối: "Kỳ tháng X/YYYY đã khóa vĩnh viễn" |
| Kỳ đã đóng (closed) | period.status = closed | Cảnh báo + yêu cầu xác nhận; hoặc hướng dẫn mở lại kỳ |
| Module khác lỗi giữa chừng | DB transaction rollback | Toàn bộ nghiệp vụ (kể cả bút toán) bị rollback |
| Mapping nghiệp vụ thiếu | Chưa cấu hình TK cho NV | Báo lỗi admin: "Chưa cấu hình TK cho NV X", log error |
| Số dư âm | Nhập sai hoặc thiếu ob | Cảnh báo (không chặn — kế toán có nghiệp vụ đặc biệt) |

### 7.2 Trường hợp đặc biệt cần xử lý

| Tình huống | Giải pháp |
|---|---|
| Kỳ chưa có dữ liệu ledger (chưa có phát sinh) | Tự tạo dòng ledger khi post voucher đầu tiên. Opening = ob gần nhất + SUM prior (tự động 0 nếu chưa có) |
| **Sửa ob(manual) khi đã có ledger** | Recalculate toàn bộ acc_ledger của TK đó trong cùng năm. Period data không đổi; opening khi query thay đổi tự động |
| **ob năm hiện tại chưa tồn tại** | Tìm ob gần nhất → cross-year → đúng. Không cần tạo thủ công |
| **Muốn thay đổi ob(system) năm N+1** | Mở lại kỳ năm N (cần unlock) → sửa dữ liệu năm N → lock lại → ob(N+1) tự tái tạo |
| Xóa chi nhánh có dữ liệu kế toán | Chặn hoàn toàn — không cho phép xóa chi nhánh đã có acc_vouchers |
| Năm tài chính không theo lịch (VD: 04/2026–03/2027) | acc_fiscal_years.start_date / end_date cấu hình linh hoạt |
| Bút toán ngoại tệ | Ghi foreign_amount + exchange_rate, tính VNĐ khi post vào ledger |
| Hai bút toán cùng TK, cùng kỳ chạy song song | UNIQUE KEY trên acc_ledger + row-level locking khi UPDATE |
| **Sửa dữ liệu năm cũ (VD: 2024 khi đang ở 2026, kỳ chưa locked)** | Mở lại kỳ → sửa → recalculate kỳ đó → đóng lại. Opening 2025, 2026 tự đúng qua on-the-fly |
| **Sửa dữ liệu năm đã locked** | Không được. Phải tạo bút toán điều chỉnh ở kỳ hiện tại |

### 7.3 Độ ưu tiên xử lý lỗi

```
Mức 1 — Chặn hoàn toàn:
  - Tổng Nợ ≠ Tổng Có khi post
  - TK không tồn tại / không active / không phải TK chi tiết
  - Kỳ đã khóa (locked)
  - Không có quyền
  - Sửa ob(source='system') trực tiếp

Mức 2 — Cảnh báo + Yêu cầu xác nhận:
  - Kỳ đang ở trạng thái closed (nhập chứng từ vào kỳ đã đóng)
  - Kỳ sắp đóng (còn chứng từ nháp)
  - Số dư ob năm đầu không cân bằng (Tổng Nợ ≠ Tổng Có)
  - Số dư TK trái với bình thường (VD: TK Nợ có số dư Có)

Mức 3 — Ghi log, không chặn:
  - Mapping NV mới chưa có cấu hình (admin cần cấu hình)
  - Performance: ledger recalculate mất > 3s
```

---

*Module Kế toán — Phân tích nghiệp vụ & Ràng buộc v1.3 — 19/04/2026*
