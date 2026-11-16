<?php

namespace App\Services\Catalog;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class ProductCatalog
{
    public function listing(string $store, array $filters)
    {
        Gate::authorize('access-store', $store);
        return DB::table('products')->where('store_id', $store)->select(['id', 'store_id', 'name', 'sku', 'is_active'])
            ->when($filters['q'] ?? null, function ($query, $term) {
                $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
                $pattern = "%{$term}%";
                $query->where(fn ($q) => $q->whereRaw("lower(name) like lower(?) escape '!'", [$pattern])->orWhereRaw("lower(sku) like lower(?) escape '!'", [$pattern])->orWhereRaw("lower(barcode) like lower(?) escape '!'", [$pattern]));
            })
            ->when($filters['group'] ?? null, fn ($q, $id) => $q->where('product_group_id', $id))
            ->when($filters['brand'] ?? null, fn ($q, $id) => $q->where('brand_id', $id))
            ->when(isset($filters['status']) && $filters['status'] !== '', fn ($q) => $q->where('is_active', $filters['status'] === '1'))
            ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();
    }

    public function find(string $store, string $id): object
    {
        Gate::authorize('access-store', $store);
        $query = DB::table('products')->where('store_id', $store)->where('id', $id);
        if (Gate::denies('manage-store')) $query->select(['id', 'store_id', 'name', 'sku', 'is_active']);
        return $query->first() ?? abort(404);
    }

    public function options(string $store, string $table)
    {
        Gate::authorize('access-store', $store);
        abort_unless(in_array($table, ['product_groups', 'brands'], true), 404);
        return DB::table($table)->where('store_id', $store)->orderBy('name')->get();
    }

    public function create(string $store, array $data): string
    {
        Gate::authorize('access-store', $store);
        Gate::authorize('manage-store');
        $id = (string) Str::uuid();
        try {
            DB::table('products')->insert($data + ['id' => $id, 'store_id' => $store, 'created_at' => now(), 'updated_at' => now()]);
        } catch (QueryException $exception) {
            $this->handleUniqueSku($exception);
        }
        return $id;
    }

    public function update(string $store, string $id, array $data): void
    {
        Gate::authorize('manage-store');
        $this->find($store, $id);
        try {
            DB::table('products')->where('store_id', $store)->where('id', $id)->update($data + ['updated_at' => now()]);
        } catch (QueryException $exception) {
            $this->handleUniqueSku($exception);
        }
    }

    private function handleUniqueSku(QueryException $exception): never
    {
        if (($exception->errorInfo[0] ?? null) === '23505' && str_contains($exception->getMessage(), 'products_store_id_sku_unique')) {
            throw ValidationException::withMessages(['sku' => 'SKU đã tồn tại trong cửa hàng.']);
        }
        throw $exception;
    }
}
