<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tạo Admin user mặc định
        $admin = User::firstOrCreate(
            ['email' => 'admin@khogach.vn'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('Admin@123456'),
                'email_verified_at' => now(),
            ]
        );

        // 2. Tạo kho mặc định
        $warehouse = Warehouse::firstOrCreate(
            ['code' => 'KHO-01'],
            [
                'name' => 'Kho chính',
                'address' => 'Số 123 Đường ABC, Quận XYZ, TP.HCM',
            ]
        );
        $warehouse->update([
            'name' => 'Kho chính',
            'is_active' => true,
            'is_default' => true,
        ]);

        // 3. Phương thức thanh toán
        $paymentMethods = [
            ['code' => 'CASH', 'name' => 'Tiền mặt', 'is_active' => true],
            ['code' => 'BANK', 'name' => 'Chuyển khoản', 'is_active' => true],
            ['code' => 'COD', 'name' => 'Thu hộ (COD)', 'is_active' => true],
        ];

        foreach ($paymentMethods as $method) {
            PaymentMethod::firstOrCreate(['code' => $method['code']], $method);
        }

        // 4. Nhóm sản phẩm demo
        $categories = [
            ['name' => 'Gạch lát nền', 'is_active' => true],
            ['name' => 'Gạch ốp tường', 'is_active' => true],
            ['name' => 'Gạch vân gỗ', 'is_active' => true],
        ];

        $categoryModels = [];
        foreach ($categories as $cat) {
            $model = ProductCategory::firstOrCreate(
                ['name' => $cat['name']], 
                $cat
            );
            $categoryModels[$cat['name']] = $model;
        }

        // 5. Sản phẩm mẫu với quy cách thùng/viên/m²
        $products = [
            [
                'sku' => 'GL-6060-001',
                'name' => 'Gạch lát nền 60x60 Vitto',
                'category_name' => 'Gạch lát nền',
                'size' => '60x60',
                'length_cm' => 60,
                'width_cm' => 60,
                'pieces_per_box' => 4,
                'retail_price' => '185000',
                'wholesale_price' => '165000',
            ],
            [
                'sku' => 'GL-8080-002',
                'name' => 'Gạch lát nền 80x80 Prime',
                'category_name' => 'Gạch lát nền',
                'size' => '80x80',
                'length_cm' => 80,
                'width_cm' => 80,
                'pieces_per_box' => 3,
                'retail_price' => '320000',
                'wholesale_price' => '290000',
            ],
            [
                'sku' => 'GO-3060-003',
                'name' => 'Gạch ốp tường 30x60 Mỹ Đức',
                'category_name' => 'Gạch ốp tường',
                'size' => '30x60',
                'length_cm' => 60,
                'width_cm' => 30,
                'pieces_per_box' => 6,
                'retail_price' => '98000',
                'wholesale_price' => '88000',
            ],
            [
                'sku' => 'GG-1580-004',
                'name' => 'Gạch vân gỗ 15x80 Hoàn Mỹ',
                'category_name' => 'Gạch vân gỗ',
                'size' => '15x80',
                'length_cm' => 80,
                'width_cm' => 15,
                'pieces_per_box' => 10,
                'retail_price' => '145000',
                'wholesale_price' => '130000',
            ],
        ];

        foreach ($products as $p) {
            $m2PerBox = ($p['length_cm'] * $p['width_cm'] * $p['pieces_per_box']) / 10000;
            
            Product::firstOrCreate(
                ['sku' => $p['sku']],
                [
                    'name' => $p['name'],
                    'category_id' => $categoryModels[$p['category_name']]->id,
                    'size' => $p['size'],
                    'length_cm' => $p['length_cm'],
                    'width_cm' => $p['width_cm'],
                    'pieces_per_box' => $p['pieces_per_box'],
                    'm2_per_box' => $m2PerBox,
                    'retail_price' => $p['retail_price'],
                    'wholesale_price' => $p['wholesale_price'],
                    'average_cost' => '0',
                    'min_stock' => 100,
                    'is_active' => true,
                ]
            );
        }

        // 6. Nhà cung cấp mẫu
        Supplier::firstOrCreate(
            ['code' => 'NCC-001'],
            [
                'name' => 'Công ty TNHH Gạch Vitto',
                'contact_person' => 'Nguyễn Văn A',
                'phone' => '0909111222',
                'email' => 'vitto@example.com',
                'address' => 'KCN Tân Bình, TP.HCM',
                'tax_code' => '0123456789',
                'is_active' => true,
            ]
        );

        // 7. Khách hàng mẫu
        Customer::firstOrCreate(
            ['code' => 'KH-001'],
            [
                'name' => 'Anh Trần Văn B',
                'phone' => '0912345678',
                'email' => 'tranvanb@example.com',
                'address' => 'Q.1, TP.HCM',
                'type' => 'retail',
                'is_active' => true,
            ]
        );

        $this->command->info('✅ Seeding completed successfully!');
        $this->command->info('📧 Admin: admin@khogach.vn');
        $this->command->info('🔑 Password: Admin@123456');
    }
}
