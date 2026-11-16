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

        DB::statement('ALTER TABLE public.migrations ENABLE ROW LEVEL SECURITY');
        DB::statement('REVOKE ALL ON TABLE public.migrations FROM anon, authenticated');

        Schema::create('stores', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('auth_user_id')->unique();
            $table->string('name');
            $table->string('role', 16);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->foreign('store_id')->references('id')->on('stores');
            $table->foreign('auth_user_id')->references('id')->on('auth.users');
            $table->index(['store_id', 'is_active']);
        });
        DB::statement("ALTER TABLE public.profiles ADD CONSTRAINT profiles_role_check CHECK (role IN ('owner', 'staff'))");

        foreach (['product_groups', 'brands', 'suppliers', 'customers'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->uuid('id')->primary();
                $table->uuid('store_id');
                $table->string('name');
                if (in_array($name, ['suppliers', 'customers'], true)) {
                    $table->string('phone')->nullable();
                    $table->text('address')->nullable();
                }
                $table->boolean('is_active')->default(true);
                $table->timestampsTz();
                $table->foreign('store_id')->references('id')->on('stores');
                $table->unique(['store_id', 'id']);
                $table->index(['store_id', 'is_active']);
            });
        }

        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('product_group_id')->nullable();
            $table->uuid('brand_id')->nullable();
            $table->string('sku');
            $table->string('name');
            $table->decimal('square_meters_per_piece', 18, 8);
            $table->decimal('pieces_per_box', 18, 4);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->foreign('store_id')->references('id')->on('stores');
            $table->foreign(['store_id', 'product_group_id'])->references(['store_id', 'id'])->on('product_groups');
            $table->foreign(['store_id', 'brand_id'])->references(['store_id', 'id'])->on('brands');
            $table->unique(['store_id', 'id']);
            $table->unique(['store_id', 'sku']);
            $table->index(['store_id', 'is_active']);
            $table->index(['store_id', 'product_group_id']);
            $table->index(['store_id', 'brand_id']);
        });
        DB::statement('ALTER TABLE public.products ADD CONSTRAINT products_factors_positive CHECK (square_meters_per_piece > 0 AND pieces_per_box > 0)');

        Schema::create('product_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->uuid('product_id');
            $table->string('storage_path');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->foreign('store_id')->references('id')->on('stores');
            $table->foreign(['store_id', 'product_id'])->references(['store_id', 'id'])->on('products');
            $table->index(['store_id', 'product_id']);
        });

        foreach (['stores', 'profiles', 'product_groups', 'brands', 'products', 'product_images', 'suppliers', 'customers'] as $name) {
            DB::statement("ALTER TABLE public.{$name} ENABLE ROW LEVEL SECURITY");
            DB::statement("REVOKE ALL ON TABLE public.{$name} FROM anon, authenticated");
            DB::statement("GRANT SELECT ON TABLE public.{$name} TO authenticated");
        }

        DB::statement('CREATE POLICY profiles_self ON public.profiles FOR SELECT TO authenticated USING (auth_user_id = (select auth.uid()) AND is_active)');
        DB::statement('CREATE POLICY stores_member ON public.stores FOR SELECT TO authenticated USING (is_active AND id IN (SELECT store_id FROM public.profiles WHERE auth_user_id = (select auth.uid()) AND is_active))');
        foreach (['product_groups', 'brands', 'products', 'product_images', 'suppliers', 'customers'] as $name) {
            DB::statement("CREATE POLICY {$name}_member ON public.{$name} FOR SELECT TO authenticated USING (store_id IN (SELECT p.store_id FROM public.profiles p JOIN public.stores s ON s.id = p.store_id WHERE p.auth_user_id = (select auth.uid()) AND p.is_active AND s.is_active))");
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Không hỗ trợ rollback phá hủy dữ liệu. Tạo migration khắc phục riêng.');
    }
};
