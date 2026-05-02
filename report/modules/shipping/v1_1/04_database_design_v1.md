# MODULE VẬN CHUYỂN — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1  
**Ngày:** 19/04/2026

---

## 1. DANH SÁCH BẢNG MODULE SHIPPING

| Bảng | Loại | Mô tả |
|------|------|-------|
| `shipping_carriers` | Master | Đơn vị vận chuyển |
| `shipping_carrier_fee_rules` | Config | Biểu phí theo tuyến/trọng lượng |
| `shipping_orders` | Transaction | Đơn vận chuyển |
| `shipping_order_items` | Detail | Kiện hàng trong đơn |
| `shipping_tracking` | Log | Lịch sử trạng thái giao hàng |
| `return_shipments` | Transaction | Đơn hoàn hàng |
| `shipping_costs` | Finance | Chi phí vận chuyển per đơn |
| `shipping_reconciliations` | Transaction | Đối soát phí theo kỳ |
| `shipping_reconciliation_lines` | Detail | Chi tiết đối soát |

---

## 2. THIẾT KẾ CHI TIẾT

### 2.1 `shipping_carriers` — Đơn vị vận chuyển

```sql
CREATE TABLE shipping_carriers (
    id                      CHAR(36)      NOT NULL,
    code                    VARCHAR(20)   NOT NULL,
    name                    VARCHAR(255)  NOT NULL,
    contact_phone           VARCHAR(50)   NULL,
    contact_email           VARCHAR(100)  NULL,
    api_endpoint            VARCHAR(500)  NULL,
    api_key                 VARCHAR(500)  NULL    COMMENT 'Encrypted API key',
    tracking_url_template   VARCHAR(500)  NULL    COMMENT 'URL template với {code}',
    is_cod_supported        TINYINT(1)    NOT NULL DEFAULT 1,
    default_sla_days        TINYINT UNSIGNED NOT NULL DEFAULT 3,
    default_fee             DECIMAL(18,4) NOT NULL DEFAULT 0,
    branch_id               CHAR(36)      NOT NULL,
    created_by              CHAR(36)      NOT NULL,
    created_at              DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by              CHAR(36)      NULL,
    updated_at              DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active               TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_code_branch (code, branch_id),
    INDEX idx_branch (branch_id),
    CONSTRAINT fk_sc_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.2 `shipping_carrier_fee_rules` — Biểu phí vận chuyển

```sql
CREATE TABLE shipping_carrier_fee_rules (
    id            CHAR(36)      NOT NULL,
    carrier_id    CHAR(36)      NOT NULL,
    from_province VARCHAR(100)  NULL    COMMENT 'NULL = áp dụng cho tất cả tỉnh gửi',
    to_province   VARCHAR(100)  NULL    COMMENT 'NULL = áp dụng cho tất cả tỉnh nhận',
    weight_from   DECIMAL(10,3) NOT NULL DEFAULT 0,
    weight_to     DECIMAL(10,3) NOT NULL DEFAULT 999999,
    fee           DECIMAL(18,4) NOT NULL DEFAULT 0,
    sort_order    INT           NOT NULL DEFAULT 0,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    INDEX idx_carrier   (carrier_id),
    INDEX idx_provinces (from_province, to_province),
    CONSTRAINT fk_scfr_carrier FOREIGN KEY (carrier_id) REFERENCES shipping_carriers(id) ON DELETE CASCADE,
    CONSTRAINT chk_scfr_weight CHECK (weight_from >= 0 AND weight_to > weight_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.3 `shipping_orders` — Đơn vận chuyển

```sql
CREATE TABLE shipping_orders (
    id                     CHAR(36)      NOT NULL,
    document_number        VARCHAR(50)   NOT NULL,
    document_date          DATE          NOT NULL,
    source_type            TINYINT UNSIGNED NOT NULL DEFAULT 1
                           COMMENT '1=SalesOrder,2=SalesInvoice,3=Thủ công',
    source_id              CHAR(36)      NULL       COMMENT 'FK → sales_orders.id hoặc sales_invoices.id',
    customer_id            CHAR(36)      NOT NULL,
    carrier_id             CHAR(36)      NOT NULL,
    tracking_number        VARCHAR(100)  NULL,
    -- Thông tin người nhận
    recipient_name         VARCHAR(255)  NOT NULL,
    recipient_phone        VARCHAR(50)   NOT NULL,
    delivery_address       VARCHAR(500)  NOT NULL,
    province               VARCHAR(100)  NULL,
    district               VARCHAR(100)  NULL,
    ward                   VARCHAR(100)  NULL,
    -- Thông tin kiện hàng
    total_weight           DECIMAL(10,3) NOT NULL DEFAULT 0,
    total_packages         INT UNSIGNED  NOT NULL DEFAULT 1,
    declared_value         DECIMAL(18,4) NOT NULL DEFAULT 0,
    -- Chi phí
    shipping_fee           DECIMAL(18,4) NOT NULL DEFAULT 0,
    cod_amount             DECIMAL(18,4) NOT NULL DEFAULT 0,
    return_fee             DECIMAL(18,4) NOT NULL DEFAULT 0,
    fee_payer              TINYINT UNSIGNED NOT NULL DEFAULT 1
                           COMMENT '1=Công ty,2=Khách hàng',
    -- Trạng thái
    status                 TINYINT UNSIGNED NOT NULL DEFAULT 1
                           COMMENT '1=Mới,2=Đóng gói,3=Bàn giao,4=Đang giao,5=Giao thành công,6=Thất bại,7=Đang hoàn,8=Đã hoàn kho,9=Hủy',
    estimated_delivery_date DATE         NULL,
    actual_delivery_date   DATE          NULL,
    failure_reason         VARCHAR(500)  NULL,
    cancel_reason          VARCHAR(500)  NULL,
    -- Meta
    branch_id              CHAR(36)      NOT NULL,
    created_by             CHAR(36)      NOT NULL,
    created_at             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by             CHAR(36)      NULL,
    updated_at             DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    is_active              TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_source        (source_type, source_id),
    INDEX idx_customer      (customer_id),
    INDEX idx_carrier       (carrier_id),
    INDEX idx_status        (status),
    INDEX idx_tracking      (tracking_number),
    INDEX idx_document_date (document_date),
    INDEX idx_branch_date   (branch_id, document_date),
    CONSTRAINT fk_sho_customer FOREIGN KEY (customer_id) REFERENCES partners(id),
    CONSTRAINT fk_sho_carrier  FOREIGN KEY (carrier_id)  REFERENCES shipping_carriers(id),
    CONSTRAINT fk_sho_branch   FOREIGN KEY (branch_id)   REFERENCES branches(id),
    CONSTRAINT chk_sho_fee     CHECK (shipping_fee >= 0 AND cod_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.4 `shipping_order_items` — Kiện hàng trong đơn

```sql
CREATE TABLE shipping_order_items (
    id                CHAR(36)      NOT NULL,
    shipping_order_id CHAR(36)      NOT NULL,
    line_number       INT UNSIGNED  NOT NULL DEFAULT 1,
    product_id        CHAR(36)      NULL,
    product_name      VARCHAR(255)  NOT NULL COMMENT 'Snapshot tên SP lúc tạo',
    unit_id           CHAR(36)      NULL,
    quantity          DECIMAL(18,4) NOT NULL DEFAULT 1,
    weight            DECIMAL(10,3) NOT NULL DEFAULT 0,
    description       VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    INDEX idx_shipping_order (shipping_order_id),
    CONSTRAINT fk_shoi_order FOREIGN KEY (shipping_order_id) REFERENCES shipping_orders(id) ON DELETE CASCADE,
    CONSTRAINT chk_shoi_qty  CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.5 `shipping_tracking` — Lịch sử tracking

```sql
CREATE TABLE shipping_tracking (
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
    CONSTRAINT fk_sht_order FOREIGN KEY (shipping_order_id) REFERENCES shipping_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.6 `return_shipments` — Đơn hoàn hàng

```sql
CREATE TABLE return_shipments (
    id                CHAR(36)      NOT NULL,
    document_number   VARCHAR(50)   NOT NULL,
    document_date     DATE          NOT NULL,
    shipping_order_id CHAR(36)      NOT NULL,
    return_reason     VARCHAR(500)  NULL,
    return_type       TINYINT UNSIGNED NOT NULL DEFAULT 4
                      COMMENT '1=KH từ chối,2=Sai địa chỉ,3=Hàng hỏng,4=Khác',
    return_fee        DECIMAL(18,4) NOT NULL DEFAULT 0,
    status            TINYINT UNSIGNED NOT NULL DEFAULT 1
                      COMMENT '1=Đang hoàn,2=Đã nhận kho,3=Hủy',
    received_date     DATE          NULL,
    stock_receipt_id  CHAR(36)      NULL   COMMENT 'FK → stock_receipts khi xác nhận nhận kho',
    branch_id         CHAR(36)      NOT NULL,
    created_by        CHAR(36)      NOT NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by        CHAR(36)      NULL,
    updated_at        DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_shipping_order (shipping_order_id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_status        (status),
    INDEX idx_document_date (document_date),
    CONSTRAINT fk_rs_shipping FOREIGN KEY (shipping_order_id) REFERENCES shipping_orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.7 `shipping_costs` — Chi phí vận chuyển per đơn

```sql
CREATE TABLE shipping_costs (
    id                CHAR(36)      NOT NULL,
    shipping_order_id CHAR(36)      NOT NULL,
    cost_type         TINYINT UNSIGNED NOT NULL DEFAULT 1
                      COMMENT '1=Phí giao,2=Phí hoàn,3=Phí đóng gói,4=Bảo hiểm,5=Khác',
    amount            DECIMAL(18,4) NOT NULL DEFAULT 0,
    fee_payer         TINYINT UNSIGNED NOT NULL DEFAULT 1
                      COMMENT '1=Công ty,2=Khách hàng',
    is_reconciled     TINYINT(1)    NOT NULL DEFAULT 0,
    reconciliation_id CHAR(36)      NULL,
    is_posted         TINYINT(1)    NOT NULL DEFAULT 0,
    notes             TEXT          NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_shipping_order  (shipping_order_id),
    INDEX idx_reconciliation  (reconciliation_id),
    INDEX idx_is_reconciled   (is_reconciled),
    CONSTRAINT fk_shc_order FOREIGN KEY (shipping_order_id) REFERENCES shipping_orders(id),
    CONSTRAINT chk_shc_amount CHECK (amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.8 `shipping_reconciliations` — Đối soát phí theo kỳ

```sql
CREATE TABLE shipping_reconciliations (
    id                     CHAR(36)      NOT NULL,
    document_number        VARCHAR(50)   NOT NULL,
    carrier_id             CHAR(36)      NOT NULL,
    period_from            DATE          NOT NULL,
    period_to              DATE          NOT NULL,
    total_amount_expected  DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount_carrier   DECIMAL(18,4) NOT NULL DEFAULT 0,
    difference             DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                 TINYINT UNSIGNED NOT NULL DEFAULT 1
                           COMMENT '1=Nháp,2=Đã đối soát,3=Hủy',
    purchase_invoice_id    CHAR(36)      NULL COMMENT 'HĐ mua phí VC sau đối soát',
    notes                  TEXT          NULL,
    branch_id              CHAR(36)      NOT NULL,
    created_by             CHAR(36)      NOT NULL,
    created_at             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by             CHAR(36)      NULL,
    updated_at             DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_number_branch (document_number, branch_id),
    INDEX idx_carrier (carrier_id),
    INDEX idx_period  (period_from, period_to),
    CONSTRAINT fk_shr_carrier FOREIGN KEY (carrier_id) REFERENCES shipping_carriers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 2.9 `shipping_reconciliation_lines` — Chi tiết đối soát

```sql
CREATE TABLE shipping_reconciliation_lines (
    id                 CHAR(36)      NOT NULL,
    reconciliation_id  CHAR(36)      NOT NULL,
    shipping_order_id  CHAR(36)      NULL    COMMENT 'NULL = đơn có trong bảng kê nhưng không có trong hệ thống',
    tracking_number    VARCHAR(100)  NULL,
    system_fee         DECIMAL(18,4) NOT NULL DEFAULT 0,
    carrier_fee        DECIMAL(18,4) NOT NULL DEFAULT 0,
    difference         DECIMAL(18,4) NOT NULL DEFAULT 0,
    match_status       TINYINT UNSIGNED NOT NULL DEFAULT 1
                       COMMENT '1=Khớp,2=Chênh lệch,3=Thiếu trong hệ thống,4=Thiếu trong bảng kê',
    notes              VARCHAR(500)  NULL,
    PRIMARY KEY (id),
    INDEX idx_reconciliation (reconciliation_id),
    INDEX idx_shipping_order (shipping_order_id),
    CONSTRAINT fk_shrl_recon FOREIGN KEY (reconciliation_id) REFERENCES shipping_reconciliations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 3. SEED DATA

```sql
-- Các đơn vị vận chuyển phổ biến tại Việt Nam
INSERT INTO shipping_carriers (id, code, name, tracking_url_template, is_cod_supported, default_sla_days, branch_id, created_by)
VALUES
  (UUID(), 'GHN',    'Giao Hàng Nhanh',     'https://donhang.ghn.vn/?order_code={code}', 1, 2, '<branch_id>', '<admin_id>'),
  (UUID(), 'GHTK',   'Giao Hàng Tiết Kiệm', 'https://i.gotit.vn/ghtk.php?s={code}',      1, 3, '<branch_id>', '<admin_id>'),
  (UUID(), 'VNPOST', 'Bưu điện Việt Nam',   'https://parcelninja.vn/track/{code}',        1, 5, '<branch_id>', '<admin_id>'),
  (UUID(), 'GRAB',   'Grab Express',         NULL,                                          1, 1, '<branch_id>', '<admin_id>'),
  (UUID(), 'JT',     'J&T Express',          NULL,                                          1, 2, '<branch_id>', '<admin_id>'),
  (UUID(), 'NIBO',   'Nội bộ',               NULL,                                          0, 1, '<branch_id>', '<admin_id>');

-- Sequence
INSERT INTO system_document_sequences (id, document_type, prefix, current_number, reset_yearly, branch_id)
VALUES
  (UUID(), 'SHO', 'SH', 0, 1, '<branch_id>'),
  (UUID(), 'RSH', 'RS', 0, 1, '<branch_id>'),
  (UUID(), 'SRC', 'SC', 0, 1, '<branch_id>');

-- Mapping sự kiện kế toán Shipping
INSERT INTO accounting_event_mappings (id, event_code, description, debit_account, credit_account)
VALUES
  (UUID(), 'SHIPPING_COST_CREDIT', 'Phí VC công ty chịu (ghi nợ)', '6411', '331'),
  (UUID(), 'SHIPPING_COST_CASH',   'Phí VC công ty chịu (TM)',      '6411', '111'),
  (UUID(), 'RETURN_SHIPPING_COST', 'Phí hoàn hàng',                  '6411', '331');
```

---

## 4. ĐÁNH GIÁ CHUẨN HÓA

| Chuẩn | Đánh giá |
|-------|---------|
| 1NF | ✅ Tất cả cột nguyên tử, khóa chính UUID |
| 2NF | ✅ Không phụ thuộc bộ phận |
| 3NF | ✅ Không phụ thuộc bắc cầu. `product_name` trong shipping_order_items là snapshot có chủ đích |
| Toàn vẹn tham chiếu | ✅ FK đầy đủ |
| Tracking log | ✅ Bảng riêng, không sửa (append-only) |
