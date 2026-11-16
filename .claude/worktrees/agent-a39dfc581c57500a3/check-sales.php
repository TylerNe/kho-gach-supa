<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$productsCount = App\Models\Product::count();
$warehousesCount = App\Models\Warehouse::count();
$customersCount = App\Models\Customer::count();
$usersCount = App\Models\User::count();

echo "Products: {$productsCount}\n";
echo "Warehouses: {$warehousesCount}\n";
echo "Customers: {$customersCount}\n";
echo "Users: {$usersCount}\n\n";

$salesCount = App\Models\Sale::count();
echo "Total sales: {$salesCount}\n";

if ($salesCount > 0) {
    $sale = App\Models\Sale::with(['items.product', 'customer'])->first();
    echo "First sale code: {$sale->code}\n";
    echo "Customer: {$sale->customer_name}\n";
    echo "Items: {$sale->items->count()}\n";
    echo "Total: " . number_format($sale->total, 0, ',', '.') . " VND\n";
}