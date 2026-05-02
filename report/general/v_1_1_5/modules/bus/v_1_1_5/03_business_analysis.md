# MODULE BUS — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.2:** Atomic handler transactions; stale lock cleanup; worker tracking

---

## I. PHÂN TÍCH VẤN ĐỀ VÀ GIẢI PHÁP

### 1.1 Vấn đề từ v1.1.2 → v1.1.5

| # | Vấn đề trong v1.1.2 | Mức độ | Giải pháp v1.1.5 |
|---|---------------------|:------:|------------------|
| 1 | Handler có thể commit một phần → trạng thái dở | 🔴 | Atomic handler transaction — hoặc thành công toàn bộ hoặc rollback |
| 2 | Không biết event bị kẹt bởi worker nào | 🟡 | `worker_id` ghi khi pick event |
| 3 | Không biết event bị kẹt bao lâu | 🟡 | `processing_started_at` ghi khi bắt đầu xử lý |
| 4 | Worker crash → event kẹt ở `processing` mãi | 🔴 | Stale lock cleanup: reset về `pending` sau 5 phút |
| 5 | Không có cơ chế đảm bảo non-stacking | 🟡 | `SELECT FOR UPDATE SKIP LOCKED` đảm bảo tại mọi thời điểm |

### 1.2 Vấn đề giao tiếp cross-module trước v1.1

```
Trước BUS: Module gọi trực tiếp module khác (tight coupling)
  [SAL] ghi sổ hóa đơn:
    salService.postInvoice()
    → stockService.createIssue()     ← Nếu fail: rollback SAL
    → accountingService.createEntry() ← Nếu fail: rollback SAL và INV
    → auditService.log()              ← Nếu fail: rollback tất cả

Vấn đề:
  - SAL phải biết về INV, ACC, AUD → coupled
  - Failure trong module phụ → fail nghiệp vụ chính
  - Không thể thêm module mới mà không sửa SAL
```

### 1.3 Giải pháp bus_event_queue + atomic handlers (v1.1.5)

```
[SAL] ghi sổ hóa đơn:
  salService.postInvoice()
  → INSERT bus_event_queue {INVOICE_POSTED}  ← Trong cùng TX nghiệp vụ
  COMMIT  ← SAL thành công, bất kể INV/ACC làm gì

[Scheduler sau đó, mỗi 30 giây]:
  ① Dọn stale locks
  ② FOR UPDATE SKIP LOCKED → pick 50 events
  ③ Cho mỗi event, với mỗi handler:
     BEGIN TX_HANDLER                   ← Atomic
       handler.process(event)           ← Toàn bộ nghiệp vụ
       INSERT bus_processed_events      ← Idempotency
     COMMIT hoặc ROLLBACK TX_HANDLER
```

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-BUS-01: Publish event trong business TX

```
[SAL module, khi ghi sổ hóa đơn]:
BEGIN TX_BUSINESS
  UPDATE sal_sales_invoices SET is_posted=1, status=2 WHERE id = :invoice_id
  INSERT sal_customer_receivables (...)
  INSERT bus_event_queue {
    event_type     = 'INVOICE_POSTED',
    idempotency_key = SHA2(CONCAT('INVOICE_POSTED', :invoice_id), 256),
    source_module  = 'sal',
    source_id      = :invoice_id,
    source_type    = 'sal_sales_invoices',
    payload        = JSON {invoice_id, customer_id, total_amount, payment_method},
    status         = 'pending',
    branch_id      = :branch_id
  }
COMMIT TX_BUSINESS

-- Nếu TX fail: event không tồn tại → consistent
-- Nếu TX commit: event chắc chắn trong queue → eventually xử lý
```

### UC-BUS-02: Scheduler dispatch events

```
Cron: mỗi 30 giây

Step 1 — Stale lock cleanup:
  UPDATE bus_event_queue
  SET status='pending', processing_started_at=NULL, worker_id=NULL,
      error_message=CONCAT('Stale lock cleared; was: ', worker_id)
  WHERE status='processing'
    AND processing_started_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE)

Step 2 — Pick batch:
  BEGIN TX_PICK
    SELECT id FROM bus_event_queue
    WHERE status='pending'
      AND (next_retry_at IS NULL OR next_retry_at <= NOW())
    ORDER BY created_at ASC LIMIT 50
    FOR UPDATE SKIP LOCKED

    UPDATE bus_event_queue
    SET status='processing',
        processing_started_at = NOW(),
        worker_id = :worker_id   -- e.g., 'web-01:12345'
    WHERE id IN (:ids)
  COMMIT TX_PICK

Step 3 — Process each event:
  FOR EACH event:
    handlers = REGISTRY[event.event_type]
    errors = {}

    FOR EACH handler IN handlers:
      -- Idempotency check
      IF EXISTS bus_processed_events WHERE key=:key AND module=handler.module:
        CONTINUE

      -- Atomic execution
      BEGIN TX_HANDLER
      TRY:
        handler.execute(event)
        INSERT bus_processed_events(key, event.id, handler.module)
        COMMIT TX_HANDLER
      CATCH err:
        ROLLBACK TX_HANDLER
        errors[handler.module] = err.message

    -- Update event status
    IF errors is empty:
      UPDATE bus_event_queue SET status='done', processed_at=NOW() WHERE id=event.id
    ELSE:
      new_attempts = event.attempts + 1
      IF new_attempts >= event.max_attempts:
        UPDATE bus_event_queue
        SET status='dead', attempts=new_attempts,
            error_message=JSON(errors), worker_id=NULL
        WHERE id=event.id
        INSERT ntf_notifications (alert admin)
      ELSE:
        UPDATE bus_event_queue
        SET status='pending', attempts=new_attempts,
            next_retry_at=fn_next_retry_at(new_attempts),
            error_message=JSON(errors),
            processing_started_at=NULL, worker_id=NULL
        WHERE id=event.id
```

### UC-BUS-03: Handler idempotent atomically (INV nhận INVOICE_POSTED)

```
BEGIN TX_HANDLER
  -- Idempotency check (trong TX)
  IF EXISTS(SELECT 1 FROM bus_processed_events
            WHERE idempotency_key = event.idempotency_key
              AND handler_module = 'inv'):
    ROLLBACK; RETURN  -- Skip

  invoice_id = event.payload.invoice_id

  -- Idempotency check nghiệp vụ
  IF EXISTS(SELECT 1 FROM inv_stock_issues
            WHERE source_type='sal_sales_invoices' AND source_id=invoice_id):
    -- Đã tạo phiếu xuất, chỉ cần ghi bus_processed_events
    INSERT bus_processed_events(event.idempotency_key, event.id, 'inv')
    COMMIT; RETURN

  -- Xử lý nghiệp vụ
  issue_id = INSERT inv_stock_issues {source_type='sal_sales_invoices', source_id=invoice_id}
  FOR EACH line IN getInvoiceLines(invoice_id):
    INSERT inv_stock_issue_lines
    UPDATE inv_warehouse_inventory SET qty -= line.qty WHERE product_id=? FOR UPDATE

  INSERT bus_event_queue {STOCK_ISSUE_CONFIRMED, issue_id}  -- Phát event tiếp theo
  INSERT bus_processed_events(event.idempotency_key, event.id, 'inv')
COMMIT TX_HANDLER
-- Nếu bất kỳ bước nào fail: ROLLBACK toàn bộ → không có trạng thái dở
```

### UC-BUS-04: Stale lock cleanup (BUS-08 — MỚI v1.1.5)

```
Trigger: đầu mỗi lần scheduler chạy

Phát hiện stale:
  SELECT id, worker_id, processing_started_at,
         TIMESTAMPDIFF(MINUTE, processing_started_at, NOW()) AS minutes_held
  FROM bus_event_queue
  WHERE status = 'processing'
    AND processing_started_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE)

Cleanup:
  UPDATE bus_event_queue
  SET status = 'pending',
      processing_started_at = NULL,
      worker_id = NULL,
      error_message = CONCAT('[Stale lock] Held by ', worker_id,
                             ' since ', processing_started_at,
                             '. Reset at ', NOW())
  WHERE id IN (:stale_ids)

Kết quả:
  - Event trở về 'pending' với error_message mô tả stale
  - attempts KHÔNG tăng (stale lock không phải lần xử lý thất bại)
  - Idempotency đảm bảo không xử lý trùng dù handler đã chạy một phần
```

### UC-BUS-05: Re-queue dead event (Admin)

```
Actor: Admin (permission: bus.event.requeue)

Steps:
  1. Xem danh sách: SELECT * FROM bus_event_queue WHERE status='dead'
  2. Xem lỗi: error_message, attempts, last handler errors
  3. Điều tra và fix nguyên nhân (code bug, data issue...)
  4. Re-queue:
     UPDATE bus_event_queue
     SET status='pending',
         attempts=0,
         next_retry_at=NULL,
         error_message=CONCAT('[Re-queued by admin at ', NOW(), '] ', error_message),
         worker_id=NULL,
         processing_started_at=NULL
     WHERE id = :event_id
  5. Event sẽ được pick bởi scheduler lần chạy tiếp theo
```

---

## III. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Worker crash giữa chừng → stale lock | 🔴 | Stale lock cleanup sau 5 phút; atomic TX đảm bảo không dở dang |
| Event bị xử lý 2 lần (at-least-once) | 🟡 | Idempotency key trong bus_processed_events |
| Handler không atomic → trạng thái dở | 🔴 | Quy tắc bắt buộc: mọi handler phải dùng BEGIN/COMMIT/ROLLBACK |
| Scheduler không chạy → event tồn đọng | 🔴 | Alert khi pending > 100 hoặc oldest > 10 phút |
| Event ordering (POSTED trước CANCELLED) | 🟡 | Handler kiểm tra trạng thái nguồn trước khi xử lý |
| 2 worker cùng pick 1 event | 🟡 | SELECT FOR UPDATE SKIP LOCKED ngăn chặn hoàn toàn |
| Dead letter event bị bỏ qua | 🟡 | Alert khi status='dead' > 0; dashboard hiển thị rõ |
| STALE_LOCK_TIMEOUT quá ngắn (false positive) | 🟡 | Timeout 5 phút >> thời gian xử lý bình thường; monitor p95 processing time |
