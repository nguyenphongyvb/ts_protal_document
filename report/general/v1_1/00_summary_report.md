# BÁO CÁO TỔNG HỢP TS PORTAL — PHIÊN BẢN v1.1
**Ngày lập:** 19/04/2026  
**Tham khảo:** soft_requirements.txt, report/modules/*, database_report_v3.md

---

## I. TỔNG QUAN THAY ĐỔI TỪ V3 → V1.1

Báo cáo này tổng hợp kết quả phân tích và các đề xuất cải tiến dựa trên yêu cầu trong `soft_requirements.txt`. Tổng cộng **6 vấn đề chính** được phân tích và đề xuất giải pháp.

---

## II. DANH SÁCH BÁO CÁO CHI TIẾT

| File | Nội dung |
|------|---------|
| [01_profile_system_design.md](01_profile_system_design.md) | Thiết kế hệ thống Profile thay thế Partners |
| [02_permission_system_review.md](02_permission_system_review.md) | Kiểm tra & tổng hợp phân quyền 3 cấp |
| [03_audit_log_module.md](03_audit_log_module.md) | Module Audit Log với Staged Pattern |
| [04_business_process_review.md](04_business_process_review.md) | Kiểm tra nghiệp vụ & luồng sự kiện |
| [05_constraint_integrity_review.md](05_constraint_integrity_review.md) | Ràng buộc: Quỹ↔KT, Công nợ↔KT, Kho↔KT |
| [06_database_prefix_standard.md](06_database_prefix_standard.md) | Chuẩn hóa prefix tất cả bảng DB |

---

## III. VẤN ĐỀ 1 — HỆ THỐNG PROFILE

### Tóm tắt
**Vấn đề:** `partners.partner_type` là TINYINT đơn lẻ → không thể gán nhiều loại cho 1 đối tượng. Thiếu phân biệt cá nhân/tổ chức. `shipping_carriers` tách biệt, không liên kết partners.

**Giải pháp:**
- Đổi `partners` → `sys_profiles` + thêm `entity_type ENUM('individual','organization')`
- Tạo bảng `sys_profile_types` (pivot) để 1 profile có nhiều loại: `CUSTOMER`, `SUPPLIER`, `EMPLOYEE`, `CARRIER`, `OTHER`
- `usr_users.profile_id` là **NOT NULL** — mọi user bắt buộc có profile
- `shp_carriers` thêm `profile_id` (nullable) để liên kết khi cần thanh toán phí

**Impact:** Tất cả module (sales, purchase, payroll, shipping) query từ `sys_profiles` theo loại thay vì `partners.partner_type`.

---

## IV. VẤN ĐỀ 2 — PHÂN QUYỀN 3 CẤP

### Tóm tắt
**Hiện trạng tốt:** Cấu trúc `module.resource.action` = `module.feature.action` — đúng với yêu cầu.

**Thiếu sót phát hiện:**
- Chưa có seed permissions cho module ACCOUNTING
- Chưa có action `export` cho nhiều feature nhạy cảm
- Chưa có action `purge` cho audit log
- Chưa có permission `payroll.run.approve`

**Ma trận quyền** đã được lập cho 9 module: SALES, PURCHASE, STOCK, CASH, PAYROLL, SHIPPING, ACCOUNTING, USER, AUDIT.

---

## V. VẤN ĐỀ 3 — MODULE AUDIT LOG

### Tóm tắt
**Vấn đề thiết kế v3:** Ghi audit trực tiếp trong transaction → nếu audit fail → business fail. Không có retry, không có xác nhận.

**Giải pháp: Staged Audit Pattern (2 giai đoạn)**
1. Module ghi vào `aud_module_queue` **trong cùng transaction** với nghiệp vụ
2. Scheduler chạy mỗi 5 phút → batch ghi từ queue sang `aud_logs` chính thức
3. `aud_module_queue.status`: `pending → sent / failed`
4. `sent_at` và `audit_log_id` xác nhận đã ghi thành công
5. Exponential backoff retry: 1, 2, 4, 8, 16 phút

**Bảng mới:** `aud_module_queue`, `aud_scheduler_runs`

---

## VI. VẤN ĐỀ 4 — NGHIỆP VỤ & SỰ KIỆN

### Tóm tắt

**Câu hỏi "Sales có điều chỉnh kho không?"**
- **Không** — Sales tạo invoice và kích hoạt sự kiện `INVOICE_POSTED`
- **Stock module** lắng nghe sự kiện → tạo `stock_issue` → cập nhật `warehouse_inventory`
- **Accounting** lắng nghe cả hai sự kiện → tạo journal voucher

**Vấn đề phát hiện:**

| # | Vấn đề | Mức độ |
|---|--------|:------:|
| 1 | Thiếu liên kết `customer_receipts` ↔ `cash_receipts` | 🔴 |
| 2 | Thiếu liên kết `supplier_payments` ↔ `cash_payments` | 🔴 |
| 3 | Không có `bus_event_queue` để đảm bảo cross-module events | 🔴 |
| 4 | Không có cơ chế rollback kho khi hủy invoice | 🔴 |
| 5 | Thiếu `stock_receipt_id` trong `sales_returns` | 🟡 |
| 6 | Thiếu `stock_issue_id` trong `purchase_returns` | 🟡 |
| 7 | Thiếu `inv_stock_transfer_lines` | 🟡 |

**Giải pháp:** Tạo bảng `bus_event_queue` cho tất cả sự kiện liên module. Thêm FK liên kết giữa module sales/purchase với fund.

---

## VII. VẤN ĐỀ 5 — RÀNG BUỘC TOÀN VẸN

### Tóm tắt

**Các ràng buộc cần đảm bảo:**

| Ràng buộc | Phương thức |
|-----------|------------|
| Quỹ TM = TK 111 | View kiểm tra + Batch job cuối tháng |
| Công nợ KH = TK 131 | View kiểm tra + Batch job |
| Công nợ NCC = TK 331 | View kiểm tra + Batch job |
| Lương NV = TK 334 | View kiểm tra + Batch job |
| Tồn kho = TK 156 | View kiểm tra + Batch job |
| BHXH = TK 338 | View kiểm tra + Batch job |
| Tổng hóa đơn hợp lệ | CHECK constraint tại DB |
| Tồn kho ≥ 0 | CHECK constraint + SELECT FOR UPDATE |
| Công nợ ≥ 0 | CHECK constraint |

**Lưu ý quan trọng:** Cần thêm `stored procedure sp_reconcile_all()` chạy cuối mỗi kỳ kế toán để kiểm tra tất cả ràng buộc và báo cáo chênh lệch.

---

## VIII. VẤN ĐỀ 6 — PREFIX DATABASE

### Tóm tắt

**Hiện trạng:** Nhiều bảng (user, inventory, shared) không có prefix nhất quán.

**Đề xuất prefix:**

| Prefix | Module | Số bảng |
|--------|--------|:-------:|
| `sys_` | System/Shared | 9 |
| `acc_` | Accounting | 6 |
| `inv_` | Inventory | 13 |
| `sal_` | Sales | 9 |
| `pur_` | Purchase | 9 |
| `fnd_` | Fund/Cash | 5 |
| `prl_` | Payroll | 14 |
| `shp_` | Shipping | 9 |
| `usr_` | User/Auth | 8 |
| `aud_` | Audit | 4 |
| `bus_` | Business Events | 1 |
| `api_` | API/Integration | 8 |
| **Tổng** | | **95** |

---

## IX. ROADMAP TRIỂN KHAI

### Giai đoạn 1 — Cơ sở (Ưu tiên cao)
- [ ] Đổi tên tất cả bảng theo prefix chuẩn
- [ ] Tạo `sys_profile_types`, mở rộng `sys_profiles`
- [ ] Cập nhật `usr_users.profile_id NOT NULL`
- [ ] Tạo `bus_event_queue`
- [ ] Thêm liên kết customer_receipts ↔ cash_receipts, supplier_payments ↔ cash_payments

### Giai đoạn 2 — Audit & Events
- [ ] Tạo `aud_module_queue`, `aud_scheduler_runs`
- [ ] Triển khai Staged Audit Pattern
- [ ] Triển khai Business Event Queue processor
- [ ] Thêm rollback mechanism khi hủy invoice

### Giai đoạn 3 — Ràng buộc & Chất lượng
- [ ] Thêm CHECK constraints vào DB
- [ ] Tạo Views kiểm tra ràng buộc kế toán
- [ ] Tạo `sp_reconcile_all()` stored procedure
- [ ] Seed permissions đầy đủ cho tất cả module (đặc biệt ACCOUNTING)
- [ ] Thêm bảng `inv_stock_transfer_lines`

---

## X. TỔNG KẾT ĐÁNH GIÁ THIẾT KẾ

| Hạng mục | Điểm mạnh | Điểm cần cải thiện |
|----------|-----------|-------------------|
| Database Schema | 3NF, UUID PK, audit columns chuẩn | Thiếu prefix nhất quán |
| Permission System | 3-cấp module.feature.action tốt | Thiếu seed ACCOUNTING + export/purge actions |
| Profile/Partner | Mở rộng được | Không hỗ trợ multi-type, không phân biệt entity_type |
| Audit Log | Có bảng cơ sở | Chưa có staged pattern, không có retry |
| Business Events | Stock source_document liên kết tốt | Thiếu bus_event_queue, thiếu liên kết cash↔sales/purchase |
| Accounting Integration | event_mappings tốt | Thiếu ràng buộc và reconciliation tools |
| Payroll | Đầy đủ: attendance, contracts, SI config | Chưa được tích hợp vào database_report_v3 |
| Shipping | Đầy đủ: tracking, reconciliation, COD | Chưa được tích hợp vào database_report_v3 |

**Kết luận:** Thiết kế tổng thể có nền tảng tốt, đặc biệt về mô hình kế toán và kho. Các cải tiến cần thiết tập trung vào: (1) profile system đa loại, (2) audit staged pattern, (3) cross-module event guarantee, (4) ràng buộc toàn vẹn dữ liệu, và (5) chuẩn hóa prefix.
