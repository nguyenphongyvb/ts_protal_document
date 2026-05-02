# THIẾT KẾ SOURCE CODE — TS PORTAL
**Phiên bản:** v1.1.5 | **Ngày:** 01/05/2026
**Chuẩn kế toán:** TT200/2014 | **Phiên bản nghiệp vụ:** v1.1.5

---

## MỤC LỤC BÁO CÁO

| # | File | Nội dung |
|---|------|---------|
| 1 | [01_backend_source_design.md](01_backend_source_design.md) | Thiết kế source code Backend (NestJS) |
| 2 | [02_frontend_source_design.md](02_frontend_source_design.md) | Thiết kế source code Frontend (React) |
| 3 | [03_interfaces_design.md](03_interfaces_design.md) | Interfaces quan trọng (Backend + Frontend + Shared) |

---

## TÓM TẮT TỔNG QUAN

### Stack công nghệ

| Khối | Stack |
|------|-------|
| **Backend** | Node.js 22 + NestJS + TypeScript + PostgreSQL 16 + TypeORM + BullMQ + Redis |
| **Frontend** | React 18 + TypeScript + Vite 5 + Ant Design 5 + Zustand + TanStack Query v5 + React Hook Form + Zod |

### Cấu trúc hệ thống

- **13 module nghiệp vụ:** SYS, USR, ACC, INV, SAL, PUR, FND, PRL, SHP, AUD, BUS, NTF, API
- **~115 bảng dữ liệu** (PostgreSQL 16)
- **~260 chức năng** tổng hợp
- **~75 trang** giao diện frontend

### Điểm nổi bật thiết kế (v1.1.5)

| Tính năng | Module | Mô tả |
|-----------|--------|-------|
| Phân loại bán hàng | SAL | `sale_type`: product (TK 5111) / service (TK 5113) |
| Kỹ thuật viên dịch vụ | SAL + PRL | `sal_invoice_technical_staff`: KTV main/support + hoa hồng |
| Phí VC mua hàng | PUR + ACC | 2 phương án: vào kho (Dr 156) hoặc vào CP (Dr 6411) |
| Giao vận nội bộ | SHP + PRL | `carrier_type=internal`: NV giao hàng + đếm chuyến |
| COD nội bộ | SHP + FND + ACC | NV nộp tiền COD → phiếu thu → Dr 111 / Cr 131 |
| Phụ cấp giao vận | PRL | `delivery_order_count × allowance_per_order` |
| Hoa hồng KTV | PRL + SAL | `revenue_share × commission_rate` (main/support) |
| PUR-AGG flat list *(v1.1.5)* | PUR | Danh sách phẳng từng dòng request line còn pending; tick chọn → form lập PO đầy đủ |
| Giao vận mua hàng nội bộ *(v1.1.5)* | PUR + PRL | `PURCHASE_INTERNAL_DELIVERY`: NV nội bộ lấy hàng NCC → PRL ghi nhận phụ cấp |
| delivery_staff_id → sys_profiles *(v1.1.5)* | PUR + SHP | Đồng nhất NV giao vận qua `sys_profiles.id` (type_code=EMPLOYEE) |
| BUS stale lock cleanup *(v1.1.5)* | BUS | Scheduler 5 phút reset event bị kẹt >10 phút; `worker_id` + `processing_started_at` |
| Ảnh sản phẩm *(v1.1.5)* | INV | `inv_product_images`: nhiều ảnh per sản phẩm, lưu qua `sys_file_storage_config` |
| BHXH & TNCN cấu hình được *(v1.1.5)* | PRL | `prl_si_configs` + `prl_tax_brackets`: tỷ lệ và biểu thuế do quản trị viên cập nhật |

### Nguyên tắc kiến trúc cốt lõi

1. **Module-first:** Mỗi module độc lập (Controller → Service → Repository)
2. **Interface-driven:** Giao tiếp qua interface, không gọi trực tiếp internals
3. **Event-driven:** Cross-module async qua BullMQ (`bus_event_queue`)
4. **Staged Audit:** Ghi `aud_module_queue` trong TX → scheduler async → `aud_logs`
5. **Profile-centric:** KH/NCC/NV đều là `sys_profiles` + `sys_profile_types`
6. **Permission-first:** 3 cấp Module→Feature→Action, effective = (union) \ deny
7. **Soft-delete:** `is_active + deleted_at` — hỗ trợ delta sync
8. **CHECK CONSTRAINTS:** Ràng buộc nghiệp vụ tại tầng DB (carrier_type, sale_type, ...)

---

## SƠ ĐỒ GIAO TIẾP MODULE

```
┌──────────────────────────────────────────────────────────────────┐
│                     BUSINESS MODULES                              │
│                                                                   │
│  SAL ──[SALE_SERVICE_CREDIT]──────────────────────► ACC (5113)   │
│  SAL ──[IInventoryService]──────────────────────► INV            │
│  SAL ─────────────────────────────────────────────► SHP (đơn VC) │
│                                                                   │
│  PUR ──[PURCHASE_SHIPPING_*]──────────────────────► ACC          │
│  PUR ──[PURCHASE_INVOICE_POSTED]──────────────────► INV + ACC    │
│  PUR ──[PURCHASE_INTERNAL_DELIVERY]───────────────► PRL (giao vận NV) │
│  PUR ──[PURCHASE_REQUEST_LINE_IN_PROGRESS/REVERTED]► NTF         │
│  SAL ──[SALE_RETURN_POSTED]───────────────────────► INV + ACC    │
│                                                                   │
│  SHP ──[SHIPMENT_DELIVERED_INTERNAL]──────────────► PRL (count)  │
│  SHP ──[COD_RECEIVED_INTERNAL]────────────────────► ACC (Dr111)  │
│  SHP ──[IFundService]─────────────────────────────► FND (phiếu thu COD) │
│                                                                   │
│  PRL ──[ISalService]──────────────────────────────► SAL (DT DV)  │
│  PRL ──[IShipOrderService]────────────────────────► SHP (count)  │
│  PRL ──[PAYROLL_DELIVERY_ALLOW]───────────────────► ACC (6422)   │
│  PRL ──[PAYROLL_SERVICE_COMM]─────────────────────► ACC (641)    │
│                                                                   │
│  FND ──[CASH_RECEIVED/SUPPLIER_PAID]──────────────► ACC          │
│                                                                   │
│  ALL ──[IBusService.emit()]───────────────────────► BUS          │
│  ALL ──[IAuditService.enqueue()]──────────────────► AUD          │
│  BUS ──[events]───────────────────────────────────► NTF (notify) │
└──────────────────────────────────────────────────────────────────┘
```
