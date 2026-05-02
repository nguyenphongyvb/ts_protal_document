# KIỂM TRA TỔNG HỢP NGHIỆP VỤ & LUỒNG SỰ KIỆN
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026  
**Tham khảo:** soft_requirements.txt §II | tất cả modules v1.1

---

## I. YÊU CẦU

> - Kiểm tra tổng hợp về các nghiệp vụ  
> - Kiểm tra tổng hợp về các sự kiện → nếu một sự kiện liên quan đến 2 nghiệp vụ thì đảm bảo xảy ra cả hai  
> - Các nghiệp vụ phải logic, như sale có liên quan đến xuất kho không  
> - Khi tạo đơn bán, sales sẽ là nơi điều chỉnh tài khoản kho hay sao

---

## II. BẢN ĐỒ NGHIỆP VỤ TỔNG THỂ

### 2.1 Luồng BÁN HÀNG (Sales Flow)

```
[Sales Order] → [Sales Invoice] → ĐỒNG THỜI {
    → [Stock Issue] (Phiếu xuất kho)     ← Module STOCK xử lý
    → [Customer Receivable] (Công nợ KH) ← Module SALES quản lý
    → [Journal Voucher] (Hạch toán KT)  ← Module ACCOUNTING
}

[Customer Receipt] → ĐỒNG THỜI {
    → UPDATE customer_receivable         ← Giảm công nợ
    → [Journal Voucher]                  ← Dr TK 111/112, Cr TK 131
    → [Cash Receipt] trong Fund module  ← Tăng quỹ
}

[Sales Return] → ĐỒNG THỜI {
    → [Stock Receipt] (Nhập kho hàng trả) ← Module STOCK
    → UPDATE customer_receivable          ← Giảm công nợ hoặc hoàn tiền
    → [Journal Voucher]                   ← Đảo bút toán
}
```

### 2.2 Luồng MUA HÀNG (Purchase Flow)

```
[Purchase Order] → [Purchase Invoice] → ĐỒNG THỜI {
    → [Stock Receipt] (Phiếu nhập kho)  ← Module STOCK xử lý
    → [Supplier Payable] (Công nợ NCC)  ← Module PURCHASE quản lý
    → [Journal Voucher]                  ← Module ACCOUNTING
}

[Supplier Payment] → ĐỒNG THỜI {
    → UPDATE supplier_payable            ← Giảm công nợ
    → [Journal Voucher]                  ← Dr TK 331, Cr TK 111/112
    → [Cash Payment] trong Fund module  ← Giảm quỹ
}

[Purchase Return] → ĐỒNG THỜI {
    → [Stock Issue] (Xuất kho trả NCC)  ← Module STOCK
    → UPDATE supplier_payable            ← Giảm công nợ
    → [Journal Voucher]                  ← Đảo bút toán
}
```

### 2.3 Luồng KHO HÀNG (Inventory Flow)

```
[Stock Receipt] → UPDATE warehouse_inventory (qty_on_hand += qty, recalc avg_cost)
[Stock Issue]   → UPDATE warehouse_inventory (qty_on_hand -= qty)
[Stock Transfer] → ĐỒNG THỜI {
    → [Stock Issue] tại warehouse nguồn
    → [Stock Receipt] tại warehouse đích
}
[Stock Adjustment] → UPDATE warehouse_inventory + [Journal Voucher]
```

### 2.4 Luồng LƯƠNG (Payroll Flow)

```
[Attendance Sheet] (bảng công) →
[Payroll Run] (kỳ tính lương) → ĐỒNG THỜI {
    → [Employee Payable] (công nợ lương) ← Module PAYROLL
    → [Journal Voucher]                   ← Dr TK 641/642/622, Cr TK 334
}

[Salary Payment via Cash] → ĐỒNG THỜI {
    → UPDATE employee_payable             ← Giảm công nợ lương
    → [Journal Voucher]                   ← Dr TK 334, Cr TK 111/112
    → [Cash Payment] trong Fund module   ← Giảm quỹ
}

[Salary Advance] → ĐỒNG THỜI {
    → [Cash Payment]                     ← Xuất quỹ
    → [Journal Voucher]                   ← Dr TK 334, Cr TK 111
}
```

### 2.5 Luồng VẬN CHUYỂN (Shipping Flow)

```
[Sales Order/Invoice] → [Shipping Order] (tạo đơn giao)

[Shipping Order confirmed] → [Shipping Cost]  ← Phí VC ghi nhận

[Shipping success] → UPDATE sales_invoice/order status

[Shipping failed/return] → [Return Shipment] → ĐỒNG THỜI {
    → [Stock Receipt] (nhập kho hàng hoàn)  ← Module STOCK
    → [Sales Return] (nếu cần)              ← Module SALES
}

[Shipping Reconciliation] → [Purchase Invoice] (hóa đơn phí VC từ carrier)
```

---

## III. PHÂN TÍCH TRÁCH NHIỆM MODULE

### 3.1 Ai điều chỉnh tồn kho khi bán?

**Câu trả lời: Module STOCK xử lý, được kích hoạt bởi sự kiện từ SALES.**

```
Trách nhiệm phân chia:
┌──────────────┬────────────────────────────────────────────────────┐
│ Module       │ Trách nhiệm                                         │
├──────────────┼────────────────────────────────────────────────────┤
│ SALES        │ Tạo sales_invoice, set warehouse_id, quantity       │
│              │ Kích hoạt sự kiện INVOICE_POSTED                   │
├──────────────┼────────────────────────────────────────────────────┤
│ STOCK        │ Lắng nghe INVOICE_POSTED                           │
│              │ Tạo stock_issue (source=sales_invoice)             │
│              │ Cập nhật warehouse_inventory                       │
├──────────────┼────────────────────────────────────────────────────┤
│ ACCOUNTING   │ Lắng nghe INVOICE_POSTED + STOCK_ISSUE_CONFIRMED   │
│              │ Tạo journal_voucher: Dr 131/111, Cr 511, Dr 632, Cr 156 │
└──────────────┴────────────────────────────────────────────────────┘
```

**Sales KHÔNG trực tiếp sửa warehouse_inventory** — đây là đúng về kiến trúc:
- Sales biết "cần xuất X sản phẩm từ kho Y"
- Stock module xử lý việc xuất kho thực tế
- Tách biệt nghiệp vụ, dễ audit, dễ kiểm soát tồn kho

### 3.2 Cơ chế kích hoạt sự kiện

**Đề xuất: Dùng bảng `bus_event_queue` (Business Event Queue)**

```sql
CREATE TABLE bus_event_queue (
    id              CHAR(36)      NOT NULL,
    event_type      VARCHAR(100)  NOT NULL
                    COMMENT 'INVOICE_POSTED, STOCK_ISSUE_DONE, PAYMENT_RECEIVED...',
    source_module   VARCHAR(50)   NOT NULL,
    source_id       CHAR(36)      NOT NULL,
    source_type     VARCHAR(100)  NOT NULL,
    payload         JSON          NOT NULL,
    status          ENUM('pending','processing','done','failed') NOT NULL DEFAULT 'pending',
    processed_at    DATETIME      NULL,
    attempts        TINYINT       NOT NULL DEFAULT 0,
    error_message   TEXT          NULL,
    branch_id       CHAR(36)      NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    INDEX idx_status    (status),
    INDEX idx_event     (event_type, status),
    INDEX idx_created   (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## IV. KIỂM TRA SỰ KIỆN — ĐẢM BẢO CẢ 2 NGHIỆP VỤ ĐỀU XẢY RA

### 4.1 Bảng sự kiện liên module

| Sự kiện | Module phát | Nghiệp vụ 1 | Nghiệp vụ 2 | Trạng thái |
|---------|-------------|-------------|-------------|-----------|
| Hóa đơn bán được post | SALES | Tạo Stock Issue (STOCK) | Ghi Journal Voucher (ACCOUNTING) | ⚠️ Cần cơ chế đảm bảo |
| Hóa đơn mua được post | PURCHASE | Tạo Stock Receipt (STOCK) | Ghi Journal Voucher (ACCOUNTING) | ⚠️ Cần cơ chế đảm bảo |
| Thu tiền khách hàng | SALES | Cập nhật công nợ (SALES) | Cập nhật quỹ (CASH) | ⚠️ Cần cơ chế đảm bảo |
| Chi tiền cho NCC | PURCHASE | Cập nhật công nợ (PURCHASE) | Cập nhật quỹ (CASH) | ⚠️ Cần cơ chế đảm bảo |
| Trả hàng bán | SALES | Nhập kho hàng hoàn (STOCK) | Ghi Journal Voucher đảo (ACCOUNTING) | ⚠️ Cần cơ chế đảm bảo |
| Trả hàng mua | PURCHASE | Xuất kho hàng trả (STOCK) | Ghi Journal Voucher đảo (ACCOUNTING) | ⚠️ Cần cơ chế đảm bảo |
| Chi lương | PAYROLL | Cập nhật employee_payable | Cập nhật quỹ (CASH) | ⚠️ Cần cơ chế đảm bảo |
| Giao hàng hoàn | SHIPPING | Nhập kho hàng hoàn (STOCK) | Tạo Sales Return (SALES) | ⚠️ Cần cơ chế đảm bảo |
| Kiểm kê kho | STOCK | Điều chỉnh warehouse_inventory | Ghi Journal Voucher (ACCOUNTING) | ⚠️ Cần cơ chế đảm bảo |

### 4.2 Pattern đảm bảo tính nguyên tử

**Giải pháp: Database Transaction + Event Queue**

```
BEGIN TRANSACTION;
    -- Nghiệp vụ chính
    UPDATE sal_sales_invoices SET is_posted=1 WHERE id=:id;
    
    -- Sự kiện 1: Ghi event vào bus queue (trong cùng TX)
    INSERT INTO bus_event_queue (event_type, source_module, source_id, ...) 
    VALUES ('INVOICE_POSTED', 'sales', :invoice_id, ...);
    
    -- Sự kiện 2: Tạo customer_receivable (cùng TX — nhất quán)
    INSERT INTO sal_customer_receivables (...);
    
COMMIT;

-- Sau khi TX commit: scheduler xử lý bus_event_queue
-- → Module STOCK: tạo stock_issue
-- → Module ACCOUNTING: tạo journal_voucher
-- Nếu stock/accounting fail → retry, KHÔNG rollback invoice
```

**Lý do KHÔNG dùng distributed transaction:**
- XAMPP/MySQL không hỗ trợ distributed XA tốt
- Bus queue + retry pattern đơn giản hơn và đủ robust

---

## V. KIỂM TRA LOGIC NGHIỆP VỤ

### 5.1 Sale → Kho: Đã đúng

| Kiểm tra | Kết quả |
|----------|---------|
| `stock_issues.source_document_type = 'SALES_INVOICE'` | ✅ Có field source_document_id/type |
| `stock_issues.customer_id` — biết xuất cho KH nào | ✅ Có |
| Khi hủy invoice → rollback stock_issue | ⚠️ Chưa có cơ chế tự động |
| Khi trả hàng → tạo stock_receipt | ✅ `sales_returns` → `stock_receipts` |

### 5.2 Purchase → Kho: Đã đúng

| Kiểm tra | Kết quả |
|----------|---------|
| `stock_receipts.source_document_type = 'PURCHASE_INVOICE'` | ✅ Có |
| `stock_receipts.supplier_id` | ✅ Có |
| Khi hủy invoice → rollback stock | ⚠️ Chưa có cơ chế |
| Khi trả hàng mua → tạo stock_issue | ✅ purchase_returns → stock_issues |

### 5.3 Cash ↔ Fund ↔ Accounting

| Kiểm tra | Kết quả |
|----------|---------|
| customer_receipts liên kết cash_receipts | ⚠️ **Chưa rõ liên kết** |
| supplier_payments liên kết cash_payments | ⚠️ **Chưa rõ liên kết** |
| salary_payment liên kết cash_payments | ✅ `payroll_records.cash_payment_id` |
| Phiếu thu/chi đều có is_posted → journal | ✅ `cash_receipts.is_posted` |

### 5.4 Vấn đề phát hiện: Customer Receipt ↔ Cash

**Vấn đề:** `customer_receipts` (module Sales) và `cash_receipts` (module Fund) là 2 bảng riêng. Khi thu tiền từ khách → cần tạo CẢ HAI.

**Đề xuất:**
```sql
-- Thêm vào sal_customer_receipts:
ADD COLUMN cash_receipt_id CHAR(36) NULL
COMMENT 'FK → fnd_cash_receipts.id — liên kết phiếu thu quỹ tương ứng';
```

**Tương tự cho supplier_payments:**
```sql
-- Thêm vào pur_supplier_payments:
ADD COLUMN cash_payment_id CHAR(36) NULL
COMMENT 'FK → fnd_cash_payments.id — liên kết phiếu chi quỹ tương ứng';
```

---

## VI. DANH SÁCH VẤN ĐỀ VÀ ĐỀ XUẤT

| # | Vấn đề | Mức độ | Đề xuất |
|---|--------|:------:|---------|
| 1 | Thiếu liên kết customer_receipts ↔ cash_receipts | 🔴 Cao | Thêm `cash_receipt_id` vào customer_receipts |
| 2 | Thiếu liên kết supplier_payments ↔ cash_payments | 🔴 Cao | Thêm `cash_payment_id` vào supplier_payments |
| 3 | Không có cơ chế khi hủy invoice → rollback kho | 🔴 Cao | Thêm bus_event_queue cho event INVOICE_CANCELLED |
| 4 | Thiếu bảng bus_event_queue | 🔴 Cao | Tạo bảng để đảm bảo cross-module events |
| 5 | Sales Return chưa rõ liên kết stock_receipt | 🟡 Trung bình | Thêm `stock_receipt_id` vào sales_returns |
| 6 | Purchase Return chưa rõ liên kết stock_issue | 🟡 Trung bình | Thêm `stock_issue_id` vào purchase_returns |
| 7 | Shipping Return → Stock Receipt: cần xác nhận flow | 🟡 Trung bình | `return_shipments.stock_receipt_id` đã có ✅ |
| 8 | Khi chuyển kho, thiếu chi tiết stock_transfer_lines | 🟡 Trung bình | Thêm bảng `inv_stock_transfer_lines` |
| 9 | Payroll advance liên kết cash_payment có nhưng payment chưa có FK rõ | 🟢 Thấp | Đã có `salary_advances.cash_payment_id` |
