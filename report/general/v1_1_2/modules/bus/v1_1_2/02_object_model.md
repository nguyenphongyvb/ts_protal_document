# MODULE BUS — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. BIỂU ĐỒ QUAN HỆ

```
[Source Module TX] ──INSERT──► bus_event_queue (status=pending)
                                       │
                              Scheduler (30s)
                                       │
                          ┌────────────┼────────────┐
                          ▼            ▼             ▼
                     Handler 1    Handler 2    Handler 3
                     (INV)        (ACC)        (AUD)
                          │
                    Nếu thất bại → retry với backoff
                    Nếu > 5 lần → status=failed, alert
```

---

## II. ĐỐI TƯỢNG CHÍNH

### EventQueue (bus_event_queue)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| event_code | VARCHAR(100) | INVOICE_POSTED, STOCK_ISSUE_CONFIRMED... |
| source_module | VARCHAR(50) | Module phát sự kiện: sal, pur, inv... |
| source_id | CHAR(36) NULL | ID chứng từ nguồn |
| payload | JSON | Dữ liệu cần thiết cho handler |
| branch_id | CHAR(36) | Chi nhánh |
| created_by | CHAR(36) NULL | User thực hiện |
| status | ENUM | pending, processing, processed, failed |
| retry_count | TINYINT | Số lần thử |
| process_after | DATETIME NULL | Thời điểm retry tiếp theo |
| processed_at | DATETIME NULL | Thời điểm xử lý thành công |
| error_message | TEXT NULL | Lỗi gần nhất |

---

## III. NGUYÊN TẮC THIẾT KẾ

### At-least-once delivery

```
Nguồn ghi event vào bus_event_queue trong cùng TX nghiệp vụ.
→ Nếu TX rollback: event không tồn tại (consistent)
→ Nếu TX commit: event chắc chắn được xử lý (eventually)
→ Handler có thể nhận cùng 1 event nhiều lần → phải idempotent
```

### Idempotency tại handler

```
Handler INV nhận INVOICE_POSTED:
  IF EXISTS(SELECT 1 FROM inv_stock_issues WHERE source_type=1 AND source_id=:invoice_id)
  THEN RETURN  -- Đã xử lý rồi, bỏ qua
  ELSE INSERT inv_stock_issues...
```

### Isolation

```
SELECT * FROM bus_event_queue
WHERE status = 'pending' AND process_after <= NOW()
LIMIT 50
FOR UPDATE SKIP LOCKED  -- Tránh 2 scheduler worker xử lý cùng event
```

---

## IV. DANH SÁCH SỰ KIỆN VÀ HANDLER

| Event Code | Source | Handlers |
|-----------|--------|---------|
| INVOICE_POSTED | SAL | INV (stock_issue), ACC (journal) |
| INVOICE_CANCELLED | SAL | INV (rollback stock), ACC (reverse journal) |
| PURCHASE_INVOICE_POSTED | PUR | INV (stock_receipt), ACC (journal) |
| STOCK_RECEIPT_CONFIRMED | INV | ACC (Dr 156) |
| STOCK_ISSUE_CONFIRMED | INV | ACC (Dr 632) |
| CASH_RECEIVED | FND | ACC (Dr 111, Cr 131) |
| SUPPLIER_PAID | FND | ACC (Dr 331, Cr 111) |
| PAYROLL_POSTED | PRL | ACC (journal lương), FND (chi lương) |
| SHIPMENT_RETURNED | SHP | INV (nhập kho hoàn), SAL (hoàn tiền) |
| USER_LOGIN | USR | AUD (ghi log) |

---

## V. QUAN HỆ VỚI MODULE KHÁC

- **Mọi module** đều là publisher (INSERT vào bus_event_queue)
- **Mọi module** đều là subscriber (đọc events của mình để xử lý)
- BUS không chứa business logic, chỉ là cơ sở hạ tầng giao tiếp
- `api_webhook_subscriptions` cũng lắng nghe `bus_event_queue` để push webhook ra ngoài
