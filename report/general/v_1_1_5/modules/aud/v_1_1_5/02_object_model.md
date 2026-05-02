# MODULE AUD — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi

---

## I. BIỂU ĐỒ QUAN HỆ

```
[Business TX — mọi module] ──INSERT──► aud_module_queue (status=pending)
                                                 │
                                        Scheduler (5 min)
                                        SELECT FOR UPDATE SKIP LOCKED
                                                 │
                                                 ▼
                                          aud_logs (append-only)
                                                 │
                                         aud_field_changes (chi tiết trường thay đổi)

                                        aud_scheduler_runs (lịch sử chạy)
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### ModuleQueue (aud_module_queue)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| module | VARCHAR(50) | sal \| pur \| inv \| fnd \| prl \| shp \| usr \| acc |
| action | VARCHAR(30) | create \| update \| delete \| approve \| post \| cancel \| login \| export |
| resource_type | VARCHAR(100) | Tên bảng: sal_sales_invoices |
| resource_id | CHAR(36) NULL | UUID bản ghi |
| resource_code | VARCHAR(100) NULL | Mã chứng từ (để hiển thị) |
| old_values | JSON NULL | Giá trị trước khi thay đổi |
| new_values | JSON NULL | Giá trị sau khi thay đổi |
| user_id | CHAR(36) | Người thực hiện |
| username | VARCHAR(50) | Tên đăng nhập (snapshot) |
| branch_id | CHAR(36) NULL | Chi nhánh |
| ip_address | VARCHAR(45) NULL | IP của request |
| user_agent | TEXT NULL | Browser/client |
| status | ENUM | pending \| sent \| failed |
| attempts | TINYINT UNSIGNED | Số lần thử |
| next_retry_at | DATETIME NULL | Lần retry tiếp theo |
| audit_log_id | CHAR(36) NULL | FK → aud_logs sau khi sent |
| sent_at | DATETIME NULL | Thời điểm ghi thành công |

### AuditLog (aud_logs)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| queue_id | CHAR(36) | FK → aud_module_queue.id |
| module | VARCHAR(50) | Module nguồn |
| action | VARCHAR(30) | Loại hành động |
| resource_type | VARCHAR(100) | Loại đối tượng |
| resource_id | CHAR(36) NULL | ID đối tượng |
| resource_code | VARCHAR(100) NULL | Mã chứng từ |
| user_id | CHAR(36) | Người thực hiện |
| username | VARCHAR(50) | Tên đăng nhập |
| branch_id | CHAR(36) NULL | Chi nhánh |
| ip_address | VARCHAR(45) NULL | IP |
| user_agent | TEXT NULL | Browser/client |
| action_at | DATETIME | Thời điểm action (= queue.created_at) |
| logged_at | DATETIME | Thời điểm ghi log (= lúc scheduler chạy) |

**Tính chất:** Append-only. DB user chỉ có INSERT privilege trên bảng này.

### FieldChange (aud_field_changes)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| audit_log_id | CHAR(36) | FK → aud_logs |
| resource_type | VARCHAR(100) | Tên bảng |
| resource_id | CHAR(36) | UUID bản ghi |
| field_name | VARCHAR(100) | Tên trường thay đổi |
| old_value | TEXT NULL | Giá trị cũ |
| new_value | TEXT NULL | Giá trị mới |

### SchedulerRun (aud_scheduler_runs)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| started_at | DATETIME | Thời điểm bắt đầu |
| finished_at | DATETIME NULL | Thời điểm kết thúc |
| records_found | INT | Số bản ghi tìm thấy |
| records_sent | INT | Số bản ghi đã ghi thành công |
| records_failed | INT | Số bản ghi thất bại |
| status | ENUM | running \| completed \| failed |

---

## III. VÒNG ĐỜI CỦA MỘT AUDIT EVENT

```
T+0s:   Business TX → INSERT aud_module_queue (status=pending)
T+0s:   Business TX commit thành công

T+300s: Scheduler đọc pending records (SELECT FOR UPDATE SKIP LOCKED)
T+300s: INSERT aud_logs + aud_field_changes
T+300s: UPDATE aud_module_queue SET status='sent', audit_log_id=:id, sent_at=NOW()

Nếu thất bại tại T+300s:
  retry_count = 1, next_retry_at = NOW() + 120s   (2 phút)
  retry_count = 2, next_retry_at = NOW() + 240s   (4 phút)
  retry_count = 3, next_retry_at = NOW() + 480s   (8 phút)
  retry_count = 4, next_retry_at = NOW() + 960s   (16 phút)
  retry_count = 5, next_retry_at = NOW() + 1920s  (32 phút)
  retry_count > 5: status='failed', cảnh báo admin
```

---

## IV. QUAN HỆ VỚI MODULE KHÁC

- **Mọi module** đều ghi vào `aud_module_queue` trong TX nghiệp vụ
- Module AUD không gọi lại module nào (chỉ nhận dữ liệu một chiều)
- `aud_logs.user_id` tham chiếu `usr_users.id` (không FK cứng để tránh dependency khi user bị xóa)
