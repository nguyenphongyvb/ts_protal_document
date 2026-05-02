# MODULE API — THIẾT KẾ CƠ SỞ DỮ LIỆU (Tích hợp ngoài)
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi cấu trúc bảng

---

## I. DANH SÁCH BẢNG

| Bảng | Trạng thái |
|------|-----------|
| `api_clients` | Không đổi |
| `api_tokens` | Không đổi |
| `api_webhook_subscriptions` | Không đổi |
| `api_webhook_delivery_logs` | Không đổi |
| `api_price_books` | Không đổi |
| `api_price_book_entries` | Không đổi |
| `api_sync_states` | Không đổi |
| `api_external_id_mappings` | Không đổi |

---

## II. THIẾT KẾ CHI TIẾT

### `api_clients`
```sql
CREATE TABLE api_clients (
    id             CHAR(36)      NOT NULL,
    client_key     VARCHAR(64)   NOT NULL COMMENT 'Public key để định danh client',
    client_secret  VARCHAR(255)  NOT NULL COMMENT 'Bcrypt hashed secret',
    name           VARCHAR(255)  NOT NULL,
    description    TEXT          NULL,
    allowed_ips    TEXT          NULL     COMMENT 'JSON array IP whitelist, NULL=không giới hạn',
    rate_limit     INT UNSIGNED  NOT NULL DEFAULT 1000 COMMENT 'Số request/phút',
    scopes         TEXT          NULL     COMMENT 'JSON array scopes được phép',
    branch_id      CHAR(36)      NOT NULL,
    created_by     CHAR(36)      NOT NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by     CHAR(36)      NULL,
    updated_at     DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active      TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_client_key (client_key),
    INDEX idx_branch (branch_id),
    CONSTRAINT fk_ac_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `api_tokens`
```sql
CREATE TABLE api_tokens (
    id           CHAR(36)         NOT NULL,
    client_id    CHAR(36)         NOT NULL,
    token_hash   VARCHAR(255)     NOT NULL COMMENT 'SHA-256 hash của token',
    token_type   TINYINT UNSIGNED NOT NULL DEFAULT 1
                 COMMENT '1=access_token (1h), 2=refresh_token (30d)',
    scopes       TEXT             NULL     COMMENT 'JSON array scopes',
    user_id      CHAR(36)         NULL     COMMENT 'Nếu là user token (optional)',
    expires_at   DATETIME         NOT NULL,
    revoked_at   DATETIME         NULL,
    created_at   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_used_at DATETIME         NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_token_hash (token_hash),
    INDEX idx_client     (client_id),
    INDEX idx_user       (user_id),
    INDEX idx_expires_at (expires_at),
    CONSTRAINT fk_at_client FOREIGN KEY (client_id) REFERENCES api_clients(id) ON DELETE CASCADE,
    CONSTRAINT fk_at_user   FOREIGN KEY (user_id)   REFERENCES usr_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `api_webhook_subscriptions`
```sql
CREATE TABLE api_webhook_subscriptions (
    id           CHAR(36)         NOT NULL,
    client_id    CHAR(36)         NOT NULL,
    event_code   VARCHAR(100)     NOT NULL COMMENT 'Ví dụ: INVOICE_POSTED, STOCK_UPDATED',
    url          VARCHAR(500)     NOT NULL,
    secret       VARCHAR(255)     NULL     COMMENT 'HMAC signing secret',
    retry_count  TINYINT UNSIGNED NOT NULL DEFAULT 3,
    timeout_sec  TINYINT UNSIGNED NOT NULL DEFAULT 10,
    branch_id    CHAR(36)         NOT NULL,
    created_at   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active    TINYINT(1)       NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    INDEX idx_client     (client_id),
    INDEX idx_event_code (event_code),
    INDEX idx_branch     (branch_id),
    CONSTRAINT fk_aws_client FOREIGN KEY (client_id) REFERENCES api_clients(id) ON DELETE CASCADE,
    CONSTRAINT fk_aws_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `api_webhook_delivery_logs`
```sql
CREATE TABLE api_webhook_delivery_logs (
    id              CHAR(36)         NOT NULL,
    subscription_id CHAR(36)         NOT NULL,
    event_id        CHAR(36)         NULL     COMMENT 'FK → bus_event_queue.id nếu có',
    payload         TEXT             NULL     COMMENT 'JSON payload đã gửi',
    attempt_number  TINYINT UNSIGNED NOT NULL DEFAULT 1,
    http_status     SMALLINT UNSIGNED NULL,
    response_body   TEXT             NULL,
    duration_ms     INT UNSIGNED     NULL,
    status          TINYINT UNSIGNED NOT NULL DEFAULT 1
                    COMMENT '1=Pending, 2=Success, 3=Failed, 4=Timeout',
    sent_at         DATETIME         NULL,
    created_at      DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_subscription (subscription_id),
    INDEX idx_event        (event_id),
    INDEX idx_status       (status),
    CONSTRAINT fk_awdl_sub FOREIGN KEY (subscription_id)
        REFERENCES api_webhook_subscriptions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `api_price_books`
```sql
CREATE TABLE api_price_books (
    id          CHAR(36)         NOT NULL,
    code        VARCHAR(50)      NOT NULL,
    name        VARCHAR(255)     NOT NULL,
    source_type TINYINT UNSIGNED NOT NULL DEFAULT 1
                COMMENT '1=Internal, 2=External (GHN, GHTK...)',
    currency_id CHAR(36)         NULL,
    valid_from  DATE             NULL,
    valid_to    DATE             NULL,
    branch_id   CHAR(36)         NOT NULL,
    created_by  CHAR(36)         NOT NULL,
    created_at  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active   TINYINT(1)       NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id),
    INDEX idx_branch (branch_id),
    INDEX idx_valid  (valid_from, valid_to),
    CONSTRAINT fk_apb_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `api_price_book_entries`
```sql
CREATE TABLE api_price_book_entries (
    id            CHAR(36)      NOT NULL,
    price_book_id CHAR(36)      NOT NULL,
    product_id    CHAR(36)      NOT NULL,
    unit_id       CHAR(36)      NULL,
    price         DECIMAL(18,4) NOT NULL DEFAULT 0,
    min_quantity  DECIMAL(18,4) NOT NULL DEFAULT 1,
    valid_from    DATE          NULL,
    valid_to      DATE          NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_book_product_unit (price_book_id, product_id, unit_id),
    INDEX idx_price_book (price_book_id),
    INDEX idx_product    (product_id),
    CONSTRAINT fk_apbe_book    FOREIGN KEY (price_book_id) REFERENCES api_price_books(id) ON DELETE CASCADE,
    CONSTRAINT fk_apbe_product FOREIGN KEY (product_id)    REFERENCES inv_products(id),
    CONSTRAINT chk_apbe_price  CHECK (price >= 0 AND min_quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `api_sync_states`
```sql
CREATE TABLE api_sync_states (
    id              CHAR(36)         NOT NULL,
    client_id       CHAR(36)         NOT NULL,
    entity_type     VARCHAR(100)     NOT NULL
                    COMMENT 'Tên bảng/loại entity: inv_products, sal_sales_orders...',
    last_synced_at  DATETIME         NULL,
    last_cursor     VARCHAR(255)     NULL     COMMENT 'Cursor/offset cho incremental sync',
    sync_status     TINYINT UNSIGNED NOT NULL DEFAULT 1
                    COMMENT '1=Idle, 2=Running, 3=Error',
    last_error      TEXT             NULL,
    records_synced  INT UNSIGNED     NOT NULL DEFAULT 0,
    branch_id       CHAR(36)         NOT NULL,
    updated_at      DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_client_entity_branch (client_id, entity_type, branch_id),
    INDEX idx_client (client_id),
    INDEX idx_branch (branch_id),
    CONSTRAINT fk_ass_client FOREIGN KEY (client_id) REFERENCES api_clients(id) ON DELETE CASCADE,
    CONSTRAINT fk_ass_branch FOREIGN KEY (branch_id) REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `api_external_id_mappings`
```sql
CREATE TABLE api_external_id_mappings (
    id            CHAR(36)     NOT NULL,
    client_id     CHAR(36)     NOT NULL,
    entity_type   VARCHAR(100) NOT NULL COMMENT 'inv_products, sal_sales_orders...',
    internal_id   CHAR(36)     NOT NULL COMMENT 'UUID của bản ghi trong TS Portal',
    external_id   VARCHAR(255) NOT NULL COMMENT 'ID trong hệ thống ngoài',
    extra_data    TEXT         NULL     COMMENT 'JSON — metadata bổ sung từ hệ thống ngoài',
    synced_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_client_entity_internal (client_id, entity_type, internal_id),
    UNIQUE KEY uk_client_entity_external (client_id, entity_type, external_id),
    INDEX idx_client      (client_id),
    INDEX idx_internal_id (entity_type, internal_id),
    CONSTRAINT fk_aeim_client FOREIGN KEY (client_id) REFERENCES api_clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. LUỒNG XÁC THỰC API

```
1. Client gửi POST /oauth/token với client_key + client_secret
2. Tạo api_tokens (access_token expires=1h, refresh_token expires=30d)
3. Mọi request gửi kèm Authorization: Bearer <token>
4. Middleware:
   a. Hash token → tra api_tokens.token_hash
   b. Kiểm tra expires_at > NOW() AND revoked_at IS NULL
   c. Kiểm tra api_clients.is_active = 1
   d. Kiểm tra IP whitelist nếu allowed_ips IS NOT NULL
   e. Kiểm tra rate limit qua Redis
   f. UPDATE api_tokens.last_used_at = NOW()
```

---

## IV. KHÔNG CÓ MIGRATION TỪ V1.1.4

```sql
-- Không thay đổi cấu trúc bảng từ v1.1.4.
-- Không cần chạy migration DDL.
```
