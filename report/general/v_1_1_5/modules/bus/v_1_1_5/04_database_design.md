# MODULE BUS — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.2:**
- `bus_event_queue`: thêm `processing_started_at`, `worker_id`
- Index bổ sung cho stale lock cleanup và worker monitoring
- Stored procedure `sp_cleanup_stale_locks` (mới)

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1.2 |
|------|---------------------|
| `bus_event_queue` | **Cập nhật** — thêm `processing_started_at`, `worker_id` |
| `bus_processed_events` | Không đổi |

---

## II. THIẾT KẾ CHI TIẾT

### `bus_event_queue` *(cập nhật — thêm processing_started_at, worker_id)*
```sql
CREATE TABLE bus_event_queue (
    id                    CHAR(36)     NOT NULL,
    event_type            VARCHAR(100) NOT NULL
                          COMMENT 'INVOICE_POSTED, PAYROLL_POSTED, STOCK_ISSUE_CONFIRMED...',
    idempotency_key       CHAR(64)     NOT NULL
                          COMMENT 'SHA256(event_type + source_id) — đảm bảo không xử lý trùng',
    source_module         VARCHAR(50)  NOT NULL COMMENT 'sal, pur, inv, fnd, prl, shp',
    source_id             CHAR(36)     NOT NULL COMMENT 'ID của bản ghi nguồn',
    source_type           VARCHAR(100) NOT NULL COMMENT 'Tên bảng nguồn',
    payload               JSON         NOT NULL COMMENT 'Dữ liệu sự kiện',
    status                ENUM('pending','processing','done','failed','dead')
                          NOT NULL DEFAULT 'pending'
                          COMMENT 'pending=chờ; processing=đang xử lý; done=xong; failed=lỗi tạm; dead=lỗi vĩnh viễn',
    attempts              TINYINT      NOT NULL DEFAULT 0 COMMENT 'Số lần đã xử lý',
    max_attempts          TINYINT      NOT NULL DEFAULT 10,
    next_retry_at         DATETIME     NULL COMMENT 'Thời điểm retry tiếp theo',
    processing_started_at DATETIME     NULL
                          COMMENT 'MỚI v1.1.5: Thời điểm worker bắt đầu xử lý; dùng để detect stale lock',
    worker_id             VARCHAR(100) NULL
                          COMMENT 'MỚI v1.1.5: Định danh worker đang xử lý (hostname:PID); NULL khi không processing',
    processed_at          DATETIME     NULL COMMENT 'Thời điểm xử lý thành công (status=done)',
    error_message         TEXT         NULL COMMENT 'Lỗi của lần xử lý gần nhất',
    branch_id             CHAR(36)     NOT NULL,
    created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uk_idempotency (idempotency_key),
    INDEX idx_status          (status, next_retry_at),
    INDEX idx_event_type      (event_type, status),
    INDEX idx_source          (source_type, source_id),
    INDEX idx_branch          (branch_id, status),
    INDEX idx_created         (created_at),
    INDEX idx_stale_lock      (status, processing_started_at),  -- MỚI: cho stale lock query
    INDEX idx_worker          (worker_id, status),              -- MỚI: monitor per-worker
    CONSTRAINT fk_beq_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `bus_processed_events` *(không đổi)*
```sql
CREATE TABLE bus_processed_events (
    idempotency_key CHAR(64)     NOT NULL,
    event_queue_id  CHAR(36)     NOT NULL,
    handler_module  VARCHAR(50)  NOT NULL COMMENT 'Module đã xử lý: inv, acc, fnd, ntf',
    processed_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    result          TEXT         NULL COMMENT 'Kết quả xử lý (document_id tạo ra...)',

    PRIMARY KEY (idempotency_key, handler_module),
    INDEX idx_queue_id  (event_queue_id),
    INDEX idx_processed (processed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. STORED PROCEDURES VÀ FUNCTIONS

```sql
-- Tính next_retry_at theo exponential backoff
DELIMITER //
CREATE FUNCTION fn_next_retry_at(attempt TINYINT)
RETURNS DATETIME DETERMINISTIC
BEGIN
    DECLARE delay_minutes INT;
    SET delay_minutes = CASE
        WHEN attempt <= 1  THEN 1
        WHEN attempt = 2   THEN 2
        WHEN attempt = 3   THEN 4
        WHEN attempt = 4   THEN 8
        WHEN attempt = 5   THEN 16
        ELSE 30
    END;
    RETURN DATE_ADD(NOW(), INTERVAL delay_minutes MINUTE);
END //
DELIMITER ;
```

```sql
-- Stale lock cleanup (MỚI v1.1.5)
-- Chạy đầu mỗi lần scheduler tick, trước khi pick batch
DELIMITER //
CREATE PROCEDURE sp_cleanup_stale_locks(
    IN p_stale_minutes INT  -- Mặc định 5
)
BEGIN
    UPDATE bus_event_queue
    SET
        status                = 'pending',
        processing_started_at = NULL,
        worker_id             = NULL,
        error_message         = CONCAT(
            '[Stale lock cleared at ', NOW(), ']',
            ' was held by worker: ', COALESCE(worker_id, 'unknown'),
            ' since ', COALESCE(processing_started_at, 'unknown'),
            IF(error_message IS NOT NULL, CONCAT('. Previous error: ', LEFT(error_message, 200)), '')
        )
    WHERE status = 'processing'
      AND processing_started_at < DATE_SUB(NOW(), INTERVAL p_stale_minutes MINUTE);

    -- Trả về số lượng stale locks đã cleanup
    SELECT ROW_COUNT() AS stale_locks_cleared;
END //
DELIMITER ;
```

```sql
-- Lấy batch event để xử lý (dùng SKIP LOCKED — non-stacking)
-- Gọi trong application code với explicit transaction
-- p_worker_id: định danh worker (e.g., 'web-01:12345')
DELIMITER //
CREATE PROCEDURE sp_pick_event_batch(
    IN p_worker_id  VARCHAR(100),
    IN p_batch_size INT  -- Mặc định 50
)
BEGIN
    -- Bước 1: SELECT với SKIP LOCKED
    CREATE TEMPORARY TABLE tmp_picked_events AS
    SELECT id
    FROM bus_event_queue
    WHERE status = 'pending'
      AND (next_retry_at IS NULL OR next_retry_at <= NOW())
    ORDER BY created_at ASC
    LIMIT p_batch_size
    FOR UPDATE SKIP LOCKED;

    -- Bước 2: UPDATE status + ghi worker tracking
    UPDATE bus_event_queue beq
    INNER JOIN tmp_picked_events tmp ON beq.id = tmp.id
    SET
        beq.status                = 'processing',
        beq.processing_started_at = NOW(),
        beq.worker_id             = p_worker_id;

    -- Trả về các event đã pick
    SELECT beq.*
    FROM bus_event_queue beq
    INNER JOIN tmp_picked_events tmp ON beq.id = tmp.id;

    DROP TEMPORARY TABLE tmp_picked_events;
END //
DELIMITER ;
```

---

## IV. MIGRATION TỪ V1.1.2

```sql
-- 1. Thêm cột mới vào bus_event_queue
ALTER TABLE bus_event_queue
  ADD COLUMN processing_started_at DATETIME NULL
      COMMENT 'Thời điểm worker bắt đầu xử lý; dùng để detect stale lock'
      AFTER next_retry_at,
  ADD COLUMN worker_id VARCHAR(100) NULL
      COMMENT 'Định danh worker đang xử lý (hostname:PID)'
      AFTER processing_started_at;

-- 2. Thêm indexes mới
ALTER TABLE bus_event_queue
  ADD INDEX idx_stale_lock (status, processing_started_at),
  ADD INDEX idx_worker     (worker_id, status);

-- 3. Backfill (dữ liệu cũ không có processing_started_at/worker_id → NULL là ổn)
-- Không cần UPDATE vì NULL là giá trị hợp lệ khi status != 'processing'

-- 4. Tạo stored procedures
-- sp_cleanup_stale_locks và sp_pick_event_batch như định nghĩa trên

-- 5. Cleanup events bị kẹt ở 'processing' từ trước migration
UPDATE bus_event_queue
SET status = 'pending', processing_started_at = NULL, worker_id = NULL,
    error_message = '[Migration v1.1.5] Reset stale processing events'
WHERE status = 'processing';
```

---

## V. QUERY MẪU

### Dashboard trạng thái queue

```sql
SELECT
    status,
    COUNT(*)               AS total,
    AVG(attempts)          AS avg_attempts,
    MIN(created_at)        AS oldest_event,
    MAX(created_at)        AS newest_event,
    SUM(CASE WHEN processing_started_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE)
             THEN 1 ELSE 0 END) AS stale_count  -- MỚI
FROM bus_event_queue
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
GROUP BY status;
```

### Theo dõi workers đang hoạt động (MỚI v1.1.5)

```sql
SELECT
    worker_id,
    COUNT(*)               AS events_in_progress,
    MIN(processing_started_at) AS oldest_start,
    MAX(processing_started_at) AS newest_start,
    TIMESTAMPDIFF(SECOND, MIN(processing_started_at), NOW()) AS max_duration_sec
FROM bus_event_queue
WHERE status = 'processing'
GROUP BY worker_id
ORDER BY max_duration_sec DESC;
```

### Tìm stale locks

```sql
SELECT
    id, event_type, worker_id, processing_started_at,
    TIMESTAMPDIFF(MINUTE, processing_started_at, NOW()) AS minutes_held,
    attempts, error_message
FROM bus_event_queue
WHERE status = 'processing'
  AND processing_started_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE)
ORDER BY processing_started_at ASC;
```

### Throughput theo event_type (hiệu năng)

```sql
SELECT
    event_type,
    COUNT(*)               AS total_processed,
    AVG(TIMESTAMPDIFF(SECOND, created_at, processed_at)) AS avg_latency_sec,
    MAX(TIMESTAMPDIFF(SECOND, created_at, processed_at)) AS max_latency_sec,
    AVG(attempts)          AS avg_attempts
FROM bus_event_queue
WHERE status = 'done'
  AND processed_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
GROUP BY event_type
ORDER BY total_processed DESC;
```
