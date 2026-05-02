# MODULE NTF — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi

---

## I. YÊU CẦU NGHIỆP VỤ

Hệ thống cần thông báo cho người dùng về các sự kiện quan trọng mà không cần họ phải chủ động kiểm tra.

**Các nhu cầu cụ thể:**
- Thông báo khi hóa đơn lớn được duyệt (cho quản lý)
- Cảnh báo tồn kho âm/thấp (cho thủ kho + quản lý)
- Thông báo bảng lương đã sẵn sàng (cho nhân viên)
- Cảnh báo hợp đồng/cấu trúc lương sắp hết hạn
- Thông báo yêu cầu mua hàng mới (cho quản lý mua hàng)
- Cảnh báo phiếu trả hàng cần điều chỉnh AR (cho kế toán)

---

## II. PHÂN TÍCH THIẾT KẾ

### 2.1 Tại sao dùng BUS làm trigger?

- BUS đã có toàn bộ danh sách sự kiện nghiệp vụ
- Tránh duplicate code trigger notification
- NTF chỉ là một handler nữa trong BUS scheduler
- Khi thêm event mới → tự động NTF có thể cấu hình mà không cần sửa code

### 2.2 Tại sao config-driven thay vì hard-code?

- Mỗi doanh nghiệp có nhu cầu thông báo khác nhau
- Admin tự cấu hình không cần lập trình viên
- Dễ bật/tắt từng loại thông báo
- Dễ thêm điều kiện (chỉ TB khi amount > X triệu)

### 2.3 Vì sao không cần WebSocket?

- BUS scheduler chạy mỗi 30 giây → độ trễ in-app tối đa 30 giây
- Đủ cho ERP nội bộ; real-time WebSocket là tùy chọn nâng cao
- Client polling mỗi 30 giây là giải pháp đơn giản tương đương

---

## III. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-NTF-01: Cảnh báo tồn kho âm

```
Khi: INV handler xác nhận xuất kho → tồn kho < 0 → phát STOCK_NEGATIVE
NTF handler:
  1. Tìm config cho STOCK_NEGATIVE (is_active=1)
  2. Evaluate conditions: {} → áp dụng cho tất cả
  3. Resolve recipients:
     - role:WAREHOUSE_STAFF tại branch liên quan
     - role:BRANCH_MANAGER tại branch liên quan
  4. INSERT ntf_notifications cho từng user
Kết quả: Thủ kho và quản lý thấy cảnh báo ngay khi login/refresh
```

### UC-NTF-02: Thông báo hóa đơn lớn

```
Điều kiện: total_amount >= 10,000,000 VND
Khi: INVOICE_POSTED với amount đủ điều kiện
NTF handler:
  1. Tìm config INVOICE_POSTED có condition amount >= 10M
  2. Evaluate: payload.total_amount >= 10000000 → pass
  3. Resolve: BRANCH_MANAGER (branch đó) + ORG_ADMIN (toàn tổ chức)
  4. INSERT ntf_notifications (in-app đồng bộ)
  5. INSERT ntf_delivery_logs (email async)
Kết quả: Quản lý nhận TB in-app ngay; email trong vài phút
```

### UC-NTF-03: Nhân viên nhận TB bảng lương

```
Khi: PAYROLL_POSTED
Recipient:
  - dynamic:creator (kế toán lương — người tạo bảng lương)
  - role:PAYROLL_STAFF
TB: "Bảng lương tháng {period} đã được xác nhận, tổng chi {total_net_vnd}"
```

### UC-NTF-04: Cảnh báo phiếu trả hàng cần điều chỉnh AR

```
Khi: SAL_RETURN_APPROVED
Recipient:
  - role:ACCOUNTING (kế toán công nợ tại branch đó)
  - dynamic:branch_manager
TB: "Phiếu trả hàng {document_number} đã duyệt, cần điều chỉnh AR thủ công"
```

---

## IV. CÁC ĐIỀU KIỆN JSON HỖ TRỢ

```json
{
  "total_amount": {"gte": 10000000},          // >= 10 triệu
  "total_amount": {"lte": 5000000},           // <= 5 triệu
  "payment_method": {"in": ["cash","bank"]},  // trong danh sách
  "branch_id": {"eq": "uuid-branch-x"},       // chi nhánh cụ thể
  "product_id": {"in": ["uuid1","uuid2"]},    // sản phẩm cụ thể
  "sale_type": {"eq": "service"}              // loại giao dịch
}
```

Conditions là AND logic: tất cả điều kiện phải đúng mới kích hoạt.
