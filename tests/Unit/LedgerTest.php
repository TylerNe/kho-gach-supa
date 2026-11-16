<?php

namespace Tests\Unit;

use App\Services\Inventory\Ledger;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LedgerTest extends TestCase
{
    public function test_proportional_cost_not_rounded_average_and_exact_exhaustion(): void
    {
        $ledger = new Ledger;
        $last = (object) ['sequence_no' => 1, 'quantity_after_m2' => '3.0000000000000000', 'value_after' => '1.00000000', 'average_cost_after' => '0.33333333'];
        $first = $ledger->adjustmentValues($last, 'out', '1', null, false);
        $this->assertSame('-0.33333333', $first['value_delta']);
        $this->assertSame('0.66666667', $first['value_after']);
        $second = $ledger->adjustmentValues((object) $first, 'out', '1', null, false);
        $this->assertSame('-0.33333334', $second['value_delta']);
        $this->assertSame('0.33333333', $second['value_after']);
        $final = $ledger->adjustmentValues((object) $second, 'out', '1', null, false);
        $this->assertSame('0.0000000000000000', $final['quantity_after_m2']);
        $this->assertSame('0.00000000', $final['value_after']);
        $this->assertSame('0.00000000', $final['average_cost_after']);
    }

    public function test_half_up_boundary_and_sixteen_digit_quantity_are_preserved(): void
    {
        $ledger = new Ledger;
        $last = (object) ['sequence_no' => 4, 'quantity_after_m2' => '2.0000000000000000', 'value_after' => '0.00000001', 'average_cost_after' => '0.00000001'];
        $half = $ledger->adjustmentValues($last, 'out', '1', null, false);
        $this->assertSame('-0.00000001', $half['value_delta']);
        $less = $ledger->adjustmentValues($last, 'out', '0.9999999999999999', null, false);
        $this->assertSame('0.00000000', $less['value_delta']);
        $this->assertSame('1.0000000000000001', $less['quantity_after_m2']);
        $more = $ledger->adjustmentValues($last, 'out', '1.0000000000000001', null, false);
        $this->assertSame('-0.00000001', $more['value_delta']);
        $this->assertSame('0.9999999999999999', $more['quantity_after_m2']);
    }

    public function test_increase_uses_stored_average_without_float(): void
    {
        $last = (object) ['sequence_no' => 1, 'quantity_after_m2' => '1.0000000000000000', 'value_after' => '1.12345678', 'average_cost_after' => '1.12345678'];
        $result = (new Ledger)->adjustmentValues($last, 'in', '0.0000000000000001', null, false);
        $this->assertSame('1.0000000000000001', $result['quantity_after_m2']);
        $this->assertSame('1.12345678', $result['value_after']);
        $this->assertSame('0.0000000000000001', $result['quantity_delta_m2']);
    }

    public function test_reduction_above_stock_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        (new Ledger)->adjustmentValues(null, 'out', '0.0001', null, false);
    }
}
