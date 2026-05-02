# MODULE SHP — ĐẶC TẢ CHỨC NĂNG (Vận chuyển)
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- `delivery_staff_id` đổi FK từ `usr_users.id` → `sys_profiles.id` (type_code=EMPLOYEE)

---

## I. TỔNG QUAN

Module SHP quản lý toàn bộ quy trình vận chuyển hàng hóa từ cơ sở đến khách hàng.

**Phân loại hình thức vận chuyển:**
- `external`: Thuê đơn vị vận chuyển bên ngoài (GHN, GHTK, J&T...)
- `internal`: Nhân viên giao vận của công ty tự đi giao hàng đến KH

**Giao vận nội bộ:**
- `delivery_staff_id` → `sys_profiles.id` (type_code=EMPLOYEE) — NV phụ trách giao
- Không có tracking API; cập nhật trạng thái thủ công
- Không có đối soát phí (không có carrier invoice)
- Chi phí lương/phụ cấp NV tính qua module PRL

---

## II. DANH SÁCH CHỨC NĂNG

### 2.1 Quản lý đơn vị vận chuyển

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-CAR-01 | Tạo đơn vị vận chuyển | `shp_carriers` — loại external |
| SHP-CAR-02 | Cập nhật thông tin | API key, URL tracking, SLA |
| SHP-CAR-03 | Quản lý bảng phí | `shp_carrier_fee_rules` |
| SHP-CAR-04 | Vô hiệu hóa | Không tạo đơn mới với carrier tắt |

### 2.2 Nhân viên giao vận nội bộ

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-STAFF-01 | Xem danh sách NV giao vận | Lọc từ `sys_profiles` (type_code=EMPLOYEE) có permission `shp.delivery_staff` |
| SHP-STAFF-02 | Phân công NV cho đơn hàng | Gán `delivery_staff_id` (sys_profiles.id) khi tạo/cập nhật đơn |
| SHP-STAFF-03 | Theo dõi đơn theo NV | Danh sách đơn theo từng NV giao vận trong ngày |

### 2.3 Đơn vận chuyển

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-ORD-01 | Tạo đơn giao hàng | `shp_orders`; chọn `carrier_type` (external/internal) |
| SHP-ORD-02 | Cập nhật đơn | Chỉ khi status ≤ 3 |
| SHP-ORD-03 | Hủy đơn | Ghi lý do hủy |
| SHP-ORD-04 | Tính phí tự động | Chỉ khi `carrier_type=external`; lookup bảng phí carrier |
| SHP-ORD-05 | In nhãn vận chuyển | Xuất PDF nhãn dán kiện hàng |

### 2.4 Theo dõi trạng thái

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-TRK-01 | Cập nhật trạng thái thủ công | NV cập nhật — dùng cho cả internal lẫn external |
| SHP-TRK-02 | Đồng bộ từ carrier API | Chỉ áp dụng `carrier_type=external` |
| SHP-TRK-03 | Xem lịch sử tracking | Timeline sự kiện |
| SHP-TRK-04 | Cảnh báo trễ giao | Đơn quá SLA chưa giao thành công |

### 2.5 Hoàn hàng

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-RET-01 | Tạo phiếu hoàn hàng | `shp_return_shipments` |
| SHP-RET-02 | Xác nhận nhận kho | Liên kết `stock_receipt_id` |
| SHP-RET-03 | Kích hoạt hoàn tiền | SHIPMENT_RETURNED → SAL |

### 2.6 Đối soát phí *(chỉ carrier_type = external)*

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-REC-01 | Tạo đối soát | `shp_reconciliations` |
| SHP-REC-02 | Import bảng kê | Upload từ carrier |
| SHP-REC-03 | Đối chiếu tự động | Khớp tracking_number với `shp_costs` |
| SHP-REC-04 | Xử lý chênh lệch | Ghi nhận tranh chấp |
| SHP-REC-05 | Ghi nhận hóa đơn | Liên kết `purchase_invoice_id` → PUR |

### 2.7 Báo cáo

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| SHP-RPT-01 | Thống kê đơn theo carrier | Số đơn, phí VC theo đơn vị vận chuyển |
| SHP-RPT-02 | Thống kê đơn theo NV giao vận | Số đơn, doanh thu giao theo NV nội bộ |

---

## III. QUY TẮC NGHIỆP VỤ

### 3.1 Trạng thái đơn vận chuyển

```
Mới (1) → Đóng gói (2) → Bàn giao (3) → Đang giao (4)
                                               ↓
                                      Thành công (5)
                                               ↓
                                      Thất bại (6) → Đang hoàn (7) → Đã hoàn (8)
                                 Hủy (9) [từ bất kỳ status ≤ 3]
```

### 3.2 Quy tắc phân biệt carrier_type

| Hành vi | external | internal |
|---------|:--------:|:--------:|
| Cần carrier_id | Bắt buộc | Không có |
| Cần delivery_staff_id | Không có | Bắt buộc |
| Tracking API | Có (nếu tích hợp) | Không |
| Tính phí tự động | Có (bảng phí) | Không |
| Đối soát phí | Có | Không |
| Cập nhật trạng thái | API + thủ công | Thủ công |

### 3.3 Phí vận chuyển

- `carrier_type = external`: `shipping_fee` tính tự động từ `shp_carrier_fee_rules`
- `carrier_type = internal`: `shipping_fee` = 0 (không thu phí riêng; chi phí NV qua PRL)

### 3.4 delivery_staff_id — liên kết qua sys_profiles (v1.1.5)

```
delivery_staff_id → sys_profiles.id (type_code=EMPLOYEE)

Lý do thay đổi từ usr_users.id:
  - Nhân viên giao vận được định danh bằng Profile ID (sys_profiles)
  - usr_users chỉ là tài khoản đăng nhập — không phải định danh nghiệp vụ
  - PRL cũng dùng sys_profiles.id cho prl_employees
  - SHP và PRL cần nhất quán: cùng tham chiếu sys_profiles.id

Validate khi tạo đơn internal:
  - delivery_staff_id phải là sys_profiles.id tồn tại
  - sys_profile_types có (profile_id=delivery_staff_id, type_code='EMPLOYEE')
  - Profile phải có permission 'shp.delivery_staff' qua usr_users
```

### 3.5 Liên kết PRL cho giao vận nội bộ

```
Khi đơn internal đạt status=5 (Thành công):
  EMIT SHIPMENT_DELIVERED_INTERNAL
  payload: {order_id, delivery_staff_id, delivery_date, cod_amount}
  delivery_staff_id = sys_profiles.id
  → [PRL] Ghi nhận 1 chuyến giao thành công cho NV trong tháng
  → Dùng để tính phụ cấp giao vận trong kỳ lương
```

### 3.6 COD cho giao vận nội bộ

- `cod_amount > 0` + `carrier_type = internal`: NV thu tiền mặt từ KH
- Sau khi giao thành công: NV nộp tiền COD vào quỹ → INSERT `fnd_cash_receipts`
- Liên kết: `shp_orders.cod_receipt_id` → `fnd_cash_receipts.id`

---

## IV. PHÂN QUYỀN MODULE SHP

| Action | Permission code |
|--------|----------------|
| Quản lý carrier | `shp.carrier.create/update` |
| Tạo đơn giao hàng | `shp.shipping_order.create` |
| Cập nhật trạng thái | `shp.shipping_order.update` |
| Phân công NV giao vận | `shp.shipping_order.assign_staff` |
| Thực hiện giao hàng nội bộ | `shp.delivery_staff` |
| Xử lý hoàn hàng | `shp.return_shipment.create` |
| Đối soát phí | `shp.reconciliation.create/approve` |
| Xuất báo cáo | `shp.report.export` |
