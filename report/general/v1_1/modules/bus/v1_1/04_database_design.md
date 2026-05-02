# MODULE BUS — THIẾT KẾ CƠ SỞ DỮ LIỆU (Business Events)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. TỔNG QUAN

Module BUS cung cấp hàng đợi sự kiện nghiệp vụ liên module. Khi một module phát sinh sự kiện (INVOICE_POSTED, STOCK_ISSUED...), nó ghi vào `bus_event_queue`. Một scheduler xử lý hàng đợi và kích hoạt các module liên quan.

**Lý do cần thiết:**
- Đảm bảo khi hóa đơn bán được post → CẢ kho VÀ kế toán đều được cập nhật
- Tách biệt module, tránh coupling trực tiếp
- Retry khi một module xử lý thất bại

---

## II. DANH SÁCH SỰ KIỆN

| event_type | Module phát | Module xử lý | Mô tả |
|------------|-------------|--------------|-------|
| SALES_INVOICE_POSTED | SAL | INV, ACC | Hóa đơn bán đã hạch toán |
| SALES_INVOICE_CANCELLED | SAL | INV, ACC | Hủy hóa đơn bán |
| SALES_RETURN_POSTED | SAL | INV, ACC | Trả hàng bán |
| PURCHASE_INVOICE_POSTED | PUR | INV, ACC | Hóa đơn mua đã hạch toán |
| PURCHASE_INVOICE_CANCELLED | PUR | INV, ACC | Hủy hóa đơn mua |
| PURCHASE_RETURN_POSTED | PUR | INV, ACC | Trả hàng mua |
| STOCK_ADJUSTMENT_POSTED | INV | ACC | Điều chỉnh kho đã duyệt |
| PAYROLL_RUN_POSTED | PRL | FND, ACC | Kỳ lương đã hạch toán |
| SHIPMENT_DELIVERED | SHP | SAL | Giao hàng thành công |
| SHIPMENT_RETURNED | SHP | INV, SAL | Hàng hoàn về kho |
| CUSTOMER_RECEIPT_CREATED | SAL | FND, ACC | Thu tiền từ KH |
| SUPPLIER_PAYMENT_CREATED | PUR | FND, ACC | Chi tiền cho NCC |

---

## III. THIẾT KẾ BẢNG

### `bus_event_queue`
```sql
CREATE TABLE bus_event_queue (
    id              CHAR(36)      NOT NULL,
    event_type      VARCHAR(100)  NOT NULL,
    source_module   VARCHAR(50)   NOT NULL
                    COMMENT 'Module phát sự kiện: sal, pur, inv, prl, shp',
    source_type     VARCHAR(100)  NOT NULL
                    COMMENT 'Entity type: sal_sales_invoices, pur_purchase_invoices...',
    source_id       CHAR(36)      NOT NULL
                    COMMENT 'ID của record gây ra sự kiện',
    payload         JSON          NOT NULL
                    COMMENT 'Dữ liệu sự kiện: totals, warehouse_id, partner_id...',
    target_modules  JSON          NOT NULL
                    COMMENT 'Các module cần xử lý: ["inv","acc"]',
    -- Trạng thái
    status          ENUM('pending','processing','done','failed') NOT NULL DEFAULT 'pending',
    processed_at    DATETIME      NULL,
    attempts        TINYINT       NOT NULL DEFAULT 0,
    last_attempt_at DATETIME      NULL,
    next_retry_at   DATETIME      NULL,
    error_message   TEXT          NULL,
    -- Ngữ cảnh
    branch_id       CHAR(36)      NOT NULL,
    created_by      CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    INDEX idx_status_retry  (status, next_retry_at),
    INDEX idx_event_type    (event_type, status),
    INDEX idx_source        (source_type, source_id),
    INDEX idx_branch        (branch_id),
    INDEX idx_created_at    (created_at),
    CONSTRAINT fk_bus_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## IV. QUY TRÌNH XỬ LÝ

### 4.1 Module phát sự kiện (trong transaction)

```sql
-- Ví dụ: Sales post invoice
BEGIN;
  UPDATE sal_sales_invoices SET is_posted=1 WHERE id=:invoice_id;
  INSERT INTO sal_customer_receivables (...);
  INSERT INTO bus_event_queue (
      id, event_type, source_module, source_type, source_id,
      payload, target_modules, branch_id, created_by
  ) VALUES (
      UUID(), 'SALES_INVOICE_POSTED', 'sal', 'sal_sales_invoices', :invoice_id,
      JSON_OBJECT('warehouse_id',:wh_id,'total_amount',:total,...),
      JSON_ARRAY('inv','acc'),
      :branch_id, :user_id
  );
COMMIT;
```

### 4.2 Scheduler xử lý (mỗi 1 phút)

```
SELECT * FROM bus_event_queue
WHERE status='pending' OR (status='failed' AND next_retry_at <= NOW())
ORDER BY created_at ASC LIMIT 100;

FOR EACH event:
  UPDATE status='processing'
  DISPATCH to target_modules handlers
  IF all handlers OK: UPDATE status='done', processed_at=NOW()
  IF any handler FAIL: UPDATE status='failed', attempts++, next_retry_at+=backoff
```

### 4.3 Handler INV cho SALES_INVOICE_POSTED

```
payload = bus_event_queue.payload
FOR EACH line in invoice:
  INSERT inv_stock_issues (source=sales_invoice, warehouse_id, product_id, qty, cost_price)
  UPDATE inv_warehouse_inventory SET quantity_on_hand -= qty WHERE ...
```

### 4.4 Handler ACC cho SALES_INVOICE_POSTED

```
event_mapping = SELECT FROM acc_event_mappings WHERE event_code='SALE_CREDIT'
INSERT acc_journal_vouchers (source_document_id=invoice_id, ...)
INSERT acc_journal_entries (Dr 131, Cr 511)  -- doanh thu
INSERT acc_journal_entries (Dr 632, Cr 156)  -- giá vốn
```

---

## V. RETRY POLICY

```
attempts=1 → next_retry_at = NOW() + 60 giây
attempts=2 → next_retry_at = NOW() + 120 giây
attempts=3 → next_retry_at = NOW() + 240 giây
attempts=4 → next_retry_at = NOW() + 480 giây
attempts >= 5 → status='failed' → cần can thiệp thủ công → alert admin
```
