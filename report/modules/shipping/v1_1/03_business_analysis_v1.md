# MODULE VẬN CHUYỂN — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. MỐI QUAN HỆ GIỮA VẬN CHUYỂN VÀ KẾ TOÁN

### 1.1 Vận chuyển có liên quan đến kế toán không?

**CÓ** — nhưng chỉ thông qua chi phí vận chuyển, không phải thông qua doanh thu.

| Tình huống | Tác động kế toán |
|------------|-----------------|
| Công ty chịu phí giao hàng | Ghi nhận chi phí bán hàng (TK 6411) |
| KH chịu phí giao hàng | Thu từ KH (cộng vào HĐ hoặc thu riêng) |
| Phí hoàn hàng | Ghi nhận chi phí (TK 6411) |
| Đối soát hóa đơn phí VC | Tạo purchase_invoice |

### 1.2 Bảng ánh xạ sự kiện vận chuyển → kế toán

| Nghiệp vụ | event_code | Nợ | Có |
|-----------|-----------|:---:|:---:|
| Phí VC công ty chịu (nợ đơn vị VC) | SHIPPING_COST_CREDIT | 6411 | 331 |
| Phí VC công ty chịu (thanh toán TM) | SHIPPING_COST_CASH | 6411 | 111 |
| Phí hoàn hàng | RETURN_SHIPPING_COST | 6411 | 331 |
| Thu phí VC từ KH | SHIPPING_FEE_FROM_CUSTOMER | 131 | 511 |

---

## 2. LOGIC TÍNH TOÁN

### 2.1 Tính phí vận chuyển tự động

```
Input: carrier_id, from_province, to_province, total_weight

Algorithm:
  1. Query shipping_carrier_fee_rules WHERE:
     carrier_id = input.carrier_id
     AND (from_province = input.from OR from_province IS NULL)
     AND (to_province = input.to OR to_province IS NULL)
     AND weight_from <= input.weight <= weight_to
     AND is_active = 1
     ORDER BY specificity DESC  (tuyến cụ thể > tuyến chung)
  
  2. Nếu có rule: fee = rule.fee
  3. Nếu không có rule: fee = carrier.default_fee (hoặc cảnh báo nhập tay)

Đơn vị VC có thể tính theo:
  - Trọng lượng tịnh (actual weight)
  - Trọng lượng thể tích: (length × width × height) / 5000 (cm³)
  - Lấy max(actual, volumetric)
```

### 2.2 Tính SLA và cảnh báo giao chậm

```
expected_delivery_date = handover_date + carrier.default_sla_days

Nếu today > expected_delivery_date AND status IN (3, 4):
    → Đơn giao chậm, cảnh báo
    → days_late = today - expected_delivery_date
```

### 2.3 Tính KPI hiệu suất carrier

```
Per carrier, per period:
  total_orders          = COUNT(shipping_orders WHERE carrier_id = X)
  delivered_success     = COUNT(status = 5)
  delivered_failed      = COUNT(status = 6)
  returned              = COUNT(status = 8)
  
  success_rate          = delivered_success / total_orders × 100%
  return_rate           = returned / total_orders × 100%
  avg_delivery_days     = AVG(actual_delivery_date - handover_date) WHERE status = 5
  on_time_rate          = COUNT(actual_delivery_date <= expected) / delivered_success
```

### 2.4 Đối soát phí vận chuyển

```
Reconciliation:
  system_total  = SUM(shipping_cost.amount WHERE carrier_id = X AND period)
  carrier_total = SUM(reconciliation_line.carrier_amount)
  difference    = system_total - carrier_total

  Trạng thái từng dòng:
    matched     : |system_fee - carrier_fee| < tolerance (VD: 1000 VND)
    over_charged: carrier_fee > system_fee  → cần khiếu nại
    under_charged: carrier_fee < system_fee → kiểm tra lại
    missing     : đơn có trong hệ thống nhưng không có trong bảng kê carrier
    extra       : đơn có trong bảng kê carrier nhưng không có trong hệ thống
```

---

## 3. PHÂN TÍCH NGHIỆP VỤ CHI TIẾT

### 3.1 Mối quan hệ SO → Shipping → Kho

```
Ghi chú quan trọng:
  - Khi xác nhận sales_invoice: xuất kho NGAY (stock_issue tạo)
  - Shipping_order chỉ là theo dõi vật lý hàng hóa, không xuất kho lại
  - Nếu bán tiền mặt tại quầy: KHÔNG cần shipping_order
  - Nếu giao hàng: shipping_order tồn tại độc lập với xuất kho

Trường hợp đặc biệt: xuất kho khi giao hàng (không xuất khi HĐ)
  - Một số doanh nghiệp muốn xuất kho chỉ khi shipper lấy hàng
  - Cần cấu hình: "Xuất kho khi nào?" → khi HĐ hoặc khi bàn giao shipper
  - Default: xuất kho khi HĐ xác nhận (đơn giản hơn)
```

### 3.2 Xử lý COD (Cash on Delivery)

```
COD flow:
  1. shipping_order.cod_amount = invoice.total_amount (hoặc amount còn nợ)
  2. Shipper thu tiền từ KH khi giao hàng
  3. Shipper chuyển tiền về công ty (sau khi trừ phí VC)
  4. Kế toán ghi nhận:
     - Nợ 111/112 (tiền nhận từ shipper) = cod_amount - shipping_fee
     - Nợ 6411 (phí VC) = shipping_fee
     - Có 131 (xóa nợ KH) = cod_amount

COD settlement:
  - Carrier chuyển tiền COD theo kỳ (ngày/tuần)
  - Đối soát số tiền COD nhận được vs số COD đã giao thành công
```

---

## 4. CÁC TRƯỜNG HỢP KIỂM THỬ

### TC-SHP-001: Tạo đơn vận chuyển từ hóa đơn

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Xác nhận sales_invoice | HĐ status = 2 |
| 2 | Tạo shipping_order | SO được tạo, status = 1 |
| 3 | Kiểm tra link | shipping_order.source_id = invoice.id |

### TC-SHP-002: Luồng giao hàng đầy đủ

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Đóng gói | status → 2 |
| 2 | Bàn giao, nhập tracking | status → 3, tracking_number được lưu |
| 3 | Đang giao | status → 4, ShippingTracking log |
| 4 | Giao thành công | status → 5, actual_delivery_date ghi |
| 5 | SO bán hàng cập nhật | sales_order.status → 4 (Hoàn thành) |

### TC-SHP-003: Luồng hoàn hàng

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Giao thất bại | status → 6, ghi lý do |
| 2 | Khởi tạo hoàn | status → 7, ReturnShipment tạo |
| 3 | Nhận hàng về kho | status → 8, StockReceipt +qty |
| 4 | SALES tạo phiếu trả hàng | SalesReturn liên kết với ReturnShipment |

### TC-SHP-004: Phí vận chuyển tự động

| Input | Kết quả mong đợi |
|-------|-----------------|
| GHN, HN→HCM, 2kg | Tra rule: fee = 40,000 VND |
| GHN, HN→HCM, 5kg (ngoài rule) | Không có rule → cảnh báo nhập tay |

### TC-SHP-005: Cảnh báo giao chậm

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Bàn giao ngày 01/04, SLA = 3 ngày | expected = 04/04 |
| 2 | Đến ngày 05/04, vẫn status = 4 | Cảnh báo: giao chậm 1 ngày |

### TC-SHP-006: Đối soát phí carrier

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Hệ thống: 100 đơn, phí = 4,000,000 | — |
| 2 | Import bảng kê GHN: 4,050,000 | difference = -50,000 |
| 3 | Đối soát | 5 đơn bị charged thêm 10,000/đơn → khiếu nại |

### TC-SHP-007: Hủy đơn vận chuyển

| Bước | Hành động | Kết quả mong đợi |
|------|-----------|-----------------|
| 1 | Hủy khi status = 2 (đã đóng gói) | Thành công |
| 2 | Hủy khi status = 4 (đang giao) | Lỗi: không thể hủy |

---

## 5. RÀNG BUỘC NGHIỆP VỤ

| Ràng buộc | Mô tả |
|-----------|-------|
| Không xuất kho 2 lần | Shipping không tạo stock_issue nếu HĐ đã xuất kho khi xác nhận |
| COD balance | Tổng tiền COD nhận ≤ tổng cod_amount đơn giao thành công |
| Phí VC phân bổ | Chỉ hạch toán phí khi có carrier_id và đơn đã bàn giao |
| Hoàn kho | Nhập kho hoàn chỉ khi shipping có status = 8 (Đã hoàn kho) |
