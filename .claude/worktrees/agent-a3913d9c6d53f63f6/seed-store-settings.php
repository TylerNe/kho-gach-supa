<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\StoreSetting;

$settings = [
    'store_name' => 'Cửa hàng Gạch Men Hoàng Phát',
    'store_address' => '123 Đường Lê Văn Việt, Quận 9, TP.HCM',
    'store_phone' => '028-1234-5678 / 0901-234-567',
    'store_tax_code' => '0123456789',
];

foreach ($settings as $key => $value) {
    StoreSetting::updateOrCreate(['key' => $key], ['value' => $value]);
    echo "✓ {$key}: {$value}\n";
}

echo "\n✓ Đã seed store settings thành công!\n";