# MODULE SHP — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. PHÂN TÍCH NGHIỆP VỤ CHÍNH

### 1.1 Chu trình vận chuyển đầy đủ

```
1. Tạo đơn giao hàng (từ sales_invoice hoặc thủ công)
2. Đóng gói → Bàn giao carrier
3. Carrier vận chuyển → Cập nhật tracking
4a. Thành công → Đối soát phí → Lập hóa đơn phí VC
4b. Thất bại → Hoàn hàng → Nhập kho → Hoàn tiền KH (nếu cần)
```

### 1.2 Mô hình tính phí vận chuyển

```
Tìm bảng phí áp dụng:
  FROM shp_carrier_fee_rules
  WHERE carrier_id = :cid
    AND (from_province = :from OR from_province IS NULL)
    AND (to_province   = :to   OR to_province   IS NULL)
    AND weight_from <= :weight AND weight_to > :weight
  ORDER BY
    (from_province IS NULL), (to_province IS NULL),  -- specific trước
    sort_order ASC
  LIMIT 1

Nếu không tìm thấy: dùng shp_carriers.default_fee
```

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-SHP-01: Tạo đơn giao hàng từ hóa đơn bán

```
Steps:
  1. INSERT shp_orders {
       source_type=2, source_id=invoice_id,
       customer_id=invoice.customer_id,
       recipient_name/phone/address từ KH,
       total_weight, total_packages
     }
  2. Tính phí tự động (lookup shp_carrier_fee_rules)
  3. INSERT shp_order_items (copy từ sal_sales_invoice_lines)
  4. INSERT shp_tracking (status=1=Mới)
  5. INSERT shp_costs (cost_type=1=Phí giao, amount=shipping_fee)
```

### UC-SHP-02: Xử lý hoàn hàng

```
Trigger: shp_orders.status → 7 (Đang hoàn)

Steps:
  1. INSERT shp_return_shipments {
       shipping_order_id, return_reason, return_type, return_fee
     }
  2. INSERT bus_event_queue {SHIPMENT_RETURNED, {shp_order_id, return_id}}

  [INV Handler]:
  3. INSERT inv_stock_receipts (source_type=5, source_id=return_id)
  4. INSERT inv_stock_receipt_lines
  5. Nhập kho: quantity_on_hand += qty, recalc avg
  6. UPDATE shp_return_shipments.stock_receipt_id = receipt.id
  7. UPDATE shp_return_shipments.status = 2 (Đã nhận kho)

  [SAL Handler — nếu cần hoàn tiền]:
  8. INSERT sal_sales_returns
  9. Giảm công nợ hoặc tạo phiếu chi hoàn tiền
```

### UC-SHP-03: Đối soát phí với carrier

```
Định kỳ (hàng tuần/tháng):
  1. INSERT shp_reconciliations {carrier_id, period_from, period_to}
  2. Import bảng kê từ carrier (CSV/Excel)
     → INSERT shp_reconciliation_lines (tracking_number, carrier_fee)
  3. Đối chiếu tự động:
     UPDATE shp_reconciliation_lines
     SET shipping_order_id = (
       SELECT id FROM shp_orders WHERE tracking_number = rec_line.tracking_number
     ),
     system_fee = (
       SELECT SUM(amount) FROM shp_costs WHERE shipping_order_id = match.id
     ),
     difference = carrier_fee - system_fee,
     match_status = CASE
       WHEN shipping_order_id IS NULL THEN 3  -- Thiếu trong HT
       WHEN ABS(difference) < 1000 THEN 1     -- Khớp
       ELSE 2                                  -- Chênh lệch
     END

  4. total_amount_expected = SUM(system_fee)
     total_amount_carrier = SUM(carrier_fee)
     difference = total_expected - total_carrier

  5. Sau khi giải quyết chênh lệch:
     UPDATE shp_reconciliations.status = 2
     INSERT pur_purchase_invoices (NCC = shp_carriers.profile_id)
     UPDATE shp_reconciliations.purchase_invoice_id
```

---

## III. TÍCH HỢP CARRIER API

### 3.1 Đồng bộ trạng thái qua webhook

```
Carrier gọi POST /api/v1/shipping/webhook {
  tracking_number: "GHN123456",
  status: "delivered",
  timestamp: "2026-04-20T10:00:00Z",
  location: "TP.HCM"
}

Handler:
  1. Tìm shp_orders WHERE tracking_number = "GHN123456"
  2. Cập nhật status theo mapping:
     carrier "delivered" → system status 5 (Thành công)
  3. INSERT shp_tracking {status, location, source=3=API carrier}
  4. Nếu status=5: UPDATE actual_delivery_date = NOW()
```

### 3.2 Mapping trạng thái carrier

| GHN Status | GHTK Status | System Status |
|-----------|-------------|:-------------:|
| ready_to_pick | picking | 2 (Đóng gói) |
| picking | picking | 3 (Bàn giao) |
| delivering | delivering | 4 (Đang giao) |
| delivered | delivered | 5 (Thành công) |
| delivery_fail | failed | 6 (Thất bại) |
| return | return | 7 (Đang hoàn) |
| returned | returned | 8 (Đã hoàn) |

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Tracking_number trùng giữa các carrier | 🟡 | Unique key (carrier_id, tracking_number) |
| Hoàn hàng nhưng không nhập kho | 🔴 | SLA alert sau 3 ngày shp_return_shipments.status=1 |
| Phí đối soát sai do import nhầm | 🟡 | Preview trước khi import, kiểm tra format |
| Webhook từ carrier duplicate | 🟡 | Idempotency check (tracking_number + status + timestamp) |
