<?php

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Adjustments
{
    public const TYPES = ['opening' => 'Tồn đầu kỳ', 'increase' => 'Điều chỉnh tăng', 'decrease' => 'Điều chỉnh giảm', 'damage' => 'Hư hỏng'];

    public function __construct(private Ledger $ledger) {}

    private function authorize(string $store): void
    {
        Gate::authorize('access-store', $store);
        Gate::authorize('manage-store');
    }

    public function listing(string $store)
    {
        $this->authorize($store);
        return DB::table('stock_adjustments')->where('store_id', $store)->orderByDesc('created_at')->orderBy('id')->paginate(25);
    }

    public function find(string $store, string $id, bool $lock = false): object
    {
        $this->authorize($store);
        $query = DB::table('stock_adjustments')->where('store_id', $store)->where('id', $id);
        return ($lock ? $query->lockForUpdate() : $query)->first() ?? abort(404);
    }

    public function lines(string $store, string $id)
    {
        $this->find($store, $id);
        return DB::table('stock_adjustment_lines as l')->join('products as p', fn ($join) => $join->on('p.id', '=', 'l.product_id')->on('p.store_id', '=', 'l.store_id'))->where('l.store_id', $store)->where('l.adjustment_id', $id)->select('l.*', 'p.name', 'p.sku')->orderBy('l.product_id')->get();
    }

    public function products(string $store)
    {
        $this->authorize($store);
        return DB::table('products')->where('store_id', $store)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku']);
    }

    public function save(string $store, string $actor, array $data, ?string $id = null): string
    {
        $this->authorize($store);
        if (! isset(self::TYPES[$data['adjustment_type']])) $this->invalid('adjustment_type', 'Loại điều chỉnh không hợp lệ.');
        $reason = trim($data['reason']);
        if ($reason === '') $this->invalid('reason', 'Vui lòng nhập lý do.');
        return DB::transaction(function () use ($store, $actor, $data, $id, $reason) {
            $values = ['adjustment_type' => $data['adjustment_type'], 'reason' => $reason, 'updated_at' => now()];
            if ($id !== null) {
                $header = $this->draft($store, $id);
                if ($header->adjustment_type !== $data['adjustment_type'] && DB::table('stock_adjustment_lines')->where('store_id', $store)->where('adjustment_id', $id)->exists()) $this->invalid('adjustment_type', 'Bỏ các dòng trước khi đổi loại phiếu.');
                DB::table('stock_adjustments')->where('store_id', $store)->where('id', $id)->update($values);
                return $id;
            }
            $id = (string) Str::uuid();
            DB::table('stock_adjustments')->insert($values + ['id' => $id, 'store_id' => $store, 'status' => 'draft', 'count_id' => null, 'created_by' => $actor, 'created_at' => now()]);
            return $id;
        });
    }

    public function saveLine(string $store, string $id, array $data): void
    {
        $this->authorize($store);
        DB::transaction(function () use ($store, $id, $data) {
            $header = $this->draft($store, $id);
            $product = DB::table('products')->where('store_id', $store)->where('id', $data['product_id'])->where('is_active', true)->first(['id']);
            if (! $product) $this->invalid('product_id', 'Sản phẩm không tồn tại hoặc đã ngừng hoạt động.');
            $quantity = Decimal::input($data['quantity_m2'], 20, 4, 'quantity_m2', true);
            $direction = in_array($header->adjustment_type, ['opening', 'increase'], true) ? 'in' : 'out';
            $cost = ($data['unit_cost'] ?? null) === null || $data['unit_cost'] === '' ? null : Decimal::input($data['unit_cost'], 28, 8, 'unit_cost');
            $zero = (bool) ($data['zero_cost_confirmed'] ?? false);
            if ($direction === 'out' && ($cost !== null || $zero)) $this->invalid('unit_cost', 'Điều chỉnh giảm không nhận giá vốn nhập tay.');
            if ($cost !== null && bccomp($cost, '0', 8) === 0 && ! $zero) $this->invalid('zero_cost_confirmed', 'Vui lòng xác nhận giá vốn bằng 0.');
            DB::table('stock_adjustment_lines')->updateOrInsert(['store_id' => $store, 'adjustment_id' => $id, 'product_id' => $product->id], $this->lineValues($store, $id, $product->id, $direction, $quantity, $cost, $zero));
        });
    }

    private function lineValues(string $store, string $id, string $product, string $direction, string $quantity, ?string $cost, bool $zero): array
    {
        $old = DB::table('stock_adjustment_lines')->where('store_id', $store)->where('adjustment_id', $id)->where('product_id', $product)->first();
        return ['id' => $old->id ?? (string) Str::uuid(), 'direction' => $direction, 'quantity_m2' => $quantity, 'unit_cost' => $cost, 'zero_cost_confirmed' => $zero, 'created_at' => $old->created_at ?? now(), 'updated_at' => now()];
    }

    public function deleteLine(string $store, string $id, string $line): void
    {
        DB::transaction(function () use ($store, $id, $line) {
            $this->draft($store, $id);
            abort_unless(DB::table('stock_adjustment_lines')->where('store_id', $store)->where('adjustment_id', $id)->where('id', $line)->delete(), 404);
        });
    }

    public function baseline(string $store, string $id): string
    {
        $header = $this->find($store, $id);
        return $this->payloadHash($header, $this->lines($store, $id));
    }

    private function payloadHash(object $header, $lines): string
    {
        $payload = $lines->map(fn ($line) => [$line->id, $line->product_id, $line->direction, Decimal::fit((string) $line->quantity_m2, 32, 16, 'quantity_m2'), $line->unit_cost === null ? null : Decimal::fit((string) $line->unit_cost, 28, 8, 'unit_cost'), (bool) $line->zero_cost_confirmed])->all();
        return hash('sha256', json_encode([$header->id, $header->adjustment_type, $header->reason, $payload], JSON_THROW_ON_ERROR));
    }

    public function confirm(string $store, string $actor, string $id, string $key, string $baseline): void
    {
        $this->authorize($store);
        DB::transaction(function () use ($store, $actor, $id, $key, $baseline) {
            $header = $this->find($store, $id, true);
            $lines = $this->lines($store, $id);
            if (! hash_equals($this->payloadHash($header, $lines), $baseline)) $this->invalid('baseline', 'Phiếu đã thay đổi. Vui lòng tải lại trước khi chốt.');
            $hash = hash('sha256', json_encode([$id, $actor, 'adjustment_confirm', $baseline], JSON_THROW_ON_ERROR));
            $operationId = (string) Str::uuid();
            DB::table('inventory_operations')->insertOrIgnore(['id' => $operationId, 'store_id' => $store, 'operation_type' => 'adjustment_confirm', 'idempotency_key' => $key, 'request_hash' => $hash, 'status' => 'processing', 'receipt_id' => null, 'adjustment_id' => $id, 'inventory_count_id' => null, 'performed_by' => $actor, 'created_at' => now(), 'updated_at' => now()]);
            $operation = DB::table('inventory_operations')->where('store_id', $store)->where('operation_type', 'adjustment_confirm')->where('idempotency_key', $key)->lockForUpdate()->first();
            if (! $operation || ! hash_equals($operation->request_hash, $hash)) $this->invalid('idempotency_key', 'Mã thao tác đã được dùng cho yêu cầu khác.');
            if ($operation->id !== $operationId) {
                if ($operation->status !== 'completed') $this->invalid('idempotency_key', 'Thao tác đang được xử lý.');
                return;
            }
            if ($header->status !== 'draft' || ! isset(self::TYPES[$header->adjustment_type])) $this->invalid('adjustment', 'Chỉ chốt được phiếu điều chỉnh nháp thủ công.');
            if ($lines->isEmpty()) $this->invalid('adjustment', 'Phiếu phải có ít nhất một dòng hàng.');
            $products = $this->ledger->lockProducts($store, $lines->pluck('product_id')->all());
            foreach ($lines as $line) {
                $product = $products->get($line->product_id);
                if (! $product || ! $product->is_active) $this->invalid('product_id', 'Sản phẩm đã ngừng hoạt động hoặc không tồn tại.');
                $last = $this->ledger->last($store, $product->id);
                if ($header->adjustment_type === 'opening' && $last !== null) $this->invalid('adjustment', 'Không được nhập tồn đầu kỳ cho sản phẩm đã có biến động.');
                $direction = in_array($header->adjustment_type, ['opening', 'increase'], true) ? 'in' : 'out';
                if ($line->direction !== $direction) $this->invalid('adjustment', 'Hướng dòng không khớp loại phiếu.');
                $values = $this->ledger->adjustmentValues($last, $direction, (string) $line->quantity_m2, $line->unit_cost === null ? null : (string) $line->unit_cost, (bool) $line->zero_cost_confirmed);
                $this->ledger->movement($store, $actor, $operationId, $line, $values + ['reason' => $header->reason], 'adjustment');
            }
            DB::table('stock_adjustments')->where('store_id', $store)->where('id', $id)->update(['status' => 'confirmed', 'confirmed_by' => $actor, 'confirmed_at' => now(), 'updated_at' => now()]);
            DB::table('inventory_operations')->where('store_id', $store)->where('id', $operationId)->update(['status' => 'completed', 'updated_at' => now()]);
        });
    }

    public function cancellationKey(string $store, string $actor, string $id): string
    {
        $this->find($store, $id);
        return hash('sha256', json_encode([$store, $id, $actor, 'cancel_draft'], JSON_THROW_ON_ERROR));
    }

    public function cancel(string $store, string $actor, string $id, string $reason, string $key): void
    {
        if (trim($reason) === '') $this->invalid('reason', 'Vui lòng nhập lý do hủy.');
        if (! hash_equals($this->cancellationKey($store, $actor, $id), $key)) $this->invalid('idempotency_key', 'Mã hủy nháp không hợp lệ. Vui lòng tải lại.');
        DB::transaction(function () use ($store, $actor, $id, $reason) {
            $header = $this->find($store, $id, true);
            // Hủy nháp không có movement; actor/lý do trên header là kết quả replay bền vững.
            if ($header->status === 'cancelled' && $header->cancelled_by === $actor && $header->cancellation_reason === trim($reason)) return;
            $this->draft($store, $id);
            DB::table('stock_adjustments')->where('store_id', $store)->where('id', $id)->update(['status' => 'cancelled', 'cancelled_by' => $actor, 'cancelled_at' => now(), 'cancellation_reason' => trim($reason), 'updated_at' => now()]);
        });
    }

    private function draft(string $store, string $id): object
    {
        $header = $this->find($store, $id, true);
        if ($header->status !== 'draft' || ! isset(self::TYPES[$header->adjustment_type])) $this->invalid('adjustment', 'Chỉ sửa hoặc hủy được phiếu nháp thủ công.');
        return $header;
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
