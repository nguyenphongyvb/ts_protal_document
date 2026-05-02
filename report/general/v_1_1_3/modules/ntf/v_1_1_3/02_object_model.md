# MODULE NTF — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.2 | **Ngày:** 20/04/2026

---

## I. SƠ ĐỒ QUAN HỆ

```
ntf_configs (1) ────── (N) ntf_recipient_rules
     │
     └── (1) ─── (N) ntf_notifications (1) ─── (N) ntf_delivery_logs
                          │
                          └── user_id → usr_users
```

---

## II. ĐỐI TƯỢNG CHÍNH

### NotificationConfig
- Đại diện cho một loại thông báo được cấu hình
- Gắn với một `event_type` cụ thể từ BUS
- Có thể có điều kiện JSON để lọc
- Liên kết với nhiều `RecipientRule`

### RecipientRule
- Xác định ai sẽ nhận thông báo khi config được kích hoạt
- Hỗ trợ 4 loại: `role`, `user_group`, `user`, `dynamic`
- Dynamic: người nhận được xác định từ payload tại runtime

### Notification (Inbox entry)
- Một thông báo đã render cho một user cụ thể
- Trạng thái: chưa đọc / đã đọc / đã xóa
- Liên kết về chứng từ nguồn để user có thể click navigate

### DeliveryLog
- Tracking việc gửi thông báo qua email/webhook
- Hỗ trợ retry khi thất bại

---

## III. LIFECYCLE

```
BUS Event (done)
    ↓ [NTF Handler]
Lookup matching ntf_configs (event_type, conditions)
    ↓ [Resolve recipients]
For each user:
    INSERT ntf_notifications (status: unread)
    ↓ [For each channel != in_app]
    INSERT ntf_delivery_logs (status: pending)
        ↓ [Background job]
        Send → UPDATE status=sent/failed
        Retry on failure (backoff)
```

---

## IV. TRẠNG THÁI THÔNG BÁO

```
[unread] → [read]
[unread/read] → [deleted]
```

```
DeliveryLog: [pending] → [sent] / [failed]
             [failed]  → [pending] (retry)
```
