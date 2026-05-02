# MODULE SHP — ĐẶC TẢ CHỨC NĂNG (Vận chuyển)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. TỔNG QUAN

Module SHP quản lý toàn bộ quy trình vận chuyển hàng hóa: từ tạo đơn giao hàng, theo dõi trạng thái, xử lý hoàn hàng đến đối soát phí với đơn vị vận chuyển. Đơn vị vận chuyển liên kết với `sys_profiles` (optional, `type_code = CARRIER`).

---

## II. DANH SÁCH CHỨC NĂNG

### 2.1 Quản lý đơn vị vận chuyển

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-CAR-01 | Tạo đơn vị vận chuyển | `shp_carriers` với tùy chọn liên kết profile |
| SHP-CAR-02 | Cập nhật thông tin | API key, URL tracking, SLA |
| SHP-CAR-03 | Quản lý bảng phí | `shp_carrier_fee_rules` theo tỉnh + cân nặng |
| SHP-CAR-04 | Vô hiệu hóa | Không thể tạo đơn mới với carrier đã tắt |

### 2.2 Đơn vận chuyển

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-ORD-01 | Tạo đơn giao hàng | `shp_orders` từ sales_invoice hoặc thủ công |
| SHP-ORD-02 | Cập nhật đơn | Chỉ khi status ≤ 3 (chưa bàn giao carrier) |
| SHP-ORD-03 | Hủy đơn | Ghi lý do hủy |
| SHP-ORD-04 | Tính phí tự động | Lookup `shp_carrier_fee_rules` theo tỉnh + kg |
| SHP-ORD-05 | In nhãn vận chuyển | Xuất PDF nhãn dán kiện hàng |

### 2.3 Theo dõi trạng thái

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-TRK-01 | Cập nhật trạng thái thủ công | Nhân viên cập nhật `shp_tracking` |
| SHP-TRK-02 | Đồng bộ từ carrier API | Webhook/polling từ GHN, GHTK... |
| SHP-TRK-03 | Xem lịch sử tracking | Timeline sự kiện của đơn hàng |
| SHP-TRK-04 | Cảnh báo trễ giao | Đơn quá SLA chưa giao thành công |

### 2.4 Hoàn hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-RET-01 | Tạo phiếu hoàn hàng | `shp_return_shipments` khi đơn thất bại |
| SHP-RET-02 | Xác nhận nhận kho | Liên kết `stock_receipt_id` → nhập kho |
| SHP-RET-03 | Kích hoạt hoàn tiền | Sự kiện SHIPMENT_RETURNED → SAL |

### 2.5 Đối soát phí

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-REC-01 | Tạo đối soát | `shp_reconciliations` theo kỳ + carrier |
| SHP-REC-02 | Import bảng kê | Upload file từ carrier → `shp_reconciliation_lines` |
| SHP-REC-03 | Đối chiếu tự động | Khớp tracking_number với `shp_costs` |
| SHP-REC-04 | Xử lý chênh lệch | Ghi nhận tranh chấp, điều chỉnh |
| SHP-REC-05 | Ghi nhận hóa đơn | Liên kết `purchase_invoice_id` → PUR |

---

## III. QUY TẮC NGHIỆP VỤ

### 3.1 Trạng thái đơn vận chuyển

```
Mới (1) → Đóng gói (2) → Bàn giao (3) → Đang giao (4)
                                               ↓
                                      Thành công (5)
                                               ↓
                                      Thất bại (6) → Đang hoàn (7) → Đã hoàn (8)
                                 Hủy (9) [từ bất kỳ trạng thái ≤ 3]
```

### 3.2 Luồng hoàn hàng

```
1. shp_orders.status = 7 (Đang hoàn)
2. INSERT shp_return_shipments (status=1)
3. INSERT bus_event_queue {SHIPMENT_RETURNED}

[INV Handler]:
  INSERT inv_stock_receipts (source_type=5)
  UPDATE inv_warehouse_inventory (quantity_on_hand += qty)
  UPDATE shp_return_shipments SET stock_receipt_id=:id, status=2

[SAL Handler — nếu cần hoàn tiền]:
  INSERT sal_sales_returns (return_method=1)
```

### 3.3 Tính phí vận chuyển tự động

```
SELECT fee FROM shp_carrier_fee_rules
WHERE carrier_id = :cid
  AND (from_province = :from OR from_province IS NULL)
  AND (to_province   = :to   OR to_province   IS NULL)
  AND weight_from <= :weight
  AND weight_to   >  :weight
ORDER BY sort_order ASC
LIMIT 1
```

### 3.4 Đối soát phí

- Phí hệ thống (`shp_costs`) vs phí carrier (import từ bảng kê)
- Chênh lệch < 1000 VND: tự động đánh dấu khớp
- Chênh lệch ≥ 1000 VND: cần xử lý thủ công

---

## IV. PHÂN QUYỀN MODULE SHP

| Action | Permission code |
|--------|----------------|
| Quản lý carrier | `shp.carrier.create/update` |
| Tạo đơn giao hàng | `shp.shipping_order.create` |
| Cập nhật trạng thái | `shp.shipping_order.update` |
| Xử lý hoàn hàng | `shp.return_shipment.create` |
| Đối soát phí | `shp.reconciliation.create/approve` |
| Xuất báo cáo | `shp.report.export` |
