# MODULE SHP — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:**
- `shp_orders`: thêm `carrier_type`, `delivery_staff_id`, `cod_receipt_id`; `carrier_id` thành NULL được
- Các bảng khác: không đổi

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1.2 |
|------|---------------------|
| `shp_carriers` | Không đổi |
| `shp_carrier_fee_rules` | Không đổi |
| `shp_orders` | **Cập nhật** — thêm `carrier_type`, `delivery_staff_id`, `cod_receipt_id`; `carrier_id` thành NULL |
| `shp_order_items` | Không đổi |
| `shp_tracking` | Không đổi |
| `shp_return_shipments` | Không đổi |
| `shp_costs` | Không đổi |
| `shp_reconciliations` | Không đổi |
| `shp_reconciliation_lines` | Không đổi |

---

## II. THIẾT KẾ CHI TIẾT

### `shp_orders` *(cập nhật — thêm carrier_type, delivery_staff_id, cod_receipt_id)*
```sql
CREATE TABLE shp_orders (
    id                      CHAR(36)         NOT NULL,
    document_number         VARCHAR(50)      NOT NULL,
    document_date           DATE             NOT NULL,
    source_type             TINYINT UNSIGNED NOT NULL DEFAULT 2
                            COMMENT '1=SalesOrder,2=SalesInvoice,3=Thủ công',
    source_id               CHAR(36)         NULL,
    customer_id             CHAR(36)         NOT NULL,
    -- === Phân loại vận chuyển (MỚI) ===
    carrier_type            ENUM('external','internal') NOT NULL DEFAULT 'external'
                            COMMENT 'external=Đơn vị ngoài; internal=NV giao vận nội bộ',
    carrier_id              CHAR(36)         NULL
                            COMMENT 'FK → shp_carriers.id (bắt buộc khi external; NULL khi internal)',
    delivery_staff_id       CHAR(36)         NULL
                            COMMENT 'FK → usr_users.id (bắt buộc khi internal; NULL khi external)',
    cod_receipt_id          CHAR(36)         NULL
                            COMMENT 'FK → fnd_cash_receipts.id — Sau khi NV nội bộ nộp tiền COD',
    -- ===
    tracking_number         VARCHAR(100)     NULL     COMMENT 'NULL khi internal',
    -- Người nhận
    recipient_name          VARCHAR(255)     NOT NULL,
    recipient_phone         VARCHAR(50)      NOT NULL,
    delivery_address        VARCHAR(500)     NOT NULL,
    province                VARCHAR(100)     NULL,
    district                VARCHAR(100)     NULL,
    ward                    VARCHAR(100)     NULL,
    -- Kiện hàng
    total_weight            DECIMAL(10,3)    NOT NULL DEFAULT 0,
    total_packages          INT UNSIGNED     NOT NULL DEFAULT 1,
    declared_value          DECIMAL(18,4)    NOT NULL DEFAULT 0,
    -- Chi phí
    shipping_fee            DECIMAL(18,4)    NOT NULL DEFAULT 0
                            COMMENT '0 khi internal; tính từ carrier_fee_rules khi external',
    cod_amount              DECIMAL(18,4)    NOT NULL DEFAULT 0,
    return_fee              DECIMAL(18,4)    NOT NULL DEFAULT 0,
    fee_payer               TINYINT UNSIGNED NOT NULL DEFAULT 1
                            COMMENT '1=Công ty,2=Khách hàng',
    -- Trạng thái
    status                  TINYINT UNSIGNED NOT NULL DEFAULT 1
                            COMMENT '1=Mới,2=Đóng gói,3=Bàn giao,4=Đang giao,5=Thành công,6=Thất bại,7=Đang hoàn,8=Đã hoàn,9=Hủy',
    estimated_delivery_date DATE             NULL,
    actual_delivery_date    DATE             NULL,
    failure_reason          VARCHAR(500)     NULL,
    cancel_reason           VARCHAR(500)     NULL,
    branch_id               CHAR(36)         NOT NULL,
    created_by              CHAR(36)         NOT NULL,
    created_at              DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by              CHAR(36)         NULL,
    updated_at              DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active               TINYINT(1)       NOT NULL DEFAULT 1,

    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_source          (source_type, source_id),
    INDEX idx_customer        (customer_id),
    INDEX idx_carrier         (carrier_id),
    INDEX idx_delivery_staff  (delivery_staff_id),
    INDEX idx_status          (status),
    INDEX idx_carrier_type    (carrier_type),
    INDEX idx_tracking        (tracking_number),
    INDEX idx_document_date   (document_date),
    CONSTRAINT fk_sho_customer  FOREIGN KEY (customer_id)       REFERENCES sys_profiles(id),
    CONSTRAINT fk_sho_carrier   FOREIGN KEY (carrier_id)        REFERENCES shp_carriers(id),
    CONSTRAINT fk_sho_branch    FOREIGN KEY (branch_id)         REFERENCES sys_branches(id),
    CONSTRAINT fk_sho_cod_rcpt  FOREIGN KEY (cod_receipt_id)    REFERENCES fnd_cash_receipts(id),
    -- Ràng buộc phân loại vận chuyển
    CONSTRAINT chk_sho_carrier_type CHECK (
        (carrier_type = 'external' AND carrier_id IS NOT NULL AND delivery_staff_id IS NULL) OR
        (carrier_type = 'internal' AND delivery_staff_id IS NOT NULL AND carrier_id IS NULL)
    ),
    CONSTRAINT chk_sho_fee CHECK (shipping_fee >= 0 AND cod_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Các bảng khác *(không đổi từ v1.1.2)*

```sql
-- shp_carriers, shp_carrier_fee_rules, shp_order_items, shp_tracking,
-- shp_return_shipments, shp_costs, shp_reconciliations, shp_reconciliation_lines
-- Tham chiếu v1.1.2 — không thay đổi cấu trúc
```

---

## III. MIGRATION TỪ V1.1.2

```sql
-- 1. Thêm cột vào shp_orders
ALTER TABLE shp_orders
  ADD COLUMN carrier_type       ENUM('external','internal') NOT NULL DEFAULT 'external'
      COMMENT 'external=Đơn vị ngoài; internal=NV giao vận nội bộ'
      AFTER source_id,
  ADD COLUMN delivery_staff_id  CHAR(36) NULL
      COMMENT 'FK → usr_users.id (bắt buộc khi internal)'
      AFTER carrier_type,
  ADD COLUMN cod_receipt_id     CHAR(36) NULL
      COMMENT 'FK → fnd_cash_receipts.id — COD nội bộ đã nộp quỹ'
      AFTER delivery_staff_id,
  MODIFY COLUMN carrier_id CHAR(36) NULL
      COMMENT 'FK → shp_carriers.id (NULL khi internal)',
  ADD INDEX idx_carrier_type   (carrier_type),
  ADD INDEX idx_delivery_staff (delivery_staff_id),
  ADD CONSTRAINT fk_sho_cod_rcpt FOREIGN KEY (cod_receipt_id) REFERENCES fnd_cash_receipts(id);

-- 2. Migrate data: tất cả đơn hiện có đều là external
UPDATE shp_orders SET carrier_type='external' WHERE carrier_type IS NULL;

-- 3. Thêm NTF config cho sự kiện SHIPMENT_DELIVERED_INTERNAL
INSERT INTO ntf_configs (id, event_type, title_template, body_template, channels, scope) VALUES
(UUID(),
 'SHIPMENT_DELIVERED_INTERNAL',
 'Giao hàng thành công',
 'Đơn hàng {{order_number}} đã được giao thành công bởi {{staff_name}} vào {{delivery_date}}.',
 '["in_app"]',
 'branch');
```

---

## IV. SEED DATA — Cập nhật

```sql
-- Đơn vị vận chuyển nội bộ (NIBO) — đã có trong v1.1.2, không đổi
-- carrier_type=internal sẽ KHÔNG dùng carrier_id=NIBO nữa mà dùng delivery_staff_id
-- NIBO carrier record vẫn giữ để backward compatibility nếu cần

-- Cập nhật quyền cho NV giao vận nội bộ
INSERT INTO usr_permissions (id, code, module, description) VALUES
(UUID(), 'shp.delivery_staff',          'SHP', 'Thực hiện giao hàng nội bộ'),
(UUID(), 'shp.shipping_order.assign_staff', 'SHP', 'Phân công nhân viên giao vận');
```

---

## V. QUERY MẪU

### Danh sách đơn của NV giao vận hôm nay

```sql
SELECT
  o.document_number,
  o.recipient_name,
  o.recipient_phone,
  o.delivery_address,
  o.cod_amount,
  o.status,
  CASE o.status
    WHEN 1 THEN 'Mới'
    WHEN 2 THEN 'Đóng gói'
    WHEN 3 THEN 'Đã nhận đơn'
    WHEN 4 THEN 'Đang giao'
    WHEN 5 THEN 'Thành công'
    WHEN 6 THEN 'Thất bại'
  END AS status_label,
  o.cod_receipt_id IS NOT NULL AS cod_collected
FROM shp_orders o
WHERE o.delivery_staff_id = :staff_id
  AND o.carrier_type = 'internal'
  AND o.document_date = CURDATE()
  AND o.status NOT IN (8, 9)
ORDER BY o.status ASC, o.document_date ASC;
```

### COD nội bộ chưa nộp

```sql
SELECT
  o.document_number,
  u.full_name AS staff_name,
  o.cod_amount,
  o.actual_delivery_date,
  DATEDIFF(CURDATE(), o.actual_delivery_date) AS days_overdue
FROM shp_orders o
JOIN usr_users u ON u.id = o.delivery_staff_id
WHERE o.carrier_type = 'internal'
  AND o.cod_amount > 0
  AND o.status = 5              -- Giao thành công
  AND o.cod_receipt_id IS NULL  -- Chưa nộp tiền COD
  AND o.branch_id = :branch_id
ORDER BY days_overdue DESC;
```
