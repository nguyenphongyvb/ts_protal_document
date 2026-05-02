# MODULE SHP — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.5 | **Ngày:** 30/04/2026
**Thay đổi từ v1.1.3:**
- `shp_orders.delivery_staff_id`: đổi FK từ `usr_users(id)` → `sys_profiles(id)`
- Cập nhật CONSTRAINT, INDEX, COMMENT tương ứng

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1.3 |
|------|---------------------|
| `shp_carriers` | Không đổi |
| `shp_carrier_fee_rules` | Không đổi |
| `shp_orders` | **Cập nhật** — `delivery_staff_id` FK → `sys_profiles(id)` |
| `shp_order_items` | Không đổi |
| `shp_tracking` | Không đổi |
| `shp_return_shipments` | Không đổi |
| `shp_costs` | Không đổi |
| `shp_reconciliations` | Không đổi |
| `shp_reconciliation_lines` | Không đổi |

---

## II. THIẾT KẾ CHI TIẾT

### `shp_orders` *(cập nhật — delivery_staff_id FK → sys_profiles)*
```sql
CREATE TABLE shp_orders (
    id                      CHAR(36)         NOT NULL,
    document_number         VARCHAR(50)      NOT NULL,
    document_date           DATE             NOT NULL,
    source_type             TINYINT UNSIGNED NOT NULL DEFAULT 2
                            COMMENT '1=SalesOrder,2=SalesInvoice,3=Thủ công',
    source_id               CHAR(36)         NULL,
    customer_id             CHAR(36)         NOT NULL,
    -- Phân loại vận chuyển
    carrier_type            ENUM('external','internal') NOT NULL DEFAULT 'external'
                            COMMENT 'external=Đơn vị ngoài; internal=NV giao vận nội bộ',
    carrier_id              CHAR(36)         NULL
                            COMMENT 'FK → shp_carriers.id (bắt buộc khi external; NULL khi internal)',
    delivery_staff_id       CHAR(36)         NULL
                            COMMENT 'FK → sys_profiles.id (type_code=EMPLOYEE; bắt buộc khi internal)',
    cod_receipt_id          CHAR(36)         NULL
                            COMMENT 'FK → fnd_cash_receipts.id — Sau khi NV nội bộ nộp tiền COD',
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
    CONSTRAINT fk_sho_customer       FOREIGN KEY (customer_id)       REFERENCES sys_profiles(id),
    CONSTRAINT fk_sho_carrier        FOREIGN KEY (carrier_id)        REFERENCES shp_carriers(id),
    CONSTRAINT fk_sho_delivery_staff FOREIGN KEY (delivery_staff_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_sho_branch         FOREIGN KEY (branch_id)         REFERENCES sys_branches(id),
    CONSTRAINT fk_sho_cod_rcpt       FOREIGN KEY (cod_receipt_id)    REFERENCES fnd_cash_receipts(id),
    CONSTRAINT chk_sho_carrier_type CHECK (
        (carrier_type = 'external' AND carrier_id IS NOT NULL AND delivery_staff_id IS NULL) OR
        (carrier_type = 'internal' AND delivery_staff_id IS NOT NULL AND carrier_id IS NULL)
    ),
    CONSTRAINT chk_sho_fee CHECK (shipping_fee >= 0 AND cod_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `shp_carriers` *(không đổi)*
```sql
CREATE TABLE shp_carriers (
    id                    CHAR(36)         NOT NULL,
    code                  VARCHAR(20)      NOT NULL,
    name                  VARCHAR(255)     NOT NULL,
    profile_id            CHAR(36)         NULL
                          COMMENT 'FK → sys_profiles.id (type=CARRIER) — khi cần thanh toán phí',
    contact_phone         VARCHAR(50)      NULL,
    contact_email         VARCHAR(100)     NULL,
    api_endpoint          VARCHAR(500)     NULL,
    api_key               VARCHAR(500)     NULL    COMMENT 'Encrypted API key',
    tracking_url_template VARCHAR(500)     NULL    COMMENT 'URL template với {code}',
    is_cod_supported      TINYINT(1)       NOT NULL DEFAULT 1,
    default_sla_days      TINYINT UNSIGNED NOT NULL DEFAULT 3,
    default_fee           DECIMAL(18,4)    NOT NULL DEFAULT 0,
    branch_id             CHAR(36)         NOT NULL,
    created_by            CHAR(36)         NOT NULL,
    created_at            DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by            CHAR(36)         NULL,
    updated_at            DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active             TINYINT(1)       NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id),
    INDEX idx_branch  (branch_id),
    INDEX idx_profile (profile_id),
    CONSTRAINT fk_sc_branch  FOREIGN KEY (branch_id)  REFERENCES sys_branches(id),
    CONSTRAINT fk_sc_profile FOREIGN KEY (profile_id) REFERENCES sys_profiles(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `shp_carrier_fee_rules` *(không đổi)*
```sql
CREATE TABLE shp_carrier_fee_rules (
    id            CHAR(36)      NOT NULL,
    carrier_id    CHAR(36)      NOT NULL,
    from_province VARCHAR(100)  NULL    COMMENT 'NULL=áp dụng tất cả tỉnh gửi',
    to_province   VARCHAR(100)  NULL    COMMENT 'NULL=áp dụng tất cả tỉnh nhận',
    weight_from   DECIMAL(10,3) NOT NULL DEFAULT 0,
    weight_to     DECIMAL(10,3) NOT NULL DEFAULT 999999,
    fee           DECIMAL(18,4) NOT NULL DEFAULT 0,
    sort_order    INT           NOT NULL DEFAULT 0,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    INDEX idx_carrier   (carrier_id),
    INDEX idx_provinces (from_province, to_province),
    CONSTRAINT fk_scfr_carrier FOREIGN KEY (carrier_id) REFERENCES shp_carriers(id) ON DELETE CASCADE,
    CONSTRAINT chk_scfr_weight CHECK (weight_from >= 0 AND weight_to > weight_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `shp_order_items` *(không đổi)*
```sql
CREATE TABLE shp_order_items (
    id                CHAR(36)      NOT NULL,
    shipping_order_id CHAR(36)      NOT NULL,
    line_number       INT UNSIGNED  NOT NULL DEFAULT 1,
    product_id        CHAR(36)      NULL,
    product_name      VARCHAR(255)  NOT NULL COMMENT 'Snapshot tên SP',
    unit_id           CHAR(36)      NULL,
    quantity          DECIMAL(18,4) NOT NULL DEFAULT 1,
    weight            DECIMAL(10,3) NOT NULL DEFAULT 0,
    description       VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    INDEX idx_shipping_order (shipping_order_id),
    CONSTRAINT fk_shoi_order FOREIGN KEY (shipping_order_id) REFERENCES shp_orders(id) ON DELETE CASCADE,
    CONSTRAINT chk_shoi_qty  CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `shp_tracking` *(không đổi)*
```sql
CREATE TABLE shp_tracking (
    id                CHAR(36)         NOT NULL,
    shipping_order_id CHAR(36)         NOT NULL,
    event_time        DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status            TINYINT UNSIGNED NOT NULL,
    location          VARCHAR(255)     NULL,
    description       VARCHAR(500)     NULL,
    source            TINYINT UNSIGNED NOT NULL DEFAULT 1
                      COMMENT '1=Hệ thống,2=Nhân viên,3=API carrier',
    created_by        CHAR(36)         NULL,
    created_at        DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_shipping_order (shipping_order_id),
    INDEX idx_event_time     (shipping_order_id, event_time),
    CONSTRAINT fk_sht_order FOREIGN KEY (shipping_order_id) REFERENCES shp_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `shp_return_shipments` *(không đổi)*
```sql
CREATE TABLE shp_return_shipments (
    id                CHAR(36)         NOT NULL,
    document_number   VARCHAR(50)      NOT NULL,
    document_date     DATE             NOT NULL,
    shipping_order_id CHAR(36)         NOT NULL,
    return_reason     VARCHAR(500)     NULL,
    return_type       TINYINT UNSIGNED NOT NULL DEFAULT 4
                      COMMENT '1=KH từ chối,2=Sai địa chỉ,3=Hàng hỏng,4=Khác',
    return_fee        DECIMAL(18,4)    NOT NULL DEFAULT 0,
    status            TINYINT UNSIGNED NOT NULL DEFAULT 1
                      COMMENT '1=Đang hoàn,2=Đã nhận kho,3=Hủy',
    received_date     DATE             NULL,
    stock_receipt_id  CHAR(36)         NULL
                      COMMENT 'FK → inv_stock_receipts.id — sau khi xác nhận nhập kho',
    branch_id         CHAR(36)         NOT NULL,
    created_by        CHAR(36)         NOT NULL,
    created_at        DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by        CHAR(36)         NULL,
    updated_at        DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_shipping_order (shipping_order_id),
    UNIQUE KEY uk_doc_branch     (document_number, branch_id),
    INDEX idx_status        (status),
    INDEX idx_document_date (document_date),
    CONSTRAINT fk_rs_shipping FOREIGN KEY (shipping_order_id) REFERENCES shp_orders(id),
    CONSTRAINT fk_rs_receipt  FOREIGN KEY (stock_receipt_id)  REFERENCES inv_stock_receipts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `shp_costs` *(không đổi)*
```sql
CREATE TABLE shp_costs (
    id                CHAR(36)         NOT NULL,
    shipping_order_id CHAR(36)         NOT NULL,
    cost_type         TINYINT UNSIGNED NOT NULL DEFAULT 1
                      COMMENT '1=Phí giao,2=Phí hoàn,3=Phí đóng gói,4=Bảo hiểm,5=Khác',
    amount            DECIMAL(18,4)    NOT NULL DEFAULT 0,
    fee_payer         TINYINT UNSIGNED NOT NULL DEFAULT 1
                      COMMENT '1=Công ty,2=Khách hàng',
    is_reconciled     TINYINT(1)       NOT NULL DEFAULT 0,
    reconciliation_id CHAR(36)         NULL,
    is_posted         TINYINT(1)       NOT NULL DEFAULT 0,
    notes             TEXT             NULL,
    created_at        DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_shipping_order (shipping_order_id),
    INDEX idx_reconciliation (reconciliation_id),
    INDEX idx_is_reconciled  (is_reconciled),
    CONSTRAINT fk_shc_order  FOREIGN KEY (shipping_order_id) REFERENCES shp_orders(id),
    CONSTRAINT chk_shc_amount CHECK (amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `shp_reconciliations` *(không đổi)*
```sql
CREATE TABLE shp_reconciliations (
    id                    CHAR(36)         NOT NULL,
    document_number       VARCHAR(50)      NOT NULL,
    carrier_id            CHAR(36)         NOT NULL,
    period_from           DATE             NOT NULL,
    period_to             DATE             NOT NULL,
    total_amount_expected DECIMAL(18,4)    NOT NULL DEFAULT 0,
    total_amount_carrier  DECIMAL(18,4)    NOT NULL DEFAULT 0,
    difference            DECIMAL(18,4)    NOT NULL DEFAULT 0,
    status                TINYINT UNSIGNED NOT NULL DEFAULT 1
                          COMMENT '1=Nháp,2=Đã đối soát,3=Hủy',
    purchase_invoice_id   CHAR(36)         NULL
                          COMMENT 'FK → pur_purchase_invoices.id — HĐ phí VC sau đối soát',
    notes                 TEXT             NULL,
    branch_id             CHAR(36)         NOT NULL,
    created_by            CHAR(36)         NOT NULL,
    created_at            DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by            CHAR(36)         NULL,
    updated_at            DATETIME         NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_carrier (carrier_id),
    INDEX idx_period  (period_from, period_to),
    CONSTRAINT fk_shr_carrier FOREIGN KEY (carrier_id) REFERENCES shp_carriers(id),
    CONSTRAINT fk_shr_branch  FOREIGN KEY (branch_id)  REFERENCES sys_branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `shp_reconciliation_lines` *(không đổi)*
```sql
CREATE TABLE shp_reconciliation_lines (
    id                CHAR(36)         NOT NULL,
    reconciliation_id CHAR(36)         NOT NULL,
    shipping_order_id CHAR(36)         NULL    COMMENT 'NULL=có trong bảng kê nhưng không có trong HT',
    tracking_number   VARCHAR(100)     NULL,
    system_fee        DECIMAL(18,4)    NOT NULL DEFAULT 0,
    carrier_fee       DECIMAL(18,4)    NOT NULL DEFAULT 0,
    difference        DECIMAL(18,4)    NOT NULL DEFAULT 0,
    match_status      TINYINT UNSIGNED NOT NULL DEFAULT 1
                      COMMENT '1=Khớp,2=Chênh lệch,3=Thiếu trong HT,4=Thiếu trong bảng kê',
    notes             VARCHAR(500)     NULL,
    PRIMARY KEY (id),
    INDEX idx_reconciliation (reconciliation_id),
    INDEX idx_shipping_order (shipping_order_id),
    CONSTRAINT fk_shrl_recon FOREIGN KEY (reconciliation_id) REFERENCES shp_reconciliations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. MIGRATION TỪ V1.1.3

```sql
-- Đổi FK delivery_staff_id từ usr_users sang sys_profiles
-- Bước 1: Xóa FK cũ (nếu tồn tại)
ALTER TABLE shp_orders
  DROP FOREIGN KEY IF EXISTS fk_sho_delivery_staff;

-- Bước 2: Thêm FK mới trỏ sang sys_profiles
ALTER TABLE shp_orders
  ADD CONSTRAINT fk_sho_delivery_staff
      FOREIGN KEY (delivery_staff_id) REFERENCES sys_profiles(id);

-- Bước 3: Cập nhật COMMENT
ALTER TABLE shp_orders
  MODIFY COLUMN delivery_staff_id CHAR(36) NULL
      COMMENT 'FK → sys_profiles.id (type_code=EMPLOYEE; bắt buộc khi internal)';
```

> **Lưu ý:** Dữ liệu không cần migrate vì `usr_users.profile_id = sys_profiles.id` (1:1).
> Các giá trị `delivery_staff_id` hiện tại là `usr_users.id` — cần kiểm tra xem chúng có trùng
> với `sys_profiles.id` tương ứng không. Nếu hệ thống dùng cùng UUID cho user và profile thì
> không cần UPDATE data. Nếu khác: cần migrate:
> ```sql
> UPDATE shp_orders o
> JOIN usr_users u ON u.id = o.delivery_staff_id
> SET o.delivery_staff_id = u.profile_id
> WHERE o.delivery_staff_id IS NOT NULL;
> ```

---

## IV. QUERY MẪU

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
WHERE o.delivery_staff_id = :profile_id   -- sys_profiles.id
  AND o.carrier_type = 'internal'
  AND o.document_date = CURDATE()
  AND o.status NOT IN (8, 9)
ORDER BY o.status ASC, o.document_date ASC;
```

### COD nội bộ chưa nộp

```sql
SELECT
  o.document_number,
  p.name AS staff_name,
  o.cod_amount,
  o.actual_delivery_date,
  DATEDIFF(CURDATE(), o.actual_delivery_date) AS days_overdue
FROM shp_orders o
JOIN sys_profiles p ON p.id = o.delivery_staff_id
WHERE o.carrier_type = 'internal'
  AND o.cod_amount > 0
  AND o.status = 5
  AND o.cod_receipt_id IS NULL
  AND o.branch_id = :branch_id
ORDER BY days_overdue DESC;
```
