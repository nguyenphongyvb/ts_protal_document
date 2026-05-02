# MODULE API — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.4:** Không thay đổi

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
              Idempotency-Key: shopee-order-{shopee_order_id}
     Body: {
       customer_external_id: "shopee_cust_123",
       items: [{product_external_id: "shop_prod_456", qty: 2}],
       shipping_address: {...}
     }

  2. API layer:
     a. Verify token + scope (sal.read)
     b. Check Idempotency-Key → nếu đã xử lý, trả về kết quả cũ
     c. Lookup api_external_id_mappings:
        customer_id = getInternalId("sys_profiles", "shopee_cust_123")
        product_ids = getInternalIds("inv_products", [...])
     d. INSERT sal_sales_orders + sal_sales_order_lines
     e. INSERT api_external_id_mappings {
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
       soft_deleted: [],  -- Sản phẩm đã xóa (is_active=0)
       next_cursor: "2026-04-20T10:00:00Z",
       has_more: false
     }

  3. Sàn TMĐT map product_id về SKU nội bộ qua api_external_id_mappings
  4. UPDATE api_sync_states.last_synced_at = next_cursor
```

### UC-API-03: Webhook thông báo khi hóa đơn ghi sổ

```
Setup: Sàn đăng ký webhook
  INSERT api_webhook_subscriptions {
    client_id, event_code='INVOICE_POSTED',
    url='https://shopee.example/webhook',
    secret='hmac_secret_key',
    branch_id=branch_id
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

### UC-API-04: Carrier cập nhật trạng thái vận chuyển

```
Flow inbound:
  1. GHN gọi PATCH /api/v1/shipping-orders/{internal_id}/status
     Body: {status: "delivered", delivered_at: "2026-04-20T14:30:00Z"}

  2. API layer:
     a. Verify token + scope
     b. Lookup shipping_order = shp_shipping_orders WHERE id = internal_id
     c. UPDATE shp_shipping_orders.status = 'delivered'
     d. INSERT bus_event_queue {ORDER_DELIVERED, shipping_order_id}
     e. RETURN 200 OK
```

---

## III. THIẾT KẾ SCOPE

```
Scope format: {module}.{permission}
Ví dụ:
  sal.read          — Đọc tất cả SAL module
  sal.order.write   — Tạo/sửa đơn hàng
  inv.read          — Đọc tồn kho, sản phẩm
  shp.write         — Cập nhật vận chuyển
  *                 — Full access (chỉ cho internal tools)

Khi lấy token, scope bị giới hạn bởi api_clients.scopes
```

---

## IV. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| Secret bị lộ (api_clients.client_secret) | 🔴 | Bcrypt hash; không thể lấy lại, chỉ reset |
| External ID mapping không nhất quán | 🔴 | UNIQUE constraint (client, entity_type, external_id) |
| Webhook flood (1000 events/s) | 🟡 | Rate limit webhook delivery; queue per client |
| Incremental sync bỏ sót bản ghi | 🟡 | Dùng cursor chứ không chỉ dùng timestamp; trùng lặp ổn hơn bỏ sót |
| Token không được revoke khi client bị disable | 🔴 | Khi is_active=0: revoke tất cả token của client |
