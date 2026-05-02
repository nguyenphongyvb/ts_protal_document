# MODULE NTF — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi

---

## I. SƠ ĐỒ QUAN HỆ

```
ntf_configs (1) ────── (N) ntf_recipient_rules
     │
     └── (1) ─── (N) ntf_notifications (1) ─── (N) ntf_delivery_logs
                          │
                          └── user_id → usr_users

bus_event_queue ──► [NTF Handler] ──► ntf_configs (lookup)
                                          │
                                     ntf_recipient_rules (resolve users)
                                          │
                                     ntf_notifications (insert per user)
                                          │
                                     ntf_delivery_logs (email/webhook async)
```

---

## II. ĐỐI TƯỢNG CHÍNH

### NotificationConfig (ntf_configs)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| event_type | VARCHAR(100) | event_type trong bus_event_queue |
| name | VARCHAR(255) | Tên cấu hình thân thiện |
| title_template | VARCHAR(500) | Template tiêu đề với {variable} |
| body_template | TEXT | Template nội dung với {variable} |
| conditions | JSON NULL | Điều kiện filter; NULL = áp dụng tất cả |
| channels | JSON | Mảng kênh: ["in_app","email","webhook"] |
| scope | ENUM('org','branch') | org=gửi toàn tổ chức; branch=chỉ branch liên quan |
| is_active | TINYINT(1) | Đang dùng |

### RecipientRule (ntf_recipient_rules)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| config_id | CHAR(36) | FK → ntf_configs |
| recipient_type | ENUM | role / user_group / user / dynamic |
| recipient_value | VARCHAR(255) | role_code \| group_id \| user_id \| dynamic:creator\|approver\|branch_manager |
| branch_scope | ENUM | event_branch=chỉ trong branch sự kiện; all=toàn org |

### Notification (ntf_notifications) — Inbox entry

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| user_id | CHAR(36) | Người nhận |
| config_id | CHAR(36) | Cấu hình thông báo |
| event_queue_id | CHAR(36) NULL | FK → bus_event_queue.id |
| title | VARCHAR(500) | Tiêu đề đã render từ template |
| body | TEXT | Nội dung đã render |
| source_type | VARCHAR(100) NULL | Loại chứng từ nguồn |
| source_id | CHAR(36) NULL | ID chứng từ nguồn (để link navigate) |
| is_read | TINYINT(1) | 0=chưa đọc, 1=đã đọc |
| is_deleted | TINYINT(1) | Soft delete |
| branch_id | CHAR(36) | Chi nhánh |

**Trạng thái:** `[unread] → [read]` / `[unread/read] → [deleted]`

### DeliveryLog (ntf_delivery_logs)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| notification_id | CHAR(36) | FK → ntf_notifications |
| channel | ENUM('email','webhook') | Kênh gửi |
| recipient_address | VARCHAR(500) | Email hoặc webhook URL |
| status | ENUM | pending / sent / failed |
| attempts | TINYINT | Số lần thử |
| next_retry_at | DATETIME NULL | Lần retry tiếp theo |
| response_code | SMALLINT NULL | HTTP status hoặc SMTP code |

**Trạng thái:** `[pending] → [sent] / [failed]` / `[failed] → [pending]` (retry)

---

## III. LIFECYCLE

```
BUS Event (status=done)
    ↓ [NTF Handler trong BUS scheduler]
Lookup ntf_configs WHERE event_type = :event AND is_active = 1
    ↓ [Evaluate conditions against payload]
Matching configs
    ↓ [Resolve recipients per config]
For each user in resolved_recipients:
    INSERT ntf_notifications (is_read=0) -- ĐỒNG BỘ
    ↓ [For each channel != in_app in config.channels]
    INSERT ntf_delivery_logs (status=pending)
        ↓ [Background job]
        Send via email/webhook
        → Success: UPDATE status=sent, sent_at=NOW()
        → Fail: attempts++, next_retry_at = exponential backoff
```

---

## IV. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| BUS | NTF là một handler đọc từ bus_event_queue (status=done) |
| USR | `user_id` → `usr_users.id`; resolve recipients từ usr_roles, usr_user_groups |
| SYS | `branch_id` → `sys_branches.id` |
| Tất cả | `source_type`, `source_id` link về chứng từ nguồn để user navigate |
