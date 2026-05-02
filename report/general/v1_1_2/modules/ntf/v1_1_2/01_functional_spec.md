# MODULE NTF — ĐẶC TẢ CHỨC NĂNG (Thông báo)
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026
**Module mới** — Hệ thống thông báo đa kênh, tích hợp với BUS events

---

## I. THUẬT NGỮ

| Thuật ngữ | Giải thích |
|-----------|-----------|
| **Notification Config** | Cấu hình quy tắc thông báo cho một loại sự kiện; xác định ai nhận, nhận qua kênh nào |
| **Notification** | Một thông báo cụ thể gửi đến một người dùng tại một thời điểm |
| **Inbox (In-app)** | Hộp thư thông báo trong ứng dụng; lưu trong DB; user đọc khi đăng nhập |
| **Kênh thông báo (Channel)** | Phương thức gửi: `in_app` (trong app), `email`, `webhook` |
| **Recipient Rule** | Quy tắc xác định người nhận thông báo; có thể là Role, User Group, User cụ thể, hoặc Dynamic |
| **Dynamic Recipient** | Người nhận được xác định từ dữ liệu sự kiện; ví dụ: `creator` (người tạo hóa đơn), `branch_manager` |
| **Trigger Event** | Sự kiện trong BUS kích hoạt thông báo; ví dụ: INVOICE_POSTED, STOCK_NEGATIVE |
| **Condition** | Điều kiện JSON để lọc khi nào config này áp dụng; ví dụ: `{"total_amount":{"gte":10000000}}` |
| **Delivery Log** | Ghi lại kết quả gửi thông báo qua từng kênh; dùng để retry nếu thất bại |

---

## II. TỔNG QUAN

Module NTF cung cấp hệ thống thông báo linh hoạt, được kích hoạt từ các sự kiện trong `bus_event_queue`.

### Câu hỏi thiết kế và giải pháp

| Câu hỏi | Giải pháp |
|---------|----------|
| Thiết kế thế nào? | Config-driven: cấu hình rule → recipient → channel; không hard-code |
| Có nhanh không? | In-app: cùng scheduler với BUS (~30 giây); Email: async; Real-time: optional WebSocket |
| Cấu hình dựa trên gì? | Dựa trên `event_type` + điều kiện JSON (amount, branch, product...) |
| Người nhận là ai? | Role / UserGroup / User cụ thể / Dynamic (creator, approver, branch_manager) |

### Kiến trúc

```
bus_event_queue (status=done)
    ↓ [NTF Handler trong BUS scheduler]
ntf_configs lookup (event_type match + conditions)
    ↓
ntf_recipient_rules resolve → danh sách user_id
    ↓
INSERT ntf_notifications (in-app inbox) — ĐỒNG BỘ
    ↓
ntf_delivery_logs (email, webhook) — BẤT ĐỒNG BỘ (background)
```

---

## III. DANH SÁCH CHỨC NĂNG

### 3.1 Cấu hình thông báo

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| NTF-CFG-01 | Tạo cấu hình | `ntf_configs` — event_type + conditions + channels |
| NTF-CFG-02 | Cập nhật cấu hình | Bật/tắt, sửa điều kiện, kênh gửi |
| NTF-CFG-03 | Xem danh sách cấu hình | Liệt kê theo module/event |
| NTF-CFG-04 | Test cấu hình | Gửi notification test với payload mẫu |

### 3.2 Cấu hình người nhận

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| NTF-RCP-01 | Thêm quy tắc nhận | `ntf_recipient_rules` — gán role/group/user/dynamic |
| NTF-RCP-02 | Xóa quy tắc nhận | Gỡ người nhận khỏi config |
| NTF-RCP-03 | Preview người nhận | Xem danh sách user sẽ nhận nếu kích hoạt ngay |

### 3.3 Inbox thông báo (In-app)

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| NTF-INB-01 | Xem inbox | Danh sách thông báo của user hiện tại |
| NTF-INB-02 | Đánh dấu đã đọc | Đánh 1 hoặc tất cả thông báo là đã đọc |
| NTF-INB-03 | Xóa thông báo | Soft delete khỏi inbox |
| NTF-INB-04 | Đếm chưa đọc | Badge số trên icon chuông |

### 3.4 Gửi thông báo

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| NTF-SND-01 | Gửi in-app | Insert vào ntf_notifications (đồng bộ) |
| NTF-SND-02 | Gửi email | Queue vào ntf_delivery_logs, background job gửi |
| NTF-SND-03 | Gửi webhook | POST đến URL đã cấu hình |
| NTF-SND-04 | Retry gửi thất bại | Retry delivery_logs với backoff |

---

## IV. QUY TẮC NGHIỆP VỤ

### 4.1 Cách cấu hình thông báo

**Ví dụ: Thông báo khi hóa đơn bán lớn được ghi sổ**
```json
{
  "event_type": "INVOICE_POSTED",
  "title_template": "Hóa đơn lớn được ghi sổ: {document_number}",
  "body_template": "Hóa đơn {document_number} của KH {customer_name} trị giá {total_amount} vừa được ghi sổ tại {branch_name}.",
  "conditions": {
    "payment_method": {"in": ["cash", "bank"]},
    "total_amount": {"gte": 10000000}
  },
  "channels": ["in_app", "email"]
}
```

**Ví dụ: Cảnh báo tồn kho âm**
```json
{
  "event_type": "STOCK_NEGATIVE",
  "title_template": "⚠️ Tồn kho âm: {product_name}",
  "body_template": "Sản phẩm {product_name} tại kho {warehouse_name} đang âm {quantity} đơn vị.",
  "conditions": {},
  "channels": ["in_app"]
}
```

### 4.2 Quy tắc người nhận

| recipient_type | Mô tả | Ví dụ |
|:---:|-------|-------|
| `role` | Tất cả user có role này trong branch liên quan | `BRANCH_MANAGER` |
| `user_group` | Tất cả user thuộc nhóm | `NTF_ACCOUNTING` |
| `user` | User cụ thể | User ID cụ thể |
| `dynamic:creator` | Người tạo chứng từ nguồn | Người tạo hóa đơn |
| `dynamic:approver` | Người duyệt chứng từ | Người duyệt bảng lương |
| `dynamic:branch_manager` | Branch manager của branch liên quan | — |

### 4.3 Template variables

Biến trong title/body được thay bằng dữ liệu từ `payload` của sự kiện:
```
{document_number}  → payload.document_number
{customer_name}    → payload.customer_name
{total_amount}     → payload.total_amount (format số tiền VND)
{branch_name}      → payload.branch_name
{product_name}     → payload.product_name
{quantity}         → payload.quantity
```

### 4.4 Độ trễ thông báo

| Kênh | Độ trễ | Ghi chú |
|------|:------:|---------|
| In-app | ~30 giây | Cùng scheduler với BUS (30s interval) |
| Email | 1-5 phút | Background job gửi mail |
| Webhook | ~30 giây | Gửi song song với in-app |
| Real-time push | < 1 giây | Optional — yêu cầu WebSocket server |

### 4.5 Retention

- `ntf_notifications` (đã đọc > 30 ngày): purge tự động
- `ntf_notifications` (chưa đọc): giữ 90 ngày, sau đó purge
- `ntf_delivery_logs`: giữ 30 ngày

---

## V. PHÂN QUYỀN MODULE NTF

| Action | Permission code |
|--------|----------------|
| Xem cấu hình thông báo | `ntf.config.view` |
| Tạo/sửa cấu hình | `ntf.config.create/update` |
| Xem inbox cá nhân | `ntf.inbox.view` (mọi user đều có mặc định) |
| Đánh dấu đã đọc | `ntf.inbox.update` (mặc định) |
