# MODULE AUD — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. BIỂU ĐỒ QUAN HỆ

```
[Business TX] ──INSERT──► aud_module_queue (status=pending)
                                    │
                           Scheduler (5 min)
                                    │
                                    ▼
                              aud_logs (append-only)
                                    │
                          aud_field_changes (chi tiết thay đổi)

                         aud_scheduler_runs (lịch sử chạy)
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### ModuleQueue (aud_module_queue)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| module_name | VARCHAR(50) | Tên module ghi (sal, pur, inv...) |
| action | VARCHAR(50) | CREATE, UPDATE, DELETE, APPROVE, CANCEL, LOGIN, EXPORT |
| entity_type | VARCHAR(100) | Tên bảng: sal_sales_invoices |
| entity_id | CHAR(36) | UUID bản ghi |
| user_id | CHAR(36) | Người thực hiện |
| branch_id | CHAR(36) NULL | Chi nhánh |
| payload | JSON | Dữ liệu đầy đủ để ghi vào aud_logs |
| status | ENUM | pending, sent, failed |
| retry_count | TINYINT | Số lần thử lại |
| next_retry_at | DATETIME NULL | Lần retry tiếp theo |
| audit_log_id | CHAR(36) NULL | FK → aud_logs sau khi sent |
| sent_at | DATETIME NULL | Thời điểm ghi thành công |

### AuditLog (aud_logs)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| module_name | VARCHAR(50) | Module nguồn |
| action | VARCHAR(50) | Loại hành động |
| entity_type | VARCHAR(100) | Loại đối tượng |
| entity_id | CHAR(36) | ID đối tượng |
| user_id | CHAR(36) | Người thực hiện |
| ip_address | VARCHAR(45) NULL | IP |
| user_agent | TEXT NULL | Browser/client |
| created_at | DATETIME | Thời điểm thực hiện (giờ nghiệp vụ, không phải giờ ghi log) |

**Tính chất:** Append-only, không có UPDATE/DELETE trên bảng này.

### FieldChange (aud_field_changes)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| audit_log_id | CHAR(36) | FK → aud_logs |
| field_name | VARCHAR(100) | Tên trường thay đổi |
| old_value | TEXT NULL | Giá trị cũ (JSON nếu phức tạp) |
| new_value | TEXT NULL | Giá trị mới |

### SchedulerRun (aud_scheduler_runs)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| started_at | DATETIME | Thời điểm bắt đầu |
| finished_at | DATETIME NULL | Thời điểm kết thúc |
| records_processed | INT | Số bản ghi đã xử lý |
| records_failed | INT | Số bản ghi thất bại |
| status | TINYINT | 1=Running, 2=Success, 3=Error |

---

## III. VÒNG ĐỜI CỦA MỘT AUDIT EVENT

```
T+0s:   Business TX → INSERT aud_module_queue (status=pending)
T+0s:   Business TX commit thành công

T+300s: Scheduler đọc pending records (SKIP LOCKED)
T+300s: INSERT aud_logs + aud_field_changes
T+300s: UPDATE aud_module_queue SET status='sent', audit_log_id=:id

Nếu thất bại tại T+300s:
  retry_count = 1, next_retry_at = NOW() + 60s
  retry_count = 2, next_retry_at = NOW() + 120s
  retry_count = 3, next_retry_at = NOW() + 240s
  ...
  retry_count > 5: status='failed', alert admin
```

---

## IV. QUAN HỆ VỚI MODULE KHÁC

- **Mọi module** đều ghi vào `aud_module_queue` trong TX nghiệp vụ
- Module AUD không gọi lại module nào (chỉ nhận dữ liệu một chiều)
- `aud_logs.user_id` → `usr_users.id` (không FK cứng để tránh dependency)
