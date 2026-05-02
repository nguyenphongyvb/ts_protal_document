# MODULE BUS — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.2:** Thêm `processing_started_at` và `worker_id` vào EventQueue; mô tả rõ ràng non-stacking và atomic handler transaction

---

## I. BIỂU ĐỒ QUAN HỆ

```
[Source Module TX] ──INSERT──► bus_event_queue (status=pending)
                                       │
                    ┌──────────────────┘
                    │  Scheduler (30s)
                    │  ① Stale lock cleanup (BUS-08)
                    │  ② SELECT FOR UPDATE SKIP LOCKED → non-stacking
                    │  ③ SET status='processing', worker_id=:wid
                    │
          ┌─────────┴──────────┐
          ▼                     ▼
     Worker A               Worker B
  (riêng biệt)           (riêng biệt)
  SKIP LOCKED ←──────────────────
  (không cùng event)

  Với mỗi event:
    FOR EACH handler:
      BEGIN TX_HANDLER        ← Atomic transaction riêng
        handler.process()
        INSERT bus_processed_events
      COMMIT TX_HANDLER (hoặc ROLLBACK nếu fail)

  → status='done' / retry / 'dead'
```

---

## II. ĐỐI TƯỢNG CHÍNH

### EventQueue (bus_event_queue)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| id | CHAR(36) | PK |
| event_type | VARCHAR(100) | INVOICE_POSTED, PAYROLL_POSTED... |
| idempotency_key | CHAR(64) | SHA256(event_type + source_id); UNIQUE |
| source_module | VARCHAR(50) | Module phát: sal, pur, inv, fnd, prl, shp |
| source_id | CHAR(36) | ID của bản ghi nguồn |
| source_type | VARCHAR(100) | Tên bảng nguồn |
| payload | JSON | Dữ liệu sự kiện |
| status | ENUM | pending / processing / done / failed / dead |
| attempts | TINYINT | Số lần đã thử |
| max_attempts | TINYINT | Tối đa trước khi dead (mặc định 10) |
| next_retry_at | DATETIME NULL | Thời điểm retry tiếp theo |
| **processing_started_at** | DATETIME NULL | **MỚI** — Thời điểm worker bắt đầu xử lý |
| **worker_id** | VARCHAR(100) NULL | **MỚI** — Định danh worker đang xử lý (hostname:PID) |
| processed_at | DATETIME NULL | Thời điểm xử lý thành công |
| error_message | TEXT NULL | Lỗi của lần xử lý gần nhất |
| branch_id | CHAR(36) | Chi nhánh |
| created_at | DATETIME | Thời điểm tạo |

**Trạng thái hợp lệ:**

```
pending ──────────────────────────────────────► done
  │                                              ▲
  └──► processing ──► (success) ────────────────┘
            │
            └──► (fail, attempts < max) → pending (with backoff)
            │
            └──► (fail, attempts >= max) → dead

Stale lock cleanup:
  processing (> 5 min) → pending   [BUS-08]
```

**Bất biến:**
- `processing_started_at IS NOT NULL` ↔ `status = 'processing'`
- `worker_id IS NOT NULL` ↔ `status = 'processing'`
- `attempts` chỉ tăng; không bao giờ giảm

### ProcessedEvent (bus_processed_events)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| idempotency_key | CHAR(64) | PK part 1 |
| handler_module | VARCHAR(50) | PK part 2 — Module đã xử lý |
| event_queue_id | CHAR(36) | FK → bus_event_queue.id |
| processed_at | DATETIME | Thời điểm xử lý thành công |
| result | TEXT NULL | Kết quả xử lý (document_id tạo ra...) |

**Mục đích:** Idempotency registry — handler kiểm tra trước khi xử lý để bỏ qua event đã xử lý.

**Bất biến:** `(idempotency_key, handler_module)` là PK duy nhất — một handler chỉ xử lý một event đúng 1 lần.

---

## III. NGUYÊN TẮC THIẾT KẾ

### At-least-once Delivery + Idempotency

```
Nguồn ghi event vào bus_event_queue trong cùng TX nghiệp vụ.
→ Nếu TX rollback: event không tồn tại (consistent)
→ Nếu TX commit: event chắc chắn được xử lý (eventually)
→ Handler có thể nhận cùng 1 event nhiều lần → phải idempotent

Idempotency pattern:
  BEGIN TX_HANDLER
    IF EXISTS(SELECT 1 FROM bus_processed_events
              WHERE idempotency_key = :key AND handler_module = :module):
      ROLLBACK; RETURN  -- Đã xử lý; bỏ qua
    handler.process(event)
    INSERT bus_processed_events(idempotency_key, handler_module, ...)
  COMMIT TX_HANDLER
```

### Non-stacking via SKIP LOCKED

```
Worker A:
  SELECT ... FOR UPDATE SKIP LOCKED
  → Lock event #1, #2, #3

Worker B (đồng thời):
  SELECT ... FOR UPDATE SKIP LOCKED
  → Skip event #1, #2, #3 (đang bị lock)
  → Lock event #4, #5, #6

Kết quả: không có event nào được xử lý bởi 2 worker cùng lúc
```

### Atomic Handler Transactions (v1.1.5)

```
Handler phải bao toàn bộ nghiệp vụ trong 1 TX:

ĐÚNG:
  BEGIN TX
    UPDATE inv_warehouse_inventory
    INSERT inv_stock_issues
    INSERT inv_stock_issue_lines
    INSERT bus_processed_events
  COMMIT TX  ← Nếu thành công: tất cả commit
  ROLLBACK TX ← Nếu lỗi: không có gì thay đổi

SAI:
  UPDATE inv_warehouse_inventory   ← Commit ngay
  INSERT inv_stock_issues          ← Fail ở đây → tồn kho đã bị trừ nhưng không có phiếu xuất
```

---

## IV. QUAN HỆ VỚI MODULE KHÁC

- **Mọi module** đều là publisher (INSERT vào bus_event_queue trong TX nghiệp vụ)
- **Mọi module** đều là subscriber (đọc events của mình, thực thi trong atomic TX)
- BUS không chứa business logic, chỉ là cơ sở hạ tầng giao tiếp và đảm bảo delivery
- `api_webhook_subscriptions` cũng lắng nghe `bus_event_queue` để push webhook ra ngoài
- NTF nhận event `status='dead'` để alert admin
