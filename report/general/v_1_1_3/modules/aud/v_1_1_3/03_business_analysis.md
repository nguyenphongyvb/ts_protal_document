# MODULE AUD — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. PHÂN TÍCH VẤN ĐỀ V3

### 1.1 Vấn đề thiết kế cũ

```
V3: Ghi aud_logs TRỰC TIẾP trong business transaction
  BEGIN TX
    INSERT sal_sales_invoices
    INSERT sal_customer_receivables
    INSERT aud_logs  ← Nếu fail: toàn bộ TX rollback
  COMMIT

Hậu quả:
  - Audit log fail → giao dịch kinh doanh fail
  - Hệ thống audit phụ thuộc vào hệ thống nghiệp vụ
  - Không retry, không xác nhận
```

### 1.2 Giải pháp Staged Audit Pattern

```
V1.1: 2 giai đoạn độc lập

Giai đoạn 1 (trong business TX):
  BEGIN TX
    INSERT sal_sales_invoices
    INSERT sal_customer_receivables
    INSERT aud_module_queue (status=pending)  ← KHÔNG THỂ FAIL TX
  COMMIT

Giai đoạn 2 (async scheduler, mỗi 5 phút):
  READ aud_module_queue WHERE status=pending
  INSERT aud_logs + aud_field_changes
  UPDATE aud_module_queue.status=sent

Kết quả: Business TX không bao giờ fail vì audit
```

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-AUD-01: Ghi audit khi tạo hóa đơn

```
Trong business TX (SAL module):
  INSERT aud_module_queue {
    module_name='sal',
    action='CREATE',
    entity_type='sal_sales_invoices',
    entity_id=invoice.id,
    user_id=current_user.id,
    branch_id=invoice.branch_id,
    payload=JSON {
      "before": null,
      "after": {invoice fields},
      "ip_address": request.ip,
      "user_agent": request.userAgent
    },
    status='pending'
  }
```

### UC-AUD-02: Scheduler xử lý hàng đợi

```
Cron: */5 * * * * (mỗi 5 phút)

  1. INSERT aud_scheduler_runs {started_at=NOW(), status=1}
  2. SELECT * FROM aud_module_queue
     WHERE status='pending'
       AND (next_retry_at IS NULL OR next_retry_at <= NOW())
     LIMIT 200
     FOR UPDATE SKIP LOCKED
  
  3. Với mỗi bản ghi:
     BEGIN TX
       a. INSERT aud_logs {module_name, action, entity_type, entity_id,
                           user_id, ip_address, user_agent, created_at}
       b. INSERT aud_field_changes {audit_log_id, field_name, old_value, new_value}
          (từ payload.before vs payload.after)
       c. UPDATE aud_module_queue SET
            status='sent',
            audit_log_id=new_log.id,
            sent_at=NOW()
     COMMIT
     records_processed++

  4. UPDATE aud_scheduler_runs {finished_at=NOW(), records_processed, status=2}
```

### UC-AUD-03: Xử lý lỗi với exponential backoff

```
Khi INSERT aud_logs thất bại:
  retry_count += 1
  IF retry_count > 5:
    status = 'failed'
    NOTIFY admin (email/slack)
    RETURN
  ELSE:
    delay = POW(2, retry_count) * 60  -- 2, 4, 8, 16, 32 phút
    next_retry_at = NOW() + delay
    UPDATE aud_module_queue SET retry_count, next_retry_at
```

### UC-AUD-04: Tra cứu lịch sử thay đổi

```
Actor: Kiểm toán / Quản lý
Steps:
  1. Tìm kiếm:
     SELECT * FROM aud_logs
     WHERE entity_type = 'sal_sales_invoices'
       AND action = 'APPROVE'
       AND created_at BETWEEN :from AND :to
     ORDER BY created_at DESC

  2. Xem chi tiết:
     SELECT * FROM aud_field_changes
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
WHERE created_at < :cutoff_date  -- >= 5 năm trước
LIMIT 1000;  -- Batch delete để tránh lock table
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| aud_module_queue tích lũy quá nhiều bản ghi pending | 🟡 | Alert khi > 10,000 pending; tăng tần suất scheduler |
| Scheduler chạy 2 instance cùng lúc | 🔴 | SELECT FOR UPDATE SKIP LOCKED tránh xử lý trùng |
| aud_logs bị sửa/xóa | 🔴 | DB user chỉ có INSERT privilege; không có UPDATE/DELETE |
| Payload quá lớn (ví dụ: import 10,000 sản phẩm) | 🟡 | Giới hạn payload 64KB; nếu lớn hơn lưu vào file system |
