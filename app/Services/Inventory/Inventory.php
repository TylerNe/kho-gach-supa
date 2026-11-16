<?php

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Inventory
{
    public function __construct(private Ledger $ledger) {}

    public function perform(string $store, string $actor, string $receiptId, string $action, string $key, ?string $reason = null): void
    {
        Gate::authorize('access-store', $store);
        Gate::authorize('manage-store');
        $type = $action === 'confirm' ? 'purchase_confirm' : 'purchase_cancel';
        $reason = $action === 'cancel' ? trim((string) $reason) : null;
        if ($action === 'cancel' && $reason === '') throw ValidationException::withMessages(['reason' => 'Vui lòng nhập lý do hủy.']);
        $hash = hash('sha256', json_encode([$receiptId, $actor, $action, $reason], JSON_THROW_ON_ERROR));
        DB::transaction(function () use ($store, $actor, $receiptId, $type, $action, $key, $reason, $hash) {
            $supplier = null;
            if ($action === 'confirm') {
                $source = DB::table('purchase_receipts')->where('store_id', $store)->where('id', $receiptId)->select('supplier_id')->first() ?? abort(404);
                $supplier = DB::table('suppliers')->where('store_id', $store)->where('id', $source->supplier_id)->lockForUpdate()->first(['id', 'is_active']);
            }
            $receipt = DB::table('purchase_receipts')->where('store_id', $store)->where('id', $receiptId)->lockForUpdate()->first() ?? abort(404);
            if ($action === 'confirm' && $receipt->supplier_id !== $source->supplier_id) throw ValidationException::withMessages(['receipt' => 'Nhà cung cấp của phiếu đã thay đổi. Vui lòng tải lại và xác nhận lại.']);
            $id = (string) Str::uuid();
            DB::table('inventory_operations')->insertOrIgnore(['id' => $id, 'store_id' => $store, 'operation_type' => $type, 'idempotency_key' => $key, 'request_hash' => $hash, 'status' => 'processing', 'receipt_id' => $receiptId, 'performed_by' => $actor, 'created_at' => now(), 'updated_at' => now()]);
            $operation = DB::table('inventory_operations')->where('store_id', $store)->where('operation_type', $type)->where('idempotency_key', $key)->lockForUpdate()->first();
            if (! $operation || ! hash_equals($operation->request_hash, $hash)) throw ValidationException::withMessages(['idempotency_key' => 'Mã thao tác đã được dùng cho yêu cầu khác.']);
            if ($operation->id !== $id) {
                if ($operation->status !== 'completed') throw ValidationException::withMessages(['idempotency_key' => 'Thao tác đang được xử lý.']);
                return;
            }
            if ($action === 'confirm') $this->confirm($store, $actor, $receipt, $id, $supplier);
            else $this->cancel($store, $actor, $receipt, $id, $reason);
            DB::table('inventory_operations')->where('store_id', $store)->where('id', $id)->update(['status' => 'completed', 'updated_at' => now()]);
        });
    }

    private function confirm(string $store, string $actor, object $receipt, string $operationId, ?object $supplier): void
    {
        if ($receipt->status !== 'draft') throw ValidationException::withMessages(['receipt' => 'Chỉ xác nhận được phiếu nháp.']);
        if (! $supplier || ! $supplier->is_active) throw ValidationException::withMessages(['receipt' => 'Nhà cung cấp đã ngừng hoạt động.']);
        $lines = DB::table('purchase_receipt_lines')->where('store_id', $store)->where('receipt_id', $receipt->id)->orderBy('product_id')->get();
        if ($lines->isEmpty()) throw ValidationException::withMessages(['receipt' => 'Phiếu phải có ít nhất một dòng hàng.']);
        $products = DB::table('products')->where('store_id', $store)->whereIn('id', $lines->pluck('product_id'))->orderBy('id')->lockForUpdate()->get(['id', 'is_active', 'square_meters_per_piece', 'pieces_per_box'])->keyBy('id');
        $total = '0';
        foreach ($lines as $line) {
            $product = $products->get($line->product_id);
            if (! $product || ! $product->is_active) throw ValidationException::withMessages(['receipt' => 'Sản phẩm đã ngừng hoạt động hoặc không tồn tại.']);
            if ($line->unit_price === null || $line->line_amount === null) throw ValidationException::withMessages(['receipt' => 'Mỗi dòng phải có đơn giá và thành tiền.']);
            $quantity = Decimal::input((string) $line->quantity, 18, 4, 'quantity', true);
            $price = Decimal::input((string) $line->unit_price, 28, 8, 'unit_price');
            $area = Decimal::area($quantity, $line->unit, (string) $product->square_meters_per_piece, (string) $product->pieces_per_box);
            $amount = Decimal::fit(Decimal::round(bcmul($quantity, $price, 12), 8), 32, 8, 'unit_price');
            if (bccomp($amount, (string) $line->line_amount, 8) !== 0) throw ValidationException::withMessages(['receipt' => 'Thành tiền không khớp; hãy lưu lại dòng hàng.']);
            $last = $this->ledger->last($store, $line->product_id);
            $beforeQuantity = $last->quantity_after_m2 ?? '0'; $beforeValue = $last->value_after ?? '0'; $beforeAverage = $last->average_cost_after ?? '0';
            $afterQuantity = Decimal::fit(bcadd((string) $beforeQuantity, $area, 16), 32, 16, 'quantity');
            $afterValue = Decimal::fit(bcadd((string) $beforeValue, $amount, 8), 32, 8, 'unit_price');
            $average = Decimal::fit(Decimal::round(bcdiv($afterValue, $afterQuantity, 9), 8), 28, 8, 'unit_price');
            DB::table('purchase_receipt_lines')->where('store_id', $store)->where('receipt_id', $receipt->id)->where('id', $line->id)->update(['square_meters_per_piece' => $product->square_meters_per_piece, 'pieces_per_box' => $product->pieces_per_box, 'quantity_m2' => $area, 'updated_at' => now()]);
            $this->ledger->movement($store, $actor, $operationId, $line, ['movement_type' => 'purchase_in', 'reverses_movement_id' => null, 'reason' => null, 'sequence_no' => ($last->sequence_no ?? 0) + 1, 'quantity_delta_m2' => $area, 'quantity_before_m2' => $beforeQuantity, 'quantity_after_m2' => $afterQuantity, 'value_delta' => $amount, 'value_before' => $beforeValue, 'value_after' => $afterValue, 'average_cost_before' => $beforeAverage, 'average_cost_after' => $average]);
            $total = Decimal::fit(bcadd($total, $amount, 8), 32, 8, 'receipt');
        }
        DB::table('purchase_receipts')->where('store_id', $store)->where('id', $receipt->id)->update(['status' => 'confirmed', 'total_amount' => $total, 'confirmed_by' => $actor, 'confirmed_at' => now(), 'updated_at' => now()]);
    }

    private function cancel(string $store, string $actor, object $receipt, string $operationId, string $reason): void
    {
        if (! in_array($receipt->status, ['draft', 'confirmed'], true)) throw ValidationException::withMessages(['receipt' => 'Phiếu đã bị hủy.']);
        if ($receipt->status === 'confirmed') {
            $lines = DB::table('purchase_receipt_lines')->where('store_id', $store)->where('receipt_id', $receipt->id)->orderBy('product_id')->get();
            if ($lines->isEmpty()) throw ValidationException::withMessages(['receipt' => 'Phiếu không có dòng hàng hợp lệ.']);
            $products = DB::table('products')->where('store_id', $store)->whereIn('id', $lines->pluck('product_id'))->orderBy('id')->lockForUpdate()->get(['id'])->keyBy('id');
            foreach ($lines as $line) {
                if (! $products->has($line->product_id)) throw ValidationException::withMessages(['receipt' => 'Sản phẩm không tồn tại.']);
                $last = $this->ledger->last($store, $line->product_id);
                $source = DB::table('stock_movements as m')->join('inventory_operations as o', function ($join) { $join->on('o.store_id', '=', 'm.store_id')->on('o.id', '=', 'm.operation_id'); })->where('m.store_id', $store)->where('m.product_id', $line->product_id)->where('m.purchase_line_id', $line->id)->where('m.movement_type', 'purchase_in')->where('o.receipt_id', $receipt->id)->where('o.operation_type', 'purchase_confirm')->select('m.*')->first();
                if (! $source || ! $last || $source->id !== $last->id) throw ValidationException::withMessages(['receipt' => 'Không thể hủy vì có biến động sau phiếu này.']);
                $this->ledger->movement($store, $actor, $operationId, $line, ['movement_type' => 'purchase_reversal', 'reverses_movement_id' => $source->id, 'reason' => $reason, 'sequence_no' => $last->sequence_no + 1, 'quantity_delta_m2' => bcsub('0', (string) $source->quantity_delta_m2, 16), 'quantity_before_m2' => $source->quantity_after_m2, 'quantity_after_m2' => $source->quantity_before_m2, 'value_delta' => bcsub('0', (string) $source->value_delta, 8), 'value_before' => $source->value_after, 'value_after' => $source->value_before, 'average_cost_before' => $source->average_cost_after, 'average_cost_after' => $source->average_cost_before]);
            }
        }
        DB::table('purchase_receipts')->where('store_id', $store)->where('id', $receipt->id)->update(['status' => 'cancelled', 'cancelled_by' => $actor, 'cancelled_at' => now(), 'cancellation_reason' => $reason, 'updated_at' => now()]);
    }

}
