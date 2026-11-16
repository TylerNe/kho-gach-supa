# Đặc tả dự án: Web quản lý kho và bán gạch men

> Tài liệu yêu cầu dành cho Codex để xây dựng ứng dụng Laravel + MySQL.  
> Ngôn ngữ giao diện: Tiếng Việt. Tiền tệ: VNĐ. Thị trường: Việt Nam.  
> Người dùng ban đầu: một tài khoản quản trị. Triển khai mục tiêu: online trên internet.

## 1. Mục tiêu

Xây dựng web app quản lý cửa hàng gạch men, bao gồm danh mục sản phẩm, quy cách thùng/viên/m², nhập xuất tồn, bán hàng, khách hàng, nhà cung cấp, công nợ, thu chi, báo cáo doanh thu/lợi nhuận, in phiếu và tích hợp nhà cung cấp hóa đơn điện tử hợp pháp tại Việt Nam.

Ứng dụng cần có giao diện responsive, dễ dùng trên máy tính và điện thoại. Đây là ứng dụng quản lý nội bộ; không cần cổng mua hàng công khai trong MVP.

## 2. Công nghệ và nguyên tắc kỹ thuật

- Laravel phiên bản ổn định tương thích với PHP được môi trường hỗ trợ.
- PHP 8.2+ (xác nhận yêu cầu phiên bản theo Laravel được chọn).
- MySQL 8+.
- Laravel Blade + Tailwind CSS; ưu tiên ít phụ thuộc JavaScript.
- Xác thực bằng Laravel Breeze hoặc giải pháp Laravel tương đương.
- Dùng migration, model, controller/service, Form Request validation, policy/middleware, seeder và automated tests.
- Dùng `DB::transaction()` cho nghiệp vụ thay đổi tồn kho, đơn hàng và thanh toán.
- Dùng `lockForUpdate()` khi kiểm tra tồn và xuất kho để hạn chế bán vượt tồn do giao dịch đồng thời.
- Tất cả thời gian nghiệp vụ hiển thị theo `Asia/Ho_Chi_Minh`.
- Định dạng số tiền theo `vi-VN`, hậu tố `₫`; lưu tiền bằng `DECIMAL`, không dùng float để lưu tiền.
- Không lưu secrets trong source code; dùng `.env` hoặc secret manager.
- Không phát hành hóa đơn điện tử thật khi chưa cấu hình nhà cung cấp, tài khoản doanh nghiệp và kiểm thử sandbox.

## 3. Phạm vi chức năng

### 3.1 Đăng nhập và cài đặt
- Đăng nhập/đăng xuất quản trị.
- Không mở đăng ký công khai trong production.
- Đổi mật khẩu.
- Thông tin cửa hàng: tên, địa chỉ, điện thoại, mã số thuế, logo.
- Cấu hình định dạng tiền, ngưỡng cảnh báo tồn.
- Ghi nhật ký các thao tác quan trọng.

### 3.2 Dashboard
Hiển thị:
- Doanh thu hôm nay, tháng này.
- Giá vốn hàng bán và lợi nhuận gộp.
- Chi phí và lợi nhuận sau chi phí (chỉ tính từ dữ liệu chi phí được ghi nhận).
- Tổng giá trị tồn kho theo phương pháp tính giá vốn đã cấu hình.
- Tổng công nợ phải thu và phải trả.
- Số mã hàng tồn thấp.
- Đơn bán gần đây.
- Biểu đồ doanh thu theo ngày/tháng.
- Bộ lọc khoảng thời gian.

### 3.3 Danh mục sản phẩm gạch
Thông tin sản phẩm:
- Mã SKU duy nhất.
- Tên gạch.
- Danh mục/nhóm hàng.
- Thương hiệu.
- Kích thước, ví dụ 30x60, 60x60, 80x80, 60x120 cm.
- Chất liệu/loại gạch.
- Bề mặt: bóng, mờ, nhám hoặc giá trị tùy chỉnh.
- Màu sắc, mã lô, mã sắc độ (shade) và mã calibre nếu có.
- Hình ảnh tùy chọn.
- Số viên mỗi thùng.
- Diện tích m² mỗi thùng.
- Giá vốn tham chiếu.
- Giá bán lẻ, giá bán sỉ.
- Tồn tối thiểu.
- Trạng thái đang kinh doanh/ngừng kinh doanh.
- Tìm kiếm theo SKU, tên, thương hiệu, kích thước, màu, lô.
- Phân trang, lọc và sắp xếp.
- Nhập/xuất danh mục qua CSV/XLSX ở giai đoạn phù hợp.
- Không xóa cứng sản phẩm đã phát sinh giao dịch; dùng trạng thái ngừng kinh doanh.

### 3.4 Quy đổi đơn vị và tồn kho
- Giao diện hỗ trợ bán theo thùng và m²; tùy chọn bán lẻ theo viên.
- Mỗi SKU lưu quy cách riêng: viên/thùng và m²/thùng.
- Thiết kế đơn vị tồn kho chuẩn để không phát sinh sai số. Khuyến nghị lưu số lượng theo đơn vị nhỏ nhất (viên) hoặc dùng ledger với số lượng chuẩn và quy tắc làm tròn rõ ràng; không lưu tồn theo nhiều đơn vị độc lập rồi cập nhật thủ công.
- Tồn m² được quy đổi từ số lượng thực và quy cách SKU.
- Theo dõi theo kho và theo lô/sắc độ nếu cửa hàng yêu cầu.
- Lịch sử nhập, xuất, điều chỉnh, trả hàng.
- Kiểm kê: nhập số thực tế, tạo phiếu điều chỉnh có lý do.
- Cảnh báo tồn thấp.
- Không cho tồn âm, trừ trường hợp được bật bằng cấu hình rõ ràng.
- Mọi biến động phải có stock movement/ledger và liên kết chứng từ nguồn.
- Số tồn hiện tại phải đối chiếu được với tổng ledger.
- Hỗ trợ hủy chứng từ bằng bút toán đảo; không xóa lịch sử kho.

### 3.5 Nhà cung cấp và nhập hàng
- CRUD nhà cung cấp: tên, điện thoại, email, địa chỉ, mã số thuế, ghi chú.
- Tạo phiếu nhập: mã phiếu, ngày nhập, nhà cung cấp, dòng sản phẩm, số lượng, đơn vị, đơn giá nhập, chiết khấu, phí vận chuyển và ghi chú.
- Tự động tăng tồn khi phiếu nhập được xác nhận.
- Cho phép phiếu nháp trước khi xác nhận.
- Theo dõi tiền đã trả và công nợ phải trả nhà cung cấp.
- Hỗ trợ thanh toán nhiều lần.
- Hủy phiếu nhập đã xác nhận bằng chứng từ đảo, không xóa lịch sử.
- Phân bổ chi phí nhập hàng vào giá vốn nếu được cấu hình.

### 3.6 Khách hàng
- CRUD khách hàng: tên, điện thoại, email, địa chỉ, mã số thuế, ghi chú.
- Phân loại khách lẻ, khách công trình, đại lý.
- Lịch sử đơn hàng và thanh toán.
- Số dư công nợ, hạn thanh toán, ghi chú.
- Không tạo khách trùng theo cách tùy tiện; có cơ chế tìm và chọn khách đã tồn tại.

### 3.7 Bán hàng và báo giá
- Tạo báo giá, chuyển báo giá thành đơn bán.
- Tạo đơn bán có nhiều dòng sản phẩm.
- Chọn khách hàng hoặc khách lẻ.
- Chọn lô/sắc độ khi áp dụng.
- Nhập số lượng theo thùng/m²/viên và tự quy đổi.
- Đơn giá mặc định từ bảng giá, cho phép chỉnh theo quyền/cấu hình.
- Chiết khấu theo dòng hoặc toàn đơn.
- Phí vận chuyển và thuế được ghi thành các trường riêng.
- Hiển thị tạm tính, giảm giá, thuế, vận chuyển, tổng tiền, đã thu, còn nợ.
- Khi xác nhận đơn, kiểm tra tồn, khóa dòng tồn phù hợp, ghi sale items, ghi stock movements và cập nhật công nợ trong một transaction.
- Phiếu bán hàng có thể in A4 hoặc khổ nhiệt.
- Tìm kiếm theo mã đơn, khách hàng, thời gian.
- Trạng thái: nháp, đã xác nhận, đã giao một phần, hoàn tất, đã hủy.
- Sửa/hủy đơn đã xác nhận phải tạo bút toán đảo và điều chỉnh công nợ; không xóa cứng.
- Hoàn hàng: ghi nhận số lượng trả, tình trạng hàng, số lượng nhập lại kho và khoản hoàn/giảm công nợ.

### 3.8 Thu tiền, chi tiền và công nợ
- Mỗi lần thu/chi là một bản ghi độc lập.
- Hỗ trợ nhiều lần thanh toán cho một đơn.
- Phương thức: tiền mặt, chuyển khoản, phương thức tùy chỉnh.
- Ghi ngày, số tiền, mã tham chiếu, ghi chú và người tạo.
- Không cho tổng thanh toán vượt quá số dư cần thu, trừ nghiệp vụ hoàn/điều chỉnh riêng.
- Báo cáo công nợ phải thu theo khách hàng và tuổi nợ.
- Báo cáo công nợ phải trả theo nhà cung cấp.
- Ghi nhận chi phí vận hành: vận chuyển, thuê mặt bằng, nhân công, điện nước, chi phí khác.
- Phân biệt doanh thu, tiền thu thực tế và công nợ; không coi tiền thu là doanh thu mới.

### 3.9 Giá vốn và lợi nhuận
- Chọn và tài liệu hóa phương pháp giá vốn: bình quân gia quyền hoặc FIFO.
- Không dùng giá vốn hiện tại của sản phẩm để tính lại lợi nhuận lịch sử.
- Lưu giá vốn snapshot tại từng dòng bán.
- Nếu dùng bình quân gia quyền, tính lại sau phiếu nhập đã xác nhận theo công thức được kiểm thử.
- Lợi nhuận gộp = doanh thu thuần - giá vốn hàng bán.
- Lợi nhuận sau chi phí = lợi nhuận gộp - chi phí hoạt động được ghi nhận.
- Tách riêng thuế, phí vận chuyển thu hộ/thu thêm và khoản không phải doanh thu theo cấu hình kế toán.
- Báo cáo theo ngày, tháng, năm, sản phẩm và đơn hàng.
- Ghi chú rõ đây là báo cáo quản trị, cần đối chiếu với kế toán và nghĩa vụ thuế chính thức.

### 3.10 Hóa đơn điện tử
- Tạo abstraction/interface `EInvoiceProvider`.
- Có adapter riêng cho nhà cung cấp được cửa hàng lựa chọn; không hard-code vào controller bán hàng.
- Cấu hình provider, API base URL, credentials và mã số thuế qua environment/secret storage.
- Hỗ trợ gửi dữ liệu hóa đơn, nhận mã hóa đơn, tra cứu trạng thái, tải file/link/XML/PDF theo API provider.
- Lưu trạng thái đồng bộ, request ID, response metadata cần thiết và lỗi đã loại bỏ secrets.
- Xử lý retry idempotent; không phát hành trùng khi request timeout.
- Tách phiếu bán hàng nội bộ khỏi hóa đơn điện tử pháp lý.
- Không tự giả lập hóa đơn hợp pháp.
- Chỉ bật phát hành thật sau khi hoàn tất hồ sơ doanh nghiệp, cấu hình nhà cung cấp và kiểm thử sandbox.
- Quy trình điều chỉnh/thay thế/hủy phải tuân theo API nhà cung cấp và quy định hiện hành.

### 3.11 Báo cáo
- Báo cáo doanh thu và số đơn theo khoảng thời gian.
- Lợi nhuận gộp theo đơn và sản phẩm.
- Chi phí hoạt động và lợi nhuận sau chi phí.
- Tồn kho theo SKU, lô, sắc độ và giá trị.
- Nhập/xuất/tồn theo kỳ.
- Hàng tồn thấp, hàng bán chạy, hàng tồn lâu.
- Công nợ phải thu/phải trả và tuổi nợ.
- Thu chi theo phương thức thanh toán.
- Xuất CSV/XLSX; hỗ trợ in báo cáo.

### 3.12 Sao lưu và bảo mật
- HTTPS bắt buộc trên production.
- `APP_DEBUG=false`, secrets chỉ trong environment.
- Không mở route đăng ký công khai.
- Validation phía server cho mọi đầu vào.
- CSRF protection, rate limiting đăng nhập, session bảo mật.
- Authorization/policies kể cả khi chỉ có một user hiện tại.
- Nhật ký thao tác quan trọng.
- Sao lưu database tự động hằng ngày; chính sách lưu trữ nhiều phiên bản.
- Hướng dẫn và kiểm thử khôi phục backup.
- Không ghi mật khẩu/API secret hoặc dữ liệu nhạy cảm vào log.
- Kiểm tra upload ảnh, giới hạn loại file và kích thước.

## 4. Cấu trúc menu giao diện

1. Tổng quan
2. Sản phẩm
   - Danh sách gạch
   - Thêm mã gạch
   - Nhóm hàng
   - Nhập/xuất Excel
3. Kho hàng
   - Tồn kho
   - Phiếu nhập
   - Phiếu xuất
   - Kiểm kê/điều chỉnh
   - Lịch sử kho
4. Bán hàng
   - Báo giá
   - Tạo đơn bán
   - Danh sách đơn
   - Trả hàng
5. Khách hàng
6. Nhà cung cấp
7. Thu chi
   - Thu tiền
   - Chi tiền
   - Chi phí
8. Công nợ
   - Phải thu
   - Phải trả
   - Tuổi nợ
9. Hóa đơn điện tử
10. Báo cáo
11. Cài đặt

## 5. Định hướng giao diện

- Phong cách quản trị hiện đại, nền sáng, màu xanh đậm/xanh lá làm màu nhấn.
- Sidebar trên desktop; điều hướng gọn trên mobile.
- Dashboard dùng thẻ KPI, bảng giao dịch gần đây, biểu đồ và cảnh báo.
- Form chia nhóm rõ ràng, label tiếng Việt, thông báo lỗi dễ hiểu.
- Bảng dữ liệu có tìm kiếm, lọc, phân trang và trạng thái.
- Các nút hành động quan trọng có xác nhận.
- Giá tiền định dạng ví dụ `1.250.000 ₫`.
- Không dùng dữ liệu giả trong production; seed demo chỉ ở local/test.

## 6. Gợi ý schema dữ liệu

Tạo migrations và quan hệ model tối thiểu cho:

- `users`
- `store_settings`
- `product_categories`
- `products`
- `warehouses` (có thể chỉ có một kho trong MVP nhưng nên thiết kế mở rộng)
- `product_batches` hoặc `stock_lots` (nếu theo dõi lô/sắc độ)
- `stock_movements`
- `suppliers`
- `customers`
- `purchase_orders`
- `purchase_order_items`
- `sales_quotes`
- `sales_quote_items`
- `sales`
- `sale_items`
- `payments`
- `expenses`
- `returns`
- `return_items`
- `e_invoices`
- `audit_logs`

Các bảng chứng từ cần có mã duy nhất, trạng thái, ngày tạo/xác nhận, ghi chú, created_by và timestamps phù hợp. Số lượng và tiền dùng DECIMAL hoặc integer theo đơn vị chuẩn; không dùng float để lưu tiền. Dùng foreign key, index cho SKU, mã chứng từ, ngày, trạng thái và khóa quan hệ. Chỉ dùng soft delete cho dữ liệu danh mục khi phù hợp; ledger và chứng từ tài chính không được xóa cứng.

## 7. Quy tắc nghiệp vụ bắt buộc

1. Không xác nhận phiếu nhập hoặc đơn bán nếu validation thất bại.
2. Mọi thay đổi tồn kho phải ghi ledger và liên kết chứng từ.
3. Không cho tồn âm theo mặc định.
4. Không sửa trực tiếp số tồn mà không có phiếu điều chỉnh.
5. Không xóa cứng chứng từ đã xác nhận.
6. Giao dịch kho, đơn hàng, dòng hàng và thanh toán cần transaction phù hợp.
7. Lưu snapshot đơn giá, thuế, chiết khấu và giá vốn tại thời điểm giao dịch.
8. Phân biệt trạng thái nháp và đã xác nhận.
9. Công nợ được tính từ chứng từ và thanh toán, có khả năng đối chiếu.
10. Tính idempotency cho API hóa đơn điện tử và các webhook.
11. Không coi phiếu bán hàng nội bộ là hóa đơn điện tử hợp pháp.
12. Tất cả ngày giờ hiển thị theo múi giờ Việt Nam.

## 8. Kế hoạch triển khai theo giai đoạn

### Giai đoạn 1 — Nền tảng
- Tạo Laravel app, cấu hình MySQL, auth.
- Layout, sidebar, dashboard.
- CRUD danh mục gạch, quy cách, tìm kiếm.
- Seed dữ liệu demo chỉ cho local.

### Giai đoạn 2 — Kho
- Phiếu nhập, xuất, kiểm kê.
- Stock ledger và khóa giao dịch.
- Quy đổi thùng/viên/m².
- Kiểm thử tồn kho và lô hàng.

### Giai đoạn 3 — Bán hàng
- Báo giá, đơn bán, in phiếu.
- Tự động trừ kho.
- Trả hàng, hủy đơn bằng bút toán đảo.
- Lưu giá vốn snapshot.

### Giai đoạn 4 — Khách hàng và tài chính
- Khách hàng, nhà cung cấp.
- Thu tiền nhiều lần, công nợ.
- Chi phí, báo cáo lợi nhuận.
- Đối chiếu số dư.

### Giai đoạn 5 — Hóa đơn điện tử
- Chọn nhà cung cấp.
- Đọc API docs, tạo adapter.
- Sandbox, retry, trạng thái, nhật ký.
- Chỉ bật production sau khi chủ cửa hàng phê duyệt cấu hình.

### Giai đoạn 6 — Production
- Automated tests, security review.
- VPS, domain, HTTPS, database backup.
- Log/monitoring, thử khôi phục.
- Tạo tài khoản admin riêng và đóng đăng ký.
- Kiểm thử nghiệm thu trước khi nhập dữ liệu thật.

## 9. Kiểm thử nghiệm thu

Codex phải tạo automated tests tối thiểu cho:
- Đăng nhập và bảo vệ route.
- SKU không trùng.
- Quy đổi thùng/viên/m².
- Phiếu nhập tăng tồn đúng.
- Đơn bán trừ tồn đúng.
- Từ chối bán vượt tồn.
- Hai yêu cầu bán đồng thời không làm tồn âm.
- Thanh toán một phần và công nợ còn lại.
- Hủy/hoàn đơn tạo bút toán đảo đúng.
- Giá vốn và lợi nhuận lịch sử không thay đổi khi giá vốn sản phẩm cập nhật.
- Lỗi provider hóa đơn không làm mất đơn bán hoặc phát hành trùng.
- Validation và authorization.
- Báo cáo theo khoảng ngày.

## 10. Cách Codex nên làm việc

- Trước tiên đọc repository hiện tại và xác định framework/phiên bản.
- Nếu chưa có dự án, khởi tạo Laravel và ghi rõ phiên bản.
- Xây dựng theo từng giai đoạn nhỏ, không tạo một lượng lớn code chưa kiểm thử.
- Với mỗi giai đoạn: tạo migrations/models/requests/services/controllers/views/tests, chạy formatter và tests nếu môi trường cho phép.
- Không tuyên bố test pass nếu chưa thực sự chạy.
- Không tự chọn hoặc giả lập nhà cung cấp hóa đơn điện tử; để cấu hình provider ở trạng thái `none` cho tới khi người dùng chỉ định.
- Cập nhật README với lệnh cài đặt, biến môi trường, migrate/seed, test và deploy.
- Nếu phát hiện yêu cầu mơ hồ có ảnh hưởng đến tiền hoặc tồn kho, ghi rõ giả định và hỏi trước khi triển khai nghiệp vụ không thể đảo ngược.

## 11. Tiêu chí hoàn thành MVP

MVP chỉ được coi là hoàn thành khi:
- Cài đặt được theo README trên môi trường sạch.
- Đăng nhập được và route nghiệp vụ được bảo vệ.
- Quản lý sản phẩm và quy cách chính xác.
- Nhập hàng, bán hàng, hoàn hàng cập nhật stock ledger đúng.
- Thanh toán và công nợ đối chiếu được.
- Báo cáo doanh thu, giá vốn và lợi nhuận có test.
- Có bản in phiếu nội bộ.
- Tất cả automated tests bắt buộc đều chạy thành công.
- Có hướng dẫn deploy online và backup/restore.
- Hóa đơn điện tử được ghi rõ là chưa bật cho tới khi tích hợp provider thật.
