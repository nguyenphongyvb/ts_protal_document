# MODULE BUS — ĐẶC TẢ CHỨC NĂNG (Business Event Queue)
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1:** Bổ sung đầy đủ thiết kế Eventual Consistency, Idempotency, Dead Letter Queue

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
| **Dead Letter Queue (DLQ)** | Hàng đợi riêng cho sự kiện thất bại sau nhiều lần retry; cần xử lý thủ công |
| **Compensating Transaction** | Nghiệp vụ đảo ngược để hoàn tác một nghiệp vụ trước đó khi cần hủy/rollback |
| **Retry Backoff** | Chiến lược chờ tăng dần giữa các lần thử lại; tránh quá tải hệ thống |

---

## II. TỔNG QUAN

Module BUS cung cấp cơ chế hàng đợi sự kiện để đảm bảo các nghiệp vụ liên module đều được thực hiện. Sau khi phân tích v1.1, cần bổ sung:

1. **Idempotency**: tránh xử lý trùng lặp
2. **Eventual Consistency error handling**: xử lý khi handler thất bại
3. **Dead Letter Queue**: cho sự kiện không thể xử lý được
4. **Ordering**: đảm bảo thứ tự xử lý trong cùng branch

---

## III. CÂU HỎI & GIẢI ĐÁP THIẾT KẾ

### 3.1 BUS có đảm bảo "Xử lý lỗi Eventual Consistency" không?

**Câu trả lời: Có, với các cơ chế sau:**

#### a) Idempotency — Tránh xử lý trùng lặp
```
Mỗi event có unique `idempotency_key` = SHA256(event_type + source_id + source_module)
Handler trước khi xử lý:
  SELECT COUNT(*) FROM bus_processed_events WHERE idempotency_key = :key
  IF count > 0 → SKIP (đã xử lý rồi, bỏ qua)
  IF count = 0 → Xử lý + INSERT bus_processed_events
```

#### b) At-least-once + Retry với Exponential Backoff
```
Retry schedule:
  Attempt 1: ngay lập tức
  Attempt 2: sau 1 phút
  Attempt 3: sau 2 phút
  Attempt 4: sau 4 phút
  Attempt 5: sau 8 phút
  Attempt 6: sau 16 phút
  Attempt 7+: sau 30 phút (cố định)
  Max attempts: 10 → chuyển sang DLQ
```

#### c) Dead Letter Queue (DLQ)
```
Sau max_attempts lần thất bại:
  status = 'dead'
  Gửi notification cho admin (qua NTF module)
  Ghi log chi tiết lỗi
  Admin xử lý thủ công hoặc re-queue
```

#### d) Compensating Transactions
```
Khi cần hủy hóa đơn đã post:
  KHÔNG rollback event gốc
  Thay vào đó: phát event INVOICE_CANCELLED
    → INV handler: reversal stock_issue
    → ACC handler: đảo bút toán
  Đảm bảo trạng thái cuối nhất quán
```

#### e) Ordering trong cùng Branch
```
Handler xử lý events theo thứ tự:
  ORDER BY created_at ASC WHERE branch_id = :bid
  Dùng SELECT ... FOR UPDATE SKIP LOCKED để tránh race condition
```

---

## IV. DANH SÁCH CHỨC NĂNG

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| BUS-01 | Phát sự kiện | Module phát event vào bus_event_queue trong cùng DB transaction |
| BUS-02 | Xử lý sự kiện | Scheduler đọc queue → dispatch đến handlers |
| BUS-03 | Retry thất bại | Tự động retry với exponential backoff |
| BUS-04 | Dead Letter Queue | Sự kiện thất bại quá nhiều lần → chuyển status=dead |
| BUS-05 | Re-queue sự kiện dead | Admin re-queue sự kiện để thử lại |
| BUS-06 | Xem lịch sử sự kiện | Tra cứu theo event_type / source / status |
| BUS-07 | Giám sát queue | Dashboard trạng thái queue (pending/processing/done/failed/dead) |

---

## V. LUỒNG XỬ LÝ

### 5.1 Phát sự kiện (trong DB transaction nghiệp vụ)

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
```

### 5.2 Scheduler xử lý sự kiện

```
Mỗi 30 giây (hoặc theo cấu hình):
  1. SELECT * FROM bus_event_queue
     WHERE status = 'pending'
       AND (next_retry_at IS NULL OR next_retry_at <= NOW())
     ORDER BY created_at ASC
     FOR UPDATE SKIP LOCKED
     LIMIT 50;

  2. UPDATE status = 'processing' WHERE id IN (batch)

  3. Cho mỗi event:
     a. Kiểm tra idempotency_key
     b. Dispatch đến handler tương ứng
     c. Nếu thành công: UPDATE status = 'done', processed_at = NOW()
     d. Nếu thất bại:
        attempts++
        IF attempts >= max_attempts:
          UPDATE status = 'dead', error_message = :err
          INSERT ntf_notifications (ALERT cho admin)
        ELSE:
          next_retry_at = NOW() + exponential_backoff(attempts)
          UPDATE status = 'pending', ...
```

### 5.3 Danh sách sự kiện và handlers

| Event Type | Phát từ | Handler INV | Handler ACC | Handler FND | Handler NTF |
|-----------|---------|:-----------:|:-----------:|:-----------:|:-----------:|
| INVOICE_POSTED (cash) | SAL | Xuất kho | Dr 111 Cr 511 | Phiếu thu | ✅ Thông báo |
| INVOICE_POSTED (credit) | SAL | Xuất kho | Dr 131 Cr 511 | — | ✅ |
| INVOICE_POSTED (bank) | SAL | Xuất kho | Dr 112 Cr 511 | Phiếu thu NH | ✅ |
| INVOICE_CANCELLED | SAL | Reversal xuất kho | Đảo bút toán | Hủy phiếu thu | ✅ |
| PURCHASE_INVOICE_POSTED (credit) | PUR | Nhập kho | Dr 156 Cr 331 | — | ✅ |
| PURCHASE_INVOICE_POSTED (cash) | PUR | Nhập kho | Dr 156 Cr 111 | Phiếu chi | ✅ |
| STOCK_RECEIPT_CONFIRMED | INV | — | Dr 156 Cr 331/111 | — | — |
| STOCK_ISSUE_CONFIRMED | INV | — | Dr 632 Cr 156 | — | — |
| STOCK_BELOW_MIN | INV | — | — | — | ✅ Cảnh báo |
| STOCK_NEGATIVE | INV | — | — | — | ✅ Cảnh báo |
| PAYROLL_POSTED | PRL | — | Dr 641 Cr 334 | Phiếu chi lương | ✅ |
| CASH_RECEIVED | FND | — | Dr 111/112 Cr 131 | — | — |
| CASH_PAID | FND | — | Dr 331 Cr 111/112 | — | — |
| SHIPMENT_RETURNED | SHP | Nhập kho hoàn | Đảo bút toán | — | ✅ |

---

## VI. QUY TẮC NGHIỆP VỤ

### 6.1 Đảm bảo tính toàn vẹn

- Sự kiện **luôn được phát trong cùng DB transaction** với nghiệp vụ chính
- Nếu TX chính rollback → sự kiện cũng rollback → không bao giờ xử lý
- Nếu TX commit → sự kiện chắc chắn có trong queue → handler chắc chắn xử lý (eventually)

### 6.2 Không dùng Distributed Transaction (XA)

- XAMPP/MySQL không hỗ trợ XA tốt
- BUS + retry pattern đủ robust cho yêu cầu thực tế
- Thời gian không nhất quán tạm thời: tối đa vài phút (retry schedule)

### 6.3 Monitoring

- Alert khi `COUNT(*) WHERE status='pending' > 100` (queue bị tắc nghẽn)
- Alert khi `COUNT(*) WHERE status='dead' > 0` (cần xử lý thủ công)
- Dashboard hiển thị throughput: events/phút, thời gian xử lý trung bình
