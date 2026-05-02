# ĐẶC TẢ PHẦN MỀM - TS PORTAL
**Tên hệ thống:** TS Portal — Phần mềm Quản lý Doanh nghiệp  
**Phiên bản tài liệu:** v3.0  
**Ngày:** 18/04/2026  
**Tham khảo DB:** database_report_v3.md (61 bảng, MySQL/MariaDB)

> **Thay đổi từ v2:** Bổ sung Module 12 — API & Tích hợp (OAuth2 server, REST API công khai, webhook outbound, delta sync). Cập nhật Module Kho với các trường API (`reserved`, `actual_reserved`, `min_quantity`, `max_quantity`, `price_books`). Cập nhật kiến trúc kỹ thuật, lộ trình phát triển, ma trận phân quyền và danh sách bảng (53 → 61 bảng).

---

## MỤC LỤC

1. [Tổng quan hệ thống](#1-tổng-quan-hệ-thống)
2. [Người dùng & Vai trò](#2-người-dùng--vai-trò)
3. [Module Kế toán](#3-module-kế-toán)
4. [Module Kho hàng](#4-module-kho-hàng)
5. [Module Bán hàng](#5-module-bán-hàng)
6. [Module Mua hàng](#6-module-mua-hàng)
7. [Module Quỹ](#7-module-quỹ)
8. [Module Người dùng & Phân quyền](#8-module-người-dùng--phân-quyền)
9. [Module Nhật ký hệ thống](#9-module-nhật-ký-hệ-thống)
10. [Danh mục dùng chung](#10-danh-mục-dùng-chung)
11. [Báo cáo & Thống kê](#11-báo-cáo--thống-kê)
12. [Module API & Tích hợp](#12-module-api--tích-hợp)
13. [Yêu cầu phi chức năng](#13-yêu-cầu-phi-chức-năng)
14. [Kiến trúc kỹ thuật](#14-kiến-trúc-kỹ-thuật)
15. [Lộ trình phát triển](#15-lộ-trình-phát-triển)

---

## 1. TỔNG QUAN HỆ THỐNG

### 1.1 Mục tiêu

TS Portal là phần mềm quản lý doanh nghiệp tích hợp (ERP), được thiết kế dành cho doanh nghiệp vừa và nhỏ tại Việt Nam. Hệ thống số hóa toàn bộ quy trình: mua hàng → lưu kho → bán hàng → thu chi → kế toán, giúp ban lãnh đạo theo dõi hoạt động kinh doanh theo thời gian thực trên một nền tảng thống nhất.

Từ v3.0, hệ thống bổ sung **lớp API công khai** cho phép ứng dụng bên thứ ba (website bán hàng, app mobile, hệ thống POS) tích hợp dữ liệu sản phẩm, tồn kho, chi nhánh và bảng giá theo thời gian thực qua REST API và webhook outbound.

### 1.2 Phạm vi

| Trong phạm vi | Ngoài phạm vi |
|---------------|---------------|
| Kế toán tổng hợp, sổ cái | Kế toán quản trị nâng cao |
| Quản lý kho, nhập/xuất | Quản lý sản xuất phức tạp (MRP) |
| Bán hàng, công nợ khách hàng | Thương mại điện tử (trực tiếp) |
| Mua hàng, công nợ nhà cung cấp | Quản lý chuỗi cung ứng |
| Thu chi tiền mặt, ngân hàng | Ngân hàng điện tử đầy đủ |
| Phân quyền theo vai trò & chi nhánh | SSO / LDAP |
| Audit log toàn diện | SIEM / Security monitoring |
| **API tích hợp bên thứ ba** | Marketplace tập trung |
| **Webhook outbound tự động** | EDI / AS2 |

### 1.3 Kiến trúc đa chi nhánh

Hệ thống hỗ trợ **nhiều chi nhánh** (multi-branch) trong cùng một tài khoản:
- Mỗi người dùng thuộc một hoặc nhiều chi nhánh
- Dữ liệu giao dịch gắn với `branch_id`, tự động lọc theo quyền
- Báo cáo có thể xem từng chi nhánh hoặc tổng hợp toàn công ty
- API client (ứng dụng bên thứ ba) xác định tenant qua header `X-Tenant: {tenant_code}`

### 1.4 Luồng nghiệp vụ tổng thể

```
  NHÀ CUNG CẤP                           KHÁCH HÀNG
       │                                       │
       ▼                                       ▼
  [Đặt hàng mua]                        [Đặt hàng bán]
       │                                       │
       ▼                                       ▼
  [Mua hàng / Nhập kho] ──────────► [Bán hàng / Xuất kho]
       │                     KHO           │
       ▼                                   ▼
  [Công nợ NCC]                     [Công nợ KH]
       │                                   │
       ▼                                   ▼
  [Thanh toán NCC] ◄── QUỸ ──────► [Thu tiền KH]
                    (TM / NH)
                         │
                         ▼
                   [KẾ TOÁN]
                 (Bút toán tự động)
                         │
                         ▼
                   [BÁO CÁO TC]

                         │
                         ▼
              [API & TÍCH HỢP NGOÀI]
          (Website / App / POS bên thứ ba)
```

---

## 2. NGƯỜI DÙNG & VAI TRÒ

### 2.1 Danh sách vai trò

| Vai trò | Mô tả | Quyền mặc định |
|---------|-------|----------------|
| **SYSTEM_ADMIN** | Quản trị viên hệ thống | Toàn quyền |
| **BRANCH_MANAGER** | Quản lý chi nhánh | Xem & duyệt toàn bộ trong chi nhánh |
| **ACCOUNTANT** | Kế toán viên | Kế toán, quỹ, báo cáo TC |
| **WAREHOUSE_STAFF** | Thủ kho | Nhập/xuất kho, kiểm kê |
| **SALES_STAFF** | Nhân viên bán hàng | Đặt hàng, hóa đơn bán, thu tiền |
| **PURCHASE_STAFF** | Nhân viên mua hàng | Đặt hàng mua, hóa đơn mua, thanh toán NCC |
| **VIEWER** | Xem báo cáo | Chỉ đọc các báo cáo được phép |
| **API_CLIENT** | Ứng dụng bên thứ ba | Truy cập API công khai theo scope được cấp |

### 2.2 Ma trận quyền theo module

| Chức năng | ADMIN | MANAGER | ACCOUNTANT | WAREHOUSE | SALES | PURCHASE | VIEWER |
|-----------|:-----:|:-------:|:----------:|:---------:|:-----:|:--------:|:------:|
| Kế toán — Xem sổ cái | ✓ | ✓ | ✓ | — | — | — | ✓ |
| Kế toán — Nhập bút toán | ✓ | — | ✓ | — | — | — | — |
| Kho — Xem tồn kho | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Kho — Nhập/Xuất kho | ✓ | ✓ | — | ✓ | — | — | — |
| Bán hàng — Tạo hóa đơn | ✓ | ✓ | — | — | ✓ | — | — |
| Bán hàng — Duyệt hóa đơn | ✓ | ✓ | — | — | — | — | — |
| Mua hàng — Tạo PO | ✓ | ✓ | — | — | — | ✓ | — |
| Mua hàng — Duyệt PO | ✓ | ✓ | — | — | — | — | — |
| Quỹ — Thu/Chi | ✓ | ✓ | ✓ | — | — | — | — |
| Quản lý user | ✓ | — | — | — | — | — | — |
| Xem audit log | ✓ | ✓ | — | — | — | — | — |
| **API — Quản lý client** | ✓ | — | — | — | — | — | — |
| **API — Quản lý webhook** | ✓ | ✓ | — | — | — | — | — |
| **API — Xem delivery log** | ✓ | ✓ | — | — | — | — | — |

### 2.3 Phân quyền chi nhánh

- Người dùng có thể được gán vào **một hoặc nhiều chi nhánh**
- Khi đăng nhập, hệ thống tự động giới hạn dữ liệu theo chi nhánh được phép
- SYSTEM_ADMIN thấy dữ liệu **tất cả** chi nhánh
- Bảng liên quan: `users`, `roles`, `permissions`, `user_roles`, `role_permissions`

---

## 3. MODULE KẾ TOÁN

### 3.1 Mô tả tổng quan

Module kế toán là trung tâm tài chính của hệ thống. Mọi giao dịch (bán hàng, mua hàng, thu, chi) đều tự động sinh ra bút toán kế toán dựa trên bảng cấu hình `accounting_event_mappings`. Kế toán viên không cần nhập thủ công, chỉ cần kiểm tra và duyệt.

### 3.2 Chức năng chi tiết

#### 3.2.1 Hệ thống tài khoản (Chart of Accounts)

**Mô tả:** Danh mục tài khoản kế toán theo Thông tư 200/2014/TT-BTC (hoặc 133/2016).

**Chức năng:**
- Xem cây tài khoản phân cấp (tổng hợp → chi tiết)
- Thêm / sửa / ẩn tài khoản chi tiết (không xóa nếu đã phát sinh)
- Cấu hình: có theo dõi ngoại tệ không, là TK chi tiết hay tổng hợp

**Quy tắc nghiệp vụ:**
- Tài khoản đã có phát sinh → không được xóa, chỉ ẩn (`is_active = 0`)
- Chỉ tài khoản chi tiết (`is_detail_account = 1`) mới được dùng để hạch toán
- Mã tài khoản không được trùng

**Bảng DB:** `accounting_accounts`

---

#### 3.2.2 Cấu hình bút toán tự động

**Mô tả:** Mỗi loại nghiệp vụ (event) được ánh xạ sang một cặp tài khoản Nợ/Có. Khi phát sinh nghiệp vụ, hệ thống tự tạo `journal_vouchers` + `journal_entries` tương ứng.

**Bảng cấu hình mặc định:**

| Nghiệp vụ (event_code) | Diễn giải | Nợ | Có |
|------------------------|-----------|:--:|:--:|
| SALE_CASH | Bán hàng, thu tiền mặt | 111 | 511 |
| SALE_BANK | Bán hàng, thu qua ngân hàng | 112 | 511 |
| SALE_CREDIT | Bán hàng, ghi nợ khách hàng | 131 | 511 |
| SALE_COST_OF_GOODS | Xuất kho, ghi nhận giá vốn | 632 | 156 |
| SALE_RETURN | Khách hàng trả hàng | 511 | 131 |
| PURCHASE_CASH | Mua hàng, trả tiền mặt | 156 | 111 |
| PURCHASE_BANK | Mua hàng, chuyển khoản | 156 | 112 |
| PURCHASE_CREDIT | Mua hàng, ghi nợ NCC | 156 | 331 |
| PURCHASE_RETURN | Trả hàng cho NCC | 331 | 156 |
| CUSTOMER_PAYMENT | Thu tiền từ khách hàng | 111/112 | 131 |
| SUPPLIER_PAYMENT | Thanh toán cho NCC | 331 | 111/112 |

**Bảng DB:** `accounting_event_mappings`

---

#### 3.2.3 Chứng từ kế toán & Bút toán

**Mô tả:** Mỗi giao dịch sinh ra một `journal_voucher` (chứng từ) và nhiều `journal_entries` (dòng bút toán Nợ/Có).

**Luồng xử lý:**
```
Nghiệp vụ phát sinh
       │
       ▼
Hệ thống tra bảng accounting_event_mappings
       │
       ▼
Tạo journal_voucher (document_type, document_number, document_date...)
       │
       ▼
Tạo journal_entries (account_number, debit_amount, credit_amount...)
       │
       ▼
Cập nhật general_ledger (period_debit / period_credit)
```

**Màn hình:**
- Danh sách chứng từ kế toán (lọc theo ngày, loại, trạng thái)
- Chi tiết chứng từ: xem các dòng bút toán, trạng thái duyệt
- Nhập bút toán thủ công (cho kế toán viên)

**Quy tắc nghiệp vụ:**
- Chứng từ đã duyệt (`status = 2`) → không sửa/xóa, chỉ được hủy và tạo bút toán đảo
- Tổng tiền Nợ phải bằng tổng tiền Có trong cùng một chứng từ
- Số chứng từ (`document_number`) tự động theo chuỗi, không trùng trong chi nhánh

**Bảng DB:** `journal_vouchers`, `journal_entries`

---

#### 3.2.4 Sổ cái & Số dư đầu kỳ

**Mô tả:** Sổ cái tổng hợp phát sinh theo tài khoản, theo kỳ (tháng/năm).

**Chức năng:**
- Xem sổ cái theo tài khoản, kỳ, chi nhánh
- Khai báo số dư đầu kỳ (khi bắt đầu dùng phần mềm)
- Kết chuyển cuối kỳ: đóng kỳ, chuyển lãi/lỗ sang tài khoản lợi nhuận
- Xuất sổ cái ra file Excel/PDF

**Quy tắc nghiệp vụ:**
- Kỳ đã đóng → không cho phép nhập/sửa chứng từ thuộc kỳ đó
- Số dư đầu kỳ chỉ nhập được khi chưa có phát sinh

**Bảng DB:** `general_ledger`, `opening_balances`

---

#### 3.2.5 Báo cáo tài chính

| Báo cáo | Mô tả |
|---------|-------|
| Bảng cân đối kế toán | Tài sản / Nợ phải trả / Vốn CSH tại một thời điểm |
| Báo cáo kết quả kinh doanh | Doanh thu, chi phí, lợi nhuận theo kỳ |
| Báo cáo lưu chuyển tiền tệ | Dòng tiền từ hoạt động KD, đầu tư, tài chính |
| Sổ cái tài khoản | Phát sinh và số dư theo tài khoản |
| Bảng cân đối phát sinh | Số dư đầu kỳ, phát sinh, số dư cuối kỳ tất cả TK |

---

## 4. MODULE KHO HÀNG

### 4.1 Mô tả tổng quan

Quản lý toàn bộ vòng đời hàng hóa trong kho: từ danh mục sản phẩm, nhập kho, xuất kho, chuyển kho, kiểm kê đến tính giá vốn thời gian thực. Từ v3.0, dữ liệu kho được **phơi ra API công khai** để đồng bộ với website và hệ thống bán hàng bên ngoài.

### 4.2 Chức năng chi tiết

#### 4.2.1 Danh mục sản phẩm

**Mô tả:** Quản lý hàng hóa theo cấu trúc cây nhóm hàng, hỗ trợ biến thể (variants) và nhiều đơn vị tính.

**Chức năng:**
- **Nhóm hàng:** cây phân cấp nhiều cấp (VD: Điện tử → Điện thoại → iPhone)
- **Sản phẩm master:** mã, tên, tên đầy đủ (`full_name`), slug URL, nhóm, loại (hàng hóa / NVL / thành phẩm / dịch vụ)
- **Biến thể (Variants):** một sản phẩm có nhiều phiên bản theo thuộc tính (màu sắc, kích cỡ, phiên bản)
- **Đơn vị tính & quy đổi:** mỗi sản phẩm có một đơn vị chính và nhiều đơn vị phụ (hộp = 12 cái, thùng = 24 cái...)
- **Phân cấp đơn vị (master_product):** sản phẩm đơn vị nhỏ (`master_product_id = NULL`) có thể có sản phẩm đơn vị lớn tham chiếu lại
- **Bảng giá nội bộ:** giá bán lẻ, giá bán buôn, giá mua mặc định (lưu trong `price_lists`/`price_list_items`)
- **Bảng giá API:** giá đơn giản cho bên thứ ba (lưu trong `price_books`/`product_price_book_entries`)
- **Theo dõi serial / lô:** cấu hình per-sản phẩm
- **Liên kết tài khoản kế toán:** mỗi sản phẩm có TK hàng tồn kho (156), TK giá vốn (632), TK doanh thu (511)
- **Tồn kho tối thiểu / tối đa:** cảnh báo khi tồn dưới ngưỡng
- **Đồng bộ bên ngoài:** trường `sync_status` (`local` / `synced` / `removed`) và `deleted_at` phục vụ delta sync API

**Màn hình:**
- Danh sách sản phẩm (tìm kiếm, lọc theo nhóm, loại)
- Form tạo / chỉnh sửa sản phẩm (tab: Thông tin chung | Đơn vị | Giá | Kho | Kế toán | API)
- Xem biến thể của sản phẩm
- Xem lịch sử giá

**Quy tắc nghiệp vụ:**
- Mã sản phẩm không được trùng trong hệ thống
- Không xóa sản phẩm đã có phát sinh nhập/xuất kho
- Conversion rate phải > 0
- Giá bán ≥ 0, giá mua ≥ 0 (cảnh báo nếu giá bán < giá vốn)
- `slug` phải unique, tự động sinh từ tên nếu để trống

**Bảng DB:** `products`, `product_categories`, `product_variants`, `product_unit_conversions`, `units_of_measure`

---

#### 4.2.2 Quản lý kho

**Mô tả:** Mỗi chi nhánh có thể có nhiều kho. Tồn kho được theo dõi riêng theo từng kho.

**Chức năng:**
- Thêm / sửa kho, gắn với chi nhánh
- Xem tồn kho hiện tại theo kho, theo sản phẩm
- Tồn kho theo biến thể (nếu sản phẩm có variants)
- Cảnh báo tồn kho dưới mức tối thiểu

**Trường tồn kho mở rộng (v3):**

| Trường | Mô tả |
|--------|-------|
| `quantity_on_hand` | Số lượng thực tế trong kho |
| `reserved` | Đã giữ chỗ cho đơn hàng đã xác nhận |
| `actual_reserved` | Đã thực sự xuất theo đơn hàng |
| `min_quantity` | Ngưỡng tối thiểu — cảnh báo khi dưới |
| `max_quantity` | Ngưỡng tối đa — cảnh báo khi trên (nhập thừa) |

> **Lưu ý:** Các trường `reserved`, `actual_reserved`, `min_quantity`, `max_quantity` được phơi ra API tồn kho (`/api/v1/inventories`) để website/POS có thể hiển thị tình trạng hàng thực tế.

**Bảng DB:** `warehouses`, `warehouse_inventory`

---

#### 4.2.3 Phiếu nhập kho

**Mô tả:** Ghi nhận hàng hóa vào kho. Phiếu nhập kho có thể phát sinh từ mua hàng, sản xuất, trả hàng bán, hoặc nhập thủ công.

**Nguồn phát sinh:**

| Loại nhập (receipt_type) | Nguồn |
|--------------------------|-------|
| 1 — Mua hàng | Từ `purchase_invoices` |
| 2 — Trả hàng bán | Từ `sales_returns` |
| 3 — Chuyển kho đến | Từ `stock_transfers` |
| 4 — Điều chỉnh tăng | Nhập thủ công (kiểm kê) |
| 5 — Sản xuất | Từ lệnh sản xuất (mở rộng sau) |

**Luồng xử lý nhập kho từ mua hàng:**
```
Xác nhận purchase_invoice (status = 2)
          │
          ▼
Hệ thống tự tạo stock_receipt (receipt_type = 1)
          │
          ▼
Người dùng xác nhận phiếu nhập (status = 2)
          │
          ▼
Cập nhật warehouse_inventory (tăng quantity_on_hand)
Cập nhật average_cost_price (bình quân gia quyền)
          │
          ▼
Sinh journal_voucher (Nợ 156 / Có 331)
          │
          ▼
Kích hoạt webhook: inventory.update → gửi đến subscriber
```

**Màn hình:**
- Danh sách phiếu nhập kho (lọc theo ngày, kho, loại, trạng thái)
- Form tạo phiếu nhập: chọn kho, nhập từng dòng (sản phẩm, đơn vị, số lượng, giá)
- Chi tiết phiếu nhập đã tạo

**Quy tắc nghiệp vụ:**
- Phiếu đã xác nhận (`status = 2`) → không sửa, phải hủy và tạo mới
- Số lượng nhập > 0
- Nếu sản phẩm theo dõi serial: mỗi dòng nhập phải có `serial_number`
- Nếu theo dõi lô: phải có `lot_number` và `expiry_date`
- Giá nhập ảnh hưởng đến `average_cost_price` → cập nhật `warehouse_inventory`

**Bảng DB:** `stock_receipts`, `stock_receipt_lines`, `warehouse_inventory`

---

#### 4.2.4 Phiếu xuất kho

**Mô tả:** Ghi nhận hàng hóa ra khỏi kho. Phát sinh từ bán hàng, trả hàng mua, hoặc xuất thủ công.

**Nguồn phát sinh:**

| Loại xuất (issue_type) | Nguồn |
|------------------------|-------|
| 1 — Bán hàng | Từ `sales_invoices` |
| 2 — Trả hàng mua | Từ `purchase_returns` |
| 3 — Chuyển kho đi | Từ `stock_transfers` |
| 4 — Điều chỉnh giảm | Thủ công (kiểm kê) |
| 5 — Xuất hủy | Hàng hỏng, hết hạn |

**Quy tắc nghiệp vụ:**
- Không xuất quá số lượng tồn kho hiện tại (cảnh báo hoặc chặn tuỳ cấu hình)
- Giá vốn xuất kho = `average_cost_price` tại thời điểm xuất (bình quân gia quyền)
- Sau xuất: cập nhật `warehouse_inventory` (giảm `quantity_on_hand`)
- Sinh bút toán: Nợ 632 / Có 156

**Bảng DB:** `stock_issues`, `stock_issue_lines`, `warehouse_inventory`

---

#### 4.2.5 Phiếu chuyển kho

**Mô tả:** Điều chuyển hàng hóa giữa các kho trong cùng công ty/chi nhánh.

**Luồng:**
```
Tạo stock_transfer (from_warehouse → to_warehouse)
          │
          ▼
Thêm dòng sản phẩm cần chuyển
          │
          ▼
Xác nhận chuyển kho (status = 2)
          │
          ▼
Tự tạo stock_issue (kho xuất) + stock_receipt (kho nhập)
          │
          ▼
Cập nhật warehouse_inventory của cả 2 kho
```

**Bảng DB:** `stock_transfers`

---

#### 4.2.6 Bảng giá nội bộ

**Mô tả:** Nhiều bảng giá áp dụng cho các nhóm khách hàng hoặc kênh bán khác nhau, hỗ trợ ngày hiệu lực và số lượng tối thiểu.

**Chức năng:**
- Tạo bảng giá theo tên, áp dụng từ ngày đến ngày
- Thiết lập giá bán theo sản phẩm + đơn vị tính + số lượng tối thiểu
- Đặt bảng giá mặc định cho chi nhánh
- Khi tạo hóa đơn: tự động gợi ý giá từ bảng giá phù hợp

**Bảng DB:** `price_lists`, `price_list_items`

---

#### 4.2.7 Bảng giá API (Price Books)

**Mô tả:** Cấu trúc bảng giá đơn giản dành riêng cho API công khai. Khác với `price_lists` (phức tạp, có ngày hiệu lực và số lượng tối thiểu), `price_books` là danh sách giá phẳng dễ đồng bộ cho website/app bên ngoài.

**Chức năng:**
- Tạo price book (tên, mô tả, trạng thái active)
- Gán giá theo sản phẩm vào price book (`product_price_book_entries`)
- Phơi qua API: `GET /api/v1/price-books` và `GET /api/v1/price-books/{id}/entries`
- Hỗ trợ delta sync qua `modified_after`

**Bảng DB:** `price_books`, `product_price_book_entries`

---

#### 4.2.8 Kiểm kê kho

**Mô tả:** Đối chiếu tồn kho thực tế với số liệu trên hệ thống.

**Luồng:**
```
Chọn kho cần kiểm kê → Xuất danh sách tồn kho hiện tại
          │
          ▼
Nhân viên đếm thực tế, nhập số lượng thực tế
          │
          ▼
Hệ thống tính chênh lệch (thực tế - sổ sách)
          │
          ▼
Xác nhận điều chỉnh:
  - Thừa: tạo stock_receipt (issue_type = 4)
  - Thiếu: tạo stock_issue (issue_type = 4)
```

---

#### 4.2.9 Báo cáo kho

| Báo cáo | Mô tả |
|---------|-------|
| Tồn kho hiện tại | Số lượng + giá vốn theo kho / sản phẩm |
| Nhật ký nhập xuất | Tất cả giao dịch theo sản phẩm / kho / kỳ |
| Tồn kho dưới mức tối thiểu | Cảnh báo cần đặt thêm hàng |
| Giá vốn bình quân | Lịch sử thay đổi giá vốn |
| Hàng sắp hết hạn | Lô hàng có expiry_date gần |

---

## 5. MODULE BÁN HÀNG

### 5.1 Mô tả tổng quan

Quản lý toàn bộ quy trình bán hàng từ đơn đặt hàng → hóa đơn → xuất kho → thu tiền → công nợ. Tích hợp chặt với module Kho (xuất kho tự động) và Kế toán (bút toán tự động).

### 5.2 Quy trình bán hàng

```
[Đặt hàng] ──► [Hóa đơn bán] ──► [Xuất kho] ──► [Thu tiền]
(sales_orders)  (sales_invoices)  (stock_issues)   (customer_receipts)
                      │
                      ▼
              [Công nợ KH]
           (customer_receivables)
```

### 5.3 Chức năng chi tiết

#### 5.3.1 Đặt hàng bán (Sales Order)

**Mô tả:** Ghi nhận đơn hàng từ khách trước khi xuất hóa đơn chính thức.

**Chức năng:**
- Chọn khách hàng từ danh sách `partners`
- Chọn sản phẩm, số lượng, đơn vị, giá bán (tự gợi ý từ bảng giá)
- Nhập chiết khấu theo dòng hoặc theo tổng
- Nhập thuế VAT theo từng dòng (0%, 5%, 8%, 10%)
- Ghi thông tin giao hàng: địa chỉ, ngày dự kiến
- Theo dõi trạng thái: Mới → Xác nhận → Đang giao → Hoàn thành / Hủy
- Chuyển đơn hàng sang hóa đơn (một lần hoặc nhiều lần)

**Trạng thái:**

| Status | Trạng thái | Hành động cho phép |
|--------|-----------|-------------------|
| 1 | Mới | Sửa, xác nhận, hủy |
| 2 | Xác nhận | Tạo hóa đơn, hủy |
| 3 | Đang giao | Xem |
| 4 | Hoàn thành | Xem |
| 5 | Hủy | Không |

**Bảng DB:** `sales_orders`, `sales_order_lines`

---

#### 5.3.2 Hóa đơn bán hàng

**Mô tả:** Chứng từ bán hàng chính thức. Khi xác nhận: tự động xuất kho và sinh bút toán kế toán.

**Chức năng:**
- Tạo hóa đơn từ đơn hàng hoặc tạo trực tiếp
- Thông tin hóa đơn GTGT: số hóa đơn, ký hiệu, ngày
- Phương thức thanh toán: tiền mặt / chuyển khoản / ghi nợ
- Chiết khấu theo dòng và chiết khấu tổng hóa đơn
- Thuế VAT theo từng dòng hàng
- Theo dõi `amount_paid` và `amount_remaining`

**Luồng khi xác nhận hóa đơn:**
```
Xác nhận sales_invoice (status = 2)
          │
          ├──► Tạo stock_issue (xuất kho)
          │         └──► Cập nhật warehouse_inventory
          │
          ├──► Tạo journal_voucher:
          │         ├── Nợ 131/111/112 / Có 511 (doanh thu)
          │         └── Nợ 632 / Có 156 (giá vốn)
          │
          └──► Tạo customer_receivables (nếu ghi nợ)
```

**Trạng thái:**

| Status | Trạng thái |
|--------|-----------|
| 1 | Nháp |
| 2 | Đã xuất |
| 3 | Thanh toán một phần |
| 4 | Đã thanh toán đủ |
| 5 | Hủy |

**Quy tắc nghiệp vụ:**
- Hóa đơn đã xác nhận → không sửa số lượng / giá; chỉ được hủy
- Khi hủy: tạo phiếu nhập kho hoàn (nếu đã xuất kho), đảo bút toán
- Số hóa đơn (`document_number`) tự động, không trùng trong chi nhánh + năm
- Nếu có hóa đơn GTGT: `vat_invoice_number` phải nhập và hợp lệ

**Bảng DB:** `sales_invoices`, `sales_invoice_lines`

---

#### 5.3.3 Trả hàng bán

**Mô tả:** Xử lý khi khách hàng trả lại hàng đã mua.

**Chức năng:**
- Tham chiếu hóa đơn gốc
- Chọn phương thức xử lý: hoàn tiền / đổi hàng / trừ công nợ
- Tự động nhập kho số lượng trả lại
- Đảo bút toán kế toán tương ứng

**Bảng DB:** `sales_returns`

---

#### 5.3.4 Công nợ khách hàng

**Mô tả:** Theo dõi số tiền khách hàng còn nợ theo từng hóa đơn.

**Chức năng:**
- Xem sổ công nợ theo khách hàng
- Xem tuổi nợ (aging): 0–30 ngày / 31–60 ngày / 61–90 ngày / > 90 ngày
- Cảnh báo vượt hạn mức tín dụng (`credit_limit`)
- Cảnh báo công nợ quá hạn (`due_date < today`)
- Đối chiếu công nợ: xuất sao kê gửi khách hàng

**Bảng DB:** `customer_receivables`

---

#### 5.3.5 Thu tiền từ khách hàng

**Mô tả:** Ghi nhận khoản tiền khách hàng thanh toán, phân bổ vào các hóa đơn còn nợ.

**Chức năng:**
- Tạo phiếu thu, chọn phương thức (tiền mặt / ngân hàng / thẻ)
- Phân bổ số tiền vào từng hóa đơn (`customer_receipt_allocations`)
- Tự động cập nhật `amount_paid` và `amount_remaining` trên hóa đơn
- Sinh bút toán: Nợ 111/112 / Có 131

**Bảng DB:** `customer_receipts`, `customer_receipt_allocations`

---

#### 5.3.6 Báo cáo bán hàng

| Báo cáo | Mô tả |
|---------|-------|
| Doanh thu theo kỳ | Tổng doanh thu, chiết khấu, thuế, doanh thu thuần |
| Doanh thu theo sản phẩm | Sản phẩm bán chạy nhất |
| Doanh thu theo khách hàng | Khách hàng đóng góp doanh thu nhiều nhất |
| Doanh thu theo nhân viên | Hiệu quả bán hàng từng nhân viên |
| Sổ công nợ phải thu | Danh sách nợ theo khách hàng + tuổi nợ |
| Lịch sử đặt hàng | Trạng thái các đơn hàng |

---

## 6. MODULE MUA HÀNG

### 6.1 Mô tả tổng quan

Quản lý quy trình mua hàng từ lập đơn đặt hàng → nhận hàng → ghi nhận hóa đơn → thanh toán → công nợ nhà cung cấp.

### 6.2 Quy trình mua hàng

```
[Đặt hàng mua] ──► [Nhận hàng / Nhập kho] ──► [Hóa đơn mua] ──► [Thanh toán NCC]
(purchase_orders)    (stock_receipts)         (purchase_invoices)  (supplier_payments)
                                                      │
                                                      ▼
                                              [Công nợ NCC]
                                           (supplier_payables)
```

### 6.3 Chức năng chi tiết

#### 6.3.1 Đặt hàng mua (Purchase Order)

**Mô tả:** Lập đơn đặt hàng gửi nhà cung cấp.

**Chức năng:**
- Chọn nhà cung cấp, điều khoản thanh toán
- Danh sách sản phẩm cần mua: số lượng, đơn vị, giá đặt
- Ngày dự kiến nhận hàng
- Theo dõi trạng thái: Mới → Đã gửi NCC → NCC xác nhận → Hoàn thành / Hủy
- Theo dõi `quantity_received` (số lượng đã nhận) so với `quantity` (đặt)
- Chuyển PO sang hóa đơn mua khi nhận hàng

**Bảng DB:** `purchase_orders`, `purchase_order_lines`

---

#### 6.3.2 Hóa đơn mua hàng

**Mô tả:** Ghi nhận hóa đơn từ nhà cung cấp khi nhận hàng.

**Chức năng:**
- Tạo từ PO hoặc tạo trực tiếp
- Nhập thông tin hóa đơn NCC: số hóa đơn, ngày
- Tự động tạo phiếu nhập kho khi xác nhận
- Ghi nhận thuế VAT đầu vào
- Theo dõi `amount_paid` / `amount_remaining`

**Luồng khi xác nhận:**
```
Xác nhận purchase_invoice (status = 2)
          │
          ├──► Tạo stock_receipt (nhập kho)
          │         └──► Cập nhật warehouse_inventory + average_cost_price
          │
          ├──► Tạo journal_voucher:
          │         └── Nợ 156 / Có 331 (nếu ghi nợ NCC)
          │
          └──► Tạo supplier_payables
```

**Bảng DB:** `purchase_invoices`, `purchase_invoice_lines`

---

#### 6.3.3 Trả hàng mua

**Mô tả:** Gửi trả hàng lại cho nhà cung cấp (hàng lỗi, sai quy cách...).

**Chức năng:**
- Tham chiếu hóa đơn mua gốc
- Phương thức hoàn: hoàn tiền / trừ công nợ NCC
- Tự động xuất kho số lượng trả lại
- Đảo bút toán kế toán

**Bảng DB:** `purchase_returns`

---

#### 6.3.4 Công nợ nhà cung cấp

**Chức năng:**
- Sổ công nợ phải trả theo từng NCC
- Tuổi nợ phải trả (aging)
- Đối chiếu công nợ với sao kê NCC
- Cảnh báo đến hạn thanh toán

**Bảng DB:** `supplier_payables`

---

#### 6.3.5 Thanh toán nhà cung cấp

**Chức năng:**
- Tạo phiếu chi thanh toán NCC (tiền mặt / ngân hàng)
- Phân bổ vào các hóa đơn còn nợ
- Sinh bút toán: Nợ 331 / Có 111/112

**Bảng DB:** `supplier_payments`

---

#### 6.3.6 Báo cáo mua hàng

| Báo cáo | Mô tả |
|---------|-------|
| Chi phí mua hàng theo kỳ | Tổng mua, chiết khấu, thuế |
| Mua hàng theo nhà cung cấp | NCC cung cấp nhiều nhất |
| Mua hàng theo sản phẩm | Sản phẩm mua nhiều nhất |
| Sổ công nợ phải trả | Danh sách nợ NCC + tuổi nợ |
| Giá mua gần nhất | Giá mua cuối cùng của từng sản phẩm theo NCC |
| Tiến độ thực hiện PO | PO nào đã nhận đủ, chưa nhận |

---

## 7. MODULE QUỸ

### 7.1 Mô tả tổng quan

Quản lý dòng tiền vào/ra qua tiền mặt và ngân hàng. Tất cả thu chi đều sinh bút toán kế toán tự động.

### 7.2 Chức năng chi tiết

#### 7.2.1 Phiếu thu

**Mô tả:** Ghi nhận tiền vào (tiền mặt hoặc ngân hàng).

**Loại thu:**
- Thu từ khách hàng (liên kết `customer_receivables`)
- Thu khác (tiền thuê, lãi ngân hàng...)

**Chức năng:**
- Chọn loại quỹ: tiền mặt (TK 111) hoặc ngân hàng (TK 112)
- Chọn đối tượng và hóa đơn liên quan
- Sinh bút toán tự động (tra `accounting_event_mappings`)
- Cập nhật `amount_paid` trên hóa đơn bán hàng

**Bảng DB:** `cash_receipts`

---

#### 7.2.2 Phiếu chi

**Mô tả:** Ghi nhận tiền ra.

**Loại chi:**
- Thanh toán nhà cung cấp (liên kết `supplier_payables`)
- Chi phí khác (văn phòng phẩm, điện nước...)
- Tạm ứng nhân viên

**Bảng DB:** `cash_payments`

---

#### 7.2.3 Sổ quỹ & Số dư

**Chức năng:**
- Xem sổ tiền mặt / sổ ngân hàng theo ngày / kỳ
- Số dư cuối ngày theo từng quỹ / tài khoản ngân hàng
- Tổng hợp thu chi theo kỳ

**Bảng DB:** `fund_balances`

---

#### 7.2.4 Đối chiếu ngân hàng

**Mô tả:** So sánh sao kê ngân hàng với số liệu trên hệ thống.

**Luồng:**
```
Import sao kê ngân hàng (CSV / nhập tay)
          │
          ▼
Hệ thống khớp tự động với cash_receipts / cash_payments
          │
          ▼
Người dùng xử lý các khoản chưa khớp
          │
          ▼
Xác nhận đối chiếu (status = 2)
          └──► Ghi nhận difference (chênh lệch)
```

**Bảng DB:** `bank_reconciliations`, `bank_accounts`

---

#### 7.2.5 Báo cáo quỹ

| Báo cáo | Mô tả |
|---------|-------|
| Sổ tiền mặt | Thu, chi, tồn theo ngày |
| Sổ ngân hàng | Phát sinh và số dư từng tài khoản NH |
| Tổng hợp thu chi | Thu chi tất cả quỹ theo kỳ |
| Dự báo dòng tiền | Ước tính thu chi trong 30/60/90 ngày tới |

---

## 8. MODULE NGƯỜI DÙNG & PHÂN QUYỀN

### 8.1 Chức năng chi tiết

#### 8.1.1 Quản lý người dùng

**Chức năng:**
- Tạo / sửa / khóa tài khoản người dùng
- Đặt lại mật khẩu
- Gán người dùng vào chi nhánh mặc định
- Xem lịch sử đăng nhập cuối (`last_login_at`)
- Xem danh sách phiên đang hoạt động, thu hồi phiên (`user_sessions`)

**Quy tắc:**
- Mật khẩu lưu dạng bcrypt hash, không lưu plaintext
- Sau 5 lần nhập sai: khóa tài khoản tạm thời 30 phút
- Không được xóa tài khoản đã có phát sinh; chỉ khóa (`is_active = 0`)

**Bảng DB:** `users`, `user_sessions`

---

#### 8.1.2 Quản lý vai trò

**Chức năng:**
- Tạo / sửa vai trò tùy chỉnh
- Gán quyền vào vai trò (chọn từ danh sách `permissions`)
- Vai trò hệ thống (`is_system = 1`) không được xóa
- Xem danh sách người dùng thuộc vai trò

**Bảng DB:** `roles`, `role_permissions`

---

#### 8.1.3 Phân quyền

**Cấu trúc quyền:** `module.resource.action`

Ví dụ:
```
sales.sales_invoice.view
sales.sales_invoice.create
sales.sales_invoice.edit
sales.sales_invoice.delete
sales.sales_invoice.approve
inventory.stock_receipt.create
accounting.journal_voucher.post
api.client.manage
api.webhook.manage
api.webhook_log.view
```

**Phân quyền chi nhánh:**
- Gán vai trò cho người dùng tại chi nhánh cụ thể
- `branch_id = NULL` trong `user_roles` nghĩa là áp dụng tất cả chi nhánh

**Bảng DB:** `permissions`, `user_roles`, `role_permissions`

---

#### 8.1.4 Hồ sơ cá nhân

Người dùng tự quản lý:
- Đổi mật khẩu
- Cập nhật email, số điện thoại
- Chọn ngôn ngữ, múi giờ (nếu có)
- Xem lịch sử đăng nhập của bản thân

---

## 9. MODULE NHẬT KÝ HỆ THỐNG

### 9.1 Mô tả

Ghi lại toàn bộ hành động của người dùng trên hệ thống. Phục vụ kiểm toán nội bộ, truy vết sự cố, tuân thủ quy định.

### 9.2 Những gì được ghi lại

| Hành động | Ghi log |
|-----------|---------|
| Đăng nhập thành công / thất bại | ✓ |
| Tạo / sửa / xóa bất kỳ bản ghi | ✓ |
| Duyệt / hủy chứng từ | ✓ |
| Xuất file báo cáo | ✓ |
| Thay đổi phân quyền | ✓ |
| Thay đổi cấu hình hệ thống | ✓ |
| **Cấp / thu hồi API client** | ✓ |
| **Thêm / sửa webhook subscription** | ✓ |
| **Webhook delivery thất bại** | ✓ |

### 9.3 Cấu trúc log

**`audit_logs`** — Một bản ghi mỗi hành động:
- `user_id`, `username` — ai thực hiện
- `module`, `action` — làm gì
- `resource_type`, `resource_id`, `resource_code` — trên đối tượng nào
- `ip_address` — từ đâu
- `created_at` — khi nào

**`audit_field_changes`** — Chi tiết từng trường thay đổi:
- `field_name`, `old_value`, `new_value`
- Cho phép biết chính xác trường nào đã thay đổi từ giá trị gì sang giá trị gì

### 9.4 Màn hình tra cứu

- Lọc theo: người dùng, module, hành động, ngày, chi nhánh
- Xem chi tiết field changes của một bản ghi
- Xuất log ra CSV để kiểm toán

**Bảng DB:** `audit_logs`, `audit_field_changes`

---

## 10. DANH MỤC DÙNG CHUNG

### 10.1 Chi nhánh (`branches`)

- Quản lý thông tin các chi nhánh/cơ sở
- Mỗi chi nhánh có: mã, tên, địa chỉ, số điện thoại, MST riêng
- Đặt chi nhánh mặc định (`is_default`)
- **v3:** Thêm `sync_status`, `deleted_at` phục vụ API delta sync

### 10.2 Đối tác (`partners`)

Danh mục chung cho Khách hàng, Nhà cung cấp, Nhân viên:
- `partner_type = 1`: Khách hàng
- `partner_type = 2`: Nhà cung cấp
- `partner_type = 3`: Nhân viên
- `partner_type = 4`: Khác

**Thông tin lưu trữ:**
- Thông tin cơ bản: mã, tên, MST
- Địa chỉ phân cấp: tỉnh/thành, quận/huyện, phường/xã
- Liên hệ: điện thoại, mobile, email, người liên hệ
- Ngân hàng: số tài khoản, tên ngân hàng, chi nhánh NH
- Công nợ: hạn mức tín dụng, số ngày được nợ
- Số dư đầu kỳ (khi bắt đầu dùng phần mềm)

### 10.3 Ngân hàng & Tài khoản ngân hàng

- `banks`: danh mục ngân hàng (Vietcombank, Techcombank...)
- `bank_accounts`: tài khoản ngân hàng của công ty, gắn với chi nhánh

### 10.4 Điều khoản thanh toán (`payment_terms`)

- Mặc định: Thanh toán ngay / Net 15 / Net 30 / Net 60 / Net 90
- Dùng để tính `due_date` trên hóa đơn

### 10.5 Tiền tệ (`currencies`)

- Hỗ trợ đa tiền tệ: VND (mặc định), USD, EUR...
- Tỷ giá quy đổi về VND
- Hóa đơn có thể lập bằng ngoại tệ, sổ cái quy đổi VND

---

## 11. BÁO CÁO & THỐNG KÊ

### 11.1 Nhóm báo cáo tài chính

| Báo cáo | Mô tả | Dữ liệu từ |
|---------|-------|-----------|
| Bảng cân đối kế toán | Tài sản = Nợ phải trả + Vốn CSH | `general_ledger` |
| Kết quả kinh doanh | Doanh thu – Chi phí = Lợi nhuận | `general_ledger` |
| Lưu chuyển tiền tệ | Dòng tiền 3 hoạt động | `cash_receipts`, `cash_payments` |
| Bảng cân đối phát sinh | Số dư + phát sinh tất cả TK | `general_ledger` |
| Sổ cái chi tiết | Phát sinh từng TK kế toán | `journal_entries` |

### 11.2 Nhóm báo cáo bán hàng

| Báo cáo | Dữ liệu từ |
|---------|-----------|
| Doanh thu theo thời gian | `sales_invoices` |
| Doanh thu theo sản phẩm | `sales_invoice_lines` |
| Doanh thu theo khách hàng | `sales_invoices` + `partners` |
| Doanh thu theo nhân viên | `sales_invoices` + `users` |
| Công nợ phải thu | `customer_receivables` |
| Tuổi nợ phải thu | `customer_receivables` + `due_date` |

### 11.3 Nhóm báo cáo mua hàng

| Báo cáo | Dữ liệu từ |
|---------|-----------|
| Chi phí mua hàng | `purchase_invoices` |
| Mua hàng theo NCC | `purchase_invoices` + `partners` |
| Công nợ phải trả | `supplier_payables` |
| Tuổi nợ phải trả | `supplier_payables` + `due_date` |
| Giá mua gần nhất | `purchase_invoice_lines` |

### 11.4 Nhóm báo cáo kho

| Báo cáo | Dữ liệu từ |
|---------|-----------|
| Tồn kho hiện tại | `warehouse_inventory` |
| Nhật ký nhập xuất kho | `stock_receipts`, `stock_issues` |
| Tồn kho dưới mức tối thiểu | `warehouse_inventory` vs `products.minimum_stock_quantity` |
| Giá vốn bình quân | `warehouse_inventory.average_cost_price` |
| Hàng sắp hết hạn | `stock_receipt_lines.expiry_date` |

### 11.5 Nhóm báo cáo quỹ

| Báo cáo | Dữ liệu từ |
|---------|-----------|
| Sổ tiền mặt | `cash_receipts`, `cash_payments` (fund_type=1) |
| Sổ ngân hàng | `cash_receipts`, `cash_payments` (fund_type=2) |
| Số dư quỹ theo kỳ | `fund_balances` |

### 11.6 Báo cáo API & Tích hợp

| Báo cáo | Dữ liệu từ |
|---------|-----------|
| Webhook delivery log | `webhook_delivery_logs` |
| Tỷ lệ thành công webhook | `webhook_delivery_logs.status` |
| API client hoạt động | `api_tokens` + `api_clients` |
| Trạng thái đồng bộ | `sync_states` per entity_type |

### 11.7 Dashboard tổng hợp

Màn hình Dashboard hiển thị:
- **Ô thống kê nhanh:** Doanh thu hôm nay / tuần / tháng
- **Biểu đồ doanh thu:** theo ngày / tháng / quý (line chart)
- **Top sản phẩm bán chạy:** (bar chart)
- **Tồn kho cảnh báo:** sản phẩm dưới mức tối thiểu
- **Công nợ cảnh báo:** khách hàng quá hạn thanh toán
- **Số dư quỹ hiện tại:** tiền mặt + ngân hàng
- **Trạng thái webhook:** số delivery thành công / thất bại trong 24h

---

## 12. MODULE API & TÍCH HỢP

### 12.1 Mô tả tổng quan

Module API & Tích hợp cung cấp lớp giao tiếp chuẩn hóa cho phép các ứng dụng bên ngoài (website bán hàng, app mobile, hệ thống POS, phần mềm bên thứ ba) truy cập dữ liệu TS Portal an toàn và hiệu quả.

**Hai cơ chế tích hợp:**

| Cơ chế | Mô tả | Use case |
|--------|-------|---------|
| **REST API (pull)** | Ứng dụng ngoài gọi API để lấy dữ liệu | Website đồng bộ sản phẩm, tồn kho |
| **Webhook (push)** | TS Portal chủ động gửi event khi có thay đổi | Cập nhật realtime khi có đơn hàng, hết hàng |

---

### 12.2 Xác thực API (OAuth2)

#### 12.2.1 OAuth2 Client Credentials

Ứng dụng bên ngoài xác thực theo chuẩn OAuth2 `client_credentials`:

```
POST /api/oauth/token
Content-Type: application/x-www-form-urlencoded

grant_type=client_credentials
&client_id={client_id}
&client_secret={client_secret}
&scope=api.read
```

**Token Response:**
```json
{
  "access_token": "eyJhbGci...",
  "token_type": "Bearer",
  "expires_in": 86400,
  "issued_at": "2024-01-15T10:00:00.000Z"
}
```

**Header API:**
```
Authorization: Bearer {access_token}
X-Tenant: {tenant_code}
```

#### 12.2.2 Quản lý API Client

**Chức năng (ADMIN):**
- Tạo API client: tên, mô tả, scope (api.read / api.write)
- Xem / tái tạo client_secret
- Kích hoạt / vô hiệu hóa client
- Xem lịch sử token được cấp

**Bảng DB:** `api_clients`, `api_tokens`

---

### 12.3 REST API Endpoints

#### 12.3.1 Danh sách endpoints

| Endpoint | Method | Mô tả |
|----------|--------|-------|
| `/api/oauth/token` | POST | Lấy access token |
| `/api/v1/products` | GET | Danh sách sản phẩm (có delta sync) |
| `/api/v1/products/{id}` | GET | Chi tiết sản phẩm |
| `/api/v1/product-categories` | GET | Danh mục nhóm hàng (có delta sync) |
| `/api/v1/inventories` | GET | Tồn kho theo chi nhánh/kho |
| `/api/v1/branches` | GET | Danh sách chi nhánh (có delta sync) |
| `/api/v1/price-books` | GET | Danh sách bảng giá API |
| `/api/v1/price-books/{id}/entries` | GET | Chi tiết giá theo bảng giá |

#### 12.3.2 Cấu trúc response list

Tất cả endpoint trả về danh sách đều theo format chuẩn:

```json
{
  "total": 500,
  "page_size": 100,
  "offset": 0,
  "server_time": "2024-01-15T10:30:00.123Z",
  "removed_ids": ["uuid-1", "uuid-2"],
  "data": [ { ...item... } ]
}
```

| Field | Ý nghĩa |
|-------|---------|
| `total` | Tổng số record thỏa điều kiện |
| `page_size` | Số record trong response này |
| `offset` | Vị trí bắt đầu (phân trang) |
| `server_time` | Thời điểm server xử lý — dùng làm `modified_after` cho lần sync tiếp |
| `removed_ids` | UUID đã bị soft-delete kể từ `modified_after` |
| `data` | Mảng dữ liệu |

#### 12.3.3 Delta Sync (đồng bộ gia tăng)

Cơ chế đồng bộ chỉ lấy dữ liệu thay đổi từ một thời điểm:

```
GET /api/v1/products?modified_after=2024-01-15T10:30:00.123Z&page_size=100&offset=0
```

**Quy trình delta sync:**
```
Lần sync đầu:
  GET /api/v1/products → nhận server_time = "T1"
  Lưu T1 vào sync_states

Lần sync tiếp:
  GET /api/v1/products?modified_after=T1 → chỉ nhận records thay đổi sau T1
  + removed_ids: danh sách ID bị xóa sau T1
  Lưu server_time mới = "T2"
```

**Điều kiện để hỗ trợ delta sync:** mỗi bảng được phơi ra API phải có cột `updated_at` với `INDEX idx_updated_at`.

---

### 12.4 Webhook Outbound

#### 12.4.1 Cơ chế hoạt động

Khi dữ liệu thay đổi (qua Observer hoặc Queue Job Laravel), hệ thống tự động gửi HTTP POST đến URL đã đăng ký:

```
Dữ liệu thay đổi (Model Observer)
          │
          ▼
Queue Job: WebhookDeliveryJob
          │
          ▼
Lọc webhook_subscriptions theo event_type + tenant
          │
          ▼
HTTP POST đến endpoint_url (timeout 10s)
Ký payload với HMAC-SHA256 (secret_key)
          │
          ├── Thành công (2xx) → ghi log status = delivered
          └── Thất bại → retry tối đa 3 lần (30s, 5m, 30m)
                                  → ghi log status = failed
```

#### 12.4.2 Danh sách event types

| Event | Kích hoạt khi |
|-------|--------------|
| `product.create` | Tạo sản phẩm mới |
| `product.update` | Cập nhật thông tin sản phẩm |
| `product.delete` | Xóa / ẩn sản phẩm |
| `product_category.update` | Cập nhật nhóm hàng |
| `inventory.update` | Thay đổi tồn kho (nhập/xuất/chuyển kho) |
| `price_book_entry.update` | Cập nhật giá trong bảng giá API |
| `branch.update` | Cập nhật thông tin chi nhánh |

#### 12.4.3 Payload format

```json
{
  "event_id": "uuid-v4",
  "event_type": "inventory.update",
  "event_time": "2024-01-15T10:30:00.123Z",
  "tenant": "ts_portal",
  "attempt": 1,
  "data": {
    "product_id": "uuid-...",
    "branch_id": "uuid-...",
    "on_hand": 150,
    "reserved": 10,
    "actual_reserved": 5,
    "updated_at": "2024-01-15T10:30:00.123Z"
  }
}
```

| Field | Ý nghĩa |
|-------|---------|
| `event_id` | UUID duy nhất per delivery — bên nhận dùng để dedup |
| `event_type` | Loại sự kiện |
| `event_time` | Thời điểm sự kiện xảy ra (không phải thời điểm gửi) |
| `tenant` | Mã tenant — phân biệt khi nhiều tenant dùng cùng endpoint |
| `attempt` | Lần thử thứ mấy (1, 2, 3) |
| `data` | Dữ liệu sự kiện |

#### 12.4.4 Bảo mật webhook

Mỗi webhook subscription có `secret_key`. Payload được ký:
```
X-Webhook-Signature: sha256=HMAC_SHA256(secret_key, raw_body)
```

Bên nhận phải verify signature trước khi xử lý payload.

#### 12.4.5 Quản lý Webhook Subscription

**Chức năng (ADMIN / MANAGER):**
- Tạo subscription: endpoint URL, event types đăng ký, secret key
- Kích hoạt / dừng subscription
- Test gửi thử (ping)
- Xem delivery log: trạng thái, response code, thời gian gửi

**Bảng DB:** `webhook_subscriptions`, `webhook_delivery_logs`

---

### 12.5 Rate Limiting

| Loại | Giới hạn |
|------|---------|
| API request per client | 1.000 request / phút |
| Token endpoint | 10 request / phút / IP |
| Webhook retry | Tối đa 3 lần per event |

---

### 12.6 Versioning

- Tất cả endpoints dùng prefix `/api/v1/`
- Khi có breaking change → tạo `/api/v2/` song song, không xóa `/api/v1/` ngay
- Deprecation notice: thông báo trước 3 tháng qua response header `Deprecation`

---

### 12.7 Mapping ID ngoại bộ

Bảng `external_id_mappings` lưu ánh xạ UUID nội bộ ↔ ID nguyên của hệ thống ngoài:

```sql
entity_type  | internal_id (UUID) | external_system | external_id (INT)
product      | uuid-abc...        | kiotviet        | 123456
branch       | uuid-def...        | kiotviet        | 789
```

**Use case:** Khi import dữ liệu từ KiotViet vào TS Portal, lưu mapping để sau này có thể đối chiếu và cập nhật gia tăng.

---

### 12.8 Trạng thái đồng bộ (`sync_states`)

Bảng `sync_states` lưu `last_modified_from` per entity_type, phục vụ import định kỳ từ hệ thống ngoài:

```sql
entity_type       | last_modified_from        | updated_at
product           | 2024-01-15T10:30:00.000Z  | 2024-01-15T11:00:00Z
product_category  | 2024-01-15T10:30:00.000Z  | 2024-01-15T11:00:00Z
branch            | 2024-01-15T10:30:00.000Z  | 2024-01-15T11:00:00Z
```

---

## 13. YÊU CẦU PHI CHỨC NĂNG

### 13.1 Hiệu năng

| Tiêu chí | Yêu cầu |
|----------|---------|
| Thời gian phản hồi trang | < 2 giây với dữ liệu bình thường |
| Thời gian xuất báo cáo | < 10 giây với dữ liệu 1 năm |
| Số người dùng đồng thời | 50 người / chi nhánh |
| Dung lượng dữ liệu | Hỗ trợ tới 5 triệu bản ghi giao dịch |
| **API response time** | **< 500ms cho GET list (có index)** |
| **Webhook delivery** | **< 10 giây từ khi event xảy ra đến khi gửi** |

### 13.2 Bảo mật

| Yêu cầu | Chi tiết |
|---------|---------|
| Xác thực người dùng | Username + password (bcrypt, cost factor ≥ 12) |
| Phiên đăng nhập | JWT token, hết hạn sau 8 giờ |
| **Xác thực API** | **OAuth2 client_credentials, token TTL 24h** |
| **Webhook signing** | **HMAC-SHA256 với secret_key per subscription** |
| HTTPS | Bắt buộc trên môi trường production |
| Phân quyền | RBAC (Role-Based Access Control) theo module + chi nhánh |
| Dữ liệu nhạy cảm | Mã hóa mật khẩu, che số tài khoản NH trên UI |
| Brute force | Khóa tài khoản sau 5 lần sai liên tiếp |
| Audit log | Ghi nhật ký toàn bộ thao tác có thay đổi dữ liệu |
| **Rate limiting** | **1.000 req/phút per API client** |

### 13.3 Độ tin cậy

| Yêu cầu | Chi tiết |
|---------|---------|
| Backup | Tự động hàng ngày, lưu 30 ngày |
| Uptime | ≥ 99% (ngoại trừ bảo trì có lịch) |
| Transaction | Dùng DB transaction cho mọi nghiệp vụ phức tạp |
| Rollback | Hủy chứng từ phải đảo toàn bộ các side effects |
| **Webhook retry** | **Tối đa 3 lần (30s, 5m, 30m) khi endpoint không phản hồi** |
| **Queue** | **Webhook gửi qua queue, không block request chính** |

### 13.4 Khả năng mở rộng

| Yêu cầu | Chi tiết |
|---------|---------|
| Multi-branch | Hỗ trợ không giới hạn chi nhánh |
| Multi-currency | Hỗ trợ đa tiền tệ |
| Soft delete | Không xóa vật lý dữ liệu lịch sử |
| Cấu hình linh hoạt | Bảng giá, điều khoản TT, tài khoản kế toán — cấu hình được |
| **API versioning** | **Hỗ trợ song song v1/v2, deprecation notice 3 tháng** |
| **Multi-tenant API** | **Header X-Tenant tách biệt data giữa các tenant** |

### 13.5 Khả năng sử dụng

| Yêu cầu | Chi tiết |
|---------|---------|
| Giao diện | Web responsive (desktop ưu tiên) |
| Ngôn ngữ | Tiếng Việt |
| Tìm kiếm | Full-text search trên mã, tên trong toàn bộ danh mục |
| Xuất file | Excel (.xlsx) và PDF cho mọi báo cáo chính |
| Số tự động | Đánh số chứng từ tự động, có thể cấu hình prefix và reset hàng năm |

---

## 14. KIẾN TRÚC KỸ THUẬT

### 14.1 Stack công nghệ đề xuất

| Tầng | Công nghệ |
|------|-----------|
| **Backend** | PHP (Laravel) hoặc Node.js (Express/NestJS) |
| **Frontend** | Vue.js 3 hoặc React |
| **Database** | MySQL 8.x / MariaDB 10.x (XAMPP) |
| **Cache** | Redis (session, cache báo cáo, rate limit counter) |
| **Queue** | Laravel Queue (Redis driver) — xử lý webhook delivery |
| **File export** | PhpSpreadsheet (Excel), TCPDF/DomPDF (PDF) |
| **Auth nội bộ** | JWT + Refresh token |
| **Auth API** | OAuth2 (Laravel Passport hoặc thư viện tương đương) |
| **Web server** | Apache (XAMPP có sẵn) |

### 14.2 Kiến trúc database

```
┌────────────────────────────────────────────────────────────────┐
│                      MySQL / MariaDB                            │
├───────────┬──────────┬──────────┬──────────┬───────────────────┤
│  Shared   │  Acctg   │ Inventory│  Sales   │     Purchase      │
│  (7 bảng) │ (6 bảng) │(14 bảng) │ (8 bảng) │    (7 bảng)       │
├───────────┴──────────┴──────────┴──────────┴───────────────────┤
│    Fund (4) │ Users (6) │ Audit (3) │ System (1)               │
├─────────────────────────────────────────────────────────────────┤
│              API & Integration (8 bảng) — MỚI v3               │
└─────────────────────────────────────────────────────────────────┘
Tổng: 61 bảng
```

**Nguyên tắc thiết kế:**
- Primary key: `CHAR(36)` UUID v4
- Soft delete: `is_active TINYINT(1)` + `deleted_at DATETIME NULL` (bảng phơi API)
- Audit columns: `created_by`, `created_at`, `updated_by`, `updated_at` trên mọi bảng chính
- Multi-branch: `branch_id` trên mọi bảng giao dịch
- Bút toán tự động: cấu hình qua `accounting_event_mappings`
- Số chứng từ: `system_document_sequences` per document_type per branch
- **API index bắt buộc:** `INDEX idx_updated_at` trên mọi bảng phơi API (để query `modified_after` hiệu quả)

### 14.3 Kiến trúc API & Webhook

```
┌─────────────────────────────────────────────────────────────────┐
│                    LUỒNG API (pull)                              │
│                                                                  │
│  Client ──► [Rate Limit] ──► [OAuth2 Middleware]                 │
│                                      │                           │
│                              [Tenant Resolver]                   │
│                                      │                           │
│                              [Controller]                        │
│                                      │                           │
│                              [DB Query + idx_updated_at]         │
│                                      │                           │
│                              [Response: total/server_time/data]  │
└─────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────┐
│                    LUỒNG WEBHOOK (push)                          │
│                                                                  │
│  Model.save() ──► [Observer] ──► [Queue: WebhookDeliveryJob]    │
│                                         │                        │
│                              Tra webhook_subscriptions           │
│                              (event_type + tenant + is_active)   │
│                                         │                        │
│                              HTTP POST endpoint_url              │
│                              Header: X-Webhook-Signature         │
│                              Body: {event_id, event_type,        │
│                                     event_time, tenant,          │
│                                     attempt, data}               │
│                                         │                        │
│                              Ghi webhook_delivery_logs           │
│                              Retry nếu thất bại (max 3 lần)     │
└─────────────────────────────────────────────────────────────────┘
```

### 14.4 Luồng dữ liệu khi tạo hóa đơn bán hàng

```
POST /api/sales-invoices
         │
         ▼
    Validate input
         │
         ▼
    BEGIN TRANSACTION
         │
         ├── INSERT sales_invoices
         ├── INSERT sales_invoice_lines (nhiều dòng)
         ├── UPDATE system_document_sequences (tăng current_number)
         │
         ├── INSERT stock_issues (xuất kho)
         ├── INSERT stock_issue_lines
         ├── UPDATE warehouse_inventory (giảm quantity_on_hand)
         │
         ├── INSERT journal_vouchers
         ├── INSERT journal_entries (Nợ 131 / Có 511)
         ├── INSERT journal_entries (Nợ 632 / Có 156)
         ├── UPDATE general_ledger
         │
         ├── INSERT customer_receivables (nếu ghi nợ)
         │
         └── INSERT audit_logs
    COMMIT
         │
         ├── Dispatch WebhookDeliveryJob (inventory.update)
         │
         ▼
    Response 201 Created
```

### 14.5 Bảo mật tầng API

```
Request ──► [Rate Limit] ──► [OAuth2 Middleware] ──► [Tenant Check] ──► Handler
                │                    │                     │
          Check Redis counter   Verify Bearer token   X-Tenant header
          Return 429 nếu        Lấy api_client_id     Map sang tenant DB
          vượt giới hạn         Check scope
```

---

## 15. LỘ TRÌNH PHÁT TRIỂN

### Phase 1 — Core Business (Tháng 1–3)

**Mục tiêu:** Hệ thống có thể vận hành nghiệp vụ cơ bản

| Ưu tiên | Chức năng |
|---------|-----------|
| P0 | Danh mục: Chi nhánh, Đối tác, Sản phẩm, Kho, Đơn vị tính |
| P0 | Kho: Nhập kho, Xuất kho, Tồn kho |
| P0 | Bán hàng: Hóa đơn, Thu tiền, Công nợ KH |
| P0 | Mua hàng: Hóa đơn, Thanh toán NCC, Công nợ NCC |
| P0 | Quỹ: Phiếu thu, Phiếu chi, Sổ quỹ |
| P0 | Người dùng: Đăng nhập, Phân quyền cơ bản |
| P0 | Kế toán: Bút toán tự động, Sổ cái |

### Phase 2 — Hoàn thiện (Tháng 4–5)

| Ưu tiên | Chức năng |
|---------|-----------|
| P1 | Đặt hàng bán (Sales Order), Đặt hàng mua (PO) |
| P1 | Trả hàng bán, Trả hàng mua |
| P1 | Bảng giá nội bộ, Chiết khấu |
| P1 | Chuyển kho, Kiểm kê |
| P1 | Đối chiếu ngân hàng |
| P1 | Audit log đầy đủ (field-level changes) |
| P1 | Báo cáo tài chính cơ bản (CĐKT, KQKD) |
| P1 | Xuất Excel / PDF |

### Phase 3 — API & Tích hợp (Tháng 6–7)

**Mục tiêu:** Phơi dữ liệu ra ngoài cho website/app bên thứ ba

| Ưu tiên | Chức năng |
|---------|-----------|
| P2 | OAuth2 server: cấp token, quản lý api_clients |
| P2 | REST API v1: products, categories, inventories, branches |
| P2 | Delta sync: `modified_after`, `removed_ids`, `server_time` |
| P2 | Price books API: price_books, product_price_book_entries |
| P2 | Webhook outbound: subscriptions, delivery, retry, HMAC signing |
| P2 | Quản lý webhook trên UI: tạo/sửa, test ping, delivery log |
| P2 | Rate limiting per client |
| P2 | external_id_mappings: import từ hệ thống ngoài (KiotViet) |

### Phase 4 — Nâng cao (Tháng 8–10)

| Ưu tiên | Chức năng |
|---------|-----------|
| P2 | Dashboard tổng hợp với biểu đồ |
| P2 | Hóa đơn điện tử (kết nối CQT) |
| P2 | Cảnh báo tự động (tồn kho thấp, công nợ quá hạn) |
| P2 | Nhập liệu hàng loạt từ Excel |
| P2 | Lịch sử giá mua, giá vốn |
| P2 | Báo cáo nâng cao (tuổi nợ, dự báo dòng tiền) |
| P2 | Tìm kiếm toàn văn bản |
| P3 | API v2: mở rộng endpoint (sales_orders, partners) |

### Phase 5 — Mở rộng (Tháng 11+)

| Ưu tiên | Chức năng |
|---------|-----------|
| P3 | Ứng dụng mobile (xem báo cáo, phê duyệt) |
| P4 | Tài sản cố định (Fixed Assets) |
| P4 | Nhân sự & Tiền lương (Payroll) |
| P4 | Đa công ty (Multi-company) |

---

## PHỤ LỤC A: DANH SÁCH BẢNG DATABASE

| # | Tên bảng | Module | Mô tả |
|---|----------|--------|-------|
| 1 | `branches` | Shared | Chi nhánh |
| 2 | `partners` | Shared | KH / NCC / NV |
| 3 | `partner_groups` | Shared | Nhóm đối tác |
| 4 | `banks` | Shared | Ngân hàng |
| 5 | `bank_accounts` | Shared | TK ngân hàng công ty |
| 6 | `payment_terms` | Shared | Điều khoản thanh toán |
| 7 | `currencies` | Shared | Tiền tệ |
| 8 | `accounting_accounts` | Kế toán | Hệ thống tài khoản |
| 9 | `journal_vouchers` | Kế toán | Chứng từ kế toán |
| 10 | `journal_entries` | Kế toán | Bút toán Nợ/Có |
| 11 | `general_ledger` | Kế toán | Sổ cái |
| 12 | `opening_balances` | Kế toán | Số dư đầu kỳ |
| 13 | `accounting_event_mappings` | Kế toán | Cấu hình bút toán |
| 14 | `product_categories` | Kho | Nhóm hàng (đa cấp) |
| 15 | `products` | Kho | Danh mục sản phẩm |
| 16 | `units_of_measure` | Kho | Đơn vị tính |
| 17 | `product_unit_conversions` | Kho | Quy đổi đơn vị |
| 18 | `product_variants` | Kho | Biến thể sản phẩm |
| 19 | `warehouses` | Kho | Kho hàng |
| 20 | `warehouse_inventory` | Kho | Tồn kho theo kho |
| 21 | `stock_receipts` | Kho | Phiếu nhập kho |
| 22 | `stock_receipt_lines` | Kho | Chi tiết nhập kho |
| 23 | `stock_issues` | Kho | Phiếu xuất kho |
| 24 | `stock_issue_lines` | Kho | Chi tiết xuất kho |
| 25 | `stock_transfers` | Kho | Phiếu chuyển kho |
| 26 | `price_lists` | Kho | Bảng giá nội bộ |
| 27 | `price_list_items` | Kho | Chi tiết bảng giá nội bộ |
| 28 | `sales_orders` | Bán hàng | Đơn đặt hàng |
| 29 | `sales_order_lines` | Bán hàng | Chi tiết đơn hàng |
| 30 | `sales_invoices` | Bán hàng | Hóa đơn bán hàng |
| 31 | `sales_invoice_lines` | Bán hàng | Chi tiết hóa đơn |
| 32 | `sales_returns` | Bán hàng | Phiếu trả hàng bán |
| 33 | `customer_receivables` | Bán hàng | Công nợ phải thu |
| 34 | `customer_receipts` | Bán hàng | Phiếu thu từ KH |
| 35 | `customer_receipt_allocations` | Bán hàng | Phân bổ thanh toán |
| 36 | `purchase_orders` | Mua hàng | Đơn đặt hàng mua |
| 37 | `purchase_order_lines` | Mua hàng | Chi tiết PO |
| 38 | `purchase_invoices` | Mua hàng | Hóa đơn mua hàng |
| 39 | `purchase_invoice_lines` | Mua hàng | Chi tiết hóa đơn mua |
| 40 | `purchase_returns` | Mua hàng | Phiếu trả hàng mua |
| 41 | `supplier_payables` | Mua hàng | Công nợ phải trả |
| 42 | `supplier_payments` | Mua hàng | Phiếu chi cho NCC |
| 43 | `cash_receipts` | Quỹ | Phiếu thu |
| 44 | `cash_payments` | Quỹ | Phiếu chi |
| 45 | `fund_balances` | Quỹ | Số dư quỹ theo kỳ |
| 46 | `bank_reconciliations` | Quỹ | Đối chiếu ngân hàng |
| 47 | `users` | User | Tài khoản người dùng |
| 48 | `roles` | User | Vai trò |
| 49 | `permissions` | User | Danh sách quyền |
| 50 | `user_roles` | User | Gán user ↔ role |
| 51 | `role_permissions` | User | Gán role ↔ permission |
| 52 | `user_sessions` | User | Phiên đăng nhập |
| 53 | `audit_logs` | Audit | Nhật ký hành động |
| 54 | `audit_field_changes` | Audit | Thay đổi chi tiết |
| 55 | `system_document_sequences` | System | Đánh số chứng từ |
| 56 | `api_clients` | API | Ứng dụng bên thứ ba |
| 57 | `api_tokens` | API | Token OAuth2 đã cấp |
| 58 | `webhook_subscriptions` | API | Đăng ký nhận webhook |
| 59 | `webhook_delivery_logs` | API | Lịch sử gửi webhook |
| 60 | `price_books` | API | Bảng giá cho API |
| 61 | `product_price_book_entries` | API | Chi tiết giá API |
| 62 | `sync_states` | API | Trạng thái đồng bộ per entity |
| 63 | `external_id_mappings` | API | Ánh xạ UUID ↔ ID ngoại bộ |

**Tổng: 63 bảng** (53 ERP + 2 bảng giá API + 8 bảng API/Integration)

> **Lưu ý:** `price_books` và `product_price_book_entries` (bảng 60–61) là bảng giá riêng cho API layer, khác với `price_lists`/`price_list_items` (bảng 26–27) dành cho nghiệp vụ nội bộ.

---

## PHỤ LỤC B: DANH SÁCH SỰ KIỆN → BÚT TOÁN

| Sự kiện | Module | Nợ | Có | Ghi chú |
|---------|--------|:--:|:--:|---------|
| SALE_CASH | Bán hàng | 111 | 511 | Thu tiền mặt ngay |
| SALE_BANK | Bán hàng | 112 | 511 | Thu ngân hàng ngay |
| SALE_CREDIT | Bán hàng | 131 | 511 | Ghi nợ KH |
| SALE_COST_OF_GOODS | Bán hàng | 632 | 156 | Giá vốn xuất kho |
| SALE_RETURN | Bán hàng | 511 | 131 | KH trả hàng |
| SALE_RETURN_STOCK | Bán hàng | 156 | 632 | Nhập lại kho |
| PURCHASE_CASH | Mua hàng | 156 | 111 | Trả tiền mặt ngay |
| PURCHASE_BANK | Mua hàng | 156 | 112 | Chuyển khoản ngay |
| PURCHASE_CREDIT | Mua hàng | 156 | 331 | Ghi nợ NCC |
| PURCHASE_RETURN | Mua hàng | 331 | 156 | Trả hàng NCC |
| CUSTOMER_PAYMENT | Quỹ | 111/112 | 131 | Thu nợ từ KH |
| SUPPLIER_PAYMENT | Quỹ | 331 | 111/112 | Trả nợ NCC |
| CASH_IN_OTHER | Quỹ | 111 | 711 | Thu nhập khác |
| CASH_OUT_OTHER | Quỹ | 642 | 111 | Chi phí khác |

---

## PHỤ LỤC C: THAY ĐỔI TỪ V2

| Hạng mục | v2.0 | v3.0 |
|----------|------|------|
| Tổng số bảng | 53 | 63 |
| Module mới | — | Module 12: API & Tích hợp |
| Bảng giá | 1 loại (price_lists) | 2 loại: nội bộ (price_lists) + API (price_books) |
| Tồn kho (warehouse_inventory) | quantity_on_hand, average_cost_price | + reserved, actual_reserved, min_quantity, max_quantity |
| Products | code, name, barcode... | + full_name, slug, base_price, master_product_id, sync_status, deleted_at |
| Phân quyền | 10 chức năng | + api.client.manage, api.webhook.manage, api.webhook_log.view |
| Kiến trúc | JWT + DB | + OAuth2 server, Queue (webhook), Redis (rate limit) |
| Lộ trình | 4 phase | 5 phase (tách riêng Phase 3 cho API) |
| Số chứng từ tự động | system_document_sequences | Không đổi |

---

*TS Portal — Software Specification v3.0*  
*Tham khảo: database_report_v3.md (63 bảng), api_report_v2.md*  
*Ngày: 18/04/2026*
