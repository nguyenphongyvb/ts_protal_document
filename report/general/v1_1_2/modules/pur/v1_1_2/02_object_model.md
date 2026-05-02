# MODULE PUR — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.3 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1.2:** Bổ sung trạng thái dòng yêu cầu (Đang nhập / Nhận thiếu); thêm ordered_quantity, received_quantity; luồng NTF sau lập PO

---

## I. BIỂU ĐỒ QUAN HỆ

```
usr_users (requested_by)
        │
        ├── pur_purchase_requests ──► pur_purchase_request_lines ──► inv_products
        │         │                              │
        │         │                   pur_purchase_order_sources
        │         │                              │
sys_profiles (SUPPLIER)                          ▼
        │                         pur_purchase_order_lines
        ├── pur_purchase_orders ──────────────────┘
        │         │
        │         ▼
        ├── pur_purchase_invoices ──► pur_purchase_invoice_lines ──► inv_products
        │         │
        │    pur_supplier_payables
        │         │
        │    pur_supplier_payments ──► pur_supplier_payment_allocations
        │         │
        │         └──► fnd_cash_payments (cash_payment_id)
        │
        └── pur_purchase_returns ──► pur_purchase_return_lines
                  │
                  └──► inv_stock_issues (stock_issue_id)
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### PurchaseRequest (`pur_purchase_requests`)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số phiếu đề xuất (auto: YCM-YYYY-NNNN) |
| document_date | DATE | Ngày lập phiếu |
| requested_by | CHAR(36) | FK → usr_users.id — nhân viên lập |
| status | TINYINT | 1=Nháp, 2=Đã gửi QL, 3=Đang xử lý, 4=Đã có PO, 5=Đã nhận hàng, 6=Hủy |
| branch_id | CHAR(36) | Chi nhánh |

### PurchaseRequestLine (`pur_purchase_request_lines`)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| request_id | CHAR(36) | FK → pur_purchase_requests |
| product_id | CHAR(36) | Sản phẩm cần mua |
| requested_quantity | DECIMAL(18,4) | Số lượng yêu cầu |
| **ordered_quantity** | DECIMAL(18,4) | **MỚI** — SL đã đưa vào PO (có thể ≠ requested_quantity) |
| **received_quantity** | DECIMAL(18,4) | **MỚI** — SL đã thực nhận từ phiếu nhập kho |
| estimated_price | DECIMAL(18,4) | Đơn giá ước tính (tùy chọn) |
| suggested_supplier_id | CHAR(36) | NCC gợi ý từ nhân viên |
| warehouse_id | CHAR(36) | Kho cần nhập |
| status | TINYINT | **Xem bảng trạng thái mục 4.5 của functional spec** |

### PurchaseOrderSource (`pur_purchase_order_sources`)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| order_id | CHAR(36) | FK → pur_purchase_orders |
| request_id | CHAR(36) | FK → pur_purchase_requests |
| request_line_id | CHAR(36) | FK → pur_purchase_request_lines |
| order_line_id | CHAR(36) | FK → pur_purchase_order_lines |

### PurchaseOrder (`pur_purchase_orders`)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số PO |
| supplier_id | CHAR(36) | FK → sys_profiles (SUPPLIER) |
| subtotal / tax_amount / total_amount | DECIMAL(18,4) | Tổng tiền |
| status | TINYINT | 1=Nháp, 2=Đã gửi NCC, 3=Đang nhận, 4=Hoàn thành, 5=Hủy |
| created_from_requests | TINYINT(1) | 1=Từ yêu cầu, 0=Trực tiếp |

### PurchaseInvoice (`pur_purchase_invoices`)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| document_number | VARCHAR(50) | Số chứng từ nội bộ |
| supplier_invoice_number | VARCHAR(100) | Số hóa đơn của NCC |
| payment_method | ENUM | cash / bank / credit |
| status | TINYINT | 1=Nháp, 2=Đã ghi sổ, 3=Hủy |
| payment_status | TINYINT | 1=Chưa TT, 2=TT một phần, 3=Đã TT đủ |

---

## III. LUỒNG TRẠNG THÁI

### Phiếu yêu cầu (`pur_purchase_requests.status`)

```
Nháp (1) ──→ Đã gửi QL (2) ──→ Đang xử lý (3) ──→ Đã có PO (4) ──→ Đã nhận hàng (5)
                  │                                                          │
                  └────────────────────── Hủy (6) ◄────────────────────────┘
```

- Chuyển 2→3: khi ít nhất 1 dòng bắt đầu được đưa vào PO
- Chuyển 3→4: khi tất cả dòng đã có PO
- Chuyển 4→5: khi tất cả dòng đã nhận đủ hàng

### Dòng yêu cầu (`pur_purchase_request_lines.status`)

```
Chờ (1) ──→ Đã gửi QL (2) ──→ Đang nhập hàng (3) ──→ Đã nhận đủ (4)
                │                       │
                │               Nhận thiếu (5)
                └─────────────────────────────→ Hủy (6)
```

- Chuyển 2→3: quản lý lập PO từ dòng này (set `ordered_quantity`)
- Chuyển 3→4: `received_quantity >= ordered_quantity` (sau STOCK_RECEIPT_CONFIRMED)
- Chuyển 3→5: `0 < received_quantity < ordered_quantity`
- Hủy PO → hoàn về (3→2), `ordered_quantity = 0`

### Hóa đơn mua (`pur_purchase_invoices.status`)

```
Nháp (1) ──→ Đã ghi sổ (2) ──→ Hủy (3)
```

**Khi ghi sổ (`PURCHASE_INVOICE_POSTED`):**
1. Tạo `pur_supplier_payables`
2. INSERT `bus_event_queue {PURCHASE_INVOICE_POSTED}`
3. [Async] INV: tạo `inv_stock_receipts`
4. [Async] ACC: journal Dr 156+1331 / Cr 331
5. [Async] PUR: cập nhật `received_quantity` trên request lines → xác định Đã nhận / Nhận thiếu

---

## IV. SỰ KIỆN BUS (PUR events)

| Event type | Phát sinh khi | Xử lý |
|-----------|--------------|-------|
| `PURCHASE_INVOICE_POSTED` | Ghi sổ hóa đơn mua | INV: nhập kho; ACC: hạch toán |
| `PURCHASE_REQUEST_LINE_IN_PROGRESS` | PO được lập từ dòng yêu cầu | NTF: thông báo NV lập phiếu |
| `PURCHASE_REQUEST_LINE_REVERTED` | PO bị hủy, dòng yêu cầu hoàn lại | NTF: thông báo NV |
| `STOCK_RECEIPT_CONFIRMED` | Phiếu nhập kho xác nhận | PUR: cập nhật received_quantity + status dòng yêu cầu |

---

## V. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| SYS | `supplier_id` → `sys_profiles` (type=SUPPLIER) |
| USR | `requested_by` → `usr_users` |
| INV | `PURCHASE_INVOICE_POSTED` → INV tạo stock_receipt; `STOCK_RECEIPT_CONFIRMED` → PUR cập nhật request lines |
| FND | `cash_payment_id` → `fnd_cash_payments` |
| ACC | Nhận `PURCHASE_INVOICE_POSTED` → journal mua hàng |
| NTF | Nhận `PURCHASE_REQUEST_LINE_IN_PROGRESS` → gửi thông báo NV |
| SHP | `shp_reconciliations.purchase_invoice_id` → `pur_purchase_invoices.id` |
