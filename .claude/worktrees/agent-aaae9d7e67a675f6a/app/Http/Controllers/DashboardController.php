<?php

namespace App\Http\Controllers;

use App\Enums\SaleStatus;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockLot;
use App\Models\Warehouse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $recentSales = Sale::with(['customer', 'warehouse'])
            ->latest('sold_at')
            ->limit(8)
            ->get();

        return view('dashboard', [
            'productCount' => Product::active()->count(),
            'warehouseCount' => Warehouse::where('is_active', true)->count(),
            'stockPieces' => (int) StockLot::sum('quantity'),
            'lowStockCount' => Product::active()->withSum('lots', 'quantity')->get()
                ->filter(fn (Product $product) => $product->isLowStock((int) $product->lots_sum_quantity))
                ->count(),
            'todaySales' => Sale::whereDate('sold_at', today())->whereIn('status', SaleStatus::effective())->sum('total'),
            'outstandingBalance' => Sale::whereIn('status', SaleStatus::effective())->sum('balance'),
            'recentSales' => $recentSales,
        ]);
    }
}