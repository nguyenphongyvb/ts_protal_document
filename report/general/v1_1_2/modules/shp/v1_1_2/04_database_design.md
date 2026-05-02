# MODULE SHP — THIẾT KẾ CƠ SỞ DỮ LIỆU (Vận chuyển)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1 cũ |
|------|---------------------|
| `shp_carriers` | Đổi tên + thêm `profile_id` → `sys_profiles` |
| `shp_carrier_fee_rules` | Đổi tên từ `shipping_carrier_fee_rules` |
| `shp_orders` | Đổi tên từ `shipping_orders` |
| `shp_order_items` | Đổi tên từ `shipping_order_items` |
| `shp_tracking` | Đổi tên từ `shipping_tracking` |
| `shp_return_shipments` | Đổi tên — liên kết `inv_stock_receipts` |
| `shp_costs` | Đổi tên từ `shipping_costs` |
| `shp_reconciliations` | Đổi tên từ `shipping_reconciliations` |
| `shp_reconciliation_lines` | Đổi tên từ `shipping_reconciliation_lines` |

---

## II. THIẾT KẾ CHI TIẾT

### `shp_carriers` *(thêm profile_id)*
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

### `shp_carrier_fee_rules`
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

### `shp_orders`
```sql
CREATE TABLE shp_orders (
    id                      CHAR(36)         NOT NULL,
    document_number         VARCHAR(50)      NOT NULL,
    document_date           DATE             NOT NULL,
    source_type             TINYINT UNSIGNED NOT NULL DEFAULT 1
                            COMMENT '1=SalesOrder,2=SalesInvoice,3=Thủ công',
    source_id               CHAR(36)         NULL,
    customer_id             CHAR(36)         NOT NULL COMMENT 'FK → sys_profiles.id (CUSTOMER)',
    carrier_id              CHAR(36)         NOT NULL,
    tracking_number         VARCHAR(100)     NULL,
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
    shipping_fee            DECIMAL(18,4)    NOT NULL DEFAULT 0,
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
    INDEX idx_source        (source_type, source_id),
    INDEX idx_customer      (customer_id),
    INDEX idx_carrier       (carrier_id),
    INDEX idx_status        (status),
    INDEX idx_tracking      (tracking_number),
    INDEX idx_document_date (document_date),
    CONSTRAINT fk_sho_customer FOREIGN KEY (customer_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_sho_carrier  FOREIGN KEY (carrier_id)  REFERENCES shp_carriers(id),
    CONSTRAINT fk_sho_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id),
    CONSTRAINT chk_sho_fee     CHECK (shipping_fee >= 0 AND cod_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `shp_order_items`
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

### `shp_tracking`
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

### `shp_return_shipments`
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
    CONSTRAINT fk_rs_shipping FOREIGN KEY (shipping_order_id) REFERENCES shp_orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `shp_costs`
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

### `shp_reconciliations`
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
    CONSTRAINT fk_shr_carrier FOREIGN KEY (carrier_id) REFERENCES shp_carriers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `shp_reconciliation_lines`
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

## III. LUỒNG HOÀN HÀNG

```
1. shp_orders.status = 7 (Đang hoàn)
2. INSERT shp_return_shipments (status=1)
3. INSERT bus_event_queue (SHIPMENT_RETURNED)

[BUS Handler INV]:
   INSERT inv_stock_receipts (source_type=shp_return_shipments, receipt_type=5)
   UPDATE inv_warehouse_inventory (quantity_on_hand += qty)
   UPDATE shp_return_shipments SET stock_receipt_id=:id, status=2, received_date=NOW()

[BUS Handler SAL (nếu cần hoàn tiền)]:
   INSERT sal_sales_returns (return_method=1)
```

---

## IV. SEED DATA

```sql
INSERT INTO shp_carriers (id,code,name,tracking_url_template,is_cod_supported,default_sla_days,branch_id,created_by)
VALUES
  (UUID(),'GHN',   'Giao Hàng Nhanh',     'https://donhang.ghn.vn/?order_code={code}', 1, 2, '<bid>','<uid>'),
  (UUID(),'GHTK',  'Giao Hàng Tiết Kiệm', 'https://i.gotit.vn/ghtk.php?s={code}',      1, 3, '<bid>','<uid>'),
  (UUID(),'VNPOST','Bưu điện Việt Nam',    NULL,                                          1, 5, '<bid>','<uid>'),
  (UUID(),'JT',    'J&T Express',          NULL,                                          1, 2, '<bid>','<uid>'),
  (UUID(),'NIBO',  'Nội bộ',               NULL,                                          0, 1, '<bid>','<uid>');
```
