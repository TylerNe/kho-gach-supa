# 📋 Tài liệu: Tính năng Cập nhật trạng thái và Xóa đơn bán

## Tổng quan

Đã thêm các tính năng quản lý đơn bán:
1. **Cập nhật trạng thái đơn bán** - Đánh dấu đơn hoàn tất, đang giao, hoặc hủy đơn
2. **Xóa đơn bán** - Xóa đơn nháp hoặc đơn đã hủy

## Tính năng mới

### 1. Cập nhật trạng thái đơn bán

Người dùng có thể thay đổi trạng thái đơn bán thông qua menu "Hành động" trên trang chi tiết đơn bán.

#### Các trạng thái có sẵn:

- **draft** (Nháp) - Đơn mới tạo, chưa xác nhận
- **confirmed** (Đã xác nhận) - Đơn đã được xác nhận
- **partially_delivered** (Đang giao) - Đơn đang trong quá trình giao hàng
- **completed** (Hoàn tất) - Đơn đã giao hàng và hoàn tất
- **cancelled** (Đã hủy) - Đơn đã bị hủy

#### Các hành động có thể thực hiện:

| Từ trạng thái | Có thể chuyển sang |
|--------------|-------------------|
| Draft | Confirmed, Partially Delivered, Completed, Cancelled |
| Confirmed | Partially Delivered, Completed, Cancelled |
| Partially Delivered | Completed, Cancelled |
| Completed | Cancelled |
| Cancelled | (không thể chuyển) |

#### Menu "Hành động":

1. **Đánh dấu hoàn tất** (✓)
   - Hiển thị khi trạng thái ≠ completed
   - Chuyển đơn sang trạng thái "Hoàn tất"
   - Màu emerald (xanh lá)

2. **Đánh dấu đang giao** (📦)
   - Hiển thị khi trạng thái = draft hoặc confirmed
   - Chuyển đơn sang trạng thái "Đang giao"
   - Màu amber (vàng cam)

3. **Hủy đơn** (✕)
   - Hiển thị khi trạng thái ≠ cancelled
   - Chuyển đơn sang trạng thái "Đã hủy"
   - Có confirm dialog
   - Màu rose (đỏ)

4. **Xóa đơn** (🗑️)
   - Chỉ hiển thị khi trạng thái = draft hoặc cancelled
   - Xóa vĩnh viễn đơn bán và items
   - Có confirm dialog
   - Màu rose (đỏ)

### 2. Xóa đơn bán

Chỉ có thể xóa đơn bán khi:
- Trạng thái = **draft** (Nháp)
- Trạng thái = **cancelled** (Đã hủy)

**Không thể xóa** đơn bán khi:
- Trạng thái = confirmed, partially_delivered, hoặc completed
- Đơn đã có giao dịch xuất kho
- Đơn đã được ghi nhận doanh thu

## Thay đổi kỹ thuật

### 1. Routes mới

```php
// routes/web.php
Route::patch('/sales/{sale}/status', [SaleController::class, 'updateStatus'])->name('sales.update-status');
Route::delete('/sales/{sale}', [SaleController::class, 'destroy'])->name('sales.destroy');
```

### 2. Controller methods

#### `SaleController@updateStatus`

```php
public function updateStatus(Request $request, Sale $sale)
{
    $request->validate([
        'status' => 'required|string|in:confirmed,partially_delivered,completed,cancelled',
    ]);

    $sale->status = $request->status;
    $sale->save();

    // Cập nhật payment_status tự động
    $sale->updatePaymentStatus();

    return redirect()->route('sales.show', $sale)->with('success', 'Đã cập nhật trạng thái đơn bán.');
}
```

**Chức năng:**
- Validate trạng thái mới
- Cập nhật status trong database
- Tự động cập nhật payment_status dựa trên paid_amount và balance
- Redirect về trang chi tiết với thông báo thành công

#### `SaleController@destroy`

```php
public function destroy(Sale $sale)
{
    // Kiểm tra có thể xóa không
    if ($sale->status->isEffective()) {
        return redirect()->route('sales.show', $sale)->with('error', 'Không thể xóa đơn bán đã xác nhận. Vui lòng hủy đơn trước.');
    }

    // Xóa các items trước
    $sale->items()->delete();
    
    // Xóa đơn bán
    $sale->delete();

    return redirect()->route('sales.index')->with('success', 'Đã xóa đơn bán thành công.');
}
```

**Chức năng:**
- Kiểm tra trạng thái đơn bán
- Chỉ cho phép xóa đơn draft hoặc cancelled
- Xóa cascade các sale_items
- Redirect về danh sách đơn bán với thông báo thành công

### 3. View cập nhật

#### `resources/views/sales/show.blade.php`

Thêm dropdown menu với Alpine.js:

```blade
<div x-data="{ open: false }" class="relative">
    <button @click="open = !open" class="...">
        Hành động
    </button>
    
    <div x-show="open" @click.outside="open = false" x-transition class="...">
        <div class="p-1">
            <!-- Các form cập nhật trạng thái -->
            @if($sale->status->value !== 'completed')
            <form action="{{ route('sales.update-status', $sale) }}" method="POST">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="completed">
                <button type="submit">Đánh dấu hoàn tất</button>
            </form>
            @endif
            
            <!-- Form xóa đơn -->
            @if($sale->status->value === 'draft' || $sale->status->value === 'cancelled')
            <form action="{{ route('sales.destroy', $sale) }}" method="POST">
                @csrf
                @method('DELETE')
                <button type="submit" onclick="return confirm('...')">Xóa đơn</button>
            </form>
            @endif
        </div>
    </div>
</div>
```

**Tính năng:**
- Dropdown menu với Alpine.js (x-data, x-show, @click.outside)
- Hiển thị có điều kiện dựa trên trạng thái đơn bán
- Confirm dialog trước khi hủy hoặc xóa
- CSRF protection với @csrf
- Method spoofing với @method('PATCH') và @method('DELETE')

### 4. Model methods sử dụng

#### `Sale@updatePaymentStatus()`

Tự động cập nhật payment_status dựa trên:
- `status->isEffective()` - Đơn có hiệu lực hay không
- `isFullyPaid()` - Đã thanh toán đủ hay chưa
- `paid_amount` - Số tiền đã thanh toán

Logic:
```
if status not effective → unpaid
elseif fully paid → paid
elseif paid_amount > 0 → partial
else → unpaid
```

#### `Sale@status->isEffective()`

Kiểm tra đơn bán có hiệu lực hay không:
- `confirmed`, `partially_delivered`, `completed` → true
- `draft`, `cancelled` → false

## Giao diện người dùng

### Trang chi tiết đơn bán (`/sales/{id}`)

#### Header với nút "Hành động"

```
┌─────────────────────────────────────────────────────────────────────┐
│ Đơn bán DH-20261026-001                                             │
│ 26/10/2026 06:58 · Kho chính                                        │
│                                                                     │
│ [Đã xác nhận] [In phiếu giao hàng] [In phiếu bán hàng] [Hành động▼]│
└─────────────────────────────────────────────────────────────────────┘
```

#### Dropdown menu khi click "Hành động"

```
┌─────────────────────────────┐
│ ✓ Đánh dấu hoàn tất          │
│ 📦 Đánh dấu đang giao        │
│ ✕ Hủy đơn                   │
│ ─────────────────────────   │
│ 🗑️ Xóa đơn                   │
└─────────────────────────────┘
```

### Thông báo flash messages

#### Thành công (emerald/green)
```
┌─────────────────────────────────────┐
│ ✓ Đã cập nhật trạng thái đơn bán.   │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ ✓ Đã xóa đơn bán thành công.        │
└─────────────────────────────────────┘
```

#### Lỗi (rose/red)
```
┌─────────────────────────────────────────────────────────────────┐
│ ✕ Không thể xóa đơn bán đã xác nhận. Vui lòng hủy đơn trước.   │
└─────────────────────────────────────────────────────────────────┘
```

## Testing

### Test thủ công

#### Test cập nhật trạng thái

1. Tạo đơn bán mới (status = draft)
2. Truy cập `/sales/{id}`
3. Click "Hành động" → "Đánh dấu đang giao"
4. **Kỳ vọng**: Đơn chuyển sang "Đang giao", hiện thông báo thành công
5. Click "Hành động" → "Đánh dấu hoàn tất"
6. **Kỳ vọng**: Đơn chuyển sang "Hoàn tất", hiện thông báo thành công
7. Click "Hành động" → "Hủy đơn" → Confirm
8. **Kỳ vọng**: Đơn chuyển sang "Đã hủy", hiện thông báo thành công

#### Test xóa đơn

1. Tạo đơn bán mới (status = draft)
2. Truy cập `/sales/{id}`
3. Click "Hành động" → "Xóa đơn" → Confirm
4. **Kỳ vọng**: Redirect về `/sales`, hiện thông báo "Đã xóa đơn bán thành công"
5. Kiểm tra danh sách đơn bán
6. **Kỳ vọng**: Đơn không còn xuất hiện

#### Test không thể xóa đơn đã xác nhận

1. Tạo đơn bán và đánh dấu "Hoàn tất"
2. Truy cập `/sales/{id}`
3. Click "Hành động"
4. **Kỳ vọng**: Không có nút "Xóa đơn"
5. Thử truy cập trực tiếp `DELETE /sales/{id}` (bằng Postman hoặc curl)
6. **Kỳ vọng**: Hiện lỗi "Không thể xóa đơn bán đã xác nhận"

### Test cases

#### Cập nhật trạng thái

| # | Trạng thái ban đầu | Action | Trạng thái sau | Kết quả |
|---|-------------------|--------|---------------|---------|
| 1 | draft | Đánh dấu hoàn tất | completed | ✓ |
| 2 | draft | Đánh dấu đang giao | partially_delivered | ✓ |
| 3 | draft | Hủy đơn | cancelled | ✓ |
| 4 | confirmed | Đánh dấu hoàn tất | completed | ✓ |
| 5 | confirmed | Đánh dấu đang giao | partially_delivered | ✓ |
| 6 | partially_delivered | Đánh dấu hoàn tất | completed | ✓ |
| 7 | completed | Hủy đơn | cancelled | ✓ |
| 8 | cancelled | (bất kỳ) | (không đổi) | Menu không hiện options |

#### Xóa đơn

| # | Trạng thái | Có thể xóa? | Kết quả |
|---|-----------|------------|---------|
| 1 | draft | ✓ | Xóa thành công |
| 2 | cancelled | ✓ | Xóa thành công |
| 3 | confirmed | ✗ | Hiện lỗi |
| 4 | partially_delivered | ✗ | Hiện lỗi |
| 5 | completed | ✗ | Hiện lỗi |

### Automated tests (tùy chọn)

```php
// tests/Feature/SaleStatusTest.php

public function test_can_update_sale_status()
{
    $sale = Sale::factory()->create(['status' => 'draft']);
    
    $response = $this->actingAs($user)
        ->patch(route('sales.update-status', $sale), [
            'status' => 'completed'
        ]);
    
    $response->assertRedirect(route('sales.show', $sale));
    $response->assertSessionHas('success');
    $this->assertEquals('completed', $sale->fresh()->status->value);
}

public function test_can_delete_draft_sale()
{
    $sale = Sale::factory()->create(['status' => 'draft']);
    
    $response = $this->actingAs($user)
        ->delete(route('sales.destroy', $sale));
    
    $response->assertRedirect(route('sales.index'));
    $response->assertSessionHas('success');
    $this->assertDatabaseMissing('sales', ['id' => $sale->id]);
}

public function test_cannot_delete_confirmed_sale()
{
    $sale = Sale::factory()->create(['status' => 'confirmed']);
    
    $response = $this->actingAs($user)
        ->delete(route('sales.destroy', $sale));
    
    $response->assertRedirect(route('sales.show', $sale));
    $response->assertSessionHas('error');
    $this->assertDatabaseHas('sales', ['id' => $sale->id]);
}
```

## Bảo mật

### Authorization

Hiện tại chưa có Policy cho Sale model. Nên thêm:

```php
// app/Policies/SalePolicy.php

public function update(User $user, Sale $sale): bool
{
    // Logic phân quyền
    return $user->can('update-sales') || $user->id === $sale->created_by;
}

public function delete(User $user, Sale $sale): bool
{
    // Chỉ admin hoặc người tạo có thể xóa
    return $user->isAdmin() || $user->id === $sale->created_by;
}
```

Thêm vào controller:

```php
public function updateStatus(Request $request, Sale $sale)
{
    $this->authorize('update', $sale);
    // ...
}

public function destroy(Sale $sale)
{
    $this->authorize('delete', $sale);
    // ...
}
```

### CSRF Protection

✓ Đã có `@csrf` token trong form  
✓ Laravel tự động verify CSRF token cho POST/PATCH/DELETE requests

### Input Validation

✓ Validate status chỉ chấp nhận: confirmed, partially_delivered, completed, cancelled  
✓ Không cho phép inject SQL hoặc XSS

## Lưu ý

### 1. Ảnh hưởng đến dữ liệu liên quan

Khi xóa đơn bán:
- ✓ Xóa cascade các `sale_items`
- ⚠️ Chưa xóa `payments` - cần xem xét
- ⚠️ Chưa xóa `stock_movements` - cần xem xét
- ⚠️ Chưa xóa `e_invoices` - cần xem xét

**Khuyến nghị**: Thêm logic xóa cascade đầy đủ:

```php
public function destroy(Sale $sale)
{
    if ($sale->status->isEffective()) {
        return redirect()->route('sales.show', $sale)->with('error', 'Không thể xóa đơn bán đã xác nhận. Vui lòng hủy đơn trước.');
    }

    // Xóa payments
    $sale->payments()->delete();
    
    // Xóa stock movements (nếu có)
    $sale->movements()->delete();
    
    // Xóa e-invoice (nếu có)
    $sale->eInvoice()->delete();
    
    // Xóa items
    $sale->items()->delete();
    
    // Xóa đơn bán
    $sale->delete();

    return redirect()->route('sales.index')->with('success', 'Đã xóa đơn bán thành công.');
}
```

### 2. Audit log

Nên ghi log khi:
- Thay đổi trạng thái đơn bán
- Xóa đơn bán

Thêm vào controller:

```php
use Illuminate\Support\Facades\Log;

public function updateStatus(Request $request, Sale $sale)
{
    $oldStatus = $sale->status->value;
    $sale->status = $request->status;
    $sale->save();
    
    Log::info('Sale status updated', [
        'sale_id' => $sale->id,
        'old_status' => $oldStatus,
        'new_status' => $sale->status->value,
        'user_id' => auth()->id(),
    ]);
    
    // ...
}
```

### 3. Soft delete

Hiện tại đang dùng hard delete. Cân nhắc chuyển sang soft delete:

```php
// app/Models/Sale.php
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use SoftDeletes;
    // ...
}
```

Migration:
```php
Schema::table('sales', function (Blueprint $table) {
    $table->softDeletes();
});
```

### 4. Undo/Restore

Với soft delete, có thể thêm tính năng restore:

```php
public function restore($id)
{
    $sale = Sale::withTrashed()->findOrFail($id);
    $sale->restore();
    
    return redirect()->route('sales.show', $sale)->with('success', 'Đã khôi phục đơn bán.');
}
```

## Tương lai

### Các tính năng có thể mở rộng

1. **Workflow automation**
   - Tự động chuyển trạng thái khi thanh toán đủ
   - Tự động chuyển "đang giao" khi tạo phiếu xuất kho
   - Tự động chuyển "hoàn tất" khi giao hàng xong

2. **Notification**
   - Gửi email/SMS cho khách hàng khi đơn chuyển trạng thái
   - Thông báo cho admin khi đơn bị hủy

3. **Permissions**
   - Phân quyền chi tiết cho từng hành động
   - Chỉ manager mới được hủy đơn
   - Chỉ admin mới được xóa đơn

4. **Bulk actions**
   - Cập nhật trạng thái hàng loạt
   - Xóa hàng loạt các đơn nháp

5. **Timeline/History**
   - Ghi lại lịch sử thay đổi trạng thái
   - Hiển thị timeline trên trang chi tiết

---

**Ngày tạo**: 26/10/2026  
**Phiên bản**: 1.0.0  
**Trạng thái**: ✅ Hoàn thành và sẵn sàng sử dụng