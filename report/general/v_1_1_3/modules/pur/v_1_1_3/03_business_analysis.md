# MODULE PUR — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:** Phân tích chi tiết 3 loại vận chuyển mua hàng; use cases mới cho phí VC và giao vận nội bộ

---

## I. PHÂN TÍCH CÁC NGHIỆP VỤ CHÍNH

### 1.1 Chu trình mua hàng đầy đủ (từ yêu cầu)

*(Không đổi cơ bản từ v1.1.2 — xem thêm điểm mới về vận chuyển)*

```
Phiếu đề xuất → PO (chọn shipping_type) → Hóa đơn mua → Nhập kho → Thanh toán
                  │
                  ├── shipping_type = none
                  │   → Không theo dõi VC; chỉ hạch toán hàng hóa
                  │
                  ├── shipping_type = internal
                  │   → delivery_staff_id: NV nội bộ đến NCC lấy hàng
                  │   → PRL tính phụ cấp giao vận cho NV trong kỳ
                  │
                  └── shipping_type = external
                      → carrier_id: đơn vị VC thuê ngoài
                      → shipping_fee: hạch toán vào kho hoặc chi phí riêng
```

### 1.2 Điểm cải tiến từ v1.1.2 → v1.1.3

| # | Vấn đề trong v1.1.2 | Mức độ | Giải pháp v1.1.3 |
|---|---------------------|:------:|------------------|
| 1 | Không phân biệt hàng mua có/không có vận chuyển | 🟡 | Thêm `shipping_type` vào PO và HĐ mua |
| 2 | Không ghi nhận NV nội bộ lấy hàng về | 🟡 | Thêm `delivery_staff_id`; sự kiện PURCHASE_INTERNAL_DELIVERY → PRL |
| 3 | Phí vận chuyển mua hàng không được hạch toán | 🟡 | Thêm `shipping_fee`, `shipping_cost_method`; 2 tùy chọn hạch toán |
| 4 | Chưa có tùy chọn phí VC vào giá nhập kho vs chi phí | 🟡 | `shipping_cost_method`: into_stock / expense |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-PUR-01: Lập PO với phương thức vận chuyển (MỚI)

```
Actor: Quản lý (permission: pur.purchase_order.create)

Steps:
  1. Tạo pur_purchase_orders (supplier_id, document_date...)
  2. Chọn shipping_type:
     a. none → không cần thêm thông tin
     b. internal → chọn delivery_staff_id (NV giao vận nội bộ)
     c. external → chọn carrier_id (shp_carriers); nhập shipping_fee ước tính
  3. Thêm pur_purchase_order_lines (sản phẩm, SL, đơn giá)
  4. Gửi PO cho NCC

Ràng buộc:
  - shipping_type=internal → delivery_staff_id NOT NULL
  - shipping_type=external → carrier_id NOT NULL
  - shipping_type=none → delivery_staff_id=NULL, carrier_id=NULL
```

### UC-PUR-02: Ghi sổ hóa đơn mua — Trường hợp vận chuyển nội bộ (MỚI)

```
Actor: Kế toán
shipping_type = internal

Steps:
  1. Tạo pur_purchase_invoices từ PO
     Kế thừa: shipping_type=internal, delivery_staff_id=NV_id, shipping_fee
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
        payload: {invoice_id, delivery_staff_id, delivery_date, shipping_fee}
        → [PRL] Ghi nhận chuyến giao vận cho delivery_staff_id trong tháng này
```

### UC-PUR-03: Ghi sổ hóa đơn mua — Trường hợp vận chuyển bên ngoài (MỚI)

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
        → [ACC] Dr 6411 (shipping_fee), Cr 331 (nếu phí VC tính vào HĐ NCC)
        Hoặc: Cr 111/112 (nếu trả phí VC riêng tiền mặt/CK)
     d. Nếu shipping_cost_method=into_stock:
        INV handler: cộng shipping_fee vào avg_cost khi nhập kho

Lưu ý thực tế:
  - Nhiều trường hợp: NCC tính phí VC trong giá hàng → shipping_type=none
  - Chỉ khai báo shipping_type=external khi phí VC được tách biệt rõ ràng
```

### UC-PUR-04: Cập nhật trạng thái yêu cầu sau nhập kho *(không đổi từ v1.1.2)*

### UC-PUR-05: Hủy PO có liên kết yêu cầu *(không đổi từ v1.1.2)*

### UC-PUR-06: Thống kê mua hàng theo vận chuyển (MỚI — PUR-RPT-02)

```sql
-- Thống kê số đơn và phí VC theo loại vận chuyển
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

*(Không đổi từ v1.1.2)*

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
| Phí VC tính vào kho nhưng INV không cộng vào avg_cost | 🔴 | INV handler đọc `shipping_cost_method` từ payload; cộng khi `into_stock` |
| NV giao vận bị ghi nhận nhiều lần cùng 1 chuyến | 🟡 | `PURCHASE_INTERNAL_DELIVERY` idempotency bằng invoice_id |
| shipping_type=external nhưng không khai báo carrier_id | 🟡 | Validate bắt buộc trước ghi sổ |
| Phí VC ước tính (PO) khác thực tế (HĐ) gây sai sót | 🟡 | Cho phép sửa `shipping_fee` trên HĐ trước khi ghi sổ |
