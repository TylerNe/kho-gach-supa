<?php

namespace Tests\Unit;

use App\Services\Inventory\Decimal;
use PHPUnit\Framework\TestCase;

class MoneyFormatTest extends TestCase
{
    public function test_money_is_formatted_as_a_decimal_string_without_rounding(): void
    {
        $this->assertSame('100,000 ₫', Decimal::vnd('100000'));
        $this->assertSame('1,234.5 ₫', Decimal::vnd('1234.50000000'));
        $this->assertSame('-1,234.56 ₫', Decimal::vnd('-1234.56'));
        $this->assertSame('999,999,999,999,999,999.12345678 ₫', Decimal::vnd('999999999999999999.12345678'));
    }
}
