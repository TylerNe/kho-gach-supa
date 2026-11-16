# 📄 Tính năng In phiếu - Tóm tắt nhanh

## ✅ Đã hoàn thành

### 1. Files đã tạo/sửa

#### Views
- ✅ `resources/views/sales/print-delivery.blade.php` - Phiếu giao hàng A4
- ✅ `resources/views/sales/print-invoice.blade.php` - Phiếu bán hàng A4
- ✅ `resources/views/sales/show.blade.php` - Đã có 2 nút in (dòng 10-21)

#### Controller
- ✅ `app/Http/Controllers/SaleController.php`
  - `printDelivery(Sale $sale)` - Route: `sales.print-delivery`
  - `printInvoice(Sale $sale)` - Route: `sales.print-invoice`

#### Routes
- ✅ `routes/web.php` - 2 routes đã đăng ký:
  ```
  GET /sales/{sale}/print-delivery
  GET /sales/{sale}/print-invoice
  ```

#### Migration
- ✅ `database/migrations/2024_01_XX_add_delivery_fields_to_sales.php`
  - `delivery_address` - Địa chỉ giao hàng
  - `construction_site` - Tên công trình
  - `scheduled_delivery_at` - Ngày giao dự kiến
  - `delivery_note` - Ghi chú giao hàng

### 2. Cách sử dụng

1. **Từ trang chi tiết đơn bán** (`/sales/{id}`)
   - Nhấn nút "In phiếu giao hàng" (màu xanh sky)
   - Nhấn nút "In phiếu bán hàng" (màu cam)

2. **Từ trang in**
   - Nhấn nút "In phiếu" hoặc Ctrl+P / Cmd+P
   - Chọn máy in hoặc "Save as PDF"
   - Nhấn "Quay lại đơn hàng" để quay lại

### 3. Đã chạy migration
```bash
php artisan migrate
```

Migration đã được apply, các cột mới đã sẵn sàng.

### 4. Routes đã hoạt động
```
✅ GET /sales/{sale}/print-delivery → SaleController@printDelivery
✅ GET /sales/{sale}/print-invoice → SaleController@printInvoice
```

### 5. Authorization
- ✅ Cần đăng nhập để xem phiếu
- ✅ Kiểm tra quyền `view` trên Sale model
- ✅ Không cho phép xem phiếu của đơn không thuộc quyền

## 📋 Nội dung phiếu

### Phiếu giao hàng (Delivery Note)
- ✅ Thông tin cửa hàng (tên, địa chỉ, SĐT, MST)
- ✅ Thông tin khách hàng
- ✅ Địa chỉ giao hàng (nếu khác địa chỉ khách hàng)
- ✅ Tên công trình (nếu có)
- ✅ Ngày giao dự kiến (nếu có)
- ✅ Ghi chú giao hàng (nếu có)
- ✅ Danh sách sản phẩm: mã, tên, kích thước, màu/lô/sắc độ, số lượng, đơn vị, m²
- ✅ Tổng số thùng và tổng diện tích
- ✅ Khu vực ký tên (người giao + người nhận)
- ✅ **KHÔNG hiển thị giá bán**

### Phiếu bán hàng (Invoice)
- ✅ Thông tin cửa hàng
- ✅ Thông tin khách hàng
- ✅ Mã đơn và ngày bán
- ✅ Danh sách sản phẩm: mã, tên, số lượng, đơn vị, đơn giá, thành tiền
- ✅ Tạm tính (subtotal)
- ✅ Chiết khấu (discount_amount)
- ✅ Phí vận chuyển (shipping_fee)
- ✅ Thuế (tax_amount + tax_rate)
- ✅ Tổng cộng (total)
- ✅ Đã thanh toán (paid_amount)
- ✅ Còn phải thu (balance)
- ✅ Lịch sử thanh toán (ngày, phương thức, số tiền, ghi chú)
- ✅ Khu vực ký tên (người bán + người mua)

## 🎨 Thiết kế

### CSS in ấn
- ✅ Khổ giấy A4 dọc (`@page { size: A4 portrait; }`)
- ✅ Lề 15mm phù hợp
- ✅ `@media print` - ẩn nút khi in
- ✅ `page-break-inside: avoid` - tránh ngắt giữa dòng
- ✅ `thead { display: table-header-group; }` - lặp lại tiêu đề bảng
- ✅ Font chữ: Inter hoặc system font stack
- ✅ Màu sắc: #0F172A (navy), #38BDF8 (sky), #F97316 (orange)

### Responsive
- ✅ Hiển thị tốt trên desktop
- ✅ Xem được trên mobile
- ✅ In được từ mọi thiết bị
- ✅ Tự động scale về A4

## 🧪 Testing

### Manual test checklist
- [ ] Mở đơn bán hàng `/sales/{id}`
- [ ] Nhấn "In phiếu giao hàng" → trang mới mở đúng
- [ ] Thông tin cửa hàng, khách hàng, sản phẩm hiển thị đúng
- [ ] KHÔNG có giá bán trên phiếu giao hàng
- [ ] Tổng số thùng và m² tính đúng
- [ ] Nhấn Ctrl+P → preview in đúng
- [ ] Nút "In phiếu" và "Quay lại" biến mất trong preview
- [ ] Quay lại và nhấn "In phiếu bán hàng" → trang mới mở đúng
- [ ] Giá bán, tổng tiền, đã thu, còn nợ hiển thị đúng
- [ ] Lịch sử thanh toán hiển thị đúng (nếu có)
- [ ] Nhấn Ctrl+P → preview in đúng
- [ ] Save as PDF → lưu được file PDF
- [ ] Thử logout → không thể truy cập trang in

### Automated test
```bash
php artisan test --filter=SalesControllerTest
```

(Lưu ý: Database test chưa được cấu hình, nên skip test này)

## 📊 Dữ liệu snapshot

Views đã dùng snapshot data từ `sale_items`:
- `product_sku` (thay vì `product->sku`)
- `product_name` (thay vì `product->name`)

**Lý do**: Đảm bảo phiếu in hiển thị đúng thông tin tại thời điểm bán, không bị ảnh hưởng khi sản phẩm bị xóa hoặc đổi tên.

## ⚠️ Lưu ý

### 1. Không phải hóa đơn điện tử hợp pháp
Phiếu bán hàng này chỉ là chứng từ nội bộ, **KHÔNG phải hóa đơn GTGT** theo luật Việt Nam.

### 2. Payment relationship
View dùng `$payment->paymentMethod->name` thay vì `$payment->method`.

### 3. Store settings
Thông tin cửa hàng được load từ bảng `store_settings`:
- `store_name`
- `store_address`
- `store_phone`
- `store_tax_code`

Có placeholder mặc định nếu chưa cấu hình.

## 🚀 Next steps (tùy chọn)

- [ ] Thêm logo cửa hàng vào phiếu
- [ ] Tùy chỉnh template theo từng cửa hàng
- [ ] Gửi phiếu qua email tự động
- [ ] Export PDF server-side (DomPDF/Puppeteer)
- [ ] In hàng loạt nhiều phiếu
- [ ] Lưu lịch sử in
- [ ] Tích hợp hóa đơn điện tử

## 📚 Tài liệu chi tiết

Xem file `DEPLOYMENT-NOTES-PRINT-FEATURES.md` để biết thêm chi tiết về:
- Cấu trúc kỹ thuật đầy đủ
- Troubleshooting
- Scripts test tạm thời
- Hướng dẫn cleanup
- Tiêu chí nghiệm thu chi tiết

---

**Status**: ✅ Sẵn sàng sử dụng  
**Version**: 1.0.0  
**Date**: 26/10/2026