# MODULE AUD — ĐẶC TẢ CHỨC NĂNG (Nhật ký kiểm toán)
**Phiên bản:** v1.1 | **Ngày:** 20/04/2026

---

## I. TỔNG QUAN

Module AUD ghi nhận mọi thay đổi dữ liệu quan trọng trong hệ thống theo mô hình **Staged Audit Pattern**: module ghi vào hàng đợi tạm trong cùng transaction nghiệp vụ, scheduler xử lý bất đồng bộ vào `aud_logs` chính thức. Điều này đảm bảo audit không làm thất bại giao dịch nghiệp vụ.

---

## II. DANH SÁCH CHỨC NĂNG

### 2.1 Ghi nhật ký

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| AUD-LOG-01 | Ghi audit tự động | Module ghi `aud_module_queue` trong TX |
| AUD-LOG-02 | Xử lý hàng đợi | Scheduler 5 phút → `aud_logs` |
| AUD-LOG-03 | Retry thất bại | Exponential backoff: 1, 2, 4, 8, 16 phút |

### 2.2 Tra cứu nhật ký

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| AUD-QRY-01 | Tìm kiếm nhật ký | Theo user / module / action / khoảng thời gian |
| AUD-QRY-02 | Xem chi tiết thay đổi | `aud_field_changes` — giá trị trước/sau |
| AUD-QRY-03 | Lịch sử đối tượng | Toàn bộ thay đổi của 1 bản ghi |
| AUD-QRY-04 | Xuất nhật ký | Export CSV/Excel |

### 2.3 Quản lý scheduler

| Mã | Chức năng | Mô tả |
|----|-----------|-------|
| AUD-SCH-01 | Xem lịch sử chạy | `aud_scheduler_runs` |
| AUD-SCH-02 | Xem hàng đợi | Các bản ghi pending/failed trong queue |
| AUD-SCH-03 | Xóa nhật ký cũ | Purge `aud_logs` sau N năm |

---

## III. QUY TẮC NGHIỆP VỤ

### 3.1 Staged Audit Pattern

```
Giai đoạn 1 — Trong business transaction:
  INSERT aud_module_queue {
    module_name, action, entity_type, entity_id,
    user_id, branch_id, payload (JSON),
    status = 'pending'
  }
  ← Không thể fail business TX

Giai đoạn 2 — Scheduler (mỗi 5 phút):
  SELECT * FROM aud_module_queue
  WHERE status = 'pending'
    AND (next_retry_at IS NULL OR next_retry_at <= NOW())
  LIMIT 200
  FOR UPDATE SKIP LOCKED

  → INSERT aud_logs + aud_field_changes
  → UPDATE aud_module_queue SET status='sent', sent_at=NOW()

Khi thất bại:
  retry_count += 1
  next_retry_at = NOW() + POW(2, retry_count) * 60 seconds
  Nếu retry_count > 5 → status = 'failed', cảnh báo admin
```

### 3.2 Các action được ghi audit

| Action | Mô tả |
|--------|-------|
| CREATE | Tạo bản ghi mới |
| UPDATE | Cập nhật bản ghi |
| DELETE | Xóa/vô hiệu hóa |
| APPROVE | Phê duyệt / ghi sổ |
| CANCEL | Hủy bỏ |
| LOGIN | Đăng nhập hệ thống |
| EXPORT | Xuất dữ liệu |

### 3.3 Bảo toàn nhật ký

- `aud_logs` là **append-only** — không có UPDATE, DELETE
- Chỉ tài khoản có quyền `aud.log.purge` mới được xóa nhật ký cũ
- Lưu tối thiểu 5 năm theo quy định kế toán Việt Nam

### 3.4 Thông tin ghi lại

```json
{
  "entity_type": "sal_sales_invoices",
  "entity_id": "uuid...",
  "action": "APPROVE",
  "user_id": "uuid...",
  "ip_address": "192.168.1.100",
  "user_agent": "Mozilla/5.0...",
  "changes": [
    {"field": "status", "old": "2", "new": "3"},
    {"field": "is_posted", "old": "0", "new": "1"}
  ]
}
```

---

## IV. PHÂN QUYỀN MODULE AUD

| Action | Permission code |
|--------|----------------|
| Xem nhật ký | `aud.log.view` |
| Xuất nhật ký | `aud.log.export` |
| Xóa nhật ký cũ | `aud.log.purge` |
| Xem trạng thái scheduler | `aud.scheduler.view` |
