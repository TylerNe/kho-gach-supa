<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Migration này yêu cầu PostgreSQL/Supabase.');
        }

        Schema::table('products', function (Blueprint $table) {
            $table->string('barcode')->nullable();
            $table->string('size')->nullable();
            $table->string('color')->nullable();
            $table->string('surface')->nullable();
            $table->string('material')->nullable();
            $table->string('origin')->nullable();
            $table->decimal('sale_price', 18, 2)->default(0);
            $table->decimal('minimum_stock', 18, 8)->default(0);
            $table->text('description')->nullable();
        });
        DB::statement('ALTER TABLE public.products ADD CONSTRAINT products_catalog_nonnegative CHECK (sale_price >= 0 AND minimum_stock >= 0)');
        DB::statement('CREATE UNIQUE INDEX product_groups_store_name_unique ON public.product_groups (store_id, lower(trim(name)))');
        DB::statement('CREATE UNIQUE INDEX brands_store_name_unique ON public.brands (store_id, lower(trim(name)))');

        Schema::table('product_images', function (Blueprint $table) {
            $table->boolean('is_primary')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
        });
        DB::statement('CREATE UNIQUE INDEX product_images_primary_unique ON public.product_images (store_id, product_id) WHERE is_primary AND is_active');
    }

    public function down(): void
    {
        throw new RuntimeException('Không hỗ trợ rollback phá hủy dữ liệu. Tạo migration khắc phục riêng.');
    }
};
