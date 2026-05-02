# MODULE AUDIT LOG — THIẾT KẾ CHI TIẾT
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026  
**Tham khảo:** soft_requirements.txt §II | database_report_v3.md §10

---

## I. YÊU CẦU

> - Viết thêm module về audit log  
> - Mỗi module sẽ có log tạm lại action, và gởi qua audit bằng lịch, có xác nhận đã gởi được hay chưa

---

## II. PHÂN TÍCH THIẾT KẾ HIỆN TẠI

### 2.1 Thiết kế v3 (hiện có)

```
audit_logs            — Log trực tiếp, ghi ngay khi có action
audit_field_changes   — Chi tiết field thay đổi
```

**Vấn đề:**
- Ghi audit **trực tiếp** trong cùng transaction → nếu audit fail → cả nghiệp vụ có thể fail
- Không có cơ chế "tạm log" → "gửi qua audit"
- Không có trạng thái xác nhận đã gửi được hay chưa
- Không có retry mechanism
- Không tách biệt "audit buffer" của từng module

---

## III. KIẾN TRÚC ĐỀ XUẤT — STAGED AUDIT PATTERN

```
┌─────────────────────────────────────────────────────────────┐
│                    LUỒNG AUDIT 2 GIAI ĐOẠN                  │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  Module thực hiện                                           │
│  nghiệp vụ          ──► aud_module_queue ──► [Scheduler]   │
│  (trong transaction)     (pending/failed)                   │
│                                                             │
│                          [Scheduler]                        │
│                          chạy mỗi N phút                    │
│                               │                             │
│                               ▼                             │
│                    aud_logs (permanent)                     │
│                    aud_field_changes                        │
│                               │                             │
│                               ▼                             │
│                    Cập nhật queue: sent_at                  │
│                    status = 'sent'                          │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

**Lợi ích:**
1. **Tách biệt**: audit failure không ảnh hưởng business transaction
2. **Retry**: queue có thể retry khi audit service bị lỗi
3. **Batch**: scheduler gom nhiều records để insert hiệu quả
4. **Tracing**: biết chính xác record nào chưa được ghi vào audit
5. **Module độc lập**: mỗi module tự ghi vào queue của mình

---

## IV. THIẾT KẾ BẢNG

### 4.1 `aud_module_queue` — Hàng đợi audit của từng module

```sql
CREATE TABLE aud_module_queue (
    id                CHAR(36)      NOT NULL,
    -- Nguồn gốc
    module            VARCHAR(50)   NOT NULL
                      COMMENT 'Tên module: sales, purchase, stock, cash, payroll, shipping, user',
    action            VARCHAR(30)   NOT NULL
                      COMMENT 'Hành động: create, update, delete, approve, post, cancel, login, logout',
    resource_type     VARCHAR(100)  NOT NULL
                      COMMENT 'Tên entity: sales_invoice, purchase_order, stock_issue...',
    resource_id       CHAR(36)      NULL
                      COMMENT 'ID của record bị tác động',
    resource_code     VARCHAR(100)  NULL
                      COMMENT 'Mã chứng từ (để dễ đọc trong log)',
    -- Dữ liệu thay đổi
    old_values        JSON          NULL
                      COMMENT 'Giá trị trước thay đổi (chỉ các field thay đổi)',
    new_values        JSON          NULL
                      COMMENT 'Giá trị sau thay đổi',
    -- Ngữ cảnh
    user_id           CHAR(36)      NOT NULL,
    username          VARCHAR(50)   NOT NULL
                      COMMENT 'Snapshot username lúc action (tránh join)',
    branch_id         CHAR(36)      NULL,
    ip_address        VARCHAR(45)   NULL,
    user_agent        TEXT          NULL,
    description       VARCHAR(500)  NULL,
    -- Trạng thái xử lý
    status            ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending'
                      COMMENT 'pending=chờ xử lý, sent=đã ghi vào audit, failed=thất bại',
    audit_log_id      CHAR(36)      NULL
                      COMMENT 'FK → aud_logs.id sau khi ghi xong',
    attempts          TINYINT UNSIGNED NOT NULL DEFAULT 0
                      COMMENT 'Số lần thử ghi',
    last_attempt_at   DATETIME      NULL,
    sent_at           DATETIME      NULL
                      COMMENT 'Thời điểm ghi thành công vào aud_logs',
    error_message     TEXT          NULL
                      COMMENT 'Lỗi nếu status=failed',
    next_retry_at     DATETIME      NULL
                      COMMENT 'Thời điểm retry tiếp theo (exponential backoff)',
    -- Thời gian tạo
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    INDEX idx_status_retry  (status, next_retry_at),
    INDEX idx_module_status (module, status),
    INDEX idx_created_at    (created_at),
    INDEX idx_resource      (resource_type, resource_id),
    INDEX idx_user          (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 4.2 `aud_logs` — Log audit chính thức (bất biến)

```sql
CREATE TABLE aud_logs (
    id            CHAR(36)     NOT NULL,
    -- Nguồn
    queue_id      CHAR(36)     NOT NULL
                  COMMENT 'FK → aud_module_queue.id — truy vết nguồn gốc',
    module        VARCHAR(50)  NOT NULL,
    action        VARCHAR(30)  NOT NULL,
    resource_type VARCHAR(100) NOT NULL,
    resource_id   CHAR(36)     NULL,
    resource_code VARCHAR(100) NULL,
    -- Ngữ cảnh
    user_id       CHAR(36)     NOT NULL,
    username      VARCHAR(50)  NOT NULL,
    branch_id     CHAR(36)     NULL,
    ip_address    VARCHAR(45)  NULL,
    user_agent    TEXT         NULL,
    description   VARCHAR(500) NULL,
    -- Thời gian
    action_at     DATETIME     NOT NULL
                  COMMENT 'Thời điểm action thực sự xảy ra (= queue.created_at)',
    logged_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                  COMMENT 'Thời điểm ghi vào audit log',

    PRIMARY KEY (id),
    INDEX idx_user          (user_id),
    INDEX idx_resource      (resource_type, resource_id),
    INDEX idx_module_action (module, action),
    INDEX idx_action_at     (action_at),
    INDEX idx_branch        (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT 'Append-only — không UPDATE, không DELETE bởi application';
```

---

### 4.3 `aud_field_changes` — Chi tiết thay đổi từng trường

```sql
CREATE TABLE aud_field_changes (
    id            CHAR(36)     NOT NULL,
    audit_log_id  CHAR(36)     NOT NULL,
    resource_type VARCHAR(100) NOT NULL,
    resource_id   CHAR(36)     NOT NULL,
    field_name    VARCHAR(100) NOT NULL,
    old_value     TEXT         NULL,
    new_value     TEXT         NULL,

    PRIMARY KEY (id),
    FOREIGN KEY (audit_log_id) REFERENCES aud_logs(id) ON DELETE CASCADE,
    INDEX idx_audit_log (audit_log_id),
    INDEX idx_resource  (resource_type, resource_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 4.4 `aud_scheduler_runs` — Lịch sử chạy scheduler

```sql
CREATE TABLE aud_scheduler_runs (
    id              CHAR(36)  NOT NULL,
    started_at      DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    finished_at     DATETIME  NULL,
    records_found   INT       NOT NULL DEFAULT 0
                    COMMENT 'Số record pending tìm thấy',
    records_sent    INT       NOT NULL DEFAULT 0
                    COMMENT 'Số record ghi thành công',
    records_failed  INT       NOT NULL DEFAULT 0
                    COMMENT 'Số record thất bại',
    status          ENUM('running','completed','failed') NOT NULL DEFAULT 'running',
    error_message   TEXT      NULL,

    PRIMARY KEY (id),
    INDEX idx_started_at (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## V. QUY TRÌNH NGHIỆP VỤ

### 5.1 Giai đoạn 1 — Module ghi vào queue (trong business transaction)

```php
// Ví dụ: module Sales khi tạo invoice
DB::transaction(function() use ($invoice) {
    // 1. Lưu nghiệp vụ chính
    $invoice->save();
    
    // 2. Ghi vào audit queue (trong cùng transaction → đảm bảo nhất quán)
    DB::table('aud_module_queue')->insert([
        'id'            => Str::uuid(),
        'module'        => 'sales',
        'action'        => 'create',
        'resource_type' => 'sales_invoice',
        'resource_id'   => $invoice->id,
        'resource_code' => $invoice->document_number,
        'new_values'    => json_encode($invoice->toArray()),
        'user_id'       => auth()->id(),
        'username'      => auth()->user()->username,
        'branch_id'     => $invoice->branch_id,
        'ip_address'    => request()->ip(),
        'status'        => 'pending',
        'created_at'    => now(),
    ]);
    // Nếu transaction fail → cả nghiệp vụ lẫn queue đều không được ghi
    // → Audit luôn nhất quán với dữ liệu thật
});
```

### 5.2 Giai đoạn 2 — Scheduler ghi từ queue vào aud_logs

```
Cron: mỗi 5 phút (hoặc event-driven)

THUẬT TOÁN:
1. Mở scheduler_run record (status=running)
2. SELECT * FROM aud_module_queue 
   WHERE status='pending' OR (status='failed' AND next_retry_at <= NOW())
   ORDER BY created_at ASC
   LIMIT 500  -- batch size
3. FOR EACH record:
   a. INSERT INTO aud_logs (...)
   b. IF old_values/new_values có diff:
      INSERT INTO aud_field_changes (từng field)
   c. UPDATE aud_module_queue SET
        status='sent',
        audit_log_id=<new_log_id>,
        sent_at=NOW(),
        attempts=attempts+1,
        last_attempt_at=NOW()
4. IF lỗi:
   UPDATE aud_module_queue SET
     status='failed',
     attempts=attempts+1,
     last_attempt_at=NOW(),
     next_retry_at=NOW() + (2^attempts * 60 SECOND),  -- exponential backoff
     error_message=<error>
5. Cập nhật scheduler_run (status=completed)
```

### 5.3 Retry Policy

```
attempts=1 → retry sau 1 phút
attempts=2 → retry sau 2 phút
attempts=3 → retry sau 4 phút
attempts=4 → retry sau 8 phút
attempts=5 → retry sau 16 phút
attempts >= 6 → status='failed', cần can thiệp thủ công
```

---

## VI. MONITORING & ALERTS

### 6.1 Query kiểm tra queue còn pending

```sql
SELECT module, COUNT(*) as pending_count, MIN(created_at) as oldest
FROM aud_module_queue
WHERE status = 'pending'
GROUP BY module
ORDER BY oldest;
```

### 6.2 Query kiểm tra record failed

```sql
SELECT id, module, resource_type, resource_code, attempts, 
       last_attempt_at, error_message
FROM aud_module_queue
WHERE status = 'failed'
ORDER BY last_attempt_at DESC;
```

### 6.3 Hiệu suất scheduler gần đây

```sql
SELECT started_at, records_found, records_sent, records_failed, status
FROM aud_scheduler_runs
ORDER BY started_at DESC
LIMIT 20;
```

---

## VII. PURGE POLICY

```sql
-- Xóa queue đã sent quá 30 ngày (giữ lại aud_logs vĩnh viễn)
DELETE FROM aud_module_queue
WHERE status = 'sent'
  AND sent_at < DATE_SUB(NOW(), INTERVAL 30 DAY);

-- Archive aud_logs cũ hơn 2 năm sang bảng aud_logs_archive
-- (nếu cần, chạy hàng năm)
INSERT INTO aud_logs_archive SELECT * FROM aud_logs
WHERE action_at < DATE_SUB(NOW(), INTERVAL 2 YEAR);

DELETE FROM aud_logs
WHERE action_at < DATE_SUB(NOW(), INTERVAL 2 YEAR);
```

---

## VIII. SO SÁNH VỚI THIẾT KẾ V3

| Tiêu chí | V3 (trực tiếp) | V1.1 (staged) |
|----------|:---------------:|:--------------:|
| Audit fail → business fail | ❌ Có nguy cơ | ✅ Tách biệt hoàn toàn |
| Retry khi lỗi | ❌ Không có | ✅ Có, exponential backoff |
| Xác nhận đã ghi | ❌ Không | ✅ `sent_at` + `audit_log_id` |
| Hiệu năng | ❌ Ghi ngay trong TX | ✅ Batch, ngoài TX |
| Truy vết nguồn gốc | ❌ Khó | ✅ `queue_id` trong aud_logs |
| Monitoring | ❌ Không | ✅ aud_scheduler_runs |
| Độ phức tạp | Thấp | Trung bình |
