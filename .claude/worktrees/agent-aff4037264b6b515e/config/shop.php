<?php

/*
|--------------------------------------------------------------------------
| Cấu hình nghiệp vụ cửa hàng gạch
|--------------------------------------------------------------------------
| Các giá trị mặc định ở đây có thể bị ghi đè bởi bảng store_settings
| (Cài đặt trong giao diện) — xem App\Services\Settings.
*/

return [

    // Đơn vị tồn kho chuẩn: VIÊN (số nguyên). Mọi quy đổi thùng/m² xuất phát từ đây.
    'inventory' => [
        'allow_negative' => (bool) env('INVENTORY_ALLOW_NEGATIVE', false),
        'default_min_stock_boxes' => 10,
        'slow_moving_days' => 90,
    ],

    // Phương pháp giá vốn: bình quân gia quyền di động (moving weighted average).
    'costing_method' => 'moving_average',

    'tax' => [
        'rates' => [0, 5, 8, 10],
        'default_rate' => 10,
    ],

    'currency' => [
        'symbol' => '₫',
        'decimals' => 0,
    ],

    'backup' => [
        'mysqldump_path' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump'),
        'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 30),
        'disk_path' => storage_path('app/backups'),
    ],

    'uploads' => [
        'image_max_kb' => 2048,
        'image_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
    ],
];
