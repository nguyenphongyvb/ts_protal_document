# MODULE PUR — THIẾT KẾ CƠ SỞ DỮ LIỆU
**Phiên bản:** v1.1.3 | **Ngày:** 21/04/2026
**Thay đổi từ v1.1.2:**
- `pur_purchase_orders`: thêm `shipping_type`, `shipping_fee`, `delivery_staff_id`, `carrier_id`
- `pur_purchase_invoices`: thêm `shipping_type`, `shipping_fee`, `shipping_cost_method`, `delivery_staff_id`, `carrier_id`
- Các bảng khác: không đổi

---

## I. DANH SÁCH BẢNG

| Bảng | Thay đổi từ v1.1.2 |
|------|------------------|
| `pur_purchase_requests` | Không đổi |
| `pur_purchase_request_lines` | Không đổi |
| `pur_purchase_order_sources` | Không đổi |
| `pur_purchase_orders` | **Cập nhật** — thêm shipping_type, shipping_fee, delivery_staff_id, carrier_id |
| `pur_purchase_order_lines` | Không đổi |
| `pur_purchase_invoices` | **Cập nhật** — thêm shipping_type, shipping_fee, shipping_cost_method, delivery_staff_id, carrier_id |
| `pur_purchase_invoice_lines` | Không đổi |
| `pur_purchase_returns` | Không đổi |
| `pur_purchase_return_lines` | Không đổi |
| `pur_supplier_payables` | Không đổi |
| `pur_supplier_payments` | Không đổi |
| `pur_supplier_payment_allocations` | Không đổi |

---

## II. THIẾT KẾ CHI TIẾT

### `pur_purchase_orders` *(cập nhật — thêm thông tin vận chuyển)*

```sql
CREATE TABLE pur_purchase_orders (
    id                     CHAR(36)      NOT NULL,
    document_number        VARCHAR(50)   NOT NULL,
    document_date          DATE          NOT NULL,
    supplier_id            CHAR(36)      NOT NULL COMMENT 'FK → sys_profiles.id (SUPPLIER)',
    payment_terms_id       CHAR(36)      NULL,
    expected_delivery_date DATE          NULL,
    -- === Thông tin vận chuyển (MỚI) ===
    shipping_type          ENUM('none','internal','external') NOT NULL DEFAULT 'none'
                           COMMENT 'none=Không VC; internal=NV nội bộ; external=Đơn vị thuê ngoài',
    shipping_fee           DECIMAL(18,4) NOT NULL DEFAULT 0
                           COMMENT 'Phí vận chuyển ước tính',
    delivery_staff_id      CHAR(36)      NULL
                           COMMENT 'FK → usr_users.id (khi shipping_type=internal)',
    carrier_id             CHAR(36)      NULL
                           COMMENT 'FK → shp_carriers.id (khi shipping_type=external)',
    -- ===
    description            TEXT          NULL,
    subtotal               DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount             DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount           DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                 TINYINT       NOT NULL DEFAULT 1
                           COMMENT '1=Nháp, 2=Đã gửi NCC, 3=Đang nhận, 4=Hoàn thành, 5=Hủy',
    created_from_requests  TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id              CHAR(36)      NOT NULL,
    created_by             CHAR(36)      NOT NULL,
    created_at             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by             CHAR(36)      NULL,
    updated_at             DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_supplier      (supplier_id),
    INDEX idx_status        (status),
    INDEX idx_shipping_type (shipping_type),
    INDEX idx_delivery_staff(delivery_staff_id),
    CONSTRAINT fk_po_supplier      FOREIGN KEY (supplier_id)      REFERENCES sys_profiles(id),
    CONSTRAINT fk_po_branch        FOREIGN KEY (branch_id)        REFERENCES sys_branches(id),
    -- Ràng buộc vận chuyển
    CONSTRAINT chk_po_shipping CHECK (
        (shipping_type = 'none'     AND delivery_staff_id IS NULL AND carrier_id IS NULL) OR
        (shipping_type = 'internal' AND delivery_staff_id IS NOT NULL AND carrier_id IS NULL) OR
        (shipping_type = 'external' AND carrier_id IS NOT NULL AND delivery_staff_id IS NULL)
    ),
    CONSTRAINT chk_po_shipping_fee CHECK (shipping_fee >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `pur_purchase_invoices` *(cập nhật — thêm thông tin vận chuyển và cách hạch toán)*

```sql
CREATE TABLE pur_purchase_invoices (
    id                     CHAR(36)      NOT NULL,
    document_number        VARCHAR(50)   NOT NULL,
    document_date          DATE          NOT NULL,
    supplier_id            CHAR(36)      NOT NULL,
    purchase_order_id      CHAR(36)      NULL COMMENT 'FK → pur_purchase_orders.id',
    supplier_invoice_number VARCHAR(100) NULL,
    payment_method         ENUM('cash','bank','credit') NOT NULL DEFAULT 'credit',
    bank_account_id        CHAR(36)      NULL,
    payment_terms_id       CHAR(36)      NULL,
    -- === Thông tin vận chuyển (MỚI) ===
    shipping_type          ENUM('none','internal','external') NOT NULL DEFAULT 'none'
                           COMMENT 'Kế thừa từ PO; có thể cập nhật',
    shipping_fee           DECIMAL(18,4) NOT NULL DEFAULT 0
                           COMMENT 'Phí VC thực tế (có thể khác PO)',
    shipping_cost_method   ENUM('into_stock','expense') NOT NULL DEFAULT 'into_stock'
                           COMMENT 'into_stock=Cộng vào giá nhập kho; expense=Hạch toán chi phí riêng',
    shipping_payment_method ENUM('cash','bank','credit') NULL
                           COMMENT 'Phương thức TT phí VC (khi expense và trả riêng)',
    delivery_staff_id      CHAR(36)      NULL COMMENT 'FK → usr_users.id (khi internal)',
    carrier_id             CHAR(36)      NULL COMMENT 'FK → shp_carriers.id (khi external)',
    -- ===
    subtotal               DECIMAL(18,4) NOT NULL DEFAULT 0,
    tax_amount             DECIMAL(18,4) NOT NULL DEFAULT 0,
    total_amount           DECIMAL(18,4) NOT NULL DEFAULT 0,
    status                 TINYINT       NOT NULL DEFAULT 1
                           COMMENT '1=Nháp, 2=Đã ghi sổ, 3=Hủy',
    payment_status         TINYINT       NOT NULL DEFAULT 1
                           COMMENT '1=Chưa TT, 2=TT một phần, 3=Đã TT đủ',
    is_posted              TINYINT(1)    NOT NULL DEFAULT 0,
    branch_id              CHAR(36)      NOT NULL,
    created_by             CHAR(36)      NOT NULL,
    created_at             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by             CHAR(36)      NULL,
    updated_at             DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_doc_branch (document_number, branch_id),
    INDEX idx_supplier      (supplier_id),
    INDEX idx_status        (status),
    INDEX idx_shipping_type (shipping_type),
    INDEX idx_delivery_staff(delivery_staff_id),
    CONSTRAINT fk_pi_supplier FOREIGN KEY (supplier_id) REFERENCES sys_profiles(id),
    CONSTRAINT fk_pi_branch   FOREIGN KEY (branch_id)   REFERENCES sys_branches(id),
    CONSTRAINT chk_pi_shipping_fee CHECK (shipping_fee >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## III. MIGRATION TỪ V1.1.2

```sql
-- 1. Thêm cột vào pur_purchase_orders
ALTER TABLE pur_purchase_orders
  ADD COLUMN shipping_type      ENUM('none','internal','external') NOT NULL DEFAULT 'none'
      COMMENT 'none=Không VC; internal=NV nội bộ; external=Đơn vị ngoài'
      AFTER expected_delivery_date,
  ADD COLUMN shipping_fee       DECIMAL(18,4) NOT NULL DEFAULT 0
      AFTER shipping_type,
  ADD COLUMN delivery_staff_id  CHAR(36) NULL
      COMMENT 'FK → usr_users.id (khi shipping_type=internal)'
      AFTER shipping_fee,
  ADD COLUMN carrier_id         CHAR(36) NULL
      COMMENT 'FK → shp_carriers.id (khi shipping_type=external)'
      AFTER delivery_staff_id,
  ADD INDEX idx_shipping_type  (shipping_type),
  ADD INDEX idx_delivery_staff (delivery_staff_id);

-- 2. Thêm cột vào pur_purchase_invoices
ALTER TABLE pur_purchase_invoices
  ADD COLUMN shipping_type         ENUM('none','internal','external') NOT NULL DEFAULT 'none'
      AFTER payment_terms_id,
  ADD COLUMN shipping_fee          DECIMAL(18,4) NOT NULL DEFAULT 0
      AFTER shipping_type,
  ADD COLUMN shipping_cost_method  ENUM('into_stock','expense') NOT NULL DEFAULT 'into_stock'
      AFTER shipping_fee,
  ADD COLUMN shipping_payment_method ENUM('cash','bank','credit') NULL
      AFTER shipping_cost_method,
  ADD COLUMN delivery_staff_id     CHAR(36) NULL
      AFTER shipping_payment_method,
  ADD COLUMN carrier_id            CHAR(36) NULL
      AFTER delivery_staff_id,
  ADD INDEX idx_shipping_type  (shipping_type),
  ADD INDEX idx_delivery_staff (delivery_staff_id);

-- 3. Migrate data: hóa đơn cũ không có vận chuyển
UPDATE pur_purchase_orders   SET shipping_type='none' WHERE shipping_type IS NULL;
UPDATE pur_purchase_invoices SET shipping_type='none', shipping_cost_method='into_stock'
WHERE shipping_type IS NULL;
```

---

## IV. QUERY MẪU

### Theo dõi nhân viên giao vận nội bộ mua hàng (liên kết PRL)

```sql
-- Số chuyến giao vận trong tháng (nguồn để PRL tính phụ cấp)
SELECT
  u.full_name          AS delivery_staff_name,
  COUNT(pi.id)         AS delivery_trips,
  SUM(pi.total_amount) AS total_goods_value,
  SUM(pi.shipping_fee) AS total_shipping_fee,
  YEAR(pi.document_date)  AS year,
  MONTH(pi.document_date) AS month
FROM pur_purchase_invoices pi
JOIN usr_users u ON u.id = pi.delivery_staff_id
WHERE pi.shipping_type = 'internal'
  AND pi.is_posted = 1
  AND pi.branch_id = :branch_id
  AND YEAR(pi.document_date)  = :year
  AND MONTH(pi.document_date) = :month
GROUP BY pi.delivery_staff_id, u.full_name, YEAR(pi.document_date), MONTH(pi.document_date)
ORDER BY delivery_trips DESC;
```
