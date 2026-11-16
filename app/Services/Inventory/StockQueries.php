<?php

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class StockQueries
{
    private function authorize(string $store): void
    {
        Gate::authorize('access-store', $store);
        Gate::authorize('manage-purchase-draft');
    }

    public function listing(string $store, bool $owner)
    {
        $this->authorize($store);
        if ($owner) Gate::authorize('manage-store');
        $latest = DB::table('stock_movements')->where('store_id', $store)->select('product_id')->selectRaw('MAX(sequence_no) as sequence_no')->groupBy('product_id');
        $fields = ['p.id', 'p.name', 'p.sku', 'p.minimum_stock', 'm.quantity_after_m2'];
        if ($owner) array_push($fields, 'm.average_cost_after', 'm.value_after');
        return DB::table('products as p')->leftJoinSub($latest, 'latest', fn ($join) => $join->on('latest.product_id', '=', 'p.id'))
            ->leftJoin('stock_movements as m', function ($join) use ($store) { $join->on('m.product_id', '=', 'p.id')->on('m.sequence_no', '=', 'latest.sequence_no')->where('m.store_id', '=', $store); })
            ->where('p.store_id', $store)->select($fields)->orderBy('p.name')->paginate(25);
    }

    public function history(string $store, string $productId, bool $owner, array $filters): array
    {
        $this->authorize($store);
        if ($owner) Gate::authorize('manage-store');
        $product = DB::table('products')->where('store_id', $store)->where('id', $productId)->select('id', 'name', 'sku')->first() ?? abort(404);
        $fields = ['id', 'product_id', 'movement_type', 'sequence_no', 'quantity_delta_m2', 'quantity_before_m2', 'quantity_after_m2', 'reason', 'created_at'];
        if ($owner) array_push($fields, 'value_delta', 'value_before', 'value_after', 'average_cost_before', 'average_cost_after');
        $query = DB::table('stock_movements')->where('store_id', $store)->where('product_id', $productId)->select($fields);
        if (! empty($filters['from'])) $query->where('created_at', '>=', \Carbon\Carbon::parse($filters['from'], 'Asia/Ho_Chi_Minh')->startOfDay()->format('Y-m-d H:i:sP'));
        if (! empty($filters['to'])) $query->where('created_at', '<', \Carbon\Carbon::parse($filters['to'], 'Asia/Ho_Chi_Minh')->addDay()->startOfDay()->format('Y-m-d H:i:sP'));
        if (! empty($filters['type'])) $query->where('movement_type', $filters['type']);
        return [$product, $query->orderByDesc('sequence_no')->paginate(25)->withQueryString()];
    }
}
