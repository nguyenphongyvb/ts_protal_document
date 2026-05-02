# MODULE API — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. PHÂN TÍCH NHU CẦU TÍCH HỢP

### 1.1 Các kịch bản tích hợp phổ biến

| Kịch bản | Mô tả | Cơ chế |
|----------|-------|--------|
| Sàn TMĐT | Shopee/Lazada → tạo đơn hàng, đồng bộ tồn kho | REST API + Webhook |
| Phần mềm KT bên ngoài | MISA/FAST ← đồng bộ chứng từ | REST API (delta sync) |
| Carrier API | GHN/GHTK → cập nhật trạng thái vận chuyển | Webhook inbound |
| Mobile app | App POS/bán hàng dã ngoại | REST API + OAuth |
| BI Tool | Power BI, Tableau ← đọc dữ liệu | REST API (read-only scope) |

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-API-01: Sàn TMĐT tạo đơn hàng

```
Flow:
  1. Shopee gọi POST /api/v1/sales-orders
     Headers: Authorization: Bearer {access_token}
     Body: {
       customer_external_id: "shopee_cust_123",
       items: [{product_external_id: "shop_prod_456", qty: 2}],
       shipping_address: {...}
     }

  2. API layer:
     a. Verify token + scope (sal.sales_order.create)
     b. Lookup api_external_id_mappings:
        customer_id = getInternalId("sys_profiles", "shopee_cust_123")
        product_ids = getInternalIds("inv_products", [...])
     c. INSERT sal_sales_orders + lines
     d. INSERT api_external_id_mappings {
          entity_type='sal_sales_orders',
          internal_id=order.id,
          external_id='shopee_order_789'
        }
     e. RETURN {id: order.id, external_id: "shopee_order_789"}
```

### UC-API-02: Đồng bộ tồn kho đến sàn

```
Flow:
  1. Cron mỗi 15 phút:
     GET /api/v1/inventory?since={last_synced_at}&branch_id={bid}

  2. API trả về:
     {
       data: [
         {product_id, warehouse_id, quantity_on_hand, updated_at},
         ...
       ],
       soft_deleted: [],  -- Sản phẩm đã xóa
       next_cursor: "2026-04-20T10:00:00Z"
     }

  3. Sàn TMĐT map từng product_id về SKU nội bộ qua external_id_mappings
  4. UPDATE api_sync_states.last_synced_at = next_cursor
```

### UC-API-03: Webhook thông báo khi hóa đơn ghi sổ

```
Setup: Sàn đăng ký webhook
  INSERT api_webhook_subscriptions {
    client_id, event_code='INVOICE_POSTED',
    url='https://shopee.example/webhook',
    secret='hmac_secret_key'
  }

Khi INVOICE_POSTED xảy ra:
  1. bus_event_queue được xử lý
  2. Webhook handler tra cứu subscriptions
  3. Build payload: {invoice_id, order_id, total, status}
  4. Sign: HMAC-SHA256(secret, JSON.stringify(payload))
  5. POST to shopee.example/webhook:
     Headers: X-TS-Signature: hmac-sha256=abc...
     Body: {payload}
  6. INSERT api_webhook_delivery_logs
  7. Shopee verify signature, cập nhật trạng thái đơn hàng
```

### UC-API-04: Đồng bộ sản phẩm từ sàn (initial sync)

```
Steps:
  1. GET /api/v1/products?branch_id={bid}&limit=100&page=1
  2. Với mỗi product:
     Check api_external_id_mappings nếu đã map
     Nếu chưa: tạo mapping mới
  3. Tiếp tục đến khi hết (has_more=false)
  4. INSERT api_sync_states {entity_type='inv_products', last_synced_at=NOW()}
  5. Các lần sau: dùng incremental sync với since=last_synced_at
```

---

## III. THIẾT KẾ SCOPE

```
Scope format: {module}.{permission}
Ví dụ:
  sal.read          — Đọc tất cả SAL module
  sal.order.write   — Tạo/sửa đơn hàng
  inv.read          — Đọc tồn kho, sản phẩm
  *                 — Full access (chỉ cho internal tools)

Khi lấy token, scope bị giới hạn bởi api_clients.scopes
```

---

## IV. RATE LIMITING

```
Giới hạn per api_client:
  - Default: 1000 requests/phút
  - Bulk operations: 10 requests/phút
  - Webhook registration: 5 requests/giờ

Implementation: Redis sliding window counter
Key: rate_limit:{client_id}:{minute}
TTL: 120 giây
```

---

## V. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Secret bị lộ (api_clients.client_secret) | 🔴 | Bcrypt hash; không thể lấy lại, chỉ reset |
| External ID mapping không nhất quán | 🔴 | UNIQUE constraint (client, entity_type, external_id) |
| Webhook flood (1000 events/s) | 🟡 | Rate limit webhook delivery; queue per client |
| Incremental sync bỏ sót bản ghi | 🟡 | Dùng cursor chứ không chỉ dùng timestamp; trùng lặp ổn hơn bỏ sót |
