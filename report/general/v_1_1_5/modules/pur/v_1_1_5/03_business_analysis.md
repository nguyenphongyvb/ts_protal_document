# MODULE PUR — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- `delivery_staff_id` đổi FK → `sys_profiles.id`; cập nhật query liên quan
- Thêm UC-PUR-07 (Xem bảng tổng hợp), UC-PUR-08 (Lập PO từ tổng hợp)

---

## I. PHÂN TÍCH CÁC NGHIỆP VỤ CHÍNH

### 1.1 Chu trình mua hàng đầy đủ (từ yêu cầu)

```
Phiếu đề xuất → PO (chọn shipping_type) → Hóa đơn mua → Nhập kho → Thanh toán
                  │
                  ├── shipping_type = none
                  │   → Không theo dõi VC; chỉ hạch toán hàng hóa
                  │
                  ├── shipping_type = internal
                  │   → delivery_staff_id: sys_profiles.id (EMPLOYEE) — NV nội bộ lấy hàng
                  │   → PRL tính phụ cấp giao vận cho NV trong kỳ
                  │
                  └── shipping_type = external
                      → carrier_id: đơn vị VC thuê ngoài
                      → shipping_fee: hạch toán vào kho hoặc chi phí riêng
```

### 1.2 Chu trình lập PO từ danh sách items yêu cầu (MỚI — v1.1.5)

```
1. Quản lý mở màn hình PUR-AGG-01
   → Thấy danh sách phẳng từng dòng phiếu yêu cầu còn chờ PO
   → Mỗi hàng: Tên SP | ĐVT | SL chờ PO | Số phiếu YC | Ngày YC | NV lập
   → Có thể lọc theo sản phẩm, ngày, phiếu yêu cầu

2. Tick chọn các dòng muốn đặt (thường chung 1 nhà cung cấp)
   → Có thể chọn từ nhiều phiếu yêu cầu khác nhau

3. Nhấn "Lập PO"
   → Mở form lập PO với các dòng đã chọn điền sẵn
   → Quản lý điều chỉnh trong form:
        - Số lượng đặt (mặc định = pending_qty; không vượt pending_qty)
        - Đơn giá (mặc định = unit_price_estimate)
        - Thêm dòng mới nếu cần (đặt thêm hàng ngoài yêu cầu)
        - Xóa dòng không muốn đặt lần này
        - Chọn nhà cung cấp
        - Chọn shipping_type + delivery_staff / carrier
        - Ngày giao hàng dự kiến, điều khoản thanh toán

4. Xác nhận → hệ thống tạo PO + cập nhật quantity_in_po
5. Danh sách items tự làm mới; dòng đã đặt đủ biến mất khỏi danh sách
```

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-PUR-01: Lập PO với phương thức vận chuyển

```
Actor: Quản lý (permission: pur.purchase_order.create)

Steps:
  1. Tạo pur_purchase_orders (supplier_id, document_date...)
  2. Chọn shipping_type:
     a. none → không cần thêm thông tin
     b. internal → chọn delivery_staff_id (sys_profiles.id, type_code=EMPLOYEE)
     c. external → chọn carrier_id (shp_carriers); nhập shipping_fee ước tính
  3. Thêm pur_purchase_order_lines (sản phẩm, SL, đơn giá)
  4. Gửi PO cho NCC

Ràng buộc:
  - shipping_type=internal → delivery_staff_id NOT NULL, sys_profiles.type_code=EMPLOYEE
  - shipping_type=external → carrier_id NOT NULL
  - shipping_type=none → delivery_staff_id=NULL, carrier_id=NULL
```

### UC-PUR-02: Ghi sổ hóa đơn mua — Vận chuyển nội bộ

```
Actor: Kế toán
shipping_type = internal

Steps:
  1. Tạo pur_purchase_invoices từ PO
     Kế thừa: shipping_type=internal, delivery_staff_id=sys_profiles.id, shipping_fee
     Chọn: shipping_cost_method (into_stock hoặc expense)
  2. Ghi sổ:
     a. INSERT pur_supplier_payables
     b. EMIT PURCHASE_INVOICE_POSTED
        → [ACC] Dr 156 (subtotal ± shipping nếu into_stock), Dr 1331, Cr 331
        → [INV] INSERT inv_stock_receipts
     c. Nếu shipping_cost_method=expense:
        EMIT PURCHASE_SHIPPING_EXPENSE
        → [ACC] Dr 6411 (shipping_fee), Cr 331
     d. EMIT PURCHASE_INTERNAL_DELIVERY
        payload: {invoice_id, delivery_staff_id (sys_profiles.id), delivery_date, shipping_fee}
        → [PRL] Ghi nhận chuyến giao vận cho NV trong tháng
```

### UC-PUR-03: Ghi sổ hóa đơn mua — Vận chuyển bên ngoài

```
Actor: Kế toán
shipping_type = external

Steps:
  1. Tạo pur_purchase_invoices từ PO
     shipping_type=external, carrier_id=..., shipping_fee (thực tế)
     Chọn: shipping_cost_method
  2. Ghi sổ:
     a. INSERT pur_supplier_payables
     b. EMIT PURCHASE_INVOICE_POSTED
        → [ACC] Dr 156, Dr 1331, Cr 331
     c. Nếu shipping_cost_method=expense:
        EMIT PURCHASE_SHIPPING_EXPENSE
        → [ACC] Dr 6411 (shipping_fee), Cr 331/111/112
     d. Nếu shipping_cost_method=into_stock:
        INV handler: cộng shipping_fee vào avg_cost khi nhập kho

Lưu ý:
  - Nhiều trường hợp NCC tính phí VC trong giá hàng → shipping_type=none
  - Chỉ dùng shipping_type=external khi phí VC được tách biệt rõ ràng
```

### UC-PUR-04: Cập nhật trạng thái yêu cầu sau nhập kho

```
Trigger: STOCK_RECEIPT_CONFIRMED event từ INV
Steps:
  1. Tìm PO liên kết với stock_receipt
  2. Cập nhật received_quantity trên pur_purchase_order_lines
  3. Nếu received đủ → cập nhật PO status=4 (Hoàn thành)
  4. Cập nhật pur_purchase_request_lines.status tương ứng
```

### UC-PUR-05: Hủy PO có liên kết yêu cầu

```
⚠️ Tất cả bước 1-3 PHẢI trong cùng 1 PostgreSQL transaction.
   Nếu tách TX: PO bị hủy nhưng quantity_in_po không giảm → request line bị block vĩnh viễn.

Steps (1 atomic transaction):
  1. SELECT pur_purchase_order_sources WHERE order_id = :id
     → lấy danh sách (request_line_id, ordered_qty)

  2. UPDATE pur_purchase_orders SET status = 5 (Hủy)

  3. Với mỗi dòng liên kết:
     UPDATE pur_purchase_request_lines
     SET quantity_in_po = quantity_in_po - :ordered_qty
     WHERE id = :request_line_id
     AND quantity_in_po >= :ordered_qty  ← guard tránh âm

  4. INSERT bus_event_queue (PURCHASE_REQUEST_LINE_REVERTED, payload)
     INSERT bus_event_dispatch_queue (event_id, target_module='ntf', status='pending')
     ← cùng TX — sự kiện chỉ tồn tại nếu cancel commit thành công

  5. COMMIT → scheduler sẽ dispatch sự kiện đến NTF async
```

### UC-PUR-07: Xem danh sách items yêu cầu chờ PO (PUR-AGG-01) — MỚI

```
Actor: Quản lý mua hàng (permission: pur.aggregated_request.view)

Steps:
  1. Mở màn hình PUR-AGG-01
  2. Hệ thống query:
       SELECT prl.id, prl.product_id, prl.unit_id,
              (prl.quantity_approved - prl.quantity_in_po) AS pending_qty,
              prl.unit_price_estimate,
              pr.document_number AS request_no,
              pr.document_date,
              p.name AS product_name,
              u.name AS unit_name
       FROM pur_purchase_request_lines prl
       JOIN pur_purchase_requests pr ON pr.id = prl.request_id
       JOIN inv_products p            ON p.id = prl.product_id
       JOIN inv_units_of_measure u    ON u.id = prl.unit_id
       WHERE pr.status IN (2, 3)
         AND prl.quantity_in_po < prl.quantity_approved
         AND pr.branch_id = :branch_id
       ORDER BY pr.document_date ASC, p.name ASC

  3. Hiển thị dạng bảng có checkbox:
       ☐ | Tên SP | ĐVT | SL chờ PO | Giá ước tính | Số phiếu YC | Ngày YC | NV lập

  4. Hỗ trợ lọc: theo tên sản phẩm, khoảng ngày yêu cầu, số phiếu YC
  5. Hỗ trợ sắp xếp: theo ngày YC (cũ nhất lên đầu là mặc định), theo tên SP

Kết quả: Quản lý thấy rõ từng item đang chờ, gốc từ phiếu yêu cầu nào,
         dễ nhóm để đặt chung 1 PO cho 1 nhà cung cấp.
```

### UC-PUR-08: Lập PO từ danh sách items đã chọn (PUR-AGG-02) — MỚI

```
Actor: Quản lý mua hàng (permission: pur.purchase_order.create_from_agg)

Precondition: Đang ở màn hình PUR-AGG-01, đã tick chọn ≥ 1 dòng

Steps:
  1. Nhấn "Lập PO"
     → Mở form lập PO (tương tự form PO thông thường, nhưng có section "Items từ yêu cầu")

  2. Form PO hiển thị:
     Section "Thông tin PO":
       - Nhà cung cấp (bắt buộc chọn; không tự điền vì 1 NCC = 1 PO)
       - Ngày đặt hàng (mặc định = hôm nay)
       - Ngày giao hàng dự kiến
       - Điều khoản thanh toán
       - Phương thức vận chuyển (shipping_type + delivery_staff / carrier)
       - Ghi chú

     Section "Dòng sản phẩm" (điền sẵn từ items đã tick):
       | Tên SP | ĐVT | SL đặt | Đơn giá | Thuế | Thành tiền | Từ phiếu YC | [Xóa] |
       Mỗi dòng còn hiển thị "Từ phiếu YC: PR001" để quản lý biết gốc nguồn
       → Cho phép: sửa SL đặt (validate ≤ pending_qty), sửa đơn giá
       → Cho phép: xóa dòng (loại khỏi PO lần này; request line không bị ảnh hưởng)
       → Cho phép: thêm dòng mới (đặt thêm hàng ngoài yêu cầu — không có request_line_id)

     Footer: Tổng tiền hàng | Thuế | Phí VC | Tổng cộng

  3. Quản lý kiểm tra, điều chỉnh → nhấn "Xác nhận tạo PO"

  4. Hệ thống thực hiện trong 1 transaction:
       a. Validate lại: với mỗi dòng gốc từ request line,
          kiểm tra (quantity_approved - quantity_in_po) >= :ordered_qty
          → Nếu fail (race condition): báo lỗi, yêu cầu làm mới màn hình

       b. INSERT pur_purchase_orders (status=1=Nháp, created_from_requests=1)

       c. INSERT pur_purchase_order_lines (N dòng)
            - Dòng từ request: warehouse_id lấy từ request line gốc
            - Dòng thêm mới: quản lý chọn warehouse

       d. INSERT pur_purchase_order_sources (chỉ cho dòng gốc từ request)
            (order_id, request_id, request_line_id, order_line_id)

       e. UPDATE pur_purchase_request_lines
            SET quantity_in_po = quantity_in_po + :ordered_qty
            WHERE id IN (danh sách request_line_id của dòng gốc)

       f. INSERT bus_event_queue (PURCHASE_REQUEST_LINE_IN_PROGRESS)
          INSERT bus_event_dispatch_queue (event_id, target_module='ntf', status='pending')
          ← cùng TX — sự kiện chỉ tồn tại nếu toàn bộ transaction commit thành công

  5. Chuyển về màn hình PUR-AGG-01 (tự làm mới)
     [Hoặc] Quản lý có thể nhấn "Gửi PO" ngay → status=2=Đã gửi NCC

Ràng buộc:
  - ordered_qty ≤ pending_qty (validate cả UI lẫn transaction)
  - Nhà cung cấp bắt buộc chọn trước khi xác nhận
  - Phải có ít nhất 1 dòng sản phẩm trong PO
```

### UC-PUR-09: Thống kê mua hàng theo vận chuyển (PUR-RPT-02)

```sql
SELECT
  pi.shipping_type,
  COUNT(pi.id)              AS invoice_count,
  SUM(pi.total_amount)      AS total_purchase_amount,
  SUM(pi.shipping_fee)      AS total_shipping_fee,
  COUNT(CASE WHEN pi.shipping_cost_method='into_stock' THEN 1 END) AS into_stock_count,
  COUNT(CASE WHEN pi.shipping_cost_method='expense'    THEN 1 END) AS expense_count
FROM pur_purchase_invoices pi
WHERE pi.branch_id = :branch_id
  AND pi.is_posted = 1
  AND pi.document_date BETWEEN :from AND :to
GROUP BY pi.shipping_type
ORDER BY total_purchase_amount DESC;
```

---

## III. KIỂM TRA CÔNG NỢ PHẢI TRẢ

```sql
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

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Nhập kho 2 lần cùng 1 hóa đơn | 🔴 | INV handler check source_id; idempotency |
| Phí VC tính vào kho nhưng INV không cộng vào avg_cost | 🔴 | INV handler đọc shipping_cost_method từ payload |
| quantity_in_po lớn hơn quantity_approved | 🔴 | Validate trước khi INSERT PO line |
| NV giao vận bị ghi nhận nhiều lần cùng 1 chuyến | 🟡 | PURCHASE_INTERNAL_DELIVERY idempotency bằng invoice_id |
| delivery_staff_id trỏ sai type (không phải EMPLOYEE) | 🟡 | Validate type_code=EMPLOYEE trước lưu |
| Phí VC ước tính (PO) khác thực tế (HĐ) | 🟡 | Cho phép sửa shipping_fee trên HĐ trước khi ghi sổ |
| quantity_in_po không được cập nhật khi hủy PO | 🟡 | UC-PUR-05 toàn bộ trong 1 TX — UPDATE quantity_in_po cùng với UPDATE PO.status |
