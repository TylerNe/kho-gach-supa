# ✅ Checklist trước khi sử dụng - Tính năng cập nhật trạng thái đơn bán

## 📋 Trước khi test

### 1. Kiểm tra môi trường

```bash
# Kiểm tra Laravel version
php artisan --version
# → Kỳ vọng: Laravel Framework 11.x

# Kiểm tra database connection
php artisan db:show
# → Kỳ vọng: Kết nối thành công

# Kiểm tra Node.js
node --version
# → Kỳ vọng: v18+ hoặc v20+

# Kiểm tra npm
npm --version
# → Kỳ vọng: 9+ hoặc 10+
```

- [ ] PHP >= 8.2
- [ ] Composer đã cài đặt
- [ ] Node.js >= 18
- [ ] NPM đã cài đặt
- [ ] MySQL/PostgreSQL running

### 2. Install dependencies

```bash
# PHP dependencies
composer install

# JavaScript dependencies
npm install

# Build assets
npm run dev
# hoặc cho production:
# npm run build
```

- [ ] `composer install` thành công
- [ ] `npm install` thành công
- [ ] `npm run dev` thành công
- [ ] Alpine.js đã được bundle vào `public/build/assets/app.js`

### 3. Clear all caches

```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

- [ ] Cache đã clear
- [ ] Config đã clear
- [ ] Routes đã clear
- [ ] Views đã clear

### 4. Verify routes

```bash
php artisan route:list --name=sales
```

Kỳ vọng thấy 6 routes:

```
GET|HEAD    sales                           → sales.index
GET|HEAD    sales/{sale}                    → sales.show
DELETE      sales/{sale}                    → sales.destroy
GET|HEAD    sales/{sale}/print-delivery     → sales.print-delivery
GET|HEAD    sales/{sale}/print-invoice      → sales.print-invoice
PATCH       sales/{sale}/status             → sales.update-status
```

- [ ] Route `sales.update-status` tồn tại (PATCH)
- [ ] Route `sales.destroy` tồn tại (DELETE)

### 5. Verify files

```bash
# Controller
Get-Content app/Http/Controllers/SaleController.php | Select-String "updateStatus|destroy"

# View
Get-Content resources/views/sales/show.blade.php | Select-String "x-data|Hành động"
```

- [ ] `SaleController.php` có method `updateStatus()`
- [ ] `SaleController.php` có method `destroy()`
- [ ] `sales/show.blade.php` có dropdown menu với `x-data`

### 6. Check Alpine.js

```bash
# Kiểm tra app.js
Get-Content resources/js/app.js | Select-String "Alpine"
```

Kỳ vọng thấy:
```javascript
import Alpine from 'alpinejs';
window.Alpine = Alpine;
Alpine.start();
```

- [ ] Alpine.js đã import
- [ ] `window.Alpine = Alpine` có trong code
- [ ] `Alpine.start()` được gọi

### 7. Check layout

```bash
# Kiểm tra flash messages
Get-Content resources/views/layouts/app.blade.php | Select-String "session.*success|session.*error"
```

- [ ] Layout có code hiển thị `session('success')`
- [ ] Layout có code hiển thị `session('error')`
- [ ] CSS cho flash messages đúng (emerald cho success, rose cho error)

## 🧪 Test cơ bản

### 1. Start server

```bash
php artisan serve
```

- [ ] Server chạy thành công
- [ ] Truy cập `http://127.0.0.1:8000` được

### 2. Login

```bash
# Nếu chưa có user, tạo user test
php artisan tinker
```

```php
$user = \App\Models\User::create([
    'name' => 'Test User',
    'email' => 'test@example.com',
    'password' => bcrypt('password'),
]);
```

- [ ] Đăng nhập thành công
- [ ] Truy cập `/sales` được

### 3. Tạo đơn bán test

```php
php artisan tinker
```

```php
$customer = \App\Models\Customer::first();
$warehouse = \App\Models\Warehouse::first();
$product = \App\Models\Product::first();

$sale = \App\Models\Sale::create([
    'code' => 'TEST-' . now()->format('YmdHis'),
    'customer_id' => $customer->id,
    'warehouse_id' => $warehouse->id,
    'status' => 'draft',
    'payment_status' => 'unpaid',
    'sold_at' => now(),
    'subtotal' => 1000000,
    'discount_amount' => 0,
    'total' => 1000000,
    'paid_amount' => 0,
]);

$sale->items()->create([
    'product_id' => $product->id,
    'product_sku' => $product->sku,
    'product_name' => $product->name,
    'quantity' => 100,
    'unit' => 'box',
    'billed_quantity' => 10,
    'unit_price' => 100000,
    'line_total' => 1000000,
]);

echo "Created sale ID: {$sale->id}\n";
```

- [ ] Đơn bán tạo thành công
- [ ] Có ít nhất 1 item
- [ ] Truy cập `/sales/{id}` được

### 4. Kiểm tra UI

Truy cập: `http://127.0.0.1:8000/sales/{id}`

- [ ] Header hiển thị mã đơn và thời gian
- [ ] Có 3 nút:
  - [ ] "In phiếu giao hàng" (màu sky/xanh dương)
  - [ ] "In phiếu bán hàng" (màu orange/cam)
  - [ ] "Hành động" (màu slate/xám)

### 5. Kiểm tra dropdown

Click nút "Hành động":

- [ ] Dropdown xuất hiện
- [ ] Có 4 options (vì status = draft):
  - [ ] ✓ Đánh dấu hoàn tất
  - [ ] 📦 Đánh dấu đang giao
  - [ ] ✕ Hủy đơn
  - [ ] 🗑️ Xóa đơn
- [ ] Click bên ngoài → dropdown đóng lại

### 6. Test cập nhật trạng thái

Click "Đánh dấu đang giao":

- [ ] Page reload
- [ ] Trạng thái thay đổi thành "Đang giao"
- [ ] Hiện thông báo xanh: "Đã cập nhật trạng thái đơn bán."
- [ ] Dropdown menu không còn option "Đánh dấu đang giao"

### 7. Test xóa đơn

Tạo đơn mới với status = draft, sau đó:

Click "Hành động" → "Xóa đơn":

- [ ] Confirm dialog xuất hiện
- [ ] Click OK
- [ ] Redirect về `/sales`
- [ ] Hiện thông báo: "Đã xóa đơn bán thành công."
- [ ] Đơn không còn trong danh sách

### 8. Test không xóa được đơn đã xác nhận

Tạo đơn mới, đánh dấu "Hoàn tất":

- [ ] Click "Hành động"
- [ ] Không có option "Xóa đơn"

## 🔍 Kiểm tra console

### Browser DevTools

Mở DevTools (F12) → Console:

- [ ] Không có lỗi JavaScript
- [ ] Không có lỗi 404
- [ ] Alpine.js đã load (`window.Alpine` tồn tại)

### Network tab

Thực hiện một hành động, kiểm tra Network:

- [ ] Request PATCH `/sales/{id}/status` thành công (302)
- [ ] CSRF token được gửi kèm
- [ ] Thời gian response < 1s

## 📱 Kiểm tra responsive

### Desktop (1920x1080)
- [ ] Hiển thị đầy đủ
- [ ] Dropdown không bị tràn

### Mobile (375x667)
- [ ] Nút "Hành động" hiển thị
- [ ] Dropdown menu căn chỉnh đúng
- [ ] Touch target đủ lớn
- [ ] Text không bị cắt

## 🛡️ Kiểm tra bảo mật

### CSRF protection

Inspect form trong dropdown:

- [ ] Có input `<input type="hidden" name="_token" value="...">`
- [ ] Token có giá trị (không empty)

### Method spoofing

- [ ] Form PATCH có `<input type="hidden" name="_method" value="PATCH">`
- [ ] Form DELETE có `<input type="hidden" name="_method" value="DELETE">`

### Validation

Thử submit form với data không hợp lệ (qua Postman/curl):

```bash
curl -X PATCH http://127.0.0.1:8000/sales/1/status \
  -d "status=invalid_status" \
  -d "_token=YOUR_TOKEN" \
  -H "Cookie: laravel_session=YOUR_SESSION"
```

- [ ] Response: 422 Validation Error
- [ ] Message: "The selected status is invalid."

## 📊 Kiểm tra database

Sau khi cập nhật trạng thái:

```sql
SELECT id, code, status, payment_status, updated_at 
FROM sales 
WHERE id = {test_id};
```

- [ ] `status` đã thay đổi
- [ ] `payment_status` đã cập nhật (nếu cần)
- [ ] `updated_at` đã thay đổi

Sau khi xóa đơn:

```sql
SELECT * FROM sales WHERE id = {deleted_id};
-- Kỳ vọng: 0 rows

SELECT * FROM sale_items WHERE sale_id = {deleted_id};
-- Kỳ vọng: 0 rows
```

- [ ] Sale record đã bị xóa
- [ ] Sale items đã bị xóa

## 🐛 Troubleshooting

Nếu gặp lỗi, kiểm tra:

### Dropdown không xuất hiện

```bash
# Rebuild assets
npm run dev

# Kiểm tra Alpine.js
Get-Content resources/js/app.js | Select-String "Alpine"
```

### Thông báo không hiển thị

```bash
# Kiểm tra layout
Get-Content resources/views/layouts/app.blade.php | Select-String "session"
```

### 419 CSRF token mismatch

```bash
# Clear session
php artisan cache:clear

# Logout và login lại
```

### 404 Not Found

```bash
# Clear routes
php artisan route:clear

# Verify routes
php artisan route:list --name=sales
```

### Alpine.js not working

```bash
# Reinstall npm packages
rm -rf node_modules
npm install
npm run dev
```

## ✅ Checklist tổng hợp

### Môi trường
- [ ] PHP 8.2+
- [ ] Composer installed
- [ ] Node.js 18+
- [ ] NPM installed
- [ ] Database running

### Dependencies
- [ ] `composer install` done
- [ ] `npm install` done
- [ ] `npm run dev` done
- [ ] Alpine.js bundled

### Files
- [ ] `SaleController.php` có `updateStatus()` và `destroy()`
- [ ] `sales/show.blade.php` có dropdown menu
- [ ] `app.blade.php` có flash messages

### Routes
- [ ] `sales.update-status` (PATCH)
- [ ] `sales.destroy` (DELETE)

### UI
- [ ] Nút "Hành động" hiển thị
- [ ] Dropdown menu hoạt động
- [ ] Options hiển thị đúng theo status
- [ ] Responsive trên mobile

### Chức năng
- [ ] Cập nhật trạng thái hoạt động
- [ ] Xóa đơn nháp hoạt động
- [ ] Không xóa được đơn đã xác nhận
- [ ] Flash messages hiển thị

### Bảo mật
- [ ] CSRF token có
- [ ] Method spoofing đúng
- [ ] Validation hoạt động

### Performance
- [ ] Response time < 1s
- [ ] Không có lỗi console
- [ ] Alpine.js load nhanh

## 🎉 Khi tất cả đã pass

Chúc mừng! Tính năng đã sẵn sàng sử dụng trong production.

### Next steps:

1. **Deploy lên staging**: Test với dữ liệu thật
2. **User acceptance test**: Cho người dùng thật test
3. **Monitor logs**: Theo dõi errors trong vài ngày đầu
4. **Collect feedback**: Cải thiện UX nếu cần

### Optional enhancements:

- [ ] Thêm Authorization (Policy)
- [ ] Thêm Audit log
- [ ] Chuyển sang Soft delete
- [ ] Thêm Notifications
- [ ] Thêm Bulk actions

Xem chi tiết trong `SALE-STATUS-UPDATE-FEATURE.md` → "Tương lai"

---

**Happy coding! 🚀**