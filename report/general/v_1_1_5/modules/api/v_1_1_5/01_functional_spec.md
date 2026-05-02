# MODULE API — ĐẶC TẢ CHỨC NĂNG (Tích hợp ngoài)
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi chức năng

---

## I. TỔNG QUAN

Module API cung cấp các giao diện tích hợp cho hệ thống bên ngoài: OAuth2 client credentials, REST API với delta sync, webhooks push, và bảng giá tích hợp. Thiết kế hướng đến tích hợp với các sàn TMĐT, phần mềm kế toán, và carrier API.

---

## II. DANH SÁCH CHỨC NĂNG

### 2.1 Quản lý API Client

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| API-CL-01 | Tạo API client | `api_clients` với client_key + client_secret |
| API-CL-02 | Cấu hình scope | Giới hạn module/tính năng được phép truy cập |
| API-CL-03 | Giới hạn IP | Whitelist IP được phép gọi API |
| API-CL-04 | Rate limiting | Giới hạn request/phút per client |
| API-CL-05 | Vô hiệu hóa client | Thu hồi toàn bộ token của client |

### 2.2 Xác thực OAuth2

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| API-AUTH-01 | Lấy access token | POST /oauth/token với client credentials |
| API-AUTH-02 | Làm mới token | POST /oauth/token với refresh_token |
| API-AUTH-03 | Thu hồi token | POST /oauth/revoke |
| API-AUTH-04 | Kiểm tra token | GET /oauth/introspect |

### 2.3 REST API Resources

| Mã | Endpoint | Mô tả |
|----|----------|-------|
| API-RSC-01 | GET /products | Danh sách sản phẩm (delta sync theo updated_at) |
| API-RSC-02 | GET /customers | Danh sách khách hàng từ sys_profiles |
| API-RSC-03 | POST /sales-orders | Tạo đơn bán hàng từ sàn TMĐT |
| API-RSC-04 | GET /inventory | Tồn kho theo kho/sản phẩm |
| API-RSC-05 | GET /shipping-orders | Đơn vận chuyển |
| API-RSC-06 | PATCH /shipping-orders/{id}/status | Carrier cập nhật trạng thái |

### 2.4 Webhooks

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| API-WH-01 | Đăng ký webhook | `api_webhook_subscriptions` theo event_code |
| API-WH-02 | Gửi webhook | Tự động khi sự kiện xảy ra qua bus_event_queue |
| API-WH-03 | Xem lịch sử gửi | `api_webhook_delivery_logs` |
| API-WH-04 | Retry thủ công | Admin retry webhook thất bại |

### 2.5 Bảng giá tích hợp

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| API-PB-01 | Quản lý bảng giá | `api_price_books` cho kênh bán ngoài |
| API-PB-02 | Cập nhật giá | Bulk update `api_price_book_entries` |
| API-PB-03 | Tra giá theo sản phẩm | GET /price-books/{id}/prices |

### 2.6 Đồng bộ dữ liệu

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| API-SYNC-01 | Incremental sync | Lấy thay đổi từ `last_synced_at` |
| API-SYNC-02 | Ánh xạ ID ngoài | `api_external_id_mappings` — map internal ↔ external |
| API-SYNC-03 | Quản lý trạng thái sync | `api_sync_states` per client+entity |

---

## III. QUY TẮC NGHIỆP VỤ

### 3.1 Xác thực request

```
1. Kiểm tra Authorization: Bearer {token}
2. Hash token → tra cứu api_tokens.token_hash
3. Kiểm tra expires_at > NOW() AND revoked_at IS NULL
4. Kiểm tra IP trong api_clients.allowed_ips (nếu có)
5. Kiểm tra rate limit (Redis counter per client per minute)
6. Kiểm tra scope đủ quyền cho endpoint
```

### 3.2 Delta sync protocol

```
Client gọi: GET /products?since=2026-04-01T00:00:00Z&branch_id=xxx

Server trả về:
{
  "data": [...],           -- bản ghi updated_at >= since
  "soft_deleted": [...],   -- is_active=0, updated_at >= since
  "next_cursor": "2026-04-20T10:00:00Z",
  "has_more": false
}
```

### 3.3 Webhook signature

```
X-TS-Signature: hmac-sha256={HMAC(secret, payload)}
Client phải verify signature trước khi xử lý
```

### 3.4 Idempotency key

```
Client gửi: Idempotency-Key: {uuid}
Server lưu kết quả trong 24h
Nếu cùng key gửi lại → trả về kết quả cũ, không xử lý 2 lần
```

### 3.5 Rate limiting

```
Default: 1000 requests/phút per client
Bulk operations: 10 requests/phút
Webhook registration: 5 requests/giờ

Implementation: Redis sliding window counter
Key: rate_limit:{client_id}:{minute}
```

---

## IV. PHÂN QUYỀN MODULE API

| Action | Permission code |
|--------|----------------|
| Xem API client | `api.client.view` |
| Quản lý API client | `api.client.create`, `api.client.update`, `api.client.delete` |
| Xem webhook logs | `api.webhook.view` |
| Quản lý bảng giá tích hợp | `api.price_book.create`, `api.price_book.update` |
| Xem sync states | `api.sync_state.view` |
