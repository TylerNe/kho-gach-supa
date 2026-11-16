<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$count = \App\Models\Warehouse::count();
echo "Warehouses in database: $count\n";

if ($count > 0) {
    echo "\nExisting warehouses:\n";
    \App\Models\Warehouse::orderBy('id')->get()->each(function($w) {
        $default = $w->is_default ? 'DEFAULT' : '';
        echo "  [{$w->id}] {$w->code} - {$w->name} $default\n";
    });
} else {
    echo "\nNo warehouses found. Creating sample warehouses...\n";
    
    $warehouses = [
        ['code' => 'KHO-01', 'name' => 'Kho Chính', 'address' => 'Số 123 Đường ABC, Quận 1, TP.HCM', 'is_default' => true],
        ['code' => 'KHO-02', 'name' => 'Kho Phụ', 'address' => 'Số 456 Đường XYZ, Quận 2, TP.HCM', 'is_default' => false],
    ];
    
    foreach ($warehouses as $data) {
        \App\Models\Warehouse::create($data);
        echo "  ✓ Created: {$data['code']} - {$data['name']}\n";
    }
    
    echo "\nDone!\n";
}
