<?php

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Ledger
{
    public function last(string $store, string $product): ?object
    {
        return DB::table('stock_movements')->where('store_id', $store)->where('product_id', $product)->orderByDesc('sequence_no')->first();
    }

    public function lockProducts(string $store, array $ids)
    {
        return DB::table('products')->where('store_id', $store)->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }

    public function adjustmentValues(?object $last, string $direction, string $quantity, ?string $cost, bool $zeroConfirmed): array
    {
        $quantity = Decimal::fit(Decimal::input($quantity, 32, 16, 'quantity_m2', true), 32, 16, 'quantity_m2');
        $before = (string) ($last->quantity_after_m2 ?? '0');
        $value = (string) ($last->value_after ?? '0');
        $average = (string) ($last->average_cost_after ?? '0');
        if ($direction === 'in') {
            if ($cost === null && bccomp($before, '0', 16) === 0) $this->invalid('unit_cost', 'Chưa có giá bình quân. Vui lòng nhập giá vốn theo m².');
            $cost = Decimal::input($cost ?? $average, 28, 8, 'unit_cost');
            if (bccomp($cost, '0', 8) === 0 && ! $zeroConfirmed) $this->invalid('zero_cost_confirmed', 'Vui lòng xác nhận rõ việc nhập kho với giá vốn bằng 0.');
            $deltaValue = Decimal::round(bcmul($quantity, $cost, 24), 8);
            $delta = $quantity;
        } elseif ($direction === 'out') {
            if ($cost !== null || $zeroConfirmed) $this->invalid('unit_cost', 'Điều chỉnh giảm không nhận giá vốn nhập tay.');
            if (bccomp($quantity, $before, 16) > 0) $this->invalid('quantity_m2', 'Số lượng giảm vượt tồn kho.');
            // Nhân trước rồi chia: giữ tỷ lệ chính xác và một chữ số bảo vệ cho half-up.
            $removed = bccomp($quantity, $before, 16) === 0 ? $value : Decimal::round(bcdiv(bcmul($value, $quantity, 24), $before, 9), 8);
            if (bccomp($removed, $value, 8) > 0) $this->invalid('quantity_m2', 'Giá trị giảm vượt giá trị tồn.');
            $deltaValue = bcsub('0', $removed, 8);
            $delta = bcsub('0', $quantity, 16);
        } else {
            $this->invalid('direction', 'Hướng điều chỉnh không hợp lệ.');
        }
        $after = Decimal::fit(bcadd($before, $delta, 16), 32, 16, 'quantity_m2');
        $afterValue = Decimal::fit(bcadd($value, $deltaValue, 8), 32, 8, 'unit_cost');
        $afterAverage = bccomp($after, '0', 16) === 0 ? '0.00000000' : Decimal::fit(Decimal::round(bcdiv($afterValue, $after, 9), 8), 28, 8, 'unit_cost');
        return ['movement_type' => $direction === 'in' ? 'adjustment_in' : 'adjustment_out', 'reverses_movement_id' => null, 'sequence_no' => ($last->sequence_no ?? 0) + 1, 'quantity_delta_m2' => $delta, 'quantity_before_m2' => $before, 'quantity_after_m2' => $after, 'value_delta' => Decimal::fit($deltaValue, 32, 8, 'unit_cost'), 'value_before' => $value, 'value_after' => $afterValue, 'average_cost_before' => $average, 'average_cost_after' => $afterAverage];
    }

    public function movement(string $store, string $actor, string $operationId, object $line, array $values, string $source = 'purchase'): void
    {
        if (! in_array($source, ['purchase', 'adjustment'], true)) throw new \InvalidArgumentException('Nguồn movement không hợp lệ.');
        if (DB::transactionLevel() === 0) throw new \LogicException('Movement yêu cầu transaction.');
        $table = $source === 'purchase' ? 'purchase_receipt_lines' : 'stock_adjustment_lines';
        $operation = DB::table('inventory_operations')->where('store_id', $store)->where('id', $operationId)->first();
        $stored = DB::table($table)->where('store_id', $store)->where('id', $line->id)->where('product_id', $line->product_id)->first();
        if (! $operation || ! $stored || $operation->status !== 'processing' || $operation->performed_by !== $actor) $this->invalid('receipt', 'Nguồn biến động không hợp lệ.');
        if ($source === 'purchase') {
            if ($operation->receipt_id !== $stored->receipt_id || ! in_array($operation->operation_type, ['purchase_confirm', 'purchase_cancel'], true)) $this->invalid('receipt', 'Nguồn phiếu nhập không khớp.');
        } else {
            $header = DB::table('stock_adjustments')->where('store_id', $store)->where('id', $stored->adjustment_id)->first();
            $matches = $header && (($operation->operation_type === 'adjustment_confirm' && $operation->adjustment_id === $header->id) || ($operation->operation_type === 'stocktake_approve' && $header->adjustment_type === 'count' && $operation->inventory_count_id === $header->count_id));
            if (! $matches || $header->status !== 'draft') $this->invalid('receipt', 'Nguồn điều chỉnh không khớp.');
            $lineDelta = $stored->direction === 'in' ? (string) $stored->quantity_m2 : bcsub('0', (string) $stored->quantity_m2, 16);
            if (bccomp($lineDelta, (string) $values['quantity_delta_m2'], 16) !== 0) $this->invalid('receipt', 'Lượng biến động không khớp dòng điều chỉnh.');
        }
        $last = $this->last($store, $line->product_id);
        foreach (['quantity_before_m2' => ['quantity_after_m2', 16], 'value_before' => ['value_after', 8], 'average_cost_before' => ['average_cost_after', 8]] as $field => [$previous, $scale]) {
            if (bccomp((string) $values[$field], (string) ($last->$previous ?? '0'), $scale) !== 0) $this->invalid('receipt', 'Snapshot biến động không khớp tồn kho.');
        }
        if ((int) $values['sequence_no'] !== ($last->sequence_no ?? 0) + 1) $this->invalid('receipt', 'Thứ tự biến động không hợp lệ.');
        foreach (['quantity_before_m2' => [32, 16], 'quantity_after_m2' => [32, 16], 'quantity_delta_m2' => [32, 16], 'value_before' => [32, 8], 'value_after' => [32, 8], 'value_delta' => [32, 8], 'average_cost_before' => [28, 8], 'average_cost_after' => [28, 8]] as $field => [$precision, $scale]) {
            $values[$field] = Decimal::fit((string) $values[$field], $precision, $scale, 'receipt');
            if (! in_array($field, ['quantity_delta_m2', 'value_delta'], true) && bccomp($values[$field], '0', $scale) < 0) $this->invalid('receipt', 'Tồn kho và giá trị không được âm.');
        }
        if (bccomp(bcadd($values['quantity_before_m2'], $values['quantity_delta_m2'], 16), $values['quantity_after_m2'], 16) !== 0 || bccomp(bcadd($values['value_before'], $values['value_delta'], 8), $values['value_after'], 8) !== 0) $this->invalid('receipt', 'Số dư biến động không khớp.');
        if (bccomp($values['quantity_after_m2'], '0', 16) === 0 && (bccomp($values['value_after'], '0', 8) !== 0 || bccomp($values['average_cost_after'], '0', 8) !== 0)) $this->invalid('receipt', 'Hết tồn phải hết giá trị tồn.');
        $expected = $source === 'purchase' ? ($operation->operation_type === 'purchase_confirm' ? 'purchase_in' : 'purchase_reversal') : ($stored->direction === 'in' ? 'adjustment_in' : 'adjustment_out');
        if ($values['movement_type'] !== $expected) $this->invalid('receipt', 'Loại biến động không khớp nguồn.');
        $positive = in_array($expected, ['purchase_in', 'adjustment_in'], true);
        if (($positive && (bccomp($values['quantity_delta_m2'], '0', 16) <= 0 || bccomp($values['value_delta'], '0', 8) < 0)) || (! $positive && (bccomp($values['quantity_delta_m2'], '0', 16) >= 0 || bccomp($values['value_delta'], '0', 8) > 0))) $this->invalid('receipt', 'Dấu biến động không hợp lệ.');
        $sourceFields = $source === 'purchase' ? ['purchase_line_id' => $line->id] : ['purchase_line_id' => null, 'adjustment_line_id' => $line->id];
        DB::table('stock_movements')->insert($values + $sourceFields + ['id' => (string) Str::uuid(), 'store_id' => $store, 'product_id' => $line->product_id, 'operation_id' => $operationId, 'performed_by' => $actor, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
