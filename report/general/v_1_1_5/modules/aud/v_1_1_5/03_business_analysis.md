# MODULE AUD — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi

---

## I. PHÂN TÍCH STAGED AUDIT PATTERN

### 1.1 Vấn đề thiết kế cũ (trực tiếp trong TX)

```
Cách cũ: Ghi aud_logs TRỰC TIẾP trong business transaction
  BEGIN TX
    INSERT sal_sales_invoices
    INSERT sal_customer_receivables
    INSERT aud_logs  ← Nếu fail: toàn bộ TX rollback → mất giao dịch kinh doanh
  COMMIT

Hậu quả:
  - Audit log fail → giao dịch kinh doanh fail
  - Hệ thống audit phụ thuộc vào hệ thống nghiệp vụ
  - Không retry, không xác nhận
```

### 1.2 Staged Audit Pattern — 2 giai đoạn độc lập

```
Giai đoạn 1 (trong business TX):
  BEGIN TX
    INSERT sal_sales_invoices
    INSERT sal_customer_receivables
    INSERT aud_module_queue (status=pending)  ← KHÔNG THỂ FAIL TX
  COMMIT

Giai đoạn 2 (async scheduler, mỗi 5 phút):
  SELECT FOR UPDATE SKIP LOCKED ← tránh trùng lặp
  INSERT aud_logs + aud_field_changes
  UPDATE aud_module_queue.status=sent

Kết quả: Business TX không bao giờ fail vì audit
```

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-AUD-01: Ghi audit khi tạo hóa đơn bán hàng

```
Trong business TX (SAL module):
  INSERT aud_module_queue {
    module='sal',
    action='create',
    resource_type='sal_sales_invoices',
    resource_id=invoice.id,
    resource_code=invoice.document_number,
    old_values=NULL,
    new_values=JSON {invoice fields},
    user_id=current_user.id,
    username=current_user.username,
    branch_id=invoice.branch_id,
    ip_address=request.ip,
    user_agent=request.userAgent,
    status='pending'
  }
```

### UC-AUD-02: Scheduler xử lý hàng đợi

```
Cron: */5 * * * * (mỗi 5 phút)

  1. INSERT aud_scheduler_runs {started_at=NOW(), status='running'}
  2. SELECT * FROM aud_module_queue
     WHERE status = 'pending'
       AND (next_retry_at IS NULL OR next_retry_at <= NOW())
     ORDER BY created_at ASC
     LIMIT 500
     FOR UPDATE SKIP LOCKED

  3. Với mỗi bản ghi:
     BEGIN TX
       a. INSERT aud_logs {module, action, resource_type, resource_id,
                           user_id, username, branch_id, ip_address,
                           action_at=queue.created_at, logged_at=NOW()}
       b. INSERT aud_field_changes (diff old_values vs new_values)
       c. UPDATE aud_module_queue SET
            status='sent',
            audit_log_id=new_log.id,
            sent_at=NOW(),
            attempts=attempts+1,
            last_attempt_at=NOW()
     COMMIT
     records_sent++

  4. UPDATE aud_scheduler_runs {finished_at=NOW(), records_found, records_sent, status='completed'}
```

### UC-AUD-03: Xử lý lỗi với exponential backoff

```
Khi INSERT aud_logs thất bại:
  attempts += 1
  IF attempts > 5:
    status = 'failed'
    NOTIFY admin (qua NTF hoặc email)
  ELSE:
    delay = POW(2, attempts) * 60  -- 2, 4, 8, 16, 32 phút
    next_retry_at = NOW() + delay
    UPDATE aud_module_queue SET attempts, next_retry_at, last_attempt_at=NOW()
```

### UC-AUD-04: Tra cứu lịch sử thay đổi đối tượng

```
Actor: Kiểm toán / Quản lý
Steps:
  1. Tìm kiếm:
     SELECT al.*, u.username
     FROM aud_logs al
     WHERE al.resource_type = 'sal_sales_invoices'
       AND al.action = 'approve'
       AND al.action_at BETWEEN :from AND :to
     ORDER BY al.action_at DESC

  2. Xem chi tiết field changes:
     SELECT field_name, old_value, new_value
     FROM aud_field_changes
     WHERE audit_log_id = :log_id
     ORDER BY field_name
     → Hiển thị "field X: 'old' → 'new'"
```

---

## III. CHIẾN LƯỢC LƯU TRỮ

| Khoảng thời gian | Lưu trữ |
|-----------------|---------|
| 0 - 12 tháng | DB chính (hot storage) |
| 12 - 60 tháng | DB archive hoặc S3 JSON (cold storage) |
| > 60 tháng | Có thể xóa (theo quy định kế toán VN: 5 năm) |

**Purge policy:**
```sql
-- Chỉ admin với quyền aud.log.purge mới được thực hiện
DELETE FROM aud_logs
WHERE action_at < :cutoff_date  -- >= 5 năm trước
LIMIT 1000;  -- Batch delete để tránh lock table

-- Xóa queue đã sent sau 30 ngày
DELETE FROM aud_module_queue
WHERE status='sent' AND sent_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
LIMIT 1000;
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| aud_module_queue tích lũy quá nhiều pending | 🟡 | Alert khi > 10,000 pending; tăng tần suất scheduler |
| Scheduler chạy 2 instance cùng lúc | 🔴 | SELECT FOR UPDATE SKIP LOCKED tránh xử lý trùng |
| aud_logs bị sửa/xóa | 🔴 | DB user chỉ có INSERT privilege; không có UPDATE/DELETE |
| Payload quá lớn (import 10,000 sản phẩm) | 🟡 | Giới hạn payload 64KB; nếu lớn hơn lưu vào file system |
