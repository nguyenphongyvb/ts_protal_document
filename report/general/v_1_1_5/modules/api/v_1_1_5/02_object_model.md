# MODULE API — MÔ HÌNH ĐỐI TƯỢNG
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi

---

## I. BIỂU ĐỒ QUAN HỆ

```
api_clients ──► api_tokens (access/refresh)
     │
     ├── api_webhook_subscriptions ──► api_webhook_delivery_logs
     │         │
     │    bus_event_queue (lắng nghe event_code → push webhook)
     │
     ├── api_price_books ──► api_price_book_entries ──► inv_products
     │
     ├── api_sync_states (per client+entity+branch)
     │
     └── api_external_id_mappings (internal_id ↔ external_id per entity_type)
```

---

## II. CÁC ĐỐI TƯỢNG CHÍNH

### ApiClient (api_clients)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| client_key | VARCHAR(64) | Public key (unique) — dùng để xác định client |
| client_secret | VARCHAR(255) | Hashed bcrypt — không thể khôi phục |
| name | VARCHAR(255) | Tên client (ví dụ: "Shopee Integration") |
| allowed_ips | TEXT NULL | JSON array IP whitelist; NULL = không giới hạn |
| rate_limit | INT UNSIGNED | Số request/phút (default 1000) |
| scopes | TEXT NULL | JSON array: ["sal.read", "inv.read"...] |
| branch_id | CHAR(36) | Chi nhánh gán |
| is_active | TINYINT(1) | 0=bị thu hồi |

### ApiToken (api_tokens)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| client_id | CHAR(36) | FK → api_clients |
| token_hash | VARCHAR(255) | SHA-256 của raw token (unique) |
| token_type | TINYINT | 1=access_token (1h), 2=refresh_token (30d) |
| scopes | TEXT NULL | Scopes của token này |
| user_id | CHAR(36) NULL | Nếu là user token (optional) |
| expires_at | DATETIME | Hết hạn |
| revoked_at | DATETIME NULL | Thời điểm thu hồi |
| last_used_at | DATETIME NULL | Lần dùng gần nhất |

### WebhookSubscription (api_webhook_subscriptions)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| client_id | CHAR(36) | FK → api_clients |
| event_code | VARCHAR(100) | Sự kiện đăng ký (từ bus_event_queue) |
| url | VARCHAR(500) | Endpoint nhận webhook |
| secret | VARCHAR(255) NULL | HMAC signing key |
| retry_count | TINYINT | Số lần retry (default 3) |
| timeout_sec | TINYINT | Timeout mỗi request (default 10s) |
| branch_id | CHAR(36) | Chi nhánh lắng nghe |
| is_active | TINYINT(1) | Đang hoạt động |

### ExternalIdMapping (api_external_id_mappings)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| client_id | CHAR(36) | FK → api_clients |
| entity_type | VARCHAR(100) | Tên bảng: inv_products, sal_sales_orders |
| internal_id | CHAR(36) | UUID trong TS Portal |
| external_id | VARCHAR(255) | ID trong hệ thống tích hợp |
| extra_data | TEXT NULL | JSON metadata bổ sung |

**Unique constraints:** `(client_id, entity_type, internal_id)` và `(client_id, entity_type, external_id)`

### SyncState (api_sync_states)

| Thuộc tính | Kiểu | Mô tả |
|-----------|------|-------|
| client_id | CHAR(36) | FK → api_clients |
| entity_type | VARCHAR(100) | Loại entity đang sync |
| last_synced_at | DATETIME NULL | Cursor lần sync gần nhất |
| sync_status | TINYINT | 1=Idle, 2=Running, 3=Error |
| branch_id | CHAR(36) | Chi nhánh |

---

## III. LUỒNG TOKEN

```
POST /oauth/token {client_key, client_secret, grant_type=client_credentials}
  → Verify client_secret (bcrypt compare)
  → INSERT api_tokens (type=1, expires_at=+1h)
  → INSERT api_tokens (type=2, expires_at=+30d)
  → Return {access_token, refresh_token, expires_in=3600}

POST /oauth/token {refresh_token, grant_type=refresh_token}
  → Verify refresh token còn hạn và chưa revoked
  → Revoke old access_token (revoked_at=NOW())
  → INSERT new api_tokens (type=1)
  → Return {access_token, expires_in=3600}
```

---

## IV. LUỒNG WEBHOOK

```
bus_event_queue xử lý event E:
  → SELECT * FROM api_webhook_subscriptions
    WHERE event_code = :E AND is_active = 1 AND branch_id = :branch_id
  → Với mỗi subscription S:
       payload = build_payload(E)
       sig = HMAC-SHA256(S.secret, JSON.stringify(payload))
       INSERT api_webhook_delivery_logs (status=1=Pending)
       POST S.url {
         body: payload,
         headers: {X-TS-Signature: "hmac-sha256=" + sig}
       }
       → Success (2xx): UPDATE delivery_log (status=2=Success, http_status, sent_at)
       → Fail: retry với backoff (30s, 60s, 120s)
       → After retry_count failures: status=3=Failed
```

---

## V. QUAN HỆ VỚI MODULE KHÁC

| Module | Quan hệ |
|--------|---------|
| BUS | `api_webhook_subscriptions` lắng nghe `bus_event_queue.event_code` |
| INV | `api_price_book_entries.product_id` → `inv_products.id` |
| SAL | REST API tạo `sal_sales_orders` từ sàn TMĐT |
| USR | `api_tokens.user_id` → `usr_users.id` (optional, user token) |
| SYS | `branch_id` → `sys_branches.id` |
| Tất cả | `api_external_id_mappings` ánh xạ mọi bảng internal ↔ external |
