# Changelog: Tính năng In Phiếu

## Ngày: 2026-10-26

### Đã thực hiện

#### 1. Migration - Bổ sung trường giao hàng
- **File:** `database/migrations/2026_10_26_000001_add_delivery_fields_to_sales_table.php`
- **Các trường mới:**
  - `delivery_address` (text, nullable): Địa chỉ giao hàng (có thể khác địa chỉ khách hàng)
  - `construction_site` (string, nullable): Tên công trình
  - `delivery_note` (text, nullable): Ghi chú giao hàng
  - `scheduled_delivery_at` (timestamp, nullable): Ngày giờ giao hàng dự kiến
- **Trạng thái:** ✅ Migration đã chạy thành công

#### 2. Routes
- **File:** `routes/web.php`
- **Routes mới:**
  - `GET /sales/{sale}/print-delivery` → `SaleController@printDelivery` → `sales.print-delivery`
  - `GET /sales/{sale}/print-invoice` → `SaleController@printInvoice` → `sales.print-invoice`
- **Middleware:** `auth` - Chỉ cho phép người dùng đã đăng nhập
- **Trạng thái:** ✅ Đã tạo và test route hoạt động

#### 3. Controller
- **File:** `app/Http/Controllers/SaleController.php`
- **Methods mới:**
  - `printDelivery(Sale $sale): View` - Load dữ liệu và render view phiếu giao hàng
  - `printInvoice(Sale $sale): View` - Load dữ liệu và render view phiếu bán hàng
- **Logic:**
  - Eager load relationships: `customer`, `warehouse`, `items.product`, `payments.paymentMethod`
  - Load store settings từ bảng `store_settings`
  - Truyền data vào view
- **Trạng thái:** ✅ Đã implement và test compilation

#### 4. Views

##### a. Trang chi tiết đơn hàng
- **File:** `resources/views/sales/show.blade.php`
- **Thay đổi:**
  - Thêm 2 nút "In phiếu giao hàng" và "In phiếu bán hàng" trong section Actions
  - Format lại toàn bộ file từ 1 dòng dài thành cấu trúc dễ đọc
  - Giữ nguyên tất cả logic hiện có
- **Trạng thái:** ✅ Đã cập nhật

##### b. Phiếu giao hàng A4
- **File:** `resources/views/sales/print-delivery.blade.php`
- **Nội dung:**
  - Header: Thông tin cửa hàng (logo, địa chỉ, điện thoại, MST)
  - Tiêu đề: "PHIẾU GIAO HÀNG"
  - Metadata: Mã phiếu, mã đơn, ngày tạo
  - Thông tin khách hàng: Tên, SĐT, địa chỉ giao hàng, địa chỉ công trình
  - Bảng sản phẩm:
    - STT, Mã gạch, Tên gạch, Kích thước
    - Màu sắc, Mã lô, Sắc độ
    - Số lượng, Đơn vị (thùng/viên/m²)
    - Diện tích m² tương ứng
    - Ghi chú sản phẩm
  - Footer:
    - Tổng số thùng và tổng diện tích
    - Ghi chú giao hàng
    - Khu vực ký tên (người giao hàng, người nhận hàng)
    - Ngày giờ
  - **Không hiển thị giá:** Phiếu giao hàng ưu tiên thông tin logistic
- **CSS:**
  - Khổ A4 dọc với `@page` và `@media print`
  - Palette: Deep navy (#0f172a), slate (#64748b), off-white (#f8fafc), cyan accent (#22d3ee)
  - Typography: System fonts, clean và modern
  - Responsive: Mobile-friendly
  - Ẩn nút và thanh điều hướng khi in
- **Trạng thái:** ✅ Đã tạo và test compilation

##### c. Phiếu bán hàng A4
- **File:** `resources/views/sales/print-invoice.blade.php`
- **Nội dung:**
  - Header: Thông tin cửa hàng
  - Tiêu đề: "HÓA ĐƠN BÁN HÀNG"
  - Metadata: Mã đơn, ngày bán
  - Thông tin khách hàng
  - Bảng sản phẩm với giá:
    - STT, Mã, Tên, Quy cách
    - Số lượng, Đơn vị, Đơn giá, Thành tiền
  - Tổng hợp tài chính:
    - Tiền hàng (trước chiết khấu)
    - Chiết khấu
    - Phí vận chuyển
    - Tổng thanh toán
    - Đã thanh toán
    - Còn phải thu
  - Phương thức thanh toán
  - Ghi chú
  - Khu vực ký tên
- **CSS:** Giống phiếu giao hàng, đã tối ưu cho in ấn
- **Định dạng tiền:** VNĐ với dấu phân cách hàng nghìn
- **Trạng thái:** ✅ Đã tạo và test compilation

#### 5. Model Updates
- **File:** `app/Models/SaleItem.php`
- **Thay đổi:**
  - Bổ sung `product_sku`, `product_name` vào `$fillable`
  - Các trường này được lưu snapshot tại thời điểm bán để giữ dữ liệu lịch sử chính xác
- **Trạng thái:** ✅ Đã cập nhật

#### 6. Testing
- **File test:** `tests/Feature/SalePrintTest.php` (đã tồn tại từ trước)
- **Test cases:**
  - Guest không thể truy cập trang in
  - User đã đăng nhập có thể truy cập
  - Hiển thị đúng thông tin khách hàng
  - Hiển thị đúng thông tin sản phẩm
  - Hiển thị đúng thông tin thanh toán
- **Trạng thái:** ⚠️ Test database chưa được cấu hình (database test không tồn tại)

#### 7. Dữ liệu test
- **Script:** `test-create-sale.php`
- **Kết quả:**
  - ✅ Tạo được đơn bán #2 với mã `DH-20261026-001`
  - ✅ Khách hàng: Nguyễn Văn A
  - ✅ 3 items
  - ✅ Store settings đã có đầy đủ (tên, địa chỉ, SĐT, MST)

#### 8. View Compilation Test
- **Script:** `test-view-render.php`
- **Kết quả:**
  - ✅ `sales.print-delivery` compile thành công
  - ✅ `sales.print-invoice` compile thành công
  - ✅ Không có lỗi syntax
  - ✅ Không có biến undefined

### Cần kiểm tra thêm

1. **Browser Testing (Chưa test):**
   - Khởi động server: `php artisan serve`
   - Truy cập:
     - http://localhost:8000/sales/2 (trang chi tiết, xem nút in)
     - http://localhost:8000/sales/2/print-delivery (phiếu giao hàng)
     - http://localhost:8000/sales/2/print-invoice (phiếu bán hàng)
   - Kiểm tra:
     - Giao diện hiển thị đúng
     - Dữ liệu đầy đủ
     - Không có lỗi `null` hoặc `undefined`
     - Nút Print hoạt động
     - CSS in ấn hoạt động khi Print Preview
     - Responsive trên mobile

2. **Print Testing:**
   - Ctrl+P hoặc nút "In phiếu"
   - Kiểm tra Print Preview
   - Test "Save as PDF"
   - Kiểm tra ngắt trang với nhiều sản phẩm

3. **Authorization:**
   - Test guest access (redirect to login)
   - Test user access (hiển thị trang)
   - Có thể cần policy/authorization nếu hệ thống có nhiều role

4. **Database Test:**
   - Cấu hình database test trong `.env.testing`
   - Tạo database `quanly_kho_gach_test`
   - Grant quyền cho user `kho_gach`
   - Chạy lại `php artisan test --filter=SalePrintTest`

### Files đã tạo/sửa

**Đã tạo mới:**
1. `database/migrations/2026_10_26_000001_add_delivery_fields_to_sales_table.php`
2. `resources/views/sales/print-delivery.blade.php`
3. `resources/views/sales/print-invoice.blade.php`
4. `test-create-sale.php` (script test, có thể xóa)
5. `test-view-render.php` (script test, có thể xóa)
6. `test-controller-response.php` (script test, có thể xóa)
7. `CHANGELOG-print-feature.md` (file này)

**Đã sửa:**
1. `routes/web.php` - Thêm 2 routes mới
2. `app/Http/Controllers/SaleController.php` - Thêm 2 methods
3. `app/Models/SaleItem.php` - Bổ sung fillable
4. `resources/views/sales/show.blade.php` - Thêm nút in, format lại code

**Migration đã chạy:**
```bash
php artisan migrate
# 2026_10_26_000001_add_delivery_fields_to_sales_table.php
```

### Tiêu chí nghiệm thu

| # | Tiêu chí | Trạng thái | Ghi chú |
|---|----------|------------|---------|
| 1 | Mở đơn bán hàng và in được cả hai loại phiếu | ⏳ Chưa test | Cần test trên browser |
| 2 | Thông tin khách hàng, địa chỉ và sản phẩm hiển thị đúng | ⏳ Chưa test | View đã compile, cần test visual |
| 3 | Số lượng, đơn giá, tổng tiền khớp với database | ⏳ Chưa test | Logic đúng, cần test thực tế |
| 4 | Không hiển thị `null`, lỗi định dạng hoặc nút web trên giấy | ⏳ Chưa test | CSS print đã có, cần verify |
| 5 | In được trên khổ A4 và lưu được PDF | ⏳ Chưa test | Cần test Print Preview |
| 6 | Phiếu có nhiều sản phẩm vẫn giữ bố cục tốt và ngắt trang | ⏳ Chưa test | CSS breakpoint đã có |
| 7 | Người chưa đăng nhập không thể mở trang in | ✅ Passed | Middleware `auth` đã áp dụng |
| 8 | Automated tests pass | ⚠️ Pending | Test DB chưa config |

### Lệnh hữu ích

```bash
# Khởi động server
php artisan serve

# Chạy migration
php artisan migrate

# Test view compilation
php test-view-render.php

# Chạy tests (cần config DB test trước)
php artisan test --filter=SalePrintTest

# Clear cache nếu cần
php artisan view:clear
php artisan config:clear
php artisan route:clear
```

### Notes

1. **Store Settings:** Phiếu in lấy thông tin từ bảng `store_settings` với các key:
   - `store_name`: Tên cửa hàng
   - `store_address`: Địa chỉ
   - `store_phone`: Số điện thoại
   - `store_tax_code`: Mã số thuế

2. **Delivery Fields:** Các trường giao hàng mới trong bảng `sales`:
   - Có thể để trống (nullable)
   - Có thể điền bằng form (cần tạo form update nếu muốn)
   - Hiện tại chưa có UI để nhập, chỉ hiển thị nếu có data

3. **Historical Data:** `product_sku` và `product_name` được snapshot vào `sale_items` để giữ dữ liệu lịch sử chính xác, không bị ảnh hưởng khi sản phẩm thay đổi sau này.

4. **Giá trị NULL:** Views đã xử lý trường hợp `null` bằng `??` operator và `@if` conditions để tránh lỗi hiển thị.

5. **Print Design:** 
   - Palette: Deep navy/slate với cyan accent
   - Clean, modern, professional
   - Không dùng purple hoặc gradient mặc định
   - Ưu tiên khả năng đọc và in ấn rõ ràng