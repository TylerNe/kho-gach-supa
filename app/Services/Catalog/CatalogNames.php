<?php

namespace App\Services\Catalog;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class CatalogNames
{
    private function table(string $kind): string
    {
        return match ($kind) {
            'groups' => 'product_groups',
            'brands' => 'brands',
            default => abort(404),
        };
    }

    public function save(string $store, string $kind, string $name, ?string $id = null): object
    {
        Gate::authorize('access-store', $store);
        Gate::authorize('manage-store');
        $table = $this->table($kind);
        $name = trim($name);
        if ($name === '') {
            throw ValidationException::withMessages(['name' => 'Tên không được để trống.']);
        }
        $query = DB::table($table)->where('store_id', $store)->whereRaw('lower(trim(name)) = lower(?)', [$name]);
        if ($id) {
            $query->where('id', '!=', $id);
            abort_unless(DB::table($table)->where('store_id', $store)->where('id', $id)->exists(), 404);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages(['name' => 'Tên đã tồn tại trong cửa hàng.']);
        }
        try {
            if ($id) {
                DB::table($table)->where('store_id', $store)->where('id', $id)->update(['name' => $name, 'updated_at' => now()]);
            } else {
                $id = (string) Str::uuid();
                DB::table($table)->insert(['id' => $id, 'store_id' => $store, 'name' => $name, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) === '23505' && str_contains($exception->getMessage(), $table.'_store_name_unique')) {
                throw ValidationException::withMessages(['name' => 'Tên đã tồn tại trong cửa hàng.']);
            }
            throw $exception;
        }
        return DB::table($table)->where('store_id', $store)->where('id', $id)->first();
    }

    public function deactivate(string $store, string $kind, string $id): void
    {
        Gate::authorize('access-store', $store);
        Gate::authorize('manage-store');
        $table = $this->table($kind);
        $updated = DB::table($table)->where('store_id', $store)->where('id', $id)->update(['is_active' => false, 'updated_at' => now()]);
        abort_unless($updated, 404);
    }
}
