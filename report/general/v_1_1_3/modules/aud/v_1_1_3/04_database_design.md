# MODULE AUD — THIẾT KẾ CƠ SỞ DỮ LIỆU (Audit Log)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. TỔNG QUAN

Module AUD ghi nhật ký mọi hành động người dùng theo **Staged Audit Pattern**:
1. Module ghi vào `aud_module_queue` (trong cùng business transaction)
2. Scheduler (mỗi 5 phút) batch ghi từ queue sang `aud_logs` chính thức
3. Xác nhận qua `sent_at` và `audit_log_id`

**Lợi ích:** Audit failure không ảnh hưởng business transaction. Có retry. Có monitoring.

---

## II. DANH SÁCH BẢNG

| Bảng | Loại | Mô tả |
|------|------|-------|
| `aud_module_queue` | Queue | Hàng đợi tạm — ghi bởi modules |
| `aud_logs` | Permanent | Log chính thức — append-only |
| `aud_field_changes` | Detail | Thay đổi từng field |
| `aud_scheduler_runs` | Log | Lịch sử chạy scheduler |

---

## III. THIẾT KẾ CHI TIẾT

### `aud_module_queue` — Hàng đợi audit
```sql
CREATE TABLE aud_module_queue (
    id                CHAR(36)      NOT NULL,
    module            VARCHAR(50)   NOT NULL
                      COMMENT 'sal|pur|inv|fnd|prl|shp|usr|acc',
    action            VARCHAR(30)   NOT NULL
                      COMMENT 'create|update|delete|approve|post|cancel|login|logout',
    resource_type     VARCHAR(100)  NOT NULL
                      COMMENT 'Tên bảng: sal_sales_invoices, usr_users...',
    resource_id       CHAR(36)      NULL,
    resource_code     VARCHAR(100)  NULL,
    old_values        JSON          NULL,
    new_values        JSON          NULL,
    user_id           CHAR(36)      NOT NULL,
    username          VARCHAR(50)   NOT NULL,
    branch_id         CHAR(36)      NULL,
    ip_address        VARCHAR(45)   NULL,
    user_agent        TEXT          NULL,
    description       VARCHAR(500)  NULL,
    status            ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
    audit_log_id      CHAR(36)      NULL COMMENT 'FK → aud_logs.id sau khi sent',
    attempts          TINYINT UNSIGNED NOT NULL DEFAULT 0,
    last_attempt_at   DATETIME      NULL,
    sent_at           DATETIME      NULL,
    error_message     TEXT          NULL,
    next_retry_at     DATETIME      NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_status_retry  (status, next_retry_at),
    INDEX idx_module_status (module, status),
    INDEX idx_resource      (resource_type, resource_id),
    INDEX idx_user          (user_id),
    INDEX idx_created_at    (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `aud_logs` — Log chính thức (APPEND-ONLY)
```sql
CREATE TABLE aud_logs (
    id            CHAR(36)     NOT NULL,
    queue_id      CHAR(36)     NOT NULL COMMENT 'FK → aud_module_queue.id',
    module        VARCHAR(50)  NOT NULL,
    action        VARCHAR(30)  NOT NULL,
    resource_type VARCHAR(100) NOT NULL,
    resource_id   CHAR(36)     NULL,
    resource_code VARCHAR(100) NULL,
    user_id       CHAR(36)     NOT NULL,
    username      VARCHAR(50)  NOT NULL,
    branch_id     CHAR(36)     NULL,
    ip_address    VARCHAR(45)  NULL,
    user_agent    TEXT         NULL,
    description   VARCHAR(500) NULL,
    action_at     DATETIME     NOT NULL COMMENT 'Thời điểm action (= queue.created_at)',
    logged_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_user          (user_id),
    INDEX idx_resource      (resource_type, resource_id),
    INDEX idx_module_action (module, action),
    INDEX idx_action_at     (action_at),
    INDEX idx_branch        (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT 'Append-only — KHÔNG UPDATE, KHÔNG DELETE bởi application';
```

### `aud_field_changes` — Chi tiết field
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

### `aud_scheduler_runs` — Lịch sử scheduler
```sql
CREATE TABLE aud_scheduler_runs (
    id             CHAR(36)  NOT NULL,
    started_at     DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    finished_at    DATETIME  NULL,
    records_found  INT       NOT NULL DEFAULT 0,
    records_sent   INT       NOT NULL DEFAULT 0,
    records_failed INT       NOT NULL DEFAULT 0,
    status         ENUM('running','completed','failed') NOT NULL DEFAULT 'running',
    error_message  TEXT      NULL,
    PRIMARY KEY (id),
    INDEX idx_started_at (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## IV. CÁCH MODULE GHI VÀO QUEUE

```php
// Ghi trong cùng DB transaction với nghiệp vụ
DB::table('aud_module_queue')->insert([
    'id'            => Str::uuid(),
    'module'        => 'sal',
    'action'        => 'create',
    'resource_type' => 'sal_sales_invoices',
    'resource_id'   => $invoice->id,
    'resource_code' => $invoice->document_number,
    'new_values'    => json_encode($invoice->toAuditArray()),
    'user_id'       => auth()->id(),
    'username'      => auth()->user()->username,
    'branch_id'     => $invoice->branch_id,
    'ip_address'    => request()->ip(),
    'status'        => 'pending',
    'created_at'    => now(),
]);
```

---

## V. SCHEDULER ALGORITHM

```sql
-- Bước 1: Lấy batch pending
SELECT * FROM aud_module_queue
WHERE status = 'pending'
   OR (status = 'failed' AND next_retry_at <= NOW())
ORDER BY created_at ASC
LIMIT 500;

-- Bước 2: Với mỗi record — ghi vào aud_logs
INSERT INTO aud_logs (id, queue_id, module, action, ...)
SELECT UUID(), q.id, q.module, q.action, ...
FROM aud_module_queue q WHERE q.id = :queue_id;

-- Bước 3: Ghi field changes
INSERT INTO aud_field_changes (...)
SELECT ... FROM JSON_TABLE(q.old_values, ...) ...

-- Bước 4: Cập nhật queue
UPDATE aud_module_queue
SET status='sent', audit_log_id=:log_id, sent_at=NOW(),
    attempts=attempts+1, last_attempt_at=NOW()
WHERE id = :queue_id;
```

---

## VI. QUERY MONITORING

```sql
-- Queue đang pending (cần xử lý)
SELECT module, COUNT(*) pending, MIN(created_at) oldest
FROM aud_module_queue WHERE status='pending'
GROUP BY module;

-- Records failed (cần can thiệp)
SELECT id, module, resource_type, resource_code, attempts, error_message
FROM aud_module_queue WHERE status='failed'
ORDER BY last_attempt_at DESC;

-- Hoạt động gần đây của user
SELECT module, action, resource_type, resource_code, action_at
FROM aud_logs
WHERE user_id = :uid
ORDER BY action_at DESC LIMIT 50;
```

---

## VII. PURGE POLICY

```sql
-- Xóa queue đã sent sau 30 ngày
DELETE FROM aud_module_queue
WHERE status='sent' AND sent_at < DATE_SUB(NOW(), INTERVAL 30 DAY);

-- Archive aud_logs cũ hơn 2 năm
INSERT INTO aud_logs_archive SELECT * FROM aud_logs
WHERE action_at < DATE_SUB(NOW(), INTERVAL 2 YEAR);
DELETE FROM aud_logs WHERE action_at < DATE_SUB(NOW(), INTERVAL 2 YEAR);
```
