# 🧪 Hướng dẫn kiểm thử nhanh - Tính năng In phiếu

## Bước 1: Đảm bảo database đã có migration

```bash
php artisan migrate:status
```

Kiểm tra xem migration `add_delivery_fields_to_sales` đã được chạy chưa.

Nếu chưa:
```bash
php artisan migrate
```

## Bước 2: Đảm bảo có dữ liệu test

### Tạo đơn bán test (nếu chưa có)

```bash
php artisan tinker
```

```php
// Tạo khách hàng
$customer = \App\Models\Customer::create([
    'name' => 'Nguyễn Văn Test',
    'phone' => '0901234567',
    'address' => '123 Test Street, Q1, HCMC',
]);

// Tạo warehouse (nếu chưa có)
$warehouse = \App\Models\Warehouse::firstOrCreate(['code' => 'KHO-01'], [
    'name' => 'Kho chính',
    'status' => 'active',
]);

// Tạo sản phẩm test (nếu chưa có)
$product = \App\Models\Product::create([
    'sku' => 'TEST-001',
    'name' => 'Gạch Test 60x60',
    'size' => '60x60',
    'pieces_per_box' => 10,
    'm2_per_box' => 2.0,
]);

// Tạo đơn bán
$sale = \App\Models\Sale::create([
    'code' => 'DH-TEST-' . now()->format('YmdHis'),
    'customer_id' => $customer->id,
    'customer_name' => $customer->name,
    'customer_phone' => $customer->phone,
    'customer_address' => $customer->address,
    'warehouse_id' => $warehouse->id,
    'sold_at' => now(),
    'delivery_address' => '456 Delivery Address, Q3, HCMC',
    'construction_site' => 'Công trình Test Tower',
    'scheduled_delivery_at' => now()->addDays(3),
    'delivery_note' => 'Gọi trước 30 phút khi giao hàng',
    'subtotal' => 1000000,
    'discount_amount' => 50000,
    'shipping_fee' => 0,
    'tax_rate' => 10,
    'tax_amount' => 95000,
    'total' => 1045000,
    'paid_amount' => 500000,
    'balance' => 545000,
    'status' => 'completed',
    'payment_status' => 'partial',
]);

// Tạo sale item
\App\Models\SaleItem::create([
    'sale_id' => $sale->id,
    'product_id' => $product->id,
    'product_sku' => $product->sku,
    'product_name' => $product->name,
    'quantity' => 100, // 100 viên = 10 thùng
    'billed_quantity' => 10,
    'unit' => 'box',
    'unit_price' => 100000, // 100k/thùng
    'line_total' => 1000000,
    'shade_code' => 'S1',
    'lot_code' => 'LOT-2024-01',
    'caliber_code' => 'C1',
]);

// Tạo payment method (nếu chưa có)
$paymentMethod = \App\Models\PaymentMethod::firstOrCreate(['code' => 'CASH'], [
    'name' => 'Tiền mặt',
    'is_active' => true,
]);

// Tạo payment
\App\Models\Payment::create([
    'sale_id' => $sale->id,
    'payment_method_id' => $paymentMethod->id,
    'amount' => 500000,
    'paid_at' => now(),
    'note' => 'Thanh toán đợt 1',
]);

echo "✅ Đã tạo đơn bán test: {$sale->code}\n";
echo "URL: /sales/{$sale->id}\n";
```

## Bước 3: Kiểm tra routes

```bash
php artisan route:list --name=sales.print
```

Kết quả mong đợi:
```
GET|HEAD  sales/{sale}/print-delivery  .... sales.print-delivery › SaleController@printDelivery
GET|HEAD  sales/{sale}/print-invoice   .... sales.print-invoice › SaleController@printInvoice
```

## Bước 4: Khởi động server

```bash
php artisan serve
```

Hoặc nếu đang dùng Laravel Herd, Valet, hoặc XAMPP thì không cần.

## Bước 5: Test trên trình duyệt

### 5.1. Đăng nhập
Truy cập: `http://localhost:8000/login`

### 5.2. Vào danh sách đơn bán
Truy cập: `http://localhost:8000/sales`

### 5.3. Mở đơn bán test
Click vào đơn bán vừa tạo

### 5.4. Kiểm tra nút in
Trên trang chi tiết đơn bán, bạn sẽ thấy 2 nút:
- **In phiếu giao hàng** (màu xanh sky)
- **In phiếu bán hàng** (màu cam)

### 5.5. Test In phiếu giao hàng

1. Click "In phiếu giao hàng"
2. Trang mới mở với phiếu giao hàng
3. **Kiểm tra các điểm sau:**
   - [ ] Thông tin cửa hàng có đầy đủ?
   - [ ] Thông tin khách hàng đúng?
   - [ ] Địa chỉ giao hàng hiển thị (456 Delivery Address...)?
   - [ ] Tên công trình hiển thị (Công trình Test Tower)?
   - [ ] Ngày giao dự kiến hiển thị?
   - [ ] Ghi chú giao hàng hiển thị (Gọi trước 30 phút...)?
   - [ ] Sản phẩm: mã TEST-001, tên "Gạch Test 60x60"?
   - [ ] Số lượng: 10 Thùng (100 viên)?
   - [ ] Diện tích: 20,00 m²?
   - [ ] Màu/Lô/Sắc độ: S1 / LOT-2024-01 / C1?
   - [ ] Tổng số thùng: 10 Thùng?
   - [ ] Tổng diện tích: 20,00 m²?
   - [ ] **KHÔNG có giá bán**?
   - [ ] Có khu vực ký tên?

4. **Nhấn Ctrl+P (hoặc Cmd+P trên Mac)**
5. **Kiểm tra Print Preview:**
   - [ ] Nút "In phiếu" và "Quay lại" biến mất?
   - [ ] Khổ giấy A4 dọc?
   - [ ] Lề đủ rộng (không bị cắt)?
   - [ ] Không có chữ "null" hay lỗi hiển thị?

6. **Thử lưu PDF:**
   - Chọn "Save as PDF"
   - Lưu file
   - Mở file PDF → kiểm tra lại

7. **Quay lại đơn hàng**
   - Click "Quay lại đơn hàng"
   - Quay về trang chi tiết đơn bán

### 5.6. Test In phiếu bán hàng

1. Click "In phiếu bán hàng"
2. Trang mới mở với phiếu bán hàng
3. **Kiểm tra các điểm sau:**
   - [ ] Thông tin cửa hàng và khách hàng đầy đủ?
   - [ ] Mã đơn hiển thị đúng?
   - [ ] Ngày bán đúng?
   - [ ] Sản phẩm: mã, tên, số lượng, đơn vị?
   - [ ] Đơn giá: 100.000 đ?
   - [ ] Thành tiền: 1.000.000 đ?
   - [ ] Tạm tính: 1.000.000 đ?
   - [ ] Giảm giá: 50.000 đ?
   - [ ] Phí vận chuyển: 0 đ?
   - [ ] Thuế (10%): 95.000 đ?
   - [ ] Tổng cộng: 1.045.000 đ?
   - [ ] Đã thanh toán: 500.000 đ?
   - [ ] Còn phải thu: 545.000 đ?
   - [ ] Lịch sử thanh toán hiển thị: ngày, phương thức "Tiền mặt", số tiền 500.000 đ, ghi chú "Thanh toán đợt 1"?
   - [ ] Có khu vực ký tên?

4. **Nhấn Ctrl+P**
5. **Kiểm tra Print Preview:**
   - [ ] Nút biến mất?
   - [ ] Khổ A4 dọc?
   - [ ] Lề đủ rộng?
   - [ ] Tất cả số tiền định dạng đúng (dấu chấm phân cách nghìn)?

6. **Thử lưu PDF**

## Bước 6: Test trên điện thoại (tùy chọn)

### 6.1. Tìm IP của máy

Windows:
```bash
ipconfig
```

Tìm dòng "IPv4 Address" (ví dụ: 192.168.1.100)

### 6.2. Mở trên điện thoại

Đảm bảo điện thoại và máy tính cùng mạng WiFi.

Truy cập: `http://192.168.1.100:8000/sales`

### 6.3. Test in từ điện thoại

1. Mở đơn bán
2. Click "In phiếu giao hàng"
3. Trang mở đúng trên mobile
4. Click nút "In phiếu"
5. Chọn máy in hoặc "Save as PDF"
6. Kiểm tra file PDF

## Bước 7: Test authorization

### 7.1. Test khi chưa đăng nhập

1. Logout
2. Truy cập trực tiếp: `http://localhost:8000/sales/1/print-delivery`
3. **Kết quả mong đợi:** Chuyển hướng về trang login

### 7.2. Test quyền truy cập

Nếu hệ thống có phân quyền:
1. Đăng nhập bằng user không có quyền
2. Thử truy cập phiếu in của đơn không thuộc quyền
3. **Kết quả mong đợi:** Lỗi 403 Forbidden

## Bước 8: Test nhiều items

### 8.1. Tạo đơn bán có nhiều items

```bash
php artisan tinker
```

```php
$sale = \App\Models\Sale::latest()->first();

// Thêm 10 items nữa
for ($i = 2; $i <= 11; $i++) {
    \App\Models\SaleItem::create([
        'sale_id' => $sale->id,
        'product_id' => $sale->items->first()->product_id,
        'product_sku' => "TEST-00{$i}",
        'product_name' => "Gạch Test 60x60 - Mẫu {$i}",
        'quantity' => 100,
        'billed_quantity' => 10,
        'unit' => 'box',
        'unit_price' => 100000,
        'line_total' => 1000000,
    ]);
}

echo "✅ Đã thêm 10 items vào đơn {$sale->code}\n";
```

### 8.2. In phiếu có nhiều items

1. Mở lại đơn bán
2. Click "In phiếu giao hàng"
3. **Kiểm tra:**
   - [ ] Tất cả 11 items hiển thị đầy đủ?
   - [ ] Không có items bị tràn ra ngoài trang?
   - [ ] Tiêu đề bảng lặp lại ở trang 2 (nếu có)?
   - [ ] Tổng số thùng = 110 Thùng?
   - [ ] Tổng diện tích = 220,00 m²?

4. Nhấn Ctrl+P
5. **Kiểm tra Print Preview có 2 trang**
6. **Kiểm tra ngắt trang hợp lý**

## Bước 9: Cleanup (sau khi test xong)

### Xóa dữ liệu test

```bash
php artisan tinker
```

```php
// Xóa đơn bán test
\App\Models\Sale::where('code', 'like', 'DH-TEST-%')->delete();

// Xóa khách hàng test
\App\Models\Customer::where('name', 'like', '%Test%')->delete();

echo "✅ Đã xóa dữ liệu test\n";
```

## Checklist tổng hợp

### Phiếu giao hàng
- [ ] Thông tin cửa hàng đầy đủ
- [ ] Thông tin khách hàng đầy đủ
- [ ] Địa chỉ giao hàng riêng hiển thị (nếu có)
- [ ] Tên công trình hiển thị (nếu có)
- [ ] Ngày giao dự kiến hiển thị (nếu có)
- [ ] Ghi chú giao hàng hiển thị (nếu có)
- [ ] Danh sách sản phẩm đầy đủ
- [ ] Màu sắc, lô, sắc độ hiển thị (nếu có)
- [ ] Số lượng theo thùng và viên đúng
- [ ] Diện tích m² tính đúng
- [ ] Tổng số thùng đúng
- [ ] Tổng diện tích đúng
- [ ] **KHÔNG có giá bán**
- [ ] Khu vực ký tên đủ chỗ
- [ ] Nút ẩn khi in
- [ ] In được trên A4
- [ ] Lưu được PDF

### Phiếu bán hàng
- [ ] Thông tin cửa hàng và khách hàng đầy đủ
- [ ] Mã đơn và ngày bán đúng
- [ ] Danh sách sản phẩm đầy đủ với giá
- [ ] Tạm tính đúng
- [ ] Chiết khấu đúng
- [ ] Phí vận chuyển đúng
- [ ] Thuế đúng
- [ ] Tổng cộng đúng
- [ ] Đã thanh toán đúng
- [ ] Còn phải thu đúng
- [ ] Lịch sử thanh toán hiển thị đầy đủ
- [ ] Khu vực ký tên đủ chỗ
- [ ] Nút ẩn khi in
- [ ] In được trên A4
- [ ] Lưu được PDF
- [ ] Nhiều items vẫn ngắt trang đẹp

### Authorization
- [ ] Chưa đăng nhập không xem được
- [ ] Không xem được phiếu của đơn không thuộc quyền

### Cross-browser (tùy chọn)
- [ ] Chrome/Edge: OK
- [ ] Firefox: OK
- [ ] Safari: OK
- [ ] Mobile: OK

## Nếu gặp lỗi

Xem file `DEPLOYMENT-NOTES-PRINT-FEATURES.md` phần **Troubleshooting**.

---

**Chúc kiểm thử thành công! 🎉**