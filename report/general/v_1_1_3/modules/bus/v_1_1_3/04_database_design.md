# MODULE BUS — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** Cập nhật bus_event_queue thêm idempotency_key, next_retry_at, max_attempts; thêm bus_processed_events

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1 |
|------|-----------------|
| `bus_event_queue` | Thêm `idempotency_key`, `next_retry_at`, `max_attempts`, status `dead` |
| `bus_processed_events` | **Mới** — tracking idempotency |

---

## II. THIẾT KẾ CHI TIẾT

### `bus_event_queue` *(cập nhật)*
```sql
CREATE TABLE bus_event_queue (
    id               CHAR(36)     NOT NULL,
    event_type       VARCHAR(100) NOT NULL
                     COMMENT 'INVOICE_POSTED, INVOICE_CANCELLED, PAYROLL_POSTED, STOCK_NEGATIVE...',
    idempotency_key  CHAR(64)     NOT NULL
                     COMMENT 'SHA256(event_type + source_id) — đảm bảo không xử lý trùng',
    source_module    VARCHAR(50)  NOT NULL COMMENT 'sal, pur, inv, fnd, prl, shp',
    source_id        CHAR(36)     NOT NULL COMMENT 'ID của bản ghi nguồn',
    source_type      VARCHAR(100) NOT NULL COMMENT 'Tên bảng nguồn',
    payload          JSON         NOT NULL COMMENT 'Dữ liệu sự kiện (payment_method, amount...)',
    status           ENUM('pending','processing','done','failed','dead')
                     NOT NULL DEFAULT 'pending'
                     COMMENT 'pending=chờ; processing=đang xử lý; done=xong; failed=lỗi tạm; dead=lỗi vĩnh viễn',
    attempts         TINYINT      NOT NULL DEFAULT 0 COMMENT 'Số lần đã xử lý',
    max_attempts     TINYINT      NOT NULL DEFAULT 10 COMMENT 'Tối đa bao nhiêu lần trước khi dead',
    next_retry_at    DATETIME     NULL COMMENT 'Thời điểm retry tiếp theo (exponential backoff)',
    processed_at     DATETIME     NULL,
    error_message    TEXT         NULL COMMENT 'Lỗi của lần xử lý gần nhất',
    branch_id        CHAR(36)     NOT NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uk_idempotency (idempotency_key),
    INDEX idx_status       (status, next_retry_at),
    INDEX idx_event_type   (event_type, status),
    INDEX idx_source       (source_type, source_id),
    INDEX idx_branch       (branch_id, status),
    INDEX idx_created      (created_at),
    CONSTRAINT fk_beq_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `bus_processed_events` *(MỚI — idempotency registry)*
```sql
CREATE TABLE bus_processed_events (
    idempotency_key  CHAR(64)     NOT NULL,
    event_queue_id   CHAR(36)     NOT NULL,
    handler_module   VARCHAR(50)  NOT NULL COMMENT 'Module đã xử lý: inv, acc, fnd, ntf',
    processed_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    result           TEXT         NULL COMMENT 'Kết quả xử lý (document_id tạo ra...)',

    PRIMARY KEY (idempotency_key, handler_module),
    INDEX idx_queue_id    (event_queue_id),
    INDEX idx_processed   (processed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. STORED PROCEDURE XỬ LÝ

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

-- Lấy batch event để xử lý (dùng SKIP LOCKED tránh race condition)
-- Chạy trong application code với transaction
SELECT id, event_type, idempotency_key, source_module, source_id, payload, branch_id
FROM bus_event_queue
WHERE status = 'pending'
  AND (next_retry_at IS NULL OR next_retry_at <= NOW())
ORDER BY created_at ASC
LIMIT 50
FOR UPDATE SKIP LOCKED;
```

---

## IV. INDEXES CHO MONITORING

```sql
-- Index hỗ trợ dashboard monitoring
ALTER TABLE bus_event_queue
  ADD INDEX idx_monitoring (status, created_at),
  ADD INDEX idx_dead       (status, branch_id) COMMENT 'Tìm dead events theo chi nhánh';

-- Query dashboard
SELECT
    status,
    COUNT(*)            AS total,
    AVG(attempts)       AS avg_attempts,
    MIN(created_at)     AS oldest_event,
    MAX(created_at)     AS newest_event
FROM bus_event_queue
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
GROUP BY status;
```

---

## V. MIGRATION TỪ V1.1

```sql
-- 1. Cập nhật bus_event_queue
ALTER TABLE bus_event_queue
  ADD COLUMN idempotency_key  CHAR(64) NULL AFTER id,
  ADD COLUMN max_attempts     TINYINT  NOT NULL DEFAULT 10 AFTER attempts,
  ADD COLUMN next_retry_at    DATETIME NULL,
  MODIFY COLUMN status ENUM('pending','processing','done','failed','dead')
    NOT NULL DEFAULT 'pending',
  ADD UNIQUE KEY uk_idempotency (idempotency_key),
  ADD INDEX idx_status (status, next_retry_at);

-- 2. Backfill idempotency_key cho dữ liệu cũ
UPDATE bus_event_queue
SET idempotency_key = SHA2(CONCAT(event_type, source_id), 256)
WHERE idempotency_key IS NULL;

-- 3. Tạo bảng mới
CREATE TABLE bus_processed_events (...);
```
