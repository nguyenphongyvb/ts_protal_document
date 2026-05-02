# MODULE INV — PHÂN TÍCH NGHIỆP VỤ
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:** Bổ sung phân tích và use cases quản lý ảnh sản phẩm

---

## I. PHÂN TÍCH CÁC NGHIỆP VỤ CHÍNH

### 1.1 Chu trình nhập-xuất kho

```
[Nhập kho]
  Nguồn mua hàng (PUR) → PURCHASE_INVOICE_POSTED → INV tạo stock_receipt
  Nguồn hoàn bán (SAL) → SALES_RETURN_CONFIRMED → INV tạo stock_receipt
  Nhập thủ công → Tạo trực tiếp

[Xuất kho]
  Giao hàng (SAL) → SALES_INVOICE_POSTED → INV tạo stock_issue
  Trả hàng mua (PUR) → Tạo trực tiếp
  Xuất dùng nội bộ → issue_type=5
```

### 1.2 Quản lý ảnh sản phẩm (MỚI — v1.1.5)

```
Vấn đề trước v1.1.5:
  - Sản phẩm không có ảnh minh họa
  - Không có tiêu chuẩn lưu trữ ảnh

Giải pháp v1.1.5:
  - Bảng inv_product_images lưu URL; không lưu binary trong DB
  - Hỗ trợ cả storage nội bộ (self-hosted) lẫn dịch vụ ngoài
  - Cấu hình storage qua sys_file_storage_config (module SYS)
  - Ảnh chính được đánh dấu is_primary=1 để hiển thị thumbnail
```

---

## II. CÁC TRƯỜNG HỢP SỬ DỤNG

### UC-INV-01: Upload ảnh sản phẩm

```
Actor: NV (permission: inv.product.update_image)

Steps:
  1. Đọc cấu hình storage: SELECT * FROM sys_file_storage_config WHERE is_active=1 LIMIT 1
  2. POST ảnh → storage API:
     - internal: POST {internal_api_endpoint}/upload → nhận {url}
     - external: POST {api_endpoint} với api_key → nhận {url}
  3. INSERT inv_product_images {
       product_id = :pid,
       image_url  = :returned_url,
       storage_type = :storage_type,
       is_primary = (SELECT COUNT(*) = 0 FROM inv_product_images WHERE product_id=:pid),
       sort_order = (SELECT COALESCE(MAX(sort_order),0) + 1 FROM inv_product_images WHERE product_id=:pid)
     }

Lưu ý:
  - Ảnh đầu tiên upload tự động là ảnh chính (is_primary=1)
  - File ảnh chấp nhận: JPG, PNG, WEBP; kích thước max: cấu hình theo deployment
```

### UC-INV-02: Đặt ảnh chính

```
Actor: NV (permission: inv.product.update_image)

Steps:
  1. UPDATE inv_product_images SET is_primary=0 WHERE product_id=:pid
  2. UPDATE inv_product_images SET is_primary=1 WHERE id=:image_id AND product_id=:pid
```

### UC-INV-03: Xóa ảnh sản phẩm

```
Actor: NV (permission: inv.product.update_image)

Steps:
  1. Đọc bản ghi: SELECT image_url, is_primary FROM inv_product_images WHERE id=:image_id
  2. DELETE FROM inv_product_images WHERE id=:image_id
  3. [Tùy chọn] Gọi storage API để xóa file (nếu hỗ trợ)
  4. Nếu ảnh bị xóa là is_primary=1 và còn ảnh khác:
     UPDATE SET is_primary=1 WHERE product_id=:pid ORDER BY sort_order LIMIT 1
```

### UC-INV-04: Xác nhận nhập kho (cập nhật giá bình quân)

```
Steps:
  1. FOR UPDATE row inv_warehouse_inventory (product_id, warehouse_id, unit_id)
  2. new_qty = qty_on_hand + line.quantity
  3. new_avg = (qty_on_hand * avg_cost + line.quantity * line.unit_cost) / new_qty
  4. UPDATE inv_warehouse_inventory (qty, avg_cost)
  5. EMIT STOCK_RECEIPT_CONFIRMED → ACC journal Dr 156, Cr 331/111...
```

### UC-INV-05: Hủy phiếu nhập đã xác nhận (Reversal)

```
Steps:
  1. Tạo inv_stock_issues (issue_type=7=Đảo, reversal_of_id=original_receipt_id)
  2. Tính lại avg_cost:
     new_avg = (old_qty * old_avg - rev_qty * rev_price) / (old_qty - rev_qty)
  3. UPDATE inv_warehouse_inventory (qty -= rev_qty, avg = new_avg)
  4. UPDATE inv_stock_receipts.cancellation_status = 'reversed'
  5. EMIT STOCK_RECEIPT_REVERSED → ACC đảo bút toán
```

---

## III. ĐIỂM RỦI RO

| Rủi ro | Mức độ | Biện pháp |
|--------|:------:|-----------|
| URL ảnh hỏng sau khi storage thay đổi | 🟡 | Dùng base_url trong sys_file_storage_config; build URL động |
| Nhiều ảnh is_primary=1 cùng 1 sản phẩm | 🔴 | Transaction: UPDATE SET is_primary=0 trước, rồi SET is_primary=1 |
| File ảnh lớn chặn API | 🟡 | Giới hạn kích thước file; resize trước upload |
| Nhập kho 2 lần cùng 1 PO | 🔴 | Idempotency: CHECK (source_document_type, source_document_id) UNIQUE |
| Race condition khi tính giá bình quân | 🔴 | SELECT FOR UPDATE trên inv_warehouse_inventory |
| Tồn kho âm khi chưa cho phép | 🔴 | Đọc sys_inventory_policy trước khi xuất |
