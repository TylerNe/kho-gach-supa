<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Sale;
use App\Models\StoreSetting;

$sale = Sale::with(['customer', 'warehouse', 'items.product'])->first();

if (!$sale) {
    echo "✗ No sale found\n";
    exit(1);
}

$storeSettings = StoreSetting::pluck('value', 'key')->toArray();

echo "Sale: #{$sale->id} - {$sale->code}\n";
echo "Customer: {$sale->customer_name}\n";
echo "Items: {$sale->items->count()}\n";
echo "\nStore Settings:\n";
foreach ($storeSettings as $key => $value) {
    echo "  - {$key}: {$value}\n";
}

try {
    echo "\n✓ Testing delivery view compilation...\n";
    $deliveryView = view('sales.print-delivery', compact('sale', 'storeSettings'));
    echo "✓ Delivery view compiled successfully\n";
    
    echo "\n✓ Testing invoice view compilation...\n";
    $invoiceView = view('sales.print-invoice', compact('sale', 'storeSettings'));
    echo "✓ Invoice view compiled successfully\n";
    
    echo "\n✓ All views compiled successfully!\n";
    echo "\nPlease start the server and test manually:\n";
    echo "  php artisan serve\n";
    echo "  http://localhost:8000/sales/{$sale->id}/print-delivery\n";
    echo "  http://localhost:8000/sales/{$sale->id}/print-invoice\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}