<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\ProductRequest;
use App\Services\Catalog\ProductCatalog;
use App\Services\Catalog\ProductImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function index(Request $request, ProductCatalog $catalog)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:255'], 'group' => ['nullable', 'uuid'], 'brand' => ['nullable', 'uuid'], 'status' => ['nullable', 'in:0,1']]);
        $store = $request->user()->store_id;
        return view('catalog.index', ['products' => $catalog->listing($store, $filters), 'groups' => $catalog->options($store, 'product_groups'), 'brands' => $catalog->options($store, 'brands')]);
    }

    public function create(Request $request, ProductCatalog $catalog)
    {
        Gate::authorize('manage-store');
        return $this->form($request, $catalog);
    }

    public function store(ProductRequest $request, ProductCatalog $catalog)
    {
        $id = $catalog->create($request->user()->store_id, $request->validated());
        return redirect()->route('catalog.products.edit', $id)->with('success', 'Đã tạo sản phẩm.');
    }

    public function edit(Request $request, string $product, ProductCatalog $catalog)
    {
        Gate::authorize('manage-store');
        return $this->form($request, $catalog, $catalog->find($request->user()->store_id, $product));
    }

    public function update(ProductRequest $request, string $product, ProductCatalog $catalog)
    {
        $catalog->update($request->user()->store_id, $product, $request->validated());
        return redirect()->route('catalog.products.edit', $product)->with('success', 'Đã lưu sản phẩm.');
    }

    private function form(Request $request, ProductCatalog $catalog, ?object $product = null)
    {
        $store = $request->user()->store_id;
        return view('catalog.form', ['product' => $product, 'groups' => $catalog->options($store, 'product_groups'), 'brands' => $catalog->options($store, 'brands'), 'images' => $product ? app(ProductImages::class)->all($store, $product->id) : collect()]);
    }
}
