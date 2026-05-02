# MODULE BUS — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. PHÂN TÍCH VẤN ĐỀ V3

### 1.1 Vấn đề giao tiếp cross-module trong v3

```
V3: Module gọi trực tiếp module khác (tight coupling)
  [SAL] ghi sổ hóa đơn:
    salService.postInvoice()
    → stockService.createIssue()     ← Nếu fail: rollback SAL
    → accountingService.createEntry() ← Nếu fail: rollback SAL và INV
    → auditService.log()              ← Nếu fail: rollback tất cả

Hậu quả:
  - SAL phải biết về INV, ACC, AUD → coupled
  - Failure trong module phụ → fail nghiệp vụ chính
  - Không thể thêm module mới mà không sửa SAL
  - Không có retry, không có visibility
```

### 1.2 Giải pháp bus_event_queue

```
V1.1: Event-driven, decoupled
  [SAL] ghi sổ hóa đơn:
    salService.postInvoice()
    → INSERT bus_event_queue {INVOICE_POSTED}  ← Trong cùng TX
    COMMIT  ← SAL thành công, bất kể INV/ACC làm gì

  [Scheduler sau đó]:
    → INV handler: createStockIssue()
    → ACC handler: createJournalEntry()
    Nếu fail: retry với backoff

Kết quả:
  - SAL không biết về INV, ACC → decoupled
  - Failure trong handler không ảnh hưởng giao dịch chính
  - Thêm handler mới không cần sửa SAL
  - Full visibility: status, retry_count, error_message
```

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-BUS-01: Publish event trong business TX

```
[SAL module, khi ghi sổ hóa đơn]:
BEGIN TX
  UPDATE sal_sales_invoices SET is_posted=1, status=3
  INSERT sal_customer_receivables
  INSERT aud_module_queue {APPROVE, invoice_id}
  INSERT bus_event_queue {
    event_code = 'INVOICE_POSTED',
    source_module = 'sal',
    source_id = invoice.id,
    branch_id = invoice.branch_id,
    payload = JSON {
      invoice_id, customer_id,
      total_amount, subtotal, tax_amount
    }
  }
COMMIT
-- Nếu TX fail: event không tồn tại → consistent
```

### UC-BUS-02: Scheduler dispatch events

```
Cron: */30 * * * * * (mỗi 30 giây)

  SELECT * FROM bus_event_queue
  WHERE status = 'pending'
    AND (process_after IS NULL OR process_after <= NOW())
  ORDER BY created_at ASC
  LIMIT 50
  FOR UPDATE SKIP LOCKED

  Với mỗi event:
    UPDATE status = 'processing'

    handlers = REGISTRY[event.event_code]  -- Registered handlers
    all_success = true

    FOR EACH handler IN handlers:
      TRY:
        handler.process(event)
      CATCH:
        all_success = false
        error_messages.append(handler.name + ": " + error)

    IF all_success:
      UPDATE status='processed', processed_at=NOW()
    ELSE:
      retry_count += 1
      IF retry_count > 5:
        status = 'failed', error_message = joined errors
        ALERT admin
      ELSE:
        backoff = POW(2, retry_count) * 60
        process_after = NOW() + backoff
        status = 'pending'
```

### UC-BUS-03: Handler idempotency (INV nhận INVOICE_POSTED)

```
INV Handler.process(event):
  invoice_id = event.payload.invoice_id

  -- Kiểm tra đã xử lý chưa
  IF EXISTS(SELECT 1 FROM inv_stock_issues
            WHERE source_type=1 AND source_id=invoice_id):
    RETURN  -- Skip, đã xử lý rồi

  -- Xử lý nghiệp vụ
  issue = INSERT inv_stock_issues {source_type=1, source_id=invoice_id}
  FOR EACH line IN getInvoiceLines(invoice_id):
    INSERT inv_stock_issue_lines
    UPDATE inv_warehouse_inventory (FOR UPDATE)

  INSERT bus_event_queue {STOCK_ISSUE_CONFIRMED, issue.id}
```

---

## III. ĐĂNG KÝ HANDLER

```php
// Ví dụ cấu hình handler (trong code PHP)
EventRegistry::register('INVOICE_POSTED', [
    InvStockIssueHandler::class,
    AccInvoiceJournalHandler::class,
]);

EventRegistry::register('SHIPMENT_RETURNED', [
    InvReturnReceiptHandler::class,
    SalReturnMoneyHandler::class,
]);

// Handler mới thêm không cần sửa module nguồn
EventRegistry::register('INVOICE_POSTED', [
    NewShippingOrderHandler::class,  // Tự động tạo đơn VC
]);
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Event bị xử lý 2 lần (at-least-once) | 🟡 | Tất cả handler phải idempotent |
| Scheduler không chạy → event tồn đọng | 🔴 | Alert khi pending > 1000 hoặc oldest pending > 10 phút |
| Event ordering (INVOICE_POSTED trước INVOICE_CANCELLED) | 🟡 | Handler kiểm tra trạng thái nguồn trước khi xử lý |
| Dead letter event (failed) bị bỏ qua | 🟡 | Dashboard hiển thị, alert email sau 1h failed |
