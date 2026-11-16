<?php

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class Suppliers
{
    public function listing(string $store)
    {
        Gate::authorize('access-store', $store);
        return DB::table('suppliers')->where('store_id', $store)->orderBy('name')->paginate(25);
    }

    public function find(string $store, string $id): object
    {
        Gate::authorize('access-store', $store);
        return DB::table('suppliers')->where('store_id', $store)->where('id', $id)->first() ?? abort(404);
    }

    public function save(string $store, array $data, ?string $id = null): string
    {
        Gate::authorize('access-store', $store);
        Gate::authorize('manage-store');
        $values = ['name' => trim($data['name']), 'phone' => $data['phone'] ?? null, 'address' => $data['address'] ?? null, 'updated_at' => now()];
        if ($id !== null) {
            $this->find($store, $id);
            DB::table('suppliers')->where('store_id', $store)->where('id', $id)->update($values);
        } else {
            $id = (string) Str::uuid();
            DB::table('suppliers')->insert($values + ['id' => $id, 'store_id' => $store, 'is_active' => true, 'created_at' => now()]);
        }
        return $id;
    }

    public function deactivate(string $store, string $id): void
    {
        Gate::authorize('manage-store');
        $this->find($store, $id);
        DB::table('suppliers')->where('store_id', $store)->where('id', $id)->update(['is_active' => false, 'updated_at' => now()]);
    }
}
