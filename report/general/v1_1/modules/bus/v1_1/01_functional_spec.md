# MODULE BUS — ĐẶC TẢ CHỨC NĂNG (Business Event Queue)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. TỔNG QUAN

Module BUS là hàng đợi sự kiện nghiệp vụ đảm bảo giao tiếp **at-least-once** giữa các module. Khi module SAL ghi sổ hóa đơn, nó chỉ cần insert vào `bus_event_queue` — module INV và ACC sẽ xử lý bất đồng bộ mà không cần SAL gọi trực tiếp vào chúng.

---

## II. DANH SÁCH CHỨC NĂNG

### 2.1 Publish sự kiện

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| BUS-PUB-01 | Ghi sự kiện | Module ghi `bus_event_queue` trong TX nghiệp vụ |
| BUS-PUB-02 | Đảm bảo transactional | Nếu business TX rollback → event không tồn tại |

### 2.2 Consume sự kiện

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| BUS-CON-01 | Dispatch đến handler | Scheduler đọc pending events → gọi handler module |
| BUS-CON-02 | Đánh dấu hoàn thành | status = 'processed' sau xử lý thành công |
| BUS-CON-03 | Retry thất bại | Exponential backoff, tối đa 5 lần |
| BUS-CON-04 | Dead letter | Sau 5 lần thất bại → status = 'failed', cảnh báo |

### 2.3 Giám sát

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| BUS-MON-01 | Xem trạng thái queue | Số pending / processing / failed |
| BUS-MON-02 | Xem chi tiết sự kiện | Payload, lịch sử retry |
| BUS-MON-03 | Xử lý lại thủ công | Admin retry sự kiện failed |

---

## III. DANH SÁCH SỰ KIỆN

| Event Code | Nguồn | Handler |
|-----------|-------|---------|
| `INVOICE_POSTED` | SAL | INV (xuất kho), ACC (journal) |
| `INVOICE_CANCELLED` | SAL | INV (rollback kho), ACC (đảo journal) |
| `PURCHASE_INVOICE_POSTED` | PUR | INV (nhập kho), ACC (journal) |
| `STOCK_RECEIPT_CONFIRMED` | INV | ACC (journal Dr 156) |
| `STOCK_ISSUE_CONFIRMED` | INV | ACC (journal Dr 632) |
| `CASH_RECEIVED` | FND | ACC (journal Dr 111, Cr 131) |
| `SUPPLIER_PAID` | FND | ACC (journal Dr 331, Cr 111) |
| `PAYROLL_POSTED` | PRL | ACC (journal lương), FND (chi lương) |
| `SHIPMENT_RETURNED` | SHP | INV (nhập kho hoàn), SAL (hoàn tiền) |
| `USER_LOGIN` | USR | AUD (ghi log) |

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Cấu trúc sự kiện

```json
{
  "event_code": "INVOICE_POSTED",
  "source_module": "sal",
  "source_id": "uuid-of-invoice",
  "branch_id": "uuid-of-branch",
  "payload": { "invoice_id": "...", "customer_id": "...", "total_amount": 1000000 },
  "created_by": "uuid-of-user",
  "created_at": "2026-04-20T10:00:00Z"
}
```

### 4.2 Scheduler xử lý

```
Scheduler chạy mỗi 30 giây:
  SELECT * FROM bus_event_queue
  WHERE status = 'pending'
    AND (process_after IS NULL OR process_after <= NOW())
  ORDER BY created_at ASC
  LIMIT 50
  FOR UPDATE SKIP LOCKED

  Với mỗi event:
    UPDATE status = 'processing'
    Gọi tất cả handler đã đăng ký cho event_code
    Nếu tất cả handler thành công: status = 'processed'
    Nếu một handler thất bại: status = 'pending', retry_count++, process_after = NOW() + backoff
```

### 4.3 Idempotency

- Mỗi handler phải kiểm tra xem đã xử lý event này chưa (ví dụ: kiểm tra source_id trong bảng đích)
- Handler phải **idempotent**: xử lý cùng 1 event 2 lần không gây lỗi hoặc trùng dữ liệu

---

## V. PHÂN QUYỀN MODULE BUS

| Action | Permission code |
|--------|----------------|
| Xem trạng thái queue | `bus.event_queue.view` |
| Retry thủ công | `bus.event_queue.update` |
