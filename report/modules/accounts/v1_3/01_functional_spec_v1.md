# MODULE KẾ TOÁN — ĐẶC TẢ CHỨC NĂNG
**Module:** Accounting (acc_*)  
**Phiên bản:** v1.3  
**Ngày:** 19/04/2026  
**Tham khảo:** database_report_v3.md, software_report_v3.md, Thông tư 200/2014/TT-BTC, Thông tư 99/2025/TT-BTC

> **Thay đổi v1.3 so với v1.2:**
> - **ACC-05 (Kỳ kế toán):** Tách rõ **đóng kỳ** (closed — có thể mở lại) và **khóa kỳ** (locked — vĩnh viễn). Bỏ quy tắc "không mở lại kỳ đã đóng nếu kỳ sau có phát sinh" — thiết kế on-the-fly xử lý tự nhiên.
> - **ACC-06 (Số dư đầu năm):** Bản ghi đầu năm nhập tay lần đầu (`source='manual'`); các năm sau tự sinh khi khóa sổ toàn bộ năm trước (`source='system'`). Có `fiscal_year`.
> - **ACC-11 (Sổ cái):** Công thức tính số dư dùng bản ghi ob gần nhất.
> - **ACC-12 (Kết chuyển):** Bổ sung bước khóa sổ và tạo ob năm mới.
> - **Thêm quyền:** `acc.period.lock` — khóa kỳ vĩnh viễn.

> **Ghi chú TT 99/2025:** Thông tư 99/2025/TT-BTC là chế độ kế toán doanh nghiệp mới nhất của Bộ Tài chính, hướng dẫn cập nhật hệ thống tài khoản và biểu mẫu chứng từ. Hệ thống TS Portal thiết kế theo cấu trúc đủ linh hoạt để tuân thủ cả TT 200/2014 và TT 99/2025 thông qua danh mục tài khoản có thể cấu hình.

---

## MỤC LỤC

1. [Mô tả tổng quan module](#1-mô-tả-tổng-quan-module)
2. [Danh sách chức năng](#2-danh-sách-chức-năng)
3. [Chi tiết từng chức năng](#3-chi-tiết-từng-chức-năng)
4. [Quy trình nghiệp vụ](#4-quy-trình-nghiệp-vụ)
5. [Ràng buộc toàn cục](#5-ràng-buộc-toàn-cục)
6. [Phân tích quyền (Permission)](#6-phân-tích-quyền-permission)

---

## 1. MÔ TẢ TỔNG QUAN MODULE

### 1.1 Vai trò

Module Kế toán là **trung tâm tài chính** của hệ thống TS Portal. Mọi giao dịch từ các module khác (Bán hàng, Mua hàng, Kho, Quỹ) đều tự động sinh ra bút toán kế toán chuẩn. Đây là nguồn dữ liệu duy nhất cho các báo cáo tài chính pháp định.

### 1.2 Phạm vi

| Trong phạm vi | Ngoài phạm vi |
|---|---|
| Hệ thống tài khoản (Chart of Accounts) | Kế toán quản trị nâng cao (ABC costing) |
| Loại tài khoản & Loại nghiệp vụ | Tính lương, BHXH |
| Mapping nghiệp vụ → tài khoản (Nợ/Có) | Tài sản cố định (mở rộng sau) |
| Chứng từ kế toán & Bút toán | Kế toán ngoại tệ phức tạp |
| Sổ cái theo kỳ (tháng/quý/năm) | Kế toán theo hợp đồng |
| Số dư đầu năm khi bắt đầu sử dụng | Kiểm toán ngoại bộ |
| Kỳ kế toán, Đóng kỳ & Khóa kỳ | — |
| Báo cáo tài chính tổng hợp | — |

### 1.3 Nguyên tắc cốt lõi

1. **Bút toán kép (Double-entry):** Mỗi nghiệp vụ tạo ra ít nhất một dòng Nợ và một dòng Có, tổng Nợ = tổng Có.
2. **Nhất quán theo kỳ:** Chỉ tính toán phát sinh trong kỳ (tháng). Số dư on-the-fly từ bản ghi đầu năm gần nhất + tổng phát sinh các kỳ trước.
3. **Tính lại khi thay đổi:** Khi thêm/sửa/xóa nghiệp vụ thuộc kỳ nào thì chỉ tính lại sổ cái kỳ đó — không propagate sang kỳ sau.
4. **Nguyên tắc nhất quán DB:** Toàn bộ bút toán của một chứng từ phải được ghi trong cùng một DB transaction.
5. **Không xóa đã duyệt:** Chứng từ đã duyệt chỉ được hủy bằng bút toán đảo (reverse entry).

---

## 2. DANH SÁCH CHỨC NĂNG

| Mã chức năng | Tên chức năng | Loại | Mô tả ngắn |
|---|---|---|---|
| ACC-01 | Quản lý loại tài khoản | Danh mục | Định nghĩa các loại TK (Tài sản, Nợ...) |
| ACC-02 | Quản lý hệ thống tài khoản | Danh mục | Cây tài khoản kế toán |
| ACC-03 | Quản lý loại nghiệp vụ | Danh mục | Định nghĩa các loại nghiệp vụ |
| ACC-04 | Mapping nghiệp vụ → Tài khoản | Cấu hình | Gán tài khoản Nợ/Có cho từng nghiệp vụ |
| ACC-05 | Kỳ kế toán | Danh mục | Quản lý kỳ kế toán, đóng/mở/khóa kỳ |
| ACC-06 | Số dư đầu năm | Nhập liệu | Nhập số dư ban đầu; tự sinh khi khóa sổ năm |
| ACC-07 | Chứng từ kế toán | Nghiệp vụ | Tạo/xem/duyệt/hủy chứng từ |
| ACC-08 | Bút toán (Transactions) | Nghiệp vụ | Quản lý dòng bút toán Nợ/Có |
| ACC-09 | Bút toán tự động | Hệ thống | Tự động sinh khi các module khác confirm |
| ACC-10 | Bút toán thủ công | Nghiệp vụ | Kế toán tạo bút toán không qua module khác |
| ACC-11 | Sổ cái | Báo cáo | Xem/in sổ cái theo TK, kỳ, chi nhánh |
| ACC-12 | Kết chuyển & Khóa sổ cuối năm | Nghiệp vụ | Đóng kỳ, kết chuyển lãi/lỗ, khóa sổ |
| ACC-13 | Báo cáo tài chính | Báo cáo | CĐKT, KQKD, Lưu chuyển tiền tệ |
| ACC-14 | Bảng cân đối phát sinh | Báo cáo | Số dư + phát sinh tất cả TK |

---

## 3. CHI TIẾT TỪNG CHỨC NĂNG

### ACC-01: Quản lý loại tài khoản

**Mô tả:** Định nghĩa các nhóm tài khoản theo chuẩn kế toán. Theo TT 200/2014 và TT 99/2025, có 10 loại tài khoản (Loại 1–9 và Loại 0).

**Danh mục loại tài khoản chuẩn:**

| Mã loại | Tên loại | Phạm vi TK | Tính chất số dư |
|---|---|---|---|
| 1 | Tài sản ngắn hạn | 1xx | Nợ (Debit) |
| 2 | Tài sản dài hạn | 2xx | Nợ (Debit) |
| 3 | Nợ phải trả | 3xx | Có (Credit) |
| 4 | Vốn chủ sở hữu | 4xx | Có (Credit) |
| 5 | Doanh thu | 5xx | Có (Credit) |
| 6 | Chi phí SX kinh doanh | 6xx | Nợ (Debit) |
| 7 | Thu nhập khác | 7xx | Có (Credit) |
| 8 | Chi phí khác | 8xx | Nợ (Debit) |
| 9 | Xác định KQKD | 9xx | Hai chiều |
| 0 | Ngoài bảng CĐKT | 0xx | Theo dõi |

**Quy tắc:**
- Loại tài khoản là danh mục hệ thống, không xóa được
- Tính chất số dư (Nợ/Có) xác định cách tính số dư cuối kỳ
- Có thể thêm loại tài khoản tùy chỉnh nếu TT mới phát sinh yêu cầu

---

### ACC-02: Quản lý hệ thống tài khoản

**Mô tả:** Cây tài khoản kế toán đầy đủ theo TT 200/2014 / TT 99/2025. Hỗ trợ phân cấp nhiều cấp (TK tổng hợp → TK chi tiết).

**Chức năng:**
- Xem cây tài khoản phân cấp (expand/collapse)
- Tìm kiếm theo số TK hoặc tên
- Thêm TK chi tiết (con của TK đã có)
- Sửa tên, mô tả, cấu hình ngoại tệ
- Ẩn/hiện TK (`is_active`)
- Xem số dư hiện tại của TK

**Quy tắc:**
- TK đã có phát sinh → không xóa, chỉ ẩn
- Chỉ TK chi tiết (`is_detail_account = 1`) được hạch toán
- Mã TK không được trùng trong toàn hệ thống
- TK tổng hợp chỉ dùng để nhóm, không hạch toán trực tiếp
- Khi thêm TK con: số TK phải bắt đầu bằng số TK cha (VD: con của 131 phải là 1311, 1312...)

---

### ACC-03: Quản lý loại nghiệp vụ

**Mô tả:** Định nghĩa các loại nghiệp vụ kế toán. Mỗi loại nghiệp vụ sẽ được mapping với bộ tài khoản Nợ/Có phù hợp.

**Chức năng:**
- Xem danh sách loại nghiệp vụ
- Thêm loại nghiệp vụ tùy chỉnh
- Sửa tên/mô tả (không sửa mã nếu đã có phát sinh)
- Kích hoạt/vô hiệu hóa

---

### ACC-04: Mapping nghiệp vụ → Tài khoản

**Mô tả:** Với mỗi loại nghiệp vụ, cấu hình danh sách tài khoản được phép dùng cho bên Nợ và bên Có. Khi hạch toán, người dùng chọn trong danh sách đó.

**Chức năng:**
- Xem mapping theo loại nghiệp vụ
- Thêm/xóa tài khoản vào danh sách Nợ hoặc Có
- Đặt tài khoản mặc định (tự động điền khi tạo chứng từ)
- Validate: mỗi bên phải có ít nhất 1 tài khoản

---

### ACC-05: Kỳ kế toán

**Mô tả:** Quản lý các kỳ kế toán (tháng) trong năm tài chính. Kỳ kế toán kiểm soát việc nhập liệu và tính toán phát sinh.

**Trạng thái kỳ:**

| Trạng thái | Ý nghĩa | Nhập chứng từ | Có thể chuyển về |
|---|---|---|---|
| `open` | Đang hoạt động | Có | — |
| `closed` | Đã đóng | Không (chỉ xem) | `open` (kế toán trưởng) |
| `locked` | Khóa vĩnh viễn | Không | **Không bao giờ** |

**Quy tắc:**
- Kỳ `closed` **có thể mở lại** (`closed → open`) kể cả khi kỳ sau đã có phát sinh — thiết kế on-the-fly xử lý tự nhiên, không cần cascade recalculate
- Kỳ `locked` là **trạng thái vĩnh viễn** — không thể mở lại dù ai
- Thứ tự cho phép: `open → closed → locked` (tiến một chiều)
- Đóng kỳ thủ công bởi kế toán trưởng; Khóa kỳ thủ công bởi Admin
- Khi toàn bộ 12 kỳ của năm N đều `locked` → hệ thống tự tạo `acc_opening_balances` năm N+1
- Kỳ mặc định khi nhập chứng từ = kỳ hiện tại (open)

**Checklist trước khi đóng kỳ:**
- [ ] Không còn chứng từ nháp trong kỳ
- [ ] Tổng Nợ = Tổng Có toàn kỳ

**Checklist trước khi khóa kỳ:**
- [ ] Kỳ đang ở trạng thái `closed`
- [ ] Đã hoàn thành kiểm toán / nộp thuế cho kỳ này (xác nhận thủ công)

---

### ACC-06: Số dư đầu năm

**Mô tả:** Khai báo số dư ban đầu cho từng tài khoản khi bắt đầu sử dụng phần mềm, và tự động lưu số dư đầu năm mới khi khóa sổ năm trước.

**Nguồn gốc bản ghi:**

| source | Mô tả | Ai tạo | Có thể sửa |
|---|---|---|---|
| `manual` | Nhập tay năm đầu dùng PM hoặc chi nhánh mới | Kế toán | Có (chỉ khi năm chưa có phát sinh đáng kể) |
| `system` | Tự sinh khi lock toàn bộ năm trước | Hệ thống | Không (chỉ đọc) |

**Quy tắc:**
- Mỗi tài khoản có tối đa **1 bản ghi mỗi năm** — UNIQUE (fiscal_year, account_number, branch_id, partner_id)
- Năm đầu: nhập tay, tổng Nợ ≈ tổng Có (cảnh báo nếu không cân bằng)
- Năm sau: tự tạo khi lock năm trước — giá trị = số dư cuối năm trước thực tế
- Nếu năm N chưa bị lock → chưa có ob(N+1) → hệ thống tự tính cross-year (vẫn đúng)
- TK 5xx, 6xx, 7xx, 8xx không có số dư đầu năm (TK kết quả)
- Có thể nhập theo đối tượng (partner) cho TK 131, 331

---

### ACC-07 & ACC-08: Chứng từ kế toán & Bút toán

**Mô tả:** Chứng từ (`acc_vouchers`) là đầu mục của một nghiệp vụ. Mỗi chứng từ có nhiều dòng bút toán (`acc_transactions`) Nợ/Có.

**Các loại chứng từ:**

| document_type | Tên | Nguồn |
|---|---|---|
| `PT` | Phiếu thu | Quỹ / Bán hàng |
| `PC` | Phiếu chi | Quỹ / Mua hàng |
| `PNK` | Phiếu nhập kho | Kho / Mua hàng |
| `PXK` | Phiếu xuất kho | Kho / Bán hàng |
| `HDBT` | Hóa đơn bán hàng | Bán hàng |
| `HDMH` | Hóa đơn mua hàng | Mua hàng |
| `BT` | Bút toán điều chỉnh | Kế toán (thủ công) |
| `KC` | Kết chuyển | Kế toán (đóng kỳ) |

**Trạng thái chứng từ:**

| status | Tên | Mô tả |
|---|---|---|
| 1 | Nháp | Có thể sửa, chưa ảnh hưởng sổ cái |
| 2 | Đã ghi sổ | Đã ảnh hưởng sổ cái, không sửa trực tiếp |
| 3 | Đã hủy | Đã tạo bút toán đảo, không còn hiệu lực |

**Quy tắc:**
- Chứng từ Nháp → chưa cập nhật `acc_ledger`
- Khi "Ghi sổ": kiểm tra tổng Nợ = tổng Có, sau đó cập nhật `acc_ledger` của kỳ tương ứng
- Khi "Hủy": tạo chứng từ đảo mới (hoán vị Nợ/Có), không xóa chứng từ gốc
- Không được sửa chứng từ đã ghi sổ → phải hủy rồi tạo mới
- Không thể tạo chứng từ trong kỳ `locked`; kỳ `closed` cần xác nhận hoặc mở lại kỳ trước

---

### ACC-09: Bút toán tự động

**Mô tả:** Khi các module khác confirm nghiệp vụ, hệ thống tự động:
1. Tra bảng `acc_transaction_type_accounts` lấy tài khoản Nợ/Có mặc định
2. Tạo `acc_vouchers` (status = 2, tức ghi sổ ngay)
3. Tạo các `acc_transactions` tương ứng
4. Cập nhật `acc_ledger` cho kỳ hiện tại

**Tất cả trong cùng một DB transaction với nghiệp vụ nguồn.**

---

### ACC-10: Bút toán thủ công

**Mô tả:** Kế toán viên tạo bút toán trực tiếp cho các nghiệp vụ không có module tương ứng.

**Chức năng:**
- Chọn loại nghiệp vụ = `MANUAL_ENTRY`
- Tự chọn tài khoản Nợ/Có (không bị giới hạn bởi mapping)
- Nhập số tiền, mô tả, ngày chứng từ, kỳ
- Phải chọn kỳ không bị `locked`
- Lưu nháp trước, sau đó ghi sổ khi đã kiểm tra

---

### ACC-11: Sổ cái

**Mô tả:** Xem phát sinh và số dư của từng tài khoản theo kỳ.

**Cách tính số dư (on-the-fly):**
```
1. Tìm bản ghi acc_opening_balances gần nhất (MAX fiscal_year ≤ năm target)
   → Y_base, ob_net = debit_amount - credit_amount

2. Số dư đầu kỳ T (năm Y, tháng MM):
   = ob_net
   + SUM(period_debit - period_credit) FROM acc_ledger
     WHERE account = X AND branch = B
       AND fiscal_year >= Y_base
       AND (fiscal_year < Y OR (fiscal_year = Y AND fiscal_period < MM))

3. Số dư cuối kỳ T:
   = Số dư đầu kỳ T + period_debit(T) - period_credit(T)
```

**Lấy kết toán tổng hợp theo khoảng thời gian:**
- Theo tháng: Opening(tháng) + phát sinh tháng = Closing(tháng)
- Theo quý: Opening(tháng đầu quý) + phát sinh 3 tháng = Closing quý
- Theo năm: Opening(tháng 1) + phát sinh 12 tháng = Closing năm

**Bộ lọc:**
- Tài khoản (có thể chọn TK tổng hợp để xem tất cả con)
- Kỳ từ – đến (theo tháng)
- Chi nhánh
- Đối tượng (partner) — cho TK 131, 331...

**Xuất file:** Excel (.xlsx), PDF

---

### ACC-12: Kết chuyển & Khóa sổ cuối năm

**Mô tả:** Cuối năm tài chính, thực hiện kết chuyển lãi/lỗ, sau đó đóng và khóa sổ năm.

**Luồng:**
```
[1] Đảm bảo không còn chứng từ nháp trong năm
          │
          ▼
[2] Tính KQKD: 911 = Tổng DT (5xx, 7xx) - Tổng CP (6xx, 8xx)
          │
          ▼
[3] Tạo bút toán kết chuyển (document_type = KC, kỳ = tháng 12):
    Nợ 511, 515, 711... / Có 911       (kết chuyển DT và thu nhập khác)
    Nợ 911 / Có 632, 641, 642, 811...  (kết chuyển chi phí)
    Nợ/Có 911 / Có/Nợ 4211            (kết chuyển lợi nhuận/lỗ)
          │
          ▼
[4] Ghi sổ bút toán KC → cập nhật acc_ledger tháng 12
          │
          ▼
[5] Đóng kỳ: acc_periods.status = 'closed' cho 12 tháng
    (thủ công, kế toán trưởng thực hiện từng kỳ)
          │
          ▼
[6] Khóa kỳ: acc_periods.status = 'locked' cho từng kỳ
    (thủ công, Admin thực hiện sau kiểm toán/nộp thuế)
          │
          ▼
[7] Khi kỳ tháng 12 là kỳ cuối cùng bị lock:
    → acc_fiscal_years.status = 'locked'
    → Hệ thống TỰ ĐỘNG tạo acc_opening_balances năm N+1 (source='system')
      cho tất cả tài khoản: value = số dư cuối năm N
```

---

### ACC-13 & ACC-14: Báo cáo tài chính

| Báo cáo | Nội dung | Số TK liên quan |
|---|---|---|
| Bảng cân đối kế toán | Tài sản = Nợ + Vốn CSH | TK 1xx, 2xx, 3xx, 4xx |
| Kết quả kinh doanh | DT - CP = KQKD | TK 5xx, 6xx, 7xx, 8xx |
| Lưu chuyển tiền tệ | Dòng tiền vào/ra | TK 111, 112 |
| Bảng CĐPS | Số dư + phát sinh tất cả TK | Toàn bộ |
| Sổ cái chi tiết | Phát sinh từng TK | Theo chọn lựa |

---

## 4. QUY TRÌNH NGHIỆP VỤ

### 4.1 Quy trình khởi động hệ thống (lần đầu dùng PM)

```
[1] Cấu hình loại tài khoản
          │
          ▼
[2] Nhập hệ thống tài khoản (hoặc import chuẩn TT 200/99)
          │
          ▼
[3] Cấu hình loại nghiệp vụ
          │
          ▼
[4] Cấu hình mapping nghiệp vụ ↔ Tài khoản
          │
          ▼
[5] Tạo kỳ kế toán (tháng) cho năm đầu tiên
          │
          ▼
[6] Nhập số dư đầu năm (source='manual') cho năm đầu dùng PM
          │
          ▼
[7] Bắt đầu ghi chép nghiệp vụ
```

### 4.2 Quy trình ghi nhận nghiệp vụ tự động

```
Module khác (Sales/Purchase/Fund) confirm nghiệp vụ
          │
          ▼
Service tìm transaction_type_code tương ứng
          │
          ▼
Tra acc_transaction_type_accounts → lấy TK Nợ/Có mặc định
          │
          ▼
BEGIN TRANSACTION (DB)
  ├── Tạo acc_vouchers (status = 'posted', document_type = loại tương ứng)
  ├── Tạo acc_transactions (dòng Nợ + dòng Có)
  ├── Validate: SUM(debit) = SUM(credit)
  ├── Cập nhật acc_ledger (kỳ = tháng của document_date):
  │     ├── Tăng period_debit / period_credit
  │     └── (Không cập nhật opening/closing — tính on-the-fly khi cần)
  └── Ghi audit_log
COMMIT
```

### 4.3 Quy trình hủy chứng từ

```
Người dùng chọn "Hủy" chứng từ đã ghi sổ
          │
          ▼
BEGIN TRANSACTION (DB)
  ├── Tạo acc_vouchers mới (type = 'BT', description = 'Đảo bút toán ...')
  ├── Tạo acc_transactions đảo (hoán vị debit↔credit của chứng từ gốc)
  ├── Cập nhật acc_ledger (trừ lại phát sinh của chứng từ gốc) — kỳ T
  ├── Cập nhật chứng từ gốc: status = 'cancelled'
  └── Ghi audit_log
COMMIT
```

### 4.4 Quy trình thêm/sửa/xóa bút toán và tính lại kỳ

```
Thêm / Sửa / Xóa acc_transactions thuộc kỳ T
          │
          ▼
BEGIN TRANSACTION
  ├── Thực hiện thay đổi trên acc_transactions
  ├── [Tính lại] acc_ledger kỳ T:
  │     period_debit  = SUM(debit)  của tất cả transactions đã post trong kỳ T
  │     period_credit = SUM(credit) của tất cả transactions đã post trong kỳ T
  └── XONG — Không propagate sang kỳ T+1, T+2...
              Các kỳ sau tự tính đúng qua công thức on-the-fly
COMMIT
```

### 4.5 Quy trình đóng kỳ

```
Kế toán trưởng chọn "Đóng kỳ" tháng T
          │
          ▼
Validate: Còn chứng từ nháp trong kỳ? → Cảnh báo / Chặn
          │
          ▼
Validate: Tổng Nợ = Tổng Có trong kỳ?
          │
          ▼
BEGIN TRANSACTION
  acc_periods.status   = 'closed'
  acc_periods.closed_by = user_id
  acc_periods.closed_at = NOW()
COMMIT

Lưu ý: Kỳ có thể mở lại (closed → open) kể cả khi kỳ sau đã có phát sinh
```

### 4.6 Quy trình khóa kỳ

```
Admin chọn "Khóa kỳ" tháng T (phải ở trạng thái closed)
          │
          ▼
Xác nhận: "Kỳ này sẽ bị khóa vĩnh viễn. Không thể mở lại. Tiếp tục?"
          │
          ▼
BEGIN TRANSACTION
  acc_periods.status    = 'locked'
  acc_periods.locked_by = user_id
  acc_periods.locked_at = NOW()
COMMIT
          │
          ▼
Nếu đây là kỳ tháng 12 VÀ tất cả 12 kỳ của năm N đều locked:
  → acc_fiscal_years.status = 'locked'
  → TẠO acc_opening_balances năm N+1 (source='system')
    cho từng tài khoản: value = Closing(TK, N, 12)
```

---

## 5. RÀNG BUỘC TOÀN CỤC

| # | Ràng buộc | Cấp | Hành động vi phạm |
|---|---|---|---|
| C1 | Tổng Nợ = Tổng Có trong một chứng từ | DB transaction | Rollback, báo lỗi |
| C2 | Chứng từ đã ghi sổ không sửa/xóa trực tiếp | Application | Từ chối, hướng dẫn hủy |
| C3 | Không thể tạo chứng từ trong kỳ `locked` | Application | Từ chối |
| C4 | Chỉ TK chi tiết mới được hạch toán | Application | Từ chối, hiển thị cảnh báo |
| C5 | TK đã có phát sinh không được xóa | Application | Từ chối, cho phép ẩn |
| C6 | ob(source='system') không được sửa/xóa trực tiếp | Application | Từ chối |
| C7 | Khi thay đổi bút toán kỳ T → chỉ tính lại acc_ledger kỳ T | Application | Bắt buộc |
| C8 | Mỗi bên Nợ/Có trong mapping phải có ít nhất 1 TK | Application | Từ chối lưu |
| C9 | Số dư đầu năm tổng thể: Tổng Nợ ≈ Tổng Có | Application | Cảnh báo khi đóng nhập |
| C10 | Mã tài khoản không trùng | DB UNIQUE | Từ chối |
| C11 | Bút toán tự động và nghiệp vụ nguồn cùng DB transaction | Application | Rollback cả hai nếu lỗi |
| C12 | Kỳ `locked` không thể mở lại | Application | Từ chối vĩnh viễn |

---

## 6. PHÂN TÍCH QUYỀN (PERMISSION)

### 6.1 Cấu trúc quyền

Theo format: `acc.{resource}.{action}`

### 6.2 Danh sách quyền chi tiết

| Permission Code | Tên quyền | Mô tả |
|---|---|---|
| `acc.account_type.view` | Xem loại tài khoản | Xem danh sách loại TK |
| `acc.account_type.edit` | Sửa loại tài khoản | Sửa mô tả loại TK |
| `acc.account.view` | Xem hệ thống TK | Xem cây tài khoản |
| `acc.account.create` | Thêm tài khoản | Thêm TK chi tiết mới |
| `acc.account.edit` | Sửa tài khoản | Sửa tên, mô tả TK |
| `acc.account.deactivate` | Ẩn tài khoản | Đặt is_active = 0 |
| `acc.transaction_type.view` | Xem loại nghiệp vụ | — |
| `acc.transaction_type.create` | Thêm loại NV | — |
| `acc.transaction_type.edit` | Sửa loại NV | — |
| `acc.transaction_type.deactivate` | Vô hiệu loại NV | — |
| `acc.mapping.view` | Xem mapping NV→TK | — |
| `acc.mapping.edit` | Sửa mapping NV→TK | Thêm/xóa TK trong mapping |
| `acc.period.view` | Xem kỳ kế toán | — |
| `acc.period.create` | Tạo kỳ mới | — |
| `acc.period.close` | Đóng kỳ | Chỉ kế toán trưởng |
| `acc.period.reopen` | Mở lại kỳ đã đóng | Chỉ kế toán trưởng / Admin |
| `acc.period.lock` | Khóa kỳ vĩnh viễn | Chỉ Admin — sau kiểm toán |
| `acc.opening_balance.view` | Xem số dư đầu năm | — |
| `acc.opening_balance.edit` | Nhập/sửa số dư đầu năm | Chỉ cho source='manual' |
| `acc.voucher.view` | Xem chứng từ | — |
| `acc.voucher.create` | Tạo chứng từ | Bút toán thủ công |
| `acc.voucher.edit` | Sửa chứng từ nháp | Chỉ khi status = draft |
| `acc.voucher.post` | Ghi sổ chứng từ | — |
| `acc.voucher.cancel` | Hủy chứng từ | Tạo bút toán đảo |
| `acc.ledger.view` | Xem sổ cái | — |
| `acc.ledger.export` | Xuất sổ cái | Excel / PDF |
| `acc.period_closing.execute` | Thực hiện kết chuyển | Cuối kỳ |
| `acc.report.financial` | Xem báo cáo TC | CĐKT, KQKD, LCTT |
| `acc.report.trial_balance` | Xem bảng CĐPS | — |

### 6.3 Ma trận quyền theo vai trò

| Quyền | ADMIN | MANAGER | ACCOUNTANT | WAREHOUSE | SALES | PURCHASE | VIEWER |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| account_type.view | ✓ | ✓ | ✓ | — | — | — | — |
| account_type.edit | ✓ | — | — | — | — | — | — |
| account.view | ✓ | ✓ | ✓ | — | — | — | — |
| account.create | ✓ | — | ✓ | — | — | — | — |
| account.edit | ✓ | — | ✓ | — | — | — | — |
| account.deactivate | ✓ | — | — | — | — | — | — |
| transaction_type.view | ✓ | ✓ | ✓ | — | — | — | — |
| transaction_type.create/edit | ✓ | — | — | — | — | — | — |
| mapping.view | ✓ | ✓ | ✓ | — | — | — | — |
| mapping.edit | ✓ | — | ✓ | — | — | — | — |
| period.view | ✓ | ✓ | ✓ | — | — | — | — |
| period.create | ✓ | — | ✓ | — | — | — | — |
| period.close | ✓ | — | ✓ | — | — | — | — |
| period.reopen | ✓ | — | ✓ | — | — | — | — |
| period.lock | ✓ | — | — | — | — | — | — |
| opening_balance.view | ✓ | ✓ | ✓ | — | — | — | — |
| opening_balance.edit | ✓ | — | ✓ | — | — | — | — |
| voucher.view | ✓ | ✓ | ✓ | — | — | — | ✓ |
| voucher.create | ✓ | — | ✓ | — | — | — | — |
| voucher.edit | ✓ | — | ✓ | — | — | — | — |
| voucher.post | ✓ | — | ✓ | — | — | — | — |
| voucher.cancel | ✓ | — | ✓ | — | — | — | — |
| ledger.view | ✓ | ✓ | ✓ | — | — | — | ✓ |
| ledger.export | ✓ | ✓ | ✓ | — | — | — | — |
| period_closing.execute | ✓ | — | ✓ | — | — | — | — |
| report.financial | ✓ | ✓ | ✓ | — | — | — | ✓ |
| report.trial_balance | ✓ | ✓ | ✓ | — | — | — | ✓ |

### 6.4 Audit Log theo chức năng

| Sự kiện | action | resource_type |
|---|---|---|
| Thêm tài khoản | `create` | `acc_account` |
| Sửa tài khoản | `update` | `acc_account` |
| Ẩn tài khoản | `deactivate` | `acc_account` |
| Thêm/sửa mapping | `update` | `acc_transaction_type_mapping` |
| Tạo chứng từ | `create` | `acc_voucher` |
| Ghi sổ chứng từ | `post` | `acc_voucher` |
| Hủy chứng từ | `cancel` | `acc_voucher` |
| Nhập số dư đầu năm | `create` | `acc_opening_balance` |
| Đóng kỳ | `close` | `acc_period` |
| Mở lại kỳ | `reopen` | `acc_period` |
| Khóa kỳ | `lock` | `acc_period` |
| Kết chuyển cuối kỳ | `period_closing` | `acc_voucher` |
| Tạo ob năm mới (system) | `auto_create` | `acc_opening_balance` |

---

*Module Kế toán — Đặc tả chức năng v1.3 — 19/04/2026*
