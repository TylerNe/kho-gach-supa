<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            ['code' => 'cash', 'name' => 'Tiền mặt', 'is_system' => true, 'is_active' => true],
            ['code' => 'bank_transfer', 'name' => 'Chuyển khoản', 'is_system' => true, 'is_active' => true],
            ['code' => 'card', 'name' => 'Thẻ', 'is_system' => true, 'is_active' => true],
            ['code' => 'other', 'name' => 'Khác', 'is_system' => true, 'is_active' => true],
        ];

        foreach ($methods as $method) {
            PaymentMethod::firstOrCreate(
                ['code' => $method['code']],
                $method
            );
        }
    }
}