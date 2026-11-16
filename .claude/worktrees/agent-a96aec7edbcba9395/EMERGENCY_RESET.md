# 🚨 Emergency Reset Feature

## Overview
Feature xóa toàn bộ dữ liệu hệ thống với xác thực password.

## How to Use

1. **Access**: Click vào User dropdown menu (top right)
2. **Button**: Click "🚨 Emergency Reset" (màu đỏ)
3. **Modal**: Nhập password của tài khoản hiện tại
4. **Confirm**: Click "Reset All Data"
5. **Double Confirm**: Browser sẽ hiển thị confirmation dialog cuối cùng

## Security

- ✅ **Password Verification**: Yêu cầu nhập password của user hiện tại
- ✅ **Double Confirmation**: Browser confirm dialog trước khi submit
- ✅ **Auth Required**: Chỉ user đã login mới thấy nút
- ✅ **Transaction Safety**: Toàn bộ deletion trong DB transaction

## What Gets Deleted

### Transactional Data (23 tables):
1. Payments
2. Sales Return Items → Sales Returns
3. Sales Quote Items → Sales Quotes
4. Sale Items → Sales
5. Purchase Order Items → Purchase Orders
6. Stock Adjustment Items → Stock Adjustments
7. Stock Movements
8. Stock Lots
9. Expense Categories → Expenses
10. E-Invoices
11. Audit Logs

### Master Data:
12. Products
13. Product Categories
14. Customers
15. Suppliers
16. Warehouses
17. Payment Methods

### What DOESN'T Get Deleted:
- ✅ Users (bảng `users` không bị xóa)
- ✅ Store Settings
- ✅ Document Sequences

## Technical Details

### Files Modified:
- `app/Http/Controllers/EmergencyController.php` - Controller xử lý logic
- `routes/web.php` - Route: `POST /emergency/reset`
- `resources/views/layouts/navigation.blade.php` - UI button & modal

### Deletion Order (Respects Foreign Keys):
```php
// Child tables first (have foreign keys)
DB::table('payments')->delete();
DB::table('sales_return_items')->delete();
DB::table('sales_returns')->delete();
// ... more children

// Parent tables last
DB::table('products')->delete();
DB::table('customers')->delete();
DB::table('warehouses')->delete();
```

### Transaction Safety:
```php
DB::beginTransaction();
try {
    // Delete all data...
    DB::commit();
} catch (\Exception $e) {
    DB::rollBack();
    return back()->with('error', 'Failed: ' . $e->getMessage());
}
```

## Testing

Test với seeded data:
```bash
# Seed data test
php artisan db:seed --class=DatabaseSeeder

# Test emergency reset qua UI
# Login → User dropdown → Emergency Reset
# Password: Admin@123456

# Verify data đã bị xóa
php artisan tinker
>>> \App\Models\Sale::count(); // Should be 0
>>> \App\Models\Customer::count(); // Should be 0
```

## UI Preview

### Button Location:
```
Top Navigation Bar
  → User Dropdown (top right)
    → Profile
    → 🚨 Emergency Reset (RED)
    → Log Out
```

### Modal Design:
- Dark slate backdrop với blur effect
- White rounded modal với red accent
- Warning icon & message
- Password input field
- Cancel (gray) & Reset (red) buttons

## Use Cases

1. **Development/Testing**: Clear test data nhanh
2. **Demo Reset**: Reset hệ thống trước demo
3. **Fresh Start**: Xóa toàn bộ data để bắt đầu lại
4. **Data Migration**: Clear old data trước khi import mới

## Warning

⚠️ **THIS ACTION CANNOT BE UNDONE!**

- Backup database trước khi sử dụng trong production
- Không có recycle bin hoặc undo
- Tất cả dữ liệu sẽ bị xóa vĩnh viễn
- Users table được giữ lại để có thể login lại

## Backup Before Reset

```bash
# MySQL dump
mysqldump -u username -p database_name > backup_$(date +%Y%m%d_%H%M%S).sql

# Or use Laravel backup package
php artisan backup:run
```