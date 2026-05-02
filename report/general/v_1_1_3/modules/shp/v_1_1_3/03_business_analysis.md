# MODULE SHP — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:** Phân tích 2 luồng giao vận (external/internal); use cases NV giao vận nội bộ, COD nội bộ, liên kết PRL

---

## I. PHÂN TÍCH NGHIỆP VỤ CHÍNH

### 1.1 Chu trình vận chuyển bên ngoài (external)

*(Không đổi cơ bản từ v1.1.2)*

```
1. Tạo đơn giao hàng (carrier_type=external, carrier_id=GHN/GHTK/...)
2. Đóng gói → Bàn giao carrier
3. Carrier vận chuyển → Cập nhật tracking (API hoặc thủ công)
4a. Thành công → Đối soát phí → Lập hóa đơn phí VC
4b. Thất bại → Hoàn hàng → Nhập kho → Hoàn tiền KH (nếu cần)
```

### 1.2 Chu trình vận chuyển nội bộ (internal) — MỚI

```
1. Tạo đơn giao hàng (carrier_type=internal, delivery_staff_id=NV_id)
2. Đóng gói hàng
3. Phân công NV: NV nhận đơn (status=3=Bàn giao)
4. NV đi giao → Cập nhật status=4 (Đang giao)
5a. Giao thành công → status=5 → EMIT SHIPMENT_DELIVERED_INTERNAL
    - NV thu COD (nếu có): INSERT fnd_cash_receipts, UPDATE cod_receipt_id
    - PRL nhận event → tăng delivery_count NV trong tháng
5b. Giao thất bại → status=6 → Đang hoàn (7) → Đã hoàn (8) → nhập kho
```

### 1.3 Điểm cải tiến từ v1.1.2 → v1.1.3

| # | Vấn đề trong v1.1.2 | Mức độ | Giải pháp v1.1.3 |
|---|---------------------|:------:|------------------|
| 1 | Tất cả đơn đều gắn với carrier ngoài; không có giao vận nội bộ | 🔴 | Thêm `carrier_type`, `delivery_staff_id` |
| 2 | Không theo dõi NV giao vận → PRL không tính được phụ cấp | 🔴 | Sự kiện `SHIPMENT_DELIVERED_INTERNAL` → PRL |
| 3 | COD nội bộ không được ghi nhận vào quỹ | 🟡 | Thêm `cod_receipt_id` → `fnd_cash_receipts` |
| 4 | Không có báo cáo đơn theo NV giao vận nội bộ | 🟡 | SHP-RPT-02 |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-SHP-01: Tạo đơn giao hàng bên ngoài *(không đổi)*

```
Steps:
  1. INSERT shp_orders {carrier_type='external', carrier_id=:cid, source_type=2, source_id=invoice_id}
  2. Tính phí tự động (lookup shp_carrier_fee_rules)
  3. INSERT shp_order_items
  4. INSERT shp_tracking (status=1=Mới)
  5. INSERT shp_costs (cost_type=1=Phí giao, amount=shipping_fee)
```

### UC-SHP-02: Tạo và phân công đơn giao hàng nội bộ (MỚI)

```
Actor: Quản lý kho / Nhân viên bán hàng

Steps:
  1. INSERT shp_orders {
       carrier_type='internal',
       delivery_staff_id=:staff_id,
       source_type=2, source_id=invoice_id,
       shipping_fee=0,   -- NV nội bộ không tính phí riêng
       cod_amount=:cod   -- Nếu KH trả tiền mặt khi nhận
     }
  2. INSERT shp_order_items (copy từ invoice_lines)
  3. INSERT shp_tracking (status=1=Mới, source=1=Hệ thống)
  4. [NTF — tùy chọn] Thông báo cho delivery_staff_id về đơn mới

Validate:
  - delivery_staff_id phải có permission 'shp.delivery_staff'
  - Không tính phí → shp_costs không cần INSERT
```

### UC-SHP-03: Cập nhật trạng thái giao vận nội bộ (MỚI)

```
Actor: Nhân viên giao vận (permission: shp.shipping_order.update)

Steps (thủ công, không có API):
  1. NV chọn đơn của mình
  2. NV cập nhật status:
     - 3 = Đã nhận đơn, chuẩn bị xuất phát
     - 4 = Đang trên đường giao
     - 5 = Giao thành công
     - 6 = Không giao được (ghi failure_reason)
  3. INSERT shp_tracking {status, source=2=NV, location (tùy chọn)}

Khi status = 5 (Thành công):
  4. UPDATE shp_orders.actual_delivery_date = CURDATE()
  5. INSERT bus_event_queue {SHIPMENT_DELIVERED_INTERNAL}
     payload: {order_id, delivery_staff_id, delivery_date, cod_amount}
  6. Nếu cod_amount > 0:
     → Hướng dẫn NV nộp tiền vào quỹ (UC-SHP-04)
```

### UC-SHP-04: Xử lý COD nội bộ (MỚI)

```
Actor: Nhân viên quỹ / Thủ quỹ

Trigger: Sau khi NV giao hàng COD thành công

Steps:
  1. NV nộp tiền mặt COD vào quỹ
  2. Thủ quỹ INSERT fnd_cash_receipts:
     {amount=cod_amount, receipt_type='COD', source_type='SHP', source_id=order_id}
  3. UPDATE shp_orders.cod_receipt_id = receipt.id
  4. INSERT bus_event_queue {COD_RECEIVED}
     → [ACC] Dr 111, Cr 131 (thu tiền KH qua COD)
     → [SAL] UPDATE customer_receivable: amount_paid += cod_amount
```

### UC-SHP-05: Xử lý hoàn hàng *(không đổi từ v1.1.2)*

### UC-SHP-06: Đối soát phí với carrier *(chỉ carrier_type=external — không đổi)*

### UC-SHP-07: Báo cáo đơn theo NV giao vận (MỚI — SHP-RPT-02)

```sql
SELECT
  u.full_name            AS staff_name,
  COUNT(o.id)            AS total_orders,
  SUM(CASE WHEN o.status=5 THEN 1 ELSE 0 END) AS success_orders,
  SUM(CASE WHEN o.status=6 THEN 1 ELSE 0 END) AS failed_orders,
  SUM(o.cod_amount)      AS total_cod,
  ROUND(
    SUM(CASE WHEN o.status=5 THEN 1 ELSE 0 END) * 100.0 / COUNT(o.id), 2
  )                      AS success_rate_pct
FROM shp_orders o
JOIN usr_users u ON u.id = o.delivery_staff_id
WHERE o.carrier_type = 'internal'
  AND o.branch_id = :branch_id
  AND o.document_date BETWEEN :from AND :to
GROUP BY o.delivery_staff_id, u.full_name
ORDER BY success_orders DESC;
```

---

## III. TÍCH HỢP CARRIER API *(chỉ external — không đổi)*

*(Xem v1.1.2 — không thay đổi)*

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| NV nội bộ nhận quá nhiều đơn cùng lúc | 🟡 | Hiển thị số đơn đang xử lý của NV; quản lý phân công hợp lý |
| COD nội bộ NV không nộp | 🔴 | Màn hình theo dõi COD chưa nộp; SLA cảnh báo sau 1 ngày giao xong |
| Trùng tracking_number giữa các carrier ngoài | 🟡 | Unique key (carrier_id, tracking_number) |
| Đơn internal không có tracking → không biết trạng thái | 🟡 | NTF nhắc NV cập nhật nếu đơn > 4 giờ ở status=3 |
| Hoàn hàng nội bộ không nhập kho | 🔴 | Alert sau 3 ngày return_shipments.status=1 |
