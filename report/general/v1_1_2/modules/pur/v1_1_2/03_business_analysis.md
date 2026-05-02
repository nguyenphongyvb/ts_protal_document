# MODULE PUR — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.3 | **Ngày:** 20/04/2026
**Thay đổi từ v1.1.2:** Phân tích luồng yêu cầu → PO chi tiết; use cases mới cho thông báo PO và cập nhật trạng thái sau nhập kho

---

## I. PHÂN TÍCH CÁC NGHIỆP VỤ CHÍNH

### 1.1 Chu trình mua hàng đầy đủ (từ yêu cầu)

```
Phiếu đề xuất nhập → PO → Hóa đơn mua → Nhập kho → Thanh toán

Phiếu đề xuất nhập (pur_purchase_requests):
  - NV ghi lại nhu cầu nhập hàng (có thể nhiều sản phẩm)
  - Không ghi sổ, không ảnh hưởng tồn kho

PO (pur_purchase_orders):
  - Quản lý lập từ 1+ phiếu yêu cầu (hoặc tạo trực tiếp)
  - Gửi NCC để đặt hàng
  - Không ghi sổ kế toán, không ảnh hưởng kho

Hóa đơn mua (pur_purchase_invoices):
  - Khi ghi sổ: nhập kho + tạo công nợ phải trả
  - Journal: Dr 156+1331, Cr 331

Thanh toán (pur_supplier_payments):
  - Phân bổ vào từng hóa đơn
  - Journal: Dr 331, Cr 111/112
```

### 1.2 Chu trình mua hàng trực tiếp (không qua yêu cầu)

```
PO trực tiếp → Hóa đơn mua → Nhập kho → Thanh toán

PO (created_from_requests=0):
  - Quản lý tạo thẳng, không liên kết phiếu yêu cầu nào
  - Phù hợp: mua theo kế hoạch, mua thêm ngoài yêu cầu
```

### 1.3 Điểm cải tiến từ v1.1.2 → v1.1.3

| # | Vấn đề trong v1.1.2 | Mức độ | Giải pháp v1.1.3 |
|---|---------------------|:------:|------------------|
| 1 | AGG-01 hiển thị theo sản phẩm gộp, không thấy phiếu từng NV | 🔴 | Đổi sang danh sách theo phiếu; click để xem chi tiết |
| 2 | Thiếu trạng thái "Đang nhập hàng" trên dòng yêu cầu | 🔴 | Thêm status=3 (Đang nhập); phân biệt với "Đã nhận hàng" |
| 3 | Không biết SL thực tế được đặt vào PO (có thể ≠ yêu cầu) | 🔴 | Thêm `ordered_quantity` + `received_quantity` vào request_lines |
| 4 | NV không biết yêu cầu của mình đã được xử lý chưa | 🟡 | Sự kiện `PURCHASE_REQUEST_LINE_IN_PROGRESS` → NTF thông báo |
| 5 | Không phân biệt nhận đủ vs nhận thiếu | 🟡 | Thêm status=5 (Nhận thiếu) cho request_lines |
| 6 | Hủy PO không hoàn trạng thái yêu cầu | 🟡 | Hoàn status dòng → 2 khi hủy PO |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-PUR-REQ-01: Nhân viên tạo và gửi phiếu đề xuất nhập

```
Actor: Nhân viên (permission: pur.purchase_request.create)

Steps:
  1. NV tạo pur_purchase_requests (status=1, Nháp)
  2. NV thêm các dòng sản phẩm vào pur_purchase_request_lines:
     - product_id, unit_id, requested_quantity
     - estimated_price (tùy chọn)
     - suggested_supplier_id (tùy chọn)
     - warehouse_id (bắt buộc — kho cần nhập)
  3. NV click "Gửi quản lý":
     UPDATE pur_purchase_requests.status = 2
     INSERT bus_event_queue (PURCHASE_REQUEST_SUBMITTED)
     INSERT aud_module_queue

Ràng buộc:
  - Chỉ sửa được khi status=1 (Nháp)
  - Chỉ hủy được khi status ∈ {1, 2} và chưa có dòng nào đang trong PO
```

### UC-PUR-AGG-01: Quản lý xem danh sách phiếu yêu cầu

```
Actor: Quản lý (permission: pur.purchase_request.view_all)

Steps:
  1. Truy vấn pur_purchase_requests WHERE branch_id = ? AND status IN (2,3,4)
     ORDER BY document_date DESC
     Hiển thị: số phiếu, ngày, NV lập, tổng SL dòng, trạng thái
  2. Click vào một phiếu → xem chi tiết pur_purchase_request_lines:
     Hiển thị: sản phẩm, SL yêu cầu, SL đặt PO, SL nhận, trạng thái dòng
  3. Lọc: theo NV, theo trạng thái, theo ngày, theo sản phẩm

Lưu ý:
  - Danh sách là TỪng phiếu (1 row = 1 phiếu), không gộp sản phẩm
  - Quản lý thấy phiếu của TẤT CẢ nhân viên trong branch
```

### UC-PUR-AGG-04: Quản lý lập PO từ danh sách yêu cầu

```
Actor: Quản lý (permission: pur.purchase_order.create_from_request)

Steps:
  1. Quản lý chọn 1 hoặc nhiều phiếu yêu cầu (checkbox)
     Hoặc mở chi tiết 1 phiếu và chọn các dòng cụ thể
  2. Click "Lập PO"
  3. Hệ thống mở form tạo PO điền sẵn:
     - Danh sách sản phẩm từ các dòng đã chọn
     - SL = requested_quantity (có thể sửa)
     - Đơn giá = estimated_price (có thể sửa)
     - Kho = warehouse_id từ dòng yêu cầu
     - NCC mặc định = suggested_supplier_id đa số (quản lý chọn lại nếu cần)
  4. Quản lý điều chỉnh PO:
     - Thêm sản phẩm mới (ngoài yêu cầu)
     - Xóa sản phẩm không muốn đặt lần này
     - Sửa SL, đơn giá
  5. Quản lý lưu PO → Hệ thống xử lý trong 1 transaction:
     a. INSERT pur_purchase_orders (created_from_requests=1)
     b. INSERT pur_purchase_order_lines
     c. INSERT pur_purchase_order_sources (liên kết từng order_line ← request_line)
     d. UPDATE pur_purchase_request_lines SET
           status = 3,
           ordered_quantity = <SL trên PO line tương ứng>
        (chỉ các request_lines có trong pur_purchase_order_sources)
     e. INSERT bus_event_queue {PURCHASE_REQUEST_LINE_IN_PROGRESS}
        payload: {order_id, request_lines: [{request_line_id, requested_qty, ordered_qty}]}

Xử lý sự kiện PURCHASE_REQUEST_LINE_IN_PROGRESS [NTF Handler]:
  - Group theo requested_by (NV lập phiếu)
  - Với mỗi NV, gửi thông báo:
    "Yêu cầu của bạn đã được lập PO [số PO]
     Chi tiết:
     - [Sản phẩm A]: yêu cầu X, đặt Y [nếu Y<X: ghi '(nhập một phần)']
     - [Sản phẩm B]: yêu cầu X, đặt X"
```

### UC-PUR-03: Ghi sổ hóa đơn mua (không đổi từ v1.1.2)

```
Steps:
  1. pur_purchase_invoices.is_posted = 1, status = 2
  2. INSERT pur_supplier_payables
  3. INSERT bus_event_queue {PURCHASE_INVOICE_POSTED}
  4. INSERT aud_module_queue

  [INV Handler — async]:
  5. INSERT inv_stock_receipts (source_type=PO, source_id=invoice.purchase_order_id)
  6. INSERT inv_stock_receipt_lines
  7. UPDATE inv_warehouse_inventory (qty += n, recalc avg_cost)
  8. INSERT bus_event_queue {STOCK_RECEIPT_CONFIRMED}

  [ACC Handler — async]:
  9. Journal: Dr 156 (subtotal), Dr 1331 (tax), Cr 331 (total)
```

### UC-PUR-04: Cập nhật trạng thái yêu cầu sau nhập kho *(MỚI)*

```
Trigger: STOCK_RECEIPT_CONFIRMED event
  payload: {stock_receipt_id, source_type, source_id (= purchase_order_id)}

[PUR Handler — async]:
  1. IF source_type ≠ 'PURCHASE_ORDER' → bỏ qua
  2. Lấy po_id = source_id
  3. SELECT * FROM pur_purchase_order_sources WHERE order_id = po_id
  4. Với từng source record:
     a. Lấy qty_received = inv_stock_receipt_lines.received_quantity
        (WHERE stock_receipt_id = ? AND product_id = request_line.product_id)
     b. UPDATE pur_purchase_request_lines:
        received_quantity += qty_received
        Tính trạng thái mới:
          IF received_quantity >= ordered_quantity → status = 4 (Đủ)
          ELSE IF received_quantity > 0 → status = 5 (Thiếu)
          -- status vẫn = 3 nếu received_quantity = 0
  5. Cập nhật request header status:
     SELECT DISTINCT status FROM pur_purchase_request_lines WHERE request_id = ?
     - ALL = 4 → request.status = 5 (Đã nhận hàng)
     - ANY = 4 OR 5 → request.status = 3 (Đang xử lý)

Ràng buộc:
  - Idempotency: dùng bus_processed_events để không xử lý 2 lần
  - received_quantity là tích lũy (nhập nhiều đợt)
```

### UC-PUR-05: Hủy PO có liên kết yêu cầu *(MỚI)*

```
Steps:
  1. Validate: chỉ hủy khi status ∈ {1, 2} (Nháp, Đã gửi NCC)
     Không hủy khi đã có hóa đơn mua liên kết
  2. UPDATE pur_purchase_orders.status = 5
  3. Với từng pur_purchase_order_sources WHERE order_id = ?:
     UPDATE pur_purchase_request_lines SET status = 2, ordered_quantity = 0
  4. INSERT bus_event_queue {PURCHASE_REQUEST_LINE_REVERTED}
     → NTF: thông báo NV "PO đã hủy, yêu cầu chờ xử lý lại"
```

---

## III. KIỂM TRA CÔNG NỢ PHẢI TRẢ

```sql
-- Công nợ NCC khớp TK 331?
SELECT
  sp.branch_id,
  SUM(sp.amount_remaining) AS book_payable,
  gl.closing_credit - gl.closing_debit AS gl_balance_331,
  SUM(sp.amount_remaining) - (gl.closing_credit - gl.closing_debit) AS diff
FROM pur_supplier_payables sp
JOIN acc_general_ledger gl ON
  gl.branch_id = sp.branch_id AND gl.account_number = '331'
  AND gl.fiscal_year = YEAR(NOW()) AND gl.fiscal_period = MONTH(NOW())
WHERE sp.status NOT IN (3)
GROUP BY sp.branch_id
HAVING ABS(diff) > 0.01;
```

```sql
-- Phiếu yêu cầu còn chờ xử lý (chưa vào PO)
SELECT
  pr.document_number, pr.document_date,
  u.full_name AS requested_by,
  COUNT(prl.id) AS total_lines,
  SUM(CASE WHEN prl.status = 2 THEN 1 ELSE 0 END) AS pending_lines
FROM pur_purchase_requests pr
JOIN usr_users u ON u.id = pr.requested_by
JOIN pur_purchase_request_lines prl ON prl.request_id = pr.id
WHERE pr.status IN (2, 3)
GROUP BY pr.id
HAVING pending_lines > 0
ORDER BY pr.document_date ASC;
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Nhập kho 2 lần cùng 1 hóa đơn | 🔴 | INV handler check source_id trước INSERT; idempotency key |
| Thanh toán vượt quá công nợ | 🔴 | CHECK `amount_remaining >= 0` + app validation |
| SL đặt PO < SL yêu cầu không được thông báo | 🟡 | So sánh ordered_qty vs requested_qty khi gửi NTF; ghi rõ "nhập một phần" |
| Nhận hàng nhiều đợt (partial shipments) | 🟡 | `received_quantity` là trường tích lũy; tính status sau mỗi lần nhập |
| Hủy PO khi đã có hóa đơn liên kết | 🔴 | Validate: từ chối hủy nếu có purchase_invoice_id liên kết |
| NV gửi trùng yêu cầu cùng sản phẩm | 🟡 | App-level cảnh báo trùng (warning, không block) |
| Tồn kho âm khi nhập từ yêu cầu | 🟢 | Không áp dụng (nhập vào kho); check SYS inventory policy chỉ khi xuất |
