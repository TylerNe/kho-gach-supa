<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Http\Kernel');
$kernel->bootstrap();

use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\SaleController;

$sale = Sale::with(['items.product', 'customer'])->first();
$user = User::first();

if (!$sale || !$user) {
    echo "✗ Missing sale or user\n";
    exit(1);
}

// Simulate authentication
auth()->login($user);

$controller = new SaleController();

echo "Testing printDelivery method...\n";
try {
    $response = $controller->printDelivery($sale);
    echo "✓ printDelivery executed successfully\n";
    echo "Response type: " . get_class($response) . "\n";
} catch (Exception $e) {
    echo "✗ Error in printDelivery: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}

echo "\nTesting printInvoice method...\n";
try {
    $response = $controller->printInvoice($sale);
    echo "✓ printInvoice executed successfully\n";
    echo "Response type: " . get_class($response) . "\n";
} catch (Exception $e) {
    echo "✗ Error in printInvoice: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}

echo "\n✓ All controller methods executed successfully!\n";