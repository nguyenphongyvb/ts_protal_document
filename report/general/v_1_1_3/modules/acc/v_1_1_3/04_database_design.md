# MODULE ACC — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:**
- `acc_event_mappings`: Thêm 7 event mới (SALE_SERVICE_*, PURCHASE_SHIPPING_*, COD_RECEIVED_INTERNAL, PAYROLL_DELIVERY_ALLOW, PAYROLL_SERVICE_COMM)
- `acc_accounts` seed: Đảm bảo TK 5113 tồn tại
- Các bảng khác: không đổi cấu trúc

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1.2 |
|------|-----------------|
| `acc_accounts` | Không đổi cấu trúc; **thêm seed TK 5113** |
| `acc_journal_vouchers` | Không đổi |
| `acc_journal_entries` | Không đổi |
| `acc_general_ledger` | Không đổi |
| `acc_opening_balances` | Không đổi |
| `acc_event_mappings` | **Cập nhật seed** — thêm 7 event mới |
| `acc_transaction_types` | Không đổi |
| `acc_transaction_type_accounts` | Không đổi |

---

## II. THIẾT KẾ CHI TIẾT

*(Cấu trúc bảng giống v1.1.2 — xem v1.1.2/04_database_design.md)*

---

## III. SEED DATA — acc_event_mappings (cập nhật toàn bộ v1.1.3)

```sql
-- Xóa và tạo lại seed toàn bộ (hoặc INSERT nếu chưa có)
-- Các event cũ từ v1.1.2 giữ nguyên; chỉ INSERT thêm event mới

-- === BÁN HÀNG DỊCH VỤ (MỚI) ===
INSERT INTO acc_event_mappings (id, event_code, description, debit_account, credit_account, payment_method, is_active) VALUES
(UUID(), 'SALE_SERVICE_CASH',   'Bán dịch vụ — thu tiền mặt',    '111',  '5113', 'cash',   1),
(UUID(), 'SALE_SERVICE_BANK',   'Bán dịch vụ — thu chuyển khoản','112',  '5113', 'bank',   1),
(UUID(), 'SALE_SERVICE_CREDIT', 'Bán dịch vụ — công nợ',          '131',  '5113', 'credit', 1),
(UUID(), 'SALE_SERVICE_VAT',    'Thuế GTGT đầu ra — dịch vụ',     '5113', '33311', NULL,    1),
(UUID(), 'SALE_SERVICE_RETURN_CREDIT', 'Dịch vụ trả lại — giảm nợ', '5113', '131', 'credit', 1),
(UUID(), 'SALE_SERVICE_RETURN_CASH',   'Dịch vụ trả lại — hoàn TM', '5113', '111', 'cash',   1);

-- === PHÍ VẬN CHUYỂN MUA HÀNG (MỚI) ===
INSERT INTO acc_event_mappings (id, event_code, description, debit_account, credit_account, payment_method, is_active) VALUES
-- Phí VC vào giá nhập kho (into_stock) — cộng vào Dr 156
(UUID(), 'PURCHASE_SHIPPING_INTO_STOCK_CREDIT', 'Phí VC mua hàng vào kho — công nợ',  '156', '331', 'credit', 1),
(UUID(), 'PURCHASE_SHIPPING_INTO_STOCK_CASH',   'Phí VC mua hàng vào kho — tiền mặt','156', '111', 'cash',   1),
(UUID(), 'PURCHASE_SHIPPING_INTO_STOCK_BANK',   'Phí VC mua hàng vào kho — CK',       '156', '112', 'bank',   1),
-- Phí VC vào chi phí (expense)
(UUID(), 'PURCHASE_SHIPPING_EXPENSE_CREDIT',    'Phí VC mua hàng — chi phí, nợ',      '6411','331', 'credit', 1),
(UUID(), 'PURCHASE_SHIPPING_EXPENSE_CASH',      'Phí VC mua hàng — chi phí, TM',      '6411','111', 'cash',   1),
(UUID(), 'PURCHASE_SHIPPING_EXPENSE_BANK',      'Phí VC mua hàng — chi phí, CK',      '6411','112', 'bank',   1);

-- === COD NỘI BỘ (MỚI) ===
INSERT INTO acc_event_mappings (id, event_code, description, debit_account, credit_account, payment_method, is_active) VALUES
(UUID(), 'COD_RECEIVED_INTERNAL', 'COD nội bộ — NV nộp tiền vào quỹ', '111', '131', NULL, 1);

-- === LƯƠNG BỔ SUNG (MỚI) ===
INSERT INTO acc_event_mappings (id, event_code, description, debit_account, credit_account, payment_method, is_active) VALUES
(UUID(), 'PAYROLL_DELIVERY_ALLOW', 'Phụ cấp giao vận NV nội bộ', '6422', '334', NULL, 1),
(UUID(), 'PAYROLL_SERVICE_COMM',   'Hoa hồng KTV dịch vụ',        '641',  '334', NULL, 1);
```

---

## IV. SEED DATA — Bổ sung TK 5113 (nếu chưa có)

```sql
-- Kiểm tra và thêm TK 5113 nếu chưa tồn tại
INSERT IGNORE INTO acc_accounts
  (id, account_number, account_name, parent_account_number,
   account_level, account_type, is_detail_account, is_customizable, created_by)
VALUES
  (UUID(), '5113', 'Doanh thu cung cấp dịch vụ', '511',
   3, 4, 1, 0,
   (SELECT id FROM usr_users WHERE username='admin' LIMIT 1));

-- Ghi chú: TK 511 (cấp 2) đã có trong TT200
-- 511 → Doanh thu bán hàng và cung cấp dịch vụ
--   5111 → Doanh thu bán hàng hóa (cấp 3, TT200)
--   5112 → Doanh thu bán thành phẩm (cấp 3, TT200)
--   5113 → Doanh thu cung cấp dịch vụ (cấp 3, TT200)
```

---

## V. MIGRATION TỪ V1.1.2

```sql
-- 1. Đảm bảo TK 5113 tồn tại
INSERT IGNORE INTO acc_accounts (...) VALUES (...); -- Xem mục IV

-- 2. Thêm event mappings mới
INSERT INTO acc_event_mappings (...); -- Xem mục III

-- 3. Thêm acc_transaction_types mới cho nhập thủ công dịch vụ
INSERT INTO acc_transaction_types (id, code, name, requires_partner, created_by) VALUES
(UUID(), 'THU_DICH_VU', 'Thu tiền dịch vụ (thủ công)', 1, '<admin>'),
(UUID(), 'CHI_PHI_VAN_CHUYEN_MUA', 'Chi phí vận chuyển mua hàng', 0, '<admin>');

INSERT INTO acc_transaction_type_accounts (id, transaction_type_id, line_number, default_debit_account, default_credit_account, description) VALUES
(UUID(), (SELECT id FROM acc_transaction_types WHERE code='THU_DICH_VU'), 1,
  '131', '5113', 'Thu tiền dịch vụ từ KH'),
(UUID(), (SELECT id FROM acc_transaction_types WHERE code='CHI_PHI_VAN_CHUYEN_MUA'), 1,
  '6411', '111', 'Phí VC mua hàng trả tiền mặt');

-- 4. Cập nhật acc_opening_balances mẫu: thêm dòng cho TK 5113 nếu cần
-- (chỉ cần nếu doanh nghiệp đã có dịch vụ từ trước kỳ đầu)
```

---

## VI. QUERY MẪU

### Đối chiếu doanh thu thương mại vs dịch vụ trong kỳ

```sql
SELECT
  branch_id,
  account_number,
  CASE account_number
    WHEN '5111' THEN 'Doanh thu hàng hóa'
    WHEN '5113' THEN 'Doanh thu dịch vụ'
  END AS revenue_type,
  period_credit AS period_revenue
FROM acc_general_ledger
WHERE account_number IN ('5111', '5113')
  AND fiscal_year   = :year
  AND fiscal_period = :month
ORDER BY branch_id, account_number;
```

### Kiểm tra phí VC mua hàng đã hạch toán

```sql
SELECT
  jv.document_number,
  jv.voucher_date,
  je.debit_account,
  je.credit_account,
  je.amount,
  CASE je.debit_account
    WHEN '156'  THEN 'Phí VC vào giá nhập kho'
    WHEN '6411' THEN 'Phí VC vào chi phí'
  END AS shipping_method
FROM acc_journal_vouchers jv
JOIN acc_journal_entries je ON je.voucher_id = jv.id
WHERE jv.source_type = 3  -- PUR
  AND je.debit_account IN ('156', '6411')
  AND jv.voucher_date BETWEEN :from AND :to
ORDER BY jv.voucher_date;
```
