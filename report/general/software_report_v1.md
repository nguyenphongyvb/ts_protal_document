# BÁO CÁO MÔ TẢ PHẦN MỀM QUẢN LÝ DOANH NGHIỆP
**Tên hệ thống:** TS Portal  
**Cơ sở dữ liệu tham khảo:** MISA - Thiết Bị 2023  
**Ngày lập:** 17/04/2026  
**Người lập:** Hệ thống

---

## I. TỔNG QUAN HỆ THỐNG

Phần mềm quản lý doanh nghiệp tích hợp nhiều nghiệp vụ: kế toán, kho hàng, bán hàng, mua hàng, quỹ tiền mặt/ngân hàng, nhân sự, và quản trị hệ thống. Hệ thống xây dựng theo kiến trúc đa chi nhánh (multi-branch), hỗ trợ phân quyền người dùng chi tiết, và ghi nhật ký toàn diện các thao tác.

---

## II. CÁC MODULE CHỨC NĂNG

### 1. MODULE KẾ TOÁN (Accounting)

**Mô tả:**  
Quản lý hệ thống tài khoản kế toán theo chuẩn Việt Nam, ghi nhận các bút toán nợ/có từ tất cả nghiệp vụ phát sinh trong hệ thống.

**Chức năng chính:**
- Hệ thống tài khoản (Chart of Accounts): mã, tên, loại tài khoản
- Sổ cái (General Ledger): tổng hợp phát sinh theo tài khoản, đối tượng, kỳ kế toán
- Bút toán tự động: mỗi nghiệp vụ (bán hàng, mua hàng, thu/chi...) tự động sinh bút toán nợ/có
- Khai báo số dư đầu kỳ
- Báo cáo tài chính: bảng cân đối kế toán, kết quả kinh doanh, lưu chuyển tiền tệ

**Bảng dữ liệu chính:**
| Bảng | Mô tả |
|------|-------|
| Account | Danh mục tài khoản kế toán |
| AccountObject | Đối tượng kế toán (khách hàng, nhà cung cấp) |
| GLVoucher / GLVoucherDetail | Chứng từ kế toán & chi tiết |
| GeneralLedger | Sổ cái tổng hợp |
| TaxLedger | Sổ thuế |
| OpeningAccountEntry | Số dư đầu kỳ |

**Mapping nghiệp vụ - tài khoản:**

| Nghiệp vụ | Tài khoản Nợ | Tài khoản Có |
|-----------|-------------|-------------|
| Bán hàng thu tiền | 111/112 | 511 |
| Bán hàng công nợ | 131 | 511 |
| Xuất kho bán hàng | 632 | 156 |
| Mua hàng trả tiền | 156 | 111/112 |
| Mua hàng công nợ | 156 | 331 |
| Thu tiền từ KH | 111/112 | 131 |
| Trả tiền NCC | 331 | 111/112 |
| Trả lương | 334 | 111/112 |

---

### 2. MODULE KHO (Inventory/Warehouse)

**Mô tả:**  
Quản lý danh mục hàng hóa, theo dõi tồn kho theo chi nhánh/kho, nhập/xuất kho, và tính giá vốn.

**Chức năng chính:**
- **Danh mục sản phẩm:** mã hàng, tên hàng, nhóm hàng, đơn vị tính
- **Sản phẩm theo thuộc tính:** màu sắc, kích cỡ, phiên bản (variants)
- **Đơn vị tính & quy đổi:** cái, hộp, thùng với tỷ lệ quy đổi
- **Quản lý kho:** nhiều kho, nhiều chi nhánh
- **Tồn kho:** theo dõi tồn theo từng kho/chi nhánh
- **Bảng giá:** sổ giá, nhiều mức giá bán
- **Giá vốn:** tính theo phương pháp bình quân gia quyền hoặc FIFO
- **Nhập kho:** phiếu nhập kho, nhập từ mua hàng, nhập sản xuất
- **Xuất kho:** phiếu xuất kho, xuất bán, xuất hủy
- **Kiểm kê:** lập biên bản kiểm kê, điều chỉnh tồn kho
- **Chuyển kho:** phiếu chuyển kho nội bộ giữa các kho/chi nhánh
- **Serial number:** theo dõi theo số serial/lô

**Bảng dữ liệu chính:**
| Bảng | Mô tả |
|------|-------|
| InventoryItem | Danh mục hàng hóa |
| InventoryItemCategory | Nhóm hàng |
| InventoryItemUnitConvert | Quy đổi đơn vị |
| Unit | Đơn vị tính |
| Stock | Kho hàng |
| INInward / INInwardDetail | Phiếu nhập kho |
| INOutward / INOutwardDetail | Phiếu xuất kho |
| INTransfer / INTransferDetail | Phiếu chuyển kho |
| INInventoryBook | Sổ kiểm kê |
| InventoryItemPriceFIFO | Giá vốn FIFO |
| INSerialNumber | Quản lý serial |
| OpeningInventoryEntry | Tồn kho đầu kỳ |

---

### 3. MODULE BÁN HÀNG (Sales)

**Mô tả:**  
Quản lý toàn bộ quy trình bán hàng: từ báo giá, đặt hàng, xuất hóa đơn, thu tiền đến xử lý trả hàng và theo dõi công nợ khách hàng.

**Chức năng chính:**
- **Báo giá:** lập báo giá gửi khách hàng, theo dõi trạng thái
- **Đặt hàng (Sales Order):** tiếp nhận đơn hàng từ khách
- **Bán hàng / Hóa đơn:** xuất hóa đơn GTGT, hóa đơn bán lẻ
- **Hóa đơn điện tử:** tích hợp ký số, gửi CQT
- **Chiết khấu:** chiết khấu theo dòng, theo hóa đơn
- **Thanh toán:** theo dõi thanh toán từng hóa đơn (tiền mặt, chuyển khoản)
- **Trả hàng bán:** phiếu trả hàng, hoàn tiền hoặc đổi hàng
- **Công nợ khách hàng:** sổ công nợ, tuổi nợ, hạn mức tín dụng

**Bảng dữ liệu chính:**
| Bảng | Mô tả |
|------|-------|
| SAInvoice / SAInvoiceDetail | Hóa đơn bán hàng |
| SAOrder / SAOrderDetail | Đơn đặt hàng |
| SAQuote / SAQuoteDetail | Báo giá |
| SAReturn / SAReturnDetail | Phiếu trả hàng bán |
| SADiscount | Chiết khấu bán hàng |
| SaleLedger | Sổ bán hàng |
| EInvoiceSummary | Tổng hợp hóa đơn điện tử |

---

### 4. MODULE MUA HÀNG (Purchase)

**Mô tả:**  
Quản lý quy trình mua hàng: từ lập đơn đặt hàng, tiếp nhận hàng hóa, ghi nhận hóa đơn mua vào, thanh toán nhà cung cấp đến xử lý trả hàng.

**Chức năng chính:**
- **Đơn đặt hàng mua (PO):** lập và theo dõi đơn hàng với NCC
- **Hợp đồng mua hàng:** quản lý hợp đồng với nhà cung cấp
- **Mua hàng / Nhập hàng:** ghi nhận hóa đơn đầu vào, nhập kho đồng thời
- **Chiết khấu mua hàng:** chiết khấu theo dòng hoặc cuối kỳ
- **Thanh toán NCC:** lịch sử thanh toán, đối chiếu công nợ
- **Trả hàng mua:** phiếu trả hàng nhà cung cấp
- **Công nợ nhà cung cấp:** sổ công nợ, tuổi nợ, đối chiếu sao kê

**Bảng dữ liệu chính:**
| Bảng | Mô tả |
|------|-------|
| PUInvoice / PUInvoiceDetail | Hóa đơn mua hàng |
| PUOrder / PUOrderDetail | Đơn đặt hàng mua |
| PUContract | Hợp đồng mua hàng |
| PUReturn / PUReturnDetail | Phiếu trả hàng mua |
| PUDiscount | Chiết khấu mua hàng |
| PurchaseLedger | Sổ mua hàng |
| PULastedUnitPrice | Giá mua gần nhất |

---

### 5. MODULE QUỸ (Fund Management)

**Mô tả:**  
Quản lý thu chi tiền mặt và ngân hàng, đối chiếu sao kê, quản lý nhiều tài khoản ngân hàng.

**Chức năng chính:**
- **Loại quỹ:** tiền mặt (cash), tài khoản ngân hàng
- **Thu quỹ (Receipt):** phiếu thu tiền mặt/ngân hàng
- **Chi quỹ (Payment):** phiếu chi tiền mặt/ngân hàng
- **Chuyển khoản nội bộ:** giữa các quỹ/tài khoản
- **Đối chiếu ngân hàng:** so sánh sao kê ngân hàng với sổ sách
- **E-banking:** tích hợp internet banking
- **Dự báo dòng tiền:** kế hoạch thu chi theo kỳ
- **Vay/cho vay:** quản lý hợp đồng vay, lịch trả nợ

**Bảng dữ liệu chính:**
| Bảng | Mô tả |
|------|-------|
| CAReceipt | Phiếu thu |
| CAPayment | Phiếu chi |
| CACashbook | Sổ tiền mặt |
| BADeposit | Nộp tiền ngân hàng |
| BAWithDraw | Rút tiền ngân hàng |
| BAInternalTransfer | Chuyển khoản nội bộ |
| BAReconcile | Đối chiếu ngân hàng |
| BankAccount | Tài khoản ngân hàng |
| LOANAgreement | Hợp đồng vay |
| MonetaryFlowForeCast | Dự báo dòng tiền |

---

### 6. MODULE NGƯỜI DÙNG & PHÂN QUYỀN (User Management)

**Mô tả:**  
Quản lý tài khoản người dùng, phân quyền theo vai trò, kiểm soát truy cập theo module và chi nhánh.

**Chức năng chính:**
- **Hồ sơ người dùng:** tên đăng nhập, mật khẩu, thông tin cá nhân
- **Vai trò (Role):** nhóm quyền, áp dụng cho nhiều người dùng
- **Quyền (Permission):** phân quyền chi tiết theo chức năng và thao tác (xem, thêm, sửa, xóa, duyệt)
- **Phân quyền chi nhánh:** người dùng chỉ thấy dữ liệu chi nhánh được phép
- **Mobile user:** tài khoản riêng cho ứng dụng di động
- **Session management:** quản lý phiên đăng nhập

**Bảng dữ liệu chính:**
| Bảng | Mô tả |
|------|-------|
| MSC_User | Tài khoản người dùng |
| MSC_Role | Vai trò |
| MSC_Permission | Danh sách quyền |
| MSC_UserJoinRole | Gán người dùng vào vai trò |
| MSC_RolePermissionMaping | Gán quyền cho vai trò |
| MSC_User_Mobile | Người dùng mobile |

---

### 7. MODULE AUDIT LOG

**Mô tả:**  
Ghi lại toàn bộ thao tác trên hệ thống: ai làm gì, khi nào, trên dữ liệu nào.

**Chức năng chính:**
- Ghi nhận tất cả CRUD operations
- Lưu thông tin: user, thời gian, module, hành động, dữ liệu trước/sau
- Lịch sử chứng từ: ai tạo, ai sửa, ai duyệt, ai hủy
- Audit riêng cho từng module quan trọng

**Bảng dữ liệu chính:**
| Bảng | Mô tả |
|------|-------|
| MSC_AudittingLog | Nhật ký hệ thống |
| MSC_AudittingLogDetail | Chi tiết nhật ký |
| HistoryVoucher | Lịch sử chứng từ |
| INAudit | Audit kho |
| FAAudit | Audit tài sản cố định |
| CAAudit | Audit quỹ |

---

## III. CÁC MODULE BỔ SUNG (Đề xuất hoặc đã có)

### 8. Tài sản cố định (Fixed Assets)
- Quản lý TSCĐ: mua, khấu hao, điều chuyển, thanh lý
- Bảng: FixedAsset, FADepreciation, FADecrement, FATransfer

### 9. Thuế (Tax)
- Khai báo thuế GTGT, thuế TNDN, thuế TNCN
- Tích hợp hóa đơn điện tử, kết nối CQT
- Bảng: TADeclaration, TaxLedger, IPRegister, EInvoiceStatus

### 10. Hợp đồng (Contract Management)
- Quản lý hợp đồng mua/bán, theo dõi tiến độ thanh toán
- Bảng: Contract, ContractDetailExpense, ContractDetailRevenue

### 11. Nhân sự & Tiền lương (Payroll)
- Bảng công, tính lương, phụ cấp, thuế TNCN
- Bảng: PASalarySheet, PATimeSheet, EmployeeRelationship

### 12. Sản xuất (Production)
- Lệnh sản xuất, nguyên vật liệu, thành phẩm
- Bảng: INProductionOrder, INAssemblyDisassembly

---

## IV. KIẾN TRÚC DỮ LIỆU

### Đặc điểm kỹ thuật:
- **RDBMS:** Microsoft SQL Server
- **Primary Key:** UniqueIdentifier (GUID) cho hầu hết bảng chính
- **Multi-branch:** Hầu hết bảng có cột BranchID để phân chia dữ liệu chi nhánh
- **Soft delete:** Sử dụng cột Inactive/Status thay vì xóa vật lý
- **Audit columns:** CreatedBy, CreatedDate, ModifiedBy, ModifiedDate trên mọi bảng
- **Custom types:** Sử dụng User-Defined Table Types cho stored procedures
- **XML support:** Có XMLSchema cho custom fields mở rộng

### Quy mô:
- Hơn **400 bảng** dữ liệu chính
- Hơn **4,800 stored procedures và views**
- Hỗ trợ đa chi nhánh, đa người dùng đồng thời

---

## V. ĐIỂM MẠNH VÀ GÓP Ý HOÀN THIỆN

### Điểm mạnh hiện tại:
- Cấu trúc dữ liệu chuẩn, đầy đủ nghiệp vụ kế toán Việt Nam
- Phân quyền linh hoạt theo vai trò và chi nhánh
- Tích hợp hóa đơn điện tử và E-banking
- Có audit log đa cấp

### Góp ý để chuyên nghiệp hơn:

**1. Workflow & Phê duyệt (Approval Workflow)**
- Thêm bảng `ApprovalWorkflow`, `ApprovalStep`, `ApprovalHistory`
- Hỗ trợ duyệt nhiều cấp, duyệt song song, cài đặt SLA
- Hiện tại chỉ dùng cột Status (int) đơn giản

**2. Audit chi tiết theo trường (Field-level Audit)**
- Thêm bảng `EntityFieldChangelog`: lưu giá trị cũ/mới từng trường
- Người dùng biết chính xác ai đã thay đổi trường nào
- Hiện tại audit chỉ ở mức chứng từ

**3. Thông báo & Cảnh báo (Notification & Alert)**
- Thêm `NotificationTemplate`, `NotificationQueue`, `AlertDefinition`
- Tự động thông báo khi: tồn kho dưới mức tối thiểu, công nợ quá hạn, đơn hàng chờ duyệt
- Hỗ trợ kênh: email, SMS, in-app, webhook

**4. Quản lý tài liệu (Document Management)**
- Bổ sung `DocumentVersion` (phiên bản tài liệu)
- Gắn tài liệu vào workflow phê duyệt
- Hiện tại chỉ có FileAttachment đơn giản

**5. API & Tích hợp (Integration Layer)**
- Thêm `APIClientApplication`, `APICallLog`, `WebhookSubscription`
- Hỗ trợ real-time events qua webhook khi có phát sinh nghiệp vụ
- Phục vụ tích hợp bên thứ ba (sàn TMĐT, CRM, WMS...)

**6. Dashboard & BI**
- Tạo các bảng tổng hợp (materialized/aggregate): `DailySalesSummary`, `MonthlyInventorySummary`
- Tách hẳn read model (CQRS) để báo cáo nhanh, không ảnh hưởng giao dịch
- Thêm biểu đồ trực quan: doanh thu, tồn kho, dòng tiền theo kỳ

**7. Quản lý đa công ty (Multi-company)**
- Mở rộng từ đa chi nhánh lên đa công ty (holding/subsidiary)
- Báo cáo hợp nhất theo tập đoàn
- Loại trừ giao dịch nội bộ (inter-company elimination)

**8. Định mức & Ngân sách (Budget Control)**
- Thêm `BudgetPlan`, `BudgetActual`, `BudgetVariance`
- Cảnh báo khi chi vượt ngân sách phê duyệt
- So sánh thực tế vs kế hoạch theo kỳ và trung tâm chi phí

**9. Chăm sóc khách hàng (CRM cơ bản)**
- Thêm `CustomerInteraction`, `CustomerTicket`, `CustomerSegment`
- Lịch sử giao dịch, ghi chú, nhắc nhở chăm sóc khách hàng
- Phân loại khách hàng theo giá trị, tần suất mua

**10. Hiệu suất & Bảo mật**
- Thêm index cho các cột tra cứu thường dùng (RefDate, AccountObjectID, Status)
- Áp dụng Row-Level Security (RLS) thay vì lọc trong stored procedure
- Mã hóa dữ liệu nhạy cảm (mật khẩu, thông tin thuế, số tài khoản ngân hàng)
- Đặt connection pooling và query timeout hợp lý

---

## VI. LỘ TRÌNH PHÁT TRIỂN ĐỀ XUẤT

| Ưu tiên | Module | Mô tả |
|---------|--------|-------|
| P0 | Kế toán + Kho + Bán hàng + Mua hàng + Quỹ | Core business - hoàn thiện và ổn định |
| P1 | Workflow phê duyệt | Cần cho doanh nghiệp từ 10 người trở lên |
| P1 | Thông báo tự động | Tăng trải nghiệm người dùng, giảm thao tác thủ công |
| P2 | Field-level audit | Tuân thủ quy định, truy xuất nguồn gốc |
| P2 | Dashboard BI | Ra quyết định dựa trên dữ liệu |
| P3 | API/Webhook | Tích hợp hệ sinh thái bên ngoài |
| P3 | CRM cơ bản | Chăm sóc khách hàng chủ động |
| P4 | Multi-company | Khi mở rộng thành tập đoàn |

---

*Báo cáo được tổng hợp dựa trên phân tích cấu trúc cơ sở dữ liệu misats.sql và yêu cầu nghiệp vụ trong description.txt.*
