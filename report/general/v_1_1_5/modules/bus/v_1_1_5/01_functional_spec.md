# MODULE BUS — ĐẶC TẢ CHỨC NĂNG (Business Event Queue)
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.2:**
- Handler thực thi trong atomic transaction (BEGIN/COMMIT/ROLLBACK riêng từng handler)
- Thêm `processing_started_at` và `worker_id` vào `bus_event_queue`
- Cơ chế dọn dẹp stale lock: event bị kẹt ở `processing` quá 5 phút → reset về `pending`
- Non-stacking guarantee: đảm bảo không có 2 worker xử lý cùng 1 event

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Sự kiện (Event)** | Thông báo rằng một nghiệp vụ đã xảy ra; ví dụ: INVOICE_POSTED, PAYROLL_POSTED |
| **Event Queue** | Hàng đợi lưu trữ các sự kiện chưa được xử lý |
| **Event Handler** | Module lắng nghe và xử lý một loại sự kiện cụ thể (INV handler cho INVOICE_POSTED) |
| **Eventual Consistency** | Trạng thái nhất quán cuối cùng sau khi tất cả sự kiện được xử lý; các module có thể tạm thời không đồng bộ nhưng sẽ đồng bộ sau khi xử lý xong |
| **Idempotency** | Tính bất biến: xử lý cùng 1 sự kiện nhiều lần cho cùng 1 kết quả; tránh tạo chứng từ trùng lặp |
| **Idempotency Key** | Khóa unique mỗi sự kiện; handler kiểm tra trước khi xử lý để tránh xử lý lại |
| **At-least-once Delivery** | Đảm bảo mỗi sự kiện được xử lý ít nhất 1 lần; có thể nhiều lần (cần idempotency) |
| **Dead Letter Queue (DLQ)** | Sự kiện thất bại sau max_attempts lần; status='dead'; cần xử lý thủ công |
| **Retry Backoff** | Chiến lược chờ tăng dần giữa các lần thử lại; tránh quá tải hệ thống |
| **Atomic Handler** | Handler thực thi toàn bộ nghiệp vụ trong 1 transaction riêng; hoặc thành công toàn bộ hoặc rollback toàn bộ |
| **Stale Lock** | Event kẹt ở status='processing' quá lâu do worker crash; cần cleanup để retry |
| **Worker ID** | Định danh của worker instance đang xử lý event; dùng để dọn stale lock và debug |
| **Non-stacking** | Đảm bảo tại mọi thời điểm chỉ có 1 worker xử lý 1 event (via SELECT FOR UPDATE SKIP LOCKED) |

---

## II. TỔNG QUAN

Module BUS cung cấp cơ chế hàng đợi sự kiện để đảm bảo các nghiệp vụ liên module đều được thực hiện đúng và đủ.

**Điểm mới v1.1.5:**

1. **Atomic Handler Transactions:**
   - Mỗi handler bao nghiệp vụ của mình trong BEGIN/COMMIT/ROLLBACK riêng
   - Nếu handler fail → rollback toàn bộ thay đổi của handler đó; không để lại trạng thái dở
   - Dữ liệu nhất quán ở mọi thời điểm, kể cả khi handler bị gián đoạn giữa chừng

2. **processing_started_at + worker_id:**
   - `processing_started_at`: thời điểm worker bắt đầu xử lý event
   - `worker_id`: định danh worker instance (hostname + PID)
   - Dùng để phát hiện stale locks và debug performance

3. **Stale Lock Cleanup:**
   - Scheduler chạy định kỳ: reset event kẹt ở `processing` quá `STALE_LOCK_TIMEOUT` (mặc định 5 phút) về `pending`
   - Tránh event bị "treo" mãi mãi nếu worker crash

4. **Non-stacking Guarantee:**
   - `SELECT FOR UPDATE SKIP LOCKED` đảm bảo mỗi event chỉ được 1 worker pick up tại bất kỳ thời điểm nào
   - `worker_id` ghi lại để audit ai đang xử lý

---

## III. DANH SÁCH CHỨC NĂNG

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| BUS-01 | Phát sự kiện | Module phát event vào bus_event_queue trong cùng DB transaction |
| BUS-02 | Xử lý sự kiện | Scheduler đọc queue → dispatch đến handlers với atomic transaction |
| BUS-03 | Retry thất bại | Tự động retry với exponential backoff |
| BUS-04 | Dead Letter Queue | Sự kiện thất bại quá nhiều lần → chuyển status=dead |
| BUS-05 | Re-queue sự kiện dead | Admin re-queue sự kiện để thử lại |
| BUS-06 | Xem lịch sử sự kiện | Tra cứu theo event_type / source / status |
| BUS-07 | Giám sát queue | Dashboard trạng thái queue |
| BUS-08 | Dọn dẹp stale lock | **MỚI** — Scheduler reset event kẹt `processing` > 5 phút |

---

## IV. LUỒNG XỬ LÝ

### 4.1 Phát sự kiện (trong DB transaction nghiệp vụ)

```sql
BEGIN TRANSACTION;
  -- Nghiệp vụ chính (ví dụ: post hóa đơn bán)
  UPDATE sal_sales_invoices SET is_posted = 1, ... WHERE id = :invoice_id;
  INSERT INTO sal_customer_receivables (...);

  -- Phát sự kiện (trong cùng TX → đảm bảo atomic)
  INSERT INTO bus_event_queue (
    id, event_type, idempotency_key, source_module, source_id, source_type,
    payload, status, branch_id
  ) VALUES (
    UUID(),
    'INVOICE_POSTED',
    SHA2(CONCAT('INVOICE_POSTED', :invoice_id), 256),
    'sal', :invoice_id, 'sal_sales_invoices',
    JSON_OBJECT('payment_method', :pm, 'total', :total),
    'pending', :branch_id
  );
COMMIT;
-- Nếu TX fail: event không tồn tại → consistent
```

### 4.2 Scheduler dispatch events (Atomic Handler — v1.1.5)

```
Cron: */30 * * * * * (mỗi 30 giây)

Bước 1: Dọn stale locks (BUS-08 — MỚI v1.1.5)
  UPDATE bus_event_queue
  SET status = 'pending',
      processing_started_at = NULL,
      worker_id = NULL
  WHERE status = 'processing'
    AND processing_started_at < NOW() - INTERVAL 5 MINUTE;

Bước 2: Pick batch (FOR UPDATE SKIP LOCKED → non-stacking)
  BEGIN TX_PICK:
    SELECT id, event_type, idempotency_key, payload, branch_id
    FROM bus_event_queue
    WHERE status = 'pending'
      AND (next_retry_at IS NULL OR next_retry_at <= NOW())
    ORDER BY created_at ASC
    LIMIT 50
    FOR UPDATE SKIP LOCKED;

    UPDATE bus_event_queue
    SET status = 'processing',
        processing_started_at = NOW(),   -- MỚI v1.1.5
        worker_id = :this_worker_id      -- MỚI v1.1.5
    WHERE id IN (:batch_ids);
  COMMIT TX_PICK;

Bước 3: Xử lý từng event (Atomic per handler — MỚI v1.1.5)
  FOR EACH event IN batch:
    handlers = REGISTRY[event.event_type]
    all_success = true

    FOR EACH handler IN handlers:
      -- Kiểm tra idempotency
      IF EXISTS(SELECT 1 FROM bus_processed_events
                WHERE idempotency_key = event.idempotency_key
                  AND handler_module = handler.module):
        CONTINUE  -- Đã xử lý, bỏ qua

      BEGIN TX_HANDLER:              -- Atomic transaction cho từng handler
        TRY:
          handler.process(event)     -- Toàn bộ nghiệp vụ của handler
          INSERT bus_processed_events(
            idempotency_key, event_queue_id, handler_module, processed_at
          )
          COMMIT TX_HANDLER
        CATCH:
          ROLLBACK TX_HANDLER        -- Rollback toàn bộ nếu fail
          all_success = false
          error_messages[handler.module] = exception.message

    BEGIN TX_UPDATE:
      IF all_success:
        UPDATE bus_event_queue
        SET status='done', processed_at=NOW(),
            processing_started_at=processing_started_at  -- giữ nguyên để audit
        WHERE id = event.id;
      ELSE:
        event.attempts += 1
        IF event.attempts >= event.max_attempts:
          UPDATE bus_event_queue
          SET status='dead', error_message=:joined_errors,
              worker_id=NULL
          WHERE id = event.id;
          INSERT ntf_notifications (ALERT cho admin)
        ELSE:
          backoff = fn_next_retry_at(event.attempts)
          UPDATE bus_event_queue
          SET status='pending', next_retry_at=backoff,
              attempts=event.attempts, error_message=:joined_errors,
              processing_started_at=NULL, worker_id=NULL
          WHERE id = event.id;
    COMMIT TX_UPDATE;
```

### 4.3 Exponential Backoff Schedule

```
Attempt 1: ngay lập tức (no wait)
Attempt 2: sau 1 phút
Attempt 3: sau 2 phút
Attempt 4: sau 4 phút
Attempt 5: sau 8 phút
Attempt 6: sau 16 phút
Attempt 7+: sau 30 phút (cố định)
Max attempts: 10 → chuyển sang DLQ (status='dead')
```

### 4.4 Stale Lock Cleanup (BUS-08 — MỚI v1.1.5)

```
Trigger: đầu mỗi lần scheduler chạy (trước bước pick batch)

Logic:
  UPDATE bus_event_queue
  SET status = 'pending',
      processing_started_at = NULL,
      worker_id = NULL,
      error_message = CONCAT('Stale lock cleared at ', NOW(),
                             '; was held by worker: ', worker_id)
  WHERE status = 'processing'
    AND processing_started_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE);

Khi nào xảy ra stale lock:
  - Worker crash giữa chừng (OOM, network drop, kill -9)
  - DB connection timeout không commit/rollback
  - Deadlock không được detect

Sau khi cleanup:
  - Event về trạng thái 'pending' → sẽ được pick lại bởi worker khác
  - Idempotency key trong bus_processed_events đảm bảo không xử lý trùng
```

---

## V. DANH SÁCH SỰ KIỆN VÀ HANDLERS

| Event Type | Phát từ | Handler INV | Handler ACC | Handler FND | Handler NTF |
|-----------|---------|:-----------:|:-----------:|:-----------:|:-----------:|
| INVOICE_POSTED (cash) | SAL | Xuất kho | Dr 111 Cr 5111 | Phiếu thu | ✅ |
| INVOICE_POSTED (credit) | SAL | Xuất kho | Dr 131 Cr 5111 | — | ✅ |
| INVOICE_POSTED (bank) | SAL | Xuất kho | Dr 112 Cr 5111 | Phiếu thu NH | ✅ |
| SALE_SERVICE_CREDIT | SAL | — | Dr 131 Cr 5113 | — | ✅ |
| SALE_SERVICE_CASH | SAL | — | Dr 111 Cr 5113 | Phiếu thu | ✅ |
| INVOICE_CANCELLED | SAL | Reversal xuất kho | Đảo bút toán | Hủy phiếu thu | ✅ |
| PURCHASE_INVOICE_POSTED (credit) | PUR | Nhập kho | Dr 156 Cr 331 | — | ✅ |
| PURCHASE_INVOICE_POSTED (cash) | PUR | Nhập kho | Dr 156 Cr 111 | Phiếu chi | ✅ |
| STOCK_RECEIPT_CONFIRMED | INV | — | Dr 156 Cr 331/111 | — | — |
| STOCK_ISSUE_CONFIRMED | INV | — | Dr 632 Cr 156 | — | — |
| STOCK_RECEIPT_REVERSED | INV | — | Đảo Dr/Cr 156 | — | — |
| STOCK_BELOW_MIN | INV | — | — | — | ✅ Cảnh báo |
| STOCK_NEGATIVE | INV | — | — | — | ✅ Cảnh báo |
| PAYROLL_POSTED | PRL | — | Dr 641 Cr 334 | Phiếu chi lương | ✅ |
| CASH_RECEIVED | FND | — | Dr 111/112 Cr 131 | — | — |
| CASH_PAID | FND | — | Dr 331 Cr 111/112 | — | — |
| SHIPMENT_RETURNED | SHP | Nhập kho hoàn | Đảo bút toán | — | ✅ |
| SAL_AR_ADJUSTED | SAL | — | Bút toán điều chỉnh | — | — |

---

## VI. QUY TẮC NGHIỆP VỤ

### 6.1 Đảm bảo tính toàn vẹn

- Sự kiện **luôn được phát trong cùng DB transaction** với nghiệp vụ chính
- Nếu TX chính rollback → sự kiện cũng rollback → không bao giờ xử lý
- Nếu TX commit → sự kiện chắc chắn có trong queue → handler chắc chắn xử lý (eventually)

### 6.2 Atomic Handler Transactions (v1.1.5)

- Mỗi handler **bắt buộc** bao toàn bộ nghiệp vụ trong 1 TX riêng
- Không cho phép handler commit một phần rồi fail → dữ liệu nhất quán
- INSERT vào `bus_processed_events` phải nằm trong cùng TX với nghiệp vụ handler

### 6.3 Non-stacking Guarantee

- `SELECT FOR UPDATE SKIP LOCKED`: event đã bị lock bởi worker A sẽ bị bỏ qua bởi worker B
- `worker_id` được ghi khi chuyển sang `processing`: audit ai đang giữ event
- Stale lock cleanup (BUS-08): giải phóng event bị giữ quá 5 phút

### 6.4 Monitoring

- Alert khi `COUNT(*) WHERE status='pending' > 100` (queue bị tắc nghẽn)
- Alert khi `COUNT(*) WHERE status='dead' > 0` (cần xử lý thủ công)
- Alert khi `COUNT(*) WHERE status='processing' AND processing_started_at < NOW()-5min > 0` (stale lock)
- Dashboard hiển thị throughput: events/phút, thời gian xử lý trung bình theo event_type
