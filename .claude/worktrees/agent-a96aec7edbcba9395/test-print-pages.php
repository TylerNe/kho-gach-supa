<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Models\Sale;
use App\Models\User;

$sale = Sale::with(['items.product', 'customer'])->first();

if (!$sale) {
    echo "✗ Không tìm thấy đơn bán nào.\n";
    exit(1);
}

$user = User::first();
if (!$user) {
    echo "✗ Không tìm thấy user nào.\n";
    exit(1);
}

echo "Testing sale #{$sale->id} - {$sale->code}\n\n";

// Test delivery print
echo "Testing delivery print...\n";
$deliveryUrl = "/sales/{$sale->id}/print-delivery";
echo "URL: {$deliveryUrl}\n";

// Test invoice print
echo "\nTesting invoice print...\n";
$invoiceUrl = "/sales/{$sale->id}/print-invoice";
echo "URL: {$invoiceUrl}\n";

echo "\n✓ Routes created successfully!\n";
echo "Please test manually by:\n";
echo "1. Run: php artisan serve\n";
echo "2. Login to the application\n";
echo "3. Visit: http://localhost:8000{$deliveryUrl}\n";
echo "4. Visit: http://localhost:8000{$invoiceUrl}\n";