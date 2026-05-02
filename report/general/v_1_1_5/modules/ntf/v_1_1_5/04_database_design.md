# MODULE NTF — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi cấu trúc bảng

---

## I. DANH SÁCH BẢNG

| Bảng | Trạng thái |
|------|-----------|
| `ntf_configs` | Không đổi |
| `ntf_recipient_rules` | Không đổi |
| `ntf_notifications` | Không đổi |
| `ntf_delivery_logs` | Không đổi |

---

## II. THIẾT KẾ CHI TIẾT

### `ntf_configs`
```sql
CREATE TABLE ntf_configs (
    id               CHAR(36)     NOT NULL,
    event_type       VARCHAR(100) NOT NULL
                     COMMENT 'event_type trong bus_event_queue (INVOICE_POSTED, STOCK_NEGATIVE...)',
    name             VARCHAR(255) NOT NULL COMMENT 'Tên cấu hình thân thiện',
    title_template   VARCHAR(500) NOT NULL
                     COMMENT 'Template tiêu đề; dùng {variable} từ payload',
    body_template    TEXT         NOT NULL
                     COMMENT 'Template nội dung; dùng {variable} từ payload',
    conditions       JSON         NULL
                     COMMENT 'Điều kiện JSON filter; NULL = áp dụng cho tất cả. Ví dụ: {"total_amount":{"gte":10000000}}',
    channels         JSON         NOT NULL DEFAULT '["in_app"]'
                     COMMENT 'Mảng kênh: ["in_app","email","webhook"]',
    scope            ENUM('org','branch') NOT NULL DEFAULT 'branch'
                     COMMENT 'org=gửi cho toàn tổ chức; branch=chỉ gửi cho branch liên quan',
    is_active        TINYINT(1)   NOT NULL DEFAULT 1,
    created_by       CHAR(36)     NOT NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by       CHAR(36)     NULL,
    updated_at       DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_event  (event_type),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `ntf_recipient_rules`
```sql
CREATE TABLE ntf_recipient_rules (
    id               CHAR(36)     NOT NULL,
    config_id        CHAR(36)     NOT NULL,
    recipient_type   ENUM('role','user_group','user','dynamic') NOT NULL
                     COMMENT 'role=theo role; user_group=theo nhóm; user=cụ thể; dynamic=từ payload',
    recipient_value  VARCHAR(255) NOT NULL
                     COMMENT 'role_code | group_id | user_id | dynamic:creator|approver|branch_manager',
    branch_scope     ENUM('event_branch','all') NOT NULL DEFAULT 'event_branch'
                     COMMENT 'event_branch=chỉ trong branch sự kiện xảy ra; all=toàn org',
    PRIMARY KEY (id),
    FOREIGN KEY (config_id) REFERENCES ntf_configs(id) ON DELETE CASCADE,
    INDEX idx_config (config_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `ntf_notifications`
```sql
CREATE TABLE ntf_notifications (
    id               CHAR(36)     NOT NULL,
    user_id          CHAR(36)     NOT NULL COMMENT 'FK → usr_users.id',
    config_id        CHAR(36)     NOT NULL COMMENT 'FK → ntf_configs.id',
    event_queue_id   CHAR(36)     NULL COMMENT 'FK → bus_event_queue.id',
    title            VARCHAR(500) NOT NULL COMMENT 'Tiêu đề đã render từ template',
    body             TEXT         NOT NULL COMMENT 'Nội dung đã render',
    source_type      VARCHAR(100) NULL COMMENT 'Loại chứng từ nguồn',
    source_id        CHAR(36)     NULL COMMENT 'ID chứng từ nguồn (để link navigate)',
    branch_id        CHAR(36)     NOT NULL,
    is_read          TINYINT(1)   NOT NULL DEFAULT 0,
    read_at          DATETIME     NULL,
    is_deleted       TINYINT(1)   NOT NULL DEFAULT 0,
    deleted_at       DATETIME     NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_user_unread (user_id, is_read, is_deleted, created_at),
    INDEX idx_user_all    (user_id, is_deleted, created_at),
    INDEX idx_source      (source_type, source_id),
    INDEX idx_branch      (branch_id),
    INDEX idx_created     (created_at),
    CONSTRAINT fk_ntf_user   FOREIGN KEY (user_id)   REFERENCES usr_users(id),
    CONSTRAINT fk_ntf_config FOREIGN KEY (config_id) REFERENCES ntf_configs(id),
    CONSTRAINT fk_ntf_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `ntf_delivery_logs`
```sql
CREATE TABLE ntf_delivery_logs (
    id               CHAR(36)     NOT NULL,
    notification_id  CHAR(36)     NOT NULL,
    channel          ENUM('email','webhook') NOT NULL,
    recipient_address VARCHAR(500) NOT NULL
                     COMMENT 'Email address hoặc webhook URL',
    status           ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
    attempts         TINYINT      NOT NULL DEFAULT 0,
    next_retry_at    DATETIME     NULL,
    sent_at          DATETIME     NULL,
    error_message    TEXT         NULL,
    response_code    SMALLINT     NULL COMMENT 'HTTP status code (webhook) hoặc SMTP code',
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_notification (notification_id),
    INDEX idx_status       (status, next_retry_at),
    FOREIGN KEY (notification_id) REFERENCES ntf_notifications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. SEED DATA — Cấu hình thông báo mặc định

```sql
-- Config 1: Hóa đơn bán lớn (>= 10 triệu)
INSERT INTO ntf_configs (id, event_type, name, title_template, body_template, conditions, channels, scope, created_by) VALUES
(UUID(), 'INVOICE_POSTED',
 'Thông báo hóa đơn bán lớn',
 'Hóa đơn {document_number} — {total_amount_vnd}',
 'Hóa đơn {document_number} của KH {customer_name} trị giá {total_amount_vnd} vừa được ghi sổ tại {branch_name}.',
 '{"total_amount":{"gte":10000000}}',
 '["in_app"]', 'branch', '<admin_id>');

-- Config 2: Cảnh báo tồn kho âm
INSERT INTO ntf_configs (id, event_type, name, title_template, body_template, conditions, channels, scope, created_by) VALUES
(UUID(), 'STOCK_NEGATIVE',
 'Cảnh báo tồn kho âm',
 'Tồn kho âm: {product_name}',
 'Sản phẩm {product_name} tại kho {warehouse_name} đang có tồn kho âm ({quantity} {unit}).',
 NULL, '["in_app"]', 'branch', '<admin_id>');

-- Config 3: Cảnh báo tồn kho dưới mức tối thiểu
INSERT INTO ntf_configs (id, event_type, name, title_template, body_template, conditions, channels, scope, created_by) VALUES
(UUID(), 'STOCK_BELOW_MIN',
 'Cảnh báo tồn kho thấp',
 'Tồn kho thấp: {product_name}',
 'Sản phẩm {product_name} tại {warehouse_name} còn {quantity} {unit} (dưới mức tối thiểu {min_quantity}).',
 NULL, '["in_app"]', 'branch', '<admin_id>');

-- Config 4: Lương đã được ghi sổ
INSERT INTO ntf_configs (id, event_type, name, title_template, body_template, conditions, channels, scope, created_by) VALUES
(UUID(), 'PAYROLL_POSTED',
 'Bảng lương đã xác nhận',
 'Bảng lương {period} đã được ghi sổ',
 'Bảng lương tháng {period} cho {employee_count} nhân viên, tổng chi {total_net_vnd} đã được xác nhận.',
 NULL, '["in_app"]', 'branch', '<admin_id>');

-- Recipient rules cho Config 1 (hóa đơn lớn): BRANCH_MANAGER + ORG_ADMIN
INSERT INTO ntf_recipient_rules (id, config_id, recipient_type, recipient_value, branch_scope) VALUES
(UUID(), (SELECT id FROM ntf_configs WHERE event_type='INVOICE_POSTED' LIMIT 1),
 'role', 'BRANCH_MANAGER', 'event_branch'),
(UUID(), (SELECT id FROM ntf_configs WHERE event_type='INVOICE_POSTED' LIMIT 1),
 'role', 'ORG_ADMIN', 'all');

-- Recipient rules cho Config 2 (tồn kho âm): WAREHOUSE_STAFF + BRANCH_MANAGER
INSERT INTO ntf_recipient_rules (id, config_id, recipient_type, recipient_value, branch_scope) VALUES
(UUID(), (SELECT id FROM ntf_configs WHERE event_type='STOCK_NEGATIVE' LIMIT 1),
 'role', 'WAREHOUSE_STAFF', 'event_branch'),
(UUID(), (SELECT id FROM ntf_configs WHERE event_type='STOCK_NEGATIVE' LIMIT 1),
 'role', 'BRANCH_MANAGER', 'event_branch');
```

---

## IV. QUERY THƯỜNG DÙNG

```sql
-- Đếm thông báo chưa đọc của user
SELECT COUNT(*) AS unread_count
FROM ntf_notifications
WHERE user_id = :uid AND is_read = 0 AND is_deleted = 0;

-- Lấy inbox (phân trang)
SELECT n.*, c.event_type
FROM ntf_notifications n
JOIN ntf_configs c ON c.id = n.config_id
WHERE n.user_id = :uid AND n.is_deleted = 0
ORDER BY n.created_at DESC
LIMIT :limit OFFSET :offset;

-- Đánh dấu tất cả đã đọc
UPDATE ntf_notifications
SET is_read = 1, read_at = NOW()
WHERE user_id = :uid AND is_read = 0;

-- Purge thông báo đã đọc > 30 ngày
DELETE FROM ntf_notifications
WHERE is_read = 1 AND read_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
LIMIT 1000;
```

---

## V. KHÔNG CÓ MIGRATION TỪ V1.1.4

```sql
-- Không thay đổi cấu trúc bảng từ v1.1.4.
-- Không cần chạy migration DDL.
```
