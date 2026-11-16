# 🧪 Hướng dẫn kiểm thử nhanh - Cập nhật trạng thái đơn bán

## Bước 1: Khởi động server

```bash
php artisan serve
```

Mở trình duyệt: http://127.0.0.1:8000

## Bước 2: Đăng nhập

1. Truy cập `/login`
2. Đăng nhập với tài khoản admin/user

## Bước 3: Tạo đơn bán test (nếu chưa có)

### Cách 1: Qua giao diện

1. Truy cập `/sales`
2. Click "Tạo đơn bán mới"
3. Điền thông tin khách hàng, sản phẩm
4. Lưu đơn

### Cách 2: Qua tinker (nhanh hơn)

```bash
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

echo "Đơn bán đã tạo: {$sale->code} (ID: {$sale->id})\n";
echo "Truy cập: /sales/{$sale->id}\n";
```

## Bước 4: Test cập nhật trạng thái

### Test 1: Đánh dấu "Đang giao"

1. Truy cập `/sales/{id}` (thay {id} bằng ID đơn bán)
2. Quan sát header: hiện trạng thái "Nháp"
3. Click nút "Hành động" (màu slate/xám)
4. Dropdown menu xuất hiện với 4 options:
   - ✓ Đánh dấu hoàn tất (emerald)
   - 📦 Đánh dấu đang giao (amber)
   - ✕ Hủy đơn (rose)
   - 🗑️ Xóa đơn (rose)
5. Click "Đánh dấu đang giao"
6. **Kiểm tra**:
   - ✓ Page reload
   - ✓ Trạng thái header thay đổi thành "Đang giao"
   - ✓ Hiện thông báo xanh: "Đã cập nhật trạng thái đơn bán."
   - ✓ Dropdown menu không còn option "Đánh dấu đang giao"

### Test 2: Đánh dấu "Hoàn tất"

1. Tiếp tục từ Test 1 (đơn bán đang ở trạng thái "Đang giao")
2. Click nút "Hành động"
3. Click "Đánh dấu hoàn tất"
4. **Kiểm tra**:
   - ✓ Trạng thái thay đổi thành "Hoàn tất"
   - ✓ Hiện thông báo xanh
   - ✓ Dropdown menu không còn option "Đánh dấu hoàn tất"

### Test 3: Hủy đơn

1. Tạo đơn bán mới hoặc reset đơn cũ về "Nháp"
2. Click "Hành động" → "Hủy đơn"
3. Confirm dialog xuất hiện: "Bạn có chắc muốn hủy đơn này?"
4. Click "OK"
5. **Kiểm tra**:
   - ✓ Trạng thái thay đổi thành "Đã hủy"
   - ✓ Hiện thông báo xanh
   - ✓ Dropdown menu không còn options (trừ "Xóa đơn")

## Bước 5: Test xóa đơn

### Test 4: Xóa đơn nháp

1. Tạo đơn bán mới với status = "draft"
2. Truy cập `/sales/{id}`
3. Click "Hành động" → "Xóa đơn"
4. Confirm dialog: "Bạn có chắc muốn xóa đơn này? Hành động này không thể hoàn tác."
5. Click "OK"
6. **Kiểm tra**:
   - ✓ Redirect về `/sales` (danh sách đơn bán)
   - ✓ Hiện thông báo xanh: "Đã xóa đơn bán thành công."
   - ✓ Đơn bán không còn trong danh sách
   - ✓ Database: record đã bị xóa

### Test 5: Xóa đơn đã hủy

1. Tạo đơn bán mới
2. Hủy đơn (status = "cancelled")
3. Click "Hành động" → "Xóa đơn" → Confirm
4. **Kiểm tra**:
   - ✓ Xóa thành công
   - ✓ Hiện thông báo xanh

### Test 6: Không thể xóa đơn đã xác nhận

1. Tạo đơn bán mới
2. Đánh dấu "Hoàn tất" (status = "completed")
3. Click "Hành động"
4. **Kiểm tra**:
   - ✓ Không có nút "Xóa đơn" trong menu
5. Thử truy cập trực tiếp (nếu muốn test bảo mật):
   ```bash
   curl -X DELETE http://127.0.0.1:8000/sales/{id} \
     -H "X-CSRF-TOKEN: {token}" \
     -H "Cookie: laravel_session={session}"
   ```
6. **Kiểm tra**:
   - ✓ Redirect về `/sales/{id}`
   - ✓ Hiện thông báo đỏ: "Không thể xóa đơn bán đã xác nhận. Vui lòng hủy đơn trước."
   - ✓ Đơn bán vẫn còn trong database

## Bước 6: Test responsive UI

### Desktop (1920x1080)
1. Mở DevTools (F12)
2. Resize window
3. **Kiểm tra**:
   - ✓ Dropdown menu căn phải
   - ✓ Icons và text hiển thị đầy đủ
   - ✓ Không bị tràn/bị cắt

### Mobile (375x667)
1. DevTools → Toggle device toolbar (Ctrl+Shift+M)
2. Chọn "iPhone SE"
3. **Kiểm tra**:
   - ✓ Nút "Hành động" vẫn hiển thị
   - ✓ Dropdown menu không bị tràn màn hình
   - ✓ Text trong menu dễ đọc
   - ✓ Touch target đủ lớn (tối thiểu 44x44px)

## Bước 7: Test performance

1. Mở DevTools → Network tab
2. Thực hiện một hành động (ví dụ: đánh dấu hoàn tất)
3. **Kiểm tra**:
   - ✓ Request PATCH `/sales/{id}/status` thành công (302 redirect)
   - ✓ Thời gian phản hồi < 500ms
   - ✓ Không có lỗi JavaScript trong Console

## Bước 8: Test Alpine.js

1. Mở DevTools → Console
2. Click nút "Hành động"
3. **Kiểm tra**:
   - ✓ Dropdown xuất hiện ngay lập tức (không delay)
   - ✓ Click bên ngoài dropdown → dropdown đóng lại
   - ✓ Không có lỗi Alpine.js trong console

## Bước 9: Test CSRF protection

1. Mở DevTools → Elements tab
2. Inspect form trong dropdown
3. **Kiểm tra**:
   - ✓ Có input hidden với name="_token"
   - ✓ Token có giá trị (không empty)
4. Thử submit form với CSRF token sai:
   ```bash
   curl -X PATCH http://127.0.0.1:8000/sales/{id}/status \
     -d "status=completed" \
     -d "_token=invalid"
   ```
5. **Kiểm tra**:
   - ✓ Response: 419 (CSRF token mismatch)

## Bước 10: Test validation

### Test invalid status

```bash
php artisan tinker
```

```php
$sale = \App\Models\Sale::first();

// Test với status không hợp lệ
$response = $this->patch(route('sales.update-status', $sale), [
    'status' => 'invalid_status'
]);

// Kỳ vọng: validation error
```

### Test qua browser (nếu tắt JavaScript)

1. DevTools → Settings → Debugger → Disable JavaScript
2. Reload trang
3. Click "Hành động"
4. **Kiểm tra**:
   - ✓ Dropdown không hoạt động (Alpine.js bị tắt)
   - ⚠️ Có thể thêm noscript fallback nếu cần

## Checklist tổng hợp

### ✅ Giao diện
- [ ] Nút "Hành động" hiển thị đúng màu slate-600
- [ ] Icon menu (3 chấm dọc) hiển thị đúng
- [ ] Dropdown menu căn phải
- [ ] Các options trong menu có màu sắc phù hợp:
  - [ ] "Đánh dấu hoàn tất": emerald (xanh lá)
  - [ ] "Đánh dấu đang giao": amber (vàng cam)
  - [ ] "Hủy đơn": rose (đỏ)
  - [ ] "Xóa đơn": rose (đỏ đậm)
- [ ] Divider (đường kẻ ngang) giữa "Hủy đơn" và "Xóa đơn"

### ✅ Chức năng
- [ ] Cập nhật trạng thái "Hoàn tất" hoạt động
- [ ] Cập nhật trạng thái "Đang giao" hoạt động
- [ ] Hủy đơn hoạt động
- [ ] Xóa đơn nháp hoạt động
- [ ] Xóa đơn đã hủy hoạt động
- [ ] Không thể xóa đơn đã xác nhận
- [ ] Flash messages hiển thị đúng

### ✅ Logic
- [ ] Dropdown menu hiển thị đúng options theo trạng thái:
  - [ ] Draft: tất cả options
  - [ ] Confirmed: không có "Đánh dấu đang giao"
  - [ ] Partially Delivered: chỉ có "Hoàn tất" và "Hủy đơn"
  - [ ] Completed: chỉ có "Hủy đơn"
  - [ ] Cancelled: chỉ có "Xóa đơn"

### ✅ Bảo mật
- [ ] CSRF token được gửi kèm mỗi request
- [ ] Validation status hoạt động đúng
- [ ] Không thể xóa đơn đã xác nhận (dù qua API)
- [ ] Authorization check (nếu có Policy)

### ✅ UX
- [ ] Confirm dialog xuất hiện trước khi hủy/xóa
- [ ] Thông báo thành công màu xanh
- [ ] Thông báo lỗi màu đỏ
- [ ] Page reload sau khi cập nhật
- [ ] Không có delay/lag khi click

### ✅ Responsive
- [ ] Desktop: hiển thị tốt
- [ ] Tablet: hiển thị tốt
- [ ] Mobile: hiển thị tốt
- [ ] Touch targets đủ lớn

### ✅ Browser compatibility
- [ ] Chrome/Edge: hoạt động
- [ ] Firefox: hoạt động
- [ ] Safari: hoạt động (nếu có Mac)

## Lỗi thường gặp

### Lỗi 1: Dropdown không xuất hiện

**Nguyên nhân**: Alpine.js chưa được load

**Cách fix**:
```bash
npm install
npm run dev
```

Hoặc kiểm tra `resources/js/app.js`:
```javascript
import Alpine from 'alpinejs';
window.Alpine = Alpine;
Alpine.start();
```

### Lỗi 2: Thông báo flash message không hiển thị

**Nguyên nhân**: Layout chưa có code hiển thị flash messages

**Cách fix**: Kiểm tra `resources/views/layouts/app.blade.php` có đoạn:
```blade
@if (session('success') || session('error'))
    <div class="mx-auto max-w-7xl px-4 pt-5 sm:px-6 lg:px-8">
        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
        @endif
    </div>
@endif
```

### Lỗi 3: 419 CSRF token mismatch

**Nguyên nhân**: Session expired hoặc CSRF token không được gửi

**Cách fix**:
1. Clear cache: `php artisan cache:clear`
2. Logout và login lại
3. Kiểm tra form có `@csrf`

### Lỗi 4: 403 Forbidden

**Nguyên nhân**: Policy không cho phép

**Cách fix**: Kiểm tra SalePolicy hoặc tạm thời bỏ `$this->authorize()` trong controller

### Lỗi 5: Đơn bán không bị xóa

**Nguyên nhân**: Trạng thái không phải draft hoặc cancelled

**Cách fix**: Hủy đơn trước, sau đó mới xóa

## Kết quả mong đợi

Sau khi test xong, bạn sẽ có:
- ✅ Tính năng cập nhật trạng thái đơn bán hoạt động hoàn hảo
- ✅ Tính năng xóa đơn bán hoạt động với validation đúng
- ✅ UI/UX mượt mà, không có lỗi
- ✅ Bảo mật đúng chuẩn Laravel
- ✅ Responsive trên mọi thiết bị

---

**Thời gian test ước tính**: 15-20 phút  
**Mức độ**: Dễ (không cần kiến thức lập trình)