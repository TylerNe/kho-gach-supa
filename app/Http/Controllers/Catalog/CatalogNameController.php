<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\CatalogNameRequest;
use App\Services\Catalog\CatalogNames;
use App\Services\Catalog\ProductCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CatalogNameController extends Controller
{
    public function index(Request $request, string $kind, ProductCatalog $catalog)
    {
        Gate::authorize('manage-store');
        $table = $kind === 'groups' ? 'product_groups' : 'brands';
        return view('catalog.names', ['kind' => $kind, 'items' => $catalog->options($request->user()->store_id, $table)]);
    }

    public function store(CatalogNameRequest $request, string $kind, CatalogNames $names)
    {
        $item = $names->save($request->user()->store_id, $kind, $request->validated('name'));
        if ($request->expectsJson()) {
            return response()->json(['id' => $item->id, 'name' => $item->name], 201);
        }
        return back()->with('success', 'Đã tạo thành công.');
    }

    public function update(CatalogNameRequest $request, string $kind, string $item, CatalogNames $names)
    {
        $names->save($request->user()->store_id, $kind, $request->validated('name'), $item);
        return back()->with('success', 'Đã cập nhật thành công.');
    }

    public function destroy(Request $request, string $kind, string $item, CatalogNames $names)
    {
        $names->deactivate($request->user()->store_id, $kind, $item);
        return back()->with('success', 'Đã ngừng sử dụng.');
    }
}
