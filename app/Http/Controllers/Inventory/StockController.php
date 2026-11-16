<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\HistoryRequest;
use App\Services\Inventory\StockQueries;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StockController extends Controller
{
    public function index(Request $request, StockQueries $stock)
    {
        $owner = Gate::allows('manage-store');
        return view('inventory.stock', ['products' => $stock->listing($request->user()->store_id, $owner), 'owner' => $owner]);
    }

    public function history(HistoryRequest $request, string $product, StockQueries $stock)
    {
        $owner = Gate::allows('manage-store');
        [$item, $movements] = $stock->history($request->user()->store_id, $product, $owner, $request->validated());
        return view('inventory.history', ['product' => $item, 'movements' => $movements, 'owner' => $owner]);
    }
}
