# BÁO CÁO TỔNG HỢP TS PORTAL — PHIÊN BẢN v1.1.2
**Ngày lập:** 20/04/2026
**Tham khảo:** soft_requirement_v1_1_2.txt, report/general/v1_1/*

---

## I. TỔNG QUAN THAY ĐỔI TỪ V1.1 → V1.1.2

Phiên bản v1.1.2 cập nhật theo phản hồi chi tiết sau khi review v1.1. Có **8 module được cập nhật** và **1 module mới (NTF)**. Tiêu chí ưu tiên: **tính đúng đắn trước, tính linh hoạt sau**.

---

## II. DANH SÁCH THAY ĐỔI THEO MODULE

| Module | Mức thay đổi | Nội dung chính |
|--------|:------------:|----------------|
| SYS | 🟡 Trung bình | Kho thuộc chi nhánh; nhóm profile dùng cho báo giá/lương |
| USR | 🔴 Lớn | Nhóm user; quyền tùy chỉnh per-user; quyền đặc biệt sản phẩm |
| ACC | 🔴 Lớn | Phân cấp TK 4 cấp (Nghị định 99); acc_transaction_types; event_mappings phân biệt TM/nợ/CK |
| INV | 🔴 Lớn | Bảng giá theo nhóm; hủy phiếu đã xác nhận; tồn kho âm; nguồn xuất dùng/gia công |
| SAL | 🟡 Trung bình | "Đơn bán" → "Báo giá"; báo cáo tách trả hàng/công nợ; thêm doanh thu theo NV |
| PUR | 🔴 Lớn | Quy trình PO mới (yêu cầu mua → gộp → PO); báo cáo chỉ giữ công nợ |
| FND | 🟡 Trung bình | Bỏ duyệt phiếu chi; thêm ngân hàng; bỏ tạm ứng và đối chiếu NH |
| PRL | 🟢 Nhỏ | "Hợp đồng LĐ" → "Cấu trúc lương"; BHXH + TNCN đầy đủ |
| BUS | 🟡 Trung bình | Bổ sung Eventual Consistency & Idempotency pattern |
| **NTF** | 🆕 Mới | Module thông báo: cấu hình dựa trên sự kiện, đa kênh, nhận qua BUS |

---

## III. CHI TIẾT THAY ĐỔI

### 3.1 Module SYS

**Bổ sung quan hệ Kho — Chi nhánh:**
- `inv_warehouses.branch_id` NOT NULL → mỗi kho thuộc về một chi nhánh
- Truy vấn kho phải kèm `branch_id` để đảm bảo tính cô lập dữ liệu

**Nhóm Profile mở rộng:**
- `sys_profile_groups` thêm cột `applies_to` → xác định nhóm dùng cho mục đích nào (CUSTOMER, SUPPLIER, EMPLOYEE, ALL)
- Hệ thống bảng giá và cấu trúc lương sẽ tham chiếu `group_id`

### 3.2 Module USR

**Nhóm user:**
- Bảng `usr_user_groups` + `usr_user_group_members`
- Phân quyền theo nhóm qua `usr_user_group_roles`
- Quyền hiệu lực = UNION(org roles + branch roles + group roles + custom permissions)

**Quyền tùy chỉnh per-user:**
- `usr_user_custom_permissions` — gán/thu hồi quyền riêng lẻ cho từng user

**Quyền đặc biệt sản phẩm:**
- `inv.product.update_image` — chỉ cập nhật ảnh sản phẩm
- `inv.product.update_all` — cập nhật toàn bộ thông tin sản phẩm

### 3.3 Module ACC

**Phân cấp tài khoản 4 cấp (Nghị định 99):**
- `acc_accounts.account_level` TINYINT (1–4)
- Cấp 1–3: chuẩn TT200, không sửa tên/số
- Cấp 4: doanh nghiệp tự tạo (`is_customizable = 1`)
- Ví dụ: 156 (cấp 2) → 1561 (cấp 3) → 1561001 (cấp 4, tuỳ chỉnh)

**acc_transaction_types — Loại nghiệp vụ thủ công:**
- Cấu hình loại chứng từ nhập thủ công (ngoài luồng tự động)
- `acc_transaction_type_accounts` xác định TK Nợ/Có mặc định cho từng loại

**acc_event_mappings — Phân biệt phương thức thanh toán:**
- Tách riêng: SALE_CASH / SALE_CREDIT / SALE_BANK
- Tách riêng: PURCHASE_CASH / PURCHASE_CREDIT / PURCHASE_BANK
- Điều kiện áp dụng dựa trên `payment_method` của chứng từ nguồn

### 3.4 Module INV (IVN)

**Bảng giá theo nhóm:**
- `inv_price_lists.target_type` ENUM('general','customer_group','employee_group','branch')
- `inv_price_lists.target_id` — FK đến group_id hoặc branch_id tương ứng
- Độ ưu tiên: branch > employee_group > customer_group > general

**Hủy phiếu nhập/xuất đã xác nhận:**
- Cơ chế: tạo phiếu đảo (reversal document) thay vì hard-cancel
- `inv_stock_receipts.reversal_of_id` / `inv_stock_issues.reversal_of_id`
- Phiếu đảo cộng ngược số lượng, cập nhật lại giá bình quân

**Xử lý tồn kho âm (Negative Inventory Policy):**
- `sys_inventory_policy.allow_negative_stock` per branch
- Khi `allow_negative = 1`: cho phép xuất kho dù tồn < 0 (ghi âm, cảnh báo)
- Cảnh báo qua NTF module khi tồn kho âm
- Mặc định: `allow_negative = 0` (chặn)

**Nguồn phiếu xuất mới:**
- `issue_type = 5`: Xuất dùng nội bộ (consumption)
- `issue_type = 6`: Xuất gia công

**Gia công (Outsourcing):**
- `inv_outsourcing_orders` — phiếu gia công: gom N sản phẩm đầu vào → M sản phẩm đầu ra
- Không tính chi phí ngoài, chỉ chuyển đổi vật liệu

### 3.5 Module SAL

**Đổi tên "Đơn bán hàng" → "Báo giá":**
- `sal_quotations` (thay `sal_sales_orders`)
- Mã chức năng: SAL-QT-* thay SAL-SO-*
- Chuyển đổi: Báo giá → Hóa đơn bán (không qua bước trung gian)

**Báo cáo tách bạch:**
- SAL-RPT-04 (Mới): Trả hàng theo kỳ — tách riêng khỏi công nợ
- SAL-RPT-05 (Mới): Doanh thu theo nhân viên bán hàng
- Bỏ: Báo cáo tuổi nợ (SAL-AR-02)

### 3.6 Module PUR (Quy trình PO mới hoàn toàn)

**Quy trình mới:**
```
[Nhân viên] Tạo Phiếu Yêu Cầu Mua (Purchase Request)
    ↓
[Quản lý] Xem Tổng Hợp Yêu Cầu → Click Tạo PO theo Nhà Phân Phối
    ↓ (có thể chỉnh sửa số lượng, giá)
[PO] Hủy ĐƠN hoặc Chuyển → Hóa Đơn Mua
```

**Bảng mới:**
- `pur_purchase_requests`, `pur_purchase_request_lines`
- `pur_purchase_order_sources` (liên kết PO ← nhiều requests)

**Báo cáo PUR:** chỉ giữ báo cáo công nợ phải trả (PUR-AP-*)

### 3.7 Module FND

**Bỏ:**
- FND-CP-04 (Phê duyệt phiếu chi) — không cần workflow duyệt
- FND-ADV-* (Tạm ứng) — gộp vào phiếu chi
- FND-BR-* (Đối chiếu ngân hàng) — bỏ hoàn toàn

**Thêm:**
- `payment_method ENUM('cash','bank')` cho cả phiếu thu và phiếu chi
- `bank_account_id` FK → `sys_bank_accounts.id`
- Phiếu thu/chi ngân hàng sinh event: BANK_RECEIPT / BANK_PAYMENT → ACC: Dr 112, Cr 131 / Dr 331, Cr 112

### 3.8 Module PRL

**Đổi tên:**
- "Hợp đồng lao động" → "Cấu trúc lương" (Salary Structure)
- `prl_employment_contracts` → `prl_salary_structures`

**Thêm TNCN (Thuế TNCN):**
- `prl_payroll_records.tncn_amount` — thuế thu nhập cá nhân
- Công thức: theo biểu thuế lũy tiến từng phần (7 bậc)
- Khấu trừ bản thân: 11 triệu/tháng; người phụ thuộc: 4.4 triệu/người/tháng

### 3.9 Module BUS — Xử lý Eventual Consistency

**Vấn đề đặt ra:** BUS có đảm bảo "Xử lý lỗi Eventual Consistency" không?

**Giải pháp thiết kế:**
- **Idempotency key**: mỗi event có `idempotency_key` unique — handler kiểm tra trước khi xử lý
- **At-least-once delivery**: retry đến khi `status=done`
- **Dead Letter Queue (DLQ)**: sau N lần thất bại → chuyển `status=dead`
- **Compensating transaction**: sự kiện CANCELLED_* đảo lại xử lý trước đó
- **Ordering**: handler đọc theo `created_at ASC`, đảm bảo thứ tự trong cùng branch

### 3.10 Module NTF (Mới)

**Câu hỏi thiết kế được giải đáp:**

| Câu hỏi | Trả lời |
|---------|---------|
| Thiết kế thế nào? | Trigger từ BUS events, cấu hình rule → recipient → channel |
| Có nhanh không? | In-app: đồng bộ với BUS scheduler (~5 phút); Real-time: tùy chọn WebSocket |
| Cấu hình dựa trên gì? | Dựa trên `event_code` + điều kiện JSON (branch, amount...) |
| Người nhận là ai? | Role / UserGroup / User cụ thể / Dynamic (creator, branch_manager) |

**Bảng:**
- `ntf_configs` — cấu hình thông báo per event_code
- `ntf_recipient_rules` — quy tắc xác định người nhận
- `ntf_notifications` — inbox thông báo (in-app)
- `ntf_delivery_logs` — lịch sử gửi đa kênh (email, webhook)

---

## IV. CẬP NHẬT SỐ LƯỢNG BẢNG

| Prefix | Module | v1.1 | v1.1.2 | Thay đổi |
|--------|--------|:----:|:------:|----------|
| `sys_` | System/Shared | 9 | 9 | +`inventory_policy` config |
| `usr_` | User/Auth | 8 | 11 | +3: user_groups, group_members, custom_permissions |
| `acc_` | Accounting | 6 | 8 | +2: transaction_types, transaction_type_accounts |
| `inv_` | Inventory | 13 | 16 | +3: outsourcing_orders, outsourcing_lines, inventory_policy |
| `sal_` | Sales | 9 | 9 | Đổi tên sal_sales_orders → sal_quotations |
| `pur_` | Purchase | 9 | 11 | +2: purchase_requests, purchase_order_sources |
| `fnd_` | Fund/Cash | 5 | 3 | -2: bỏ bank_reconciliations, advance_settlements |
| `prl_` | Payroll | 14 | 14 | Đổi tên salary_structures |
| `shp_` | Shipping | 9 | 9 | Không đổi |
| `aud_` | Audit | 4 | 4 | Không đổi |
| `bus_` | Business Events | 1 | 1 | Cập nhật schema |
| `ntf_` | Notification | 0 | 4 | Mới hoàn toàn |
| `api_` | API/Integration | 8 | 8 | Không đổi |
| **Tổng** | | **95** | **107** | |

---

## V. ROADMAP CẬP NHẬT

### Giai đoạn 1 — Schema DB (Ưu tiên cao)
- [ ] Thêm `account_level` vào `acc_accounts`
- [ ] Tạo `acc_transaction_types`, `acc_transaction_type_accounts`
- [ ] Tạo `usr_user_groups`, `usr_user_group_members`, `usr_user_custom_permissions`
- [ ] Tạo `pur_purchase_requests`, `pur_purchase_request_lines`, `pur_purchase_order_sources`
- [ ] Cập nhật `inv_price_lists.target_type`, `target_id`
- [ ] Thêm cơ chế reversal cho `inv_stock_receipts`, `inv_stock_issues`
- [ ] Đổi tên `sal_sales_orders` → `sal_quotations`
- [ ] Đổi tên `prl_employment_contracts` → `prl_salary_structures`
- [ ] Cập nhật `fnd_cash_receipts`, `fnd_cash_payments` thêm payment_method + bank_account_id

### Giai đoạn 2 — Module NTF
- [ ] Tạo `ntf_configs`, `ntf_recipient_rules`, `ntf_notifications`, `ntf_delivery_logs`
- [ ] Tích hợp NTF vào BUS scheduler
- [ ] API endpoints cho notification inbox

### Giai đoạn 3 — Business Logic
- [ ] Implement Negative Inventory Policy
- [ ] Implement PO từ Purchase Requests
- [ ] Implement Reversal mechanism cho kho
- [ ] Implement TNCN calculation trong payroll
- [ ] Seed acc_transaction_types cho nghiệp vụ thủ công phổ biến
