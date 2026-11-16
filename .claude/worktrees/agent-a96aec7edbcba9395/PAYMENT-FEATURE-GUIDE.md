# Hướng dẫn tính năng Thanh toán đơn bán hàng

## Tổng quan
Tính năng cho phép ghi nhận thanh toán từ khách hàng cho đơn bán hàng, tự động cập nhật số tiền còn phải thu và trạng thái thanh toán.

## Giao diện

### Nút Thanh toán
- **Vị trí**: Card "Còn phải thu" trên trang chi tiết đơn bán (`/sales/{id}`)
- **Hiển thị khi**: `$sale->balance > 0` (còn nợ)
- **Màu sắc**: Xanh lá (emerald-500)
- **Icon**: Dollar sign circled

### Modal Thanh toán
Modal hiển thị khi click nút "Thanh toán" bao gồm:

#### 1. Thông tin đơn hàng (read-only)
- Mã đơn
- Tổng tiền
- Đã thanh toán
- Còn phải thu (highlighted màu đỏ)

#### 2. Form thanh toán
**Số tiền thanh toán** (required)
- Type: number
- Min: 1
- Max: `$sale->balance`
- Default: `$sale->balance` (toàn bộ số còn nợ)

**Phương thức thanh toán** (required)
- cash: Tiền mặt
- bank_transfer: Chuyển khoản
- card: Thẻ
- other: Khác

**Ngày thanh toán** (required)
- Type: datetime-local
- Default: Thời điểm hiện tại

**Ghi chú** (optional)
- Max: 500 ký tự

## Backend

### Controller
**File**: `app/Http/Controllers/SaleController.php`

**Method**: `storePayment(Request $request, Sale $sale)`

**Validation rules**:
```php
[
    'amount' => 'required|numeric|min:1|max:' . $sale->balance,
    'payment_method' => 'required|string|in:cash,bank_transfer,card,other',
    'paid_at' => 'required|date',
    'note' => 'nullable|string|max:500',
]
```

**Flow**:
1. Validate input
2. Generate payment code: `PAY-000001`, `PAY-000002`, ...
3. Get/Create PaymentMethod record
4. Create Payment record với:
   - `direction`: 'in' (thu tiền)
   - `kind`: PaymentKind::SalePayment
   - `customer_id`: từ sale
   - `payable_type`: Sale::class
   - `payable_id`: sale id
   - `status`: 'valid'
5. Call `$sale->updatePaymentStatus()` để cập nhật:
   - `paid_amount`: tổng các payment valid
   - `balance`: total - paid_amount
   - `payment_status`: unpaid/partial/paid
6. Commit transaction

### Route
```php
POST /sales/{sale}/payments
Name: sales.payments.store
Middleware: auth
```

### Models liên quan

**Payment** (`app/Models/Payment.php`)
- Polymorphic relation: `payable_type`, `payable_id`
- Belongs to: Customer, PaymentMethod, User (creator)
- Fields: code, direction, kind, amount, paid_at, reference, note, status

**Sale** (`app/Models/Sale.php`)
- Has many: payments
- Method: `updatePaymentStatus()` - tự động tính toán payment_status

**PaymentMethod** (`app/Models/PaymentMethod.php`)
- System-defined methods: cash, bank_transfer, card, other
- Seeder: `PaymentMethodSeeder`

## Cách sử dụng

### 1. Từ giao diện
1. Mở đơn bán: `/sales/{id}`
2. Kiểm tra card "Còn phải thu" → nếu > 0, nút "Thanh toán" sẽ hiển thị
3. Click "Thanh toán"
4. Modal mở ra, điền thông tin:
   - Số tiền (mặc định là số còn nợ, có thể giảm xuống)
   - Phương thức
   - Ngày thanh toán
   - Ghi chú (optional)
5. Click "Xác nhận thanh toán"
6. Hệ thống tự động:
   - Tạo payment record
   - Cập nhật `paid_amount`, `balance`, `payment_status` của sale
   - Reload trang với thông báo thành công

### 2. Từ API (nếu cần)
```bash
POST /sales/{sale_id}/payments
Content-Type: application/json
Authorization: Bearer {token}

{
  "amount": 1000000,
  "payment_method": "cash",
  "paid_at": "2026-10-26T14:30:00",
  "note": "Thanh toán đợt 1"
}
```

## Database

### Table: payments
Có sẵn trong migration `2026_10_25_000003_create_payment_tables.php`

Key fields:
- `code`: Mã thanh toán (unique)
- `direction`: 'in' hoặc 'out'
- `kind`: enum PaymentKind
- `payable_type`, `payable_id`: Polymorphic relation
- `payment_method_id`: FK to payment_methods
- `amount`: Số tiền
- `paid_at`: Thời điểm thanh toán
- `status`: 'valid' hoặc 'voided'

### Table: payment_methods
Có sẵn, cần seed data:
```bash
php artisan db:seed --class=PaymentMethodSeeder
```

## Testing

### Manual test
1. Tạo đơn bán mới với total > 0
2. Xác nhận đơn (status: confirmed)
3. Mở đơn `/sales/{id}`
4. Kiểm tra:
   - [ ] Card "Còn phải thu" hiển thị đúng số tiền
   - [ ] Nút "Thanh toán" xuất hiện (màu xanh)
   - [ ] Click nút → modal mở
   - [ ] Modal hiển thị đầy đủ thông tin đơn
   - [ ] Form có validation đúng
5. Thanh toán 50% số tiền:
   - Nhập amount = total / 2
   - Chọn method: Tiền mặt
   - Click "Xác nhận"
6. Kiểm tra sau thanh toán:
   - [ ] Trang reload với thông báo success
   - [ ] "Đã thanh toán" cập nhật đúng
   - [ ] "Còn phải thu" giảm xuống còn 50%
   - [ ] Status badge: "Thanh toán một phần"
   - [ ] Nút "Thanh toán" vẫn hiển thị
7. Thanh toán 50% còn lại
8. Kiểm tra:
   - [ ] "Còn phải thu" = 0
   - [ ] Status badge: "Đã thanh toán"
   - [ ] Nút "Thanh toán" biến mất

### Edge cases
- [ ] Không thể thanh toán > balance
- [ ] Không thể thanh toán < 1
- [ ] Đơn đã hủy không có nút thanh toán
- [ ] Modal đóng khi nhấn ESC hoặc click overlay
- [ ] Form validation chạy đúng

## Troubleshooting

### Lỗi "Route not found"
```bash
php artisan route:clear
php artisan route:cache
```

### Lỗi "Payment method not found"
```bash
php artisan db:seed --class=PaymentMethodSeeder
```

### Modal không mở
1. Check browser console có lỗi JS không
2. Kiểm tra Alpine.js đã load chưa
3. Hard refresh (Ctrl+F5)
4. Clear view cache:
```bash
php artisan view:clear
```

### Validation lỗi
- Kiểm tra `$sale->balance` đã được tính đúng chưa
- Verify payment_methods table có data
- Check database migration đã chạy đủ chưa

## Files đã thay đổi/tạo mới

### Created
1. `database/seeders/PaymentMethodSeeder.php`
2. `PAYMENT-FEATURE-GUIDE.md` (file này)

### Modified
1. `app/Http/Controllers/SaleController.php`
   - Added imports: Payment, PaymentMethod, PaymentKind, DB
   - Added method: `storePayment()`

2. `resources/views/sales/show.blade.php`
   - Added payment button trong card "Còn phải thu"
   - Added payment modal với form
   - Added JavaScript functions: `openPaymentModal()`, `closePaymentModal()`

3. `routes/web.php`
   - Added route: `POST /sales/{sale}/payments`

## Roadmap / Future enhancements

- [ ] Hiển thị lịch sử thanh toán trong trang chi tiết
- [ ] Cho phép void/hủy payment đã tạo
- [ ] Export payment history
- [ ] Gửi email xác nhận thanh toán
- [ ] Tích hợp với payment gateway
- [ ] Multi-currency support
- [ ] Payment reminder automation

## Changelog

### 2026-10-26
- ✅ Tạo nút "Thanh toán" trong card "Còn phải thu"
- ✅ Tạo modal thanh toán với form đầy đủ
- ✅ Implement `SaleController@storePayment`
- ✅ Thêm route `sales.payments.store`
- ✅ Tạo PaymentMethodSeeder
- ✅ Validation và error handling
- ✅ Auto-update payment_status sau thanh toán
- ✅ Modal UX: close on ESC, overlay click
- ✅ Documentation hoàn chỉnh