# Quick Test: Tính năng Thanh toán

## Chuẩn bị

### 1. Seed payment methods
```bash
php artisan db:seed --class=PaymentMethodSeeder
```

### 2. Clear cache
```bash
php artisan route:clear
php artisan view:clear
php artisan cache:clear
```

### 3. Start server
```bash
php artisan serve
```

## Test Flow

### Bước 1: Kiểm tra nút hiển thị
1. Login vào hệ thống
2. Mở đơn bán có `balance > 0`: `http://localhost:8000/sales/{id}`
3. **Kiểm tra**:
   - [ ] Card "Còn phải thu" hiển thị
   - [ ] Số tiền màu đỏ (rose-600) khi balance > 0
   - [ ] Nút "Thanh toán" màu xanh lá hiển thị
   - [ ] Icon dollar sign trong nút

### Bước 2: Mở modal
1. Click nút "Thanh toán"
2. **Kiểm tra**:
   - [ ] Modal mở ra với overlay tối
   - [ ] Tiêu đề "Thanh toán đơn hàng"
   - [ ] Nút X (đóng) ở góc phải
   - [ ] Thông tin đơn hiển thị đúng:
     - Mã đơn
     - Tổng tiền
     - Đã thanh toán
     - Còn phải thu (màu đỏ)

### Bước 3: Kiểm tra form
1. **Field "Số tiền thanh toán"**:
   - [ ] Default value = balance
   - [ ] Type = number
   - [ ] Required asterisk (*)
   - [ ] Hint text hiển thị "Tối đa: {balance} đ"

2. **Field "Phương thức thanh toán"**:
   - [ ] Có 4 options: Tiền mặt, Chuyển khoản, Thẻ, Khác
   - [ ] Default: Tiền mặt
   - [ ] Required asterisk (*)

3. **Field "Ngày thanh toán"**:
   - [ ] Type = datetime-local
   - [ ] Default = thời điểm hiện tại
   - [ ] Required asterisk (*)

4. **Field "Ghi chú"**:
   - [ ] Textarea, 2 rows
   - [ ] Placeholder "Ghi chú về thanh toán..."
   - [ ] Không required

### Bước 4: Test validation
1. Để trống "Số tiền" → Submit
   - [ ] Lỗi validation hiển thị

2. Nhập số tiền > balance → Submit
   - [ ] Lỗi validation hiển thị

3. Nhập số tiền < 1 → Submit
   - [ ] Lỗi validation hiển thị

### Bước 5: Thanh toán một phần
1. Giả sử balance = 10.420.000 đ
2. Nhập số tiền = 5.000.000
3. Chọn phương thức: Chuyển khoản
4. Chọn ngày: Hôm nay
5. Ghi chú: "Thanh toán đợt 1"
6. Click "Xác nhận thanh toán"

**Kiểm tra sau submit**:
- [ ] Trang reload
- [ ] Thông báo success: "Đã ghi nhận thanh toán thành công"
- [ ] Card "Còn phải thu" cập nhật:
  - Số tiền = 5.420.000 đ
  - Text = "Chưa thanh toán đủ"
  - Màu = rose-600
- [ ] Nút "Thanh toán" VẪN hiển thị

### Bước 6: Thanh toán phần còn lại
1. Click nút "Thanh toán" lần nữa
2. Modal hiển thị:
   - Còn phải thu = 5.420.000 đ
   - Default amount = 5.420.000
3. Giữ nguyên → Click "Xác nhận thanh toán"

**Kiểm tra sau submit**:
- [ ] Trang reload
- [ ] Card "Còn phải thu":
  - Số tiền = 0 đ
  - Text = "Đã thanh toán đủ"
  - Màu = emerald-600 (xanh lá)
- [ ] Nút "Thanh toán" BIẾN MẤT (vì balance = 0)

### Bước 7: Test modal UX
1. Mở modal (với đơn còn nợ)
2. **Test close**:
   - [ ] Click overlay → modal đóng
   - [ ] Click nút X → modal đóng
   - [ ] Nhấn ESC → modal đóng
   - [ ] Click "Hủy" → modal đóng
3. **Test reopen**:
   - [ ] Click "Thanh toán" lại → modal mở bình thường

### Bước 8: Kiểm tra database
```sql
-- Kiểm tra payments table
SELECT * FROM payments WHERE payable_type = 'App\\Models\\Sale' ORDER BY id DESC LIMIT 5;

-- Verify fields
- code: PAY-000001, PAY-000002, ...
- direction: 'in'
- kind: 'sale_payment'
- amount: đúng số tiền đã nhập
- status: 'valid'
- created_by: user_id của người tạo

-- Kiểm tra sale đã cập nhật
SELECT id, code, total, paid_amount, balance, payment_status 
FROM sales 
WHERE id = {test_sale_id};

-- Verify:
- paid_amount = tổng amount của các payment
- balance = total - paid_amount
- payment_status = 'paid' nếu balance = 0, 'partial' nếu 0 < paid < total
```

### Bước 9: Test edge cases

**Đơn đã thanh toán đủ**:
1. Mở đơn có balance = 0
2. [ ] Nút "Thanh toán" KHÔNG hiển thị
3. [ ] Text "Đã thanh toán đủ" hiển thị
4. [ ] Số tiền màu xanh (emerald-600)

**Đơn chưa xác nhận**:
1. Tạo đơn mới (status = draft)
2. Mở đơn
3. [ ] balance = total (chưa trừ gì)
4. [ ] Nếu thử thanh toán → backend có thể cho phép hoặc không tùy business logic

**Đơn đã hủy**:
1. Hủy đơn (status = cancelled)
2. Mở đơn
3. [ ] Kiểm tra nút "Thanh toán" có hiển thị không
4. [ ] Nếu `$sale->status->isEffective()` = false → payment_status sẽ reset về 'unpaid'

## Troubleshooting

### Nút không hiển thị
```bash
# Clear cache
php artisan view:clear
php artisan config:clear

# Hard refresh browser
Ctrl + F5 (Windows/Linux)
Cmd + Shift + R (Mac)
```

### Modal không mở
1. Mở DevTools (F12)
2. Console tab
3. Kiểm tra lỗi JS
4. Verify function `openPaymentModal` đã được định nghĩa

### Submit không hoạt động
1. Check network tab
2. Verify route: `POST /sales/{id}/payments`
3. Check status code:
   - 302: Redirect thành công
   - 422: Validation lỗi
   - 500: Server error → check Laravel logs

### Validation lỗi không rõ
```bash
# Check logs
tail storage/logs/laravel.log
```

## Checklist tổng hợp

### UI/UX
- [ ] Nút hiển thị đúng điều kiện (balance > 0)
- [ ] Modal mở/đóng mượt mà
- [ ] Form fields đầy đủ, validation đúng
- [ ] Success message hiển thị
- [ ] Numbers format đúng (1.000.000 đ)
- [ ] Colors đúng semantic (đỏ = nợ, xanh = đủ)

### Functionality
- [ ] Thanh toán một phần hoạt động
- [ ] Thanh toán toàn bộ hoạt động
- [ ] Auto-update balance, payment_status
- [ ] Payment record tạo đúng
- [ ] Code generation tự động (PAY-XXXXXX)

### Data Integrity
- [ ] paid_amount = SUM(valid payments)
- [ ] balance = total - paid_amount
- [ ] payment_status logic đúng
- [ ] Customer_id được ghi nhận
- [ ] Created_by được ghi nhận

### Security
- [ ] Route protected bởi auth middleware
- [ ] Cannot pay > balance
- [ ] Cannot pay negative amount
- [ ] CSRF token included

## Kết quả mong đợi
✅ Tất cả checkboxes đều pass
✅ Không có lỗi console
✅ Không có lỗi Laravel logs
✅ Database consistent
✅ UX smooth, không có jank

## Báo lỗi
Nếu có lỗi, cung cấp:
1. Steps to reproduce
2. Screenshot/video nếu có
3. Browser console errors
4. Laravel logs (`storage/logs/laravel.log`)
5. Database state (sale + payments records)